<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Controller;
use App\Exports\ReportOweUserExport;
use App\Exports\DailyReportExport;
use App\Exports\meterRecordHistoryExport;
use App\Http\Controllers\Api\FunctionsController;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Admin\Subzone;
use App\Models\User;
use App\Models\Admin\Zone;
use App\Models\Admin\BudgetYear;
use App\Models\Admin\Organization;
use App\Models\Tabwater\InvoicePeriod;
use App\Services\DocumentSignatoryService;
use App\Support\OrgPrintHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ReportsController extends Controller
{
    // =================================================================================
    // 1. REPORT OWE (รายงานหนี้ค้างชำระ - หน้าแรก)
    // =================================================================================

    public function owe(Request $request)
    {
        $orgId = Auth::user()->org_id_fk;

        // 1. Prepare Filter Data
        $budgetyears = BudgetYear::with(['invoice_period:id,inv_p_name,budgetyear_id,status'])
            ->get(['id', 'budgetyear_name', 'status']);

        $zones = Zone::where('status', 'active')->get(['id', 'zone_name']);
        $subzones = Subzone::where('status', 'active')->get(['id', 'subzone_name']);

        // 2. Query Data (Simple Default View)
        $invoice_owe_status = TwInvoice::where("status", "owe")
            ->where('org_id_fk', $orgId)
            ->with(['tw_meter_infos.user.user_zone', 'tw_meter_infos.user.user_subzone']) // Eager Load เพิ่มเพื่อลด Query ใน View
            ->get();

        // Default Variables
        $defaultData = [
            'budgetyears' => $budgetyears,
            'budgetyears_selected' => [],
            'inv_periods' => [],
            'selectedInvPeriodID' => [0],
            'zone_selected' => ['all'],
            'subzone_selected' => ['all'],
            'selected_inv_periods' => ['all'],
            'owe_zones' => [],
            'zones' => $zones,
            'subzones' => $subzones,
            'owe_inv_periods' => [],
            'orgInfos' => Organization::getOrgName($orgId)
        ];

        if ($invoice_owe_status->isEmpty()) {
            $documentSignatories = (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'owe_report');
            return view("reports.owe", array_merge($defaultData, [
                'owes' => [],
                'reservemeter_sum' => 0,
                'crudetotal_sum' => 0,
                'documentSignatories' => $documentSignatories,
            ]));
        }

        // Map Data & Calculate
        $owesGrouped = $invoice_owe_status->groupBy('meter_id_fk');

        // *** ต้องมั่นใจว่า function mapOweData มีอยู่จริงใน Controller นี้นะครับ ***
        $owes = $this->mapOweData($owesGrouped);

        $reservemeter_sum = $invoice_owe_status->where('inv_type', 'r')->sum('paid');
        $crudetotal_sum   = $invoice_owe_status->where('inv_type', 'u')->sum('paid');

        // Prepare View Variables (Get Active Year Safely)
        $activeBudgetYear = $budgetyears->where('status', 'active')->first();
        $budgetyears_selected = $activeBudgetYear ? [$activeBudgetYear->id] : [];

        $inv_periods = InvoicePeriod::whereIn('budgetyear_id', $budgetyears_selected)->get(['id', 'inv_p_name']);

        $owe_inv_periods = $invoice_owe_status->groupBy('inv_period_id_fk')->map(function ($group, $key) {
            return InvoicePeriod::select('id', 'inv_p_name')->find($key);
        })->sortByDesc('id');
        $documentSignatories = (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'owe_report');
        return view("reports.owe", array_merge($defaultData, compact(
            'owes',
            'budgetyears_selected',
            'inv_periods',
            'reservemeter_sum',
            'crudetotal_sum',
            'owe_inv_periods',
            'documentSignatories'
        )));
    }

    // =================================================================================
    // 1.1 REPORT OWE SEARCH (ค้นหาหนี้ค้าง - จุดแก้ Performance หลัก)
    // =================================================================================

    public function owe_search(Request $request)
    {
        $orgId = Auth::user()->org_id_fk;

        // Get Filters
        $budget_ids  = $this->getFilterArray($request->get('budgetyear'));
        $subzone_ids = $this->getFilterArray($request->get('subzone'));
        $zone_ids    = $this->getFilterArray($request->get('zone'));
        $inv_p_ids   = $this->getFilterArray($request->get('inv_period'));

        // Query Builder
        $query = TwInvoice::query()
            ->where('org_id_fk', $orgId) // [SECURITY] Filter Org
            ->whereIn("status", ["owe", 'tw_invoices'])
            ->with(['usermeterinfos:meter_id,user_id,undertake_zone_id,undertake_subzone_id']);

        // [PERFORMANCE] Filter Invoice Period / Budget Year ใน SQL
        if (!empty($inv_p_ids)) {
            $query->whereIn("inv_period_id_fk", $inv_p_ids);
        } elseif (!empty($budget_ids)) {
            $query->whereHas('period', function ($q) use ($budget_ids) {
                $q->whereIn('budgetyear_id', $budget_ids);
            });
        }

        // [PERFORMANCE] Filter Zone/Subzone ผ่าน Relation ใน SQL (แทนการ Filter PHP)
        if (!empty($zone_ids)) {
            $query->whereHas('usermeterinfos', function ($q) use ($zone_ids) {
                $q->whereIn('undertake_zone_id', $zone_ids);
            });
        }
        if (!empty($subzone_ids)) {
            $query->whereHas('usermeterinfos', function ($q) use ($subzone_ids) {
                $q->whereIn('undertake_subzone_id', $subzone_ids);
            });
        }

        // Execute Query
        $rawInvoices = $query->get();

        // Group & Map
        $grouped = $rawInvoices->groupBy('meter_id_fk');
        $owes = $this->mapOweData($grouped, true);

        // Sum
        $reservemeter_sum = $rawInvoices->sum('reserve_meter');
        $crudetotal_sum   = $rawInvoices->sum('paid');

        // Dropdowns & View Data
        $zones       = Zone::where('status', 'active')->get(['id', 'zone_name']);
        $subzones    = Subzone::where('status', 'active')->get(['id', 'subzone_name']);
        $budgetyears = BudgetYear::get(['id', 'budgetyear_name', 'status']);

        $periodQuery = InvoicePeriod::query();
        if (!empty($budget_ids)) {
            $periodQuery->whereIn('budgetyear_id', $budget_ids);
        }
        $inv_periods = $periodQuery->get(['id', 'inv_p_name']);

        $selected_inv_periods = InvoicePeriod::whereIn('id', $inv_p_ids)->get();
        if ($selected_inv_periods->isEmpty()) $selected_inv_periods = ['all'];

        $owe_inv_periods = $rawInvoices->groupBy('inv_period_id_fk')
            ->map(fn($g, $k) => InvoicePeriod::select('id', 'inv_p_name')->find($k))
            ->sortByDesc('id');

        // Excel Export
        if ($request->has('excelBtn')) {
            return Excel::download(new ReportOweUserExport([
                'owes' => $owes,
                'budgetyears_selected' => $budget_ids,
                'selected_inv_periods' => $selected_inv_periods,
                'reservemeter_sum' => $reservemeter_sum,
                'crudetotal_sum' => $crudetotal_sum,
                'owe_zones' => $zone_ids,
                'owe_inv_periods' => $owe_inv_periods,
                'zone_selected' => $zone_ids,
            ], $request->get('excelBtn') != 'overview'), 'รายงานการผู้ค้างชำระค่าน้ำประปา.xlsx');
        }

        return view("reports.owe", [
            'owes' => $owes,
            'budgetyears' => $budgetyears,
            'budgetyears_selected' => $budget_ids ?: [],
            'zone_selected' => $zone_ids ?: ['all'],
            'subzone_selected' => $subzone_ids ?: ['all'],
            'selectedInvPeriodID' => collect($selected_inv_periods)->pluck('id'),
            'inv_periods' => $inv_periods,
            'selected_inv_periods' => $selected_inv_periods,
            'reservemeter_sum' => $reservemeter_sum,
            'crudetotal_sum' => $crudetotal_sum,
            'owe_zones' => $request->get('zone') != 'all' ? $request->get('zone') : 'ทุกหมู่',
            'zones' => $zones,
            'subzones' => $subzones,
            'owe_inv_periods' => $owe_inv_periods,
            'orgInfos' => Organization::getOrgName($orgId),
            'documentSignatories' => (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'owe_report'),
        ]);
    }

    // Helper: Map Owe Data
    private function mapOweData($groupedCollection, $isSearch = false)
    {
        return $groupedCollection->map(function ($items) use ($isSearch) {
            $first = $items->first();
            return [
                'meter_id_fk'   => $first->meter_id_fk,
                'user_id'       => $first->user_id,
                'paid'          => $items->sum('paid'),
                'printed_time'  => $isSearch ? ($first->printed_time ?? 0) : TwCutmeter::where('meter_id_fk', $first->meter_id_fk)->where('status', '<>', 'deleted')->where('warning_print', 1)->count(),
                'vat'           => number_format($items->sum('vat'), 2),
                'totalpaid'     => number_format($items->sum('totalpaid'), 2),
                'reserve_meter' => number_format($items->sum('reserve_meter'), 2),
                'owe_count'     => $items->count(),
                'status'        => $first->status,
                'owe_infos'     => $items,
                'inv_period_id_fk' => $first->inv_period_id_fk,
            ];
        });
    }

    private function getFilterArray($input)
    {
        if (empty($input) || in_array('all', (array)$input)) {
            return [];
        }
        return (array)$input;
    }

    // =================================================================================
    // 2. REPORT DAILY PAYMENT (รายงานรับชำระ - แก้ Connection Leak & N+1)
    // =================================================================================

    public function dailypayment(Request $request)
    {        
        // [FIX] เอา ManagesTenantConnection ออก
        $orgId = Auth::user()->org_id_fk;

        if ($request->has('excel')) {
            return $this->export($request);
        }

        $fnCtrl = new FunctionsController();

        // Defaults
        if ($request->has('nav') || $request->get('nav') == 'nav' || !$request->filled('fromdate') || !$request->filled('todate')) {
            $activePeriod = InvoicePeriod::where('status', 'active')->first(['id', 'budgetyear_id']);
            $request->merge([
                'zone_id' => 'all',
                'subzone_id' => 'all',
                'acc_trans_id_fk' => 'all',
                'cashier_selected' => 0,
                'cashier_id' => 'all',
                'inv_period_id' => 'all',
                'budgetyear_id' => $activePeriod->budgetyear_id ?? null,
                'fromdate' => date('Y-m-d'),
                'todate' => date('Y-m-d')
            ]);
            $fromdateTh = $fnCtrl->engDateToThaiDateFormat(date('Y-m-d'));
            $todateTh   = $fnCtrl->engDateToThaiDateFormat(date('Y-m-d'));
        } else {

            $fromdateTh = $request->get('fromdate');
            $todateTh   = $request->get('todate');
            $request->merge([
                'fromdate' => $fnCtrl->thaiDateToEngDateFormat($request->get('fromdate')),
                'todate'   => $fnCtrl->thaiDateToEngDateFormat($request->get('todate')),
            ]);
        }

        // Fetch Data (Refactored)
        // return $request->zone_id;
        $paidInfos = $this->getDailyPaymentData($request, $orgId);

        if ($request->has('cover')) {
            return $this->dailypaymentCover($request, $paidInfos, $orgId, $fromdateTh, $todateTh);
        }

        // Prepare View
        $zones       = Zone::all();
        $subzones    = ($request->zone_id != 'all') ? Subzone::all() : 'all';
        $budgetyears = BudgetYear::all();
        $inv_periods = InvoicePeriod::where('budgetyear_id', $request->budgetyear_id)->orderByDesc('id')->get(['id', 'inv_p_name']);

        // [Security] ดึงเฉพาะ User ใน Org เดียวกัน
        $receiptions = User::where('org_id_fk', $orgId)
            ->whereHas('roles', function ($query) {
                // เลือกเอาว่าจะเช็คจาก ID หรือ ชื่อ (แนะนำชื่อจะอ่านรู้เรื่องกว่า)

                // กรณีเช็คจากชื่อ Role
                $query->whereIn('name', ['Admin', 'Finance Staff']);

                // หรือ กรณีเช็คจาก ID (ถ้าคุณมั่นใจว่า 1=Admin, 2=Finance)
                // $query->whereIn('id', [1, 2]);
            })
            ->get(['id', 'lastname', 'firstname']);
        $cashierName = 'ทั้งหมด';
        if ($request->cashier_id != 'all') {
            $c = User::find($request->cashier_id);
            $cashierName = $c ? $c->firstname . ' ' . $c->lastname : '-';
        }

        $request_selected = [
            'budgeryear' => BudgetYear::where('id', $request->budgetyear_id)->pluck('budgetyear_name'),
            'inv_period' => $request->inv_period_id == 'all' ? ['ทั้งหมด'] : InvoicePeriod::where('id', $request->inv_period_id)->pluck('inv_p_name'),
            'zone'       => $request->zone_id == 'all' ? ['ทั้งหมด'] : Zone::where('id', $request->zone_id)->pluck('zone_name'),
            'subzone'    => $request->subzone_id == 'all' ? ['ทั้งหมด'] : Subzone::where('id', $request->subzone_id)->pluck('subzone_name'),
            'cashier'    => [['id' => $request->cashier_id, 'firstname' => $cashierName, 'lastname' => '']]
        ];

        return view('reports.dailypayment', compact(
            'zones',
            'subzones',
            'paidInfos',
            'receiptions',
            'fromdateTh',
            'todateTh',
            'budgetyears',
            'inv_periods',
            'request_selected'
        ) + [
            'subzone_id' => $request->subzone_id,
            'zone_id'    => $request->zone_id,
            'todate'     => date('d/m/Y', strtotime($request->todate)),
            'fromdate'   => date('d/m/Y', strtotime($request->fromdate)),
            'inv_period_id' => $request->inv_period_id,
            'cashier' => null,
            'orgInfos' => Organization::getOrgName($orgId),
            'documentSignatories' => (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'dailypayment_report', [
                'requester' => ($cashierName !== 'ทั้งหมด' && $cashierName !== '-')
                    ? ['name' => $cashierName, 'position' => '', 'date_text' => $todayThai ?? null]
                    : null,
            ]),
        ]);
    }

   private function getDailyPaymentData($request, $orgId) { 
    // ตรวจสอบว่ามีค่าจาก Request มาไหม ถ้าไม่มีให้ใช้วันปัจจุบัน (Today) แทน
    $fromDate = ($request->filled('fromdate') ? $request->fromdate : date('Y-m-d')) . " 00:00:00";
    $toDate = ($request->filled('todate') ? $request->todate : date('Y-m-d')) . " 23:59:59";

    $query = TwMeterInfos::query() 
        ->whereHas('user', function ($q) use ($orgId) { 
            $q->where('org_id_fk', $orgId); 
        });

    // กรองเงื่อนไข Zone และ Subzone
    if ($request->has('zone_id') && $request->zone_id != 'all') {
        $query->where('undertake_zone_id', $request->zone_id);
    }
    

    if ($request->has('subzone_id') && $request->subzone_id != 'all') {
        $query->where('undertake_subzone_id', $request->subzone_id);
    }

    // กรองเฉพาะมิเตอร์ที่มีการชำระเงินในช่วงวันที่ผู้ใช้เลือก (หรือวันปัจจุบันถ้าไม่ได้เลือก)
    $query->whereHas('tw_invoices', function ($q) use ($fromDate, $toDate, $request) { 
        $q->whereBetween("updated_at", [$fromDate, $toDate]) 
          ->where('status', 'paid'); 

        if ($request->inv_period_id != 'all') { 
            $q->where('inv_period_id_fk', $request->inv_period_id); 
        } 

        if ($request->cashier_id != 'all') { 
            $q->whereHas('tw_acc_transactions', function ($transQ) use ($request) { 
                $transQ->where('cashier', $request->cashier_id); 
            }); 
        } 
    });

    // โหลดความสัมพันธ์ Eager Loading ตามช่วงเวลาเดียวกัน
    $query->with([ 
        'user:id,prefix,firstname,lastname,address',
        'undertake_zone:id,zone_name',
        'tw_invoices' => function ($q) use ($fromDate, $toDate, $request) { 
            $q->select( 
                'id', 'inv_no', 'org_id_fk', 'meter_id_fk', 'acc_trans_id_fk', 'updated_at', 
                'inv_period_id_fk', 'lastmeter', 'currentmeter', 'water_used', 
                'paid', 'vat', 'reserve_meter', 'totalpaid', 'status' 
            ) 
            ->whereBetween("updated_at", [$fromDate, $toDate]) 
            ->where('status', 'paid'); 

            if ($request->inv_period_id != 'all') { 
                $q->where('inv_period_id_fk', $request->inv_period_id); 
            } 

            if ($request->cashier_id != 'all') { 
                $q->whereHas('tw_acc_transactions', function ($transQ) use ($request) { 
                    $transQ->where('cashier', $request->cashier_id); 
                }); 
            } 
        }, 
        'tw_invoices.invoice_period:id,inv_p_name',
        'tw_invoices.tw_acc_transactions:id,cashier', 
        'tw_invoices.tw_acc_transactions.cashier_info:id,firstname,lastname' 
    ]); 

    // ดึงข้อมูลทั้งหมดในขั้นตอนสุดท้าย
    return $query->get([
        'id','meter_id', 'user_id', 'meter_address', 'submeter_name', 
        'undertake_zone_id', 'status', 'updated_at'
    ]); 
}

    // ใบนำส่งเงินปะหน้ารายงานรับชำระค่าน้ำประจำวัน
    private function dailypaymentCover($request, $paidInfos, $orgId, $fromdateTh, $todateTh)
    {
        $invoices = $paidInfos->flatMap(fn($meter) => $meter->tw_invoices);
        $invPeriodNames = InvoicePeriod::whereIn('id', $invoices->pluck('inv_period_id_fk')->unique())
            ->pluck('inv_p_name', 'id');

        $rows = $invoices->groupBy('inv_period_id_fk')->map(fn($group, $periodId) => [
            'period'        => $invPeriodNames[$periodId] ?? '-',
            'bill_count'    => $group->count(),
            'water_used'    => (float) $group->sum('water_used'),
            'paid'          => (float) $group->sum('paid'),
            'reserve_meter' => (float) $group->sum('reserve_meter'),
            'vat'           => (float) $group->sum('vat'),
            'totalpaid'     => (float) $group->sum('totalpaid'),
        ])->sortKeys()->values();

        $totals = [
            'bill_count'    => $rows->sum('bill_count'),
            'meter_count'   => $paidInfos->count(),
            'water_used'    => $rows->sum('water_used'),
            'paid'          => $rows->sum('paid'),
            'reserve_meter' => $rows->sum('reserve_meter'),
            'vat'           => $rows->sum('vat'),
            'totalpaid'     => $rows->sum('totalpaid'),
        ];

        $cashierName = 'ทั้งหมด';
        if ($request->cashier_id != 'all') {
            $c = User::find($request->cashier_id);
            $cashierName = $c ? trim($c->prefix . $c->firstname . ' ' . $c->lastname) : '-';
        }

        $orgCtx = OrgPrintHelper::resolve((int) $orgId ?: null);
        $org = $orgCtx['org'];
        $submitterSig = $orgCtx['signatories']['tw_head'] ?? ['name' => '', 'position' => 'ผู้นำส่ง'];
        $auditorSig = $orgCtx['signatories']['fin_head'] ?? ['name' => '', 'position' => 'ผู้ตรวจสอบ'];
        $currentUserName = Auth::user() ? trim((Auth::user()->prefix ?? '') . (Auth::user()->firstname ?? '') . ' ' . (Auth::user()->lastname ?? '')) : '';
        $coverSignatories = [
            'submitter_name' => !empty($submitterSig['name']) ? $submitterSig['name'] : $currentUserName,
            'submitter_position' => !empty($submitterSig['position']) ? $submitterSig['position'] : 'ผู้นำส่ง',
            'auditor_name' => $auditorSig['name'] ?? '',
            'auditor_position' => !empty($auditorSig['position']) ? $auditorSig['position'] : 'ผู้ตรวจสอบ',
            'receiver_name' => ($cashierName !== 'ทั้งหมด' && $cashierName !== '-') ? $cashierName : $currentUserName,
            'receiver_position' => 'ผู้รับเงิน',
        ];
        $docSigService = new DocumentSignatoryService();
        $cashierUserObj = ($request->cashier_id != 'all') ? User::find($request->cashier_id) : Auth::user();
        $documentSignatories = $docSigService->resolveDocumentSignatories((int) $orgId, 'dailypayment_cover', [
            'requester' => [
                'name' => $coverSignatories['receiver_name'],
                'position' => '',
                'signature_img' => $cashierUserObj?->signature_img ?? null,
            ],
            'fallback_slots' => [
                [
                    'type' => 'fallback',
                    'label' => 'ผู้นำส่ง',
                    'name' => $coverSignatories['submitter_name'],
                    'position' => $coverSignatories['submitter_position'],
                    'signature_url' => null,
                    'status' => null,
                    'date_text' => null,
                ],
                [
                    'type' => 'fallback',
                    'label' => 'ผู้ตรวจสอบ',
                    'name' => $coverSignatories['auditor_name'],
                    'position' => $coverSignatories['auditor_position'],
                    'signature_url' => null,
                    'status' => null,
                    'date_text' => null,
                ],
                [
                    'type' => 'fallback',
                    'label' => 'ผู้รับเงิน',
                    'name' => $coverSignatories['receiver_name'],
                    'position' => $coverSignatories['receiver_position'],
                    'signature_url' => null,
                    'status' => null,
                    'date_text' => null,
                ],
            ],
        ]);
        $filters = [
            'budgetyear' => BudgetYear::where('id', $request->budgetyear_id)->value('budgetyear_name') ?? '-',
            'inv_period' => $request->inv_period_id == 'all' ? 'ทั้งหมด' : ($invPeriodNames->first() ?? '-'),
            'zone'       => $request->zone_id == 'all' ? 'ทั้งหมด' : (Zone::where('id', $request->zone_id)->value('zone_name') ?? '-'),
            'subzone'    => $request->subzone_id == 'all' ? 'ทั้งหมด' : (Subzone::where('id', $request->subzone_id)->value('subzone_name') ?? '-'),
        ];
        $amountText = $this->bahtText($totals['totalpaid']);
        $todayThai = date('j') . ' ' . FunctionsController::fullThaiMonth(date('m')) . ' ' . ((int) date('Y') + 543);

        $sortedByInvNo = $invoices
            ->filter(fn($inv) => !empty($inv->inv_no ?: $inv->id))
            ->sortBy(fn($inv) => (string) $inv->full_inv_no)
            ->values();

        if ($sortedByInvNo->isNotEmpty()) {
            $minReceiptNo = $sortedByInvNo->first()->full_inv_no;
            $maxReceiptNo = $sortedByInvNo->last()->full_inv_no;
            $defaultNote  = "เลขที่ใบเสร็จที่พิมพ์ตั้งแต่ {$minReceiptNo} ถึง {$maxReceiptNo} รวมจำนวน " . number_format($totals['bill_count']) . " ฉบับ";
        } else {
            $defaultNote = '';
        }

        return view('reports.dailypayment_cover', compact(
            'rows', 'totals', 'cashierName', 'org', 'orgCtx', 'coverSignatories', 'documentSignatories', 'filters', 'fromdateTh', 'todateTh', 'amountText', 'todayThai', 'defaultNote'
        ));
    }

    private function bahtText($amount)
    {
        $digits = ['ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $places = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];

        $readInteger = function (string $num) use ($digits, $places, &$readInteger) {
            if (strlen($num) > 6) {
                $high = substr($num, 0, -6);
                $low = substr($num, -6);
                return $readInteger($high) . 'ล้าน' . (ltrim($low, '0') === '' ? '' : $readInteger($low));
            }
            $text = '';
            $len = strlen($num);
            for ($i = 0; $i < $len; $i++) {
                $d = (int) $num[$i];
                $pos = $len - $i - 1;
                if ($d === 0) {
                    continue;
                }
                if ($pos === 0 && $d === 1 && $len > 1) {
                    $text .= 'เอ็ด';
                } elseif ($pos === 1 && $d === 2) {
                    $text .= 'ยี่สิบ';
                } elseif ($pos === 1 && $d === 1) {
                    $text .= 'สิบ';
                } else {
                    $text .= $digits[$d] . $places[$pos];
                }
            }
            return $text;
        };

        [$baht, $satang] = explode('.', number_format(round((float) $amount, 2), 2, '.', ''));
        $text = (int) $baht === 0 ? 'ศูนย์บาท' : $readInteger(ltrim($baht, '0')) . 'บาท';
        return $text . ((int) $satang === 0 ? 'ถ้วน' : $readInteger(ltrim($satang, '0')) . 'สตางค์');
    }

    public function export(Request $request)
    {
        $dateStr = str_replace("/", "-", $request->get('fromdate')) . ' ถึง ' . str_replace("/", "-", $request->get('todate'));
        return Excel::download(new DailyReportExport($request), "รายงานการรับชำระค่าน้ำประจำวันที่ {$dateStr}.xlsx");
    }

    // =================================================================================
    // 3. REPORT METER HISTORY
    // =================================================================================

    public function meter_record_history(Request $request)
    {
        // 1. Timezone ควรตั้งใน config/app.php แต่ถ้าจำเป็นจริงๆ ให้ใช้ Carbon จะดีกว่า
        // date_default_timezone_set('Asia/Bangkok');

        $orgId = Auth::user()->org_id_fk;

        // 2. Default Values (ใช้ when หรือ check ดีกว่าการ query ใน default parameter)
        $activeBudgetIds = BudgetYear::where('status', 'active')->pluck('id')->toArray();
        $budget_ids = $request->get('budgetyear', $activeBudgetIds);

        // ตรวจสอบว่าเป็น array หรือไม่ ป้องกัน error
        if (!is_array($budget_ids)) $budget_ids = [$budget_ids];

        $zone_ids = $request->get('zone', ['all']);
        if (!is_array($zone_ids)) $zone_ids = [$zone_ids];
        if (empty($zone_ids)) $zone_ids = ['all'];

        // Master Data
        $zones = Zone::all();
        $budgetyears = BudgetYear::select('id', 'budgetyear_name', 'status')->get();
        $inv_periods = InvoicePeriod::whereIn('budgetyear_id', $budget_ids)
            ->orderBy('id', 'asc')
            ->get();

        // 3. Main Query
        $query = TwMeterInfos::query()
            ->whereHas('user', function ($q) use ($orgId) {
                $q->where('users.org_id_fk', $orgId);
            })
            // แก้ไข N+1: Load user_zone และ user_subzone มาด้วยเลย
            ->with([
                'tw_invoices' => fn($q) => $this->historySubQuery($q, $budget_ids, 'tw_invoice'),
                'tw_invoice_history' => fn($q) => $this->historySubQuery($q, $budget_ids, 'tw_invoice_history'),
                'undertake_zone:id,zone_name',
                'undertake_subzone:id,subzone_name',
                'user' => function ($q) {
                    $q->select('id', 'prefix', 'firstname', 'lastname', 'zone_id', 'subzone_id', 'address')
                        ->with(['user_zone:id,zone_name', 'user_subzone:id,subzone_name']);
                }
            ]);

        if (!in_array("all", $zone_ids)) {
            $query->whereIn('undertake_zone_id', $zone_ids);
        }

        // Load เฉพาะ Active
        $results = $query->where('status', '<>', 'deleted')->get();

        // 4. Transform Data
        // การใช้ map จะ clean กว่า foreach และไม่กระทบ object เดิมโดยตรง
        $usermeterinfos = $results->map(function ($meter) use ($inv_periods) {
            $allInvoices = collect($meter->tw_invoices)->merge($meter->tw_invoice_history);
            $mappedPeriods = [];
            $hasCurrentReading = false;

            foreach ($inv_periods as $period) {
                $match = $allInvoices->firstWhere('inv_period_id_fk', $period->id);
                $current = $match->currentmeter ?? 0;
                $hasCurrentReading = $hasCurrentReading || $current > 0;

                $mappedPeriods[] = [
                    'id' => $period->id,
                    'inv_p_name' => $period->inv_p_name,
                    'lastmeter' => $match->lastmeter ?? 0,
                    'currentmeter' => $current,
                    'water_used' => $match->water_used ?? 0
                ];
            }

            // Attach ข้อมูลเพิ่มเข้าไปใน Object ชั่วคราว (หรือจะสร้าง Array ใหม่ก็ได้)
            $meter->infos = $mappedPeriods;
            $meter->bringForward = $mappedPeriods[0]['lastmeter'] ?? 0; // ยอดยกมา
            $meter->hasCurrentReading = $hasCurrentReading;

            return $meter;
        })->filter(function ($meter) {
            // Filter ตรงนี้
            return $meter->hasCurrentReading && $meter->user;
        });

        // 5. Export Logic
        if ($request->get('submitBtn') == 'export_excel') {
            return Excel::download(new meterRecordHistoryExport([
                'usermeterinfos' => $usermeterinfos,
                'inv_period_list' => $inv_periods,
                // ... parameters อื่นๆ
            ]), 'รายงานสมุดจดเลขอ่านมาตรวัดน้ำ(ป.31).xlsx');
        }

        return view('reports.meter_record_history', [
            'usermeterinfos' => $usermeterinfos,
            'inv_period_list' => $inv_periods,
            'zones' => $zones,
            'budgetyears' => $budgetyears,
            'budgetyear_selected_array' => $budget_ids,
            'zone_id_array' => $zone_ids,
            'documentSignatories' => (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'meter_record_history'),
        ]);
    }

    private function historySubQuery($q, $budget_ids, $table)
    {
        // 1. [Fix Ambiguous] ระบุชื่อตารางนำหน้า org_id_fk
        // เพื่อไม่ให้ชนกับ org_id_fk ของตาราง users หรือ meter_infos
        $q->where($table . '.org_id_fk', Auth::user()->org_id_fk);

        // 2. [Restore Logic] กรองเฉพาะ Invoice ที่อยู่ในปีงบประมาณที่เลือก
        // โดยการเช็คว่า inv_period_id_fk (รหัสงวด) ต้องอยู่ในลิสต์ของปีงบประมาณนั้นๆ
        if (!empty($budget_ids)) {
            $q->whereIn('inv_period_id_fk', function ($sq) use ($budget_ids) {
                $sq->select('id')
                    ->from('invoice_period') // ชื่อตารางงวดเดือน
                    ->whereIn('budgetyear_id', $budget_ids);
            });
        }

        // (Optional) เลือกเฉพาะฟิลด์ที่จำเป็นเพื่อความเร็ว
        // $q->select($table.'.*');

        return $q;
    }

    // =================================================================================
    // 4. REPORT WATER USED
    // =================================================================================

    public function water_used(Request $request, $from = "")
    {
        $orgId = Auth::user()->org_id_fk;

        // 1. จัดการ Default Parameters ให้กระชับและปลอดภัยขึ้น
        if (!$request->filled('budgetyear_id')) {
            // ใช้ value() หรือ active() scope ถ้ามี
            $activeId = BudgetYear::where('status', 'active')->value('id');

            // ถ้าไม่มีปีงบประมาณ Active เลย ให้หยุดทำงานหรือ Handle error
            if (!$activeId && $from != 'dashboard') {
                return redirect()->back()->with('error', 'ไม่พบปีงบประมาณที่เปิดใช้งาน');
            }

            $request->merge([
                'budgetyear_id' => $activeId,
                'zone_id' => $request->get('zone_id', 'all'), // ใช้ค่าเดิมถ้ามี หรือ default 'all'
                'subzone_id' => $request->get('subzone_id', 'all')
            ]);
        }

        // 2. Load BudgetYear
        $selected_budgetYear = BudgetYear::with('invoice_period:budgetyear_id,id')
            ->find($request->budgetyear_id);

        // Handle กรณีไม่เจอข้อมูล
        if (!$selected_budgetYear) {
            return $from == 'dashboard'
                ? []
                : view('reports.water_used', ['data' => [], 'waterUsedDataTables' => []]);
        }

        $invPeriodIds = $selected_budgetYear->invoice_period->pluck('id')->toArray(); // แปลงเป็น Array ให้ชัวร์

        // 3. Query ข้อมูล (Database Logic)
        // หมายเหตุ: ถ้าข้อมูลเยอะ แนะนำให้ทำ Union ใน SQL แทนการ Merge Collection
        $invData = $this->buildWaterUsedQuery('tw_invoice', $invPeriodIds, $request, $orgId)->get();
        $histData = $this->buildWaterUsedQuery('tw_invoice_history', $invPeriodIds, $request, $orgId)->get();

        // รวมข้อมูลและเรียงลำดับ
        $waterUsed = $invData->merge($histData)->sortBy('undertake_zone_id');

        // 4. Process Data (Business Logic)
        $data = $this->processWaterUsedData($waterUsed, $request->budgetyear_id);

        // 5. Response
        if ($from == 'dashboard') {
            return $data['chart'];
        }

        // Load list ปีงบประมาณมาแสดงใน Dropdown (เฉพาะที่ไม่ถูกลบ)
        $budgetyears = BudgetYear::where('status', '<>', 'deleted')
            ->orderBy('id', 'desc') // เรียงปีล่าสุดขึ้นก่อน
            ->select('id', 'budgetyear_name')
            ->get();

        $zones = Zone::where('status', 'active')
            ->orderBy('id')
            ->get(['id', 'zone_name']);

        return view('reports.water_used', [
            'data' => $data['chart'],
            'waterUsedDataTables' => $data['table'],
            'zone_and_subzone_selected_text' => $this->getZoneText($request),
            'selected_budgetYear' => $selected_budgetYear,
            'budgetyears' => $budgetyears,
            'zones' => $zones,
            'documentSignatories' => (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'water_used_report'),
        ]);
    }

    // Helper: Build SQL for Water Used (DB facade doesn't use Trait, so we need explicit check)
    private function buildWaterUsedQuery($table, $periodIds, $request, $orgId)
    {
        $query = DB::table('tw_meter_infos as umf')
            ->join("$table as inv", 'inv.meter_id_fk', '=', 'umf.meter_id')
            ->join('invoice_period as ivp', 'ivp.id', '=', 'inv.inv_period_id_fk')
            ->join('budget_year as bgy', 'bgy.id', '=', 'ivp.budgetyear_id')
            ->join('zones as z', 'z.id', '=', 'umf.undertake_zone_id')
            ->join('users as u', 'u.id', '=', 'umf.user_id')
            ->select(
                'inv.inv_period_id_fk',
                'ivp.inv_p_name',
                'umf.undertake_zone_id',
                'inv.water_used',
                'z.zone_name',
                'z.id as zone_id',
                'bgy.id as budgetyear_id',
                'u.org_id_fk'
            )
            ->whereIn('inv.inv_period_id_fk', $periodIds)
            ->where('u.org_id_fk', $orgId); // [Security] Explicit Org Check

        if ($request->zone_id != 'all') {
            if ($request->subzone_id != 'all') {
                $query->where('umf.undertake_subzone_id', $request->subzone_id);
            } else {
                $query->where('umf.undertake_zone_id', $request->zone_id);
            }
        }

        return $query;
    }

    private function processWaterUsedData($collection, $budgetYearId)
    {
        $grouped = $collection->groupBy('undertake_zone_id');
        $labels = [];
        $values = [];
        $tables = [];

        $allPeriodNames = InvoicePeriod::where('budgetyear_id', $budgetYearId)->pluck('inv_p_name');

        foreach ($grouped as $zoneId => $zoneData) {
            $first = $zoneData->first();
            $labels[] = $first->zone_name;
            $values[] = $zoneData->sum('water_used');

            $classified = [];
            foreach ($allPeriodNames as $index => $pName) {
                $realData = $zoneData->filter(fn($d) => $d->inv_p_name == $pName);
                $classified[] = [
                    'id' => $realData->first()->inv_period_id_fk ?? ($index + 1),
                    'inv_p_name' => $pName,
                    'water_used' => $realData->sum('water_used')
                ];
            }

            $tables[] = [
                'zone_id' => $zoneId,
                'zone_name' => $first->zone_name,
                'water_used' => $zoneData->sum('water_used'),
                'classify_by_inv_period' => collect($classified)
            ];
        }

        return ['chart' => ['labels' => $labels, 'data' => $values], 'table' => $tables];
    }

    private function getZoneText($request)
    {
        $text = 'ทั้งหมด';
        if ($request->zone_id != 'all') {
            $z = Zone::find($request->zone_id);
            $text .= ' ' . ($z->zone_name ?? '');
            if ($request->subzone_id != 'all') {
                $s = Subzone::find($request->subzone_id);
                $text .= ' เส้นทางจัดเก็บ ' . ($s->subzone_name ?? '');
            }
        }
        return $text;
    }

   public function ledger(Request $request)
{
    // 1. ดึงรายการปีงบประมาณทั้งหมด
    $budgetyear_list = BudgetYear::all();

    // ดึง Master Data สำหรับ Dropdown ผู้ใช้น้ำ โดยดึงจาก TwMeterInfos และดึงความสัมพันธ์ user มาด้วย
    $users_list = TwMeterInfos::with('user')
        ->select('id', 'user_id', 'meter_id') // ดึง id ของ TwMeterInfos และ user_id
        ->orderBy('id')
        ->get();
        
    $zone_list = Zone::all();
    
    // หากมีการเลือก zone_id ให้ดึง subzone เฉพาะ zone นั้น ถ้าไม่เลือกดึงทั้งหมด
    $selected_zone_id = $request->input('zone_id');
    if ($selected_zone_id && $selected_zone_id !== 'all') {
        $subzone_list = Subzone::where('zone_id', $selected_zone_id)->get();
    } else {
        $subzone_list = Subzone::all();
    }

    // 2. ตรวจสอบปีงบประมาณที่เลือก (ถ้าไม่ได้เลือก ให้ใช้ปีงบประมาณที่ status = 'active')
    $selected_year_id = $request->input('budgetyear_id');

    if ($selected_year_id && $selected_year_id !== 'all') {
        $budgetyear_selected = BudgetYear::with('invoice_period')->where('id', $selected_year_id)->get();
    } else {
        $budgetyear_selected = BudgetYear::with('invoice_period')->where('status', 'active')->get();

        if ($budgetyear_selected->isEmpty()) {
            $budgetyear_selected = BudgetYear::with('invoice_period')->latest()->take(1)->get();
        }
    }

    // 3. ตรวจสอบรอบบิล (Invoice Period)
    $selected_period_id = $request->input('inv_period_id');

    if ($selected_period_id && $selected_period_id !== 'all') {
        // กรณีเลือกเฉพาะรอบบิลใดรอบบิลหนึ่ง
        $current_inv_period = InvoicePeriod::where('id', $selected_period_id)->get();
    } else {
        // กรณีเลือก "ทั้งหมด" (all) หรือเข้ามาครั้งแรก (ยังไม่มี request)
        $activeYear = $budgetyear_selected->firstWhere('status', 'active');

        if (!$activeYear) {
            $activeYear = $budgetyear_selected->first();
        }

        // ดึงรอบบิลทั้งหมดของปีงบประมาณ active มาแสดง
        $current_inv_period = ($activeYear && $activeYear->invoice_period) 
            ? $activeYear->invoice_period 
            : collect([]);
    }

    // 4. ดึงข้อมูล Ledgers จาก TwMeterInfos (ตารางหลัก)
    $status = $request->input('status', 'all');
    $meter_info_id = $request->input('user_id'); // ค่า user_id ที่ส่งมาจาก View คือ id ของ TwMeterInfos
    $zone_id = $request->input('zone_id');
    $subzone_id = $request->input('subzone_id');

    $query = TwMeterInfos::with([
        'user',
        'tw_invoices' => function ($q) use ($current_inv_period, $selected_period_id) {
            if ($selected_period_id && $selected_period_id !== 'all' && $current_inv_period->isNotEmpty()) {
                $q->where('inv_period_id_fk', $current_inv_period->first()->id);
            } 
            if ($current_inv_period->isNotEmpty()) {
                $q->whereIn('inv_period_id_fk', $current_inv_period->pluck('id'));
            }
            $q->with('tw_acc_transactions');
        }
    ]);

    // --- กรองข้อมูลตาม id ของ TwMeterInfos ---

    if ($meter_info_id && $meter_info_id !== 'all') {
        $query->where('id', $meter_info_id);
    }


    // --- กรองข้อมูลตาม โซน (Zone) ---
    if ($zone_id && $zone_id !== 'all') {
        $query->where('undertake_zone_id', $zone_id);
    }

    // --- กรองข้อมูลตาม สายการจ่ายน้ำ (Subzone) ---
    if ($subzone_id && $subzone_id !== 'all') {
        $query->where('undertake_subzone_id', $subzone_id);
    }

    // --- กรองตามสถานะการชำระเงิน ---
    if ($status !== 'all') {
        $query->whereHas('tw_invoices', function ($q) use ($status, $current_inv_period, $selected_period_id) {
            $q->where('status', $status);
            if ($selected_period_id && $selected_period_id !== 'all' && $current_inv_period->isNotEmpty()) {
                $q->where('inv_period_id_fk', $current_inv_period->first()->id);
            } else if ($current_inv_period->isNotEmpty()) {
                $q->whereIn('inv_period_id_fk', $current_inv_period->pluck('id'));
            }
        });
    }

    $raw_ledgers = $query->get();

    // Map Alias Properties ให้ตรงกับ Blade ($infos->invoice และ $infos->invoice_by_user_id)
    $ledgers = $raw_ledgers->map(function ($meter) {
        $invoices = $meter->tw_invoices->map(function ($inv) {
            $inv->acc_transactions = $inv->tw_acc_transactions;
            return $inv;
        });
        $meter->invoice = $invoices;

        $meter->invoice_by_user_id = $invoices->map(function ($inv) {
            return (object)['totalpaid' => $inv->previous_balance];
        });

        return $meter;
    });

    $documentSignatories = (new DocumentSignatoryService())->resolveDocumentSignatories((int) $orgId, 'ledger_report');

    // 5. ส่งค่าไปยัง View ledger.blade.php
    return view('reports.ledger', compact(
        'budgetyear_list',
        'budgetyear_selected',
        'current_inv_period',
        'ledgers',
        'users_list',
        'zone_list',
        'subzone_list',
        'documentSignatories'
    ));
}
}
