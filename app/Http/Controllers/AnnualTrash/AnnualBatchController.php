<?php

namespace App\Http\Controllers\AnnualTrash;

use App\Http\Controllers\Controller;
use App\Models\AnnualTrash\AnnualTrashSubscription;
use App\Models\AnnualTrash\AnnualTrash;
use App\Models\AnnualTrash\AnnualTrashPayratePerMonth;
use App\Models\Admin\BudgetYear;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class AnnualBatchController extends Controller
{
    // หน้า Index: แสดงรายการปีที่ "สร้างหนี้ไว้แล้ว"
    public function index()
    {
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        // Group ข้อมูลตามปีงบประมาณ เพื่อสรุปยอด
        $batches = AnnualTrashSubscription::select(
            'fiscal_year',
            DB::raw('count(*) as total_bins'),
            DB::raw('sum(annual_fee) as total_expected_revenue'), // ยอดหนี้รวม
            DB::raw('sum(total_paid_amt) as total_collected'),    // ยอดเก็บได้จริง
            DB::raw('MAX(created_at) as created_at')
        )
            ->where('org_id_fk', $orgId)
            ->groupBy('fiscal_year')
            ->orderBy('fiscal_year', 'desc')
            ->get();

        // ดึงปีงบประมาณทั้งหมดมาใส่ Dropdown ใน Modal สร้างใหม่
        $budgetYears = BudgetYear::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->orderBy('budgetyear_name', 'desc')
            ->get();

        return view('annual_trash.batches.index', compact('batches', 'budgetYears'));
    }

    // ฟังก์ชันสร้างข้อมูล (Store) - เหมือนที่คุยกันรอบที่แล้ว แต่ย้ายมาที่นี่
    public function store(Request $request)
    {
        $request->validate([
            'fiscal_year' => 'required|integer',
        ]);

        $targetFiscalYear = $request->fiscal_year;
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);

        // 1. เช็คว่าปีนี้เคยสร้างหรือยัง
        if (AnnualTrashSubscription::where('org_id_fk', $orgId)->where('fiscal_year', $targetFiscalYear)->exists()) {
            return back()->with('error', "ข้อมูลประจำปี $targetFiscalYear ถูกสร้างไปแล้ว");
        }

        DB::beginTransaction();
        try {
            // 2. ดึงถังขยะที่ต้องเก็บเงิน (Active) และมีสมาชิกที่ยัง Active อยู่
            $activeBins = AnnualTrash::where('org_id_fk', $orgId)
                ->where('is_active_for_annual_collection', true)
                ->where('status', 'active')
                ->whereHas('user.annualTrashMember', function ($q) use ($orgId) {
                    $q->where('org_id_fk', $orgId)->where('status', 'active');
                })
                ->with(['user.annualTrashMember'])
                ->get();

            if ($activeBins->isEmpty()) {
                return back()->with('error', "ไม่พบถังขยะที่เปิดใช้บริการรายปีของสมาชิกที่ยังใช้งานอยู่");
            }

            $fiscalYearAd = (int) $targetFiscalYear > 2400 ? (int) $targetFiscalYear - 543 : (int) $targetFiscalYear;
            $fiscalStart = \Carbon\Carbon::create($fiscalYearAd - 1, 10, 1)->startOfMonth();

            $count = 0;
            foreach ($activeBins as $bin) {
                $userGroupId = $bin->bin_type ?: $bin->user?->annualTrashMember?->user_group_id_fk;
                if (empty($userGroupId)) {
                    continue;
                }

                $rateCard = AnnualTrashPayratePerMonth::where('org_id_fk', $orgId)
                    ->where('kp_usergroup_idfk', $userGroupId)
                    ->where('status', 'active')
                    ->where('deleted', 0)
                    ->whereHas('budgetyear', function ($q) use ($targetFiscalYear) {
                        $q->where('budgetyear_name', $targetFiscalYear);
                    })
                    ->first();

                if (!$rateCard) {
                    continue;
                }

                $memberSince = $bin->user?->annualTrashMember?->created_at
                    ? \Carbon\Carbon::parse($bin->user->annualTrashMember->created_at)->startOfMonth()
                    : $fiscalStart;

                $serviceMonths = 0;
                for ($m = 0; $m < 12; $m++) {
                    if ($fiscalStart->copy()->addMonths($m)->gte($memberSince)) {
                        $serviceMonths++;
                    }
                }
                if ($serviceMonths === 0) {
                    $serviceMonths = 12;
                }

                $annualFee = 0.0;
                for ($m = 0; $m < 12; $m++) {
                    $monthDate = $fiscalStart->copy()->addMonths($m);
                    if ($monthDate->gte($memberSince)) {
                        $annualFee += $rateCard->monthlyRateFor($monthDate->month);
                    }
                }
                if ($serviceMonths === 12 && $annualFee <= 0) {
                    $annualFee = $rateCard->annualTotal();
                }

                // 4. Create (พร้อม user_id ที่เป็น NOT NULL)
                AnnualTrashSubscription::firstOrCreate(
                    [
                        'org_id_fk' => $orgId,
                        'waste_bin_id' => $bin->id,
                        'fiscal_year' => $targetFiscalYear,
                    ],
                    [
                        'user_id' => $bin->user_id,
                        'payrate_permonth_id_fk' => $rateCard->id,
                        'annual_fee' => round($annualFee, 2),
                        'month_fee' => $rateCard->averageMonthlyRate(),
                        'monthly_fees' => $rateCard->toMonthlyFeesArray(),
                        'total_paid_amt' => 0,
                        'status' => 'pending',
                    ]
                );
                $count++;
            }

            DB::commit();
            return back()->with('success', "สร้างรอบจัดเก็บปี $targetFiscalYear สำเร็จ ($count รายการ)");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    // ฟังก์ชันลบ/Rollback ทั้งปี (ใช้กรณีสร้างผิด และยังไม่มีใครจ่ายเงิน)
    public function destroy($fiscal_year)
    {
        // 1. เช็คก่อนว่ามีการจ่ายเงินไปบ้างหรือยัง
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $hasPayment = AnnualTrashSubscription::where('org_id_fk', $orgId)
            ->where('fiscal_year', $fiscal_year)
            ->where('total_paid_amt', '>', 0)
            ->exists();

        if ($hasPayment) {
            return back()->with('error', "ไม่สามารถลบปี $fiscal_year ได้ เนื่องจากมีการรับชำระเงินไปบางส่วนแล้ว");
        }

        // 2. ถ้ายังไม่มีใครจ่าย ลบได้เลย
        AnnualTrashSubscription::where('org_id_fk', $orgId)->where('fiscal_year', $fiscal_year)->delete();

        return back()->with('success', "ลบข้อมูลรอบจัดเก็บปี $fiscal_year เรียบร้อยแล้ว");
    }
}
