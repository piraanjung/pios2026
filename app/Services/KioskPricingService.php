<?php

namespace App\Services;

use App\Models\KeptKaya\KpSetting;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use Illuminate\Support\Collection;

class KioskPricingService
{
    public const MODE_BOTH = 'both';
    public const MODE_CASH_ONLY = 'cash_only';
    public const MODE_POINTS_ONLY = 'points_only';

    public const VALID_MODES = [
        self::MODE_BOTH,
        self::MODE_CASH_ONLY,
        self::MODE_POINTS_ONLY,
    ];

    public function getRewardMode(int $orgId): string
    {
        $mode = (string) KpSetting::getValue($orgId, 'kiosk_reward_mode', self::MODE_BOTH);
        return in_array($mode, self::VALID_MODES, true) ? $mode : self::MODE_BOTH;
    }

    public function applyRewardMode(float $unitPrice, float $unitPoints, string $rewardMode): array
    {
        if ($rewardMode === self::MODE_CASH_ONLY) {
            return [
                'unit_price'  => round(max(0.0, $unitPrice), 2),
                'unit_points' => 0.0,
            ];
        }

        if ($rewardMode === self::MODE_POINTS_ONLY) {
            return [
                'unit_price'  => 0.0,
                'unit_points' => round(max(0.0, $unitPoints), 2),
            ];
        }

        return [
            'unit_price'  => round(max(0.0, $unitPrice), 2),
            'unit_points' => round(max(0.0, $unitPoints), 2),
        ];
    }

    /**
     * ดึงรายการราคามาตรฐานของตู้ Kiosk เท่านั้น (type = 'tbox')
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

        $prices = $baseQuery()->where('org_id_fk', $orgId)->get();

        // Fallback เฉพาะรายการ type = 'tbox' หากองค์กรนี้ยังไม่ได้สร้างเรท Kiosk เอง (ไม่ดึงเรท tbank รายกิโลกรัมมาปน)
        if ($prices->isEmpty()) {
            $prices = $baseQuery()->get();
        }

        return $prices;
    }

    /**
     * คำนวณราคา/แต้ม/คาร์บอนต่อขวดฝั่ง Server โดยบังคับใช้เรท type='tbox' และ kiosk_reward_mode ขององค์กร
     */
    public function resolveBottlePricing(
        int $orgId,
        ?int $pricePointId = null,
        ?int $itemId = null,
        ?int $unitId = null,
        float $fallbackPrice = 0.0,
        float $fallbackPoints = 0.0
    ): array {
        $rewardMode = $this->getRewardMode($orgId);
        $today = now()->toDateString();

        $priceRecord = null;
        if ($pricePointId) {
            $priceRecord = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with('item.emissionFactor')
                ->where('id', $pricePointId)
                ->where('type', 'tbox')
                ->first();
        }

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
                $orgWithUnit = (clone $query)->where('org_id_fk', $orgId)->where('kp_units_idfk', $unitId)->first();
                $priceRecord = $orgWithUnit ?? (clone $query)->where('kp_units_idfk', $unitId)->first();
            }
            if (!$priceRecord) {
                $priceRecord = (clone $query)->where('org_id_fk', $orgId)->first() ?? $query->first();
            }
        }

        $rawPrice = $priceRecord ? (float) $priceRecord->price_for_member : max(0.0, $fallbackPrice);
        $rawPoints = $priceRecord ? (float) $priceRecord->point : max(0.0, $fallbackPoints);
        $applied = $this->applyRewardMode($rawPrice, $rawPoints, $rewardMode);

        return [
            'reward_mode'   => $rewardMode,
            'price_record'  => $priceRecord,
            'pricepoint_id' => $priceRecord?->id ?? $pricePointId,
            'item_id'       => $priceRecord?->kp_items_idfk ?? $itemId,
            'unit_id'       => $priceRecord?->kp_units_idfk ?? $priceRecord?->item?->unit_kiosk_idfk ?? $unitId,
            'unit_price'    => $applied['unit_price'],
            'unit_points'   => $applied['unit_points'],
            'ef_value'      => (float) ($priceRecord?->item?->emissionFactor?->ef_value ?? 0.05),
        ];
    }
}
