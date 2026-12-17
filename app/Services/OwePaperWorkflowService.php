<?php

namespace App\Services;

use App\Mail\OwePaperApprovalMail;
use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\ApprovalWorkflow;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwOwePaperApproval;
use App\Models\Tabwater\TwOwePaperBatch;
use App\Models\Tabwater\TwOwePaperBatchItem;
use App\Models\User;
use App\Support\OrgPrintHelper;
use App\Support\PaymentQrBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class OwePaperWorkflowService
{
    public function resolveWorkflowConfig(int $orgId): array
    {
        $cfg = (new DocumentSignatoryService())->resolveWorkflowConfig($orgId, 'owepaper');

        return [
            'organization' => $cfg['organization'],
            'require_workflow' => (bool) $cfg['require_online_approval'],
            'workflow' => $cfg['workflow'],
        ];
    }

    public function resolveSignatory(int $orgId, ?int $signatoryId = null, ?Organization $org = null): array
    {
        $org = $org ?? Organization::on('envsogo_main')->find($orgId);
        $signatory = null;

        if (Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
            if ($signatoryId) {
                $signatory = OrganizationSignatory::with('user')->where('org_id_fk', $orgId)->find($signatoryId);
            }
            if (!$signatory) {
                $signatory = OrganizationSignatory::with('user')
                    ->where('org_id_fk', $orgId)
                    ->where(function ($q) {
                        $q->where('position_key', 'org_head')
                            ->orWhere('position_title', 'like', '%นายก%')
                            ->orWhere('position_title', 'like', '%หัวหน้าหน่วยงาน%');
                    })
                    ->orderBy('sort_order')
                    ->first()
                    ?? OrganizationSignatory::with('user')->where('org_id_fk', $orgId)->orderBy('sort_order')->first();
            }
        }

        if ($signatory) {
            $user = $signatory->user;
            $fullName = $signatory->display_name
                ?: ($user ? (trim(($user->prefix ?? '') . ($user->firstname ?? '') . ' ' . ($user->lastname ?? '')) ?: $user->username) : '');
            if ($fullName !== '') {
                return [
                    'id' => $signatory->id,
                    'user_id' => $signatory->user_id,
                    'name' => $fullName,
                    'position' => $signatory->position_title ?: ('ผู้บริหาร' . ($org?->org_name ?? '')),
                    'signature_img' => $signatory->signature_img ?: ($user?->signature_img ?: null),
                ];
            }
        }

        if (!empty($org?->org_head_name)) {
            return [
                'id' => null,
                'user_id' => null,
                'name' => $org->org_head_name,
                'position' => 'ผู้บริหาร' . ($org?->org_name ?? ''),
                'signature_img' => $org?->org_head_license_img ?: null,
            ];
        }

        // ถ้าเชื่อมสายงานอนุมัติ (Workflow) ไว้ ให้ลองดึงผู้อนุมัติขั้นสุดท้ายจาก Role หรือ Specific User ของ Workflow ก่อน
        $cfg = $this->resolveWorkflowConfig($orgId);
        $lastStep = $cfg['workflow']?->steps?->sortByDesc('step_order')->first();
        if ($lastStep) {
            $wfUser = $lastStep->specific_user_id
                ? User::on('envsogo_main')->find($lastStep->specific_user_id)
                : ($lastStep->role_name
                    ? User::on('envsogo_main')->where('org_id_fk', $orgId)->where('status', 'active')
                        ->whereHas('roles', fn ($q) => $q->where('name', $lastStep->role_name))
                        ->orderByRaw('CASE WHEN signature_img IS NOT NULL AND signature_img != "" THEN 0 ELSE 1 END')
                        ->orderBy('id')
                        ->first()
                    : null);
            if ($wfUser) {
                $wfFull = trim(($wfUser->prefix ?? '') . ($wfUser->firstname ?? '') . ' ' . ($wfUser->lastname ?? ''));
                return [
                    'id' => $signatory?->id,
                    'user_id' => $wfUser->id,
                    'name' => $wfFull !== '' ? $wfFull : $wfUser->username,
                    'position' => $signatory?->position_title ?: ($lastStep->role_name ?: ('ผู้บริหาร' . ($org?->org_name ?? ''))),
                    'signature_img' => $wfUser->signature_img ?: ($org?->org_head_license_img ?: null),
                ];
            }
        }

        $roleFallback = OrgPrintHelper::resolve($orgId, $org)['signatories']['org_head'] ?? [];

        return [
            'id' => $signatory?->id,
            'user_id' => null,
            'name' => !empty($roleFallback['name']) ? $roleFallback['name'] : '-',
            'position' => $roleFallback['position'] ?? ('ผู้บริหาร' . ($org?->org_name ?? '')),
            'signature_img' => $roleFallback['signature_img'] ?? ($org?->org_head_license_img ?: null),
        ];
    }

    public function generateBatchNo(): string
    {
        $prefix = 'OWE-' . now()->format('Ymd') . '-';
        $count = TwOwePaperBatch::where('batch_no', 'like', $prefix . '%')->count() + 1;
        do {
            $candidate = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (TwOwePaperBatch::where('batch_no', $candidate)->exists());

        return $candidate;
    }

    public function createNoticeBatch(int $orgId, int $actorId, array $meterIds, array $options = []): TwOwePaperBatch
    {
        $cleanMeterIds = array_values(array_unique(array_filter(array_map('intval', $meterIds), fn ($id) => $id > 0)));
        if (empty($cleanMeterIds)) {
            throw new \RuntimeException('กรุณาเลือกผู้ใช้น้ำอย่างน้อย 1 รายการ');
        }

        $cfg = $this->resolveWorkflowConfig($orgId);
        $org = $cfg['organization'];
        $forceDirect = !empty($options['bypass_workflow']);
        $workflow = $cfg['workflow'];
        $requireWorkflow = !$forceDirect && $cfg['require_workflow'] && $workflow && $workflow->steps->isNotEmpty();

        if (!$forceDirect && !empty($options['submit_for_approval']) && $workflow && $workflow->steps->isNotEmpty()) {
            $requireWorkflow = true;
        }

        $signatory = $this->resolveSignatory(
            $orgId,
            !empty($options['signatory_id']) ? (int) $options['signatory_id'] : null,
            $org
        );

        $docPrefix = trim((string) ($options['doc_prefix'] ?? ($org?->owepaper_doc_prefix ?: 'ที่ ')));
        $noticeDate = !empty($options['notice_date']) ? $options['notice_date'] : now()->toDateString();
        $dueDateText = trim((string) ($options['due_date_text'] ?? ''));

        return DB::transaction(function () use (
            $orgId,
            $actorId,
            $cleanMeterIds,
            $workflow,
            $requireWorkflow,
            $signatory,
            $docPrefix,
            $noticeDate,
            $dueDateText,
            $options
        ) {
            $itemsData = [];
            $totalAmount = 0.0;

            foreach ($cleanMeterIds as $meterId) {
                $invoices = TwInvoice::where('meter_id_fk', $meterId)
                    ->whereIn('status', ['owe', 'invoice'])
                    ->with('invoice_period')
                    ->orderBy('inv_period_id_fk', 'asc')
                    ->get();

                if ($invoices->isEmpty()) {
                    continue;
                }

                $meterSum = round((float) $invoices->sum('totalpaid'), 2);
                $totalAmount += $meterSum;

                $breakdown = $invoices->map(function ($inv) {
                    return [
                        'invoice_id' => (int) $inv->id,
                        'period_name' => (string) ($inv->invoice_period->inv_p_name ?? '-'),
                        'amount' => round((float) $inv->totalpaid, 2),
                        'status' => (string) $inv->status,
                    ];
                })->values()->all();

                $itemsData[] = [
                    'meter_id_fk' => $meterId,
                    'invoice_ids' => $invoices->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
                    'months_count' => $invoices->count(),
                    'total_amount' => $meterSum,
                    'period_breakdown' => $breakdown,
                ];
            }

            if (empty($itemsData)) {
                throw new \RuntimeException('ไม่พบใบแจ้งหนี้ค้างชำระสำหรับมิเตอร์ที่เลือก');
            }

            $batch = TwOwePaperBatch::create([
                'org_id_fk' => $orgId,
                'batch_no' => $this->generateBatchNo(),
                'doc_prefix' => $docPrefix,
                'notice_date' => $noticeDate,
                'due_date_text' => $dueDateText !== '' ? $dueDateText : null,
                'signatory_id' => $signatory['id'],
                'signer_name' => $signatory['name'],
                'signer_position' => $signatory['position'],
                'signer_signature_img' => $signatory['signature_img'],
                'requires_workflow' => $requireWorkflow,
                'approval_workflow_id' => $requireWorkflow ? $workflow->id : ($workflow?->id),
                'status' => $requireWorkflow ? 'pending_approval' : 'approved',
                'total_meters' => count($itemsData),
                'total_amount' => round($totalAmount, 2),
                'requested_by' => $actorId,
                'comment' => $options['comment'] ?? null,
            ]);

            foreach ($itemsData as $item) {
                TwOwePaperBatchItem::create(array_merge($item, ['batch_id' => $batch->id]));
            }

            if ($requireWorkflow) {
                $firstStep = $this->seedApprovals($batch, $workflow, $orgId);
                $batch->update(['current_step_order' => $firstStep?->step_order]);
                if ($firstStep) {
                    $this->sendApprovalMail($batch->fresh(['requester']), $firstStep, $firstStep->approver, 'pending_approval');
                }
            }

            return $batch->fresh(['items.meter.user', 'approvals.approver', 'workflow', 'requester']);
        });
    }

    public function evaluateStepPermission(?User $user, TwOwePaperBatch $batch, ?TwOwePaperApproval $approval): array
    {
        if (!$user) {
            return ['allowed' => false, 'reason' => 'กรุณาเข้าสู่ระบบ'];
        }
        if (!$approval || $approval->status !== 'PENDING') {
            return ['allowed' => false, 'reason' => 'ขั้นตอนอนุมัตินี้ถูกดำเนินการไปแล้ว'];
        }
        if (!$user->hasRole('Super Admin') && (int) $batch->requested_by === (int) $user->id) {
            return ['allowed' => false, 'reason' => 'ห้ามผู้สร้างคำขอกดอนุมัติเอกสารของตนเอง'];
        }
        if ($user->hasRole('Super Admin')) {
            return ['allowed' => true, 'reason' => ''];
        }
        if ((int) $user->org_id_fk !== (int) $batch->org_id_fk) {
            return ['allowed' => false, 'reason' => 'ไม่มีสิทธิ์ดำเนินการข้ามองค์กร'];
        }
        if ((int) $approval->approver_id === (int) $user->id) {
            return ['allowed' => true, 'reason' => ''];
        }

        $wfStep = $approval->workflow?->steps()->where('step_order', $approval->step_order)->first();
        if ($wfStep && !empty($wfStep->role_name) && $user->hasRole($wfStep->role_name)) {
            return ['allowed' => true, 'reason' => ''];
        }

        return ['allowed' => false, 'reason' => 'คุณไม่ใช่ผู้อนุมัติในขั้นตอนที่ ' . $approval->step_order];
    }

    public function approveStep(TwOwePaperBatch $batch, User $actor, ?string $comment = null): TwOwePaperBatch
    {
        $currentApproval = TwOwePaperApproval::with(['approver', 'workflow'])
            ->where('batch_id', $batch->id)
            ->where('status', 'PENDING')
            ->orderBy('step_order', 'asc')
            ->firstOrFail();

        $perm = $this->evaluateStepPermission($actor, $batch, $currentApproval);
        if (!$perm['allowed']) {
            throw new \RuntimeException($perm['reason']);
        }

        return DB::transaction(function () use ($batch, $currentApproval, $actor, $comment) {
            $currentApproval->update([
                'status' => 'APPROVED',
                'approver_id' => $actor->id,
                'comment' => $comment,
                'action_at' => now(),
            ]);

            $nextApproval = TwOwePaperApproval::with('approver')
                ->where('batch_id', $batch->id)
                ->where('status', 'PENDING')
                ->where('step_order', '>', $currentApproval->step_order)
                ->orderBy('step_order', 'asc')
                ->first();

            if ($nextApproval) {
                $batch->update(['current_step_order' => $nextApproval->step_order]);
                $this->sendApprovalMail($batch->fresh(['requester']), $nextApproval, $nextApproval->approver, 'pending_approval');
            } else {
                $updateData = [
                    'status' => 'approved',
                    'current_step_order' => null,
                ];
                if (empty($batch->signer_signature_img) && !empty($actor->signature_img)) {
                    $updateData['signer_signature_img'] = $actor->signature_img;
                }
                $batch->update($updateData);

                $requester = User::find($batch->requested_by);
                $this->sendApprovalMail($batch->fresh(['requester']), $currentApproval, $requester, 'approved_complete');
            }

            return $batch->fresh(['items.meter.user', 'approvals.approver', 'workflow', 'requester']);
        });
    }

    public function rejectStep(TwOwePaperBatch $batch, User $actor, string $comment): TwOwePaperBatch
    {
        $currentApproval = TwOwePaperApproval::with(['approver', 'workflow'])
            ->where('batch_id', $batch->id)
            ->where('status', 'PENDING')
            ->orderBy('step_order', 'asc')
            ->firstOrFail();

        $perm = $this->evaluateStepPermission($actor, $batch, $currentApproval);
        if (!$perm['allowed']) {
            throw new \RuntimeException($perm['reason']);
        }

        return DB::transaction(function () use ($batch, $currentApproval, $actor, $comment) {
            $currentApproval->update([
                'status' => 'REJECTED',
                'approver_id' => $actor->id,
                'comment' => $comment,
                'action_at' => now(),
            ]);

            TwOwePaperApproval::where('batch_id', $batch->id)
                ->where('status', 'PENDING')
                ->update(['status' => 'CANCELLED', 'action_at' => now()]);

            $batch->update([
                'status' => 'rejected',
                'current_step_order' => null,
                'comment' => $comment,
            ]);

            $requester = User::find($batch->requested_by);
            $this->sendApprovalMail($batch->fresh(['requester']), $currentApproval, $requester, 'rejected');

            return $batch->fresh(['items.meter.user', 'approvals.approver', 'workflow', 'requester']);
        });
    }

    public function markPrintedAndSyncCutmeter(TwOwePaperBatch $batch): void
    {
        if (in_array($batch->status, ['approved', 'printed'], true)) {
            $batch->update([
                'status' => 'printed',
                'printed_at' => $batch->printed_at ?? now(),
            ]);
        }

        foreach ($batch->items as $item) {
            try {
                $invoiceIds = is_array($item->invoice_ids) ? $item->invoice_ids : [];
                if (!empty($invoiceIds) && Schema::hasColumn('tw_invoice', 'printed_time')) {
                    TwInvoice::whereIn('id', $invoiceIds)->increment('printed_time');
                }

                if ($item->months_count > 0 && Schema::hasTable('tw_cutmeter')) {
                    $existing = TwCutmeter::where('meter_id_fk', $item->meter_id_fk)
                        ->whereIn('status', ['pending', 'pending_approval', 'approved', 'cutmeter'])
                        ->first();
                    if ($existing) {
                        $existing->update(['warning_print' => ((int) $existing->warning_print) + 1]);
                    }
                }
            } catch (\Throwable $e) {
                // ignore non-critical tracking errors
            }
        }
    }

    public function buildRenderItems(TwOwePaperBatch $batch, ?Organization $org = null): array
    {
        $org = $org ?? Organization::on('envsogo_main')->with(['provinces', 'districts', 'tambons', 'zones', 'orgType'])->find($batch->org_id_fk);
        $items = [];

        foreach ($batch->items as $item) {
            $meter = TwMeterInfos::with(['user.user_zone', 'undertake_zone', 'undertake_subzone', 'meter_type'])
                ->where('meter_id', $item->meter_id_fk)
                ->first();

            $invoiceIds = is_array($item->invoice_ids) ? $item->invoice_ids : [];
            $invoices = !empty($invoiceIds)
                ? TwInvoice::whereIn('id', $invoiceIds)->with('invoice_period.budgetyear')->orderBy('inv_period_id_fk', 'asc')->get()
                : collect();

            $latest = $invoices->last();
            $recordedAt = $latest?->meter_recorded_at ?? $latest?->updated_at ?? $latest?->created_at ?? $batch->notice_date;
            $oweSum = $invoices->isNotEmpty() ? (float) $invoices->sum('totalpaid') : (float) $item->total_amount;

            $qrBuilt = PaymentQrBuilder::buildFromOrganization($org, [
                'meter_id' => $item->meter_id_fk,
                'meternumber' => $meter?->meternumber ?? $item->meter_id_fk,
                'user_id' => $meter?->user_id ?? '',
                'invoice_id' => $latest?->id ?? 0,
                'acc_trans_id_fk' => $latest?->acc_trans_id_fk ?? 0,
                'inv_no' => $latest?->inv_no ?? '',
                'inv_period_id' => $latest?->inv_period_id_fk ?? '',
            ], $oweSum);

            if (!empty($qrBuilt['enabled']) && !empty($qrBuilt['payload'])) {
                $qrcodeStr = $qrBuilt['payload'];
            } else {
                $init = '000000000000000000';
                $meterStr = substr($init, strlen((string) $item->meter_id_fk)) . $item->meter_id_fk;
                $accStr = substr($init, strlen((string) ($latest?->acc_trans_id_fk ?? 0))) . ($latest?->acc_trans_id_fk ?? 0);
                $paidVal = str_replace(['.', ','], '', number_format($oweSum, 2));
                $billerId = preg_replace('/\D+/', '', (string) ($org?->payment_qr_id ?? '')) ?: '099400035262000';
                $qrcodeStr = "|{$billerId}\n{$meterStr}\n{$accStr}\n{$paidVal}";
            }

            $periodBreakdown = $invoices->isNotEmpty()
                ? $invoices->map(fn ($inv) => [
                    'invoice_ref' => TwInvoice::formatInvoiceRef($inv),
                    'period_name' => (string) ($inv->invoice_period->inv_p_name ?? '-'),
                    'amount' => (float) $inv->totalpaid,
                ])->values()->all()
                : (is_array($item->period_breakdown) ? $item->period_breakdown : []);

            $items[] = [
                'res' => $invoices->values(),
                'period_breakdown' => $periodBreakdown,
                'meter' => $meter,
                'latest' => $latest,
                'meter_recorded_at' => $recordedAt,
                'owe_sum' => $oweSum,
                'qrcode' => $qrcodeStr,
            ];
        }

        return $items;
    }

    private function seedApprovals(TwOwePaperBatch $batch, ApprovalWorkflow $workflow, int $orgId): ?TwOwePaperApproval
    {
        TwOwePaperApproval::where('batch_id', $batch->id)->delete();
        $signatoryService = new DocumentSignatoryService();

        $firstApproval = null;
        foreach ($workflow->steps->sortBy('step_order') as $step) {
            $approverId = $signatoryService->findApproverIdForStep($orgId, $step);
            $stepLabel = trim((string) ($step->action_label ?? ''))
                ?: ($step->role_name ?: ($step->specificUser ? trim(($step->specificUser->firstname ?? '') . ' ' . ($step->specificUser->lastname ?? '')) : 'ผู้อนุมัติขั้นที่ ' . $step->step_order));

            $row = TwOwePaperApproval::create([
                'batch_id' => $batch->id,
                'approval_workflow_id' => $workflow->id,
                'step_order' => (int) $step->step_order,
                'step_name' => $stepLabel,
                'approver_id' => $approverId ?: null,
                'status' => 'PENDING',
            ]);

            if (!$firstApproval) {
                $firstApproval = $row->load('approver');
            }
        }

        return $firstApproval;
    }

    private function sendApprovalMail(TwOwePaperBatch $batch, ?TwOwePaperApproval $step, ?User $recipient, string $mailType): void
    {
        if (!$recipient || empty($recipient->email)) {
            return;
        }
        try {
            Mail::to($recipient->email)->send(new OwePaperApprovalMail($batch, $step, $recipient, $mailType));
        } catch (\Throwable $e) {
            Log::warning('ส่งอีเมลแจ้งเตือนใบแจ้งเตือนค้างชำระไม่สำเร็จ: ' . $e->getMessage(), [
                'batch_id' => $batch->id,
                'recipient_email' => $recipient->email,
            ]);
        }
    }
}
