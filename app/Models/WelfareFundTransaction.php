<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelfareFundTransaction extends Model
{
    use HasFactory;

    protected $table = 'welfare_fund_transactions';

    protected $fillable = [
        'org_id_fk',
        'tx_no',
        'direction',
        'tx_type',
        'amount',
        'balance_after',
        'payment_method',
        'reference_type',
        'reference_id',
        'user_id',
        'actor_id',
        'slip_img',
        'note',
        'tx_date',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'tx_date' => 'datetime',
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
