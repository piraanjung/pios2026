<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\InvTransactionApprovals;
use App\Models\Tabwater\TwAccTransactions;
use App\Models\Tabwater\TwAdjustmentAuditLog;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwInvoiceAdjustmentRequest;
use App\Models\Tabwater\TwMeterInfos;
use App\Services\DocumentSignatoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceAdjustmentController extends Controller
{
    protected function getOrgId(): int
    {
        return (int) (session('active_org_id') ?? (Auth::check() ? Auth::user()->org_id_fk : null) ?? 1);
    }

    /**
     * ดึงสายงานอนุมัติที่องค์กรตั้งไว้สำหรับการแก้ไขบิล/มิเตอร์ประปา
     */
    public function resolveOrgWorkflow(int $orgId): ?ApprovalWorkflow
    {
        $cfg = (new DocumentSignatoryService())->resolveWorkflowConfig($orgId, 'invoice_adjust');
        if ($cfg['workflow']) {
            return $cfg['workflow'];
        }

        return ApprovalWorkflow::with(['steps' => function ($q) {
            $q->orderBy('step_order', 'asc')->with('specificUser');
        }])->where('org_id_fk', $orgId)
            ->where('is_active', 1)
            ->whereHas('steps')
            ->orderBy('id', 'asc')
            ->first();
    }

    /**
     * ตรวจสอบสิทธิ์ผู้ใช้งานต่อสเต็ปปัจจุบัน + กฎห้ามอนุมัติคำขอตนเอง
     */
    public function evaluateStepPermission($user, TwInvoiceAdjustmentRequest $adj, ?InvTransactionApprovals $currentApproval, ?ApprovalWorkflowStep $wfStep): array
    {
        if (!$user) {
            return ['allowed' => false, 'reason' => 'กรุณาเข้าสู่ระบบ'];
        }
        if (!$currentApproval || !in_array($adj->status, ['pending', 'in_review'], true)) {
            return ['allowed' => false, 'reason' => 'คำขอนี้ดำเนินการเสร็จสิ้นหรือถูกปิดไปแล้ว'];
        }
        if ((int) $adj->requested_by === (int) $user->id) {
            return ['allowed' => false, 'reason' => 'ห้ามผู้ยื่นคำขอกดอนุมัติคำขอของตนเอง (หลักการแบ่งแยกหน้าที่)'];
        }
        if (!$user->hasRole('Super Admin') && (int) $user->org_id_fk !== (int) $adj->org_id_fk) {
            return ['allowed' => false, 'reason' => 'คุณไม่มีสิทธิ์ดำเนินการข้ามองค์กร'];
        }

        if ($wfStep) {
            if (!empty($wfStep->specific_user_id)) {
                if ((int) $wfStep->specific_user_id === (int) $user->id) {
                    return ['allowed' => true, 'reason' => ''];
                }
                if ($user->hasRole('Super Admin')) {
                    return ['allowed' => true, 'reason' => ''];
                }
                return ['allowed' => false, 'reason' => 'รอผู้อนุมัติที่ระบุตัวบุคคลในขั้นตอนที่ ' . $wfStep->step_order];
            }

            if (!empty($wfStep->role_name)) {
                if ($user->hasRole($wfStep->role_name) || $user->hasRole('Super Admin')) {
                    return ['allowed' => true, 'reason' => ''];
                }
                return ['allowed' => false, 'reason' => "ต้องมีสิทธิ์ Role '{$wfStep->role_name}' เพื่ออนุมัติขั้นตอนที่ {$wfStep->step_order}"];
            }
        }

        if ($user->hasRole('Admin') || $user->hasRole('Super Admin')) {
            return ['allowed' => true, 'reason' => ''];
        }

        return ['allowed' => false, 'reason' => 'คุณไม่มีสิทธิ์อนุมัติในขั้นตอนนี้'];
    }

    /**
     * ศูนย์อนุมัติคำขอปรับปรุงมิเตอร์ / บิลประปา และบันทึก Audit Log
     */
    public function index(Request $request)
    {
        $orgId = $this->getOrgId();
        $user = Auth::user();
        $statusFilter = $request->query('status', 'open');

        $query = TwInvoiceAdjustmentRequest::with([
            'meter.user',
            'targetInvoice.invoice_period',
            'accTransaction',
            'requester',
            'workflow.steps',
            'approvalSteps',
        ])->orderBy('id', 'desc');

        if ($statusFilter === 'open') {
            $query->whereIn('status', ['pending', 'in_review']);
        } elseif ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $requests = $query->paginate(20)->withQueryString();

        // คำนวณว่าคำขอไหนที่ผู้ใช้คนปัจจุบันกดอนุมัติได้ในขั้นตอนนี้
        foreach ($requests as $req) {
            $currentApp = $req->approvalSteps->firstWhere('status', 'PENDING');
            $wfStep = $req->workflow?->steps?->firstWhere('step_order', $currentApp?->step_order);
            $perm = $this->evaluateStepPermission($user, $req, $currentApp, $wfStep);
            $req->setAttribute('can_current_user_act', $perm['allowed']);
            $req->setAttribute('act_block_reason', $perm['reason']);
        }

        $orgWorkflows = ApprovalWorkflow::withCount('steps')
            ->where('org_id_fk', $orgId)
            ->where('is_active', 1)
            ->get();
        $org = Organization::find($orgId);
        $activeWorkflow = $this->resolveOrgWorkflow($orgId);

        $auditLogs = TwAdjustmentAuditLog::with('actor')
            ->where('org_id_fk', $orgId)
            ->orderBy('id', 'desc')
            ->limit(25)
            ->get();

        return view('tabwater.adjustments.index', compact(
            'requests',
            'statusFilter',
            'orgWorkflows',
            'org',
            'activeWorkflow',
            'auditLogs'
        ));
    }

    /**
     * รายละเอียดคำขอปรับปรุง + ไทม์ไลน์การอนุมัติ + ฟอร์มอนุมัติ/ตีกลับ
     */
    public function show($id)
    {
        $user = Auth::user();
        $adj = TwInvoiceAdjustmentRequest::with([
            'meter.user',
            'targetInvoice.invoice_period',
            'accTransaction.cashier_info',
            'requester',
            'approver',
            'rejecter',
            'workflow.steps.specificUser',
            'approvalSteps.approver',
            'auditLogs.actor',
        ])->findOrFail($id);

        $currentApp = $adj->approvalSteps->firstWhere('status', 'PENDING');
        $wfStep = $adj->workflow?->steps?->firstWhere('step_order', $currentApp?->step_order);
        $permission = $this->evaluateStepPermission($user, $adj, $currentApp, $wfStep);

        $docSigService = new DocumentSignatoryService();
        $reqUser = $adj->requester;
        $reqName = $reqUser ? trim(($reqUser->prefix ?? '') . ($reqUser->firstname ?? '') . ' ' . ($reqUser->lastname ?? '')) : '';
        $documentSignatories = $docSigService->resolveDocumentSignatories((int) $adj->org_id_fk, 'invoice_adjust', [
            'requester' => [
                'name' => $reqName,
                'position' => '',
                'signature_img' => $reqUser?->signature_img ?? null,
                'date_text' => $docSigService->formatThaiShortDate($adj->created_at),
            ],
            'approvals' => $adj->approvalSteps,
            'is_approved' => ($adj->status === 'approved'),
        ]);

        return view('tabwater.adjustments.show', compact('adj', 'currentApp', 'wfStep', 'permission', 'documentSignatories'));
    }

    /**
     * บันทึกคำขอแก้ไขมิเตอร์ / ปรับปรุงบิล (ยังไม่แก้ตัวเลขจริงจนกว่าสายงานจะอนุมัติครบ)
     */
    public function store(Request $request)
    {
        $orgId = $this->getOrgId();
        $user = Auth::user();

        $d = $request->validate([
            'target_invoice_id' => 'required|integer|exists:tw_invoice,id',
            'adjustment_mode'   => 'required|in:unpaid_direct,baseline_reset,credit_carry,void_reissue',
            'new_lastmeter'     => 'required|integer|min:0',
            'new_currentmeter'  => 'required|integer|min:0|gte:new_lastmeter',
            'reason'            => 'required|string|min:5|max:1000',
            'evidence_photo'    => 'nullable|image|max:5120',
        ], [
            'new_currentmeter.gte' => 'เลขมิเตอร์หลังจดใหม่ต้องมากกว่าหรือเท่ากับเลขก่อนจดใหม่',
            'reason.min'           => 'กรุณาระบุเหตุผลการขอแก้ไขอย่างน้อย 5 ตัวอักษร',
        ]);

        $workflow = $this->resolveOrgWorkflow($orgId);
        if (!$workflow || $workflow->steps->isEmpty()) {
            return back()->with('error', 'องค์กรนี้ยังไม่ได้ตั้งค่า "สายงานอนุมัติ (Approval Workflow)" ที่มีขั้นตอนอนุมัติ กรุณาตั้งค่าสายงานอนุมัติก่อน');
        }

        $targetInvoice = TwInvoice::with(['invoice_period', 'tw_acc_transactions'])
            ->where('id', $d['target_invoice_id'])
            ->firstOrFail();

        $meter = TwMeterInfos::where('meter_id', $targetInvoice->meter_id_fk)->firstOrFail();

        // ป้องกันการยื่นคำขอซ้ำระหว่างที่ยังมีคำขอรออนุมัติบนบิลเดียวกัน
        $existingOpen = TwInvoiceAdjustmentRequest::where('target_invoice_id', $targetInvoice->id)
            ->whereIn('status', ['pending', 'in_review'])
            ->first();
        if ($existingOpen) {
            return back()->with('error', "บิลนี้มีคำขอปรับปรุงรหัส {$existingOpen->request_no} กำลังรออนุมัติอยู่แล้ว");
        }

        $isPaid = ($targetInvoice->status === 'paid');
        if ($isPaid && $d['adjustment_mode'] === 'unpaid_direct') {
            return back()->with('error', 'บิลที่ชำระเงินแล้วไม่สามารถแก้ตรงได้ ต้องเลือกวิธี ปรับฐาน / ยกเครดิต / ยกเลิกใบเสร็จ');
        }
        if (!$isPaid && $d['adjustment_mode'] !== 'unpaid_direct') {
            return back()->with('error', 'บิลที่ยังไม่ชำระให้ใช้โหมดแก้ไขบิลยังไม่ชำระ');
        }
        if ($d['adjustment_mode'] === 'void_reissue' && empty($targetInvoice->acc_trans_id_fk)) {
            return back()->with('error', 'ไม่พบเลขที่รายการรับเงิน (tw_acc_transactions) สำหรับบิลนี้');
        }

        // หาบิลถัดไปที่ยังไม่ชำระ (จำเป็นสำหรับ baseline_reset / credit_carry)
        $nextUnpaidInvoice = TwInvoice::where('meter_id_fk', $meter->meter_id)
            ->where('id', '>', $targetInvoice->id)
            ->whereIn('status', ['init', 'invoice', 'owe'])
            ->orderBy('id', 'asc')
            ->first();

        if ($d['adjustment_mode'] === 'credit_carry' && !$nextUnpaidInvoice) {
            return back()->with('error', 'ไม่พบบิลรอบถัดไปที่ยังไม่ชำระเพื่อยกส่วนต่างไปหัก/บวก กรุณารอเปิดรอบบิลใหม่ หรือเลือก "ยกเลิกใบเสร็จเดิม"');
        }

        $newLast = (int) $d['new_lastmeter'];
        $newCurr = (int) $d['new_currentmeter'];
        $recalc = UserMeterInfosController::calculateChargesForReading($meter, $newLast, $newCurr);

        $oldTotal = (float) $targetInvoice->totalpaid;
        $diffUnits = $recalc['water_used'] - (int) $targetInvoice->water_used;
        $diffAmount = round($recalc['totalpaid'] - $oldTotal, 2);

        $photoPath = null;
        if ($request->hasFile('evidence_photo')) {
            $dir = public_path('storage/adjustments');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $request->file('evidence_photo');
            $filename = 'adj_' . $orgId . '_' . $meter->meter_id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $photoPath = 'storage/adjustments/' . $filename;
        }

        $beforeSnapshot = [
            'target_invoice' => [
                'id'            => $targetInvoice->id,
                'inv_no'        => $targetInvoice->full_inv_no ?? $targetInvoice->inv_no,
                'period_name'   => $targetInvoice->invoice_period?->inv_p_name,
                'status'        => $targetInvoice->status,
                'lastmeter'     => (int) $targetInvoice->lastmeter,
                'currentmeter'  => (int) $targetInvoice->currentmeter,
                'water_used'    => (int) $targetInvoice->water_used,
                'paid'          => (float) $targetInvoice->paid,
                'reserve_meter' => (float) $targetInvoice->reserve_meter,
                'vat'           => (float) $targetInvoice->vat,
                'totalpaid'     => (float) $targetInvoice->totalpaid,
                'acc_trans_id'  => $targetInvoice->acc_trans_id_fk,
            ],
            'acc_transaction' => $targetInvoice->tw_acc_transactions ? [
                'id'           => $targetInvoice->tw_acc_transactions->id,
                'totalpaidsum' => (float) $targetInvoice->tw_acc_transactions->totalpaidsum,
                'status'       => $targetInvoice->tw_acc_transactions->status,
            ] : null,
            'next_invoice' => $nextUnpaidInvoice ? [
                'id'               => $nextUnpaidInvoice->id,
                'lastmeter'        => (int) $nextUnpaidInvoice->lastmeter,
                'currentmeter'     => (int) $nextUnpaidInvoice->currentmeter,
                'previous_balance' => (float) ($nextUnpaidInvoice->previous_balance ?? 0),
                'totalpaid'        => (float) $nextUnpaidInvoice->totalpaid,
                'status'           => $nextUnpaidInvoice->status,
            ] : null,
            'meter_last_recording' => (int) $meter->last_meter_recording,
        ];

        $afterSnapshot = [
            'new_lastmeter'     => $newLast,
            'new_currentmeter'  => $newCurr,
            'new_water_used'    => $recalc['water_used'],
            'new_paid'          => $recalc['paid'],
            'new_reserve_meter' => $recalc['reserve_meter'],
            'new_vat'           => $recalc['vat'],
            'new_totalpaid'     => $recalc['totalpaid'],
            'diff_units'        => $diffUnits,
            'diff_amount'       => $diffAmount,
        ];

        $adj = DB::transaction(function () use ($orgId, $user, $meter, $targetInvoice, $workflow, $d, $photoPath, $beforeSnapshot, $afterSnapshot) {
            $firstStep = $workflow->steps->sortBy('step_order')->first();
            $reqNo = 'ADJ-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));

            $adj = TwInvoiceAdjustmentRequest::create([
                'request_no'         => $reqNo,
                'org_id_fk'          => $orgId,
                'meter_id_fk'        => $meter->meter_id,
                'target_invoice_id'  => $targetInvoice->id,
                'acc_trans_id_fk'    => $targetInvoice->acc_trans_id_fk,
                'adjustment_mode'    => $d['adjustment_mode'],
                'workflow_id_fk'     => $workflow->id,
                'current_step_order' => $firstStep->step_order,
                'status'             => 'in_review',
                'before_snapshot'    => $beforeSnapshot,
                'after_snapshot'     => $afterSnapshot,
                'reason'             => $d['reason'],
                'evidence_photo'     => $photoPath,
                'requested_by'       => $user->id,
            ]);

            foreach ($workflow->steps->sortBy('step_order') as $step) {
                InvTransactionApprovals::create([
                    'ref_no'               => $reqNo,
                    'module_name'          => 'tabwater_invoice_adjust',
                    'approval_workflow_id' => $workflow->id,
                    'step_order'           => $step->step_order,
                    'approver_id'          => $step->specific_user_id ?? 0,
                    'status'               => 'PENDING',
                    'comment'              => null,
                    'action_at'            => null,
                ]);
            }

            TwAdjustmentAuditLog::create([
                'org_id_fk'             => $orgId,
                'adjustment_request_id' => $adj->id,
                'request_no'            => $reqNo,
                'meter_id_fk'           => $meter->meter_id,
                'invoice_id_fk'         => $targetInvoice->id,
                'acc_trans_id_fk'       => $targetInvoice->acc_trans_id_fk,
                'action'                => 'submitted',
                'step_order'            => $firstStep->step_order,
                'actor_id'              => $user->id,
                'ip_address'            => request()->ip(),
                'before_data'           => $beforeSnapshot,
                'after_data'            => $afterSnapshot,
                'remark'                => $d['reason'],
                'created_at'            => now(),
            ]);

            return $adj;
        });

        return redirect()->route('tabwater.adjustments.show', $adj->id)
            ->with('success', "ส่งคำขอปรับปรุง {$adj->request_no} เข้าสายงานอนุมัติ \"{$workflow->name}\" เรียบร้อยแล้ว");
    }

    /**
     * อนุมัติ หรือ ปฏิเสธ/ตีกลับ ในขั้นตอนปัจจุบันของสายงานอนุมัติ
     */
    public function approveStep(Request $request, $id)
    {
        $d = $request->validate([
            'decision' => 'required|in:approved,rejected',
            'comment'  => 'nullable|string|max:1000',
        ]);

        if ($d['decision'] === 'rejected' && empty(trim((string) ($d['comment'] ?? '')))) {
            return back()->with('error', 'กรุณาระบุเหตุผลในการไม่อนุมัติ/ตีกลับคำขอ');
        }

        $user = Auth::user();

        return DB::transaction(function () use ($id, $d, $user, $request) {
            $adj = TwInvoiceAdjustmentRequest::with(['workflow.steps'])
                ->lockForUpdate()
                ->findOrFail($id);

            $currentApproval = InvTransactionApprovals::where('ref_no', $adj->request_no)
                ->where('module_name', 'tabwater_invoice_adjust')
                ->where('status', 'PENDING')
                ->orderBy('step_order', 'asc')
                ->lockForUpdate()
                ->first();

            $wfStep = $adj->workflow?->steps?->firstWhere('step_order', $currentApproval?->step_order);
            $perm = $this->evaluateStepPermission($user, $adj, $currentApproval, $wfStep);
            if (!$perm['allowed']) {
                return back()->with('error', $perm['reason']);
            }

            $isApproved = ($d['decision'] === 'approved');
            $currentApproval->update([
                'approver_id' => $user->id,
                'status'      => $isApproved ? 'APPROVED' : 'REJECTED',
                'comment'     => $d['comment'] ?? null,
                'action_at'   => now(),
            ]);

            if (!$isApproved) {
                $adj->update([
                    'status'        => 'rejected',
                    'rejected_by'   => $user->id,
                    'rejected_at'   => now(),
                    'reject_reason' => $d['comment'],
                ]);

                TwAdjustmentAuditLog::create([
                    'org_id_fk'             => $adj->org_id_fk,
                    'adjustment_request_id' => $adj->id,
                    'request_no'            => $adj->request_no,
                    'meter_id_fk'           => $adj->meter_id_fk,
                    'invoice_id_fk'         => $adj->target_invoice_id,
                    'acc_trans_id_fk'       => $adj->acc_trans_id_fk,
                    'action'                => 'rejected',
                    'step_order'            => $currentApproval->step_order,
                    'actor_id'              => $user->id,
                    'ip_address'            => $request->ip(),
                    'before_data'           => $adj->before_snapshot,
                    'after_data'            => $adj->after_snapshot,
                    'remark'                => $d['comment'],
                    'created_at'            => now(),
                ]);

                return back()->with('success', "ตีกลับคำขอ {$adj->request_no} เรียบร้อยแล้ว (ข้อมูลบิลเดิมไม่ถูกเปลี่ยนแปลง)");
            }

            // เช็กว่ายังมีขั้นตอนถัดไปอีกหรือไม่
            $nextApproval = InvTransactionApprovals::where('ref_no', $adj->request_no)
                ->where('module_name', 'tabwater_invoice_adjust')
                ->where('step_order', '>', $currentApproval->step_order)
                ->where('status', 'PENDING')
                ->orderBy('step_order', 'asc')
                ->first();

            if ($nextApproval) {
                $adj->update([
                    'current_step_order' => $nextApproval->step_order,
                    'status'             => 'in_review',
                ]);

                TwAdjustmentAuditLog::create([
                    'org_id_fk'             => $adj->org_id_fk,
                    'adjustment_request_id' => $adj->id,
                    'request_no'            => $adj->request_no,
                    'meter_id_fk'           => $adj->meter_id_fk,
                    'invoice_id_fk'         => $adj->target_invoice_id,
                    'acc_trans_id_fk'       => $adj->acc_trans_id_fk,
                    'action'                => 'step_approved',
                    'step_order'            => $currentApproval->step_order,
                    'actor_id'              => $user->id,
                    'ip_address'            => $request->ip(),
                    'remark'                => $d['comment'] ?? "อนุมัติขั้นตอนที่ {$currentApproval->step_order}",
                    'created_at'            => now(),
                ]);

                return back()->with('success', "อนุมัติขั้นตอนที่ {$currentApproval->step_order} แล้ว ส่งต่อขั้นตอนที่ {$nextApproval->step_order}");
            }

            // ขั้นตอนสุดท้ายผ่านแล้ว -> ลงมือปรับฐานข้อมูลจริงแบบ Atomic
            try {
                $executionSummary = $this->applyApprovedAdjustment($adj, $user);
            } catch (\RuntimeException $ex) {
                throw $ex;
            }

            $adj->update([
                'status'      => 'approved',
                'approved_by' => $user->id,
                'approved_at' => now(),
            ]);

            TwAdjustmentAuditLog::create([
                'org_id_fk'             => $adj->org_id_fk,
                'adjustment_request_id' => $adj->id,
                'request_no'            => $adj->request_no,
                'meter_id_fk'           => $adj->meter_id_fk,
                'invoice_id_fk'         => $adj->target_invoice_id,
                'acc_trans_id_fk'       => $adj->acc_trans_id_fk,
                'action'                => 'final_approved',
                'step_order'            => $currentApproval->step_order,
                'actor_id'              => $user->id,
                'ip_address'            => $request->ip(),
                'before_data'           => $adj->before_snapshot,
                'after_data'            => $executionSummary,
                'remark'                => $d['comment'] ?? 'อนุมัติครบทุกขั้นตอนและปรับปรุงฐานข้อมูลสำเร็จ',
                'created_at'            => now(),
            ]);

            return back()->with('success', "อนุมัติครบทุกขั้นตอนสำหรับ {$adj->request_no} และปรับปรุงข้อมูลเรียบร้อยแล้ว");
        });
    }

    /**
     * ยกเลิกคำขอที่ยังไม่อนุมัติ (ทำได้เฉพาะผู้ยื่นคำขอเอง)
     */
    public function cancel(Request $request, $id)
    {
        $user = Auth::user();
        $adj = TwInvoiceAdjustmentRequest::findOrFail($id);

        if ((int) $adj->requested_by !== (int) $user->id && !$user->hasRole('Super Admin')) {
            return back()->with('error', 'ยกเลิกได้เฉพาะผู้ยื่นคำขอเท่านั้น');
        }
        if (!in_array($adj->status, ['pending', 'in_review'], true)) {
            return back()->with('error', 'คำขอนี้ดำเนินการเสร็จสิ้นไปแล้ว ไม่สามารถยกเลิกได้');
        }

        DB::transaction(function () use ($adj, $user, $request) {
            $adj->update(['status' => 'cancelled']);
            InvTransactionApprovals::where('ref_no', $adj->request_no)
                ->where('module_name', 'tabwater_invoice_adjust')
                ->where('status', 'PENDING')
                ->update(['status' => 'REJECTED', 'comment' => 'ผู้ยื่นขอยกเลิกคำขอ', 'action_at' => now()]);

            TwAdjustmentAuditLog::create([
                'org_id_fk'             => $adj->org_id_fk,
                'adjustment_request_id' => $adj->id,
                'request_no'            => $adj->request_no,
                'meter_id_fk'           => $adj->meter_id_fk,
                'invoice_id_fk'         => $adj->target_invoice_id,
                'acc_trans_id_fk'       => $adj->acc_trans_id_fk,
                'action'                => 'cancelled',
                'actor_id'              => $user->id,
                'ip_address'            => $request->ip(),
                'remark'                => 'ผู้ยื่นยกเลิกคำขอระหว่างรออนุมัติ',
                'created_at'            => now(),
            ]);
        });

        return redirect()->route('tabwater.adjustments.index')
            ->with('success', "ยกเลิกคำขอ {$adj->request_no} เรียบร้อยแล้ว");
    }

    /**
     * ประมวลผลการปรับฐานข้อมูลจริงเมื่อผ่านอนุมัติครบทุกขั้นแล้ว
     */
    protected function applyApprovedAdjustment(TwInvoiceAdjustmentRequest $adj, $approver): array
    {
        $targetInvoice = TwInvoice::lockForUpdate()->findOrFail($adj->target_invoice_id);
        $meter = TwMeterInfos::where('meter_id', $adj->meter_id_fk)->lockForUpdate()->firstOrFail();

        $beforeTarget = $adj->before_snapshot['target_invoice'] ?? [];
        if (($beforeTarget['status'] ?? null) !== $targetInvoice->status) {
            throw new \RuntimeException('สถานะบิลเปลี่ยนไปจากตอนยื่นคำขอแล้ว กรุณาปฏิเสธคำขอนี้และยื่นใหม่');
        }

        $after = $adj->after_snapshot;
        $newLast = (int) $after['new_lastmeter'];
        $newCurr = (int) $after['new_currentmeter'];
        $recalc = UserMeterInfosController::calculateChargesForReading($meter, $newLast, $newCurr);
        $diffAmount = (float) ($after['diff_amount'] ?? ($recalc['totalpaid'] - (float) $targetInvoice->totalpaid));

        $mode = $adj->adjustment_mode;

        if ($mode === 'unpaid_direct') {
            $targetInvoice->lastmeter     = $newLast;
            $targetInvoice->currentmeter  = $newCurr;
            $targetInvoice->water_used    = $recalc['water_used'];
            $targetInvoice->paid          = $recalc['paid'];
            $targetInvoice->reserve_meter = $recalc['reserve_meter'];
            $targetInvoice->vat           = $recalc['vat'];
            $targetInvoice->totalpaid     = $recalc['totalpaid'] + (float) ($targetInvoice->previous_balance ?? 0);
            $targetInvoice->inv_type      = $recalc['water_used'] > 0 ? 'u' : 'r';
            if ($targetInvoice->status === 'init') {
                $targetInvoice->status = 'invoice';
            }
            $targetInvoice->comment    = trim(($targetInvoice->comment ? $targetInvoice->comment . ' | ' : '') . "[{$adj->request_no}] แก้ไขเลขมิเตอร์ตามอนุมัติ");
            $targetInvoice->updated_at = now();
            $targetInvoice->save();

            $this->cascadeSubsequentUnpaidInvoices($meter, $targetInvoice->id, $newCurr, $adj->request_no);
        } elseif ($mode === 'baseline_reset') {
            // คงยอดเงินใน tw_acc_transactions และบิลเดิมไว้ 100% เพื่อไม่ให้กระทบรายงานบัญชีเก่าที่ปิดไปแล้ว
            $targetInvoice->comment = trim(($targetInvoice->comment ? $targetInvoice->comment . ' | ' : '') . "[{$adj->request_no}] ปรับฐานมิเตอร์รอบถัดไปเป็น {$newCurr} (คงใบเสร็จเดิม)");
            $targetInvoice->save();

            $this->cascadeSubsequentUnpaidInvoices($meter, $targetInvoice->id, $newCurr, $adj->request_no, null, true);
        } elseif ($mode === 'credit_carry') {
            // คงใบเสร็จเก่าไว้เช่นกัน แต่ยกส่วนต่างเงินไปหัก/บวกในรอบบิลปัจจุบันที่ยังไม่ชำระ
            $targetInvoice->comment = trim(($targetInvoice->comment ? $targetInvoice->comment . ' | ' : '') . "[{$adj->request_no}] ปรับฐานเป็น {$newCurr} และยกส่วนต่าง " . number_format($diffAmount, 2) . ' บ. ไปรอบถัดไป');
            $targetInvoice->save();

            $this->cascadeSubsequentUnpaidInvoices($meter, $targetInvoice->id, $newCurr, $adj->request_no, $diffAmount, true);
        } elseif ($mode === 'void_reissue') {
            // ยกเลิกใบเสร็จเดิม (status = '0' ตาม comment enum '1=active, 0=deleted' โดยไม่ลบ row)
            if ($targetInvoice->acc_trans_id_fk) {
                $acc = TwAccTransactions::lockForUpdate()->find($targetInvoice->acc_trans_id_fk);
                if ($acc) {
                    $acc->status = '0';
                    $acc->updated_at = now();
                    $acc->save();

                    // หากใบเสร็จนั้นเคยรวมจ่ายบิลหลายงวดพร้อมกัน ให้เปิดบิลร่วมใบอื่นกลับเป็นค้างชำระ ('owe') ด้วย
                    TwInvoice::where('acc_trans_id_fk', $acc->id)
                        ->where('id', '!=', $targetInvoice->id)
                        ->update([
                            'acc_trans_id_fk' => null,
                            'status'          => 'owe',
                            'comment'         => "[{$adj->request_no}] เปิดค้างชำระใหม่หลัง Void ใบเสร็จ #{$acc->id}",
                            'updated_at'      => now(),
                        ]);
                }
            }

            $targetInvoice->acc_trans_id_fk = null;
            $targetInvoice->lastmeter       = $newLast;
            $targetInvoice->currentmeter    = $newCurr;
            $targetInvoice->water_used      = $recalc['water_used'];
            $targetInvoice->paid            = $recalc['paid'];
            $targetInvoice->reserve_meter   = $recalc['reserve_meter'];
            $targetInvoice->vat             = $recalc['vat'];
            $targetInvoice->totalpaid       = $recalc['totalpaid'];
            $targetInvoice->inv_type        = $recalc['water_used'] > 0 ? 'u' : 'r';
            $targetInvoice->status          = 'invoice';
            $targetInvoice->comment         = "[{$adj->request_no}] Void ใบเสร็จเดิมและออกบิลใหม่ตามอนุมัติ";
            $targetInvoice->updated_at      = now();
            $targetInvoice->save();

            $this->cascadeSubsequentUnpaidInvoices($meter, $targetInvoice->id, $newCurr, $adj->request_no);
        }

        // อัปเดตเลขมิเตอร์ล่าสุดบนทะเบียนผู้ใช้น้ำให้ตรงกับบิลล่าสุด
        $latestRecorded = TwInvoice::where('meter_id_fk', $meter->meter_id)
            ->where('status', '!=', 'deleted')
            ->orderBy('id', 'desc')
            ->first();

        if ($latestRecorded && $latestRecorded->status !== 'init') {
            $meter->last_meter_recording = (int) $latestRecorded->currentmeter;
        } else {
            $meter->last_meter_recording = $newCurr;
        }
        $meter->save();

        return [
            'mode'                 => $mode,
            'new_lastmeter'        => $newLast,
            'new_currentmeter'     => $newCurr,
            'recalculated'         => $recalc,
            'credit_applied'       => $mode === 'credit_carry' ? $diffAmount : 0,
            'meter_last_recording' => (int) $meter->last_meter_recording,
            'executed_by'          => $approver->id,
        ];
    }

    /**
     * ปรับ lastmeter ของบิลรอบถัดไปที่ยังไม่ชำระอย่างต่อเนื่องทั้งสาย (และใส่ส่วนต่างกรณี credit_carry บนบิลถัดไปใบแรก)
     */
    protected function cascadeSubsequentUnpaidInvoices(
        TwMeterInfos $meter,
        int $afterInvoiceId,
        int $startingLastMeter,
        string $requestNo,
        ?float $creditDeltaOnFirst = null,
        bool $recalcRecordedUnpaid = true
    ): void {
        $nextInvoices = TwInvoice::where('meter_id_fk', $meter->meter_id)
            ->where('id', '>', $afterInvoiceId)
            ->where('status', '!=', 'deleted')
            ->orderBy('id', 'asc')
            ->lockForUpdate()
            ->get();

        $carryLast = $startingLastMeter;
        $appliedCredit = false;

        foreach ($nextInvoices as $idx => $inv) {
            // หยุด cascade หากเจออีกบิลที่ชำระเงินไปแล้ว
            if ($inv->status === 'paid') {
                $carryLast = (int) $inv->currentmeter;
                continue;
            }

            $inv->lastmeter = $carryLast;

            if ($creditDeltaOnFirst !== null && !$appliedCredit) {
                $inv->previous_balance = round((float) ($inv->previous_balance ?? 0) + $creditDeltaOnFirst, 2);
                $appliedCredit = true;
            }

            if ($inv->status !== 'init' && $recalcRecordedUnpaid) {
                $curr = max($carryLast, (int) $inv->currentmeter);
                $calc = UserMeterInfosController::calculateChargesForReading($meter, $carryLast, $curr);
                $inv->currentmeter  = $curr;
                $inv->water_used    = $calc['water_used'];
                $inv->paid          = $calc['paid'];
                $inv->reserve_meter = $calc['reserve_meter'];
                $inv->vat           = $calc['vat'];
                $inv->totalpaid     = max(0, round($calc['totalpaid'] + (float) ($inv->previous_balance ?? 0), 2));
                $carryLast = $curr;
            } else {
                // รอบ init ที่ยังไม่จด
                $inv->totalpaid = max(0, round((float) ($inv->totalpaid ?? 0) + ($appliedCredit && $idx === 0 ? (float) $creditDeltaOnFirst : 0), 2));
            }

            $inv->comment = trim(($inv->comment ? $inv->comment . ' | ' : '') . "[{$requestNo}] ปรับฐานรอบต่อเนื่องอัตโนมัติ");
            $inv->updated_at = now();
            $inv->save();
        }
    }
}
