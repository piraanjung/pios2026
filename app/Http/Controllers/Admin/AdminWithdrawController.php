<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KeptKaya\KpMoneyRequest;
use App\Services\RecycleWalletService;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminWithdrawController extends Controller
{
    public function index(RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();
        $requests = KpMoneyRequest::where('org_id_fk', $orgId)
            ->whereIn('status', ['pending', 'ready', 'in_review'])
            ->with('user')
            ->orderBy('payout_date', 'asc')
            ->get();

        return view('admin.withdraws.index', compact('requests'));
    }

    public function verifyCode(Request $request, $id, RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();

        try {
            $paidAmount = DB::transaction(function () use ($request, $id, $orgId, $walletService) {
                $withdraw = KpMoneyRequest::where('org_id_fk', $orgId)
                    ->where('id', $id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($withdraw->status === 'completed') {
                    throw new \RuntimeException('รายการนี้ได้จ่ายเงินเรียบร้อยแล้ว');
                }
                if ($withdraw->status === 'rejected') {
                    throw new \RuntimeException('รายการนี้ถูกยกเลิก/ไม่อนุมัติไปแล้ว');
                }
                if ((string) $request->input_code !== (string) $withdraw->verification_code) {
                    throw new \RuntimeException('รหัสยืนยันไม่ถูกต้อง กรุณาตรวจสอบรหัสจากมือถือผู้รับเงิน');
                }

                $wasHeld = ($withdraw->hold_status ?? 'none') === 'held';
                $walletService->finalizeWithdrawPayout(
                    (int) $withdraw->user_id,
                    (int) $orgId,
                    (float) $withdraw->amount,
                    (int) $withdraw->id,
                    (int) Auth::id(),
                    $wasHeld,
                    "จ่ายเงินสดตามคำขอถอนเงิน #{$withdraw->id}"
                );

                $withdraw->update([
                    'status'       => 'completed',
                    'hold_status'  => 'completed',
                    'admin_id'     => Auth::id(),
                    'completed_at' => now(),
                ]);

                return (float) $withdraw->amount;
            });

            return back()->with('success', 'ยืนยันการจ่ายเงินและหักยอดบัญชีเรียบร้อยแล้ว จำนวน ' . number_format($paidAmount, 2) . ' บาท');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function payoutSummary(RecycleWalletService $walletService)
    {
        $orgId = $walletService->resolveOrgId();

        $summary = KpMoneyRequest::where('org_id_fk', $orgId)
            ->whereIn('status', ['pending', 'ready', 'in_review'])
            ->selectRaw('payout_date, COUNT(*) as total_requests, SUM(amount) as total_amount')
            ->groupBy('payout_date')
            ->orderBy('payout_date', 'asc')
            ->get();

        $nextTuesday = now()->next(Carbon::TUESDAY)->toDateString();
        $urgentAmount = $summary->where('payout_date', $nextTuesday)->first()->total_amount ?? 0;

        return view('admin.withdraws.summary', compact('summary', 'urgentAmount', 'nextTuesday'));
    }
}
