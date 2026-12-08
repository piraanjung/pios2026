<?php

namespace App\Http\Controllers\KeptKaya;

use App\Exports\PriceTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\KpTbankPriceImport;
use App\Models\Admin\Organization;
use App\Models\KeptKaya\KpTbankItems;
use App\Models\KeptKaya\KpTbankItemsPriceAndPoint;
use App\Models\KeptKaya\KpTbankUnits;
use App\Models\Admin\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class KpTbankPriceController extends Controller
{
    /**
     * Display a listing of prices.
     */
    public function index(Request $request)
    {
        $typeFilter = $request->query('type');
        $query = KpTbankItemsPriceAndPoint::with(['item', 'kp_units_info'])
            ->where('org_id_fk', Auth::user()->org_id_fk)
            ->where('status', 'active')
            ->where('deleted', '0');

        if (in_array($typeFilter, ['tbank', 'tbox'], true)) {
            $query->where('type', $typeFilter);
        }

        $prices = $query->orderByDesc('effective_date')->paginate(20)->withQueryString();
        return view('keptkayas.tbank.prices.index', compact('prices', 'typeFilter'));
    }

    /**
     * Show the form for creating a new price.
     */
    public function create()
    {
        $price      = new KpTbankItemsPriceAndPoint();
        $items      = KpTbankItems::where('org_id_fk', Auth::user()->org_id_fk)->get();
        $units      = KpTbankUnits::where('org_id_fk', Auth::user()->org_id_fk)->get();
        $recorders  = Staff::whereHas('user', function ($q) {
            $q->where('org_id_fk', Auth::user()->org_id_fk);
        })->get();

        return view('keptkayas.tbank.prices.create', compact('price', 'items', 'units', 'recorders'));
    }

    /**
     * Store a newly created price in storage.
     */

    public function store(Request $request)
    {
        // 1. Validation
        $request->validate([
            // Validation สำหรับ Global Fields
            'recorder_id' => 'nullable|exists:users,id',
            'comment' => 'nullable|string|max:2000',
            'is_active' => 'nullable|boolean',

            // Validation สำหรับ Item Block (ใช้ Wildcard *)
            'items_data' => 'required|array|min:1',
            'items_data.*.kp_items_idfk' => 'required|exists:kp_tbank_items,id',
            'items_data.*.type' => 'nullable|in:tbank,tbox',
            'items_data.*.effective_date' => 'required|date',
            // end_date เป็น nullable เพราะอาจเป็น null เมื่อเลือก 'ตลอดไป'
            'items_data.*.end_date' => 'nullable|date|after_or_equal:items_data.*.effective_date',
            'items_data.*.is_forever_active' => 'nullable|boolean',

            // Validation สำหรับ หน่วยนับ (Price Tiers)
            'items_data.*.units_data' => 'required|array|min:1',
            'items_data.*.units_data.*.kp_units_idfk' => 'required|exists:kp_tbank_items_units,id',
            'items_data.*.units_data.*.price_for_member' => 'required|numeric|min:0',
            'items_data.*.units_data.*.price_from_dealer' => 'required|numeric|min:0',
            'items_data.*.units_data.*.point' => 'required|integer|min:0',
        ]);

        $itemsData = $request->input('items_data');
        $orgId = Auth::user()->org_id_fk;

        // 2. วนลูปบันทึกข้อมูล
        foreach ($itemsData as $itemData) {
            $priceType = in_array($itemData['type'] ?? 'tbank', ['tbank', 'tbox'], true)
                ? ($itemData['type'] ?? 'tbank')
                : 'tbank';

            // --- A. จัดการ Logic วันที่สิ้นสุด (ตลอดไป) ---
            $endDate = null;
            if (!isset($itemData['is_forever_active']) || $itemData['is_forever_active'] != 1) {
                // ถ้าไม่ได้เลือก 'ตลอดไป' ให้ใช้ค่า end_date ที่ส่งมา (ซึ่งอาจเป็น null ถ้าไม่ได้กรอก)
                $endDate = $itemData['end_date'];
            }

            foreach ($itemData['units_data'] as $unit) {
                KpTbankItemsPriceAndPoint::where('org_id_fk', $orgId)
                    ->where('kp_items_idfk', $itemData['kp_items_idfk'])
                    ->where('kp_units_idfk', $unit['kp_units_idfk'])
                    ->where('type', $priceType)
                    ->where('status', 'active')
                    ->update([
                        'status'     => 'inactive',
                        'end_date'   => date('Y-m-d'),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);

                KpTbankItemsPriceAndPoint::create([
                    'kp_items_idfk'     => $itemData['kp_items_idfk'],
                    'price_from_dealer' => $unit['price_from_dealer'],
                    'price_for_member'  => $unit['price_for_member'],
                    'point'             => $unit['point'],
                    'type'              => $priceType,
                    'kp_units_idfk'     => $unit['kp_units_idfk'],
                    'status'            => 'active',
                    'deleted'           => '0',
                    'recorder_id'       => $request->get('recorder_id') ?? Auth::id(),
                    'effective_date'    => $itemData['effective_date'],
                    'org_id_fk'         => $orgId,
                    'end_date'          => $endDate,
                    'created_at'        => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
            }
        }
        // return 'ss';
        return redirect()->route('keptkayas.tbank.prices.index')
            ->with('success', 'บันทึกรายการกำหนดราคาหลายรายการเรียบร้อยแล้ว');
    }


    /**
     * Show the form for editing the specified price.
     */
    public function edit(KpTbankItemsPriceAndPoint $price)
    {
        // ใช้ข้อมูลชุดเดียวกับหน้า create (form.blade อ่าน $recorder->user_id / $recorder->user)
        $items      = KpTbankItems::where('org_id_fk', Auth::user()->org_id_fk)->get();
        $units      = KpTbankUnits::where('org_id_fk', Auth::user()->org_id_fk)->get();
        $recorders  = Staff::with('user')->whereHas('user', function ($q) {
            $q->where('org_id_fk', Auth::user()->org_id_fk);
        })->get();
        return view('keptkayas.tbank.prices.edit', compact('price', 'items', 'units', 'recorders'));
    }

    /**
     * Update the specified price in storage.
     */
    public function update(Request $request, KpTbankItemsPriceAndPoint $price)
    {
        $validated = $request->validate([
            'kp_items_idfk'     => 'required|exists:kp_tbank_items,id',
            'price_from_dealer' => 'required|numeric|min:0',
            'price_for_member'  => 'required|numeric|min:0',
            'point'             => 'nullable|integer|min:0',
            'type'              => 'required|in:tbank,tbox',
            'kp_units_idfk'     => 'required|exists:kp_tbank_items_units,id',
            'effective_date'    => 'required|date',
            'end_date'          => 'nullable|date|after_or_equal:effective_date',
            'status'            => 'required|in:active,inactive',
            'recorder_id'       => 'nullable|exists:users,id',
        ]);

        DB::beginTransaction();
        try {
            $price->update(array_merge($validated, [
                'recorder_id' => $validated['recorder_id'] ?? Auth::id(),
            ]));

            DB::commit();
            return redirect()->route('keptkayas.tbank.prices.index')
                ->with('success', 'ราคารับซื้อถูกอัปเดตเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาดในการอัปเดตราคา: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Remove the specified price from storage.
     */
    public function destroy(KpTbankItemsPriceAndPoint $price)
    {
        // Add check if price is used in any transactions before deleting
        // ...

        $price->delete();
        return redirect()->route('keptkayas.tbank.prices.index')
            ->with('success', 'ราคารับซื้อถูกลบเรียบร้อยแล้ว');
    }

    public function export()
    {
        // ใช้ Org ID จาก Session ของ Super Admin หรือจาก Auth ปกติ
        $orgId = session('active_org_id') ?? Auth::user()->org_id_fk;

        $fileName = 'price_template_' . date('Ymd_His') . '.xlsx';

        return Excel::download(new PriceTemplateExport($orgId), $fileName);
    }

    public function import(Request $request)
    {
        $orgId = Auth::user()->org_id_fk;
        $import = new KpTbankPriceImport($orgId);

        try {
            Excel::import($import, $request->file('file'));

            if ($import->successCount > 0) {
                return back()->with('success', "นำเข้าข้อมูลสำเร็จ {$import->successCount} รายการ");
            } else {
                return back()->with('error', "ไม่มีข้อมูลถูกนำเข้า กรุณาตรวจสอบว่า Item ID และชื่อหน่วยนับตรงกับในระบบหรือไม่ (ดูรายละเอียดใน Log)");
            }
        } catch (\Exception $e) {
            return back()->with('error', "เกิดข้อผิดพลาดรุนแรง: " . $e->getMessage());
        }
    }

   public function bulkEdit()
{
    // Eager load 'prices' พร้อมเงื่อนไข status = 'active'
    $items = KpTbankItems::with(['prices' => function($query) {
        $query->where('status', 'active');
    }, 'unitBank', 'unitKiosk'])->orderBy('kp_itemsname', 'asc')->get();

    return view('keptkayas.tbank.prices.bulk_edit', compact('items'));
}

public function bulkUpdate(Request $request)
{
    $itemsData = $request->input('items', []);

    // ใช้ DB Transaction เพื่อป้องกันข้อมูลบันทึกไม่ครบหากเกิด Error
    return DB::transaction(function () use ($itemsData) {
        foreach ($itemsData as $id => $data) {
            $item = KpTbankItems::find($id);
            if (!$item) continue;

            // 1. อัปเดตสถานะการเปิด/ปิด ของตัวสินค้าขยะในตารางหลัก
            $item->update(['status' => $data['status']]);

            // 2. จัดการราคาฝั่ง Bank (type = 'tbank')
            if ($item->unit_bank_idfk) {
                $this->updatePriceRecord(
                    $item,
                    $item->unit_bank_idfk,
                    'tbank',
                    $data['dealer_bank'] ?? 0,
                    $data['member_bank'] ?? 0,
                    $data['point_bank'] ?? 0
                );
            }

            // 3. จัดการราคาฝั่ง Kiosk (type = 'tbox' คิดเป็นขวด/ชิ้น)
            if ($item->unit_kiosk_idfk) {
                $this->updatePriceRecord(
                    $item,
                    $item->unit_kiosk_idfk,
                    'tbox',
                    $data['dealer_kiosk'] ?? 0,
                    $data['member_kiosk'] ?? 0,
                    $data['point_kiosk'] ?? 0
                );
            }
        }

        return redirect()->back()->with('success', 'บันทึกประวัติราคาและแต้มใหม่เรียบร้อยแล้ว');
    });
}

/**
 * ฟังก์ชันช่วยตรวจสอบและบันทึกราคาใหม่แยกตามช่องทาง (tbank / tbox)
 */
private function updatePriceRecord($item, $unitId, string $priceType, $newDealerPrice, $newMemberPrice, $newPoint)
{
    $current = KpTbankItemsPriceAndPoint::where('kp_items_idfk', $item->id)
                ->where('org_id_fk', $item->org_id_fk)
                ->where('kp_units_idfk', $unitId)
                ->where('type', $priceType)
                ->where('status', 'active')
                ->first();

    $isChanged = !$current ||
                 (float)$current->price_from_dealer != (float)$newDealerPrice ||
                 (float)$current->price_for_member != (float)$newMemberPrice ||
                 (int)$current->point != (int)$newPoint;

    if ($isChanged) {
        KpTbankItemsPriceAndPoint::where('kp_items_idfk', $item->id)
            ->where('org_id_fk', $item->org_id_fk)
            ->where('kp_units_idfk', $unitId)
            ->where('type', $priceType)
            ->where('status', 'active')
            ->update([
                'status' => 'inactive',
                'end_date' => now()->toDateString()
            ]);

        KpTbankItemsPriceAndPoint::create([
            'kp_items_idfk'     => $item->id,
            'price_from_dealer' => $newDealerPrice,
            'price_for_member'  => $newMemberPrice,
            'point'             => $newPoint,
            'kp_units_idfk'     => $unitId,
            'type'              => $priceType,
            'status'            => 'active',
            'deleted'           => '0',
            'effective_date'    => now()->toDateString(),
            'recorder_id'       => Auth::id(),
            'org_id_fk'         => $item->org_id_fk
        ]);
    }
}
}
