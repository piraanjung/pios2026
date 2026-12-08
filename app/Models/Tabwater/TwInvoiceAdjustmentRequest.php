<?php

namespace App\Models\Tabwater;

use App\Models\ApprovalWorkflow;
use App\Models\InvTransactionApprovals;
use App\Models\User;
use App\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwInvoiceAdjustmentRequest extends Model
{
    use HasFactory, BelongsToOrganization;

    protected $table = 'tw_invoice_adjustment_requests';

    protected $fillable = [
        'request_no',
        'org_id_fk',
        'meter_id_fk',
        'target_invoice_id',
        'acc_trans_id_fk',
        'adjustment_mode',
        'workflow_id_fk',
        'current_step_order',
        'status',
        'before_snapshot',
        'after_snapshot',
        'reason',
        'evidence_photo',
        'requested_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'reject_reason',
    ];

    protected $casts = [
        'before_snapshot' => 'array',
        'after_snapshot'  => 'array',
        'approved_at'     => 'datetime',
        'rejected_at'     => 'datetime',
    ];

    public function meter()
    {
        return $this->belongsTo(TwMeterInfos::class, 'meter_id_fk', 'meter_id');
    }

    public function targetInvoice()
    {
        return $this->belongsTo(TwInvoice::class, 'target_invoice_id', 'id');
    }

    public function accTransaction()
    {
        return $this->belongsTo(TwAccTransactions::class, 'acc_trans_id_fk', 'id');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id_fk');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function approvalSteps()
    {
        return $this->hasMany(InvTransactionApprovals::class, 'ref_no', 'request_no')
            ->where('module_name', 'tabwater_invoice_adjust')
            ->orderBy('step_order', 'asc');
    }

    public function auditLogs()
    {
        return $this->hasMany(TwAdjustmentAuditLog::class, 'adjustment_request_id')
            ->orderBy('id', 'desc');
    }

    public function modeLabel(): string
    {
        return match ($this->adjustment_mode) {
            'unpaid_direct'  => 'แก้ไขบิลยังไม่ชำระ (คำนวณค่าน้ำใหม่)',
            'baseline_reset' => 'ปรับฐานเลขมิเตอร์รอบปัจจุบัน (คงใบเสร็จเดิม)',
            'credit_carry'   => 'ปรับฐาน + ยกส่วนต่างไปหัก/บวกรอบปัจจุบัน',
            'void_reissue'   => 'ยกเลิกใบเสร็จเดิม (Void) + ออกบิลใหม่',
            default          => $this->adjustment_mode,
        };
    }
}
