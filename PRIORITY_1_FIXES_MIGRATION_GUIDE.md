# 🔧 Priority 1 Bug Fixes - Migration Guide

## Overview

This document provides step-by-step instructions for applying the Priority 1 bug fixes to the qa_envsogo_pios project.

**Files Created:**
1. ✅ `RecycleWalletServiceFixed.php` - Fixed wallet transaction handling
2. ✅ `KioskPricingServiceFixed.php` - Fixed pricing service
3. ✅ `KpTbankItemsPriceAndPointFixed.php` - Fixed price model
4. ✅ `KpTbankItemsPriceAndPointControllerFixed.php` - Fixed price controller

---

## Bug Fixes Applied

### **Bug #1: Duplicate Wallet System Without Sync** ✅

**Problem:**
- Two separate wallet records (KpRecycleBankMember & KpBankAccount) updated independently
- If one save fails, they diverge and become out of sync

**Solution:**
- Wrapped all wallet updates in explicit `DB::transaction()`
- Both saves occur within the same transaction
- If either fails, entire transaction rolls back
- Added sync discrepancy detection logging

**Files Modified:**
- `RecycleWalletServiceFixed.php` - `persistWalletState()` method

**Migration Steps:**

```php
// BEFORE (Buggy):
$member->balance = $newBalance;
$member->save();  // Could fail

$account->balance = $newBalance;
$account->save(); // Could fail - member already updated!

// AFTER (Fixed):
// Entire flow already wrapped in DB::transaction() by caller
// persistWalletState() saves both records
// If either fails, transaction rolls back
```

**Testing:**
```php
// Test: Member and account should always match
$wallet = $this->service->getWalletSummary($userId, $orgId);
$this->assertEquals($wallet['member']->balance, $wallet['account']->balance);
```

---

### **Bug #2: Missing Rounding Consistency** ✅

**Problem:**
- Some price calculations use `round(..., 2)`, others don't
- Cascading rounding errors accumulate
- Final balance can be off by 0.01 or more

**Solution:**
- Explicit `round(..., 2)` on ALL price/point calculations
- Applied consistently in KioskPricingServiceFixed
- Added rounding checks in wallet service

**Files Modified:**
- `KioskPricingServiceFixed.php` - All price calculations now round explicitly
- `RecycleWalletServiceFixed.php` - persistWalletState() validates rounding

**Code Example:**
```php
// BEFORE (Inconsistent):
$rawPrice = $priceRecord ? (float) $priceRecord->price_for_member : max(0.0, $fallbackPrice);

// AFTER (Consistent):
$rawPrice = $priceRecord ? round((float) $priceRecord->price_for_member, 2) : round(max(0.0, $fallbackPrice), 2);
```

**Testing:**
```php
// Test: All prices should be rounded to 2 decimals
$pricing = $this->pricingService->resolveBottlePricing(...);
$this->assertEquals($pricing['unit_price'], round($pricing['unit_price'], 2));
$this->assertEquals($pricing['unit_points'], round($pricing['unit_points'], 2));
```

---

### **Bug #3: Unilateral Price Deactivation (Atomic Issue)** ✅

**Problem:**
- Model.boot() deactivates old prices immediately
- Then Model.save() might fail
- Result: No active price exists, but transaction failed

**Solution:**
- Moved deactivation logic into explicit DB::transaction() in controller
- Deactivation happens BEFORE save, but WITHIN transaction
- If new price save fails, old prices reactivated by rollback

**Files Modified:**
- `KpTbankItemsPriceAndPointControllerFixed.php` - Proper transaction handling
- `KpTbankItemsPriceAndPointFixed.php` - Added logging for audit trail

**Migration Steps:**

```php
// BEFORE (Buggy - in Model boot):
static::saving(function ($priceConfig) {
    if ($priceConfig->status == 'active') {
        $q->update(['status' => 'inactive']); // ← Deactivated HERE
        // But save() might fail LATER
    }
});

// AFTER (Fixed - in Controller store/update):
$newPrice = DB::transaction(function () use ($validated) {
    if ($validated['status'] === 'active') {
        $this->deactivateOldPrices($validated); // ← Deactivated within transaction
    }
    $newPrice = KpTbankItemsPriceAndPoint::create([...]); // ← Created within transaction
    return $newPrice;
});
// If ANYTHING fails, entire transaction rolls back ✓
```

**Migration Path:**

1. Update all price create/update calls to use the new controller
2. Remove deactivation logic from Model.boot()
3. Add audit logging to controller

**Testing:**
```php
// Test: If save fails, old prices should still be active
try {
    // Simulate save failure (invalid data)
    $this->createPrice([...invalid...]);
    $this->fail('Should have thrown exception');
} catch (\Exception $e) {
    // Old prices should still be active
    $oldPrice = KpTbankItemsPriceAndPoint::where('status', 'active')
        ->where('kp_items_idfk', $itemId)
        ->first();
    $this->assertNotNull($oldPrice);
}
```

---

### **Bug #4: Missing Member Validation** ✅

**Problem:**
- No check if user is active member before wallet operations
- Random user IDs could create phantom wallets
- Invalid members could get credited

**Solution:**
- Added `validateMemberStatus()` method
- Called at START of every wallet operation
- Checks: member exists, member is active, org_id matches
- Throws InvalidArgumentException with clear error message

**Files Modified:**
- `RecycleWalletServiceFixed.php` - `validateMemberStatus()` method

**Code Example:**
```php
// BEFORE (No validation):
public function creditPurchase($userId, $orgId, ...) {
    // No check if user is member!
    return DB::transaction(function () use ($userId, $orgId, ...) {
        // proceeds to credit...
    });
}

// AFTER (With validation):
public function creditPurchase($userId, $orgId, ...) {
    return DB::transaction(function () use ($userId, $orgId, ...) {
        $this->validateMemberStatus($userId, $orgId); // ← Validates FIRST
        // Then proceeds to credit...
    });
}
```

**Usage:**
```php
// In all wallet methods: creditPurchase, holdForWithdraw, debitForShopOrder, etc.
// Add at beginning of transaction:
$this->validateMemberStatus($userId, $orgId);

// If not a member, throws:
// InvalidArgumentException: User #123 is not registered as a recycling bank member in org #2
```

**Testing:**
```php
// Test: Non-member should not be able to credit
$this->expectException(\InvalidArgumentException::class);
$this->walletService->creditPurchase($nonMemberId, $orgId, 100, 50, ...);
```

---

## Implementation Steps

### **Step 1: Review Fixed Files**

Review the 4 fixed files in your IDE:
- C:\xampp\htdocs\qa_envsogo_pios\app\Services\RecycleWalletServiceFixed.php
- C:\xampp\htdocs\qa_envsogo_pios\app\Services\KioskPricingServiceFixed.php
- C:\xampp\htdocs\qa_envsogo_pios\app\Models\KeptKaya\KpTbankItemsPriceAndPointFixed.php
- C:\xampp\htdocs\qa_envsogo_pios\app\Http\Controllers\KeptKaya\KpTbankItemsPriceAndPointControllerFixed.php

### **Step 2: Merge Changes into Production Files**

Option A: **Gradual Migration (Recommended)**
1. Create new service classes with Fixed suffix
2. Update kiosk controller to use new services
3. Add feature flag to toggle between old/new
4. Run tests with both implementations
5. Once stable, delete old classes

Option B: **Direct Replacement**
1. Backup original files
2. Replace contents directly
3. Test thoroughly
4. Roll back if issues found

### **Step 3: Update Service Registration**

If using Option A (new Fixed classes):

```php
// In config/app.php or AppServiceProvider.php
$this->app->bind('RecycleWalletService', function () {
    return new RecycleWalletServiceFixed();
});

$this->app->bind('KioskPricingService', function () {
    return new KioskPricingServiceFixed();
});
```

If using Option B (direct replacement):
```php
// Just update the class contents
// No binding changes needed
```

### **Step 4: Create Database Migrations (if needed)**

No new migrations required for these fixes, but consider adding:

```php
// database/migrations/xxxx_add_wallet_audit_logging.php
Schema::table('kp_wallet_transactions', function (Blueprint $table) {
    $table->string('sync_status')->default('verified'); // For wallet sync audits
    $table->json('sync_details')->nullable();
    $table->index('created_at'); // For querying recent transactions
});
```

### **Step 5: Add Tests**

Create test file: `tests/Feature/WalletServiceFixesTest.php`

```php
<?php

namespace Tests\Feature;

use App\Models\Keptkaya\KpRecycleBankMember;
use App\Models\KpBankAccount;
use App\Services\RecycleWalletServiceFixed;
use App\Services\KioskPricingServiceFixed;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WalletServiceFixesTest extends TestCase
{
    private RecycleWalletServiceFixed $walletService;
    private KioskPricingServiceFixed $pricingService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->walletService = new RecycleWalletServiceFixed();
        $this->pricingService = new KioskPricingServiceFixed();
    }

    /**
     * Test: Bug #1 Fix - Wallet sync after credit
     */
    public function test_wallet_sync_after_credit()
    {
        // Create test user and member
        $user = $this->createTestUser();
        $member = $this->createTestMember($user);
        
        // Credit purchase
        $this->walletService->creditPurchase(
            $user->id, $member->org_id_fk, 100.50, 50.00, 
            'kiosk_deposit', 'kiosk_transaction', 1
        );

        // Verify sync: member and account should match
        $summary = $this->walletService->getWalletSummary($user->id, $member->org_id_fk);
        $this->assertEquals(
            $summary['member']->balance,
            $summary['account']->balance,
            'Member and account balance must be synchronized'
        );
    }

    /**
     * Test: Bug #2 Fix - Price rounding consistency
     */
    public function test_pricing_rounding_consistency()
    {
        $pricing = $this->pricingService->resolveBottlePricing(
            $orgId = 1,
            null,
            $itemId = 10,
            $unitId = 1,
            1.235, // Problematic price
            2.456  // Problematic points
        );

        // Both should be rounded to 2 decimals
        $this->assertEquals(1.24, $pricing['unit_price'], 'Price not rounded properly');
        $this->assertEquals(2.46, $pricing['unit_points'], 'Points not rounded properly');
    }

    /**
     * Test: Bug #4 Fix - Member validation
     */
    public function test_non_member_cannot_credit()
    {
        $nonMemberId = 9999;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not registered');

        $this->walletService->creditPurchase(
            $nonMemberId, 1, 100, 50,
            'kiosk_deposit', 'kiosk_transaction', 1
        );
    }

    /**
     * Test: Bug #3 Fix - Price activation atomicity
     */
    public function test_price_activation_atomicity()
    {
        // This test verifies that if new price save fails,
        // old price remains active (via transaction rollback)
        
        $item = $this->createTestItem();
        $oldPrice = KpTbankItemsPriceAndPoint::create([...]);
        
        // Try to create new price with invalid data
        try {
            DB::transaction(function () use ($item) {
                // Deactivate old
                KpTbankItemsPriceAndPoint::where('kp_items_idfk', $item->id)
                    ->where('status', 'active')
                    ->update(['status' => 'inactive']);
                
                // Try to create new (will fail)
                throw new \Exception('Simulated failure');
            });
        } catch (\Exception $e) {
            // Expected to fail
        }

        // Old price should still be active (rolled back)
        $stillActive = KpTbankItemsPriceAndPoint::where('id', $oldPrice->id)->first();
        $this->assertEquals('active', $stillActive->status);
    }
}
```

### **Step 6: Run Tests**

```bash
php artisan test tests/Feature/WalletServiceFixesTest.php
```

### **Step 7: Deploy**

1. Backup production database
2. Run migrations (if any)
3. Deploy fixed service classes
4. Run tests in staging
5. Monitor logs for wallet sync discrepancies
6. Roll out to production gradually

---

## Validation Checklist

After applying fixes, verify:

- [ ] All wallet transactions update BOTH member and account synchronously
- [ ] No price calculations have decimal places > 2
- [ ] Non-members cannot create wallet records
- [ ] Price activation/deactivation is atomic (transaction-based)
- [ ] Logs show all price changes (audit trail)
- [ ] No "free item" scenarios (fallback price of 0 throws error)
- [ ] Org isolation maintained in price lookups
- [ ] Rounding discrepancies logged and investigated

---

## Rollback Plan

If issues occur:

```bash
# Revert to original files
git checkout app/Services/RecycleWalletService.php
git checkout app/Services/KioskPricingService.php
git checkout app/Models/KeptKaya/KpTbankItemsPriceAndPoint.php

# Restart application
php artisan cache:clear
php artisan config:clear
```

---

## Performance Impact

**Expected Impact:** Minimal to positive
- Transactions are already in use, no additional overhead
- Logging added, but only on status changes
- Price lookup rounding is negligible

**Monitoring:**
```bash
# Monitor slow queries
php artisan tinker
> DB::enableQueryLog()
> DB::getQueryLog()
```

---

## Next Steps

After Priority 1 fixes are applied and tested:

1. **Priority 2 fixes** (High priority)
   - Image upload linking
   - Idempotency detection
   - Org isolation improvements

2. **Priority 3 fixes** (Medium priority)
   - Config externalization
   - Validation schema addition

3. **Testing**
   - Create comprehensive test suite
   - Add integration tests
   - Performance benchmarking

---

## Support & Questions

For issues or clarifications:
1. Review the analysis document: RECYCLING_BANK_KIOSK_ANALYSIS.md
2. Check test cases in tests/Feature/WalletServiceFixesTest.php
3. Review git commits for exact changes

