(function () {
    'use strict';
    if (window.__envsogoTourInitialized) return;
    window.__envsogoTourInitialized = true;

    const TOURS = {
        // ==================== ประปา & ออกบิล ====================
        invoice_index: {
            title: 'ออกใบแจ้งหนี้ & ภาพรวมการจดมิเตอร์รายสาย',
            steps: [
                {
                    selector: '#v-pills-tab',
                    title: '1. เลือกเส้นทาง / สายจดมิเตอร์',
                    text: 'คลิกเลือกสายทางซ้ายเพื่อเลื่อนไปยังการ์ดของสายนั้นทันที (ป้ายสีแดงบอกจำนวนสมาชิกที่ยังไม่มีข้อมูลมิเตอร์)'
                },
                {
                    selector: '.material-card .row.g-3 > div:nth-child(1) .stat-box',
                    title: '2. กล่อง "รอจดมิเตอร์" (สีเหลือง)',
                    text: 'คลิกเพื่อเข้าหน้าบันทึกเลขมิเตอร์น้ำประจำเดือนให้สมาชิกในสายนี้ (หากเป็น 0 แสดงว่าจดครบแล้ว)'
                },
                {
                    selector: '.material-card .row.g-3 > div:nth-child(2) .stat-box',
                    title: '3. กล่อง "บันทึกแล้ว" (สีฟ้า)',
                    text: 'คลิกเพื่อตรวจสอบหรือแก้ไขตัวเลขมิเตอร์ที่บันทึกไปแล้วในรอบบิลปัจจุบัน'
                },
                {
                    selector: '.material-card .row.g-3 > div:nth-child(4) .stat-box',
                    title: '4. กล่อง "ไม่มีข้อมูลมิเตอร์" (สีแดง)',
                    text: 'กรณีสมาชิกใหม่ยังไม่มีประวัติมิเตอร์ กดกล่องนี้เพื่อเพิ่มเลขเริ่มต้นและสร้างบิลงวดแรก'
                },
                {
                    selector: '.material-card a[href*="invoice/print"], .material-card a[href*="export_excel"]',
                    title: '5. Export Excel & พิมพ์ใบแจ้งหนี้',
                    text: 'กดส่งออกตาราง Excel หรือสั่งพิมพ์ใบแจ้งหนี้รวมทั้งสาย (พร้อม QR Code ด้านล่าง)'
                },
                {
                    selector: '.material-card .financial-footer',
                    title: '6. แถบสรุปยอดเงินประจำรอบบิล',
                    text: 'แสดงยอดที่ต้องชำระทั้งหมด, ยอดที่เก็บเงินได้แล้ว และยอดค้างชำระของสายนี้'
                }
            ]
        },
        invoice_zone_create: {
            title: 'บันทึกเลขมิเตอร์น้ำประปารายสาย',
            steps: [
                {
                    selector: '#cardFilterInput',
                    title: '1. ค้นหามิเตอร์ในสายอย่างรวดเร็ว',
                    text: 'พิมพ์ชื่อผู้ใช้น้ำ หรือเลขที่มิเตอร์ เพื่อกรองเฉพาะการ์ดที่ต้องการจด'
                },
                {
                    selector: '#cardContainer .card, #invoiceForm input[name*="[meternumber]"]',
                    title: '2. กรอกเลขมิเตอร์ที่อ่านได้ล่าสุด',
                    text: 'พิมพ์เลขหน้าปัดปัจจุบันลงในช่อง ระบบจะคำนวณจำนวนหน่วยที่ใช้และยอดเงินค่าน้ำให้อัตโนมัติ'
                },
                {
                    selector: '#print_multi_inv, #invoiceForm input[type="submit"], #invoiceForm button[type="submit"]',
                    title: '3. บันทึกใบแจ้งหนี้ทั้งหมด',
                    text: 'เมื่อกรอกครบแล้วกดบันทึก ระบบจะสร้างยอดค้างชำระส่งต่อไปยังหน้ารับชำระเงินทันที'
                }
            ]
        },
        payment_collect: {
            title: 'รับชำระค่าน้ำประปา',
            steps: [
                {
                    selector: 'input[type="search"], input[name="search"], select[name="subzone_id_lists[]"]',
                    title: '1. ค้นหาผู้ใช้น้ำหรือสายจด',
                    text: 'ค้นหาจากชื่อ เลขมิเตอร์ หรือเลือกสายเพื่อดูยอดบิลค้างชำระ'
                },
                {
                    selector: '.submitbtn, button[type="submit"]',
                    title: '2. ยืนยันรับชำระ & พิมพ์ใบเสร็จ',
                    text: 'เลือกรายการบิลที่รับเงินแล้วกดปุ่มยืนยัน ระบบจะเปลี่ยนสถานะบิลเป็น Paid'
                }
            ]
        },
        owepaper_index: {
            title: 'ออกใบแจ้งเตือนค้างชำระหนี้ค่าน้ำประปา',
            steps: [
                {
                    selector: '#zoneFilter, #subzoneFilter',
                    title: '1. กรองตามหมู่บ้านและสายจด',
                    text: 'เลือกโซน หมู่บ้าน หรือกรองตามสถานะเพื่อดูรายชื่อผู้ใช้น้ำที่มียอดค้างชำระ'
                },
                {
                    selector: '#keywordFilter',
                    title: '2. ค้นหารายบุคคล',
                    text: 'พิมพ์ชื่อ หรือเลขมิเตอร์เพื่อค้นหาผู้ค้างชำระได้อย่างรวดเร็ว'
                },
                {
                    selector: '#owePrintForm button[type="submit"], #owePrintForm',
                    title: '3. เลือกรายการแล้วสั่งพิมพ์ใบแจ้งเตือน',
                    text: 'ติ๊กเลือกรายชื่อในตาราง แล้วกดสั่งพิมพ์หนังสือแจ้งเตือนค้างชำระ'
                }
            ]
        },
        cutmeter_index: {
            title: 'จัดการรายการตัด / ต่อมิเตอร์น้ำประปา',
            steps: [
                {
                    selector: '#oweTable, table',
                    title: '1. รายชื่อผู้ค้างชำระเกินเกณฑ์ตัดมิเตอร์',
                    text: 'ระบบคัดผู้ใช้น้ำที่ค้างชำระเกินจำนวนรอบบิล (cutmeter_count) ให้อัตโนมัติ'
                },
                {
                    selector: '#print_multi_inv, #print_list',
                    title: '2. พิมพ์ใบแจ้งตัด / ส่งออก Excel',
                    text: 'ติ๊กเลือกรายการแล้วกดพิมพ์เอกสารสั่งตัดมิเตอร์ หรือ Export Excel ไปดำเนินการหน้างาน'
                }
            ]
        },
        tabwater_members: {
            title: 'ทะเบียนผู้ใช้น้ำ & ขอแก้ไขเลขมิเตอร์',
            steps: [
                {
                    selector: '#filterForm input[name="search"], #filterForm select[name="undertake_zone_id"]',
                    title: '1. ค้นหาผู้ใช้น้ำ & กรองตามโซน',
                    text: 'ค้นหาจากชื่อหรือเลขมิเตอร์ เพื่อตรวจสอบประวัติบิลและเลขมิเตอร์รายบุคคล'
                },
                {
                    selector: 'a[href*="tabwater/members/add"], a[href*="members/create"]',
                    title: '2. ดึง User ส่วนกลางมาเป็นผู้ใช้น้ำ',
                    text: 'กดปุ่มนี้เพื่อเพิ่มผู้ใช้น้ำประปาใหม่จากรายชื่อส่วนกลางแบบหลายคนพร้อมกัน'
                },
                {
                    selector: 'table a[href*="edit_invoices"], a[href*="adjustments"]',
                    title: '3. ขอแก้ไขเลขมิเตอร์ / ประวัติบิล',
                    text: 'กดไอคอนแก้ไขหลังรายชื่อเพื่อส่งคำขอแก้เลขมิเตอร์เข้าสายการอนุมัติอย่างเป็นระบบ'
                }
            ]
        },
        tabwater_adjustments: {
            title: 'ตรวจสอบและอนุมัติคำขอแก้ไขบิล/มิเตอร์',
            steps: [
                {
                    selector: 'select[name="tabwater_adjust_workflow_id"]',
                    title: '1. สายงานอนุมัติแก้ไขบิลประปา',
                    text: 'กำหนด Workflow ของผู้มีสิทธิ์อนุมัติเวลาเจ้าหน้าที่มีการขอแก้ไขตัวเลขมิเตอร์ย้อนหลัง'
                },
                {
                    selector: 'a[href*="status=open"], a[href*="status=approved"]',
                    title: '2. สลับดูสถานะคำร้อง',
                    text: 'เลือกดูเฉพาะคำขอที่รออนุมัติ, อนุมัติแล้ว หรือรายการที่ถูกตีกลับ'
                },
                {
                    selector: 'table tbody tr:first-child a[href*="adjustments"]',
                    title: '3. เปิดตรวจ & กดอนุมัติ',
                    text: 'คลิกเปิดดูรายละเอียดเปรียบเทียบเลขเดิม-เลขใหม่ แล้วกดอนุมัติหรือตีกลับตามสิทธิ์'
                }
            ]
        },
        reports_owe: {
            title: 'รายงานผู้ค้างชำระค่าน้ำประปา',
            steps: [
                {
                    selector: '#budgetyear, #inv_period, #zone',
                    title: '1. เลือกปีงบประมาณ รอบบิล และโซน',
                    text: 'ระบุรอบบิลและหมู่บ้านที่ต้องการดึงรายงานยอดค้างชำระ (เลือกได้หลายรายการ)'
                },
                {
                    selector: 'button[name="searchBtn"], button[name="excelBtn"]',
                    title: '2. ค้นหา & Export Excel ส่งคลัง',
                    text: 'กดค้นหาเพื่อดูสรุปบนหน้าเว็บ หรือกด Export ภาพรวม/รายละเอียดเป็นไฟล์ Excel'
                }
            ]
        },

        // ==================== ผู้ดูแลระบบ & ตั้งค่าส่วนกลาง ====================
        users_index: {
            title: 'จัดการ User ส่วนกลาง & เปิดสิทธิ์บริการแบบกลุ่ม',
            steps: [
                {
                    selector: 'form[action*="admin/users"] input[name="search"], select[name="service_filter"]',
                    title: '1. ค้นหา & กรองตามบริการ',
                    text: 'ค้นหาสมาชิกจากชื่อ/เบอร์โทร หรือกรองดูเฉพาะคนที่มีสิทธิ์น้ำประปา, ธนาคารขยะ หรือขยะรายปี'
                },
                {
                    selector: 'button[data-bs-target="#quickCreateMasterUserModal"], a[href*="users/create"]',
                    title: '2. สร้าง User ส่วนกลางใหม่ (1 คน = 1 บัญชี)',
                    text: 'เพิ่มชื่อชาวบ้านเข้าฐานข้อมูลส่วนกลางเพียงครั้งเดียว แล้วเปิดสวิตช์เชื่อมได้ทุกโมดูล'
                },
                {
                    selector: '#selectAllRecycle, #btnSaveBatch',
                    title: '3. เปิด-ปิดสิทธิ์บริการแบบหลายรายการ',
                    text: 'ติ๊กเลือกบริการของสมาชิกในตาราง แล้วกดปุ่มสีเขียวด้านบนเพื่อบันทึกพร้อมกันทุกคน'
                }
            ]
        },
        add_user: {
            title: 'เพิ่มผู้ใช้งานส่วนกลาง + เปิดสิทธิ์ประปา',
            continueAfterSubmit: { formSelector: 'form[action*="users/store"]', nextTour: 'edit_user_tabwater' },
            steps: [
                {
                    selector: 'input[name="firstname"], input[name="username"]',
                    title: '1. กรอกข้อมูลส่วนตัวกลาง',
                    text: 'ใส่ Username, รหัสผ่าน, ชื่อ-นามสกุล และเบอร์โทร (ใช้ร่วมกันทุกบริการ ไม่ต้องสร้างซ้ำ)'
                },
                {
                    selector: '#zone_id',
                    title: '2. เลือกโซน (หมู่บ้าน) และซอย/สาย',
                    text: 'เลือกโซนและ Subzone ให้ตรงสายจดมิเตอร์น้ำ เพื่อให้เจ้าหน้าที่หาเจอในแอปมือถือ'
                },
                {
                    selector: '#svc_recycle',
                    title: '3. เลือกเปิด-ปิดบริการขยะ',
                    text: 'เปิดเฉพาะบริการที่สมาชิกเข้าร่วมจริง (เช่น ธนาคารขยะรีไซเคิล หรือค่าขยะรายปี)'
                },
                {
                    selector: '#svc_tabwater',
                    title: '4. เปิดสวิตช์ "งานประปา"',
                    text: 'เปิดสวิตช์นี้เพื่อสร้างมิเตอร์น้ำประปาอัตโนมัติ พร้อมเลือกประเภทมิเตอร์และเลขเริ่มต้น'
                },
                {
                    selector: 'form[action*="users/store"] button[type="submit"]',
                    title: '5. กดบันทึกและเปิดสิทธิ์',
                    text: 'ตรวจสอบข้อมูลแล้วกดปุ่มนี้เพื่อบันทึกเข้าฐานข้อมูลกลาง'
                }
            ]
        },
        edit_user_tabwater: {
            title: 'เปิดสิทธิ์น้ำประปา / ผูกมิเตอร์ในหน้าแก้ไข User',
            steps: [
                {
                    selector: '#svc_tabwater',
                    title: '1. สวิตช์เปิด-ปิด งานประปา',
                    text: 'เปิดสวิตช์เพื่อเริ่มใช้งานน้ำประปา (หากเคยมีมิเตอร์แล้ว ปิดสวิตช์คือการระงับชั่วคราวโดยไม่ลบบิล)'
                },
                {
                    selector: 'form[action*="/update"] button[type="submit"]',
                    title: '2. กดปุ่มชมพู "อัปเดตข้อมูล"',
                    text: 'บันทึกสถานะบริการและข้อมูลที่แก้ไขทั้งหมดลงระบบกลาง'
                },
                {
                    selector: 'button[data-bs-target="#addMeterModal"]',
                    title: '3. กรณีบ้านมีหลายหลัง (หลายมิเตอร์)',
                    text: 'กดปุ่มนี้เพื่อผูกมิเตอร์น้ำเครื่องที่ 2 หรือ 3 เพิ่มให้สมาชิกคนเดิมได้ทันที'
                }
            ]
        },
        bulk_tabwater_member: {
            title: 'ดึง User ส่วนกลางมาเป็นสมาชิกน้ำประปา (หลายคน)',
            steps: [
                {
                    selector: 'input[name="search"]',
                    title: '1. ค้นหาจากรายชื่อส่วนกลาง',
                    text: 'พิมพ์ชื่อ, เบอร์โทร หรือเลือกกรองตามโซน (ระบบแสดงเฉพาะคนที่ยังไม่มีมิเตอร์)'
                },
                {
                    selector: '#selectAll, .user-checkbox',
                    title: '2. ติ๊กเลือกสมาชิกที่ต้องการ',
                    text: 'ติ๊กถูกหน้าชื่อสมาชิก และกำหนดประเภทมิเตอร์ / เลขเริ่มต้นในแถวนั้น'
                },
                {
                    selector: 'form[action*="bulkstore"] button[type="submit"]',
                    title: '3. กดบันทึกสร้างบัญชีผู้ใช้น้ำ',
                    text: 'ระบบจะผูกมิเตอร์และเปิดใช้งานสิทธิ์น้ำประปาให้ทุกคนที่เลือกทันที'
                }
            ]
        },
        budgetyear_to_period: {
            title: 'ขั้นที่ 3.1: สร้างและเปิดปีงบประมาณ',
            steps: [
                {
                    selector: 'a[href*="budgetyear/create"], input[name="budgetyear"]',
                    title: '1. สร้างปีงบประมาณ (พ.ศ.)',
                    text: 'ต้องมีปีงบประมาณสถานะ Active ก่อน จึงจะสร้างและเปิดรอบบิลประจำเดือนได้'
                },
                {
                    selector: 'table, form[action*="budgetyear"] button[type="submit"]',
                    title: '2. ตรวจสอบสถานะ Active แล้วไปต่อรอบบิล',
                    text: 'เมื่อปีงบประมาณพร้อมแล้ว ให้เปิดเมนู "รอบบิล" เพื่อเปิดรอบเดือนและกดสร้างใบแจ้งหนี้'
                }
            ]
        },
        invoice_period: {
            title: 'ขั้นที่ 3.2–3.3: เปิดรอบบิลและกดสร้างใบแจ้งหนี้',
            steps: [
                {
                    selector: 'table tbody tr:first-child',
                    title: '1. เช็กสถานะรอบบิล Active',
                    text: 'ต้องมีรอบบิลเดือนปัจจุบันสถานะ Active ก่อน หน้าจดมิเตอร์ (/invoice และ /acc) จึงจะทำงาน'
                },
                {
                    selector: 'a[href*="/generate"], .alert-warning',
                    title: '2. กดปุ่มเขียว "สร้างใบแจ้งหนี้"',
                    text: 'กดสร้างบิลประจำรอบ (หากขึ้นกรอบเหลืองเตือน ให้ไปตั้งประเภทและอัตราค่าน้ำก่อน)'
                }
            ]
        },
        org_settings_qr: {
            title: 'ตั้งค่าองค์กร, ค่าน้ำ และ QR Code ธนาคาร',
            steps: [
                {
                    selector: '#org_name',
                    title: '1. ข้อมูลหน่วยงาน & เลขมิเตอร์',
                    text: 'ตรวจสอบชื่อองค์กร, รหัสมิเตอร์, วันครบกำหนดจ่าย และ % VAT'
                },
                {
                    selector: '#payment_qr_type',
                    title: '2. เลือกรูปแบบ QR Code ท้ายใบแจ้งหนี้',
                    text: 'เลือกได้ทั้ง PromptPay, รูปภาพ QR หรือ "รูปแบบของธนาคาร (Format: Ref1+Ref2+ยอดเงิน)"'
                },
                {
                    selector: '#organizationProfileForm button[type="submit"]',
                    title: '3. กดบันทึกทะเบียนองค์กร',
                    text: 'บันทึกแล้วมีผลทันทีทั้งระบบพิมพ์บิลเว็บและแอปมือถือ /acc'
                }
            ]
        },
        metertype_index: {
            title: 'จัดการประเภทมิเตอร์น้ำประปา',
            steps: [
                {
                    selector: 'a[href*="metertype/create"]',
                    title: '1. เพิ่มประเภทมิเตอร์ใหม่',
                    text: 'สร้างประเภทผู้ใช้น้ำ เช่น บ้านอยู่อาศัย, ร้านค้า หรือสถานที่ราชการ เพื่อใช้ผูกราคาค่าน้ำ'
                },
                {
                    selector: 'table.flat-table, table',
                    title: '2. ตารางประเภทมิเตอร์',
                    text: 'เมื่อสร้างครบแล้ว ให้ไปตั้งราคาต่อหน่วยที่เมนู "อัตราชำระตามประเภทมิเตอร์" ต่อ'
                }
            ]
        },
        meter_rates_index: {
            title: 'ตั้งค่าอัตราค่าน้ำตามประเภทมิเตอร์',
            steps: [
                {
                    selector: 'a[href*="meter_rates/create"]',
                    title: '1. เพิ่มอัตราค่าน้ำใหม่',
                    text: 'กำหนดราคาต่อหน่วย ค่ารักษามาตร หรืออัตราก้าวหน้า (ขั้นบันได) ของแต่ละประเภทมิเตอร์'
                },
                {
                    selector: 'table',
                    title: '2. ตรวจสอบให้ครบทุกประเภท',
                    text: 'ต้องมีอัตราค่าน้ำรองรับทุกประเภทมิเตอร์ มิเช่นนั้นหน้ารอบบิลจะไม่อนุญาตให้สร้างใบแจ้งหนี้'
                }
            ]
        },
        zone_index: {
            title: 'จัดการพื้นที่ (หมู่บ้าน) และเส้นทางสายจด (Subzone)',
            steps: [
                {
                    selector: 'a[href*="zone/create"]',
                    title: '1. สร้างหมู่บ้าน / โซนใหม่',
                    text: 'เพิ่มเขตหมู่บ้านและซอย/สายจด (Subzone) เพื่อใช้จัดกลุ่มผู้ใช้น้ำและผูกเจ้าหน้าที่'
                },
                {
                    selector: 'table',
                    title: '2. รายชื่อหมู่บ้านในองค์กร',
                    text: 'กดแก้ไขเพื่อเพิ่มหรือปรับชื่อสายจดย่อยภายในหมู่บ้านได้ตลอดเวลา'
                }
            ]
        },
        undertaker_subzone: {
            title: 'กำหนดผู้รับผิดชอบพื้นที่จดมิเตอร์',
            steps: [
                {
                    selector: 'a[href*="undertaker_subzone/create"]',
                    title: '1. ผูกเจ้าหน้าที่ประจำสายจด',
                    text: 'เลือกเจ้าหน้าที่ประปา (Tabwater Staff) ให้รับผิดชอบสายใดสายหนึ่ง เพื่อให้เห็นรายชื่อในแอป /acc'
                },
                {
                    selector: '#example, table',
                    title: '2. รายการสายจดและผู้รับผิดชอบ',
                    text: 'ตรวจสอบหรือกดแก้ไขเมื่อมีการสับเปลี่ยนเจ้าหน้าที่รับผิดชอบสาย'
                }
            ]
        },
        workflows_index: {
            title: 'ตั้งค่าสายงานอนุมัติ (Workflow)',
            steps: [
                {
                    selector: 'a[href*="workflows/create"]',
                    title: '1. สร้างสายการอนุมัติใหม่',
                    text: 'กำหนดลำดับขั้นผู้อนุมัติ (เช่น เจ้าหน้าที่ -> หัวหน้าคลัง -> ปลัด) ใช้กับทั้งกองทุนฌาปนกิจและแก้บิลประปา'
                },
                {
                    selector: 'select[name="tabwater_adjust_workflow_id"]',
                    title: '2. ตั้ง Workflow ประจำระบบประปา',
                    text: 'เลือกสายอนุมัติที่ใช้สำหรับการขอแก้ไขเลขมิเตอร์และใบแจ้งหนี้'
                }
            ]
        },

        // ==================== ธนาคารขยะ & ค่าขยะรายปี ====================
        kiosk_map_search: {
            title: 'ค้นหาพิกัดสถานที่บนแผนที่ตู้ Kiosk (ฟรี)',
            steps: [
                {
                    selector: '.kiosk-map-search-input',
                    title: '1. ค้นหาชื่อสถานที่หรือวางพิกัด GPS',
                    text: 'พิมพ์ชื่อสถานที่ (เช่น โรงพยาบาลเต่างอย) แล้วกด Enter แผนที่จะซูมไปที่จุดนั้นทันที'
                },
                {
                    selector: 'a[href*="kiosks/create"]',
                    title: '2. เพิ่มตู้ Kiosk ใหม่',
                    text: 'กดปุ่มนี้เพื่อปักหมุดและลงทะเบียนตู้รับขยะเข้าองค์กร'
                }
            ]
        },
        keptkayas_prices: {
            title: 'ตั้งราคารับซื้อขยะ (ธนาคารขยะ vs ตู้ Kiosk)',
            steps: [
                {
                    selector: 'a[href*="type=tbank"], a[href*="type=tbox"]',
                    title: '1. สลับดูเรทธนาคารขยะ (tbank) และตู้ Kiosk (tbox)',
                    text: 'tbank ใช้ชั่งกิโลรับซื้อหน้างาน ส่วน tbox ใช้คำนวณเงิน/แต้มต่อชิ้นเวลาหยอดตู้ Kiosk'
                },
                {
                    selector: 'a[href*="prices/create"], table',
                    title: '2. กำหนดและปรับเรทราคา / แต้มสะสม',
                    text: 'กดเพิ่มหรือแก้ไขราคารับซื้อและคะแนนต่อหน่วยให้ตรงกับรอบปัจจุบัน'
                }
            ]
        },
        keptkayas_settings: {
            title: 'เงื่อนไขธนาคารขยะ & สายอนุมัติถอนเงิน',
            steps: [
                {
                    selector: 'input[name="min_reserve"], input[name="min_withdraw"]',
                    title: '1. ตั้งยอดสำรองขั้นต่ำ & ยอดถอนขั้นต่ำ',
                    text: 'กำหนดยอดเงินที่ต้องคงค้างในบัญชี และยอดขั้นต่ำต่อการขอถอนเงิน 1 ครั้ง'
                },
                {
                    selector: '#payout_approval_workflow',
                    title: '2. ผูกสายการอนุมัติถอนเงิน',
                    text: 'เลือก Workflow สำหรับการอนุมัติจ่ายเงินถอนเป็นรอบ (Batch)'
                },
                {
                    selector: 'form[action*="settings"] button[type="submit"]',
                    title: '3. บันทึกเงื่อนไขทั้งหมด',
                    text: 'ตรวจสอบรอบวันตัดยอด/จ่ายเงินแล้วกดบันทึก'
                }
            ]
        },
        keptkayas_purchase_route: {
            title: 'เลือกรอบ/เขตรับซื้อขยะรีไซเคิล',
            steps: [
                {
                    selector: 'form[action*="select-route"] button[type="submit"], form[action*="select-route"]',
                    title: '1. เลือกเขตหรือรถรับซื้อที่ออกปฏิบัติงาน',
                    text: 'กดเลือก "ทั้งหมด" หรือเลือกเขตหมู่บ้านที่กำลังรับซื้อ เพื่อเข้าไปสแกน QR สมาชิกและชั่งน้ำหนัก'
                }
            ]
        },
        keptkayas_sell_form: {
            title: 'ขายขยะล๊อตใหญ่ & ส่งกำไรเข้ากองทุนฌาปนกิจ',
            steps: [
                {
                    selector: '#shop_name, #sell_date, #recorder_id',
                    title: '1. ระบุร้านรับซื้อปลายทาง & วันที่ขาย',
                    text: 'เลือกร้านที่รับซื้อและเจ้าหน้าที่ผู้บันทึกรายการขายล๊อตใหญ่'
                },
                {
                    selector: '#add-sell-item, #sell-items-container',
                    title: '2. เพิ่มรายการขยะและยอดขายจริง',
                    text: 'ใส่ชนิด น้ำหนัก และราคาขายจริง ระบบจะคำนวณกำไรและปันส่วน % เข้ากองทุนฌาปนกิจให้อัตโนมัติ'
                }
            ]
        },
        keptkayas_batches: {
            title: 'จัดการรอบถอนเงินธนาคารขยะ (Batch)',
            steps: [
                {
                    selector: 'form[action*="batches/create"] button[type="submit"]',
                    title: '1. รวบคำขอถอนเงินตั้งเป็นรอบ (Batch)',
                    text: 'รวบคำร้องขอถอนเงินที่ค้างอยู่เป็นชุดเดียวกันเพื่อส่งขออนุมัติจ่ายเงิน'
                },
                {
                    selector: 'table',
                    title: '2. ติดตามและอนุมัติจ่ายเงินตามรอบ',
                    text: 'ตรวจสอบสถานะ Batch (หากปฏิเสธ ระบบจะคืนยอดที่อายัดให้สมาชิกอัตโนมัติ)'
                }
            ]
        },
        keptkayas_annual_payments: {
            title: 'จัดเก็บค่าขยะรายปี (เทศบาล/อบต.)',
            steps: [
                {
                    selector: 'input[name="search"], select[name="status"], select[name="fy"]',
                    title: '1. กรองปีงบประมาณ & สถานะค่าขยะรายปี',
                    text: 'ค้นหาชื่อสมาชิกหรือกรองดูรายชื่อที่ค้างชำระค่าบริการเก็บขนขยะรายปี'
                },
                {
                    selector: 'table',
                    title: '2. บันทึกรับชำระ & พิมพ์ใบเสร็จรายปี',
                    text: 'เปิดดูรายละเอียดเพื่อบันทึกการชำระรายเดือน/รายปี และออกใบเสร็จรับเงิน'
                }
            ]
        },

        // ==================== กองทุนฌาปนกิจ ====================
        welfare_ops: {
            title: 'บริหารบัญชีกองทุนฌาปนกิจและอนุมัติเบิกจ่าย',
            steps: [
                {
                    selector: 'button[data-bs-target="#memberPrepaidModal"]',
                    title: '1. รับฝากล่วงหน้า / โอนจากกระเป๋าขยะ',
                    text: 'รับเงินฝากสำรองจากสมาชิกทั่วไป หรือโอนยอดเกินขั้นต่ำจากธนาคารขยะเข้าฌาปนกิจ'
                },
                {
                    selector: 'button[data-bs-target="#fundOperationModal"]',
                    title: '2. ฝาก / ถอน / โอนเงินกองทุนกลาง',
                    text: 'ลงสมุดบัญชีรายรับ-รายจ่าย และโอนย้ายเงินสดหน้างานเข้าบัญชีธนาคารกองทุน'
                },
                {
                    selector: 'button[data-bs-target="#addPayoutModal"]',
                    title: '3. ยื่นขอเบิกจ่ายสวัสดิการ',
                    text: 'เลือกสมาชิก (ตรวจเกณฑ์อัตโนมัติ) แล้วส่งเข้าสายการอนุมัติตาม Workflow'
                }
            ]
        },
        welfare_config: {
            title: 'ตั้งค่านโยบายกองทุนฌาปนกิจ',
            steps: [
                {
                    selector: 'input[name="min_months_active"], select[name="workflow_id"]',
                    title: '1. กำหนดเกณฑ์สิทธิ & ผูกสายอนุมัติ',
                    text: 'ระบุอายุสมาชิกขั้นต่ำ, น้ำหนักขยะสะสม และเลือก Workflow สำหรับการอนุมัติเบิกจ่าย'
                },
                {
                    selector: 'input[name="bulk_sale_profit_share_percent"], #fundSubsidy1',
                    title: '2. กติกาเงินอุดหนุนกลาง & % กำไรขายขยะ',
                    text: 'ตั้งสัดส่วน % กำไรจากการขายขยะเข้ากองทุน และเงื่อนไขการหักเงินกระเป๋าขยะเมื่อมีงานเบิกจ่าย'
                }
            ]
        },
        welfare_members_add: {
            title: 'ลงทะเบียนสมาชิกเข้ากองทุนฌาปนกิจ',
            steps: [
                {
                    selector: 'input[name="search"]',
                    title: '1. ค้นหาชื่อจาก User ส่วนกลาง',
                    text: 'พิมพ์ค้นหาสมาชิกที่ต้องการดึงเข้ากองทุนฌาปนกิจ (หรือกดสร้าง User กลางใหม่ด้านบน)'
                },
                {
                    selector: '#selectAll, .user-checkbox',
                    title: '2. ติ๊กเลือกสมาชิก & ระบุประเภท',
                    text: 'เลือกประเภทเป็น "ขายขยะ + สมทบฌาปนกิจ" หรือ "สมทบอย่างเดียว" แล้วกดบันทึก'
                }
            ]
        },
        welfare_collections: {
            title: 'รายการรอจัดเก็บส่วนต่างสมทบฌาปนกิจ',
            steps: [
                {
                    selector: 'select[name="status"], select[name="zone_id"]',
                    title: '1. คัดกรองรายการรอจัดเก็บตามหมู่บ้าน',
                    text: 'กรองเฉพาะรายการที่ยังเก็บไม่ครบ เพื่อดูยอดส่วนต่างที่ต้องเก็บเพิ่มจากสมาชิก'
                },
                {
                    selector: 'button[data-bs-target^="#collectModal"], table',
                    title: '2. บันทึกรับเงินหน้างาน (Cash / Transfer / Trash)',
                    text: 'กดปุ่มรับชำระ เลือกวิธีชำระและแนบสลิป (ส่วนต่างที่จ่ายเข้ากองทุนจะลงสมุดบัญชีให้อัตโนมัติ)'
                }
            ]
        }
    };

    function detectTourKeyByPath(path) {
        if (/\/invoice\/zone_create\//.test(path)) return 'invoice_zone_create';
        if (/\/invoice\/?$/.test(path)) return 'invoice_index';
        if (/\/owepaper\/index/.test(path)) return 'owepaper_index';
        if (/\/cutmeter\/?$/.test(path)) return 'cutmeter_index';
        if (/\/tabwater\/members\/add/.test(path)) return 'bulk_tabwater_member';
        if (/\/tabwater\/members\/?$/.test(path)) return 'tabwater_members';
        if (/\/tabwater\/adjustments\/?$/.test(path)) return 'tabwater_adjustments';
        if (/\/reports\/owe/.test(path)) return 'reports_owe';
        if (/\/admin\/users\/create/.test(path)) return 'add_user';
        if (/\/admin\/users\/\d+\/edit/.test(path)) return 'edit_user_tabwater';
        if (/\/admin\/users\/?$/.test(path)) return 'users_index';
        if (/\/admin\/budgetyear/.test(path)) return 'budgetyear_to_period';
        if (/\/admin\/invoice_period/.test(path)) return 'invoice_period';
        if (/\/admin\/settings/.test(path)) return 'org_settings_qr';
        if (/\/admin\/metertype\/?$/.test(path)) return 'metertype_index';
        if (/\/admin\/meter_rates\/?$/.test(path)) return 'meter_rates_index';
        if (/\/admin\/zone\/?$/.test(path)) return 'zone_index';
        if (/\/admin\/undertaker_subzone\/?$/.test(path)) return 'undertaker_subzone';
        if (/\/admin\/workflows\/?$/.test(path)) return 'workflows_index';
        if (/\/payment\/?$/.test(path)) return 'payment_collect';
        if (/\/admin\/welfare\/dashboard/.test(path)) return 'welfare_ops';
        if (/\/admin\/welfare\/config/.test(path)) return 'welfare_config';
        if (/\/admin\/welfare\/members\/add/.test(path)) return 'welfare_members_add';
        if (/\/admin\/welfare\/collections/.test(path)) return 'welfare_collections';
        if (/\/keptkayas\/kiosks\/dashboard/.test(path)) return 'kiosk_map_search';
        if (/\/keptkayas\/tbank\/prices/.test(path)) return 'keptkayas_prices';
        if (/\/keptkayas\/settings/.test(path)) return 'keptkayas_settings';
        if (/\/keptkayas\/purchase\/select-route/.test(path)) return 'keptkayas_purchase_route';
        if (/\/keptkayas\/sell\/form/.test(path)) return 'keptkayas_sell_form';
        if (/\/keptkayas\/batches/.test(path)) return 'keptkayas_batches';
        if (/\/keptkayas\/annual-payments/.test(path)) return 'keptkayas_annual_payments';
        return null;
    }

    function injectStyles() {
        if (document.getElementById('envsogoTourStyles')) return;
        const style = document.createElement('style');
        style.id = 'envsogoTourStyles';
        style.textContent = `
            .eg-tour-spotlight {
                position: fixed; z-index: 99985; border-radius: 10px;
                border: 3px solid #38bdf8;
                box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.58), 0 0 20px rgba(56, 189, 248, 0.7);
                pointer-events: none; transition: all .22s ease;
            }
            .eg-tour-card {
                position: fixed; z-index: 99995; width: 330px; max-width: calc(100vw - 24px);
                background: #fff; color: #0f172a; border-radius: 14px;
                box-shadow: 0 18px 40px rgba(15, 23, 42, 0.35);
                padding: 14px 16px; font-family: 'Sarabun', sans-serif;
            }
            .eg-tour-card h6 { margin: 0 0 6px 0; font-weight: 700; color: #0369a1; font-size: 15px; }
            .eg-tour-card p { margin: 0 0 12px 0; font-size: 13px; color: #334155; line-height: 1.45; }
        `;
        document.head.appendChild(style);
    }

    function findVisibleElement(selectorList) {
        const selectors = selectorList.split(',').map(s => s.trim()).filter(Boolean);
        for (const sel of selectors) {
            try {
                const els = document.querySelectorAll(sel);
                for (const el of els) {
                    const cs = window.getComputedStyle(el);
                    if (cs.display === 'none' || cs.visibility === 'hidden' || cs.opacity === '0') continue;
                    const rect = el.getBoundingClientRect();
                    if (rect.width > 0 && rect.height > 0 && el.getClientRects().length > 0) {
                        return el;
                    }
                }
            } catch (_) {}
        }
        return null;
    }

    const DEFAULT_ROUTES = {
        invoice_index: '/invoice',
        invoice_zone_create: '/invoice/zone_create/*',
        payment_collect: '/payment',
        owepaper_index: '/admin/owepaper/index',
        cutmeter_index: '/cutmeter',
        tabwater_members: '/tabwater/members',
        tabwater_adjustments: '/tabwater/adjustments',
        reports_owe: '/reports/owe',
        users_index: '/admin/users',
        add_user: '/admin/users/create',
        edit_user_tabwater: '/admin/users/*/edit',
        bulk_tabwater_member: '/tabwater/members/add',
        budgetyear_to_period: '/admin/budgetyear',
        invoice_period: '/admin/invoice_period',
        org_settings_qr: '/admin/settings',
        metertype_index: '/admin/metertype',
        meter_rates_index: '/admin/meter_rates',
        zone_index: '/admin/zone',
        undertaker_subzone: '/admin/undertaker_subzone',
        workflows_index: '/admin/workflows',
        kiosk_map_search: '/keptkayas/kiosks/dashboard',
        keptkayas_prices: '/keptkayas/tbank/prices',
        keptkayas_settings: '/keptkayas/settings',
        keptkayas_purchase_route: '/keptkayas/purchase/select-route',
        keptkayas_sell_form: '/keptkayas/sell/form',
        keptkayas_batches: '/keptkayas/batches/*',
        keptkayas_annual_payments: '/keptkayas/annual-payments',
        welfare_ops: '/admin/welfare/dashboard',
        welfare_config: '/admin/welfare/config',
        welfare_members_add: '/admin/welfare/members/add',
        welfare_collections: '/admin/welfare/collections'
    };

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function elementExistsInDom(selectorList) {
        const selectors = String(selectorList || '').split(',').map(s => s.trim()).filter(Boolean);
        for (const sel of selectors) {
            try {
                if (document.querySelector(sel)) return true;
            } catch (_) {}
        }
        return false;
    }

    function runTourObject(tour) {
        if (!tour || !Array.isArray(tour.steps)) return;

        const activeSteps = tour.steps.filter(s => s && s.selector && (findVisibleElement(s.selector) || s.modal || elementExistsInDom(s.selector)));
        if (activeSteps.length === 0) return;

        injectStyles();
        cleanupDom();

        let idx = 0;
        const spotlight = document.createElement('div');
        spotlight.className = 'eg-tour-spotlight';
        const card = document.createElement('div');
        card.className = 'eg-tour-card';
        document.body.appendChild(spotlight);
        document.body.appendChild(card);

        if (tour.continueAfterSubmit) {
            const frm = document.querySelector(tour.continueAfterSubmit.formSelector);
            frm?.addEventListener('submit', () => {
                sessionStorage.setItem('envsogo_active_tour', tour.continueAfterSubmit.nextTour);
            });
        }

        function positionOverlay() {
            const step = activeSteps[idx];
            if (!step) return;
            const el = findVisibleElement(step.selector);
            if (!el) {
                spotlight.style.display = 'none';
                card.style.top = '20px';
                card.style.left = Math.max(12, Math.round((window.innerWidth - (card.offsetWidth || 330)) / 2)) + 'px';
                return;
            }

            spotlight.style.display = 'block';
            const rect = el.getBoundingClientRect();
            const pad = 6;
            spotlight.style.top = Math.max(4, rect.top - pad) + 'px';
            spotlight.style.left = Math.max(4, rect.left - pad) + 'px';
            spotlight.style.width = (rect.width + pad * 2) + 'px';
            spotlight.style.height = (rect.height + pad * 2) + 'px';

            const cardH = card.offsetHeight || 165;
            const spaceBelow = window.innerHeight - rect.bottom;
            const topPos = spaceBelow > cardH + 20
                ? rect.bottom + 14
                : Math.max(12, rect.top - cardH - 14);
            const leftPos = Math.min(window.innerWidth - card.offsetWidth - 12, Math.max(12, rect.left));
            card.style.top = topPos + 'px';
            card.style.left = leftPos + 'px';
        }

        function renderStep() {
            const step = activeSteps[idx];
            if (!step) {
                endTour();
                return;
            }
            const el = findVisibleElement(step.selector);
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            const isFirst = idx === 0;
            const isLast = idx === activeSteps.length - 1;
            const waitingHint = !el
                ? `<div class="alert alert-warning py-1 px-2 mb-2" style="font-size:11px;">⏳ เปิดหน้าต่าง Pop-up (Modal) หรือทำขั้นตอนก่อนหน้าเพื่อให้ปุ่มนี้แสดงขึ้น กรอบชี้เป้าจะจับอัตโนมัติ</div>`
                : '';

            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge bg-info text-dark" style="font-size:11px;">ขั้นที่ ${idx + 1} / ${activeSteps.length}</span>
                    <button type="button" id="egTourClose" class="btn-close" style="font-size:10px;" aria-label="ปิด"></button>
                </div>
                <h6>${escapeHtml(step.title)}</h6>
                ${waitingHint}
                <p>${escapeHtml(step.text)}</p>
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <button type="button" id="egTourPrev" class="btn btn-sm btn-outline-secondary mb-0" ${isFirst ? 'disabled' : ''}>◀ ย้อนกลับ</button>
                    <button type="button" id="egTourNext" class="btn btn-sm btn-primary mb-0">${isLast ? 'เสร็จสิ้น ✅' : 'ถัดไป ▶'}</button>
                </div>
            `;

            document.getElementById('egTourClose').onclick = endTour;
            document.getElementById('egTourPrev').onclick = () => { if (idx > 0) { idx--; renderStep(); } };
            document.getElementById('egTourNext').onclick = () => {
                if (idx < activeSteps.length - 1) {
                    idx++;
                    renderStep();
                } else {
                    endTour();
                }
            };

            setTimeout(positionOverlay, 120);
            setTimeout(positionOverlay, 380);
        }

        const onReposition = () => positionOverlay();
        const onKeyDown = (e) => { if (e.key === 'Escape') endTour(); };
        const onFocusIn = (e) => {
            if (e.target && e.target.closest && e.target.closest('.eg-tour-card')) {
                e.stopImmediatePropagation();
            }
        };
        const onModalChange = () => {
            setTimeout(renderStep, 180);
        };

        // คอยตรวจจับเวลา Modal เปิดหรือ AJAX ใน Modal โหลดเสร็จ (เช่น #payment_res / .submitbtn)
        let domWatchTimer = null;
        const observer = new MutationObserver(() => {
            clearTimeout(domWatchTimer);
            domWatchTimer = setTimeout(() => {
                const step = activeSteps[idx];
                if (!step) return;
                const el = findVisibleElement(step.selector);
                const waitingBanner = card.querySelector('.alert-warning');
                if ((el && waitingBanner) || (!el && !waitingBanner)) {
                    renderStep();
                } else if (el) {
                    positionOverlay();
                }
            }, 150);
        });
        observer.observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style'] });

        window.addEventListener('scroll', onReposition, true);
        window.addEventListener('resize', onReposition);
        document.addEventListener('keydown', onKeyDown);
        document.addEventListener('focusin', onFocusIn, true);
        document.addEventListener('shown.bs.modal', onModalChange, true);

        function cleanupDom() {
            document.querySelectorAll('.eg-tour-spotlight, .eg-tour-card').forEach(n => n.remove());
        }

        function endTour() {
            sessionStorage.removeItem('envsogo_active_tour');
            observer.disconnect();
            window.removeEventListener('scroll', onReposition, true);
            window.removeEventListener('resize', onReposition);
            document.removeEventListener('keydown', onKeyDown);
            document.removeEventListener('focusin', onFocusIn, true);
            document.removeEventListener('shown.bs.modal', onModalChange, true);
            cleanupDom();
        }

        renderStep();
    }

    window.EnvsogoTour = {
        start: async function (requestedKey) {
            const path = window.location.pathname;
            const key = requestedKey && TOURS[requestedKey]
                ? requestedKey
                : detectTourKeyByPath(path);

            try {
                const res = await fetch(`/tours/lookup?path=${encodeURIComponent(path)}&key=${encodeURIComponent(requestedKey || key || '')}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.found) {
                        if (data.disabled) return;
                        if (data.tour) {
                            const customTour = Object.assign({}, data.tour);
                            if (key && TOURS[key] && TOURS[key].continueAfterSubmit) {
                                customTour.continueAfterSubmit = TOURS[key].continueAfterSubmit;
                            }
                            runTourObject(customTour);
                            return;
                        }
                    }
                }
            } catch (_) {}

            if (key && TOURS[key]) {
                runTourObject(TOURS[key]);
            }
        },
        previewSteps: function (title, steps) {
            runTourObject({ title: title || 'ตัวอย่างการสอน', steps: steps || [] });
        },
        getBuiltInTourByPath: function (path) {
            const key = detectTourKeyByPath(path || window.location.pathname);
            if (!key || !TOURS[key]) return null;
            return { tour_key: key, tour: TOURS[key] };
        },
        getBuiltInTours: function () {
            const out = {};
            Object.keys(TOURS).forEach((k) => {
                out[k] = Object.assign({}, TOURS[k], { defaultRoute: DEFAULT_ROUTES[k] || '' });
            });
            return out;
        }
    };

    const pendingKey = new URLSearchParams(window.location.search).get('tour')
        || sessionStorage.getItem('envsogo_active_tour');
    if (pendingKey) {
        sessionStorage.removeItem('envsogo_active_tour');
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => window.EnvsogoTour.start(pendingKey));
        } else {
            setTimeout(() => window.EnvsogoTour.start(pendingKey), 150);
        }
    }
})();
