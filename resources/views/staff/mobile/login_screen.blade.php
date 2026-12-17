<div class="mobile-auth-shell">
    <div class="card neu-card mx-auto">
        <div class="card-body p-4">
            <!-- โลโก้แอป -->
            <div class="text-center mb-3">
                <div class="neu-profile mb-3">
                    <img src="{{ asset('logo/ko_envsogo.png') }}" alt="EnvSoGo Logo">
                </div>
                <h5 class="fw-bold text-dark mb-0">EnvSoGo Staff</h5>
                <small class="text-muted" id="authSubtitle">ระบบปฏิบัติงานเจ้าหน้าที่ภาคสนาม</small>
            </div>

            <!-- กล่องแจ้งเตือน Error / สถานะ -->
            <div id="loginError" class="alert alert-danger py-2 px-3 text-xs rounded-3 mb-3" style="display: none;"></div>
            <div id="pinInfoBanner" class="alert alert-primary py-2 px-3 text-xs rounded-3 mb-3" style="display: none;"></div>

            <!-- 1. โหมดกรอก Username + Password (ใช้ครั้งแรก หรือเปลี่ยนบัญชี) -->
            <div id="passwordLoginSection">
                <form id="loginForm" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label text-xs fw-bold text-secondary ps-2 mb-1">ชื่อผู้ใช้งาน (Username)</label>
                        <div class="neu-input-group">
                            <span class="input-group-text bg-transparent border-0"><i class="fa-regular fa-user"></i></span>
                            <input type="text" id="username" placeholder="ระบุชื่อผู้ใช้งาน" value="" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-xs fw-bold text-secondary ps-2 mb-1">รหัสผ่าน (Password)</label>
                        <div class="neu-input-group">
                            <span class="input-group-text bg-transparent border-0"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" id="password" placeholder="ระบุรหัสผ่าน" value="" required>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" id="btnLogin" class="btn neu-button py-2">
                            🔓 เข้าสู่ระบบ
                        </button>
                    </div>
                </form>

                <div class="text-center mt-3" id="switchToPinWrap" style="display: none;">
                    <button type="button" id="btnSwitchToPinLogin" class="btn btn-link btn-sm text-decoration-none fw-bold">
                        🔢 กลับไปเข้าสู่ระบบด้วย PIN 6 หลัก (<span id="switchPinStaffName"></span>)
                    </button>
                </div>
            </div>

            <!-- 2. โหมด PIN 6 หลัก (ใช้ทั้งตั้งค่าครั้งแรก และ Login ครั้งถัดไป) -->
            <div id="pinPadSection" style="display: none;">
                <div class="text-center mb-3">
                    <div class="fw-bold text-dark" id="pinStaffDisplayName">-</div>
                    <div class="small text-primary fw-bold mt-1" id="pinStepLabel">กรอกรหัส PIN 6 หลัก</div>
                </div>

                <!-- จุดแสดงเลข PIN 6 หลัก -->
                <div class="d-flex justify-content-center gap-2 mb-3" id="pinDotsContainer">
                    <span class="pin-dot" data-idx="0"></span>
                    <span class="pin-dot" data-idx="1"></span>
                    <span class="pin-dot" data-idx="2"></span>
                    <span class="pin-dot" data-idx="3"></span>
                    <span class="pin-dot" data-idx="4"></span>
                    <span class="pin-dot" data-idx="5"></span>
                </div>

                <div id="pinLoadingText" class="text-center small text-muted mb-2" style="display: none;">
                    ⏳ กำลังตรวจสอบ...
                </div>

                <!-- แป้นตัวเลข -->
                <div class="pin-keypad-grid mx-auto">
                    <button type="button" class="pin-key-btn" data-pin-key="1">1</button>
                    <button type="button" class="pin-key-btn" data-pin-key="2">2</button>
                    <button type="button" class="pin-key-btn" data-pin-key="3">3</button>
                    <button type="button" class="pin-key-btn" data-pin-key="4">4</button>
                    <button type="button" class="pin-key-btn" data-pin-key="5">5</button>
                    <button type="button" class="pin-key-btn" data-pin-key="6">6</button>
                    <button type="button" class="pin-key-btn" data-pin-key="7">7</button>
                    <button type="button" class="pin-key-btn" data-pin-key="8">8</button>
                    <button type="button" class="pin-key-btn" data-pin-key="9">9</button>
                    <button type="button" class="pin-key-btn pin-key-action" id="btnPinClear">ล้าง</button>
                    <button type="button" class="pin-key-btn" data-pin-key="0">0</button>
                    <button type="button" class="pin-key-btn pin-key-action" id="btnPinBackspace">⌫</button>
                </div>

                <div class="text-center mt-3 d-flex flex-column gap-1">
                    <button type="button" id="btnSwitchToPasswordLogin" class="btn btn-link btn-sm text-decoration-none text-secondary fw-bold">
                        🔑 เข้าสู่ระบบด้วย Username / Password
                    </button>
                    <button type="button" id="btnCancelPinChange" class="btn btn-link btn-sm text-decoration-none text-danger fw-bold" style="display: none;">
                        ยกเลิกการเปลี่ยน PIN
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

