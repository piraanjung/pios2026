<?php

namespace App\Models\Tabwater;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TwAdjustmentAuditLog extends Model
{
    use HasFactory;

    protected $table = 'tw_adjustment_audit_logs';
    public $timestamps = false;

    protected $fillable = [
        'org_id_fk',
        'adjustment_request_id',
        'request_no',
        'meter_id_fk',
        'invoice_id_fk',
        'acc_trans_id_fk',
        'action',
        'step_order',
        'actor_id',
        'ip_address',
        'before_data',
        'after_data',
        'remark',
        'created_at',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data'  => 'array',
        'created_at'  => 'datetime',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
