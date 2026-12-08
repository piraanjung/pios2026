<?php

namespace App\Models\Tabwater;

use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwOwePaperBatch extends Model
{
    use HasFactory;

    protected $table = 'tw_owepaper_batches';

    protected $fillable = [
        'org_id_fk',
        'batch_no',
        'doc_prefix',
        'notice_date',
        'due_date_text',
        'signatory_id',
        'signer_name',
        'signer_position',
        'signer_signature_img',
        'requires_workflow',
        'approval_workflow_id',
        'current_step_order',
        'status',
        'total_meters',
        'total_amount',
        'requested_by',
        'printed_at',
        'comment',
    ];

    protected $casts = [
        'notice_date' => 'date',
        'requires_workflow' => 'boolean',
        'total_meters' => 'integer',
        'total_amount' => 'float',
        'printed_at' => 'datetime',
    ];

    public const STATUS_LABELS = [
        'pending_approval' => 'รออนุมัติตาม Workflow',
        'approved' => 'อนุมัติแล้ว (พร้อมพิมพ์หนังสือ)',
        'printed' => 'อนุมัติและพิมพ์แล้ว',
        'rejected' => 'ไม่อนุมัติ / ตีกลับ',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function items()
    {
        return $this->hasMany(TwOwePaperBatchItem::class, 'batch_id');
    }

    public function approvals()
    {
        return $this->hasMany(TwOwePaperApproval::class, 'batch_id')->orderBy('step_order', 'asc');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
