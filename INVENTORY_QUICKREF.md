# 🎯 Inventory Mock Data - Quick Reference Guide

## ✅ Completed Tasks

ได้สร้างข้อมูล Mock Data สำหรับ Inventory Module ในฐานข้อมูล **hongzaeng** (ห้องแซง) เสร็จสิ้น

### 📦 What Was Created

1. **InventorySeeder.php** - Database Seeder class
   - Location: `database/seeders/InventorySeeder.php`
   - Creates all inventory-related data in one go

2. **Mock Data Tables**:
   ```
   ✓ 2 Approval Workflows
   ✓ 15 Units (หน่วยนับ)
   ✓ 8 Categories (หมวดหมู่)
   ✓ 3 Suppliers (ผู้จัดส่ง)
   ✓ 6 Locations (ที่เก็บพัสดุ)
   ✓ 5 Hazard Levels (ระดับอันตราย)
   ✓ 18 Inventory Items (รายการพัสดุ)
   ✓ 28 Item Details/Lots
   ```

## 🚀 How to Use

### 1️⃣ **Seed Data**
```bash
# Run the seeder (can be run multiple times - uses firstOrCreate)
php artisan db:seed --class=InventorySeeder
```

### 2️⃣ **Access Inventory Page**
```
URL: http://localhost:8000/inventory
Database: hongzaeng (ห้องแซง)
```

### 3️⃣ **View Sample Data**
- See documentation: `INVENTORY_MOCKDATA.md`
- All items are linked to organization "ห้องแซง" (ID: 1)

## 📊 Data Overview

### Items by Category
| Category | Count | Examples |
|----------|-------|----------|
| วัสดุสำนักงาน | 3 | กระดาษ A4, ปากกา, แฟ้มเอกสาร |
| อุปกรณ์ทำความสะอาด | 3 | สารฟอกขาว, น้ำยาทำความสะอาด |
| วัสดุก่อสร้าง | 2 | ปูนซิเมนต์, ทราย |
| อุปกรณ์ไฟฟ้า | 2 | สายไฟ, หลอด LED |
| วัสดุทางการแพทย์ | 3 | แอลกอฮอล์, ผ้าก๊อซ, ยาหลวง |
| สารเคมี | 2 | H2SO4, NaOH |
| เชื้อเพลิงและน้ำมัน | 2 | เบนซิน, น้ำมันหล่อลื่น |
| ผลิตภัณฑ์ทั่วไป | 1 | สบู่ล้างมือ |

### Chemical Items with Hazards
- **สารฟอกขาว (Bleach)**: กัดกร่อน + มีพิษ
- **กรด Sulfuric (H2SO4)**: กัดกร่อน + มีพิษ (Return Required)
- **โซเดียมไฮดรอกไซด์ (NaOH)**: กัดกร่อน (Return Required)
- **แอลกอฮอล์ 70%**: ติดไฟง่าย
- **น้ำมันเบนซิน**: ติดไฟง่าย
- **น้ำยาทำความสะอาด**: กัดกร่อน

## 🎓 Key Features Demonstrated

✅ **Multi-tenant Support**
- Org-specific data isolation
- Each item linked to organization

✅ **Chemical Safety**
- Hazard level tracking
- Return requirement for dangerous items
- CAS numbers and MSDS links for chemicals

✅ **Inventory Tracking**
- Multiple lots per item
- Quantity tracking (initial_qty vs current_qty)
- Location-based storage
- Supplier tracking

✅ **Approval Workflows**
- Default workflow for regular items
- Special "Chemical Workflow" for hazardous items

✅ **Expiry Management**
- Expire date tracking for perishable items
- Null values for non-perishable items

## 💾 Database Details

**Organization**: ห้องแซง (ID: 1)
**Database**: hongzaeng
**Seeder File**: `database/seeders/InventorySeeder.php`
**Documentation**: `INVENTORY_MOCKDATA.md`

## 🔄 Reset/Refresh Data

If you need to clear and re-seed:

```bash
# Option 1: Just re-run seeder (safe - uses firstOrCreate)
php artisan db:seed --class=InventorySeeder

# Option 2: Full migration refresh (destructive)
php artisan migrate:refresh --seed --seeder=InventorySeeder

# Option 3: Manually delete specific tables and seed
php artisan tinker
# Then:
# Artisan::call('db:seed', ['--class' => 'InventorySeeder']);
```

## 📱 Accessing the UI

1. Navigate to: `http://localhost:8000/inventory`
2. You should see all mock data loaded
3. Try:
   - View items list
   - View item details
   - Check categories
   - View chemical items with hazard symbols

## 🐛 Troubleshooting

**Q: Seeder fails with "user not found"**
- A: Ensure at least one user exists in the users table

**Q: Organization not found**
- A: This seeder looks for `org_database = 'hongzaeng'`
  - Change the database name in the seeder if needed
  - Or create organization with that code first

**Q: Hazard symbols not showing**
- A: Check if hazard images are uploaded to storage
- Seeder doesn't create images, just references

## 📋 Files Created/Modified

```
Created:
✓ database/seeders/InventorySeeder.php
✓ INVENTORY_MOCKDATA.md
✓ INVENTORY_QUICKREF.md (this file)

Modified:
✓ Database tables populated with data
```

## 🎯 Next Steps

1. ✅ Verify data in browser at `/inventory`
2. ✅ Test add/edit functionality
3. ✅ Verify chemical items workflow
4. ✅ Check approval workflow integration
5. ✅ Test inventory transactions/movements

---

**Status**: ✅ COMPLETE  
**Date**: 2026-12-05  
**Organization**: ห้องแซง (hongzaeng)  
**Items**: 18 | Lots: 28 | Total Stock Value: ~2,500+ units
