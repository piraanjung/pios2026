<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KpBankAccount extends Model
{
    protected $table = 'kp_bank_accounts';

    protected $fillable = [
        'user_id',
        'org_id_fk',
        'entity_type',
        'account_no',
        'balance',
        'held_balance',
        'points',
        'total_weight',
        'total_carbon',
        'status',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'points'  => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}

