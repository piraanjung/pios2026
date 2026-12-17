<?php

namespace App\Http\Controllers\Tabwater;

use App\Exports\TabWaterMembersExport;
use App\Http\Controllers\Controller;
use App\Models\Admin\BudgetYear;
use App\Models\Admin\Organization;
use App\Models\Admin\Staff;
use Illuminate\Http\Request;
use App\Models\Admin\Subzone;
use App\Models\Admin\Zone;
use App\Models\Tabwater\MeterTypeRateConfig;
use App\Models\Tabwater\MeterTypeRateTier;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Tabwater\Setting;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwMeterType;
use App\Models\Tabwater\UndertakerSubzone;
use App\Models\User;
use App\Services\MeterEvidenceService;
use App\Support\PaymentQrBuilder;
use App\Support\PromptPayQr;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Excel;
use Maatwebsite\Excel\Facades\Excel as FacadesExcel;

class UserMeterInfosController extends Controller
{
    public function index(Request $request)
    {
        $orgId = getAuthOrgId();
        $zoneId = $request->input('undertake_zone_id', $request->input('zone_id'));
        $subzoneId = $request->input('undertake_subzone_id', $request->input('subzone_id'));
        $search = trim((string) $request->input('search', ''));
        $statusFilter = (string) $request->input('status', '');

        $zones = Zone::where(function ($q) use ($orgId) {
            $q->where('org_id_fk', $orgId)->orWhereNull('org_id_fk');
        })->orderBy('id')->get();

        $subzones = Subzone::where(function ($q) use ($orgId) {
            $q->where('org_id_fk', $orgId)->orWhereNull('org_id_fk');
        })
            ->when(!empty($zoneId), function ($q) use ($zoneId) {
                $q->where('zone_id', $zoneId);
            })
            ->orderBy('zone_id')
            ->orderBy('id')
            ->get();

        $meterFilter = function ($q) use ($orgId, $zoneId, $subzoneId, $statusFilter, $search) {
            $q->where('org_id_fk', $orgId);
            if ($statusFilter === 'all') {
                // แสดงทุกสถานะรวมถึง deleted
            } elseif (in_array($statusFilter, ['active', 'inactive', 'deleted'], true)) {
                $q->where('status', $statusFilter);
            } elseif ($search === '') {
                // ค่าเริ่มต้นไม่แสดงมิเตอร์ที่ยกเลิกแล้ว ยกเว้นเมื่อค้นหาข้อมูลย้อนหลัง
                $q->where('status', '!=', 'deleted');
            }
            if (!empty($zoneId)) {
                $q->where('undertake_zone_id', $zoneId);
            }
            if (!empty($subzoneId)) {
                $q->where('undertake_subzone_id', $subzoneId);
            }
        };

        // ดึง User ที่มีมิเตอร์ประปาใน อปท. นี้
        $query = User::where('org_id_fk', $orgId)
            ->whereHas('usermeterinfos', $meterFilter)
            ->with([
                'usermeterinfos' => function ($q) use ($meterFilter) {
                    $meterFilter($q);
                    $q->with(['meter_type', 'undertake_zone', 'undertake_subzone']);
                },
                'user_zone'
            ]);

        // ค้นหาด้วยชื่อ, นามสกุล, เบอร์โทร, บ้านเลขที่ หรือเลขมิเตอร์
        if ($search !== '') {
            $query->where(function ($q) use ($search, $meterFilter) {
                $q->where('firstname', 'like', "%{$search}%")
                    ->orWhere('lastname', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(COALESCE(prefix, ''), COALESCE(firstname, ''), ' ', COALESCE(lastname, '')) LIKE ?", ["%{$search}%"])
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhereHas('usermeterinfos', function ($m) use ($search, $meterFilter) {
                        $meterFilter($m);
                        $m->where(function ($sub) use ($search) {
                            $sub->where('meter_id', 'like', "%{$search}%")
                                ->orWhere('meter_address', 'like', "%{$search}%")
                                ->orWhereRaw("CONCAT('TW-', LPAD(COALESCE(org_id_fk, 1), 3, '0'), '-', LPAD(meter_id, 4, '0')) LIKE ?", ["%{$search}%"])
                                ->orWhere('factory_no', 'like', "%{$search}%");
                        });
                    });
            });
        }

        $members = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        return view('tabwater.members.index', compact('members', 'zones', 'subzones'));
    }
    public function get_subzone_members(Request $request)
    {
        $subzoneId = $request->input('subzone_id');
        $status = $request->input('status'); // 'init' (จดมิเตอร์) หรือ 'invoice' (แก้ไขข้อมูล)

        if (!$subzoneId) {
            return response()->json([
                'code' => 400,
                'message' => 'กรุณาระบุ subzone_id'
            ], 400);
        }

        $subzone = Subzone::find($subzoneId);
        $orgId = $subzone?->org_id_fk ?? getAuthOrgId();
        $activePeriod = InvoicePeriod::where('status', 'active')
            ->when($orgId, fn ($q) => $q->where('org_id_fk', $orgId))
            ->latest('id')
            ->first();

        $invoiceFilter = function ($q) use ($status, $activePeriod) {
            if ($activePeriod) {
                $q->where('inv_period_id_fk', $activePeriod->id);
            }
            if (in_array($status, ['init', 'invoice'], true)) {
                $q->where('status', $status);
            } else {
                $q->whereIn('status', ['init', 'invoice']);
            }
        };

        $members = TwMeterInfos::with([
            'user',
            'meter_type',
            'undertake_zone',
            'tw_invoices' => function ($q) use ($invoiceFilter) {
                $invoiceFilter($q);
                $q->orderByDesc('id');
            },
        ])
            ->whereHas('tw_invoices', $invoiceFilter)
            ->where('undertake_subzone_id', $subzoneId)
            ->where('status', '!=', 'deleted')
            ->get();

        // ดึงยอดค้างชำระจริงของมิเตอร์ทั้งหมดในสายนี้ในครั้งเดียว
        $meterIds = $members->pluck('meter_id')->filter()->values();
        $owesByMeter = $meterIds->isNotEmpty()
            ? TwInvoice::with('invoice_period')
                ->whereIn('meter_id_fk', $meterIds)
                ->where('status', 'owe')
                ->orderBy('inv_period_id_fk', 'asc')
                ->get()
                ->groupBy('meter_id_fk')
            : collect();

        // ผูกกลับใส่คีย์ invoice_currrent_inv_period และ owes เพื่อให้ Frontend คำนวณ + พิมพ์ได้ทันทีโดยไม่ต้องรอเน็ต
        $members->each(function ($member) use ($owesByMeter) {
            $matched = $member->tw_invoices->first();
            if ($matched) {
                $matched->setAttribute('invoice_ref', TwInvoice::formatInvoiceRef($matched));
            }
            $member->setRelation('invoice_currrent_inv_period', $matched);
            $member->unsetRelation('tw_invoices');

            $meterOwes = ($owesByMeter->get($member->meter_id) ?? collect())
                ->where('id', '!=', $matched?->id)
                ->map(fn ($owe) => [
                    'invoice_id' => $owe->id,
                    'invoice_ref' => TwInvoice::formatInvoiceRef($owe),
                    'invoice_period' => $owe->invoice_period?->inv_p_name ?? '-',
                    'totalpaid' => (float) ($owe->totalpaid ?? 0),
                ])
                ->values();
            $member->setAttribute('owes', $meterOwes);
        });

        $meta = $this->buildBillingMeta($orgId, $activePeriod);

        return response()->json([
            'code' => 200,
            'message' => 'ดึงข้อมูลสำเร็จ',
            'data' => $members,
            'meta' => $meta,
        ]);
    }

    /**
     * Summary of find_subzone
     * @param mixed $zone_id
     * @param mixed $subzone_id
     * @return int
     */
    public function find_subzone($zone_id, $subzone_id = 0)
    {
        $resVal = 0;
        if ($zone_id > 0) {
            $subzones = Subzone::where('zone_id', $zone_id)->get('id');
            if (collect($subzones)->isNotEmpty()) {
                foreach ($subzones as $subzone) {
                    $undertake_subzone_id = TwMeterInfos::where('undertake_subzone_id', $subzone->id)
                        ->get()->first();

                    if (collect($undertake_subzone_id)->isNotEmpty()) {
                        $resVal = 1;
                        break;
                    }
                }
            }
        } else {
            $undertake_subzone_id = TwMeterInfos::where('undertake_subzone_id', $subzone_id)->get()->first();
            if (collect($undertake_subzone_id)->isNotEmpty()) {
                $resVal = 1;
            }
        }

        return $resVal;
    }

    /**
     * Summary of edit_invoices
     * @param mixed $meter_id
     * @return \Illuminate\Contracts\View\View
     */
    public function edit_invoices($meter_id)
    {
        $orgId = session('active_org_id') ?? (Auth::check() ? Auth::user()->org_id_fk : null) ?? 1;
        $inv_period = InvoicePeriod::where('status', 'active')->get('id')->first();
        $usermeter_infos = TwMeterInfos::with([
            'user',
            'invoice' => function ($q) {
                $budget_year = BudgetYear::with('invoice_period:id,budgetyear_id')->where('status', 'active')->first();
                if ($budget_year && $budget_year->invoice_period) {
                    $inv_period_lists = collect($budget_year->invoice_period)->pluck('id');
                    if ($inv_period_lists->isNotEmpty()) {
                        $q->whereIn('inv_period_id_fk', $inv_period_lists);
                    }
                }
                return $q->select('*')->orderBy('id', 'asc');
            },
            'invoice.invoice_period',
            'invoice.tw_acc_transactions',
        ])->where('meter_id', $meter_id)->first();

        if (!$usermeter_infos) {
            return redirect()->route('tabwater.members.index')
                ->with('error', "ไม่พบข้อมูลมิเตอร์ ID #{$meter_id} ในองค์กรปัจจุบัน กรุณาเลือกรายชื่อผู้ใช้น้ำประปาจากตารางด้านล่าง");
        }

        $org = Organization::find($orgId);
        $activeWorkflow = null;
        if ($org && !empty($org->tabwater_adjust_workflow_id)) {
            $activeWorkflow = \App\Models\ApprovalWorkflow::with(['steps' => function ($q) {
                $q->orderBy('step_order', 'asc')->with('specificUser');
            }])->where('id', $org->tabwater_adjust_workflow_id)->where('is_active', 1)->first();
        }
        if (!$activeWorkflow) {
            $activeWorkflow = \App\Models\ApprovalWorkflow::with(['steps' => function ($q) {
                $q->orderBy('step_order', 'asc')->with('specificUser');
            }])->where('org_id_fk', $orgId)->where('is_active', 1)->first();
        }

        $adjustmentRequests = \App\Models\Tabwater\TwInvoiceAdjustmentRequest::with(['requester', 'approvalSteps.approver'])
            ->where('meter_id_fk', $meter_id)
            ->orderBy('id', 'desc')
            ->get();

        return view('tabwater.usermeter_infos.index', compact('usermeter_infos', 'activeWorkflow', 'adjustmentRequests'));
    }
public function exportExcel(Request $request)
{
    $fileName = 'รายชื่อผู้ใช้น้ำประปา_' . date('Ymd_His') . '.xlsx';
    return FacadesExcel::download(new TabWaterMembersExport($request), $fileName);
}
    public function meter_records(Request $request)
    {
        // 1. Validate ข้อมูลที่ส่งมาจาก Client
        $validator = Validator::make($request->all(), [
            'invoice_id' => 'required|exists:tw_invoice,id', // 🟢 เช็กชื่อตารางให้ถูกต้อง (tw_invoices หรือ tw_invoice)
            'meter_id' => 'nullable',
            'current_reading' => 'required|numeric|min:0',
            'inv_period_id_fk' => 'nullable',
        ], [
            'invoice_id.required' => 'กรุณาระบุรหัสใบแจ้งหนี้ (Invoice ID)',
            'invoice_id.exists' => 'ไม่พบข้อมูลใบแจ้งหนี้ในระบบ',
            'current_reading.required' => 'กรุณากรอกเลขมิเตอร์ครั้งนี้',
            'current_reading.numeric' => 'เลขมิเตอร์ต้องเป็นตัวเลขเท่านั้น',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $invoiceId = $request->input('invoice_id');
            $currentReading = (int) $request->input('current_reading');
            $recorderId = $request->input('recorder_id') ?: Auth::id();
            $recordedAt = $request->filled('recorded_at') ? Carbon::parse($request->input('recorded_at')) : now();

            $invoice = TwInvoice::find($invoiceId);
            if (!$invoice) {
                DB::rollBack();
                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => 'ไม่พบรายการใบแจ้งหนี้ที่ระบุ'
                ], 404);
            }

            if (!in_array($invoice->status, ['init', 'invoice'], true)) {
                DB::rollBack();
                return response()->json([
                    'code' => 400,
                    'status' => 'error',
                    'message' => 'ไม่สามารถแก้ไขได้ เนื่องจากใบแจ้งหนี้นี้ชำระเงินหรือยกเลิกไปแล้ว'
                ], 400);
            }

            $meter = TwMeterInfos::where('meter_id', $invoice->meter_id_fk)
                ->orWhere('id', $invoice->meter_id_fk)
                ->first();

            if (!$meter) {
                DB::rollBack();
                return response()->json([
                    'code' => 404,
                    'status' => 'error',
                    'message' => 'ไม่พบข้อมูลมิเตอร์ที่เชื่อมโยงกับใบแจ้งหนี้นี้'
                ], 404);
            }

            $lastMeter = (int) $invoice->lastmeter;
            if ($currentReading < $lastMeter) {
                DB::rollBack();
                return response()->json([
                    'code' => 422,
                    'status' => 'error',
                    'message' => "เลขมิเตอร์ใหม่ ({$currentReading}) ต้องไม่น้อยกว่าเลขมิเตอร์ครั้งก่อน ({$lastMeter})"
                ], 422);
            }

            $meterPhotoBase64 = $request->input('meter_photo_base64');
            $calc = $this->applyMeterReadingToInvoice($invoice, $meter, $currentReading, $recorderId, $recordedAt, $meterPhotoBase64);

            DB::commit();

            // ดึงยอดค้างชำระจริงเฉพาะมิเตอร์นี้
            $oweLists = TwInvoice::with('invoice_period')
                ->where('meter_id_fk', $invoice->meter_id_fk)
                ->where('status', 'owe')
                ->where('id', '!=', $invoice->id)
                ->orderBy('inv_period_id_fk', 'asc')
                ->get();

            $owePaidSum = 0.0;
            $owes = [];
            foreach ($oweLists as $owe) {
                $oweAmount = (float) ($owe->totalpaid ?? 0);
                $owePaidSum += $oweAmount;
                $owes[] = [
                    'invoice_id' => $owe->id,
                    'invoice_ref' => TwInvoice::formatInvoiceRef($owe),
                    'invoice_period' => $owe->invoice_period?->inv_p_name ?? '-',
                    'totalpaid' => $oweAmount,
                ];
            }

            $netPaid = round($calc['totalpaid'] + $owePaidSum, 2);
            $recordedAtFinal = $calc['recorded_at'];
            $expireDate = $this->resolveExpireDate($recordedAtFinal, $invoice->invoice_period);

            $meter->loadMissing([
                'user',
                'undertake_zone',
                'organization.orgType',
                'organization.zones',
                'organization.tambons',
                'organization.districts',
                'organization.provinces',
            ]);
            $org = $meter->organization;
            $qrData = $this->buildInvoiceQrData($org, $meter, $invoice, $netPaid);

            $userFullName = trim(
                ($meter->user?->prefix ?? '')
                . ($meter->user?->firstname ?? '')
                . ' '
                . ($meter->user?->lastname ?? '')
            );

            return response()->json([
                'code' => 200,
                'status' => 'success',
                'message' => 'บันทึกข้อมูลและออกใบแจ้งหนี้เรียบร้อยแล้ว',
                'data' => [
                    'user' => [
                        'name'    => $userFullName !== '' ? $userFullName : '-',
                        'address' => $meter->meter_address ?? '',
                        'zone'    => $meter->undertake_zone?->zone_name ?? '',
                        'subname' => $meter->submeter_name ?? '',
                    ],
                    'owes' => $owes,
                    'org' => $this->formatOrgPayload($org),
                    'qr'                => $qrData,
                    'owe_paid_sum'      => round($owePaidSum, 2),
                    'invoice_id'        => $invoice->id,
                    'invoice_ref'       => TwInvoice::formatInvoiceRef($invoice),
                    'inv_no'            => $invoice->full_inv_no,
                    'inv_period_name'   => $invoice->invoice_period?->inv_p_name ?? '-',
                    'recorded_at'       => $recordedAtFinal->toIso8601String(),
                    'expire_date'       => $expireDate,
                    'meternumber'       => $meter->meternumber,
                    'meter_id'          => $meter->meter_id ?? $meter->id,
                    'lastmeter'         => $lastMeter,
                    'currentmeter'      => $currentReading,
                    'water_used'        => $calc['water_used'],
                    'paid'              => round($calc['paid'], 2),
                    'reserve_meter'     => round($calc['reserve_meter'], 2),
                    'vat'               => round($calc['vat'], 2),
                    'totalpaid'         => round($calc['totalpaid'], 2),
                    'status'            => $invoice->status,
                    'net_paid'          => $netPaid,
                    'meter_photo_url'   => ($invoice->meter_photo_url && $invoice->meter_photo_url !== 'complete') ? asset($invoice->meter_photo_url) : $invoice->meter_photo_url,
                ]
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'code' => 500,
                'status' => 'error',
                'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ดึงชุดข้อมูลทั้งหมดของ Staff (สายจด, รายชื่อผู้ใช้น้ำ, ค้างชำระ, อัตราค่าน้ำ, ข้อมูล Org/QR) สำหรับโหมด Offline
     */
    public function get_offline_bundle(Request $request)
    {
        $staffId = $request->input('staff_id') ?: Auth::id();
        $orgId = $request->input('org_id_fk') ?: getAuthOrgId();

        if (empty($staffId) || empty($orgId)) {
            return response()->json([
                'code' => 400,
                'message' => 'ข้อมูลไม่ครบถ้วน (ต้องการ staff_id และ org_id_fk)'
            ], 400);
        }

        $staff = Staff::where('id', $staffId)
            ->where('org_id_fk', $orgId)
            ->where('deleted', '0')
            ->first();

        if (!$staff) {
            return response()->json([
                'code' => 404,
                'message' => 'ไม่พบข้อมูลสิทธิ์เจ้าหน้าที่ในองค์กรนี้'
            ], 404);
        }

        $activePeriod = InvoicePeriod::where('status', 'active')
            ->where('org_id_fk', $orgId)
            ->latest('id')
            ->first();

        $undertakerSubzones = UndertakerSubzone::where('twman_id', $staff->id)
            ->with(['subzone.zone'])
            ->get();

        $subzoneIds = $undertakerSubzones->pluck('subzone_id')->filter()->unique()->values();

        $allMembers = $subzoneIds->isNotEmpty()
            ? TwMeterInfos::with([
                'user:id,prefix,firstname,lastname',
                'meter_type:id,meter_type_name',
                'undertake_zone:id,zone_name',
                'tw_invoices' => function ($q) use ($activePeriod) {
                    if ($activePeriod) {
                        $q->where('inv_period_id_fk', $activePeriod->id);
                    }
                    $q->whereIn('status', ['init', 'invoice', 'paid'])->orderByDesc('id');
                },
            ])
                ->whereIn('undertake_subzone_id', $subzoneIds)
                ->where('status', '!=', 'deleted')
                ->get()
            : collect();

        $meterIds = $allMembers->pluck('meter_id')->filter()->unique()->values();
        $owesByMeter = $meterIds->isNotEmpty()
            ? TwInvoice::with('invoice_period:id,inv_p_name')
                ->whereIn('meter_id_fk', $meterIds)
                ->where('status', 'owe')
                ->orderBy('inv_period_id_fk', 'asc')
                ->get()
                ->groupBy('meter_id_fk')
            : collect();

        $membersBySubzone = [];
        foreach ($allMembers as $member) {
            $currInv = $member->tw_invoices->first();
            $member->unsetRelation('tw_invoices');

            if (!$currInv) {
                continue;
            }

            $memberOwes = ($owesByMeter->get($member->meter_id) ?? collect())
                ->where('id', '!=', $currInv->id)
                ->map(fn ($owe) => [
                    'invoice_id' => $owe->id,
                    'invoice_ref' => TwInvoice::formatInvoiceRef($owe),
                    'invoice_period' => $owe->invoice_period?->inv_p_name ?? '-',
                    'totalpaid' => (float) ($owe->totalpaid ?? 0),
                ])
                ->values();

            $currInv->setAttribute('invoice_ref', TwInvoice::formatInvoiceRef($currInv));
            $member->setRelation('invoice_currrent_inv_period', $currInv);
            $member->setAttribute('owes', $memberOwes);

            $szId = (string) $member->undertake_subzone_id;
            $membersBySubzone[$szId][] = $member;
        }

        foreach ($undertakerSubzones as $item) {
            $szMembers = collect($membersBySubzone[(string) $item->subzone_id] ?? []);
            $item->members = TwMeterInfos::where('undertake_subzone_id', $item->subzone_id)
                ->where('status', '!=', 'deleted')
                ->count();
            $item->members_status_init = $szMembers->filter(fn ($m) => $m->invoice_currrent_inv_period?->status === 'init')->count();
            $item->members_status_invoice = $szMembers->filter(fn ($m) => $m->invoice_currrent_inv_period?->status === 'invoice')->count();
            $item->members_status_paid = $szMembers->filter(fn ($m) => $m->invoice_currrent_inv_period?->status === 'paid')->count();
        }

        $meta = $this->buildBillingMeta($orgId, $activePeriod);

        return response()->json([
            'code' => 200,
            'message' => 'โหลดข้อมูล Offline สำเร็จ',
            'data' => array_merge($meta, [
                'downloaded_at' => now()->toIso8601String(),
                'undertaker_subzone' => $undertakerSubzones,
                'members_by_subzone' => $membersBySubzone,
            ]),
        ]);
    }

    /**
     * รับข้อมูลที่จดไว้ระหว่าง Offline มาอัปโหลดลง Server แบบชุดเดียว
     */
    public function sync_offline_records(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'records' => 'required|array|min:1',
            'records.*.invoice_id' => 'required|integer',
            'records.*.current_reading' => 'required|numeric|min:0',
            'records.*.recorded_at' => 'nullable|string',
            'records.*.recorder_id' => 'nullable|integer',
            'records.*.meter_photo_base64' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $synced = [];
        $failed = [];
        $fallbackRecorderId = Auth::id();

        foreach ($request->input('records') as $rec) {
            $invoiceId = (int) $rec['invoice_id'];
            $currentReading = (int) $rec['current_reading'];
            $recorderId = !empty($rec['recorder_id']) ? (int) $rec['recorder_id'] : $fallbackRecorderId;
            $recordedAt = !empty($rec['recorded_at']) ? Carbon::parse($rec['recorded_at']) : now();

            try {
                DB::beginTransaction();

                $invoice = TwInvoice::find($invoiceId);
                if (!$invoice) {
                    DB::rollBack();
                    $failed[] = ['invoice_id' => $invoiceId, 'reason' => 'ไม่พบใบแจ้งหนี้'];
                    continue;
                }

                if (!in_array($invoice->status, ['init', 'invoice'], true)) {
                    DB::rollBack();
                    $failed[] = ['invoice_id' => $invoiceId, 'reason' => 'บิลถูกชำระหรือยกเลิกไปแล้ว'];
                    continue;
                }

                $meter = TwMeterInfos::where('meter_id', $invoice->meter_id_fk)
                    ->orWhere('id', $invoice->meter_id_fk)
                    ->first();
                if (!$meter) {
                    DB::rollBack();
                    $failed[] = ['invoice_id' => $invoiceId, 'reason' => 'ไม่พบข้อมูลมิเตอร์'];
                    continue;
                }

                if ($currentReading < (int) $invoice->lastmeter) {
                    DB::rollBack();
                    $failed[] = ['invoice_id' => $invoiceId, 'reason' => 'เลขมิเตอร์น้อยกว่าครั้งก่อน'];
                    continue;
                }

                $this->applyMeterReadingToInvoice(
                    $invoice,
                    $meter,
                    $currentReading,
                    $recorderId,
                    $recordedAt,
                    $rec['meter_photo_base64'] ?? null
                );
                DB::commit();
                $synced[] = $invoiceId;
            } catch (\Throwable $e) {
                DB::rollBack();
                $failed[] = ['invoice_id' => $invoiceId, 'reason' => $e->getMessage()];
            }
        }

        return response()->json([
            'code' => 200,
            'status' => 'success',
            'synced' => $synced,
            'failed' => $failed,
            'message' => sprintf('ซิงก์สำเร็จ %d รายการ%s', count($synced), count($failed) > 0 ? ', ไม่สำเร็จ ' . count($failed) . ' รายการ' : ''),
        ]);
    }

    /**
     * ฟังก์ชันคำนวณและบันทึกเลขมิเตอร์ลง TwInvoice + TwMeterInfos ร่วมกัน (ใช้ทั้ง Online และ Offline Sync)
     */
    /**
     * คำนวณค่าน้ำ, ค่ารักษามิเตอร์, VAT และยอดรวมสุทธิตามเรทองค์กรของมิเตอร์นี้ (ใช้ร่วมกันทั้งตอนจดมิเตอร์และตอนขอปรับปรุงบิล)
     */
    public static function calculateChargesForReading(TwMeterInfos $meter, int $lastMeter, int $currentReading): array
    {
        $waterUsed = max(0, $currentReading - $lastMeter);

        $rateConfig = MeterTypeRateConfig::where('meter_type_id_fk', $meter->metertype_id)
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->first();

        $waterCharge = 0.0;
        $reserveMeter = 0.0;
        $vatPercent = 0.0;

        if ($rateConfig) {
            $minUsageCharge = (float) ($rateConfig->min_usage_charge ?? 0);
            $vatPercent = (float) ($rateConfig->vat ?? 0);

            if (!empty($rateConfig->charge_min_only_zero_use) && (int) $rateConfig->charge_min_only_zero_use === 1) {
                $reserveMeter = ($waterUsed === 0) ? $minUsageCharge : 0.0;
            } else {
                $reserveMeter = $minUsageCharge;
            }

            if ((int) $rateConfig->pricing_type_id === 1) {
                $fixedRate = (float) ($rateConfig->fixed_rate_per_unit ?? 0);
                $waterCharge = $waterUsed * $fixedRate;
            } else {
                $calcType = (int) ($rateConfig->tier_calculation_type ?? 1);

                if ($calcType === 2) {
                    $tier = MeterTypeRateTier::where('meter_type_rate_config_id', $rateConfig->id)
                        ->where('min_units', '<=', $waterUsed)
                        ->where(function ($q) use ($waterUsed) {
                            $q->where('max_units', '>=', $waterUsed)
                                ->orWhereNull('max_units');
                        })
                        ->first();

                    if ($tier) {
                        $waterCharge = $waterUsed * (float) $tier->rate_per_unit;
                    } else {
                        $firstTier = MeterTypeRateTier::where('meter_type_rate_config_id', $rateConfig->id)
                            ->orderBy('tier_order', 'asc')
                            ->first();
                        $ratePerUnit = $firstTier ? (float) $firstTier->rate_per_unit : 0.0;
                        $waterCharge = $waterUsed * $ratePerUnit;
                    }
                } else {
                    $tiers = MeterTypeRateTier::where('meter_type_rate_config_id', $rateConfig->id)
                        ->orderBy('tier_order', 'asc')
                        ->get();

                    $remainingUnits = $waterUsed;
                    foreach ($tiers as $tier) {
                        if ($remainingUnits <= 0) {
                            break;
                        }

                        $minUnits = (int) $tier->min_units;
                        $maxUnits = $tier->max_units !== null ? (int) $tier->max_units : PHP_INT_MAX;
                        $ratePerUnit = (float) $tier->rate_per_unit;

                        $tierCapacity = ($minUnits === 0) ? ($maxUnits - $minUnits) : ($maxUnits - $minUnits + 1);
                        $unitsInTier = min($remainingUnits, $tierCapacity);

                        $waterCharge += ($unitsInTier * $ratePerUnit);
                        $remainingUnits -= $unitsInTier;
                    }
                }
            }
        }

        $subtotal = $waterCharge + $reserveMeter;
        $vatAmount = round(($subtotal * $vatPercent) / 100, 2);
        $totalPaid = round($subtotal + $vatAmount, 2);

        return [
            'water_used'    => $waterUsed,
            'paid'          => round($waterCharge, 2),
            'reserve_meter' => round($reserveMeter, 2),
            'vat'           => $vatAmount,
            'totalpaid'     => $totalPaid,
        ];
    }

    private function applyMeterReadingToInvoice(TwInvoice $invoice, TwMeterInfos $meter, int $currentReading, ?int $recorderId, ?Carbon $recordedAt = null, ?string $meterPhotoBase64 = null): array
    {
        $calc = self::calculateChargesForReading($meter, (int) $invoice->lastmeter, $currentReading);
        $recordedTimestamp = $recordedAt ?: now();

        $invoice->currentmeter      = $currentReading;
        $invoice->water_used        = $calc['water_used'];
        $invoice->reserve_meter     = $calc['reserve_meter'];
        $invoice->vat               = $calc['vat'];
        $invoice->totalpaid         = $calc['totalpaid'];
        $invoice->paid              = $calc['paid'];
        $invoice->recorder_id       = $recorderId;
        $invoice->meter_recorded_at = $recordedTimestamp;
        if (!empty($meterPhotoBase64) && Schema::hasColumn($invoice->getTable(), 'meter_photo_url')) {
            $storedPath = MeterEvidenceService::storeBase64Evidence($invoice, $meterPhotoBase64);
            if ($storedPath !== null) {
                $invoice->meter_photo_url = $storedPath;
            }
        }
        $invoice->status            = 'invoice';
        $invoice->updated_at        = now();
        $invoice->save();

        $meter->last_meter_recording = $currentReading;
        $meter->recorder_id = $recorderId;
        $meter->save();

        return array_merge($calc, [
            'recorded_at' => $recordedTimestamp,
        ]);
    }

    private function resolveExpireDate(Carbon $recordedAt, $invoicePeriod = null): string
    {
        $expireDays = $this->getPaymentExpireDays();
        if ($expireDays > 0) {
            return $recordedAt->copy()->addDays($expireDays)->format('Y-m-d');
        }
        if ($invoicePeriod && !empty($invoicePeriod->enddate)) {
            return Carbon::parse($invoicePeriod->enddate)->format('Y-m-d');
        }
        return $recordedAt->copy()->addDays(15)->format('Y-m-d');
    }

    private function getPaymentExpireDays(?int $orgId = null): int
    {
        $resolvedOrgId = $orgId ?: (function_exists('getAuthOrgId') ? (int) getAuthOrgId() : (int) (Auth::user()?->org_id_fk ?? 1));
        $orgDays = Organization::on('envsogo_main')->where('id', $resolvedOrgId)->value('payment_expired_days');
        if ($orgDays !== null) {
            return max(0, (int) $orgDays);
        }
        if (Schema::hasTable('settings')) {
            $val = Setting::where('name', 'payment_expired_date')->value('values');
            return is_numeric($val) && (int) $val > 0 ? (int) $val : 0;
        }
        return 0;
    }

    private function formatOrgPayload($org): array
    {
        return [
            'name'      => trim(($org?->orgType?->name ?? '') . ($org?->org_name ?? '')),
            'dept_name' => $org?->org_dept_name ?? '',
            'address'   => $org?->org_address ?? '',
            'zone'      => $org?->zones?->zone_name ?? '',
            'tambon'    => $org?->tambons?->tambon_name ?? '',
            'district'  => $org?->districts?->district_name ?? '',
            'province'  => $org?->provinces?->province_name ?? '',
            'phone'     => $org?->org_phone ?: ($org?->org_dept_phone ?? ''),
            'zipcode'   => $org?->org_zipcode ?? '',
            'logo_img'  => $org?->org_logo_img ?? '',
        ];
    }

    private function buildBillingMeta($orgId, $activePeriod): array
    {
        $org = $orgId
            ? Organization::on('envsogo_main')
                ->with(['orgType', 'zones', 'tambons', 'districts', 'provinces'])
                ->find($orgId)
            : null;

        $rateConfigs = MeterTypeRateConfig::with('Ratetiers')
            ->where('is_active', 1)
            ->orderBy('id', 'desc')
            ->get()
            ->unique('meter_type_id_fk')
            ->mapWithKeys(function ($cfg) {
                return [
                    (string) $cfg->meter_type_id_fk => [
                        'id' => $cfg->id,
                        'pricing_type_id' => (int) $cfg->pricing_type_id,
                        'tier_calculation_type' => (int) ($cfg->tier_calculation_type ?? 1),
                        'fixed_rate_per_unit' => (float) ($cfg->fixed_rate_per_unit ?? 0),
                        'min_usage_charge' => (float) ($cfg->min_usage_charge ?? 0),
                        'charge_min_only_zero_use' => (int) ($cfg->charge_min_only_zero_use ?? 0),
                        'vat' => (float) ($cfg->vat ?? 0),
                        'tiers' => $cfg->Ratetiers->map(fn ($t) => [
                            'min_units' => (int) $t->min_units,
                            'max_units' => $t->max_units !== null ? (int) $t->max_units : null,
                            'rate_per_unit' => (float) $t->rate_per_unit,
                            'tier_order' => (int) $t->tier_order,
                        ])->values()->all(),
                    ],
                ];
            });

        return [
            'org' => $this->formatOrgPayload($org),
            'qr_config' => PaymentQrBuilder::orgConfigArray($org),
            'invoice_period' => $activePeriod ? [
                'id' => $activePeriod->id,
                'inv_p_name' => $activePeriod->inv_p_name,
                'budgetyear_name' => $activePeriod->budgetyear?->budgetyear_name ?? '',
                'enddate' => $activePeriod->enddate,
            ] : null,
            'expire_days' => $this->getPaymentExpireDays($orgId ? (int) $orgId : null),
            'rate_configs' => $rateConfigs,
        ];
    }

    /**
     * สร้างข้อมูล QR Code ตามการตั้งค่าของแต่ละองค์กร (รองรับ PromptPay, Bill Payment, Bank Format, รูปภาพ)
     */
    private function buildInvoiceQrData($org, $meter, TwInvoice $invoice, float $netPaid): array
    {
        return PaymentQrBuilder::buildFromOrganization($org, [
            'meter_id'        => $meter->meter_id ?? $meter->id ?? '0',
            'meternumber'     => $meter->meternumber ?? '',
            'user_id'         => $meter->user_id ?? ($invoice->tw_meter_infos->user_id ?? ''),
            'id_card'         => $meter->user->id_card ?? '',
            'invoice_id'      => $invoice->id,
            'acc_trans_id_fk' => $invoice->acc_trans_id_fk ?? $invoice->id,
            'inv_no'          => $invoice->inv_no ?? $invoice->id,
            'inv_period_id'   => $invoice->inv_period_id_fk ?? '',
        ], $netPaid);
    }



    // 1. หน้าแสดงฟอร์มดึงรายชื่อ Master Users ที่ยังไม่มีมิเตอร์ประปา
    public function create(Request $request)
    {
        $orgId = getAuthOrgId();
        $zones = Zone::where('org_id_fk', $orgId)->orWhereNull('org_id_fk')->get();
        $meterTypes = TwMeterType::all();

        // ดึงเฉพาะ Master Users ใน Org ที่ยังไม่ได้เป็นสมาชิกผู้ใช้น้ำประปา (ยังไม่มีมิเตอร์ใน tw_meter_infos)
        // กรณีเป็นสมาชิกอยู่แล้วและต้องการขอติดตั้งมิเตอร์เพิ่ม ให้ใช้เมนู "เพิ่มมิเตอร์ใหม่" ของสมาชิกรายนั้นแทน
        $query = User::where('org_id_fk', $orgId)
            ->whereDoesntHave('usermeterinfos', function ($q) use ($orgId) {
                $q->where('org_id_fk', $orgId)->where('status', '!=', 'deleted');
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%{$search}%")
                    ->orWhere('lastname', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('id_card', 'like', "%{$search}%");
            });
        }

        if ($request->filled('zone_id')) {
            $query->where('zone_id', $request->zone_id);
        }

        $availableUsers = $query->paginate(20);

        return view('tabwater.members.create', compact('availableUsers', 'zones', 'meterTypes'));
    }

    // 2. ฟังก์ชันรับค่าเพิ่มผู้ใช้น้ำแบบ Bulk จากรายชื่อในตารางหลัก (users) บันทึกลงตาราง tw_meter_infos
    public function bulkStore(Request $request)
    {
        $request->validate([
            'user_ids' => 'required|array',
            'factory_no' => 'nullable|array',
            'last_meter_recording' => 'nullable|array',
            'metertype_id' => 'nullable|array',
            'undertake_zone_id' => 'nullable|array',
        ]);

        $orgId = getAuthOrgId();
        $userService = app(\App\Services\UserService::class);

        DB::beginTransaction();
        try {
            foreach ($request->user_ids as $userId) {
                // ดึงเฉพาะ User จากตารางหลัก (users) ที่สังกัดองค์กรนี้เท่านั้น และยังไม่ได้เป็นสมาชิกประปา
                $user = User::where('org_id_fk', $orgId)->find($userId);
                if (!$user) continue;

                $alreadyMember = TwMeterInfos::where('org_id_fk', $orgId)
                    ->where('user_id', $user->id)
                    ->where('status', '!=', 'deleted')
                    ->exists();
                if ($alreadyMember) continue;

                $targetZoneId = (int) ($request->undertake_zone_id[$userId] ?? $user->zone_id);
                $nextMeterNo = $this->getNextMeterId((int) $orgId, $user, $targetZoneId);

                $userService->registerToTabwater($user, [
                    'meter_id'             => $nextMeterNo,
                    'factory_no'           => $request->factory_no[$userId] ?? null,
                    'last_meter_recording' => $request->last_meter_recording[$userId] ?? 0,
                    'meter_address'        => $user->address,
                    'undertake_zone_id'    => $request->undertake_zone_id[$userId] ?? $user->zone_id,
                    'undertake_subzone_id' => $user->subzone_id ?? null,
                    'metertype_id'         => $request->metertype_id[$userId] ?? 1,
                    'acceptance_date'      => now(),
                    'status'               => 'active',
                ]);
            }

            DB::commit();
            return redirect()->route('tabwater.members.index')
                ->with('success', 'ลงทะเบียนผู้ใช้น้ำประปาจากตารางผู้ใช้งานหลักเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    /**
     * ยกเลิกมิเตอร์แบบ Soft Delete โดยเปลี่ยน status เป็น deleted ทั้งใน tw_meter_infos และ tw_invoice (บิลที่ยังไม่ชำระ)
     * เพื่อคงแถวข้อมูลไว้สำหรับการค้นหาย้อนหลังและประวัติใบเสร็จรับเงินที่ชำระแล้ว
     */
    private function markMeterAsDeleted(TwMeterInfos $meter, int $orgId): void
    {
        TwMeterInfos::softDeleteMeter((int) $meter->meter_id, $orgId, false);
    }

    public function destroy($id)
    {
        $orgId = (int) getAuthOrgId();
        $meter = TwMeterInfos::where('org_id_fk', $orgId)->where('meter_id', $id)->firstOrFail();

        DB::beginTransaction();
        try {
            $this->markMeterAsDeleted($meter, $orgId);

            DB::commit();
            return redirect()->route('tabwater.members.index')
                ->with('success', 'ยกเลิกมิเตอร์ประปาเรียบร้อยแล้ว (เปลี่ยนสถานะเป็น deleted โดยยังคงข้อมูลย้อนหลังไว้ในระบบ)');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'เกิดข้อผิดพลาดในการยกเลิกมิเตอร์: ' . $e->getMessage());
        }
    }

    /**
     * คำนวณเลข meter_id ถัดไป
     * - กรณีทั่วไป: ใช้ค่า max(meter_id) ของทั้งองค์กร + 1
     * - กรณี org_id_fk == 4: หาค่า meter_id สุดท้าย (max) ตาม undertake_zone_id ของ member แล้ว + 1
     */
    private function getNextMeterId(int $orgId, User $user, ?int $undertakeZoneId = null): int
    {
        if ((int) $orgId === 4) {
            $zoneId = $undertakeZoneId;

            if (!$zoneId) {
                $zoneId = TwMeterInfos::where('org_id_fk', $orgId)
                    ->where('user_id', $user->id)
                    ->orderBy('meter_id', 'desc')
                    ->value('undertake_zone_id') ?? $user->zone_id;
            }

            if ($zoneId) {
                $maxInZone = (int) (TwMeterInfos::where('org_id_fk', $orgId)
                    ->where('undertake_zone_id', $zoneId)
                    ->max('meter_id') ?? 0);

                if ($maxInZone > 0) {
                    return $maxInZone + 1;
                }
            }
        }

        $maxMeterNo = (int) (TwMeterInfos::where('org_id_fk', $orgId)->max('meter_id') ?? 0);
        return $maxMeterNo + 1;
    }

    public function addMeter($userId)
    {
        $orgId = (int) getAuthOrgId();
        $user = User::where('org_id_fk', $orgId)->findOrFail($userId);
        $zones = Zone::where('org_id_fk', $orgId)->orWhereNull('org_id_fk')->get();
        $meterTypes = TwMeterType::all();

        $memberUndertakeZoneId = TwMeterInfos::where('org_id_fk', $orgId)
            ->where('user_id', $user->id)
            ->orderBy('meter_id', 'desc')
            ->value('undertake_zone_id') ?? $user->zone_id;

        $meterNo = $this->getNextMeterId($orgId, $user, $memberUndertakeZoneId ? (int) $memberUndertakeZoneId : null);

        return view('tabwater.members.add_meter', compact('user', 'zones', 'meterTypes', 'meterNo', 'memberUndertakeZoneId'));
    }

    public function storeAdditionalMeter(Request $request, $userId)
    {
        $request->validate([
            'factory_no' => 'nullable|string',
            'last_meter_recording' => 'required|numeric|min:0',
            'metertype_id' => 'required|exists:tw_meter_types,id',
            'undertake_zone_id' => 'required|exists:zones,id',
            'meter_address' => 'nullable|string',
            'submeter_name' => 'nullable|string',

        ]);

        $orgId = getAuthOrgId();
        $user = User::where('org_id_fk', $orgId)->findOrFail($userId);

        DB::beginTransaction();
        try {
            // Auto Run เลข meter_id ถัดไป (ถ้า org_id_fk == 4 จะนับ max เฉพาะในกลุ่ม meter_id ของ user เช่น 70..)
            $nextMeterNo = $this->getNextMeterId((int) $orgId, $user, (int) $request->undertake_zone_id);

            $meter = TwMeterInfos::create([
                'meter_id'             => $nextMeterNo,
                'org_id_fk'            => $orgId,
                'user_id'              => $user->id,
                'factory_no'           => $request->factory_no,
                'last_meter_recording' => $request->last_meter_recording ?? 0,
                'meter_address'        => $request->meter_address ?? $user->address,
                'undertake_zone_id'    => $request->undertake_zone_id,
                'undertake_subzone_id' => $user->subzone_id ?? null,
                'submeter_name'        => $request->submeter_name ?? null,
                'metertype_id'         => $request->metertype_id,
                'acceptance_date'      => now(),
                'status'               => 'active',
                'recorder_id'          => Auth::id(),
            ]);

            DB::commit();
            return redirect()->route('tabwater.members.index')
                ->with('success', "เพิ่มมิเตอร์ใหม่ให้กับคุณ {$user->firstname} เรียบร้อยแล้ว (เลขมิเตอร์: {$meter->meternumber})");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
        }
    }

    public function edit($id)
{
    $orgId = getAuthOrgId();
    // ดึงข้อมูลมิเตอร์พร้อมข้อมูล User และสัมพันธ์ที่เกี่ยวข้อง
    $meter = TwMeterInfos::with(['user', 'meter_type', 'undertake_zone'])
        ->where('org_id_fk', $orgId)
        ->where('meter_id', $id)
        ->firstOrFail();

    $zones = Zone::where('org_id_fk', $orgId)->orWhereNull('org_id_fk')->get();
    $meterTypes = TwMeterType::all();

    return view('tabwater.members.edit', compact('meter', 'zones', 'meterTypes'));
}

public function update(Request $request, $id)
{
    $request->validate([
        'factory_no' => 'nullable|string',
        'last_meter_recording' => 'required|numeric|min:0',
        'metertype_id' => 'required|exists:tw_meter_types,id',
        'undertake_zone_id' => 'required|exists:zones,id',
        'meter_address' => 'nullable|string',
        'acceptance_date' => 'nullable|string|max:20',
        'status' => 'required|in:active,inactive,deleted',
    ]);

    $orgId = (int) getAuthOrgId();
    $meter = TwMeterInfos::where('org_id_fk', $orgId)->where('meter_id', $id)->firstOrFail();

    $acceptanceDateEng = $meter->acceptance_date;
    if ($request->filled('acceptance_date')) {
        $rawAcc = trim((string) $request->input('acceptance_date'));
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $rawAcc, $m)) {
            $year = (int) $m[3];
            if ($year > 2400) {
                $year -= 543;
            }
            $acceptanceDateEng = sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[1]);
        } elseif (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $rawAcc, $m)) {
            $year = (int) $m[1];
            if ($year > 2400) {
                $year -= 543;
            }
            $acceptanceDateEng = sprintf('%04d-%02d-%02d', $year, (int) $m[2], (int) $m[3]);
        }
    }

    DB::beginTransaction();
    try {
        $meter->update([
            'factory_no'           => $request->factory_no,
            'submeter_name'        => $request->submeter_name,
            'last_meter_recording' => $request->last_meter_recording,
            'metertype_id'         => $request->metertype_id,
            'undertake_zone_id'    => $request->undertake_zone_id,
            'meter_address'        => $request->meter_address,
            'acceptance_date'      => $acceptanceDateEng,
            'status'               => $request->status,
        ]);

        if ($request->status === 'deleted') {
            $this->markMeterAsDeleted($meter, $orgId);
        }

        DB::commit();
        return redirect()->route('tabwater.members.index')
            ->with('success', 'อัปเดตข้อมูลมิเตอร์เรียบร้อยแล้ว');

    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->back()
            ->with('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล: ' . $e->getMessage());
    }
}
}
