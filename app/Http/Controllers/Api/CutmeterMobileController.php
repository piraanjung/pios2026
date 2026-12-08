<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Admin\Staff;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\User;
use App\Services\CutmeterWorkflowService;
use Illuminate\Http\Request;

class CutmeterMobileController extends Controller
{
    public function __construct(protected CutmeterWorkflowService $cutmeterService)
    {
    }

    protected function resolveStaff(Request $request): ?array
    {
        $token = $request->header('X-Staff-Token')
            ?: $request->bearerToken()
            ?: $request->input('staff_token')
            ?: $request->input('remember_token');

        $staffUser = null;
        if ($token) {
            $staffUser = User::where('remember_token', $token)->first();
        } elseif ($request->user()) {
            $staffUser = $request->user();
        }

        if (!$staffUser) {
            return null;
        }

        $requestedOrgId = (int) ($request->input('org_id') ?? $request->input('org_id_fk') ?? $staffUser->org_id_fk);
        $hasStaffProfile = Staff::where('user_id', $staffUser->id)
            ->where('deleted', '0')
            ->when($requestedOrgId, fn ($q) => $q->where('org_id_fk', $requestedOrgId))
            ->exists();

        if (!$hasStaffProfile && !$staffUser->hasRole(['Super Admin', 'Admin', 'Tabwater Staff', 'Staff'])) {
            return null;
        }

        return [
            'user' => $staffUser,
            'org_id' => $requestedOrgId ?: (int) ($staffUser->org_id_fk ?? 1),
        ];
    }

    protected function unauthorized()
    {
        return response()->json(['code' => 401, 'message' => 'ไม่ได้รับอนุญาต กรุณาเข้าสู่ระบบใหม่'], 401);
    }

    public function dashboard(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorized();
        }

        $orgId = $auth['org_id'];
        $search = trim((string) $request->input('search', ''));
        $cfg = $this->cutmeterService->resolveWorkflowConfig($orgId);

        $activeMeters = TwMeterInfos::where('org_id_fk', $orgId)
            ->where('status', 'active')
            ->where('cutmeter', '0')
            ->with(['user', 'undertake_zone', 'undertake_subzone'])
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
            ->limit(40)
            ->get()
            ->map(function ($m) {
                return [
                    'meter_id' => $m->meter_id,
                    'meternumber' => $m->meternumber,
                    'owner_name' => trim(($m->user->prefix ?? '') . ($m->user->firstname ?? '') . ' ' . ($m->user->lastname ?? '')) ?: '-',
                    'address' => $m->user->address ?? ($m->meter_address ?? '-'),
                    'zone' => $m->undertake_zone->zone_name ?? '-',
                    'last_reading' => (float) ($m->last_meter_recording ?? 0),
                    'owe_count' => (int) ($m->owe_count ?? 0),
                ];
            });

        $tickets = TwCutmeter::where(function ($q) use ($orgId) {
            $q->where('org_id_fk', $orgId)->orWhereNull('org_id_fk');
        })
            ->with(['usermeterinfo.user', 'usermeterinfo.undertake_zone', 'staffAssignments.staffUser'])
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(function ($t) {
                $m = $t->usermeterinfo;
                $u = $m?->user;
                $cutTeamNames = $t->staffAssignments->where('task_type', 'cut')->map(fn ($a) => $a->staffUser ? trim(($a->staffUser->prefix ?? '') . ($a->staffUser->firstname ?? '') . ' ' . ($a->staffUser->lastname ?? '')) : null)->filter()->values()->all();
                $reconnectTeamNames = $t->staffAssignments->where('task_type', 'reconnect')->map(fn ($a) => $a->staffUser ? trim(($a->staffUser->prefix ?? '') . ($a->staffUser->firstname ?? '') . ' ' . ($a->staffUser->lastname ?? '')) : null)->filter()->values()->all();
                return [
                    'id' => $t->id,
                    'doc_no' => $t->doc_no ?: ('CUT-' . $t->id),
                    'status' => $t->status,
                    'status_label' => $t->status_label,
                    'request_type' => $t->request_type,
                    'reason' => $t->reason ?: ($t->comment ?: '-'),
                    'requires_workflow' => (bool) $t->requires_workflow,
                    'current_step_order' => $t->current_step_order,
                    'meter_id' => $t->meter_id_fk,
                    'meternumber' => $m?->meternumber ?? (string) $t->meter_id_fk,
                    'owner_name' => trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) ?: '-',
                    'address' => $u->address ?? ($m?->meter_address ?? '-'),
                    'cut_meter_reading' => (float) ($t->cut_meter_reading ?? ($m?->last_meter_recording ?? 0)),
                    'cut_staff_ids' => $t->cut_staff_ids,
                    'cut_team_names' => $cutTeamNames,
                    'reconnect_team_names' => $reconnectTeamNames,
                    'approval_url' => route('cutmeter.approval_page', $t->id),
                ];
            });

        $staffOptions = $this->cutmeterService->getOrgStaffUsers($orgId)->map(function ($u) {
            $name = trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? ''));
            return [
                'id' => (int) $u->id,
                'name' => $name !== '' ? $name : ($u->username ?? ('Staff #' . $u->id)),
            ];
        })->values();

        return response()->json([
            'code' => 200,
            'data' => [
                'require_workflow' => $cfg['require_workflow'],
                'workflow_name' => $cfg['workflow']?->name,
                'active_meters' => $activeMeters,
                'tickets' => $tickets,
                'staff_options' => $staffOptions,
            ],
        ]);
    }

    public function createCut(Request $request)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorized();
        }

        $validated = $request->validate([
            'meter_id' => 'required|integer|exists:tw_meter_infos,meter_id',
            'request_type' => 'nullable|in:overdue,immediate',
            'reason' => 'required|string|max:1000',
            'cut_meter_reading' => 'nullable|numeric|min:0',
            'execute_now' => 'nullable|boolean',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        try {
            $cutmeter = $this->cutmeterService->createCutRequest(
                (int) $validated['meter_id'],
                (int) $auth['user']->id,
                $validated['request_type'] ?? 'immediate',
                $validated['reason'],
                (bool) ($validated['execute_now'] ?? true),
                isset($validated['cut_meter_reading']) && $validated['cut_meter_reading'] !== ''
                    ? (float) $validated['cut_meter_reading']
                    : null,
                null,
                $validated['staff_ids'] ?? [$auth['user']->id]
            );

            return response()->json([
                'code' => 200,
                'message' => $cutmeter->requires_workflow
                    ? 'ส่งคำขอตัดมิเตอร์เข้าสายอนุมัติแล้ว (' . $cutmeter->doc_no . ') พร้อมแจ้งอีเมลผู้อนุมัติ'
                    : 'ตัดมิเตอร์หน้างานและบันทึกผลงานทีมเจ้าหน้าที่สำเร็จ (' . $cutmeter->doc_no . ')',
                'data' => [
                    'id' => $cutmeter->id,
                    'doc_no' => $cutmeter->doc_no,
                    'status' => $cutmeter->status,
                    'requires_workflow' => (bool) $cutmeter->requires_workflow,
                    'approval_url' => route('cutmeter.approval_page', $cutmeter->id),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 422, 'message' => $e->getMessage()], 422);
        }
    }

    public function executeCut(Request $request, $id)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorized();
        }

        $request->validate([
            'cut_meter_reading' => 'nullable|numeric|min:0',
            'comment' => 'nullable|string|max:1000',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        $cutmeter = TwCutmeter::findOrFail($id);
        try {
            $updated = $this->cutmeterService->executeCut(
                $cutmeter,
                (int) $auth['user']->id,
                $request->filled('cut_meter_reading') ? (float) $request->input('cut_meter_reading') : null,
                $request->input('comment'),
                $request->input('staff_ids', [])
            );
            return response()->json([
                'code' => 200,
                'message' => 'บันทึกตัดมิเตอร์หน้างานและผลงานเจ้าหน้าที่สำเร็จ (' . $updated->doc_no . ')',
                'data' => ['id' => $updated->id, 'status' => $updated->status],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 422, 'message' => $e->getMessage()], 422);
        }
    }

    public function reconnect(Request $request, $id)
    {
        $auth = $this->resolveStaff($request);
        if (!$auth) {
            return $this->unauthorized();
        }

        $request->validate([
            'installed_meter_reading' => 'nullable|numeric|min:0',
            'new_factory_no' => 'nullable|string|max:100',
            'reason' => 'nullable|string|max:1000',
            'staff_ids' => 'nullable|array',
            'staff_ids.*' => 'integer|exists:users,id',
        ]);

        $cutmeter = TwCutmeter::findOrFail($id);
        try {
            $staffIds = $request->input('staff_ids', [$auth['user']->id]);
            if ($cutmeter->status === 'install') {
                $updated = $this->cutmeterService->completeReconnect(
                    $cutmeter,
                    (int) $auth['user']->id,
                    $request->filled('installed_meter_reading') ? (float) $request->input('installed_meter_reading') : null,
                    $request->input('new_factory_no'),
                    null,
                    $request->input('reason'),
                    $staffIds
                );
            } else {
                $updated = $this->cutmeterService->requestReconnect(
                    $cutmeter,
                    (int) $auth['user']->id,
                    $request->filled('installed_meter_reading') ? (float) $request->input('installed_meter_reading') : null,
                    $request->input('new_factory_no'),
                    (float) ($request->input('reconnect_fee') ?? 0),
                    $request->input('reason') ?: 'ต่อมิเตอร์จากแอปภาคสนาม',
                    true,
                    $staffIds
                );
            }

            return response()->json([
                'code' => 200,
                'message' => $updated->status === 'reconnect_pending'
                    ? 'ส่งคำขอต่อมิเตอร์เข้าสู่ Workflow แล้ว (' . $updated->doc_no . ')'
                    : 'ต่อมิเตอร์เดิมกลับมาใช้งานปกติและบันทึกผลงานทีมงานแล้ว (' . $updated->doc_no . ')',
                'data' => ['id' => $updated->id, 'status' => $updated->status],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['code' => 422, 'message' => $e->getMessage()], 422);
        }
    }
}
