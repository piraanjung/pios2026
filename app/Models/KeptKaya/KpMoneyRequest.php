<?php

namespace App\Models\KeptKaya;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KpMoneyRequest extends Model
{
    protected $fillable = [
        'user_id', 'amount', 'verification_code', 'status', 'hold_status',
        'batch_id_fk', 'org_id_fk', 'is_proxy', 'proxy_name',
        'proxy_id_card', 'proxy_relationship', 'payout_date',
        'note', 'admin_id', 'completed_at',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function admin() {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function batch()
{
    return $this->belongsTo(KpWithdrawBatch::class, 'batch_id_fk', 'id');
}
}
