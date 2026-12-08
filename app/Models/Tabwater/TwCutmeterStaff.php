<?php

namespace App\Models\Tabwater;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TwCutmeterStaff extends Model
{
    protected $table = 'tw_cutmeter_staffs';

    protected $fillable = [
        'cutmeter_id',
        'org_id_fk',
        'user_id',
        'task_type', // 'cut' | 'reconnect'
        'performed_at',
    ];

    protected $casts = [
        'performed_at' => 'datetime',
    ];

    public function cutmeter()
    {
        return $this->belongsTo(TwCutmeter::class, 'cutmeter_id');
    }

    public function staffUser()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
