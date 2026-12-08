<?php

namespace App\Models;

use App\Models\Admin\Organization;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelfareConfigs extends Model
{
    use HasFactory;

    protected $table = 'welfare_configs';

    protected $fillable = [
        'org_id_fk',
        'min_months_active',
        'min_total_weight',
        'default_payout_amount',
        'criteria_description',
        'workflow_id',
        'contribution_fee_per_case',
        'min_wallet_balance',
        'use_central_fund_subsidy',
        'bulk_sale_profit_share_percent',
        'recycle_deduction_model',
        'recycle_fixed_fee',
        'non_recycle_model',
        'non_recycle_member_fee',
    ];

    protected $casts = [
        'use_central_fund_subsidy' => 'boolean',
        'bulk_sale_profit_share_percent' => 'decimal:2',
        'default_payout_amount' => 'decimal:2',
        'contribution_fee_per_case' => 'decimal:2',
        'min_wallet_balance' => 'decimal:2',
        'recycle_fixed_fee' => 'decimal:2',
        'non_recycle_member_fee' => 'decimal:2',
    ];

    // ความสัมพันธ์กับ Organization (ถ้ามี)
    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk');
    }

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }
}
