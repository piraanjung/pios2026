<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelfareContribution extends Model
{
    use HasFactory;

    protected $table = 'welfare_contributions';

    protected $fillable = [
        'org_id_fk',
        'user_id',
        'payout_id',
        'amount',
        'payment_method',
        'status',
        'receipt_no',
        'collected_by',
        'wallet_tx_id',
        'paid_at',
        'slip_img',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function payout()
    {
        return $this->belongsTo(WelfarePayout::class, 'payout_id');
    }
}