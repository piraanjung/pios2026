<?php

namespace App\Models\Tabwater;

use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TwCutmeterApproval extends Model
{
    protected $table = 'tw_cutmeter_approvals';

    protected $fillable = [
        'cutmeter_id',
        'phase',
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

    public function cutmeter()
    {
        return $this->belongsTo(TwCutmeter::class, 'cutmeter_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'approval_workflow_id');
    }
}
