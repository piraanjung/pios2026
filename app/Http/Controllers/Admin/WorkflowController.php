<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\OrgDocumentWorkflow;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\User;
use Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class WorkflowController extends Controller
{
    protected function resolveOrgId(): int
    {
        return (int) (session('active_org_id') ?? (Auth::check() ? Auth::user()->org_id_fk : null) ?? 1);
    }

    public function index()
    {
        $orgId = $this->resolveOrgId();
        $query = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order'), 'steps.specificUser', 'organization'])->withCount('steps');
        if (!Auth::user()->hasRole('Super Admin')) {
            $query->where('org_id_fk', $orgId);
        }
        $workflows = $query->orderBy('id', 'desc')->get();
        $org = Organization::on('envsogo_main')->find($orgId);
        $orgWorkflows = ApprovalWorkflow::where('org_id_fk', $orgId)->where('is_active', 1)->get();
        $docTypes = OrgDocumentWorkflow::DOC_TYPES;

        $docMappings = collect();
        if (Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            $docMappings = OrgDocumentWorkflow::where('org_id_fk', $orgId)->get()->keyBy('doc_type');
        }

        // Fill display defaults from legacy organization columns if not yet explicitly saved
        $legacyMap = [
            'cutmeter_cut' => ['wf' => $org?->cutmeter_workflow_id, 'req' => (bool) ($org?->cutmeter_require_workflow ?? false)],
            'cutmeter_reconnect' => ['wf' => $org?->cutmeter_workflow_id, 'req' => (bool) ($org?->cutmeter_require_workflow ?? false)],
            'owepaper' => ['wf' => $org?->owepaper_workflow_id, 'req' => (bool) ($org?->owepaper_require_workflow ?? false)],
            'invoice_adjust' => ['wf' => $org?->tabwater_adjust_workflow_id, 'req' => true],
        ];

        $docConfigRows = [];
        foreach ($docTypes as $type => $meta) {
            $saved = $docMappings->get($type);
            $legacy = $legacyMap[$type] ?? ['wf' => null, 'req' => false];
            $docConfigRows[$type] = [
                'meta' => $meta,
                'workflow_id' => $saved ? $saved->workflow_id : $legacy['wf'],
                'require_online_approval' => $saved ? (bool) $saved->require_online_approval : $legacy['req'],
                'include_requester' => $saved ? (bool) $saved->include_requester : (bool) ($meta['default_include_requester'] ?? true),
                'requester_label' => ($saved && trim((string) $saved->requester_label) !== '') ? $saved->requester_label : ($meta['default_requester_label'] ?? 'ผู้จัดทำ'),
                'sign_layout' => $saved?->sign_layout ?: ($meta['default_sign_layout'] ?? 'horizontal'),
            ];
        }

        return view('admin.workflows.index', compact('workflows', 'org', 'orgWorkflows', 'docTypes', 'docConfigRows'));
    }

    public function setTabwaterWorkflow(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $request->validate([
            'tabwater_adjust_workflow_id' => 'nullable|integer|exists:approval_workflows,id',
        ]);

        $wfId = $request->input('tabwater_adjust_workflow_id');
        if ($wfId) {
            $wf = ApprovalWorkflow::where('id', $wfId)->where('org_id_fk', $orgId)->firstOrFail();
            $wfId = $wf->id;
        }

        Organization::on('envsogo_main')->where('id', $orgId)->update(['tabwater_adjust_workflow_id' => $wfId]);

        if (Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            OrgDocumentWorkflow::updateOrCreate(
                ['org_id_fk' => $orgId, 'doc_type' => 'invoice_adjust'],
                [
                    'workflow_id' => $wfId,
                    'require_online_approval' => true,
                    'include_requester' => true,
                    'requester_label' => OrgDocumentWorkflow::DOC_TYPES['invoice_adjust']['default_requester_label'] ?? 'ผู้ยื่นคำขอ',
                    'sign_layout' => 'horizontal',
                    'is_active' => true,
                ]
            );
        }

        return back()->with('success', 'บันทึกสายงานอนุมัติสำหรับการแก้ไขบิล/มิเตอร์ประปาขององค์กรเรียบร้อยแล้ว');
    }

    public function saveDocumentWorkflows(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $validTypes = array_keys(OrgDocumentWorkflow::DOC_TYPES);

        $request->validate([
            'mappings' => 'required|array',
            'mappings.*.workflow_id' => 'nullable|integer|exists:approval_workflows,id',
            'mappings.*.require_online_approval' => 'nullable|boolean',
            'mappings.*.include_requester' => 'nullable|boolean',
            'mappings.*.requester_label' => 'nullable|string|max:120',
            'mappings.*.sign_layout' => 'nullable|in:horizontal,vertical',
        ]);

        if (!Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            return back()->with('error', 'ยังไม่ได้รัน Migration ตาราง org_document_workflows กรุณารัน php artisan migrate ก่อน');
        }

        $orgWorkflowIds = ApprovalWorkflow::where('org_id_fk', $orgId)->pluck('id')->all();
        $mappingsInput = $request->input('mappings', []);

        DB::connection('envsogo_main')->transaction(function () use ($orgId, $validTypes, $mappingsInput, $orgWorkflowIds) {
            $orgUpdates = [];

            foreach ($validTypes as $docType) {
                $row = $mappingsInput[$docType] ?? [];
                $wfId = !empty($row['workflow_id']) ? (int) $row['workflow_id'] : null;
                if ($wfId !== null && !in_array($wfId, $orgWorkflowIds, true)) {
                    abort(403, 'ไม่มีสิทธิ์ผูกสายงานอนุมัติขององค์กรอื่น');
                }

                $meta = OrgDocumentWorkflow::DOC_TYPES[$docType];
                $supportsOnline = !empty($meta['supports_online_approval']);
                $requireOnline = $supportsOnline && !empty($row['require_online_approval']);
                $includeRequester = !empty($row['include_requester']);
                $requesterLabel = trim((string) ($row['requester_label'] ?? ''));
                $signLayout = in_array($row['sign_layout'] ?? '', ['horizontal', 'vertical'], true)
                    ? $row['sign_layout']
                    : ($meta['default_sign_layout'] ?? 'horizontal');

                OrgDocumentWorkflow::updateOrCreate(
                    ['org_id_fk' => $orgId, 'doc_type' => $docType],
                    [
                        'workflow_id' => $wfId,
                        'require_online_approval' => $requireOnline,
                        'include_requester' => $includeRequester,
                        'requester_label' => $requesterLabel !== '' ? $requesterLabel : ($meta['default_requester_label'] ?? null),
                        'sign_layout' => $signLayout,
                        'is_active' => true,
                    ]
                );

                // Keep legacy columns synchronized for backward compatibility
                if ($docType === 'cutmeter_cut') {
                    $orgUpdates['cutmeter_workflow_id'] = $wfId;
                    $orgUpdates['cutmeter_require_workflow'] = $requireOnline;
                } elseif ($docType === 'owepaper') {
                    $orgUpdates['owepaper_workflow_id'] = $wfId;
                    $orgUpdates['owepaper_require_workflow'] = $requireOnline;
                } elseif ($docType === 'invoice_adjust') {
                    $orgUpdates['tabwater_adjust_workflow_id'] = $wfId;
                }
            }

            if (!empty($orgUpdates)) {
                Organization::on('envsogo_main')->where('id', $orgId)->update($orgUpdates);
            }
        });

        return back()->with('success', 'บันทึกการกำหนดสายงานอนุมัติและผู้ลงนามตามประเภทเอกสารเรียบร้อยแล้ว');
    }

    public function create(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $roles = Role::orderBy('name')->get();
        $users = User::where('org_id_fk', $orgId)->orderBy('firstname')->get(['id', 'prefix', 'firstname', 'lastname', 'username']);

        $bindDocType = trim((string) $request->query('doc_type', ''));
        $bindDocMeta = OrgDocumentWorkflow::DOC_TYPES[$bindDocType] ?? null;
        if (!$bindDocMeta) {
            $bindDocType = '';
        }

        return view('admin.workflows.create', compact('roles', 'users', 'bindDocType', 'bindDocMeta'));
    }

    public function store(Request $request)
    {
        $orgId = $this->resolveOrgId();
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('approval_workflows', 'name')->where('org_id_fk', $orgId)],
            'description' => 'nullable|string',
            'bind_doc_type' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.step_order' => 'required|integer|min:1',
            'steps.*.action_label' => 'nullable|string|max:120',
            'steps.*.role_name' => 'nullable|string|max:120',
            'steps.*.specific_user_id' => 'nullable|integer|exists:users,id',
            'steps.*.position_title' => 'nullable|string|max:191',
            'steps.*.signature_mode' => 'nullable|in:after_approve,auto_profile,none',
        ]);

        $hasStepMeta = Schema::hasColumn('approval_workflow_steps', 'action_label');
        $bindDocType = trim((string) $request->input('bind_doc_type', ''));
        $bindDocMeta = OrgDocumentWorkflow::DOC_TYPES[$bindDocType] ?? null;

        DB::beginTransaction();
        try {
            $workflow = ApprovalWorkflow::create([
                'name' => $request->name,
                'org_id_fk' => $orgId,
                'description' => $request->description,
                'is_active' => $request->has('is_active'),
            ]);

            foreach ($request->steps as $stepData) {
                $payload = [
                    'step_order' => (int) $stepData['step_order'],
                    'role_name' => $stepData['role_name'] ?? null,
                    'specific_user_id' => !empty($stepData['specific_user_id']) ? (int) $stepData['specific_user_id'] : null,
                ];
                if ($hasStepMeta) {
                    $payload['action_label'] = trim((string) ($stepData['action_label'] ?? '')) ?: null;
                    $payload['position_title'] = trim((string) ($stepData['position_title'] ?? '')) ?: null;
                    $payload['signature_mode'] = in_array($stepData['signature_mode'] ?? '', ['after_approve', 'auto_profile', 'none'], true)
                        ? $stepData['signature_mode']
                        : 'after_approve';
                }
                $workflow->steps()->create($payload);
            }

            if ($bindDocMeta && Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
                OrgDocumentWorkflow::updateOrCreate(
                    ['org_id_fk' => $orgId, 'doc_type' => $bindDocType],
                    [
                        'workflow_id' => $workflow->id,
                        'require_online_approval' => !empty($bindDocMeta['supports_online_approval']),
                        'include_requester' => !empty($bindDocMeta['default_include_requester']),
                        'requester_label' => $bindDocMeta['default_requester_label'] ?? 'ผู้จัดทำ',
                        'sign_layout' => $bindDocMeta['default_sign_layout'] ?? 'horizontal',
                        'is_active' => true,
                    ]
                );

                if ($bindDocType === 'cutmeter_cut') {
                    Organization::on('envsogo_main')->where('id', $orgId)->update(['cutmeter_workflow_id' => $workflow->id]);
                } elseif ($bindDocType === 'owepaper') {
                    Organization::on('envsogo_main')->where('id', $orgId)->update(['owepaper_workflow_id' => $workflow->id]);
                } elseif ($bindDocType === 'invoice_adjust') {
                    Organization::on('envsogo_main')->where('id', $orgId)->update(['tabwater_adjust_workflow_id' => $workflow->id]);
                }
            }

            DB::commit();
            $successMsg = $bindDocMeta
                ? 'สร้างสายการอนุมัติและผูกกับ "' . $bindDocMeta['label'] . '" เรียบร้อยแล้ว'
                : 'สร้างสายการอนุมัติและขั้นตอนสำเร็จ';
            return redirect()->route('admin.workflows.index')->with('success', $successMsg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(Request $request, $id)
    {
        $orgId = $this->resolveOrgId();
        $workflow = ApprovalWorkflow::with('steps')->findOrFail($id);
        abort_if(!Auth::user()->hasRole('Super Admin') && (int) $workflow->org_id_fk !== $orgId, 403);

        $roles = Role::orderBy('name')->get();
        $users = User::where('org_id_fk', $workflow->org_id_fk)->orderBy('firstname')->get(['id', 'prefix', 'firstname', 'lastname', 'username']);

        $fromDocType = trim((string) $request->query('doc_type', ''));
        $fromDocLabel = OrgDocumentWorkflow::DOC_TYPES[$fromDocType]['label'] ?? null;

        $linkedDocLabels = [];
        if (Schema::connection('envsogo_main')->hasTable('org_document_workflows')) {
            $linkedDocLabels = OrgDocumentWorkflow::where('org_id_fk', $workflow->org_id_fk)
                ->where('workflow_id', $workflow->id)
                ->pluck('doc_type')
                ->map(fn ($type) => OrgDocumentWorkflow::DOC_TYPES[$type]['label'] ?? $type)
                ->values()
                ->all();
        }

        return view('admin.workflows.edit', compact('workflow', 'roles', 'users', 'fromDocLabel', 'linkedDocLabels'));
    }

    public function update(Request $request, $id)
    {
        $orgId = $this->resolveOrgId();
        $workflow = ApprovalWorkflow::findOrFail($id);
        abort_if(!Auth::user()->hasRole('Super Admin') && (int) $workflow->org_id_fk !== $orgId, 403);

        $wfOrgId = (int) $workflow->org_id_fk;
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('approval_workflows', 'name')->where('org_id_fk', $wfOrgId)->ignore($id)],
            'description' => 'nullable|string',
            'steps' => 'required|array|min:1',
            'steps.*.step_order' => 'required|integer|min:1',
            'steps.*.action_label' => 'nullable|string|max:120',
            'steps.*.role_name' => 'nullable|string|max:120',
            'steps.*.specific_user_id' => 'nullable|integer|exists:users,id',
            'steps.*.position_title' => 'nullable|string|max:191',
            'steps.*.signature_mode' => 'nullable|in:after_approve,auto_profile,none',
        ]);

        $hasStepMeta = Schema::hasColumn('approval_workflow_steps', 'action_label');

        DB::beginTransaction();
        try {
            $workflow->update([
                'name' => $request->name,
                'description' => $request->description,
                'is_active' => $request->has('is_active'),
            ]);

            $workflow->steps()->delete();

            foreach ($request->steps as $stepData) {
                $payload = [
                    'step_order' => (int) $stepData['step_order'],
                    'role_name' => $stepData['role_name'] ?? null,
                    'specific_user_id' => !empty($stepData['specific_user_id']) ? (int) $stepData['specific_user_id'] : null,
                ];
                if ($hasStepMeta) {
                    $payload['action_label'] = trim((string) ($stepData['action_label'] ?? '')) ?: null;
                    $payload['position_title'] = trim((string) ($stepData['position_title'] ?? '')) ?: null;
                    $payload['signature_mode'] = in_array($stepData['signature_mode'] ?? '', ['after_approve', 'auto_profile', 'none'], true)
                        ? $stepData['signature_mode']
                        : 'after_approve';
                }
                $workflow->steps()->create($payload);
            }

            DB::commit();
            return redirect()->route('admin.workflows.index')->with('success', 'อัปเดตสายการอนุมัติสำเร็จ');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy($id)
    {
        $orgId = $this->resolveOrgId();
        $workflow = ApprovalWorkflow::findOrFail($id);
        abort_if(!Auth::user()->hasRole('Super Admin') && (int) $workflow->org_id_fk !== $orgId, 403);

        $workflow->delete();

        return redirect()->route('admin.workflows.index')->with('success', 'ลบสายการอนุมัติเรียบร้อยแล้ว');
    }
}
