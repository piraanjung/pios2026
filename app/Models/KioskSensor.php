<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KioskSensor extends Model
{
    protected $table = 'kiosk_sensors';
    protected $fillable = [
        'kiosk_id',
        'sensor_code',
        'sensor_name',
        'sensor_type',
        'status',
        'last_val',
        'error_message',
        'last_ping_at',
    ];

    protected $casts = [
        'last_ping_at' => 'datetime',
    ];

    public function kiosk()
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id', 'id');
    }
}
