<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Admin\Organization;
use App\Traits\BelongsToOrganization;

class Kiosk extends Model
{
    use HasFactory;
    use BelongsToOrganization;

    protected $primaryKey = 'id';
    public $incrementing = true;

    protected $fillable = [
        'id',
        'org_id_fk',
        'name',
        'address',
        'lat',
        'lng',
        'status',
        'total_waste_count',
        'max_bottle_capacity',
        'current_bottle_count',
        'bin_distance_cm',
        'bin_fill_percent',
        'last_online_at',
        'last_error_summary',
        'config',
        'current_user_id',
    ];

    protected $casts = [
        'last_online_at' => 'datetime',
        'bin_distance_cm' => 'float',
        'bin_fill_percent' => 'integer',
        'config' => 'array',
    ];

    public static function defaultConfig(): array
    {
        return [
            'ws_mode' => 'lan',
            'ws_url' => 'ws://192.168.1.50:81',
            'admin_pin' => '123456',
            'zone_ref' => ['x' => 20, 'y' => 12, 'w' => 60, 'h' => 76],
            'idle_timeout_minutes' => 5,
            'ultrasonic_detect_cm' => 13,
            'bin_empty_cm' => 70,
            'bin_full_cm' => 15,
            'models' => [
                'object_detect' => 'https://teachablemachine.withgoogle.com/models/n_4Cu6X1N/',
                'secondary'     => 'https://teachablemachine.withgoogle.com/models/87UPguPsX/',
                'cap_detect'    => 'https://teachablemachine.withgoogle.com/models/-P-FF13LN/',
            ],
            'multi_slot' => [
                'enabled' => true,
                'total_slots' => 5,
                'master_lan_ip' => '192.168.1.100',
                'master_lan_port' => 8765,
                'slot_ws_urls' => [
                    '1' => 'ws://192.168.1.50:81',
                    '2' => 'ws://192.168.1.51:81',
                    '3' => 'ws://192.168.1.52:81',
                    '4' => 'ws://192.168.1.53:81',
                    '5' => 'ws://192.168.1.54:81',
                ],
            ],
            'config_version' => 1,
        ];
    }

    public function resolvedConfig(): array
    {
        $defaults = self::defaultConfig();
        $saved = is_array($this->config) ? $this->config : [];

        return array_replace_recursive($defaults, $saved);
    }

    public function sensors()
    {
        return $this->hasMany(KioskSensor::class, 'kiosk_id', 'id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk', 'id');
    }
}
