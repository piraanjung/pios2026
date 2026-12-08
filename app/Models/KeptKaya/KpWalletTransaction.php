<?php

namespace App\Models\KeptKaya;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class KpWalletTransaction extends Model
{
    protected $table = 'kp_wallet_transactions';
    public $timestamps = false;

    protected $fillable = [
        'org_id_fk',
        'user_id',
        'member_id',
        'bank_account_id',
        'tx_type',
        'amount_delta',
        'points_delta',
        'balance_after',
        'points_after',
        'held_after',
        'reference_type',
        'reference_id',
        'actor_id',
        'remark',
        'created_at',
    ];

    protected $casts = [
        'amount_delta'  => 'decimal:2',
        'points_delta'  => 'decimal:2',
        'balance_after' => 'decimal:2',
        'points_after'  => 'decimal:2',
        'held_after'    => 'decimal:2',
        'created_at'    => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
