<?php

namespace App\Models\Admin;

use App\Models\ApprovalWorkflow;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrgDocumentWorkflow extends Model
{
    use HasFactory;

    protected $connection = 'envsogo_main';
    protected $table = 'org_document_workflows';

    protected $fillable = [
        'org_id_fk',
        'doc_type',
        'workflow_id',
        'require_online_approval',
        'include_requester',
        'requester_label',
        'sign_layout',
        'is_active',
    ];

    protected $casts = [
        'org_id_fk' => 'integer',
        'workflow_id' => 'integer',
        'require_online_approval' => 'boolean',
        'include_requester' => 'boolean',
        'is_active' => 'boolean',
    ];

    /**
     * Registry of configurable Tabwater reports & printable documents.
     */
    public const DOC_TYPES = [
        'dailypayment_cover' => [
            'label' => 'ใบนำส่งเงินรายวัน (ใบปะหน้า)',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้รับเงิน',
            'default_sign_layout' => 'horizontal',
        ],
        'dailypayment_report' => [
            'label' => 'รายงานรับชำระค่าน้ำประจำวัน (ตาราง)',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำรายงาน',
            'default_sign_layout' => 'horizontal',
        ],
        'p17_report' => [
            'label' => 'ทะเบียนรายตัวลูกหนี้ (ป.17)',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'owe_report' => [
            'label' => 'รายงานลูกหนี้ค้างชำระ',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'ledger_report' => [
            'label' => 'รายงานบัญชีคุมผู้ใช้น้ำ (ป.31)',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'water_used_report' => [
            'label' => 'รายงานปริมาณการใช้น้ำรายเดือน',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'meter_record_history' => [
            'label' => 'รายงานประวัติการจดเลขมิเตอร์',
            'category' => 'รายงานและการเงิน',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'receipt' => [
            'label' => 'ใบเสร็จรับเงิน / สำเนาใบเสร็จรับเงิน',
            'category' => 'เอกสารการรับชำระและทวงหนี้',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้รับเงิน',
            'default_sign_layout' => 'horizontal',
        ],
        'owepaper' => [
            'label' => 'หนังสือแจ้งเตือนชำระหนี้ค้าง',
            'category' => 'เอกสารการรับชำระและทวงหนี้',
            'supports_online_approval' => true,
            'default_include_requester' => false,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'vertical',
        ],
        'cutmeter_cut' => [
            'label' => 'คำขอ / คำสั่งอนุมัติตัดมิเตอร์',
            'category' => 'งานตัด/ต่อมิเตอร์และแก้ไขบิล',
            'supports_online_approval' => true,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้ยื่นคำขอ / เจ้าหน้าที่ประปา',
            'default_sign_layout' => 'horizontal',
        ],
        'cutmeter_reconnect' => [
            'label' => 'คำขออนุมัติต่อมิเตอร์กลับคืน',
            'category' => 'งานตัด/ต่อมิเตอร์และแก้ไขบิล',
            'supports_online_approval' => true,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้ยื่นคำขอ / เจ้าหน้าที่ประปา',
            'default_sign_layout' => 'horizontal',
        ],
        'invoice_adjust' => [
            'label' => 'คำขอปรับปรุงมิเตอร์ / แก้ไขบิลประปา',
            'category' => 'งานตัด/ต่อมิเตอร์และแก้ไขบิล',
            'supports_online_approval' => true,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้ยื่นคำขอ',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_daily_collection' => [
            'label' => 'รายงานสรุปรับเงินประจำวัน (ขยะรายปี)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำรายงาน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_remittance' => [
            'label' => 'ใบนำส่งเงินค่าขยะรายปี (Remittance)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้นำส่งเงิน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_arrears' => [
            'label' => 'รายงานลูกหนี้ค้างชำระ (ขยะรายปี)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำรายงาน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_zone_summary' => [
            'label' => 'รายงานสรุปยอดจัดเก็บรายโซน (ขยะรายปี)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำรายงาน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_receipt_control' => [
            'label' => 'ทะเบียนคุมใบเสร็จรับเงิน (ขยะรายปี)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำรายงาน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_service_points' => [
            'label' => 'รายชื่อจุดเก็บขยะรายปี (Service Points)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_damaged_bins' => [
            'label' => 'รายงานถังขยะชำรุด/แจ้งซ่อม (ขยะรายปี)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำ',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_korkor3' => [
            'label' => 'ทะเบียนคุมผู้ชำระค่าธรรมเนียม (กค.3)',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำทะเบียน',
            'default_sign_layout' => 'horizontal',
        ],
        'annual_trash_invoice' => [
            'label' => 'ใบแจ้งหนี้ค่าจัดเก็บขยะรายปี',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'ผู้จัดทำใบแจ้งหนี้',
            'default_sign_layout' => 'vertical',
        ],
        'annual_trash_receipt' => [
            'label' => 'ใบเสร็จรับเงินค่าธรรมเนียมเก็บขยะรายปี',
            'category' => 'ระบบจัดเก็บขยะรายปี (Annual Trash)',
            'supports_online_approval' => false,
            'default_include_requester' => true,
            'default_requester_label' => 'เจ้าหน้าที่ผู้รับเงิน',
            'default_sign_layout' => 'horizontal',
        ],
    ];

    public function workflow()
    {
        return $this->belongsTo(ApprovalWorkflow::class, 'workflow_id');
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'org_id_fk');
    }
}
