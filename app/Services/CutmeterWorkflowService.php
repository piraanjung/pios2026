<?php

namespace App\Services;

use App\Mail\CutmeterApprovalMail;
use App\Models\Admin\Organization;
use App\Models\Admin\Staff;
use App\Models\ApprovalWorkflow;
use App\Models\Tabwater\TwCutmeter;
use App\Models\Tabwater\TwCutmeterApproval;
use App\Models\Tabwater\TwCutmeterStaff;
use App\Models\Tabwater\TwInvoice;
use App\Models\Tabwater\TwMeterInfos;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class CutmeterWorkflowService
{
    public function resolveWorkflowConfig(int $orgId): array
    {
        $org = Organization::on('envsogo_main')->find($orgId);
        $requireWorkflow = (bool) ($org?->cutmeter_require_workflow ?? false);
        $workflow = null;

        if ($requireWorkflow) {
            if (!empty($org->cutmeter_workflow_id)) {
                $workflow = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order', 'asc')->with('specificUser')])
                    ->where('id', $org->cutmeter_workflow_id)
                    ->where('is_active', 1)
                    ->first();
            }
            if (!$workflow || $workflow->steps->isEmpty()) {
                $workflow = ApprovalWorkflow::with(['steps' => fn ($q) => $q->orderBy('step_order', 'asc')->with('specificUser')])
                    ->where('org_id_fk', $orgId)
                    ->where('is_active', 1)
                    ->whereHas('steps')
                    ->orderBy('id', 'asc')
                    ->first();
            }
        }

        return [
            'organization' => $org,
            'require_workflow' => $requireWorkflow,
            'workflow' => $workflow,
        ];
    }

    public function generateDocNo(): string
    {
        $prefix = 'CUT-' . now()->format('Ymd') . '-';
        $count = TwCutmeter::where('doc_no', 'like', $prefix . '%')->count() + 1;
        do {
            $candidate = $prefix . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (TwCutmeter::where('doc_no', $candidate)->exists());

        return $candidate;
    }

    public function getOrgStaffUsers(int $orgId): Collection
    {
        $staffUserIds = [];
        try {
            if (Schema::hasTable('staffs')) {
                $staffUserIds = Staff::where('org_id_fk', $orgId)
                    ->where('deleted', '0')
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
            }
        } catch (\Throwable $e) {
            $staffUserIds = [];
        }

        $query = User::where('org_id_fk', $orgId)
            ->orderBy('firstname');

        if (!empty($staffUserIds)) {
            $query->whereIn('id', $staffUserIds);
        } else {
            $roleMatched = (clone $query)->whereHas('roles', fn ($q) => $q->whereIn('name', ['Tabwater Staff', 'Staff', 'Admin', 'Super Admin']))->get(['id', 'prefix', 'firstname', 'lastname', 'username']);
            if ($roleMatched->isNotEmpty()) {
                return $roleMatched;
            }
        }

        return $query->get(['id', 'prefix', 'firstname', 'lastname', 'username']);
    }

    public function syncStaffTeam(TwCutmeter $cutmeter, array $staffIds, int $fallbackActorId, string $taskType = 'cut', bool $performed = false): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $staffIds), fn ($id) => $id > 0)));
        if (empty($ids)) {
            $existing = $taskType === 'reconnect'
                ? array_values(array_filter(array_map('intval', explode('|', (string) $cutmeter->install_operate_by))))
                : array_values(array_filter(array_map('intval', explode('|', (string) $cutmeter->operate_by))));
            $ids = !empty($existing) ? $existing : [$fallbackActorId];
        }

        if ($taskType === 'reconnect') {
            $cutmeter->install_operate_by = implode('|', $ids);
        } else {
            $cutmeter->operate_by = implode('|', $ids);
        }
        $cutmeter->save();

        if (Schema::hasTable('tw_cutmeter_staffs')) {
            TwCutmeterStaff::where('cutmeter_id', $cutmeter->id)
                ->where('task_type', $taskType)
                ->delete();

            $now = now();
            foreach ($ids as $uid) {
                TwCutmeterStaff::create([
                    'cutmeter_id' => $cutmeter->id,
                    'org_id_fk' => $cutmeter->org_id_fk,
                    'user_id' => $uid,
                    'task_type' => $taskType,
                    'performed_at' => $performed ? $now : null,
                ]);
            }
        }

        return $ids;
    }

    public function getStaffPerformanceSummary(int $orgId): Collection
    {
        if (!Schema::hasTable('tw_cutmeter_staffs')) {
            return collect();
        }

        return TwCutmeterStaff::with('staffUser:id,prefix,firstname,lastname,username')
            ->where(function ($q) use ($orgId) {
                $q->where('org_id_fk', $orgId)->orWhereNull('org_id_fk');
            })
            ->whereNotNull('performed_at')
            ->get()
            ->groupBy('user_id')
            ->map(function (Collection $rows, $userId) {
                $u = $rows->first()->staffUser;
                $fullName = $u ? trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) : ('Staff #' . $userId);
                return [
                    'user_id' => (int) $userId,
                    'name' => $fullName !== '' ? $fullName : ($u->username ?? ('Staff #' . $userId)),
                    'cut_count' => $rows->where('task_type', 'cut')->count(),
                    'reconnect_count' => $rows->where('task_type', 'reconnect')->count(),
                    'total_count' => $rows->count(),
                ];
            })
            ->sortByDesc('total_count')
            ->values();
    }

    public function createCutRequest(
        int $meterId,
        int $actorId,
        string $requestType = 'immediate',
        ?string $reason = null,
        bool $executeNow = false,
        ?float $cutReading = null,
        ?string $comment = null,
        array $staffIds = []
    ): TwCutmeter {
        $meter = TwMeterInfos::findOrFail($meterId);
        $orgId = (int) ($meter->org_id_fk ?? 1);
        $cfg = $this->resolveWorkflowConfig($orgId);
        $requireWorkflow = $cfg['require_workflow'] && $cfg['workflow'] && $cfg['workflow']->steps->isNotEmpty();

        $oweCount = TwInvoice::where('meter_id_fk', $meterId)->whereIn('status', ['owe', 'invoice'])->count();

        return DB::transaction(function () use ($meter, $orgId, $cfg, $requireWorkflow, $actorId, $requestType, $reason, $executeNow, $cutReading, $comment, $oweCount, $staffIds) {
            $teamIds = array_values(array_unique(array_filter(array_map('intval', $staffIds), fn ($id) => $id > 0)));
            if (empty($teamIds)) {
                $teamIds = [$actorId];
            }

            $initialProgress = [[
                'topic' => 'created',
                'undertaker' => $teamIds,
                'created_at' => time(),
                'comment' => $reason ?: ($comment ?: ''),
            ]];

            $cutmeter = TwCutmeter::create([
                'org_id_fk' => $orgId,
                'doc_no' => $this->generateDocNo(),
                'meter_id_fk' => $meter->meter_id,
                'request_type' => $requestType,
                'reason' => $reason,
                'owe_count' => $oweCount,
                'warning_print' => 0,
                'status' => $requireWorkflow ? 'pending_approval' : ($executeNow ? 'cutmeter' : 'approved'),
                'progress' => json_encode($initialProgress, JSON_UNESCAPED_UNICODE),
                'requires_workflow' => $requireWorkflow,
                'approval_workflow_id' => $requireWorkflow ? $cfg['workflow']->id : null,
                'requested_by' => $actorId,
                'operate_by' => implode('|', $teamIds),
                'comment' => $comment,
            ]);

            $this->syncStaffTeam($cutmeter, $teamIds, $actorId, 'cut', false);

            if ($requireWorkflow) {
                $firstStep = $this->seedApprovalsForPhase($cutmeter, $cfg['workflow'], 'cut', $orgId);
                $cutmeter->update(['current_step_order' => $firstStep?->step_order]);
                if ($firstStep) {
                    $this->sendApprovalMail($cutmeter->fresh(['usermeterinfo.user']), $firstStep, $firstStep->approver, 'pending_approval');
                }
            } elseif ($executeNow) {
                return $this->executeCut($cutmeter, $actorId, $cutReading, $comment, $teamIds);
            }

            return $cutmeter->fresh(['approvals.approver', 'usermeterinfo.user', 'staffAssignments.staffUser']);
        });
    }

    public function executeCut(
        TwCutmeter $cutmeter,
        int $actorId,
        ?float $reading = null,
        ?string $comment = null,
        array $undertakers = []
    ): TwCutmeter {
        if ($cutmeter->requires_workflow && !in_array($cutmeter->status, ['approved', 'cutmeter'], true)) {
            $pendingCut = TwCutmeterApproval::where('cutmeter_id', $cutmeter->id)
                ->where('phase', 'cut')
                ->where('status', 'PENDING')
                ->exists();
            if ($pendingCut || $cutmeter->status === 'rejected') {
                throw new \RuntimeException('คำขอตัดมิเตอร์นี้ยังไม่ได้รับการอนุมัติครบตามสายงาน Workflow');
            }
        }

        return DB::transaction(function () use ($cutmeter, $actorId, $reading, $comment, $undertakers) {
            $meter = TwMeterInfos::findOrFail($cutmeter->meter_id_fk);
            $effectiveReading = $reading !== null ? $reading : (float) ($meter->last_meter_recording ?? 0);

            $workers = $this->syncStaffTeam($cutmeter, $undertakers, $actorId, 'cut', true);

            $progress = json_decode((string) $cutmeter->progress, true);
            if (!is_array($progress)) {
                $progress = [];
            }
            $progress[] = [
                'topic' => 'cutmeter',
                'undertaker' => $workers,
                'created_at' => time(),
                'comment' => $comment ?? '',
                'reading' => $effectiveReading,
            ];

            $cutmeter->update([
                'status' => 'cutmeter',
                'progress' => json_encode($progress, JSON_UNESCAPED_UNICODE),
                'operate_by' => implode('|', $workers),
                'cut_meter_reading' => $effectiveReading,
                'cut_at' => now(),
                'cut_by' => $actorId,
                'comment' => $comment ?? $cutmeter->comment,
            ]);

            $meter->update([
                'cutmeter' => '1',
                'status' => 'inactive',
                'last_meter_recording' => max((float) ($meter->last_meter_recording ?? 0), $effectiveReading),
            ]);

            return $cutmeter->fresh(['usermeterinfo.user', 'approvals.approver', 'staffAssignments.staffUser']);
        });
    }

    public function requestReconnect(
        TwCutmeter $cutmeter,
        int $actorId,
        ?float $installedReading = null,
        ?string $newFactoryNo = null,
        float $reconnectFee = 0,
        ?string $reason = null,
        bool $executeNow = false,
        array $staffIds = []
    ): TwCutmeter {
        $meter = TwMeterInfos::findOrFail($cutmeter->meter_id_fk);
        $orgId = (int) ($cutmeter->org_id_fk ?? $meter->org_id_fk ?? 1);
        $cfg = $this->resolveWorkflowConfig($orgId);
        $requireWorkflow = $cfg['require_workflow'] && $cfg['workflow'] && $cfg['workflow']->steps->isNotEmpty();

        return DB::transaction(function () use ($cutmeter, $orgId, $cfg, $requireWorkflow, $actorId, $installedReading, $newFactoryNo, $reconnectFee, $reason, $executeNow, $staffIds) {
            $cutmeter->update([
                'reconnect_requested_at' => now(),
                'installed_meter_reading' => $installedReading,
                'new_factory_no' => $newFactoryNo ?: null,
                'reconnect_fee' => $reconnectFee,
                'reason' => $reason ?: $cutmeter->reason,
                'requested_by' => $actorId,
                'requires_workflow' => $requireWorkflow,
                'approval_workflow_id' => $requireWorkflow ? $cfg['workflow']->id : $cutmeter->approval_workflow_id,
                'status' => $requireWorkflow ? 'reconnect_pending' : ($executeNow ? 'complete' : 'install'),
            ]);

            $teamIds = $this->syncStaffTeam($cutmeter, $staffIds, $actorId, 'reconnect', false);

            if ($requireWorkflow) {
                $firstStep = $this->seedApprovalsForPhase($cutmeter, $cfg['workflow'], 'reconnect', $orgId);
                $cutmeter->update(['current_step_order' => $firstStep?->step_order]);
                if ($firstStep) {
                    $this->sendApprovalMail($cutmeter->fresh(['usermeterinfo.user']), $firstStep, $firstStep->approver, 'pending_approval');
                }
            } elseif ($executeNow) {
                return $this->completeReconnect($cutmeter, $actorId, $installedReading, $newFactoryNo, $reconnectFee, $reason, $teamIds);
            }

            return $cutmeter->fresh(['usermeterinfo.user', 'approvals.approver', 'staffAssignments.staffUser']);
        });
    }

    public function completeReconnect(
        TwCutmeter $cutmeter,
        int $actorId,
        ?float $installedReading = null,
        ?string $newFactoryNo = null,
        ?float $reconnectFee = null,
        ?string $comment = null,
        array $staffIds = []
    ): TwCutmeter {
        if ($cutmeter->status === 'reconnect_pending') {
            $pendingReconn = TwCutmeterApproval::where('cutmeter_id', $cutmeter->id)
                ->where('phase', 'reconnect')
                ->where('status', 'PENDING')
                ->exists();
            if ($pendingReconn) {
                throw new \RuntimeException('คำขอต่อมิเตอร์กลับคืนนี้ยังรออนุมัติตาม Workflow');
            }
        }

        return DB::transaction(function () use ($cutmeter, $actorId, $installedReading, $newFactoryNo, $reconnectFee, $comment, $staffIds) {
            $meter = TwMeterInfos::findOrFail($cutmeter->meter_id_fk);
            $effectiveReading = $installedReading !== null
                ? $installedReading
                : (float) ($cutmeter->installed_meter_reading ?? $meter->last_meter_recording ?? 0);

            $workers = $this->syncStaffTeam($cutmeter, $staffIds, $actorId, 'reconnect', true);

            $progress = json_decode((string) $cutmeter->progress, true);
            if (!is_array($progress)) {
                $progress = [];
            }
            $progress[] = [
                'topic' => 'complete',
                'undertaker' => $workers,
                'created_at' => time(),
                'comment' => $comment ?? 'ต่อมิเตอร์กลับมาใช้งานปกติแล้ว',
                'reading' => $effectiveReading,
            ];

            $cutmeter->update([
                'status' => 'complete',
                'installed_meter_reading' => $effectiveReading,
                'new_factory_no' => $newFactoryNo ?: $cutmeter->new_factory_no,
                'reconnect_fee' => $reconnectFee !== null ? $reconnectFee : ($cutmeter->reconnect_fee ?? 0),
                'reconnected_at' => now(),
                'installed_by' => $actorId,
                'install_operate_by' => implode('|', $workers),
                'progress' => json_encode($progress, JSON_UNESCAPED_UNICODE),
                'comment' => $comment ?: $cutmeter->comment,
            ]);

            // คืนสถานะมิเตอร์เดิมเป็น active พร้อมรีเซ็ต cutmeter = 0 และ owe_count = 0 เพื่อเริ่มรอบใหม่
            $meterUpdate = [
                'status' => 'active',
                'cutmeter' => '0',
                'owe_count' => 0,
                'last_meter_recording' => $effectiveReading,
            ];
            if (!empty($newFactoryNo ?: $cutmeter->new_factory_no)) {
                $meterUpdate['factory_no'] = $newFactoryNo ?: $cutmeter->new_factory_no;
            }
            $meter->update($meterUpdate);

            return $cutmeter->fresh(['usermeterinfo.user', 'approvals.approver', 'staffAssignments.staffUser']);
        });
    }

    public function evaluateStepPermission(?User $user, TwCutmeter $cutmeter, ?TwCutmeterApproval $approval): array
    {
        if (!$user) {
            return ['allowed' => false, 'reason' => 'กรุณาเข้าสู่ระบบ'];
        }
        if (!$approval || $approval->status !== 'PENDING') {
            return ['allowed' => false, 'reason' => 'ขั้นตอนอนุมัตินี้ถูกดำเนินการไปแล้ว'];
        }
        if (!$user->hasRole('Super Admin') && (int) $cutmeter->requested_by === (int) $user->id) {
            return ['allowed' => false, 'reason' => 'ห้ามผู้ขอตัดมิเตอร์กดอนุมัติคำขอของตนเอง'];
        }
        if ($user->hasRole('Super Admin')) {
            return ['allowed' => true, 'reason' => ''];
        }
        if ((int) $user->org_id_fk !== (int) ($cutmeter->org_id_fk ?? $cutmeter->usermeterinfo?->org_id_fk)) {
            return ['allowed' => false, 'reason' => 'ไม่มีสิทธิ์ดำเนินการข้ามองค์กร'];
        }
        if ((int) $approval->approver_id === (int) $user->id) {
            return ['allowed' => true, 'reason' => ''];
        }

        // ตรวจสอบจาก Role ของ step ใน Workflow ด้วยกรณีระบุตามตำแหน่ง
        $wfStep = $approval->workflow?->steps()->where('step_order', $approval->step_order)->first();
        if ($wfStep && !empty($wfStep->role_name) && $user->hasRole($wfStep->role_name)) {
            return ['allowed' => true, 'reason' => ''];
        }

        return ['allowed' => false, 'reason' => 'คุณไม่ใช่ผู้อนุมัติในขั้นตอนที่ ' . $approval->step_order];
    }

    public function approveStep(TwCutmeter $cutmeter, User $actor, ?string $comment = null): TwCutmeter
    {
        $phase = $cutmeter->status === 'reconnect_pending' ? 'reconnect' : 'cut';
        $currentApproval = TwCutmeterApproval::with(['approver', 'workflow'])
            ->where('cutmeter_id', $cutmeter->id)
            ->where('phase', $phase)
            ->where('status', 'PENDING')
            ->orderBy('step_order', 'asc')
            ->firstOrFail();

        $perm = $this->evaluateStepPermission($actor, $cutmeter, $currentApproval);
        if (!$perm['allowed']) {
            throw new \RuntimeException($perm['reason']);
        }

        return DB::transaction(function () use ($cutmeter, $currentApproval, $phase, $actor, $comment) {
            $currentApproval->update([
                'status' => 'APPROVED',
                'approver_id' => $actor->id,
                'comment' => $comment,
                'action_at' => now(),
            ]);

            $nextApproval = TwCutmeterApproval::with('approver')
                ->where('cutmeter_id', $cutmeter->id)
                ->where('phase', $phase)
                ->where('status', 'PENDING')
                ->where('step_order', '>', $currentApproval->step_order)
                ->orderBy('step_order', 'asc')
                ->first();

            if ($nextApproval) {
                $cutmeter->update(['current_step_order' => $nextApproval->step_order]);
                $this->sendApprovalMail($cutmeter->fresh(['usermeterinfo.user']), $nextApproval, $nextApproval->approver, 'pending_approval');
            } else {
                $newStatus = $phase === 'reconnect' ? 'install' : 'approved';
                $progress = json_decode((string) $cutmeter->progress, true);
                if (!is_array($progress)) {
                    $progress = [];
                }
                $progress[] = [
                    'topic' => $newStatus,
                    'undertaker' => [$actor->id],
                    'created_at' => time(),
                    'comment' => $comment ?: 'อนุมัติครบทุกขั้นแล้ว',
                ];

                $cutmeter->update([
                    'status' => $newStatus,
                    'current_step_order' => null,
                    'progress' => json_encode($progress, JSON_UNESCAPED_UNICODE),
                ]);

                $requester = User::find($cutmeter->requested_by);
                $this->sendApprovalMail($cutmeter->fresh(['usermeterinfo.user']), $currentApproval, $requester, 'approved_complete');
            }

            return $cutmeter->fresh(['approvals.approver', 'usermeterinfo.user']);
        });
    }

    public function rejectStep(TwCutmeter $cutmeter, User $actor, string $comment): TwCutmeter
    {
        $phase = $cutmeter->status === 'reconnect_pending' ? 'reconnect' : 'cut';
        $currentApproval = TwCutmeterApproval::with(['approver', 'workflow'])
            ->where('cutmeter_id', $cutmeter->id)
            ->where('phase', $phase)
            ->where('status', 'PENDING')
            ->orderBy('step_order', 'asc')
            ->firstOrFail();

        $perm = $this->evaluateStepPermission($actor, $cutmeter, $currentApproval);
        if (!$perm['allowed']) {
            throw new \RuntimeException($perm['reason']);
        }

        return DB::transaction(function () use ($cutmeter, $currentApproval, $phase, $actor, $comment) {
            $currentApproval->update([
                'status' => 'REJECTED',
                'approver_id' => $actor->id,
                'comment' => $comment,
                'action_at' => now(),
            ]);

            TwCutmeterApproval::where('cutmeter_id', $cutmeter->id)
                ->where('phase', $phase)
                ->where('status', 'PENDING')
                ->update(['status' => 'CANCELLED', 'action_at' => now()]);

            $cutmeter->update([
                'status' => $phase === 'reconnect' ? 'cutmeter' : 'rejected',
                'current_step_order' => null,
                'comment' => $comment,
            ]);

            $requester = User::find($cutmeter->requested_by);
            $this->sendApprovalMail($cutmeter->fresh(['usermeterinfo.user']), $currentApproval, $requester, 'rejected');

            return $cutmeter->fresh(['approvals.approver', 'usermeterinfo.user']);
        });
    }

    private function seedApprovalsForPhase(TwCutmeter $cutmeter, ApprovalWorkflow $workflow, string $phase, int $orgId): ?TwCutmeterApproval
    {
        // ล้างคิวเดิมของเฟสนี้หากมี
        TwCutmeterApproval::where('cutmeter_id', $cutmeter->id)->where('phase', $phase)->delete();

        $firstApproval = null;
        foreach ($workflow->steps->sortBy('step_order') as $step) {
            $approverId = !empty($step->specific_user_id)
                ? (int) $step->specific_user_id
                : (int) (
                    User::role($step->role_name)->where('org_id_fk', $orgId)->value('id')
                    ?? User::role($step->role_name)->value('id')
                );

            $row = TwCutmeterApproval::create([
                'cutmeter_id' => $cutmeter->id,
                'phase' => $phase,
                'approval_workflow_id' => $workflow->id,
                'step_order' => (int) $step->step_order,
                'step_name' => $step->role_name ?: ($step->specificUser ? trim($step->specificUser->firstname . ' ' . $step->specificUser->lastname) : 'ผู้อนุมัติขั้นที่ ' . $step->step_order),
                'approver_id' => $approverId ?: null,
                'status' => 'PENDING',
            ]);

            if (!$firstApproval) {
                $firstApproval = $row->load('approver');
            }
        }

        return $firstApproval;
    }

    private function sendApprovalMail(TwCutmeter $cutmeter, ?TwCutmeterApproval $step, ?User $recipient, string $mailType): void
    {
        if (!$recipient || empty($recipient->email)) {
            return;
        }
        try {
            Mail::to($recipient->email)->send(new CutmeterApprovalMail($cutmeter, $step, $recipient, $mailType));
        } catch (\Throwable $e) {
            Log::warning('ส่งอีเมลแจ้งเตือนตัดมิเตอร์ไม่สำเร็จ: ' . $e->getMessage(), [
                'cutmeter_id' => $cutmeter->id,
                'recipient_email' => $recipient->email,
            ]);
        }
    }
}
