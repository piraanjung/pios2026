<?php

namespace App\Services;

use App\Models\Admin\Organization;
use App\Models\ApprovalWorkflow;
use App\Models\ApprovalWorkflowStep;
use App\Models\KeptKaya\KpPurchaseTransaction;
use App\Models\KpBulkSale;
use App\Models\User;
use App\Models\WelfareConfigs;
use App\Models\WelfareContribution;
use App\Models\WelfareFundTransaction;
use App\Models\WelfareMember;
use App\Models\WelfarePayout;
use App\Models\WelfarePayoutLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class WelfareService
{
    public function __construct(protected RecycleWalletService $walletService)
    {
    }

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
     * ดึงค่าตั้งค่ากองทุนสวัสดิการแบบ Single Source of Truth (welfare_configs + backfill จาก kp_settings)
     */
    public function getConfig(int $orgId): WelfareConfigs
    {
        $config = WelfareConfigs::where('org_id_fk', $orgId)->first();
        if ($config) {
            return $config;
        }

        $settings = DB::table('kp_settings')
            ->where('org_id_fk', $orgId)
            ->where('key_name', 'like', 'welfare_%')
            ->pluck('key_value', 'key_name');

        return WelfareConfigs::create([
            'org_id_fk'                      => $orgId,
            'min_months_active'              => (int) ($settings['welfare_min_months_active'] ?? 6),
            'min_total_weight'               => (int) ($settings['welfare_min_total_weight'] ?? 50),
            'default_payout_amount'          => (float) ($settings['welfare_default_payout_amount'] ?? 5000.00),
            'workflow_id'                    => !empty($settings['welfare_workflow_id']) ? (int) $settings['welfare_workflow_id'] : null,
            'contribution_fee_per_case'      => (float) ($settings['welfare_non_recycle_member_fee'] ?? 60.00),
            'min_wallet_balance'             => (float) ($settings['welfare_min_wallet_balance'] ?? 300.00),
            'use_central_fund_subsidy'       => filter_var($settings['welfare_use_central_fund_subsidy'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'bulk_sale_profit_share_percent' => 100.00,
            'recycle_deduction_model'        => $settings['welfare_recycle_deduction_model'] ?? 'proportional_deficit',
            'recycle_fixed_fee'              => (float) ($settings['welfare_recycle_fixed_fee'] ?? 30.00),
            'non_recycle_model'              => $settings['welfare_non_recycle_model'] ?? 'fixed',
            'non_recycle_member_fee'         => (float) ($settings['welfare_non_recycle_member_fee'] ?? 90.00),
            'criteria_description'           => null,
        ]);
    }

    /**
     * บันทึกการตั้งค่ากองทุนลง welfare_configs และซิงค์ kp_settings เพื่อความเข้ากันได้ย้อนหลัง
     */
    public function saveConfig(int $orgId, array $data): WelfareConfigs
    {
        return DB::transaction(function () use ($orgId, $data) {
            $config = $this->getConfig($orgId);

            $workflowId = !empty($data['workflow_id']) ? (int) $data['workflow_id'] : null;
            if ($workflowId) {
                ApprovalWorkflow::where('id', $workflowId)->where('org_id_fk', $orgId)->firstOrFail();
            }

            $sharePercent = isset($data['bulk_sale_profit_share_percent'])
                ? min(100.0, max(0.0, (float) $data['bulk_sale_profit_share_percent']))
                : (float) ($config->bulk_sale_profit_share_percent ?? 100.0);

            $config->update([
                'min_months_active'              => (int) $data['min_months_active'],
                'min_total_weight'               => (int) $data['min_total_weight'],
                'default_payout_amount'          => (float) $data['default_payout_amount'],
                'workflow_id'                    => $workflowId,
                'contribution_fee_per_case'      => (float) ($data['contribution_fee_per_case'] ?? $data['non_recycle_member_fee'] ?? $config->contribution_fee_per_case),
                'min_wallet_balance'             => (float) ($data['min_wallet_balance'] ?? 300),
                'use_central_fund_subsidy'       => (bool) ($data['use_central_fund_subsidy'] ?? true),
                'bulk_sale_profit_share_percent' => $sharePercent,
                'recycle_deduction_model'        => $data['recycle_deduction_model'] ?? 'proportional_deficit',
                'recycle_fixed_fee'              => (float) ($data['recycle_fixed_fee'] ?? 0),
                'non_recycle_model'              => $data['non_recycle_model'] ?? 'fixed',
                'non_recycle_member_fee'         => (float) ($data['non_recycle_member_fee'] ?? 0),
                'criteria_description'           => $data['criteria_description'] ?? $config->criteria_description,
            ]);

            $mirror = [
                'welfare_min_months_active'        => (string) $config->min_months_active,
                'welfare_min_total_weight'         => (string) $config->min_total_weight,
                'welfare_default_payout_amount'    => (string) $config->default_payout_amount,
                'welfare_min_wallet_balance'       => (string) $config->min_wallet_balance,
                'welfare_workflow_id'              => (string) ($config->workflow_id ?? ''),
                'welfare_use_central_fund_subsidy' => $config->use_central_fund_subsidy ? '1' : '0',
                'welfare_recycle_deduction_model'  => (string) $config->recycle_deduction_model,
                'welfare_recycle_fixed_fee'        => (string) $config->recycle_fixed_fee,
                'welfare_non_recycle_model'        => (string) $config->non_recycle_model,
                'welfare_non_recycle_member_fee'   => (string) $config->non_recycle_member_fee,
            ];

            foreach ($mirror as $key => $val) {
                DB::table('kp_settings')->updateOrInsert(
                    ['org_id_fk' => $orgId, 'key_name' => $key],
                    ['key_value' => $val, 'updated_at' => now(), 'created_at' => now()]
                );
            }

            return $config->fresh();
        });
    }

    /**
     * ซิงค์กำไรส่วนต่างจาก kp_bulk_sales เข้าสมุดบัญชีกองทุนกลางอัตโนมัติ (Idempotent)
     */
    public function syncBulkSaleToFund(KpBulkSale $bulkSale, ?int $actorId = null): void
    {
        $orgId = (int) $bulkSale->org_id_fk;
        $config = $this->getConfig($orgId);
        $sharePct = max(0.0, min(100.0, (float) ($config->bulk_sale_profit_share_percent ?? 100.0)));
        $targetProfit = round(max(0.0, (float) $bulkSale->profit_amount) * ($sharePct / 100.0), 2);

        DB::transaction(function () use ($bulkSale, $orgId, $targetProfit, $sharePct, $actorId) {
            $inSum = (float) WelfareFundTransaction::where('org_id_fk', $orgId)
                ->where('reference_type', 'kp_bulk_sale')
                ->where('reference_id', $bulkSale->id)
                ->where('direction', 'in')
                ->sum('amount');

            $outSum = (float) WelfareFundTransaction::where('org_id_fk', $orgId)
                ->where('reference_type', 'kp_bulk_sale')
                ->where('reference_id', $bulkSale->id)
                ->where('direction', 'out')
                ->sum('amount');

            $alreadySynced = round($inSum - $outSum, 2);
            $delta = round($targetProfit - $alreadySynced, 2);

            if (abs($delta) < 0.01) {
                return;
            }

            $direction = $delta > 0 ? 'in' : 'out';
            $txType = abs($alreadySynced) < 0.01 ? 'bulk_sale_profit' : 'bulk_sale_adjust';
            $note = abs($alreadySynced) < 0.01
                ? "กำไรขายขยะล๊อตใหญ่ #{$bulkSale->id} ({$bulkSale->buyer_name}) สัดส่วน {$sharePct}%"
                : "ปรับปรุงยอดกำไรขายขยะล๊อตใหญ่ #{$bulkSale->id} ({$bulkSale->buyer_name})";

            $this->recordLedgerEntry(
                $orgId,
                $direction,
                $txType,
                abs($delta),
                'bank_transfer',
                'kp_bulk_sale',
                (int) $bulkSale->id,
                null,
                $actorId ?? (int) ($bulkSale->recorder_id ?? 0),
                null,
                $note,
                $bulkSale->sale_date ? ($bulkSale->sale_date . ' 12:00:00') : null
            );
        });
    }

    /**
     * ซิงค์ข้อมูลกำไรขายขยะล๊อตใหญ่เก่าๆ และยอดจ่ายเคสเก่าที่ยังไม่เคยลงบัญชี (สำหรับข้อมูลเดิมก่อนอัปเกรด)
     */
    public function syncHistoricalRecords(int $orgId): void
    {
        $sales = KpBulkSale::where('org_id_fk', $orgId)->orderBy('id')->get();
        foreach ($sales as $sale) {
            $this->syncBulkSaleToFund($sale, (int) ($sale->recorder_id ?? 0));
        }

        $paidPayouts = WelfarePayout::where('org_id_fk', $orgId)->where('status', 'paid')->orderBy('id')->get();
        foreach ($paidPayouts as $payout) {
            $exists = WelfareFundTransaction::where('org_id_fk', $orgId)
                ->where('reference_type', 'welfare_payout')
                ->where('reference_id', $payout->id)
                ->where('tx_type', 'payout_disbursement')
                ->exists();
            if (!$exists && (float) $payout->amount > 0) {
                $this->recordLedgerEntry(
                    $orgId,
                    'out',
                    'payout_disbursement',
                    (float) $payout->amount,
                    $payout->payout_channel ?: 'cash',
                    'welfare_payout',
                    (int) $payout->id,
                    (int) $payout->user_id,
                    (int) ($payout->approver_id ?? $payout->requester_id),
                    $payout->transfer_slip_img,
                    "เบิกจ่ายสวัสดิการเคส #{$payout->id}: {$payout->deceased_name}",
                    $payout->paid_at ? $payout->paid_at->toDateTimeString() : null
                );
            }
        }
    }

    /**
     * สรุปยอดทางบัญชีและสภาพคล่องของกองทุนสวัสดิการฌาปนกิจ
     */
    public function getFundSummary(int $orgId): array
    {
        $this->syncHistoricalRecords($orgId);

        $latest = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->orderByDesc('id')
            ->first();

        $totalCashInFund = $latest ? (float) $latest->balance_after : 0.0;

        $inByChannel = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->where('direction', 'in')
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $outByChannel = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->where('direction', 'out')
            ->selectRaw('payment_method, SUM(amount) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $cashOnHand = round((float) ($inByChannel['cash'] ?? 0) - (float) ($outByChannel['cash'] ?? 0), 2);
        $bankBalance = round(
            ((float) ($inByChannel['bank_transfer'] ?? 0) + (float) ($inByChannel['recycle_wallet'] ?? 0) + (float) ($inByChannel['bulk_sale'] ?? 0))
            - ((float) ($outByChannel['bank_transfer'] ?? 0) + (float) ($outByChannel['recycle_wallet'] ?? 0) + (float) ($outByChannel['bulk_sale'] ?? 0)),
            2
        );

        $inByType = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->where('direction', 'in')
            ->selectRaw('tx_type, SUM(amount) as total')
            ->groupBy('tx_type')
            ->pluck('total', 'tx_type');

        $outByType = WelfareFundTransaction::where('org_id_fk', $orgId)
            ->where('direction', 'out')
            ->selectRaw('tx_type, SUM(amount) as total')
            ->groupBy('tx_type')
            ->pluck('total', 'tx_type');

        $bulkSaleProfit = round((float) ($inByType['bulk_sale_profit'] ?? 0) + (float) ($inByType['bulk_sale_adjust'] ?? 0) - (float) ($outByType['bulk_sale_adjust'] ?? 0), 2);
        $contributionsCollected = round(
            (float) ($inByType['contribution_cash'] ?? 0)
            + (float) ($inByType['contribution_transfer'] ?? 0)
            + (float) ($inByType['contribution_wallet_auto'] ?? 0)
            + (float) WelfareContribution::where('org_id_fk', $orgId)->where('status', 'paid')->where('payment_method', 'prepaid_fund')->sum('amount'),
            2
        );
        $fundDepositsTotal = round((float) ($inByType['fund_deposit'] ?? 0), 2);
        $totalPaid = round((float) ($outByType['payout_disbursement'] ?? 0), 2);
        $fundWithdrawalsTotal = round((float) ($outByType['fund_withdraw'] ?? 0), 2);

        $memberPrepaidTotal = round((float) WelfareMember::where('org_id_fk', $orgId)->sum('prepaid_balance'), 2);
        $centralFundBalance = round($totalCashInFund - $memberPrepaidTotal, 2);

        $pendingReceivables = round((float) WelfareContribution::where('org_id_fk', $orgId)->where('status', 'pending')->sum('amount'), 2);
        $pendingCount = (int) WelfareContribution::where('org_id_fk', $orgId)->where('status', 'pending')->count();
        $pendingApprovalsCount = (int) WelfarePayout::where('org_id_fk', $orgId)->where('status', 'pending_approval')->count();

        return [
            'fund_balance'            => $centralFundBalance,
            'central_fund_balance'    => $centralFundBalance,
            'member_prepaid_total'    => $memberPrepaidTotal,
            'total_cash_in_fund'      => round($totalCashInFund, 2),
            'cash_on_hand'            => $cashOnHand,
            'bank_balance'            => $bankBalance,
            'total_profit'            => $bulkSaleProfit,
            'bulk_sale_allocated'     => $bulkSaleProfit,
            'contributions_collected' => $contributionsCollected,
            'fund_deposits_total'     => $fundDepositsTotal,
            'fund_withdrawals_total'  => $fundWithdrawalsTotal,
            'total_paid'              => $totalPaid,
            'pending_receivables'     => $pendingReceivables,
            'pending_count'           => $pendingCount,
            'pending_approvals_count' => $pendingApprovalsCount,
        ];
    }

    /**
     * บันทึกรายการลงสมุดบัญชีกองทุนกลาง (Atomic Balance Locking)
     */
    public function recordLedgerEntry(
        int $orgId,
        string $direction,
        string $txType,
        float $amount,
        string $paymentMethod = 'cash',
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $userId = null,
        ?int $actorId = null,
        ?string $slipImg = null,
        ?string $note = null,
        ?string $txDate = null
    ): WelfareFundTransaction {
        $amount = round($amount, 2);
        if (!in_array($direction, ['in', 'out'], true)) {
            throw new InvalidArgumentException('ทิศทางบัญชีต้องเป็น in หรือ out');
        }
        if ($amount < 0) {
            throw new InvalidArgumentException('จำนวนเงินในรายการบัญชีต้องไม่ติดลบ');
        }

        return DB::transaction(function () use (
            $orgId,
            $direction,
            $txType,
            $amount,
            $paymentMethod,
            $referenceType,
            $referenceId,
            $userId,
            $actorId,
            $slipImg,
            $note,
            $txDate
        ) {
            $latest = WelfareFundTransaction::where('org_id_fk', $orgId)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $currentBalance = $latest ? (float) $latest->balance_after : 0.0;
            $delta = $direction === 'in' ? $amount : -$amount;
            $newBalance = round($currentBalance + $delta, 2);

            $txNo = 'WF-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            return WelfareFundTransaction::create([
                'org_id_fk'      => $orgId,
                'tx_no'          => $txNo,
                'direction'      => $direction,
                'tx_type'        => $txType,
                'amount'         => $amount,
                'balance_after'  => $newBalance,
                'payment_method' => $paymentMethod,
                'reference_type' => $referenceType,
                'reference_id'   => $referenceId,
                'user_id'        => $userId,
                'actor_id'       => $actorId ?? Auth::id(),
                'slip_img'       => $slipImg,
                'note'           => $note,
                'tx_date'        => $txDate ?: now(),
            ]);
        });
    }

    /**
     * รายการบริหารเงินกองทุนกลาง: ฝากเข้ากองทุน / ถอนจ่ายบริหาร / โอนย้ายระหว่างเงินสดกับธนาคาร
     */
    public function recordFundOperation(
        int $orgId,
        string $operation,
        float $amount,
        string $paymentMethod = 'cash',
        ?string $toMethod = null,
        ?int $actorId = null,
        ?string $slipPath = null,
        string $note = ''
    ): array {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($orgId, $operation, $amount, $paymentMethod, $toMethod, $actorId, $slipPath, $note) {
            $summary = $this->getFundSummary($orgId);

            if ($operation === 'deposit') {
                $tx = $this->recordLedgerEntry(
                    $orgId,
                    'in',
                    'fund_deposit',
                    $amount,
                    $paymentMethod,
                    'fund_operation',
                    null,
                    null,
                    $actorId,
                    $slipPath,
                    $note ?: 'นำเงินฝากเข้ากองทุนกลาง'
                );
                return ['tx' => $tx];
            }

            if ($operation === 'withdraw') {
                if ($amount > $summary['central_fund_balance'] + 0.0001) {
                    throw new RuntimeException(
                        'ยอดเงินกองทุนกลางสุทธิไม่เพียงพอให้ถอน (คงเหลือ ' . number_format($summary['central_fund_balance'], 2) . ' บ.)'
                    );
                }
                if ($paymentMethod === 'cash' && $amount > $summary['cash_on_hand'] + 0.0001) {
                    throw new RuntimeException('เงินสดคงเหลือในมือไม่เพียงพอ (คงเหลือ ' . number_format($summary['cash_on_hand'], 2) . ' บ.) กรุณาโอนย้ายหรือจ่ายผ่านบัญชีธนาคาร');
                }
                $tx = $this->recordLedgerEntry(
                    $orgId,
                    'out',
                    'fund_withdraw',
                    $amount,
                    $paymentMethod,
                    'fund_operation',
                    null,
                    null,
                    $actorId,
                    $slipPath,
                    $note ?: 'ถอนเงินออกจากกองทุนกลาง'
                );
                return ['tx' => $tx];
            }

            if ($operation === 'transfer') {
                $from = $paymentMethod === 'bank_transfer' ? 'bank_transfer' : 'cash';
                $to = $toMethod ?: ($from === 'cash' ? 'bank_transfer' : 'cash');
                if ($from === $to) {
                    throw new InvalidArgumentException('บัญชีต้นทางและปลายทางต้องต่างกัน');
                }
                if ($from === 'cash' && $amount > $summary['cash_on_hand'] + 0.0001) {
                    throw new RuntimeException('เงินสดคงเหลือในมือไม่พอโอนเข้าธนาคาร (มีอยู่ ' . number_format($summary['cash_on_hand'], 2) . ' บ.)');
                }
                if ($from === 'bank_transfer' && $amount > $summary['bank_balance'] + 0.0001) {
                    throw new RuntimeException('ยอดเงินในบัญชีธนาคารไม่พอถอนเป็นเงินสด (มีอยู่ ' . number_format($summary['bank_balance'], 2) . ' บ.)');
                }

                $fromLabel = $from === 'cash' ? 'เงินสดหน้างาน' : 'บัญชีธนาคารกองทุน';
                $toLabel = $to === 'cash' ? 'เงินสดหน้างาน' : 'บัญชีธนาคารกองทุน';
                $baseNote = $note ?: "โอนย้ายเงินกองทุน: {$fromLabel} -> {$toLabel}";

                $outTx = $this->recordLedgerEntry(
                    $orgId,
                    'out',
                    'fund_transfer_internal',
                    $amount,
                    $from,
                    'fund_transfer',
                    null,
                    null,
                    $actorId,
                    $slipPath,
                    $baseNote . ' [ตัดออกต้นทาง]'
                );
                $inTx = $this->recordLedgerEntry(
                    $orgId,
                    'in',
                    'fund_transfer_internal',
                    $amount,
                    $to,
                    'fund_transfer',
                    $outTx->id,
                    null,
                    $actorId,
                    $slipPath,
                    $baseNote . ' [รับเข้าปลายทาง]'
                );
                $outTx->update(['reference_id' => $inTx->id]);

                return ['out_tx' => $outTx, 'in_tx' => $inTx];
            }

            throw new InvalidArgumentException('ประเภทรายการไม่ถูกต้อง');
        });
    }

    /**
     * สมาชิกฝากเงินล่วงหน้าเข้ากองทุน (เงินสด/โอน หรือ โอนจากกระเป๋าธนาคารขยะ) และเลือกตัดยอดค้างอัตโนมัติ
     */
    public function depositMemberPrepaid(
        int $orgId,
        int $userId,
        float $amount,
        string $sourceType = 'cash',
        ?int $actorId = null,
        ?string $slipPath = null,
        string $note = '',
        bool $autoSettlePending = true
    ): array {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินฝากต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($orgId, $userId, $amount, $sourceType, $actorId, $slipPath, $note, $autoSettlePending) {
            $member = WelfareMember::where('org_id_fk', $orgId)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            if (!$member) {
                throw new RuntimeException('ผู้ใช้งานรายนี้ยังไม่ได้ลงทะเบียนเป็นสมาชิกกองทุนฌาปนกิจ');
            }

            $config = $this->getConfig($orgId);
            $ledgerMethod = $sourceType;
            $txType = 'member_prepaid_deposit';

            if ($sourceType === 'wallet_transfer') {
                $txType = 'wallet_to_welfare_transfer';
                $ledgerMethod = 'recycle_wallet';
                $this->walletService->debitForWelfare(
                    $userId,
                    $orgId,
                    $amount,
                    (float) ($config->min_wallet_balance ?? 0),
                    'welfare_transfer',
                    'welfare_member',
                    (int) $member->id,
                    $actorId,
                    $note ?: 'โอนเงินจากธนาคารขยะเข้าบัญชีกองทุนฌาปนกิจ'
                );
            }

            $member->prepaid_balance = round((float) $member->prepaid_balance + $amount, 2);
            $member->save();

            $ledgerTx = $this->recordLedgerEntry(
                $orgId,
                'in',
                $txType,
                $amount,
                $ledgerMethod,
                'welfare_member',
                (int) $member->id,
                $userId,
                $actorId,
                $slipPath,
                $note ?: ($sourceType === 'wallet_transfer'
                    ? 'สมาชิกโอนเงินจากธนาคารขยะเข้าฝากล่วงหน้ากองทุน'
                    : 'รับฝากเงินล่วงหน้าสมาชิกเข้ากองทุน')
            );

            $settledItems = [];
            if ($autoSettlePending) {
                $pendingList = WelfareContribution::where('org_id_fk', $orgId)
                    ->where('user_id', $userId)
                    ->where('status', 'pending')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                foreach ($pendingList as $pending) {
                    $need = round((float) $pending->amount, 2);
                    if ((float) $member->prepaid_balance + 0.0001 >= $need) {
                        $member->prepaid_balance = round((float) $member->prepaid_balance - $need, 2);
                        $member->total_contributed = round((float) $member->total_contributed + $need, 2);
                        $member->save();

                        $receiptNo = 'WF-RCP-' . now()->format('Ymd') . '-' . str_pad((string) $pending->id, 5, '0', STR_PAD_LEFT);
                        $pending->update([
                            'payment_method' => 'prepaid_fund',
                            'status'         => 'paid',
                            'receipt_no'     => $receiptNo,
                            'collected_by'   => $actorId ?? Auth::id(),
                            'paid_at'        => now(),
                            'note'           => trim(($pending->note ?? '') . ' [ตัดยอดอัตโนมัติจากเงินฝากล่วงหน้า]'),
                        ]);
                        $settledItems[] = $pending->fresh();
                    }
                }
            }

            return [
                'member'        => $member->fresh(),
                'ledger_tx'     => $ledgerTx,
                'settled_items' => $settledItems,
                'receipt_no'    => $ledgerTx->tx_no,
            ];
        });
    }

    /**
     * ตรวจสอบคุณสมบัติรับสวัสดิการของสมาชิกกองทุน
     */
    public function checkEligibility(int $orgId, int $userId): array
    {
        $config = $this->getConfig($orgId);
        $user = User::findOrFail($userId);
        $member = WelfareMember::where('org_id_fk', $orgId)->where('user_id', $userId)->first();

        $joinDate = $member && $member->registered_at ? $member->registered_at : $user->created_at;
        $monthsActive = $joinDate ? $joinDate->diffInMonths(now()) : 0;

        $totalWeight = (float) KpPurchaseTransaction::where('user_id', $userId)
            ->where('status', 'completed')
            ->sum('total_weight');

        $isContributionOnly = $member && $member->membership_type === 'contribution_only';
        $isActiveMember = !$member || $member->status === 'active';
        $weightOk = $isContributionOnly || ($totalWeight >= (float) $config->min_total_weight);
        $monthsOk = $monthsActive >= (int) $config->min_months_active;

        $pendingCount = WelfareContribution::where('org_id_fk', $orgId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->count();
        $pendingAmount = (float) WelfareContribution::where('org_id_fk', $orgId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->sum('amount');

        $walletSummary = $this->walletService->getWalletSummary($userId, $orgId);

        return [
            'is_eligible' => $isActiveMember && $monthsOk && $weightOk,
            'membership_type' => $member?->membership_type ?? 'none',
            'member_status' => $member?->status ?? 'unregistered',
            'details' => [
                'months_active'     => number_format((float) $monthsActive, 1),
                'total_weight'      => number_format($totalWeight, 2),
                'required_months'   => (int) $config->min_months_active,
                'required_weight'   => (int) $config->min_total_weight,
                'suggested_payout'  => (float) $config->default_payout_amount,
                'prepaid_balance'   => round((float) ($member?->prepaid_balance ?? 0), 2),
                'wallet_balance'    => $walletSummary['balance'],
                'wallet_available'  => $walletSummary['available_balance'],
                'pending_count'     => $pendingCount,
                'pending_amount'    => round($pendingAmount, 2),
                'is_contribution_only' => $isContributionOnly,
            ],
        ];
    }

    /**
     * สร้างคำร้องขอเบิกจ่ายสวัสดิการเข้าสู่สายการอนุมัติ (Workflow)
     */
    public function createPayoutRequest(int $orgId, array $data, int $requesterId): WelfarePayout
    {
        $config = $this->getConfig($orgId);

        $workflow = null;
        if ($config->workflow_id) {
            $workflow = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order')])
                ->where('id', $config->workflow_id)
                ->where('is_active', 1)
                ->first();
        }
        if (!$workflow) {
            $workflow = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order')])
                ->where('org_id_fk', $orgId)
                ->where('is_active', 1)
                ->first();
        }

        if (!$workflow || $workflow->steps->isEmpty()) {
            throw new RuntimeException('ยังไม่ได้กำหนดสายการอนุมัติ (Approval Workflow) หรือไม่มีขั้นตอนอนุมัติ กรุณาตั้งค่าที่เมนู ตั้งค่าเกณฑ์สวัสดิการ');
        }

        $firstStep = $workflow->steps->first();

        return DB::transaction(function () use ($orgId, $data, $requesterId, $firstStep, $config) {
            $amount = isset($data['amount']) && (float) $data['amount'] > 0
                ? round((float) $data['amount'], 2)
                : (float) $config->default_payout_amount;

            $payout = WelfarePayout::create([
                'org_id_fk'             => $orgId,
                'user_id'               => (int) $data['user_id'],
                'deceased_name'         => $data['deceased_name'],
                'beneficiary_name'      => $data['beneficiary_name'],
                'amount'                => $amount,
                'payout_channel'        => $data['payout_channel'] ?? 'cash',
                'beneficiary_bank_info' => $data['beneficiary_bank_info'] ?? null,
                'requester_id'          => $requesterId,
                'current_step_id'       => $firstStep->id,
                'status'                => 'pending_approval',
                'death_certificate_img' => $data['death_certificate_img'] ?? null,
                'note'                  => $data['note'] ?? null,
            ]);

            WelfarePayoutLog::create([
                'payout_id'         => $payout->id,
                'step_id'           => null,
                'action_by_user_id' => $requesterId,
                'status'            => 'submitted',
                'note'              => $data['submit_note'] ?? 'ยื่นคำร้องขอเบิกจ่ายเงินสวัสดิการเข้าสู่สายการอนุมัติ',
            ]);

            return $payout->fresh();
        });
    }

    /**
     * ตรวจสอบสิทธิ์ผู้ใช้งานในขั้นตอนการอนุมัติปัจจุบันอย่างเคร่งครัด
     */
    public function canUserApproveStep(User $user, ApprovalWorkflowStep $step): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }
        if ($step->specific_user_id && (int) $step->specific_user_id === (int) $user->id) {
            return true;
        }
        if ($step->role_name && $user->hasRole($step->role_name)) {
            return true;
        }
        if (!$step->specific_user_id && !$step->role_name && $user->hasRole('Admin')) {
            return true;
        }
        return false;
    }

    /**
     * ดำเนินการอนุมัติ / ปฏิเสธ / ตีกลับ คำร้องขอเบิกสวัสดิการ
     */
    public function processApprovalAction(
        WelfarePayout $payout,
        User $actor,
        string $action,
        ?string $note = null,
        ?string $attachmentPath = null,
        array $paymentDetails = []
    ): array {
        if ($payout->status !== 'pending_approval') {
            throw new RuntimeException('คำร้องนี้ไม่อยู่ในสถานะรออนุมัติแล้ว');
        }

        $currentStep = ApprovalWorkflowStep::find($payout->current_step_id);
        if (!$currentStep) {
            throw new RuntimeException('ไม่พบข้อมูลขั้นตอนการอนุมัติปัจจุบัน');
        }

        if (!$this->canUserApproveStep($actor, $currentStep)) {
            throw new RuntimeException(
                'คุณไม่มีสิทธิ์พิจารณาขั้นตอนนี้ (ต้องเป็น ' . ($currentStep->role_name ?: 'ผู้มีรายชื่อเฉพาะในขั้นตอน') . ')'
            );
        }

        if (!in_array($action, ['approve', 'reject', 'return'], true)) {
            throw new InvalidArgumentException('คำสั่งการอนุมัติไม่ถูกต้อง');
        }

        return DB::transaction(function () use ($payout, $actor, $currentStep, $action, $note, $attachmentPath, $paymentDetails) {
            if ($action === 'reject' || $action === 'return') {
                $newStatus = $action === 'reject' ? 'rejected' : 'returned';
                WelfarePayoutLog::create([
                    'payout_id'         => $payout->id,
                    'step_id'           => $currentStep->id,
                    'action_by_user_id' => $actor->id,
                    'status'            => $action === 'reject' ? 'rejected' : 'returned',
                    'attachment_path'   => $attachmentPath,
                    'note'              => $note ?: ($action === 'reject' ? 'ปฏิเสธคำร้อง' : 'ส่งกลับเพื่อแก้ไขข้อมูล'),
                ]);

                $payout->update([
                    'status'          => $newStatus,
                    'current_step_id' => null,
                    'approver_id'     => $actor->id,
                ]);

                return ['status' => $newStatus, 'message' => $action === 'reject' ? 'ปฏิเสธคำร้องเรียบร้อยแล้ว' : 'ตีกลับคำร้องให้แก้ไขเรียบร้อยแล้ว'];
            }

            WelfarePayoutLog::create([
                'payout_id'         => $payout->id,
                'step_id'           => $currentStep->id,
                'action_by_user_id' => $actor->id,
                'status'            => 'approved',
                'attachment_path'   => $attachmentPath,
                'note'              => $note ?: 'อนุมัติผ่านขั้นตอนที่ ' . $currentStep->step_order,
            ]);

            $nextStep = ApprovalWorkflowStep::where('workflow_id', $currentStep->workflow_id)
                ->where('step_order', '>', $currentStep->step_order)
                ->orderBy('step_order', 'asc')
                ->first();

            if ($nextStep) {
                $payout->update(['current_step_id' => $nextStep->id]);
                return [
                    'status'  => 'pending_approval',
                    'message' => "อนุมัติขั้นตอนที่ {$currentStep->step_order} เรียบร้อย ส่งต่อให้ " . ($nextStep->role_name ?: 'ผู้มีสิทธิ์ขั้นถัดไป'),
                ];
            }

            // Final approval -> record disbursement, compute subsidy vs member collection
            $orgId = (int) $payout->org_id_fk;
            $channel = $paymentDetails['payout_channel'] ?? $payout->payout_channel ?? 'cash';
            if (!in_array($channel, ['cash', 'bank_transfer'], true)) {
                $channel = $channel === 'transfer' ? 'bank_transfer' : 'cash';
            }

            $voucherNo = 'WF-VCH-' . now()->format('Ymd') . '-' . str_pad((string) $payout->id, 4, '0', STR_PAD_LEFT);
            $transferSlip = $paymentDetails['transfer_slip_img'] ?? $payout->transfer_slip_img;
            $bankInfo = $paymentDetails['beneficiary_bank_info'] ?? $payout->beneficiary_bank_info;

            $payout->update([
                'status'                => 'paid',
                'approver_id'           => $actor->id,
                'current_step_id'       => null,
                'paid_at'               => now(),
                'voucher_no'            => $voucherNo,
                'payout_channel'        => $channel,
                'beneficiary_bank_info' => $bankInfo,
                'transfer_slip_img'     => $transferSlip,
            ]);

            $this->recordLedgerEntry(
                $orgId,
                'out',
                'payout_disbursement',
                (float) $payout->amount,
                $channel,
                'welfare_payout',
                (int) $payout->id,
                (int) $payout->user_id,
                (int) $actor->id,
                $transferSlip ?: $attachmentPath,
                "เบิกจ่ายสวัสดิการ {$voucherNo} ให้ {$payout->beneficiary_name} (กรณี {$payout->deceased_name})"
            );

            $collectionSummary = $this->processCaseContributions($payout->fresh(), (int) $actor->id);

            return [
                'status'  => 'paid',
                'message' => "อนุมัติครบทุกขั้นตอนและออกใบสำคัญจ่าย {$voucherNo} สำเร็จ! (หักอัตโนมัติ {$collectionSummary['auto_count']} ราย, รอเก็บเงินสด {$collectionSummary['pending_count']} ราย)",
                'summary' => $collectionSummary,
            ];
        });
    }

    /**
     * คำนวณและหักเงินสมทบรายเคสตามนโยบาย 3 ส่วนหลังอนุมัติจ่ายครบทุกขั้นตอน
     */
    public function processCaseContributions(WelfarePayout $payout, int $actorId): array
    {
        $orgId = (int) $payout->org_id_fk;
        $config = $this->getConfig($orgId);

        $members = WelfareMember::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->where('user_id', '!=', $payout->user_id)
            ->with('user')
            ->get();

        if ($members->isEmpty()) {
            return ['auto_count' => 0, 'pending_count' => 0, 'subsidy_used' => 0];
        }

        // ประเมินเงินกองทุนกลางที่มีอยู่ก่อนจะนำไปสมทบ (เงินสดหลังหักยอดเงินฝากล่วงหน้าสมาชิก)
        $summary = $this->getFundSummary($orgId);
        // บวกยอด payout นี้กลับชั่วคราวเพื่อดูว่าก่อนจ่ายมีกองทุนกลางช่วยได้เท่าไร
        $availableCentralBeforePayout = max(0.0, round($summary['central_fund_balance'] + (float) $payout->amount, 2));
        $subsidyUsed = $config->use_central_fund_subsidy
            ? min((float) $payout->amount, $availableCentralBeforePayout)
            : 0.0;
        $deficit = max(0.0, round((float) $payout->amount - $subsidyUsed, 2));

        $recycleMembers = $members->where('membership_type', 'both');
        $nonRecycleMembers = $members->where('membership_type', 'contribution_only');

        $recycleCount = $recycleMembers->count();
        $nonRecycleCount = $nonRecycleMembers->count();

        // คำนวณเรทต่อคนสำหรับกลุ่มสมาชิกธนาคารขยะและกลุ่มสมาชิกทั่วไป
        $recycleFee = 0.0;
        if ($config->recycle_deduction_model === 'fixed') {
            $recycleFee = (float) $config->recycle_fixed_fee;
        } elseif ($config->recycle_deduction_model === 'proportional_deficit') {
            $estNonRecycleFixed = ($config->non_recycle_model === 'fixed')
                ? ($nonRecycleCount * (float) $config->non_recycle_member_fee)
                : 0.0;

            if ($config->non_recycle_model === 'same_as_recycle') {
                $totalPaying = max(1, $recycleCount + $nonRecycleCount);
                $recycleFee = $deficit > 0 ? round($deficit / $totalPaying, 2) : 0.0;
            } else {
                $remForRecycle = max(0.0, $deficit - $estNonRecycleFixed);
                $recycleFee = ($recycleCount > 0 && $remForRecycle > 0)
                    ? round($remForRecycle / $recycleCount, 2)
                    : 0.0;
            }
        }

        $nonRecycleFee = $config->non_recycle_model === 'same_as_recycle'
            ? $recycleFee
            : (float) $config->non_recycle_member_fee;

        if (!$config->use_central_fund_subsidy && $recycleFee <= 0 && $nonRecycleFee <= 0) {
            $nonRecycleFee = (float) ($config->contribution_fee_per_case ?: 60.00);
        }

        $payout->update([
            'fund_subsidy_amount'     => round($subsidyUsed, 2),
            'member_collected_target' => round(($recycleCount * $recycleFee) + ($nonRecycleCount * $nonRecycleFee), 2),
        ]);

        $autoCount = 0;
        $pendingCount = 0;
        $minReserve = max(0.0, (float) ($config->min_wallet_balance ?? 0));

        foreach ($members as $member) {
            if ($member->membership_type === 'waste_only') {
                continue;
            }

            $fee = $member->membership_type === 'contribution_only' ? $nonRecycleFee : $recycleFee;
            $fee = round($fee, 2);
            if ($fee <= 0) {
                WelfareContribution::create([
                    'org_id_fk'      => $orgId,
                    'user_id'        => $member->user_id,
                    'payout_id'      => $payout->id,
                    'amount'         => 0.00,
                    'payment_method' => 'auto_wallet',
                    'status'         => 'exempted',
                    'paid_at'        => now(),
                    'note'           => 'ได้รับการยกเว้นตามนโยบายกองทุนกลาง/กำไรขยะเพียงพอ',
                ]);
                continue;
            }

            $remainingToCollect = $fee;
            $lockedMember = WelfareMember::where('id', $member->id)->lockForUpdate()->first();

            // ขั้นตอน 1: หักจากยอดเงินฝากล่วงหน้าในบัญชีกองทุนก่อน (prepaid_balance)
            if ($lockedMember && (float) $lockedMember->prepaid_balance > 0) {
                $usePrepaid = min($remainingToCollect, (float) $lockedMember->prepaid_balance);
                $usePrepaid = round($usePrepaid, 2);
                if ($usePrepaid > 0) {
                    $lockedMember->prepaid_balance = round((float) $lockedMember->prepaid_balance - $usePrepaid, 2);
                    $lockedMember->total_contributed = round((float) $lockedMember->total_contributed + $usePrepaid, 2);
                    $lockedMember->save();

                    $contrib = WelfareContribution::create([
                        'org_id_fk'      => $orgId,
                        'user_id'        => $member->user_id,
                        'payout_id'      => $payout->id,
                        'amount'         => $usePrepaid,
                        'payment_method' => 'prepaid_fund',
                        'status'         => 'paid',
                        'collected_by'   => $actorId,
                        'paid_at'        => now(),
                        'note'           => "หักจากเงินฝากล่วงหน้าเข้ากองทุน (คงเหลือฝากล่วงหน้า {$lockedMember->prepaid_balance} บ.)",
                    ]);
                    $contrib->update([
                        'receipt_no' => 'WF-PPD-' . now()->format('Ymd') . '-' . str_pad((string) $contrib->id, 5, '0', STR_PAD_LEFT),
                    ]);

                    $remainingToCollect = round($remainingToCollect - $usePrepaid, 2);
                    $autoCount++;
                }
            }

            // ขั้นตอน 2: หากยังมียอดคงเหลือ ให้พยายามหักจากกระเป๋าธนาคารขยะ (คงเหลือขั้นต่ำ min_wallet_balance)
            if ($remainingToCollect > 0.009) {
                $wallet = $this->walletService->getWalletSummary($member->user_id, $orgId);
                $usableWallet = max(0.0, round($wallet['available_balance'] - $minReserve, 2));

                if ($usableWallet >= 1.0) {
                    $deductFromWallet = min($remainingToCollect, $usableWallet);
                    $deductFromWallet = round($deductFromWallet, 2);

                    if ($deductFromWallet > 0) {
                        $walletTx = $this->walletService->debitForWelfare(
                            $member->user_id,
                            $orgId,
                            $deductFromWallet,
                            $minReserve,
                            'welfare_deduct',
                            'welfare_payout',
                            (int) $payout->id,
                            $actorId,
                            "หักสมทบฌาปนกิจเคส #{$payout->id} ({$payout->deceased_name})"
                        );

                        $lockedMember->total_contributed = round((float) $lockedMember->total_contributed + $deductFromWallet, 2);
                        $lockedMember->save();

                        $contrib = WelfareContribution::create([
                            'org_id_fk'      => $orgId,
                            'user_id'        => $member->user_id,
                            'payout_id'      => $payout->id,
                            'amount'         => $deductFromWallet,
                            'payment_method' => 'auto_wallet',
                            'status'         => 'paid',
                            'collected_by'   => $actorId,
                            'wallet_tx_id'   => $walletTx->id,
                            'paid_at'        => now(),
                            'note'           => "หักอัตโนมัติจากกระเป๋าธนาคารขยะ (คงเหลือสุทธิ {$walletTx->balance_after} บ.)",
                        ]);
                        $contrib->update([
                            'receipt_no' => 'WF-WLT-' . now()->format('Ymd') . '-' . str_pad((string) $contrib->id, 5, '0', STR_PAD_LEFT),
                        ]);

                        $this->recordLedgerEntry(
                            $orgId,
                            'in',
                            'contribution_wallet_auto',
                            $deductFromWallet,
                            'recycle_wallet',
                            'welfare_contribution',
                            (int) $contrib->id,
                            (int) $member->user_id,
                            $actorId,
                            null,
                            "โอนหักสมทบจากกระเป๋าธนาคารขยะ เคส #{$payout->id} ({$payout->deceased_name})"
                        );

                        $remainingToCollect = round($remainingToCollect - $deductFromWallet, 2);
                        $autoCount++;

                        if ($member->user && !empty($member->user->line_id)) {
                            $this->sendLineFlexDeductionNotice(
                                $member->user->line_id,
                                $payout,
                                $deductFromWallet,
                                (float) $walletTx->balance_after,
                                $remainingToCollect
                            );
                        }
                    }
                }
            }

            // ขั้นตอน 3: ส่วนต่างที่ยังไม่พอหัก (ทั้งสมาชิกทั่วไปและสมาชิกขยะที่ยอดไม่พอ) -> ตั้งยอดรอจัดเก็บให้ Staff Mobile App
            if ($remainingToCollect > 0.009) {
                $reason = $member->membership_type === 'contribution_only'
                    ? 'สมาชิกทั่วไป (สมทบอย่างเดียว) รอเจ้าหน้าที่จัดเก็บ'
                    : "ยอดกระเป๋าธนาคารขยะไม่พอหักตามเกณฑ์สำรอง {$minReserve} บ. (รอจัดเก็บส่วนต่าง {$remainingToCollect} บ.)";

                WelfareContribution::create([
                    'org_id_fk'      => $orgId,
                    'user_id'        => $member->user_id,
                    'payout_id'      => $payout->id,
                    'amount'         => $remainingToCollect,
                    'payment_method' => 'pending_deduct',
                    'status'         => 'pending',
                    'note'           => $reason,
                ]);
                $pendingCount++;
            }
        }

        return [
            'auto_count'    => $autoCount,
            'pending_count' => $pendingCount,
            'subsidy_used'  => round($subsidyUsed, 2),
        ];
    }

    /**
     * บันทึกรับชำระเงินสมทบค้างจ่าย (ใช้ร่วมกันทั้ง Web และ Staff Mobile App)
     */
    public function collectPendingContribution(
        int $orgId,
        int $contributionId,
        string $paymentMethod,
        int $actorId,
        ?string $slipPath = null,
        ?string $note = null
    ): WelfareContribution {
        if (!in_array($paymentMethod, ['cash', 'transfer'], true)) {
            throw new InvalidArgumentException('ช่องทางชำระเงินต้องเป็น cash หรือ transfer');
        }

        return DB::transaction(function () use ($orgId, $contributionId, $paymentMethod, $actorId, $slipPath, $note) {
            $contribution = WelfareContribution::where('org_id_fk', $orgId)
                ->with(['user', 'payout'])
                ->lockForUpdate()
                ->findOrFail($contributionId);

            if ($contribution->status === 'paid') {
                throw new RuntimeException('รายการนี้ได้รับการชำระเงินเรียบร้อยแล้ว');
            }

            $receiptNo = 'WF-RCP-' . now()->format('Ymd') . '-' . str_pad((string) $contribution->id, 5, '0', STR_PAD_LEFT);
            $ledgerMethod = $paymentMethod === 'transfer' ? 'bank_transfer' : 'cash';
            $txType = $paymentMethod === 'transfer' ? 'contribution_transfer' : 'contribution_cash';

            $contribution->update([
                'payment_method' => $paymentMethod,
                'status'         => 'paid',
                'receipt_no'     => $receiptNo,
                'collected_by'   => $actorId,
                'paid_at'        => now(),
                'slip_img'       => $slipPath ?: $contribution->slip_img,
                'note'           => trim(($contribution->note ?? '') . ($note ? " | {$note}" : ' (เจ้าหน้าที่รับชำระเรียบร้อย)')),
            ]);

            $member = WelfareMember::where('org_id_fk', $orgId)
                ->where('user_id', $contribution->user_id)
                ->lockForUpdate()
                ->first();
            if ($member) {
                $member->total_contributed = round((float) $member->total_contributed + (float) $contribution->amount, 2);
                $member->save();
            }

            $memberName = trim(($contribution->user->firstname ?? '') . ' ' . ($contribution->user->lastname ?? ''));
            $caseName = $contribution->payout->deceased_name ?? ('เคส #' . ($contribution->payout_id ?? '-'));

            $this->recordLedgerEntry(
                $orgId,
                'in',
                $txType,
                (float) $contribution->amount,
                $ledgerMethod,
                'welfare_contribution',
                (int) $contribution->id,
                (int) $contribution->user_id,
                $actorId,
                $slipPath,
                "รับชำระเงินสมทบ {$receiptNo} จาก {$memberName} ({$caseName})"
            );

            return $contribution->fresh(['user.user_zone', 'payout', 'collector']);
        });
    }

    public function sendLineFlexDeductionNotice(
        string $lineUserId,
        WelfarePayout $payout,
        float $deductedAmount,
        float $newBalance,
        float $remainingDue = 0.0
    ): void {
        $channelToken = env('LINE_CHANNEL_ACCESS_TOKEN');
        if (empty($channelToken)) {
            return;
        }

        $bodyContents = [
            ['type' => 'text', 'text' => 'กองทุนสวัสดิการขยะคืนสุข', 'weight' => 'bold', 'size' => 'md'],
            ['type' => 'text', 'text' => "ระบบได้หักยอดเงินสมทบฌาปนกิจกรณีคุณ {$payout->deceased_name} เรียบร้อยแล้ว", 'wrap' => true, 'size' => 'sm', 'color' => '#666666'],
            ['type' => 'separator'],
            ['type' => 'box', 'layout' => 'horizontal', 'contents' => [
                ['type' => 'text', 'text' => 'ยอดหักจากบัญชี:', 'size' => 'sm', 'color' => '#555555'],
                ['type' => 'text', 'text' => '-' . number_format($deductedAmount, 2) . ' ฿', 'size' => 'sm', 'color' => '#D32F2F', 'weight' => 'bold', 'align' => 'end'],
            ]],
            ['type' => 'box', 'layout' => 'horizontal', 'contents' => [
                ['type' => 'text', 'text' => 'ยอดเงินคงเหลือ:', 'size' => 'sm', 'color' => '#555555'],
                ['type' => 'text', 'text' => number_format($newBalance, 2) . ' ฿', 'size' => 'sm', 'color' => '#2E7D32', 'weight' => 'bold', 'align' => 'end'],
            ]],
        ];

        if ($remainingDue > 0) {
            $bodyContents[] = [
                'type' => 'box',
                'layout' => 'horizontal',
                'contents' => [
                    ['type' => 'text', 'text' => 'ยอดค้างเก็บเพิ่ม:', 'size' => 'sm', 'color' => '#B71C1C'],
                    ['type' => 'text', 'text' => number_format($remainingDue, 2) . ' ฿', 'size' => 'sm', 'color' => '#B71C1C', 'weight' => 'bold', 'align' => 'end'],
                ],
            ];
        }

        $flexMessage = [
            'type' => 'flex',
            'altText' => 'แจ้งเตือนหักเงินสมทบสวัสดิการฌาปนกิจ',
            'contents' => [
                'type' => 'bubble',
                'header' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'backgroundColor' => '#1B5E20',
                    'contents' => [
                        ['type' => 'text', 'text' => '🌿 แจ้งหักเงินสมทบฌาปนกิจ', 'color' => '#FFFFFF', 'weight' => 'bold', 'size' => 'sm'],
                    ],
                ],
                'body' => [
                    'type' => 'box',
                    'layout' => 'vertical',
                    'spacing' => 'md',
                    'contents' => $bodyContents,
                ],
            ],
        ];

        try {
            Http::withHeaders([
                'Authorization' => 'Bearer ' . $channelToken,
                'Content-Type' => 'application/json',
            ])->timeout(5)->post('https://api.line.me/v2/bot/message/push', [
                'to' => $lineUserId,
                'messages' => [$flexMessage],
            ]);
        } catch (\Throwable $e) {
            Log::warning('LINE push welfare notice failed: ' . $e->getMessage());
        }
    }
}
