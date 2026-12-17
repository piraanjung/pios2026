<?php

namespace App\Http\Controllers\Tabwater;

use App\Http\Controllers\Api\FunctionsController;
use App\Http\Controllers\Controller;
use App\Models\Admin\Organization;
use App\Models\Admin\Zone;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwCutmeterApproval;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\Tabwater\TwUsersInfos;
use App\Models\User;
use App\Services\CutmeterWorkflowService;
use App\Services\DocumentSignatoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CutmeterController extends Controller
{
    public function __construct(protected CutmeterWorkflowService $cutmeterService)
    {
    }

    public function index(Request $request, $subzone_id = '')
    {
        $orgId = function_exists('getAuthOrgId') ? (int) getAuthOrgId() : (int) (Auth::user()?->org_id_fk ?? 1);
        $workflowCfg = $this->cutmeterService->resolveWorkflowConfig($orgId);
        $org = $workflowCfg['organization'];
        $threshold = max(1, (int) ($org?->cutmeter_count ?: 2));

        $search = trim((string) $request->query('search', ''));
        $tab = (string) $request->query('tab', 'queue');

        // 1. ค้างชำระเกินเกณฑ์ที่องค์กรกำหนด (เฉพาะมิเตอร์ที่ยัง active)
        $overdueMeters = TwMeterInfos::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->where('cutmeter', '0')
            ->where('owe_count', '>=', $threshold)
            ->with(['user', 'undertake_zone', 'undertake_subzone', 'meter_type'])
            ->orderByDesc('owe_count')
            ->get();

        // 2. รายชื่อมิเตอร์ที่ยัง active ทั้งหมด สำหรับ "สั่งตัดทันทีโดยไม่มีเงื่อนไข"
        $activeMeters = TwMeterInfos::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->where('cutmeter', '0')
            ->with(['user', 'undertake_zone', 'undertake_subzone', 'meter_type'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('meter_id', 'like', "%{$search}%")
                        ->orWhere('factory_no', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($u) use ($search) {
                            $u->where('firstname', 'like', "%{$search}%")
                                ->orWhere('lastname', 'like', "%{$search}%")
                                ->orWhere('address', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('meter_id', 'desc')
            ->limit(60)
            ->get();

        // 3. รายการเอกสารตัด/ต่อมิเตอร์ (tw_cutmeter) พร้อม Workflow และ Approvals
        $cutTickets = TwCutmeter::where(function ($q) use ($orgId) {
            $q->where('org_id_fk', $orgId)
                ->orWhereNull('org_id_fk');
        })
            ->with([
                'usermeterinfo.user',
                'usermeterinfo.undertake_zone',
                'usermeterinfo.undertake_subzone',
                'approvals.approver',
                'workflow',
                'requester',
                'staffAssignments.staffUser',
            ])
            ->orderByDesc('id')
            ->get();

        // คำนวณยอดค้างชำระรายมิเตอร์สำหรับแสดงเตือนก่อนต่อกลับ
        $unpaidByMeter = TwInvoice::whereIn('meter_id_fk', $cutTickets->pluck('meter_id_fk')->unique()->filter())
            ->whereIn('status', ['owe', 'invoice'])
            ->selectRaw('meter_id_fk, COUNT(*) as bills_count, COALESCE(SUM(totalpaid), 0) as total_due')
            ->groupBy('meter_id_fk')
            ->get()
            ->keyBy('meter_id_fk');

        $zones = Zone::where('org_id_fk', $orgId)->get();
        $twmans = $this->cutmeterService->getOrgStaffUsers($orgId);
        $staffPerformances = $this->cutmeterService->getStaffPerformanceSummary($orgId);

        return view('cutmeter.index', compact(
            'org',
            'workflowCfg',
            'threshold',
            'overdueMeters',
            'activeMeters',
            'cutTickets',
            'unpaidByMeter',
            'zones',
            'twmans',
            'staffPerformances',
            'search',
            'tab'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'meter_id' => 'required|integer|exists:tw_meter_infos,meter_id',
            'request_type' => 'nullable|in:overdue,immediate',
            'reason' => 'nullable|string|max:1000',
            'execute_now' => 'nullable|boolean',
            'cut_meter_reading' => 'nullable|numeric|min:0',
            'comment' => 'nullable|string|max:1000',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $cutmeter = $this->cutmeterService->createCutRequest(
                (int) $validated['meter_id'],
                (int) Auth::id(),
                $validated['request_type'] ?? 'immediate',
                $validated['reason'] ?? null,
                (bool) ($validated['execute_now'] ?? false),
                isset($validated['cut_meter_reading']) && $validated['cut_meter_reading'] !== ''
                    ? (float) $validated['cut_meter_reading']
                    : null,
                $validated['comment'] ?? null,
                $validated['staff_ids'] ?? []
            );

            if ($cutmeter->requires_workflow) {
                return redirect()->route('cutmeter.approval_page', $cutmeter->id)
                    ->with('success', 'สร้างเอกสารขออนุมัติตัดมิเตอร์ (' . $cutmeter->doc_no . ') และส่งอีเมลแจ้งผู้อนุมัติแล้ว');
            }

            $msg = $cutmeter->status === 'cutmeter'
                ? 'บันทึกตัดมิเตอร์เรียบร้อยแล้ว (' . $cutmeter->doc_no . ')'
                : 'สร้างใบงานตัดมิเตอร์เรียบร้อย (พร้อมให้เจ้าหน้าที่ไปตัดหน้างาน: ' . $cutmeter->doc_no . ')';

            return redirect()->route('cutmeter.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', 'ไม่สามารถสร้างรายการตัดมิเตอร์ได้: ' . $e->getMessage());
        }
    }

    public function executeCut(Request $request, TwCutmeter $cutmeter)
    {
        $request->validate([
            'cut_meter_reading' => 'nullable|numeric|min:0',
            'comment' => 'nullable|string|max:1000',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $this->cutmeterService->executeCut(
                $cutmeter,
                (int) Auth::id(),
                $request->filled('cut_meter_reading') ? (float) $request->input('cut_meter_reading') : null,
                $request->input('comment'),
                $request->input('staff_ids', [])
            );
            return back()->with('success', 'บันทึกการตัดมิเตอร์จริงและผลงานเจ้าหน้าที่เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function requestReconnect(Request $request, TwCutmeter $cutmeter)
    {
        $request->validate([
            'installed_meter_reading' => 'nullable|numeric|min:0',
            'new_factory_no' => 'nullable|string|max:100',
            'reconnect_fee' => 'nullable|numeric|min:0',
            'reason' => 'nullable|string|max:1000',
            'execute_now' => 'nullable|boolean',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $updated = $this->cutmeterService->requestReconnect(
                $cutmeter,
                (int) Auth::id(),
                $request->filled('installed_meter_reading') ? (float) $request->input('installed_meter_reading') : null,
                $request->input('new_factory_no'),
                (float) ($request->input('reconnect_fee') ?? 0),
                $request->input('reason'),
                (bool) $request->boolean('execute_now'),
                $request->input('staff_ids', [])
            );

            if ($updated->status === 'reconnect_pending') {
                return redirect()->route('cutmeter.approval_page', $updated->id)
                    ->with('success', 'ส่งคำขอต่อมิเตอร์กลับคืนเข้าสู่สายการอนุมัติแล้ว');
            }
            $msg = $updated->status === 'complete'
                ? 'ต่อมิเตอร์กลับมาใช้งานปกติและบันทึกผลงานเจ้าหน้าที่เรียบร้อยแล้ว!'
                : 'สร้างคำสั่งติดตั้งมิเตอร์กลับคืนแล้ว รอช่างดำเนินการ';

            return redirect()->route('cutmeter.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function completeReconnect(Request $request, TwCutmeter $cutmeter)
    {
        $request->validate([
            'installed_meter_reading' => 'nullable|numeric|min:0',
            'new_factory_no' => 'nullable|string|max:100',
            'comment' => 'nullable|string|max:1000',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $this->cutmeterService->completeReconnect(
                $cutmeter,
                (int) Auth::id(),
                $request->filled('installed_meter_reading') ? (float) $request->input('installed_meter_reading') : null,
                $request->input('new_factory_no'),
                null,
                $request->input('comment'),
                $request->input('staff_ids', [])
            );
            return back()->with('success', 'ลงทะเบียนต่อมิเตอร์เดิมกลับมาใช้งานปกติและบันทึกผลงานเจ้าหน้าที่เรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * หน้าเอกสารกระดาษ (A4) ควบคู่หน้าติดตามสถานะ + ฟอร์มอนุมัติออนไลน์
     */
    public function approvalPage($id)
    {
        $cutmeter = TwCutmeter::with([
            'usermeterinfo.user',
            'usermeterinfo.undertake_zone',
            'usermeterinfo.undertake_subzone',
            'usermeterinfo.meter_type',
            'workflow.steps.specificUser',
            'approvals.approver',
            'requester',
            'cutByUser',
            'installedByUser',
            'staffAssignments.staffUser',
        ])->findOrFail($id);

        $orgId = (int) ($cutmeter->org_id_fk ?? $cutmeter->usermeterinfo?->org_id_fk ?? 1);
        $org = Organization::on('envsogo_main')->find($orgId);

        $phase = in_array($cutmeter->status, ['reconnect_pending', 'install', 'complete'], true) ? 'reconnect' : 'cut';
        $phaseApprovals = $cutmeter->approvals->where('phase', $phase)->values();
        if ($phaseApprovals->isEmpty()) {
            $phaseApprovals = $cutmeter->approvals;
        }
        $currentApproval = $phaseApprovals->where('status', 'PENDING')->first();
        $permission = $this->cutmeterService->evaluateStepPermission(Auth::user(), $cutmeter, $currentApproval);

        $docType = $phase === 'reconnect' ? 'cutmeter_reconnect' : 'cutmeter_cut';
        $reqUser = $cutmeter->requester;
        $reqName = $reqUser ? trim(($reqUser->prefix ?? '') . ($reqUser->firstname ?? '') . ' ' . ($reqUser->lastname ?? '')) : 'เจ้าหน้าที่';
        $docSigService = new DocumentSignatoryService();
        $fallbackSlots = [
            [
                'type' => 'requester',
                'label' => 'ผู้ยื่นคำขอ / เจ้าหน้าที่ประปา',
                'name' => $reqName,
                'position' => '',
                'signature_url' => null,
                'status' => 'REQUESTED',
                'date_text' => $docSigService->formatThaiShortDate($cutmeter->created_at),
            ],
        ];
        foreach ($phaseApprovals as $step) {
            $fallbackSlots[] = [
                'type' => 'step',
                'label' => $step->step_name ?? ('ผู้อนุมัติขั้นที่ ' . $step->step_order),
                'name' => trim((optional($step->approver)->firstname ?? '') . ' ' . (optional($step->approver)->lastname ?? '')),
                'position' => '',
                'signature_url' => $step->status === 'APPROVED' ? $docSigService->resolveSignatureUrl(optional($step->approver)->signature_img) : null,
                'status' => $step->status,
                'date_text' => $step->action_at ? $docSigService->formatThaiShortDate($step->action_at) : null,
            ];
        }
        $documentSignatories = $docSigService->resolveDocumentSignatories($orgId, $docType, [
            'requester' => [
                'name' => $reqName,
                'position' => '',
                'signature_img' => $reqUser?->signature_img ?? null,
                'date_text' => $docSigService->formatThaiShortDate($cutmeter->created_at),
            ],
            'approvals' => $phaseApprovals,
            'is_approved' => in_array($cutmeter->status, ['approved', 'cutmeter', 'install', 'complete'], true),
            'fallback_slots' => $fallbackSlots,
        ]);

        $unpaidInvoices = TwInvoice::where('meter_id_fk', $cutmeter->meter_id_fk)
            ->whereIn('status', ['owe', 'invoice'])
            ->with('invoice_period')
            ->orderByDesc('id')
            ->get();

        return view('cutmeter.approval_page', compact(
            'cutmeter',
            'org',
            'phase',
            'phaseApprovals',
            'currentApproval',
            'permission',
            'unpaidInvoices',
            'documentSignatories'
        ));
    }

    public function approveStep(Request $request, $id)
    {
        $cutmeter = TwCutmeter::findOrFail($id);
        try {
            $this->cutmeterService->approveStep($cutmeter, Auth::user(), $request->input('comment'));
            return back()->with('success', 'บันทึกการอนุมัติเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function rejectStep(Request $request, $id)
    {
        $request->validate(['comment' => 'required|string|max:1000']);
        $cutmeter = TwCutmeter::findOrFail($id);
        try {
            $this->cutmeterService->rejectStep($cutmeter, Auth::user(), $request->input('comment'));
            return back()->with('success', 'บันทึกการตีกลับเอกสารเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ==================== Legacy routes preserved cleanly ====================
    public function cutmeterProgress($id)
    {
        $cutmeter = TwCutmeter::where('id', $id)->firstOrFail();
        $lastmeter = TwInvoice::where('meter_id_fk', $cutmeter->meter_id_fk)->whereIn('status', ['owe', 'invoice', 'paid'])->get(['id', 'lastmeter'])->last();
        $twmans = User::where('org_id_fk', $cutmeter->org_id_fk ?? 1)->get(['prefix', 'firstname', 'lastname', 'username', 'id']);
        return view('cutmeter.progress', compact('cutmeter', 'lastmeter', 'twmans'));
    }

    public function installMeterProgress($id)
    {
        $cutmeter = TwCutmeter::where('id', $id)->firstOrFail();
        $decoded = json_decode((string) $cutmeter->progress, true);
        $cutmeter->twmanArray = $decoded[1]['undertaker'] ?? ($decoded[0]['undertaker'] ?? []);
        $lastmeter = TwInvoice::where('meter_id_fk', $cutmeter->meter_id_fk)->whereIn('status', ['owe', 'invoice', 'paid'])->get(['id', 'lastmeter'])->last();
        $twmans = User::where('org_id_fk', $cutmeter->org_id_fk ?? 1)->get(['prefix', 'firstname', 'lastname', 'username', 'id']);
        return view('cutmeter.install_meter', compact('cutmeter', 'twmans', 'lastmeter'));
    }

    public function create($user_id)
    {
        $orgId = function_exists('getAuthOrgId') ? (int) getAuthOrgId() : 1;
        $tambon_infos = Organization::on('envsogo_main')->find($orgId)?->toArray() ?? [];
        $user = TwUsersInfos::where('user_id', $user_id)
            ->with(['user_profile:name,address,phone,user_id,zone_id', 'undertake_zone:zone_name,id', 'undertake_subzone:subzone_name,id'])
            ->get(['user_id', 'meter_id', 'undertake_zone_id', 'undertake_subzone_id']);
        $cutmeter_status = [['id' => '1', 'value' => 'ล็อคมิเตอร์']];
        $tabwatermans = User::where('org_id_fk', $orgId)->get(['id', 'prefix', 'firstname', 'lastname']);

        return view('cutmeter.create', compact('user', 'cutmeter_status', 'tabwatermans', 'tambon_infos'));
    }

    public function edit($user_id)
    {
        return redirect()->route('cutmeter.index');
    }

    public function print(Request $request)
    {
        return back();
    }

    public function print_install_meter($cutmeter_id)
    {
        return redirect()->route('cutmeter.approval_page', $cutmeter_id);
    }

    public function update(Request $request, TwCutmeter $cutmeter)
    {
        if ($request->get('status') === 'cutmeter') {
            $this->cutmeterService->executeCut(
                $cutmeter,
                (int) Auth::id(),
                $request->filled('currentmeter') ? (float) $request->input('currentmeter') : null,
                $request->input('comment'),
                array_filter([(int) $request->input('twman1'), (int) $request->input('twman2')])
            );
        } elseif ($request->get('status') === 'complete') {
            $this->cutmeterService->completeReconnect(
                $cutmeter,
                (int) Auth::id(),
                $request->filled('currentmeter') ? (float) $request->input('currentmeter') : null,
                $request->input('new_factory_no'),
                null,
                $request->input('comment')
            );
        } elseif ($request->get('status') === 'cancel') {
            $cutmeter->update(['status' => 'cancel']);
        }
        return redirect()->route('cutmeter.index')->with('success', 'อัปเดตสถานะการตัด/ต่อมิเตอร์เรียบร้อยแล้ว');
    }

    public static function cutmeterUserCount()
    {
        return TwUsersInfos::where('status', 'active')->where('owe_count', '>=', 2)->count();
    }
}
