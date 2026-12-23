<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\FunctionsController;
use App\Http\Controllers\Tabwater\InvoiceController;
use App\Models\Admin\BudgetYear;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Admin\Subzone;
use App\Models\User;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Admin\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Admin\Organization;
use App\Models\Tabwater\TwAccTransactions;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwInvoiceHistory;
use App\Support\OrgPrintHelper;
use App\Support\ReceiptNumberCounter;

class PaymentController extends Controller
{
    public function index(Request $request)
    {

        // 1. จัดการ Session ของ Subzone (เหมือนเดิม)
        if ($request->session()->has('payment_subzone_selected')) {
            if (collect($request->get('subzone_id_lists'))->isNotEmpty()) {
                $subzone_selected = $request->get('subzone_id_lists');
                $request->session()->forget('payment_subzone_selected');
                $request->session()->put('payment_subzone_selected', collect($subzone_selected)->toJson());
            } else {
                $subzone_selected = json_decode($request->session()->get('payment_subzone_selected'));
            }
        } else {
            $subzone_id_array = collect(Zone::getOrgSubzone('id'))->pluck('id');
            $subzone_selected = $subzone_id_array;
            $request->session()->put('payment_subzone_selected', collect($subzone_selected)->toJson());
        }

        $inv_period_id = $request->get('inv_period_id', 0);

        // 2. Query ข้อมูล (ปรับใหม่ ใช้ tw_invoices และ whereHas)
        $query = TwMeterInfos::query()
            ->whereIn('status', ['active', 'inactive', 'deleted']);

        // กรอง Subzone
        if (collect($subzone_selected)->isNotEmpty()) {
            $query->whereIn('undertake_subzone_id', $subzone_selected);
        }

        // --- จุดเปลี่ยนสำคัญ: ใช้ whereHas เช็คจากตาราง tw_invoice โดยตรง ---
        // (Database จะกรองเฉพาะคนที่มีหนี้มาให้เลย ไม่ต้องทำ Loop Filter เอง)
        $query->whereHas('tw_invoices', function ($q) use ($inv_period_id) {
            $q->whereIn('status', ['owe', 'invoice']); // สถานะที่ค้างชำระ
            if ($inv_period_id != 0) {
                $q->where('inv_period_id_fk', $inv_period_id);
            }
        });

        // Eager Load (ดึงความสัมพันธ์มาเตรียมไว้)
        $invoices = $query->with([
            'user',                // ดึง User เลยป้องกัน N+1
            'undertake_zone',
            'undertake_subzone',
            'tw_invoices' => function ($query) use ($inv_period_id) {
                // เลือกเฉพาะบิลที่ค้างจ่ายมาแสดง
                $query->whereIn('status', ['owe', 'invoice'])
                    ->orderBy('id', 'asc'); // เรียงตามลำดับบิลเก่าไปใหม่

                if ($inv_period_id != 0) {
                    $query->where('inv_period_id_fk', $inv_period_id);
                }
            }
        ])->get();

        // 3. ข้อมูลประกอบอื่นๆ (เหมือนเดิม)
        $subzones = Zone::getOrgSubzone('array');
        $selected_subzone_name_array = [];
        if ($request->has('check-input-select-all')) {
            array_push($selected_subzone_name_array, 'ทุกเส้นทางจดมิเตอร์');
        } else {
            foreach ($subzone_selected as $subzone_id) {
                $subzone = Subzone::find($subzone_id);
                if ($subzone) {
                    $selected_subzone_name_array[] = $subzone->subzone_name;
                }
            }
        }

        // คำนวณยอดรวม (ปรับมาใช้ tw_invoices)
        $total_water_used = $invoices->sum(function ($meter) {
            return $meter->tw_invoices->sum('water_used');
        });

        $current_budgetyear = BudgetYear::where('status', 'active')->with([
            'invoice_period' => function ($q) {
                $q->select('id', 'budgetyear_id', 'inv_p_name')->where('status', '<>', 'deleted');
            }
        ])->get();

        $select_all = count($subzones) == count($subzone_selected);
        $orgInfos = Organization::getOrgName(Auth::user()->org_id_fk);

        return view('payment.index', compact(
            'orgInfos',
            'invoices',
            'subzones',
            'subzone_selected',
            'select_all',
            'selected_subzone_name_array',
            'total_water_used',
            'current_budgetyear'
        ));
    }

    public function index_search_by_suzone(Request $request)
    {
        $subzone_search_lists = $request->get('subzone_id_lists');

        if ($request->session()->has('payment_subzone_selected')) {
            $request->session()->forget('payment_subzone_selected');
        }
        $request->session()->put('payment_subzone_selected', collect($subzone_search_lists)->toJson());

        $usermeterinfos = TwMeterInfos::whereIn('status', ['active', 'inactive'])
            ->with([
                'invoice' => function ($query) {
                    return $query->select('id', 'meter_id_fk', 'inv_period_id_fk', 'status')
                        ->whereIn('status', ['owe', 'invoice']);
                },
                'meter_type' => function ($query) {
                    $query->select('id', 'price_per_unit');
                }
            ])->whereIn('undertake_subzone_id', $subzone_search_lists)
            ->get(['meter_id', 'org_id_fk', 'undertake_subzone_id', 'undertake_zone_id', 'user_id', 'metertype_id', 'owe_count']);

        $invoices = collect($usermeterinfos)->filter(function ($v) {
            return collect($v->invoice)->isNotEmpty();
        });
        $subzones = collect(Subzone::all())->sortBy('zone_id');
        $page = 'index_search_by_suzone';

        return view('payment.index', compact('invoices', 'subzones', 'subzone_search_lists', 'page'));
    }

    public function create(Request $request)
    {
        $paymentsArr = [];
        $total = 0;
        if (!is_array($request->get('data'))) {
            // เปิดหน้านี้ตรง ๆ โดยไม่ได้เลือกรายการจากหน้ารับชำระ
            return redirect()->route('payment.index');
        }
        foreach ($request->get('data') as $inv) {
            $v = TwInvoice::where('id', $inv['inv_id'])
                ->with('usermeterinfos', 'usermeterinfos.user_profile', 'invoice_period')
                ->get();
            array_push($paymentsArr, $v);

            $total += ($v[0]->currentmeter - $v[0]->lastmeter) * 8;
        }
        $payments = collect($paymentsArr)->flatten();
        // view payment.invoice_sum ถูกถอดไปแล้ว กลับไปหน้ารับชำระ
        return redirect()->route('payment.index');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'payments' => 'required|array|min:1',
            'meter_id' => 'required', // ตรวจสอบ meter_id ด้วย
        ]);

        // 1. ดึง ID ของ Invoice ที่เลือกมาทั้งหมด
        $selected_payments = collect($request->get('payments'))->filter(function ($v) {
            return isset($v['on']);
        });

        if ($selected_payments->isEmpty()) {
            return back()->with('error', 'กรุณาเลือกรายการชำระเงิน');
        }

        $invoice_ids = $selected_payments->pluck('iv_id')->toArray();
        $meter_id = $request->meter_id;

        // 2. ดึงข้อมูล Invoice ทั้งหมดในครั้งเดียว (ลด Query)
        $invoices = TwInvoice::whereIn('id', $invoice_ids)
            ->where('status', '!=', 'paid') // กันพลาดจ่ายซ้ำ
            ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'ไม่พบรายการที่เลือก หรือถูกชำระไปแล้ว');
        }

        // 3. คำนวณยอดรวมสำหรับ Transaction เดียว
        $sum_vat = $invoices->sum('vat');
        $sum_reserve = $invoices->sum('reserve_meter');
        $sum_paid = $invoices->sum('paid'); // ค่าน้ำ
        $sum_total = $invoices->sum('totalpaid'); // ยอดสุทธิ

        // 4. สร้าง Transaction (ใบเสร็จรับเงิน Header) เพียง 1 รายการ
        [$receipt_no, $receipt_running_no] = $this->nextReceiptNumber(Auth::user()->org_id_fk);

        $accTrans = new TwAccTransactions();
        $accTrans->meter_id_fk       = $meter_id;
        $accTrans->vatsum            = $sum_vat;
        $accTrans->reserve_meter_sum = $sum_reserve;
        $accTrans->paidsum           = $sum_paid;
        $accTrans->totalpaidsum      = $sum_total;
        $accTrans->status            = '1';
        $accTrans->cashier           = Auth::id();
        $accTrans->receipt_no        = $receipt_no;
        $accTrans->created_at        =  now();
        $accTrans->updated_at        =  now();
        $accTrans->save();

        // 5. เตรียมข้อมูล User
        $twUserInfo = TwMeterInfos::find($meter_id);
        $nextLastmeter = $twUserInfo->last_meter_recording;

        // 6. Loop Update Invoice (Link ไปหา Transaction)

        foreach ($invoices as $inv) {
            $inv->status          = 'paid';
            $inv->acc_trans_id_fk = $accTrans->id; // **Key สำคัญ: ผูกบิลกับ Transaction**
            $inv->updated_at      =  now();//($inv->meter_id_fk >= 7001 && $inv->meter_id_fk <= 7600) ? $inv->updated_at :
            $inv->save();

            // เช็คเลขมิเตอร์ล่าสุด
            if ($nextLastmeter <= $inv->currentmeter) {
                $nextLastmeter = $inv->currentmeter;
            }
        }

        // 7. จัดการ Cutmeter และสถานะ User (Logic เดิมของคุณ แต่ยุบรวม Query)
        $remaining_owe_count = TwInvoice::where('meter_id_fk', $meter_id)
            ->whereIn('status', ['owe', 'invoice'])
            ->count();

        $cutmeter = TwCutmeter::where('meter_id_fk', $meter_id)
            ->whereIn('status', ['pending', 'cutmeter'])
            ->latest() // เอาตัวล่าสุด
            ->first();

        if ($cutmeter) {
            // กรณีปลดหนี้หมด และโดนตัดมิเตอร์อยู่ -> เปลี่ยนสถานะเป็นรอติดตั้ง/ผ่าน
            if ($remaining_owe_count == 0 && $twUserInfo->cutmeter == 1) {

                if ($cutmeter->status == 'cutmeter') {
                    // Logic เดิม: cutmeter -> passed
                    $cutmeter->status = 'passed';
                    $cutmeter->save(); // Save สถานะ passed ก่อน (ตาม code เดิม)
                }

                // Update เป็น install/complete
                $cutmeter->update([
                    'status'        => ($cutmeter->status == "pending") ? "complete" : "install",
                    'owe_count'     => $remaining_owe_count,
                    "warning_print" => 0,
                    'updated_at'    => now(),
                ]);

                // Update User Info ตามสถานะ Cutmeter
                $is_active = ($cutmeter->status == 'init' || $cutmeter->status == 'complete');
                $twUserInfo->cutmeter = $is_active ? 0 : 1;
                $twUserInfo->status   = $is_active ? 'active' : 'inactive';
            } else {
                // ยังเหลือหนี้ หรือไม่ได้โดนตัด -> อัปเดตแค่ยอดค้าง
                $cutmeter->update(['owe_count' => $remaining_owe_count]);
            }
        }

        // 8. Update User Info สุดท้าย
        $twUserInfo->owe_count            = $remaining_owe_count;
        // Update สถานะตัดมิเตอร์ (ถ้าไม่ได้เข้าเงื่อนไขข้างบน ก็เช็คตามจำนวนบิล)
        // หมายเหตุ: ตรงนี้ต้องระวัง Logic ตีกันกับข้างบน ถ้าข้างบน set active แล้ว ตรงนี้อาจจะทับ
        // แต่ตาม Code เดิมคุณทำแบบนี้ ผมคงไว้ก่อน
        if (!$cutmeter) {
            $twUserInfo->cutmeter = $remaining_owe_count < 2 ? '0' : '1';
        }

        $twUserInfo->last_meter_recording = $nextLastmeter;
        $twUserInfo->inv_no_index         = $receipt_running_no; // เก็บค่ารันของ org ล่าสุดไว้เพื่อ fallback
        $twUserInfo->updated_at           = now();
        $twUserInfo->save();

        // 9. ส่งไปพิมพ์ใบเสร็จ (ส่ง Transaction ID ไปเลย แม่นยำกว่า)
        // เป็นหน้าหลังบันทึกการชำระเงิน: อนุญาตให้แก้เลขที่ใบเสร็จ + รันเลขถัดไปอัตโนมัติ
        return $this->receipt_print_by_trans($accTrans->id, true);
    }
    /**
     * Summary of receipt_print_by_trans
     * @param mixed $acc_trans_id
     * @return \Illuminate\Contracts\View\View
     */
    /**
     * โหมดการพิมพ์ใบเสร็จ: 'preprinted' (ฟอร์มสำเร็จรูป) | 'a4' (พิมพ์หัวข้อ+ข้อมูลเต็มลง A4)
     * ลำดับความสำคัญ: override ที่หน้าพิมพ์ (?print_mode= หรือ input print_mode) > ค่าตั้งค่าขององค์กร
     */
    private function resolveReceiptPrintMode(?array $orgCtx = null): string
    {
        $override = request()->input('print_mode');
        if (in_array($override, ['preprinted', 'a4'], true)) {
            return $override;
        }

        $orgMode = $orgCtx['receipt_print_mode'] ?? null;
        if (in_array($orgMode, ['preprinted', 'a4'], true)) {
            return $orgMode;
        }

        return 'preprinted';
    }

    private function receipt_print_by_trans($acc_trans_id, bool $allowReceiptEdit = false)
    {
        $invoicesPaidForPrint = TwInvoice::where('acc_trans_id_fk', $acc_trans_id)
            ->with([
                'invoice_period:id,inv_p_name',
                'tw_meter_infos' => function ($query) {
                    $query->select('meter_id', 'org_id_fk', 'user_id', 'undertake_zone_id', 'undertake_subzone_id', 'meter_address', 'submeter_name')
                          ->with([
                              'user:id,prefix,firstname,lastname,phone,address,tambon_code,district_code,province_code',
                              'user.user_tambon',
                              'user.user_district',
                              'user.user_province',
                              'undertake_zone:id,zone_name',
                              'undertake_subzone:id,subzone_name'
                          ]);
                },
                'tw_acc_transactions' => function ($query) {
                    $query->select('id', 'receipt_no', 'paidsum', 'vatsum', 'totalpaidsum', 'cashier', 'created_at', 'updated_at')
                        ->with('cashier_info:id,prefix,firstname,lastname,signature_img');
                }
            ])
            ->get();

        $orgId = (int) ($invoicesPaidForPrint->first()?->org_id_fk ?? Auth::user()?->org_id_fk ?? 0);
        $orgCtx = OrgPrintHelper::resolve($orgId ?: null);
        $printMode = $this->resolveReceiptPrintMode($orgCtx);
        $type = 'paid_receipt';
        $from_blade = 'payment.index';
        $view = $printMode === 'a4' ? 'payment.receipt_print' : 'payment.receipt_print_preprinted';

        // หน้าอื่นที่ไม่ใช่ flow บันทึกการชำระเงิน: แสดงเลขที่ใบเสร็จจาก log การพิมพ์ล่าสุด (อ่านอย่างเดียว)
        $receiptNoValue = null;
        if (!$allowReceiptEdit) {
            $receiptNoValue = ReceiptNumberCounter::latestForTransaction((int) $acc_trans_id)
                ?: ($invoicesPaidForPrint->first()?->tw_acc_transactions?->receipt_no ?? null);
        }

        return view($view, compact('invoicesPaidForPrint', 'type', 'from_blade', 'orgCtx', 'printMode', 'allowReceiptEdit', 'receiptNoValue'));
    }
    public function store_by_inv_no(Request $request)
    {
        $arr = [];

        foreach ($request->get('datas', []) as $dataArray) {
            $parts = explode("|", $dataArray);
            $req_meter_id = $parts[0] ?? null;
            if (!$req_meter_id) {
                continue;
            }

            $inv_infos = TwInvoice::where('meter_id_fk', $req_meter_id)
                ->whereIn('status', ['invoice', 'owe'])
                ->get();

            if ($inv_infos->isEmpty()) {
                continue;
            }

            $paid_sum = $inv_infos->sum('paid');
            $vat_sum = $inv_infos->sum('vat');
            $reserve_meter_sum = $inv_infos->sum('reserve_meter');
            $totalpaid_sum = $inv_infos->sum('totalpaid');

            [$receipt_no, $receipt_running_no] = $this->nextReceiptNumber(Auth::user()->org_id_fk);

            $acc_trans = new TwAccTransactions();
            $acc_trans->meter_id_fk       = $req_meter_id;
            $acc_trans->org_id_fk         = Auth::user()->org_id_fk;
            $acc_trans->receipt_no        = $receipt_no;
            $acc_trans->paidsum           = $paid_sum;
            $acc_trans->vatsum            = $vat_sum;
            $acc_trans->reserve_meter_sum = $reserve_meter_sum;
            $acc_trans->totalpaidsum      = $totalpaid_sum;
            $acc_trans->status            = '1';
            $acc_trans->cashier           = Auth::id();
            $acc_trans->created_at        =  now();//($req_meter_id >= 7001 && $req_meter_id <= 7600) ? '2026-10-29 09:53:12' :
            $acc_trans->updated_at        =  now();//($req_meter_id >= 7001 && $req_meter_id <= 7600) ? '2026-10-29 09:53:12' :
            $acc_trans->save();

            foreach ($inv_infos as $inv) {
                $inv->status          = 'paid';
                $inv->recorder_id     = Auth::id();
                $inv->acc_trans_id_fk = $acc_trans->id;
                $inv->updated_at      =  now();//($inv->meter_id_fk >= 7001 && $inv->meter_id_fk <= 7600) ? $inv->updated_at :
                $inv->save();
            }

            $usermeter_info = TwMeterInfos::find($req_meter_id);
            if ($usermeter_info) {
                $maxCurrentMeter = (float) ($inv_infos->max('currentmeter') ?? 0);
                if ($maxCurrentMeter > (float) $usermeter_info->last_meter_recording) {
                    $usermeter_info->last_meter_recording = $maxCurrentMeter;
                }
                $usermeter_info->owe_count    = max(0, intval($usermeter_info->owe_count) - $inv_infos->count());
                $usermeter_info->inv_no_index = $receipt_running_no;
                $usermeter_info->updated_at   = now();
                $usermeter_info->save();
            }

         $invoicesPaidForPrint = TwInvoice::where('acc_trans_id_fk', $acc_trans->id)
                ->with([
                    'invoice_period:id,inv_p_name',
                    'tw_meter_infos' => function ($query) {
                        $query->select('meter_id', 'org_id_fk', 'user_id', 'undertake_zone_id', 'undertake_subzone_id', 'meter_address', 'submeter_name')
                              ->with([
                                  'user:id,prefix,firstname,lastname,phone,address,tambon_code,district_code,province_code',
                                  'user.user_tambon',
                                  'user.user_district',
                                  'user.user_province',
                                  'undertake_zone:id,zone_name',
                                  'undertake_subzone:id,subzone_name',
                              ]);
                    },
                    'tw_acc_transactions' => function ($query) {
                        $query->select('id', 'receipt_no', 'paidsum', 'vatsum', 'totalpaidsum', 'cashier', 'created_at', 'updated_at')
                              ->with('cashier_info:id,prefix,firstname,lastname,signature_img');
                    }
                ])
                ->get();

            if ($invoicesPaidForPrint->isNotEmpty()) {
                $arr[] = $invoicesPaidForPrint;
            }
        }

        $orgCtx = OrgPrintHelper::resolve((int) (Auth::user()?->org_id_fk ?? 0) ?: null);
        $printMode = $this->resolveReceiptPrintMode($orgCtx);
        $type = 'paid_receipt';
        $from_blade = 'payment.index';
        $view = $printMode === 'a4' ? 'payment.receipt_print_multi' : 'payment.receipt_print_preprinted_multi';
        // เป็นหน้าหลังบันทึกการชำระเงิน: อนุญาตให้แก้เลขที่ใบเสร็จ + รันเลขถัดไปอัตโนมัติ
        $allowReceiptEdit = true;
        $receiptNoValue = null;
        return view($view, compact('arr', 'type', 'from_blade', 'orgCtx', 'printMode', 'allowReceiptEdit', 'receiptNoValue'));
    }


    /**
     * บันทึกการพิมพ์ใบเสร็จ (เลขที่ที่พิมพ์จริง) + นับจำนวนครั้งที่พิมพ์
     */
    public function receipt_print_log(Request $request)
    {
        $request->validate([
            'receipt_no'      => 'required|string|max:50',
            'acc_trans_id_fk' => 'nullable|integer',
        ]);

        $orgId = (int) (session('active_org_id') ?? (Auth::user()?->org_id_fk ?? 0));

        ReceiptNumberCounter::record(
            $orgId,
            $request->filled('acc_trans_id_fk') ? (int) $request->input('acc_trans_id_fk') : null,
            (string) $request->input('receipt_no'),
            Auth::id()
        );

        return response()->json([
            'ok'    => true,
            'next'  => ReceiptNumberCounter::format(ReceiptNumberCounter::nextForOrg($orgId)),
            'count' => ReceiptNumberCounter::printCount($orgId),
        ]);
    }

    public function receipt_print(Request $request, $account_id_fk = null)
    {
        if ($account_id_fk) {
            return $this->receipt_print_by_trans($account_id_fk);
        }
        if ($request->session()->has('account_id_fk')) {
            return $this->receipt_print_by_trans($request->session()->get('account_id_fk'));
        }

        return redirect()->route('payment.index');
    }
    private function getReceiptPrintRelations(): array
    {
        return [
            'invoice_period:id,inv_p_name',
            'tw_meter_infos' => function ($query) {
                $query->select('meter_id', 'org_id_fk', 'user_id', 'meter_address', 'undertake_zone_id', 'undertake_subzone_id', 'submeter_name')
                    ->with([
                        'user:id,prefix,firstname,lastname,phone,address,tambon_code,district_code,province_code',
                        'user.user_tambon:id,tambon_name,zipcode',
                        'user.user_district:id,district_name',
                        'user.user_province:id,province_name',
                        'undertake_subzone:id,subzone_name',
                        'undertake_zone:id,zone_name',
                    ]);
            },
            'tw_acc_transactions' => function ($query) {
                return $query->select('id', 'receipt_no', 'paidsum', 'vatsum', 'totalpaidsum', 'cashier', 'created_at', 'updated_at')
                    ->where('status', 1)
                    ->with('cashier_info:id,prefix,firstname,lastname,signature_img');
            },
        ];
    }

    private function loadPaidInvoicesByTransactionIds(array $accTransIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $accTransIds), fn ($v) => $v > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $columns = [
            'id',
            'inv_no',
            'org_id_fk',
            'inv_period_id_fk',
            'meter_id_fk',
            'lastmeter',
            'currentmeter',
            'water_used',
            'inv_type',
            'status',
            'acc_trans_id_fk',
            'recorder_id',
            'meter_recorded_at',
            'updated_at',
            'created_at',
            'vat',
            'reserve_meter',
            'paid',
            'totalpaid',
        ];

        $relations = $this->getReceiptPrintRelations();
        $invoiceTable = TwInvoice::whereIn('acc_trans_id_fk', $cleanIds)->with($relations)->get($columns);
        $invoiceHistoryTable = TwInvoiceHistory::whereIn('acc_trans_id_fk', $cleanIds)->with($relations)->get($columns);

        $groupedByTrans = collect($invoiceTable)
            ->merge($invoiceHistoryTable)
            ->groupBy('acc_trans_id_fk');

        $result = [];
        foreach ($cleanIds as $transId) {
            $group = $groupedByTrans->get($transId);
            if ($group && $group->isNotEmpty()) {
                $first = $group->first();
                if ($first->tw_acc_transactions && $first->tw_meter_infos) {
                    $result[] = $group->sortBy('inv_period_id_fk')->values();
                }
            }
        }

        return $result;
    }

    public function receipt_print_history($id)
    {
        $groups = $this->loadPaidInvoicesByTransactionIds([(int) $id]);
        $invoicesPaidForPrint = $groups[0] ?? collect();

        $orgId = (int) ($invoicesPaidForPrint->first()?->org_id_fk ?? Auth::user()?->org_id_fk ?? 0);
        $orgCtx = OrgPrintHelper::resolve($orgId ?: null);
        $printMode = $this->resolveReceiptPrintMode($orgCtx);
        $newId = (new FunctionsController())->createInvoiceNumberString($id);
        $type = 'payment_search';
        $from_blade = 'payment.history';

        $view = $printMode === 'a4' ? 'payment.receipt_print' : 'payment.receipt_print_preprinted';
        // หน้าประวัติ: อ่านเลขที่ใบเสร็จจาก log การพิมพ์ล่าสุดเท่านั้น
        $allowReceiptEdit = false;
        $receiptNoValue = ReceiptNumberCounter::latestForTransaction((int) $id)
            ?: ($invoicesPaidForPrint->first()?->tw_acc_transactions?->receipt_no ?? null);
        return view($view, compact('invoicesPaidForPrint', 'newId', 'type', 'from_blade', 'orgCtx', 'printMode', 'allowReceiptEdit', 'receiptNoValue'));
    }

    public function receipt_print_multi(Request $request)
    {
        $rawIds = $request->input('acc_trans_ids', []);
        if (is_string($rawIds)) {
            $rawIds = explode(',', $rawIds);
        }

        $arr = $this->loadPaidInvoicesByTransactionIds(is_array($rawIds) ? $rawIds : []);
        if (empty($arr)) {
            return redirect()->route('payment.search')->with([
                'color' => 'warning',
                'message' => 'ไม่พบข้อมูลใบเสร็จรับเงินที่เลือกสำหรับพิมพ์',
            ]);
        }

        $firstOrgId = (int) ($arr[0]->first()?->org_id_fk ?? Auth::user()?->org_id_fk ?? 0);
        $orgCtx = OrgPrintHelper::resolve($firstOrgId ?: null);
        $printMode = $this->resolveReceiptPrintMode($orgCtx);
        $type = 'history_receipt';
        $from_blade = 'payment.search';

        $view = $printMode === 'a4' ? 'payment.receipt_print_multi' : 'payment.receipt_print_preprinted_multi';
        // หน้าประวัติ: อ่านเลขที่ใบเสร็จจาก log การพิมพ์ล่าสุดของแต่ละ transaction (อ่านอย่างเดียว)
        $allowReceiptEdit = false;
        $savedReceiptNos = [];
        foreach ($arr as $group) {
            $first = $group->first();
            $savedReceiptNos[] = ReceiptNumberCounter::latestForTransaction((int) ($first?->acc_trans_id_fk ?? 0))
                ?: ($first?->tw_acc_transactions?->receipt_no ?? null);
        }
        return view($view, compact('arr', 'type', 'from_blade', 'orgCtx', 'printMode', 'allowReceiptEdit', 'savedReceiptNos'));
    }

    public function search(Request $request)
    {
        // 1. ดึงชื่อองค์กร
        $orgId = Auth::user()->org_id_fk;
        $orgInfos = Organization::getOrgName($orgId);

        // 2. รับค่า Filter: รอบบิล (inv_period_id_fk), เลขใบเสร็จ (inv_no), สถานะ (status_filter), หรือผู้ใช้น้ำ (user_info)
        $inv_by_budgetyear = [];
        $periodReceipts = collect();
        $periodSubzones = collect();
        $deletedRecords = collect();
        $deletedSubzones = collect();
        $selectedPeriod = null;
        $searchedMeter = null;
        $searchMode = 'user';

        $statusFilter = $request->input('status_filter', 'paid');
        if (!in_array($statusFilter, ['paid', 'deleted', 'all'], true)) {
            $statusFilter = 'paid';
        }
        $targetInvoiceStatuses = match ($statusFilter) {
            'deleted' => ['deleted'],
            'all' => ['paid', 'deleted'],
            default => ['paid'],
        };

        $selected_user_info = trim((string) $request->input('user_info', ''));
        if ($selected_user_info === 'all') {
            $selected_user_info = '';
        }

        $filterPeriodId = $request->filled('inv_period_id_fk') && $request->input('inv_period_id_fk') !== 'all'
            ? (int) $request->input('inv_period_id_fk')
            : null;
        $rawInvNoInput = trim((string) $request->input('inv_no', ''));

        // โหมด C: เลือกดูสถานะ deleted โดยไม่ได้ระบุเลขใบเสร็จ/ผู้ใช้น้ำ -> แสดงรายการมิเตอร์และบิลที่ status = deleted ย้อนหลัง
        if ($statusFilter === 'deleted' && $rawInvNoInput === '' && $selected_user_info === '') {
            $searchMode = 'deleted';
            $selectedPeriod = $filterPeriodId ? InvoicePeriod::find($filterPeriodId) : null;

            $deletedMeters = TwMeterInfos::with([
                'user:id,prefix,firstname,lastname,address',
                'undertake_zone:id,zone_name',
                'undertake_subzone:id,subzone_name',
            ])
                ->where('status', 'deleted')
                ->get();

            $deletedInvQuery = TwInvoice::with([
                'invoice_period:id,inv_p_name,budgetyear_id',
                'tw_meter_infos.user:id,prefix,firstname,lastname,address',
                'tw_meter_infos.undertake_zone:id,zone_name',
                'tw_meter_infos.undertake_subzone:id,subzone_name',
            ])->where('status', 'deleted');

            $deletedHistQuery = TwInvoiceHistory::with([
                'invoice_period:id,inv_p_name,budgetyear_id',
                'tw_meter_infos.user:id,prefix,firstname,lastname,address',
                'tw_meter_infos.undertake_zone:id,zone_name',
                'tw_meter_infos.undertake_subzone:id,subzone_name',
            ])->where('status', 'deleted');

            if ($filterPeriodId) {
                $deletedInvQuery->where('inv_period_id_fk', $filterPeriodId);
                $deletedHistQuery->where('inv_period_id_fk', $filterPeriodId);
            }

            $allDeletedInvs = $deletedInvQuery->get()->merge($deletedHistQuery->get());
            $deletedInvsByMeter = $allDeletedInvs->groupBy('meter_id_fk');

            $meterPool = $deletedMeters->keyBy('meter_id');
            foreach ($deletedInvsByMeter as $mId => $invGroup) {
                if (!$meterPool->has($mId) && $invGroup->first()?->tw_meter_infos) {
                    $meterPool->put($mId, $invGroup->first()->tw_meter_infos);
                }
            }

            if ($filterPeriodId) {
                // ถ้าเลือกรอบบิลด้วย ให้โฟกัสมิเตอร์ที่มีบิล deleted ในรอบบิลนั้นเป็นหลัก
                $meterPool = $meterPool->filter(fn ($m, $mId) => $deletedInvsByMeter->has($mId));
            }

            $meterIdsForPaidCount = $meterPool->keys()->map(fn ($id) => (int) $id)->all();
            $paidCountsByMeter = !empty($meterIdsForPaidCount)
                ? TwInvoice::whereIn('meter_id_fk', $meterIdsForPaidCount)
                    ->where('status', 'paid')
                    ->selectRaw('meter_id_fk, COUNT(*) as cnt')
                    ->groupBy('meter_id_fk')
                    ->pluck('cnt', 'meter_id_fk')
                : collect();

            $deletedRecords = $meterPool->map(function ($meter) use ($deletedInvsByMeter, $paidCountsByMeter) {
                $mId = (int) $meter->meter_id;
                $u = $meter->user;
                $fullName = trim(($u?->prefix ?? '') . ($u?->firstname ?? '') . ' ' . ($u?->lastname ?? ''));
                $address = trim((string) ($meter->meter_address ?: ($u?->address ?? '')));
                $zoneName = $meter->undertake_zone?->zone_name ?? '-';
                $subzoneId = (int) ($meter->undertake_subzone_id ?? 0);
                $subzoneName = $meter->undertake_subzone?->subzone_name ?? '-';
                $delInvs = $deletedInvsByMeter->get($mId, collect());
                $latestUpdated = $delInvs->max('updated_at') ?: $meter->updated_at;

                return [
                    'meter_id' => $mId,
                    'meternumber' => (string) ($meter->meternumber ?? $mId),
                    'submeter_name' => (string) ($meter->submeter_name ?? ''),
                    'meter_status' => (string) ($meter->status ?? 'active'),
                    'user_name' => $fullName !== '' ? $fullName : '-',
                    'address' => $address !== '' ? $address : '-',
                    'zone_id' => (int) ($meter->undertake_zone_id ?? 0),
                    'zone_name' => $zoneName,
                    'subzone_id' => $subzoneId,
                    'subzone_name' => $subzoneName,
                    'last_meter_recording' => (float) ($meter->last_meter_recording ?? 0),
                    'deleted_invoice_count' => $delInvs->count(),
                    'paid_invoice_count' => (int) ($paidCountsByMeter[$mId] ?? 0),
                    'deleted_total' => (float) $delInvs->sum('totalpaid'),
                    'updated_at' => $latestUpdated ? date('d/m/Y H:i', strtotime((string) $latestUpdated)) : '-',
                    'items' => $delInvs->map(fn ($inv) => [
                        'id' => (int) $inv->id,
                        'inv_no' => (string) ($inv->full_inv_no ?? $inv->inv_no ?? $inv->id),
                        'period_name' => (string) ($inv->invoice_period?->inv_p_name ?? '-'),
                        'lastmeter' => (float) ($inv->lastmeter ?? 0),
                        'currentmeter' => (float) ($inv->currentmeter ?? 0),
                        'water_used' => (float) ($inv->water_used ?? 0),
                        'totalpaid' => (float) ($inv->totalpaid ?? 0),
                    ])->values()->all(),
                ];
            })
                ->sortBy(fn ($r) => sprintf('%s|%s|%s', $r['zone_name'], $r['subzone_name'], $r['meternumber']))
                ->values();

            $deletedSubzones = $deletedRecords
                ->filter(fn ($r) => $r['subzone_id'] > 0)
                ->unique('subzone_id')
                ->map(fn ($r) => [
                    'id' => $r['subzone_id'],
                    'label' => trim(($r['zone_name'] !== '-' ? $r['zone_name'] . ' / ' : '') . $r['subzone_name']),
                ])
                ->sortBy('label')
                ->values();
        }
        // โหมด A: เลือกรอบบิล (inv_period) อย่างเดียว -> แสดงผู้ใช้น้ำทุกคนที่ชำระแล้วในรอบบิลนั้น พร้อมเลือกพิมพ์หลายใบเสร็จ
        elseif ($filterPeriodId !== null && $rawInvNoInput === '' && $selected_user_info === '') {
            $searchMode = 'period';
            $selectedPeriod = InvoicePeriod::find($filterPeriodId);

            $transIds = TwInvoice::where('status', 'paid')
                ->where('inv_period_id_fk', $filterPeriodId)
                ->whereNotNull('acc_trans_id_fk')
                ->where('acc_trans_id_fk', '>', 0)
                ->pluck('acc_trans_id_fk')
                ->merge(
                    TwInvoiceHistory::where('status', 'paid')
                        ->where('inv_period_id_fk', $filterPeriodId)
                        ->whereNotNull('acc_trans_id_fk')
                        ->where('acc_trans_id_fk', '>', 0)
                        ->pluck('acc_trans_id_fk')
                )
                ->map(fn ($v) => (int) $v)
                ->unique()
                ->values()
                ->all();

            if (!empty($transIds)) {
                $groupedReceipts = $this->loadPaidInvoicesByTransactionIds($transIds);

                $periodReceipts = collect($groupedReceipts)->map(function ($group) use ($filterPeriodId) {
                    $periodRow = $group->first(fn ($inv) => (int) $inv->inv_period_id_fk === $filterPeriodId) ?? $group->first();
                    $meter = $periodRow->tw_meter_infos;
                    $user = $meter?->user;
                    $accTrans = $periodRow->tw_acc_transactions;

                    $fullName = trim(($user?->prefix ?? '') . ($user?->firstname ?? '') . ' ' . ($user?->lastname ?? ''));
                    $address = trim((string) ($meter?->meter_address ?: ($user?->address ?? '')));
                    $zoneId = (int) ($meter?->undertake_zone_id ?? 0);
                    $zoneName = $meter?->undertake_zone?->zone_name ?? '-';
                    $subzoneId = (int) ($meter?->undertake_subzone_id ?? 0);
                    $subzoneName = $meter?->undertake_subzone?->subzone_name ?? '-';
                    $paidTimestamp = $accTrans?->updated_at ?? $periodRow->updated_at;

                    return [
                        'acc_trans_id' => (int) $periodRow->acc_trans_id_fk,
                        'receipt_no' => (string) ($periodRow->full_inv_no ?? $periodRow->inv_no ?? $periodRow->acc_trans_id_fk),
                        'paid_date' => $paidTimestamp ? date('d/m/Y', strtotime((string) $paidTimestamp)) : '-',
                        'meter_id' => (int) ($meter?->meter_id ?? $periodRow->meter_id_fk ?? 0),
                        'meternumber' => (string) ($meter?->meternumber ?? '-'),
                        'submeter_name' => (string) ($meter?->submeter_name ?? ''),
                        'meter_status' => (string) ($meter?->status ?? 'active'),
                        'user_name' => $fullName !== '' ? $fullName : '-',
                        'address' => $address !== '' ? $address : '-',
                        'zone_id' => $zoneId,
                        'zone_name' => $zoneName,
                        'subzone_id' => $subzoneId,
                        'subzone_name' => $subzoneName,
                        'lastmeter' => (float) ($periodRow->lastmeter ?? 0),
                        'currentmeter' => (float) ($periodRow->currentmeter ?? 0),
                        'water_used' => (float) ($group->sum('water_used')),
                        'totalpaid' => (float) ($group->sum('totalpaid')),
                        'invoice_count' => $group->count(),
                        'items' => $group->map(fn ($inv) => [
                            'id' => (int) $inv->id,
                            'inv_no' => (string) ($inv->full_inv_no ?? $inv->inv_no ?? $inv->id),
                            'status' => (string) ($inv->status ?? 'paid'),
                            'period_name' => (string) ($inv->invoice_period?->inv_p_name ?? '-'),
                            'lastmeter' => (float) ($inv->lastmeter ?? 0),
                            'currentmeter' => (float) ($inv->currentmeter ?? 0),
                            'water_used' => (float) ($inv->water_used ?? 0),
                            'paid' => (float) ($inv->paid ?? 0),
                            'reserve_meter' => (float) ($inv->reserve_meter ?? 0),
                            'vat' => (float) ($inv->vat ?? 0),
                            'totalpaid' => (float) ($inv->totalpaid ?? 0),
                        ])->values()->all(),
                    ];
                })
                ->sortBy(fn ($r) => sprintf('%s|%s|%s', $r['zone_name'], $r['subzone_name'], $r['receipt_no']))
                ->values();

                $periodSubzones = $periodReceipts
                    ->filter(fn ($r) => $r['subzone_id'] > 0)
                    ->unique('subzone_id')
                    ->map(fn ($r) => [
                        'id' => $r['subzone_id'],
                        'label' => trim(($r['zone_name'] !== '-' ? $r['zone_name'] . ' / ' : '') . $r['subzone_name']),
                    ])
                    ->sortBy('label')
                    ->values();
            }
        } elseif ($rawInvNoInput !== '') {
            // โหมด B1: ค้นหาจากเลขใบเสร็จ (และ/หรือ รอบบิล / ผู้ใช้น้ำ / สถานะ) — รองรับทั้ง tw_invoice และ tw_invoice_history
            $buildInvNoQuery = function ($modelClass) use ($filterPeriodId, $rawInvNoInput, $selected_user_info, $targetInvoiceStatuses) {
                $q = $modelClass::whereIn('status', $targetInvoiceStatuses);
                if ($filterPeriodId) {
                    $q->where('inv_period_id_fk', $filterPeriodId);
                }
                TwInvoice::applyInvNoFilter($q, $rawInvNoInput);
                if ($selected_user_info !== '' && (int) $selected_user_info > 0) {
                    $q->where('meter_id_fk', (int) $selected_user_info);
                }
                return $q;
            };

            $matchedInvoices = $buildInvNoQuery(TwInvoice::class)->get(['id', 'inv_no', 'meter_id_fk']);
            if ($matchedInvoices->isEmpty()) {
                $matchedInvoices = $buildInvNoQuery(TwInvoiceHistory::class)->get(['id', 'inv_no', 'meter_id_fk']);
            }
            $matchedInvNos   = $matchedInvoices->pluck('inv_no')->map(fn($v) => (string) $v)->all();
            $matchedMeterId  = (int) ($matchedInvoices->first()->meter_id_fk ?? 0);

            if ($matchedMeterId > 0) {
                $searchedMeter = TwMeterInfos::withoutGlobalScope('org')
                    ->with([
                        'user:id,prefix,firstname,lastname,address,tambon_code,district_code,province_code',
                        'user.user_tambon:id,tambon_name',
                        'user.user_district:id,district_name',
                        'user.user_province:id,province_name',
                        'undertake_zone:id,zone_name as undertake_zone_name',
                        'undertake_subzone:id,subzone_name as undertake_subzone_name',
                    ])
                    ->where('meter_id', $matchedMeterId)
                    ->first();

                $invoiceCtrl = new InvoiceController();
                $invoice_infos = json_decode($invoiceCtrl->get_invoice_and_invoice_history(
                    $matchedMeterId,
                    $statusFilter === 'paid' ? 'paid' : ''
                )->content(), true);

                $invoice_infos = is_array($invoice_infos) ? $invoice_infos : [];
                $fallbackMeterArr = $searchedMeter ? $searchedMeter->toArray() : null;

                $filteredInfos = collect($invoice_infos)->filter(function ($inv) use ($filterPeriodId, $rawInvNoInput, $matchedInvNos, $targetInvoiceStatuses) {
                    if (!in_array((string) ($inv['status'] ?? ''), $targetInvoiceStatuses, true)) {
                        return false;
                    }
                    if ($filterPeriodId && (int) ($inv['inv_period_id_fk'] ?? 0) !== $filterPeriodId) {
                        return false;
                    }
                    if ($rawInvNoInput !== '' && !in_array((string) ($inv['inv_no'] ?? ''), $matchedInvNos, true)) {
                        return false;
                    }
                    return isset($inv['invoice_period']['budgetyear_id']);
                })->map(function ($inv) use ($fallbackMeterArr) {
                    if (empty($inv['tw_meter_infos']) && $fallbackMeterArr) {
                        $inv['tw_meter_infos'] = $fallbackMeterArr;
                    }
                    return $inv;
                });

                $inv_by_budgetyear = $filteredInfos
                    ->groupBy(fn ($invoice_info) => $invoice_info['invoice_period']['budgetyear_id'])
                    ->values();
            }
        } elseif ($selected_user_info !== '') {
            $meter_id = (int) $selected_user_info;

            if ($meter_id > 0) {
                $searchedMeter = TwMeterInfos::withoutGlobalScope('org')
                    ->with([
                        'user:id,prefix,firstname,lastname,address,tambon_code,district_code,province_code',
                        'user.user_tambon:id,tambon_name',
                        'user.user_district:id,district_name',
                        'user.user_province:id,province_name',
                        'undertake_zone:id,zone_name as undertake_zone_name',
                        'undertake_subzone:id,subzone_name as undertake_subzone_name',
                    ])
                    ->where('meter_id', $meter_id)
                    ->first();

                if ($searchedMeter) {
                    $invoiceCtrl = new InvoiceController();
                    $invoice_infos = json_decode($invoiceCtrl->get_invoice_and_invoice_history(
                        $meter_id,
                        $statusFilter === 'paid' ? 'paid' : ''
                    )->content(), true);

                    $invoice_infos = is_array($invoice_infos) ? $invoice_infos : [];
                    $fallbackMeterArr = $searchedMeter->toArray();

                    $inv_by_budgetyear = collect($invoice_infos)
                        ->filter(function ($invoice_info) use ($filterPeriodId, $targetInvoiceStatuses) {
                            if (!in_array((string) ($invoice_info['status'] ?? ''), $targetInvoiceStatuses, true)) {
                                return false;
                            }
                            if ($filterPeriodId && (int) ($invoice_info['inv_period_id_fk'] ?? 0) !== $filterPeriodId) {
                                return false;
                            }
                            return isset($invoice_info['invoice_period']['budgetyear_id']);
                        })
                        ->map(function ($inv) use ($fallbackMeterArr) {
                            if (empty($inv['tw_meter_infos'])) {
                                $inv['tw_meter_infos'] = $fallbackMeterArr;
                            }
                            return $inv;
                        })
                        ->groupBy(fn ($invoice_info) => $invoice_info['invoice_period']['budgetyear_id'])
                        ->values();
                }
            }
        }

        // 3. Query User: รองรับการค้นหาตามชื่อ, ที่อยู่, เลขมิเตอร์ (TW-xxx-xxxx) และแสดงสถานะมิเตอร์ (รวม deleted)
        $usersQuery = User::with([
            'user_zone:id,zone_name',
            'usermeterinfos' => function ($query) {
                $query->select('meter_id', 'user_id', 'org_id_fk', 'status', 'meter_address');
            }
        ])
            ->role('User')
            ->whereHas('usermeterinfos');

        if ($selected_user_info !== '' && !is_numeric($selected_user_info)) {
            $searchText = strtolower($selected_user_info);

            $usersQuery->where(function ($query) use ($searchText) {
                $query->whereRaw('LOWER(CONCAT(prefix, firstname, lastname)) LIKE ?', ['%' . $searchText . '%'])
                    ->orWhereRaw('LOWER(address) LIKE ?', ['%' . $searchText . '%'])
                    ->orWhereHas('usermeterinfos', function ($meterQuery) use ($searchText) {
                        $meterQuery->where(function ($subQuery) use ($searchText) {
                            $subQuery->where('meter_id', (int) $searchText)
                                ->orWhereRaw("LOWER(CONCAT('TW-', LPAD(org_id_fk, 3, '0'), '-', LPAD(meter_id, 4, '0'))) LIKE ?", ['%' . $searchText . '%']);
                        });
                    });
            });
        }

        $users = $usersQuery->get(['prefix', 'firstname', 'lastname', 'address', 'id', 'zone_id']);

        // 4. Query Zone & Invoice Periods
        $zones = Zone::where('status', 'active')->get();
        $invoice_period = InvoicePeriod::where('status', 'active')->orderByDesc('id')->first();
        $inv_periods = InvoicePeriod::orderByDesc('id')->get(['id', 'inv_p_name', 'budgetyear_id']);

        return view('payment.search', compact(
            'zones',
            'invoice_period',
            'inv_periods',
            'users',
            'inv_by_budgetyear',
            'orgInfos',
            'searchMode',
            'statusFilter',
            'searchedMeter',
            'periodReceipts',
            'periodSubzones',
            'deletedRecords',
            'deletedSubzones',
            'selectedPeriod'
        ));
    }
    public function paymenthistory($inv_period = '', $subzone_id = '')
    {
        $invoices_paid = TwInvoice::where('inv_period_id_fk', $inv_period)
            ->where('status', 'paid')
            ->whereHas('tw_meter_infos', function ($q) use ($subzone_id) {
                $q->where('undertake_subzone_id', $subzone_id);
            })
            ->with(['tw_meter_infos' => function ($query) {
                $query->select('meter_id', 'org_id_fk', 'undertake_subzone_id', 'meter_address', 'metertype_id', 'user_id');
            }])
            ->get();

        $invoices_paid = $invoices_paid->sortBy(function ($invoice) {
            return $invoice->tw_meter_infos->user_id ?? 0;
        });

        return view('payment.paymenthistory', compact('invoices_paid'));
    }

    /**
     * ออกเลขที่ใบเสร็จรับเงิน (ระดับหัวใบเสร็จ) ตาม sequence ต่อ org + ปีงบประมาณ
     * รูปแบบ: RC-{org_code}-{yy}-{00001} (yy = 2 หลักท้ายของปีงบประมาณ, รัน 5 หลัก)
     * คืนค่า [receipt_no (string), running_no (int)]
     */
    private function nextReceiptNumber(?int $orgId = null): array
    {
        $orgId = $orgId ?? (int) (Auth::user()?->org_id_fk ?? 0);

        // ปีงบประมาณ active ของ org (เช่น 2570 -> yy = "70")
        $budgetYearName = (string) (BudgetYear::withoutGlobalScopes()
            ->where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->value('budgetyear_name') ?? '');
        if ($budgetYearName === '') {
            $budgetYearName = (string) ((int) date('Y') + 543);
        }
        $yy = substr($budgetYearName, -2);

        // sequence ต่อ (org, ปีงบประมาณ)
        $seqYear = ctype_digit($budgetYearName) ? (int) $budgetYearName : (int) date('Y');
        $runningNo = (int) FunctionsController::nextOrgInvoiceSequence($orgId, $seqYear);

        $orgCode = $orgId > 0
            ? (string) (Organization::where('id', $orgId)->value('org_code') ?: 'ORG')
            : 'ORG';

        return [
            'RC-' . $orgCode . '-' . $yy . '-' . str_pad((string) $runningNo, 5, '0', STR_PAD_LEFT),
            $runningNo,
        ];
    }

    public function destroy($acc_trans_id_fk)
    {
        TwAccTransactions::where('id', $acc_trans_id_fk)->update([
            'status'        => 2,
            'paidsum'       => 0,
            'vatsum'        => 0,
            'totalpaidsum'  => 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        TwInvoice::where('acc_trans_id_fk', $acc_trans_id_fk)->update([
            'status'            => 'owe',
            'recorder_id'       => Auth::id(),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        $invCount = TwInvoice::where('acc_trans_id_fk', $acc_trans_id_fk)->count();
        $invGet   = TwInvoice::where('acc_trans_id_fk', $acc_trans_id_fk)->get(['meter_id_fk'])->first();
        if ($invGet) {
            $uMeterInfo = TwMeterInfos::find($invGet->meter_id_fk);
            if ($uMeterInfo) {
                $uMeterInfo->owe_count  = max(0, intval($uMeterInfo->owe_count) + $invCount);
                $uMeterInfo->updated_at = date('Y-m-d H:i:s');
                $uMeterInfo->save();
            }
        }
        return redirect()->route('payment.search')->with(['color' => 'success', 'message' => 'ทำการยกเลิกใบเสร็จเลขที่ ' . $acc_trans_id_fk . ' เรียบร้อยแล้ว']);
    }
}
