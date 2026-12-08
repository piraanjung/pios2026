<?php

namespace App\Models\Tabwater;

use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwOwePaperApproval extends Model
{
    use HasFactory;

    protected $table = 'tw_owepaper_approvals';

    protected $fillable = [
        'batch_id',
        'approval_workflow_id',
        'step_order',
        'step_name',
        'approver_id',
        'status',
        'comment',
        'action_at',
    ];

    protected $casts = [
        'action_at' => 'datetime',
    ];

    public function batch()
    {
        return $this->belongsTo(TwOwePaperBatch::class, 'batch_id');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
