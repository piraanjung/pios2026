<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\OrganizationSignatory;
use App\Models\Admin\Subzone;
use App\Models\Admin\Zone;
use App\Models\Tabwater\InvoicePeriod;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwOwePaperBatch;
use App\Services\DocumentSignatoryService;
use App\Services\OwePaperWorkflowService;
use App\Support\OrgPrintHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OwePaperController extends Controller
{
    public function __construct(protected OwePaperWorkflowService $owePaperService)
    {
    }

    public function index(Request $request)
    {
        $orgId = (int) (Auth::user()->org_id_fk ?? 1);

        $zones = Zone::when($orgId, fn ($q) => $q->where('org_id_fk', $orgId))->orderBy('id')->get();
        if ($zones->isEmpty()) {
            $zones = Zone::orderBy('id')->get();
        }

        $subzones = Subzone::when($orgId, fn ($q) => $q->where('org_id_fk', $orgId))->orderBy('zone_id')->orderBy('id')->get();
        if ($subzones->isEmpty()) {
            $subzones = Subzone::orderBy('zone_id')->orderBy('id')->get();
        }

        $invoice_period = InvoicePeriod::where('status', 'active')
            ->when($orgId, fn ($q) => $q->where('org_id_fk', $orgId))
            ->first();

        $zone_id_selected = $request->get('zone_id', 'all');
        $subzone_id_selected = $request->get('subzone_id', 'all');
        $status_selected = $request->get('status', 'all');

        $members = TwMeterInfos::with([
            'user',
            'undertake_zone',
            'undertake_subzone',
            'meter_type.rateConfigs',
            'tw_invoices' => function ($q) {
                $q->whereIn('status', ['owe', 'invoice'])
                    ->with(['invoice_period.budgetyear'])
                    ->orderBy('inv_period_id_fk', 'asc');
            },
        ])
            ->where('status', '!=', 'deleted')
            ->whereHas('tw_invoices', function ($q) use ($status_selected) {
                if ($status_selected === 'owe') {
                    $q->where('status', 'owe');
                } elseif ($status_selected === 'invoice') {
                    $q->where('status', 'invoice');
                } else {
                    $q->whereIn('status', ['owe', 'invoice']);
                }
            })
            ->when($zone_id_selected !== 'all' && $zone_id_selected !== '', function ($q) use ($zone_id_selected) {
                $q->where('undertake_zone_id', $zone_id_selected);
            })
            ->when($subzone_id_selected !== 'all' && $subzone_id_selected !== '', function ($q) use ($subzone_id_selected) {
                $q->where('undertake_subzone_id', $subzone_id_selected);
            })
            ->orderBy('undertake_zone_id')
            ->orderBy('undertake_subzone_id')
            ->orderBy('meter_id')
            ->get();

        $oweInvCountGroupByUserId = $members->count();

        $wfConfig = $this->owePaperService->resolveWorkflowConfig($orgId);
        $org = $wfConfig['organization'];
        $owepaperRequireWorkflow = $wfConfig['require_workflow'];
        $owepaperWorkflow = $wfConfig['workflow'];

        $signatories = collect();
        if (Schema::connection('envsogo_main')->hasTable('organization_signatories')) {
            $signatories = OrganizationSignatory::with('user')
                ->where('org_id_fk', $orgId)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $recentBatches = collect();
        if (Schema::hasTable('tw_owepaper_batches')) {
            $recentBatches = TwOwePaperBatch::with(['approvals.approver', 'requester', 'workflow'])
                ->where('org_id_fk', $orgId)
                ->orderByDesc('id')
                ->limit(15)
                ->get();
        }

        return view('owepaper.index', compact(
            'zones',
            'subzones',
            'zone_id_selected',
            'subzone_id_selected',
            'status_selected',
            'members',
            'oweInvCountGroupByUserId',
            'invoice_period',
            'org',
            'owepaperRequireWorkflow',
            'owepaperWorkflow',
            'signatories',
            'recentBatches'
        ));
    }

    public function print(Request $request)
    {
        date_default_timezone_set('Asia/Bangkok');

        $from_view = $request->get('from_view', 'owepaper');
        $print_type = $request->get('print_type', 'bill'); // 'bill' หรือ 'official_letter'
        $selectedMeters = $this->extractMeterIds($request->get('meter_id', []));

        if (empty($selectedMeters)) {
            return redirect()->back()->with([
                'message' => 'กรุณาเลือกผู้ใช้น้ำอย่างน้อย 1 รายการเพื่อพิมพ์ใบแจ้งหนี้',
                'color' => 'warning',
            ]);
        }

        $orgId = (int) (Auth::user()->org_id_fk ?? 1);
        $wfConfig = $this->owePaperService->resolveWorkflowConfig($orgId);
        $org = $wfConfig['organization'];

        // หากเลือกพิมพ์หนังสือแจ้งเตือนชำระหนี้ (แบบ ประปา.pdf) และเปิดใช้ Workflow หรือกดส่งขออนุมัติ
        if ($print_type === 'official_letter' && Schema::hasTable('tw_owepaper_batches')) {
            $shouldSubmitWorkflow = ($wfConfig['require_workflow'] && $wfConfig['workflow'] && $wfConfig['workflow']->steps->isNotEmpty())
                || $request->boolean('submit_for_approval');

            if ($shouldSubmitWorkflow) {
                try {
                    $batch = $this->owePaperService->createNoticeBatch(
                        $orgId,
                        (int) Auth::id(),
                        $selectedMeters,
                        [
                            'signatory_id' => $request->input('signatory_id'),
                            'doc_prefix' => $request->input('doc_prefix'),
                            'due_date_text' => $request->input('due_date_text'),
                            'submit_for_approval' => true,
                        ]
                    );

                    return redirect()->route('admin.owepaper.approval_page', $batch->id)
                        ->with('success', 'สร้างชุดหนังสือแจ้งเตือนชำระหนี้ ' . $batch->batch_no . ' และส่งเข้าสายอนุมัติแล้ว');
                } catch (\Throwable $e) {
                    return redirect()->back()->with([
                        'message' => $e->getMessage(),
                        'color' => 'danger',
                    ]);
                }
            }
        }

        $oweArray = [];

        foreach ($selectedMeters as $meterId) {
            $oweByInvoicePeriod = TwInvoice::where('meter_id_fk', $meterId)
                ->whereIn('status', ['owe', 'invoice'])
                ->with([
                    'invoice_period.budgetyear',
                    'tw_meter_infos.user.user_zone',
                    'tw_meter_infos.undertake_zone',
                    'tw_meter_infos.undertake_subzone',
                    'tw_meter_infos.meter_type.rateConfigs',
                ])
                ->orderBy('inv_period_id_fk', 'asc')
                ->get();

            if ($oweByInvoicePeriod->isEmpty()) {
                continue;
            }

            try {
                if (Schema::hasColumn('tw_invoice', 'printed_time')) {
                    foreach ($oweByInvoicePeriod as $invoice) {
                        TwInvoice::where('id', $invoice->id)->update([
                            'printed_time' => ((int) $invoice->printed_time) + 1,
                        ]);
                    }
                }

                $oweCount = $oweByInvoicePeriod->where('status', 'owe')->count();
                if ($oweCount > 0 && Schema::hasTable('tw_cutmeter')) {
                    $checkInitData = TwCutmeter::where('meter_id_fk', $meterId)
                        ->whereIn('status', ['pending', 'cutmeter'])
                        ->first();

                    if (!$checkInitData) {
                        TwCutmeter::create([
                            'org_id_fk' => $orgId,
                            'meter_id_fk' => $meterId,
                            'owe_count' => $oweCount,
                            'warning_print' => 1,
                            'status' => 'pending',
                        ]);
                    } else {
                        $checkInitData->update([
                            'warning_print' => ((int) $checkInitData->warning_print) + 1,
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                // ข้ามกรณีโครงสร้างตาราง cutmeter หรือ printed_time แตกต่างกัน เพื่อไม่ให้การพิมพ์ล่ม
            }

            $oweSum = (float) $oweByInvoicePeriod->sum('totalpaid');
            $latestInvoice = $oweByInvoicePeriod->last();
            $recordedAt = $latestInvoice->meter_recorded_at ?? $latestInvoice->updated_at ?? $latestInvoice->created_at;

            $meterInfo = $oweByInvoicePeriod->first()->tw_meter_infos;
            $qrBuilt = \App\Support\PaymentQrBuilder::buildFromOrganization($org, [
                'meter_id' => $meterId,
                'meternumber' => $meterInfo->meternumber ?? $meterId,
                'user_id' => $meterInfo->user_id ?? '',
                'invoice_id' => $latestInvoice->id ?? 0,
                'acc_trans_id_fk' => $latestInvoice->acc_trans_id_fk ?? 0,
                'inv_no' => $latestInvoice->inv_no ?? '',
                'inv_period_id' => $latestInvoice->inv_period_id_fk ?? '',
            ], $oweSum);

            if (!empty($qrBuilt['enabled']) && !empty($qrBuilt['payload'])) {
                $qrcodeStr = $qrBuilt['payload'];
            } else {
                $billerId = preg_replace('/\D+/', '', (string) ($org->payment_qr_id ?? ''));
                if ($billerId !== '') {
                    $init = '000000000000000000';
                    $meter_id_str = substr($init, strlen((string) $meterId)) . $meterId;
                    $accTransId = (string) ($latestInvoice->acc_trans_id_fk ?? 0);
                    $acc_trans_id_fk_str = substr($init, strlen($accTransId)) . $accTransId;
                    $paidVal = str_replace(['.', ','], '', number_format($oweSum, 2));
                    $qrcodeStr = "|{$billerId}\n" . $meter_id_str . "\n" . $acc_trans_id_fk_str . "\n" . $paidVal;
                } else {
                    $qrcodeStr = '';
                }
            }

            $periodBreakdown = $oweByInvoicePeriod->map(fn ($inv) => [
                'invoice_ref' => TwInvoice::formatInvoiceRef($inv),
                'period_name' => (string) ($inv->invoice_period->inv_p_name ?? '-'),
                'amount' => (float) $inv->totalpaid,
            ])->values()->all();

            $oweArray[] = [
                'res' => $oweByInvoicePeriod->values(),
                'period_breakdown' => $periodBreakdown,
                'meter' => $meterInfo,
                'latest' => $latestInvoice,
                'meter_recorded_at' => $recordedAt,
                'owe_sum' => $oweSum,
                'qrcode' => $qrcodeStr,
            ];
        }

        $signerInfo = $this->owePaperService->resolveSignatory(
            $orgId,
            $request->filled('signatory_id') ? (int) $request->input('signatory_id') : null,
            $org
        );
        $docPrefix = trim((string) ($request->input('doc_prefix') ?: ($org->owepaper_doc_prefix ?: 'ที่ ')));
        $dueDateInput = trim((string) $request->input('due_date_text', ''));

        $orgCtx = OrgPrintHelper::resolve($orgId, $org);
        $signerInfo = $this->owePaperService->resolveSignatory(
            $orgId,
            $request->filled('signatory_id') ? (int) $request->input('signatory_id') : null,
            $org
        );
        $docPrefix = trim((string) ($request->input('doc_prefix') ?: ($org->owepaper_doc_prefix ?: 'ที่ ')));
        $dueDateInput = trim((string) ($request->input('due_date_text', '')));

        $documentSignatories = (new DocumentSignatoryService())->resolveDocumentSignatories($orgId, 'owepaper', [
            'is_approved' => true,
        ]);

        return view('owepaper.print', compact(
            'oweArray',
            'from_view',
            'print_type',
            'org',
            'orgCtx',
            'signerInfo',
            'documentSignatories',
            'docPrefix',
            'dueDateInput'
        ));
    }

    public function storeBatch(Request $request)
    {
        $selectedMeters = $this->extractMeterIds($request->input('meter_id', []));
        $orgId = (int) (Auth::user()->org_id_fk ?? 1);

        try {
            $batch = $this->owePaperService->createNoticeBatch(
                $orgId,
                (int) Auth::id(),
                $selectedMeters,
                [
                    'signatory_id' => $request->input('signatory_id'),
                    'doc_prefix' => $request->input('doc_prefix'),
                    'due_date_text' => $request->input('due_date_text'),
                    'submit_for_approval' => true,
                    'comment' => $request->input('comment'),
                ]
            );

            return redirect()->route('admin.owepaper.approval_page', $batch->id)
                ->with('success', 'สร้างคำขออนุมัติหนังสือแจ้งเตือนชำระหนี้ ' . $batch->batch_no . ' เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return redirect()->back()->with([
                'message' => $e->getMessage(),
                'color' => 'danger',
            ]);
        }
    }

    public function approvalPage($id)
    {
        date_default_timezone_set('Asia/Bangkok');

        $batch = TwOwePaperBatch::with([
            'items',
            'approvals.approver',
            'workflow',
            'requester',
        ])->findOrFail($id);

        $org = Organization::on('envsogo_main')
            ->with(['provinces', 'districts', 'tambons', 'zones', 'orgType'])
            ->find($batch->org_id_fk)
            ?? Organization::on('envsogo_main')->with(['provinces', 'districts', 'tambons', 'zones', 'orgType'])->first();

        $currentApproval = $batch->approvals->where('status', 'PENDING')->first();
        $permission = $this->owePaperService->evaluateStepPermission(Auth::user(), $batch, $currentApproval);
        $oweArray = $this->owePaperService->buildRenderItems($batch, $org);

        $docSigService = new DocumentSignatoryService();
        $reqUser = $batch->requester;
        $reqName = $reqUser ? trim(($reqUser->prefix ?? '') . ($reqUser->firstname ?? '') . ' ' . ($reqUser->lastname ?? '')) : '';
        $documentSignatories = $docSigService->resolveDocumentSignatories((int) $batch->org_id_fk, 'owepaper', [
            'requester' => [
                'name' => $reqName,
                'position' => '',
                'signature_img' => $reqUser?->signature_img ?? null,
                'date_text' => $docSigService->formatThaiShortDate($batch->created_at),
            ],
            'approvals' => $batch->approvals,
            'is_approved' => in_array($batch->status, ['approved', 'printed'], true),
        ]);

        return view('owepaper.approval_page', compact(
            'batch',
            'org',
            'currentApproval',
            'permission',
            'oweArray',
            'documentSignatories'
        ));
    }

    public function approveStep(Request $request, $id)
    {
        $batch = TwOwePaperBatch::findOrFail($id);
        try {
            $this->owePaperService->approveStep($batch, Auth::user(), $request->input('comment'));
            return back()->with('success', 'บันทึกการอนุมัติหนังสือแจ้งเตือนชำระหนี้เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectStep(Request $request, $id)
    {
        $request->validate(['comment' => 'required|string|max:1000']);
        $batch = TwOwePaperBatch::findOrFail($id);
        try {
            $this->owePaperService->rejectStep($batch, Auth::user(), $request->input('comment'));
            return back()->with('success', 'บันทึกการตีกลับชุดหนังสือแจ้งเตือนเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function markPrinted($id)
    {
        $batch = TwOwePaperBatch::with('items')->findOrFail($id);
        $this->owePaperService->markPrintedAndSyncCutmeter($batch);

        return response()->json(['ok' => true, 'status' => $batch->fresh()->status]);
    }

    private function extractMeterIds($selectedMeters): array
    {
        $ids = [];
        foreach ((array) $selectedMeters as $key => $val) {
            $meterId = ($val === 'on' || $val === '1') ? $key : $val;
            if (!empty($meterId) && (int) $meterId > 0) {
                $ids[] = (int) $meterId;
            }
        }
        return array_values(array_unique($ids));
    }
}
