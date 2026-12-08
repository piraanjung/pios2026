<?php

namespace Database\Seeders;

use App\Models\InvCategory;
use App\Models\InvHazardLevel;
use App\Models\InvItem;
use App\Models\InvItemDetail;
use App\Models\InvLocation;
use App\Models\InvUnit;
use App\Models\Admin\Organization;
use App\Models\ApprovalWorkflow;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ค้นหา Organization ของ hongzaeng
        $organization = Organization::where('org_database', 'hongzaeng')->first();
        
        if (!$organization) {
            echo "❌ ไม่พบ Organization ที่มี org_database = 'hongzaeng'\n";
            echo "📋 กรุณาสร้าง Organization ชื่อ hongzaeng ก่อนเรียก seeder นี้\n";
            return;
        }

        $orgId = $organization->id;
        echo "✅ พบ Organization: {$organization->org_name} (ID: {$orgId})\n";

        // ===== 0. สร้าง Approval Workflows ก่อน =====
        echo "\n📌 กำลังสร้าง Approval Workflows...\n";
        $defaultWorkflow = ApprovalWorkflow::firstOrCreate(
            ['org_id_fk' => $orgId, 'name' => 'ค่าเริ่มต้น - อนุมัติปกติ'],
            [
                'org_id_fk' => $orgId,
                'name' => 'ค่าเริ่มต้น - อนุมัติปกติ',
                'description' => 'สายการอนุมัติปกติสำหรับการเบิกพัสดุ',
                'is_active' => true
            ]
        );
        echo "  ✓ Default Workflow (ID: {$defaultWorkflow->id})\n";

        $chemicalWorkflow = ApprovalWorkflow::firstOrCreate(
            ['org_id_fk' => $orgId, 'name' => 'สารเคมี - อนุมัติเข้มงวด'],
            [
                'org_id_fk' => $orgId,
                'name' => 'สารเคมี - อนุมัติเข้มงวด',
                'description' => 'สายการอนุมัติเข้มงวดสำหรับการเบิกสารเคมีอันตราย',
                'is_active' => true
            ]
        );
        echo "  ✓ Chemical Workflow (ID: {$chemicalWorkflow->id})\n";

        // ===== 1. สร้าง Units (หน่วยนับ) =====
        echo "\n📌 กำลังสร้าง Units...\n";
        $units = [
            'ชิ้น', 'กระป๋อง', 'ขวด', 'แผ่น', 'ม้วน', 'ชุด', 'ลิตร', 'กิโลกรัม',
            'กรัม', 'ตัว', 'อัน', 'เซ็ต', 'ไรม์', 'บาท', 'ศูนย์'
        ];

        $unitsMap = [];
        foreach ($units as $unitName) {
            $unit = InvUnit::firstOrCreate(
                ['org_id_fk' => $orgId, 'name' => $unitName],
                ['name' => $unitName]
            );
            $unitsMap[$unitName] = $unit->id;
            echo "  ✓ $unitName (ID: {$unit->id})\n";
        }

        // ===== 2. สร้าง Categories (หมวดหมู่) =====
        echo "\n📌 กำลังสร้าง Categories...\n";
        $categories = [
            'วัสดุสำนักงาน' => 'สินค้าและวัสดุใช้ในสำนักงาน',
            'อุปกรณ์ทำความสะอาด' => 'สินค้าและสารเคมีสำหรับทำความสะอาด',
            'วัสดุก่อสร้าง' => 'วัสดุก่อสร้างและซ่อมแซม',
            'อุปกรณ์ไฟฟ้า' => 'อุปกรณ์และชิ้นส่วนไฟฟ้า',
            'วัสดุทางการแพทย์' => 'วัสดุสำหรับการดูแลสุขภาพ',
            'สารเคมี' => 'สารเคมีอันตรายและวัสดุระเป็น',
            'เชื้อเพลิงและน้ำมัน' => 'เชื้อเพลิง น้ำมันหล่อลื่น',
            'ผลิตภัณฑ์ทั่วไป' => 'ผลิตภัณฑ์ใช้งานทั่วไป'
        ];

        $categoriesMap = [];
        foreach ($categories as $catName => $catDesc) {
            // สำหรับสารเคมี ใช้ chemicalWorkflow แม่นยำ
            $workflowId = strpos($catName, 'เคมี') !== false ? $chemicalWorkflow->id : $defaultWorkflow->id;
            
            $category = InvCategory::firstOrCreate(
                ['org_id_fk' => $orgId, 'name' => $catName],
                [
                    'org_id_fk' => $orgId,
                    'name' => $catName,
                    'approval_workflow_id' => $workflowId
                ]
            );
            $categoriesMap[$catName] = $category->id;
            echo "  ✓ $catName (ID: {$category->id})\n";
        }

        // ===== 4. สร้าง Suppliers (ผู้จัดส่ง) =====
        echo "\n📌 กำลังสร้าง Suppliers...\n";
        $suppliers = [
            ['name' => 'บริษัท ทดสอบ อุปกรณ์กรรมการ 1 จำกัด', 'phone' => '0-2345-6789', 'dept' => 'ฝ่ายจัดซื้อ'],
            ['name' => 'บริษัท ทดสอบ สิ้นค้าพัสดุ จำกัด', 'phone' => '0-8765-4321', 'dept' => 'Sales'],
            ['name' => 'จำหน่าย ตรงจากผลิตกรรม', 'phone' => '0-5555-1111', 'dept' => 'ทั่วไป'],
        ];

        $suppliersMap = [];
        $defaultSupplier = null;
        foreach ($suppliers as $sup) {
            $supplier = Supplier::firstOrCreate(
                ['org_id_fk' => $orgId, 'name' => $sup['name']],
                [
                    'org_id_fk' => $orgId,
                    'name' => $sup['name'],
                    'phone' => $sup['phone'],
                    'department' => $sup['dept'],
                    'contact_person' => 'Contact Person'
                ]
            );
            if (!$defaultSupplier) {
                $defaultSupplier = $supplier;
            }
            $suppliersMap[$sup['name']] = $supplier->id;
            echo "  ✓ {$sup['name']} (ID: {$supplier->id})\n";
        }

        // ===== 5. สร้าง Locations (ที่เก็บพัสดุ) =====
        echo "\n📌 กำลังสร้าง Locations...\n";
        $locations = [
            ['location' => 'ตู้เคมี A1', 'dept' => 'ห้องแบบ', 'desc' => 'ตู้เก็บสารเคมีแบบแรก'],
            ['location' => 'ตู้เคมี A2', 'dept' => 'ห้องแบบ', 'desc' => 'ตู้เก็บสารเคมีแบบที่สอง'],
            ['location' => 'ชั้นเก็บ B1', 'dept' => 'คลังสินค้า', 'desc' => 'ชั้นเก็บสินค้าทั่วไป'],
            ['location' => 'ชั้นเก็บ B2', 'dept' => 'คลังสินค้า', 'desc' => 'ชั้นเก็บสินค้าทั่วไปแบบที่สอง'],
            ['location' => 'ตู้วัสดุสำนักงาน', 'dept' => 'สำนักงาน', 'desc' => 'ตู้เก็บวัสดุสำนักงาน'],
            ['location' => 'ห้องน้ำมัน', 'dept' => 'ห้องเครื่องจักร', 'desc' => 'ห้องเก็บน้ำมันหล่อลื่น'],
        ];

        $locationsMap = [];
        $defaultLocation = null;
        foreach ($locations as $loc) {
            $location = InvLocation::firstOrCreate(
                ['org_id_fk' => $orgId, 'location' => $loc['location']],
                [
                    'org_id_fk' => $orgId,
                    'department' => $loc['dept'],
                    'location' => $loc['location'],
                    'description' => $loc['desc']
                ]
            );
            if (!$defaultLocation) {
                $defaultLocation = $location;
            }
            $locationsMap[$loc['location']] = $location->id;
            echo "  ✓ {$loc['location']} (ID: {$location->id})\n";
        }

        // หา User ที่จะใช้ในการ received_by
        $defaultUser = \App\Models\User::first();
        if (!$defaultUser) {
            echo "⚠️  ไม่พบ User ในระบบ - การสร้าง Item Detail อาจล้มเหลว\n";
            return;
        }
        echo "\n📌 ใช้ User: {$defaultUser->name} (ID: {$defaultUser->id}) สำหรับ received_by\n";
        echo "\n📌 กำลังสร้าง Hazard Levels...\n";
        $hazards = [
            ['code' => 'FLAM', 'name' => 'ติดไฟง่าย', 'desc' => 'สารที่ติดไฟง่ายและเพิ่มอันตราย'],
            ['code' => 'CORR', 'name' => 'กัดกร่อน', 'desc' => 'สารที่มีความเป็นกัดกร่อนสูง'],
            ['code' => 'TOX', 'name' => 'มีพิษ', 'desc' => 'สารพิษที่อาจเป็นอันตรายต่อสุขภาพ'],
            ['code' => 'OXI', 'name' => 'ออกซิไดเซอร์', 'desc' => 'สารออกซิไดเซอร์ที่เสริมการไหม้'],
            ['code' => 'PRESS', 'name' => 'ก๊าซความดัน', 'desc' => 'ก๊าซหรือสารภายใต้ความดัน'],
        ];

        $hazardsMap = [];
        foreach ($hazards as $h) {
            $hazard = InvHazardLevel::firstOrCreate(
                ['org_id_fk' => $orgId, 'code' => $h['code']],
                [
                    'name' => $h['name'],
                    'code' => $h['code'],
                    'description' => $h['desc']
                ]
            );
            $hazardsMap[$h['code']] = $hazard;
            echo "  ✓ {$h['name']} ({$h['code']}) (ID: {$hazard->id})\n";
        }

        // ===== 4. สร้าง Inventory Items =====
        echo "\n📌 กำลังสร้าง Inventory Items...\n";

        $items = [
            // วัสดุสำนักงาน
            [
                'name' => 'กระดาษ A4 (ขาว)',
                'code' => 'SKU-01001',
                'category' => 'วัสดุสำนักงาน',
                'unit' => 'ม้วน',
                'min_stock' => 50,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 100, 'lot' => 'LOT-2026-001', 'expire' => null],
                    ['qty' => 150, 'lot' => 'LOT-2026-002', 'expire' => null]
                ]
            ],
            [
                'name' => 'ปากกาลูกลื่น (สีดำ)',
                'code' => 'SKU-01002',
                'category' => 'วัสดุสำนักงาน',
                'unit' => 'ชิ้น',
                'min_stock' => 100,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 500, 'lot' => 'LOT-2026-003', 'expire' => null]
                ]
            ],
            [
                'name' => 'แฟ้มเอกสาร',
                'code' => 'SKU-01003',
                'category' => 'วัสดุสำนักงาน',
                'unit' => 'อัน',
                'min_stock' => 20,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 50, 'lot' => 'LOT-2026-004', 'expire' => null]
                ]
            ],

            // อุปกรณ์ทำความสะอาด
            [
                'name' => 'น้ำยาทำความสะอาด (ใช้ทั่วไป)',
                'code' => 'SKU-02001',
                'category' => 'อุปกรณ์ทำความสะอาด',
                'unit' => 'ลิตร',
                'min_stock' => 20,
                'is_chemical' => true,
                'return_required' => false,
                'cas_number' => 'N/A',
                'msds_link' => 'https://example.com/msds/cleaner-01',
                'hazards' => ['CORR'],
                'detail' => [
                    ['qty' => 50, 'lot' => 'LOT-2026-101', 'expire' => '2027-12-31'],
                    ['qty' => 30, 'lot' => 'LOT-2026-102', 'expire' => '2027-06-30']
                ]
            ],
            [
                'name' => 'สารฟอกขาว (Bleach)',
                'code' => 'SKU-02002',
                'category' => 'อุปกรณ์ทำความสะอาด',
                'unit' => 'ลิตร',
                'min_stock' => 10,
                'is_chemical' => true,
                'return_required' => false,
                'cas_number' => '7681-52-9',
                'msds_link' => 'https://example.com/msds/bleach-01',
                'hazards' => ['CORR', 'TOX'],
                'detail' => [
                    ['qty' => 20, 'lot' => 'LOT-2026-103', 'expire' => '2027-03-31']
                ]
            ],
            [
                'name' => 'ผ้าเช็ดทำความสะอาด',
                'code' => 'SKU-02003',
                'category' => 'อุปกรณ์ทำความสะอาด',
                'unit' => 'ม้วน',
                'min_stock' => 30,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 100, 'lot' => 'LOT-2026-104', 'expire' => null]
                ]
            ],

            // วัสดุก่อสร้าง
            [
                'name' => 'ปูนซิเมนต์ (ถุง 50 กก.)',
                'code' => 'SKU-03001',
                'category' => 'วัสดุก่อสร้าง',
                'unit' => 'ถุง',
                'min_stock' => 20,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 100, 'lot' => 'LOT-2026-201', 'expire' => null],
                    ['qty' => 50, 'lot' => 'LOT-2026-202', 'expire' => null]
                ]
            ],
            [
                'name' => 'ทราย (ตัน)',
                'code' => 'SKU-03002',
                'category' => 'วัสดุก่อสร้าง',
                'unit' => 'ตัน',
                'min_stock' => 5,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 50, 'lot' => 'LOT-2026-203', 'expire' => null]
                ]
            ],

            // อุปกรณ์ไฟฟ้า
            [
                'name' => 'สายไฟฟ้า 2.5 ตร.มม. (ม้วน)',
                'code' => 'SKU-04001',
                'category' => 'อุปกรณ์ไฟฟ้า',
                'unit' => 'ม้วน',
                'min_stock' => 5,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 20, 'lot' => 'LOT-2026-301', 'expire' => null]
                ]
            ],
            [
                'name' => 'หลอดไฟ LED (แสงขาว)',
                'code' => 'SKU-04002',
                'category' => 'อุปกรณ์ไฟฟ้า',
                'unit' => 'ชิ้น',
                'min_stock' => 20,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 50, 'lot' => 'LOT-2026-302', 'expire' => '2029-12-31']
                ]
            ],

            // วัสดุทางการแพทย์
            [
                'name' => 'แอลกอฮอล์ 70% (ฆ่าเชื้อ)',
                'code' => 'SKU-05001',
                'category' => 'วัสดุทางการแพทย์',
                'unit' => 'ลิตร',
                'min_stock' => 10,
                'is_chemical' => true,
                'return_required' => false,
                'cas_number' => '64-17-5',
                'msds_link' => 'https://example.com/msds/ethanol-70',
                'hazards' => ['FLAM'],
                'detail' => [
                    ['qty' => 20, 'lot' => 'LOT-2026-401', 'expire' => '2027-12-31'],
                    ['qty' => 15, 'lot' => 'LOT-2026-402', 'expire' => '2027-06-30']
                ]
            ],
            [
                'name' => 'ผ้าก๊อซ (แบบพัฒนาบรรจุ)',
                'code' => 'SKU-05002',
                'category' => 'วัสดุทางการแพทย์',
                'unit' => 'แพ็ค',
                'min_stock' => 50,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 200, 'lot' => 'LOT-2026-403', 'expire' => '2028-12-31']
                ]
            ],
            [
                'name' => 'ยาหลวงแผนโบราณ',
                'code' => 'SKU-05003',
                'category' => 'วัสดุทางการแพทย์',
                'unit' => 'กล่อง',
                'min_stock' => 20,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 50, 'lot' => 'LOT-2026-404', 'expire' => '2028-06-30']
                ]
            ],

            // สารเคมี
            [
                'name' => 'กรด Sulfuric (H2SO4)',
                'code' => 'SKU-06001',
                'category' => 'สารเคมี',
                'unit' => 'ลิตร',
                'min_stock' => 5,
                'is_chemical' => true,
                'return_required' => true,
                'cas_number' => '7664-93-9',
                'msds_link' => 'https://example.com/msds/sulfuric-acid',
                'hazards' => ['CORR', 'TOX'],
                'detail' => [
                    ['qty' => 10, 'lot' => 'LOT-2026-501', 'expire' => '2028-12-31']
                ]
            ],
            [
                'name' => 'โซเดียมไฮดรอกไซด์ (NaOH)',
                'code' => 'SKU-06002',
                'category' => 'สารเคมี',
                'unit' => 'กิโลกรัม',
                'min_stock' => 5,
                'is_chemical' => true,
                'return_required' => true,
                'cas_number' => '1310-73-2',
                'msds_link' => 'https://example.com/msds/naoh',
                'hazards' => ['CORR'],
                'detail' => [
                    ['qty' => 20, 'lot' => 'LOT-2026-502', 'expire' => '2029-12-31']
                ]
            ],

            // เชื้อเพลิงและน้ำมัน
            [
                'name' => 'น้ำมันเบนซิน (RON 95)',
                'code' => 'SKU-07001',
                'category' => 'เชื้อเพลิงและน้ำมัน',
                'unit' => 'ลิตร',
                'min_stock' => 50,
                'is_chemical' => true,
                'return_required' => false,
                'cas_number' => 'Mix',
                'hazards' => ['FLAM'],
                'detail' => [
                    ['qty' => 500, 'lot' => 'LOT-2026-601', 'expire' => '2027-12-31']
                ]
            ],
            [
                'name' => 'น้ำมันหล่อลื่น (SAE 40)',
                'code' => 'SKU-07002',
                'category' => 'เชื้อเพลิงและน้ำมัน',
                'unit' => 'ลิตร',
                'min_stock' => 20,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 100, 'lot' => 'LOT-2026-602', 'expire' => null],
                    ['qty' => 50, 'lot' => 'LOT-2026-603', 'expire' => null]
                ]
            ],

            // ผลิตภัณฑ์ทั่วไป
            [
                'name' => 'สบู่ล้างมือ (ขวด)',
                'code' => 'SKU-08001',
                'category' => 'ผลิตภัณฑ์ทั่วไป',
                'unit' => 'ขวด',
                'min_stock' => 30,
                'is_chemical' => false,
                'return_required' => false,
                'detail' => [
                    ['qty' => 100, 'lot' => 'LOT-2026-701', 'expire' => '2027-12-31']
                ]
            ],
        ];

        foreach ($items as $itemData) {
            echo "\n  📦 สร้าง: {$itemData['name']}\n";

            $item = InvItem::firstOrCreate(
                ['org_id_fk' => $orgId, 'code' => $itemData['code']],
                [
                    'org_id_fk' => $orgId,
                    'inv_category_id_fk' => $categoriesMap[$itemData['category']],
                    'name' => $itemData['name'],
                    'code' => $itemData['code'],
                    'unit' => $itemData['unit'],
                    'min_stock' => $itemData['min_stock'],
                    'is_chemical' => $itemData['is_chemical'],
                    'return_required' => $itemData['return_required'],
                    'cas_number' => $itemData['cas_number'] ?? null,
                    'msds_link' => $itemData['msds_link'] ?? null,
                ]
            );

            // เพิ่ม Hazards
            if ($itemData['is_chemical'] && isset($itemData['hazards'])) {
                foreach ($itemData['hazards'] as $hazardCode) {
                    $item->hazards()->attach($hazardsMap[$hazardCode]->id);
                }
                echo "     ✓ เพิ่ม hazards: " . implode(', ', $itemData['hazards']) . "\n";
            }

            // เพิ่ม Item Details (Lot)
            foreach ($itemData['detail'] as $detail) {
                $itemDetail = InvItemDetail::firstOrCreate(
                    [
                        'inv_item_id_fk' => $item->id,
                        'lot_number' => $detail['lot'],
                    ],
                    [
                        'inv_item_id_fk' => $item->id,
                        'lot_number' => $detail['lot'],
                        'reference_doc' => 'PO-2026-001',
                        'supplier_id_fk' => $defaultSupplier->id,
                        'initial_qty' => $detail['qty'],
                        'current_qty' => $detail['qty'],
                        'conversion_rate' => 1,
                        'expire_date' => $detail['expire'],
                        'received_date' => now()->subDays(10),
                        'received_by' => $defaultUser->id,
                        'location_id_fk' => $defaultLocation->id,
                        'status' => 'ACTIVE'
                    ]
                );
                echo "     ✓ Lot: {$detail['lot']} - Qty: {$detail['qty']}\n";
            }
        }

        echo "\n✅ Inventory Seeding สำหรับ hongzaeng เสร็จสิ้น!\n";
        echo "📊 สรุป:\n";
        echo "   - Approval Workflows: 2 workflow\n";
        echo "   - Units: " . count($unitsMap) . " หน่วย\n";
        echo "   - Categories: " . count($categoriesMap) . " หมวดหมู่\n";
        echo "   - Suppliers: " . count($suppliersMap) . " ผู้จัดส่ง\n";
        echo "   - Locations: " . count($locationsMap) . " สถานที่เก็บ\n";
        echo "   - Hazard Levels: " . count($hazardsMap) . " ระดับ\n";
        echo "   - Items: " . count($items) . " รายการ\n";
    }
}
