<?php

namespace App\Models\FoodWaste;

use App\Models\Admin\Organization;
use App\Models\FoodWaste\FoodWasteUserPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class FoodWasteAccount extends Model {

    protected $table = 'food_waste_accounts';
    protected $fillable = [
        'user_id',
        'org_id_fk',
        'fw_pref_id_fk',
        'points_balance',            // แต้มสะสมจากขยะเปียก
        'money_balance',             // เงินสะสม (ถ้ามี)
        'total_weight_kg',           // น้ำหนักรวมที่ส่งมา (กิโลกรัม)
        'last_contributed_at'        // วันที่ส่งขยะล่าสุด (เพิ่มไว้จะดีมาก)
    ];

    protected $casts = [
        'points_balance' => 'integer',
        'money_balance' => 'decimal:2',
        'total_weight_kg' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function preference()
    {
        return $this->belongsTo(FoodWasteUserPreference::class, 'fw_pref_id_fk');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk');
    }
}
