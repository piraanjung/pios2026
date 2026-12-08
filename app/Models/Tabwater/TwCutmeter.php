<?php

namespace App\Models\Tabwater;

use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwCutmeter extends Model
{
    use HasFactory;

    protected $table = 'tw_cutmeter';

    protected $fillable = [
        'org_id_fk',
        'doc_no',
        'meter_id_fk',
        'request_type',
        'reason',
        'owe_count',
        'warning_print',
        'status',
        'progress',
        'requires_workflow',
        'approval_workflow_id',
        'current_step_order',
        'requested_by',
        'operate_by',
        'install_operate_by',
        'comment',
        'cut_meter_reading',
        'cut_at',
        'cut_by',
        'reconnect_requested_at',
        'installed_meter_reading',
        'new_factory_no',
        'reconnect_fee',
        'reconnected_at',
        'installed_by',
    ];

    protected $casts = [
        'requires_workflow' => 'boolean',
        'cut_meter_reading' => 'float',
        'installed_meter_reading' => 'float',
        'reconnect_fee' => 'float',
        'cut_at' => 'datetime',
        'reconnect_requested_at' => 'datetime',
        'reconnected_at' => 'datetime',
    ];

    public const STATUS_LABELS = [
        'pending_approval' => 'รออนุมัติตาม Workflow (ตัดมิเตอร์)',
        'approved' => 'อนุมัติแล้ว (รอเจ้าหน้าที่ตัดหน้างาน)',
        'pending' => 'รอดำเนินการตัดมิเตอร์',
        'cutmeter' => 'ตัดมิเตอร์แล้ว (ระงับการใช้งาน)',
        'reconnect_pending' => 'รออนุมัติขอต่อมิเตอร์กลับคืน',
        'install' => 'อนุมัติต่อกลับแล้ว (รอช่างติดตั้ง)',
        'complete' => 'ต่อมิเตอร์กลับมาใช้งานปกติแล้ว',
        'rejected' => 'ไม่อนุมัติ / ตีกลับ',
        'cancel' => 'ยกเลิกรายการ',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function usermeterinfo()
    {
        return $this->belongsTo(TwMeterInfos::class, 'meter_id_fk', 'meter_id');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function cutByUser()
    {
        return $this->belongsTo(User::class, 'cut_by');
    }

    public function installedByUser()
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    public function approvals()
    {
        return $this->hasMany(TwCutmeterApproval::class, 'cutmeter_id')->orderBy('step_order', 'asc');
    }

    public function staffAssignments()
    {
        return $this->hasMany(TwCutmeterStaff::class, 'cutmeter_id');
    }

    public function getCutStaffIdsAttribute(): array
    {
        $fromPivot = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments->where('task_type', 'cut')->pluck('user_id')->map(fn ($v) => (int) $v)->values()->all()
            : [];
        if (!empty($fromPivot)) {
            return $fromPivot;
        }
        return array_values(array_filter(array_map('intval', explode('|', (string) $this->operate_by))));
    }

    public function getReconnectStaffIdsAttribute(): array
    {
        $fromPivot = $this->relationLoaded('staffAssignments')
            ? $this->staffAssignments->where('task_type', 'reconnect')->pluck('user_id')->map(fn ($v) => (int) $v)->values()->all()
            : [];
        if (!empty($fromPivot)) {
            return $fromPivot;
        }
        return array_values(array_filter(array_map('intval', explode('|', (string) $this->install_operate_by))));
    }
}
