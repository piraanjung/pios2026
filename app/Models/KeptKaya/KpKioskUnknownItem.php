<?php

namespace App\Models\KeptKaya;

use App\Models\Kiosk\Kiosk;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KpKioskUnknownItem extends Model
{
    use HasFactory;

    protected $table = 'kp_kiosk_unknown_items';

    protected $fillable = [
        'kp_purchase_trans_id', // เชื่อมกับ Transaction Header (kp_purchase_transactions.id)
        'org_id_fk',
        'kiosk_id_fk',
        'user_id_fk',
        'detected_label',       // ชื่อคลาสขยะที่ AI อ่านได้
        'confidence_score',     // ค่า % ความมั่นใจตอน AI ตรวจจับ
        'image_path',           // พาร์ทรูปภาพขยะแปลกปลอมใบนี้
        'status',               // สถานะ: 'pending_review', 'verified', 'rejected'
        'admin_note',           // ข้อความตักเตือนหรือหมายเหตุจาก Admin
        'reviewed_by',          // รหัส Admin ผู้ตรวจสอบ
        'reviewed_at',          // วันเวลาที่ Admin ตรวจสอบ
        'user_warned_at',       // วันเวลาที่แสดงแจ้งเตือน User ตอนเข้าใช้งานหน้าตู้ครั้งถัดไป
    ];

    protected $casts = [
        'confidence_score' => 'integer',
        'reviewed_at'      => 'datetime',
        'user_warned_at'   => 'datetime',
    ];

    public function transaction()
    {
        return $this->belongsTo(KpPurchaseTransaction::class, 'kp_purchase_trans_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id_fk', 'id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'id');
    }

    public function kiosk()
    {
        return $this->belongsTo(Kiosk::class, 'kiosk_id_fk', 'id');
    }
}
