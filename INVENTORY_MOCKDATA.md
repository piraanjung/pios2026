# 📦 Inventory Mock Data - hongzaeng Database

## Overview

ได้สร้างข้อมูล Mock สำหรับ Inventory Module ในฐานข้อมูล **hongzaeng** (ห้องแซง) เพื่อใช้ในการทดสอบและพัฒนา

## 🎯 Data Summary

### 1. **Approval Workflows** (2 Workflow)
- **Default Workflow**: สายการอนุมัติปกติสำหรับการเบิกพัสดุ
- **Chemical Workflow**: สายการอนุมัติเข้มงวดสำหรับการเบิกสารเคมีอันตราย

### 2. **Units (หน่วยนับ)** - 15 หน่วย
```
ชิ้น, กระป๋อง, ขวด, แผ่น, ม้วน, ชุด, ลิตร, กิโลกรัม, 
กรัม, ตัว, อัน, เซ็ต, ไรม์, บาท, ศูนย์
```

### 3. **Categories (หมวดหมู่)** - 8 หมวดหมู่
1. **วัสดุสำนักงาน** - สินค้าและวัสดุใช้ในสำนักงาน
2. **อุปกรณ์ทำความสะอาด** - สารเคมีสำหรับทำความสะอาด
3. **วัสดุก่อสร้าง** - วัสดุก่อสร้างและซ่อมแซม
4. **อุปกรณ์ไฟฟ้า** - อุปกรณ์และชิ้นส่วนไฟฟ้า
5. **วัสดุทางการแพทย์** - วัสดุสำหรับการดูแลสุขภาพ
6. **สารเคมี** - สารเคมีอันตรายและวัสดุระเป็น (Chemical Workflow)
7. **เชื้อเพลิงและน้ำมัน** - เชื้อเพลิง น้ำมันหล่อลื่น
8. **ผลิตภัณฑ์ทั่วไป** - ผลิตภัณฑ์ใช้งานทั่วไป

### 4. **Suppliers (ผู้จัดส่ง)** - 3 ผู้จัดส่ง
- บริษัท ทดสอบ อุปกรณ์กรรมการ 1 จำกัด
- บริษัท ทดสอบ สิ้นค้าพัสดุ จำกัด
- จำหน่าย ตรงจากผลิตกรรม

### 5. **Locations (ที่เก็บพัสดุ)** - 6 สถานที่
- ตู้เคมี A1 (ห้องแบบ)
- ตู้เคมี A2 (ห้องแบบ)
- ชั้นเก็บ B1 (คลังสินค้า)
- ชั้นเก็บ B2 (คลังสินค้า)
- ตู้วัสดุสำนักงาน (สำนักงาน)
- ห้องน้ำมัน (ห้องเครื่องจักร)

### 6. **Hazard Levels (ระดับอันตราย)** - 5 ระดับ
| Code | Name | Description |
|------|------|-------------|
| FLAM | ติดไฟง่าย | สารที่ติดไฟง่ายและเพิ่มอันตราย |
| CORR | กัดกร่อน | สารที่มีความเป็นกัดกร่อนสูง |
| TOX | มีพิษ | สารพิษที่อาจเป็นอันตรายต่อสุขภาพ |
| OXI | ออกซิไดเซอร์ | สารออกซิไดเซอร์ที่เสริมการไหม้ |
| PRESS | ก๊าซความดัน | ก๊าซหรือสารภายใต้ความดัน |

### 7. **Inventory Items** - 18 รายการ

#### 📋 วัสดุสำนักงาน
1. **กระดาษ A4 (ขาว)** - SKU-01001
   - Unit: ม้วน | Min Stock: 50
   - Lots: 100 + 150 = 250 ม้วน

2. **ปากกาลูกลื่น (สีดำ)** - SKU-01002
   - Unit: ชิ้น | Min Stock: 100
   - Lots: 500 ชิ้น

3. **แฟ้มเอกสาร** - SKU-01003
   - Unit: อัน | Min Stock: 20
   - Lots: 50 อัน

#### 🧹 อุปกรณ์ทำความสะอาด
4. **น้ำยาทำความสะอาด (ใช้ทั่วไป)** - SKU-02001
   - Unit: ลิตร | Min Stock: 20
   - Chemical: Yes | Hazard: กัดกร่อน
   - Lots: 50 + 30 = 80 ลิตร

5. **สารฟอกขาว (Bleach)** - SKU-02002
   - Unit: ลิตร | Min Stock: 10
   - Chemical: Yes | CAS: 7681-52-9 | Hazards: กัดกร่อน, มีพิษ
   - Lots: 20 ลิตร

6. **ผ้าเช็ดทำความสะอาด** - SKU-02003
   - Unit: ม้วน | Min Stock: 30
   - Lots: 100 ม้วน

#### 🏗️ วัสดุก่อสร้าง
7. **ปูนซิเมนต์ (ถุง 50 กก.)** - SKU-03001
   - Unit: ถุง | Min Stock: 20
   - Lots: 100 + 50 = 150 ถุง

8. **ทราย (ตัน)** - SKU-03002
   - Unit: ตัน | Min Stock: 5
   - Lots: 50 ตัน

#### ⚡ อุปกรณ์ไฟฟ้า
9. **สายไฟฟ้า 2.5 ตร.มม. (ม้วน)** - SKU-04001
   - Unit: ม้วน | Min Stock: 5
   - Lots: 20 ม้วน

10. **หลอดไฟ LED (แสงขาว)** - SKU-04002
    - Unit: ชิ้น | Min Stock: 20
    - Lots: 50 ชิ้น | Expire: 2029-12-31

#### 🏥 วัสดุทางการแพทย์
11. **แอลกอฮอล์ 70% (ฆ่าเชื้อ)** - SKU-05001
    - Unit: ลิตร | Min Stock: 10
    - Chemical: Yes | CAS: 64-17-5 | Hazard: ติดไฟง่าย
    - Lots: 20 + 15 = 35 ลิตร | Expire: 2027-06-30 ถึง 2027-12-31

12. **ผ้าก๊อซ (แบบพัฒนาบรรจุ)** - SKU-05002
    - Unit: แพ็ค | Min Stock: 50
    - Lots: 200 แพ็ค | Expire: 2028-12-31

13. **ยาหลวงแผนโบราณ** - SKU-05003
    - Unit: กล่อง | Min Stock: 20
    - Lots: 50 กล่อง | Expire: 2028-06-30

#### 🧪 สารเคมี (Hazardous)
14. **กรด Sulfuric (H2SO4)** - SKU-06001
    - Unit: ลิตร | Min Stock: 5
    - Chemical: Yes | Return Required: Yes
    - CAS: 7664-93-9 | Hazards: กัดกร่อน, มีพิษ
    - Lots: 10 ลิตร | Expire: 2028-12-31

15. **โซเดียมไฮดรอกไซด์ (NaOH)** - SKU-06002
    - Unit: กิโลกรัม | Min Stock: 5
    - Chemical: Yes | Return Required: Yes
    - CAS: 1310-73-2 | Hazard: กัดกร่อน
    - Lots: 20 กิโลกรัม | Expire: 2029-12-31

#### ⛽ เชื้อเพลิงและน้ำมัน
16. **น้ำมันเบนซิน (RON 95)** - SKU-07001
    - Unit: ลิตร | Min Stock: 50
    - Chemical: Yes | Hazard: ติดไฟง่าย
    - Lots: 500 ลิตร | Expire: 2027-12-31

17. **น้ำมันหล่อลื่น (SAE 40)** - SKU-07002
    - Unit: ลิตร | Min Stock: 20
    - Lots: 100 + 50 = 150 ลิตร

#### 🧼 ผลิตภัณฑ์ทั่วไป
18. **สบู่ล้างมือ (ขวด)** - SKU-08001
    - Unit: ขวด | Min Stock: 30
    - Lots: 100 ขวด | Expire: 2027-12-31

## 📊 Statistics
```
Total Inventory Items:    18
Total Categories:         8
Total Units:              15
Total Suppliers:          3
Total Locations:          6
Total Hazard Levels:      5
Total Item Details/Lots:  28
```

## 🚀 Usage

### 1. Run the Seeder
```bash
php artisan db:seed --class=InventorySeeder
```

### 2. Access Inventory Module
```
URL: http://localhost:8000/inventory
```

### 3. Reset/Refresh Data
```bash
# Clear data and re-seed
php artisan migrate:refresh --seed --seeder=InventorySeeder

# Or manually delete and re-run
php artisan db:seed --class=InventorySeeder
```

## 🔄 Database Relationships

```
Organizations (1)
├── InvItems (18)
│   ├── InvCategory (8)
│   ├── InvItemDetails (28 Lots)
│   │   ├── Supplier (3)
│   │   ├── Location (6)
│   │   └── User (received_by)
│   └── InvHazards (via pivot table)
├── ApprovalWorkflows (2)
├── InvUnits (15)
├── InvLocations (6)
└── Suppliers (3)
```

## 📝 Notes

- All items are linked to Organization ID: 1 (ห้องแซง)
- Chemical items automatically use "Chemical Workflow" (ID: 12)
- Non-chemical items use "Default Workflow" (ID: 11)
- All item details have status: ACTIVE
- Received date set to 10 days ago from seed date
- Expire dates vary by product type
- Hazard mapping for dangerous/chemical items

## 🔐 Security Features

- Multi-tenant data isolation (org_id_fk)
- Separate approval workflows for chemical items
- Hazard level tagging for dangerous materials
- Return tracking for chemical items (return_required)
- Location-based inventory tracking

## 📞 Support

For issues or modifications to the mock data, see:
- Seeder file: `database/seeders/InventorySeeder.php`
- Models: `app/Models/InvItem.php`, `app/Models/InvItemDetail.php`, etc.

---
**Created**: 2026-12-05  
**Database**: hongzaeng  
**Organization**: ห้องแซง (ID: 1)
