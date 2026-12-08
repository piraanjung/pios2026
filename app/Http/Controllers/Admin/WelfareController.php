<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\WelfareContribution;
use App\Models\WelfareFundTransaction;
use App\Models\WelfareMember;
use App\Models\WelfarePayout;
use App\Models\WelfarePayoutLog;
use App\Services\RecycleWalletService;
use App\Services\WelfareService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WelfareController extends Controller
{
    public function __construct(
        protected WelfareService $welfareService,
        protected RecycleWalletService $walletService
    ) {
    }

    public function getWelfareSummary(Request $request)
    {
        $user = Auth::user();
        $orgId = $this->welfareService->resolveOrgId($user);

        $config = $this->welfareService->getConfig($orgId);
        $summary = $this->welfareService->getFundSummary($orgId);

        $fundBalance = $summary['fund_balance'];
        $totalProfit = $summary['total_profit'];
        $totalPaid = $summary['total_paid'];

        $welfareMembers = WelfareMember::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->with(['user.user_zone', 'user.recycleBankAccount'])
            ->get();

        // คำนวณยอดค้างชำระรายคนและสิทธิ์การเข้าอนุมัติแต่ละเคส
        $pendingByUser = WelfareContribution::where('org_id_fk', $orgId)
            ->where('status', 'pending')
            ->selectRaw('user_id, COUNT(*) as cnt, SUM(amount) as total_due')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $recentPayouts = WelfarePayout::where('org_id_fk', $orgId)
            ->with(['requester', 'user.user_zone', 'currentStep', 'logs.step', 'logs.actionBy'])
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'payout_page');

        foreach ($recentPayouts as $payout) {
            $payout->can_current_user_approve = $payout->status === 'pending_approval'
                && $payout->currentStep
                && $this->welfareService->canUserApproveStep($user, $payout->currentStep);
        }

        $ledgerTransactions = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->with(['user', 'actor'])
            ->orderByDesc('id')
            ->paginate(15, ['*'], 'ledger_page');

        $workflow = $config->workflow_id
            ? ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order'), 'steps.specificUser'])->find($config->workflow_id)
            : null;

        return view('admin.welfare.dashboard', compact(
            'summary',
            'fundBalance',
            'totalProfit',
            'totalPaid',
            'recentPayouts',
            'welfareMembers',
            'pendingByUser',
            'ledgerTransactions',
            'config',
            'workflow'
        ));
    }

    public function storePayout(Request $request)
    {
        $request->validate([
            'user_id'               => 'required|exists:users,id',
            'deceased_name'         => 'required|string|max:255',
            'beneficiary_name'      => 'required|string|max:255',
            'amount'                => 'required|numeric|min:1',
            'payout_channel'        => 'nullable|in:cash,bank_transfer,transfer',
            'beneficiary_bank_info' => 'nullable|string|max:255',
            'death_certificate_img' => 'nullable|image|max:4096',
            'note'                  => 'nullable|string',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);

            $imgPath = null;
            if ($request->hasFile('death_certificate_img')) {
                $imgPath = $request->file('death_certificate_img')->store('welfare/payouts', 'public');
            }

            $channel = $request->input('payout_channel', 'cash');
            if ($channel === 'transfer') {
                $channel = 'bank_transfer';
            }

            $payout = $this->welfareService->createPayoutRequest($orgId, [
                'user_id'               => $request->user_id,
                'deceased_name'         => $request->deceased_name,
                'beneficiary_name'      => $request->beneficiary_name,
                'amount'                => $request->amount,
                'payout_channel'        => $channel,
                'beneficiary_bank_info' => $request->beneficiary_bank_info,
                'death_certificate_img' => $imgPath,
                'note'                  => $request->note,
                'submit_note'           => 'เจ้าหน้าที่ยื่นเรื่องขออนุมัติเบิกจ่ายสวัสดิการ',
            ], (int) $user->id);

            return redirect()->route('admin.welfare.payout.approval_page', $payout->id)
                ->with('success', 'ส่งเรื่องเข้าสู่ระบบอนุมัติตามขั้นตอนเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    public function resubmitPayout(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);
            $payout = WelfarePayout::where('org_id_fk', $orgId)->findOrFail($id);

            if ($payout->status !== 'returned') {
                return back()->with('error', 'สามารถส่งเรื่องซ้ำได้เฉพาะคำร้องที่ถูกตีกลับเพื่อแก้ไขเท่านั้น');
            }

            $config = $this->welfareService->getConfig($orgId);
            $workflow = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order')])
                ->where('id', $config->workflow_id)
                ->where('is_active', 1)
                ->first();

            $firstStep = $workflow?->steps->first();
            if (!$firstStep) {
                return back()->with('error', 'ไม่พบขั้นตอนอนุมัติใน Workflow ที่ใช้งาน');
            }

            DB::transaction(function () use ($request, $payout, $firstStep, $user) {
                $payout->update([
                    'deceased_name'         => $request->input('deceased_name', $payout->deceased_name),
                    'beneficiary_name'      => $request->input('beneficiary_name', $payout->beneficiary_name),
                    'amount'                => $request->input('amount', $payout->amount),
                    'beneficiary_bank_info' => $request->input('beneficiary_bank_info', $payout->beneficiary_bank_info),
                    'note'                  => $request->input('note', $payout->note),
                    'status'                => 'pending_approval',
                    'current_step_id'       => $firstStep->id,
                ]);

                WelfarePayoutLog::create([
                    'payout_id'         => $payout->id,
                    'step_id'           => null,
                    'action_by_user_id' => $user->id,
                    'status'            => 'submitted',
                    'note'              => $request->input('resubmit_note', 'แก้ไขข้อมูลและยื่นขออนุมัติใหม่'),
                ]);
            });

            return back()->with('success', 'ส่งคำร้องเข้าสู่สายการอนุมัติใหม่อีกครั้งเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    public function approveStep(Request $request, $id)
    {
        $request->validate([
            'action'                => 'required|in:approve,reject,return',
            'note'                  => 'nullable|string|max:1000',
            'signed_doc'            => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'transfer_slip_img'     => 'nullable|image|max:5120',
            'payout_channel'        => 'nullable|in:cash,bank_transfer,transfer',
            'beneficiary_bank_info' => 'nullable|string|max:255',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);

            $payoutQuery = WelfarePayout::query();
            if (!$user->hasRole('Super Admin')) {
                $payoutQuery->where('org_id_fk', $orgId);
            }
            $payout = $payoutQuery->findOrFail($id);

            $attachmentPath = null;
            if ($request->hasFile('signed_doc')) {
                $attachmentPath = $request->file('signed_doc')->store('welfare/signed_docs', 'public');
            }

            $transferSlip = null;
            if ($request->hasFile('transfer_slip_img')) {
                $transferSlip = $request->file('transfer_slip_img')->store('welfare/payout_slips', 'public');
            }

            $result = $this->welfareService->processApprovalAction(
                $payout,
                $user,
                $request->action,
                $request->note,
                $attachmentPath,
                [
                    'payout_channel'        => $request->payout_channel,
                    'beneficiary_bank_info' => $request->beneficiary_bank_info,
                    'transfer_slip_img'     => $transferSlip,
                ]
            );

            return back()->with('success', $result['message']);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function showApprovalPage($id)
    {
        $user = Auth::user();
        $orgId = $this->welfareService->resolveOrgId($user);

        $payoutQuery = WelfarePayout::with([
            'user.user_zone',
            'user.user_tambon',
            'user.user_district',
            'user.user_province',
            'requester',
            'currentStep',
            'logs.actionBy',
            'logs.step',
        ]);

        if (!$user->hasRole('Super Admin')) {
            $payoutQuery->where('org_id_fk', $orgId);
        }

        $payout = $payoutQuery->findOrFail($id);
        $org = Organization::find($payout->org_id_fk);

        $config = $this->welfareService->getConfig((int) $payout->org_id_fk);
        $workflowId = $payout->currentStep?->workflow_id ?? $config->workflow_id;
        $workflow = $workflowId
            ? ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order'), 'steps.specificUser'])->find($workflowId)
            : null;
        $workflowSteps = $workflow ? $workflow->steps : collect();

        $payoutLogs = $payout->logs()->orderBy('created_at')->get();
        $canApprove = $payout->status === 'pending_approval'
            && $payout->currentStep
            && $this->welfareService->canUserApproveStep($user, $payout->currentStep);

        return view('admin.welfare.payout_approval', compact('payout', 'org', 'workflow', 'workflowSteps', 'payoutLogs', 'canApprove'));
    }

    public function storeFundOperation(Request $request)
    {
        $request->validate([
            'operation'      => 'required|in:deposit,withdraw,transfer',
            'amount'         => 'required|numeric|min:1',
            'payment_method' => 'required|in:cash,bank_transfer',
            'to_method'      => 'nullable|in:cash,bank_transfer',
            'slip_img'       => 'nullable|image|max:4096',
            'note'           => 'nullable|string|max:500',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);
            $slipPath = $request->hasFile('slip_img')
                ? $request->file('slip_img')->store('welfare/fund_slips', 'public')
                : null;

            $this->welfareService->recordFundOperation(
                $orgId,
                $request->operation,
                (float) $request->amount,
                $request->payment_method,
                $request->to_method,
                (int) $user->id,
                $slipPath,
                (string) ($request->note ?? '')
            );

            $labelMap = [
                'deposit'  => 'บันทึกรับเงินเข้ากองทุนกลางสำเร็จ',
                'withdraw' => 'บันทึกเบิกถอนเงินจากกองทุนกลางสำเร็จ',
                'transfer' => 'บันทึกโอนย้ายเงินระหว่างบัญชีสำเร็จ',
            ];

            return back()->with('success', $labelMap[$request->operation] ?? 'บันทึกรายการบัญชีกองทุนสำเร็จ');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function storeMemberPrepaid(Request $request)
    {
        $request->validate([
            'user_id'             => 'required|exists:users,id',
            'amount'              => 'required|numeric|min:1',
            'source_type'         => 'required|in:cash,bank_transfer,wallet_transfer',
            'auto_settle_pending' => 'nullable|boolean',
            'slip_img'            => 'nullable|image|max:4096',
            'note'                => 'nullable|string|max:500',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);
            $slipPath = $request->hasFile('slip_img')
                ? $request->file('slip_img')->store('welfare/prepaid_slips', 'public')
                : null;

            $result = $this->welfareService->depositMemberPrepaid(
                $orgId,
                (int) $request->user_id,
                (float) $request->amount,
                $request->source_type,
                (int) $user->id,
                $slipPath,
                (string) ($request->note ?? ''),
                $request->boolean('auto_settle_pending', true)
            );

            $settledCount = count($result['settled_items'] ?? []);
            $extra = $settledCount > 0 ? " (ตัดชำระยอดค้างอัตโนมัติ {$settledCount} รายการ)" : '';

            return back()->with('success', "รับฝากเงินล่วงหน้าเข้าบัญชีกองทุนสำเร็จ เลขที่ {$result['receipt_no']}{$extra}");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadVoucher($id)
    {
        $payout = WelfarePayout::with(['requester', 'user'])->findOrFail($id);
        $org = Organization::find($payout->org_id_fk);
        $data = [
            'payout' => $payout,
            'org'    => $org,
            'date'   => ($payout->paid_at ?? $payout->created_at)->format('d/m/Y'),
        ];
        $pdf = Pdf::loadView('admin.welfare.voucher_pdf', $data)->setPaper('a5', 'landscape');
        return $pdf->stream('voucher-' . $payout->id . '.pdf');
    }

    public function downloadApprovalNote($id)
    {
        $payout = WelfarePayout::with([
            'requester',
            'user.user_zone',
            'user.user_tambon',
            'user.user_district',
            'user.user_province',
        ])->findOrFail($id);
        $org = Organization::find($payout->org_id_fk);
        $data = [
            'payout' => $payout,
            'org'    => $org,
            'date'   => now()->format('d/m/Y'),
        ];
        $pdf = Pdf::loadView('admin.welfare.approval_pdf', $data)->setPaper('a4', 'portrait');
        return $pdf->stream('approval-' . $payout->id . '.pdf');
    }

    public function checkEligibility($userId)
    {
        $orgId = $this->welfareService->resolveOrgId(Auth::user());
        return response()->json($this->welfareService->checkEligibility($orgId, (int) $userId));
    }

    public function collectionIndex(Request $request)
    {
        $orgId = $this->welfareService->resolveOrgId(Auth::user());

        $search = $request->input('search');
        $zoneId = $request->input('zone_id');
        $statusFilter = $request->input('status', 'pending');

        $query = WelfareContribution::where('welfare_contributions.org_id_fk', $orgId)
            ->with(['user.user_zone', 'user.recycleBankAccount', 'payout', 'collector']);

        if (in_array($statusFilter, ['pending', 'paid', 'exempted'], true)) {
            $query->where('welfare_contributions.status', $statusFilter);
        }

        if (!empty($search)) {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (!empty($zoneId)) {
            $query->whereHas('user', function ($q) use ($zoneId) {
                $q->where('zone_id', $zoneId);
            });
        }

        $pendingContributions = $query->orderByDesc('welfare_contributions.created_at')
            ->paginate(15)
            ->appends($request->all());

        // ซิงค์ยอดเงินฝากล่วงหน้ากับยอดกระเป๋าให้แสดงตรง
        $memberMap = WelfareMember::where('org_id_fk', $orgId)
            ->whereIn('user_id', $pendingContributions->pluck('user_id')->all())
            ->get()
            ->keyBy('user_id');

        foreach ($pendingContributions as $item) {
            $item->welfare_member = $memberMap->get($item->user_id);
        }

        $zones = DB::table('zones')->where('org_id_fk', $orgId)->get();
        $welfareMembers = WelfareMember::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->with('user')
            ->get();

        $summary = $this->welfareService->getFundSummary($orgId);

        return view('admin.welfare.collections.index', compact(
            'pendingContributions',
            'zones',
            'search',
            'zoneId',
            'statusFilter',
            'welfareMembers',
            'summary'
        ));
    }

    public function storeCollection(Request $request, $id)
    {
        $request->validate([
            'payment_method' => 'required|in:cash,transfer',
            'slip_img'       => 'nullable|image|max:4096',
            'note'           => 'nullable|string|max:500',
        ]);

        try {
            $user = Auth::user();
            $orgId = $this->welfareService->resolveOrgId($user);

            $slipPath = null;
            if ($request->hasFile('slip_img')) {
                $slipPath = $request->file('slip_img')->store('welfare/slips', 'public');
            }

            $contribution = $this->welfareService->collectPendingContribution(
                $orgId,
                (int) $id,
                $request->payment_method,
                (int) $user->id,
                $slipPath,
                $request->note
            );

            return back()->with('success', "บันทึกการรับชำระเงินสมทบสำเร็จ ({$contribution->receipt_no}) และนำยอดเข้าบัญชีกองทุนแล้ว");
        } catch (\Throwable $e) {
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
}
