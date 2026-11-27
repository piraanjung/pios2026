<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KeptKaya\KpKioskUnknownItem;
use App\Models\KeptKaya\KpPurchaseTransaction;
use App\Models\KeptKaya\KpPurchaseTransactionDetail;
use App\Models\KeptKaya\KpTbankItems;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use App\Models\KeptKaya\KpTbankUnits;
use App\Models\KpBankAccount;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class UnknownItemReviewController extends Controller
{
    /**
     * 1. ดึงรายการสิ่งแปลกปลอมทั้งหมด พร้อมข้อมูลบิล ผู้ใช้ และเรทราคาขวด (type = 'tbox') สำหรับให้ Admin เลือกแก้ไข
     */
    public function getPendingItems(Request $request)
    {
        $statusFilter = $request->query('status', 'pending_review');

        $query = KpKioskUnknownItem::with([
            'transaction:id,kp_u_trans_no,transaction_date,total_amount,total_points,status',
            'user:id,prefix,firstname,lastname,phone',
            'reviewer:id,firstname,lastname',
        ])->orderBy('created_at', 'desc');

        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $items = $query->limit(200)->get()->map(function ($item) {
            $userName = $item->user
                ? trim(($item->user->prefix ?? '') . ($item->user->firstname ?? '') . ' ' . ($item->user->lastname ?? ''))
                : ('User #' . $item->user_id_fk);

            $reviewerName = $item->reviewer
                ? trim(($item->reviewer->firstname ?? '') . ' ' . ($item->reviewer->lastname ?? ''))
                : null;

            return [
                'id'                   => $item->id,
                'kp_purchase_trans_id' => $item->kp_purchase_trans_id,
                'trans_no'             => $item->transaction->kp_u_trans_no ?? ('#' . $item->kp_purchase_trans_id),
                'org_id_fk'            => $item->org_id_fk,
                'kiosk_id_fk'          => $item->kiosk_id_fk,
                'user_id_fk'           => $item->user_id_fk,
                'user_name'            => $userName,
                'user_phone'           => $item->user->phone ?? '-',
                'detected_label'       => $item->detected_label,
                'confidence_score'     => (int) $item->confidence_score,
                'image_path'           => $item->image_path,
                'status'               => $item->status,
                'admin_note'           => $item->admin_note,
                'reviewer_name'        => $reviewerName,
                'reviewed_at'          => $item->reviewed_at ? $item->reviewed_at->format('d/m/Y H:i') : null,
                'user_warned_at'       => $item->user_warned_at ? $item->user_warned_at->format('d/m/Y H:i') : null,
                'created_at'           => $item->created_at ? $item->created_at->toIso8601String() : null,
            ];
        });

        // ดึงรายการเรทราคาขวด (type = 'tbox' หรือรายการขวด PET) จากฐานข้อมูลเพื่อให้ Admin เลือกได้ตรงกับตารางจริง
        $rateQuery = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
            ->with(['item.emissionFactor'])
            ->where('status', 'active')
            ->where('type', 'tbox');

        $pricePoints = $rateQuery->get();

        if ($pricePoints->isEmpty()) {
            $pricePoints = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with(['item.emissionFactor'])
                ->where('status', 'active')
                ->whereHas('item', function ($q) {
                    $q->where('kp_itemsname', 'like', '%ขวด%')
                      ->orWhere('kp_itemsname', 'like', '%PET%')
                      ->orWhere('kp_itemsname', 'like', '%เพท%');
                })
                ->get();
        }

        if ($pricePoints->isEmpty()) {
            $pricePoints = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->with(['item.emissionFactor'])
                ->where('status', 'active')
                ->limit(30)
                ->get();
        }

        $rates = [];
        foreach ($pricePoints as $pp) {
            if ($pp->item) {
                $rates[] = [
                    'pricepoint_id' => $pp->id,
                    'item_id'       => $pp->item->id,
                    'item_code'     => $pp->item->kp_itemscode,
                    'item_name'     => $pp->item->kp_itemsname,
                    'price'         => (float) $pp->price_for_member,
                    'point'         => (int) $pp->point,
                    'type'          => $pp->type,
                ];
            }
        }

        $summary = [
            'pending_count'  => KpKioskUnknownItem::where('status', 'pending_review')->count(),
            'verified_count' => KpKioskUnknownItem::where('status', 'verified')->count(),
            'rejected_count' => KpKioskUnknownItem::where('status', 'rejected')->count(),
        ];

        return response()->json([
            'success' => true,
            'data'    => $items,
            'rates'   => $rates,
            'summary' => $summary,
        ]);
    }

    /**
     * 2. กรณี Admin ตรวจสอบแล้วว่า "ไม่ใช่ขวดจริง / เป็นสิ่งแปลกปลอม" -> ปฏิเสธรายการ (ไม่บันทึกลง details) และตั้งค่าแจ้งเตือน User ในการเข้าใช้งานหน้าตู้ครั้งหน้า
     */
    public function warnUser(Request $request, $id)
    {
        $unknownItem = KpKioskUnknownItem::findOrFail($id);
        $userId      = $unknownItem->user_id_fk;
        $adminNote   = trim((string) $request->input('admin_note', ''));

        if ($adminNote === '') {
            $adminNote = 'ตรวจพบการหย่อนวัตถุที่ไม่ใช่ขวดพลาสติกใส PET ลงในตู้รับคืนขวด กรุณาหย่อนเฉพาะขวดที่กำหนดเท่านั้น';
        }

        DB::transaction(function () use ($unknownItem, $adminNote) {
            $updateData = [
                'status' => 'rejected',
            ];

            if (Schema::hasColumn('kp_kiosk_unknown_items', 'admin_note')) {
                $updateData['admin_note'] = $adminNote;
            }
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_by')) {
                $updateData['reviewed_by'] = Auth::id();
            }
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_at')) {
                $updateData['reviewed_at'] = now();
            }
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'user_warned_at')) {
                // กำหนดเป็น null เพื่อให้แสดง Popup แจ้งเตือนพร้อมรูปถ่ายทันทีที่ User ล็อกอินหน้าตู้ครั้งถัดไป
                $updateData['user_warned_at'] = null;
            }

            $unknownItem->update($updateData);

            // หากบิลหลักไม่มีรายการ Unknown ค้างตรวจแล้ว ให้ปรับสถานะบิลเป็น completed
            if ($unknownItem->kp_purchase_trans_id) {
                $remainingPending = KpKioskUnknownItem::where('kp_purchase_trans_id', $unknownItem->kp_purchase_trans_id)
                    ->where('status', 'pending_review')
                    ->count();

                if ($remainingPending === 0) {
                    KpPurchaseTransaction::withoutGlobalScopes()
                        ->where('id', $unknownItem->kp_purchase_trans_id)
                        ->update(['status' => 'completed']);
                }
            }
        });

        Log::info("📢 [Kiosk Admin Review] ปฏิเสธรายการ Unknown #{$id} และตั้งค่าแจ้งเตือน User ID: {$userId} ({$adminNote})");

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการปฏิเสธสิ่งแปลกปลอมแล้ว ระบบจะแสดงภาพและข้อความแจ้งเตือนผู้ใช้เมื่อเข้าใช้งานหน้าตู้ครั้งถัดไป'
        ]);
    }

    /**
     * 3. กรณี Admin ตรวจสอบรูปแล้วพบว่า "เป็นขวดจริง" -> เลือกประเภทขวดที่ถูกต้อง บันทึกเข้า kp_purchase_transactions_details,
     *    อัปเดตยอดรวมใน kp_purchase_transactions และเพิ่มเงิน/แต้มเข้า kp_bank_accounts ของสมาชิก
     */
    public function verifyAndMoveToDetail(Request $request, $id)
    {
        $correctRateId = $request->input('correctRateId');
        $units         = max(1, (int) $request->input('amount_in_units', 1));

        $unknownItem = KpKioskUnknownItem::findOrFail($id);

        if ($unknownItem->status === 'verified') {
            return response()->json([
                'success' => false,
                'message' => 'รายการนี้ได้รับการอนุมัติและย้ายเข้าบิลหลักไปแล้ว'
            ], 400);
        }

        // ดึงข้อมูลเรทราคาจาก KpTbankItemsPriceAndPoint ก่อน (หรือ fallback จาก KpTbankItems)
        $pricePoint = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
            ->with(['item.emissionFactor'])
            ->find($correctRateId);

        $dbItem = null;
        if ($pricePoint && $pricePoint->item) {
            $dbItem = $pricePoint->item;
        } else {
            $dbItem = KpTbankItems::withoutGlobalScopes()->with('emissionFactor')->findOrFail($correctRateId);
            $pricePoint = KpTbankItemsPriceAndPoint::withoutGlobalScopes()
                ->where('kp_items_idfk', $dbItem->id)
                ->where('status', 'active')
                ->orderByRaw("CASE WHEN type = 'tbox' THEN 0 ELSE 1 END")
                ->first();
        }

        $pricePerUnit     = $pricePoint ? (float) $pricePoint->price_for_member : 0.50;
        $pointPerUnit     = $pricePoint ? (int) $pricePoint->point : 10;
        $efPerUnit        = (float) ($dbItem->emissionFactor->ef_value ?? 0.05);
        $calculatedAmount = $pricePerUnit * $units;
        $calculatedPoints = $pointPerUnit * $units;
        $calculatedCarbon = $efPerUnit * $units;
        $calculatedWeight = 0.02 * $units;

        $defaultUnit   = KpTbankUnits::withoutGlobalScopes()->first();
        $defaultUnitId = $defaultUnit ? $defaultUnit->id : 1;
        $unitId        = $pricePoint->kp_units_idfk ?? $dbItem->unit_kiosk_idfk ?? $defaultUnitId;

        DB::transaction(function () use (
            $unknownItem,
            $dbItem,
            $pricePoint,
            $unitId,
            $units,
            $pricePerUnit,
            $calculatedAmount,
            $calculatedPoints,
            $calculatedCarbon,
            $calculatedWeight
        ) {
            $orgId = $unknownItem->org_id_fk ?: 1;
            $uid   = (int) $unknownItem->user_id_fk ?: 1;

            // 1. ดึงหรือสร้าง Header ใบเสร็จหลัก (kp_purchase_transactions)
            $transaction = null;
            if ($unknownItem->kp_purchase_trans_id) {
                $transaction = KpPurchaseTransaction::withoutGlobalScopes()->find($unknownItem->kp_purchase_trans_id);
            }

            if (!$transaction) {
                $transNo = 'KSK-REV-' . now()->format('ymdHis');
                $transaction = KpPurchaseTransaction::create([
                    'kp_u_trans_no'      => $transNo,
                    'org_id_fk'          => $orgId,
                    'kiosk_id_fk'        => $unknownItem->kiosk_id_fk,
                    'user_id'            => $uid,
                    'transaction_date'   => now(),
                    'total_weight'       => 0,
                    'total_amount'       => 0,
                    'total_points'       => 0,
                    'total_carbon_saved' => 0,
                    'status'             => 'completed',
                    'cash_back'          => 0,
                    'recorder_id'        => Auth::id(),
                ]);
                $unknownItem->kp_purchase_trans_id = $transaction->id;
            }

            // 2. บันทึกรายการขวดลงตาราง kp_purchase_transactions_details
            KpPurchaseTransactionDetail::create([
                'org_id_fk'                    => $orgId,
                'kp_purchase_trans_id'         => $transaction->id,
                'kp_recycle_item_id'           => $dbItem->id,
                'kp_tbank_items_pricepoint_id' => $pricePoint ? $pricePoint->id : null,
                'recorder_id'                  => Auth::id(),
                'amount_in_units'              => $units,
                'kp_units_idfk'                => $unitId,
                'price_per_unit'               => $pricePerUnit,
                'amount'                       => $calculatedAmount,
                'points'                       => $calculatedPoints,
                'carbon_saved'                 => $calculatedCarbon,
                'image_path'                   => $unknownItem->image_path,
            ]);

            // 3. อัปเดตบวกยอดเงิน คะแนน น้ำหนัก และคาร์บอนเพิ่มเข้าไปในบิลหลัก (kp_purchase_transactions)
            $transaction->increment('total_amount', $calculatedAmount);
            $transaction->increment('total_points', $calculatedPoints);
            $transaction->increment('total_weight', $calculatedWeight);
            if (Schema::hasColumn('kp_purchase_transactions', 'total_carbon_saved')) {
                $transaction->increment('total_carbon_saved', $calculatedCarbon);
            }

            // 4. อัปเดตเพิ่มยอดเงินสะสมและแต้มเข้าสมุดบัญชีธนาคารขยะของสมาชิก (kp_bank_accounts)
            if ($calculatedPoints > 0 || $calculatedAmount > 0) {
                $bankAcc = KpBankAccount::firstOrCreate(
                    [
                        'user_id'     => $uid,
                        'entity_type' => 'recycle_bank',
                    ],
                    [
                        'org_id_fk'  => $orgId,
                        'account_no' => 'ACC-' . str_pad($uid, 6, '0', STR_PAD_LEFT),
                        'balance'    => 0,
                        'points'     => 0,
                        'status'     => 'active',
                    ]
                );
                $bankAcc->increment('points', $calculatedPoints);
                $bankAcc->increment('balance', $calculatedAmount);
            }

            // 5. ปรับสถานะของ Unknown Item เป็น verified
            $updateData = [
                'kp_purchase_trans_id' => $transaction->id,
                'status'               => 'verified',
            ];
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'admin_note')) {
                $updateData['admin_note'] = "อนุมัติเป็น {$dbItem->kp_itemsname} จำนวน {$units} ขวด (+{$calculatedAmount} บาท, +{$calculatedPoints} แต้ม)";
            }
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_by')) {
                $updateData['reviewed_by'] = Auth::id();
            }
            if (Schema::hasColumn('kp_kiosk_unknown_items', 'reviewed_at')) {
                $updateData['reviewed_at'] = now();
            }
            $unknownItem->update($updateData);

            // 6. หากไม่มีรายการ Unknown ค้างตรวจในบิลนี้แล้ว ให้ปรับสถานะบิลเป็น completed
            $remainingPending = KpKioskUnknownItem::where('kp_purchase_trans_id', $transaction->id)
                ->where('status', 'pending_review')
                ->count();

            if ($remainingPending === 0) {
                $transaction->update(['status' => 'completed']);
            }
        });

        return response()->json([
            'success' => true,
            'message' => "อนุมัติขวดเข้าบิลหลักสำเร็จ (+{$calculatedAmount} บาท / +{$calculatedPoints} แต้ม เข้าบัญชีสมาชิกเรียบร้อยแล้ว)"
        ]);
    }
}
