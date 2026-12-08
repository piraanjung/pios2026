<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WelfareMember extends Model
{
    use HasFactory;

    protected $table = 'welfare_members';

    protected $fillable = [
        'org_id_fk',
        'user_id',
        'membership_type',
        'status',
        'prepaid_balance',
        'total_contributed',
        'registered_at',
        'note',
    ];

    protected $casts = [
        'prepaid_balance' => 'decimal:2',
        'total_contributed' => 'decimal:2',
        'registered_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}