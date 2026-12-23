<?php

namespace App\Services;

use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\Admin\OrgDocumentWorkflow;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DocumentSignatoryService
{
    public function resolveWorkflowConfig(int $orgId, string $docType): array
    {
        $org = $orgId > 0
            ? Organization::on('envsogo_main')->with(['orgType'])->find($orgId)
            : Organization::on('envsogo_main')->with(['orgType'])->first();

        $effectiveOrgId = (int) ($org?->id ?? $orgId);
        $meta = OrgDocumentWorkflow::DOC_TYPES[$docType] ?? [
            'label' => $docType,
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ];

        $mapping = null;
        if ($effectiveOrgId > 0 && Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            $mapping = OrgDocumentWorkflow::with(['workflow' => function ($q) use ($effectiveOrgId) {
                $q->where('org_id_fk', $effectiveOrgId)
                    ->where('is_active', 1)
                    ->with(['steps' => fn ($sq) => $sq->orderBy('step_order', 'asc')->with('specificUser')]);
            }])
                ->where('org_id_fk', $effectiveOrgId)
                ->where('doc_type', $docType)
                ->where('is_active', true)
                ->first();
        }

        $workflow = $mapping?->workflow;
        $requireOnline = (bool) ($mapping?->require_online_approval ?? false);
        $includeRequester = $mapping !== null
            ? (bool) $mapping->include_requester
            : (bool) ($meta['default_include_requester'] ?? true);
        $requesterLabel = trim((string) ($mapping?->requester_label ?? '')) ?: ($meta['default_requester_label'] ?? 'ผู้จัดทำ');
        $signLayout = $mapping?->sign_layout ?: ($meta['default_sign_layout'] ?? 'horizontal');

        // Backward-compatibility fallback to legacy columns on organizations table
        if (!$mapping && $org) {
            [$legacyWfId, $legacyRequire] = $this->resolveLegacyWorkflowSettings($org, $docType);
            $requireOnline = $legacyRequire;

            if ($legacyWfId) {
                $workflow = ApprovalWorkflow::with(['steps' => fn ($sq) => $sq->orderBy('step_order', 'asc')->with('specificUser')])
                    ->where('id', $legacyWfId)
                    ->where('org_id_fk', $effectiveOrgId)
                    ->where('is_active', 1)
                    ->first();
            }

            if ((!$workflow || $workflow->steps->isEmpty()) && $requireOnline && $effectiveOrgId > 0) {
                $workflow = ApprovalWorkflow::with(['steps' => fn ($sq) => $sq->orderBy('step_order', 'asc')->with('specificUser')])
                    ->where('org_id_fk', $effectiveOrgId)
                    ->where('is_active', 1)
                    ->whereHas('steps')
                    ->orderBy('id', 'asc')
                    ->first();
            }
        } elseif ($mapping && $mapping->workflow_id && (!$workflow || $workflow->steps->isEmpty())) {
            $workflow = ApprovalWorkflow::with(['steps' => fn ($sq) => $sq->orderBy('step_order', 'asc')->with('specificUser')])
                ->where('id', $mapping->workflow_id)
                ->where('org_id_fk', $effectiveOrgId)
                ->where('is_active', 1)
                ->first();
        }

        return [
            'organization' => $org,
            'org_id' => $effectiveOrgId,
            'doc_type' => $docType,
            'mapping' => $mapping,
            'workflow' => ($workflow && $workflow->steps->isNotEmpty()) ? $workflow : null,
            'require_online_approval' => $requireOnline,
            'include_requester' => $includeRequester,
            'requester_label' => $requesterLabel,
            'sign_layout' => $signLayout,
        ];
    }

    public function resolveDocumentSignatories(int $orgId, string $docType, array $options = []): array
    {
        $cfg = $this->resolveWorkflowConfig($orgId, $docType);
        $workflow = $cfg['workflow'];
        $effectiveOrgId = $cfg['org_id'];

        if (!$workflow || $workflow->steps->isEmpty()) {
            return [
                'has_workflow' => false,
                'workflow_id' => null,
                'workflow_name' => null,
                'require_online_approval' => $cfg['require_online_approval'],
                'sign_layout' => $options['sign_layout'] ?? $cfg['sign_layout'],
                'slots' => array_values($options['fallback_slots'] ?? []),
            ];
        }

        $slots = [];
        $skipRequester = !empty($options['skip_requester']);

        if ($cfg['include_requester'] && !$skipRequester) {
            $req = $options['requester'] ?? null;
            if (!$req && Auth::check()) {
                $u = Auth::user();
                $req = [
                    'name' => $this->formatUserName($u),
                    'position' => '',
                    'signature_img' => $u->signature_img ?? null,
                    'date_text' => $this->formatThaiShortDate(now()),
                ];
            }

            if ($req !== null) {
                $reqSig = null;
                if (!empty($options['show_requester_signature']) && !empty($req['signature_img'])) {
                    $reqSig = $this->resolveSignatureUrl($req['signature_img']);
                }

                $slots[] = [
                    'type' => 'requester',
                    'step_order' => 0,
                    'label' => trim((string) ($req['label'] ?? $cfg['requester_label'])),
                    'name' => trim((string) ($req['name'] ?? '')),
                    'position' => trim((string) ($req['position'] ?? '')),
                    'signature_url' => $reqSig,
                    'status' => 'REQUESTED',
                    'date_text' => $req['date_text'] ?? null,
                ];
            }
        }

        $approvalsByOrder = collect($options['approvals'] ?? [])->keyBy(fn ($row) => (int) ($row->step_order ?? 0));
        $orgSignatories = $this->loadOrgSignatories($effectiveOrgId);
        $isBatchApproved = !empty($options['is_approved']);

        foreach ($workflow->steps->sortBy('step_order') as $step) {
            $stepOrder = (int) $step->step_order;
            $approvalRow = $approvalsByOrder->get($stepOrder);

            $person = $this->resolveStepPerson($effectiveOrgId, $step, $approvalRow, $orgSignatories);
            $label = trim((string) ($step->action_label ?? ''));
            if ($label === '') {
                $label = trim((string) ($approvalRow?->step_name ?? ''));
            }
            if ($label === '') {
                // ไม่ตั้งชื่อขั้นอนุมัติ = ไม่แสดง label (ค่าเริ่มต้นเป็นค่าว่าง)
                $label = trim((string) ($step->role_name ?? ''));
            }

            $position = trim((string) ($step->position_title ?? ''));
            if ($position === '') {
                $position = trim((string) ($person['position'] ?? ''));
            }
            if ($position === '') {
                $position = trim((string) ($step->role_name ?? ''));
            }

            $sigMode = $step->signature_mode ?: 'after_approve';
            $rowStatus = $approvalRow?->status ?? null;
            $shouldShowSig = match ($sigMode) {
                'none' => false,
                'auto_profile' => true,
                default => ($rowStatus === 'APPROVED') || ($isBatchApproved && $rowStatus !== 'REJECTED'),
            };

            $sigUrl = $shouldShowSig ? $this->resolveSignatureUrl($person['signature_img'] ?? null) : null;
            $dateText = null;
            if ($rowStatus === 'APPROVED' && !empty($approvalRow->action_at)) {
                $dateText = $this->formatThaiShortDate($approvalRow->action_at);
            }

            $slots[] = [
                'type' => 'step',
                'step_order' => $stepOrder,
                'label' => $label,
                'name' => trim((string) ($person['name'] ?? '')),
                'position' => $position,
                'signature_url' => $sigUrl,
                'status' => $rowStatus,
                'date_text' => $dateText,
            ];
        }

        return [
            'has_workflow' => true,
            'workflow_id' => $workflow->id,
            'workflow_name' => $workflow->name,
            'require_online_approval' => $cfg['require_online_approval'],
            'sign_layout' => $options['sign_layout'] ?? $cfg['sign_layout'],
            'slots' => $slots,
        ];
    }

    public function findApproverIdForStep(int $orgId, ApprovalWorkflowStep $step): ?int
    {
        if (!empty($step->specific_user_id)) {
            $specific = User::on('envsogo_main')
                ->where('org_id_fk', $orgId)
                ->find((int) $step->specific_user_id);

            return $specific ? (int) $specific->id : null;
        }

        if (empty($step->role_name)) {
            return null;
        }

        $orgSignatories = $this->loadOrgSignatories($orgId);
        $sigMatch = $orgSignatories->first(function ($sig) use ($step) {
            return $sig->role && $sig->role->name === $step->role_name && !empty($sig->user_id);
        });
        if ($sigMatch && $sigMatch->user && (int) $sigMatch->user->org_id_fk === $orgId) {
            return (int) $sigMatch->user_id;
        }

        $userId = User::on('envsogo_main')
            ->where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('name', $step->role_name))
            ->orderByRaw("CASE WHEN signature_img IS NOT NULL AND signature_img != '' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->value('id');

        return $userId ? (int) $userId : null;
    }

    public function resolveSignatureUrl(?string $path): ?string
    {
        $raw = trim((string) $path);
        if ($raw === '') {
            return null;
        }

        $ext = strtolower((string) pathinfo(parse_url($raw, PHP_URL_PATH) ?: $raw, PATHINFO_EXTENSION));
        if ($ext === 'pdf') {
            return null;
        }

        if (Str::startsWith($raw, ['http://', 'https://', 'data:'])) {
            return $raw;
        }

        return asset(ltrim($raw, '/'));
    }

    public function formatUserName(?User $user): string
    {
        if (!$user) {
            return '';
        }

        $full = trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
        return $full !== '' ? $full : (string) ($user->username ?? '');
    }

    public function formatThaiShortDate($date): ?string
    {
        if (empty($date)) {
            return null;
        }

        try {
            $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
            return $carbon->format('d/m/') . ((int) $carbon->format('Y') + 543);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function resolveLegacyWorkflowSettings(Organization $org, string $docType): array
    {
        return match ($docType) {
            'cutmeter_cut', 'cutmeter_reconnect' => [
                !empty($org->cutmeter_workflow_id) ? (int) $org->cutmeter_workflow_id : null,
                (bool) ($org->cutmeter_require_workflow ?? false),
            ],
            'owepaper' => [
                !empty($org->owepaper_workflow_id) ? (int) $org->owepaper_workflow_id : null,
                (bool) ($org->owepaper_require_workflow ?? false),
            ],
            'invoice_adjust' => [
                !empty($org->tabwater_adjust_workflow_id) ? (int) $org->tabwater_adjust_workflow_id : null,
                true,
            ],
            default => [null, false],
        };
    }

    private function loadOrgSignatories(int $orgId): Collection
    {
        if ($orgId <= 0 || !Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
            return collect();
        }

        return OrganizationSignatory::with(['user', 'role'])
            ->where('org_id_fk', $orgId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function resolveStepPerson(int $orgId, ApprovalWorkflowStep $step, $approvalRow, Collection $orgSignatories): array
    {
        if ($approvalRow && !empty($approvalRow->approver_id)) {
            $approver = $approvalRow->approver ?? User::on('envsogo_main')->where('org_id_fk', $orgId)->find((int) $approvalRow->approver_id);
            if ($approver && (int) $approver->org_id_fk === $orgId) {
                $sigMatch = $orgSignatories->firstWhere('user_id', (int) $approver->id);
                return [
                    'name' => trim((string) ($sigMatch?->display_name ?: $this->formatUserName($approver))),
                    'position' => trim((string) ($sigMatch?->position_title ?? '')),
                    'signature_img' => $sigMatch?->signature_img ?: ($approver->signature_img ?? null),
                ];
            }
        }

        if (!empty($step->specific_user_id)) {
            $u = $step->specificUser && (int) $step->specificUser->org_id_fk === $orgId
                ? $step->specificUser
                : User::on('envsogo_main')->where('org_id_fk', $orgId)->find((int) $step->specific_user_id);

            if ($u) {
                $sigMatch = $orgSignatories->firstWhere('user_id', (int) $u->id);
                return [
                    'name' => trim((string) ($sigMatch?->display_name ?: $this->formatUserName($u))),
                    'position' => trim((string) ($sigMatch?->position_title ?? '')),
                    'signature_img' => $sigMatch?->signature_img ?: ($u->signature_img ?? null),
                ];
            }
        }

        if (!empty($step->role_name)) {
            $sigByRole = $orgSignatories->first(fn ($sig) => $sig->role && $sig->role->name === $step->role_name);
            if ($sigByRole) {
                $u = $sigByRole->user;
                $name = trim((string) ($sigByRole->display_name ?: $this->formatUserName($u)));
                return [
                    'name' => $name,
                    'position' => trim((string) ($sigByRole->position_title ?? '')),
                    'signature_img' => $sigByRole->signature_img ?: ($u?->signature_img ?? null),
                ];
            }

            $u = User::on('envsogo_main')
                ->where('org_id_fk', $orgId)
                ->where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->where('name', $step->role_name))
                ->orderByRaw("CASE WHEN signature_img IS NOT NULL AND signature_img != '' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->first(['id', 'prefix', 'firstname', 'lastname', 'username', 'signature_img', 'org_id_fk']);

            if ($u) {
                return [
                    'name' => $this->formatUserName($u),
                    'position' => '',
                    'signature_img' => $u->signature_img ?? null,
                ];
            }
        }

        return [
            'name' => '',
            'position' => '',
            'signature_img' => null,
        ];
    }
}
