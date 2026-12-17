# Test Cases ระบบธนาคารขยะและตู้ Kiosk

เอกสารนี้เป็นชุดทดสอบ Functional, Integration และ UAT สำหรับระบบธนาคารขยะใน
`qa_envsogo_pios` โดยอ้างอิง workflow ของ `RecycleWalletService`,
`KioskPricingService` และ route ใน `routes/keptkaya_route.php`

## ข้อมูลทดสอบมาตรฐาน

| รายการ | ค่า |
|---|---|
| Organization | `org_id = 1` |
| สมาชิกปกติ | `RB00001`, สถานะ `active`, ยอดเงิน 0.00 บาท, แต้ม 0.00 |
| สมาชิกคนที่ 2 | `RB00002`, สถานะ `active` |
| สมาชิกไม่ใช่สมาชิก | ผู้ใช้ที่ไม่มีข้อมูลใน `kp_recycle_bank_members` |
| สมาชิกระงับ | สมาชิกที่มี `status = inactive` |
| ราคาขยะตัวอย่าง | PET 600 ml: 1.235 บาท, 2.555 แต้ม |
| Reward mode | `both`, `cash_only`, `points_only` |
| บัญชีที่ตรวจสอบ | `kp_recycle_bank_members`, `kp_bank_accounts`, `kp_wallet_transactions` |

## เกณฑ์ผลการทดสอบ

- **Pass**: ผลจริงตรงกับ Expected Result และไม่มี error ที่ไม่คาดหมาย
- **Fail**: ผลจริงไม่ตรงกับ Expected Result หรือข้อมูลถูกบันทึกบางส่วน
- **Blocked**: ยังทดสอบไม่ได้เพราะ environment, dependency หรือข้อมูลตั้งต้นไม่พร้อม
- **Not Run**: ยังไม่ได้เริ่มทดสอบ
- หลังจบแต่ละกรณี ให้ล้างข้อมูลทดสอบหรือใช้ฐานข้อมูลทดสอบแยก
- กรณีที่เกี่ยวกับเงิน/แต้มต้องตรวจทั้งหน้าจอและข้อมูลในฐานข้อมูล

## แบบบันทึกผลการทดสอบ

ให้คัดลอกตารางนี้ไปบันทึกต่อท้ายแต่ละรอบการทดสอบ หรือใช้ในระบบ Test Management:

| Test Case ID | Actual Result | Status | Tester | Test Date | Evidence/Defect |
|---|---|---|---|---|---|
| `<ID>` |  | Not Run |  |  |  |

`Evidence/Defect` ให้ระบุ screenshot, response body, transaction ID, SQL result
หรือเลข issue ที่เกี่ยวข้อง

## Precondition, Test Data Setup และ Cleanup

### ก่อนเริ่มทดสอบ

1. ใช้ฐานข้อมูล test/staging แยกจาก production และ backup ก่อนทดสอบ migration
2. รัน migration และตรวจว่ามีตาราง `kp_recycle_bank_members`,
   `kp_bank_accounts`, `kp_wallet_transactions`, `kp_purchase_transactions`,
   `kp_purchase_transactions_details` และ `kp_money_requests`
3. เตรียมผู้ใช้ 2 คนใน `org_id_fk = 1`, ผู้ใช้ที่ไม่เป็นสมาชิก และสมาชิก inactive
4. เตรียม Kiosk ที่มี `org_id_fk = 1`, สถานะพร้อมใช้งาน และ login session ที่ถูกต้อง
5. เตรียม item/unit/active price สำหรับ PET, CAN และ GLASS รวมทั้งราคา global
6. เตรียมบัญชีที่มีเงิน/แต้มเพียงพอสำหรับกรณีสำเร็จ และบัญชีที่ยอดไม่พอสำหรับกรณีปฏิเสธ
7. เปิด logging และเก็บ request/response โดยปกปิดข้อมูลส่วนบุคคลที่ไม่จำเป็น

### หลังจบแต่ละกรณี

1. บันทึกผลและหลักฐานก่อนล้างข้อมูล
2. ตรวจว่า `balance`, `points`, `held_balance` ของ member และ account ตรงกัน
3. ตรวจ ledger ตาม `reference_type` และ `reference_id`
4. ล้างเฉพาะข้อมูลที่สร้างโดย test case นั้น โดยไม่ลบข้อมูล seed หรือข้อมูลของ test case อื่น
5. คืนค่า reward mode, active price, kiosk status และสมาชิกให้เป็นค่าเริ่มต้น

ตัวอย่าง query สำหรับตรวจความถูกต้อง (ปรับชื่อตัวแปรตาม environment):

```sql
SELECT user_id, balance, total_points, held_balance
FROM kp_recycle_bank_members
WHERE user_id IN (:member_a, :member_b);

SELECT user_id, balance, points, held_balance
FROM kp_bank_accounts
WHERE entity_type = 'recycle_bank'
  AND user_id IN (:member_a, :member_b);

SELECT tx_type, amount_delta, points_delta, balance_after, points_after,
       held_after, reference_type, reference_id
FROM kp_wallet_transactions
WHERE user_id = :member_id
ORDER BY id DESC;
```

## 1. สมาชิกธนาคารขยะ

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-001 | เปิดหน้ารายชื่อสมาชิกที่ `/keptkayas/recycle-bank/members` | แสดงสมาชิกตาม organization ปัจจุบันและไม่แสดงข้อมูลขององค์กรอื่น | High |
| RB-002 | สร้างสมาชิกใหม่ด้วยข้อมูลครบถ้วนจากหน้า create | สร้างข้อมูลสมาชิกสถานะ active และสร้างเลขสมาชิกไม่ซ้ำ | Critical |
| RB-003 | ส่งข้อมูลสร้างสมาชิกโดยไม่กรอกฟิลด์บังคับ | ระบบแจ้ง validation และไม่สร้างข้อมูลบางส่วน | High |
| RB-004 | สร้างสมาชิกด้วยผู้ใช้ที่เป็นสมาชิกอยู่แล้ว | ระบบปฏิเสธรายการและไม่สร้างสมาชิกซ้ำ | High |
| RB-005 | เปิดประวัติสมาชิกจาก `/keptkayas/recycle-bank/{userId}/history` | แสดงรายการรับซื้อ/เครดิต/ถอนของสมาชิกคนที่เลือกเท่านั้น | Medium |

## 2. รับซื้อขยะและเติมเงินเข้ากระเป๋า

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-006 | เลือกสมาชิก active เพิ่มรายการ PET ระบุจำนวนและราคา แล้วบันทึกรายการ | สร้าง purchase transaction และรายละเอียดรายการครบถ้วน พร้อมเครดิตยอดให้สมาชิก | Critical |
| RB-007 | บันทึกรายการรับซื้อผ่านตู้ Kiosk ด้วย payload ที่ถูกต้อง | สร้าง transaction สำเร็จ ยอดเงิน/แต้มถูกเครดิต และผูกกับ kiosk/reference ถูกต้อง | Critical |
| RB-008 | ส่งรายการที่ไม่มี item หรือจำนวนเป็น 0/ติดลบ | ระบบปฏิเสธคำขอและไม่สร้าง transaction | High |
| RB-009 | รับซื้อให้ผู้ใช้ที่ไม่มีสมาชิกธนาคารขยะ | ได้ validation error ว่าไม่ใช่สมาชิก และไม่สร้าง wallet/transaction | Critical |
| RB-010 | รับซื้อให้สมาชิกที่มี `status = inactive` | ได้ validation error และยอดเงิน/แต้มไม่เปลี่ยน | Critical |
| RB-011 | รับซื้อด้วยราคา 125.456 บาท และ 75.123 แต้ม | ระบบปัดเป็น 125.46 บาท และ 75.12 แต้มทุกจุดที่แสดง/บันทึก | High |
| RB-012 | ทำรายการเครดิตสำเร็จแล้วตรวจข้อมูลสอง wallet | `member.balance` เท่ากับ `account.balance`, points และ held balance ตรงกัน | Critical |
| RB-013 | ทำให้การบันทึกปลายทางล้มเหลวระหว่าง transaction | ข้อมูลทั้ง wallet และ ledger rollback ไม่มีการบันทึกเพียงบางส่วน | Critical |
| RB-014 | บันทึกรายการเดิมซ้ำด้วย reference เดิม | ระบบป้องกัน duplicate ตามกติกาธุรกิจ หรือแสดงผลซ้ำอย่างชัดเจนโดยไม่เครดิตซ้ำ | High |

## 3. ยอดเงิน แต้ม และการถอน

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-015 | สมาชิกมีเงิน 500 บาท ขอ hold ถอน 100 บาท | `held_balance` เพิ่ม 100 และยอดใช้ได้เหลือ 400 บาท ทั้งสอง wallet ตรงกัน | Critical |
| RB-016 | ขอถอนมากกว่ายอดใช้ได้หรือทำให้ต่ำกว่าเงินสำรองขั้นต่ำ | ระบบปฏิเสธพร้อมข้อความยอดไม่เพียงพอ และยอดเดิมไม่เปลี่ยน | Critical |
| RB-017 | ยกเลิกคำขอถอน/ไม่อนุมัติแล้ว release hold | `held_balance` ลดลงตามจำนวนที่คืน และยอดใช้ได้กลับมา | High |
| RB-018 | Admin ยืนยัน payout หลัง hold สำเร็จ | balance ลดตามจำนวนจ่าย, held balance ลด และสร้าง ledger `withdraw_payout` | Critical |
| RB-019 | payout ด้วยยอด 0 หรือติดลบ | ระบบปฏิเสธและไม่สร้างรายการถอน | High |
| RB-020 | สั่งซื้อสินค้าโดยใช้เงินสดและแต้มเพียงพอ | เงินสดและแต้มถูกหักตามจริง รายการสั่งซื้อและ wallet transaction ถูกสร้าง | High |
| RB-021 | สั่งซื้อสินค้าเมื่อแต้มไม่พอ หรือเงินใช้ได้ไม่พอ | ระบบปฏิเสธทั้งรายการ ไม่มีการหักเงินเพียงด้านเดียว | Critical |
| RB-022 | หักเงินสมทบสวัสดิการโดยมีเงินสำรองขั้นต่ำ | หักได้เฉพาะยอดที่ไม่กระทบเงินสำรอง และบันทึก transaction ถูกต้อง | High |

## 4. โอนแต้ม

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-023 | สมาชิก A โอน 25 แต้มให้สมาชิก B | A ลด 25, B เพิ่ม 25 และมี ledger `transfer_out`/`transfer_in` คู่กัน | Critical |
| RB-024 | โอนแต้มให้ตัวเอง | ระบบปฏิเสธและยอดแต้มไม่เปลี่ยน | High |
| RB-025 | โอนแต้มมากกว่ายอดของผู้ส่ง | ระบบปฏิเสธและ rollback ไม่ให้ผู้รับได้แต้ม | Critical |
| RB-026 | โอนไปยังผู้รับที่ไม่ใช่สมาชิกหรือ inactive | ระบบปฏิเสธทั้งรายการ ไม่มีการหักแต้มผู้ส่ง | Critical |
| RB-027 | เปิดหน้าประวัติหลังโอนแต้ม | ผู้ส่งและผู้รับเห็นรายการของตน พร้อมจำนวนและสถานะถูกต้อง | Medium |

## 5. ราคาและ Reward mode ของ Kiosk

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-028 | ตั้ง reward mode เป็น `both` แล้ว resolve ราคาขยะ | ได้ทั้ง unit price และ unit points ตามราคา active | High |
| RB-029 | ตั้ง reward mode เป็น `cash_only` | unit price มีค่า และ unit points เป็น 0 | High |
| RB-030 | ตั้ง reward mode เป็น `points_only` | unit points มีค่า และ unit price เป็น 0 | High |
| RB-031 | resolve ราคาที่มีทศนิยมเกิน 2 ตำแหน่ง | ราคาและแต้มถูกปัดเป็นทศนิยม 2 ตำแหน่ง | High |
| RB-032 | ขอราคาที่ไม่มี active price โดยกำหนดให้ต้องมีราคา | ระบบแจ้ง error ชัดเจน ไม่ใช้ราคา 0 เป็น success-shaped fallback | Critical |
| RB-033 | มีราคาขององค์กร A แต่ผู้ใช้ทำรายการในองค์กร B | ระบบไม่ใช้ราคาขององค์กร A; ใช้ราคา global ที่อนุญาตหรือแจ้งว่าไม่พบราคา | Critical |
| RB-034 | มี active price ใหม่ของ item/unit เดียวกัน | ราคาเดิมถูกเปลี่ยนเป็น inactive และมี active price ได้เพียงรายการที่ถูกต้อง | Critical |
| RB-035 | บันทึกราคาใหม่ล้มเหลวหลัง deactivate ราคาเดิม | transaction rollback ทำให้ราคาเดิมยัง active และไม่มีข้อมูลค้างบางส่วน | Critical |
| RB-041 | ส่ง inventory ที่มี item ไม่รู้จักปนกับ item ที่ถูกต้อง | item ไม่รู้จักถูกข้ามอย่างชัดเจน และ item ที่ถูกต้องทำรายการได้โดยไม่เกิดข้อมูลเสียหาย | High |
| RB-042 | ส่ง inventory ที่ทุก item เป็น 0, ติดลบ หรือไม่อยู่ใน mapping | ได้ `No valid items found` และไม่สร้าง purchase transaction หรือ wallet transaction | High |
| RB-043 | Kiosk หรือ kiosk ID ไม่มีอยู่จริง | ได้ HTTP 404/error ที่ชัดเจน และไม่มีการสร้าง transaction หรือเครดิต wallet | High |
| RB-044 | Kiosk มีองค์กร A แต่ผู้ใช้/session อยู่ในองค์กร B | ระบบใช้กติกา organization isolation ที่กำหนด ไม่เครดิตผิดองค์กร และบันทึก org_id ถูกต้อง | Critical |
| RB-045 | Kiosk transaction สำเร็จแล้วตรวจสถานะ kiosk | transaction สำเร็จและ kiosk กลับเป็น `idle`, `current_user_id` ถูกล้าง | High |
| RB-046 | อัปโหลดรูป offline สำเร็จ/ล้มเหลวแล้ว sync ซ้ำ | รูปที่สำเร็จผูกกับ transaction ถูกต้อง; รายการที่ล้มเหลว retry ได้โดยไม่สร้างยอดซ้ำ | High |

## 6. สิทธิ์ การแยกองค์กร และความถูกต้องของข้อมูล

| ID | กรณีทดสอบ / ขั้นตอน | Expected Result | ระดับ |
|---|---|---|---|
| RB-036 | ผู้ใช้ที่ไม่ได้ login เข้า route ที่ต้อง auth เช่น members, kiosk, shop | ระบบ redirect ไป login หรือคืนสถานะ unauthorized ตาม middleware | High |
| RB-037 | ผู้ใช้จากองค์กร A เรียกดูสมาชิก/ราคา/ประวัติขององค์กร B | ไม่สามารถเห็นหรือแก้ไขข้อมูลข้ามองค์กร | Critical |
| RB-038 | กรอกจำนวนเงิน/แต้มเป็นข้อความ, null หรือค่าที่ไม่ใช่ตัวเลข | ระบบ validation ปฏิเสธโดยไม่เปลี่ยนยอด | High |
| RB-039 | รีเฟรชหรือกด submit ซ้ำหลังบันทึกสำเร็จ | ไม่เกิดการเครดิตซ้ำหรือสร้างคำขอซ้ำโดยไม่ตั้งใจ | High |
| RB-040 | ตรวจรายงาน/receipt หลัง transaction สำเร็จ | เลขอ้างอิง สมาชิก รายการ น้ำหนัก ราคา เงิน แต้ม และยอดคงเหลือตรงกับ ledger | Medium |
| RB-047 | ยิงคำขอเครดิต/submit เดียวกันพร้อมกัน 2 คำขอ | ระบบไม่เครดิตซ้ำเกิน 1 รายการ หรือมี idempotency key/duplicate guard ที่ตรวจสอบได้ | Critical |
| RB-048 | โอนแต้มพร้อมกันหลายรายการจากผู้ส่งคนเดียว | ยอดผู้ส่งไม่ติดลบ ไม่มีการโอนเกินยอด และ ledger ครบตามรายการที่สำเร็จเท่านั้น | Critical |
| RB-049 | ผู้ใช้ไม่มีสิทธิ์ Admin เปิด endpoint จัดการราคา/อนุมัติถอน | ได้ 403/ถูกปฏิเสธ และข้อมูลราคา/สถานะถอนยังเหมือนเดิม | Critical |
| RB-050 | ส่ง request ที่ไม่มี CSRF/auth token หรือแก้ไข user/org ID ใน payload | ระบบปฏิเสธคำขอ ไม่สามารถทำรายการแทนสมาชิกหรือข้ามองค์กรได้ | Critical |

## Integration: ธนาคารขยะกับ `/public/kiosk-app`

### ขอบเขตและข้อจำกัด

- กรณีต่อไปนี้ใช้ตรวจทั้งแอป ตู้/API และฐานข้อมูล ไม่ใช่ผลทดสอบที่ผ่านแล้ว
- `/qa_envsogo_pios/public/kiosk-app` เป็น URL ที่ route `/kiosk-app` ใน
  [`routes/web.php`](routes/web.php) ส่งไปแสดง
  [`resources/views/kiosk/kiosk_app.blade.php`](resources/views/kiosk/kiosk_app.blade.php)
  ไม่ใช่โฟลเดอร์ `public/kiosk-app`
- หน้าแอปนี้เรียก API `init-config`, `check-member`, `acknowledge-warnings`,
  `sync-status`, `save-transaction` โดยตรง และส่งภาพใน `items` ของ `save-transaction`
  ส่วน `upload-item-image-chunk` และ `upload-offline-images` เป็น API เพิ่มเติมที่มีใน backend
  แต่ไม่พบการเรียกจากหน้าแอปนี้: กรณีที่เจาะจง API เหล่านั้นให้รันทดสอบ backend แยก
  หรือระบุ Blocked/N/A สำหรับแอปนี้ตามขอบเขตที่ตกลง
- Endpoint ในชุดนี้เป็น `api/kiosk/...` ของ Laravel ส่วน
  `/keptkayas/kiosks/noscreen/save-transaction` เป็นอีก flow ที่รับ payload ต่างกัน
  ไม่ใช่ endpoint ที่หน้านี้ใช้บันทึก session
- หน้านี้เก็บราคา/config ใน `localStorage` และ `sessionItems` ในหน่วยความจำของหน้า;
  ไม่พบคิว offline แบบถาวรสำหรับ transaction ในหน้า ดังนั้น KI-015/028 เป็นเกณฑ์
  ที่ต้องตรวจจริง ไม่ใช่ฟังก์ชันที่ยืนยันว่ามีอยู่แล้ว
- Expected Result ด้านความปลอดภัย ความถูกต้องของยอด และการ retry เป็นเกณฑ์
  ที่ควรผ่าน ไม่ใช่การยืนยันว่า implementation ปัจจุบันรองรับแล้ว หากไม่ผ่านให้บันทึก defect
- ทดสอบเฉพาะ environment และข้อมูลแยกจากผู้ใช้จริง รวมทั้งพื้นที่เก็บรูปทดสอบ;
  จำลอง sensor และ actuator อย่างปลอดภัย ไม่ทดสอบโดยมีคนหรือวัตถุอยู่ในกลไก

### ข้อมูลและขั้นตอนเตรียมเฉพาะ Integration

1. เปิด `/qa_envsogo_pios/public/kiosk-app?kiosk_id=<test_kiosk_id>` ผ่าน test server;
   เตรียม browser พร้อมสิทธิ์กล้องและ NodeMCU test simulator หรืออุปกรณ์ทดสอบ บันทึก
   browser/server revision ใน Evidence ห้ามบันทึก token หรือข้อมูลส่วนบุคคลจริง
2. สร้างองค์กร A และ B, ตู้ A และ B ที่ผูกองค์กรตรงกัน, สมาชิก active A และ B,
   สมาชิก inactive และผู้ใช้ที่ไม่เป็นสมาชิก ใช้ ID/เบอร์ที่สร้างใน test environment เท่านั้น
3. สำหรับตัวอย่าง ตั้งราคา `tbox` ที่ active ขององค์กร A เป็น **1.25 บาทและ 2.00 แต้มต่อชิ้น**
   ในโหมด `both`; ตั้งยอดเริ่มต้นสมาชิก A เป็น **10.00 บาท, 5.00 แต้ม, อายัด 0.00 บาท**
   จด `kiosk_id`, `user_id`, `item_id`, `pricepoint_id` และ `unit_id` จริงไว้แทนค่า
4. ก่อนแต่ละ case จดยอดเริ่มต้นและจำนวนรายการ purchase/ledger/unknown ที่เกี่ยวข้อง
   หลัง case ตรวจ response, หน้าจอ, รายการฐานข้อมูล และไฟล์ภาพตามเลขอ้างอิงเดียวกัน
5. เตรียมวิธีจำลองตัดเครือข่าย/timeout ที่ไม่กระทบเครื่องอื่น และการจำลองอัปโหลดไฟล์
   หรือ sensor ล้มเหลวใน test environment; ทดสอบ concurrency จาก client สองตัว
6. หลังทดสอบ เก็บหลักฐานที่ปกปิดข้อมูลแล้ว คืนค่า config/ราคาสถานะอุปกรณ์ และล้างเฉพาะ
   records และไฟล์ที่สร้างสำหรับรอบทดสอบตามเลขอ้างอิงที่บันทึกไว้ ห้ามล้างทั้ง directory

### ตัวอย่าง contract ฝั่ง backend

API เหล่านี้เป็น contract ที่อ่านได้จาก controller ปัจจุบัน ต้องเทียบกับ request จริงของแอป:

| Endpoint | ข้อมูลเข้า/ออกสำคัญที่ตรวจได้ |
|---|---|
| `GET /api/kiosk/init-config?kiosk_id=<kiosk_id>` | response มี `success`, `kiosk`, `config`, `items`, `kiosk_reward_mode`; แต่ละ item มี `item_id`, `pricepoint_id`, `unit_id`, `price`, `point` |
| `POST /api/kiosk/check-member` | ส่ง `phone`; response อาจเป็น `status: found` พร้อม `user_id`, `org_id_fk`, `balance`, `points`, `pending_warnings` หรือ `status: not_found` |
| `POST /api/kiosk/save-transaction` | ส่ง `user_id` หรือ `phone`, `kiosk_id`, `items`; สำเร็จคืน `success`, `trans_no`, `total_amount`, `total_points`, `bottles_saved`, `unknown_saved` |
| `POST /api/kiosk/sync-status` | ส่ง `kiosk_id`, `status`, `kiosk_stucked`, `kiosk_fulled`, และ/หรือ `sensors`; response มี `status` และ `remote_config` |
| `POST /api/kiosk/upload-item-image-chunk` | Backend API แยกจากหน้านี้: ส่ง `trans_no`, `item_index`, `waste_image` แบบไฟล์หรือ base64; สำเร็จคืน `success` และ `image_url` |
| `POST /api/kiosk/upload-offline-images` | Backend API แยกจากหน้านี้: ส่ง `transNo`, `userId`, `images` แต่ละรูปมี `rateId`, `imageBase64`; response มี `success`, `message`, `debug` |
| `POST /api/kiosk/acknowledge-warnings` | ส่ง `user_id`, `warning_ids` เพื่อบันทึกการรับทราบคำเตือน |

ตัวอย่าง body ของ `save-transaction` (แทนเลข ID ทั้งหมดด้วยข้อมูลทดสอบจริง):

```json
{
  "user_id": 101,
  "kiosk_id": "TEST-KIOSK-A",
  "items": [
    {"type": "bottle", "item_id": 201, "pricepoint_id": 301, "unit_id": 1, "qty": 2}
  ]
}
```

เมื่อใช้ข้อมูลเตรียมข้างต้น ผลที่ควรได้คือ response จำนวน **2.50 บาท / 4.00 แต้ม /
2 ขวด** และยอดสุดท้าย **12.50 บาท / 9.00 แต้ม** ตรวจยอดทั้งสอง wallet และ
ledger โดยใช้ `trans_no` หา purchase ID แล้วตรวจ `reference_type = kp_purchase_transaction`
และ `reference_id = purchase ID` ไม่ใช่ใช้ `trans_no` เป็น reference ID

### กรณีทดสอบ Integration

ทุกแถวเริ่มด้วยข้อมูลตั้งต้นข้างต้น เว้นแต่ระบุไว้เป็นอย่างอื่น; บันทึกผลโดยใช้แบบบันทึกผลด้านบน

| ID | ขั้นตอนและข้อมูลทดสอบ | Expected Result | ระดับ |
|---|---|---|---|
| KI-001 | เปิดแอป เชื่อมตู้ A แล้วเรียก init-config; เปรียบเทียบ item/ราคา/โหมดกับองค์กร A | แอปแสดงตู้และราคา active `tbox` ของ A ตาม response; ไม่แสดงราคาของ B | Critical |
| KI-002 | เรียก init-config ด้วย kiosk ID ที่ไม่มีอยู่ และลองเปิดแอป | ต้องแจ้งว่าไม่พบตู้ ไม่เริ่ม session หรือใช้ config ของตู้/องค์กรอื่นโดยไม่แจ้ง | High |
| KI-003 | ใส่เบอร์สมาชิก A ผ่านแอปและตรวจ check-member | response `found`, `user_id`/องค์กรตรงกับ A; แอปแสดงสมาชิกและยอดถูกคนก่อนเริ่ม | Critical |
| KI-004 | ส่งเบอร์ว่าง เบอร์ที่ไม่มีจริง สมาชิก inactive และผู้ไม่มีสมาชิกแยกกัน | แจ้งข้อผิดพลาด/ไม่พบหรือไม่อนุญาตตามกรณี; ไม่เปิด session ให้บุคคลอื่นและไม่เปลี่ยนยอด | Critical |
| KI-005 | ทดสอบเบอร์ที่ normalize แล้วตรงกันหลายบัญชีและเบอร์ทดสอบที่ไม่ได้ลงทะเบียน | ไม่เลือกผู้ใช้รายแรกโดยพลการ; กรณีกำกวมต้องปฏิเสธหรือให้ยืนยันตัวตน | Critical |
| KI-006 | ตั้งโหมด `both`; ส่งตัวอย่าง 2 ขวด แล้วตรวจ response, purchase header/detail, ledger และ wallet | ยอด 2.50 บาท/4.00 แต้ม; balance 12.50, points 9.00; detail จำนวน 2 และ ledger อ้างถึง purchase เดียวกัน | Critical |
| KI-007 | ทำ KI-006 ซ้ำโดยแยกโหมด `cash_only` และ `points_only` จากยอดตั้งต้นใหม่ทุกครั้ง | `cash_only`: เงินเพิ่ม 2.50 แต้มไม่เพิ่ม; `points_only`: แต้มเพิ่ม 4.00 เงินไม่เพิ่ม; response/ledger ตรงกัน | Critical |
| KI-008 | ตั้งราคา server 1.25/2.00 แต่ส่ง `price`/`point` จาก client เป็น 999 พร้อม pricepoint ถูกต้อง | ยอดใช้ราคา server ที่อนุญาต ไม่ใช้ค่าที่ client ปลอม และ wallet ตรง response | Critical |
| KI-009 | ส่ง pricepoint ที่ inactive/หมดอายุ/เป็นของ B จากตู้ A หรือส่ง item ที่ไม่มีราคา | ไม่ใช้เรทผิดองค์กรหรือไม่ active; แจ้งข้อผิดพลาด ไม่เครดิตราคาที่ client ป้อนโดยไม่มีการอนุมัติ | Critical |
| KI-010 | ส่ง `items` ว่าง, JSON ผิดรูป, `qty` เป็น 0/ติดลบ/ข้อความ แยกคำขอ | ปฏิเสธข้อมูลที่ไม่ถูกต้องอย่างชัดเจน; ไม่สร้าง purchase หรือเปลี่ยนยอด | High |
| KI-011 | ส่ง `user_id` ที่ไม่มีจริง หรือขององค์กร B จากตู้ A และส่ง kiosk ID ที่ไม่มีจริง | ปฏิเสธคำขอ ไม่ fallback ไปผู้ใช้/ตู้อื่น และไม่สร้าง transaction หรือเครดิต | Critical |
| KI-012 | ส่งขวด 1 ชิ้นและ `type: unknown` 1 ชิ้นในรายการเดียว | บันทึกขวดตามเรท, unknown เป็น `pending_review`, บิล `pending_review`; ไม่ให้เงิน/แต้มสำหรับ unknown ก่อนตรวจ | High |
| KI-013 | Admin ปฏิเสธ unknown ของ KI-012 แล้วสมาชิกตรวจเบอร์และกดรับทราบ warning | warning แสดงเฉพาะสมาชิกเจ้าของ; หลังรับทราบไม่แสดงซ้ำ และยอดเงิน/แต้มไม่เพิ่มจาก unknown ที่ปฏิเสธ | High |
| KI-014 | Admin ตรวจ unknown เป็นขวดจริงด้วยเรทที่ถูกต้อง แล้วส่ง verify ซ้ำ | เครดิตตามเรท/โหมดที่ตกลงเพียงครั้งเดียว; ledger, wallet และบิลตรงกัน; คำขอซ้ำไม่เพิ่มยอด | Critical |
| KI-015 | ส่ง save-transaction แล้วจำลองเน็ตหลุดก่อน server รับ จากนั้นเชื่อมต่อและส่งคิวอีกครั้ง | แอปแสดงว่ายังไม่ยืนยันและเก็บข้อมูลจนบันทึกสำเร็จ; สุดท้ายมี purchase และเครดิตเพียง 1 รายการ | Critical |
| KI-016 | ให้ server commit สำเร็จแต่ตัด response ทิ้ง แล้วให้แอป retry รายการเดียวกัน | แอปตรวจสอบผลเดิมหรือ retry อย่างปลอดภัย; มี purchase และเครดิตรวมเพียง 1 รายการ ไม่บอกสำเร็จซ้ำสองครั้ง | Critical |
| KI-017 | ส่ง request ของ session เดียวกันพร้อมกันจาก 2 client แล้วตรวจหลังทั้งสองจบ | purchase/ledger มีผลทางการเงินเพียงครั้งเดียว; request ที่ไม่สำเร็จแจ้งผลชัดเจน | Critical |
| KI-018 | ส่งรายการ 2 ขวดที่แตกต่างกันจริงใน 2 session แยกกัน | ทั้งสอง session สำเร็จแยกเลขรายการและยอดรวมถูกต้อง ไม่ถูกป้องกันซ้ำผิดรายการ | High |
| KI-019 | ผ่านหน้าแอป ส่งขวดพร้อม `image`/`images` และ `cap_image`/`cap_images` ใน `save-transaction` | response สำเร็จ ไฟล์ภาพผูกกับรายการที่ถูกต้อง; ยอดเงิน/แต้มตรงกับรายการขวด ไม่เพิ่มจากจำนวนภาพ | High |
| KI-020 | **Backend API แยก:** สลับลำดับรูป unknown สองรายการ ส่ง `upload-item-image-chunk` ทีละรูปและส่งรูปเดิมซ้ำ | รูปแต่ละใบผูกกับรายการที่ตรงกัน ไม่เกิดข้อมูลซ้ำหรือไปผูกคนละรายการ | High |
| KI-021 | ส่งภาพเสียหรือจำลองพื้นที่จัดเก็บเขียนไม่ได้ใน `save-transaction` | แอป/เซิร์ฟเวอร์แจ้งผลภาพที่ล้มเหลวอย่างชัดเจน ไม่แสดงว่าภาพบันทึกครบโดยไม่มีหลักฐาน และไม่เครดิตซ้ำ | High |
| KI-022 | **Backend API แยก:** ส่ง `upload-offline-images` พร้อม `transNo` ของรายการที่มีอยู่ แล้ว retry รูปชุดเดิม | ผูกภาพกับบิล/ผู้ใช้เดิมเท่านั้น ไม่มี header/detail หรือเครดิตซ้ำ | High |
| KI-023 | **Backend API แยก:** ส่ง `upload-offline-images` ด้วย `transNo` ที่ไม่มีอยู่ หรือ `userId` ผิด/ข้ามองค์กร | ไม่สร้างรายการให้ผู้ใช้หรือตู้เริ่มต้นโดยพลการ; แจ้ง error หรือเก็บรอตรวจสอบ | Critical |
| KI-024 | จำลอง `kiosk_fulled=true` หรือ `kiosk_stucked=true` ผ่าน sync-status | backend แสดง `maintenance` และ sensor/error ตรงอาการ; แอปแจ้งปัญหาและไม่เริ่มรับรายการใหม่ | High |
| KI-025 | จำลอง sensor `offline`/`error` แล้วกลับ `ok`; ทดสอบตู้ A และ B แยกกัน | สถานะและเวลาอัปเดตของตู้ที่ส่งเท่านั้น; เมื่อหาย แอปกลับมาทำงานตามกติกา ไม่กระทบอีกตู้ | High |
| KI-026 | เรียก API โดยไม่มีสิทธิ์อุปกรณ์ที่ถูกต้อง และทดลองแก้ `user_id`, `kiosk_id`, `warning_ids` ข้ามองค์กร | ปฏิเสธการอ่าน/แก้ไขที่ไม่ได้รับอนุญาต ไม่เปลี่ยน warning, sensor หรือ wallet ของผู้อื่น | Critical |
| KI-027 | จำลอง server ตอบ 400, 500 และ timeout แยกกันขณะใช้งานแอป | แอปไม่แสดงสำเร็จปลอม แสดงสถานะที่เหมาะสม เก็บหลักฐาน error และ retry เฉพาะกรณีที่ปลอดภัย | High |
| KI-028 | ปิด/เปิดแอปขณะรายการรอ sync แล้วตรวจ session ถัดไปด้วยผู้ใช้คนอื่น | คิวคงข้อมูลและเจ้าของเดิมอย่างถูกต้อง ไม่แสดงข้อมูลหรือเครดิตให้ผู้ใช้ใหม่ | Critical |
| KI-029 | เปิด URL พร้อม `kiosk_id` ของ A แล้วเปลี่ยนเป็น B; ตรวจ request init-config และข้อมูลที่แสดง | แอปใช้ ID ที่ระบุและ config/ราคาของตู้ใหม่ ไม่ใช้ข้อมูล A ปนกับ B | High |
| KI-030 | ให้ init-config ล้มเหลวหลังเคย cache ราคา A แล้วเปิดตู้ B | แอปแจ้งข้อมูลราคาไม่พร้อมหรือใช้ cache ที่ตรวจสอบแล้วว่าเป็นของ B เท่านั้น; ไม่ใช้ราคา A โดยเงียบ | Critical |
| KI-031 | โหลดราคาที่มีแต้ม 2.50 ต่อขวด แล้วรับ 2 ขวดและบันทึก | หน้าสรุปก่อนส่งและ response/ledger หลังส่งแสดง 5.00 แต้มเท่ากัน ไม่ตัดเศษ | High |
| KI-032 | ส่งขวด 2 ชิ้นชนิดและฝาเดียวกันผ่าน simulator จนได้รับ `NEXT_BOTTLE_READY` ทั้งสองครั้ง | แสดงรวม 1 แถวจำนวน 2; payload มี qty 2 และภาพสอดคล้อง; server บันทึกยอด 2 ชิ้น | High |
| KI-033 | จำลอง `BIN_FULL_MID_SESSION` หลังขวดที่สองตกสำเร็จ | หยุดรับขวด แจ้งถังเต็ม บันทึกได้เฉพาะขวดที่ตกสำเร็จรวมขวดล่าสุด และส่งสถานะ maintenance | High |
| KI-034 | จำลอง `CHUTE_JAMMED` ระหว่างปล่อยขวดที่สอง โดยขวดแรกยืนยันตกสำเร็จแล้ว | ไม่นับขวดที่ค้าง; เก็บขวดแรกเพื่อบันทึก แจ้ง maintenance และหยุดรับขวดเพิ่ม | Critical |
| KI-035 | ตัด WebSocket ก่อน login หรือก่อนอ่าน sensor สด แล้วลองเริ่ม session | แจ้งอุปกรณ์ไม่พร้อมและไม่ถือว่าสถานะ sensor ผ่านโดยใช้ค่าจำลองในงานจริง | Critical |
| KI-036 | ตัด WebSocket ระหว่าง session แล้วเชื่อมกลับด้วย simulator | แอปแสดงการหลุด/เชื่อมใหม่ ไม่สร้างรายการซ้ำ; ก่อนรับขวดถัดไปต้องตรวจสถานะสดและคงรายการที่ยืนยันแล้ว | High |
| KI-037 | ปฏิเสธสิทธิ์กล้องหรือทำให้โหลด AI model หลักไม่สำเร็จ แล้วลองหย่อนขวด | แจ้งอุปกรณ์/AI ไม่พร้อม ห้ามจำแนกเป็นขวดด้วยผลสมมติและห้ามเครดิตจากภาพที่วิเคราะห์ไม่ได้ | Critical |
| KI-038 | ใช้ภาพทดสอบที่ model ตอบ confidence 59% และ 60% แยกกัน พร้อมตรวจ class | ต่ำกว่า 60% เป็น unknown; ที่ 60% ตรวจ label ตามกติกา ไม่ให้ unknown ได้ราคาโดยอัตโนมัติ | High |
| KI-039 | ส่ง `sync-status` ขณะ standby และเปลี่ยน remote config version/threshold ของตู้ A | แอปรับค่า version ใหม่ของตู้ A และส่ง config ให้ simulator; ตู้ B ไม่ได้รับค่าปน | High |
| KI-040 | กดยกเลิกหลังเริ่ม session และหลังบันทึกสำเร็จ ตรวจคำสั่ง WebSocket และหน้าจอ | ส่ง `END_SESSION` ตาม flow, ล้างข้อมูลสมาชิก/รายการจากหน้าจอ; ไม่สร้างรายการจากการยกเลิก | High |

### จุดเสี่ยงจากการอ่านโค้ดที่ต้องตรวจซ้ำ

- `check-member` มี fallback เลือกผู้ใช้คนแรกสำหรับเบอร์ทดสอบบางค่า; ใช้ KI-004/005
  ตรวจว่าไม่เข้าสู่บัญชีผิด
- `save-transaction` ปัจจุบันมี fallback เลือก user/kiosk อื่นเมื่อไม่พบ และสร้างเลขรายการใหม่
  ฝั่ง server โดยไม่เห็น idempotency key ใน flow นี้; KI-011/016/017 จึงสำคัญ
- `KioskPricingService` มี fallback ราคาและการค้นหาข้ามองค์กรบางทาง; ตรวจ KI-001/008/009
- `upload-offline-images` สามารถสร้าง header เมื่อไม่พบบิล และ image chunk หา unknown
  แถวแรกที่ยังไม่มีภาพ; ตรวจ KI-020/022/023
- หน้าแอปเก็บรายการในตัวแปร `sessionItems` และแสดง error เมื่อส่งไม่สำเร็จ แต่ไม่พบ
  คิวถาวร; ตรวจ KI-015/016/028 ก่อนยืนยันเรื่อง offline/retry
- ราคาใน `localStorage` ใช้ร่วมตาม browser และมี fallback ราคา/รายการแรก;
  การแสดงแต้มใช้ `parseInt`; ตรวจ KI-029/030/031
- เมื่อไม่มี sensor สด หน้า `checkHardwareStatusFromLocalStorage` คืนค่าพร้อมใช้งาน และ
  flow มีการจำลอง event เมื่อ WebSocket หลุด; การจำแนกมีค่า default เมื่อไม่พบ model หลัก
  ตรวจ KI-035/036/037 ใน simulator ก่อนใช้งานจริง
- API routes เหล่านี้อยู่ภายนอก auth group ในไฟล์ route ที่ตรวจ; ต้องยืนยันการป้องกัน
  ที่ middleware/โครงสร้างระบบจริงด้วย KI-026 ไม่ถือว่าปลอดภัยจากการมีเพียง URL

## 7. Smoke test ก่อนส่งมอบ

ให้รันตามลำดับนี้ใน environment ทดสอบ:

1. RB-002 สร้างสมาชิก
2. RB-006 รับซื้อขยะหน้าเจ้าหน้าที่
3. RB-007 รับซื้อผ่าน Kiosk
4. RB-012 ตรวจยอดสอง wallet ตรงกัน
5. RB-015 และ RB-018 ทดสอบ hold และ payout
6. RB-023 ทดสอบโอนแต้ม
7. RB-028 ถึง RB-046 ทดสอบราคาและ Kiosk edge cases
8. RB-036 ถึง RB-050 ทดสอบสิทธิ์, concurrency และความถูกต้องของข้อมูล
9. ผ่านหน้า `/public/kiosk-app`: KI-001, KI-003, KI-006, KI-007, KI-012,
   KI-016, KI-019, KI-024 และ KI-035; รัน KI ระดับ Critical ที่เหลือก่อนรับมอบ integration
   โดยแยก KI-020/022/023 ซึ่งเป็น backend API เพิ่มเติมจากหน้าดังกล่าว

เกณฑ์ผ่าน Smoke test: กรณีระดับ **Critical** ต้องผ่านทั้งหมด และไม่พบข้อมูล wallet
หรือ ledger ไม่ตรงกัน; กรณีที่เป็น `Blocked` ต้องมี defect/เหตุผลและแผนทดสอบซ้ำ

## Automated test ที่มีอยู่ในโปรเจกต์

ชุดทดสอบอัตโนมัติที่เกี่ยวข้องอยู่ที่
`tests/Feature/WalletSyncFixesTest.php` ครอบคลุม wallet sync, rounding,
member validation, workflow และ rollback เบื้องต้น

หมายเหตุ: แก้ namespace ของ `KpRecycleBankMember` ในไฟล์ทดสอบให้ตรงกับ
directory/model จริง (`App\Models\KeptKaya`) เพื่อให้ทำงานบน filesystem ที่
แยกตัวพิมพ์เล็ก/ใหญ่ได้ ตรวจ schema และ factory/seed data ให้ตรงกับ environment
ก่อนรันจริงด้วย

คำสั่งรัน:

```bash
php artisan test tests/Feature/WalletSyncFixesTest.php
```

หากใช้ฐานข้อมูลจริงของ development ให้ตรวจค่า `.env` และ backup ก่อนรัน เพราะ
ชุด integration test อาจสร้างหรือแก้ไขข้อมูลในฐานข้อมูล

## Definition of Done สำหรับ QA/UAT

- Critical test case ผ่านทั้งหมด หรือมี defect ที่ได้รับการยอมรับเป็นลายลักษณ์อักษร
- ไม่มี wallet สองชุดที่ยอดเงิน/แต้ม/ยอดอายัดไม่ตรงกัน
- ไม่มี duplicate credit, duplicate withdrawal หรือแต้มติดลบจาก concurrent request
- มีหลักฐานของทุกกรณีที่ Fail/Blocked และมี retest result หลังแก้ไข
- Product owner/ผู้ใช้งานตัวแทนลงนามรับรองผล UAT
