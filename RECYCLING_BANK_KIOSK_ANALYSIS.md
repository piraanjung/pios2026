# 📋 Recycling Bank (ธนาคารขยะ) & Kiosk Workflow Analysis

## Project: qa_envsogo_pios

---

## 🎯 1. WORKFLOW OVERVIEW

### **A. Recycling Bank Workflow (ธนาคารขยะ)**

```
┌─────────────────────────────────────────────────────────────┐
│                    RECYCLING BANK FLOW                      │
└─────────────────────────────────────────────────────────────┘

1. MEMBER REGISTRATION
   ├─ User registers as Recycling Bank Member
   ├─ System creates KpRecycleBankMember record
   ├─ Assign member_no (auto-increment) → format: RB00001
   └─ Create KpBankAccount (entity_type: 'recycle_bank')

2. WASTE SUBMISSION (via Kiosk or Staff)
   ├─ Member deposits waste items
   ├─ System creates KpPurchaseTransaction
   ├─ Calculate price/points using KioskPricingService
   └─ Record each item detail in KpPurchaseTransactionDetail

3. WALLET CREDIT (RecycleWalletService)
   ├─ creditPurchase() → Add cash to balance
   ├─ Update KpRecycleBankMember.balance
   ├─ Update KpBankAccount.balance
   ├─ Record in KpWalletTransaction
   └─ Member can now use cash/points

4. WITHDRAWAL REQUEST
   ├─ Member creates KpMoneyRequest
   ├─ holdForWithdraw() → Lock amount
   ├─ Update held_balance
   └─ Wait for Admin approval

5. PAYOUT (Admin confirms)
   ├─ Admin verifies withdrawal code
   ├─ finalizeWithdrawPayout() → Deduct from balance
   ├─ Update held_balance
   └─ Transaction recorded in KpWalletTransaction

6. ALTERNATIVE: SHOP ORDER
   ├─ Member buys items from recycling bank shop
   ├─ debitForShopOrder() → Deduct points/cash
   └─ Record transaction in KpWalletTransaction

7. POINTS TRANSFER
   ├─ transferPoints(sender, receiver, orgId, points)
   ├─ Lock both user accounts (by min/max ID to prevent deadlock)
   └─ Record two transactions (transfer_out, transfer_in)
```

### **B. Kiosk Workflow (ตู้ Kiosk)**

```
┌─────────────────────────────────────────────────────────────┐
│                      KIOSK FLOW                              │
└─────────────────────────────────────────────────────────────┘

1. KIOSK INITIALIZATION
   ├─ Kiosk.defaultConfig() → Loads default settings
   ├─ resolvedConfig() → Merge saved + defaults
   └─ Config includes: ws_url, models, timeout, sensor thresholds

2. MEMBER LOGIN (Kiosk App)
   ├─ checkMemberByPhone() → Find user by phone
   ├─ Return user_id, name, picture
   └─ Establish session

3. WASTE DETECTION (IoT)
   ├─ Camera detects object
   ├─ ML model classifies waste type
   ├─ Ultrasonic sensor checks bin level
   └─ Upload transaction log + image

4. SAVE TRANSACTION (Kiosk → Server)
   ├─ saveFlowTransaction() receives JSON payload
   ├─ Validate items: { "btmc_PET600": {count: 1, score: 10}, ... }
   ├─ For each item:
   │  ├─ Resolve price using KioskPricingService
   │  ├─ Calculate carbon saved (EF × weight)
   │  └─ Record in KpPurchaseTransactionDetail
   ├─ Create KpPurchaseTransaction (status: pending)
   ├─ creditPurchase() → Add to member wallet
   └─ Update kiosk status

5. IMAGE UPLOAD (Async)
   ├─ uploadOfflineImages() → Process batch
   ├─ Store in storage/kiosk_images/
   └─ Link to transaction

6. PRICING STRATEGY
   ├─ getActiveTboxPrices() → Get type='tbox' only
   ├─ resolveBottlePricing()
   │  ├─ Check by pricePointId first
   │  ├─ If not found, search by itemId + unitId
   │  ├─ Fallback: use orgId-specific price
   │  ├─ Apply kiosk_reward_mode (both/cash_only/points_only)
   │  └─ Return: unit_price, unit_points, ef_value
   └─ Support 3 modes: both, cash_only, points_only
```

---

## 🔧 2. KEY SERVICES & COMPONENTS

### **A. KioskPricingService**

**Purpose**: Manage pricing and reward modes for kiosk transactions

**Methods**:
- `getRewardMode(orgId)` - Get current reward mode
- `applyRewardMode(price, points, mode)` - Apply mode (may zero out cash or points)
- `getActiveTboxPrices(orgId)` - Get kiosk prices only (type='tbox')
- `resolveBottlePricing(orgId, pricePointId?, itemId?, unitId?)` - Main pricing resolver

**Key Logic**:
```php
// Mode: both → both price + points
// Mode: cash_only → price only, points = 0
// Mode: points_only → price = 0, points only
```

---

### **B. RecycleWalletService**

**Purpose**: Manage recycling bank wallet (balance, points, holds)

**Key Methods**:
1. `getWalletSummary()` - Get balance/points/held
2. `creditPurchase()` - Add cash from waste sale
3. `holdForWithdraw()` - Lock amount for withdrawal
4. `releaseWithdrawHold()` - Unlock if rejected
5. `finalizeWithdrawPayout()` - Confirm payment
6. `transferPoints()` - P2P point transfer
7. `debitForShopOrder()` - Purchase from shop
8. `debitForWelfare()` - Contribute to welfare fund

**Key Logic**:
- Dual storage: KpRecycleBankMember + KpBankAccount
- Balance types: total, held, available (= total - held)
- All operations use DB::transaction for safety
- Lock mechanism to prevent race conditions

---

## 🐛 3. IDENTIFIED BUGS & ISSUES

### **🔴 CRITICAL BUGS**

#### **Bug #1: Duplicate Wallet System Without Sync**
**Location**: `RecycleWalletService::lockOrCreateWallets()`

**Issue**:
- System maintains TWO separate wallet records:
  - `KpRecycleBankMember` (balance, total_points, held_balance)
  - `KpBankAccount` (balance, points, held_balance)
- Both are updated independently but no guarantee of sync
- If one fails to update, they diverge

**Code**:
```php
$member->balance = $newBalance;
$member->save();  // ← Could fail

$account->balance = $newBalance;
$account->save(); // ← Could fail
```

**Risk**: Member sees different balance in app vs website

**Fix**:
```php
DB::transaction(function() {
    $member->balance = $newBalance;
    $member->save();
    
    $account->balance = $newBalance;
    $account->save();
    
    // If either fails, entire transaction rolls back
});
```

---

#### **Bug #2: Price Calculation Missing Rounding Consistency**
**Location**: `KioskPricingService::resolveBottlePricing()` & `RecycleWalletService`

**Issue**:
- Some calculations use `round(..., 2)`, others don't
- Price: `(float) $priceRecord->price_for_member` (no rounding)
- Points: same issue
- Causes cascading rounding errors

**Example**:
```php
$rawPrice = $priceRecord ? (float) $priceRecord->price_for_member : max(0.0, $fallbackPrice);
// If price_for_member = 1.235, it stays as 1.235
$applied = $this->applyRewardMode($rawPrice, $rawPoints, $rewardMode);
// Then gets rounded to 1.24 or 1.23 depending on rounding mode
```

**Fix**:
```php
$rawPrice = $priceRecord ? round((float) $priceRecord->price_for_member, 2) : max(0.0, $fallbackPrice);
```

---

#### **Bug #3: Unilateral Price Deactivation (Atomic Issue)**
**Location**: `KpTbankItemsPriceAndPoint::boot()` → `static::saving()`

**Issue**:
- When activating new price, old prices are deactivated via UPDATE query
- If new price fails to save, old prices are already deactivated
- **Result**: No active price exists (transaction failure, but data corruption remains)

**Code**:
```php
// In KpTbankItemsPriceAndPoint.php
static::saving(function ($priceConfig) {
    if ($priceConfig->status == 'active') {
        $q->update(['status' => 'inactive', 'end_date' => Carbon::now()]);
        // ← Old prices deactivated HERE
        // But new price might fail to save LATER
    }
});
```

**Risk**: Items without active prices → Kiosk can't get pricing

**Fix**:
```php
// Use DB::transaction in Controller
DB::transaction(function() {
    // Deactivate old
    KpTbankItemsPriceAndPoint::where(...)->update([...]);
    // Then save new
    $newPrice->save();
    // If either fails, all rollback
});
```

---

### **🟡 MAJOR ISSUES**

#### **Bug #4: Missing Validation for Wallet Sufficiency Before Transaction**
**Location**: `KioskApiController::saveSession()` → `creditPurchase()`

**Issue**:
- No pre-check if member exists or is active
- If member doesn't have wallet, `lockOrCreateWallets()` creates it with 0 balance
- Theoretically OK, but should validate member status first

**Code**:
```php
// In KioskApiController::saveSession()
$userService->creditPurchase($userId, $orgId, $totalAmount, $totalScore, ...);
// No check if $userId is valid member of $orgId
```

**Risk**: Random user IDs could create phantom wallets

**Fix**:
```php
$member = KpRecycleBankMember::where('user_id', $userId)
    ->where('org_id_fk', $orgId)
    ->where('status', 'active')
    ->first();

if (!$member) {
    throw new InvalidArgumentException('User not registered as recycling bank member');
}
```

---

#### **Bug #5: Hold Balance Not Checked During Shop Order**
**Location**: `RecycleWalletService::debitForShopOrder()`

**Issue**:
- Checks: `$pointsCost <= wallet['points']` ✓
- Checks: `$cashCost <= availableCash` ✓
- But doesn't verify funds are available AFTER potential welfare deduction

**Code**:
```php
public function debitForShopOrder(...) {
    $wallet = $this->lockOrCreateWallets($userId, $orgId);
    
    $availableCash = round($wallet['balance'] - $wallet['held'], 2);
    if ($cashCost > 0 && ($availableCash + 0.0001 < $cashCost)) {
        throw new RuntimeException('ยอดเงินที่ใช้งานได้ในสมุดบัญชีไม่เพียงพอ');
    }
    // ← But no check for minimum reserve!
}
```

**Risk**: Member might violate minimum reserve policy during shop purchase

---

#### **Bug #6: Price Record Not Validated for Existence**
**Location**: `KioskPricingService::resolveBottlePricing()` → Fallback logic

**Issue**:
- Multiple fallback attempts without validation
- If none match, uses fallback values that might be 0
- No warning logged if default fallback is used

**Code**:
```php
if (!$priceRecord && $itemId) {
    $query = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
        ->where('kp_items_idfk', $itemId)
        ->where('type', 'tbox')
        ->where('status', 'active');
    
    // Multiple fallback attempts...
    $priceRecord = $query->first(); // ← Could be NULL
}

// No explicit check!
$rawPrice = $priceRecord ? (float) $priceRecord->price_for_member : max(0.0, $fallbackPrice);
// If fallbackPrice=0, member gets FREE item!
```

**Risk**: Items with no active price are given away for free

**Fix**:
```php
if (!$priceRecord && $fallbackPrice == 0) {
    Log::error('No active price found for item', [
        'itemId' => $itemId,
        'orgId' => $orgId,
        'unitId' => $unitId,
    ]);
    throw new RuntimeException('No pricing configured for this item');
}
```

---

#### **Bug #7: Kiosk Status Not Updated After Transaction**
**Location**: `KioskApiController::saveSession()`

**Issue**:
- Saves transaction but doesn't update kiosk status
- `Kiosk.last_online_at` and `current_bottle_count` not synced

**Code**:
```php
// In saveSession(), after transaction saved:
// No code like:
// $kiosk->update([
//     'last_online_at' => now(),
//     'current_bottle_count' => $newCount,
// ]);
```

**Risk**: Kiosk status becomes stale, admin can't track last activity

---

#### **Bug #8: Reward Mode Change Doesn't Affect Pending Transactions**
**Location**: `KpSetting` → `kiosk_reward_mode` change

**Issue**:
- Changing mode in settings affects ONLY new transactions
- Pending/In-Progress transactions keep old pricing
- No audit trail of mode changes

**Risk**: Member confusion about why rewards changed suddenly

---

### **🟠 MODERATE ISSUES**

#### **Bug #9: Image Upload Without Transaction Linking**
**Location**: `KioskApiController::uploadOfflineImages()`

**Issue**:
- Images uploaded but no link to transaction
- `TODO` comment indicates incomplete implementation

**Code**:
```php
public function uploadOfflineImages(Request $request) {
    // **TODO:** อาจบันทึก path ของภาพลงฐานข้อมูลเพื่อเชื่อมโยงกับ Transaction log
}
```

**Risk**: Images orphaned, can't link to transactions

---

#### **Bug #10: No Idempotency for Duplicate Requests**
**Location**: `KioskApiController::submitTransaction()` / `saveFlowTransaction()`

**Issue**:
- Kiosk might send same transaction twice (network issue)
- System creates duplicate entries

**Risk**: Member credited twice, balance corruption

**Fix**:
```php
// Add unique constraint or check for existing transaction
$existingTx = KpPurchaseTransaction::where([
    'kiosk_id_fk' => $kioskId,
    'transaction_date' => $txDate, // ← Within same minute
    'user_id' => $userId,
])->first();

if ($existingTx) {
    return response()->json(['status' => 'duplicate', 'transaction_id' => $existingTx->id]);
}
```

---

#### **Bug #11: Missing Org Isolation in Pricing Queries**
**Location**: `KioskPricingService::getActiveTboxPrices()` → Fallback

**Issue**:
- Org-specific prices not found, falls back to org_id=NULL
- Could use prices from different org unintentionally

**Code**:
```php
$prices = $baseQuery()->where('org_id_fk', $orgId)->get();

if ($prices->isEmpty()) {
    $prices = $baseQuery()->get(); // ← No org filter!
}
```

**Risk**: Cross-org price mixing

**Fix**:
```php
if ($prices->isEmpty()) {
    // Fall back to org_id=NULL ONLY
    $prices = $baseQuery()->whereNull('org_id_fk')->get();
}
```

---

## 📊 4. CONFIGURATION ISSUES

### **A. Kiosk Config Structure**

**Location**: `Kiosk.php::defaultConfig()`

**Current Config**:
```php
'ws_mode' => 'lan',           // ✓
'ws_url' => 'ws://192.168.1.50:81',  // ✓ Hardcoded IP
'admin_pin' => '123456',      // ⚠️ Weak default
'zone_ref' => [...]           // ✓
'ultrasonic_detect_cm' => 13, // ✓
'bin_empty_cm' => 70,         // ✓
'bin_full_cm' => 15,          // ✓
```

**Issues**:
1. **Hardcoded IP**: `192.168.1.50:81` not flexible
2. **Weak PIN**: `123456` easily guessable
3. **No validation**: Config merged without schema validation

**Recommendation**:
```php
public static function defaultConfig(): array {
    return [
        'ws_mode' => env('KIOSK_WS_MODE', 'lan'),
        'ws_url' => env('KIOSK_WS_URL'),  // ← Move to .env
        'admin_pin' => env('KIOSK_ADMIN_PIN'),
        'validation_schema' => [...],  // ← Add validation
    ];
}
```

---

### **B. Reward Mode Setting**

**Location**: `KpSetting::getValue($orgId, 'kiosk_reward_mode')`

**Possible Values**:
- `both` - Cash + Points
- `cash_only` - Cash only
- `points_only` - Points only

**Issue**:
- No validation at set time
- Could be invalid value: 'invalid_mode'

**Fix**:
```php
// In KpSetting model
protected $casts = [
    'value' => 'string',
];

public static function setValue($orgId, $key, $value) {
    if ($key === 'kiosk_reward_mode' && !in_array($value, KioskPricingService::VALID_MODES)) {
        throw new InvalidArgumentException('Invalid reward mode: ' . $value);
    }
    // Then save...
}
```

---

## 🔐 5. SECURITY CONCERNS

### **A. SQL Injection via Config JSON**
- Config stored as JSON in `Kiosk.config` column
- If parsed unsafely, could be vulnerable

### **B. Race Condition in Balance Update**
- Two separate saves without guarantee of atomicity
- Need explicit transaction wrapping

### **C. Missing Auth Checks**
- `checkMemberByPhone()` publicly accessible
- Could enumerate valid phone numbers

**Fix**:
```php
Route::post('/kiosk/check-member', [KioskController::class, 'checkMemberByPhone'])
    ->middleware('throttle:5,1'); // ← Add rate limit
```

---

## 📋 6. MISSING FEATURES / GAPS

| Feature | Status | Priority |
|---------|--------|----------|
| Audit log for price changes | ❌ Missing | HIGH |
| Reward mode change history | ❌ Missing | HIGH |
| Duplicate transaction detection | ❌ Missing | HIGH |
| Pricing reconciliation report | ❌ Missing | MEDIUM |
| Kiosk sensor error alerts | ⚠️ Partial | MEDIUM |
| Member account freeze on suspicious activity | ❌ Missing | MEDIUM |
| Batch pricing import validation | ❌ Missing | LOW |

---

## ✅ 7. RECOMMENDATIONS

### **Priority 1 (Critical)**
1. **Wrap wallet updates in explicit transaction**
   - Ensure KpRecycleBankMember & KpBankAccount sync
   
2. **Add price point existence validation**
   - Fail if no pricing found, don't use 0 fallback
   
3. **Fix price deactivation atomicity**
   - Move logic to Controller with DB::transaction
   
4. **Add member validation before wallet operations**
   - Check status='active' and org_id match

### **Priority 2 (High)**
5. **Implement idempotency for transactions**
   - Check for duplicates within 1-2 minutes
   
6. **Add audit logging**
   - Log all price changes, reward mode changes
   
7. **Fix org isolation in pricing fallback**
   - Only fall back to org_id=NULL if explicitly allowed
   
8. **Link images to transactions**
   - Complete the TODO in uploadOfflineImages()

### **Priority 3 (Medium)**
9. **Move hardcoded config to environment**
   - IP address, PIN to .env or admin settings
   
10. **Add validation schema to Kiosk config**
    - Validate on save, not just on use

---

## 📝 8. TESTING STRATEGY

### **Unit Tests Needed**:
1. `KioskPricingService::applyRewardMode()` with all 3 modes
2. `RecycleWalletService::holdForWithdraw()` insufficient funds
3. `RecycleWalletService::transferPoints()` deadlock scenarios
4. Price deactivation with concurrent saves

### **Integration Tests**:
1. Full kiosk transaction flow: member login → deposit → credit
2. Withdrawal: request → hold → approve → payout
3. Reward mode change: mid-session mode switch
4. Duplicate request: same transaction sent twice

### **Scenario Tests**:
1. Network interruption during image upload
2. Price config change during transaction processing
3. Member deactivation during transaction
4. Minimum reserve violation during shop order

---

## 📞 CONTACTS & NOTES

**Key Files to Review**:
- `/app/Services/RecycleWalletService.php` ← Wallet logic
- `/app/Services/KioskPricingService.php` ← Pricing logic
- `/app/Models/KeptKaya/KpTbankItemsPriceAndPoint.php` ← Price boot hook
- `/app/Http/Controllers/Kiosk/KioskApiController.php` ← Kiosk API
- `/routes/api.php` ← Kiosk API routes

**Next Steps**:
1. Prioritize Priority 1 bugs for immediate fix
2. Create unit tests for critical paths
3. Add comprehensive logging
4. Consider database schema improvements (add unique constraints)

---

**Analysis Date**: 2026-12-15  
**Database**: hongzaeng, envsogo_main  
**Reviewed Files**: 8 controllers, 5 services, 10+ models
