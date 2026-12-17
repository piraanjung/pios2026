# Test Cases ระบบประปา (Tabwater All Modules)

เอกสารนี้เป็นชุดทดสอบ Functional, Integration และ Regression สำหรับระบบประปาทั้ง 11 โมดูลใน `qa_envsogo_pios` โดยครอบคลุมความสอดคล้องข้ามโมดูล (Cross-Module Consistency) จากการปรับปรุงล่าสุด ได้แก่ การยกเลิกมิเตอร์แบบ Soft Delete (`status = 'deleted'`), รูปแบบเลขใบแจ้งหนี้ `INV{yy}{id 5 หลัก}`, เอกสารสั่งพิมพ์/Export (ไม่ Hard Code ข้อมูลองค์กร), แอปมือถือ `/acc` (PIN + OCR + รูปหลักฐาน 20 KB) และระบบ Workflow อนุมัติแก้ไขบิล/ใบแจ้งเตือน/ตัดมิเตอร์

## ข้อมูลทดสอบมาตรฐานและผลการตรวจความสอดคล้องข้ามโมดูล

| รายการ | ค่า / สถานะบนฐานข้อมูล `swat` |
|---|---|
| ฐานข้อมูลทดสอบ | `swat` + `envsogo_main` (`org_id = 4` สวาท) |
| ตารางที่เกี่ยวข้อง (27 ตาราง) | `tw_meter_infos`, `tw_invoice`, `tw_invoice_history`, `tw_acc_transactions`, `tw_cutmeter*`, `tw_owepaper*`, `tw_invoice_adjustment*`, `organization_signatories`, `approval_workflows`, `tabwater_*` |
| รูปแบบเลขใบแจ้งหนี้กลาง | `TwInvoice::formatInvoiceRef()` → `'INV' + ปีงบประมาณไทย 2 หลัก + id เติม 0 ครบ 5 หลัก` (เช่น `INV7001180`) |
| รูปแบบเลขใบเสร็จรับเงิน | `tw_invoice.inv_no` / `TwInvoice::formatBudgetInvNo()` (เช่น `SWAT17000588`) |
| บิลที่ชำระแล้ว (`paid`) | ยังคงสถานะ `paid` และต้องค้นหา/ออกรายงานรายได้ย้อนหลังได้ แม้ภายหลังมิเตอร์จะถูกยกเลิก (`deleted`) |

### แบบบันทึกผลการทดสอบ

| Test Case ID | Actual Result | Status | Tester | Test Date | Evidence / Defect |
|---|---|---|---|---|---|
| `<ID>` | | Not Run | | | |

---

## 1. ปีงบประมาณและรอบบิล (`BudgetYearController`, `InvoicePeriodController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-PRD-001 | เปิด `/admin/budgetyear` และ `/admin/invoice_period` | แสดงรายการปีงบประมาณและรอบบิลเฉพาะองค์กรปัจจุบัน (`org_id_fk`) โดยไม่ error | High |
| TW-PRD-002 | สร้างรอบบิลใหม่ใน `InvoicePeriodController::store()` | สร้างแถว `tw_invoice` สถานะ `init` เฉพาะมิเตอร์ `status = 'active'` (`meter->status = 'deleted'` ไม่ถูกออกบิลใหม่), คำนวณ `inv_no` ตามปีงบประมาณ 2 หลัก | Critical |
| TW-PRD-003 | เปลี่ยนปีงบประมาณใหม่แล้วสร้างรอบบิลแรก | `TwInvoice::getMaxInvNoInBudgetYear()` รีเซ็ตเลขรัน `inv_no` 5 หลักท้ายเป็น `00001` ใหม่อัตโนมัติ | High |

## 2. ประเภทมิเตอร์และอัตราค่าน้ำ (`MeterRateConfigController`, `TwPricingTypeController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-RATE-001 | เปิด `/tabwater/meter-rates` | แสดงเรทค่าน้ำและขั้นบันไดขององค์กรปัจจุบัน | Medium |
| TW-RATE-002 | คำนวณค่าน้ำผ่าน `UserMeterInfosController::calculateChargesForReading()` เมื่อใช้น้ำ `> 0` และ `= 0` | คำนวณ `water_used`, `paid`, `reserve_meter` (ตาม flag `charge_min_only_zero_use`), `vat` และ `totalpaid` ตรงกันทั้ง Web, Mobile, Offline และ Adjustment | Critical |

## 3. สมาชิกผู้ใช้น้ำและ Soft Delete มิเตอร์ (`UserMeterInfosController`, `TabWaterMembersExport`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-MEM-001 | เปิด `tabwater/members` โดยไม่ใส่คำค้นหา | แสดงเฉพาะมิเตอร์สถานะ `active` และ `inactive` (ซ่อน `deleted`) | High |
| TW-MEM-002 | กดปุ่มยกเลิกมิเตอร์ใน `tabwater/members/{id}/edit` (`DELETE`) | แถวใน `tw_meter_infos` ไม่ถูกลบแต่เปลี่ยน `status = 'deleted'`; บิล `init`/`invoice`/`owe` ใน `tw_invoice` เปลี่ยนเป็น `deleted`; บิล `paid` คงเป็น `paid`; ถอน Role `Tabwater User` เฉพาะเมื่อไม่เหลือมิเตอร์อื่นที่ `!= 'deleted'` | Critical |
| TW-MEM-003 | ค้นหามิเตอร์ที่ถูกยกเลิกใน `tabwater/members` (กรอกเลขมิเตอร์ในช่องค้นหา หรือเลือกตัวกรอง `deleted`) | ค้นหาข้อมูลมิเตอร์ที่ถูกยกเลิกย้อนหลังได้ พร้อมป้าย `ยกเลิกแล้ว` | High |
| TW-MEM-004 | ส่งออก Excel ผ่าน `TabWaterMembersExport` ทั้งแบบปกติและแบบกรอง `deleted` | ผล Excel ตรงกับเงื่อนไขตัวกรองบนหน้าจอ (ไม่รวม `deleted` ในค่าเริ่มต้น) | Medium |
| TW-MEM-005 | เปิดหน้า `tabwater/members/create` และกดเพิ่มมิเตอร์ใหม่ให้ผู้ใช้ที่เคยมีแต่มิเตอร์ `deleted` | ผู้ใช้ที่เหลือเฉพาะมิเตอร์ `deleted` สามารถลงทะเบียนมิเตอร์ใหม่ได้ ไม่ถูกบล็อก | Medium |

## 4. แอปเจ้าหน้าที่จดมิเตอร์ & เส้นทางจด (`/acc`, `UndertakerSubzoneController`, `StaffMobileController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-MOB-001 | เข้าสู่ระบบ `/acc` ครั้งแรก (Username/Password) แล้วตั้ง PIN 6 หลัก | ตั้ง `staff_pin` สำเร็จ ครั้งถัดไปล็อกอินด้วย PIN 6 หลักได้ | High |
| TW-MOB-002 | เรียก `get_service_dashboard_data` / `get_subzone_members` / `get_offline_bundle` | นับเฉพาะมิเตอร์และบิลที่ `status != 'deleted'` และส่ง `invoice_ref` (`INV{yy}{00000+id}`) กลับให้หน้าบิลทั้ง Online/Offline | Critical |
| TW-MOB-003 | จดมิเตอร์ด้วยกล้อง OCR + แก้ตัวเลข + แนบรูปหลักฐาน (~20 KB) | บันทึกรูปลง `meter_photo_url`, คำนวณค่าน้ำตรงตามเรท, และลบไฟล์รูปที่เกิน 2 รอบบิลแล้วเปลี่ยน `meter_photo_url = 'complete'` | High |
| TW-MOB-004 | พิมพ์ใบแจ้งหนี้ 58mm จากแอป `/acc` และ `tabwater/staff/mobile/print_bill` | แสดง `เลขใบแจ้งหนี้: INV{yy}{00000+id}` ทั้งบิลปัจจุบันและรายการค้างชำระเดิม | High |

## 5. ออกใบแจ้งหนี้ & เอกสารใบแจ้งหนี้ (`InvoiceController`, `InvoiceInCurrentInvoicePeriodExport`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-INV-001 | เปิด `/invoice` และเข้าหน้ากรอกมิเตอร์รายสาย (`zone_create`) | ไม่รวมมิเตอร์และใบแจ้งหนี้ที่ `status = 'deleted'` ในยอดสรุปและรายการจด | High |
| TW-INV-002 | กดรีเซ็ตบิล (`reset_invioce_bill($id)`) | อัปเดตบิลด้วย `where('id', $inv_id)` ให้กลับเป็น `status = 'init'` และยอดเป็น `0` โดยไม่มี SQL error | High |
| TW-INV-003 | พิมพ์ใบแจ้งหนี้รวม (`print_invoice_bills`) และฟอร์ม 3 ส่วน (`_iv_form`, `_iv_acceptmoney_form`, `_iv_staff_form`) | แสดง `TwInvoice::formatInvoiceRef()` รูปแบบ `INV...` ทั้งใบปัจจุบันและรายการค้างชำระ (ไม่แสดง `#id` หรือ `meter_id`) | High |
| TW-INV-004 | ส่งออก Excel รอบปัจจุบัน (`InvoiceInCurrentInvoicePeriodExport`) | มีคอลัมน์ `เลขใบแจ้งหนี้` (`INV...`) คู่กับ `ใบเสร็จเลขที่` และตัดมิเตอร์/บิล `deleted` ออกครบ 19 คอลัมน์ | Medium |

## 6. ศูนย์ขอแก้ไขบิลและสายงานอนุมัติ (`InvoiceAdjustmentController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-ADJ-001 | ยื่นคำขอแก้ไขเลขมิเตอร์จาก `usermeter_infos/edit_invoices/{meter_id}` และอนุมัติจนครบสายงาน | ปรับยอด `tw_invoice` ตามเรทใหม่, อัปเดต `tw_meter_infos.last_meter_recording`, บันทึก Audit Log และไม่กระทบใบที่ `deleted` | High |

## 7. รับชำระเงิน, ค้นหาใบเสร็จ และพิมพ์หลายใบ (`PaymentController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-PAY-001 | เปิด `payment/index` | แสดงเฉพาะบิลสถานะ `invoice` และ `owe` (ไม่สามารถรับชำระบิล `deleted`) | Critical |
| TW-PAY-002 | รับชำระเงินแล้วพิมพ์ใบเสร็จ (`_rc_right_ref_form`) | มุมขวาบนแสดง `เลขที่ INV...` + `เลขที่ใบเสร็จรับเงิน` และใต้ชื่อเดือนแต่ละแถวแสดง `INV...` ของทุกบิลที่ชำระรวมกัน, ข้อมูลผู้ลงนาม/ที่อยู่มิเตอร์ (`meter_address`) ดึงจาก DB จริง | Critical |
| TW-PAY-003 | เปิด `payment/search` เลือก **รอบบิล (`inv_period`) อย่างเดียว** | แสดงตารางสรุปใบเสร็จที่ชำระแล้วทั้งหมดในรอบบิลนั้น พร้อม Checkbox เลือกทั้งหมด/เลือกบางรายการ เพื่อกดพิมพ์ใบเสร็จหลายใบ (`receipt_print_multi`) ในครั้งเดียวได้ | High |
| TW-PAY-004 | ค้นหาประวัติใบเสร็จ (`payment/search`) ของบิลที่ `paid` ก่อนที่มิเตอร์จะถูกยกเลิก (`deleted`) | ยังคงค้นหาพบและพิมพ์ซ้ำย้อนหลังได้ตามปกติ | High |

## 8. ใบแจ้งเตือนหนี้ค้างชำระและ Workflow อนุมัติ (`OwePaperController`, `OwePaperWorkflowService`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-OWE-001 | เปิด `admin/owepaper/index` | แสดงเฉพาะมิเตอร์ `status != 'deleted'` ที่มีบิล `owe`/`invoice` | High |
| TW-OWE-002 | พิมพ์รูปแบบ `bill` (`admin/owepaper/print`) กรณีมีหลายบิลในตาราง | แสดงคอลัมน์ `เลขใบแจ้งหนี้` (`INV...`) ครบทุกแถวในตาราง (และไม่พังเมื่อ `$meter` เป็น null) | High |
| TW-OWE-003 | พิมพ์รูปแบบ `official_letter` (หนังสือตราครุฑ `_notice_prapa_sheet`) | ตารางแนวนอนแสดง `INV...` ใต้แต่ละเดือน และดึงข้อมูลผู้ลงนาม/สายงานอนุมัติจาก Org Context จริง | High |

## 9. งานตัด/ต่อมิเตอร์ (`CutmeterController`, `CutmeterWorkflowService`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-CUT-001 | เปิดหน้า `cutmeter/index` และ `cutmeter/approval_page/{id}` | เฉพาะมิเตอร์ `status = 'active'` ที่ถูกเสนอตัด; ตารางหนี้ค้างชำระแสดง `TwInvoice::formatInvoiceRef()` (`INV...`) | High |

## 10. รายงานและการส่งออก Excel (`ReportsController`, `DailyReportExport`, `ReportOweUserExport`, `WaterLedgerController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-REP-001 | เปิด `/reports/dailypayment` ทั้งแบบไม่มี Query Params และแบบกรองช่วงวันที่ | แสดงรายการรับชำระได้โดยไม่ error `Undefined array key 2` และยังแสดงบิล `paid` แม้ภายหลังมิเตอร์จะถูก `inactive` หรือ `deleted` | Critical |
| TW-REP-002 | ส่งออก Excel รายงานรับชำระประจำวัน (`DailyReportExport`) | หัวตาราง 16 คอลัมน์ตามมาตรฐาน, `เลขใบแจ้งหนี้ = INV{yy}{00000+id}`, `เลขใบเสร็จรับเงิน = tw_invoice.inv_no`, `tfoot` ตรง 16 คอลัมน์ และคงยอดใบเสร็จที่ชำระแล้วแม้ภายหลังมิเตอร์ถูก `deleted` | Critical |
| TW-REP-003 | เปิด `/reports/owe`, ส่งออก `ReportOweUserExport` (`show_details=true`) และเปิด Ledger รายมิเตอร์ (`p17Report`) | แสดง `INV...` ในรายละเอียดผู้ค้างชำระและ P17 ได้ถูกต้องครบถ้วน | High |

## 11. ระบบควบคุมสถานีประปาและ GIS (`TabwaterControlController`, `TabwaterStationController`, `TabwaterGisController`)

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| TW-CTL-001 | เปิด `control/index`, `stations`, และ `gis` | โหลดสถานี ท่อ จุดเชื่อมต่อ และสถานะอุปกรณ์ขององค์กรได้โดยไม่ error | Medium |
| TW-CTL-002 *(ข้อตรวจพบ)* | เปิด `/tabwater/production/dashboard` (`TabWaterProductionDashboardController@index`) | **Known Issue**: Route ถูกลงทะเบียนไว้ที่ `routes/web.php:497` แต่ยังไม่มีไฟล์ View `resources/views/tabwater/production/dashboard.blade.php` (ระบบควบคุมหลักปัจจุบันใช้ `control/index`) | Low |

---

## สรุปข้อตรวจพบ Legacy Route/Method ระหว่าง Audit (ไม่กระทบหน้าหลักที่ใช้งาน)

1. `POST usermeter_infos/store_edited_invoice` ใน [web.php](file:///c:/xampp/htdocs/qa_envsogo_pios/routes/web.php#L359) ชี้ไปที่ `UserMeterInfosController@store_edited_invoice` ซึ่งถูกแทนที่ด้วยระบบคำขอแก้ไขบิล (`InvoiceAdjustmentController`) แล้ว (ไม่ได้ใช้งานจากหน้า View ใดๆ)
2. `GET /tabwater/production/dashboard` ใน [web.php](file:///c:/xampp/htdocs/qa_envsogo_pios/routes/web.php#L497) ชี้ไปที่ `TabWaterProductionDashboardController@index` ซึ่งเรียก View `tabwater.production.dashboard` ที่ยังไม่ได้สร้างใน `resources/views`
