<?php

namespace App\Http\Controllers\KeptKaya;

use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use App\Services\KioskPricingServiceFixed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

/**
 * KpTbankItemsPriceAndPointController - FIXED VERSION
 * 
 * This controller demonstrates the CORRECT way to handle price activation
 * to fix Priority 1 Bug #3: Unilateral Price Deactivation (Atomic Issue)
 * 
 * BEFORE (BUGGY):
 * ├─ Model.boot() deactivates old prices immediately
 * └─ If Model.save() fails, old prices are already gone → DATA CORRUPTION
 * 
 * AFTER (FIXED):
 * ├─ Controller wraps in DB::transaction()
 * ├─ Within transaction:
 * │  ├─ Deactivate old prices
 * │  ├─ Save new price
 * │  └─ Create audit log entry
 * └─ If ANYTHING fails, entire transaction rolls back → DATA INTEGRITY MAINTAINED
 */
class KpTbankItemsPriceAndPointControllerFixed extends Controller
{
    /**
     * Store a newly created price point (Priority 1 Bug #3 FIX)
     * 
     * FIX: Wrap entire price creation in explicit transaction
     * This ensures atomicity: either BOTH deactivation AND creation succeed,
     * or BOTH fail and rollback.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kp_items_idfk'    => 'required|integer|exists:kp_tbank_items,id',
            'org_id_fk'        => 'nullable|integer',
            'price_from_dealer' => 'nullable|numeric|min:0',
            'price_for_member' => 'required|numeric|min:0',
            'effective_date'   => 'required|date',
            'end_date'         => 'nullable|date|after_or_equal:effective_date',
            'point'            => 'required|numeric|min:0',
            'type'             => 'required|in:tbank,tbox',
            'kp_units_idfk'    => 'required|integer|exists:kp_tbank_units,id',
            'status'           => 'required|in:active,inactive',
        ]);

        try {
            // FIX #3: Wrap in explicit DB::transaction
            $newPrice = DB::transaction(function () use ($validated) {
                // If new price is being activated, deactivate old ones FIRST (within transaction)
                if ($validated['status'] === 'active') {
                    $this->deactivateOldPrices($validated);
                }

                // Now save new price (still within transaction)
                $newPrice = KpTbankItemsPriceAndPoint::create([
                    'kp_items_idfk'    => $validated['kp_items_idfk'],
                    'org_id_fk'        => $validated['org_id_fk'] ?? null,
                    'price_from_dealer' => $validated['price_from_dealer'] ?? 0,
                    'price_for_member' => round($validated['price_for_member'], 2), // FIX #2: Rounding
                    'effective_date'   => $validated['effective_date'],
                    'end_date'         => $validated['end_date'] ?? null,
                    'point'            => round($validated['point'], 2), // FIX #2: Rounding
                    'type'             => $validated['type'],
                    'kp_units_idfk'    => $validated['kp_units_idfk'],
                    'status'           => $validated['status'],
                    'deleted'          => '0',
                    'recorder_id'      => auth()->id(),
                ]);

                // Log successful creation with full context
                Log::info('Price point created successfully (atomic transaction)', [
                    'id' => $newPrice->id,
                    'item_id' => $newPrice->kp_items_idfk,
                    'org_id' => $newPrice->org_id_fk,
                    'unit_id' => $newPrice->kp_units_idfk,
                    'type' => $newPrice->type,
                    'price' => $newPrice->price_for_member,
                    'points' => $newPrice->point,
                    'status' => $newPrice->status,
                    'recorder_id' => auth()->id(),
                ]);

                return $newPrice;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Price point created successfully',
                'data' => $newPrice,
            ], 201);

        } catch (\Exception $e) {
            Log::error('Failed to create price point', [
                'error' => $e->getMessage(),
                'validated_data' => $validated,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create price point: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update an existing price point (Priority 1 Bug #3 FIX)
     * 
     * FIX: Wrap status changes in explicit transaction
     */
    public function update(Request $request, KpTbankItemsPriceAndPoint $pricePoint)
    {
        $validated = $request->validate([
            'price_from_dealer' => 'nullable|numeric|min:0',
            'price_for_member' => 'required|numeric|min:0',
            'effective_date'   => 'required|date',
            'end_date'         => 'nullable|date|after_or_equal:effective_date',
            'point'            => 'required|numeric|min:0',
            'status'           => 'required|in:active,inactive',
        ]);

        try {
            $updated = DB::transaction(function () use ($pricePoint, $validated) {
                $oldStatus = $pricePoint->status;
                $newStatus = $validated['status'];

                // If transitioning to 'active', deactivate conflicting prices
                if ($newStatus === 'active' && $oldStatus !== 'active') {
                    $this->deactivateOldPrices([
                        'kp_items_idfk' => $pricePoint->kp_items_idfk,
                        'org_id_fk' => $pricePoint->org_id_fk,
                        'kp_units_idfk' => $pricePoint->kp_units_idfk,
                        'type' => $pricePoint->type,
                    ]);
                }

                // Update the price point
                $pricePoint->update([
                    'price_from_dealer' => $validated['price_from_dealer'] ?? $pricePoint->price_from_dealer,
                    'price_for_member' => round($validated['price_for_member'], 2), // FIX #2
                    'effective_date' => $validated['effective_date'],
                    'end_date' => $validated['end_date'] ?? null,
                    'point' => round($validated['point'], 2), // FIX #2
                    'status' => $newStatus,
                ]);

                Log::info('Price point updated successfully (atomic transaction)', [
                    'id' => $pricePoint->id,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'old_price' => $pricePoint->getOriginal('price_for_member'),
                    'new_price' => $pricePoint->price_for_member,
                ]);

                return $pricePoint;
            });

            return response()->json([
                'status' => 'success',
                'message' => 'Price point updated successfully',
                'data' => $updated,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update price point', [
                'price_point_id' => $pricePoint->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update price point: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: Deactivate old prices for a given item/unit/type/org combination
     * 
     * FIX #3: This is called WITHIN the transaction, ensuring atomicity
     * 
     * @param array $context [kp_items_idfk, org_id_fk, kp_units_idfk, type]
     * @return int Count of prices deactivated
     */
    private function deactivateOldPrices(array $context): int
    {
        $query = KpTbankItemsPriceAndPoint::where('kp_items_idfk', $context['kp_items_idfk'])
            ->where('kp_units_idfk', $context['kp_units_idfk'])
            ->where('type', $context['type'])
            ->where('status', 'active');

        // Apply org filter
        if (!empty($context['org_id_fk'])) {
            $query->where('org_id_fk', $context['org_id_fk']);
        } else {
            $query->whereNull('org_id_fk');
        }

        // Get list before deactivating (for audit log)
        $pricesBeingDeactivated = $query->get();

        // Deactivate
        $count = $query->update([
            'status'   => 'inactive',
            'end_date' => \Carbon\Carbon::now(),
        ]);

        // Log each deactivation for audit trail
        foreach ($pricesBeingDeactivated as $price) {
            Log::info('Previous active price deactivated', [
                'id' => $price->id,
                'item_id' => $price->kp_items_idfk,
                'previous_price' => $price->price_for_member,
                'previous_points' => $price->point,
            ]);
        }

        return $count;
    }

    /**
     * Validate a price point exists and is usable
     * 
     * FIX #6: This validates price existence at retrieval time
     * Returns detailed pricing info for kiosk consumption
     */
    public function validatePricing(Request $request)
    {
        $validated = $request->validate([
            'item_id'      => 'required|integer',
            'unit_id'      => 'required|integer',
            'org_id'       => 'required|integer',
            'price_point_id' => 'nullable|integer',
        ]);

        try {
            $pricingService = new KioskPricingServiceFixed();

            // This will throw RuntimeException if no price found and fallback=0
            $pricing = $pricingService->resolveBottlePricing(
                $validated['org_id'],
                $validated['price_point_id'],
                $validated['item_id'],
                $validated['unit_id'],
                0.0, // fallback price
                0.0, // fallback points
                true // requirePricePoint = true
            );

            return response()->json([
                'status' => 'valid',
                'pricing' => $pricing,
            ]);

        } catch (\RuntimeException $e) {
            Log::error('Pricing validation failed', [
                'error' => $e->getMessage(),
                'request' => $validated,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
