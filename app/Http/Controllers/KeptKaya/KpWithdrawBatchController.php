<?php

namespace App\Http\Controllers\KeptKaya;

use App\Http\Controllers\Controller;
use App\Models\InvTransactionApprovals;
use App\Models\KeptKaya\KpMoneyRequest;
use App\Models\KeptKaya\KpSetting;
use App\Models\KeptKaya\KpWithdrawBatch;
use App\Services\RecycleWalletService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class KpWithdrawBatchController extends Controller
{
    public function index(RecycleWalletService $walletService, $show_div = "")
    {
        $orgId = $walletService->resolveOrgId();

        // 1. ดึงคำขอถอนเงินที่ค้างอยู่เฉพาะองค์กรนี้
        $pendingRequests = KpMoneyRequest::where('org_id_fk', $orgId)
            ->where('status', 'pending')
            ->whereNull('batch_id_fk')
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();

        $pendingTotalAmount = $pendingRequests->sum('amount');
        $pendingCount = $pendingRequests->count();

        // 2. ดึงรายการ Batch ย้อนหลัง
        $batches = KpWithdrawBatch::where('org_id_fk', $orgId)
            ->with('creator')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $cutoffDay = KpSetting::getValue($orgId, 'cutoff_day', 'FRIDAY');
        $payoutDay = KpSetting::getValue($orgId, 'payout_day', 'TUESDAY');

        return view('keptkayas.batches.index', compact(
            'pendingRequests',
            'pendingTotalAmount',
            'pendingCount',
            'batches',
            'cutoffDay',
            'payoutDay',
            'show_div'
        ));
    }

    public function createBatch(Request $request, RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();
        $userId = Auth::id();

        $pendingRequests = KpMoneyRequest::where('org_id_fk', $orgId)
            ->where('status', 'pending')
            ->whereNull('batch_id_fk')
            ->get();

        if ($pendingRequests->isEmpty()) {
            return back()->with('error', 'ไม่มีรายการถอนเงินค้างชำระสำหรับรวบรวมเป็น Batch');
        }

        $workflow = \App\Models\ApprovalWorkflow::with(['steps' => function ($q) {
            $q->orderBy('step_order', 'asc');
        }])
            ->where('org_id_fk', $orgId)
            ->where('is_active', 1)
            ->first()
            ?? \App\Models\ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order', 'asc')])
                ->where('is_active', 1)
                ->first();

        if (!$workflow || $workflow->steps->isEmpty()) {
            return back()->with('error', 'ไม่พบการตั้งค่าขั้นตอนการอนุมัติ (Approval Workflow) กรุณาตั้งค่า Workflow ก่อนตัดรอบ');
        }

        return DB::transaction(function () use ($orgId, $userId, $pendingRequests, $workflow) {
            $payoutDaySetting = KpSetting::getValue($orgId, 'payout_day', 'TUESDAY');
            $dayConstant = constant("\Carbon\Carbon::" . strtoupper($payoutDaySetting)) ?? Carbon::TUESDAY;
            $payoutDate = now()->next($dayConstant)->toDateString();

            $batchNo = 'BATCH-' . date('YmdHis') . '-' . rand(10, 99);
            $totalAmount = $pendingRequests->sum('amount');
            $totalCount = $pendingRequests->count();

            $batch = KpWithdrawBatch::create([
                'org_id_fk'          => $orgId,
                'batch_no'           => $batchNo,
                'cutoff_date'        => now()->toDateString(),
                'payout_date'        => $payoutDate,
                'total_requests'     => $totalCount,
                'total_amount'       => $totalAmount,
                'status'             => 'in_review',
                'current_step_order' => $workflow->steps->min('step_order') ?? 1,
                'created_by'         => $userId,
            ]);

            KpMoneyRequest::where('org_id_fk', $orgId)
                ->whereIn('id', $pendingRequests->pluck('id'))
                ->update([
                    'batch_id_fk' => $batch->id,
                    'status'      => 'in_review',
                    'payout_date' => $payoutDate,
                ]);

            foreach ($workflow->steps as $step) {
                InvTransactionApprovals::create([
                    'ref_no'               => $batchNo,
                    'module_name'          => 'kept_kaya_withdraw',
                    'approval_workflow_id' => $workflow->id,
                    'step_order'           => $step->step_order,
                    'approver_id'          => $step->specific_user_id ?? $userId,
                    'status'               => 'PENDING',
                    'comment'              => null,
                    'action_at'            => null,
                ]);
            }

            return redirect()->route('keptkayas.batches.show', $batch->id)
                ->with('success', "รวบรวมคำขอถอนเงินจำนวน {$totalCount} รายการ ยอดรวม " . number_format($totalAmount, 2) . " บาท และสร้างรายการเสนออนุมัติเรียบร้อยแล้ว");
        });
    }

    public function show($id, RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();
        $batch = KpWithdrawBatch::where('org_id_fk', $orgId)
            ->with(['requests.user', 'creator'])
            ->findOrFail($id);

        return view('keptkayas.batches.show', compact('batch'));
    }

    public function printReport($id, RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();
        $batch = KpWithdrawBatch::where('org_id_fk', $orgId)
            ->with(['requests.user', 'creator'])
            ->findOrFail($id);

        return view('keptkayas.batches.print_report', compact('batch'));
    }

    public function updateStatus(Request $request, $id, RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();
        $batch = KpWithdrawBatch::where('org_id_fk', $orgId)->with('requests')->findOrFail($id);

        $request->validate([
            'status' => 'required|in:approved,rejected,completed',
        ]);

        DB::transaction(function () use ($batch, $request, $orgId, $walletService) {
            $batch->status = $request->status;
            $batch->save();

            if ($request->status === 'rejected') {
                foreach ($batch->requests as $req) {
                    if (($req->hold_status ?? 'none') === 'held') {
                        $walletService->releaseWithdrawHold(
                            (int) $req->user_id,
                            (int) $orgId,
                            (float) $req->amount,
                            (int) $req->id,
                            (int) Auth::id(),
                            "ปลดอายัดเงินจาก Batch {$batch->batch_no} ที่ไม่อนุมัติ"
                        );
                    }
                    $req->update(['status' => 'rejected', 'hold_status' => 'released']);
                }
            } elseif ($request->status === 'completed') {
                foreach ($batch->requests as $req) {
                    if ($req->status !== 'completed') {
                        $walletService->finalizeWithdrawPayout(
                            (int) $req->user_id,
                            (int) $orgId,
                            (float) $req->amount,
                            (int) $req->id,
                            (int) Auth::id(),
                            ($req->hold_status ?? 'none') === 'held',
                            "จ่ายเงินตาม Batch {$batch->batch_no}"
                        );
                        $req->update([
                            'status'       => 'completed',
                            'hold_status'  => 'completed',
                            'admin_id'     => Auth::id(),
                            'completed_at' => now(),
                        ]);
                    }
                }
            } else {
                KpMoneyRequest::where('batch_id_fk', $batch->id)
                    ->where('org_id_fk', $orgId)
                    ->update(['status' => 'ready']);
            }
        });

        return back()->with('success', 'อัปเดตสถานะชุดเบิกถอนเงินเรียบร้อยแล้ว');
    }

    public function approveStep(Request $request, $batchId, RecycleWalletService $walletService)
    {
        $request->validate([
            'status'  => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);

        $orgId = $walletService->resolveOrgId();
        $user = Auth::user();
        $batch = KpWithdrawBatch::where('org_id_fk', $orgId)->with('requests')->findOrFail($batchId);

        $currentApproval = InvTransactionApprovals::where('ref_no', $batch->batch_no)
            ->where('module_name', 'kept_kaya_withdraw')
            ->where('status', 'PENDING')
            ->orderBy('step_order', 'asc')
            ->first();

        if (!$currentApproval) {
            return back()->with('error', 'ไม่พบรายการที่ต้องอนุมัติ หรือรายการนี้ถูกดำเนินการไปแล้ว');
        }

        if ($currentApproval->approver_id != $user->id && !$user->hasRole('Super Admin')) {
            return back()->with('error', 'คุณไม่มีสิทธิ์อนุมัติในขั้นตอนการอนุมัตินี้');
        }

        return DB::transaction(function () use ($batch, $currentApproval, $request, $user, $orgId, $walletService) {
            $isApproved = ($request->status === 'approved');
            $statusText = $isApproved ? 'APPROVED' : 'REJECTED';

            $currentApproval->update([
                'status'    => $statusText,
                'comment'   => $request->comment,
                'action_at' => now(),
            ]);

            if (!$isApproved) {
                $batch->update(['status' => 'rejected']);

                foreach ($batch->requests as $req) {
                    if (($req->hold_status ?? 'none') === 'held') {
                        $walletService->releaseWithdrawHold(
                            (int) $req->user_id,
                            (int) $orgId,
                            (float) $req->amount,
                            (int) $req->id,
                            (int) $user->id,
                            "ปลดอายัดเงินจาก Batch {$batch->batch_no} ที่ไม่อนุมัติ"
                        );
                    }
                    $req->update(['status' => 'rejected', 'hold_status' => 'released']);
                }

                return back()->with('success', "ไม่อนุมัติชุดเบิกถอนเงิน {$batch->batch_no} เรียบร้อยแล้ว (ปลดอายัดเงินคืนสมุดบัญชีสมาชิกแล้ว)");
            }

            $nextApproval = InvTransactionApprovals::where('ref_no', $batch->batch_no)
                ->where('module_name', 'kept_kaya_withdraw')
                ->where('step_order', '>', $currentApproval->step_order)
                ->where('status', 'PENDING')
                ->orderBy('step_order', 'asc')
                ->first();

            if ($nextApproval) {
                $batch->update([
                    'current_step_order' => $nextApproval->step_order,
                    'status'             => 'in_review',
                ]);

                $message = "บันทึกการอนุมัติขั้นตอนที่ {$currentApproval->step_order} เรียบร้อยแล้ว (ส่งต่อขั้นตอนที่ {$nextApproval->step_order})";
            } else {
                $batch->update(['status' => 'approved']);

                KpMoneyRequest::where('batch_id_fk', $batch->id)
                    ->where('org_id_fk', $orgId)
                    ->update(['status' => 'ready']);

                $message = "อนุมัติครบทุกขั้นตอนเรียบร้อยแล้ว ชุดเบิกถอน {$batch->batch_no} พร้อมสำหรับจ่ายเงินสดในวันนัดหมาย";
            }

            return back()->with('success', $message);
        });
    }
}