<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Admin\Organization; // 👈 import Model เดิมของคุณ

class InvItem extends Model
{
    use HasFactory;

    protected $table = 'inv_items';

    protected $fillable = [
        'org_id_fk', 'inv_category_id_fk', 'inv_unit_id_fk', 'name', 'code',
        'description', 'min_stock', 'unit', 'unit_price', 'is_chemical', 'return_required',
        'image_path', 'cas_number', 'expire_date',
        'msds_link', // <--- เพิ่มตรงนี้
    ];

    // ✅ เชื่อมกลับไปหา Organization เดิม
    public function organization() {
        return $this->belongsTo(Organization::class, 'org_id_fk', 'id');
    }

    // เชื่อมหมวดหมู่
    public function category() {
        return $this->belongsTo(InvCategory::class, 'inv_category_id_fk', 'id');
    }

    // เชื่อมหน่วยนับ
    public function unitRef() {
        return $this->belongsTo(InvUnit::class, 'inv_unit_id_fk', 'id');
    }
    public function details()
    {
        return $this->hasMany(InvItemDetail::class, 'inv_item_id_fk', 'id');
    }

    public function hazards()
    {
        return $this->belongsToMany(InvHazardLevel::class, 'inv_item_hazard', 'inv_item_id', 'inv_hazard_level_id');
    }

    // 2. ปรับชื่อ Accessor นับจำนวนรายการ/ล็อตที่ยังใช้งานอยู่ (เปลี่ยนจาก Bottles เป็น Items/Details)
    public function getActiveDetailsCountAttribute()
    {
        return $this->details()->where('status', 'ACTIVE')->count();
    }

    // 3. รวมปริมาณคงเหลือทั้งหมด (อันเดิมดีอยู่แล้ว ใช้ต่อได้เลยครับ)
    public function getTotalStockAttribute()
    {
        return $this->details()->where('status', 'ACTIVE')->sum('current_qty');
    }
    public function transactions()
    {
        return $this->hasMany(InvTransaction::class, 'inv_item_id_fk');
    }

    public function getPendingQtyAttribute()
    {
        return $this->transactions()
                    ->where('status', 'PENDING')
                    ->sum('quantity');
    }
}
