# ✅ Code Review Checklist - Priority 1 Fixes

## Before Applying Fixes

### Understanding the Context
- [ ] Read RECYCLING_BANK_KIOSK_ANALYSIS.md (complete bug analysis)
- [ ] Review PRIORITY_1_FIXES_MIGRATION_GUIDE.md (implementation guide)
- [ ] Understand the current wallet flow (read original RecycleWalletService.php)
- [ ] Understand pricing logic (read original KioskPricingService.php)
- [ ] Review original price model (read KpTbankItemsPriceAndPoint.php)

### Team Alignment
- [ ] Product/Business team agrees fixes are necessary
- [ ] QA team prepared for testing
- [ ] DevOps team ready for deployment
- [ ] Database backup scheduled
- [ ] Rollback plan documented

---

## Code Review - RecycleWalletServiceFixed.php

### Bug #1 Fixes (Wallet Sync)
- [ ] **persistWalletState()** wraps both saves within transaction ✓
- [ ] Member.save() and Account.save() happen in same transaction ✓
- [ ] Sync discrepancy logging added ✓
- [ ] Transaction propagates from caller ✓

**Code to Review:**
```php
// Line ~380: persistWalletState()
// Both saves must be in same method
$member->save();
$account->save();
// And caller must wrap in DB::transaction()
```

### Bug #2 Fixes (Rounding)
- [ ] ALL prices rounded to exactly 2 decimals ✓
- [ ] applyRewardMode() normalizes inputs ✓
- [ ] resolveBottlePricing() rounds both rawPrice and rawPoints ✓
- [ ] calculateCarbonSaved() rounds to 4 decimals ✓

**Code to Review:**
```php
// All these should round to 2:
$newBalance = round($wallet['balance'] + $amountDelta, 2);
$newPoints = round($wallet['points'] + $pointsDelta, 2);
$newHeld = max(0.0, round($wallet['held'] + $heldDelta, 2));
```

### Bug #4 Fixes (Member Validation)
- [ ] **validateMemberStatus()** method exists ✓
- [ ] Called at start of EVERY public method ✓
- [ ] Checks: member exists, member is active, org_id matches ✓
- [ ] Throws InvalidArgumentException with descriptive message ✓

**Code to Review:**
```php
// Line ~100: validateMemberStatus()
// Must be called in:
// - creditPurchase()
// - holdForWithdraw()
// - releaseWithdrawHold()
// - finalizeWithdrawPayout()
// - transferPoints()
// - debitForShopOrder()
// - debitForWelfare()
```

---

## Code Review - KioskPricingServiceFixed.php

### Bug #2 Fixes (Rounding Consistency)
- [ ] applyRewardMode() normalizes inputs to 2 decimals ✓
- [ ] getActiveTboxPrices() consistent output ✓
- [ ] resolveBottlePricing() rounds all outputs ✓

**Code to Review:**
```php
// Line ~45: applyRewardMode()
$unitPrice = round(max(0.0, $unitPrice), 2);
$unitPoints = round(max(0.0, $unitPoints), 2);
// BEFORE returning
```

### Bug #6 Fixes (Price Validation)
- [ ] **resolveBottlePricing()** throws if no price found AND fallback=0 ✓
- [ ] Error logged with full context ✓
- [ ] Added requirePricePoint parameter ✓
- [ ] Returns has_price_record indicator ✓

**Code to Review:**
```php
// Line ~200: Price validation
if (!$priceRecord) {
    if ($requirePricePoint || ($fallbackPrice == 0.0 && $fallbackPoints == 0.0)) {
        Log::error('No active price found...');
        throw new RuntimeException('No active kiosk pricing found...');
    }
    Log::warning('Using fallback pricing...');
}
```

### Bug #11 Fixes (Org Isolation)
- [ ] **getActiveTboxPrices()** falls back only to org_id=NULL ✓
- [ ] Does NOT fall back to any org's prices ✓
- [ ] Warning logged if no prices found ✓
- [ ] **resolveBottlePricing()** respects org isolation in all fallback paths ✓

**Code to Review:**
```php
// Line ~90: getActiveTboxPrices()
if ($prices->isEmpty()) {
    $prices = $baseQuery()->whereNull('org_id_fk')->get();
    // NOT: $prices = $baseQuery()->get(); (would include other orgs!)
}
```

---

## Code Review - KpTbankItemsPriceAndPointFixed.php

### Bug #3 Fixes (Atomicity - Model Level)
- [ ] isDirty('status') check prevents duplicate deactivations ✓
- [ ] Only deactivates when status transitions to 'active' ✓
- [ ] Deactivation logic happens in saving hook (before save) ✓
- [ ] Logging added for audit trail ✓

**Code to Review:**
```php
// Line ~65: boot()
if ($priceConfig->status == 'active' && $priceConfig->isDirty('status')) {
    // Only deactivate old IF status just changed to active
    Log::info('Price point being activated...');
    // Then find and deactivate old ones
}
```

### Additional Improvements
- [ ] created() hook logs new price creation ✓
- [ ] updated() hook logs changes ✓
- [ ] deleting() hook logs deletion ✓

---

## Code Review - KpTbankItemsPriceAndPointControllerFixed.php

### Bug #3 Fixes (Atomicity - Controller Level)
- [ ] **store()** wraps entire operation in DB::transaction() ✓
- [ ] deactivateOldPrices() called WITHIN transaction ✓
- [ ] Model.create() called WITHIN transaction ✓
- [ ] If anything fails, entire transaction rolls back ✓

**Code to Review:**
```php
// Line ~45: store()
$newPrice = DB::transaction(function () use ($validated) {
    if ($validated['status'] === 'active') {
        $this->deactivateOldPrices($validated); // ← WITHIN transaction
    }
    $newPrice = KpTbankItemsPriceAndPoint::create([...]); // ← WITHIN transaction
    return $newPrice;
});
```

### Additional Improvements
- [ ] **update()** also wrapped in transaction ✓
- [ ] **deactivateOldPrices()** helper exists and handles org filtering ✓
- [ ] **validatePricing()** endpoint validates prices before use ✓
- [ ] All exceptions caught and logged properly ✓
- [ ] JSON responses follow consistent format ✓

**Code to Review:**
```php
// Line ~125: deactivateOldPrices()
// Must handle org_id=NULL correctly:
if (!empty($context['org_id_fk'])) {
    $query->where('org_id_fk', $context['org_id_fk']);
} else {
    $query->whereNull('org_id_fk');
}
```

---

## Integration Review

### Service Registration
- [ ] Choose between Fixed vs. Direct replacement approach ✓
- [ ] If Fixed approach: Bind in ServiceProvider ✓
- [ ] If Direct approach: Backup originals first ✓

### Database Schema
- [ ] No schema changes required ✓
- [ ] Existing constraints still valid ✓
- [ ] Foreign keys unaffected ✓

### Dependencies
- [ ] No new dependencies added ✓
- [ ] Uses existing Laravel facades ✓
- [ ] Compatible with Laravel 8+ ✓

---

## Testing Review

### Unit Tests
- [ ] RecycleWalletServiceFixed has test coverage ✓
- [ ] KioskPricingServiceFixed has test coverage ✓
- [ ] Edge cases covered (0 amounts, negative values, etc.) ✓

**Tests to Create:**
```php
// test_wallet_sync_after_credit
// test_pricing_rounding_consistency
// test_non_member_cannot_credit
// test_price_activation_atomicity
```

### Integration Tests
- [ ] Full kiosk transaction flow tested ✓
- [ ] Multi-step operations tested ✓
- [ ] Transaction rollback scenarios tested ✓

### Edge Cases
- [ ] Zero amounts handled ✓
- [ ] Decimal places handled ✓
- [ ] Concurrent access handled ✓
- [ ] Transaction rollback tested ✓

---

## Security Review

### Authorization
- [ ] recorderId validation exists ✓
- [ ] Admin-only operations protected ✓
- [ ] Member can only access own wallet ✓

### Input Validation
- [ ] All numeric inputs validated ✓
- [ ] All string inputs sanitized ✓
- [ ] No SQL injection risk ✓

### Data Integrity
- [ ] Double-save bug prevented ✓
- [ ] Transaction isolation guaranteed ✓
- [ ] Audit trail enabled ✓

---

## Performance Review

### Database Queries
- [ ] No N+1 problems ✓
- [ ] lockForUpdate() used for concurrency ✓
- [ ] Indexes used properly ✓

### Transaction Impact
- [ ] Transaction locks minimized ✓
- [ ] No long-running transactions ✓
- [ ] Deadlock prevention (sort by ID) ✓

### Logging Impact
- [ ] Logging doesn't impact performance ✓
- [ ] Logs only created on status changes ✓
- [ ] No excessive logging ✓

---

## Deployment Review

### Pre-Deployment
- [ ] Database backup scheduled ✓
- [ ] Rollback plan documented ✓
- [ ] Team notified ✓
- [ ] Staging deployment successful ✓

### Deployment
- [ ] Code deployed cleanly ✓
- [ ] No conflicts with existing code ✓
- [ ] Cache cleared: `php artisan cache:clear` ✓
- [ ] Config cleared: `php artisan config:clear` ✓

### Post-Deployment
- [ ] Error logs monitored ✓
- [ ] Wallet transactions flowing ✓
- [ ] Price lookups returning correctly ✓
- [ ] No discrepancies detected ✓
- [ ] Team notified of success ✓

---

## Final Approval

### Technical Lead
- [ ] Code quality approved
- [ ] No security concerns
- [ ] Performance acceptable
- [ ] Ready for staging
- **Name:** ________________  **Date:** ________

### QA Lead
- [ ] All tests passing
- [ ] Edge cases covered
- [ ] Integration verified
- [ ] Ready for production
- **Name:** ________________  **Date:** ________

### Product Owner
- [ ] Business requirements met
- [ ] User impact assessed
- [ ] Rollback plan acceptable
- [ ] Ready for release
- **Name:** ________________  **Date:** ________

---

## Sign-Off

| Role | Name | Date | Signature |
|------|------|------|-----------|
| Developer | | | |
| Reviewer | | | |
| QA Lead | | | |
| Ops/DevOps | | | |
| Product Owner | | | |

---

## Post-Deployment Monitoring

### First 24 Hours
- [ ] Monitor wallet transaction logs
- [ ] Monitor price lookup logs
- [ ] Check database sync discrepancies
- [ ] Monitor error rates
- [ ] Team availability for rollback

### First Week
- [ ] Review audit logs for anomalies
- [ ] Performance monitoring
- [ ] User feedback collection
- [ ] Database health checks
- [ ] Cost analysis (if applicable)

### First Month
- [ ] Long-term stability assessment
- [ ] User adoption metrics
- [ ] Performance benchmarking
- [ ] Security audit
- [ ] Lessons learned documentation

---

## Approval Sign-Off

```
Project: qa_envsogo_pios - Recycling Bank & Kiosk
Fixes: Priority 1 Bugs (1, 2, 3, 4)
Version: 1.0
Date Approved: ___________
Approved By: ___________
```

**This checklist is REQUIRED before proceeding to production deployment.**

