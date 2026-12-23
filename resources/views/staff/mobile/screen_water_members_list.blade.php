<!-- ส่วนหัว + ปุ่มย้อนกลับไปหน้าเลือกเส้นทาง -->
<div id="waterMembersHeader" class="mobile-sub-header bg-primary text-white p-3 d-flex align-items-center justify-content-between rounded-bottom-4 shadow-sm mb-2">
    <button type="button" onclick="navigateTo('tabwaterRecordScreen')" class="btn btn-sm btn-light rounded-pill px-3 fw-bold">
        ⬅️ เส้นทาง
    </button>
    <div class="text-center">
        <small class="d-block text-white-50" id="currentSubzoneTitle" style="font-size: 0.72rem;"></small>
        <h6 class="fw-bold mb-0 text-white" id="waterMembersHeaderTitle">📝 จดมิเตอร์น้ำ</h6>
    </div>
    <span class="badge bg-white text-primary px-2 py-1 rounded-pill fw-bold" id="progressBadge">0 ราย</span>
</div>

<div class="container px-2" style="max-width: 600px; margin: 0 auto;">
    <!-- แถบสถานะโหมด Online/Offline + คิวรออัปโหลด -->
    <div class="d-flex justify-content-between align-items-center bg-white rounded-3 px-3 py-2 mb-2 shadow-sm border" style="font-size: 12px;">
        <div class="d-flex align-items-center gap-2">
            <span id="membersWorkModeBadge" class="badge bg-primary rounded-pill">🟢 โหมดออนไลน์</span>
            <button type="button" onclick="toggleTabwaterWorkMode()" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" style="font-size: 12px;">สลับโหมด</button>
        </div>
        <button type="button" id="membersBtnSyncQueue" onclick="syncOfflineQueue(false)" class="btn btn-xs btn-success rounded-pill fw-bold px-2 py-1 d-none" style="font-size: 11px;">
            ☁️ อัปโหลด (<span class="offline-queue-count">0</span>)
        </button>
    </div>

    <!-- แถบแจ้งโหมดการทำงาน (แยกสีชัดเจนระหว่าง จดมิเตอร์ vs แก้ไขข้อมูล) -->
    {{-- <div id="waterModeBanner" class="rounded-3 px-3 py-2 mb-3 fw-bold small d-flex align-items-center gap-2 shadow-sm"
        style="background: #e7f1ff; color: #084298; border-left: 5px solid #0d6efd;">
        <span>📝 โหมดจดมิเตอร์ใหม่ — แสดงเฉพาะรายการที่ยังไม่จด (init)</span>
    </div> --}}
    <!-- แถบสถานะเครื่องพิมพ์ -->
    <div id="global_printer_status" class="connect_bluethooth_status mb-3"
        style="background: #fff; padding: 10px 15px; border-radius: 12px; border-left: 5px solid #dc3545; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 6px rgba(0,0,0,0.05); cursor: pointer;">
        <div style="font-size: 13px; font-weight: bold; color: #495057;">
            🖨️ สถานะเครื่องพิมพ์: <span id="lbl_global_printer_name" style="color: #dc3545;">🔴 ยังไม่ได้เชื่อมต่อ (แตะเพื่อเชื่อมต่อ)</span>
        </div>
        <span id="lbl_global_printer_indicator" style="width: 12px; height: 12px; background: #dc3545; border-radius: 50%;"></span>
    </div>

    <!-- Input Fallback สำหรับกล้องถ่ายรูปเมื่ออุปกรณ์ไม่รองรับ Live Stream -->
    <input type="file" id="meterCameraInput" accept="image/*" capture="environment" class="d-none" onchange="handleImageCapture(event)">

    <!-- Search Box + ปุ่ม QR Code -->
    <div class="row g-2 mb-3">
        <div class="col">
            <input type="text" id="searchMemberInput" class="form-control rounded-pill border-0 shadow-sm px-3"
                placeholder="🔍 ค้นหาบ้านเลขที่, ชื่อ หรือเลขมิเตอร์...">
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary rounded-pill shadow-sm px-3 fw-bold" onclick="openQrScannerTabwaterModal()">
                📷 QR
            </button>
        </div>
    </div>

    <!-- Container สำหรับ Render รายการสมาชิก -->
    <div id="membersListContainer" class="row g-2 pb-5">
        <!-- JS จะ Render การ์ดสมาชิกใส่ตรงนี้ -->
    </div>
</div>

<!-- Modal หน้าจอกล้องสแกน QR Code -->
<div class="modal fade" id="qrScannerTabwaterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0">
                <h6 class="modal-title fw-bold">📷 สแกน QR Code มิเตอร์/สมาชิก</h6>
                <button type="button" class="btn-close" onclick="closeQrScannerTabwaterModal()"></button>
            </div>
            <div class="modal-body p-3 text-center">
                <div id="qr-reader" style="width: 100%; max-width: 400px; margin: 0 auto;"></div>
                <small class="text-muted d-block mt-2">ส่องกล้องไปที่ QR Code บนป้ายมิเตอร์ หรือการ์ดสมาชิก</small>
            </div>
        </div>
    </div>
</div>

<!-- Modal สำหรับกรอก/บันทึกเลขมิเตอร์ -->
<div class="modal fade" id="recordMeterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div id="recordMeterModalHeader" class="modal-header bg-primary text-white border-0">
                <h6 id="recordMeterModalTitle" class="modal-title fw-bold text-white mb-0">📝 บันทึกเลขมิเตอร์น้ำ</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label text-muted small mb-0">ชื่อสมาชิก</label>
                    <h5 class="fw-bold text-dark mb-0" id="modalMeterUserName">-</h5>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-12">
                        <label class="form-label text-muted small mb-1">เลขจดครั้งก่อน</label>
                        <input type="text" id="modalLastMeterInput" class="form-control bg-light fw-bold" readonly>
                    </div>
                </div>

                <div class="mb-3 text-center">
                    <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                        <label class="form-label fw-bold text-primary small mb-0">เลขจดครั้งนี้ *</label>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" id="btnToggleMeterInputMode" class="btn btn-xs btn-outline-primary rounded-pill py-1 px-2 fw-bold" style="font-size: 11px;">
                                ⌨️ พิมพ์ชิดขวา (ATM)
                            </button>
                            <button type="button" id="btnClearMeterDigits" class="btn btn-xs btn-outline-secondary rounded-pill py-1 px-2" style="font-size: 11px;">
                                ล้าง
                            </button>
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="button" id="btnOpenMeterOcr" onclick="openMeterOcrScanner()" class="btn btn-outline-primary rounded-pill fw-bold py-2 shadow-sm">
                            📷 สแกนเลขมิเตอร์ (OCR) & ถ่ายรูปหลักฐาน
                        </button>
                    </div>

                    <!-- พื้นที่แสดงตัวอย่างรูปหลักฐาน (~20 KB) และผลลัพธ์จาก OCR -->
                    <div id="meterEvidencePreviewBox" class="meter-evidence-box d-none mb-3 text-start">
                        <div class="d-flex align-items-center gap-2">
                            <img id="meterEvidenceThumb" src="" alt="หลักฐานมิเตอร์" class="meter-evidence-thumb d-none">
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-1">
                                    <span class="fw-bold small text-dark" id="meterEvidenceTitle">📸 รูปหลักฐานมิเตอร์</span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" id="meterEvidenceSizeBadge">~20 KB</span>
                                </div>
                                <div class="small text-muted mt-1" id="meterOcrResultNote">สามารถแก้ไขตัวเลขด้านล่างได้ก่อนบันทึก</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-2" id="meterEvidenceActions">
                            <button type="button" onclick="openMeterOcrScanner()" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 fw-bold" style="font-size: 11px;">
                                🔄 ถ่ายใหม่
                            </button>
                            <button type="button" onclick="clearMeterEvidencePhoto()" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-1" style="font-size: 11px;">
                                🗑️ ลบรูป
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-center gap-2 position-relative" id="meterDigitContainer">
                        <input type="number" pattern="[0-9]*" inputmode="numeric" maxlength="1"
                            class="form-control form-control-lg text-center fw-bold fs-3 meter-digit-input" id="digit1"
                            data-index="0" autocomplete="off">
                        <input type="number" pattern="[0-9]*" inputmode="numeric" maxlength="1"
                            class="form-control form-control-lg text-center fw-bold fs-3 meter-digit-input" id="digit2"
                            data-index="1" autocomplete="off">
                        <input type="number" pattern="[0-9]*" inputmode="numeric" maxlength="1"
                            class="form-control form-control-lg text-center fw-bold fs-3 meter-digit-input" id="digit3"
                            data-index="2" autocomplete="off">
                        <input type="number" pattern="[0-9]*" inputmode="numeric" maxlength="1"
                            class="form-control form-control-lg text-center fw-bold fs-3 meter-digit-input" id="digit4"
                            data-index="3" autocomplete="off">

                        <input type="text" inputmode="numeric" pattern="[0-9]*" id="hiddenMeterInput"
                            style="position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; z-index: 4; caret-color: transparent; cursor: pointer;"
                            autocomplete="off">
                    </div>

                    <input type="hidden" id="modalCurrentMeterInput" value="0">
                    {{-- <small class="text-muted d-block mt-1" id="meterInputHintText">พิมพ์ตัวเลขต่อเนื่องได้เลย ระบบจัดชิดขวาอัตโนมัติ (เช่น 872 → 0872)</small> --}}
                </div>

                <div id="modalUsageAlertBox" class="alert alert-info d-flex justify-content-between align-items-center py-2 px-3 rounded-3 mb-2 border-0">
                    <span class="mb-0 small fw-bold">ปริมาณน้ำที่ใช้:</span>
                    <h5 class="fw-bold mb-0 text-primary"><span id="modalWaterUsageText">0</span> ลบ.ม.</h5>
                </div>
                <div id="modalMeterWarning" class="alert alert-warning d-none py-2 px-3 rounded-3 mb-3 small fw-bold text-start"></div>

                <div class="d-flex gap-2">
                    <button type="button" id="btn-save-and-print" class="btn btn-success rounded-pill fw-bold py-2 flex-grow-2" style="flex: 2;">
                        <i class="fas fa-print me-1"></i> 
                        <div>บันทึก</div>
                        <div>และพิมพ์ใบแจ้งหนี้</div>
                    </button>
                    <button type="button" id="btn-save-only" class="btn btn-primary rounded-pill fw-bold py-2 flex-grow-1" style="flex: 1;">
                        <i class="fas fa-save me-1"></i>
                        <div>บันทึกข้อมูล</div>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Overlay กล้องสแกนเลขมิเตอร์ OCR พร้อมช่องอ่านแนวนอน -->
<div id="meterOcrCameraOverlay" class="meter-ocr-overlay is-hidden">
    <div class="meter-ocr-topbar">
        <button type="button" class="btn btn-sm btn-dark bg-opacity-75 text-white rounded-pill px-3" onclick="closeMeterOcrScanner()">
            ✕ ปิด
        </button>
        <span class="text-white fw-bold small">📷 อ่านเลขมิเตอร์ (OCR)</span>
        <button type="button" id="btnToggleOcrTorch" class="btn btn-sm btn-warning rounded-pill px-3 is-hidden" onclick="toggleMeterOcrTorch()">
            🔦 ไฟฉาย
        </button>
    </div>

    <!-- โหมดกล้องสด (Live Stream + ช่องกรอบอ่าน) -->
    <div id="meterOcrLiveStage" class="meter-ocr-stage">
        <video id="meterOcrVideo" autoplay playsinline muted></video>
        <div class="meter-ocr-guide-wrap">
            <div class="meter-ocr-hint-badge">วางแถบตัวเลขมิเตอร์ให้อยู่ในช่องนี้</div>
            <div id="meterOcrGuideBox" class="meter-ocr-guide-box">
                <span class="ocr-corner tl"></span>
                <span class="ocr-corner tr"></span>
                <span class="ocr-corner bl"></span>
                <span class="ocr-corner br"></span>
            </div>
            <div class="meter-ocr-subhint">รูปจะถูกย่อขนาด ~20 KB เพื่อเก็บเป็นหลักฐานอัตโนมัติ</div>
        </div>
    </div>

    <!-- โหมด Fallback เมื่อใช้วิธีเลือกรูป/กล้องเครื่อง (จัดกรอบ Cropper) -->
    <div id="meterOcrFallbackStage" class="meter-ocr-stage is-hidden p-3 flex-column justify-content-center">
        <div class="text-white small text-center mb-2">ขยับกรอบให้อยู่ตรงแถบเลขมิเตอร์ แล้วกดอ่านเลข</div>
        <div style="max-height: 62vh; width: 100%; overflow: hidden; border-radius: 12px; background: #111;">
            <img id="imageToCrop" src="" style="max-width: 100%; display: block;">
        </div>
    </div>

    <div class="meter-ocr-bottombar">
        <button type="button" id="btnCaptureMeterOcr" class="btn btn-primary rounded-pill fw-bold px-4 py-2 shadow" onclick="captureAndReadMeterOcr()">
            📸 กดถ่าย & อ่านเลข
        </button>
        <button type="button" id="btnProcessFallbackOcr" class="btn btn-success rounded-pill fw-bold px-4 py-2 shadow is-hidden" onclick="processCroppedOcrWithClientSide()">
            🔍 อ่านเลขจากกรอบที่เลือก
        </button>
        <button type="button" id="btnSwitchFallbackCamera" class="btn btn-outline-light btn-sm rounded-pill px-3" onclick="triggerMeterCamera()">
            📁 ถ่ายจากกล้องเครื่อง
        </button>
    </div>
</div>