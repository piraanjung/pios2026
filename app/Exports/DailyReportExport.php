<?php

namespace App\Exports;

use App\Models\Admin\BudgetYear;
use App\Models\Invoice;
// use Maatwebsite\Excel\Concerns\FromCollection;
use App\Models\InvoiceHistoty;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Admin\Subzone;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Api\FunctionsController;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwInvoiceHistory;
use App\Models\User;
use App\Models\Admin\Zone;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\FromView;


class DailyReportExport implements FromView
{
    /**
     * @return \Illuminate\Support\Collection
     */
    // public function collection()
    // {
    //    // return Invoice::where('inv_period_id_fk', 44)->get();
    // }



    private $request;
    public function __construct($request)
    {
        $this->request = $request;
    }
    public function view(): View
    {

        date_default_timezone_set('Asia/Bangkok');
        $fnCtrl = new FunctionsController();

        $fromdateThTopic = $this->request->get('fromdate');
        $todateThTopic = $this->request->get('todate');
        if (collect($this->request)->isEmpty() || $this->request->get('nav') == 'nav') {
            $current_inv_period = InvoicePeriod::where('status', 'active')->get(['id', 'budgetyear_id']);
            $iniRequest = [
                'zone_id'           => 'all',
                'subzone_id'        => 'all',
                'fromdate'          => date('Y-m-d'),
                'todate'            => date('Y-m-d'),
                'acc_trans_id_fk'   => 'all',
                'cashier_selected'  => 0,
                'cashier_id'        => 'all',
                'inv_period_id'     => 'all',
                'budgetyear_id'     => optional($current_inv_period->first())->budgetyear_id
            ];
            $this->request->merge($iniRequest);

            $fromdateTh = $fnCtrl->engDateToThaiDateFormat(date('Y-m-d'));
            $todateTh = $fnCtrl->engDateToThaiDateFormat(date('Y-m-d'));
            $fromdateThTopic = $fromdateTh;
            $todateThTopic = $todateTh;
        } else {
            //เปลี่ยนวันไทย ไปเป็นวันอังกฤษ
            $fromdate = $fnCtrl->thaiDateToEngDateFormat($this->request->get('fromdate'));
            $todate = $fnCtrl->thaiDateToEngDateFormat($this->request->get('todate'));
            $this->request->merge([
                'fromdate' => $fromdate,
                'todate' => $todate,
            ]);
            $fromdateTh = $this->request->get('fromdate');
            $todateTh = $this->request->get('todate');
        }
        $fnCtrl = new FunctionsController();
        //หาจาก  tw_meter_infos[undertake_zone_id  undertake_subzone_id] -> invoice table
        $inv_period_id      = $this->request->get('inv_period_id', 'all');
        $zone_id            = $this->request->get('zone_id', 'all');
        $subzone_id         = $this->request->get('subzone_id', 'all');
        $fromdate           = $this->request->get('fromdate');
        $todate             = $this->request->get('todate');
        $cashier_id         = $this->request->get('cashier_id', 'all');
        $orgId              = session('active_org_id') ?? Auth::user()->org_id_fk;

        $invoiceColumns = [
            'id',
            'org_id_fk',
            'inv_no',
            'inv_period_id_fk',
            'meter_id_fk',
            'lastmeter',
            'currentmeter',
            'water_used',
            'inv_type',
            'paid',
            'reserve_meter',
            'vat',
            'totalpaid',
            'status',
            'acc_trans_id_fk',
            'updated_at',
        ];

        $relations = [
            'invoice_period:id,inv_p_name,budgetyear_id',
            'invoice_period.budgetyear:id,budgetyear_name',
            'tw_meter_infos' => function ($query) use ($orgId) {
                // คงข้อมูลใบเสร็จย้อนหลังแม้ภายหลังมิเตอร์จะถูก inactive หรือ deleted
                return $query->select('meter_id', 'org_id_fk', 'user_id', 'undertake_zone_id', 'undertake_subzone_id', 'status')
                    ->where('org_id_fk', $orgId);
            },
            'tw_meter_infos.user.user_zone',
            'tw_meter_infos.user.user_subzone',
            'tw_acc_transactions.cashier_info' => function ($query) {
                return $query->select('id', 'prefix', 'firstname', 'lastname');
            }
        ];

        $paidCurrentInfos = TwInvoice::where('org_id_fk', $orgId)
            ->whereBetween("updated_at", [$fromdate . " 00:00:00", $todate . " 23:59:59"])
            ->where('status', 'paid')
            ->with($relations)
            ->get($invoiceColumns)
            ->values();

        $paidHistoryInfos = TwInvoiceHistory::where('org_id_fk', $orgId)
            ->whereBetween("updated_at", [$fromdate . " 00:00:00", $todate . " 23:59:59"])
            ->where('status', 'paid')
            ->with($relations)
            ->get($invoiceColumns)
            ->values();

        $paidInfos = collect($paidCurrentInfos)->merge($paidHistoryInfos);
        $paidInfos = collect($paidInfos)->filter(function ($v) {
            return collect($v->tw_meter_infos)->isNotEmpty();
        });

        if ($cashier_id != 'all') {
            $paidInfos = collect($paidInfos)->filter(function ($v) use ($cashier_id) {
                return optional(optional($v->tw_acc_transactions)->cashier_info)->id == $cashier_id;
            });
        }

        if ($zone_id != "all") {
            $paidInfos = collect($paidInfos)->filter(function ($v) use ($zone_id) {
                return optional($v->tw_meter_infos)->undertake_zone_id == $zone_id;
            });
        }

        if ($subzone_id != "all") {
            $paidInfos = collect($paidInfos)->filter(function ($v) use ($subzone_id) {
                return optional($v->tw_meter_infos)->undertake_subzone_id == $subzone_id;
            });
        }

        if ($inv_period_id != "all") {
            $paidInfos = collect($paidInfos)->filter(function ($v) use ($inv_period_id) {
                return $v->inv_period_id_fk == $inv_period_id;
            });
        }

        $paidInfos = collect($paidInfos)->groupBy('acc_trans_id_fk');

        $zones          = Zone::all();
        $subzones       = $zone_id != 'all' && $subzone_id != 'all' ? Subzone::all() : 'all';
        $budgetyears    = BudgetYear::all();
        $inv_periods    = InvoicePeriod::orderBy('id', 'desc')->get(['id', 'inv_p_name']);
        $receiptions    = User::where('org_id_fk', $orgId)
            ->whereHas('roles', function ($query) {
                $query->whereIn('name', ['Admin', 'Finance Staff']);
            })
            ->get(['id', 'lastname', 'firstname']);
        $cashier = null;
        if ($this->request->get('cashier_selected') != "all" && $this->request->get('cashier_selected')) {
            $cashier = User::where('id', $this->request->get('cashier_selected'))->get(['id', 'firstname', 'lastname']);
        }

        $cashierSelectedList = $cashier_id == "all"
            ? [['firstname' => 'ทั้งหมด', 'lastname' => '']]
            : User::where('id', $cashier_id)->get(['id', 'firstname', 'lastname'])->toArray();
        if (empty($cashierSelectedList)) {
            $cashierSelectedList = [['firstname' => '-', 'lastname' => '']];
        }

        $budgetYearList = BudgetYear::where('id', $this->request->get('budgetyear_id'))->pluck('budgetyear_name');
        $invPeriodList  = $inv_period_id == 'all'
            ? collect(['ทั้งหมด'])
            : InvoicePeriod::where('id', $inv_period_id)->pluck('inv_p_name');
        $zoneList       = $zone_id == 'all'
            ? collect(['ทั้งหมด'])
            : Zone::where('id', $zone_id)->pluck('zone_name');
        $subzoneList    = $subzone_id == 'all'
            ? collect(['ทั้งหมด'])
            : Subzone::where('id', $subzone_id)->pluck('subzone_name');

        $request_selected = [
            'budgeryear' => $budgetYearList->isNotEmpty() ? $budgetYearList : collect(['-']),
            'inv_period' => $invPeriodList->isNotEmpty() ? $invPeriodList : collect(['-']),
            'zone'       => $zoneList->isNotEmpty() ? $zoneList : collect(['-']),
            'subzone'    => $subzoneList->isNotEmpty() ? $subzoneList : collect(['-']),
            'cashier'    => $cashierSelectedList,
        ];


        $activeBudgetYearName = (string) (BudgetYear::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->value('budgetyear_name') ?? ((int) date('Y') + 543));

        return view('reports.export_dailypayment', [
            'zones' => $zones,
            'subzones' => $subzones,
            'paidInfos' => $paidInfos,
            'subzone_id' => $subzone_id,
            'zone_id' => $zone_id,
            'receiptions' => $receiptions,
            'cashier' => $cashier,
            'fromdateTh' => $fromdateTh,
            'fromdateThTopic' => $fromdateThTopic,
            'todateThTopic' => $todateThTopic,
            'request_selected' => $request_selected,
            'activeBudgetYearName' => $activeBudgetYearName,
            'todateTh' => $todateTh,
            'budgetyears' => $budgetyears,
            'inv_periods' => $inv_periods,
        ]);
    }
}
