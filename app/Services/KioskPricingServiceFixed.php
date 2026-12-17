<?php

namespace App\Services;

use App\Models\KeptKaya\KpSetting;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * KioskPricingService - FIXED VERSION
 * 
 * Priority 1 Fixes Applied:
 * 1. ✅ Rounding consistency on all prices (Bug #2)
 * 2. ✅ Price record existence validation (Bug #6)
 * 3. ✅ Org isolation in pricing fallback (Bug #11)
 * 4. ✅ Validation of reward mode setting
 */
class KioskPricingServiceFixed
{
    public const MODE_BOTH = 'both';
    public const MODE_CASH_ONLY = 'cash_only';
    public const MODE_POINTS_ONLY = 'points_only';

    public const VALID_MODES = [
        self::MODE_BOTH,
        self::MODE_CASH_ONLY,
        self::MODE_POINTS_ONLY,
    ];

    /**
     * Get reward mode for org with validation
     * 
     * FIX: Validate mode against VALID_MODES, fallback to MODE_BOTH if invalid
     */
    public function getRewardMode(int $orgId): string
    {
        $mode = (string) KpSetting::getValue($orgId, 'kiosk_reward_mode', self::MODE_BOTH);
        
        // FIX: Validate mode
        if (!in_array($mode, self::VALID_MODES, true)) {
            Log::warning('Invalid reward mode setting for org', [
                'org_id' => $orgId,
                'invalid_mode' => $mode,
                'fallback_to' => self::MODE_BOTH,
            ]);
            return self::MODE_BOTH;
        }
        
        return $mode;
    }

    /**
     * Apply reward mode to price/points
     * 
     * FIX #2: Ensure consistent rounding on all outputs
     */
    public function applyRewardMode(float $unitPrice, float $unitPoints, string $rewardMode): array
    {
        // Normalize inputs to 2 decimal places
        $unitPrice = round(max(0.0, $unitPrice), 2);
        $unitPoints = round(max(0.0, $unitPoints), 2);

        if ($rewardMode === self::MODE_CASH_ONLY) {
            return [
                'unit_price'  => $unitPrice,
                'unit_points' => 0.0,
            ];
        }

        if ($rewardMode === self::MODE_POINTS_ONLY) {
            return [
                'unit_price'  => 0.0,
                'unit_points' => $unitPoints,
            ];
        }

        return [
            'unit_price'  => $unitPrice,
            'unit_points' => $unitPoints,
        ];
    }

    /**
     * ดึงรายการราคามาตรฐานของตู้ Kiosk เท่านั้น (type = 'tbox')
     * 
     * FIX #11: Org isolation - only fallback to org_id=NULL if explicitly allowed
     */
    public function getActiveTboxPrices(int $orgId): Collection
    {
        $today = now()->toDateString();

        $baseQuery = fn () => KpTbankItemsPriceAndPoint::withoutGlobalScopes()
            ->with(['item.emissionFactor', 'kp_units_info'])
            ->where('type', 'tbox')
            ->where('status', 'active')
            ->where('deleted', '0')
            ->whereDate('effective_date', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->whereHas('item', function ($q) {
                $q->withoutGlobalScopes()->where('status', 'active');
            });

        // First: Try to get org-specific prices
        $prices = $baseQuery()->where('org_id_fk', $orgId)->get();

        // FIX #11: Fallback ONLY to org_id=NULL (default prices) if no org-specific prices found
        // Do NOT fall back to any org's prices
        if ($prices->isEmpty()) {
            $prices = $baseQuery()->whereNull('org_id_fk')->get();
            
            if ($prices->isEmpty()) {
                Log::warning('No active kiosk prices found', [
                    'org_id' => $orgId,
                    'type' => 'tbox',
                ]);
            }
        }

        return $prices;
    }

    /**
     * คำนวณราคา/แต้ม/คาร์บอนต่อขวดฝั่ง Server โดยบังคับใช้เรท type='tbox' และ kiosk_reward_mode ขององค์กร
     * 
     * FIX #2: Rounding consistency on all prices
     * FIX #6: Price record existence validation - fail if no price found and fallback=0
     * FIX #11: Org isolation in fallback logic
     */
    public function resolveBottlePricing(
        int $orgId,
        ?int $pricePointId = null,
        ?int $itemId = null,
        ?int $unitId = null,
        float $fallbackPrice = 0.0,
        float $fallbackPoints = 0.0,
        bool $requirePricePoint = false
    ): array {
        $rewardMode = $this->getRewardMode($orgId);
        $today = now()->toDateString();

        $priceRecord = null;

        // Try 1: Search by pricePointId if provided
        if ($pricePointId) {
            $priceRecord = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with('item.emissionFactor')
                ->where('id', $pricePointId)
                ->where('type', 'tbox')
                ->where('status', 'active')
                ->where('deleted', '0')
                ->whereDate('effective_date', '<=', $today)
                ->where(function ($q) use ($today) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
                })
                ->first();
        }

        // Try 2: Search by itemId + unitId if no pricePointId match
        if (!$priceRecord && $itemId) {
            $query = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with('item.emissionFactor')
                ->where('kp_items_idfk', $itemId)
                ->where('type', 'tbox')
                ->where('status', 'active')
                ->where('deleted', '0')
                ->whereDate('effective_date', '<=', $today)
                ->where(function ($q) use ($today) {
                    $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
                });

            if ($unitId) {
                // Try: org-specific + unitId
                $orgWithUnit = (clone $query)
                    ->where('org_id_fk', $orgId)
                    ->where('kp_units_idfk', $unitId)
                    ->first();
                
                if ($orgWithUnit) {
                    $priceRecord = $orgWithUnit;
                } else {
                    // Try: default (org_id=NULL) + unitId
                    $defaultWithUnit = (clone $query)
                        ->whereNull('org_id_fk')
                        ->where('kp_units_idfk', $unitId)
                        ->first();
                    
                    if ($defaultWithUnit) {
                        $priceRecord = $defaultWithUnit;
                    }
                }
            }

            // Try 3: Search by org + itemId (without unit)
            if (!$priceRecord) {
                $priceRecord = (clone $query)->where('org_id_fk', $orgId)->first();
            }

            // Try 4: Search by default prices (org_id=NULL) + itemId
            if (!$priceRecord) {
                $priceRecord = (clone $query)->whereNull('org_id_fk')->first();
            }
        }

        // FIX #6: Validate price record exists
        if (!$priceRecord) {
            if ($requirePricePoint || ($fallbackPrice == 0.0 && $fallbackPoints == 0.0)) {
                // Fail loudly if price is required or fallback is 0 (would give away for free)
                Log::error('No active price found for item', [
                    'org_id' => $orgId,
                    'pricePointId' => $pricePointId,
                    'itemId' => $itemId,
                    'unitId' => $unitId,
                    'fallbackPrice' => $fallbackPrice,
                    'fallbackPoints' => $fallbackPoints,
                ]);
                
                throw new RuntimeException(
                    "No active kiosk pricing found for item #{$itemId}. " .
                    "Please configure pricing in admin panel before accepting this item."
                );
            }
            
            Log::warning('Using fallback pricing for item (no price point found)', [
                'org_id' => $orgId,
                'itemId' => $itemId,
                'unitId' => $unitId,
                'fallbackPrice' => $fallbackPrice,
                'fallbackPoints' => $fallbackPoints,
            ]);
        }

        // FIX #2: Ensure consistent rounding
        $rawPrice = $priceRecord ? round((float) $priceRecord->price_for_member, 2) : round(max(0.0, $fallbackPrice), 2);
        $rawPoints = $priceRecord ? round((float) $priceRecord->point, 2) : round(max(0.0, $fallbackPoints), 2);
        
        $applied = $this->applyRewardMode($rawPrice, $rawPoints, $rewardMode);

        return [
            'reward_mode'   => $rewardMode,
            'price_record'  => $priceRecord,
            'pricepoint_id' => $priceRecord?->id ?? $pricePointId,
            'item_id'       => $priceRecord?->kp_items_idfk ?? $itemId,
            'unit_id'       => $priceRecord?->kp_units_idfk ?? $priceRecord?->item?->unit_kiosk_idfk ?? $unitId,
            'unit_price'    => $applied['unit_price'],
            'unit_points'   => $applied['unit_points'],
            'ef_value'      => round((float) ($priceRecord?->item?->emissionFactor?->ef_value ?? 0.05), 4),
            'has_price_record' => $priceRecord ? true : false,
        ];
    }

    /**
     * Calculate carbon saved based on weight and emission factor
     * FIX #2: Rounding consistency
     */
    public function calculateCarbonSaved(float $weight, float $efValue): float
    {
        return round($weight * $efValue, 4);
    }
}
