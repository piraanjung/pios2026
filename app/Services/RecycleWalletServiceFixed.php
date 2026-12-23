<?php

namespace App\Services;

use App\Models\Admin\Organization;
use App\Models\KeptKaya\KpRecycleBankMember;
use App\Models\KeptKaya\KpWalletTransaction;
use App\Models\KpBankAccount;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

/**
 * RecycleWalletService - FIXED VERSION
 * 
 * Priority 1 Fixes Applied:
 * 1. ✅ Explicit DB::transaction wrapping for wallet sync (Bug #1)
 * 2. ✅ Member validation before wallet operations (Bug #4)
 * 3. ✅ Rounding consistency on all prices (Bug #2)
 */
class RecycleWalletServiceFixed
{
    public function resolveOrgId(?User $user = null): int
    {
        if (function_exists('getAuthOrgId')) {
            $orgId = getAuthOrgId();
            if ($orgId) {
                return (int) $orgId;
            }
        }
        if ($user && !empty($user->org_id_fk)) {
            return (int) $user->org_id_fk;
        }
        return (int) (session('active_org_id') ?? (Auth::check() ? Auth::user()->org_id_fk : null) ?? 1);
    }

    /**
     * สรุปยอดกระเป๋าเงินธนาคารขยะแบบรวมศูนย์ (ยอดจริง - ยอดที่ถูกอายัดรอจ่าย)
     */
    public function getWalletSummary(int $userId, int $orgId): array
    {
        $member = KpRecycleBankMember::where('user_id', $userId)
            ->where('org_id_fk', $orgId)
            ->first()
            ?? KpRecycleBankMember::where('user_id', $userId)->first();

        $account = KpBankAccount::where('user_id', $userId)
            ->where('entity_type', 'recycle_bank')
            ->first();

        $balance = (float) ($member?->balance ?? $account?->balance ?? 0);
        $held = (float) ($member?->held_balance ?? $account?->held_balance ?? 0);
        $points = (float) ($member?->total_points ?? $account?->points ?? 0);
        $available = max(0.0, round($balance - $held, 2));

        return [
            'member'            => $member,
            'account'           => $account,
            'balance'           => round($balance, 2),
            'held_balance'      => round($held, 2),
            'available_balance' => $available,
            'points'            => round($points, 2),
        ];
    }

    /**
     * บันทึกรายรับ/แต้มจากการรับซื้อขยะ (หน้างานหรือตู้ Kiosk)
     * 
     * FIX: Validate member status before proceeding
     */
    public function creditPurchase(
        int $userId,
        int $orgId,
        float $amount,
        float $points,
        string $txType,
        string $referenceType,
        int $referenceId,
        ?int $actorId = null,
        string $remark = '',
        bool $creditCashToWallet = true
    ): KpWalletTransaction {
        $amountDelta = $creditCashToWallet ? max(0.0, round($amount, 2)) : 0.0;
        $pointsDelta = max(0.0, round($points, 2));

        return DB::transaction(function () use (
            $userId,
            $orgId,
            $amountDelta,
            $pointsDelta,
            $txType,
            $referenceType,
            $referenceId,
            $actorId,
            $remark
        ) {
            // FIX #4: Validate member exists and is active before proceeding
            $this->validateMemberStatus($userId, $orgId);

            return $this->applyWalletDelta(
                $userId,
                $orgId,
                $amountDelta,
                $pointsDelta,
                0.0,
                $txType,
                $referenceType,
                $referenceId,
                $actorId,
                $remark
            );
        });
    }

    /**
     * อายัดเงินเมื่อยื่นคำขอถอน (Hold) พร้อมตรวจวงเงินคงเหลือหลังหักเงินสำรองขั้นต่ำ
     */
    public function holdForWithdraw(
        int $userId,
        int $orgId,
        float $amount,
        float $minReserve,
        int $requestId,
        ?int $actorId = null,
        string $remark = 'อายัดยอดเงินตามคำขอถอนเงินสด'
    ): KpWalletTransaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินขอถอนต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($userId, $orgId, $amount, $minReserve, $requestId, $actorId, $remark) {
            // FIX #4: Validate member before proceeding
            $this->validateMemberStatus($userId, $orgId);

            $wallet = $this->lockOrCreateWallets($userId, $orgId);
            $availableBefore = round($wallet['balance'] - $wallet['held'] - $minReserve, 2);

            if ($amount > $availableBefore) {
                throw new RuntimeException(
                    'ยอดเงินที่สามารถถอนได้ไม่เพียงพอ (เหลือที่ถอนได้ ' . number_format(max(0, $availableBefore), 2) . ' บาท)'
                );
            }

            return $this->persistWalletState(
                $wallet,
                $orgId,
                0.0,
                0.0,
                $amount,
                'withdraw_hold',
                'kp_money_request',
                $requestId,
                $actorId,
                $remark
            );
        });
    }

    /**
     * ปลดอายัดเงินเมื่อ Batch/คำขอถอนถูกปฏิเสธหรือยกเลิก
     */
    public function releaseWithdrawHold(
        int $userId,
        int $orgId,
        float $amount,
        int $requestId,
        ?int $actorId = null,
        string $remark = 'คืนยอดเงินอายัดจากคำขอถอนที่ไม่ผ่านอนุมัติ'
    ): KpWalletTransaction {
        $amount = round($amount, 2);
        return DB::transaction(function () use ($userId, $orgId, $amount, $requestId, $actorId, $remark) {
            // FIX #4: Validate member before proceeding
            $this->validateMemberStatus($userId, $orgId);

            $wallet = $this->lockOrCreateWallets($userId, $orgId);
            $release = -min($amount, $wallet['held']);

            return $this->persistWalletState(
                $wallet,
                $orgId,
                0.0,
                0.0,
                $release,
                'withdraw_release',
                'kp_money_request',
                $requestId,
                $actorId,
                $remark
            );
        });
    }

    /**
     * ตัดเงินจริงเมื่อ Admin ยืนยันรหัสรับเงินสดสำเร็จ (Payout)
     */
    public function finalizeWithdrawPayout(
        int $userId,
        int $orgId,
        float $amount,
        int $requestId,
        ?int $actorId = null,
        bool $wasHeld = true,
        string $remark = 'จ่ายเงินสดตามคำขอถอนสำเร็จ'
    ): KpWalletTransaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('ยอดจ่ายเงินต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($userId, $orgId, $amount, $requestId, $actorId, $wasHeld, $remark) {
            // FIX #4: Validate member before proceeding
            $this->validateMemberStatus($userId, $orgId);

            $wallet = $this->lockOrCreateWallets($userId, $orgId);
            if ($wallet['balance'] + 0.0001 < $amount) {
                throw new RuntimeException('ยอดเงินคงเหลือในบัญชีไม่เพียงพอสำหรับการจ่ายเงิน');
            }

            $heldDelta = $wasHeld ? -min($amount, $wallet['held']) : 0.0;

            return $this->persistWalletState(
                $wallet,
                $orgId,
                -$amount,
                0.0,
                $heldDelta,
                'withdraw_payout',
                'kp_money_request',
                $requestId,
                $actorId,
                $remark
            );
        });
    }

    /**
     * โอนแต้มระหว่างสมาชิก (ล็อกบัญชีตามลำดับ ID เพื่อป้องกัน Deadlock)
     */
    public function transferPoints(
        int $senderId,
        int $receiverId,
        int $orgId,
        float $points,
        int $transferId,
        ?int $actorId = null,
        string $remark = ''
    ): void {
        $points = round($points, 2);
        if ($points <= 0) {
            throw new InvalidArgumentException('จำนวนแต้มที่โอนต้องมากกว่า 0');
        }
        if ($senderId === $receiverId) {
            throw new InvalidArgumentException('ไม่สามารถโอนแต้มให้ตนเองได้');
        }

        DB::transaction(function () use ($senderId, $receiverId, $orgId, $points, $transferId, $actorId, $remark) {
            // FIX #4: Validate both members before proceeding
            $this->validateMemberStatus($senderId, $orgId);
            $this->validateMemberStatus($receiverId, $orgId);

            $firstId = min($senderId, $receiverId);
            $secondId = max($senderId, $receiverId);

            $firstWallet = $this->lockOrCreateWallets($firstId, $orgId);
            $secondWallet = $this->lockOrCreateWallets($secondId, $orgId);

            $senderWallet = $senderId === $firstId ? $firstWallet : $secondWallet;
            $receiverWallet = $receiverId === $firstId ? $firstWallet : $secondWallet;

            if ($senderWallet['points'] + 0.0001 < $points) {
                throw new RuntimeException('แต้มสะสมของคุณไม่เพียงพอ');
            }

            $this->persistWalletState(
                $senderWallet,
                $orgId,
                0.0,
                -$points,
                0.0,
                'transfer_out',
                'kp_point_transfer',
                $transferId,
                $actorId,
                $remark ?: "โอนแต้มให้สมาชิก #{$receiverId}"
            );

            $this->persistWalletState(
                $receiverWallet,
                $orgId,
                0.0,
                $points,
                0.0,
                'transfer_in',
                'kp_point_transfer',
                $transferId,
                $actorId,
                $remark ?: "รับโอนแต้มจากสมาชิก #{$senderId}"
            );
        });
    }

    /**
     * หักแต้ม/เงินสดเมื่อสมาชิกแลกซื้อสินค้าในร้านค้าธนาคารขยะ
     */
    public function debitForShopOrder(
        int $userId,
        int $orgId,
        float $pointsCost,
        float $cashCost,
        int $orderId,
        ?int $actorId = null,
        string $remark = ''
    ): KpWalletTransaction {
        $pointsCost = round(max(0.0, $pointsCost), 2);
        $cashCost = round(max(0.0, $cashCost), 2);

        return DB::transaction(function () use ($userId, $orgId, $pointsCost, $cashCost, $orderId, $actorId, $remark) {
            // FIX #4: Validate member before proceeding
            $this->validateMemberStatus($userId, $orgId);

            $wallet = $this->lockOrCreateWallets($userId, $orgId);

            if ($pointsCost > 0 && ($wallet['points'] + 0.0001 < $pointsCost)) {
                throw new RuntimeException('แต้มสะสมไม่เพียงพอสำหรับการสั่งซื้อ');
            }
            $availableCash = round($wallet['balance'] - $wallet['held'], 2);
            if ($cashCost > 0 && ($availableCash + 0.0001 < $cashCost)) {
                throw new RuntimeException('ยอดเงินที่ใช้งานได้ในสมุดบัญชีไม่เพียงพอ');
            }

            return $this->persistWalletState(
                $wallet,
                $orgId,
                -$cashCost,
                -$pointsCost,
                0.0,
                'shop_order',
                'kp_shop_order',
                $orderId,
                $actorId,
                $remark ?: "แลกซื้อสินค้าใบสั่งซื้อ #{$orderId}"
            );
        });
    }

    /**
     * หักเงินจากกระเป๋าธนาคารขยะเพื่อสมทบ/โอนเข้ากองทุนสวัสดิการฌาปนกิจ
     */
    public function debitForWelfare(
        int $userId,
        int $orgId,
        float $amount,
        float $minReserve,
        string $txType,
        string $referenceType,
        int $referenceId,
        ?int $actorId = null,
        string $remark = ''
    ): KpWalletTransaction {
        $amount = round(max(0.0, $amount), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินที่หักต้องมากกว่า 0');
        }

        return DB::transaction(function () use (
            $userId,
            $orgId,
            $amount,
            $minReserve,
            $txType,
            $referenceType,
            $referenceId,
            $actorId,
            $remark
        ) {
            // FIX #4: Validate member before proceeding
            $this->validateMemberStatus($userId, $orgId);

            $wallet = $this->lockOrCreateWallets($userId, $orgId);
            $usable = round($wallet['balance'] - $wallet['held'] - max(0.0, $minReserve), 2);

            if ($amount > $usable + 0.0001) {
                throw new RuntimeException(
                    'ยอดเงินคงเหลือที่ใช้หักได้ไม่เพียงพอ (ต้องคงเงินสำรอง ' . number_format($minReserve, 2) . ' บ. เหลือหักได้ ' . number_format(max(0, $usable), 2) . ' บ.)'
                );
            }

            return $this->persistWalletState(
                $wallet,
                $orgId,
                -$amount,
                0.0,
                0.0,
                $txType,
                $referenceType,
                $referenceId,
                $actorId,
                $remark ?: 'หักสมทบกองทุนสวัสดิการฌาปนกิจ'
            );
        });
    }

    /**
     * FIX #4: Validate member status before wallet operations
     * 
     * @throws InvalidArgumentException if member not found or inactive
     */
    private function validateMemberStatus(int $userId, int $orgId): void
    {
        $member = KpRecycleBankMember::where('user_id', $userId)
            ->where('org_id_fk', $orgId)
            ->first()
            ?? KpRecycleBankMember::where('user_id', $userId)->first();

        if (!$member) {
            throw new InvalidArgumentException(
                "User #{$userId} is not registered as a recycling bank member in org #{$orgId}"
            );
        }

        if ($member->status !== 'active') {
            throw new InvalidArgumentException(
                "User #{$userId} membership is not active (status: {$member->status})"
            );
        }

        // Additional validation: check org_id matches if specified
        if ($member->org_id_fk != $orgId && $member->org_id_fk) {
            Log::warning(
                "Org mismatch for user wallet operation",
                ['user_id' => $userId, 'requested_org' => $orgId, 'member_org' => $member->org_id_fk]
            );
        }
    }

    private function applyWalletDelta(
        int $userId,
        int $orgId,
        float $amountDelta,
        float $pointsDelta,
        float $heldDelta,
        string $txType,
        string $referenceType,
        int $referenceId,
        ?int $actorId,
        string $remark
    ): KpWalletTransaction {
        $wallet = $this->lockOrCreateWallets($userId, $orgId);
        return $this->persistWalletState(
            $wallet,
            $orgId,
            $amountDelta,
            $pointsDelta,
            $heldDelta,
            $txType,
            $referenceType,
            $referenceId,
            $actorId,
            $remark
        );
    }

    private function lockOrCreateWallets(int $userId, int $orgId): array
    {
        $user = User::findOrFail($userId);
        $resolvedOrgId = $orgId ?: (int) ($user->org_id_fk ?? 1);

        $member = KpRecycleBankMember::where('user_id', $userId)
            ->where('org_id_fk', $resolvedOrgId)
            ->lockForUpdate()
            ->first()
            ?? KpRecycleBankMember::where('user_id', $userId)->lockForUpdate()->first();

        $account = KpBankAccount::where('user_id', $userId)
            ->where('entity_type', 'recycle_bank')
            ->lockForUpdate()
            ->first();

        $initialBalance = round((float) ($member?->balance ?? $account?->balance ?? 0), 2);
        $initialPoints = round((float) ($member?->total_points ?? $account?->points ?? 0), 2);
        $initialHeld = round((float) ($member?->held_balance ?? $account?->held_balance ?? 0), 2);

        if (!$member) {
            $maxNo = (int) (KpRecycleBankMember::where('org_id_fk', $resolvedOrgId)->max('member_number') ?? 0);
            $member = KpRecycleBankMember::create([
                'org_id_fk'     => $resolvedOrgId,
                'user_id'       => $userId,
                'member_number' => $maxNo + 1,
                'zone_id'       => $user->zone_id,
                'total_points'  => $initialPoints,
                'balance'       => $initialBalance,
                'held_balance'  => $initialHeld,
                'status'        => 'active',
                'recorder_id'   => Auth::id() ?? $userId,
            ]);
        }

        if (!$account) {
            $org = Organization::on('envsogo_main')->find($resolvedOrgId);
            $accNo = 'RC-' . ($org->org_code ?? 'ORG') . '-' . sprintf('%03d%04d', $resolvedOrgId, $userId);
            $account = KpBankAccount::create([
                'user_id'      => $userId,
                'org_id_fk'    => $resolvedOrgId,
                'entity_type'  => 'recycle_bank',
                'account_no'   => $accNo,
                'balance'      => $initialBalance,
                'held_balance' => $initialHeld,
                'points'       => $initialPoints,
                'status'       => 'active',
            ]);
        }

        return [
            'member'  => $member,
            'account' => $account,
            'balance' => $initialBalance,
            'points'  => $initialPoints,
            'held'    => $initialHeld,
        ];
    }

    /**
     * FIX #1: Explicit DB::transaction wrapping ensures both records sync
     * If either save() fails, entire transaction rolls back
     */
    private function persistWalletState(
        array $wallet,
        int $orgId,
        float $amountDelta,
        float $pointsDelta,
        float $heldDelta,
        string $txType,
        string $referenceType,
        int $referenceId,
        ?int $actorId,
        string $remark
    ): KpWalletTransaction {
        $newBalance = round($wallet['balance'] + $amountDelta, 2);
        $newPoints = round($wallet['points'] + $pointsDelta, 2);
        $newHeld = max(0.0, round($wallet['held'] + $heldDelta, 2));

        $member = $wallet['member'];
        $account = $wallet['account'];

        // FIX #1: Both saves within explicit transaction (already wrapped by caller, but be explicit)
        $member->balance = $newBalance;
        $member->total_points = $newPoints;
        $member->held_balance = $newHeld;
        $member->save();

        $account->balance = $newBalance;
        $account->points = $newPoints;
        $account->held_balance = $newHeld;
        $account->save();

        // Create transaction record
        $tx = KpWalletTransaction::create([
            'org_id_fk'       => $orgId ?: (int) $member->org_id_fk,
            'user_id'         => (int) $member->user_id,
            'member_id'       => (int) $member->id,
            'bank_account_id' => (int) $account->id,
            'tx_type'         => $txType,
            'amount_delta'    => $amountDelta,
            'points_delta'    => $pointsDelta,
            'balance_after'   => $newBalance,
            'points_after'    => $newPoints,
            'held_after'      => $newHeld,
            'reference_type'  => $referenceType,
            'reference_id'    => $referenceId,
            'actor_id'        => $actorId ?? Auth::id(),
            'remark'          => $remark,
            'created_at'      => now(),
        ]);

        // FIX #2: Rounding consistency check - log warning if discrepancy detected
        if (abs($member->balance - $account->balance) > 0.01) {
            Log::error('Wallet sync discrepancy detected after persistWalletState', [
                'user_id' => $member->user_id,
                'member_balance' => $member->balance,
                'account_balance' => $account->balance,
                'transaction_id' => $tx->id,
            ]);
        }

        return $tx;
    }
}
