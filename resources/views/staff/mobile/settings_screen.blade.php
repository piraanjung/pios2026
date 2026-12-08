<div class="mobile-sub-header bg-dark text-white p-3 d-flex align-items-center justify-content-between rounded-bottom-4 shadow-sm mb-3">
    <button type="button" onclick="backToMenuFromSettings()" class="btn btn-sm btn-light rounded-pill px-3 fw-bold">
        ⬅️ หน้าหลัก
    </button>
    <h6 class="fw-bold mb-0 text-white">ตั้งค่าเครื่องพิมพ์ใบเสร็จ</h6>
    <div style="width: 40px;"></div>
</div>

<div class="container px-2" style="max-width: 500px; margin: 10px auto;">
    <div class="soft-card text-center p-4">
        <div style="font-size: 48px; margin-bottom: 8px;">🖨️</div>
        <h5 class="fw-bold mb-1">Bluetooth Thermal Printer (58mm)</h5>
        <p class="text-muted small mb-3">
            กรุณาเปิดเครื่องพิมพ์ใบเสร็จและเปิด Bluetooth บนสมาร์ทโฟนก่อนกดเชื่อมต่อ
        </p>

        <div id="printerModeSelectorCard" class="p-3 bg-light rounded-3 border mb-3 text-start">
            <label class="small fw-bold text-dark d-block mb-2">โหมดการเชื่อมต่อเครื่องพิมพ์</label>
            <div class="btn-group w-100" role="group">
                <button type="button" id="btnModeBle" onclick="setPrinterMode('ble')" class="btn btn-sm btn-outline-primary fw-bold">
                    Bluetooth ตรง (BLE)
                </button>
                <button type="button" id="btnModeRawbt" onclick="setPrinterMode('rawbt')" class="btn btn-sm btn-outline-success fw-bold">
                    ⚡ RawBT (Android 70mm/s)
                </button>
            </div>
            <small id="rawbtHint" class="text-muted d-block mt-2" style="font-size: 11px; display: none;">
                * โหมด RawBT ต้องติดตั้งแอป <b>RawBT</b> (ฟรีบน Play Store) และเลือกเครื่องปริ้นในแอป RawBT ไว้ 1 ครั้ง จะปริ้นเร็วเต็มสปีด 70mm/s
            </small>
        </div>

        <div class="p-3 bg-light rounded-3 border mb-3">
            <span id="status" class="fw-bold text-danger" style="font-size: 14px;">
                🔴 ยังไม่ได้เชื่อมต่ออุปกรณ์
            </span>
        </div>

        <div id="status-card" class="status-badge bg-light text-secondary border rounded-3 p-2 mb-3 d-flex align-items-center justify-content-center gap-2">
            <span class="material-icons-round text-primary">🖨️</span>
            <div class="text-start">
                <small class="d-block text-uppercase fw-bold" style="font-size: 0.65rem;">สถานะการเชื่อมต่อ</small>
                <span id="status-text" class="small fw-bold">ยังไม่ได้เชื่อมต่อ</span>
            </div>
        </div>

        <div class="d-grid gap-2">
            <button type="button" id="connectButton" class="btn btn-info text-white rounded-pill fw-bold py-2 shadow-sm">
                🔄 ค้นหา & เชื่อมต่อเครื่องพิมพ์ Bluetooth
            </button>
            <button type="button" id="printImageButton" onclick="printReceipt()" class="btn btn-primary rounded-pill fw-bold py-2 shadow-sm">
                <span id="printBtnText">🧾 ทดสอบพิมพ์ใบเสร็จ</span>
            </button>
        </div>

        <canvas id="canvas" style="display: none;"></canvas>
        <canvas id="receiptCanvas" width="384" height="550" style="display: none;"></canvas>
    </div>
</div>

