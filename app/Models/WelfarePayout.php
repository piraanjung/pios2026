<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelfarePayout extends Model
{
    use HasFactory;

    protected $table = 'welfare_payouts';

    protected $fillable = [
        'org_id_fk',
        'user_id',
        'deceased_name',
        'beneficiary_name',
        'amount',
        'fund_subsidy_amount',
        'member_collected_target',
        'requester_id',
        'approver_id',
        'current_step_id',
        'status',
        'voucher_no',
        'payout_channel',
        'beneficiary_bank_info',
        'transfer_slip_img',
        'paid_at',
        'note',
        'death_certificate_img',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'fund_subsidy_amount' => 'decimal:2',
        'member_collected_target' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public function currentStep()
    {
        return $this->belongsTo(ApprovalWorkflowStep::class, 'current_step_id');
    }

    public function logs()
    {
        return $this->hasMany(WelfarePayoutLog::class, 'payout_id')->orderBy('created_at', 'desc');
    }

    public function contributions()
    {
        return $this->hasMany(WelfareContribution::class, 'payout_id');
    }
}