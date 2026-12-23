<?php 

namespace App\Http\Controllers\AnnualTrash;

use App\Http\Controllers\Controller; 
use Illuminate\Http\Request; 
use App\Models\KeptKaya\KpUserGroup; 
use App\Models\Admin\BudgetYear; 
use App\Models\AnnualTrash\AnnualTrashPayratePerMonth; 
use Illuminate\Support\Facades\Auth;

class AnnualTrashPayratePerMonthController extends Controller 
{ 
    public function index() 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $payrates = AnnualTrashPayratePerMonth::with(['kp_usergroup', 'budgetyear']) 
            ->where('org_id_fk', $orgId)
            ->where('deleted', 0) 
            ->orderBy('budgetyear_idfk', 'desc') 
            ->orderBy('kp_usergroup_idfk', 'asc') 
            ->paginate(10); 

        return view('annual_trash.rates.index', compact('payrates'));
    } 

    public function create() 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $usergroups = KpUserGroup::where('status', 'active')->get(); 
        $budgetYears = BudgetYear::where('org_id_fk', $orgId)->where('status', 'active')->orderBy('id', 'desc')->get(); 

        return view('annual_trash.rates.create', compact('usergroups', 'budgetYears'));
    } 

    public function store(Request $request) 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $this->validateRateRequest($request);

        $budgetYear = BudgetYear::where('org_id_fk', $orgId)->findOrFail($request->budgetyear_idfk);

        $existingRecord = AnnualTrashPayratePerMonth::where('org_id_fk', $orgId)
            ->where('kp_usergroup_idfk', $request->kp_usergroup_idfk) 
            ->where('budgetyear_idfk', $request->budgetyear_idfk) 
            ->where('deleted', 0)
            ->first(); 

        if ($existingRecord) { 
            return redirect()->route('keptkayas.wbin_payrate_per_months.index') 
                ->with('error', 'มีการกำหนดอัตราค่าบริการของกลุ่มผู้ใช้งานและปีงบประมาณนี้อยู่แล้ว'); 
        } 

        try { 
            $rateData = $this->buildRatePayload($request);

            AnnualTrashPayratePerMonth::create([ 
                'org_id_fk'         => $orgId,
                'kp_usergroup_idfk' => $request->get('kp_usergroup_idfk'), 
                'budgetyear_idfk'   => $budgetYear->id, 
                'payrate_permonth'  => $rateData['payrate_permonth'], 
                'rate_mode'         => $rateData['rate_mode'],
                'monthly_rates'     => $rateData['monthly_rates'],
                'status'            => $request->get('status', 'active'), 
                'vat'               => $request->get('vat', 0), 
            ]); 

            return redirect()->route('keptkayas.wbin_payrate_per_months.index')
                ->with('success', 'เพิ่มอัตราค่าบริการสำเร็จแล้ว.'); 
        } catch (\Exception $e) { 
            return redirect()->route('keptkayas.wbin_payrate_per_months.index')
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage()); 
        } 
    } 

    /**
     * ตรวจสอบข้อมูลอัตราค่าบริการ รองรับทั้งโหมดเท่ากันทุกเดือน (equal) และแยกแต่ละเดือน (custom)
     */
    private function validateRateRequest(Request $request): void
    {
        $mode = $request->input('rate_mode', AnnualTrashPayratePerMonth::RATE_MODE_EQUAL) === AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM
            ? AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM
            : AnnualTrashPayratePerMonth::RATE_MODE_EQUAL;

        $rules = [
            'kp_usergroup_idfk' => 'required',
            'budgetyear_idfk'   => 'required|integer',
            'rate_mode'         => 'nullable|in:equal,custom',
            'vat'               => 'nullable|numeric|min:0',
            'status'            => 'nullable|in:active,inactive',
        ];

        if ($mode === AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM) {
            $rules['monthly_rates']   = 'required|array';
            $rules['monthly_rates.*'] = 'nullable|numeric|min:0';
        } else {
            $rules['payrate_permonth'] = 'required|numeric|min:0';
        }

        $request->validate($rules, [
            'payrate_permonth.required' => 'กรุณากรอกอัตราค่าบริการต่อเดือน',
            'monthly_rates.required'    => 'กรุณากำหนดอัตราค่าบริการรายเดือนให้ครบ 12 เดือน',
        ]);
    }

    /**
     * แปลงข้อมูลจากฟอร์มเป็นข้อมูลที่บันทึกได้
     * - equal : payrate_permonth = ค่าที่กรอก, monthly_rates = null
     * - custom: monthly_rates = [1..12 => ยอดต่อเดือน], payrate_permonth = ค่าเฉลี่ยต่อเดือน (ไว้แสดงผล/รองรับโค้ดเดิม)
     */
    private function buildRatePayload(Request $request): array
    {
        $mode = $request->input('rate_mode', AnnualTrashPayratePerMonth::RATE_MODE_EQUAL) === AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM
            ? AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM
            : AnnualTrashPayratePerMonth::RATE_MODE_EQUAL;

        if ($mode === AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM) {
            $input = (array) $request->input('monthly_rates', []);
            $monthlyRates = [];
            for ($month = 1; $month <= 12; $month++) {
                $monthlyRates[$month] = round((float) ($input[$month] ?? 0), 2);
            }

            return [
                'payrate_permonth' => round(array_sum($monthlyRates) / 12, 2),
                'rate_mode'        => AnnualTrashPayratePerMonth::RATE_MODE_CUSTOM,
                'monthly_rates'    => $monthlyRates,
            ];
        }

        return [
            'payrate_permonth' => round((float) $request->get('payrate_permonth', 0), 2),
            'rate_mode'        => AnnualTrashPayratePerMonth::RATE_MODE_EQUAL,
            'monthly_rates'    => null,
        ];
    }

    public function edit($id) 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $payrate = AnnualTrashPayratePerMonth::with(['kp_usergroup', 'budgetyear'])
            ->where('org_id_fk', $orgId)
            ->where('deleted', 0)
            ->findOrFail($id); 

        $usergroups = KpUserGroup::where('status', 'active')->get(); 
        $budgetYears = BudgetYear::where('org_id_fk', $orgId)->where('status', 'active')->orderBy('id', 'desc')->get();

        return view('annual_trash.rates.edit', compact('payrate', 'usergroups', 'budgetYears'));
    } 

    public function update(Request $request, $id) 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        $this->validateRateRequest($request);

        $payrate = AnnualTrashPayratePerMonth::where('org_id_fk', $orgId)->where('deleted', 0)->findOrFail($id); 
        $budgetYearId = $request->input('budgetyear_idfk', $payrate->budgetyear_idfk);
        $budgetYear = BudgetYear::where('org_id_fk', $orgId)->findOrFail($budgetYearId);

        try { 
            $rateData = $this->buildRatePayload($request);

            $payrate->update([ 
                'kp_usergroup_idfk' => $request->get('kp_usergroup_idfk', $payrate->kp_usergroup_idfk),
                'budgetyear_idfk'   => $budgetYear->id,
                'payrate_permonth'  => $rateData['payrate_permonth'],
                'rate_mode'         => $rateData['rate_mode'],
                'monthly_rates'     => $rateData['monthly_rates'],
                'status'            => $request->get('status', $payrate->status),
                'vat'               => $request->get('vat', $payrate->vat),
            ]); 

            return redirect()->route('keptkayas.wbin_payrate_per_months.index')
                ->with('success', 'อัปเดตอัตราค่าบริการสำเร็จแล้ว.'); 
        } catch (\Exception $e) { 
            return redirect()->back()
                ->with('error', 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: ' . $e->getMessage());
        } 
    } 

    public function destroy($id) 
    { 
        $orgId = (int) (function_exists('getAuthOrgId') ? getAuthOrgId() : Auth::user()->org_id_fk);
        try { 
            $payrate = AnnualTrashPayratePerMonth::where('org_id_fk', $orgId)->where('deleted', 0)->findOrFail($id); 
            $payrate->update(['deleted' => 1, 'status' => 'inactive']); 

            return redirect()->route('keptkayas.wbin_payrate_per_months.index')
                ->with('success', 'ลบอัตราค่าบริการสำเร็จแล้ว.'); 
        } catch (\Exception $e) { 
            return redirect()->route('keptkayas.wbin_payrate_per_months.index')
                ->with('error', 'เกิดข้อผิดพลาดในการลบข้อมูล: ' . $e->getMessage());
        } 
    } 
}