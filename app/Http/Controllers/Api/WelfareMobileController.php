<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\Staff;
use App\Models\User;
use App\Models\WelfareContribution;
use App\Models\WelfareMember;
use App\Models\WelfarePayout;
use App\Services\RecycleWalletService;
use App\Services\WelfareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WelfareMobileController extends Controller
{
    public function __construct(
        protected WelfareService $welfareService,
        protected RecycleWalletService $walletService
    ) {
    }

    /**
     * ยืนยันตัวตน Staff จาก staff_token / Bearer / session และตรวจสอบสิทธิ์ใน org
     */
    protected function resolveStaff(Request $request): ?array
    {
        $token = $request->header('X-Staff-Token')
            ?: $request->bearerToken()
            ?: $request->input('staff_token');

        $staffUser = null;
        if ($token) {
            $staffUser = User::where('remember_token', $token)->first();
        } elseif ($request->user()) {
            $staffUser = $request->user();
        }

        if (!$staffUser) {
            return null;
        }

        $requestedOrgId = (int) ($request->input('org_id') ?? $request->input('org_id_fk') ?? $staffUser->org_id_fk);
        $hasStaffProfile = Staff::where('user_id', $staffUser->id)
            ->where('deleted', '0')
            ->when($requestedOrgId, fn ($q) => $q->where('org_id_fk', $requestedOrgId))
            ->exists();

        if (!$hasStaffProfile && !$staffUser->hasRole(['Super Admin', 'Admin', 'Recycle Bank Staff', 'Finance Staff', 'Staff'])) {
            return null;
        }

        return [
            'user'   => $staffUser,
            'org_id' => $requestedOrgId ?: (int) ($staffUser->org_id_fk ?? 1),
        ];
    }

    protected function unauthorizedResponse()
    {
        return response()->json([
            'code'    => 401,
            'message' => 'ไม่ได้รับอนุญาตหรือเซสชันเจ้าหน้าที่หมดอายุ กรุณาเข้าสู่ระบบใหม่',
        ], 401);
    }

    protected function storeOptionalSlip(Request $request, string $dir): ?string
    {
        if ($request->hasFile('slip_img')) {
            return $request->file('slip_img')->store($dir, 'public');
        }
        $base64 = $request->input('slip_base64') ?: $request->input('image_base64');
        if ($base64 && str_contains($base64, 'base64,')) {
            $parts = explode('base64,', $base64, 2);
            $decoded = base64_decode($parts[1] ?? '');
            if ($decoded !== false && strlen($decoded) > 100) {
                $path = $dir . '/mob_' . now()->format('Ymd_His') . '_' . Str::random(6) . '.jpg';
                Storage::disk('public')->put($path, $decoded);
                return $path;
            }
        }
        return null;
    }

    public function summary(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];

        $summary = $this->welfareService->getFundSummary($orgId);
        $config = $this->welfareService->getConfig($orgId);
        $zones = DB::table('zones')->where('org_id_fk', $orgId)->select('id', 'zone_name')->orderBy('zone_name')->get();

        $todayCollected = (float) WelfareContribution::where('org_id_fk', $orgId)
            ->where('status', 'paid')
            ->whereDate('paid_at', today())
            ->sum('amount');

        $memberCount = (int) WelfareMember::where('org_id_fk', $orgId)->where('status', 'active')->count();
        $org = Organization::find($orgId);

        return response()->json([
            'code' => 200,
            'data' => [
                'org_name'                => $org->org_name ?? 'องค์กร',
                'central_fund_balance'    => $summary['central_fund_balance'],
                'member_prepaid_total'    => $summary['member_prepaid_total'],
                'pending_count'           => $summary['pending_count'],
                'pending_receivables'     => $summary['pending_receivables'],
                'today_collected'         => round($todayCollected, 2),
                'member_count'            => $memberCount,
                'min_wallet_balance'      => (float) $config->min_wallet_balance,
                'default_payout_amount'   => (float) $config->default_payout_amount,
                'zones'                   => $zones,
            ],
        ]);
    }

    public function collections(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];

        $status = $request->input('status', 'pending');
        $zoneId = $request->input('zone_id');
        $search = trim((string) $request->input('search', ''));

        $query = WelfareContribution::where('org_id_fk', $orgId)
            ->with(['user.user_zone', 'payout', 'collector']);

        if (in_array($status, ['pending', 'paid', 'exempted'], true)) {
            $query->where('status', $status);
        }

        if (!empty($zoneId)) {
            $query->whereHas('user', fn ($q) => $q->where('zone_id', $zoneId));
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $items = $query->orderByDesc('created_at')->limit(100)->get();
        $memberMap = WelfareMember::where('org_id_fk', $orgId)
            ->whereIn('user_id', $items->pluck('user_id')->all())
            ->get()
            ->keyBy('user_id');

        $rows = $items->map(function ($item) use ($memberMap, $orgId) {
            $m = $memberMap->get($item->user_id);
            $wallet = $this->walletService->getWalletSummary((int) $item->user_id, $orgId);
            return [
                'id'               => $item->id,
                'user_id'          => $item->user_id,
                'member_name'      => trim(($item->user->firstname ?? '') . ' ' . ($item->user->lastname ?? '')) ?: '-',
                'phone'            => $item->user->phone ?? '-',
                'address'          => $item->user->address ?? '-',
                'zone_name'        => $item->user->user_zone->zone_name ?? '-',
                'membership_type'  => $m?->membership_type ?? 'both',
                'prepaid_balance'  => round((float) ($m?->prepaid_balance ?? 0), 2),
                'wallet_balance'   => $wallet['balance'],
                'deceased_name'    => $item->payout->deceased_name ?? '-',
                'beneficiary_name' => $item->payout->beneficiary_name ?? '-',
                'amount'           => (float) $item->amount,
                'status'           => $item->status,
                'payment_method'   => $item->payment_method,
                'receipt_no'       => $item->receipt_no,
                'paid_at'          => $item->paid_at ? $item->paid_at->format('d/m/Y H:i') : null,
                'note'             => $item->note,
            ];
        });

        return response()->json([
            'code' => 200,
            'data' => $rows,
        ]);
    }

    public function collect(Request $request, $id)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];
        $staff = $auth['user'];

        $request->validate([
            'payment_method' => 'required|in:cash,transfer',
            'note'           => 'nullable|string|max:500',
        ]);

        try {
            $slipPath = $this->storeOptionalSlip($request, 'welfare/slips');
            $contrib = $this->welfareService->collectPendingContribution(
                $orgId,
                (int) $id,
                $request->payment_method,
                (int) $staff->id,
                $slipPath,
                $request->input('note')
            );

            $org = Organization::find($orgId);

            return response()->json([
                'code'    => 200,
                'message' => 'บันทึกรับชำระเงินสมทบสำเร็จ',
                'data'    => [
                    'contribution_id' => $contrib->id,
                    'receipt_no'      => $contrib->receipt_no,
                    'receipt'         => [
                        'org_name'       => $org->org_name ?? 'กองทุนฌาปนกิจชุมชน',
                        'org_phone'      => $org->org_phone ?? '',
                        'receipt_no'     => $contrib->receipt_no,
                        'receipt_type'   => 'ใบเสร็จรับเงินสมทบฌาปนกิจ',
                        'member_name'    => trim(($contrib->user->firstname ?? '') . ' ' . ($contrib->user->lastname ?? '')),
                        'phone'          => $contrib->user->phone ?? '-',
                        'address'        => trim(($contrib->user->address ?? '') . ' ' . ($contrib->user->user_zone->zone_name ?? '')),
                        'deceased_name'  => $contrib->payout->deceased_name ?? '-',
                        'amount'         => (float) $contrib->amount,
                        'payment_method' => $contrib->payment_method === 'transfer' ? 'โอนเงินธนาคาร' : 'เงินสด',
                        'collector_name' => trim(($staff->firstname ?? '') . ' ' . ($staff->lastname ?? '')),
                        'paid_at'        => $contrib->paid_at ? $contrib->paid_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i'),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code'    => 422,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function members(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];
        $config = $this->welfareService->getConfig($orgId);
        $minReserve = (float) ($config->min_wallet_balance ?? 0);

        $search = trim((string) $request->input('search', ''));
        $zoneId = $request->input('zone_id');

        $query = WelfareMember::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->with(['user.user_zone', 'user.recycleBankAccount']);

        if (!empty($zoneId)) {
            $query->whereHas('user', fn ($q) => $q->where('zone_id', $zoneId));
        }

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                  ->orWhere('lastname', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $members = $query->limit(150)->get();
        $pendingAgg = WelfareContribution::where('org_id_fk', $orgId)
            ->where('status', 'pending')
            ->whereIn('user_id', $members->pluck('user_id')->all())
            ->selectRaw('user_id, COUNT(*) as cnt, SUM(amount) as total')
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $rows = $members->map(function ($m) use ($pendingAgg, $orgId, $minReserve) {
            $wallet = $this->walletService->getWalletSummary((int) $m->user_id, $orgId);
            $pending = $pendingAgg->get($m->user_id);
            $usableForTransfer = max(0.0, round($wallet['available_balance'] - $minReserve, 2));
            return [
                'welfare_member_id'   => $m->id,
                'user_id'             => $m->user_id,
                'name'                => trim(($m->user->firstname ?? '') . ' ' . ($m->user->lastname ?? '')) ?: '-',
                'phone'               => $m->user->phone ?? '-',
                'address'             => $m->user->address ?? '-',
                'zone_name'           => $m->user->user_zone->zone_name ?? '-',
                'membership_type'     => $m->membership_type,
                'prepaid_balance'     => round((float) $m->prepaid_balance, 2),
                'total_contributed'   => round((float) $m->total_contributed, 2),
                'wallet_balance'      => $wallet['balance'],
                'wallet_available'    => $wallet['available_balance'],
                'usable_for_transfer' => $usableForTransfer,
                'pending_count'       => (int) ($pending->cnt ?? 0),
                'pending_total'       => round((float) ($pending->total ?? 0), 2),
            ];
        });

        return response()->json([
            'code' => 200,
            'data' => $rows,
        ]);
    }

    public function depositPrepaid(Request $request, $userId)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];
        $staff = $auth['user'];

        $request->validate([
            'amount'              => 'required|numeric|min:1',
            'source_type'         => 'required|in:cash,bank_transfer,wallet_transfer',
            'auto_settle_pending' => 'nullable|boolean',
            'note'                => 'nullable|string|max:500',
        ]);

        try {
            $slipPath = $this->storeOptionalSlip($request, 'welfare/prepaid_slips');
            $result = $this->welfareService->depositMemberPrepaid(
                $orgId,
                (int) $userId,
                (float) $request->amount,
                $request->source_type,
                (int) $staff->id,
                $slipPath,
                (string) ($request->input('note') ?? ''),
                $request->boolean('auto_settle_pending', true)
            );

            $memberUser = User::with('user_zone')->find($userId);
            $org = Organization::find($orgId);

            $sourceLabel = match ($request->source_type) {
                'wallet_transfer' => 'โอนจากกระเป๋าธนาคารขยะ',
                'bank_transfer'   => 'โอนเงินธนาคาร',
                default           => 'เงินสด',
            };

            return response()->json([
                'code'    => 200,
                'message' => 'บันทึกรับฝากเงินกองทุนสำเร็จ',
                'data'    => [
                    'receipt_no'      => $result['receipt_no'],
                    'prepaid_balance' => (float) $result['member']->prepaid_balance,
                    'settled_count'   => count($result['settled_items']),
                    'receipt'         => [
                        'org_name'        => $org->org_name ?? 'กองทุนฌาปนกิจชุมชน',
                        'receipt_no'      => $result['receipt_no'],
                        'receipt_type'    => 'ใบรับฝากเงินสมทบล่วงหน้า',
                        'member_name'     => trim(($memberUser->firstname ?? '') . ' ' . ($memberUser->lastname ?? '')),
                        'phone'           => $memberUser->phone ?? '-',
                        'address'         => trim(($memberUser->address ?? '') . ' ' . ($memberUser->user_zone->zone_name ?? '')),
                        'amount'          => (float) $request->amount,
                        'payment_method'  => $sourceLabel,
                        'prepaid_balance' => (float) $result['member']->prepaid_balance,
                        'settled_count'   => count($result['settled_items']),
                        'collector_name'  => trim(($staff->firstname ?? '') . ' ' . ($staff->lastname ?? '')),
                        'paid_at'         => now()->format('d/m/Y H:i'),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code'    => 422,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function payouts(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];

        $payouts = WelfarePayout::where('org_id_fk', $orgId)
            ->with(['user', 'currentStep', 'requester'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(function ($p) {
                return [
                    'id'               => $p->id,
                    'user_id'          => $p->user_id,
                    'member_name'      => trim(($p->user->firstname ?? '') . ' ' . ($p->user->lastname ?? '')) ?: '-',
                    'deceased_name'    => $p->deceased_name,
                    'beneficiary_name' => $p->beneficiary_name,
                    'amount'           => (float) $p->amount,
                    'status'           => $p->status,
                    'voucher_no'       => $p->voucher_no,
                    'current_step'     => $p->currentStep->role_name ?? null,
                    'created_at'       => $p->created_at ? $p->created_at->format('d/m/Y H:i') : '',
                ];
            });

        return response()->json(['code' => 200, 'data' => $payouts]);
    }

    public function requestPayout(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorizedResponse();
        }
        $orgId = $auth['org_id'];
        $staff = $auth['user'];

        $request->validate([
            'user_id'               => 'required|exists:users,id',
            'deceased_name'         => 'required|string|max:255',
            'beneficiary_name'      => 'required|string|max:255',
            'amount'                => 'nullable|numeric|min:1',
            'payout_channel'        => 'nullable|in:cash,bank_transfer,transfer',
            'beneficiary_bank_info' => 'nullable|string|max:255',
            'note'                  => 'nullable|string|max:1000',
        ]);

        try {
            $imgPath = $this->storeOptionalSlip($request, 'welfare/payouts');
            $channel = $request->input('payout_channel', 'cash');
            if ($channel === 'transfer') {
                $channel = 'bank_transfer';
            }

            $payout = $this->welfareService->createPayoutRequest($orgId, [
                'user_id'               => (int) $request->user_id,
                'deceased_name'         => $request->deceased_name,
                'beneficiary_name'      => $request->beneficiary_name,
                'amount'                => $request->amount,
                'payout_channel'        => $channel,
                'beneficiary_bank_info' => $request->beneficiary_bank_info,
                'death_certificate_img' => $imgPath,
                'note'                  => $request->note,
                'submit_note'           => 'เจ้าหน้าที่ส่งคำร้องขอเบิกสวัสดิการจากแอปภาคสนาม',
            ], (int) $staff->id);

            return response()->json([
                'code'    => 200,
                'message' => 'ยื่นคำร้องขอเบิกสวัสดิการเข้าสู่สายการอนุมัติสำเร็จ',
                'data'    => ['payout_id' => $payout->id],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code'    => 422,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
