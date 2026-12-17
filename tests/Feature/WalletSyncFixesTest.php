<?php

namespace Tests\Feature;

use App\Models\KeptKaya\KpRecycleBankMember;
use App\Models\KpBankAccount;
use App\Models\User;
use App\Services\RecycleWalletServiceFixed;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test Cases for Priority 1 Bug Fixes
 * Bug #1: Duplicate Wallet System Without Sync
 * Bug #2: Missing Rounding Consistency  
 * Bug #4: Missing Member Validation
 */
class WalletSyncFixesTest extends TestCase
{
    private RecycleWalletServiceFixed $walletService;
    private User $testUser;
    private int $orgId;
    private int $zoneId;
    private int $subzoneId;
    private int $tambonId;
    private int $districtId;
    private int $provinceId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orgId = $this->requiredReferenceId('organizations');
        $this->zoneId = $this->requiredReferenceId('zones');
        $this->subzoneId = $this->requiredReferenceId('subzones');
        $this->tambonId = $this->requiredReferenceId('tambons');
        $this->districtId = $this->requiredReferenceId('districts');
        $this->provinceId = $this->requiredReferenceId('provinces');
        $this->walletService = new RecycleWalletServiceFixed();
        $this->testUser = $this->createTestUser();
        $this->createTestMember($this->testUser);
    }

    /**
     * TEST: Bug #1 Fix - Wallet Sync After Credit Purchase
     * 
     * Verify: Member and Account balances always match after creditPurchase()
     * This prevents balance divergence
     */
    public function test_wallet_sync_after_credit_purchase()
    {
        $amount = 100.50;
        $points = 50.00;

        // Credit purchase
        $tx = $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            $amount,
            $points,
            'kiosk_deposit',
            'kiosk_transaction',
            1
        );

        // Get wallet summary
        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Verify sync: member and account must have identical balances
        $this->assertEquals(
            $summary['member']->balance,
            $summary['account']->balance,
            'Bug #1: Member and Account balances must be synchronized'
        );

        $this->assertEquals(
            $summary['member']->total_points,
            $summary['account']->points,
            'Bug #1: Member and Account points must be synchronized'
        );

        $this->assertEquals(
            $summary['member']->held_balance,
            $summary['account']->held_balance,
            'Bug #1: Member and Account held_balance must be synchronized'
        );

        // Verify correct amounts
        $this->assertEquals($amount, $summary['balance'], 'Balance should be ' . $amount);
        $this->assertEquals($points, $summary['points'], 'Points should be ' . $points);
    }

    /**
     * TEST: Bug #1 Fix - Wallet Sync After Withdrawal Hold
     * 
     * Verify: Sync maintained when hold is placed
     */
    public function test_wallet_sync_after_withdrawal_hold()
    {
        // Initial credit
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            500.00,
            100.00,
            'kiosk_deposit',
            'kiosk_transaction',
            1
        );

        // Place hold
        $holdAmount = 100.00;
        $tx = $this->walletService->holdForWithdraw(
            $this->testUser->id,
            $this->orgId,
            $holdAmount,
            0.00,
            1
        );

        // Verify sync
        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        $this->assertEquals(
            $summary['member']->balance,
            $summary['account']->balance,
            'Bug #1: Balance must stay synchronized after hold'
        );

        $this->assertEquals(
            $summary['member']->held_balance,
            $summary['account']->held_balance,
            'Bug #1: Held balance must stay synchronized'
        );

        $this->assertEquals($holdAmount, $summary['held_balance']);
        $this->assertEquals(400.00, $summary['available_balance']); // 500 - 100
    }

    /**
     * TEST: Bug #1 Fix - Wallet Sync After Shop Order
     * 
     * Verify: Sync maintained when points and cash are deducted
     */
    public function test_wallet_sync_after_shop_order()
    {
        // Initial credit
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            300.00,
            200.00,
            'kiosk_deposit',
            'kiosk_transaction',
            1
        );

        // Shop order
        $tx = $this->walletService->debitForShopOrder(
            $this->testUser->id,
            $this->orgId,
            50.00,  // pointsCost
            75.50,  // cashCost
            1
        );

        // Verify sync
        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        $this->assertEquals(
            $summary['member']->balance,
            $summary['account']->balance,
            'Bug #1: Balance must stay synchronized after shop order'
        );

        $this->assertEquals(300.00 - 75.50, $summary['balance']);
        $this->assertEquals(200.00 - 50.00, $summary['points']);
    }

    /**
     * TEST: Bug #2 Fix - Rounding Consistency (Basic)
     * 
     * Verify: All balance calculations use consistent 2-decimal rounding
     */
    public function test_rounding_consistency_basic()
    {
        // Credit with decimal amount
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            125.456,  // Should round to 125.46
            75.123,   // Should round to 75.12
            'test',
            'test_tx',
            1
        );

        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Verify rounding to exactly 2 decimals
        $this->assertEquals(125.46, $summary['balance'], 'Balance must round to 2 decimals');
        $this->assertEquals(75.12, $summary['points'], 'Points must round to 2 decimals');

        // Verify no extra decimal places
        $this->assertStringNotContainsString('.456', (string) $summary['balance']);
        $this->assertStringNotContainsString('.123', (string) $summary['points']);
    }

    /**
     * TEST: Bug #2 Fix - Rounding Consistency (Multiple Transactions)
     * 
     * Verify: Rounding errors don't accumulate across transactions
     */
    public function test_rounding_consistency_accumulation()
    {
        $runningBalance = 0;
        $runningPoints = 0;

        // Multiple transactions with problematic decimals
        $transactions = [
            ['amount' => 10.111, 'points' => 5.555],
            ['amount' => 20.222, 'points' => 10.666],
            ['amount' => 15.333, 'points' => 7.777],
            ['amount' => 5.444, 'points' => 2.888],
        ];

        foreach ($transactions as $tx) {
            $this->walletService->creditPurchase(
                $this->testUser->id,
                $this->orgId,
                $tx['amount'],
                $tx['points'],
                'test',
                'test_tx',
                rand(1, 1000)
            );
            $runningBalance = round($runningBalance + round($tx['amount'], 2), 2);
            $runningPoints = round($runningPoints + round($tx['points'], 2), 2);
        }

        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Verify no accumulation errors
        $this->assertEquals(
            $runningBalance,
            $summary['balance'],
            'Bug #2: No rounding error accumulation'
        );
        $this->assertEquals(
            $runningPoints,
            $summary['points'],
            'Bug #2: No rounding error accumulation'
        );
    }

    /**
     * TEST: Bug #2 Fix - Rounding in Debit Operations
     * 
     * Verify: Debit operations also round consistently
     */
    public function test_rounding_consistency_debit_operations()
    {
        // Initial balance
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            500.00,
            300.00,
            'initial',
            'initial_tx',
            1
        );

        // Shop order with rounding issue amounts
        $this->walletService->debitForShopOrder(
            $this->testUser->id,
            $this->orgId,
            75.555,  // Should round to 75.56
            125.777, // Should round to 125.78
            1
        );

        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Verify rounding on debit
        $expectedBalance = 500.00 - 125.78; // 374.22
        $expectedPoints = 300.00 - 75.56;   // 224.44

        $this->assertEquals($expectedBalance, $summary['balance']);
        $this->assertEquals($expectedPoints, $summary['points']);
    }

    /**
     * TEST: Bug #4 Fix - Non-Member Rejected
     * 
     * Verify: Attempting to credit a non-member throws exception
     */
    public function test_non_member_cannot_be_credited()
    {
        $nonMemberId = 9999;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not registered');

        $this->walletService->creditPurchase(
            $nonMemberId,
            $this->orgId,
            100.00,
            50.00,
            'test',
            'test_tx',
            1
        );
    }

    /**
     * TEST: Bug #4 Fix - Inactive Member Rejected
     * 
     * Verify: Attempting to credit an inactive member throws exception
     */
    public function test_inactive_member_cannot_be_credited()
    {
        // Create and deactivate member
        $inactiveMember = KpRecycleBankMember::where('user_id', $this->testUser->id)->first();
        $inactiveMember->update(['status' => 'inactive']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not active');

        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            100.00,
            50.00,
            'test',
            'test_tx',
            1
        );
    }

    /**
     * TEST: Bug #4 Fix - Valid Member Accepted
     * 
     * Verify: Valid active members can be credited normally
     */
    public function test_active_member_can_be_credited()
    {
        // This should NOT throw
        $tx = $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            100.00,
            50.00,
            'test',
            'test_tx',
            1
        );

        $this->assertNotNull($tx->id, 'Transaction should be created');
        $this->assertEquals(100.00, $tx->amount_delta);
        $this->assertEquals(50.00, $tx->points_delta);
    }

    /**
     * TEST: Bug #1, #2, #4 Combined - Full Workflow
     * 
     * Verify: All fixes work together in real-world scenario
     */
    public function test_full_workflow_all_fixes()
    {
        // 1. Credit from kiosk deposit
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            150.555,  // Test rounding
            75.777,   // Test rounding
            'kiosk_deposit',
            'kiosk_tx',
            1
        );

        // 2. Hold for withdrawal
        $this->walletService->holdForWithdraw(
            $this->testUser->id,
            $this->orgId,
            50.00,
            10.00,
            1
        );

        // 3. Shop order
        $this->walletService->debitForShopOrder(
            $this->testUser->id,
            $this->orgId,
            25.555,  // Test rounding
            30.777,  // Test rounding
            1
        );

        // 4. Verify everything is synchronized and rounded
        $summary = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Verify sync (Bug #1)
        $this->assertEquals(
            $summary['member']->balance,
            $summary['account']->balance,
            'Sync maintained throughout workflow'
        );

        // Verify rounding (Bug #2)
        $expectedBalance = 150.56 - 30.78; // 119.78
        $expectedPoints = 75.78 - 25.56;   // 50.22
        $this->assertEquals($expectedBalance, $summary['balance'], 'Rounding consistency');
        $this->assertEquals($expectedPoints, $summary['points'], 'Rounding consistency');

        // Verify member validation (Bug #4) - already validated by being here
        $this->assertNotNull($summary['member'], 'Member exists and is valid');
    }

    /**
     * TEST: Transaction Rollback on Insufficient Funds
     * 
     * Verify: Wallet remains unchanged if operation fails
     */
    public function test_transaction_rollback_on_failure()
    {
        // Initial balance
        $this->walletService->creditPurchase(
            $this->testUser->id,
            $this->orgId,
            100.00,
            50.00,
            'initial',
            'initial_tx',
            1
        );

        $summaryBefore = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        // Try to debit more than available (should fail)
        try {
            $this->walletService->debitForShopOrder(
                $this->testUser->id,
                $this->orgId,
                100.00,  // Available: 50
                200.00,  // Available: 100
                1
            );
            $this->fail('Should have thrown exception');
        } catch (\RuntimeException $e) {
            // Expected
            $this->assertStringContainsString('ไม่เพียงพอ', $e->getMessage());
        }

        // Verify wallet unchanged (rollback worked)
        $summaryAfter = $this->walletService->getWalletSummary($this->testUser->id, $this->orgId);

        $this->assertEquals(
            $summaryBefore['balance'],
            $summaryAfter['balance'],
            'Balance unchanged after failed operation (rollback)'
        );
        $this->assertEquals(
            $summaryBefore['points'],
            $summaryAfter['points'],
            'Points unchanged after failed operation (rollback)'
        );
    }

    /**
     * Helper: Create test user
     */
    private function createTestUser(): User
    {
        return User::create([
            'username' => 'wallet-test-' . uniqid(),
            'firstname' => 'Wallet',
            'lastname' => 'Test',
            'email' => 'wallet-test-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'phone' => '0812345678',
            'org_id_fk' => $this->orgId,
            'zone_id' => $this->zoneId,
            'subzone_id' => $this->subzoneId,
            'tambon_code' => $this->tambonId,
            'district_code' => $this->districtId,
            'province_code' => $this->provinceId,
        ]);
    }

    /**
     * Helper: Create test member
     */
    private function createTestMember(User $user): KpRecycleBankMember
    {
        return KpRecycleBankMember::create([
            'user_id' => $user->id,
            'org_id_fk' => $this->orgId,
            'member_number' => rand(1000, 9999),
            'zone_id' => $this->zoneId,
            'total_points' => 0,
            'balance' => 0,
            'held_balance' => 0,
            'status' => 'active',
            'recorder_id' => 1,
        ]);
    }

    private function requiredReferenceId(string $table): int
    {
        $id = DB::table($table)->value('id');

        if (!$id) {
            $this->fail("Required test fixture is missing from {$table}");
        }

        return (int) $id;
    }
}
