<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Smart Recycle Kiosk - NodeMCU ESP8266 & Teachable Machine</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- TensorFlow.js & Teachable Machine Image (โหลดเฉพาะโหมด Master เพื่อประหยัด RAM บน Terminal) -->
    @if(request('role') !== 'terminal')
    <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@latest/dist/tf.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@teachablemachine/image@latest/dist/teachablemachine-image.min.js"></script>
    @endif
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        :root {
            --primary: #0f766e;
            --primary-light: #14b8a6;
            --bg-soft: #f1f5f9;
            --card-bg: #ffffff;
        }
        * { box-sizing: border-box; font-family: 'Kanit', sans-serif; }
        body {
            background: var(--bg-soft);
            color: #1e293b;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            overflow-x: hidden;
        }
        /* Power Saving Dimmer Overlay (ลดความสว่างเหลือ 20% เมื่อไม่ใช้งานเกิน 5 นาที) */
        #power-save-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.80);
            z-index: 9999;
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #fff;
            cursor: pointer;
            user-select: none;
        }
        .status-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 500;
        }
        .chip-online { background: #dcfce7; color: #166534; }
        .chip-offline { background: #fee2e2; color: #991b1b; }
        .chip-warn { background: #fef3c7; color: #92400e; }
        .chip-off { background: #e2e8f0; color: #475569; }
        .chip-led-on { background: #fef08a; color: #854d0e; }

        .kiosk-card {
            background: var(--card-bg);
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.06);
            border: 1px solid #e2e8f0;
            padding: 20px;
        }
        .camera-stage {
            position: relative;
            width: 100%;
            max-width: 480px;
            aspect-ratio: 3 / 4;
            min-height: 480px;
            margin: 0 auto;
            background: #0f172a;
            border-radius: 16px;
            overflow: hidden;
            border: 3px solid #cbd5e1;
        }
        #kiosk-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        #kiosk-test-image {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            padding: 12% 6% 4% 6%;
            box-sizing: border-box;
            object-fit: contain;
            background: #000000;
            display: none;
        }
        /* กรอบ Zone Area Ref สำหรับ Crop รูปเฉพาะพื้นที่หย่อนขวด */
        #zone-area-overlay {
            position: absolute;
            border: 3px dashed #22c55e;
            background: rgba(34, 197, 94, 0.08);
            pointer-events: none;
            box-shadow: 0 0 0 9999px rgba(0, 0, 0, 0.45);
            user-select: none;
            touch-action: none;
        }
        /* เมื่อ Admin ปลดล็อกโหมดแก้ไขตำแหน่ง Zone Area Ref */
        #zone-area-overlay.admin-unlocked {
            pointer-events: auto;
            cursor: move;
            border: 3px solid #f59e0b;
            background: rgba(245, 158, 11, 0.14);
        }
        #zone-area-overlay::after {
            content: "🔒 ZONE AREA REF (พื้นที่ตรวจจับขวด)";
            position: absolute;
            top: -24px;
            left: 0;
            background: #22c55e;
            color: #fff;
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 4px;
            font-weight: 600;
            white-space: nowrap;
        }
        #zone-area-overlay.admin-unlocked::after {
            content: "🔓 ลากเพื่อย้ายกรอบ / ดึงมุมขวาล่างเพื่อปรับขนาด";
            background: #f59e0b;
            color: #000;
        }
        .zone-resize-handle {
            position: absolute;
            right: -8px;
            bottom: -8px;
            width: 22px;
            height: 22px;
            background: #f59e0b;
            border: 3px solid #ffffff;
            border-radius: 50%;
            cursor: nwse-resize;
            display: none;
            box-shadow: 0 2px 6px rgba(0,0,0,0.4);
        }
        #zone-area-overlay.admin-unlocked .zone-resize-handle {
            display: block;
        }
        #bbox-overlay {
            position: absolute;
            border: 2px solid #f59e0b;
            background: rgba(245, 158, 11, 0.15);
            pointer-events: none;
            display: none;
        }
        .numpad-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            max-width: 320px;
            margin: 0 auto;
        }
        .numpad-btn {
            padding: 14px;
            font-size: 1.35rem;
            font-weight: 600;
            border-radius: 14px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            transition: transform 0.1s, background 0.15s;
        }
        .numpad-btn:active {
            transform: scale(0.95);
            background: #e2e8f0;
        }
        .console-box {
            background: #0f172a;
            color: #38bdf8;
            font-family: monospace;
            font-size: 0.78rem;
            height: 150px;
            overflow-y: auto;
            padding: 10px;
            border-radius: 12px;
        }
        .preview-thumb {
            width: 90px;
            height: 90px;
            object-fit: contain;
            background: #0f172a;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>

<!-- โหมดประหยัดพลังงาน (ลดความสว่างหน้าจอ 20% เมื่อไม่มีการใช้งานเกิน 5 นาที) -->
<div id="power-save-overlay" onclick="wakeScreenUp()">
    <i class="bi bi-recycle" style="font-size: 4.5rem; color: #2dd4bf;"></i>
    <h3 class="mt-3 fw-bold">โหมดประหยัดพลังงาน (ความสว่าง 20%)</h3>
    <p class="text-white-50">แตะหน้าจอเพื่อเข้าใช้งานระบบ (ปรับความสว่าง 80%)</p>
</div>

<div class="container-fluid py-3 px-3 px-md-4">
    <!-- Top Header & Hardware Status Bar -->
    <div class="kiosk-card mb-3 py-2 px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="fs-4">♻️</span>
                <div>
                    <h5 class="mb-0 fw-bold text-teal-800">AI Smart Bottle Kiosk <span id="lbl-role-pill" class="badge bg-teal-600 text-bg-primary fs-6 ms-1">MASTER #1</span></h5>
                    <small class="text-muted">Kiosk ID: <strong id="lbl-kiosk-id">KIOSK-001</strong> | Slot: <strong id="lbl-slot-id">1</strong> | Brightness: <strong id="lbl-brightness">80%</strong></small>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span id="ws-badge" class="status-chip chip-offline">
                    <i class="bi bi-wifi-off"></i> WS: ไม่ได้เชื่อมต่อ
                </span>
                <span id="lan-badge" class="status-chip chip-warn">
                    <i class="bi bi-hdd-network"></i> LAN: กำลังตรวจสอบ...
                </span>
                <span id="tm-badge" class="status-chip chip-warn">
                    <i class="bi bi-cpu"></i> AI Models: กำลังตรวจสอบ...
                </span>
                <span id="bat-badge" class="status-chip chip-online" title="อ่านจากแบตเตอรี่ของอุปกรณ์/เบราว์เซอร์ที่เปิดหน้าเว็บ (Web Battery API)">
                    <i class="bi bi-battery-half"></i> แบตอุปกรณ์ (Browser): <span id="lbl-bat">--%</span>
                </span>
                <span id="bin-badge" class="status-chip chip-warn" title="Ultrasonic วัดระดับถังเก็บขวดเต็ม (ขา D3/D0)">
                    <i class="bi bi-trash3"></i> Ultrasonic ถังเก็บขวด: รอเชื่อมต่อ
                </span>
                <span id="chute-badge" class="status-chip chip-warn" title="Ultrasonic วัดระยะวัตถุในช่องหย่อนขวด (ขา D5/D6)">
                    <i class="bi bi-broadcast"></i> Ultrasonic ช่องหย่อน: รอเชื่อมต่อ
                </span>
                <span id="led-badge" class="status-chip chip-off" title="สถานะ Relay หลอดไฟ LED ส่องสว่างช่องถ่ายรูป (ขา D7)">
                    <i class="bi bi-lightbulb"></i> หลอดไฟ LED: ปิดอยู่
                </span>
                <span id="servo-badge" class="status-chip chip-online">
                    <i class="bi bi-gear"></i> Servo (คำสั่ง): 0° (รอตรวจสอบ)
                </span>
                <button id="btn-admin-lock" class="btn btn-sm btn-outline-dark rounded-pill" onclick="toggleAdminMode()">
                    <i class="bi bi-lock-fill"></i> Admin: ล็อกอยู่
                </button>
                <button id="btn-admin-settings" class="btn btn-sm btn-outline-secondary rounded-pill d-none" data-bs-toggle="modal" data-bs-target="#settingsModal">
                    <i class="bi bi-sliders"></i> ตั้งค่าเชื่อมต่อ / ทดสอบ
                </button>
            </div>
        </div>
    </div>

    <!-- Multi-Slot Status Strip (แสดงบนเครื่อง Master เพื่อติดตาม Terminal ช่อง 1-5 แบบ Realtime) -->
    <div id="multi-slot-panel" class="kiosk-card mb-3 py-2 px-3 d-none">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
            <small class="fw-bold text-dark"><i class="bi bi-diagram-3-fill text-primary me-1"></i> สถานะช่องหย่อนขวดทั้งหมด (Master LAN Hub &amp; Terminals 1–5)</small>
            <small class="text-muted">AI Queue: <strong id="lbl-ai-queue">0</strong> งาน | Master IP: <strong id="lbl-master-lan-endpoint">-</strong></small>
        </div>
        <div id="multi-slot-cards" class="row g-2"></div>
    </div>

    <!-- Alert Banner เมื่อถังขวดเต็ม หรือ Servo ค้างไม่อยู่ที่องศาเริ่มต้น -->
    <div id="hardware-lock-alert" class="alert alert-danger d-none shadow-sm rounded-4 mb-3" role="alert">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h5 class="alert-heading fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>ไม่สามารถเข้าใช้งานระบบได้!</h5>
                <div id="hardware-lock-reason">ตรวจพบถังเก็บขวดเต็ม หรือ Servo เปิดช่องหย่อนขวดไม่อยู่ที่องศาเริ่มต้น (0°)</div>
            </div>
            <button class="btn btn-light btn-sm fw-bold" onclick="resetHardwareLock()">รีเซ็ตสถานะเพื่อทดสอบ</button>
        </div>
    </div>

    <div class="row g-3">
        <!-- LEFT COLUMN: Login (Standby) / Active Session Panel -->
        <div class="col-lg-5">
            <!-- 1. หน้า Login (Standby) -->
            <div id="panel-login" class="kiosk-card">
                <div class="text-center mb-3">
                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill mb-2">STANDBY READY</span>
                    <h4 class="fw-bold mb-1">เข้าสู่ระบบสะสมแต้มรีไซเคิล</h4>
                    <p class="text-muted small mb-0">กรอกเบอร์โทรศัพท์สมาชิก 10 หลัก เพื่อเริ่มหย่อนขวด</p>
                </div>

                <div class="mb-3">
                    <input type="tel" id="phone-input" class="form-control form-control-lg text-center fs-3 fw-bold rounded-4"
                           placeholder="08X-XXX-XXXX" maxlength="10" value="0993392334">
                </div>

                <div class="numpad-grid mb-3">
                    <button type="button" class="numpad-btn" onclick="numpadPress('1')">1</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('2')">2</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('3')">3</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('4')">4</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('5')">5</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('6')">6</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('7')">7</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('8')">8</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('9')">9</button>
                    <button type="button" class="numpad-btn text-danger" onclick="numpadClear()">C</button>
                    <button type="button" class="numpad-btn" onclick="numpadPress('0')">0</button>
                    <button type="button" class="numpad-btn text-warning" onclick="numpadBack()"><i class="bi bi-backspace"></i></button>
                </div>

                <button type="button" id="btn-login" class="btn btn-success btn-lg w-100 rounded-4 fw-bold py-3 shadow-sm" onclick="handleMemberLogin()">
                    <i class="bi bi-box-arrow-in-right me-1"></i> ตรวจสอบสมาชิก & เริ่มใช้งาน
                </button>
            </div>

            <!-- 2. หน้าข้อมูลสมาชิกและตารางรายการขวดที่หย่อน (แสดงหลัง Login) -->
            <div id="panel-session" class="kiosk-card d-none">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                    <div>
                        <span class="text-muted small">สมาชิกผู้ใช้งาน:</span>
                        <h5 class="fw-bold mb-0 text-primary" id="member-name">-</h5>
                        <small class="text-muted" id="member-phone">-</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-warning text-dark fs-6 rounded-pill px-3 py-2">
                            ⭐ แต้มเดิม: <span id="member-old-points">0</span>
                        </span>
                    </div>
                </div>

                <!-- สถานะขั้นตอนปัจจุบัน -->
                <div id="step-indicator" class="alert alert-info rounded-4 py-2 px-3 mb-3 d-flex align-items-center justify-content-between">
                    <div>
                        <strong id="step-title">กำลังสั่ง NodeMCU เปิดฝาบน...</strong>
                        <div class="small" id="step-desc">รอสัญญาณ READY จาก NodeMCU ESP8266</div>
                    </div>
                    <div class="spinner-border spinner-border-sm text-primary" id="step-spinner"></div>
                </div>

                <!-- สรุปยอดสะสมในรอบนี้ -->
                <div class="d-flex justify-content-end mb-2">
                    <span id="kiosk-reward-mode-badge" class="badge bg-info-subtle text-dark border">นโยบายตู้: เงิน + แต้ม</span>
                </div>
                <div class="row g-2 mb-3 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="small text-muted">จำนวนขวด</div>
                            <div class="fs-4 fw-bold text-dark" id="sum-count">0</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="small text-muted">จำนวนเงิน (บาท)</div>
                            <div class="fs-4 fw-bold text-success" id="sum-price">0.00</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-light border">
                            <div class="small text-muted">คะแนนที่ได้</div>
                            <div class="fs-4 fw-bold text-warning" id="sum-points">0</div>
                        </div>
                    </div>
                </div>

                <!-- ตารางรายการคำนวณราคาและคะแนนให้ User เห็นที่หน้าจอ -->
                <div class="table-responsive mb-3" style="max-height: 220px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>#</th>
                                <th>รายการ / ขนาด</th>
                                <th>ฝาขวด</th>
                                <th class="text-center">จำนวน</th>
                                <th class="text-end">ราคา</th>
                                <th class="text-end">แต้ม</th>
                            </tr>
                        </thead>
                        <tbody id="session-items-tbody">
                            <tr id="empty-row">
                                <td colspan="6" class="text-center text-muted py-3">ยังไม่มีรายการหย่อนขวด</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-grid gap-2">
                    <button type="button" id="btn-save-finish" class="btn btn-primary btn-lg rounded-4 fw-bold py-3" onclick="finishAndUploadSession()">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> ไม่หย่อนขวดแล้ว - กดบันทึกข้อมูล
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" onclick="cancelSession()">
                        ยกเลิก / กลับหน้าแรก
                    </button>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Camera + Zone Area Ref + Image Processing + Hardware Simulator -->
        <div class="col-lg-7">
            <div class="kiosk-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-camera-video me-1 text-primary"></i> กล้องหน้า Smartphone & AI Image Processing</h6>
                    <div class="d-flex flex-wrap gap-1">
                        <button class="btn btn-sm btn-outline-primary" onclick="switchToLiveCamera()">
                            <i class="bi bi-camera"></i> เปิดกล้องสด
                        </button>
                        <!-- ปุ่มอัปโหลดรูปภาพเพื่อใช้ในช่วงทดสอบ -->
                        <input type="file" id="test-image-upload" accept="image/*" class="d-none" onchange="handleTestImageUpload(event)">
                        <button class="btn btn-sm btn-info text-white fw-semibold" onclick="document.getElementById('test-image-upload').click()">
                            <i class="bi bi-upload"></i> อัปโหลดรูปขวดทดสอบ
                        </button>
                        <button class="btn btn-sm btn-warning fw-semibold" onclick="simulateUltrasonicObjectDetected()">
                            <i class="bi bi-magic"></i> จำลอง Ultrasonic < 13cm (วิเคราะห์ภาพ)
                        </button>
                    </div>
                </div>

                <!-- แถบเครื่องมือ Admin สำหรับลากปรับตำแหน่งกรอบ Zone Area Ref (แสดงเฉพาะเมื่อปลดล็อก Admin PIN) -->
                <div id="admin-zone-toolbar" class="alert alert-warning py-2 px-3 rounded-3 mb-2 d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="small">
                            <i class="bi bi-arrows-move me-1"></i>
                            <strong>โหมด Admin ปรับกรอบ Zone Area Ref:</strong> ใช้เมาส์หรือนิ้วลากกรอบสีส้มเพื่อย้ายตำแหน่ง หรือดึงจุดกลมมุมขวาล่างเพื่อปรับขนาด
                            (<span id="lbl-zone-coords">X:20%, Y:12%, W:60%, H:76%</span>)
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-xs btn-sm btn-outline-dark" onclick="resetZoneAreaDefault()">ค่าเริ่มต้น</button>
                            <button type="button" class="btn btn-xs btn-sm btn-success fw-bold" onclick="lockAndSaveZoneArea()">
                                <i class="bi bi-check2-circle"></i> บันทึก & ล็อกกรอบ
                            </button>
                        </div>
                    </div>
                </div>

                <!-- กล้องพร้อมเส้นกรอบ Zone Area Ref และรูปที่อัปโหลดทดสอบ -->
                <div class="camera-stage mb-3" id="camera-stage">
                    <video id="kiosk-video" autoplay playsinline muted></video>
                    <img id="kiosk-test-image" alt="Uploaded Test Bottle" />
                    <div id="zone-area-overlay" style="left: 20%; top: 12%; width: 60%; height: 76%;">
                        <div class="zone-resize-handle" id="zone-resize-handle" title="ลากเพื่อปรับขนาดกรอบ"></div>
                    </div>
                    <div id="bbox-overlay"></div>
                </div>

                <!-- ผลลัพธ์การ Crop & AI Pipeline 3 ขั้นตอน -->
                <div class="row g-2 align-items-center bg-light p-2 rounded-4 border mb-3">
                    <div class="col-auto text-center">
                        <div class="small text-muted mb-1">1. ภาพ Crop ในกรอบ</div>
                        <canvas id="canvas-zone-crop" width="224" height="224" class="preview-thumb"></canvas>
                    </div>
                    <div class="col-auto text-center">
                        <div class="small text-muted mb-1">2. ภาพหัวขวด (ตรวจฝา)</div>
                        <canvas id="canvas-head-crop" width="224" height="224" class="preview-thumb"></canvas>
                    </div>
                    <div class="col">
                        <div class="small">
                            <div><strong>Model 1 (วัตถุ):</strong> <span id="res-model-main" class="text-primary">-</span></div>
                            <div><strong>ขนาดวัดเทียบกรอบ (กว้าง×ยาว):</strong> <span id="res-dimension">-</span></div>
                            <div><strong>Model 3 (ตรวจฝาขวด):</strong> <span id="res-model-cap" class="text-success">-</span></div>
                            <div><strong>ประเภท / ราคา / แต้ม:</strong> <span id="res-pricing" class="fw-bold">-</span></div>
                        </div>
                    </div>
                </div>

                <!-- WebSocket & Sensor Live Console Log -->
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <small class="fw-bold text-secondary"><i class="bi bi-terminal"></i> WebSocket & Flow Log (NodeMCU ESP8266 <-> Smartphone)</small>
                    <button class="btn btn-link btn-sm p-0 text-decoration-none" onclick="$('#ws-console').empty()">ล้าง Log</button>
                </div>
                <div id="ws-console" class="console-box"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal ตั้งค่าการเชื่อมต่อ WebSocket, Zone Area Ref และจำลองการทดสอบกับ NodeMCU -->
<div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-1"></i> ตั้งค่าการเชื่อมต่อ NodeMCU ESP8266 & ทดสอบระบบ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">โหมดเชื่อมต่อ WebSocket (ไม่ต้อง Fix IP)</label>
                        <select id="cfg-ws-mode" class="form-select" onchange="onWsModeChange(this.value)">
                            <option value="lan">1. โหมด 4G Router LAN Static IP (ws://192.168.1.50:81) - แนะนำ</option>
                            <option value="ap">2. โหมด NodeMCU SoftAP (ws://192.168.4.1:81)</option>
                            <option value="mdns">3. โหมด mDNS / Hostname (ws://kiosk.local:81)</option>
                            <option value="custom">4. กำหนด IP / URL เอง</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">WebSocket URL ของ NodeMCU ESP8266</label>
                        <div class="input-group">
                            <input type="text" id="cfg-ws-url" class="form-control" value="ws://192.168.1.50:81">
                            <button class="btn btn-primary" type="button" onclick="connectNodeMcuWebSocket()">เชื่อมต่อใหม่</button>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">รหัสตู้ Kiosk ID</label>
                        <input type="text" id="cfg-kiosk-id" list="kiosk-list-options" class="form-control" value="KIOSK-001">
                        <datalist id="kiosk-list-options"></datalist>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">บทบาทเครื่อง (Device Role)</label>
                        <select id="cfg-device-role" class="form-select" onchange="onDeviceRoleOrSlotChange()">
                            <option value="master">Master (ช่อง 1 + ประมวลผล AI ให้ทุกช่อง)</option>
                            <option value="terminal">Terminal (ช่อง 2–5: ส่งภาพให้ Master)</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">หมายเลขช่อง (Slot ID)</label>
                        <select id="cfg-slot-id" class="form-select" onchange="onDeviceRoleOrSlotChange()">
                            <option value="1">Slot #1 (Main)</option>
                            <option value="2">Slot #2 (Terminal)</option>
                            <option value="3">Slot #3 (Terminal)</option>
                            <option value="4">Slot #4 (Terminal)</option>
                            <option value="5">Slot #5 (Terminal)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Master LAN IP (สำหรับ Terminal ส่งรูป &amp; WebSocket)</label>
                        <input type="text" id="cfg-master-ip" class="form-control" value="192.168.1.100" placeholder="เช่น 192.168.1.100">
                        <small class="text-muted">IP เครื่องนี้: <span id="lbl-self-ip">-</span></small>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Master LAN Port</label>
                        <input type="number" id="cfg-master-port" class="form-control" value="8765" min="1024" max="65535">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">ตั้งค่ากรอบ Zone Area Ref (% เทียบกับจอภาพ: ซ้าย, บน, กว้าง, สูง)</label>
                        <div class="row g-2">
                            <div class="col-3"><input type="number" id="cfg-zone-x" class="form-control" value="20" min="0" max="80" onchange="updateZoneOverlay()"></div>
                            <div class="col-3"><input type="number" id="cfg-zone-y" class="form-control" value="12" min="0" max="80" onchange="updateZoneOverlay()"></div>
                            <div class="col-3"><input type="number" id="cfg-zone-w" class="form-control" value="60" min="10" max="100" onchange="updateZoneOverlay()"></div>
                            <div class="col-3"><input type="number" id="cfg-zone-h" class="form-control" value="76" min="10" max="100" onchange="updateZoneOverlay()"></div>
                        </div>
                    </div>

                    <div class="col-12"><hr class="my-1"></div>

                    <!-- ปุ่มทดสอบส่งคำสั่ง WebSocket ไปยัง NodeMCU โดยตรง และจำลองข้อความจาก NodeMCU -->
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary">📤 ทดสอบส่งคำสั่งจาก Smartphone -> NodeMCU</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-outline-primary" onclick="sendWsCommand({cmd:'START_SESSION'})">START_SESSION (เปิดฝาบน 60° + LED)</button>
                            <button class="btn btn-sm btn-outline-warning" onclick="sendWsCommand({cmd:'LED_ON'})">LED_ON (ทดสอบเปิดไฟ LED)</button>
                            <button class="btn btn-sm btn-outline-dark" onclick="sendWsCommand({cmd:'LED_OFF'})">LED_OFF (ทดสอบปิดไฟ LED)</button>
                            <button class="btn btn-sm btn-outline-success" onclick="sendWsCommand({cmd:'PROCESS_DONE'})">PROCESS_DONE (เปิดฝาล่าง 70° ทิ้งขวด)</button>
                            <button class="btn btn-sm btn-outline-warning" onclick="sendWsCommand({cmd:'CHARGE_ON'})">CHARGE_ON (ชาร์จแบต < 20%)</button>
                            <button class="btn btn-sm btn-outline-secondary" onclick="sendWsCommand({cmd:'CHARGE_OFF'})">CHARGE_OFF (ตัดชาร์จ >= 90%)</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="sendWsCommand({cmd:'END_SESSION'})">END_SESSION (จบงาน/วัดระดับถัง/ประหยัดไฟ)</button>
                            <button class="btn btn-sm btn-outline-info" onclick="sendWsCommand({cmd:'CHECK_BIN_LEVEL'})">CHECK_BIN_LEVEL (วัดระดับถัง Ultrasonic)</button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-success">📥 จำลองสัญญาณจาก NodeMCU -> Smartphone</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-success" onclick="handleNodeMcuMessage({event:'NODEMCU_READY', top_servo:60, bottom_servo:0, bin_full:false, bin_distance_cm:62, bin_fill_percent:15, bin_sensor_ok:true, chute_sensor_ok:true, chute_jammed:false, chute_distance_cm:28.5, ultrasonic_active:true, led_on:true, servo_limit_enabled:false, top_limit_triggered:true, bottom_limit_triggered:true})">จำลอง: NodeMCU พร้อมทำงาน</button>
                            <button class="btn btn-sm btn-warning" onclick="simulateUltrasonicObjectDetected()">จำลอง: Ultrasonic < 13cm (พบวัตถุ)</button>
                            <button class="btn btn-sm btn-danger" onclick="handleNodeMcuMessage({event:'CHUTE_JAMMED', distance_cm:8.2, chute_distance_cm:8.2, chute_sensor_ok:true, chute_sensor_simulated:false, chute_jammed:true, bin_full:false, bin_sensor_ok:true, servo_home:false, top_servo:0, bottom_servo:70, led_on:true})">จำลอง: ขวดติดค้างช่องหย่อน (CHUTE_JAMMED)</button>
                            <button class="btn btn-sm btn-danger" onclick="handleNodeMcuMessage({event:'BIN_FULL_MID_SESSION', bin_full:true, bin_distance_cm:12.0, bin_fill_percent:100, bin_sensor_ok:true, bin_sensor_simulated:false, chute_sensor_ok:true, chute_jammed:false, servo_home:true, top_servo:0, bottom_servo:0, led_on:true})">จำลอง: ถังเต็มระหว่างหย่อน (BIN_FULL_MID_SESSION)</button>
                            <button class="btn btn-sm btn-danger" onclick="handleNodeMcuMessage({event:'SLEEP_ACK', bin_full:true, bin_distance_cm:11.5, bin_fill_percent:100, bin_sensor_ok:true, chute_sensor_ok:true, chute_distance_cm:28.5, ultrasonic_active:false, led_on:false, servo_home:true})">จำลอง: ถังเก็บขวดเต็ม (Ultrasonic)</button>
                            <button class="btn btn-sm btn-danger" onclick="handleNodeMcuMessage({event:'SENSOR_STATUS', bin_full:false, bin_sensor_ok:false, chute_sensor_ok:false, chute_distance_cm:-1, led_on:false, servo_home:false, servo_limit_enabled:false, top_servo:45, bottom_servo:0})">จำลอง: เซ็นเซอร์ขัดข้อง/Servo ค้าง</button>
                            <button class="btn btn-sm btn-outline-danger" onclick="handleNodeMcuMessage({event:'SENSOR_STATUS', bin_full:false, bin_sensor_ok:true, chute_sensor_ok:true, chute_distance_cm:28.5, led_on:false, servo_home:false, servo_limit_enabled:true, top_limit_triggered:false, bottom_limit_triggered:true, top_servo:0, bottom_servo:0})">จำลอง: Limit Switch ฝาบนไม่แตะ 0°</button>
                            <button class="btn btn-sm btn-dark" onclick="forceLoadTeachableMachineModels(true)">บังคับอัปเดต AI Models ลง LocalStorage</button>
                            <button class="btn btn-sm btn-outline-dark" data-bs-dismiss="modal" onclick="enterScreenPowerSaveMode()">🌙 ทดสอบลดความสว่างหน้าจอ 20% (5 นาที)</button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" id="btn-android-setup" class="btn btn-outline-dark me-auto d-none" onclick="window.AndroidKiosk && window.AndroidKiosk.openSetupScreen()">
                    <i class="bi bi-phone"></i> ตั้งค่า Android APK (Role/URL)
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิดหน้าต่าง</button>
                <button type="button" class="btn btn-primary" onclick="saveKioskLocalSettings()" data-bs-dismiss="modal">บันทึกการตั้งค่า</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
/**
 * ============================================================================
 * ระบบ Kiosk Web App ตาม Flow ใน NodeMcu ES.pdf ครบทุกขั้นตอน
 * ============================================================================
 */
const KIOSK_API = {
    initConfig: "{{ url('/api/kiosk/init-config') }}",
    checkMember: "{{ url('/api/kiosk/check-member') }}",
    acknowledgeWarnings: "{{ url('/api/kiosk/acknowledge-warnings') }}",
    syncStatus: "{{ url('/api/kiosk/sync-status') }}",
    saveTransaction: "{{ url('/api/kiosk/save-transaction') }}"
};

const TM_MODELS_CONFIG = {
    main: {
        key: 'tm_model_n_4Cu6X1N',
        url: 'https://teachablemachine.withgoogle.com/models/n_4Cu6X1N/'
    },
    secondary: {
        key: 'tm_model_87UPguPsX',
        url: 'https://teachablemachine.withgoogle.com/models/87UPguPsX/'
    },
    cap: {
        key: 'tm_model_-P-FF13LN',
        url: 'https://teachablemachine.withgoogle.com/models/-P-FF13LN/'
    }
};

// ตัวแปรสถานะหลักของระบบ
let tmModels = { main: null, secondary: null, cap: null };
let ws = null;
let wsReconnectTimer = null;
let currentMember = null;
let sessionItems = []; // รายการขวดและ unknown ที่หย่อนในรอบปัจจุบัน
let isProcessingObject = false;
let pendingDropGroupKey = null; // ติดตามรายการล่าสุดระหว่างรอคำสั่ง PROCESS_DONE ยืนยันว่าตกลงถังสำเร็จ
let midSessionAbortInProgress = false;
let idleTimer = null;
let idleLimitMs = 5 * 60 * 1000; // ค่าเริ่มต้น 5 นาที (ปรับออนไลน์ได้ต่อตู้)
let isAdminUnlocked = false;
let hasUploadedTestImage = false;
const ADMIN_DEFAULT_PIN = '123456';
let lastAppliedConfigVersion = parseInt(localStorage.getItem('kiosk_config_version') || '0', 10);
let currentNodeMcuThresholds = JSON.parse(localStorage.getItem('kiosk_nodemcu_thresholds') || '{"detect_cm":13,"bin_empty_cm":70,"bin_full_cm":15}');
let hasLiveSensorReading = false;
let pendingLiveSensorResolver = null;

// Multi-Slot Master / Terminal State (รองรับ 1 Master + Terminal ช่อง 2–5)
let currentDeviceRole = 'master'; // 'master' | 'terminal'
let currentSlotId = 1;            // 1..5
let masterLanIp = '192.168.1.100';
let masterLanPort = 8765;
let terminalLanWs = null;
let terminalLanReconnectTimer = null;
let terminalHeartbeatTimer = null;
let aiClassificationQueue = [];
let aiQueueRunning = false;
const slotStatusMap = {}; // { 1: {...}, 2: {...}, ... }

// ============================================================================
// 1. INITIALIZATION & LOCALSTORAGE (Models, Sensor State, Tbox Price Items)
// ============================================================================
$(document).ready(async function () {
    // รองรับการส่ง ?kiosk_id=...&role=terminal&slot=2&master_ip=192.168.1.100&master_port=8765 ผ่าน URL
    const urlParams = new URLSearchParams(window.location.search);
    const paramKiosk = urlParams.get('kiosk_id') || urlParams.get('kiosk');
    if (paramKiosk && paramKiosk.trim() !== '') {
        localStorage.setItem('kiosk_id', paramKiosk.trim());
    }
    const paramRole = (urlParams.get('role') || '').toLowerCase();
    if (paramRole === 'master' || paramRole === 'terminal') {
        localStorage.setItem('kiosk_device_role', paramRole);
    }
    const paramSlot = parseInt(urlParams.get('slot') || '', 10);
    if (!isNaN(paramSlot) && paramSlot >= 1 && paramSlot <= 10) {
        localStorage.setItem('kiosk_slot_id', String(paramSlot));
    }
    const paramMasterIp = urlParams.get('master_ip');
    if (paramMasterIp && paramMasterIp.trim() !== '') {
        localStorage.setItem('kiosk_master_lan_ip', paramMasterIp.trim());
    }
    const paramMasterPort = parseInt(urlParams.get('master_port') || '', 10);
    if (!isNaN(paramMasterPort) && paramMasterPort >= 1024 && paramMasterPort <= 65535) {
        localStorage.setItem('kiosk_master_lan_port', String(paramMasterPort));
    }

    loadKioskLocalSettings();
    initInteractiveZoneAreaDragResize();
    await syncServerConfigAndPrices();
    initInactivityPowerSaving();
    hasLiveSensorReading = false;
    checkHardwareStatusFromLocalStorage();
    await initAndCheckTeachableMachineModels();
    initMultiSlotNetworking();
    await initBatteryMonitor();
    connectNodeMcuWebSocket();

    // ตรวจสอบและซิงก์สถานะ + Remote Config อัตโนมัติทุก 60 วินาทีขณะสแตนด์บาย
    setInterval(() => {
        if (!currentMember && !isProcessingObject) {
            syncFullKioskTelemetryToServer();
        }
    }, 60000);
});

function logConsole(msg, type = 'info') {
    const time = new Date().toLocaleTimeString('th-TH');
    let color = '#38bdf8';
    if (type === 'tx') color = '#a78bfa';
    if (type === 'rx') color = '#4ade80';
    if (type === 'warn') color = '#facc15';
    if (type === 'error') color = '#f87171';
    const box = $('#ws-console');
    box.prepend(`<div style="color:${color}">[${time}] ${msg}</div>`);
}

// เสียงพูดแจ้งเตือนผู้ใช้ (Text-to-Speech ภาษาไทย)
function speakThai(text) {
    logConsole(`🔊 เสียงแจ้งผู้ใช้: "${text}"`, 'info');
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'th-TH';
        utter.rate = 1.0;
        window.speechSynthesis.speak(utter);
    }
}

// โหลดการตั้งค่าจาก localStorage
function getDefaultSlotWsUrl(slotId, mode) {
    const s = Math.max(1, parseInt(slotId || 1, 10));
    if (mode === 'ap') return 'ws://192.168.4.1:81';
    if (mode === 'mdns') return s === 1 ? 'ws://kiosk.local:81' : `ws://kiosk-slot${s}.local:81`;
    return `ws://192.168.1.${49 + s}:81`; // Slot 1 -> .50, Slot 2 -> .51, ..., Slot 5 -> .54
}

function updateDeviceRoleHeaderUI() {
    const isMaster = currentDeviceRole === 'master';
    $('#lbl-slot-id').text(currentSlotId);
    $('#lbl-role-pill')
        .text(isMaster ? `MASTER #${currentSlotId}` : `TERMINAL #${currentSlotId}`)
        .attr('class', isMaster ? 'badge text-bg-primary fs-6 ms-1' : 'badge text-bg-info fs-6 ms-1');
    if (isMaster) {
        $('#multi-slot-panel').removeClass('d-none');
    } else {
        $('#multi-slot-panel').addClass('d-none');
    }
}

function loadKioskLocalSettings() {
    currentSlotId = Math.max(1, parseInt(localStorage.getItem('kiosk_slot_id') || '1', 10));
    currentDeviceRole = localStorage.getItem('kiosk_device_role') || (currentSlotId > 1 ? 'terminal' : 'master');
    masterLanIp = localStorage.getItem('kiosk_master_lan_ip') || '192.168.1.100';
    masterLanPort = parseInt(localStorage.getItem('kiosk_master_lan_port') || '8765', 10) || 8765;

    const savedWsMode = localStorage.getItem('kiosk_ws_mode') || 'lan';
    const savedWsUrl = localStorage.getItem('kiosk_ws_url') || getDefaultSlotWsUrl(currentSlotId, savedWsMode);
    const savedKioskId = localStorage.getItem('kiosk_id') || 'KIOSK-001';
    const savedIdleMins = parseInt(localStorage.getItem('kiosk_idle_timeout_minutes') || '5', 10);
    if (savedIdleMins > 0) idleLimitMs = savedIdleMins * 60 * 1000;

    $('#cfg-device-role').val(currentDeviceRole);
    $('#cfg-slot-id').val(String(currentSlotId));
    $('#cfg-master-ip').val(masterLanIp);
    $('#cfg-master-port').val(masterLanPort);
    $('#cfg-ws-url').val(savedWsUrl);
    $('#cfg-ws-mode').val(savedWsMode);
    $('#cfg-kiosk-id').val(savedKioskId);
    $('#lbl-kiosk-id').text(savedKioskId);
    updateDeviceRoleHeaderUI();

    if (window.AndroidKiosk) {
        $('#btn-android-setup').removeClass('d-none');
        if (typeof window.AndroidKiosk.getLocalIpAddress === 'function') {
            try {
                const selfIp = window.AndroidKiosk.getLocalIpAddress();
                if (selfIp) $('#lbl-self-ip').text(selfIp);
            } catch (e) {}
        }
    }

    // โหลดตำแหน่งกรอบ Zone Area Ref ที่ Admin เคยบันทึกไว้ใน localStorage
    const savedZone = JSON.parse(localStorage.getItem('kiosk_zone_ref') || '{"x":20,"y":12,"w":60,"h":76}');
    $('#cfg-zone-x').val(savedZone.x);
    $('#cfg-zone-y').val(savedZone.y);
    $('#cfg-zone-w').val(savedZone.w);
    $('#cfg-zone-h').val(savedZone.h);
    applyZoneRectToOverlay(savedZone.x, savedZone.y, savedZone.w, savedZone.h);

    // ค่าเริ่มต้นของสถานะเซนเซอร์จาก ESP8266 ใน localStorage
    if (localStorage.getItem('kiosk_bin_full') === null) {
        localStorage.setItem('kiosk_bin_full', 'false');
    }
    if (localStorage.getItem('kiosk_servo_home') === null) {
        localStorage.setItem('kiosk_servo_home', 'true');
    }
}

async function saveKioskLocalSettings() {
    const oldKioskId = localStorage.getItem('kiosk_id') || '';
    const oldRole = currentDeviceRole;
    const wsUrl = $('#cfg-ws-url').val().trim();
    const wsMode = $('#cfg-ws-mode').val();
    const kioskId = $('#cfg-kiosk-id').val().trim() || 'KIOSK-001';

    currentDeviceRole = $('#cfg-device-role').val() || 'master';
    currentSlotId = Math.max(1, parseInt($('#cfg-slot-id').val() || '1', 10));
    masterLanIp = $('#cfg-master-ip').val().trim() || '192.168.1.100';
    masterLanPort = parseInt($('#cfg-master-port').val() || '8765', 10) || 8765;

    localStorage.setItem('kiosk_device_role', currentDeviceRole);
    localStorage.setItem('kiosk_slot_id', String(currentSlotId));
    localStorage.setItem('kiosk_master_lan_ip', masterLanIp);
    localStorage.setItem('kiosk_master_lan_port', String(masterLanPort));
    localStorage.setItem('kiosk_ws_url', wsUrl);
    localStorage.setItem('kiosk_ws_mode', wsMode);
    localStorage.setItem('kiosk_id', kioskId);
    $('#lbl-kiosk-id').text(kioskId);
    updateDeviceRoleHeaderUI();

    updateZoneOverlay();
    if (oldKioskId !== kioskId) {
        localStorage.removeItem(`kiosk_config_version_${kioskId}`);
        await syncServerConfigAndPrices();
    }
    if (oldRole !== currentDeviceRole) {
        await initAndCheckTeachableMachineModels(false);
    }
    initMultiSlotNetworking();
    connectNodeMcuWebSocket();
}

function onDeviceRoleOrSlotChange() {
    const role = $('#cfg-device-role').val();
    const slot = parseInt($('#cfg-slot-id').val() || '1', 10);
    const mode = $('#cfg-ws-mode').val();
    if (role === 'master' && slot !== 1) {
        $('#cfg-slot-id').val('1');
    }
    if (mode !== 'custom') {
        $('#cfg-ws-url').val(getDefaultSlotWsUrl(parseInt($('#cfg-slot-id').val() || '1', 10), mode));
    }
}

function onWsModeChange(mode) {
    const slot = parseInt($('#cfg-slot-id').val() || String(currentSlotId), 10);
    if (mode === 'lan' || mode === 'ap' || mode === 'mdns') {
        $('#cfg-ws-url').val(getDefaultSlotWsUrl(slot, mode));
    }
}

function updateZoneOverlay() {
    const x = Math.max(0, Math.min(90, parseFloat($('#cfg-zone-x').val()) || 20));
    const y = Math.max(0, Math.min(90, parseFloat($('#cfg-zone-y').val()) || 12));
    const w = Math.max(10, Math.min(100 - x, parseFloat($('#cfg-zone-w').val()) || 60));
    const h = Math.max(10, Math.min(100 - y, parseFloat($('#cfg-zone-h').val()) || 76));
    applyZoneRectToOverlay(x, y, w, h);
    localStorage.setItem('kiosk_zone_ref', JSON.stringify({ x, y, w, h }));
}

function applyZoneRectToOverlay(x, y, w, h) {
    $('#zone-area-overlay').css({
        left: x + '%',
        top: y + '%',
        width: w + '%',
        height: h + '%'
    });
    $('#cfg-zone-x').val(Math.round(x));
    $('#cfg-zone-y').val(Math.round(y));
    $('#cfg-zone-w').val(Math.round(w));
    $('#cfg-zone-h').val(Math.round(h));
    $('#lbl-zone-coords').text(`X:${Math.round(x)}%, Y:${Math.round(y)}%, W:${Math.round(w)}%, H:${Math.round(h)}%`);
}

// ============================================================================
// 1.1 ระบบ Admin PIN Lock & ลากปรับตำแหน่ง/ขนาดกรอบ Zone Area Ref บนหน้าจอ
//     (ป้องกัน User ทั่วไปเลื่อนกรอบ)
// ============================================================================
async function toggleAdminMode() {
    if (isAdminUnlocked) {
        lockAndSaveZoneArea();
        return;
    }

    const savedPin = localStorage.getItem('kiosk_admin_pin') || ADMIN_DEFAULT_PIN;
    const { value: pin } = await Swal.fire({
        title: '🔒 เข้าสู่โหมดตั้งค่า Admin',
        input: 'password',
        inputLabel: 'กรุณากรอกรหัส Admin PIN เพื่อปรับตำแหน่ง Zone Area Ref (ค่าเริ่มต้น: 123456)',
        inputPlaceholder: 'กรอกรหัส PIN 6 หลัก',
        inputAttributes: { maxlength: 10, autocapitalize: 'off', autocorrect: 'off' },
        showCancelButton: true,
        confirmButtonText: 'ปลดล็อก',
        cancelButtonText: 'ยกเลิก'
    });

    if (!pin) return;
    if (pin !== savedPin) {
        Swal.fire('รหัสไม่ถูกต้อง', 'เฉพาะผู้ดูแลระบบ (Admin) เท่านั้นที่สามารถปรับย้ายกรอบ Zone Area Ref ได้', 'error');
        return;
    }

    setAdminUnlockState(true);
}

function setAdminUnlockState(unlocked) {
    isAdminUnlocked = unlocked;
    if (unlocked) {
        $('#zone-area-overlay').addClass('admin-unlocked');
        $('#admin-zone-toolbar').removeClass('d-none');
        $('#btn-admin-settings').removeClass('d-none');
        $('#btn-admin-lock')
            .removeClass('btn-outline-dark')
            .addClass('btn-warning fw-bold')
            .html('<i class="bi bi-unlock-fill"></i> Admin: ปลดล็อกแล้ว (ลากกรอบได้)');
        logConsole('🔓 ปลดล็อกโหมด Admin: สามารถลากย้ายและปรับขนาดกรอบ Zone Area Ref บนหน้ากล้องได้', 'warn');
    } else {
        $('#zone-area-overlay').removeClass('admin-unlocked');
        $('#admin-zone-toolbar').addClass('d-none');
        $('#btn-admin-settings').addClass('d-none');
        $('#btn-admin-lock')
            .removeClass('btn-warning fw-bold')
            .addClass('btn-outline-dark')
            .html('<i class="bi bi-lock-fill"></i> Admin: ล็อกอยู่');
    }
}

function lockAndSaveZoneArea() {
    updateZoneOverlay();
    setAdminUnlockState(false);
    logConsole('🔒 บันทึกตำแหน่งกรอบ Zone Area Ref และล็อกหน้าจอป้องกัน User ทั่วไปแก้ไขเรียบร้อย', 'info');
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'บันทึกและล็อกตำแหน่ง Zone Area Ref แล้ว',
        showConfirmButton: false,
        timer: 1800
    });
}

function resetZoneAreaDefault() {
    applyZoneRectToOverlay(20, 12, 60, 76);
    localStorage.setItem('kiosk_zone_ref', JSON.stringify({ x: 20, y: 12, w: 60, h: 76 }));
}

function initInteractiveZoneAreaDragResize() {
    const stage = document.getElementById('camera-stage');
    const overlay = document.getElementById('zone-area-overlay');
    const handle = document.getElementById('zone-resize-handle');
    if (!stage || !overlay || !handle) return;

    let actionMode = null; // 'move' หรือ 'resize'
    let startClientX = 0, startClientY = 0;
    let startZone = { x: 20, y: 12, w: 60, h: 76 };

    const getPointerPos = (e) => {
        if (e.touches && e.touches.length > 0) {
            return { x: e.touches[0].clientX, y: e.touches[0].clientY };
        }
        return { x: e.clientX, y: e.clientY };
    };

    const onStart = (e) => {
        if (!isAdminUnlocked) return; // ป้องกัน User ทั่วไปเลื่อนกรอบ 100%
        e.preventDefault();
        e.stopPropagation();

        const pos = getPointerPos(e);
        startClientX = pos.x;
        startClientY = pos.y;
        startZone = JSON.parse(localStorage.getItem('kiosk_zone_ref') || '{"x":20,"y":12,"w":60,"h":76}');
        actionMode = (e.target === handle) ? 'resize' : 'move';
    };

    const onMove = (e) => {
        if (!isAdminUnlocked || !actionMode) return;
        e.preventDefault();

        const pos = getPointerPos(e);
        const rect = stage.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) return;

        const dxPct = ((pos.x - startClientX) / rect.width) * 100;
        const dyPct = ((pos.y - startClientY) / rect.height) * 100;

        let nx = startZone.x;
        let ny = startZone.y;
        let nw = startZone.w;
        let nh = startZone.h;

        if (actionMode === 'move') {
            nx = Math.max(0, Math.min(100 - nw, startZone.x + dxPct));
            ny = Math.max(0, Math.min(100 - nh, startZone.y + dyPct));
        } else if (actionMode === 'resize') {
            nw = Math.max(15, Math.min(100 - nx, startZone.w + dxPct));
            nh = Math.max(15, Math.min(100 - ny, startZone.h + dyPct));
        }

        applyZoneRectToOverlay(nx, ny, nw, nh);
    };

    const onEnd = () => {
        if (!isAdminUnlocked || !actionMode) return;
        actionMode = null;
        updateZoneOverlay();
    };

    overlay.addEventListener('mousedown', onStart);
    overlay.addEventListener('touchstart', onStart, { passive: false });
    window.addEventListener('mousemove', onMove, { passive: false });
    window.addEventListener('touchmove', onMove, { passive: false });
    window.addEventListener('mouseup', onEnd);
    window.addEventListener('touchend', onEnd);
}

// ============================================================================
// 1.2 ฟังก์ชันอัปโหลดรูปภาพขวดเพื่อใช้ในช่วงทดสอบ (Test Image Upload)
// ============================================================================
function handleTestImageUpload(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const imgEl = document.getElementById('kiosk-test-image');
        imgEl.onload = function () {
            hasUploadedTestImage = true;
            $('#kiosk-test-image').show();
            logConsole(`🖼️ อัปโหลดรูปขวดทดสอบสำเร็จ (${file.name} - ${imgEl.naturalWidth}x${imgEl.naturalHeight} px) -> กำลังเริ่มวิเคราะห์รูปขวด...`, 'info');

            // หากยังไม่ได้ Login ให้สามารถวิเคราะห์ภาพทดสอบดูผลลัพธ์ Model 1, ขนาดขวด และ Model 3 ได้ทันที
            isProcessingObject = false;
            triggerCaptureAndAnalyzeBottle();
        };
        imgEl.src = e.target.result;
    };
    reader.readAsDataURL(file);
    // รีเซ็ตค่า input เพื่อให้เลือกไฟล์เดิมซ้ำได้
    event.target.value = '';
}

function switchToLiveCamera() {
    hasUploadedTestImage = false;
    $('#kiosk-test-image').hide().attr('src', '');
    startFrontCamera();
}

function applyRemoteKioskConfig(cfg, reloadRuntimeServices = true) {
    if (!cfg || typeof cfg !== 'object') return false;

    const activeKioskId = localStorage.getItem('kiosk_id') || 'KIOSK-001';
    const versionKey = `kiosk_config_version_${activeKioskId}`;
    const remoteVersion = parseInt(cfg.config_version || 1, 10);
    const currentVersion = parseInt(localStorage.getItem(versionKey) || '0', 10);
    const isChanged = remoteVersion !== currentVersion || currentVersion === 0;

    if (!isChanged) return false;

    const oldWsUrl = $('#cfg-ws-url').val();
    const oldMainUrl = TM_MODELS_CONFIG.main.url;
    const oldSecUrl = TM_MODELS_CONFIG.secondary.url;
    const oldCapUrl = TM_MODELS_CONFIG.cap.url;

    if (cfg.ws_mode) {
        $('#cfg-ws-mode').val(cfg.ws_mode);
        localStorage.setItem('kiosk_ws_mode', cfg.ws_mode);
    }
    if (cfg.ws_url) {
        $('#cfg-ws-url').val(cfg.ws_url);
        localStorage.setItem('kiosk_ws_url', cfg.ws_url);
    }
    if (cfg.admin_pin) {
        localStorage.setItem('kiosk_admin_pin', String(cfg.admin_pin));
    }
    if (cfg.zone_ref) {
        const z = cfg.zone_ref;
        applyZoneRectToOverlay(z.x ?? 20, z.y ?? 12, z.w ?? 60, z.h ?? 76);
        localStorage.setItem('kiosk_zone_ref', JSON.stringify({
            x: Number(z.x ?? 20),
            y: Number(z.y ?? 12),
            w: Number(z.w ?? 60),
            h: Number(z.h ?? 76)
        }));
    }
    if (cfg.idle_timeout_minutes) {
        const mins = Math.max(1, parseInt(cfg.idle_timeout_minutes, 10) || 5);
        idleLimitMs = mins * 60 * 1000;
        localStorage.setItem('kiosk_idle_timeout_minutes', String(mins));
        if (idleTimer) {
            clearTimeout(idleTimer);
            idleTimer = setTimeout(enterScreenPowerSaveMode, idleLimitMs);
        }
    }
    if (cfg.models) {
        if (cfg.models.object_detect) TM_MODELS_CONFIG.main.url = cfg.models.object_detect;
        if (cfg.models.secondary) TM_MODELS_CONFIG.secondary.url = cfg.models.secondary;
        if (cfg.models.cap_detect) TM_MODELS_CONFIG.cap.url = cfg.models.cap_detect;
    }
    if (cfg.multi_slot && typeof cfg.multi_slot === 'object') {
        if (cfg.multi_slot.master_lan_ip && !localStorage.getItem('kiosk_master_lan_ip')) {
            masterLanIp = String(cfg.multi_slot.master_lan_ip);
            localStorage.setItem('kiosk_master_lan_ip', masterLanIp);
            $('#cfg-master-ip').val(masterLanIp);
        }
        if (cfg.multi_slot.master_lan_port && !localStorage.getItem('kiosk_master_lan_port')) {
            masterLanPort = parseInt(cfg.multi_slot.master_lan_port, 10) || 8765;
            localStorage.setItem('kiosk_master_lan_port', String(masterLanPort));
            $('#cfg-master-port').val(masterLanPort);
        }
        if (cfg.multi_slot.slot_ws_urls && cfg.multi_slot.slot_ws_urls[String(currentSlotId)] && !localStorage.getItem('kiosk_ws_url')) {
            const slotWs = cfg.multi_slot.slot_ws_urls[String(currentSlotId)];
            $('#cfg-ws-url').val(slotWs);
            localStorage.setItem('kiosk_ws_url', slotWs);
        }
    }

    currentNodeMcuThresholds = {
        detect_cm: parseFloat(cfg.ultrasonic_detect_cm ?? 13),
        bin_empty_cm: parseFloat(cfg.bin_empty_cm ?? 70),
        bin_full_cm: parseFloat(cfg.bin_full_cm ?? 15)
    };
    localStorage.setItem('kiosk_nodemcu_thresholds', JSON.stringify(currentNodeMcuThresholds));
    localStorage.setItem(versionKey, String(remoteVersion));
    lastAppliedConfigVersion = remoteVersion;

    logConsole(`⚙️ อัปเดตการตั้งค่าออนไลน์ของตู้ #${activeKioskId} สำเร็จ (v${remoteVersion})`, 'info');

    if (reloadRuntimeServices) {
        if (ws && ws.readyState === WebSocket.OPEN) {
            if (cfg.ws_url && oldWsUrl !== cfg.ws_url) {
                connectNodeMcuWebSocket();
            } else {
                pushUltrasonicConfigToNodeMcu();
            }
        }
        const modelsChanged = oldMainUrl !== TM_MODELS_CONFIG.main.url
            || oldSecUrl !== TM_MODELS_CONFIG.secondary.url
            || oldCapUrl !== TM_MODELS_CONFIG.cap.url;
        if (modelsChanged) {
            initAndCheckTeachableMachineModels(true);
        }
    }
    return true;
}

function pushUltrasonicConfigToNodeMcu() {
    if (!currentNodeMcuThresholds) return;
    sendWsCommand({
        cmd: 'SET_CONFIG',
        detect_cm: currentNodeMcuThresholds.detect_cm,
        bin_empty_cm: currentNodeMcuThresholds.bin_empty_cm,
        bin_full_cm: currentNodeMcuThresholds.bin_full_cm
    });
}

// ดึงตาราง kp_tbank_items & kp_tbank_items_pricepoint (type == tbox) และ Remote Config ของตู้มาเก็บใน localStorage
async function syncServerConfigAndPrices() {
    const kioskId = localStorage.getItem('kiosk_id') || 'KIOSK-001';
    try {
        const res = await fetch(`${KIOSK_API.initConfig}?kiosk_id=${encodeURIComponent(kioskId)}`);
        const data = await res.json();
        if (data.success) {
            if (data.kiosk && data.kiosk.name) {
                $('#lbl-kiosk-id').text(`${data.kiosk.name} (#${data.kiosk.id})`);
            }
            if (Array.isArray(data.available_kiosks)) {
                const datalist = $('#kiosk-list-options');
                datalist.empty();
                data.available_kiosks.forEach(k => {
                    datalist.append(`<option value="${k.id}">${k.name} (${k.address || ''})</option>`);
                });
            }
            if (data.config) {
                applyRemoteKioskConfig(data.config, false);
            }
            if (data.kiosk_reward_mode) {
                localStorage.setItem('kiosk_reward_mode', data.kiosk_reward_mode);
                applyKioskRewardModeBadge(data.kiosk_reward_mode);
            }
            if (data.items) {
                localStorage.setItem('kiosk_tbox_items', JSON.stringify(data.items));
                logConsole(`📦 โหลดตารางราคาขยะ (type=tbox, mode=${data.kiosk_reward_mode || 'both'}) สำเร็จ (${data.items.length} รายการ)`, 'info');
            }
        }
    } catch (e) {
        logConsole(`⚠️ ไม่สามารถโหลดการตั้งค่าและตารางราคาจาก Server ใช้ข้อมูลใน localStorage แทน`, 'warn');
    }
}

// ============================================================================
// 2. ตรวจสอบ Teachable Machine ใน localStorage / IndexedDB และเช็ก Version
// ============================================================================
function loadScriptOnce(src) {
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = src;
        s.onload = resolve;
        s.onerror = reject;
        document.head.appendChild(s);
    });
}

async function ensureTeachableMachineScriptsLoaded() {
    if (typeof window.tf === 'undefined') {
        await loadScriptOnce('https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@latest/dist/tf.min.js');
    }
    if (typeof window.tmImage === 'undefined') {
        await loadScriptOnce('https://cdn.jsdelivr.net/npm/@teachablemachine/image@latest/dist/teachablemachine-image.min.js');
    }
}

async function initAndCheckTeachableMachineModels(forceReload = false) {
    if (currentDeviceRole === 'terminal') {
        tmModels = { main: null, secondary: null, cap: null };
        $('#tm-badge').attr('class', 'status-chip chip-online').html('<i class="bi bi-cpu"></i> AI: ใช้โมเดลจาก Master (ประหยัด RAM)');
        logConsole(`🪶 โหมด Terminal (Slot #${currentSlotId}): ข้ามการโหลด TF.js ในเครื่องเพื่อประหยัด RAM -> ส่งภาพให้ Master ประมวลผล`, 'info');
        return;
    }

    $('#tm-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> AI Models: กำลังตรวจสอบ...');
    await ensureTeachableMachineScriptsLoaded();

    for (const [name, cfg] of Object.entries(TM_MODELS_CONFIG)) {
        try {
            const cacheBust = forceReload ? `?t=${Date.now()}` : '';
            const metadataUrl = cfg.url + 'metadata.json' + (cacheBust || `?t=${Date.now()}`);
            const modelUrlBase = cfg.url + 'model.json';

            // ดึง metadata ล่าสุดจาก Teachable Machine เพื่อเช็ก version / timeStamp (ไม่ใช้ Cache)
            let remoteMeta = null;
            try {
                const metaRes = await fetch(metadataUrl, { cache: 'no-store' });
                if (metaRes.ok) remoteMeta = await metaRes.json();
            } catch (err) {
                logConsole(`⚠️ อ่าน metadata ของ ${name} ออนไลน์ไม่ได้ จะใช้โมเดลใน Cache`, 'warn');
            }

            const remoteVersion = remoteMeta ? `${remoteMeta.tfjsVersion || ''}_${remoteMeta.timeStamp || remoteMeta.modelName || 'v1'}` : null;
            const localVersion = localStorage.getItem(cfg.key + '_version');
            const needUpdate = forceReload || !localVersion || (remoteVersion && remoteVersion !== localVersion);
            const versionQuery = remoteVersion ? `?v=${encodeURIComponent(remoteVersion)}` : `?v=${Date.now()}`;
            const modelUrl = modelUrlBase + versionQuery;
            const loadMetaUrl = cfg.url + 'metadata.json' + versionQuery;

            if (needUpdate) {
                logConsole(`⬇️ กำลังโหลดโมเดล ${name} จาก ${cfg.url} (version: ${remoteVersion || 'latest'}) มาเก็บในเครื่อง...`, 'info');
                const loadedModel = await tmImage.load(modelUrl, loadMetaUrl);
                tmModels[name] = loadedModel;

                // บันทึก weights ลง IndexedDB ของ Browser และเก็บ metadata + version ลง localStorage
                try {
                    await loadedModel.model.save(`indexeddb://${cfg.key}`);
                } catch (saveErr) {
                    console.warn('IndexedDB model save note:', saveErr);
                }
                if (remoteMeta) {
                    localStorage.setItem(cfg.key + '_metadata', JSON.stringify(remoteMeta));
                    localStorage.setItem(cfg.key + '_version', remoteVersion);
                } else {
                    localStorage.setItem(cfg.key + '_version', 'cached_' + Date.now());
                }
                logConsole(`✅ บันทึกโมเดล ${name} (version: ${remoteVersion || 'latest'}) ลง localStorage/IndexedDB สำเร็จ`, 'rx');
            } else {
                logConsole(`⚡ โมเดล ${name} ใน localStorage เป็นเวอร์ชันล่าสุดแล้ว (${localVersion})`, 'info');
                tmModels[name] = await tmImage.load(modelUrl, loadMetaUrl);
            }
        } catch (err) {
            logConsole(`❌ โหลดโมเดล ${name} ไม่สำเร็จ: ${err.message}`, 'error');
        }
    }

    if (tmModels.main) {
        $('#tm-badge').attr('class', 'status-chip chip-online').html('<i class="bi bi-check-circle-fill"></i> AI 3 Models: พร้อมใช้งาน');
    } else {
        $('#tm-badge').attr('class', 'status-chip chip-offline').html('<i class="bi bi-x-circle-fill"></i> AI Models: โหลดไม่สำเร็จ');
    }
}

function forceLoadTeachableMachineModels(force) {
    initAndCheckTeachableMachineModels(force);
}

// ============================================================================
// 2.1 ระบบเครือข่าย Multi-Slot LAN (1 Master AI Hub + 4 Terminal Phones)
// ============================================================================
function renderMultiSlotMonitor() {
    if (currentDeviceRole !== 'master') return;
    const container = $('#multi-slot-cards');
    if (!container.length) return;

    slotStatusMap[1] = {
        slot_id: 1,
        role: 'master',
        online: true,
        ws_connected: !!(typeof ws !== 'undefined' && ws && ws.readyState === WebSocket.OPEN),
        member: currentMember ? (currentMember.name || currentMember.phone) : 'ว่าง (Standby)',
        last_item: sessionItems.length ? sessionItems[sessionItems.length - 1].label : '-',
        updated_at: Date.now()
    };

    let html = '';
    for (let s = 1; s <= 5; s++) {
        const info = slotStatusMap[s] || { slot_id: s, role: s === 1 ? 'master' : 'terminal', online: false };
        const isStale = info.updated_at && (Date.now() - info.updated_at > 25000);
        const isOnline = s === 1 || (info.online && !isStale);
        const borderCls = isOnline ? 'border-success bg-success-subtle' : 'border-secondary-subtle bg-light';
        const dotCls = isOnline ? 'text-success' : 'text-secondary';
        const title = s === 1 ? 'Slot #1 (Master)' : `Slot #${s} (Terminal)`;
        const statusText = isOnline ? (info.member || 'พร้อมใช้งาน') : 'ออฟไลน์ / รอเชื่อมต่อ';
        const lastItemText = info.last_item && info.last_item !== '-' ? `<div class="text-truncate text-primary">ล่าสุด: ${info.last_item}</div>` : '';

        html += `
            <div class="col-6 col-md">
                <div class="p-2 rounded-3 border ${borderCls} small h-100">
                    <div class="d-flex justify-content-between align-items-center fw-bold">
                        <span>${title}</span>
                        <i class="bi bi-circle-fill ${dotCls}" style="font-size:0.55rem;"></i>
                    </div>
                    <div class="text-truncate text-muted mt-1">${statusText}</div>
                    ${lastItemText}
                </div>
            </div>
        `;
    }
    container.html(html);
    $('#lbl-ai-queue').text(aiClassificationQueue.length);
}

function loadImageElementFromDataUrl(dataUrl) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = (err) => reject(err);
        img.src = dataUrl;
    });
}

async function classifyFramesOnMaster({ frames = [], mainCanvas = null, headCanvas = null }) {
    const mainProbSums = {};
    const capProbSums = {};
    let frameCount = 0;

    if (Array.isArray(frames) && frames.length > 0) {
        for (const frame of frames) {
            frameCount++;
            if (tmModels.main && frame.main_image) {
                const imgMain = await loadImageElementFromDataUrl(frame.main_image);
                try {
                    const preds = await tmModels.main.predict(imgMain);
                    preds.forEach(p => {
                        mainProbSums[p.className] = (mainProbSums[p.className] || 0) + p.probability;
                    });
                } finally {
                    imgMain.src = '';
                }
            }
            if (tmModels.cap && frame.head_image) {
                const imgHead = await loadImageElementFromDataUrl(frame.head_image);
                try {
                    const capPreds = await tmModels.cap.predict(imgHead);
                    capPreds.forEach(p => {
                        capProbSums[p.className] = (capProbSums[p.className] || 0) + p.probability;
                    });
                } finally {
                    imgHead.src = '';
                }
            }
        }
    } else if (mainCanvas) {
        frameCount = 1;
        if (tmModels.main) {
            const preds = await tmModels.main.predict(mainCanvas);
            preds.forEach(p => {
                mainProbSums[p.className] = (mainProbSums[p.className] || 0) + p.probability;
            });
        }
        if (tmModels.cap && headCanvas) {
            const capPreds = await tmModels.cap.predict(headCanvas);
            capPreds.forEach(p => {
                capProbSums[p.className] = (capProbSums[p.className] || 0) + p.probability;
            });
        }
    }

    frameCount = Math.max(1, frameCount);
    let mainLabel = 'PET_600';
    let mainProb = 0.96;
    if (tmModels.main && Object.keys(mainProbSums).length > 0) {
        const bestMain = Object.entries(mainProbSums)
            .map(([cls, sum]) => ({ className: cls, probability: sum / frameCount }))
            .reduce((a, b) => (a.probability > b.probability ? a : b));
        mainLabel = bestMain.className;
        mainProb = bestMain.probability;
    }

    let capLabel = 'มีฝา (With Cap)';
    let capProb = 0.95;
    if (tmModels.cap && Object.keys(capProbSums).length > 0) {
        const bestCap = Object.entries(capProbSums)
            .map(([cls, sum]) => ({ className: cls, probability: sum / frameCount }))
            .reduce((a, b) => (a.probability > b.probability ? a : b));
        capLabel = bestCap.className;
        capProb = bestCap.probability;
    }

    const probPct = Math.round(mainProb * 100);
    const lowerLabel = (mainLabel || '').toLowerCase();
    const isNotBottle = lowerLabel.includes('unknown')
        || lowerLabel.includes('not')
        || lowerLabel.includes('background')
        || lowerLabel.includes('other')
        || probPct < 60;

    return {
        mainLabel,
        mainProb,
        capLabel,
        capProb,
        isNotBottle,
        frameCount
    };
}

function enqueueAiClassificationTask(taskFn) {
    return new Promise((resolve, reject) => {
        aiClassificationQueue.push({ taskFn, resolve, reject });
        renderMultiSlotMonitor();
        processAiClassificationQueue();
    });
}

async function processAiClassificationQueue() {
    if (aiQueueRunning || aiClassificationQueue.length === 0) return;
    aiQueueRunning = true;
    while (aiClassificationQueue.length > 0) {
        const item = aiClassificationQueue.shift();
        renderMultiSlotMonitor();
        try {
            const res = await item.taskFn();
            item.resolve(res);
        } catch (err) {
            item.reject(err);
        }
    }
    aiQueueRunning = false;
    renderMultiSlotMonitor();
}

// Bridge สำหรับ Android Native Local Server (KioskLanServer) ส่งคำขอจาก Terminal เข้าคิว Master
window.KioskMasterBridge = {
    onClassifyRequest: async function (payload) {
        const data = (typeof payload === 'string') ? JSON.parse(payload) : payload;
        const reqId = data.request_id || '';
        const slotId = parseInt(data.slot_id || '2', 10);
        logConsole(`📥 [LAN Queue] รับภาพจาก Terminal Slot #${slotId} (${(data.frames || []).length} เฟรม, req=${reqId})`, 'rx');

        try {
            const result = await enqueueAiClassificationTask(() => classifyFramesOnMaster({ frames: data.frames || [] }));
            slotStatusMap[slotId] = Object.assign(slotStatusMap[slotId] || { slot_id: slotId, role: 'terminal' }, {
                online: true,
                last_item: result.isNotBottle ? `Unknown (${result.mainLabel})` : result.mainLabel,
                updated_at: Date.now()
            });
            renderMultiSlotMonitor();

            const responsePayload = JSON.stringify({
                success: true,
                request_id: reqId,
                slot_id: slotId,
                main_label: result.mainLabel,
                main_prob: result.mainProb,
                cap_label: result.capLabel,
                cap_prob: result.capProb,
                is_not_bottle: result.isNotBottle
            });
            if (window.AndroidKiosk && typeof window.AndroidKiosk.resolveClassifyResult === 'function') {
                window.AndroidKiosk.resolveClassifyResult(reqId, responsePayload);
            }
            logConsole(`📤 [LAN Queue] ตอบผล Terminal Slot #${slotId}: ${result.mainLabel} (${Math.round(result.mainProb * 100)}%)`, 'tx');
        } catch (err) {
            const errPayload = JSON.stringify({ success: false, request_id: reqId, error: err.message });
            if (window.AndroidKiosk && typeof window.AndroidKiosk.resolveClassifyResult === 'function') {
                window.AndroidKiosk.resolveClassifyResult(reqId, errPayload);
            }
            logConsole(`❌ [LAN Queue] ประมวลผล Terminal Slot #${slotId} ล้มเหลว: ${err.message}`, 'error');
        }
    },
    onTerminalStatus: function (payload) {
        const data = (typeof payload === 'string') ? JSON.parse(payload) : payload;
        const slotId = parseInt(data.slot_id || '0', 10);
        if (slotId >= 2 && slotId <= 10) {
            slotStatusMap[slotId] = Object.assign(slotStatusMap[slotId] || {}, data, {
                slot_id: slotId,
                online: data.online !== false,
                updated_at: Date.now()
            });
            renderMultiSlotMonitor();
        }
    }
};

function sendTerminalHeartbeatToMaster() {
    if (currentDeviceRole !== 'terminal') return;
    if (!terminalLanWs || terminalLanWs.readyState !== WebSocket.OPEN) return;
    terminalLanWs.send(JSON.stringify({
        event: 'TERMINAL_HEARTBEAT',
        kiosk_id: localStorage.getItem('kiosk_id') || 'KIOSK-001',
        slot_id: currentSlotId,
        role: 'terminal',
        online: true,
        ws_connected: !!(typeof ws !== 'undefined' && ws && ws.readyState === WebSocket.OPEN),
        member: currentMember ? (currentMember.name || currentMember.phone) : 'ว่าง (Standby)',
        last_item: sessionItems.length ? sessionItems[sessionItems.length - 1].label : '-'
    }));
}

function connectTerminalToMasterLanWs() {
    if (terminalLanReconnectTimer) {
        clearTimeout(terminalLanReconnectTimer);
        terminalLanReconnectTimer = null;
    }
    if (terminalLanWs) {
        try { terminalLanWs.close(); } catch (e) {}
    }

    const wsUrl = `ws://${masterLanIp}:${masterLanPort}/ws?role=terminal&slot=${currentSlotId}`;
    $('#lan-badge').attr('class', 'status-chip chip-warn').html(`<i class="bi bi-arrow-repeat"></i> Master LAN: กำลังต่อ (${masterLanIp})...`);

    try {
        const sock = new WebSocket(wsUrl);
        terminalLanWs = sock;
        sock.onopen = () => {
            $('#lan-badge').attr('class', 'status-chip chip-online').html(`<i class="bi bi-hdd-network-fill"></i> Master LAN: เชื่อมต่อแล้ว (${masterLanIp})`);
            logConsole(`✅ เชื่อมต่อ Master LAN WebSocket สำเร็จ (${wsUrl})`, 'rx');
            sendTerminalHeartbeatToMaster();
            if (terminalHeartbeatTimer) clearInterval(terminalHeartbeatTimer);
            terminalHeartbeatTimer = setInterval(sendTerminalHeartbeatToMaster, 5000);
        };
        sock.onclose = () => {
            if (terminalLanWs !== sock) return;
            $('#lan-badge').attr('class', 'status-chip chip-offline').html(`<i class="bi bi-hdd-network"></i> Master LAN: รอเชื่อมต่อ (${masterLanIp})`);
            terminalLanReconnectTimer = setTimeout(connectTerminalToMasterLanWs, 3000);
        };
        sock.onerror = () => {
            $('#lan-badge').attr('class', 'status-chip chip-warn').html(`<i class="bi bi-hdd-network"></i> Master LAN: ลองใหม่...`);
        };
    } catch (err) {
        terminalLanReconnectTimer = setTimeout(connectTerminalToMasterLanWs, 3000);
    }
}

function initMultiSlotNetworking() {
    updateDeviceRoleHeaderUI();
    if (currentDeviceRole === 'master') {
        if (terminalLanWs) {
            try { terminalLanWs.close(); } catch (e) {}
            terminalLanWs = null;
        }
        if (terminalHeartbeatTimer) {
            clearInterval(terminalHeartbeatTimer);
            terminalHeartbeatTimer = null;
        }

        let lanIpDisplay = masterLanIp;
        if (window.AndroidKiosk && typeof window.AndroidKiosk.startLanServer === 'function') {
            try {
                const resJson = window.AndroidKiosk.startLanServer(masterLanPort);
                const parsed = typeof resJson === 'string' ? JSON.parse(resJson) : resJson;
                if (parsed && parsed.ip) lanIpDisplay = parsed.ip;
                $('#lan-badge').attr('class', 'status-chip chip-online').html(`<i class="bi bi-hdd-network-fill"></i> Master Hub: ${lanIpDisplay}:${masterLanPort}`);
                logConsole(`🌐 เปิด Master Local AI Server สำเร็จที่ ${lanIpDisplay}:${masterLanPort} (รองรับ Terminal 5+ เครื่อง)`, 'rx');
            } catch (e) {
                $('#lan-badge').attr('class', 'status-chip chip-warn').html(`<i class="bi bi-hdd-network"></i> Master Hub (Browser Mode)`);
            }
        } else {
            $('#lan-badge').attr('class', 'status-chip chip-warn').html(`<i class="bi bi-hdd-network"></i> Master (Browser Mode - ใช้ APK เพื่อเปิดพอร์ต LAN)`);
        }
        $('#lbl-master-lan-endpoint').text(`${lanIpDisplay}:${masterLanPort}`);
        renderMultiSlotMonitor();
        setInterval(renderMultiSlotMonitor, 5000);
    } else {
        connectTerminalToMasterLanWs();
    }
}

// ============================================================================
// 3. อัปเดตแถบสถานะแยกตามเซ็นเซอร์/อุปกรณ์ & ตรวจสอบการล็อกหน้าแรก
// ============================================================================
function updateStatusBadgesUI() {
    const wsConnected = (typeof ws !== 'undefined' && ws && ws.readyState === WebSocket.OPEN);

    // เมื่อเพิ่งโหลด/Refresh หน้าเว็บ หรือยังไม่ได้รับค่าสดจาก NodeMCU ในรอบนี้ ให้แสดงสถานะรอวัดจริงแทนค่าค้างใน localStorage
    if (!hasLiveSensorReading) {
        if (wsConnected) {
            $('#bin-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> Ultrasonic ถังเก็บขวด: กำลังวัด...');
            $('#chute-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> Ultrasonic ช่องหย่อน: กำลังวัด...');
            $('#led-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> หลอดไฟ LED: กำลังตรวจสอบ...');
            $('#servo-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> Servo: กำลังตรวจสอบ...');
        } else {
            $('#bin-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-trash3"></i> Ultrasonic ถังเก็บขวด: รอเชื่อมต่อ');
            $('#chute-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-broadcast"></i> Ultrasonic ช่องหย่อน: รอเชื่อมต่อ');
            $('#led-badge').attr('class', 'status-chip chip-off').html('<i class="bi bi-lightbulb"></i> หลอดไฟ LED: รอเชื่อมต่อ');
            $('#servo-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-gear"></i> Servo: รอเชื่อมต่อ');
        }
        return;
    }

    const isBinFull = localStorage.getItem('kiosk_bin_full') === 'true';
    const isServoHome = localStorage.getItem('kiosk_servo_home') !== 'false';
    const servoLimitEnabled = localStorage.getItem('kiosk_servo_limit_enabled') === 'true';
    const topLimitTriggered = localStorage.getItem('kiosk_top_limit_triggered') !== 'false';
    const bottomLimitTriggered = localStorage.getItem('kiosk_bottom_limit_triggered') !== 'false';
    const isLimitSwitchViolation = servoLimitEnabled && (!topLimitTriggered || !bottomLimitTriggered);
    const isServoHomeEffective = isServoHome && !isLimitSwitchViolation;
    const binSensorOk = localStorage.getItem('kiosk_bin_sensor_ok') !== 'false';
    const chuteSensorOk = localStorage.getItem('kiosk_chute_sensor_ok') !== 'false';
    const binSensorSimulated = localStorage.getItem('kiosk_bin_sensor_simulated') === 'true';
    const chuteSensorSimulated = localStorage.getItem('kiosk_chute_sensor_simulated') === 'true';
    const chuteJammed = localStorage.getItem('kiosk_chute_jammed') === 'true';
    const ledOn = localStorage.getItem('kiosk_led_on') === 'true';
    const ultrasonicActive = localStorage.getItem('kiosk_ultrasonic_active') === 'true';
    const binDistCm = parseFloat(localStorage.getItem('kiosk_bin_distance_cm'));
    const chuteDistCm = parseFloat(localStorage.getItem('kiosk_chute_distance_cm'));
    const binFillPct = parseInt(localStorage.getItem('kiosk_bin_fill_percent') || '0', 10);
    const detectLimitCm = (currentNodeMcuThresholds && currentNodeMcuThresholds.detect_cm) ? currentNodeMcuThresholds.detect_cm : 13;

    // 1) Badge Ultrasonic วัดระยะถังเก็บขวดเต็ม (D3/D0)
    if (!binSensorOk) {
        $('#bin-badge').attr('class', 'status-chip chip-offline').html('<i class="bi bi-exclamation-triangle-fill"></i> Ultrasonic ถังเก็บขวด: ขัดข้อง!');
    } else if (isBinFull) {
        const distLabel = !isNaN(binDistCm) && binDistCm >= 0 ? ` (${binDistCm.toFixed(1)}cm)` : '';
        $('#bin-badge').attr('class', 'status-chip chip-offline').html(`<i class="bi bi-trash3-fill"></i> Ultrasonic ถังเก็บขวด: เต็ม!${distLabel}`);
    } else if (binSensorSimulated) {
        const pctLabel = !isNaN(binDistCm) && binDistCm >= 0 ? ` (${binFillPct}% / ${binDistCm.toFixed(1)}cm)` : '';
        $('#bin-badge').attr('class', 'status-chip chip-warn')
            .attr('title', 'โหมดจำลองบน ESP8266: ยังไม่ได้ต่อ Ultrasonic ถัง (D3/D0)')
            .html(`<i class="bi bi-trash3"></i> Ultrasonic ถังเก็บขวด: จำลอง${pctLabel}`);
    } else {
        const pctLabel = !isNaN(binDistCm) && binDistCm >= 0 ? ` (${binFillPct}% / ${binDistCm.toFixed(1)}cm)` : '';
        $('#bin-badge').attr('class', 'status-chip chip-online')
            .attr('title', 'อ่านค่าจริงจาก Ultrasonic วัดระดับถัง (D3/D0)')
            .html(`<i class="bi bi-trash3"></i> Ultrasonic ถังเก็บขวด: ปกติ${pctLabel}`);
    }

    // 2) Badge Ultrasonic วัดระยะในช่องหย่อนขวด (D5/D6)
    if (chuteJammed) {
        const jamDistLabel = !isNaN(chuteDistCm) && chuteDistCm >= 0 ? ` (${chuteDistCm.toFixed(1)}cm)` : '';
        $('#chute-badge').attr('class', 'status-chip chip-offline')
            .attr('title', 'ตรวจพบขวด/วัตถุติดค้างในช่องหย่อน! ระบบเปิดฝาล่างค้างไว้ที่ 70° เพื่อป้องกัน Servo พัง')
            .html(`<i class="bi bi-exclamation-octagon-fill"></i> Ultrasonic ช่องหย่อน: ขวดติดค้าง!${jamDistLabel}`);
    } else if (!chuteSensorOk) {
        $('#chute-badge').attr('class', 'status-chip chip-offline')
            .attr('title', 'ไม่ได้รับสัญญาณ Echo จาก Ultrasonic ช่องหย่อนขวด (ตรวจสอบสาย D5/D6)')
            .html('<i class="bi bi-exclamation-triangle-fill"></i> Ultrasonic ช่องหย่อน: ไม่พบสัญญาณ');
    } else if (!isNaN(chuteDistCm) && chuteDistCm > 0 && chuteDistCm < detectLimitCm) {
        $('#chute-badge').attr('class', 'status-chip chip-warn')
            .attr('title', `ตรวจพบวัตถุในระยะ < ${detectLimitCm} cm (ขา D5/D6)`)
            .html(`<i class="bi bi-broadcast-pin"></i> Ultrasonic ช่องหย่อน: พบวัตถุ (${chuteDistCm.toFixed(1)}cm)`);
    } else if (chuteSensorSimulated) {
        const chuteDistLabel = !isNaN(chuteDistCm) && chuteDistCm >= 0 ? ` (${chuteDistCm.toFixed(1)}cm)` : '';
        const modeTag = ultrasonicActive ? 'จำลองกำลังตรวจจับ' : 'จำลอง';
        $('#chute-badge').attr('class', 'status-chip chip-warn')
            .attr('title', 'โหมดจำลองบน ESP8266: ยังไม่ได้ต่อ Ultrasonic ช่องหย่อน (D5/D6) กดปุ่มจำลอง < 13cm เพื่อเทส AI')
            .html(`<i class="bi bi-broadcast"></i> Ultrasonic ช่องหย่อน: ${modeTag}${chuteDistLabel}`);
    } else {
        const chuteDistLabel = !isNaN(chuteDistCm) && chuteDistCm >= 0 ? ` (${chuteDistCm.toFixed(1)}cm)` : '';
        const modeTag = ultrasonicActive ? 'กำลังตรวจจับ' : 'พร้อม';
        $('#chute-badge').attr('class', 'status-chip chip-online')
            .attr('title', `Ultrasonic ช่องหย่อนขวด (D5/D6) ทำงานปกติ (< ${detectLimitCm} cm ตรวจจับขวด)`)
            .html(`<i class="bi bi-broadcast"></i> Ultrasonic ช่องหย่อน: ${modeTag}${chuteDistLabel}`);
    }

    // 3) Badge สถานะหลอดไฟ LED (Relay ขา D7)
    if (ledOn) {
        $('#led-badge').attr('class', 'status-chip chip-led-on')
            .attr('title', 'Relay ขา D7 กำลังเปิดไฟ LED ส่องสว่างช่องถ่ายรูป')
            .html('<i class="bi bi-lightbulb-fill"></i> หลอดไฟ LED: เปิดอยู่');
    } else {
        $('#led-badge').attr('class', 'status-chip chip-off')
            .attr('title', 'Relay ขา D7 ปิดไฟ LED อยู่ (สถานะรอใช้งาน)')
            .html('<i class="bi bi-lightbulb"></i> หลอดไฟ LED: ปิดอยู่');
    }

    // 4) Badge สถานะ Servo (แยกชัดเจนระหว่างค่าคำสั่ง Open-loop กับ Limit Switch ฮาร์ดแวร์)
    if (chuteJammed) {
        $('#servo-badge').attr('class', 'status-chip chip-offline')
            .attr('title', 'ป้องกัน Servo พัง: เปิดฝาล่างค้างที่ 70° เนื่องจากยังมีขวดค้างในช่องหย่อน')
            .html('<i class="bi bi-shield-exclamation"></i> Servo ล่าง: เปิดค้าง 70° (กันหนีบขวด)');
    } else if (!isServoHomeEffective) {
        if (isLimitSwitchViolation) {
            $('#servo-badge').attr('class', 'status-chip chip-offline')
                .attr('title', 'Limit Switch ตรวจไม่พบตำแหน่งปิดสนิท 0°')
                .html('<i class="bi bi-exclamation-octagon"></i> Servo Limit: ไม่ถึงจุด 0°!');
        } else {
            $('#servo-badge').attr('class', 'status-chip chip-offline')
                .attr('title', 'คำสั่งมุม Servo ล่าสุดไม่ได้อยู่ที่ 0°')
                .html('<i class="bi bi-exclamation-octagon"></i> Servo (คำสั่ง): ไม่อยู่ 0°!');
        }
    } else if (servoLimitEnabled) {
        $('#servo-badge').attr('class', 'status-chip chip-online')
            .attr('title', 'Limit Switch ฝาบน (RX) และช่องล่าง (A0) ยืนยันว่าปิดสนิทที่ 0°')
            .html('<i class="bi bi-check2-circle"></i> Servo Limit: 0° (สวิตช์ยืนยัน)');
    } else {
        $('#servo-badge').attr('class', 'status-chip chip-online')
            .attr('title', 'แสดงตามคำสั่งซอฟต์แวร์ล่าสุด (Servo 3 สายไม่มี Sensor ป้อนกลับ และยังไม่ได้เปิดใช้ Limit Switch)')
            .html('<i class="bi bi-gear"></i> Servo (คำสั่ง): 0° (ไม่มี Limit Switch)');
    }
}

function checkHardwareStatusFromLocalStorage(showPopupAlert = true) {
    updateStatusBadgesUI();

    if (!hasLiveSensorReading) {
        $('#hardware-lock-alert').addClass('d-none');
        $('#btn-login').prop('disabled', false);
        return true;
    }

    const isBinFull = localStorage.getItem('kiosk_bin_full') === 'true';
    const isServoHome = localStorage.getItem('kiosk_servo_home') !== 'false';
    const servoLimitEnabled = localStorage.getItem('kiosk_servo_limit_enabled') === 'true';
    const topLimitTriggered = localStorage.getItem('kiosk_top_limit_triggered') !== 'false';
    const bottomLimitTriggered = localStorage.getItem('kiosk_bottom_limit_triggered') !== 'false';
    const isLimitSwitchViolation = servoLimitEnabled && (!topLimitTriggered || !bottomLimitTriggered);
    const isServoHomeEffective = isServoHome && !isLimitSwitchViolation;
    const binSensorOk = localStorage.getItem('kiosk_bin_sensor_ok') !== 'false';
    const chuteJammed = localStorage.getItem('kiosk_chute_jammed') === 'true';
    const binDistCm = parseFloat(localStorage.getItem('kiosk_bin_distance_cm'));

    // ถ้าถังเต็ม, เซ็นเซอร์ขัดข้อง, ขวดติดค้าง หรือ Servo ไม่อยู่องศาเริ่มต้น ให้แสดง Alert และล็อกไม่ให้เข้าใช้งานระบบได้
    if (isBinFull || !isServoHomeEffective || !binSensorOk || chuteJammed) {
        let reasons = [];
        if (chuteJammed) reasons.push('พบขวด/วัตถุติดค้างในช่องหย่อน (เปิด Servo ล่างค้างที่ 70° เพื่อป้องกันมอเตอร์พัง)');
        if (isBinFull) reasons.push(`ถังเก็บขวดเต็ม (${!isNaN(binDistCm) ? binDistCm.toFixed(1) + ' cm' : 'Ultrasonic Full'})`);
        if (!binSensorOk) reasons.push('Ultrasonic วัดระดับถังเก็บขวดไม่ตอบสนอง (D3/D0)');
        if (isLimitSwitchViolation) {
            const missingSwitches = [];
            if (!topLimitTriggered) missingSwitches.push('ฝาบน (RX)');
            if (!bottomLimitTriggered) missingSwitches.push('ช่องปล่อยล่าง (A0)');
            reasons.push(`Limit Switch ไม่แตะจุดปิด 0° (${missingSwitches.join(', ')})`);
        } else if (!isServoHome) {
            reasons.push('Servo เปิดช่องหย่อนขวดไม่อยู่ที่องศาเริ่มต้น 0° (kiosk_stucked)');
        }
        const reasonText = reasons.join(' และ ');

        $('#hardware-lock-reason').text('ไม่สามารถเข้าใช้งานระบบได้ เนื่องจาก: ' + reasonText);
        $('#hardware-lock-alert').removeClass('d-none');
        $('#btn-login').prop('disabled', true);

        if (showPopupAlert) {
            Swal.fire({
                icon: 'error',
                title: 'ไม่สามารถเข้าใช้งานระบบได้',
                text: reasonText,
                confirmButtonText: 'รับทราบ'
            });
        }

        syncFullKioskTelemetryToServer('maintenance');
        return false;
    } else {
        $('#hardware-lock-alert').addClass('d-none');
        $('#btn-login').prop('disabled', false);
        return true;
    }
}

function syncFullKioskTelemetryToServer(statusOverride = null) {
    const isBinFull = localStorage.getItem('kiosk_bin_full') === 'true';
    const isServoHome = localStorage.getItem('kiosk_servo_home') !== 'false';
    const servoLimitEnabled = localStorage.getItem('kiosk_servo_limit_enabled') === 'true';
    const topLimitTriggered = localStorage.getItem('kiosk_top_limit_triggered') !== 'false';
    const bottomLimitTriggered = localStorage.getItem('kiosk_bottom_limit_triggered') !== 'false';
    const isLimitSwitchViolation = servoLimitEnabled && (!topLimitTriggered || !bottomLimitTriggered);
    const isServoHomeEffective = isServoHome && !isLimitSwitchViolation;
    const binSensorOk = localStorage.getItem('kiosk_bin_sensor_ok') !== 'false';
    const chuteSensorOk = localStorage.getItem('kiosk_chute_sensor_ok') !== 'false';
    const chuteJammed = localStorage.getItem('kiosk_chute_jammed') === 'true';
    const binDistRaw = localStorage.getItem('kiosk_bin_distance_cm');
    const binDistCm = binDistRaw !== null ? parseFloat(binDistRaw) : null;
    const chuteDistRaw = localStorage.getItem('kiosk_chute_distance_cm');
    const chuteDistCm = chuteDistRaw !== null ? parseFloat(chuteDistRaw) : null;
    const binFillPct = parseInt(localStorage.getItem('kiosk_bin_fill_percent') || '0', 10);
    const topAngle = parseInt(localStorage.getItem('kiosk_top_servo') || '0', 10);
    const bottomAngle = parseInt(localStorage.getItem('kiosk_bottom_servo') || '0', 10);
    const wsConnected = (typeof ws !== 'undefined' && ws && ws.readyState === WebSocket.OPEN);
    const masterLanConnected = (currentDeviceRole === 'master') || !!(terminalLanWs && terminalLanWs.readyState === WebSocket.OPEN);
    const aiLoaded = currentDeviceRole === 'terminal'
        ? masterLanConnected
        : !!(typeof tmModels !== 'undefined' && tmModels.main);
    const topLimitMissing = servoLimitEnabled && !topLimitTriggered && !currentMember;
    const bottomLimitMissing = servoLimitEnabled && !bottomLimitTriggered && !currentMember;

    const sensors = [
        {
            code: 'ULTRASONIC_BIN',
            name: 'Ultrasonic วัดระดับถังเก็บขวดเต็ม (D3/D0)',
            type: 'mcu_sensor',
            status: !hasLiveSensorReading ? 'warning' : (!binSensorOk ? 'error' : (isBinFull ? 'error' : (binFillPct >= 75 ? 'warning' : 'ok'))),
            last_val: !hasLiveSensorReading ? 'WAITING_LIVE_SENSOR' : (!binSensorOk ? 'NO SIGNAL' : (binDistCm !== null && !isNaN(binDistCm) ? `${binDistCm.toFixed(1)} cm (${binFillPct}%)` : 'NORMAL')),
            error_message: !hasLiveSensorReading ? 'ยังไม่ได้รับค่าวัดล่าสุดจาก NodeMCU' : (!binSensorOk ? 'ไม่ได้รับสัญญาณ Echo จากเซ็นเซอร์วัดถังขวด (ตรวจสอบสาย D3/D0)' : (isBinFull ? `ถังเก็บขวดเต็ม (${binFillPct}%) กรุณาเคลียร์ขวด` : null))
        },
        {
            code: 'ULTRASONIC_CHUTE',
            name: 'Ultrasonic ตรวจจับการหย่อนขวด (D5/D6)',
            type: 'mcu_sensor',
            status: !hasLiveSensorReading ? 'warning' : (chuteJammed ? 'error' : (chuteSensorOk ? 'ok' : 'error')),
            last_val: !hasLiveSensorReading ? 'WAITING_LIVE_SENSOR' : (chuteJammed ? `JAMMED (${chuteDistCm !== null && !isNaN(chuteDistCm) ? chuteDistCm.toFixed(1) + ' cm' : 'BLOCKED'})` : (!chuteSensorOk ? 'NO SIGNAL' : (chuteDistCm !== null && !isNaN(chuteDistCm) && chuteDistCm >= 0 ? `${chuteDistCm.toFixed(1)} cm` : 'OK (<13cm detect)'))),
            error_message: !hasLiveSensorReading ? 'ยังไม่ได้รับค่าวัดล่าสุดจาก NodeMCU' : (chuteJammed ? 'ตรวจพบขวด/วัตถุติดค้างในช่องหย่อน (หยุดปิด Servo ล่างเพื่อป้องกันพัง)' : (chuteSensorOk ? null : 'เซ็นเซอร์ตรวจจับช่องหย่อนขวดไม่ตอบสนอง (ตรวจสอบสาย D5/D6)'))
        },
        {
            code: 'SERVO_TOP',
            name: 'Servo ฝาเปิด-ปิดด้านบน (D1)',
            type: 'actuator',
            status: ((!isServoHome && topAngle !== 0 && !currentMember) || topLimitMissing) ? 'error' : 'ok',
            last_val: servoLimitEnabled ? `${topAngle}° (Limit: ${topLimitTriggered ? '0° OK' : 'NOT HOME'})` : `${topAngle}° (คำสั่ง/ไม่มี Sensor)`,
            error_message: topLimitMissing ? 'Limit Switch ฝาบน (RX) ไม่แตะจุดปิดสนิท 0°' : ((!isServoHome && topAngle !== 0 && !currentMember) ? `ฝาด้านบนค้างอยู่ที่ ${topAngle}° (ไม่กลับ 0°)` : null)
        },
        {
            code: 'SERVO_BOTTOM',
            name: 'Servo ช่องปล่อยขวดด้านล่าง (D2)',
            type: 'actuator',
            status: (chuteJammed || (!isServoHome && bottomAngle !== 0 && !currentMember) || bottomLimitMissing) ? 'error' : 'ok',
            last_val: chuteJammed ? `${bottomAngle}° (JAMMED HOLD 70°)` : (servoLimitEnabled ? `${bottomAngle}° (Limit: ${bottomLimitTriggered ? '0° OK' : 'NOT HOME'})` : `${bottomAngle}° (คำสั่ง/ไม่มี Sensor)`),
            error_message: chuteJammed ? 'เปิดค้างที่ 70° เนื่องจากตรวจพบวัตถุติดค้างในช่องหย่อน' : (bottomLimitMissing ? 'Limit Switch ช่องปล่อยล่าง (A0) ไม่แตะจุดปิดสนิท 0°' : ((!isServoHome && bottomAngle !== 0 && !currentMember) ? `ช่องหย่อนล่างค้างอยู่ที่ ${bottomAngle}° (ไม่กลับ 0°)` : null))
        },
        {
            code: 'NODEMCU_WS',
            name: 'การเชื่อมต่อ NodeMCU WebSocket (Port 81)',
            type: 'system',
            status: wsConnected ? 'ok' : 'warning',
            last_val: wsConnected ? 'CONNECTED' : 'DISCONNECTED',
            error_message: wsConnected ? null : 'แท็บเล็ตไม่ได้เชื่อมต่อ WebSocket กับ NodeMCU ESP8266'
        },
        {
            code: 'CAMERA_AI',
            name: currentDeviceRole === 'terminal'
                ? 'กล้อง Terminal & ส่งภาพให้ Master LAN'
                : 'กล้องและโมเดล AI จำแนกขวด (Teachable Machine)',
            type: 'camera',
            status: aiLoaded ? 'ok' : (currentDeviceRole === 'terminal' ? 'warning' : 'error'),
            last_val: currentDeviceRole === 'terminal'
                ? (masterLanConnected ? `MASTER_LAN_OK (${masterLanIp})` : 'WAITING_MASTER_LAN')
                : (aiLoaded ? 'READY (3 Models)' : 'LOAD_FAILED'),
            error_message: aiLoaded ? null : (currentDeviceRole === 'terminal'
                ? `ยังไม่ได้เชื่อมต่อ Master LAN (${masterLanIp}:${masterLanPort})`
                : 'โหลดโมเดล AI บนหน้าแท็บเล็ตไม่สำเร็จ')
        },
        {
            code: 'LED_LIGHT',
            name: 'Relay ไฟ LED ส่องสว่างช่องถ่ายรูป (D7)',
            type: 'actuator',
            status: 'ok',
            last_val: localStorage.getItem('kiosk_led_on') === 'true' ? 'ON (Active Session)' : 'OFF (Standby)',
            error_message: null
        }
    ];

    const defaultStatus = (typeof currentMember !== 'undefined' && currentMember) ? 'active' : 'idle';
    $.post(KIOSK_API.syncStatus, {
        kiosk_id: localStorage.getItem('kiosk_id') || 'KIOSK-001',
        slot_id: currentSlotId,
        role_mode: currentDeviceRole,
        kiosk_fulled: hasLiveSensorReading ? (isBinFull || !binSensorOk) : false,
        kiosk_stucked: hasLiveSensorReading ? !isServoHomeEffective : false,
        bin_distance_cm: (hasLiveSensorReading && binDistCm !== null && !isNaN(binDistCm) && binDistCm >= 0) ? binDistCm : null,
        bin_fill_percent: hasLiveSensorReading ? binFillPct : 0,
        status: statusOverride || defaultStatus,
        sensors: sensors
    }).done((res) => {
        if (res && res.remote_config) {
            applyRemoteKioskConfig(res.remote_config, true);
        }
    });
}

function resetHardwareLock() {
    localStorage.setItem('kiosk_bin_full', 'false');
    localStorage.setItem('kiosk_servo_home', 'true');
    localStorage.setItem('kiosk_servo_limit_enabled', 'false');
    localStorage.setItem('kiosk_top_limit_triggered', 'true');
    localStorage.setItem('kiosk_bottom_limit_triggered', 'true');
    localStorage.setItem('kiosk_bin_sensor_ok', 'true');
    localStorage.setItem('kiosk_chute_sensor_ok', 'true');
    localStorage.setItem('kiosk_bin_sensor_simulated', 'false');
    localStorage.setItem('kiosk_chute_sensor_simulated', 'false');
    localStorage.setItem('kiosk_chute_jammed', 'false');
    localStorage.removeItem('kiosk_chute_distance_cm');
    localStorage.setItem('kiosk_led_on', 'false');
    localStorage.setItem('kiosk_ultrasonic_active', 'false');
    checkHardwareStatusFromLocalStorage();
    sendWsCommand({ cmd: 'RESET_HOME' });
    sendWsCommand({ cmd: 'CHECK_BIN_LEVEL' });
}

// ============================================================================
// 4. ระบบประหยัดพลังงานหน้าจอ (ไม่มีการใช้งานเกิน 5 นาที ลดความสว่างเหลือ 20%)
//    รองรับทั้ง:
//    - Fully Kiosk Browser (fully.setScreenBrightness: 0-255) -> ลดไฟ Backlight จอ LCD จริง
//    - Cordova / Capacitor Brightness Plugin (0.0 - 1.0) -> ลดไฟ Backlight จอ LCD จริง
//    - Android WebView JavascriptInterface (AndroidKiosk.setBrightness)
//    - Screen Wake Lock API + หยุด Video Track ของกล้องชั่วคราว + CSS Overlay
// ============================================================================
let screenWakeLock = null;

async function requestScreenWakeLock(enable) {
    if (!('wakeLock' in navigator)) return;
    try {
        if (enable && !screenWakeLock) {
            screenWakeLock = await navigator.wakeLock.request('screen');
            screenWakeLock.addEventListener('release', () => {
                screenWakeLock = null;
            });
        } else if (!enable && screenWakeLock) {
            await screenWakeLock.release();
            screenWakeLock = null;
        }
    } catch (e) {
        // Browser อาจไม่อนุญาตหากแท็บไม่ได้โฟกัส
    }
}

/**
 * สั่งปรับความสว่างหลอดไฟ Backlight หน้าจอ Smartphone จริง (percent: 20 หรือ 80)
 */
function setHardwareScreenBrightness(percent) {
    const normalized = Math.max(0.05, Math.min(1.0, percent / 100)); // 0.05 - 1.00
    const byteVal = Math.round(normalized * 255); // 0 - 255 (20% = 51, 80% = 204)
    let hardwareDriverUsed = [];

    // 1. Fully Kiosk Browser (Android Kiosk มาตรฐาน)
    if (typeof window.fully !== 'undefined' && typeof window.fully.setScreenBrightness === 'function') {
        try {
            window.fully.setScreenBrightness(byteVal);
            hardwareDriverUsed.push(`FullyKiosk(${byteVal}/255)`);
        } catch (e) {}
    }

    // 2. Cordova / Ionic / Capacitor Brightness Plugin (Hybrid App)
    if (window.cordova && window.cordova.plugins && window.cordova.plugins.brightness) {
        try {
            window.cordova.plugins.brightness.setBrightness(normalized, () => {}, () => {});
            hardwareDriverUsed.push(`CordovaBrightness(${normalized})`);
        } catch (e) {}
    }

    // 3. Capacitor Community Screen Brightness
    if (window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.ScreenBrightness) {
        try {
            window.Capacitor.Plugins.ScreenBrightness.setBrightness({ brightness: normalized });
            hardwareDriverUsed.push(`CapacitorBrightness(${normalized})`);
        } catch (e) {}
    }

    // 4. Custom Android WebView Bridge (กรณีเขียน WebView ห่อเอง)
    if (typeof window.AndroidKiosk !== 'undefined' && typeof window.AndroidKiosk.setBrightness === 'function') {
        try {
            window.AndroidKiosk.setBrightness(percent);
            hardwareDriverUsed.push(`AndroidWebView(${percent}%)`);
        } catch (e) {}
    }

    $('#lbl-brightness').text(`${percent}%` + (hardwareDriverUsed.length ? ' (HW)' : ''));
    return hardwareDriverUsed;
}

function toggleCameraTracksForPowerSave(enable) {
    const video = document.getElementById('kiosk-video');
    if (video && video.srcObject) {
        video.srcObject.getVideoTracks().forEach(track => {
            track.enabled = enable;
        });
    }
}

function initInactivityPowerSaving() {
    // ตั้งค่าเริ่มต้นเมื่อเข้าใช้งาน: ความสว่าง 80% + ขอ WakeLock ไม่ให้จอดับระหว่างใช้งาน
    setHardwareScreenBrightness(80);
    requestScreenWakeLock(true);

    const resetTimer = () => {
        if ($('#power-save-overlay').is(':visible')) {
            wakeScreenUp();
        }
        clearTimeout(idleTimer);
        idleTimer = setTimeout(enterScreenPowerSaveMode, idleLimitMs);
    };

    $(document).on('click touchstart keydown', resetTimer);
    idleTimer = setTimeout(enterScreenPowerSaveMode, idleLimitMs);
}

function enterScreenPowerSaveMode() {
    // 1. สั่งลดความสว่างไฟ Backlight หน้าจอ LCD จริงเหลือ 20% (51/255)
    const drivers = setHardwareScreenBrightness(20);

    // 2. พักการอ่านเฟรมกล้องชั่วคราวและปล่อย WakeLock เพื่อลดการใช้พลังงาน CPU/Camera
    toggleCameraTracksForPowerSave(false);
    requestScreenWakeLock(false);

    // 3. แสดงหน้าจอพักสีดำ (แตะเพื่อปลุกกลับเป็น 80%)
    $('#power-save-overlay').css('display', 'flex');

    const driverInfo = drivers.length > 0 ? `ผ่านฮาร์ดแวร์ [${drivers.join(', ')}]` : `(โหมด Browser CSS + พักกล้อง)`;
    const mins = Math.max(1, Math.round(idleLimitMs / 60000));
    logConsole(`🌙 ไม่มีการใช้งานเกิน ${mins} นาที -> ลดความสว่างหน้าจอเหลือ 20% ${driverInfo}`, 'warn');
}

function wakeScreenUp() {
    // 1. สั่งเพิ่มความสว่างไฟ Backlight หน้าจอ LCD จริงเป็น 80% (204/255)
    const drivers = setHardwareScreenBrightness(80);

    // 2. เปิดเฟรมกล้องกลับมาทำงานต่อ และขอ WakeLock หน้าจอ
    toggleCameraTracksForPowerSave(true);
    requestScreenWakeLock(true);

    // 3. ซ่อน Overlay พักหน้าจอ
    $('#power-save-overlay').hide();

    const driverInfo = drivers.length > 0 ? `ผ่านฮาร์ดแวร์ [${drivers.join(', ')}]` : `(โหมด Browser CSS + เปิดกล้อง)`;
    logConsole(`☀️ ผู้ใช้แตะหน้าจอ -> ปรับความสว่างหน้าจอเป็น 80% ${driverInfo} พร้อมใช้งาน`, 'info');
}

// ============================================================================
// 5. ตรวจสอบแบตเตอรี่ Smartphone (< 20% สั่งเปิด Relay ชาร์จ, >= 90% สั่งปิด Relay)
// ============================================================================
async function initBatteryMonitor() {
    if (!('getBattery' in navigator)) {
        $('#lbl-bat').text('N/A');
        return;
    }
    try {
        const battery = await navigator.getBattery();
        const evaluateBattery = () => {
            const pct = Math.round(battery.level * 100);
            $('#lbl-bat').text(`${pct}%${battery.charging ? ' ⚡' : ''}`);

            if (pct < 20) {
                $('#bat-badge').attr('class', 'status-chip chip-offline');
                logConsole(`🔋 แบตเตอรี่มือถือต่ำกว่า 20% (${pct}%) -> สั่ง NodeMCU เปิด Relay ชาร์จไฟ`, 'warn');
                sendWsCommand({ cmd: 'CHARGE_ON', battery: pct });
            } else if (pct >= 90) {
                $('#bat-badge').attr('class', 'status-chip chip-online');
                logConsole(`🔋 แบตเตอรี่มือถือ >= 90% (${pct}%) -> สั่ง NodeMCU ปิด Relay ชาร์จไฟ`, 'info');
                sendWsCommand({ cmd: 'CHARGE_OFF', battery: pct });
            }
        };

        evaluateBattery();
        battery.addEventListener('levelchange', evaluateBattery);
        battery.addEventListener('chargingchange', evaluateBattery);
    } catch (e) {
        console.warn('Battery API error:', e);
    }
}

// ============================================================================
// 6. การเชื่อมต่อ WebSocket ระหว่าง Smartphone กับ NodeMCU ESP8266
// ============================================================================
let wsConnectTimeout = null;
let wsTryFallbackIp = false;

function scheduleWsReconnect() {
    if (wsReconnectTimer) return;
    wsReconnectTimer = setTimeout(() => {
        wsReconnectTimer = null;
        if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) {
            return;
        }
        const primaryUrl = $('#cfg-ws-url').val().trim() || 'ws://192.168.1.50:81';
        const lastIp = localStorage.getItem('kiosk_last_ip') || '';
        let targetUrl = primaryUrl;
        if (wsTryFallbackIp && lastIp && primaryUrl.includes('kiosk.local')) {
            targetUrl = `ws://${lastIp}:81`;
        }
        wsTryFallbackIp = !wsTryFallbackIp;
        connectNodeMcuWebSocket(targetUrl);
    }, 3000);
}

function connectNodeMcuWebSocket(overrideUrl = null) {
    if (wsReconnectTimer) {
        clearTimeout(wsReconnectTimer);
        wsReconnectTimer = null;
    }
    if (wsConnectTimeout) {
        clearTimeout(wsConnectTimeout);
        wsConnectTimeout = null;
    }

    const url = (overrideUrl || $('#cfg-ws-url').val().trim() || 'ws://192.168.1.50:81').trim();
    if (ws) {
        try {
            ws.onopen = null;
            ws.onmessage = null;
            ws.onerror = null;
            ws.onclose = null;
            ws.close();
        } catch (e) {}
    }

    $('#ws-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-arrow-repeat"></i> WS: กำลังเชื่อมต่อ...');
    logConsole(`🔌 กำลังเชื่อมต่อ WebSocket ไปที่ NodeMCU (${url})...`, 'info');
    try {
        const socket = new WebSocket(url);
        ws = socket;

        wsConnectTimeout = setTimeout(() => {
            if (ws === socket && socket.readyState === WebSocket.CONNECTING) {
                logConsole(`⏱️ เชื่อมต่อ ${url} เกิน 5 วินาที -> กำลังลองเชื่อมต่อใหม่...`, 'warn');
                try { socket.close(); } catch (e) {}
                scheduleWsReconnect();
            }
        }, 5000);

        socket.onopen = () => {
            if (wsConnectTimeout) {
                clearTimeout(wsConnectTimeout);
                wsConnectTimeout = null;
            }
            wsTryFallbackIp = false;
            hasLiveSensorReading = false;
            $('#ws-badge').attr('class', 'status-chip chip-online').html('<i class="bi bi-wifi"></i> WS: เชื่อมต่อ NodeMCU แล้ว');
            checkHardwareStatusFromLocalStorage();
            logConsole(`✅ เชื่อมต่อ WebSocket กับ NodeMCU สำเร็จ (${url}) -> สั่งตั้งค่าและวัด Sensor จริงทันที`, 'rx');
            pushUltrasonicConfigToNodeMcu();
            // หากอยู่หน้าแรก (ยังไม่ได้ Login) ให้สั่ง RESET_HOME เพื่อปิดไฟ LED, คืน Servo 0° และวัด Ultrasonic ถังทันที
            // หากอยู่ในรอบใช้งานของ User (WS reconnect ระหว่างใช้งาน) ให้วัดเฉพาะถังโดยไม่ตัดไฟ LED
            if (!currentMember) {
                sendWsCommand({ cmd: 'RESET_HOME' });
            } else {
                sendWsCommand({ cmd: 'CHECK_BIN_LEVEL' });
            }
        };

        socket.onmessage = (event) => {
            logConsole(`📩 [จาก NodeMCU]: ${event.data}`, 'rx');
            try {
                const payload = JSON.parse(event.data);
                handleNodeMcuMessage(payload);
            } catch (err) {
                handleNodeMcuTextMessage(event.data.trim());
            }
        };

        socket.onerror = () => {
            if (ws !== socket) return;
            hasLiveSensorReading = false;
            if (pendingLiveSensorResolver) {
                pendingLiveSensorResolver(false);
                pendingLiveSensorResolver = null;
            }
            $('#ws-badge').attr('class', 'status-chip chip-warn').html('<i class="bi bi-exclamation-circle"></i> WS: กำลังลองเชื่อมใหม่...');
            checkHardwareStatusFromLocalStorage();
        };

        socket.onclose = () => {
            if (ws !== socket) return;
            if (wsConnectTimeout) {
                clearTimeout(wsConnectTimeout);
                wsConnectTimeout = null;
            }
            hasLiveSensorReading = false;
            if (pendingLiveSensorResolver) {
                pendingLiveSensorResolver(false);
                pendingLiveSensorResolver = null;
            }
            $('#ws-badge').attr('class', 'status-chip chip-offline').html('<i class="bi bi-wifi-off"></i> WS: หลุด/ลองเชื่อมใหม่อัตโนมัติ');
            checkHardwareStatusFromLocalStorage();
            scheduleWsReconnect();
        };
    } catch (err) {
        logConsole(`⚠️ WebSocket Error: ${err.message}`, 'error');
        scheduleWsReconnect();
    }
}

function sendWsCommand(payload) {
    const jsonStr = JSON.stringify(payload);
    logConsole(`📤 [ส่งไป NodeMCU]: ${jsonStr}`, 'tx');
    if (ws && ws.readyState === WebSocket.OPEN) {
        ws.send(jsonStr);
    }
}

// จัดการข้อความ JSON ที่ส่งมาจาก NodeMCU ESP8266 ตาม Flow
function handleNodeMcuMessage(data) {
    if (data.ip && data.ip !== '0.0.0.0') {
        localStorage.setItem('kiosk_last_ip', String(data.ip));
        $('#ws-badge').attr('title', `NodeMCU IP: ${data.ip}`);
    }
    // 1. อัปเดตค่าสถานะ Sensor & Ultrasonic ลง localStorage
    if (typeof data.bin_full !== 'undefined') {
        localStorage.setItem('kiosk_bin_full', data.bin_full ? 'true' : 'false');
    }
    if (typeof data.bin_distance_cm !== 'undefined') {
        localStorage.setItem('kiosk_bin_distance_cm', String(data.bin_distance_cm));
    }
    if (typeof data.bin_fill_percent !== 'undefined') {
        localStorage.setItem('kiosk_bin_fill_percent', String(data.bin_fill_percent));
    }
    if (typeof data.bin_sensor_ok !== 'undefined') {
        localStorage.setItem('kiosk_bin_sensor_ok', data.bin_sensor_ok ? 'true' : 'false');
    }
    if (typeof data.bin_sensor_simulated !== 'undefined') {
        localStorage.setItem('kiosk_bin_sensor_simulated', data.bin_sensor_simulated ? 'true' : 'false');
    }
    if (typeof data.chute_sensor_ok !== 'undefined') {
        localStorage.setItem('kiosk_chute_sensor_ok', data.chute_sensor_ok ? 'true' : 'false');
    }
    if (typeof data.chute_sensor_simulated !== 'undefined') {
        localStorage.setItem('kiosk_chute_sensor_simulated', data.chute_sensor_simulated ? 'true' : 'false');
    }
    if (typeof data.chute_jammed !== 'undefined') {
        localStorage.setItem('kiosk_chute_jammed', data.chute_jammed ? 'true' : 'false');
    } else if (data.event === 'NODEMCU_READY' || data.event === 'NEXT_BOTTLE_READY') {
        localStorage.setItem('kiosk_chute_jammed', 'false');
    }
    if (typeof data.chute_distance_cm !== 'undefined') {
        localStorage.setItem('kiosk_chute_distance_cm', String(data.chute_distance_cm));
    } else if (typeof data.distance_cm !== 'undefined') {
        localStorage.setItem('kiosk_chute_distance_cm', String(data.distance_cm));
    }
    if (typeof data.ultrasonic_active !== 'undefined') {
        localStorage.setItem('kiosk_ultrasonic_active', data.ultrasonic_active ? 'true' : 'false');
    }
    if (typeof data.servo_home !== 'undefined') {
        localStorage.setItem('kiosk_servo_home', data.servo_home ? 'true' : 'false');
    }
    if (typeof data.led_on !== 'undefined') {
        localStorage.setItem('kiosk_led_on', data.led_on ? 'true' : 'false');
    }
    if (typeof data.servo_limit_enabled !== 'undefined') {
        localStorage.setItem('kiosk_servo_limit_enabled', data.servo_limit_enabled ? 'true' : 'false');
    }
    if (typeof data.top_limit_triggered !== 'undefined') {
        localStorage.setItem('kiosk_top_limit_triggered', data.top_limit_triggered ? 'true' : 'false');
    }
    if (typeof data.bottom_limit_triggered !== 'undefined') {
        localStorage.setItem('kiosk_bottom_limit_triggered', data.bottom_limit_triggered ? 'true' : 'false');
    }
    if (typeof data.top_servo !== 'undefined') {
        localStorage.setItem('kiosk_top_servo', String(data.top_servo));
    }
    if (typeof data.bottom_servo !== 'undefined') {
        localStorage.setItem('kiosk_bottom_servo', String(data.bottom_servo));
    }

    const hasTelemetryFields = typeof data.bin_distance_cm !== 'undefined'
        || typeof data.bin_full !== 'undefined'
        || typeof data.chute_sensor_ok !== 'undefined'
        || typeof data.chute_distance_cm !== 'undefined'
        || typeof data.chute_jammed !== 'undefined'
        || typeof data.led_on !== 'undefined'
        || typeof data.servo_home !== 'undefined';

    if (hasTelemetryFields) {
        hasLiveSensorReading = true;
        updateStatusBadgesUI();
    }

    if (data.event === 'SENSOR_STATUS' || data.event === 'BIN_STATUS' || data.event === 'CONFIG_ACK') {
        if (!currentMember) {
            checkHardwareStatusFromLocalStorage();
        } else {
            updateStatusBadgesUI();
        }
        syncFullKioskTelemetryToServer();
        if (pendingLiveSensorResolver && (data.event === 'BIN_STATUS' || data.event === 'SENSOR_STATUS' || data.measured_live)) {
            const resolve = pendingLiveSensorResolver;
            pendingLiveSensorResolver = null;
            resolve(true);
        }
    }

    // 2. เมื่อ NodeMCU เปิดฝาบน 0->60 องศา + เปิดไฟ LED + เปิด Ultrasonic เสร็จแล้ว
    if (data.event === 'NODEMCU_READY') {
        updateStepStatus('พร้อมรับขวด! กรุณาหย่อนขวดลงในช่อง', 'ฝาด้านบนเปิด (60°) + ไฟ LED สว่าง + Ultrasonic กำลังวัดระยะ (< 13 cm)', false);
        speakThai('กรุณาหย่อนขวด');
    }

    // 3. เมื่อ Ultrasonic วัดระยะได้น้อยกว่า 13 cm และ NodeMCU ปิดฝาบน 60->0 องศาแล้ว
    if (data.event === 'OBJECT_DETECTED') {
        const dist = data.distance_cm || 10;
        logConsole(`🎯 Ultrasonic วัดระยะได้ ${dist} cm (< 13 cm) & ปิดฝาบน (60°->0°) แล้ว -> เริ่มถ่ายภาพวิเคราะห์ขวด`, 'rx');
        triggerCaptureAndAnalyzeBottle();
    }

    // 4. เมื่อ NodeMCU เปิด-ปิดช่องหย่อนขวดด้านล่าง (0->70->0 องศา) และเปิดฝาบนรอบถัดไปเสร็จแล้ว
    if (data.event === 'NEXT_BOTTLE_READY') {
        pendingDropGroupKey = null;
        isProcessingObject = false;
        if (Swal.isVisible()) Swal.close();
        updateStepStatus('หย่อนขวดถัดไปได้เลย หรือกดปุ่มบันทึกข้อมูล', 'NodeMCU เปิดฝาบนและเริ่มวัดระยะ Ultrasonic รอบถัดไปแล้ว', false, 'info');
        speakThai('หย่อนขวดถัดไป');
    }

    // 4.5 เมื่อตรวจพบถังเก็บขวดเต็มระหว่างรอบใช้งาน (BIN_FULL_MID_SESSION) -> ตัดจบรอเจ้าหน้าที่ & บันทึกขวดก่อนหน้า
    if (data.event === 'BIN_FULL_MID_SESSION') {
        pendingDropGroupKey = null; // ขวดใบล่าสุดตกลงถังเรียบร้อยแล้วจึงเช็กเจอถังเต็ม
        localStorage.setItem('kiosk_bin_full', 'true');
        updateStatusBadgesUI();
        const binDistText = typeof data.bin_distance_cm !== 'undefined' && data.bin_distance_cm >= 0
            ? `${Number(data.bin_distance_cm).toFixed(1)} cm (${data.bin_fill_percent || 100}%)`
            : 'เต็ม 100%';
        logConsole(`🛑 [BIN_FULL_MID_SESSION] ถังเก็บขวดเต็มระหว่างใช้งาน (${binDistText}) -> ตัดจบรอบและพา User บันทึกขวดที่หย่อนแล้ว`, 'error');

        if (currentMember) {
            handleMidSessionHardwareAbort({
                title: 'ถังเก็บขวดเต็มแล้ว!',
                statusDesc: `ตรวจพบถังเก็บขวดเต็ม (${binDistText}) — หยุดรับขวดเพิ่มเพื่อรอเจ้าหน้าที่`,
                htmlMessage: `ขณะนี้ถังเก็บขวดเต็มแล้ว (<b>${binDistText}</b>)<br>ระบบได้หยุดรับขวดเพิ่มเพื่อรอเจ้าหน้าที่มาเคลียร์ถัง`,
                speechText: 'ถังเก็บขวดเต็มแล้ว ระบบจะบันทึกข้อมูลขวดที่หย่อนก่อนหน้านี้ และหยุดใช้งานชั่วคราวค่ะ'
            });
        } else {
            checkHardwareStatusFromLocalStorage();
        }
    }

    // 4.6 เมื่อตรวจพบขวด/วัตถุติดค้างในช่องหย่อนระหว่างปล่อยขวด (CHUTE_JAMMED) -> หักใบที่ค้างออก + ตัดจบรอเจ้าหน้าที่ & บันทึกขวดก่อนหน้า
    if (data.event === 'CHUTE_JAMMED') {
        const jamDist = typeof data.distance_cm !== 'undefined' && data.distance_cm >= 0 ? `${Number(data.distance_cm).toFixed(1)} cm` : 'ตรวจพบสิ่งกีดขวาง';
        logConsole(`🛑 [CHUTE_JAMMED] พบวัตถุติดค้าง (${jamDist}) -> เปิด Servo ล่างค้างที่ 70° และตัดจบรอเจ้าหน้าที่`, 'error');

        if (currentMember) {
            const rolledBackLabel = rollbackPendingUnconfirmedDropItem();
            const rollbackNote = rolledBackLabel
                ? `<br><span class="text-danger small">(ไม่นับรายการที่ติดค้างล่าสุด: <b>${rolledBackLabel}</b> และคงเฉพาะขวดที่หย่อนสำเร็จก่อนหน้า)</span>`
                : '';
            handleMidSessionHardwareAbort({
                title: 'พบขวด/วัตถุติดค้างในช่องหย่อน!',
                statusDesc: `เปิดฝาล่างค้างที่ 70° (${jamDist}) เพื่อป้องกัน Servo พัง — หยุดรับขวดรอเจ้าหน้าที่`,
                htmlMessage: `Ultrasonic ตรวจพบวัตถุติดค้าง (<b>${jamDist}</b>) ระบบได้หยุดปิดฝาเพื่อความปลอดภัยของเครื่อง${rollbackNote}`,
                speechText: 'พบวัตถุติดค้างในช่องหย่อน ระบบจะบันทึกข้อมูลขวดที่หย่อนก่อนหน้านี้ และรอเจ้าหน้าที่มาแก้ไขค่ะ'
            });
        } else {
            checkHardwareStatusFromLocalStorage();
        }
    }

    // 5. เมื่อ Logout/END_SESSION -> NodeMCU วัดระดับถังด้วย Ultrasonic แล้วส่ง SLEEP_ACK กลับมาตรวจล็อกหน้าแรก + ซิงก์ Server
    if (data.event === 'SLEEP_ACK') {
        const distText = typeof data.bin_distance_cm !== 'undefined' && data.bin_distance_cm >= 0
            ? ` (Ultrasonic ถัง: ${Number(data.bin_distance_cm).toFixed(1)}cm / ${data.bin_fill_percent || 0}%)`
            : '';
        logConsole(`💤 NodeMCU ปิดเซนเซอร์ทุกตัว เข้าสู่โหมดประหยัดพลังงาน${distText}`, 'rx');
        const shouldShowLockPopup = !currentMember && !midSessionAbortInProgress;
        const isHealthyAfterSleep = checkHardwareStatusFromLocalStorage(shouldShowLockPopup);
        syncFullKioskTelemetryToServer(isHealthyAfterSleep ? 'idle' : 'maintenance');
    }
}

function handleNodeMcuTextMessage(text) {
    if (text === 'NODEMCU_READY') handleNodeMcuMessage({ event: 'NODEMCU_READY' });
    else if (text === 'OBJECT_DETECTED') handleNodeMcuMessage({ event: 'OBJECT_DETECTED' });
    else if (text === 'NEXT_BOTTLE_READY') handleNodeMcuMessage({ event: 'NEXT_BOTTLE_READY' });
}

// ============================================================================
// 7. LOGIN สมาชิกด้วยเบอร์โทรศัพท์ & เริ่มต้นสั่ง NodeMCU + เปิดกล้องหน้า
// ============================================================================
function numpadPress(d) {
    const cur = $('#phone-input').val();
    if (cur.length < 10) $('#phone-input').val(cur + d);
}
function numpadClear() { $('#phone-input').val(''); }
function numpadBack() {
    const cur = $('#phone-input').val();
    $('#phone-input').val(cur.slice(0, -1));
}

function requestLiveHardwareCheckBeforeLogin(timeoutMs = 2500) {
    return new Promise((resolve) => {
        if (!ws || ws.readyState !== WebSocket.OPEN) {
            resolve(false);
            return;
        }
        if (pendingLiveSensorResolver) {
            pendingLiveSensorResolver(false);
        }
        const timer = setTimeout(() => {
            if (pendingLiveSensorResolver) {
                pendingLiveSensorResolver = null;
                logConsole('⚠️ หมดเวลารอค่าวัดสดจาก Sensor (2.5s) ใช้ค่าล่าสุดที่ได้รับแทน', 'warn');
                resolve(false);
            }
        }, timeoutMs);

        pendingLiveSensorResolver = (ok) => {
            clearTimeout(timer);
            resolve(ok);
        };

        logConsole('📡 สั่ง NodeMCU วัดระดับถังขวดและตรวจองศา Servo จริงก่อนเข้าสู่ระบบ...', 'tx');
        sendWsCommand({ cmd: 'CHECK_BIN_LEVEL' });
    });
}

async function handleMemberLogin() {
    const phone = $('#phone-input').val().trim();
    if (phone.length < 9) {
        Swal.fire('แจ้งเตือน', 'กรุณากรอกเบอร์โทรศัพท์ให้ถูกต้อง', 'warning');
        return;
    }

    $('#btn-login').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>กำลังตรวจวัด Sensor และตรวจสอบสมาชิก...');

    if (ws && ws.readyState === WebSocket.OPEN) {
        await requestLiveHardwareCheckBeforeLogin(2500);
    }

    if (!checkHardwareStatusFromLocalStorage()) {
        $('#btn-login').prop('disabled', false).html('<i class="bi bi-box-arrow-in-right me-1"></i> ตรวจสอบสมาชิก &amp; เริ่มใช้งาน');
        return;
    }

    try {
        console.log('Checking member with phone:', phone);
        const res = await fetch(KIOSK_API.checkMember, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify({ phone })
        });
        const data = await res.json();

        if (res.ok && data.status === 'found') {
            currentMember = data;

            // หากสมาชิกมีรายการแจ้งเตือนจาก Admin เรื่องการหย่อนวัตถุที่ไม่ใช่ขวดในครั้งก่อน ให้แสดง Popup เตือนพร้อมรูปถ่ายก่อนเริ่มใช้งาน
            if (Array.isArray(data.pending_warnings) && data.pending_warnings.length > 0) {
                await showPendingUnknownWarningsModal(data);
            }

            startMemberSessionUI(data);
        } else {
            Swal.fire('ไม่พบสมาชิก', data.message || 'ไม่พบเบอร์โทรศัพท์นี้ในระบบสมาชิก', 'warning');
        }
    } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อ Server เพื่อตรวจสอบสมาชิกได้', 'error');
    } finally {
        $('#btn-login').prop('disabled', false).html('<i class="bi bi-box-arrow-in-right me-1"></i> ตรวจสอบสมาชิก & เริ่มใช้งาน');
    }
}

async function showPendingUnknownWarningsModal(member) {
    const warnings = member.pending_warnings || [];
    if (warnings.length === 0) return;

    speakThai('แจ้งเตือนจากผู้ดูแลระบบ พบการหย่อนวัตถุที่ไม่ใช่ขวดในครั้งก่อน กรุณาตรวจสอบรายละเอียดบนหน้าจอค่ะ');
    logConsole(`⚠️ แสดงการแจ้งเตือนผู้ใช้ (${warnings.length} รายการ) เรื่องหย่อนวัตถุที่ไม่ใช่ขวดจากการตรวจสอบของ Admin`, 'warn');

    let itemsHtml = warnings.map((w, i) => `
        <div class="d-flex align-items-center gap-3 p-2 mb-2 rounded-3 border bg-light text-start">
            ${w.image_url ? `<img src="${w.image_url}" style="width:68px;height:68px;object-fit:cover;border-radius:10px;background:#000;flex-shrink:0;">` : ''}
            <div class="small">
                <div class="fw-bold text-danger">${i + 1}. บิล ${w.trans_no} (${w.created_at_th})</div>
                <div class="text-dark">${w.admin_note}</div>
            </div>
        </div>
    `).join('');

    await Swal.fire({
        icon: 'warning',
        title: '⚠️ แจ้งเตือนจากการใช้งานครั้งก่อน',
        html: `
            <div class="text-start">
                <div class="alert alert-danger py-2 px-3 small mb-2">
                    ผู้ดูแลระบบตรวจสอบพบวัตถุที่ <b>ไม่ใช่ขวดพลาสติกที่กำหนด</b> จากการหย่อนครั้งก่อน (ประวัติถูกเตือนสะสม: <b>${member.total_rejected_count || warnings.length}</b> ครั้ง)
                </div>
                <div style="max-height: 240px; overflow-y: auto;">
                    ${itemsHtml}
                </div>
            </div>
        `,
        confirmButtonColor: '#d97706',
        confirmButtonText: 'รับทราบ จะหย่อนเฉพาะขวดที่กำหนด',
        allowOutsideClick: false
    });

    try {
        await fetch(KIOSK_API.acknowledgeWarnings, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify({
                user_id: member.user_id,
                warning_ids: warnings.map(w => w.id)
            })
        });
    } catch (e) {
        console.warn('Acknowledge warning error:', e);
    }
}

async function startMemberSessionUI(member) {
    sessionItems = [];
    pendingDropGroupKey = null;
    midSessionAbortInProgress = false;
    renderSessionTable();

    $('#member-name').text(member.name);
    $('#member-phone').text('เบอร์โทร: ' + member.phone);
    $('#member-old-points').text(member.points || 0);

    $('#panel-login').addClass('d-none');
    $('#panel-session').removeClass('d-none');
    sendTerminalHeartbeatToMaster();

    // 1. เปิดกล้องหน้า Smartphone เตรียมพร้อม
    await startFrontCamera();

    // 2. ส่ง WebSocket บอกให้ NodeMCU เริ่มทำงาน:
    //    - เปิดฝาด้านบน 0° -> 60°
    //    - สั่ง Relay เปิดไฟ LED
    //    - สั่ง Ultrasonic Sensor วัดระยะทำงาน
    updateStepStatus('กำลังสั่ง NodeMCU เปิดฝาด้านบน (0° -> 60°)...', 'เปิดไฟ LED ส่องสว่าง และเริ่มวัดระยะด้วย Ultrasonic Sensor', true);
    sendWsCommand({ cmd: 'START_SESSION', user_id: member.user_id });

    // กรณีทดสอบโดยไม่ได้ต่อบอร์ดจริง ให้จำลองสัญญาณตอบกลับอัตโนมัติใน 1.2 วินาที
    if (!ws || ws.readyState !== WebSocket.OPEN) {
        setTimeout(() => {
            handleNodeMcuMessage({ event: 'NODEMCU_READY' });
        }, 1200);
    }
}

function updateStepStatus(title, desc, showSpinner = true, alertType = 'info') {
    $('#step-indicator')
        .removeClass('alert-info alert-danger alert-warning alert-success')
        .addClass(`alert-${alertType}`);
    $('#step-title').text(title);
    $('#step-desc').text(desc);
    if (showSpinner) $('#step-spinner').show();
    else $('#step-spinner').hide();
}

// เปิดกล้องหน้า Smartphone (facingMode: 'user') ตาม Flow PDF
async function startFrontCamera() {
    try {
        const video = document.getElementById('kiosk-video');
        if (video.srcObject) {
            video.srcObject.getTracks().forEach(t => t.stop());
        }
        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });
        } catch (frontErr) {
            stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        }
        video.srcObject = stream;
        await video.play();
        logConsole('📷 เปิดกล้องหน้า Smartphone พร้อมตรวจจับวัตถุในกรอบ Zone Area Ref', 'info');
    } catch (err) {
        logConsole('⚠️ ไม่สามารถเปิดกล้องได้ (ใช้ภาพจำลองในการทดสอบ): ' + err.message, 'warn');
    }
}

// ============================================================================
// 8. IMAGE PROCESSING & AI CLASSIFICATION PIPELINE (ตาม Flow PDF)
//    - Ultrasonic < 13cm -> ปิดฝาบน 60°->0° -> ส่ง WS บอก Smartphone ให้ถ่ายรูป
//    - Crop เฉพาะพื้นที่ในเส้นกรอบ (Zone Area Ref) เพื่อตัดพื้นหลังที่ไม่จำเป็นออก
//    - ส่งให้ models/n_4Cu6X1N/ เช็กว่าเป็นขวดหรือไม่
//    - ถ้าไม่เป็นขวด -> กำหนด type = 'unknown'
//    - ถ้าเป็นขวด -> Image Processing หาขอบขวด ตีกรอบสี่เหลี่ยมวัดกว้าง×ยาวเทียบกับ Zone Area Ref
//    - หาส่วนด้านบนของขวด Crop หัวขวด ส่งให้ models/-P-FF13LN/ ตรวจว่ามีฝาหรือไม่มีฝา
//    - คำนวณราคาและคะแนนจาก localStorage (kp_tbank_items_pricepoint type=tbox)
//    - แสดงในตาราง และส่ง WS บอก NodeMCU ว่าประมวลผลเสร็จแล้ว (เปิดฝาล่าง 0°->70° delay 300ms -> ปิด 70°->0° delay 300ms)
// ============================================================================
function simulateUltrasonicObjectDetected() {
    if ($('#panel-session').hasClass('d-none') && !hasUploadedTestImage) {
        Swal.fire('คำแนะนำ', 'กรุณากด "ตรวจสอบสมาชิก & เริ่มใช้งาน" หรือกดปุ่ม "อัปโหลดรูปขวดทดสอบ" ก่อนจำลองการตรวจจับขวดครับ', 'info');
        return;
    }
    isProcessingObject = false;
    if (ws && ws.readyState === WebSocket.OPEN && !$('#panel-session').hasClass('d-none')) {
        // ส่งให้ ESP8266 จริงทำขั้นตอนปิดฝาบน (60° -> 0°) และยิง OBJECT_DETECTED กลับมาทาง WS
        sendWsCommand({ cmd: 'SIMULATE_DETECT', distance_cm: 9.5 });
    } else {
        handleNodeMcuMessage({ event: 'OBJECT_DETECTED', distance_cm: 9.5 });
    }
}

async function triggerCaptureAndAnalyzeBottle() {
    if (isProcessingObject) return;
    isProcessingObject = true;

    updateStepStatus('ตรวจพบวัตถุ (< 13 cm)! กำลังถ่ายภาพและวิเคราะห์ AI...', 'ฝาด้านบนปิดแล้ว (60° -> 0°) กำลัง Crop ภาพในเส้นกรอบ Zone Area Ref', true);
    speakThai('กำลังประมวลผล')

    const zoneCanvas = document.getElementById('canvas-zone-crop');
    const headCanvas = document.getElementById('canvas-head-crop');

    // โหมดกล้องจริงใช้ Multi-Frame Voting (3 เฟรม ห่างกัน 100ms) เพื่อเฉลี่ยค่าความมั่นใจและลดโอกาสพลาดจากภาพเบลอ/แสงวูบวาบ
    // โหมดอัปโหลดรูปทดสอบใช้ 1 เฟรม
    const totalFrames = hasUploadedTestImage ? 1 : 3;
    const capturedFrames = [];
    let lastBbox = null;

    for (let f = 0; f < totalFrames; f++) {
        if (f > 0) {
            await new Promise(resolve => setTimeout(resolve, 100));
        }
        const padInfo = cropVideoToZoneCanvas(zoneCanvas);
        const bbox = detectBottleBoundingBoxAndCropHead(zoneCanvas, headCanvas, padInfo);
        lastBbox = bbox;
        capturedFrames.push({
            main_image: bbox.cleanNormalizedBase64,
            head_image: headCanvas.toDataURL('image/jpeg', 0.85)
        });
    }

    const bbox = lastBbox;
    const cleanSnapshot224Base64 = bbox.cleanNormalizedBase64;

    // 3. ส่งเข้าคิวประมวลผล AI (Master รันผ่าน FIFO Queue ในเครื่อง / Terminal ส่งผ่าน LAN HTTP POST ไปที่ Master)
    let mainLabel = 'PET_600';
    let mainProb = 0.96;
    let capLabel = 'มีฝา (With Cap)';
    let capProb = 0.95;

    if (currentDeviceRole === 'terminal') {
        const requestId = `S${currentSlotId}-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`;
        const classifyUrl = `http://${masterLanIp}:${masterLanPort}/api/lan/classify`;
        updateStepStatus('ส่งภาพไปยังเครื่อง Master เพื่อวิเคราะห์ AI...', `กำลังรอผลจาก Master (${masterLanIp}) สำหรับช่อง #${currentSlotId}`, true);
        logConsole(`📤 [Terminal #${currentSlotId}] ส่ง ${capturedFrames.length} เฟรมไปประมวลผลที่ Master (${classifyUrl}, req=${requestId})`, 'tx');

        try {
            const ctrl = new AbortController();
            const timeoutId = setTimeout(() => ctrl.abort(), 10000);
            const masterRes = await fetch(classifyUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                signal: ctrl.signal,
                body: JSON.stringify({
                    request_id: requestId,
                    kiosk_id: localStorage.getItem('kiosk_id') || 'KIOSK-001',
                    slot_id: currentSlotId,
                    frames: capturedFrames,
                    width_ratio: bbox.widthRatio,
                    height_ratio: bbox.heightRatio,
                    orientation_text: bbox.orientationText || ''
                })
            });
            clearTimeout(timeoutId);
            const masterJson = await masterRes.json();
            if (!masterRes.ok || !masterJson.success) {
                throw new Error(masterJson.error || `HTTP ${masterRes.status}`);
            }
            mainLabel = masterJson.main_label || mainLabel;
            mainProb = typeof masterJson.main_prob === 'number' ? masterJson.main_prob : mainProb;
            capLabel = masterJson.cap_label || capLabel;
            capProb = typeof masterJson.cap_prob === 'number' ? masterJson.cap_prob : capProb;
            logConsole(`📥 [Terminal #${currentSlotId}] ได้รับผลจาก Master: ${mainLabel} (${Math.round(mainProb * 100)}%) | ฝา: ${capLabel}`, 'rx');
        } catch (lanErr) {
            logConsole(`❌ [Terminal #${currentSlotId}] เชื่อมต่อ Master AI ไม่สำเร็จ (${lanErr.message}) -> บันทึกเป็น Unknown เพื่อความปลอดภัย`, 'error');
            mainLabel = 'unknown_master_offline';
            mainProb = 0.0;
        }
    } else {
        const masterResult = await enqueueAiClassificationTask(() => classifyFramesOnMaster({ frames: capturedFrames }));
        mainLabel = masterResult.mainLabel;
        mainProb = masterResult.mainProb;
        capLabel = masterResult.capLabel;
        capProb = masterResult.capProb;
        renderMultiSlotMonitor();
    }

    const probPct = Math.round(mainProb * 100);
    const orientBadge = bbox.orientationText ? ` <span class="badge bg-info-subtle text-info">${bbox.orientationText}</span>` : '';
    const frameTag = totalFrames > 1 ? ` <span class="badge bg-secondary-subtle text-secondary">${totalFrames} เฟรม</span>` : '';
    $('#res-model-main').html(`${mainLabel} (${probPct}%)${orientBadge}${frameTag}`);

    // ตรวจสอบว่าเป็นขวดหรือไม่เป็นขวด
    const lowerLabel = mainLabel.toLowerCase();
    const isNotBottle = lowerLabel.includes('unknown') ||
                        lowerLabel.includes('not') ||
                        lowerLabel.includes('background') ||
                        lowerLabel.includes('other') ||
                        probPct < 60;

    let itemRecord = null;
    const snapshotBase64 = cleanSnapshot224Base64;

    if (isNotBottle) {
        // กรณี "ไม่เป็นขวด" -> กำหนด type เป็น Unknown
        $('#res-dimension').text('-');
        $('#res-model-cap').text('-');
        $('#res-pricing').html('<span class="text-danger">ไม่เป็นขวด (กำหนด type = Unknown)</span>');

        itemRecord = {
            type: 'unknown',
            label: mainLabel,
            cap_label: '-',
            size_text: 'Unknown',
            confidence: probPct,
            qty: 1,
            price: 0,
            point: 0,
            image: snapshotBase64
        };
        logConsole(`⚠️ AI ตรวจพบว่าไม่เป็นขวด (${mainLabel} ${probPct}%) -> กำหนด type เป็น Unknown (บันทึกภาพ 224x224 พื้นหลังดำ)`, 'warn');
    } else {
        // กรณี "เป็นขวด":
        const widthRatioPct = Math.round(bbox.widthRatio * 100);
        const heightRatioPct = Math.round(bbox.heightRatio * 100);
        const estimatedSize = estimateBottleSizeFromRatio(bbox.heightRatio, mainLabel);
        $('#res-dimension').text(`กว้าง ${widthRatioPct}% × ยาว ${heightRatioPct}% (${estimatedSize})`);

        // 4. สรุปผลตรวจฝาขวดจาก Master
        const capProbPct = Math.round(capProb * 100);
        $('#res-model-cap').text(`${capLabel} (${capProbPct}%)`);
        if (capProbPct < 65) {
            logConsole(`⚠️ ความมั่นใจการตรวจฝาขวดค่อนข้างต่ำ (${capLabel} ${capProbPct}%) แนะนำเก็บภาพนี้ไป Train เพิ่ม`, 'warn');
        }

        // 5. คำนวณราคาและคะแนนจาก localStorage items (kp_tbank_items_pricepoint type=tbox)
        const matchedPricing = lookupPriceAndPointFromLocalStorage(mainLabel, capLabel, estimatedSize);
        $('#res-pricing').text(`${matchedPricing.item_name} | ${matchedPricing.price.toFixed(2)} บาท | +${matchedPricing.point} แต้ม`);

        const capSnapshotBase64 = headCanvas.toDataURL('image/jpeg', 0.85);

        itemRecord = {
            type: 'bottle',
            item_id: matchedPricing.item_id,
            pricepoint_id: matchedPricing.pricepoint_id,
            unit_id: matchedPricing.unit_id,
            main_label: mainLabel,
            label: `${matchedPricing.item_name} (${estimatedSize})`,
            cap_label: capLabel,
            size_text: estimatedSize,
            confidence: probPct,
            qty: 1,
            price: matchedPricing.price,
            point: matchedPricing.point,
            ef_value: matchedPricing.ef_value,
            image: snapshotBase64,
            cap_image: capSnapshotBase64
        };
        logConsole(`✅ ขวดผ่านการคัดแยก: ${itemRecord.label} [${capLabel}] -> ราคา ${itemRecord.price} บาท, +${itemRecord.point} แต้ม`, 'rx');
    }

    // 6. แสดงข้อมูลการคำนวณในตารางให้ User เห็นที่หน้าจอ (หากเป็นขวดประเภท/ขนาด/ฝาเดียวกัน ให้รวมจำนวนในแถวเดียว)
    const groupKey = itemRecord.type === 'bottle'
        ? `bottle__${itemRecord.item_id}__${itemRecord.pricepoint_id}__${itemRecord.label}__${itemRecord.cap_label}`
        : `unknown__${itemRecord.label}`;
    itemRecord.group_key = groupKey;
    itemRecord.images = [snapshotBase64];
    itemRecord.cap_images = itemRecord.cap_image ? [itemRecord.cap_image] : [];

    const existingItem = sessionItems.find(it => it.group_key === groupKey);
    if (existingItem) {
        existingItem.qty += 1;
        existingItem.confidence = probPct;
        existingItem.image = snapshotBase64;
        if (!Array.isArray(existingItem.images)) {
            existingItem.images = [];
        }
        existingItem.images.push(snapshotBase64);
        if (itemRecord.cap_image) {
            if (!Array.isArray(existingItem.cap_images)) {
                existingItem.cap_images = [];
            }
            existingItem.cap_image = itemRecord.cap_image;
            existingItem.cap_images.push(itemRecord.cap_image);
        }
    } else {
        sessionItems.push(itemRecord);
    }
    renderSessionTable();

    // 7. ส่ง WebSocket แจ้ง NodeMCU ว่าประมวลผลเรียบร้อย:
    //    - ให้ NodeMCU เปิดช่องหย่อนขวดด้านล่าง 0° -> 70° รอขวดตกลงถัง แล้วปิด 70° -> 0°
    //    - เปิดฝาด้านบน และสั่ง Ultrasonic ทำงานเพื่อรับขวดถัดไป
    pendingDropGroupKey = currentMember ? groupKey : null;
    updateStepStatus('ประมวลผลเสร็จสิ้น! กำลังสั่งเปิดช่องหย่อนขวดด้านล่าง (0° -> 70° -> 0°)', 'รอขวดตกลงถังเก็บ และเปิดฝาด้านบนสำหรับขวดถัดไป', true);
    sendWsCommand({
        cmd: 'PROCESS_DONE',
        result_type: itemRecord.type,
        label: itemRecord.label
    });

    // หากไม่ได้ต่อบอร์ดจริง ให้จำลองจังหวะ Servo ล่างเปิด-ปิด (300ms + 300ms) แล้วพร้อมรับขวดถัดไป
    if (!ws || ws.readyState !== WebSocket.OPEN) {
        setTimeout(() => {
            handleNodeMcuMessage({ event: 'NEXT_BOTTLE_READY' });
        }, 900);
    }
}

// Crop ภาพจาก Video หรือรูปที่อัปโหลดทดสอบ เฉพาะในเส้นกรอบ Zone Area Ref แล้วปรับขนาดเป็น 224x224 px
// โดยคำนวณพิกัดตามภาพที่แสดงจริงบนหน้าจอ (Rendered Stage Box) ขวดจึงไม่ถูกตัดแหว่งเมื่อใช้ object-fit: contain/cover
function cropVideoToZoneCanvas(targetCanvas) {
    const TARGET_SIZE = 224;
    targetCanvas.width = TARGET_SIZE;
    targetCanvas.height = TARGET_SIZE;

    const stage = document.getElementById('camera-stage');
    const video = document.getElementById('kiosk-video');
    const testImg = document.getElementById('kiosk-test-image');
    const ctx = targetCanvas.getContext('2d');
    const zoneCfg = JSON.parse(localStorage.getItem('kiosk_zone_ref') || '{"x":20,"y":12,"w":60,"h":76}');

    // 1. ถมพื้นหลังสีดำสนิท (#000000) ขนาด 224x224 px
    ctx.fillStyle = '#000000';
    ctx.fillRect(0, 0, TARGET_SIZE, TARGET_SIZE);

    const stageRect = stage ? stage.getBoundingClientRect() : { width: 480, height: 360 };
    const stageW = stageRect.width || 480;
    const stageH = stageRect.height || 360;

    // 2. สร้าง Stage Snapshot Canvas ที่จำลองการแสดงผลบนหน้าจอจริง (รวมขอบดำของ object-fit: contain หรือการซูมของ cover)
    const stageCanvas = document.createElement('canvas');
    stageCanvas.width = Math.round(stageW);
    stageCanvas.height = Math.round(stageH);
    const sCtx = stageCanvas.getContext('2d');
    sCtx.fillStyle = '#000000';
    sCtx.fillRect(0, 0, stageCanvas.width, stageCanvas.height);

    let hasMedia = false;

    if (hasUploadedTestImage && testImg && testImg.naturalWidth > 0 && testImg.naturalHeight > 0) {
        // จำลอง object-fit: contain ของ #kiosk-test-image บน Stage
        const scale = Math.min(stageCanvas.width / testImg.naturalWidth, stageCanvas.height / testImg.naturalHeight);
        const rw = testImg.naturalWidth * scale;
        const rh = testImg.naturalHeight * scale;
        const rx = (stageCanvas.width - rw) / 2;
        const ry = (stageCanvas.height - rh) / 2;
        sCtx.drawImage(testImg, 0, 0, testImg.naturalWidth, testImg.naturalHeight, rx, ry, rw, rh);
        hasMedia = true;
    } else if (video && video.videoWidth > 0 && video.videoHeight > 0) {
        // จำลอง object-fit: cover ของ #kiosk-video บน Stage
        const scale = Math.max(stageCanvas.width / video.videoWidth, stageCanvas.height / video.videoHeight);
        const rw = video.videoWidth * scale;
        const rh = video.videoHeight * scale;
        const rx = (stageCanvas.width - rw) / 2;
        const ry = (stageCanvas.height - rh) / 2;
        sCtx.drawImage(video, 0, 0, video.videoWidth, video.videoHeight, rx, ry, rw, rh);
        hasMedia = true;
    }

    if (hasMedia) {
        // 3. ตัด (Crop) เฉพาะพื้นที่ในเส้นกรอบสีเขียว Zone Area Ref บน Stage
        const sx = (zoneCfg.x / 100) * stageCanvas.width;
        const sy = (zoneCfg.y / 100) * stageCanvas.height;
        const sw = (zoneCfg.w / 100) * stageCanvas.width;
        const sh = (zoneCfg.h / 100) * stageCanvas.height;

        // 4. ย่อลงใน 224x224 โดยรักษาสัดส่วนเดิม (Preserve Aspect Ratio) และเติมพื้นหลังสีดำ
        const fitScale = Math.min(TARGET_SIZE / sw, TARGET_SIZE / sh);
        const drawW = Math.round(sw * fitScale);
        const drawH = Math.round(sh * fitScale);
        const offsetX = Math.round((TARGET_SIZE - drawW) / 2);
        const offsetY = Math.round((TARGET_SIZE - drawH) / 2);

        ctx.drawImage(stageCanvas, sx, sy, sw, sh, offsetX, offsetY, drawW, drawH);
        return { offsetX, offsetY, drawW, drawH };
    } else {
        // กรณีทดสอบบนเครื่องที่ไม่มีเว็บแคมและไม่ได้อัปโหลดรูป ให้วาดภาพขวดจำลองตรงกลางพื้นหลังสีดำ 224x224
        const offsetX = 42, offsetY = 12, drawW = 140, drawH = 200;
        ctx.fillStyle = '#2563eb';
        ctx.fillRect(92, 24, 40, 22);
        ctx.fillStyle = '#bae6fd';
        ctx.fillRect(74, 46, 76, 152);
        return { offsetX, offsetY, drawW, drawH };
    }
}

// ใช้ Image Processing + Connected Component Labeling (CCL / Flood-Fill Blob Filtering) + PCA:
// 1. แยกก้อนวัตถุ (Blobs) ทั้งหมดออกจากกัน เพื่อแยก "ก้อนขวดหลัก" ออกจาก "ก้อน Noise / แสงสะท้อนที่ขอบ"
// 2. ลบ Noise (พิกเซลทุกก้อนที่ไม่ใช่ก้อนขวดหลัก) ออกเป็นสีดำสนิท (#000000) เพื่อไม่ให้รบกวน PCA และ AI
// 3. หาจุดศูนย์ถ่วง (Centroid) และมุมเอียงของแกนขวด (Tilt Angle θ) เฉพาะจาก "ก้อนขวดหลัก" เท่านั้น
// 4. หมุนดัดขวดที่เอียงให้กลับมาตั้งฉากกับแนวดิ่ง (Deskew) และเช็กความกว้างส่วนบนเทียบกับส่วนล่างเพื่อพลิกกลับหัว 180° อัตโนมัติ
// 5. ตีกรอบสี่เหลี่ยมวัดขนาดขวด และตัดส่วนหัวขวด (30% บน) ลงใน 224x224 พื้นหลังสีดำส่งให้ Model 3 ตรวจฝาขวด
function detectBottleBoundingBoxAndCropHead(zoneCanvas, headCanvas, padInfo) {
    const TARGET_SIZE = 224;
    headCanvas.width = TARGET_SIZE;
    headCanvas.height = TARGET_SIZE;

    const ctx = zoneCanvas.getContext('2d');
    const w = zoneCanvas.width;
    const h = zoneCanvas.height;

    // ฟังก์ชันค้นหาก้อนขวดหลัก (Main Bottle Blob) ด้วย Connected Components (BFS) พร้อมลบ Noise ทิ้ง
    const analyzeBottleGeometryAndRemoveNoise = (canvasObj, eraseNoiseOnCanvas = true) => {
        const cCtx = canvasObj.getContext('2d');
        const imgDataObj = cCtx.getImageData(0, 0, w, h);
        const pixels = imgDataObj.data;

        const bgR = pixels[0], bgG = pixels[1], bgB = pixels[2];
        const threshold = 38;

        // 1. สร้าง Binary Mask (1 = พิกเซลวัตถุ/แสงสะท้อน, 0 = พื้นหลัง)
        const mask = new Uint8Array(w * h);
        for (let y = 2; y < h - 2; y++) {
            for (let x = 2; x < w - 2; x++) {
                const pIdx = y * w + x;
                const idx = pIdx * 4;
                const diff = Math.abs(pixels[idx] - bgR) +
                             Math.abs(pixels[idx + 1] - bgG) +
                             Math.abs(pixels[idx + 2] - bgB);
                if (diff > threshold) {
                    mask[pIdx] = 1;
                }
            }
        }

        // 2. Connected Component Labeling (8-Connectivity BFS) แยกวัตถุออกเป็นก้อนๆ (Blobs)
        const labels = new Int32Array(w * h);
        const blobs = [];
        let currentLabel = 0;
        const queue = new Int32Array(w * h);

        // ขอบเขตของกรอบ Zone Area Ref จริงภายใน 224x224
        const innerMinX = padInfo ? padInfo.offsetX : 0;
        const innerMaxX = padInfo ? (padInfo.offsetX + padInfo.drawW) : w;
        const innerMinY = padInfo ? padInfo.offsetY : 0;
        const innerMaxY = padInfo ? (padInfo.offsetY + padInfo.drawH) : h;
        const centerX = (innerMinX + innerMaxX) / 2;
        const centerY = (innerMinY + innerMaxY) / 2;

        for (let y = 2; y < h - 2; y++) {
            for (let x = 2; x < w - 2; x++) {
                const startIdx = y * w + x;
                if (mask[startIdx] === 1 && labels[startIdx] === 0) {
                    currentLabel++;
                    let qHead = 0, qTail = 0;
                    queue[qTail++] = startIdx;
                    labels[startIdx] = currentLabel;

                    let bMinX = x, bMaxX = x, bMinY = y, bMaxY = y;
                    let bSumX = 0, bSumY = 0, bCount = 0;

                    while (qHead < qTail) {
                        const curr = queue[qHead++];
                        const cy = Math.floor(curr / w);
                        const cx = curr - cy * w;

                        if (cx < bMinX) bMinX = cx;
                        if (cx > bMaxX) bMaxX = cx;
                        if (cy < bMinY) bMinY = cy;
                        if (cy > bMaxY) bMaxY = cy;
                        bSumX += cx;
                        bSumY += cy;
                        bCount++;

                        // ตรวจสอบพิกเซลรอบข้าง 8 ทิศทาง (เชื่อมช่องว่างเล็กๆ 1-2 px บนฉลากขวดได้ด้วย)
                        for (let dy = -2; dy <= 2; dy++) {
                            const ny = cy + dy;
                            if (ny < 2 || ny >= h - 2) continue;
                            for (let dx = -2; dx <= 2; dx++) {
                                if (dx === 0 && dy === 0) continue;
                                const nx = cx + dx;
                                if (nx < 2 || nx >= w - 2) continue;
                                const nIdx = ny * w + nx;
                                if (mask[nIdx] === 1 && labels[nIdx] === 0) {
                                    labels[nIdx] = currentLabel;
                                    queue[qTail++] = nIdx;
                                }
                            }
                        }
                    }

                    const bCx = bSumX / bCount;
                    const bCy = bSumY / bCount;
                    const bW = Math.max(1, bMaxX - bMinX);
                    const bH = Math.max(1, bMaxY - bMinY);

                    // ตรวจว่าก้อนนี้เป็นแถบแสงสะท้อนที่ติดขอบซ้าย/ขวาของกรอบหรือไม่
                    const touchesLeftEdge = Math.abs(bMinX - innerMinX) <= 6 && bW < (innerMaxX - innerMinX) * 0.22;
                    const touchesRightEdge = Math.abs(bMaxX - innerMaxX) <= 6 && bW < (innerMaxX - innerMinX) * 0.22;
                    const distFromCenter = Math.hypot(bCx - centerX, bCy - centerY);

                    // ให้คะแนนก้อนที่เป็นขวดหลัก: พื้นที่ใหญ่ + อยู่ใกล้กลางกรอบ + ไม่ใช่แถบผอมติดขอบ
                    let score = bCount / (1 + (distFromCenter / 80));
                    if (touchesLeftEdge || touchesRightEdge) {
                        score *= 0.15; // ลดคะแนนแถบแสงสะท้อนที่ติดขอบกรอบ
                    }

                    blobs.push({
                        label: currentLabel,
                        count: bCount,
                        minX: bMinX, maxX: bMaxX, minY: bMinY, maxY: bMaxY,
                        cx: bCx, cy: bCy,
                        score
                    });
                }
            }
        }

        // คัดเลือกก้อนที่มีขนาดอย่างน้อย 40 พิกเซล และมีคะแนนสูงสุดเป็น "ก้อนขวดหลัก"
        const validBlobs = blobs.filter(b => b.count >= 40).sort((a, b) => b.score - a.score);
        if (validBlobs.length === 0) {
            return {
                found: false,
                minX: 56, minY: 22, maxX: 168, maxY: 202,
                boxW: 112, boxH: 180,
                cx: w / 2, cy: h / 2,
                deskewDeg: 0,
                topAvgWidth: 100, bottomAvgWidth: 100,
                removedNoiseCount: 0
            };
        }

        const mainBlob = validBlobs[0];
        const mainLabelId = mainBlob.label;
        const removedNoiseBlobs = blobs.length - 1;

        // 3. ลบ Noise (พิกเซลที่ไม่ใช่ก้อนขวดหลัก) ออกเป็นสีดำสนิท (#000000) และเก็บพิกเซลเฉพาะก้อนขวดหลัก
        let minX = w, minY = h, maxX = 0, maxY = 0;
        let sumX = 0, sumY = 0, count = 0;
        const fgPoints = [];
        const rowSpans = {};

        for (let y = 0; y < h; y++) {
            let rowMinX = w, rowMaxX = 0, rowHits = 0;
            for (let x = 0; x < w; x++) {
                const pIdx = y * w + x;
                if (labels[pIdx] === mainLabelId) {
                    if (x < minX) minX = x;
                    if (x > maxX) maxX = x;
                    if (y < minY) minY = y;
                    if (y > maxY) maxY = y;
                    if (x < rowMinX) rowMinX = x;
                    if (x > rowMaxX) rowMaxX = x;

                    sumX += x;
                    sumY += y;
                    count++;
                    rowHits++;
                    fgPoints.push({ x, y });
                } else if (eraseNoiseOnCanvas && mask[pIdx] === 1) {
                    // ถมสีดำทับก้อน Noise / แสงสะท้อนที่ไม่ได้เชื่อมต่อกับขวดหลัก
                    const idx = pIdx * 4;
                    pixels[idx] = 0;
                    pixels[idx + 1] = 0;
                    pixels[idx + 2] = 0;
                }
            }
            if (rowHits >= 2) {
                rowSpans[y] = rowMaxX - rowMinX;
            }
        }

        if (eraseNoiseOnCanvas && removedNoiseBlobs > 0) {
            cCtx.putImageData(imgDataObj, 0, 0);
        }

        const cx = sumX / count;
        const cy = sumY / count;

        // 4. คำนวณ Central Moments (mu20, mu02, mu11) เฉพาะจากพิกเซลของก้อนขวดหลักเท่านั้น
        let mu20 = 0, mu02 = 0, mu11 = 0;
        for (let i = 0; i < fgPoints.length; i++) {
            const dx = fgPoints[i].x - cx;
            const dy = fgPoints[i].y - cy;
            mu20 += dx * dx;
            mu02 += dy * dy;
            mu11 += dx * dy;
        }

        const thetaRad = 0.5 * Math.atan2(2 * mu11, mu20 - mu02);
        const thetaDeg = (thetaRad * 180) / Math.PI;

        let deskewDeg = 0;
        if (thetaDeg >= 0) {
            deskewDeg = 90 - thetaDeg;
        } else {
            deskewDeg = -90 - thetaDeg;
        }

        const boxW = Math.max(16, maxX - minX);
        const boxH = Math.max(20, maxY - minY);

        // คำนวณความกว้างเฉลี่ยช่วงบน (4% - 30% จากยอดขวด) เทียบกับช่วงล่าง (70% - 96% จากยอดขวด)
        const topStart = minY + Math.round(boxH * 0.04);
        const topEnd   = minY + Math.round(boxH * 0.30);
        const botStart = minY + Math.round(boxH * 0.70);
        const botEnd   = minY + Math.round(boxH * 0.96);

        let topSum = 0, topCnt = 0, botSum = 0, botCnt = 0;
        for (let y = topStart; y <= topEnd; y++) {
            if (rowSpans[y] !== undefined) { topSum += rowSpans[y]; topCnt++; }
        }
        for (let y = botStart; y <= botEnd; y++) {
            if (rowSpans[y] !== undefined) { botSum += rowSpans[y]; botCnt++; }
        }

        const topAvgWidth = topCnt > 0 ? (topSum / topCnt) : boxW;
        const bottomAvgWidth = botCnt > 0 ? (botSum / botCnt) : boxW;

        return {
            found: true,
            minX, minY, maxX, maxY, boxW, boxH,
            cx, cy,
            deskewDeg,
            topAvgWidth, bottomAvgWidth,
            removedNoiseCount: removedNoiseBlobs
        };
    };

    // 1. คัดแยกก้อนขวดหลัก + ลบ Noise แสงสะท้อนรอบนอกทิ้ง + คำนวณมุมเอียงของขวดจริง
    let geom = analyzeBottleGeometryAndRemoveNoise(zoneCanvas, true);
    let appliedActions = [];

    if (geom.removedNoiseCount > 0) {
        appliedActions.push(`ตัด Noise ${geom.removedNoiseCount} จุด`);
    }

    // 2. หากก้อนขวดหลักเอียงเกิน 4 องศา ให้หมุนดัดขวดให้ตั้งดิ่งตรงกลางภาพ 224x224
    if (geom.found && Math.abs(geom.deskewDeg) > 4.0) {
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = w;
        tempCanvas.height = h;
        tempCanvas.getContext('2d').drawImage(zoneCanvas, 0, 0);

        ctx.fillStyle = '#000000';
        ctx.fillRect(0, 0, w, h);
        ctx.save();
        ctx.translate(w / 2, h / 2);
        ctx.rotate((geom.deskewDeg * Math.PI) / 180);
        ctx.translate(-geom.cx, -geom.cy);
        ctx.drawImage(tempCanvas, 0, 0);
        ctx.restore();

        appliedActions.push(`ดัดขวดเอียง ${Math.round(geom.deskewDeg)}°`);

        // วิเคราะห์รูปทรงขวดใหม่อีกครั้งหลังจากดัดขวดให้ตั้งตรงแล้ว
        geom = analyzeBottleGeometryAndRemoveNoise(zoneCanvas, false);
    }

    // 3. เมื่อขวดตั้งดิ่งแล้ว ตรวจว่าขวดกลับหัวอยู่หรือไม่ (ถ้าช่วงล่างแคบกว่าช่วงบน แสดงว่าคอขวดอยู่ด้านล่าง)
    if (geom.found && geom.bottomAvgWidth < geom.topAvgWidth * 0.90) {
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = w;
        tempCanvas.height = h;
        tempCanvas.getContext('2d').drawImage(zoneCanvas, 0, 0);

        ctx.fillStyle = '#000000';
        ctx.fillRect(0, 0, w, h);
        ctx.save();
        ctx.translate(w / 2, h / 2);
        ctx.rotate(Math.PI); // หมุน 180 องศา
        ctx.translate(-geom.cx, -geom.cy);
        ctx.drawImage(tempCanvas, 0, 0);
        ctx.restore();

        appliedActions.push('พลิกกลับหัว 180°');

        // วิเคราะห์ Bounding Box รอบสุดท้ายหลังพลิกหัวขวดขึ้นด้านบนแล้ว
        geom = analyzeBottleGeometryAndRemoveNoise(zoneCanvas, false);
    }

    const orientationText = appliedActions.length > 0 ? appliedActions.join(' + ') : 'ตั้งตรงปกติ';
    if (appliedActions.length > 0) {
        logConsole(`🧹 จัดการภาพขวดอัตโนมัติ: ${orientationText} (คอขวดกว้าง ${Math.round(geom.topAvgWidth)}px / ก้นขวดกว้าง ${Math.round(geom.bottomAvgWidth)}px)`, 'info');
    }

    // 4. สร้าง Canvas สะอาด 224x224 ที่ลบ Noise แล้วและขวดตั้งตรงหันหัวขึ้นแล้ว (ไม่มีเส้นกรอบวาดทับ) สำหรับส่งให้ Model 1 และบันทึกขึ้น Server
    const cleanNormalizedCanvas = document.createElement('canvas');
    cleanNormalizedCanvas.width = TARGET_SIZE;
    cleanNormalizedCanvas.height = TARGET_SIZE;
    cleanNormalizedCanvas.getContext('2d').drawImage(zoneCanvas, 0, 0);
    const cleanNormalizedBase64 = cleanNormalizedCanvas.toDataURL('image/jpeg', 0.90);

    const { minX, minY, boxW, boxH } = geom;

    // 5. Image Processing หาตำแหน่งจุดบนสุดของฝาขวด/ปากขวด (capTopY, neckCenterX) ก่อนทำ Tight Close-up Crop (1:1 เฉพาะฝา + แหวนคอขวด)
    const headSize = Math.max(26, Math.min(TARGET_SIZE, Math.round(boxH * 0.17)));
    let neckCenterX = minX + (boxW / 2);
    let capTopY = minY;
    let capSolidRatio = 0;

    try {
        const probeH = Math.max(12, Math.round(boxH * 0.22));
        const probeData = cleanNormalizedCanvas.getContext('2d').getImageData(minX, minY, boxW, probeH).data;
        const tlIdx = 0;
        const trIdx = (boxW - 1) * 4;
        const bgR = (probeData[tlIdx] + probeData[trIdx]) / 2;
        const bgG = (probeData[tlIdx + 1] + probeData[trIdx + 1]) / 2;
        const bgB = (probeData[tlIdx + 2] + probeData[trIdx + 2]) / 2;

        let foundTop = false;
        let topBandSumX = 0, topBandCount = 0;
        let solidPixels = 0, totalBandPixels = 0;
        const capBandHeight = Math.max(8, Math.round(boxH * 0.08));

        for (let py = 0; py < probeH; py++) {
            let rowMinX = boxW, rowMaxX = -1, rowFg = 0;
            for (let px = 0; px < boxW; px++) {
                const idx = (py * boxW + px) * 4;
                const r = probeData[idx], g = probeData[idx + 1], b = probeData[idx + 2];
                const diff = Math.abs(r - bgR) + Math.abs(g - bgG) + Math.abs(b - bgB);
                if (diff > 55) {
                    rowFg++;
                    if (px < rowMinX) rowMinX = px;
                    if (px > rowMaxX) rowMaxX = px;
                }
            }
            if (!foundTop && rowFg >= 6) {
                foundTop = true;
                capTopY = minY + py;
            }
            if (foundTop && (minY + py) < (capTopY + capBandHeight) && rowFg >= 4) {
                topBandSumX += (minX + (rowMinX + rowMaxX) / 2);
                topBandCount++;
                const spanW = Math.max(1, rowMaxX - rowMinX + 1);
                solidPixels += rowFg;
                totalBandPixels += spanW;
            }
        }

        if (topBandCount > 0) {
            const detectedX = topBandSumX / topBandCount;
            neckCenterX = Math.max(minX + boxW * 0.30, Math.min(minX + boxW * 0.70, detectedX));
        }
        if (totalBandPixels > 0) {
            capSolidRatio = +(solidPixels / totalBandPixels).toFixed(2);
        }
    } catch (e) {}

    // เว้นระยะด้านบนของฝาขวดเล็กน้อย (8%) เพื่อให้ตัวฝา + แหวนคอขวดเต็มกรอบ 224x224 พอดี
    const topMarginSrc = Math.round(headSize * 0.08);
    const idealSrcX = Math.round(neckCenterX - (headSize / 2));
    const idealSrcY = capTopY - topMarginSrc;

    const srcX = Math.max(0, Math.min(TARGET_SIZE - 1, idealSrcX));
    const srcY = Math.max(0, Math.min(TARGET_SIZE - 1, idealSrcY));
    const srcRight = Math.min(TARGET_SIZE, idealSrcX + headSize);
    const srcBottom = Math.min(TARGET_SIZE, idealSrcY + headSize);
    const srcW = Math.max(1, srcRight - srcX);
    const srcH = Math.max(1, srcBottom - srcY);

    const scaleToHead = TARGET_SIZE / headSize;
    const dstX = Math.round((srcX - idealSrcX) * scaleToHead);
    const dstY = Math.round((srcY - idealSrcY) * scaleToHead);
    const dstW = Math.round(srcW * scaleToHead);
    const dstH = Math.round(srcH * scaleToHead);

    const headCtx = headCanvas.getContext('2d');
    headCtx.fillStyle = '#000000';
    headCtx.fillRect(0, 0, TARGET_SIZE, TARGET_SIZE);
    headCtx.drawImage(cleanNormalizedCanvas, srcX, srcY, srcW, srcH, dstX, dstY, dstW, dstH);

    // 6. วาดเส้นตีกรอบสี่เหลี่ยมสีส้มรอบตัวขวด และกรอบสีแดงรอบปากขวด/ฝาขวด (1:1) บน zoneCanvas ให้เห็นผลลัพธ์ชัดเจน
    ctx.strokeStyle = '#f59e0b';
    ctx.lineWidth = 2;
    ctx.strokeRect(minX, minY, boxW, boxH);

    ctx.strokeStyle = '#ef4444';
    ctx.lineWidth = 2;
    ctx.strokeRect(srcX, srcY, srcW, srcH);

    const refW = padInfo ? padInfo.drawW : w;
    const refH = padInfo ? padInfo.drawH : h;

    return {
        widthRatio: Math.min(1, +(boxW / refW).toFixed(2)),
        heightRatio: Math.min(1, +(boxH / refH).toFixed(2)),
        cleanNormalizedCanvas,
        cleanNormalizedBase64,
        orientationText
    };
}

function estimateBottleSizeFromRatio(heightRatio, label) {
    if (label.includes('1500')) return '1500 ml';
    if (label.includes('600')) return '600 ml';
    if (label.includes('350') || label.includes('250')) return '350 ml';
    if (heightRatio >= 0.75) return '1500 ml';
    if (heightRatio >= 0.50) return '600 ml';
    return '350 ml';
}

function applyKioskRewardModeBadge(mode) {
    const labels = {
        both: 'นโยบายตู้: ให้เงิน + แต้ม',
        cash_only: 'นโยบายตู้: ให้เฉพาะเงิน',
        points_only: 'นโยบายตู้: ให้เฉพาะแต้ม'
    };
    $('#kiosk-reward-mode-badge').text(labels[mode] || labels.both);
}

function applyRewardModeValues(priceVal, pointVal, mode) {
    if (mode === 'cash_only') return { price: priceVal, point: 0 };
    if (mode === 'points_only') return { price: 0, point: pointVal };
    return { price: priceVal, point: pointVal };
}

// คำนวณราคาและคะแนนจาก localStorage (kp_tbank_items_pricepoint where type == 'tbox')
function lookupPriceAndPointFromLocalStorage(mainLabel, capLabel, sizeText) {
    const mode = localStorage.getItem('kiosk_reward_mode') || 'both';
    const items = JSON.parse(localStorage.getItem('kiosk_tbox_items') || '[]')
        .filter(it => !it.type || it.type === 'tbox');
    if (items.length > 0) {
        const lowerMain = (mainLabel || '').toLowerCase();
        const sizeNumMatch = (sizeText || '').match(/\d+/);
        const sizeNum = sizeNumMatch ? sizeNumMatch[0] : '';

        // คัดกรองเฉพาะรายการที่เป็นขวด / PET ก่อน (ถ้ามี)
        const bottleCandidates = items.filter(it => {
            const name = (it.item_name || '').toLowerCase();
            return it.type === 'tbox' || name.includes('ขวด') || name.includes('pet') || name.includes('เพท');
        });
        const pool = bottleCandidates.length > 0 ? bottleCandidates : items;

        // 1. จับคู่ตามขนาดขวด (เช่น 1500, 750, 600, 500, 350)
        let found = null;
        if (sizeNum) {
            found = pool.find(it => (it.item_name || '').includes(sizeNum));
            if (!found && sizeNum === '600') {
                found = pool.find(it => (it.item_name || '').includes('500') || (it.item_name || '').includes('750'));
            }
        }

        // 2. ถ้ายังไม่เจอ ให้จับคู่ตามชื่อคลาสหรือรหัสขยะ
        if (!found) {
            found = pool.find(it =>
                (it.item_code && lowerMain.includes(it.item_code.toLowerCase())) ||
                (it.item_name && it.item_name.toLowerCase().includes(lowerMain))
            );
        }

        // 3. Fallback เป็นขวดรายการแรกในกลุ่ม
        if (!found) found = pool[0];

        const masked = applyRewardModeValues(parseFloat(found.price) || 0, parseInt(found.point) || 0, mode);
        return {
            item_id: found.item_id,
            pricepoint_id: found.pricepoint_id,
            unit_id: found.unit_id || 1,
            item_name: found.item_name || mainLabel,
            price: masked.price,
            point: masked.point,
            ef_value: parseFloat(found.ef_value) || 0.05
        };
    }

    // ค่า Default กรณีฐานข้อมูลยังไม่มีเรท tbox
    const hasCapBonus = !capLabel.toLowerCase().includes('no');
    const maskedDefault = applyRewardModeValues(hasCapBonus ? 0.50 : 0.40, hasCapBonus ? 10 : 8, mode);
    return {
        item_id: 1,
        pricepoint_id: 1,
        unit_id: 1,
        item_name: 'ขวดพลาสติกใส PET',
        price: maskedDefault.price,
        point: maskedDefault.point,
        ef_value: 0.05
    };
}

function renderSessionTable() {
    const tbody = $('#session-items-tbody');
    tbody.empty();

    if (sessionItems.length === 0) {
        tbody.html('<tr id="empty-row"><td colspan="6" class="text-center text-muted py-3">ยังไม่มีรายการหย่อนขวด</td></tr>');
        $('#sum-count').text('0');
        $('#sum-price').text('0.00');
        $('#sum-points').text('0');
        return;
    }

    let bottleCount = 0;
    let totalPrice = 0;
    let totalPoints = 0;

    sessionItems.forEach((item, idx) => {
        const qty = parseInt(item.qty, 10) || 1;
        const rowPrice = item.price * qty;
        const rowPoint = item.point * qty;

        if (item.type === 'bottle') {
            bottleCount += qty;
            totalPrice += rowPrice;
            totalPoints += rowPoint;
        }
        const badge = item.type === 'bottle'
            ? '<span class="badge bg-success-subtle text-success">ขวด</span>'
            : '<span class="badge bg-danger-subtle text-danger">Unknown</span>';

        tbody.prepend(`
            <tr>
                <td>${idx + 1}</td>
                <td>${badge} ${item.label}</td>
                <td><small>${item.cap_label}</small></td>
                <td class="text-center"><span class="badge bg-primary rounded-pill px-2">${qty}</span></td>
                <td class="text-end">${rowPrice.toFixed(2)}</td>
                <td class="text-end fw-bold text-success">+${rowPoint}</td>
            </tr>
        `);
    });

    $('#sum-count').text(bottleCount);
    $('#sum-price').text(totalPrice.toFixed(2));
    $('#sum-points').text(totalPoints);
}

// ============================================================================
// 9. จบการทำงาน: บันทึกข้อมูลไปยัง Server + สั่ง NodeMCU ปิดเซนเซอร์ทุกตัวและเข้าโหมดประหยัดพลังงาน
// ============================================================================
async function finishAndUploadSession() {
    if (sessionItems.length === 0) {
        Swal.fire('ยังไม่มีรายการ', 'กรุณาหย่อนขวดอย่างน้อย 1 ขวด หรือกดยกเลิกเพื่อกลับหน้าแรก', 'warning');
        return;
    }

    $('#btn-save-finish').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>กำลังอัปโหลดข้อมูลไปยัง Server...');

    try {
        const res = await fetch(KIOSK_API.saveTransaction, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            body: JSON.stringify({
                user_id: currentMember ? currentMember.user_id : null,
                phone: currentMember ? currentMember.phone : $('#phone-input').val(),
                kiosk_id: localStorage.getItem('kiosk_id') || 'KIOSK-001',
                slot_id: currentSlotId,
                items: sessionItems
            })
        });

        const data = await res.json();
        if (res.ok && data.success) {
            // ส่ง WebSocket สั่ง NodeMCU ปิดการทำงานของ Sensor ทุกตัว กลับไปยังจุดเริ่มต้น และเข้าโหมดประหยัดพลังงาน
            sendWsCommand({ cmd: 'END_SESSION' });
            speakThai('บันทึกข้อมูลเรียบร้อยแล้ว');

            await Swal.fire({
                icon: 'success',
                title: 'บันทึกข้อมูลเรียบร้อยแล้ว!',
                html: `เลขที่รายการ: <b>${data.trans_no}</b><br>` +
                      `ขวดที่รับเข้า: <b>${data.bottles_saved}</b> ขวด (Unknown: ${data.unknown_saved} ชิ้น)<br>` +
                      `ได้รับเงินสะสม: <b>${parseFloat(data.total_amount).toFixed(2)} บาท</b> | คะแนน: <b>+${data.total_points} แต้ม</b>`,
                confirmButtonText: 'กลับสู่หน้าแรก'
            });

            resetToHomeStandby();
        } else {
            Swal.fire('บันทึกไม่สำเร็จ', data.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'error');
        }
    } catch (err) {
        Swal.fire('ข้อผิดพลาด', 'ไม่สามารถส่งข้อมูลไปยัง Server ได้: ' + err.message, 'error');
    } finally {
        $('#btn-save-finish').prop('disabled', false).html('<i class="bi bi-cloud-arrow-up-fill me-1"></i> ไม่หย่อนขวดแล้ว - กดบันทึกข้อมูล');
    }
}

function rollbackPendingUnconfirmedDropItem() {
    if (!pendingDropGroupKey) return null;
    const key = pendingDropGroupKey;
    pendingDropGroupKey = null;

    const idx = sessionItems.findIndex(it => it.group_key === key);
    if (idx === -1) return null;

    const target = sessionItems[idx];
    const removedLabel = target.label || 'รายการล่าสุด';
    if ((parseInt(target.qty, 10) || 1) > 1) {
        target.qty = (parseInt(target.qty, 10) || 1) - 1;
        if (Array.isArray(target.images) && target.images.length > 0) {
            target.images.pop();
            target.image = target.images[target.images.length - 1] || target.image;
        }
        if (Array.isArray(target.cap_images) && target.cap_images.length > 0) {
            target.cap_images.pop();
            target.cap_image = target.cap_images[target.cap_images.length - 1] || null;
        }
    } else {
        sessionItems.splice(idx, 1);
    }
    renderSessionTable();
    logConsole(`↩️ หักรายการที่ยังตกลงถังไม่สำเร็จออก: ${removedLabel} (เหลือ ${sessionItems.length} กลุ่มรายการก่อนเกิดปัญหา)`, 'warn');
    return removedLabel;
}

async function handleMidSessionHardwareAbort({ title, statusDesc, htmlMessage, speechText }) {
    if (!currentMember || midSessionAbortInProgress) return;
    midSessionAbortInProgress = true;
    isProcessingObject = false;

    updateStepStatus(`⚠️ ${title}`, statusDesc, false, 'danger');
    speakThai(speechText);
    syncFullKioskTelemetryToServer('maintenance');

    const totalItemsBeforeIssue = sessionItems.reduce((sum, it) => sum + (parseInt(it.qty, 10) || 1), 0);

    if (sessionItems.length > 0) {
        await Swal.fire({
            icon: 'warning',
            title: title,
            html: `${htmlMessage}<hr class="my-2">` +
                  `<div class="fw-bold text-primary">รายการที่หย่อนสำเร็จก่อนเกิดปัญหา: ${totalItemsBeforeIssue} ชิ้น</div>` +
                  `<small class="text-muted">กรุณากดปุ่มด้านล่างเพื่อบันทึกข้อมูลและรับเงิน/แต้ม ระบบจะหยุดรับขวดชั่วคราวรอเจ้าหน้าที่มาจัดการ</small>`,
            confirmButtonText: 'บันทึกข้อมูลขวดที่หย่อนแล้ว & จบการใช้งาน',
            confirmButtonColor: '#0d6efd',
            allowOutsideClick: false,
            allowEscapeKey: false
        });
        await finishAndUploadSession();
        if (currentMember) {
            midSessionAbortInProgress = false;
        }
    } else {
        await Swal.fire({
            icon: 'error',
            title: title,
            html: `${htmlMessage}<hr class="my-2">` +
                  `<small class="text-muted">ยังไม่มีรายการขวดที่หย่อนสำเร็จก่อนเกิดปัญหา ระบบจะกลับหน้าแรกและล็อกรอเจ้าหน้าที่มาจัดการ</small>`,
            confirmButtonText: 'รับทราบ (กลับหน้าแรก)',
            confirmButtonColor: '#dc2626',
            allowOutsideClick: false,
            allowEscapeKey: false
        });
        cancelSession();
    }
}

function cancelSession() {
    sendWsCommand({ cmd: 'END_SESSION' });
    resetToHomeStandby();
}

function resetToHomeStandby(sendEndSession = false) {
    if (sendEndSession) {
        sendWsCommand({ cmd: 'END_SESSION' });
    }
    currentMember = null;
    sessionItems = [];
    isProcessingObject = false;
    pendingDropGroupKey = null;
    midSessionAbortInProgress = false;
    $('#panel-session').addClass('d-none');
    $('#panel-login').removeClass('d-none');
    sendTerminalHeartbeatToMaster();
    renderMultiSlotMonitor();
    // แสดงแถบแจ้งเตือนสีแดงและล็อกปุ่ม Login ทันทีหากยังมีความผิดปกติ (ถังเต็ม / ขวดค้าง) รอเจ้าหน้าที่มาจัดการ
    checkHardwareStatusFromLocalStorage(false);
}

// หากปิด/Refresh หน้าเว็บระหว่างที่ User Login ค้างอยู่ ให้สั่ง NodeMCU ปิดไฟ LED และคืน Servo กลับ 0°
window.addEventListener('beforeunload', () => {
    if (currentMember && ws && ws.readyState === WebSocket.OPEN) {
        sendWsCommand({ cmd: 'END_SESSION' });
    }
});
</script>
</body>
</html>
