// =========================================================================
//  📱 EnvSoGo Staff Mobile App - Unified Controller (public/js/accessmenu.js)
// =========================================================================

const API_BASE_URL = window.API_BASE_URL || '/api';

// Global State
let currentScreenGlobal = '';
let currentSubzonesData = [];
let membersSubzone = [];
let cur_meter = '';
let water_used = 0.0;
let paid_raw = 0.0;
let vat = 0.0;
let inv_id = 0.0;
let totalpaid = 0.0;
let membersInitStatusCount = 0;
let membersInitStatus = [];
let inv_period = '';

// Recycle Bank State
let allMembers = [];
let rawItemsData = [];
let currentSelectedTrash = null;
let purchaseCart = [];
let currentSelectedUnitId = null;
let currentActiveMember = null;
let currentTab = 'pending';
let staffInfo = null;
let html5QrCode = null;
let html5QrCodeForTabwater = null;
let cropper = null;

// Bluetooth Thermal Printer Constants & State
const PRINTER_SERVICE_UUID = '000018f0-0000-1000-8000-00805f9b34fb';
const PRINTER_CHARACTERISTIC_UUID = '00002af1-0000-1000-8000-00805f9b34fb';
const COMMON_PRINTER_SERVICES = [
    '000018f0-0000-1000-8000-00805f9b34fb',
    '0000ff00-0000-1000-8000-00805f9b34fb',
    '0000ffe0-0000-1000-8000-00805f9b34fb',
    '0000ae30-0000-1000-8000-00805f9b34fb',
    '49535343-fe7d-4ae5-8fa9-9fafd205e455',
    'e7810a71-73ae-499d-8c15-faa9aef0c3f2'
];
const LAST_USED_DEVICE_ID_KEY = 'lastUsedBluetoothPrinterId';
const LAST_USED_NATIVE_BT_KEY = 'lastUsedNativeBluetoothMac';
const PRINTER_MODE_KEY = 'thermalPrinterMode';
const WORK_MODE_KEY = 'tabwaterWorkMode';
const OFFLINE_BUNDLE_KEY = 'tabwaterOfflineBundle';
const OFFLINE_QUEUE_KEY = 'tabwaterOfflineQueue';

let printerMode = localStorage.getItem(PRINTER_MODE_KEY) || 'ble';
let tabwaterWorkMode = localStorage.getItem(WORK_MODE_KEY) || 'online';
let currentBillingMeta = null;
let currentMembersMap = {};
let isSyncingOfflineQueue = false;
let nativeBtConnected = false;

function hasNativeBluetoothSerial() {
    return typeof window.bluetoothSerial !== 'undefined';
}

let BluetoothSerial = null;
let bluetoothDevice = null;
let printCharacteristic = null;
let isBluethoothConnected = false;
let printer_name = '';
let isRecorded = false;
let inventoryIframeLoadPromise = null;

// =========================================================================
//  🔐 1. Authentication & Organization Selection
// =========================================================================

function hydrateStaffInfo() {
    try {
        const rawStaffInfo = sessionStorage.getItem('staffInfo');
        if (rawStaffInfo) {
            staffInfo = JSON.parse(rawStaffInfo);
        }
    } catch (e) {
        console.warn('Cannot parse staffInfo:', e);
    }

    const staffName = sessionStorage.getItem('staff_name');
    if (staffName) {
        if (document.getElementById('staffName')) document.getElementById('staffName').innerText = staffName;
        if (document.getElementById('lblMainStaffName')) document.getElementById('lblMainStaffName').innerText = staffName;
        if (document.getElementById('lblActiveStaffName')) document.getElementById('lblActiveStaffName').innerText = staffName;
    }

    const orgName = sessionStorage.getItem('staff_org_name');
    if (orgName && document.getElementById('lblActiveOrgName')) {
        document.getElementById('lblActiveOrgName').innerText = orgName;
    }
}

function clearLegacyLocalStorageAuth() {
    localStorage.removeItem('staff_token');
    localStorage.removeItem('staff_name');
    localStorage.removeItem('staff_user_id');
    localStorage.removeItem('staff_id');
    localStorage.removeItem('staff_org_id');
    localStorage.removeItem('staffInfo');
    localStorage.removeItem('staff_org_name');
}

function setStaffActiveOrg(orgId, staffId, profileObj = null) {
    clearLegacyLocalStorageAuth();
    sessionStorage.setItem('staff_org_id', orgId);
    sessionStorage.setItem('staff_id', staffId);

    if (profileObj) {
        const org = profileObj.organization || profileObj.org || {};
        const normalizedStaffInfo = {
            id: staffId,
            org_id_fk: orgId,
            org: {
                id: orgId,
                org_name: org.org_name || `องค์กร #${orgId}`,
                org_type_name: org.org_type_name || '',
                org_logo_img: org.org_logo_img || 'ko_envsogo.png',
                org_address: org.org_address || '',
                org_zone: org.org_zone || '',
                org_tambon: org.org_tambon || '',
                org_district: org.org_district || '',
                org_province: org.org_province || '',
                org_phone: org.org_phone || ''
            }
        };
        staffInfo = normalizedStaffInfo;
        sessionStorage.setItem('staffInfo', JSON.stringify(normalizedStaffInfo));
        sessionStorage.setItem('staff_org_name', normalizedStaffInfo.org.org_name);
    }

    hydrateStaffInfo();
}

function renderOrgSelectionList(profiles, fullName) {
    const container = document.getElementById('orgListContainer');
    if (!container) return;
    container.innerHTML = '';

    window._cachedStaffProfiles = profiles;

    profiles.forEach((staff, idx) => {
        const org = staff.organization || {};
        const orgName = org.org_name || `องค์กรรหัส #${staff.org_id_fk}`;

        const logoHtml = org.org_logo_img
            ? `<img src="${window.ASSET_URL || '/'}logo/${org.org_logo_img}" class="rounded-circle" style="width: 45px; height: 45px; object-fit: cover;">`
            : `<div class="bg-primary bg-opacity-10 text-primary rounded-circle p-2 fw-bold text-center" style="width: 45px; height: 45px; line-height: 28px;">🏢</div>`;

        const cardHtml = `
            <div class="card border-0 shadow-sm rounded-4 mb-2" style="cursor: pointer;"
                 onclick="selectOrgAndContinue(${staff.org_id_fk}, ${staff.id}, '${fullName.replace(/'/g, "\\'")}', ${idx})">
                <div class="card-body p-3 d-flex align-items-center gap-3">
                    <div>${logoHtml}</div>
                    <div class="flex-grow-1">
                        <h6 class="fw-bold mb-0 text-dark">${orgName}</h6>
                        <small class="text-muted">รหัสเจ้าหน้าที่: ${staff.id}</small>
                    </div>
                    <span class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">เลือก ➔</span>
                </div>
            </div>
        `;
        container.innerHTML += cardHtml;
    });
}

function selectOrgAndContinue(orgId, staffId, fullName, profileIndex = null) {
    const profileObj = (window._cachedStaffProfiles && profileIndex !== null)
        ? window._cachedStaffProfiles[profileIndex]
        : null;

    setStaffActiveOrg(orgId, staffId, profileObj);
    navigateTo('mainScreen');
}

const SESSION_MAX_IDLE_MS = 120 * 60 * 1000;      // 120 นาทีหมดอายุเซสชัน
const APP_RESUME_RESET_HOME_MS = 15 * 60 * 1000; // พับแอปนาน >= 15 นาที เปิดกลับมาให้รีเฟรชเริ่มหน้าหลักใหม่

function consumeLoginFlashMessage() {
    const flash = sessionStorage.getItem('login_flash_error');
    if (flash) {
        sessionStorage.removeItem('login_flash_error');
        $('#loginError').text(flash).show();
    }
}

const STAFF_PIN_PROFILE_KEY = 'staff_pin_remembered_profile';
let pinAuthMode = 'login'; // 'login' | 'setup_step1' | 'setup_step2'
let pinBuffer = '';
let pendingSetupPinFirst = '';
let pendingAuthSessionData = null;
let isPinSubmitting = false;

function getRememberedPinProfile() {
    try {
        const raw = localStorage.getItem(STAFF_PIN_PROFILE_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch (_) {
        return null;
    }
}

function saveRememberedPinProfile(profile) {
    if (!profile || !profile.user_id) return;
    try {
        localStorage.setItem(STAFF_PIN_PROFILE_KEY, JSON.stringify({
            user_id: Number(profile.user_id),
            username: profile.username || '',
            full_name: profile.full_name || profile.username || '',
            has_pin: Boolean(profile.has_pin)
        }));
    } catch (_) {}
}

function renderPinDots() {
    document.querySelectorAll('#pinDotsContainer .pin-dot').forEach((dot, idx) => {
        dot.classList.toggle('filled', idx < pinBuffer.length);
    });
}

function showPasswordLoginScreen() {
    const pwdSec = document.getElementById('passwordLoginSection');
    const pinSec = document.getElementById('pinPadSection');
    const switchWrap = document.getElementById('switchToPinWrap');
    const switchName = document.getElementById('switchPinStaffName');
    const subtitle = document.getElementById('authSubtitle');
    const profile = getRememberedPinProfile();

    if (pwdSec) pwdSec.style.display = 'block';
    if (pinSec) pinSec.style.display = 'none';
    if (subtitle) subtitle.textContent = 'ระบบปฏิบัติงานเจ้าหน้าที่ภาคสนาม';

    if (switchWrap && profile?.has_pin) {
        if (switchName) switchName.textContent = profile.full_name || profile.username || '';
        switchWrap.style.display = 'block';
    } else if (switchWrap) {
        switchWrap.style.display = 'none';
    }
}

function showPinPadScreen(mode = 'login', profileOverride = null) {
    const pwdSec = document.getElementById('passwordLoginSection');
    const pinSec = document.getElementById('pinPadSection');
    const staffNameEl = document.getElementById('pinStaffDisplayName');
    const stepLabelEl = document.getElementById('pinStepLabel');
    const switchPwdBtn = document.getElementById('btnSwitchToPasswordLogin');
    const cancelChangeBtn = document.getElementById('btnCancelPinChange');
    const subtitle = document.getElementById('authSubtitle');
    const profile = profileOverride || getRememberedPinProfile() || {};

    pinAuthMode = mode;
    pinBuffer = '';
    if (mode !== 'setup_step2') {
        pendingSetupPinFirst = '';
    }
    renderPinDots();

    if (pwdSec) pwdSec.style.display = 'none';
    if (pinSec) pinSec.style.display = 'block';
    if (staffNameEl) {
        staffNameEl.textContent = profile.full_name || sessionStorage.getItem('staff_name') || profile.username || 'เจ้าหน้าที่';
    }

    if (mode === 'setup_step1') {
        if (subtitle) subtitle.textContent = 'ตั้งค่ารหัส PIN 6 หลัก';
        if (stepLabelEl) stepLabelEl.textContent = pendingAuthSessionData ? 'เข้าสู่ระบบครั้งแรก: ตั้งรหัส PIN 6 หลัก' : 'กรอกรหัส PIN 6 หลักใหม่';
    } else if (mode === 'setup_step2') {
        if (subtitle) subtitle.textContent = 'ยืนยันรหัส PIN 6 หลัก';
        if (stepLabelEl) stepLabelEl.textContent = 'กรอกรหัส PIN 6 หลักเดิมอีกครั้งเพื่อยืนยัน';
    } else {
        if (subtitle) subtitle.textContent = 'เข้าสู่ระบบด้วยรหัส PIN';
        if (stepLabelEl) stepLabelEl.textContent = 'กรอกรหัส PIN 6 หลัก';
    }

    if (switchPwdBtn) {
        switchPwdBtn.style.display = mode === 'login' ? 'inline-block' : 'none';
    }
    if (cancelChangeBtn) {
        const isLoggedInChange = (mode === 'setup_step1' || mode === 'setup_step2') && !pendingAuthSessionData && Boolean(sessionStorage.getItem('staff_token'));
        cancelChangeBtn.style.display = isLoggedInChange ? 'inline-block' : 'none';
    }
}

function initLoginScreenMode() {
    const profile = getRememberedPinProfile();
    if (profile && profile.user_id && profile.has_pin) {
        showPinPadScreen('login', profile);
    } else {
        showPasswordLoginScreen();
    }
}

function applyLoggedInStaffSession(staffUser) {
    const fullName = `${staffUser.prefix || ''}${staffUser.firstname || ''} ${staffUser.lastname || ''}`.trim() || staffUser.username || '';
    const todayStr = new Date().toISOString().slice(0, 10);

    clearLegacyLocalStorageAuth();
    sessionStorage.setItem('staff_token', staffUser.token || '');
    sessionStorage.setItem('staff_name', fullName);
    sessionStorage.setItem('staff_user_id', staffUser.id);
    sessionStorage.setItem('staff_login_date', todayStr);
    sessionStorage.setItem('staff_last_activity', String(Date.now()));
    sessionStorage.setItem('twman', JSON.stringify(staffUser));

    const profiles = staffUser.staff_profiles || [];
    return { staffUser, profiles, fullName };
}

function completePostAuthNavigation(sessionData) {
    const { profiles, fullName } = sessionData;
    if (profiles.length === 1) {
        const singleOrg = profiles[0];
        setStaffActiveOrg(singleOrg.org_id_fk, singleOrg.id, singleOrg);
        navigateTo('mainScreen');
    } else if (profiles.length > 1) {
        renderOrgSelectionList(profiles, fullName);
        navigateTo('selectOrgScreen');
    } else {
        throw new Error('ไม่พบข้อมูลสิทธิ์เจ้าหน้าที่ในระบบ (Staff Profiles)');
    }
}

async function handlePinKeyInput(digit) {
    if (isPinSubmitting) return;
    if (!/^\d$/.test(String(digit)) || pinBuffer.length >= 6) return;

    $('#loginError').text('').hide();
    pinBuffer += String(digit);
    renderPinDots();

    if (pinBuffer.length < 6) return;

    if (pinAuthMode === 'setup_step1') {
        pendingSetupPinFirst = pinBuffer;
        setTimeout(() => showPinPadScreen('setup_step2'), 120);
        return;
    }

    if (pinAuthMode === 'setup_step2') {
        if (pinBuffer !== pendingSetupPinFirst) {
            $('#loginError').text('รหัส PIN 6 หลักไม่ตรงกัน กรุณาตั้งใหม่อีกครั้ง').show();
            setTimeout(() => showPinPadScreen('setup_step1'), 150);
            return;
        }
        await submitStaffSetPin(pinBuffer);
        return;
    }

    await submitStaffPinLogin(pinBuffer);
}

async function submitStaffSetPin(pinValue) {
    const userId = pendingAuthSessionData?.staffUser?.id || sessionStorage.getItem('staff_user_id');
    const token = pendingAuthSessionData?.staffUser?.token || sessionStorage.getItem('staff_token');
    const username = pendingAuthSessionData?.staffUser?.username || '';
    const fullName = pendingAuthSessionData?.fullName || sessionStorage.getItem('staff_name') || '';

    isPinSubmitting = true;
    $('#pinLoadingText').text('⏳ กำลังบันทึกรหัส PIN 6 หลัก...').show();

    try {
        const response = await fetch(`${API_BASE_URL}/users/staff/set_pin`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Staff-Token': token || '',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                user_id: userId,
                remember_token: token,
                pin: pinValue,
                pin_confirmation: pinValue
            })
        });

        const resData = await response.json();
        if (!response.ok || resData.code !== 200) {
            throw new Error(resData.message || 'ไม่สามารถตั้งค่ารหัส PIN ได้');
        }

        saveRememberedPinProfile({
            user_id: userId,
            username: username || getRememberedPinProfile()?.username || '',
            full_name: fullName,
            has_pin: true
        });

        showSuccessToast('✅ ตั้งรหัส PIN 6 หลักเรียบร้อย');

        if (pendingAuthSessionData) {
            const dataToContinue = pendingAuthSessionData;
            pendingAuthSessionData = null;
            completePostAuthNavigation(dataToContinue);
        } else {
            await navigateTo('mainScreen');
        }
    } catch (err) {
        $('#loginError').text(err.message || 'ตั้งรหัส PIN ไม่สำเร็จ').show();
        showPinPadScreen('setup_step1');
    } finally {
        isPinSubmitting = false;
        $('#pinLoadingText').hide();
    }
}

async function submitStaffPinLogin(pinValue) {
    const profile = getRememberedPinProfile();
    if (!profile || (!profile.user_id && !profile.username)) {
        showPasswordLoginScreen();
        return;
    }

    isPinSubmitting = true;
    $('#pinLoadingText').text('⏳ กำลังเข้าสู่ระบบด้วย PIN...').show();
    $('#loginError').text('').hide();

    try {
        const response = await fetch(`${API_BASE_URL}/users/staff/login_pin`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                user_id: profile.user_id,
                username: profile.username,
                pin: pinValue
            })
        });

        const resData = await response.json();
        if (response.ok && resData.code === 200 && resData.data && resData.data.logged === true) {
            const sessionData = applyLoggedInStaffSession(resData.data);
            saveRememberedPinProfile({
                user_id: resData.data.id,
                username: resData.data.username,
                full_name: sessionData.fullName,
                has_pin: true
            });
            completePostAuthNavigation(sessionData);
            return;
        }

        if (resData.requires_password_login) {
            saveRememberedPinProfile({ ...profile, has_pin: false });
            showPasswordLoginScreen();
            $('#loginError').text(resData.message || 'กรุณาเข้าสู่ระบบด้วย Username และ Password').show();
            return;
        }

        $('#loginError').text(resData.message || 'รหัส PIN ไม่ถูกต้อง').show();
        pinBuffer = '';
        renderPinDots();
    } catch (err) {
        $('#loginError').text('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่').show();
        pinBuffer = '';
        renderPinDots();
    } finally {
        isPinSubmitting = false;
        $('#pinLoadingText').hide();
    }
}

function startChangeStaffPinFlow() {
    if (typeof closeFullSidebar === 'function') closeFullSidebar();
    pendingAuthSessionData = null;
    $('.screen').addClass('is-hidden');
    $('#appSidebar').addClass('is-hidden');
    $('#assistiveBtn').addClass('is-hidden');
    $('#mobileBottomNav').addClass('is-hidden');
    $('#loginScreen').removeClass('is-hidden');
    $('#loginError').text('').hide();
    showPinPadScreen('setup_step1', {
        user_id: sessionStorage.getItem('staff_user_id'),
        full_name: sessionStorage.getItem('staff_name')
    });
}

async function checkExistingSession() {
    // ล้างค่า Auth เก่าที่เคยค้างอยู่ใน localStorage เพื่อไม่ให้ปิด Browser แล้วเปิดใหม่วันถัดมาแล้วยังค้าง Login อยู่
    clearLegacyLocalStorageAuth();

    const staffToken = sessionStorage.getItem('staff_token');
    const staffUserId = sessionStorage.getItem('staff_user_id');
    const loginDate = sessionStorage.getItem('staff_login_date');
    const lastActivity = parseInt(sessionStorage.getItem('staff_last_activity') || '0', 10);
    const todayStr = new Date().toISOString().slice(0, 10);
    currentScreenGlobal = sessionStorage.getItem('current_screen');

    if (!staffToken || !staffUserId) {
        sessionStorage.setItem('current_screen', 'loginScreen');
        currentScreenGlobal = 'loginScreen';
        await navigateTo('loginScreen');
        initLoginScreenMode();
        consumeLoginFlashMessage();
        return;
    }

    if ((loginDate && loginDate !== todayStr) || (lastActivity > 0 && (Date.now() - lastActivity) > SESSION_MAX_IDLE_MS)) {
        await handleForceLogout('เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่', false);
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/users/staff/verify_token`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                user_id: staffUserId,
                remember_token: staffToken
            })
        });

        const resData = await response.json();

        if (resData.code === 200 && resData.data && resData.data.valid === true) {
            sessionStorage.setItem('staff_last_activity', String(Date.now()));
            if (typeof resData.data.has_staff_pin === 'boolean') {
                const existingProf = getRememberedPinProfile();
                if (existingProf && String(existingProf.user_id) === String(staffUserId)) {
                    saveRememberedPinProfile({ ...existingProf, has_pin: resData.data.has_staff_pin });
                }
            }
            hydrateStaffInfo();
            // เปิดแอป/รีเฟรชหน้าใหม่ให้เริ่มที่หน้าหลักเสมอ ไม่ค้างกลับไปหน้าจดมิเตอร์ท้ายเดิม
            await navigateTo('mainScreen');
        } else {
            await handleForceLogout('เซสชันหมดอายุ หรือมีการเข้าสู่ระบบจากอุปกรณ์อื่น กรุณาเข้าสู่ระบบใหม่', false);
        }
    } catch (error) {
        console.error('API Verification Error:', error);
        if (tabwaterWorkMode === 'offline' || navigator.onLine === false) {
            hydrateStaffInfo();
            await navigateTo('mainScreen');
        } else {
            await handleForceLogout('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์เพื่อตรวจสอบสิทธิ์ได้', false);
        }
    }
}

async function handleStaffLogin() {
    const username = $('#username').val()?.trim() || '';
    const password = $('#password').val()?.trim() || '';
    const $loginError = $('#loginError');
    const $btnSubmit = $('#btnLogin');

    $loginError.text('').hide();

    if (!username || !password) {
        $loginError.text('กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบถ้วน').show();
        return;
    }

    $btnSubmit.prop('disabled', true).text('⏳ กำลังตรวจสอบข้อมูล...');

    try {
        const response = await fetch(`${API_BASE_URL}/users/staff_login_core`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                username: username,
                passwords: password
            })
        });

        const resData = await response.json();

        if (resData.code === 200 && resData.data && resData.data.logged === true) {
            const staffUser = resData.data;
            const sessionData = applyLoggedInStaffSession(staffUser);

            if (!sessionData.profiles.length) {
                throw new Error('ไม่พบข้อมูลสิทธิ์เจ้าหน้าที่ในระบบ (Staff Profiles)');
            }

            if (staffUser.has_staff_pin) {
                saveRememberedPinProfile({
                    user_id: staffUser.id,
                    username: staffUser.username || username,
                    full_name: sessionData.fullName,
                    has_pin: true
                });
                pendingAuthSessionData = null;
                completePostAuthNavigation(sessionData);
            } else {
                // เข้าสู่ระบบด้วย Username/Password ครั้งแรก -> บังคับตั้ง PIN 6 หลักก่อนเข้าใช้งาน
                pendingAuthSessionData = sessionData;
                showPinPadScreen('setup_step1', {
                    user_id: staffUser.id,
                    username: staffUser.username || username,
                    full_name: sessionData.fullName
                });
            }
        } else {
            $loginError.text(resData.message || 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง').show();
        }
    } catch (error) {
        $loginError.text(error.message || 'เกิดข้อผิดพลาด: ไม่สามารถเชื่อมต่อกับฐานข้อมูลระบบได้').show();
        console.error('API Connection Error:', error);
    } finally {
        $btnSubmit.prop('disabled', false).text('🔓 เข้าสู่ระบบ');
    }
}

async function handleForceLogout(message = '', shouldRevokeServerToken = false) {
    const staffUserId = sessionStorage.getItem('staff_user_id') || localStorage.getItem('staff_user_id');
    const staffToken = sessionStorage.getItem('staff_token') || localStorage.getItem('staff_token');

    // ปิด Modal และ Sidebar ที่อาจเปิดค้างอยู่ทันที
    document.querySelectorAll('.modal.show').forEach((m) => {
        try { bootstrap.Modal.getInstance(m)?.hide(); } catch (_) {}
    });
    if (typeof closeFullSidebar === 'function') closeFullSidebar();

    // ล้าง state ใน RAM เพื่อไม่ให้เหลือข้อมูลค้าง
    staffInfo = null;
    currentSubzonesData = [];
    membersSubzone = [];
    currentMembersMap = {};
    allMembers = [];
    purchaseCart = [];
    currentScreenGlobal = 'loginScreen';
    const membersContainer = document.getElementById('membersListContainer');
    if (membersContainer) membersContainer.innerHTML = '';
    const subzoneContainer = document.getElementById('subzoneCardsContainer');
    if (subzoneContainer) subzoneContainer.innerHTML = '';

    const postWithTimeout = (url, opts, ms = 1800) => {
        const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timer = ctrl ? setTimeout(() => ctrl.abort(), ms) : null;
        return fetch(url, { ...opts, signal: ctrl?.signal })
            .catch(() => {})
            .finally(() => { if (timer) clearTimeout(timer); });
    };

    const cleanupTasks = [];
    // ล้าง remember_token บน Server เฉพาะเมื่อผู้ใช้กดปุ่มออกจากระบบเอง
    if (shouldRevokeServerToken && (staffUserId || staffToken) && navigator.onLine !== false) {
        cleanupTasks.push(postWithTimeout(`${API_BASE_URL}/users/staff/logout`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                user_id: staffUserId,
                remember_token: staffToken
            })
        }));
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const iframe = document.getElementById('inventoryIframe');
    const endSessionUrl = iframe?.dataset.sessionEndUrl;
    if (csrfToken && endSessionUrl && navigator.onLine !== false) {
        cleanupTasks.push(postWithTimeout(endSessionUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
        }));
    }

    if (cleanupTasks.length > 0) {
        await Promise.all(cleanupTasks);
    }

    sessionStorage.clear();
    clearLegacyLocalStorageAuth();
    sessionStorage.setItem('current_screen', 'loginScreen');
    if (message) {
        sessionStorage.setItem('login_flash_error', message);
    }

    // รีโหลดหน้า /acc ใหม่จริงเมื่อออนไลน์ เพื่อล้าง DOM, WebView RAM และ bfcache ให้สะอาด 100%
    if (navigator.onLine !== false) {
        const targetPath = window.location.pathname || '/acc';
        window.location.replace(targetPath);
        return;
    }

    navigateTo('loginScreen');
    initLoginScreenMode();
    consumeLoginFlashMessage();
}

async function loadInventoryIframeOnce(forceReload = false) {
    const iframe = document.getElementById('inventoryIframe');
    const errorBox = document.getElementById('inventoryIframeError');
    const errorMessage = document.getElementById('inventoryIframeErrorMessage');
    if (!iframe) return;
    if (inventoryIframeLoadPromise) return inventoryIframeLoadPromise;
    if (iframe.dataset.loaded === 'true' && !forceReload) return;

    const showError = (message) => {
        if (errorMessage) errorMessage.textContent = message;
        if (errorBox) errorBox.hidden = false;
    };

    errorBox?.setAttribute('hidden', '');
    inventoryIframeLoadPromise = (async () => {
        const sessionUrl = iframe.dataset.sessionUrl;
        const inventoryUrl = iframe.dataset.src;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        const userId = sessionStorage.getItem('staff_user_id') || localStorage.getItem('staff_user_id');
        const token = sessionStorage.getItem('staff_token') || localStorage.getItem('staff_token');
        const staffId = sessionStorage.getItem('staff_id') || localStorage.getItem('staff_id');
        const orgId = sessionStorage.getItem('staff_org_id') || localStorage.getItem('staff_org_id');

        if (!sessionUrl || !inventoryUrl || !csrfToken || !userId || !token || !staffId || !orgId) {
            showError('กรุณาเข้าสู่ระบบและเลือกองค์กรก่อนเปิดคลังพัสดุ');
            return;
        }

        try {
            const response = await fetch(sessionUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    user_id: userId,
                    remember_token: token,
                    staff_id: staffId,
                    org_id: orgId
                })
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'ยืนยันสิทธิ์เปิดคลังพัสดุไม่สำเร็จ');
            }

            iframe.onload = () => {
                iframe.dataset.loaded = 'true';
                if (errorBox) errorBox.hidden = true;
            };
            if (forceReload) {
                iframe.dataset.loaded = 'false';
                iframe.src = 'about:blank';
            }
            iframe.src = inventoryUrl;
        } catch (error) {
            showError(error.message || 'ไม่สามารถเชื่อมต่อคลังพัสดุได้');
            console.error('Inventory iframe session error:', error);
        }
    })();

    try {
        await inventoryIframeLoadPromise;
    } finally {
        inventoryIframeLoadPromise = null;
    }
}

// =========================================================================
//  🧭 2. Navigation, Floating Sidebar & Mobile Bottom Nav
// =========================================================================

const screenAliases = {
    'main': 'mainScreen',
    'login': 'loginScreen',
    'settings': 'settingsScreen',
    'recycle': 'recycleBankScreen',
    'recycleScreen': 'recycleBankScreen',
    'welfare': 'welfareScreen',
    'water': 'tabwaterScreen',
    'water-complain': 'tabwaterRecordScreen'
};

const authenticatedScreens = [
    'mainScreen',
    'tabwaterScreen',
    'tabwaterRecordScreen',
    'tabwaterRecordMemberSubzoneLists',
    'tabwaterCutmeterScreen',
    'recycleBankScreen',
    'depositScreen',
    'welfareScreen',
    'settingsScreen',
    'inventoryScreen'
];

async function navigateTo(rawModuleName) {
    const moduleName = screenAliases[rawModuleName] || rawModuleName;
    const isAuthScreen = authenticatedScreens.includes(moduleName);

    // ตรวจสอบ remember_token กับ Server ทุกครั้งที่เปลี่ยนหน้าเมนู เพื่อเช็คว่ามีการ Login ซ้อนจากอุปกรณ์อื่นหรือไม่
    if (isAuthScreen) {
        const staffToken = sessionStorage.getItem('staff_token');
        const staffUserId = sessionStorage.getItem('staff_user_id');
        if (!staffToken || !staffUserId) {
            handleForceLogout('กรุณาเข้าสู่ระบบก่อนใช้งาน');
            return;
        }
        try {
            const verifyRes = await fetch(`${API_BASE_URL}/users/staff/verify_token`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'ngrok-skip-browser-warning': 'true'
                },
                body: JSON.stringify({
                    user_id: staffUserId,
                    remember_token: staffToken
                })
            });
            const verifyData = await verifyRes.json();
            if (verifyData.code !== 200 || !verifyData.data || verifyData.data.valid !== true) {
                handleForceLogout('เซสชันหมดอายุ หรือมีการเข้าสู่ระบบจากอุปกรณ์อื่น กรุณาเข้าสู่ระบบใหม่');
                return;
            }
            sessionStorage.setItem('staff_last_activity', String(Date.now()));
        } catch (err) {
            console.warn('Verify token on navigate error:', err);
        }
    }

    sessionStorage.setItem('current_screen', moduleName);
    currentScreenGlobal = moduleName;

    // 1. ซ่อนทุกหน้าจอ (.screen)
    $('.screen').addClass('is-hidden');

    // 2. ปิดเมนูลอยทุกครั้งที่เปลี่ยนหน้า
    closeFullSidebar();

    // 3. จัดการการแสดงผล Floating Assistive Button & Bottom Navigation Bar
    if (isAuthScreen) {
        $('#appSidebar').removeClass('is-hidden');
        $('#assistiveBtn').removeClass('is-hidden');
        $('#mobileBottomNav').removeClass('is-hidden');
    } else {
        $('#appSidebar').addClass('is-hidden');
        $('#assistiveBtn').addClass('is-hidden');
        $('#mobileBottomNav').addClass('is-hidden');
    }

    // 4. อัปเดตสถานะปุ่ม Active บน Bottom Nav & Sidebar
    syncActiveNavigation(moduleName);

    // 5. โหลดข้อมูลเฉพาะของแต่ละหน้าจอ
    if (moduleName === 'mainScreen') {
        hydrateStaffInfo();
        updateGlobalPrinterStatus();
    } else if (moduleName === 'recycleBankScreen') {
        loadMembersFromServer();
    } else if (moduleName === 'welfareScreen') {
        loadWelfareDashboard();
    } else if (moduleName === 'tabwaterRecordScreen') {
        loadWaterRecordDashboard();
    } else if (moduleName === 'tabwaterRecordMemberSubzoneLists') {
        loadWaterMembersList();
        updateGlobalPrinterStatus();
    } else if (moduleName === 'tabwaterCutmeterScreen') {
        loadTabwaterCutmeters();
    } else if (moduleName === 'inventoryScreen') {
        loadInventoryIframeOnce();
    } else if (moduleName === 'settingsScreen') {
        updateGlobalPrinterStatus();
    }

    // 6. แสดงหน้าจอเป้าหมาย
    $(`#${moduleName}`).removeClass('is-hidden');
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function syncActiveNavigation(moduleName) {
    let navGroup = moduleName;
    if (['tabwaterRecordScreen', 'tabwaterRecordMemberSubzoneLists', 'tabwaterCutmeterScreen'].includes(moduleName)) {
        navGroup = 'tabwaterScreen';
    } else if (moduleName === 'depositScreen') {
        navGroup = 'recycleBankScreen';
    }

    document.querySelectorAll('#mobileBottomNav .bottom-nav-item').forEach(btn => {
        if (btn.getAttribute('data-screen') === navGroup) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });

    document.querySelectorAll('#sidebarNavList .sidebar-item').forEach(item => {
        if (item.getAttribute('data-target') === navGroup) {
            item.classList.add('active');
        } else {
            item.classList.remove('active');
        }
    });
}

function backToMenu() {
    navigateTo('mainScreen');
}

function backToMenuFromSettings() {
    navigateTo('mainScreen');
}

function toggleIconOnly() {
    const sidebar = document.getElementById('sidebarMenu');
    if (!sidebar) return;
    sidebar.classList.toggle('icon-only');
    if (sidebar.classList.contains('icon-only')) {
        $('.menu-link div').addClass('is-hidden');
    } else {
        $('.menu-link div').removeClass('is-hidden');
    }
}

function toggleFullSidebar() {
    const sidebar = document.getElementById('sidebarMenu');
    const assistiveIcon = document.getElementById('assistiveIcon');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (!sidebar) return;

    sidebar.classList.toggle('hidden-sidebar');
    const isHidden = sidebar.classList.contains('hidden-sidebar');

    if (assistiveIcon) {
        assistiveIcon.className = isHidden ? 'fa-solid fa-bars-staggered' : 'fa-solid fa-xmark';
    }
    if (backdrop) {
        backdrop.classList.toggle('is-hidden', isHidden);
    }
}

function closeFullSidebar() {
    const sidebar = document.getElementById('sidebarMenu');
    const assistiveIcon = document.getElementById('assistiveIcon');
    const backdrop = document.getElementById('sidebarBackdrop');
    if (sidebar) sidebar.classList.add('hidden-sidebar');
    if (assistiveIcon) assistiveIcon.className = 'fa-solid fa-bars-staggered';
    if (backdrop) backdrop.classList.add('is-hidden');
}

function switchSidebarMenu(element, menuName) {
    document.querySelectorAll('.sidebar-nav .sidebar-item').forEach(item => {
        item.classList.remove('active');
    });
    if (element) element.classList.add('active');

    switch (menuName) {
        case 'tabwater':
            navigateTo('tabwaterScreen');
            break;
        case 'recycle_bank':
            navigateTo('recycleBankScreen');
            break;
        case 'welfare':
            navigateTo('welfareScreen');
            break;
        case 'inventory':
            navigateTo('inventoryScreen');
            break;
        case 'settings':
            navigateTo('settingsScreen');
            break;
        default:
            navigateTo('mainScreen');
    }
}

// =========================================================================
//  💧 3. Tabwater Module (จดมิเตอร์น้ำประปา, สแกน QR, AI OCR & พิมพ์ใบแจ้งหนี้)
// =========================================================================

// =========================================================================
//  📡 Offline Bundle, Queue Sync & Local Zero-Gap Calculation Helpers
// =========================================================================

function getOfflineBundle() {
    try {
        const raw = localStorage.getItem(OFFLINE_BUNDLE_KEY);
        return raw ? JSON.parse(raw) : null;
    } catch (e) {
        return null;
    }
}

function saveOfflineBundle(bundle) {
    try {
        localStorage.setItem(OFFLINE_BUNDLE_KEY, JSON.stringify(bundle));
    } catch (e) {
        console.error('Failed to save offline bundle:', e);
    }
}

function getOfflineQueue() {
    try {
        const raw = localStorage.getItem(OFFLINE_QUEUE_KEY);
        return raw ? JSON.parse(raw) : [];
    } catch (e) {
        return [];
    }
}

function saveOfflineQueue(queue) {
    try {
        localStorage.setItem(OFFLINE_QUEUE_KEY, JSON.stringify(queue));
    } catch (e) {
        console.error('Failed to save offline queue:', e);
    }
}

function enqueueOfflineRecord(record) {
    const queue = getOfflineQueue();
    const idx = queue.findIndex(q => Number(q.invoice_id) === Number(record.invoice_id));
    if (idx >= 0) {
        queue[idx] = record;
    } else {
        queue.push(record);
    }
    saveOfflineQueue(queue);

    // อัปเดตสถานะสมาชิกใน Offline Bundle ด้วย (เพื่อให้ย้ายจาก init -> invoice ในเครื่องทันที)
    const bundle = getOfflineBundle();
    if (bundle && bundle.members_by_subzone) {
        for (const szId of Object.keys(bundle.members_by_subzone)) {
            const list = bundle.members_by_subzone[szId] || [];
            const member = list.find(m => Number(m.invoice_currrent_inv_period?.id) === Number(record.invoice_id));
            if (member && member.invoice_currrent_inv_period) {
                member.invoice_currrent_inv_period.status = 'invoice';
                member.invoice_currrent_inv_period.currentmeter = record.current_reading;
                member.invoice_currrent_inv_period.meter_recorded_at = record.recorded_at;
                member.last_meter_recording = record.current_reading;
            }
        }
        recomputeBundleSubzoneCounts(bundle);
        saveOfflineBundle(bundle);
    }

    updateOfflineUiBadges();
}

function recomputeBundleSubzoneCounts(bundle) {
    if (!bundle || !Array.isArray(bundle.undertaker_subzone) || !bundle.members_by_subzone) return;
    bundle.undertaker_subzone.forEach(sz => {
        const list = bundle.members_by_subzone[String(sz.subzone_id)] || [];
        sz.members_status_init = list.filter(m => m.invoice_currrent_inv_period?.status === 'init').length;
        sz.members_status_invoice = list.filter(m => m.invoice_currrent_inv_period?.status === 'invoice').length;
        sz.members_status_paid = list.filter(m => m.invoice_currrent_inv_period?.status === 'paid').length;
    });
}

function updateOfflineUiBadges() {
    const queue = getOfflineQueue();
    const queueCount = queue.length;
    const bundle = getOfflineBundle();
    const isOnline = navigator.onLine !== false;
    const isOfflineMode = tabwaterWorkMode === 'offline';

    // Network status badge
    const netBadge = document.getElementById('offlineNetworkBadge');
    if (netBadge) {
        netBadge.className = `badge rounded-pill ${isOnline ? 'bg-success' : 'bg-danger'}`;
        netBadge.textContent = isOnline ? '🟢 มีอินเทอร์เน็ต' : '🔴 ไม่มีอินเทอร์เน็ต';
    }

    // Mode toggle buttons on route screen
    const btnOn = document.getElementById('btnWorkModeOnline');
    const btnOff = document.getElementById('btnWorkModeOffline');
    if (btnOn && btnOff) {
        if (isOfflineMode) {
            btnOn.className = 'btn btn-sm btn-outline-primary fw-bold';
            btnOff.className = 'btn btn-sm btn-warning text-white fw-bold';
        } else {
            btnOn.className = 'btn btn-sm btn-primary text-white fw-bold';
            btnOff.className = 'btn btn-sm btn-outline-warning fw-bold';
        }
    }

    // Mode badge on member list screen
    const memberBadge = document.getElementById('membersWorkModeBadge');
    if (memberBadge) {
        memberBadge.className = `badge rounded-pill ${isOfflineMode ? 'bg-warning text-dark' : 'bg-primary'}`;
        memberBadge.textContent = isOfflineMode ? '🟠 โหมดออฟไลน์ (ปริ้นทันที)' : '🟢 โหมดออนไลน์';
    }

    // Queue count badges & sync buttons
    document.querySelectorAll('.offline-queue-count').forEach(el => { el.textContent = String(queueCount); });
    const btnSync1 = document.getElementById('btnSyncOfflineQueue');
    const btnSync2 = document.getElementById('membersBtnSyncQueue');
    if (btnSync1) btnSync1.classList.toggle('d-none', queueCount === 0);
    if (btnSync2) btnSync2.classList.toggle('d-none', queueCount === 0);

    // Offline bundle status text
    const statusText = document.getElementById('offlineBundleStatusText');
    if (statusText) {
        if (bundle && bundle.downloaded_at) {
            const subzoneCount = (bundle.undertaker_subzone || []).length;
            const totalMembers = Object.values(bundle.members_by_subzone || {}).reduce((acc, arr) => acc + arr.length, 0);
            const dt = new Date(bundle.downloaded_at).toLocaleString('th-TH', { dateStyle: 'short', timeStyle: 'short' });
            statusText.innerHTML = `✅ พร้อมใช้ออฟไลน์: <b>${subzoneCount} สาย / ${totalMembers} ราย</b> (โหลดเมื่อ ${dt})`;
        } else {
            statusText.textContent = 'ยังไม่ได้โหลดข้อมูล Offline ลงเครื่อง (แนะนำกดโหลดก่อนออกพื้นที่ไม่มีเน็ต)';
        }
    }
}

async function setTabwaterWorkMode(mode) {
    const nextMode = mode === 'offline' ? 'offline' : 'online';
    if (nextMode === 'offline' && !getOfflineBundle()) {
        if (navigator.onLine === false) {
            alert('ไม่พบข้อมูล Offline ในเครื่อง และตอนนี้ไม่มีอินเทอร์เน็ต กรุณาเชื่อมต่อเน็ตแล้วกด "โหลดข้อมูลไว้ใช้งาน Offline" ก่อนครับ');
            return;
        }
        const ok = await downloadOfflineBundle(false);
        if (!ok) return;
    }

    tabwaterWorkMode = nextMode;
    localStorage.setItem(WORK_MODE_KEY, tabwaterWorkMode);
    updateOfflineUiBadges();

    if (currentScreenGlobal === 'tabwaterRecordScreen') {
        await loadWaterRecordDashboard();
    } else if (currentScreenGlobal === 'tabwaterRecordMemberSubzoneLists') {
        await loadWaterMembersList();
    }
}

function toggleTabwaterWorkMode() {
    setTabwaterWorkMode(tabwaterWorkMode === 'offline' ? 'online' : 'offline');
}

async function downloadOfflineBundle(silent = false) {
    const staffId = sessionStorage.getItem('staff_id') || localStorage.getItem('staff_id');
    const orgId = sessionStorage.getItem('staff_org_id') || localStorage.getItem('staff_org_id');
    if (!staffId || !orgId) {
        if (!silent) alert('ไม่พบข้อมูลเจ้าหน้าที่หรือองค์กร');
        return false;
    }

    const btn = document.getElementById('btnDownloadOfflineBundle');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '⏳ กำลังโหลดข้อมูล...';
    }

    try {
        const res = await fetch(`${API_BASE_URL}/staff/tabwater/offline-bundle`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({ staff_id: staffId, org_id_fk: orgId })
        });
        const resData = await res.json();
        if (!res.ok || resData.code !== 200 || !resData.data) {
            if (!silent) alert(resData.message || 'โหลดข้อมูล Offline ไม่สำเร็จ');
            return false;
        }

        // คงค่าที่เคยจดค้างอยู่ในคิวไว้ทับบน Bundle ใหม่เพื่อไม่ให้สถานะที่ยังไม่ได้ซิงก์หาย
        const bundle = resData.data;
        const queue = getOfflineQueue();
        if (queue.length > 0 && bundle.members_by_subzone) {
            queue.forEach(q => {
                for (const szId of Object.keys(bundle.members_by_subzone)) {
                    const member = (bundle.members_by_subzone[szId] || []).find(m => Number(m.invoice_currrent_inv_period?.id) === Number(q.invoice_id));
                    if (member && member.invoice_currrent_inv_period) {
                        member.invoice_currrent_inv_period.status = 'invoice';
                        member.invoice_currrent_inv_period.currentmeter = q.current_reading;
                        member.invoice_currrent_inv_period.meter_recorded_at = q.recorded_at;
                        member.last_meter_recording = q.current_reading;
                    }
                }
            });
            recomputeBundleSubzoneCounts(bundle);
        }

        saveOfflineBundle(bundle);
        currentBillingMeta = bundle;
        updateOfflineUiBadges();
        if (!silent) showSuccessToast('📥 โหลดข้อมูล Offline พร้อมใช้งานแล้ว!');
        if (currentScreenGlobal === 'tabwaterRecordScreen') {
            await loadWaterRecordDashboard();
        }
        return true;
    } catch (e) {
        console.error('Download offline bundle error:', e);
        if (!silent) alert('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อโหลดข้อมูล Offline ได้');
        return false;
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }
}

async function syncOfflineQueue(isAuto = false) {
    if (isSyncingOfflineQueue) return;
    const queue = getOfflineQueue();
    if (queue.length === 0) {
        if (!isAuto) showSuccessToast('ไม่มีข้อมูลค้างอัปโหลด');
        return;
    }
    if (navigator.onLine === false) {
        if (!isAuto) alert('ขณะนี้ยังไม่มีอินเทอร์เน็ต กรุณาลองใหม่เมื่อมีสัญญาณ');
        return;
    }

    isSyncingOfflineQueue = true;
    try {
        if (!isAuto && typeof Swal !== 'undefined') {
            Swal.fire({
                title: `กำลังอัปโหลด ${queue.length} รายการ...`,
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
        }

        const res = await fetch(`${API_BASE_URL}/staff/tabwater/sync-offline`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({ records: queue })
        });
        const resData = await res.json();
        if (!res.ok || resData.code !== 200) {
            if (!isAuto) {
                if (typeof Swal !== 'undefined') Swal.close();
                alert(resData.message || 'อัปโหลดข้อมูลไม่สำเร็จ');
            }
            return;
        }

        const syncedSet = new Set((resData.synced || []).map(Number));
        const failedIds = new Set((resData.failed || []).map(f => Number(f.invoice_id)));
        const remaining = queue.filter(item => !syncedSet.has(Number(item.invoice_id)) && !failedIds.has(Number(item.invoice_id)));
        saveOfflineQueue(remaining);
        updateOfflineUiBadges();

        if (getOfflineBundle()) {
            await downloadOfflineBundle(true);
        }
        if (currentScreenGlobal === 'tabwaterRecordScreen') {
            await loadWaterRecordDashboard();
        } else if (currentScreenGlobal === 'tabwaterRecordMemberSubzoneLists') {
            await loadWaterMembersList();
        }

        if (typeof Swal !== 'undefined' && !isAuto) Swal.close();
        if (resData.failed && resData.failed.length > 0 && !isAuto) {
            const reasons = resData.failed.map(f => `#${f.invoice_id}: ${f.reason}`).join('\n');
            alert(`อัปโหลดสำเร็จ ${resData.synced?.length || 0} รายการ\nไม่สำเร็จ:\n${reasons}`);
        } else {
            showSuccessToast(`☁️ อัปโหลดสำเร็จ ${resData.synced?.length || 0} รายการ`);
        }
    } catch (e) {
        console.error('Sync offline queue error:', e);
        if (!isAuto) {
            if (typeof Swal !== 'undefined') Swal.close();
            alert('ไม่สามารถติดต่อเซิร์ฟเวอร์ได้');
        }
    } finally {
        isSyncingOfflineQueue = false;
    }
}

function buildPromptPayPayloadLocal(promptPayId, amount) {
    const digits = String(promptPayId || '').replace(/\D+/g, '');
    let proxyType = '';
    let proxyId = digits;
    if (digits.length === 10 && digits.startsWith('0')) {
        proxyType = '01';
        proxyId = '0066' + digits.slice(1);
    } else if (digits.length === 13) {
        proxyType = '02';
    } else if (digits.length === 15) {
        proxyType = '03';
    } else {
        return '';
    }
    if (!(amount > 0)) return '';

    const tlv = (tag, val) => `${tag}${String(val.length).padStart(2, '0')}${val}`;
    const merchantAccount = tlv('00', 'A000000677010111') + tlv(proxyType, proxyId);
    const payload = tlv('00', '01')
        + tlv('01', '12')
        + tlv('29', merchantAccount)
        + tlv('52', '0000')
        + tlv('53', '764')
        + tlv('54', Number(amount).toFixed(2))
        + tlv('58', 'TH')
        + tlv('59', 'PROMPTPAY')
        + tlv('60', 'BANGKOK')
        + tlv('62', tlv('05', 'ANNUALTRASH'))
        + '6304';

    let crc = 0xFFFF;
    for (let i = 0; i < payload.length; i++) {
        crc ^= payload.charCodeAt(i) << 8;
        for (let bit = 0; bit < 8; bit++) {
            crc = (crc & 0x8000) !== 0 ? ((crc << 1) ^ 0x1021) : (crc << 1);
            crc &= 0xFFFF;
        }
    }
    return payload + crc.toString(16).toUpperCase().padStart(4, '0');
}

function resolveQrRefValueLocal(source, ctx, fallback = '0') {
    let raw = fallback;
    switch (source) {
        case 'meter_id': raw = ctx.meter_id ?? fallback; break;
        case 'meternumber': raw = ctx.meternumber || ctx.meter_id || fallback; break;
        case 'user_id': raw = ctx.user_id ?? fallback; break;
        case 'id_card': raw = String(ctx.id_card || '').replace(/\D+/g, '') || fallback; break;
        case 'invoice_id': raw = ctx.invoice_id ?? fallback; break;
        case 'acc_trans_id_fk': raw = ctx.acc_trans_id_fk ?? ctx.invoice_id ?? fallback; break;
        case 'inv_no': raw = String(ctx.inv_no || '').replace(/\W+/g, '') || ctx.invoice_id || fallback; break;
        case 'inv_period_id': raw = ctx.inv_period_id ?? fallback; break;
        case 'org_code': raw = ctx.org_code || fallback; break;
        default: raw = ctx.invoice_id ?? ctx.meter_id ?? fallback;
    }
    const trimmed = String(raw ?? '').trim();
    return trimmed !== '' ? trimmed : fallback;
}

function buildLocalQrData(qrConfig, meterId, invoiceId, netPaid, context = {}) {
    if (!qrConfig || !qrConfig.type || qrConfig.type === 'none' || !(netPaid > 0)) {
        return { enabled: false };
    }
    if (qrConfig.type === 'static_image' && qrConfig.image_url) {
        return { enabled: true, type: 'static_image', mode: 'image', image_url: qrConfig.image_url, label: qrConfig.label || '' };
    }
    if (qrConfig.type === 'promptpay' && qrConfig.id) {
        const payload = buildPromptPayPayloadLocal(qrConfig.id, netPaid);
        return payload
            ? { enabled: true, type: 'promptpay', mode: 'payload', payload, label: qrConfig.label || '' }
            : { enabled: false };
    }
    if (qrConfig.type === 'bill_payment' && qrConfig.id) {
        const billerId = String(qrConfig.id).replace(/\D+/g, '');
        if (!billerId) return { enabled: false };
        const mPad = String(meterId || '0').padStart(18, '0');
        const iPad = String(invoiceId || '0').padStart(18, '0');
        const satang = String(Math.round(netPaid * 100));
        return { enabled: true, type: 'bill_payment', mode: 'payload', payload: `|${billerId}\r\n${mPad}\r\n${iPad}\r\n${satang}`, label: qrConfig.label || '' };
    }
    if (qrConfig.type === 'bank_format') {
        const rawId = String(qrConfig.id || '').trim();
        const billerId = rawId.replace(/\D+/g, '') || rawId;
        const padWidth = Math.max(0, Math.min(32, parseInt(qrConfig.ref_pad ?? 18, 10) || 0));
        const mergedCtx = {
            meter_id: meterId,
            invoice_id: invoiceId,
            org_code: qrConfig.org_code || '',
            ...context
        };
        const rawR1 = resolveQrRefValueLocal(qrConfig.ref1_source || 'meter_id', mergedCtx, '0');
        const rawR2 = resolveQrRefValueLocal(qrConfig.ref2_source || 'invoice_id', mergedCtx, '0');
        const ref1 = padWidth > 0 ? rawR1.padStart(padWidth, '0') : rawR1;
        const ref2 = padWidth > 0 ? rawR2.padStart(padWidth, '0') : rawR2;
        const satang = String(Math.round(netPaid * 100));
        const amountDec = Number(netPaid).toFixed(2);
        const amountPad10 = satang.padStart(10, '0');
        const tpl = (qrConfig.format && String(qrConfig.format).trim() !== '')
            ? String(qrConfig.format)
            : '|{biller_id}\r\n{ref1}\r\n{ref2}\r\n{amount_satang}';
        const payload = tpl
            .replace(/\\r\\n/g, '\r\n')
            .replace(/\\n/g, '\n')
            .replace(/\{biller_id\}/g, billerId)
            .replace(/\{ref1\}/g, ref1)
            .replace(/\{ref2\}/g, ref2)
            .replace(/\{ref1_raw\}/g, rawR1)
            .replace(/\{ref2_raw\}/g, rawR2)
            .replace(/\{amount_satang\}/g, satang)
            .replace(/\{amount\}/g, amountDec)
            .replace(/\{amount_pad10\}/g, amountPad10)
            .replace(/\{org_code\}/g, mergedCtx.org_code || '');
        if (payload !== '') {
            return { enabled: true, type: 'bank_format', mode: 'payload', payload, label: qrConfig.label || '' };
        }
    }
    return { enabled: false };
}

function formatInvoiceRef(invoiceId, budgetYearName, precomputedRef) {
    if (precomputedRef) return String(precomputedRef);
    const idDigits = String(invoiceId ?? '').replace(/\D+/g, '');
    if (!idDigits) return '-';
    const yearDigits = String(budgetYearName ?? '').replace(/\D+/g, '');
    const yy = yearDigits.length >= 2
        ? yearDigits.slice(-2)
        : String(new Date().getFullYear() + 543).slice(-2);
    return `INV${yy}${idDigits.padStart(5, '0')}`;
}

function calculateWaterBillLocal(member, meta, currentReading, recordedAtIso) {
    const inv = member.invoice_currrent_inv_period;
    const lastMeter = parseInt(inv.lastmeter ?? member.last_meter_recording ?? 0, 10) || 0;
    const waterUsed = Math.max(0, parseInt(currentReading, 10) - lastMeter);

    const rateConfig = meta?.rate_configs?.[String(member.metertype_id)] || null;
    let waterCharge = 0;
    let reserveMeter = 0;
    let vatPercent = 0;

    if (rateConfig) {
        const minCharge = parseFloat(rateConfig.min_usage_charge || 0);
        vatPercent = parseFloat(rateConfig.vat || 0);

        if (parseInt(rateConfig.charge_min_only_zero_use || 0, 10) === 1) {
            reserveMeter = waterUsed === 0 ? minCharge : 0;
        } else {
            reserveMeter = minCharge;
        }

        if (parseInt(rateConfig.pricing_type_id, 10) === 1) {
            waterCharge = waterUsed * parseFloat(rateConfig.fixed_rate_per_unit || 0);
        } else {
            const calcType = parseInt(rateConfig.tier_calculation_type || 1, 10);
            const tiers = rateConfig.tiers || [];
            if (calcType === 2) {
                const matched = tiers.find(t => t.min_units <= waterUsed && (t.max_units === null || t.max_units >= waterUsed));
                const rate = matched ? parseFloat(matched.rate_per_unit || 0) : (tiers[0] ? parseFloat(tiers[0].rate_per_unit || 0) : 0);
                waterCharge = waterUsed * rate;
            } else {
                let remaining = waterUsed;
                for (const t of tiers) {
                    if (remaining <= 0) break;
                    const minU = parseInt(t.min_units, 10);
                    const maxU = t.max_units !== null ? parseInt(t.max_units, 10) : Number.MAX_SAFE_INTEGER;
                    const cap = minU === 0 ? (maxU - minU) : (maxU - minU + 1);
                    const usedInTier = Math.min(remaining, cap);
                    waterCharge += usedInTier * parseFloat(t.rate_per_unit || 0);
                    remaining -= usedInTier;
                }
            }
        }
    }

    const subtotal = waterCharge + reserveMeter;
    const vatAmount = Math.round(((subtotal * vatPercent) / 100) * 100) / 100;
    const totalPaid = Math.round((subtotal + vatAmount) * 100) / 100;

    const owes = Array.isArray(member.owes) ? member.owes : [];
    const owePaidSum = owes.reduce((s, o) => s + parseFloat(o.totalpaid || 0), 0);
    const netPaid = Math.round((totalPaid + owePaidSum) * 100) / 100;

    const recDateObj = recordedAtIso ? new Date(recordedAtIso) : new Date();
    let expireDate = null;
    const expireDays = parseInt(meta?.expire_days || 0, 10);
    if (expireDays > 0) {
        const d = new Date(recDateObj.getTime());
        d.setDate(d.getDate() + expireDays);
        expireDate = d.toISOString();
    } else if (meta?.invoice_period?.enddate) {
        expireDate = meta.invoice_period.enddate;
    } else {
        const d = new Date(recDateObj.getTime());
        d.setDate(d.getDate() + 15);
        expireDate = d.toISOString();
    }

    const user = member.user || {};
    const userName = `${user.prefix || ''}${user.firstname || ''} ${user.lastname || ''}`.trim() || '-';
    const meterId = member.meter_id || member.id;
    const qrData = buildLocalQrData(meta?.qr_config, meterId, inv.id, netPaid, {
        meter_id: meterId,
        meternumber: member.meternumber || '',
        user_id: user.id || '',
        id_card: user.id_card || '',
        invoice_id: inv.id,
        acc_trans_id_fk: inv.acc_trans_id_fk || inv.id,
        inv_no: inv.inv_no || inv.full_inv_no || String(inv.id),
        inv_period_id: inv.inv_period_id_fk || meta?.invoice_period?.id || ''
    });

    return {
        user: {
            name: userName,
            address: member.meter_address || '',
            zone: member.undertake_zone?.zone_name || '',
            subname: member.submeter_name || ''
        },
        owes,
        org: meta?.org || {},
        qr: qrData,
        owe_paid_sum: owePaidSum,
        invoice_id: inv.id,
        invoice_ref: formatInvoiceRef(inv.id, meta?.invoice_period?.budgetyear_name, inv.invoice_ref),
        inv_no: inv.inv_no || inv.full_inv_no || String(inv.id),
        inv_period_name: meta?.invoice_period?.inv_p_name || '-',
        recorded_at: recDateObj.toISOString(),
        expire_date: expireDate,
        meternumber: member.meternumber || '-',
        meter_id: meterId,
        lastmeter: lastMeter,
        currentmeter: parseInt(currentReading, 10),
        water_used: waterUsed,
        paid: waterCharge,
        reserve_meter: reserveMeter,
        vat: vatAmount,
        totalpaid: totalPaid,
        status: 'invoice',
        net_paid: netPaid
    };
}

function renderSubzoneCards(subzones, invPeriodName) {
    currentSubzonesData = subzones || [];
    if (invPeriodName) {
        $('.inv_period').html('รอบบิลที่ ' + invPeriodName);
    }

    let text = '';
    if (currentSubzonesData.length === 0) {
        text = `<div class="col-12 text-center text-muted py-4">ไม่พบข้อมูลเขตรับผิดชอบ (Subzone)</div>`;
    } else {
        currentSubzonesData.forEach((element, i) => {
            const zoneName = element.subzone?.zone?.zone_name || 'ไม่ระบุโซน';
            const subzoneName = element.subzone?.subzone_name || 'ไม่ระบุสาย';

            text += `
                <div class="col-12">
                    <div class="soft-card p-0 overflow-hidden mb-2 border-0 shadow-sm">
                        <div class="bg-primary text-white p-3 d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mb-0 fw-bold text-white">${zoneName}</h6>
                                <small class="text-white-50">${subzoneName}</small>
                            </div>
                            <span class="badge bg-white text-primary rounded-pill px-3 py-1 fw-bold">
                                ทั้งหมด ${element.members || 0} ราย
                            </span>
                        </div>
                        <div class="p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="small text-muted">ชำระค่าน้ำประปาแล้ว</span>
                                <span class="badge bg-success rounded-pill">${element.members_status_paid || 0} คน</span>
                            </div>

                            <div class="row g-2 align-items-center mb-2">
                                <div class="col-7">
                                    <small class="d-block text-muted">บันทึกเลขมิเตอร์แล้ว</small>
                                    <span class="badge bg-success">${element.members_status_invoice || 0} คน</span>
                                </div>
                                <div class="col-5">
                                    <button type="button" data-subzone_id="${element.subzone_id}" data-undertaker_subzone_index="${i}"
                                        class="btn btn-sm btn-outline-success rounded-pill w-100 fw-bold goto_edit_subzone_selected_btn ${element.members_status_invoice === 0 ? 'd-none' : ''}">
                                        ✏️ แก้ไขข้อมูล
                                    </button>
                                </div>
                            </div>

                            <div class="row g-2 align-items-center">
                                <div class="col-7">
                                    <small class="d-block text-muted">ยังไม่บันทึกเลขมิเตอร์</small>
                                    <span class="badge bg-warning text-dark">${element.members_status_init || 0} คน</span>
                                </div>
                                <div class="col-5">
                                    <button type="button" data-subzone_id="${element.subzone_id}" data-undertaker_subzone_index="${i}"
                                        class="btn btn-sm btn-primary rounded-pill text-white w-100 fw-bold goto_members_subzone_selected_btn ${element.members_status_init === 0 ? 'd-none' : ''}">
                                        📝 จดมิเตอร์
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });
    }
    $('#subzone').html(text);
    updateOfflineUiBadges();
}

async function loadWaterRecordDashboard() {
    const staffId = sessionStorage.getItem('staff_id') || localStorage.getItem('staff_id');
    const orgId = sessionStorage.getItem('staff_org_id') || localStorage.getItem('staff_org_id');
    const staffName = sessionStorage.getItem('staff_name') || localStorage.getItem('staff_name');

    if (!staffId || !orgId) {
        console.warn('ไม่พบข้อมูลเจ้าหน้าที่ หรือยังไม่ได้เลือกองค์กร');
        return;
    }

    if (staffName) {
        $('.twman_name').html(staffName);
    }

    updateOfflineUiBadges();

    // หากตั้งเป็นโหมด Offline หรือไม่มีเน็ต ให้ดึงจาก Offline Bundle ในเครื่องทันที
    const offlineBundle = getOfflineBundle();
    if (tabwaterWorkMode === 'offline' || navigator.onLine === false) {
        if (offlineBundle && Array.isArray(offlineBundle.undertaker_subzone)) {
            currentBillingMeta = offlineBundle;
            recomputeBundleSubzoneCounts(offlineBundle);
            renderSubzoneCards(offlineBundle.undertaker_subzone, offlineBundle.invoice_period?.inv_p_name);
            return;
        }
        $('#subzone').html(`<div class="col-12 text-center text-danger py-4">ยังไม่ได้โหลดข้อมูล Offline และไม่มีสัญญาณอินเทอร์เน็ต</div>`);
        return;
    }

    $('#subzone').html(`
        <div class="col-12 text-center py-5">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-2 text-muted small">กำลังดึงข้อมูลเส้นทางจดมิเตอร์น้ำประปา...</p>
        </div>
    `);

    try {
        const response = await fetch(`${API_BASE_URL}/staff/tabwater/service-data`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                staff_id: staffId,
                org_id_fk: orgId,
                service_type: 'water'
            })
        });

        const resData = await response.json();
        if (resData.code !== 200 || !resData.data) {
            $('#subzone').html(`<div class="col-12 text-center text-danger py-4">${resData.message || 'ดึงข้อมูลไม่สำเร็จ'}</div>`);
            return;
        }

        renderSubzoneCards(resData.data.undertaker_subzone || [], resData.data.invoice_period?.inv_p_name);
    } catch (error) {
        console.error('API Error:', error);
        if (offlineBundle && Array.isArray(offlineBundle.undertaker_subzone)) {
            currentBillingMeta = offlineBundle;
            recomputeBundleSubzoneCounts(offlineBundle);
            renderSubzoneCards(offlineBundle.undertaker_subzone, offlineBundle.invoice_period?.inv_p_name);
            showSuccessToast('⚠️ ไม่มีเน็ต — แสดงข้อมูลจาก Offline แทน');
        } else {
            $('#subzone').html(`<div class="col-12 text-center text-danger py-4">เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์</div>`);
        }
    }
}

$(document).on('click', '.goto_members_subzone_selected_btn, .goto_edit_subzone_selected_btn', function () {
    const subzone_id_selected = $(this).data('subzone_id');
    const index = $(this).data('undertaker_subzone_index');
    const isEditMode = $(this).hasClass('goto_edit_subzone_selected_btn');
    const statusFilter = isEditMode ? 'invoice' : 'init';

    sessionStorage.setItem('water_list_status_filter', statusFilter);
    localStorage.setItem('water_list_status_filter', statusFilter);

    sessionStorage.setItem('subzone_id_selected', JSON.stringify(subzone_id_selected));
    sessionStorage.setItem('subzone_index_selected', index);
    localStorage.setItem('subzone_id_selected', JSON.stringify(subzone_id_selected));
    localStorage.setItem('subzone_index_selected', index);

    if (currentSubzonesData[index]) {
        const serialized = JSON.stringify(currentSubzonesData[index]);
        sessionStorage.setItem('subzone_selected', serialized);
        localStorage.setItem('subzone_selected', serialized);
    }

    navigateTo('tabwaterRecordMemberSubzoneLists');
});

function applyWaterListModeTheme(statusFilter) {
    const isEdit = statusFilter === 'invoice';
    const header = document.getElementById('waterMembersHeader');
    const headerTitle = document.getElementById('waterMembersHeaderTitle');
    const badge = document.getElementById('progressBadge');
    const banner = document.getElementById('waterModeBanner');
    const modalHeader = document.getElementById('recordMeterModalHeader');
    const modalTitle = document.getElementById('recordMeterModalTitle');

    if (header) {
        header.classList.remove('bg-primary', 'bg-warning');
        header.style.backgroundColor = isEdit ? '#d97706' : '';
        if (!isEdit) header.classList.add('bg-primary');
    }
    if (headerTitle) {
        headerTitle.textContent = isEdit ? '✏️ แก้ไขเลขมิเตอร์ (จดแล้ว)' : '📝 จดมิเตอร์น้ำ (รอบปัจจุบัน)';
    }
    if (badge) {
        badge.classList.remove('text-primary', 'text-warning');
        badge.style.color = isEdit ? '#b45309' : '';
        if (!isEdit) badge.classList.add('text-primary');
    }
    if (banner) {
        if (isEdit) {
            banner.style.background = '#fff7ed';
            banner.style.color = '#9a3412';
            banner.style.borderLeft = '5px solid #d97706';
            banner.innerHTML = '<span>✏️ โหมดแก้ไขข้อมูล — แสดงเฉพาะรายการที่จดแล้วและยังไม่ชำระ (status: invoice)</span>';
        } else {
            banner.style.background = '#e7f1ff';
            banner.style.color = '#084298';
            banner.style.borderLeft = '5px solid #0d6efd';
            banner.innerHTML = '<span>📝 โหมดจดมิเตอร์ใหม่ — แสดงเฉพาะรายการที่ยังไม่จด (status: init)</span>';
        }
    }
    if (modalHeader) {
        modalHeader.classList.remove('bg-primary');
        modalHeader.style.backgroundColor = isEdit ? '#d97706' : '';
        if (!isEdit) modalHeader.classList.add('bg-primary');
    }
    if (modalTitle) {
        modalTitle.textContent = isEdit ? '✏️ แก้ไขเลขมิเตอร์น้ำ (บิลที่จดแล้ว)' : '📝 บันทึกเลขมิเตอร์น้ำ';
    }
}

async function loadWaterMembersList() {
    const container = document.getElementById('membersListContainer');
    const subzoneSelectedRaw = sessionStorage.getItem('subzone_selected') || localStorage.getItem('subzone_selected');
    if (!subzoneSelectedRaw) return;

    const subzoneSelected = JSON.parse(subzoneSelectedRaw);
    const statusFilter = sessionStorage.getItem('water_list_status_filter') || localStorage.getItem('water_list_status_filter') || 'init';
    applyWaterListModeTheme(statusFilter);
    updateOfflineUiBadges();

    if (document.getElementById('currentSubzoneTitle')) {
        document.getElementById('currentSubzoneTitle').innerText = `สาย: ${subzoneSelected.subzone?.subzone_name || ''}`;
    }

    const renderListAndIndex = (members) => {
        (members || []).forEach(m => {
            if (m.invoice_currrent_inv_period?.id) {
                currentMembersMap[String(m.invoice_currrent_inv_period.id)] = m;
            }
        });
        renderMembersCardList(members);
        if (document.getElementById('progressBadge')) {
            document.getElementById('progressBadge').innerText = `${(members || []).length} ราย`;
        }
    };

    const offlineBundle = getOfflineBundle();
    if (tabwaterWorkMode === 'offline' || navigator.onLine === false) {
        if (offlineBundle && offlineBundle.members_by_subzone) {
            currentBillingMeta = offlineBundle;
            const list = (offlineBundle.members_by_subzone[String(subzoneSelected.subzone_id)] || [])
                .filter(m => m.invoice_currrent_inv_period?.status === statusFilter);
            renderListAndIndex(list);
            return;
        }
        if (container) container.innerHTML = `<div class="text-center text-danger py-4">ไม่พบข้อมูล Offline ในเครื่อง กรุณาเชื่อมต่อเน็ตแล้วกดโหลดข้อมูล Offline ก่อน</div>`;
        return;
    }

    if (container) {
        container.innerHTML = `<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>`;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/staff/tabwater/members`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                subzone_id: subzoneSelected.subzone_id,
                status: statusFilter
            })
        });

        const resData = await response.json();
        if (resData.code === 200) {
            if (resData.meta) {
                currentBillingMeta = resData.meta;
            }
            renderListAndIndex(resData.data);
        } else {
            if (container) container.innerHTML = `<div class="text-center text-danger py-4">${resData.message}</div>`;
        }
    } catch (error) {
        console.error('Error loading members:', error);
        if (offlineBundle && offlineBundle.members_by_subzone) {
            currentBillingMeta = offlineBundle;
            const list = (offlineBundle.members_by_subzone[String(subzoneSelected.subzone_id)] || [])
                .filter(m => m.invoice_currrent_inv_period?.status === statusFilter);
            renderListAndIndex(list);
            showSuccessToast('⚠️ ไม่มีเน็ต — ใช้ข้อมูล Offline ชั่วคราว');
        } else if (container) {
            container.innerHTML = `<div class="text-center text-danger py-4">ไม่สามารถดึงข้อมูลสมาชิกได้</div>`;
        }
    }
}

function renderMembersCardList(members) {
    const container = document.getElementById('membersListContainer');
    if (!container) return;

    container.innerHTML = '';

    if (!members || members.length === 0) {
        container.innerHTML = `<div class="text-center text-muted py-4">ไม่พบรายชื่อสมาชิกในสายนี้</div>`;
        return;
    }

    members.forEach((item) => {
        const user = item.user || {};
        const userName = `${user.firstname || ''} ${user.lastname || ''}`.trim() || 'ไม่ระบุชื่อ';
        const address = item.meter_address || 'ไม่ระบุบ้านเลขที่';
        const currentInvoice = (item.invoice_currrent_inv_period && Object.keys(item.invoice_currrent_inv_period).length > 0)
            ? item.invoice_currrent_inv_period
            : null;

        const invoiceId = currentInvoice ? currentInvoice.id : null;
        const isMeterRecorded = currentInvoice && currentInvoice.status !== 'init';
        const lastMeter = currentInvoice && currentInvoice.lastmeter !== null && currentInvoice.lastmeter !== undefined
            ? currentInvoice.lastmeter
            : (item.last_meter_recording || 0);
        const currentReading = isMeterRecorded ? (currentInvoice.currentmeter ?? '') : '';

        const statusBadge = isMeterRecorded
            ? `<span class="badge rounded-pill" style="background:#d97706;">จดแล้ว (${currentInvoice.currentmeter})</span>`
            : `<span class="badge bg-warning text-dark rounded-pill">ยังไม่จด</span>`;

        const safeUserName = userName.replace(/'/g, "\\'");

        const cardHtml = `
            <div class="col-12 member-card-item mb-2">
                <div class="soft-card p-3 mb-0 border-0 shadow-sm">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="fw-bold fs-6 text-primary">🏠 บ้านเลขที่ ${address}</span>
                            <h6 class="mb-0 text-dark fw-bold mt-1">${userName}</h6>
                        </div>
                        <div>${statusBadge}</div>
                    </div>

                    <div class="bg-light rounded-3 p-2 mb-3 d-flex justify-content-between align-items-center">
                        <small class="text-muted">เลขมิเตอร์เดิม: <strong class="text-dark">${lastMeter}</strong></small>
                        <small class="text-muted">รหัสมิเตอร์: <strong class="text-dark">${item.meternumber || '-'}</strong></small>
                    </div>

                    <button type="button" onclick="openRecordMeterModal(${item.id}, '${safeUserName}', ${lastMeter}, ${invoiceId}, '${currentReading}')"
                            class="btn ${isMeterRecorded ? 'btn-warning text-white' : 'btn-primary'} w-100 rounded-pill fw-bold">
                        ${isMeterRecorded ? '✏️ แก้ไขเลขมิเตอร์' : '📝 บันทึกเลขมิเตอร์'}
                    </button>
                </div>
            </div>
        `;
        container.innerHTML += cardHtml;
    });
}

function openQrScannerTabwaterModal() {
    const modalEl = document.getElementById('qrScannerTabwaterModal');
    if (!modalEl) return;
    const qrModal = bootstrap.Modal.getOrCreateInstance(modalEl);
    qrModal.show();

    modalEl.addEventListener('shown.bs.modal', function () {
        if (!html5QrCodeForTabwater) {
            html5QrCodeForTabwater = new Html5Qrcode('qr-reader');
        }

        html5QrCodeForTabwater.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            (decodedText) => {
                const searchInput = document.getElementById('searchMemberInput');
                if (searchInput) {
                    searchInput.value = decodedText;
                    searchInput.dispatchEvent(new Event('input'));
                }
                closeQrScannerTabwaterModal();
            },
            () => {}
        ).catch(err => {
            console.error('ไม่สามารถเปิดกล้องได้:', err);
            alert('ไม่สามารถเปิดใช้งานกล้องได้ กรุณาตรวจสอบสิทธิ์การอนุญาตกล้อง');
        });
    }, { once: true });
}

function closeQrScannerTabwaterModal() {
    const modalEl = document.getElementById('qrScannerTabwaterModal');
    const modal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;

    if (html5QrCodeForTabwater && html5QrCodeForTabwater.isScanning) {
        html5QrCodeForTabwater.stop().then(() => {
            if (modal) modal.hide();
        }).catch(err => console.error('Error stopping scanner:', err));
    } else if (modal) {
        modal.hide();
    }
}

let meterInputMode = (typeof localStorage !== 'undefined' && localStorage.getItem('meter_input_mode')) || 'atm';
let atmMeterBuffer = '';
let atmMeterUntouched = false;
const ATM_SENTINEL = '_';
const HIGH_WATER_USAGE_THRESHOLD = 200;

function evaluateMeterUsageAnomaly(lastMeterVal, currentMeterVal) {
    const rawDiff = currentMeterVal - lastMeterVal;
    const usage = rawDiff < 0 ? 0 : rawDiff;

    let anomalyType = 'ok';
    let message = '';
    if (currentMeterVal < lastMeterVal) {
        anomalyType = 'under';
        message = `⚠️ เลขครั้งนี้ (${currentMeterVal.toLocaleString()}) น้อยกว่าครั้งก่อน (${lastMeterVal.toLocaleString()}) โปรดตรวจสอบก่อนบันทึก`;
    } else if (rawDiff >= HIGH_WATER_USAGE_THRESHOLD) {
        anomalyType = 'spike';
        message = `⚠️ ใช้น้ำสูงผิดปกติ +${rawDiff.toLocaleString()} ลบ.ม. (ครั้งก่อน ${lastMeterVal.toLocaleString()} → ครั้งนี้ ${currentMeterVal.toLocaleString()}) เช็กว่ากรอกผิดหลักหรือไม่`;
    }

    return { usage, rawDiff, anomalyType, message };
}

function calculateWaterUsage() {
    const lastMeterVal = parseFloat(document.getElementById('modalLastMeterInput')?.value) || 0;
    const currentMeterVal = parseFloat(document.getElementById('modalCurrentMeterInput')?.value) || 0;
    const { usage, anomalyType, message } = evaluateMeterUsageAnomaly(lastMeterVal, currentMeterVal);

    const usageEl = document.getElementById('modalWaterUsageText');
    if (usageEl) {
        usageEl.innerText = usage.toLocaleString('en-US', { maximumFractionDigits: 0 });
    }

    const usageBox = document.getElementById('modalUsageAlertBox');
    const warnEl = document.getElementById('modalMeterWarning');
    if (usageBox) {
        usageBox.classList.remove('alert-info', 'alert-warning', 'alert-danger');
        usageBox.classList.add(
            anomalyType === 'under' ? 'alert-danger' : (anomalyType === 'spike' ? 'alert-warning' : 'alert-info')
        );
    }
    if (warnEl) {
        if (anomalyType !== 'ok') {
            warnEl.className = `alert ${anomalyType === 'under' ? 'alert-danger' : 'alert-warning'} py-2 px-3 rounded-3 mb-3 small fw-bold text-start`;
            warnEl.textContent = message;
        } else {
            warnEl.classList.add('d-none');
            warnEl.textContent = '';
        }
    }

    return usage;
}

function renderMeterDigitsFromNumber(numOrStr, isUntouchedPrefill = false) {
    const clean = String(numOrStr ?? '').replace(/[^0-9]/g, '');
    const padded = (clean || '0').padStart(4, '0').slice(-4);
    const numVal = parseInt(padded, 10) || 0;

    let firstNonZeroIdx = padded.search(/[1-9]/);
    if (firstNonZeroIdx === -1) firstNonZeroIdx = 3;

    ['digit1', 'digit2', 'digit3', 'digit4'].forEach((id, idx) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.value = padded[idx] || '0';
        const isLeadingZero = idx < firstNonZeroIdx;
        el.classList.toggle('text-muted', isUntouchedPrefill || isLeadingZero);
        el.classList.toggle('bg-light', isUntouchedPrefill || isLeadingZero);
        el.classList.toggle('text-dark', !isUntouchedPrefill && !isLeadingZero);
    });

    const mainInput = document.getElementById('modalCurrentMeterInput');
    if (mainInput) mainInput.value = numVal;
    calculateWaterUsage();
}

function syncHiddenAtmCatcher() {
    const hidden = document.getElementById('hiddenMeterInput');
    if (!hidden) return;
    hidden.value = ATM_SENTINEL + atmMeterBuffer;
    try {
        const endPos = hidden.value.length;
        hidden.setSelectionRange(endPos, endPos);
    } catch (_) {}
}

function applyMeterInputModeUI() {
    const btn = document.getElementById('btnToggleMeterInputMode');
    const hint = document.getElementById('meterInputHintText');
    const hidden = document.getElementById('hiddenMeterInput');

    if (meterInputMode === 'atm') {
        if (btn) {
            btn.textContent = '⌨️ พิมพ์ชิดขวา (ATM)';
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-outline-primary');
        }
        if (hint) {
            hint.textContent = 'พิมพ์ตัวเลขต่อเนื่องได้เลย ระบบจัดชิดขวาอัตโนมัติ (เช่น 872 → 0872, 1015 → 1015)';
        }
        if (hidden) {
            hidden.style.display = 'block';
            syncHiddenAtmCatcher();
        }
    } else {
        if (btn) {
            btn.textContent = '👆 แตะแก้ทีละหลัก';
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-outline-secondary');
        }
        if (hint) {
            hint.textContent = 'เริ่มที่หลักของครั้งก่อน (แตะหลักซ้ายเพื่อข้ามหลัก 99 → 100 ได้ทันที)';
        }
        if (hidden) {
            hidden.style.display = 'none';
        }
    }
}

let meterOcrStream = null;
let meterOcrTorchEnabled = false;
let meterOcrWorkerPromise = null;
let currentMeterEvidenceBase64 = null;
let currentMeterEvidenceSizeBytes = 0;
let currentMeterEvidenceExistingUrl = null;
const METER_EVIDENCE_TARGET_BYTES = 20 * 1024; // ~20 KB

function estimateDataUrlBytes(dataUrl) {
    if (!dataUrl || !dataUrl.includes(',')) return 0;
    const b64 = dataUrl.split(',')[1] || '';
    const padding = b64.endsWith('==') ? 2 : (b64.endsWith('=') ? 1 : 0);
    return Math.max(0, Math.floor((b64.length * 3) / 4) - padding);
}

function compressCanvasToTargetBytes(sourceCanvas, targetBytes = METER_EVIDENCE_TARGET_BYTES) {
    const widths = [480, 380, 320, 260, 220];
    const qualities = [0.72, 0.56, 0.42, 0.30, 0.22];
    const origW = sourceCanvas.width || 480;
    const origH = sourceCanvas.height || 360;
    let bestDataUrl = '';
    let bestBytes = Infinity;

    for (const maxW of widths) {
        const scale = origW > maxW ? (maxW / origW) : 1;
        const dstW = Math.max(1, Math.round(origW * scale));
        const dstH = Math.max(1, Math.round(origH * scale));

        const canvas = document.createElement('canvas');
        canvas.width = dstW;
        canvas.height = dstH;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, dstW, dstH);
        ctx.drawImage(sourceCanvas, 0, 0, dstW, dstH);

        for (const q of qualities) {
            const dataUrl = canvas.toDataURL('image/jpeg', q);
            const bytes = estimateDataUrlBytes(dataUrl);
            if (bytes < bestBytes) {
                bestBytes = bytes;
                bestDataUrl = dataUrl;
            }
            if (bytes <= targetBytes) {
                return { dataUrl, byteSize: bytes };
            }
        }
    }

    return { dataUrl: bestDataUrl, byteSize: bestBytes };
}

function resolveMeterEvidenceDisplayUrl(urlOrPath) {
    if (!urlOrPath || urlOrPath === 'complete') return '';
    if (String(urlOrPath).startsWith('http') || String(urlOrPath).startsWith('data:')) {
        return urlOrPath;
    }
    const clean = String(urlOrPath).replace(/^\/+/, '');
    return `${window.ASSET_URL || '/'}${clean}`;
}

function renderMeterEvidencePreview(statusNote = '') {
    const box = document.getElementById('meterEvidencePreviewBox');
    const thumb = document.getElementById('meterEvidenceThumb');
    const titleEl = document.getElementById('meterEvidenceTitle');
    const badgeEl = document.getElementById('meterEvidenceSizeBadge');
    const noteEl = document.getElementById('meterOcrResultNote');
    const actionsEl = document.getElementById('meterEvidenceActions');
    if (!box) return;

    if (currentMeterEvidenceBase64) {
        const kbText = `${(currentMeterEvidenceSizeBytes / 1024).toFixed(1)} KB`;
        box.classList.remove('d-none');
        if (thumb) {
            thumb.src = currentMeterEvidenceBase64;
            thumb.classList.remove('d-none');
        }
        if (titleEl) titleEl.textContent = '📸 รูปหลักฐานมิเตอร์ (พร้อมอัปโหลด)';
        if (badgeEl) {
            badgeEl.textContent = kbText;
            badgeEl.className = 'badge bg-success-subtle text-success border border-success-subtle rounded-pill';
        }
        if (noteEl) {
            noteEl.textContent = statusNote || 'อ่านเลขมิเตอร์แล้ว สามารถตรวจสอบ/แก้ไขตัวเลขด้านล่างได้';
        }
        if (actionsEl) actionsEl.classList.remove('d-none');
        return;
    }

    if (currentMeterEvidenceExistingUrl === 'complete') {
        box.classList.remove('d-none');
        if (thumb) {
            thumb.src = '';
            thumb.classList.add('d-none');
        }
        if (titleEl) titleEl.textContent = '🗂️ หลักฐานภาพเกิน 2 รอบบิล';
        if (badgeEl) {
            badgeEl.textContent = 'complete';
            badgeEl.className = 'badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill';
        }
        if (noteEl) noteEl.textContent = 'ลบรูปหลักฐานเก่าอัตโนมัติแล้ว (บันทึกสถานะ complete)';
        if (actionsEl) actionsEl.classList.add('d-none');
        return;
    }

    if (currentMeterEvidenceExistingUrl) {
        box.classList.remove('d-none');
        if (thumb) {
            thumb.src = resolveMeterEvidenceDisplayUrl(currentMeterEvidenceExistingUrl);
            thumb.classList.remove('d-none');
        }
        if (titleEl) titleEl.textContent = '🖼️ รูปหลักฐานที่บันทึกไว้';
        if (badgeEl) {
            badgeEl.textContent = 'Saved';
            badgeEl.className = 'badge bg-info-subtle text-info border border-info-subtle rounded-pill';
        }
        if (noteEl) noteEl.textContent = statusNote || 'หากถ่ายใหม่จะแทนที่รูปหลักฐานเดิม';
        if (actionsEl) actionsEl.classList.remove('d-none');
        return;
    }

    box.classList.add('d-none');
}

function clearMeterEvidencePhoto() {
    currentMeterEvidenceBase64 = null;
    currentMeterEvidenceSizeBytes = 0;
    renderMeterEvidencePreview();
}

async function getMeterOcrWorker() {
    if (!meterOcrWorkerPromise) {
        meterOcrWorkerPromise = (async () => {
            const worker = await Tesseract.createWorker('eng');
            await worker.setParameters({
                tessedit_char_whitelist: '0123456789',
                tessedit_pageseg_mode: Tesseract.PSM.SINGLE_LINE
            });
            return worker;
        })().catch((err) => {
            meterOcrWorkerPromise = null;
            throw err;
        });
    }
    return meterOcrWorkerPromise;
}

function preprocessCanvasForOcr(sourceCanvas) {
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const scale = 2;
    canvas.width = Math.max(1, sourceCanvas.width * scale);
    canvas.height = Math.max(1, sourceCanvas.height * scale);

    ctx.drawImage(sourceCanvas, 0, 0, canvas.width, canvas.height);
    const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const data = imgData.data;

    let sum = 0;
    const grays = new Uint8Array(canvas.width * canvas.height);
    for (let i = 0, p = 0; i < data.length; i += 4, p++) {
        const g = Math.round(0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
        grays[p] = g;
        sum += g;
    }
    const mean = sum / Math.max(1, grays.length);
    const threshold = Math.max(70, Math.min(185, mean * 0.92));

    for (let i = 0, p = 0; i < data.length; i += 4, p++) {
        const color = grays[p] > threshold ? 255 : 0;
        data[i] = color;
        data[i + 1] = color;
        data[i + 2] = color;
    }

    ctx.putImageData(imgData, 0, 0);
    return canvas;
}

function applyOcrDigitsToModal(cleanedNumber) {
    if (!cleanedNumber) return false;
    const finalDigits = cleanedNumber.slice(-4);
    const numVal = parseInt(finalDigits, 10) || 0;
    atmMeterUntouched = false;
    atmMeterBuffer = numVal > 0 ? String(numVal).slice(-4) : '0';
    renderMeterDigitsFromNumber(finalDigits.padStart(4, '0'), false);
    if (meterInputMode === 'atm') {
        syncHiddenAtmCatcher();
    }
    return true;
}

async function runOcrAndEvidenceFromCanvases(fullEvidenceCanvas, roiCropCanvas) {
    const compressed = compressCanvasToTargetBytes(fullEvidenceCanvas, METER_EVIDENCE_TARGET_BYTES);
    currentMeterEvidenceBase64 = compressed.dataUrl;
    currentMeterEvidenceSizeBytes = compressed.byteSize;
    renderMeterEvidencePreview('⏳ กำลังอ่านตัวเลขจากช่องสแกน (OCR)...');

    try {
        const processedRoi = preprocessCanvasForOcr(roiCropCanvas);
        const worker = await getMeterOcrWorker();
        const { data: { text } } = await worker.recognize(processedRoi);
        const cleanedNumber = (text || '').replace(/[^0-9]/g, '');

        if (cleanedNumber) {
            applyOcrDigitsToModal(cleanedNumber);
            const displayVal = cleanedNumber.slice(-4).padStart(4, '0');
            renderMeterEvidencePreview(`✅ OCR อ่านได้: ${displayVal} (แตะแก้ไขตัวเลขด้านล่างได้)`);
            showSuccessToast(`📷 อ่านเลขได้ ${displayVal} (${(compressed.byteSize / 1024).toFixed(1)} KB)`);
        } else {
            renderMeterEvidencePreview('⚠️ อ่านเลขจากภาพไม่ชัด กรุณากรอก/แก้ไขตัวเลขด้านล่างด้วยตนเอง (แนบรูปหลักฐานแล้ว)');
        }
    } catch (err) {
        console.error('OCR Error:', err);
        meterOcrWorkerPromise = null;
        renderMeterEvidencePreview('⚠️ ประมวลผล OCR ไม่สำเร็จ กรุณากรอกตัวเลขด้านล่างด้วยตนเอง (แนบรูปหลักฐานแล้ว)');
    }
}

function computeGuideCropRectFromVideo(videoEl, guideBoxEl) {
    const vw = videoEl.videoWidth || 1280;
    const vh = videoEl.videoHeight || 720;
    const vRect = videoEl.getBoundingClientRect();
    const gRect = guideBoxEl.getBoundingClientRect();

    // object-fit: cover mapping from displayed CSS coordinates to native video pixels
    const displayW = Math.max(1, vRect.width);
    const displayH = Math.max(1, vRect.height);
    const videoAspect = vw / vh;
    const displayAspect = displayW / displayH;

    let renderedW, renderedH, offsetX, offsetY;
    if (videoAspect > displayAspect) {
        renderedH = displayH;
        renderedW = displayH * videoAspect;
        offsetX = (renderedW - displayW) / 2;
        offsetY = 0;
    } else {
        renderedW = displayW;
        renderedH = displayW / videoAspect;
        offsetX = 0;
        offsetY = (renderedH - displayH) / 2;
    }

    const scaleX = vw / renderedW;
    const scaleY = vh / renderedH;

    const relLeft = (gRect.left - vRect.left) + offsetX;
    const relTop = (gRect.top - vRect.top) + offsetY;

    const sx = Math.max(0, Math.round(relLeft * scaleX));
    const sy = Math.max(0, Math.round(relTop * scaleY));
    const sw = Math.max(20, Math.min(vw - sx, Math.round(gRect.width * scaleX)));
    const sh = Math.max(20, Math.min(vh - sy, Math.round(gRect.height * scaleY)));

    return { sx, sy, sw, sh, vw, vh };
}

function stopMeterOcrStream() {
    if (meterOcrStream) {
        try {
            meterOcrStream.getTracks().forEach(t => t.stop());
        } catch (_) {}
        meterOcrStream = null;
    }
    meterOcrTorchEnabled = false;
    const videoEl = document.getElementById('meterOcrVideo');
    if (videoEl) {
        videoEl.srcObject = null;
    }
}

function closeMeterOcrScanner() {
    stopMeterOcrStream();
    if (cropper) {
        cropper.destroy();
        cropper = null;
    }
    document.getElementById('meterOcrCameraOverlay')?.classList.add('is-hidden');
    document.getElementById('btnToggleOcrTorch')?.classList.add('is-hidden');
}

async function toggleMeterOcrTorch() {
    if (!meterOcrStream) return;
    const track = meterOcrStream.getVideoTracks()[0];
    if (!track || typeof track.applyConstraints !== 'function') return;
    meterOcrTorchEnabled = !meterOcrTorchEnabled;
    try {
        await track.applyConstraints({ advanced: [{ torch: meterOcrTorchEnabled }] });
        const btn = document.getElementById('btnToggleOcrTorch');
        if (btn) btn.textContent = meterOcrTorchEnabled ? '🔦 ปิดไฟ' : '🔦 ไฟฉาย';
    } catch (e) {
        console.warn('Torch toggle not supported:', e);
    }
}

async function openMeterOcrScanner() {
    const overlay = document.getElementById('meterOcrCameraOverlay');
    const liveStage = document.getElementById('meterOcrLiveStage');
    const fallbackStage = document.getElementById('meterOcrFallbackStage');
    const btnCapture = document.getElementById('btnCaptureMeterOcr');
    const btnFallbackOcr = document.getElementById('btnProcessFallbackOcr');
    const btnTorch = document.getElementById('btnToggleOcrTorch');
    const videoEl = document.getElementById('meterOcrVideo');

    if (!overlay || !videoEl) return;

    liveStage?.classList.remove('is-hidden');
    fallbackStage?.classList.add('is-hidden');
    btnCapture?.classList.remove('is-hidden');
    btnFallbackOcr?.classList.add('is-hidden');
    btnTorch?.classList.add('is-hidden');

    if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        triggerMeterCamera();
        return;
    }

    overlay.classList.remove('is-hidden');

    try {
        stopMeterOcrStream();
        meterOcrStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        });
        videoEl.srcObject = meterOcrStream;
        await videoEl.play();

        const track = meterOcrStream.getVideoTracks()[0];
        const caps = track?.getCapabilities ? track.getCapabilities() : {};
        if (caps && caps.torch && btnTorch) {
            btnTorch.classList.remove('is-hidden');
            btnTorch.textContent = '🔦 ไฟฉาย';
        }
    } catch (err) {
        console.warn('Live camera unavailable, falling back to file capture:', err);
        closeMeterOcrScanner();
        triggerMeterCamera();
    }
}

async function captureAndReadMeterOcr() {
    const videoEl = document.getElementById('meterOcrVideo');
    const guideBoxEl = document.getElementById('meterOcrGuideBox');
    const btn = document.getElementById('btnCaptureMeterOcr');
    if (!videoEl || !guideBoxEl || !videoEl.videoWidth) {
        alert('กล้องยังไม่พร้อม กรุณารอสักครู่');
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.textContent = '⏳ กำลังจับภาพ...';
    }

    try {
        const crop = computeGuideCropRectFromVideo(videoEl, guideBoxEl);

        const fullCanvas = document.createElement('canvas');
        fullCanvas.width = crop.vw;
        fullCanvas.height = crop.vh;
        fullCanvas.getContext('2d').drawImage(videoEl, 0, 0, crop.vw, crop.vh);

        const roiCanvas = document.createElement('canvas');
        roiCanvas.width = crop.sw;
        roiCanvas.height = crop.sh;
        roiCanvas.getContext('2d').drawImage(
            fullCanvas,
            crop.sx, crop.sy, crop.sw, crop.sh,
            0, 0, crop.sw, crop.sh
        );

        closeMeterOcrScanner();
        await runOcrAndEvidenceFromCanvases(fullCanvas, roiCanvas);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = '📸 กดถ่าย & อ่านเลข';
        }
    }
}

function triggerMeterCamera() {
    const input = document.getElementById('meterCameraInput');
    if (input) {
        input.value = '';
        input.click();
    }
}

function handleImageCapture(event) {
    const file = event.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = function (e) {
        const overlay = document.getElementById('meterOcrCameraOverlay');
        const liveStage = document.getElementById('meterOcrLiveStage');
        const fallbackStage = document.getElementById('meterOcrFallbackStage');
        const btnCapture = document.getElementById('btnCaptureMeterOcr');
        const btnFallbackOcr = document.getElementById('btnProcessFallbackOcr');
        const image = document.getElementById('imageToCrop');
        if (!image) return;

        stopMeterOcrStream();
        if (overlay) overlay.classList.remove('is-hidden');
        if (liveStage) liveStage.classList.add('is-hidden');
        if (fallbackStage) {
            fallbackStage.classList.remove('is-hidden');
            fallbackStage.classList.add('d-flex');
        }
        if (btnCapture) btnCapture.classList.add('is-hidden');
        if (btnFallbackOcr) btnFallbackOcr.classList.remove('is-hidden');

        image.src = e.target.result;
        if (cropper) cropper.destroy();

        cropper = new Cropper(image, {
            viewMode: 1,
            aspectRatio: 4.2,
            autoCropArea: 0.72,
            movable: true,
            zoomable: true,
            rotatable: false,
            scalable: false
        });
    };
    reader.readAsDataURL(file);
}

async function processCroppedOcrWithClientSide() {
    if (!cropper) {
        alert('กรุณาเลื่อนกรอบครอบแถบเลขมิเตอร์ก่อนครับ');
        return;
    }

    const btn = document.getElementById('btnProcessFallbackOcr');
    const originalBtnText = btn ? btn.innerText : '🔍 อ่านเลขจากกรอบที่เลือก';
    if (btn) {
        btn.innerText = '⏳ กำลังประมวลผล...';
        btn.disabled = true;
    }

    try {
        const roiCanvas = cropper.getCroppedCanvas({ width: 480 });
        const imgEl = document.getElementById('imageToCrop');
        const fullCanvas = document.createElement('canvas');
        fullCanvas.width = imgEl?.naturalWidth || roiCanvas.width;
        fullCanvas.height = imgEl?.naturalHeight || roiCanvas.height;
        if (imgEl && imgEl.naturalWidth) {
            fullCanvas.getContext('2d').drawImage(imgEl, 0, 0, fullCanvas.width, fullCanvas.height);
        } else {
            fullCanvas.getContext('2d').drawImage(roiCanvas, 0, 0);
        }

        closeMeterOcrScanner();
        await runOcrAndEvidenceFromCanvases(fullCanvas, roiCanvas);
    } finally {
        if (btn) {
            btn.innerText = originalBtnText;
            btn.disabled = false;
        }
    }
}

function updateMeterDigitsAndCalculate() {
    const d1 = document.getElementById('digit1')?.value || '0';
    const d2 = document.getElementById('digit2')?.value || '0';
    const d3 = document.getElementById('digit3')?.value || '0';
    const d4 = document.getElementById('digit4')?.value || '0';

    const combinedValue = parseInt(`${d1}${d2}${d3}${d4}`, 10) || 0;
    const mainInput = document.getElementById('modalCurrentMeterInput');
    if (mainInput) {
        mainInput.value = combinedValue;
    }
    calculateWaterUsage();
}

function openRecordMeterModal(meterId, userName, lastMeter, invoiceId, existingCurrentMeter = '') {
    window.selectedMeterId = meterId;
    window.selectedInvoiceId = invoiceId;

    const lastMeterInt = Math.max(0, parseInt(lastMeter, 10) || 0);
    if (document.getElementById('modalMeterUserName')) {
        document.getElementById('modalMeterUserName').innerText = userName;
    }
    if (document.getElementById('modalLastMeterInput')) {
        document.getElementById('modalLastMeterInput').value = lastMeterInt;
    }

    const hasExisting = existingCurrentMeter !== '' && existingCurrentMeter !== null && existingCurrentMeter !== undefined;
    const initialInt = hasExisting ? Math.max(0, parseInt(existingCurrentMeter, 10) || 0) : lastMeterInt;

    atmMeterUntouched = !hasExisting;
    atmMeterBuffer = initialInt > 0 ? String(initialInt).slice(-4) : '';
    renderMeterDigitsFromNumber(initialInt, atmMeterUntouched);
    applyMeterInputModeUI();

    currentMeterEvidenceBase64 = null;
    currentMeterEvidenceSizeBytes = 0;
    const cachedMember = currentMembersMap[String(invoiceId)] || null;
    currentMeterEvidenceExistingUrl = cachedMember?.invoice_currrent_inv_period?.meter_photo_url || null;
    renderMeterEvidencePreview();

    const recordModalEl = document.getElementById('recordMeterModal');
    if (recordModalEl) {
        const modal = bootstrap.Modal.getOrCreateInstance(recordModalEl);
        const focusTargetOnShow = () => {
            if (meterInputMode === 'atm') {
                const hidden = document.getElementById('hiddenMeterInput');
                if (hidden) {
                    syncHiddenAtmCatcher();
                    hidden.focus();
                }
            } else {
                const sigLen = String(lastMeterInt).length;
                const startIdx = Math.max(0, 4 - sigLen);
                const digits = document.querySelectorAll('.meter-digit-input');
                if (digits[startIdx]) {
                    digits[startIdx].focus();
                    digits[startIdx].select();
                }
            }
        };
        recordModalEl.addEventListener('shown.bs.modal', focusTargetOnShow, { once: true });
        modal.show();
    }
}

async function saveMeterRecord(isPrint = false) {
    const invoiceId = window.selectedInvoiceId;
    const currentMeter = document.getElementById('modalCurrentMeterInput')?.value;
    const lastMeter = document.getElementById('modalLastMeterInput')?.value;

    if (!invoiceId) {
        if (typeof Swal !== 'undefined') Swal.close();
        alert('ไม่พบข้อมูลใบแจ้งหนี้รอบปัจจุบัน');
        return;
    }
    if (currentMeter === '' || currentMeter === null) {
        if (typeof Swal !== 'undefined') Swal.close();
        alert('กรุณากรอกเลขมิเตอร์ครั้งนี้');
        return;
    }

    const currentReading = parseInt(currentMeter, 10) || 0;
    const lastMeterInt = parseInt(lastMeter || 0, 10) || 0;
    const check = evaluateMeterUsageAnomaly(lastMeterInt, currentReading);

    if (check.anomalyType === 'under') {
        if (!confirm(`⚠️ เลขมิเตอร์ครั้งนี้ (${currentReading.toLocaleString()}) น้อยกว่าครั้งก่อน (${lastMeterInt.toLocaleString()})\nคุณแน่ใจหรือไม่ที่จะบันทึก?`)) {
            if (typeof Swal !== 'undefined') Swal.close();
            return;
        }
    } else if (check.anomalyType === 'spike') {
        if (!confirm(`⚠️ ปริมาณน้ำที่ใช้สูงผิดปกติ (+${check.rawDiff.toLocaleString()} ลบ.ม.)\nเลขครั้งก่อน: ${lastMeterInt.toLocaleString()} → เลขครั้งนี้: ${currentReading.toLocaleString()}\n\nโปรดตรวจสอบว่าไม่ได้กรอกเกินหลัก ยืนยันที่จะบันทึกหรือไม่?`)) {
            if (typeof Swal !== 'undefined') Swal.close();
            return;
        }
    }
    const recorderId = sessionStorage.getItem('staff_id') || localStorage.getItem('staff_id') || null;
    const recordedAtIso = new Date().toISOString();
    const cachedMember = currentMembersMap[String(invoiceId)] || null;
    const billingMeta = currentBillingMeta || getOfflineBundle();

    const btnSaveOnly = document.getElementById('btn-save-only');
    if (btnSaveOnly) btnSaveOnly.disabled = true;

    const closeModalAndCleanup = async () => {
        const recordModalEl = document.getElementById('recordMeterModal');
        if (recordModalEl) {
            const modal = bootstrap.Modal.getInstance(recordModalEl);
            if (modal) modal.hide();
        }
        $('#card-reciept').html('');
        if (typeof Swal !== 'undefined') Swal.close();
        await loadWaterMembersList();
    };

    try {
        // 🟠 1. โหมด Offline (หรือไม่มีเน็ต): คำนวณ + ปริ้นทันที 0ms และเก็บเข้าคิวรออัปโหลด
        if (tabwaterWorkMode === 'offline' || navigator.onLine === false) {
            if (!cachedMember || !billingMeta?.rate_configs) {
                if (typeof Swal !== 'undefined') Swal.close();
                alert('ไม่มีข้อมูลสำหรับคำนวณ Offline กรุณาเชื่อมต่อเน็ตเพื่อโหลดข้อมูลก่อน');
                return;
            }

            const localBill = calculateWaterBillLocal(cachedMember, billingMeta, currentReading, recordedAtIso);
            enqueueOfflineRecord({
                invoice_id: Number(invoiceId),
                meter_id: cachedMember.meter_id || cachedMember.id,
                current_reading: currentReading,
                recorder_id: recorderId ? Number(recorderId) : null,
                recorded_at: recordedAtIso,
                meter_photo_base64: currentMeterEvidenceBase64 || null
            });
            currentMeterEvidenceBase64 = null;
            currentMeterEvidenceSizeBytes = 0;

            if (isPrint && typeof printReceipt === 'function') {
                generateWaterBillHTML(localBill);
                await new Promise(resolve => setTimeout(resolve, 40));
                await printReceipt();
            }

            await closeModalAndCleanup();
            showSuccessToast(`🟠 บันทึก Offline สำเร็จ (รอส่ง ${getOfflineQueue().length} รายการ)`);
            return;
        }

        // 🟢 2. โหมด Online แบบ Zero-Gap: ถ้ารู้เรทค่าน้ำในเครื่องแล้ว ให้เริ่มปริ้นทันทีพร้อมยิงส่ง Server ขนานกัน (ไม่รอ Gap เน็ต)
        const canOptimisticPrint = isPrint && cachedMember && billingMeta?.rate_configs && typeof printReceipt === 'function';

        const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timeoutTimer = controller ? setTimeout(() => controller.abort(), 4500) : null;

        const serverSavePromise = fetch(`${API_BASE_URL}/staff/tabwater/meter-records`, {
            method: 'POST',
            signal: controller?.signal,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify({
                invoice_id: invoiceId,
                current_reading: currentReading,
                recorder_id: recorderId ? Number(recorderId) : null,
                recorded_at: recordedAtIso,
                meter_photo_base64: currentMeterEvidenceBase64 || null
            })
        }).finally(() => {
            if (timeoutTimer) clearTimeout(timeoutTimer);
        });

        let alreadyPrinted = false;
        let printPromise = Promise.resolve(true);

        if (canOptimisticPrint) {
            const localBill = calculateWaterBillLocal(cachedMember, billingMeta, currentReading, recordedAtIso);
            generateWaterBillHTML(localBill);
            await new Promise(resolve => setTimeout(resolve, 40));
            alreadyPrinted = true;
            printPromise = printReceipt();
        }

        let response = null;
        let resData = null;
        let networkFailed = false;

        try {
            response = await serverSavePromise;
            resData = await response.json();
        } catch (fetchErr) {
            console.warn('Online save failed/timed out, falling back to offline queue:', fetchErr);
            networkFailed = true;
        }

        await printPromise;

        if (!networkFailed && response?.ok && (resData?.code === 200 || resData?.success)) {
            if (!alreadyPrinted && isPrint && typeof printReceipt === 'function') {
                generateWaterBillHTML(resData.data);
                await new Promise(resolve => setTimeout(resolve, 60));
                await printReceipt();
            }
            // อัปเดต local bundle ด้วยถ้ามีเก็บไว้
            if (cachedMember && cachedMember.invoice_currrent_inv_period) {
                cachedMember.invoice_currrent_inv_period.status = 'invoice';
                cachedMember.invoice_currrent_inv_period.currentmeter = currentReading;
                if (resData?.data?.meter_photo_url) {
                    cachedMember.invoice_currrent_inv_period.meter_photo_url = resData.data.meter_photo_url;
                }
            }
            currentMeterEvidenceBase64 = null;
            currentMeterEvidenceSizeBytes = 0;
            await closeModalAndCleanup();
            showSuccessToast('✅ บันทึกข้อมูลเรียบร้อย');
        } else if (networkFailed && cachedMember) {
            // สัญญาณเน็ตขาดระหว่างบันทึก -> เก็บเข้าคิวให้อัตโนมัติ (ไม่เสียข้อมูลที่ปริ้นไปแล้ว!)
            enqueueOfflineRecord({
                invoice_id: Number(invoiceId),
                meter_id: cachedMember.meter_id || cachedMember.id,
                current_reading: currentReading,
                recorder_id: recorderId ? Number(recorderId) : null,
                recorded_at: recordedAtIso,
                meter_photo_base64: currentMeterEvidenceBase64 || null
            });
            currentMeterEvidenceBase64 = null;
            currentMeterEvidenceSizeBytes = 0;
            await closeModalAndCleanup();
            showSuccessToast('⚠️ สัญญาณขัดข้อง — เก็บเข้าคิวรออัปโหลดให้อัตโนมัติแล้ว');
        } else {
            if (typeof Swal !== 'undefined') Swal.close();
            alert(resData?.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
        }
    } catch (err) {
        console.error('Save Meter Record Error:', err);
        if (typeof Swal !== 'undefined') Swal.close();
        alert('เกิดข้อผิดพลาดในการบันทึกข้อมูล');
    } finally {
        if (btnSaveOnly) btnSaveOnly.disabled = false;
    }
}

function generateWaterBillHTML(data) {
    if (!data) return;
    const recordDate = formatThaiDate(data.recorded_at || new Date());
    const expireDate = formatThaiDate(data.expire_date || new Date(Date.now() + 15 * 24 * 60 * 60 * 1000));
    const logoFile = data.org?.logo_img ? String(data.org.logo_img).trim() : '';
    const org_img = logoFile
        ? (logoFile.startsWith('http') ? logoFile : `${window.ASSET_URL || '/'}logo/${logoFile}`)
        : '';

    const orgAddressParts = [
        data.org?.address || '',
        data.org?.zone || '',
        data.org?.tambon ? `ต.${data.org.tambon}` : '',
        data.org?.district ? `อ.${data.org.district}` : '',
        data.org?.province ? `จ.${data.org.province}` : '',
        data.org?.zipcode || ''
    ].filter(Boolean).join(' ');

    const netPaidVal = parseFloat(String(data.net_paid ?? 0).replace(/,/g, '')) || 0;
    const totalPaidVal = parseFloat(String(data.totalpaid ?? 0).replace(/,/g, '')) || 0;

    let oweHtml = '';
    if (data.owes && data.owes.length > 0) {
        oweHtml = `
            <div style="border-top: 1px dotted #000; margin: 4px 0;"></div>
            <div style="font-weight: bold; font-size: 1.7rem;">รายการค้างชำระเดิม:</div>
            <ul style="padding-left:15px; margin:2px 0;font-size: 1.7rem">`;

        data.owes.forEach(item => {
            const oweRef = item.invoice_ref || (item.invoice_id ? formatInvoiceRef(item.invoice_id, null, null) : '');
            const periodLabel = oweRef ? `${item.invoice_period} (${oweRef})` : item.invoice_period;
            oweHtml += `<li>${periodLabel} <span style="float:right;">${parseFloat(item.totalpaid || 0).toFixed(2)} <sup>บาท</sup></span></li>`;
        });
        oweHtml += `</ul>`;
    }

    const qrConfig = data.qr && data.qr.enabled ? data.qr : null;
    let qrSectionHtml = '';
    if (qrConfig) {
        const qrContentHtml = qrConfig.mode === 'image' && qrConfig.image_url
            ? `<div id="qrcode" class="d-flex justify-content-center my-1"><img src="${qrConfig.image_url}" alt="Payment QR" style="width:210px;height:210px;object-fit:contain;"></div>`
            : `<div id="qrcode" class="d-flex justify-content-center my-1"></div>`;
        const qrLabelHtml = qrConfig.label
            ? `<div class="style-small mt-1">${qrConfig.label}</div>`
            : '';
        qrSectionHtml = `
            <div class="text-center my-2">
                <div class="style-subheader">สแกนเพื่อชำระเงิน</div>
                <div class="fw-bold style-subheader">จำนวน ${netPaidVal.toFixed(2)} บาท</div>
                ${qrContentHtml}
                ${qrLabelHtml}
            </div>
        `;
    }

    $('#card-reciept').css({ height: 'auto', width: '384px', paddingBottom: '12px' });
    $('#card-reciept').html(`
        <style>
            #card-reciept { font-family: "Kanit", sans-serif; }
            .style-title { font-size: 2.3rem; font-weight: bold; }
            .style-header { font-size: 1.8rem; font-weight: bold; }
            .style-subhead { font-size: 1.7rem; font-weight: bold; }
            .style-body { font-size: 1.7rem; }
            .style-small { font-size: 1.3rem; }
            .logo { width: 140px; height: 140px; object-fit: contain; }
            #qrcode { padding: 10px; background: #ffffff; display: inline-block; }
            #qrcode img, #qrcode canvas { display: block; margin: 0 auto; image-rendering: pixelated; }
        </style>
        <div class="receipt-container">
            <div class="text-center mb-1">
                ${org_img ? `<img src="${org_img}" class="img-fluid mb-1 logo" alt="Logo">` : ''}
                <div class="style-title">${data.org?.name || ''}</div>
                ${data.org?.dept_name ? `<div class="style-body fw-bold">${data.org.dept_name}</div>` : ''}
                ${orgAddressParts ? `<div class="style-small">${orgAddressParts}</div>` : ''}
                ${data.org?.phone ? `<div class="style-small">โทร. ${data.org.phone}</div>` : ''}
            </div>
            <div class="text-center my-1">
                <div class="style-header">ใบแจ้งหนี้ / ใบชำระค่าน้ำประปา</div>
                <div class="style-body">รอบบิล: ${data.inv_period_name || '-'}</div>
                <div class="style-small">เลขใบแจ้งหนี้: ${formatInvoiceRef(data.invoice_id, null, data.invoice_ref)}</div>
            </div>
            <div class="border-top border-dark border-1 my-1"></div>
            <div class="style-body mb-1">
                <div class="d-flex justify-content-between">
                    <span class="text-nowrap">ผู้ใช้น้ำ:</span>
                    <span class="text-end">${data.user?.name || '-'} ${data.user?.subname || ''}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-nowrap">ที่อยู่:</span>
                    <span class="text-end">${data.user?.address || ''} ${data.user?.zone || ''}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-nowrap">เลขผู้ใช้:</span>
                    <span class="text-end">${data.meter_id || '-'}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-nowrap">เลขมิเตอร์:</span>
                    <span class="text-end">${data.meternumber || '-'}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-nowrap">วันที่จด:</span>
                    <span class="text-end">${recordDate}</span>
                </div>
            </div>
            <div class="border-top border-dark border-1 my-1"></div>
            <div class="style-body">
                <div class="d-flex justify-content-between">
                    <span>เลขครั้งนี้:</span>
                    <span>${data.currentmeter}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>เลขครั้งก่อน:</span>
                    <span>${data.lastmeter}</span>
                </div>
                <div class="d-flex justify-content-between fw-bold style-subhead">
                    <span>ปริมาณที่ใช้:</span>
                    <span>${data.water_used} <sup>หน่วย</sup></span>
                </div>
            </div>
            <div class="border-top border-dark border-1 my-1 col-5" style="margin-left:63%"></div>
            <div class="style-body">
                <div class="d-flex justify-content-between">
                    <span>ค่าน้ำประปา:</span>
                    <span>${parseFloat(data.paid || 0).toFixed(2)}<sup>บาท</sup></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>ค่าบริการมิเตอร์:</span>
                    <span>${parseFloat(data.reserve_meter || 0).toFixed(2)}<sup>บาท</sup></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>ภาษี (VAT):</span>
                    <span>${parseFloat(data.vat || 0).toFixed(2)}<sup>บาท</sup></span>
                </div>
                <div class="d-flex justify-content-between fw-bold style-subhead pt-1">
                    <span>รวมเป็นเงิน:</span>
                    <span>${totalPaidVal.toFixed(2)}<sup>บาท</sup></span>
                </div>
            </div>
            ${oweHtml}
            <div class="border-top border-dark border-2 my-1"></div>
            <div class="d-flex justify-content-between align-items-center fw-bold style-header my-1">
                <span>รวมเงินทั้งสิ้น:</span>
                <span>${netPaidVal.toFixed(2)} <sup>บาท</sup></span>
            </div>
            ${qrSectionHtml}
            <div class="text-center p-1 border border-dark rounded my-1 style-body">
                <div class="fw-bold">กำหนดชำระภายใน:</div>
                ${expireDate}
            </div>
        </div>
    `);

    if (qrConfig && qrConfig.mode === 'payload' && qrConfig.payload && typeof QRCode !== 'undefined' && document.getElementById('qrcode')) {
        new QRCode(document.getElementById('qrcode'), {
            text: qrConfig.payload,
            width: 210,
            height: 210,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }
}

function formatThaiDate(dateInput) {
    if (!dateInput) return '-';
    const date = new Date(dateInput);
    if (isNaN(date.getTime())) return '-';
    const thaiMonthsShort = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return `${date.getDate()} ${thaiMonthsShort[date.getMonth()]} ${date.getFullYear() + 543}`;
}

// =========================================================================
//  ♻️ 4. Recycle Bank & Deposit Cart Module (ธนาคารขยะรีไซเคิล)
// =========================================================================

async function loadMembersFromServer() {
    const org_id_fk = localStorage.getItem('staff_org_id') || sessionStorage.getItem('staff_org_id');
    if (!org_id_fk) return;

    try {
        const response = await fetch(`${API_BASE_URL}/keptkaya/members/${org_id_fk}`, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            }
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const resData = await response.json();
        if (resData.code === 200 && Array.isArray(resData.data)) {
            allMembers = resData.data;
            updateMemberListUI();
        }
    } catch (error) {
        console.error('เกิดข้อผิดพลาดในการโหลดข้อมูลสมาชิก:', error);
    }
}

function renderMemberList(members) {
    const container = document.getElementById('memberListContainer');
    const countSpan = document.getElementById('memberCount');
    if (!container || !countSpan) return;

    container.innerHTML = '';
    countSpan.innerText = members.length;

    if (members.length === 0) {
        container.innerHTML = `<p class="text-center text-muted my-4">ไม่พบรายชื่อสมาชิกในหมวดนี้</p>`;
        return;
    }

    members.forEach(member => {
        const account = member.waste_preference?.kp_bank_account?.account_no || 'ไม่มีบัญชี';
        const card = document.createElement('div');
        card.className = 'member-card';
        card.innerHTML = `
            <div class="member-info">
                <p class="fw-bold mb-1 text-dark" style="font-size: 15px;">${member.firstname || ''} ${member.lastname || ''}</p>
                <p class="mb-1 text-muted" style="font-size: 13px;">📞 เบอร์โทร: ${member.phone || 'ไม่มีข้อมูล'}</p>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1" style="font-size: 11px;">
                    เลขบัญชี: ${account}
                </span>
            </div>
            <div>
                <button type="button" class="btn btn-success btn-sm rounded-pill px-3 py-2 fw-bold shadow-sm" onclick="selectMemberToDeposit(${member.id})">
                    💰 รับซื้อขยะ
                </button>
            </div>
        `;
        container.appendChild(card);
    });
}

function filterMembers() {
    const searchInput = document.getElementById('searchMemberRecycleInput');
    const searchText = (searchInput?.value || '').toLowerCase();
    const filtered = allMembers.filter(member => {
        const fullName = `${member.firstname || ''} ${member.lastname || ''}`.toLowerCase();
        const phone = (member.phone || '').toLowerCase();
        return fullName.includes(searchText) || phone.includes(searchText);
    });
    renderMemberList(filtered);
}

function switchTab(tabName) {
    currentTab = tabName;
    const btnPending = document.getElementById('btnTabPending');
    const btnCompleted = document.getElementById('btnTabCompleted');

    if (btnPending && btnCompleted) {
        if (tabName === 'pending') {
            btnPending.style.background = '#007bff';
            btnPending.style.color = 'white';
            btnCompleted.style.background = 'transparent';
            btnCompleted.style.color = '#333';
        } else {
            btnCompleted.style.background = '#28a745';
            btnCompleted.style.color = 'white';
            btnPending.style.background = 'transparent';
            btnPending.style.color = '#333';
        }
    }
    updateMemberListUI();
}

function updateMemberListUI() {
    const pendingTotal = allMembers.filter(m => m.status !== 'completed').length;
    const completedTotal = allMembers.filter(m => m.status === 'completed').length;

    if (document.getElementById('countPending')) document.getElementById('countPending').innerText = pendingTotal;
    if (document.getElementById('countCompleted')) document.getElementById('countCompleted').innerText = completedTotal;

    const filteredMembers = currentTab === 'pending'
        ? allMembers.filter(m => m.status !== 'completed')
        : allMembers.filter(m => m.status === 'completed');

    renderMemberList(filteredMembers);
}

function onDepositSuccess(completedMemberId) {
    const member = allMembers.find(m => m.id === completedMemberId);
    if (member) {
        member.status = 'completed';
    }
    updateMemberListUI();
}

async function selectMemberToDeposit(memberId) {
    const member = allMembers.find(m => m.id === memberId);
    if (!member) return;

    currentActiveMember = member;
    const accountNo = member.waste_preference?.kp_bank_account?.account_no || '-';

    if (document.getElementById('lblDepositMemberName')) {
        document.getElementById('lblDepositMemberName').innerText = `คุณ ${member.firstname || ''} ${member.lastname || ''}`;
    }
    if (document.getElementById('lblDepositMemberAcc')) {
        document.getElementById('lblDepositMemberAcc').innerText = accountNo;
    }
    if (document.getElementById('lblActiveStaffName')) {
        document.getElementById('lblActiveStaffName').innerText = localStorage.getItem('staff_name') || sessionStorage.getItem('staff_name') || 'เจ้าหน้าที่';
    }

    resetSelection();

    try {
        const response = await fetch(`${API_BASE_URL}/keptkaya/kp_items_recycle_info`, {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            }
        });

        if (!response.ok) {
            throw new Error(`Server ตอบกลับผิดพลาด: ${response.status}`);
        }

        rawItemsData = await response.json();
    } catch (error) {
        console.error('เกิดข้อผิดพลาดตอนดึงข้อมูลขยะ:', error);
        rawItemsData = [
            { id: 10, kp_itemscode: 'P001', kp_itemsname: 'ขวดพลาสติกใส (PET)', group_id: 3, group_name: 'พลาสติก', price: 4.5, point: 5, unitname: 'กิโลกรัม', unit_name: 'กิโลกรัม', unit_short_name: 'กก.' },
            { id: 11, kp_itemscode: 'P002', kp_itemsname: 'ขวดพลาสติกขุ่น (HDPE)', group_id: 3, group_name: 'พลาสติก', price: 2.0, point: 2, unitname: 'กิโลกรัม', unit_name: 'กิโลกรัม', unit_short_name: 'กก.' },
            { id: 20, kp_itemscode: 'W001', kp_itemsname: 'กระดาษลัง', group_id: 1, group_name: 'กระดาษ', price: 7.5, point: 8, unitname: 'กิโลกรัม', unit_name: 'กิโลกรัม', unit_short_name: 'กก.' },
            { id: 30, kp_itemscode: 'G001', kp_itemsname: 'ขวดแก้วสีชา', group_id: 2, group_name: 'แก้ว/ขวด', price: 1.5, point: 2, unitname: 'กิโลกรัม', unit_name: 'กิโลกรัม', unit_short_name: 'กก.' },
            { id: 40, kp_itemscode: 'M001', kp_itemsname: 'กระป๋องอลูมิเนียม', group_id: 4, group_name: 'โลหะ', price: 48.0, point: 50, unitname: 'กิโลกรัม', unit_name: 'กิโลกรัม', unit_short_name: 'กก.' }
        ];
    }

    renderGroupFilters();
    renderFloatingCart();
    navigateTo('depositScreen');
}

function renderGroupFilters() {
    const container = document.getElementById('groupFiltersContainer');
    if (!container) return;
    container.innerHTML = '';

    const groups = [];
    const map = new Map();
    for (const item of rawItemsData) {
        if (!map.has(item.group_id)) {
            map.set(item.group_id, true);
            groups.push({ id: item.group_id, name: item.group_name });
        }
    }

    groups.forEach(g => {
        const filterDiv = document.createElement('div');
        filterDiv.className = 'col-3 filter-item';
        filterDiv.onclick = () => triggerFilter(g.id, filterDiv);

        let icon = '♻️';
        if ((g.name || '').includes('กระดาษ')) icon = '📦';
        else if ((g.name || '').includes('แก้ว')) icon = '🍾';
        else if ((g.name || '').includes('พลาสติก')) icon = '🥤';
        else if ((g.name || '').includes('โลหะ')) icon = '🥫';

        filterDiv.innerHTML = `
            <button type="button" class="btn btn-outline-success rounded-circle shadow-sm mx-auto d-flex align-items-center justify-content-center"
                style="width: 56px; height: 56px; font-size: 22px; background: #fff;">
                ${icon}
            </button>
            <small class="d-block mt-1 fw-bold text-dark" style="font-size: 12px;">${g.name}</small>
        `;
        container.appendChild(filterDiv);
    });
}

function triggerFilter(groupId, element) {
    const subContainer = document.getElementById('item-buttons-container');
    if (!subContainer) return;
    subContainer.innerHTML = '';

    const filteredItems = rawItemsData.filter(item => item.group_id === groupId);
    filteredItems.forEach(opt => {
        const gridCol = document.createElement('div');
        gridCol.className = 'trash-item-card-compact';
        gridCol.id = `card-${opt.kp_itemscode}`;
        gridCol.onclick = () => selectTrashItem(opt.kp_itemscode);
        gridCol.innerHTML = `
            <div class="item-title fw-bold text-dark">${opt.kp_itemsname}</div>
            <div class="item-price text-success fw-semibold small">${opt.price} บ. / ${opt.unitname || opt.unit_short_name || 'กก.'}</div>
        `;
        subContainer.appendChild(gridCol);
    });

    openCategoryModal();
}

function openCategoryModal() {
    const modal = document.getElementById('categoryItemsModal');
    if (modal) modal.classList.add('is-active');
}

function closeCategoryModal() {
    const modal = document.getElementById('categoryItemsModal');
    if (modal) modal.classList.remove('is-active');
}

function selectTrashItem(itemCode) {
    const trash = rawItemsData.find(item => item.kp_itemscode === itemCode);
    if (!trash) return;

    currentSelectedTrash = trash;
    closeCategoryModal();
    openWeightModal(trash.kp_itemsname);

    const mockupUnits = [{ id: 1, unitname: trash.unitname || trash.unit_short_name || 'กก.' }];
    renderUnitButtons(trash.units || mockupUnits);
}

function renderUnitButtons(unitsArray) {
    const container = document.getElementById('unit-buttons-container');
    if (!container) return;
    container.innerHTML = '';

    if (!unitsArray || unitsArray.length === 0) {
        unitsArray = [{ id: 1, unitname: 'กก.' }];
    }

    unitsArray.forEach((unit, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.innerText = unit.unitname;
        btn.style.cssText = 'flex: 1; height: 56px; border: 1px solid #ced4da; background: #f8f9fa; border-radius: 12px; font-weight: bold; font-size: 15px; cursor: pointer;';

        if (index === 0) {
            selectUnitItem(unit.id, btn);
        }

        btn.onclick = () => selectUnitItem(unit.id, btn);
        container.appendChild(btn);
    });
}

function selectUnitItem(unitId, element) {
    document.querySelectorAll('#unit-buttons-container button').forEach(b => {
        b.style.background = '#f8f9fa';
        b.style.color = '#212529';
        b.style.borderColor = '#ced4da';
    });
    element.style.background = '#0d6efd';
    element.style.color = '#ffffff';
    element.style.borderColor = '#0d6efd';

    currentSelectedUnitId = unitId;
    const unitInput = document.getElementById('kp_units_idfk');
    if (unitInput) unitInput.value = unitId;
}

function resetSelection() {
    currentSelectedTrash = null;
    currentSelectedUnitId = null;
    const amountInput = document.getElementById('amount_in_units');
    const kpUnitsInput = document.getElementById('kp_units_idfk');
    if (amountInput) amountInput.value = '';
    if (kpUnitsInput) kpUnitsInput.value = '';

    const unitContainer = document.getElementById('unit-buttons-container');
    if (unitContainer) unitContainer.innerHTML = '';
}

function openWeightModal(itemName) {
    const modal = document.getElementById('weightInputModal');
    if (!modal) return;

    if (document.getElementById('modal-selected-item-name')) {
        document.getElementById('modal-selected-item-name').innerText = itemName;
    }
    const amountInput = document.getElementById('amount_in_units');
    if (amountInput) amountInput.value = '';

    modal.classList.add('is-active');
    setTimeout(() => {
        if (amountInput) amountInput.focus();
    }, 250);
}

function closeWeightModal() {
    const modal = document.getElementById('weightInputModal');
    if (modal) modal.classList.remove('is-active');
}

function renderFloatingCart() {
    const container = document.getElementById('floatingCartContainer');
    if (!container) return;
    container.innerHTML = '';
    if (purchaseCart.length === 0) return;

    let grandTotal = 0;
    purchaseCart.forEach(c => grandTotal += c.amount);

    const cartBtn = document.createElement('button');
    cartBtn.type = 'button';
    cartBtn.style.cssText = 'position:fixed; bottom:85px; right:24px; width:68px; height:68px; border-radius:50%; background:#28a745; color:#fff; border:3px solid #fff; box-shadow:0 8px 24px rgba(40, 167, 69, 0.45); font-size:28px; cursor:pointer; z-index:999; display:flex; align-items:center; justify-content:center;';
    cartBtn.innerHTML = `🛒<span style="position:absolute; top:-8px; right:-6px; background:#dc3545; font-size:14px; font-weight:bold; padding:2px 9px; border-radius:50px; border:2px solid #fff;">${purchaseCart.length}</span>`;
    cartBtn.onclick = () => openCartModal(grandTotal);
    container.appendChild(cartBtn);
}

function openCartModal(grandTotal) {
    const oldModal = document.getElementById('customCartModal');
    if (oldModal) oldModal.remove();

    const modal = document.createElement('div');
    modal.id = 'customCartModal';
    modal.style.cssText = 'position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.55); display:flex; align-items:center; justify-content:center; z-index:10000; padding:15px; box-sizing:border-box;';

    let tableRows = '';
    purchaseCart.forEach((item, index) => {
        tableRows += `
            <tr style="border-bottom:1px solid #eee; height:48px;">
                <td style="padding:5px;"><b>${item.item_name}</b><br><small style="color:#888;">${item.price_per_unit.toFixed(2)} บ./${item.unit_short_name || 'กก.'}</small></td>
                <td style="text-align:right; padding:5px;">${item.amount_in_units.toFixed(2)} ${item.unit_short_name || 'กก.'}</td>
                <td style="text-align:right; padding:5px; color:#28a745; font-weight:bold;">${item.amount.toFixed(2)} บ.</td>
                <td style="text-align:center; padding:5px;"><button type="button" onclick="removeFromCart(${index})" style="background:none; border:none; color:#dc3545; font-size:16px; cursor:pointer;">🗑️</button></td>
            </tr>
        `;
    });

    modal.innerHTML = `
        <div style="background:#fff; width:100%; max-width:460px; border-radius:20px; padding:20px; box-shadow:0 10px 25px rgba(0,0,0,0.15);">
            <h5 class="fw-bold text-dark mb-3">🛒 รายการรับซื้อขยะในตะกร้า</h5>
            <div style="max-height:240px; overflow-y:auto; margin-bottom:15px;">
                <table style="width:100%; border-collapse:collapse; font-size:14px;">
                    <thead>
                        <tr style="background:#f8f9fa; height:35px; text-align:left; color:#6c757d;">
                            <th class="ps-2">รายการ</th><th style="text-align:right;">จำนวน</th><th style="text-align:right;">รวม</th><th style="text-align:center;">ลบ</th>
                        </tr>
                    </thead>
                    <tbody>${tableRows}</tbody>
                </table>
            </div>
            <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 mb-3">
                <div>
                    <small class="text-muted d-block">ยอดสุทธิรวม</small>
                    <span class="fs-4 fw-bold text-success">${grandTotal.toFixed(2)} บาท</span>
                </div>
                <label class="d-flex align-items-center gap-2 fw-bold text-dark mb-0" style="cursor:pointer;">
                    <input type="checkbox" id="cashback" name="cashback" style="width:20px; height:20px;"> จ่ายเงินสด
                </label>
            </div>
            <div class="d-flex gap-2">
                <button type="button" onclick="closePurchaseModal()" class="btn btn-light border rounded-pill fw-bold flex-fill py-2">ปิด</button>
                <button type="button" onclick="submitFinalPurchase(0)" class="btn btn-primary rounded-pill fw-bold flex-fill py-2">📝 บันทึก</button>
                <button type="button" onclick="submitFinalPurchase(1)" id="submit_and_print" class="btn btn-success rounded-pill fw-bold flex-fill py-2">🖨️ บันทึก & พิมพ์</button>
            </div>
        </div>
    `;
    document.body.appendChild(modal);
}

function removeFromCart(index) {
    purchaseCart.splice(index, 1);
    localStorage.setItem('current_purchase_cart', JSON.stringify(purchaseCart));
    closePurchaseModal();
    renderFloatingCart();
    if (purchaseCart.length > 0) {
        let grandTotal = 0;
        purchaseCart.forEach(c => grandTotal += c.amount);
        openCartModal(grandTotal);
    }
}

function closePurchaseModal() {
    const modal = document.getElementById('customCartModal');
    if (modal) modal.remove();
}

async function submitFinalPurchase(print_bill) {
    if (purchaseCart.length === 0) {
        alert('❌ ไม่มีรายการขยะในตะกร้า');
        return;
    }

    if (print_bill === 1 && printerMode !== 'rawbt' && !printCharacteristic && !nativeBtConnected) {
        BluethoothConnectedModal('recycle');
        return;
    }

    hydrateStaffInfo();

    const orgId = staffInfo?.org_id_fk || localStorage.getItem('staff_org_id') || sessionStorage.getItem('staff_org_id');
    const recorderId = staffInfo?.id || localStorage.getItem('staff_id') || sessionStorage.getItem('staff_id');

    const totalWeight = purchaseCart.reduce((sum, item) => sum + parseFloat(item.amount_in_units || 0), 0);
    const totalAmount = purchaseCart.reduce((sum, item) => sum + parseFloat(item.amount || 0), 0);
    const totalPoints = purchaseCart.reduce((sum, item) => sum + parseInt(item.point || 0, 10), 0);

    const payload = {
        org_id_fk: orgId,
        kp_user_w_pref_id_fk: currentActiveMember?.waste_preference?.id,
        user_id: currentActiveMember?.id,
        recorder_id: recorderId,
        total_weight: totalWeight,
        cashback: document.getElementById('cashback')?.checked || false,
        total_amount: totalAmount,
        total_points: totalPoints,
        total_carbon_saved: 0.0000,
        cart_items: purchaseCart.map(item => ({
            kp_recycle_item_id: item.item_id,
            kp_tbank_items_pricepoint_id: item.item_prc_pnt_id || 1,
            amount_in_units: parseFloat(item.amount_in_units),
            kp_units_idfk: item.unit_id || 1,
            price_per_unit: parseFloat(item.price_per_unit),
            amount: parseFloat(item.price_per_unit * item.amount_in_units),
            points: parseInt((item.point || 0) * item.amount_in_units, 10),
            carbon_saved: 0.0000
        }))
    };

    try {
        Swal.fire({
            title: 'กำลังบันทึกข้อมูล...',
            text: 'กรุณารอสักครู่',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        const response = await fetch(`${API_BASE_URL}/keptkaya/store_purchase`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'ngrok-skip-browser-warning': 'true'
            },
            body: JSON.stringify(payload)
        });

        const resData = await response.json();

        if (resData.code === 200) {
            if (print_bill === 1 && typeof printReceipt === 'function') {
                await printReceipt();
            }

            purchaseCart = [];
            localStorage.removeItem('current_purchase_cart');
            closePurchaseModal();
            renderFloatingCart();
            $('#card-reciept').html('');

            if (currentActiveMember) {
                onDepositSuccess(currentActiveMember.id);
            }

            Swal.close();
            await Swal.fire({
                icon: 'success',
                title: 'บันทึกรับซื้อขยะสำเร็จ!',
                timer: 1400,
                showConfirmButton: false
            });

            backToRecycleScreen();
        } else {
            Swal.close();
            alert('❌ เซิร์ฟเวอร์ปฏิเสธการบันทึก: ' + (resData.message || ''));
        }
    } catch (error) {
        console.error('Submit Purchase Error:', error);
        Swal.close();
        alert('❌ ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาเช็กอินเทอร์เน็ตหน้างาน');
    }
}

function backToRecycleScreen() {
    currentActiveMember = null;
    navigateTo('recycleBankScreen');
}

function showSuccessToast(message) {
    const toast = document.getElementById('successToast');
    const toastText = document.getElementById('successToastText');
    if (!toast || !toastText) return;

    toastText.innerText = message;
    toast.classList.remove('is-hidden');
    toast.classList.add('show');

    setTimeout(() => {
        toast.classList.remove('show');
        toast.classList.add('is-hidden');
    }, 900);
}

function stopWebScanner() {
    if (html5QrCode && html5QrCode.isScanning) {
        html5QrCode.stop().then(() => {
            const el = document.getElementById('qr-reader-container');
            if (el) el.style.display = 'none';
        }).catch(err => console.error('Failed to stop scanner', err));
    } else {
        const scannerContainer = document.getElementById('qr-reader-container');
        if (scannerContainer) scannerContainer.style.display = 'none';
    }
}

// =========================================================================
//  🖨️ 5. Bluetooth Thermal Printer (58mm)
// =========================================================================

function updateGlobalPrinterStatus() {
    const isConnected = Boolean(isBluethoothConnected || printCharacteristic);
    const printerName = printer_name || 'เครื่องพิมพ์ Bluetooth';

    const statusIds = [
        { box: 'global_printer_status', name: 'lbl_global_printer_name', dot: 'lbl_global_printer_indicator' },
        { box: 'globalPrinterStatus', name: 'lblGlobalPrinterName', dot: 'lblGlobalPrinterIndicator' }
    ];

    statusIds.forEach(cfg => {
        const box = document.getElementById(cfg.box);
        const lblName = document.getElementById(cfg.name);
        const lblDot = document.getElementById(cfg.dot);
        if (!box || !lblName || !lblDot) return;

        if (isConnected) {
            lblName.innerText = `🟢 เชื่อมต่ออยู่กับ (${printerName})`;
            lblName.style.color = '#28a745';
            lblDot.style.background = '#28a745';
            box.style.borderLeft = '5px solid #28a745';
        } else {
            lblName.innerText = '🔴 ยังไม่ได้เชื่อมต่อ (แตะเพื่อเชื่อมต่อ)';
            lblName.style.color = '#dc3545';
            lblDot.style.background = '#dc3545';
            box.style.borderLeft = '5px solid #dc3545';
        }
    });

    const homeStatus = document.getElementById('lblHomePrinterStatus');
    if (homeStatus) {
        homeStatus.innerText = isConnected ? `เชื่อมต่อแล้ว (${printerName})` : 'เช็คเครื่องพิมพ์';
        homeStatus.className = isConnected ? 'text-success fw-semibold' : 'text-danger fw-semibold';
    }
}

function updateStatus(message, type = 'info') {
    const statusTextEl = document.getElementById('status-text');
    const statusMainEl = document.getElementById('status');
    const statusCardEl = document.getElementById('status-card');
    const connectBtnEl = document.getElementById('connectButton');
    const printBtnEl = document.getElementById('printImageButton');

    if (statusTextEl) statusTextEl.textContent = message;
    if (statusMainEl) statusMainEl.textContent = message;

    if (!statusCardEl) return;

    if (type === 'success') {
        const printerName = printer_name || 'เครื่องพิมพ์';
        if (statusMainEl) {
            statusMainEl.innerText = `🟢 เชื่อมต่ออยู่กับ: ${printerName}`;
            statusMainEl.className = 'fw-bold text-success';
        }
        if (connectBtnEl) connectBtnEl.classList.replace('btn-info', 'btn-success');
        if (printBtnEl) printBtnEl.disabled = false;
    } else if (type === 'error') {
        if (statusMainEl) {
            statusMainEl.innerText = `🔴 ${message}`;
            statusMainEl.className = 'fw-bold text-danger';
        }
    }
}

async function connectNativeBluetoothSerial(forceSelect = false) {
    updateStatus('กำลังค้นหาเครื่องพิมพ์ Bluetooth (Native)...', 'info');
    try {
        const devices = await new Promise((resolve, reject) => {
            window.bluetoothSerial.list(resolve, reject);
        });
        if (!devices || devices.length === 0) {
            updateStatus('ไม่พบเครื่องพิมพ์ที่จับคู่ไว้ (กรุณาจับคู่ M58-II ในตั้งค่า Bluetooth มือถือก่อน)', 'error');
            return false;
        }

        const savedMac = localStorage.getItem(LAST_USED_NATIVE_BT_KEY);
        let targetDevice = (!forceSelect && savedMac)
            ? devices.find(d => (d.address || d.id) === savedMac)
            : null;

        if (!targetDevice) {
            const inputOptions = {};
            devices.forEach(d => {
                const mac = d.address || d.id;
                inputOptions[mac] = `${d.name || 'Bluetooth Device'} (${mac})`;
            });

            const { value: selectedMac } = await Swal.fire({
                title: 'เลือกเครื่องพิมพ์ใบเสร็จ (70mm/s)',
                input: 'select',
                inputOptions,
                inputValue: savedMac || Object.keys(inputOptions)[0],
                showCancelButton: true,
                confirmButtonText: 'เชื่อมต่อ',
                cancelButtonText: 'ยกเลิก'
            });
            if (!selectedMac) return false;
            targetDevice = devices.find(d => (d.address || d.id) === selectedMac);
        }

        const mac = targetDevice.address || targetDevice.id;
        await new Promise((resolve, reject) => {
            window.bluetoothSerial.connect(mac, resolve, reject);
        });

        localStorage.setItem(LAST_USED_NATIVE_BT_KEY, mac);
        nativeBtConnected = true;
        isBluethoothConnected = true;
        printer_name = `${targetDevice.name || 'Thermal Printer'} (Native 70mm/s)`;
        updateStatus(`เชื่อมต่อ ${printer_name} สำเร็จ`, 'success');
        updateGlobalPrinterStatus();
        return true;
    } catch (error) {
        nativeBtConnected = false;
        isBluethoothConnected = false;
        updateStatus(`เชื่อมต่อ Native Bluetooth ไม่สำเร็จ: ${error?.message || error}`, 'error');
        updateGlobalPrinterStatus();
        return false;
    }
}

async function connectToPrinter() {
    if (hasNativeBluetoothSerial()) {
        return await connectNativeBluetoothSerial(true);
    }

    updateStatus('กำลังค้นหาเครื่องพิมพ์...', 'info');

    if (!navigator.bluetooth) {
        updateStatus('Browser ไม่รองรับ Web Bluetooth (แนะนำให้เปิดด้วย Chrome บน Android)', 'error');
        return;
    }

    try {
        let selectedDevice = null;
        const lastDeviceId = localStorage.getItem(LAST_USED_DEVICE_ID_KEY);

        if (lastDeviceId && navigator.bluetooth.getDevices) {
            try {
                const devices = await navigator.bluetooth.getDevices();
                selectedDevice = devices.find(d => d.id === lastDeviceId);
            } catch (e) {}
        }

        if (!selectedDevice) {
            selectedDevice = await navigator.bluetooth.requestDevice({
                acceptAllDevices: true,
                optionalServices: COMMON_PRINTER_SERVICES
            });
            localStorage.setItem(LAST_USED_DEVICE_ID_KEY, selectedDevice.id);
        }

        bluetoothDevice = selectedDevice;
        bluetoothDevice.addEventListener('gattserverdisconnected', onDisconnected);

        const server = await bluetoothDevice.gatt.connect();

        // ค้นหา Service และ Characteristic ที่เขียนข้อมูลได้อัตโนมัติ (รองรับ M58-II และเครื่องพิมพ์ BLE ทุกรุ่น)
        const KNOWN_WRITE_CHARS = [
            '00002af1-0000-1000-8000-00805f9b34fb',
            '0000ff02-0000-1000-8000-00805f9b34fb',
            '0000ffe1-0000-1000-8000-00805f9b34fb',
            '0000ae01-0000-1000-8000-00805f9b34fb',
            '49535343-8841-43f4-a8d4-ecbe34729bb3',
            'bef8d6c9-9c21-4c9e-b632-bd58c1009f9f'
        ];
        let writableChar = null;
        let fallbackChar = null;
        const services = await server.getPrimaryServices();
        for (const svc of services) {
            // ข้าม Service ระบบพื้นฐาน (Generic Access / Attribute / Device Info)
            if (svc.uuid.startsWith('00001800') || svc.uuid.startsWith('00001801') || svc.uuid.startsWith('0000180a')) {
                continue;
            }
            try {
                const chars = await svc.getCharacteristics();
                for (const ch of chars) {
                    console.log('[BLE Printer] Service:', svc.uuid, 'Char:', ch.uuid, 'Props:', ch.properties);
                    if (ch.properties.writeWithoutResponse || ch.properties.write) {
                        if (KNOWN_WRITE_CHARS.includes(ch.uuid.toLowerCase())) {
                            writableChar = ch;
                            break;
                        }
                        if (!fallbackChar) fallbackChar = ch;
                    }
                }
                if (writableChar) break;
            } catch (ce) {}
        }
        if (!writableChar) writableChar = fallbackChar;

        if (!writableChar) {
            throw new Error('ไม่พบช่องทางส่งข้อมูล BLE (หากเครื่องพิมพ์เป็น Bluetooth Classic ล้วน ต้องใช้แอป RawBT)');
        }
        printCharacteristic = writableChar;
        const shortUuid = printCharacteristic.uuid.slice(4, 8);
        console.log('[BLE Printer] Selected Characteristic:', printCharacteristic.uuid);

        isBluethoothConnected = true;
        printer_name = bluetoothDevice.name || 'Thermal Printer';
        updateStatus(`เชื่อมต่อ ${printer_name} สำเร็จ (${shortUuid})`, 'success');
        updateGlobalPrinterStatus();
    } catch (error) {
        updateStatus(`เชื่อมต่อไม่สำเร็จ: ${error.message}`, 'error');
    }
}

function onDisconnected() {
    isBluethoothConnected = false;
    printCharacteristic = null;
    updateStatus('เครื่องพิมพ์หลุดการเชื่อมต่อ', 'error');
    updateGlobalPrinterStatus();
}

function getMonochromeBitmapData(ctx, width, height) {
    const imageData = ctx.getImageData(0, 0, width, height);
    const data = imageData.data;
    const bytesPerRow = Math.ceil(width / 8);
    const bitmap = new Uint8Array(bytesPerRow * height);
    let lastNonEmptyRow = 0;

    for (let y = 0; y < height; y++) {
        let rowHasBlack = false;
        const rowOffset = y * bytesPerRow;

        for (let x = 0; x < width; x++) {
            const i = (y * width + x) * 4;
            const alpha = data[i + 3];
            if (alpha > 128) {
                // ใช้ค่าความสว่าง Luminance และ Threshold 165 เพื่อให้ฟอนต์ภาษาไทยและสระคมชัดไม่ขาดเส้น
                const lum = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
                if (lum < 165) {
                    const byteIndex = rowOffset + (x >> 3);
                    const bitIndex = 7 - (x & 7);
                    bitmap[byteIndex] |= (1 << bitIndex);
                    rowHasBlack = true;
                }
            }
        }

        if (rowHasBlack) {
            lastNonEmptyRow = y;
        }
    }

    // ตัดพื้นที่สีขาวว่างด้านล่างใบเสร็จออกอัตโนมัติ (เว้นขอบล่าง 12px) เพื่อไม่ให้เสียเวลาส่งข้อมูลว่างผ่าน Bluetooth
    const trimmedHeight = Math.min(height, Math.max(24, lastNonEmptyRow + 12));
    return {
        bitmap: bitmap.subarray(0, trimmedHeight * bytesPerRow),
        width: width,
        height: trimmedHeight,
        bytesPerRow: bytesPerRow
    };
}

let bleMaxChunkSize = /Windows/i.test(navigator.userAgent) ? 20 : 100;

async function writeBleRaw(characteristic, chunk) {
    if (characteristic.properties && characteristic.properties.writeWithoutResponse && typeof characteristic.writeValueWithoutResponse === 'function') {
        try {
            await characteristic.writeValueWithoutResponse(chunk);
            return;
        } catch (e) {
            if (characteristic.properties.write && typeof characteristic.writeValueWithResponse === 'function') {
                await characteristic.writeValueWithResponse(chunk);
                return;
            }
            throw e;
        }
    }
    if (typeof characteristic.writeValueWithResponse === 'function') {
        await characteristic.writeValueWithResponse(chunk);
    } else {
        await characteristic.writeValue(chunk);
    }
}

async function writeBleChunk(characteristic, data) {
    if (data.length <= bleMaxChunkSize) {
        try {
            await writeBleRaw(characteristic, data);
            return;
        } catch (e) {
            if (bleMaxChunkSize > 20 && data.length > 20) {
                bleMaxChunkSize = 20;
            } else {
                throw e;
            }
        }
    }
    const delayMs = bleMaxChunkSize <= 20 ? 13 : 9;
    for (let offset = 0; offset < data.length; offset += bleMaxChunkSize) {
        const sub = data.subarray(offset, offset + bleMaxChunkSize);
        await writeBleRaw(characteristic, sub);
        await new Promise(r => setTimeout(r, delayMs));
    }
}

async function waitForImagesInElement(container, timeoutMs = 1200) {
    const imgs = Array.from(container.querySelectorAll('img'));
    if (imgs.length === 0) return;

    await Promise.all(imgs.map(img => {
        if (img.complete && img.naturalWidth > 0) return Promise.resolve();
        return new Promise(resolve => {
            const timer = setTimeout(resolve, timeoutMs);
            img.onload = () => { clearTimeout(timer); resolve(); };
            img.onerror = () => { clearTimeout(timer); resolve(); };
        });
    }));
}

function setPrinterMode(mode) {
    const modeCard = document.getElementById('printerModeSelectorCard');
    if (hasNativeBluetoothSerial()) {
        if (modeCard) modeCard.style.display = 'none';
        const connectBtn = document.getElementById('connectButton');
        if (connectBtn) connectBtn.style.display = '';
        isBluethoothConnected = !!nativeBtConnected;
        updateGlobalPrinterStatus();
        return;
    }
    if (modeCard) modeCard.style.display = '';

    printerMode = mode === 'rawbt' ? 'rawbt' : 'ble';
    localStorage.setItem(PRINTER_MODE_KEY, printerMode);

    const btnBle = document.getElementById('btnModeBle');
    const btnRawbt = document.getElementById('btnModeRawbt');
    const hint = document.getElementById('rawbtHint');
    const connectBtn = document.getElementById('connectButton');

    if (btnBle && btnRawbt) {
        if (printerMode === 'rawbt') {
            btnBle.classList.remove('btn-primary', 'text-white');
            btnBle.classList.add('btn-outline-primary');
            btnRawbt.classList.remove('btn-outline-success');
            btnRawbt.classList.add('btn-success', 'text-white');
        } else {
            btnRawbt.classList.remove('btn-success', 'text-white');
            btnRawbt.classList.add('btn-outline-success');
            btnBle.classList.remove('btn-outline-primary');
            btnBle.classList.add('btn-primary', 'text-white');
        }
    }
    if (hint) hint.style.display = printerMode === 'rawbt' ? 'block' : 'none';
    if (connectBtn) connectBtn.style.display = printerMode === 'rawbt' ? 'none' : '';

    if (printerMode === 'rawbt') {
        isBluethoothConnected = true;
        printer_name = 'RawBT (70mm/s)';
        updateStatus('โหมด RawBT พร้อมใช้งาน (70mm/s)', 'success');
    } else {
        isBluethoothConnected = !!printCharacteristic;
        if (!printCharacteristic) {
            printer_name = '';
            updateStatus('ยังไม่ได้เชื่อมต่ออุปกรณ์', 'error');
        }
    }
    updateGlobalPrinterStatus();
}

function uint8ArrayToBase64(bytes) {
    let binary = '';
    const chunkSize = 0x8000;
    for (let i = 0; i < bytes.length; i += chunkSize) {
        binary += String.fromCharCode.apply(null, bytes.subarray(i, i + chunkSize));
    }
    return btoa(binary);
}

async function printReceipt() {
    if (hasNativeBluetoothSerial() && !nativeBtConnected) {
        const reconnected = await connectNativeBluetoothSerial(false);
        if (!reconnected) return false;
    } else if (!hasNativeBluetoothSerial() && printerMode !== 'rawbt' && !printCharacteristic) {
        updateStatus('กรุณาเชื่อมต่อเครื่องพิมพ์ก่อนสั่งพิมพ์', 'error');
        return false;
    }

    const printButton = document.getElementById('printImageButton');
    const printBtnText = document.getElementById('printBtnText');
    const originalText = printBtnText ? printBtnText.textContent : 'พิมพ์ใบเสร็จ';

    if (printButton) printButton.disabled = true;
    if (printBtnText) printBtnText.textContent = 'กำลังส่งข้อมูล...';

    let isTemporaryTestContent = false;

    try {
        const receiptElement = document.getElementById('card-reciept');
        if (!receiptElement) throw new Error('ไม่พบ Element #card-reciept');

        // กรณีกดปุ่ม "ทดสอบพิมพ์ใบเสร็จ" จากหน้าตั้งค่าเครื่องพิมพ์โดยที่ยังไม่มีข้อมูลบิล
        if (!receiptElement.innerHTML.trim()) {
            isTemporaryTestContent = true;
            receiptElement.style.height = 'auto';
            receiptElement.style.width = '384px';
            receiptElement.innerHTML = `
                <div style="font-family: 'Kanit', sans-serif; text-align: center; padding: 12px; color: #000; background: #fff;">
                    <div style="font-size: 26px; font-weight: bold;">ทดสอบเครื่องพิมพ์ความร้อน</div>
                    <div style="font-size: 20px; margin-top: 4px;">${printer_name || 'Bluetooth Thermal Printer'}</div>
                    <div style="border-top: 2px dashed #000; margin: 10px 0;"></div>
                    <div style="font-size: 20px;">สถานะ: พร้อมใช้งาน 100%</div>
                    <div style="font-size: 16px; margin-top: 4px;">${new Date().toLocaleString('th-TH')}</div>
                </div>
            `;
        }

        // รอให้รูปโลโก้และ QR Code เรนเดอร์เสร็จสมบูรณ์ก่อนจับภาพ
        await waitForImagesInElement(receiptElement, 1200);

        const printerWidth = 384; // 48 bytes ต่อบรรทัด (มาตรฐานเครื่องพิมพ์พกพา 58mm/38mm)
        const canvas = await html2canvas(receiptElement, {
            scale: 1,
            width: printerWidth,
            windowWidth: printerWidth,
            useCORS: true,
            logging: false,
            backgroundColor: '#ffffff'
        });

        let targetCtx;
        let targetHeight;

        if (canvas.width === printerWidth) {
            targetCtx = canvas.getContext('2d');
            targetHeight = canvas.height;
        } else {
            const scaleFactor = printerWidth / canvas.width;
            targetHeight = Math.floor(canvas.height * scaleFactor);
            const printCanvas = document.createElement('canvas');
            printCanvas.width = printerWidth;
            printCanvas.height = targetHeight;
            targetCtx = printCanvas.getContext('2d');
            targetCtx.fillStyle = '#ffffff';
            targetCtx.fillRect(0, 0, printerWidth, targetHeight);
            targetCtx.drawImage(canvas, 0, 0, printerWidth, targetHeight);
        }

        const { bitmap, height: printerHeight, bytesPerRow } = getMonochromeBitmapData(
            targetCtx,
            printerWidth,
            targetHeight
        );

        // 🚀 โหมด Capacitor Native Bluetooth Classic (SPP 70mm/s — เต็มสปีด 1-2 วินาที/ใบ ไม่ต้องใช้แอปอื่น)
        if (hasNativeBluetoothSerial()) {
            const initCmd = new Uint8Array([0x1B, 0x40]);
            const header = new Uint8Array([
                0x1D, 0x76, 0x30, 0x00,
                bytesPerRow & 0xFF, (bytesPerRow >> 8) & 0xFF,
                printerHeight & 0xFF, (printerHeight >> 8) & 0xFF
            ]);
            const feedCmd = new Uint8Array([0x0A, 0x0A, 0x0A]);
            const fullEscPos = new Uint8Array(initCmd.length + header.length + bitmap.length + feedCmd.length);
            let pos = 0;
            fullEscPos.set(initCmd, pos); pos += initCmd.length;
            fullEscPos.set(header, pos); pos += header.length;
            fullEscPos.set(bitmap, pos); pos += bitmap.length;
            fullEscPos.set(feedCmd, pos);

            await new Promise((resolve, reject) => {
                window.bluetoothSerial.write(fullEscPos.buffer, resolve, reject);
            });
            updateStatus('พิมพ์เสร็จสิ้น (Native 70mm/s)', 'success');
            return true;
        }

        // ⚡ โหมด RawBT (Android Bluetooth Classic 70mm/s): ส่งคำสั่ง ESC/POS ทั้งก้อนผ่าน RawBT
        if (printerMode === 'rawbt') {
            const initCmd = new Uint8Array([0x1B, 0x40]);
            const header = new Uint8Array([
                0x1D, 0x76, 0x30, 0x00,
                bytesPerRow & 0xFF, (bytesPerRow >> 8) & 0xFF,
                printerHeight & 0xFF, (printerHeight >> 8) & 0xFF
            ]);
            const feedCmd = new Uint8Array([0x0A, 0x0A, 0x0A]);
            const fullEscPos = new Uint8Array(initCmd.length + header.length + bitmap.length + feedCmd.length);
            let pos = 0;
            fullEscPos.set(initCmd, pos); pos += initCmd.length;
            fullEscPos.set(header, pos); pos += header.length;
            fullEscPos.set(bitmap, pos); pos += bitmap.length;
            fullEscPos.set(feedCmd, pos);

            const b64 = uint8ArrayToBase64(fullEscPos);

            // 1. ลองส่งผ่าน RawBT Local WebSocket (ws://localhost:40213) ก่อน (ไม่ติดลิมิตความยาว URL และไม่โดน Chrome บล็อกหลัง fetch)
            const sentViaWs = await new Promise(resolve => {
                let done = false;
                const finish = (ok) => { if (!done) { done = true; resolve(ok); } };
                const timer = setTimeout(() => finish(false), 500);
                try {
                    const ws = new WebSocket('ws://localhost:40213/');
                    ws.onopen = () => {
                        ws.send(fullEscPos);
                        setTimeout(() => { try { ws.close(); } catch (e) {} clearTimeout(timer); finish(true); }, 150);
                    };
                    ws.onerror = () => { clearTimeout(timer); finish(false); };
                } catch (e) {
                    clearTimeout(timer);
                    finish(false);
                }
            });

            if (!sentViaWs) {
                // 2. Fallback: แสดงปุ่มกดพิมพ์ผ่าน Android Intent โดยตรง (เพื่อผ่านเงื่อนไข User Gesture ของ Chrome Android 100%)
                const intentUrl = `intent:base64,${b64}#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;`;
                if (typeof Swal !== 'undefined') {
                    await Swal.fire({
                        title: 'พร้อมพิมพ์ใบเสร็จ (RawBT)',
                        html: `
                            <p class="small text-muted mb-3">กดปุ่มด้านล่างเพื่อส่งพิมพ์ด่วน 70mm/s</p>
                            <a href="${intentUrl}" onclick="Swal.close()" class="btn btn-success btn-lg w-100 rounded-pill fw-bold shadow-sm">
                                ⚡ กดพิมพ์ใบเสร็จตอนนี้
                            </a>
                        `,
                        showConfirmButton: false,
                        showCancelButton: true,
                        cancelButtonText: 'ปิด'
                    });
                } else {
                    window.location.href = intentUrl;
                }
            }

            updateStatus('ส่งข้อมูลไปยัง RawBT สำเร็จ', 'success');
            return true;
        }

        // 1. รีเซ็ตสถานะบัฟเฟอร์คำสั่งของเครื่องพิมพ์ (ESC @) ป้องกันไบต์ค้างจากรอบก่อน
        await writeBleChunk(printCharacteristic, new Uint8Array([0x1B, 0x40]));
        await new Promise(r => setTimeout(r, 15));

        // 2. แบ่งภาพส่งเป็นแถบแนวนอน (Banded GS v 0) แถบละ 24 บรรทัด (24 * 48 = 1,152 bytes)
        //    และซอยส่งผ่าน BLE ทีละ 144 bytes (3 บรรทัดพอดี ไม่เกิน BLE MTU 180 bytes)
        //    ทำให้บัฟเฟอร์เครื่องพิมพ์ไม่ล้น ไม่เพี้ยนเป็นเส้นดำ และพิมพ์เร็วขึ้น 2-3 เท่า
        const BAND_ROWS = 24;
        const CHUNK_SIZE = 144; // 48 bytes/row * 3 rows = 144 bytes (หาร 48 ลงตัวเสมอ)

        for (let y = 0; y < printerHeight; y += BAND_ROWS) {
            const rowsInBand = Math.min(BAND_ROWS, printerHeight - y);
            const startByte = y * bytesPerRow;
            const endByte = (y + rowsInBand) * bytesPerRow;
            const bandData = bitmap.subarray(startByte, endByte);

            // ตรวจว่าแถบนี้เป็นพื้นที่ว่างสีขาวทั้งหมดหรือไม่
            let nonZeroCount = 0;
            for (let k = 0; k < bandData.length; k++) {
                if (bandData[k] !== 0) nonZeroCount++;
            }

            // ถ้าแถบนี้เป็นพื้นที่ว่างสีขาวล้วน ให้ส่งคำสั่งเลื่อนกระดาษ ESC J n (เพียง 3 ไบต์ แทนการส่งรูป 1,152 ไบต์)
            if (nonZeroCount === 0) {
                await writeBleChunk(printCharacteristic, new Uint8Array([0x1B, 0x4A, rowsInBand]));
                await new Promise(r => setTimeout(r, 10));
                continue;
            }

            // สร้างคำสั่ง GS v 0 เฉพาะแถบนี้
            const bandHeader = new Uint8Array([
                0x1D, 0x76, 0x30, 0x00,
                bytesPerRow & 0xFF, (bytesPerRow >> 8) & 0xFF,
                rowsInBand & 0xFF, (rowsInBand >> 8) & 0xFF
            ]);

            const bandPayload = new Uint8Array(bandHeader.length + bandData.length);
            bandPayload.set(bandHeader, 0);
            bandPayload.set(bandData, bandHeader.length);

            await writeBleChunk(printCharacteristic, bandPayload);

            // หน่วงเวลาสั้นๆ ท้ายแถบตามความหนาแน่นของจุดดำ
            const density = nonZeroCount / bandData.length;
            const bandPauseMs = density > 0.25 ? 35 : 14;
            await new Promise(r => setTimeout(r, bandPauseMs));
        }

        // 3. เลื่อนกระดาษขึ้น 3 บรรทัดท้ายบิลเพื่อฉีกกระดาษ
        await writeBleChunk(printCharacteristic, new Uint8Array([0x0A, 0x0A, 0x0A]));
        updateStatus('พิมพ์เสร็จสิ้น', 'success');
        return true;
    } catch (error) {
        updateStatus(`Error: ${error.message || error}`, 'error');
        return false;
    } finally {
        if (isTemporaryTestContent) {
            const receiptElement = document.getElementById('card-reciept');
            if (receiptElement) receiptElement.innerHTML = '';
        }
        if (printButton) printButton.disabled = false;
        if (printBtnText) printBtnText.textContent = originalText;
    }
}

function BluethoothConnectedModal(from) {
    if (printerMode !== 'rawbt' && !printCharacteristic && !nativeBtConnected) {
        if (from === 'recycle') {
            closePurchaseModal();
        }

        Swal.fire({
            title: 'ยังไม่ได้เชื่อมต่อเครื่องพิมพ์!',
            text: 'กรุณากดเชื่อมต่อเครื่องพิมพ์บลูทูธก่อนทำการบันทึกและพิมพ์บิล',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#17a2b8',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '🔄 เชื่อมต่อเครื่องพิมพ์ตอนนี้',
            cancelButtonText: 'ยกเลิก'
        }).then(async (result) => {
            if (result.isConfirmed) {
                await connectToPrinter();
            }
        });
        return;
    }

    Swal.fire({
        title: 'กำลังบันทึกข้อมูล...',
        text: 'กรุณารอสักครู่ ห้ามปิดหน้าต่างนี้',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

// =========================================================================
//  🚀 6. DOMContentLoaded Initialization & Event Listeners
// =========================================================================

document.addEventListener('DOMContentLoaded', () => {
    // 1. ตรวจสอบ Session ทันทีเมื่อเปิดแอป
    checkExistingSession();
    setPrinterMode(printerMode);

    // 1.1 ตรวจจับเมื่อเปิดแอป/เบราว์เซอร์กลับมาจากเบื้องหลัง (ป้องกัน WebView ค้างหน้าเดิมนานเกินเวลา)
    let isHandlingAppResume = false;
    const handleAppResumeLifecycle = async () => {
        if (isHandlingAppResume || document.visibilityState === 'hidden') return;
        isHandlingAppResume = true;
        try {
            const staffToken = sessionStorage.getItem('staff_token');
            const staffUserId = sessionStorage.getItem('staff_user_id');
            if (!staffToken || !staffUserId) {
                if (currentScreenGlobal && currentScreenGlobal !== 'loginScreen') {
                    await handleForceLogout('กรุณาเข้าสู่ระบบใหม่', false);
                }
                return;
            }

            const loginDate = sessionStorage.getItem('staff_login_date');
            const lastActivity = parseInt(sessionStorage.getItem('staff_last_activity') || '0', 10);
            const todayStr = new Date().toISOString().slice(0, 10);
            const idleMs = lastActivity > 0 ? (Date.now() - lastActivity) : 0;

            // ข้ามวัน หรือไม่ใช้งานเกิน 120 นาที -> บังคับออกจากระบบ & รีโหลดใหม่
            if ((loginDate && loginDate !== todayStr) || idleMs > SESSION_MAX_IDLE_MS) {
                await handleForceLogout('เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่', false);
                return;
            }

            // พับแอปทิ้งไว้นาน (>= 15 นาที) ขณะออนไลน์ -> รีเฟรชหน้าใหม่เพื่อเริ่มจากหน้าหลักพร้อมข้อมูลล่าสุด
            if (idleMs >= APP_RESUME_RESET_HOME_MS && tabwaterWorkMode !== 'offline' && navigator.onLine !== false) {
                sessionStorage.setItem('staff_last_activity', String(Date.now()));
                sessionStorage.setItem('current_screen', 'mainScreen');
                window.location.replace(window.location.pathname || '/acc');
                return;
            }

            // อัปเดตเวลาใช้งาน และรีเฟรชข้อมูลหน้าเดิมเบาๆ หากไม่มี Modal เปิดค้างไว้
            sessionStorage.setItem('staff_last_activity', String(Date.now()));
            if (navigator.onLine !== false && !document.querySelector('.modal.show')) {
                if (currentScreenGlobal === 'tabwaterRecordMemberSubzoneLists' && typeof loadWaterMembersList === 'function') {
                    loadWaterMembersList();
                } else if (currentScreenGlobal === 'tabwaterRecordScreen' && typeof loadWaterRecordDashboard === 'function') {
                    loadWaterRecordDashboard();
                }
            }
        } finally {
            isHandlingAppResume = false;
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            handleAppResumeLifecycle();
        }
    });

    // จัดการ bfcache (กด Back หรือเปิด Tab เก่าจาก Cache) -> รีโหลดใหม่ทันที
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            window.location.reload();
        }
    });

    // รองรับ Capacitor Android `resume` event
    document.addEventListener('resume', handleAppResumeLifecycle);

    // 2. ผูกฟอร์ม Login และแป้น PIN 6 หลัก
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            handleStaffLogin();
        });
    }

    document.querySelectorAll('.pin-key-btn[data-pin-key]').forEach((btn) => {
        btn.addEventListener('click', () => {
            handlePinKeyInput(btn.getAttribute('data-pin-key'));
        });
    });

    document.getElementById('btnPinBackspace')?.addEventListener('click', () => {
        if (isPinSubmitting || pinBuffer.length === 0) return;
        pinBuffer = pinBuffer.slice(0, -1);
        renderPinDots();
    });

    document.getElementById('btnPinClear')?.addEventListener('click', () => {
        if (isPinSubmitting) return;
        pinBuffer = '';
        renderPinDots();
    });

    document.getElementById('btnSwitchToPasswordLogin')?.addEventListener('click', () => {
        pendingAuthSessionData = null;
        $('#loginError').text('').hide();
        showPasswordLoginScreen();
    });

    document.getElementById('btnSwitchToPinLogin')?.addEventListener('click', () => {
        pendingAuthSessionData = null;
        $('#loginError').text('').hide();
        showPinPadScreen('login');
    });

    document.getElementById('btnCancelPinChange')?.addEventListener('click', () => {
        pendingAuthSessionData = null;
        $('#loginError').text('').hide();
        navigateTo('mainScreen');
    });

    document.addEventListener('keydown', (e) => {
        const pinSec = document.getElementById('pinPadSection');
        if (!pinSec || pinSec.style.display === 'none') return;
        const loginScreen = document.getElementById('loginScreen');
        if (!loginScreen || loginScreen.classList.contains('is-hidden')) return;

        if (/^\d$/.test(e.key)) {
            e.preventDefault();
            handlePinKeyInput(e.key);
        } else if (e.key === 'Backspace') {
            e.preventDefault();
            if (!isPinSubmitting && pinBuffer.length > 0) {
                pinBuffer = pinBuffer.slice(0, -1);
                renderPinDots();
            }
        }
    });

    // 3. ปุ่ม Logout
    const btnLogout = document.getElementById('btnLogout');
    if (btnLogout) {
        btnLogout.addEventListener('click', () => {
            handleForceLogout('', true);
        });
    }

    // 4. ช่องค้นหาผู้ใช้น้ำประปา
    document.getElementById('searchMemberInput')?.addEventListener('input', function (e) {
        const keyword = e.target.value.toLowerCase().trim();
        document.querySelectorAll('.member-card-item').forEach(card => {
            if (card.innerText.toLowerCase().includes(keyword)) {
                card.classList.remove('d-none');
            } else {
                card.classList.add('d-none');
            }
        });
    });

    // 5. ช่องกรอกเลขมิเตอร์ 4 หลัก (รองรับทั้งโหมดพิมพ์ชิดขวา ATM และโหมดแตะแก้ทีละหลัก)
    const digits = document.querySelectorAll('.meter-digit-input');
    digits.forEach((digit, index) => {
        digit.addEventListener('focus', function () {
            this.select();
        });

        digit.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '');
            atmMeterUntouched = false;
            if (this.value.length >= 1) {
                this.value = this.value.slice(-1);
                if (index < digits.length - 1) {
                    setTimeout(() => {
                        digits[index + 1].focus();
                        digits[index + 1].select();
                    }, 10);
                }
            }
            updateMeterDigitsAndCalculate();
            renderMeterDigitsFromNumber(document.getElementById('modalCurrentMeterInput')?.value || '0', false);
        });

        digit.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace') {
                atmMeterUntouched = false;
                if (!this.value && index > 0) {
                    digits[index - 1].focus();
                    digits[index - 1].select();
                } else {
                    this.value = '0';
                    updateMeterDigitsAndCalculate();
                    if (index > 0) {
                        setTimeout(() => {
                            digits[index - 1].focus();
                            digits[index - 1].select();
                        }, 10);
                    }
                }
            } else if (e.key === 'ArrowLeft' && index > 0) {
                e.preventDefault();
                digits[index - 1].focus();
                digits[index - 1].select();
            } else if (e.key === 'ArrowRight' && index < digits.length - 1) {
                e.preventDefault();
                digits[index + 1].focus();
                digits[index + 1].select();
            }
        });
    });

    // โหมด ATM: ดักคีย์บอร์ดทั้ง Desktop & Android Gboard ด้วย sentinel '_'
    const hiddenMeterInput = document.getElementById('hiddenMeterInput');
    if (hiddenMeterInput) {
        hiddenMeterInput.addEventListener('focus', () => syncHiddenAtmCatcher());
        hiddenMeterInput.addEventListener('click', () => syncHiddenAtmCatcher());

        hiddenMeterInput.addEventListener('input', function () {
            const raw = this.value || '';
            const expected = ATM_SENTINEL + atmMeterBuffer;

            if (!raw.startsWith(ATM_SENTINEL)) {
                // ผู้ใช้กด Backspace ตอน buffer ว่าง (หรือระบบลบ sentinel)
                atmMeterBuffer = atmMeterUntouched ? '' : atmMeterBuffer.slice(0, -1);
                atmMeterUntouched = false;
            } else if (raw.length < expected.length) {
                // กด Backspace ลบหลักท้าย
                atmMeterBuffer = raw.slice(1).replace(/[^0-9]/g, '');
                atmMeterUntouched = false;
            } else {
                // พิมพ์ตัวเลขเพิ่ม: ถ้ายังไม่ได้แตะเลย ให้เริ่มพิมพ์ใหม่ตั้งแต่หลักแรกที่กด
                const typedAfter = raw.slice(expected.length).replace(/[^0-9]/g, '');
                const allDigits = raw.slice(1).replace(/[^0-9]/g, '');
                if (atmMeterUntouched && typedAfter.length > 0) {
                    atmMeterBuffer = typedAfter.slice(-4);
                    atmMeterUntouched = false;
                } else if (typedAfter.length > 0) {
                    atmMeterBuffer = (atmMeterBuffer + typedAfter).slice(-4);
                    atmMeterUntouched = false;
                } else {
                    atmMeterBuffer = allDigits.slice(-4);
                    atmMeterUntouched = false;
                }
            }

            renderMeterDigitsFromNumber(atmMeterBuffer || '0', false);
            syncHiddenAtmCatcher();
        });
    }

    document.getElementById('btnToggleMeterInputMode')?.addEventListener('click', () => {
        meterInputMode = meterInputMode === 'atm' ? 'spot' : 'atm';
        try { localStorage.setItem('meter_input_mode', meterInputMode); } catch (_) {}
        const currentVal = parseInt(document.getElementById('modalCurrentMeterInput')?.value || '0', 10) || 0;
        atmMeterBuffer = currentVal > 0 ? String(currentVal).slice(-4) : '';
        applyMeterInputModeUI();

        if (meterInputMode === 'atm') {
            document.getElementById('hiddenMeterInput')?.focus();
        } else {
            const lastInt = Math.max(0, parseInt(document.getElementById('modalLastMeterInput')?.value || '0', 10) || 0);
            const focusIdx = Math.max(0, 4 - String(lastInt).length);
            digits[focusIdx]?.focus();
            digits[focusIdx]?.select();
        }
    });

    document.getElementById('btnClearMeterDigits')?.addEventListener('click', () => {
        atmMeterBuffer = '';
        atmMeterUntouched = false;
        renderMeterDigitsFromNumber('0', false);
        if (meterInputMode === 'atm') {
            syncHiddenAtmCatcher();
            document.getElementById('hiddenMeterInput')?.focus();
        } else {
            const lastInt = Math.max(0, parseInt(document.getElementById('modalLastMeterInput')?.value || '0', 10) || 0);
            const focusIdx = Math.max(0, 4 - String(lastInt).length);
            digits[focusIdx]?.focus();
            digits[focusIdx]?.select();
        }
    });

    // 6. ปุ่มบันทึกเลขมิเตอร์น้ำ
    document.getElementById('btn-save-only')?.addEventListener('click', () => {
        saveMeterRecord(false);
    });

    document.getElementById('btn-save-and-print')?.addEventListener('click', () => {
        BluethoothConnectedModal('tabwater');
        if (printCharacteristic || nativeBtConnected || printerMode === 'rawbt') {
            saveMeterRecord(true);
        }
    });

    // 7. ปุ่มเพิ่มรายการขยะลงตะกร้า
    document.getElementById('btnAddToCart')?.addEventListener('click', () => {
        if (!currentSelectedTrash) {
            alert('กรุณาเลือกรายการขยะก่อนครับ');
            return;
        }

        const weight = parseFloat(document.getElementById('amount_in_units')?.value) || 0;
        if (weight <= 0) {
            alert('กรุณากรอกจำนวน/น้ำหนักขยะที่รับซื้อ');
            return;
        }

        const itemTotalPrice = currentSelectedTrash.price * weight;
        const savedItemName = currentSelectedTrash.kp_itemsname;

        purchaseCart.push({
            item_prc_pnt_id: currentSelectedTrash.prc_pnt_id || 1,
            item_id: currentSelectedTrash.id,
            item_code: currentSelectedTrash.kp_itemscode,
            item_name: currentSelectedTrash.kp_itemsname,
            price_per_unit: parseFloat(currentSelectedTrash.price || 0),
            point: parseInt(currentSelectedTrash.point || 0, 10),
            amount_in_units: weight,
            unit_name: currentSelectedTrash.unit_name || currentSelectedTrash.unitname || 'กิโลกรัม',
            unit_short_name: currentSelectedTrash.unit_short_name || 'กก.',
            amount: itemTotalPrice
        });

        localStorage.setItem('current_purchase_cart', JSON.stringify(purchaseCart));
        showSuccessToast(`📥 เพิ่ม ${savedItemName} เรียบร้อย!`);
        closeWeightModal();
        resetSelection();
        renderFloatingCart();
    });

    // 8. ปุ่มสแกน QR ค้นหาสมาชิกธนาคารขยะ
    document.getElementById('btnScanQR')?.addEventListener('click', () => {
        const scannerContainer = document.getElementById('qr-reader-container');
        if (!scannerContainer) return;
        scannerContainer.style.display = 'flex';

        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('reader');
        }

        html5QrCode.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            (decodedText) => {
                const input = document.getElementById('searchMemberRecycleInput');
                if (input) input.value = decodedText;
                filterMembers();
                stopWebScanner();
            },
            () => {}
        ).catch(err => {
            console.error('ไม่สามารถเปิดกล้องบน Browser ได้:', err);
            alert('ไม่สามารถเปิดกล้องได้ กรุณาอนุญาตสิทธิ์เข้าถึงกล้องใน Browser');
            stopWebScanner();
        });
    });

    document.getElementById('btnCloseScanner')?.addEventListener('click', stopWebScanner);

    // 9. ปุ่มสแกน QR ขยะ
    document.getElementById('btnScanTrashQR')?.addEventListener('click', () => {
        selectTrashItem('P001');
    });

    // 10. ปุ่มเชื่อมต่อ Bluetooth Printer
    document.getElementById('connectButton')?.addEventListener('click', connectToPrinter);
    document.getElementById('global_printer_status')?.addEventListener('click', connectToPrinter);
    document.getElementById('globalPrinterStatus')?.addEventListener('click', connectToPrinter);

    // 11. ตรวจสอบสถานะเน็ตและซิงก์ข้อมูล Offline อัตโนมัติเมื่อเน็ตกลับมา
    updateOfflineUiBadges();
    window.addEventListener('online', () => {
        updateOfflineUiBadges();
        const pending = getOfflineQueue();
        if (pending.length > 0 && tabwaterWorkMode === 'online') {
            syncOfflineQueue(true);
        }
    });
    window.addEventListener('offline', () => {
        updateOfflineUiBadges();
    });
});

// =========================================================================
//  🙏 6. Welfare Fund Field Collection & Member Prepaid Module (กองทุนฌาปนกิจ)
// =========================================================================

let wfZonesLoaded = false;
let wfMembersCache = [];

function getWelfareAuthHeaders() {
    const token = sessionStorage.getItem('staff_token') || localStorage.getItem('staff_token') || '';
    return {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Staff-Token': token,
        'ngrok-skip-browser-warning': 'true'
    };
}

function getWelfareOrgId() {
    return localStorage.getItem('staff_org_id') || sessionStorage.getItem('staff_org_id') || '1';
}

function getWelfareStaffToken() {
    return sessionStorage.getItem('staff_token') || localStorage.getItem('staff_token') || '';
}

function wfEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
}

async function loadWelfareDashboard() {
    const orgId = getWelfareOrgId();
    try {
        const res = await fetch(`${API_BASE_URL}/staff/welfare/summary`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({ org_id: orgId, staff_token: getWelfareStaffToken() })
        });
        const json = await res.json();
        if (json.code === 200 && json.data) {
            const d = json.data;
            const cEl = document.getElementById('wfSummaryPendingCount');
            const aEl = document.getElementById('wfSummaryPendingAmt');
            const tEl = document.getElementById('wfSummaryTodayCollected');
            if (cEl) cEl.innerText = d.pending_count ?? 0;
            if (aEl) aEl.innerText = Number(d.pending_receivables || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (tEl) tEl.innerText = Number(d.today_collected || 0).toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            if (!wfZonesLoaded && Array.isArray(d.zones)) {
                const zSel = document.getElementById('wfZoneFilter');
                if (zSel) {
                    zSel.innerHTML = '<option value="">ทุกโซน</option>';
                    d.zones.forEach(z => {
                        const opt = document.createElement('option');
                        opt.value = z.id;
                        opt.innerText = z.zone_name || `โซน ${z.id}`;
                        zSel.appendChild(opt);
                    });
                    wfZonesLoaded = true;
                }
            }
        }
    } catch (e) {
        console.error('loadWelfareDashboard error:', e);
    }
    loadWelfareCollections();
}

function switchWelfareTab(tabName) {
    const map = {
        pending: { btn: 'wfTabBtnPending', pane: 'wfPanePending', loader: loadWelfareCollections },
        members: { btn: 'wfTabBtnMembers', pane: 'wfPaneMembers', loader: loadWelfareMembers },
        claims:  { btn: 'wfTabBtnClaims',  pane: 'wfPaneClaims',  loader: loadWelfareClaims }
    };
    Object.entries(map).forEach(([k, cfg]) => {
        const btn = document.getElementById(cfg.btn);
        const pane = document.getElementById(cfg.pane);
        const active = k === tabName;
        if (btn) {
            btn.style.background = active ? '#0d6efd' : 'transparent';
            btn.style.color = active ? '#fff' : '#333';
        }
        if (pane) {
            pane.classList.toggle('is-hidden', !active);
        }
    });
    map[tabName]?.loader?.();
}

async function loadWelfareCollections() {
    const container = document.getElementById('wfCollectionsList');
    const countEl = document.getElementById('wfListCount');
    if (!container) return;

    const orgId = getWelfareOrgId();
    const zoneId = document.getElementById('wfZoneFilter')?.value || '';
    const search = document.getElementById('wfCollectionSearch')?.value || '';

    try {
        const res = await fetch(`${API_BASE_URL}/staff/welfare/collections`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({ org_id: orgId, status: 'pending', zone_id: zoneId, search, staff_token: getWelfareStaffToken() })
        });
        const json = await res.json();
        const items = json.code === 200 && Array.isArray(json.data) ? json.data : [];
        if (countEl) countEl.innerText = items.length;

        if (items.length === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4 small">✅ ไม่พบรายการค้างจัดเก็บค่าสมทบ</div>`;
            return;
        }

        container.innerHTML = items.map(item => `
            <div class="soft-card p-3 mb-2 border-start border-warning border-4">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 14px;">${wfEsc(item.member_name)}</div>
                        <small class="text-muted d-block" style="font-size: 12px;">📞 ${wfEsc(item.phone)} | ${wfEsc(item.zone_name)}</small>
                        <small class="text-secondary d-block" style="font-size: 11px;">เคส: ${wfEsc(item.deceased_name)}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 13px;">฿ ${Number(item.amount).toFixed(2)}</span>
                        <div class="mt-1">
                            <span class="badge ${item.membership_type === 'contribution_only' ? 'bg-info-subtle text-info' : 'bg-secondary-subtle text-dark'}" style="font-size: 10px;">
                                ${item.membership_type === 'contribution_only' ? 'สมาชิกทั่วไป' : 'กระเป๋าขยะไม่พอ'}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="text-muted mb-2" style="font-size: 11px;">${wfEsc(item.note)}</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-success btn-sm rounded-pill flex-fill fw-bold"
                        onclick="collectWelfareContribution(${item.id}, 'cash', ${Number(item.amount)}, '${wfEsc(item.member_name)}')">
                        💵 รับเงินสด
                    </button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill flex-fill fw-bold"
                        onclick="collectWelfareContribution(${item.id}, 'transfer', ${Number(item.amount)}, '${wfEsc(item.member_name)}')">
                        🏦 โอนเงิน
                    </button>
                </div>
            </div>
        `).join('');
    } catch (e) {
        container.innerHTML = `<div class="text-center text-danger py-3 small">โหลดข้อมูลไม่สำเร็จ</div>`;
    }
}

async function collectWelfareContribution(contribId, method, amount, memberName) {
    const label = method === 'transfer' ? 'โอนเงินเข้าบัญชี' : 'เงินสด';
    const { isConfirmed, value: note } = await Swal.fire({
        title: `ยืนยันรับชำระ (${label})`,
        html: `<div class="small text-muted mb-2">${wfEsc(memberName)}</div><div class="fs-4 fw-bold text-success mb-2">฿ ${amount.toFixed(2)}</div>`,
        input: 'text',
        inputPlaceholder: 'หมายเหตุ (ถ้ามี)...',
        showCancelButton: true,
        confirmButtonText: '✅ บันทึกรับเงิน',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#198754'
    });
    if (!isConfirmed) return;

    try {
        Swal.fire({ title: 'กำลังบันทึก...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const res = await fetch(`${API_BASE_URL}/staff/welfare/collections/${contribId}/collect`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({
                org_id: getWelfareOrgId(),
                payment_method: method,
                note: note || '',
                staff_token: getWelfareStaffToken()
            })
        });
        const json = await res.json();
        Swal.close();
        if (json.code === 200) {
            const autoPrint = document.getElementById('wfAutoPrintSwitch')?.checked;
            if (autoPrint && json.data?.receipt) {
                await printWelfareThermalReceipt(json.data.receipt);
            }
            await Swal.fire({ icon: 'success', title: 'รับชำระสำเร็จ', text: `เลขที่ใบเสร็จ: ${json.data?.receipt_no || ''}`, timer: 1600, showConfirmButton: false });
            loadWelfareDashboard();
        } else {
            Swal.fire('เกิดข้อผิดพลาด', json.message || 'ไม่สามารถบันทึกได้', 'error');
        }
    } catch (e) {
        Swal.close();
        Swal.fire('เชื่อมต่อไม่สำเร็จ', 'กรุณาตรวจสอบอินเทอร์เน็ต', 'error');
    }
}

async function loadWelfareMembers() {
    const container = document.getElementById('wfMembersList');
    if (!container) return;
    const orgId = getWelfareOrgId();
    const search = document.getElementById('wfMemberSearch')?.value || '';

    try {
        const res = await fetch(`${API_BASE_URL}/staff/welfare/members`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({ org_id: orgId, search, staff_token: getWelfareStaffToken() })
        });
        const json = await res.json();
        const items = json.code === 200 && Array.isArray(json.data) ? json.data : [];
        wfMembersCache = items;

        if (items.length === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4 small">ไม่พบรายชื่อสมาชิกกองทุน</div>`;
            return;
        }

        container.innerHTML = items.map(m => `
            <div class="soft-card p-3 mb-2">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 14px;">${wfEsc(m.name)}</div>
                        <small class="text-muted d-block" style="font-size: 12px;">📞 ${wfEsc(m.phone)} | ${wfEsc(m.zone_name)}</small>
                    </div>
                    <span class="badge ${m.membership_type === 'contribution_only' ? 'bg-info-subtle text-info' : 'bg-success-subtle text-success'} rounded-pill" style="font-size: 11px;">
                        ${m.membership_type === 'contribution_only' ? 'สมทบทั่วไป' : 'ธนาคารขยะ'}
                    </span>
                </div>
                <div class="d-flex justify-content-between mt-2 pt-2 border-top small" style="font-size: 12px;">
                    <div>ฝากล่วงหน้า: <strong class="text-success">฿${Number(m.prepaid_balance).toFixed(2)}</strong></div>
                    <div>กระเป๋าขยะ: <strong class="text-primary">฿${Number(m.wallet_balance).toFixed(2)}</strong></div>
                    <div>ค้าง: <strong class="${m.pending_total > 0 ? 'text-danger' : 'text-muted'}">฿${Number(m.pending_total).toFixed(2)}</strong></div>
                </div>
                <div class="d-grid mt-2">
                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill fw-bold" onclick="openWelfareDepositModal(${m.user_id})">
                        🪙 รับฝากเงินล่วงหน้า / โอนจากกระเป๋าขยะ
                    </button>
                </div>
            </div>
        `).join('');
    } catch (e) {
        container.innerHTML = `<div class="text-center text-danger py-3 small">โหลดรายชื่อสมาชิกไม่สำเร็จ</div>`;
    }
}

async function openWelfareDepositModal(userId) {
    const member = wfMembersCache.find(x => Number(x.user_id) === Number(userId));
    if (!member) return;

    const { value: formValues } = await Swal.fire({
        title: `ฝากเงินเข้ากองทุน: ${wfEsc(member.name)}`,
        html: `
            <div class="text-start small">
                <div class="p-2 bg-light rounded mb-2">
                    <div>ฝากล่วงหน้าปัจจุบัน: <strong>฿${Number(member.prepaid_balance).toFixed(2)}</strong></div>
                    <div>ยอดค้างชำระรายเคส: <strong class="text-danger">฿${Number(member.pending_total).toFixed(2)}</strong></div>
                    <div>โอนได้จากกระเป๋าขยะ: <strong class="text-primary">฿${Number(member.usable_for_transfer).toFixed(2)}</strong></div>
                </div>
                <label class="fw-bold mb-1">ช่องทางเงินที่รับฝาก</label>
                <select id="swalWfSource" class="form-select mb-2">
                    <option value="cash">💵 เงินสด (รับจากสมาชิก)</option>
                    <option value="bank_transfer">🏦 โอนเข้าบัญชีกองทุน</option>
                    ${member.usable_for_transfer > 0 ? '<option value="wallet_transfer">♻️ โอนจากกระเป๋าธนาคารขยะ</option>' : ''}
                </select>
                <label class="fw-bold mb-1">จำนวนเงิน (บาท)</label>
                <input id="swalWfAmount" type="number" step="0.01" class="form-control mb-2" value="${member.pending_total > 0 ? member.pending_total : 200}">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="swalWfAutoSettle" checked>
                    <label class="form-check-label" for="swalWfAutoSettle">ตัดชำระยอดค้างจ่ายรายเคสอัตโนมัติ</label>
                </div>
            </div>
        `,
        focusConfirm: false,
        showCancelButton: true,
        confirmButtonText: '💾 บันทึกรับฝากเงิน',
        cancelButtonText: 'ยกเลิก',
        preConfirm: () => {
            const amount = parseFloat(document.getElementById('swalWfAmount').value || '0');
            if (!amount || amount <= 0) {
                Swal.showValidationMessage('กรุณาระบุจำนวนเงินที่มากกว่า 0');
                return false;
            }
            return {
                source_type: document.getElementById('swalWfSource').value,
                amount,
                auto_settle_pending: document.getElementById('swalWfAutoSettle').checked
            };
        }
    });
    if (!formValues) return;

    try {
        Swal.fire({ title: 'กำลังบันทึก...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const res = await fetch(`${API_BASE_URL}/staff/welfare/members/${userId}/deposit`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({
                org_id: getWelfareOrgId(),
                staff_token: getWelfareStaffToken(),
                ...formValues
            })
        });
        const json = await res.json();
        Swal.close();
        if (json.code === 200) {
            const autoPrint = document.getElementById('wfAutoPrintSwitch')?.checked;
            if (autoPrint && json.data?.receipt) {
                await printWelfareThermalReceipt(json.data.receipt);
            }
            await Swal.fire('สำเร็จ', `${json.message} (${json.data?.receipt_no || ''})`, 'success');
            loadWelfareMembers();
            loadWelfareDashboard();
        } else {
            Swal.fire('เกิดข้อผิดพลาด', json.message || 'ไม่สามารถบันทึกได้', 'error');
        }
    } catch (e) {
        Swal.close();
        Swal.fire('เชื่อมต่อไม่สำเร็จ', 'กรุณาตรวจสอบอินเทอร์เน็ต', 'error');
    }
}

async function loadWelfareClaims() {
    const container = document.getElementById('wfClaimsList');
    if (!container) return;
    try {
        const res = await fetch(`${API_BASE_URL}/staff/welfare/payouts`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({ org_id: getWelfareOrgId(), staff_token: getWelfareStaffToken() })
        });
        const json = await res.json();
        const items = json.code === 200 && Array.isArray(json.data) ? json.data : [];
        if (items.length === 0) {
            container.innerHTML = `<div class="text-center text-muted py-4 small">ยังไม่มีรายการแจ้งขอเบิกสวัสดิการ</div>`;
            return;
        }
        container.innerHTML = items.map(p => {
            const badge = p.status === 'paid'
                ? '<span class="badge bg-success">จ่ายเงินแล้ว</span>'
                : (p.status === 'rejected'
                    ? '<span class="badge bg-danger">ไม่อนุมัติ</span>'
                    : (p.status === 'returned'
                        ? '<span class="badge bg-warning text-dark">ตีกลับแก้ไข</span>'
                        : `<span class="badge bg-warning text-dark">รออนุมัติ (${wfEsc(p.current_step || '-')})</span>`));
            return `
                <div class="soft-card p-3 mb-2">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">${wfEsc(p.deceased_name)}</div>
                            <small class="text-muted d-block" style="font-size: 12px;">สมาชิก: ${wfEsc(p.member_name)}</small>
                            <small class="text-muted d-block" style="font-size: 11px;">ผู้รับเงิน: ${wfEsc(p.beneficiary_name)} | ${wfEsc(p.created_at)}</small>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-danger">฿ ${Number(p.amount).toFixed(2)}</div>
                            ${badge}
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    } catch (e) {
        container.innerHTML = `<div class="text-center text-danger py-3 small">โหลดรายการคำร้องไม่สำเร็จ</div>`;
    }
}

async function openWelfareClaimModal() {
    if (wfMembersCache.length === 0) {
        await loadWelfareMembers();
    }
    const optionsHtml = wfMembersCache.map(m =>
        `<option value="${m.user_id}">${wfEsc(m.name)} (${wfEsc(m.phone)})</option>`
    ).join('');

    const { value: formData } = await Swal.fire({
        title: 'แจ้งเสียชีวิต / ขอเบิกสวัสดิการ',
        html: `
            <div class="text-start small">
                <label class="fw-bold mb-1">สมาชิกเจ้าของสิทธิ์</label>
                <select id="claimUserId" class="form-select mb-2">${optionsHtml}</select>
                <label class="fw-bold mb-1">ชื่อผู้เสียชีวิต</label>
                <input id="claimDeceased" type="text" class="form-control mb-2" placeholder="ระบุชื่อ-นามสกุลผู้เสียชีวิต">
                <label class="fw-bold mb-1">ชื่อทายาทผู้รับเงิน</label>
                <input id="claimBeneficiary" type="text" class="form-control mb-2" placeholder="ระบุชื่อทายาทผู้รับเงิน">
                <label class="fw-bold mb-1">ช่องทางรับเงิน</label>
                <select id="claimChannel" class="form-select mb-2">
                    <option value="cash">เงินสด</option>
                    <option value="bank_transfer">โอนเข้าบัญชีธนาคาร</option>
                </select>
                <label class="fw-bold mb-1">หมายเหตุ</label>
                <input id="claimNote" type="text" class="form-control" placeholder="ข้อมูลเพิ่มเติม...">
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: '📤 ส่งคำร้องเข้าสายอนุมัติ',
        cancelButtonText: 'ยกเลิก',
        preConfirm: () => {
            const deceased_name = document.getElementById('claimDeceased').value.trim();
            const beneficiary_name = document.getElementById('claimBeneficiary').value.trim();
            if (!deceased_name || !beneficiary_name) {
                Swal.showValidationMessage('กรุณากรอกชื่อผู้เสียชีวิตและชื่อทายาทผู้รับเงิน');
                return false;
            }
            return {
                user_id: document.getElementById('claimUserId').value,
                deceased_name,
                beneficiary_name,
                payout_channel: document.getElementById('claimChannel').value,
                note: document.getElementById('claimNote').value.trim()
            };
        }
    });
    if (!formData) return;

    try {
        Swal.fire({ title: 'กำลังส่งคำร้อง...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const res = await fetch(`${API_BASE_URL}/staff/welfare/payouts/request`, {
            method: 'POST',
            headers: getWelfareAuthHeaders(),
            body: JSON.stringify({ org_id: getWelfareOrgId(), staff_token: getWelfareStaffToken(), ...formData })
        });
        const json = await res.json();
        Swal.close();
        if (json.code === 200) {
            await Swal.fire('ส่งคำร้องสำเร็จ', json.message, 'success');
            loadWelfareClaims();
        } else {
            Swal.fire('ไม่สามารถยื่นเรื่องได้', json.message || '', 'error');
        }
    } catch (e) {
        Swal.close();
        Swal.fire('เชื่อมต่อไม่สำเร็จ', 'กรุณาตรวจสอบอินเทอร์เน็ต', 'error');
    }
}

async function printWelfareThermalReceipt(receipt) {
    if (typeof printReceipt !== 'function') return;
    if (!isBluethoothConnected && !printCharacteristic) return;

    $('#card-reciept').css({ height: 'auto', width: '384px', paddingBottom: '16px' });
    $('#card-reciept').html(`
        <style>
            #card-reciept { font-family: "Kanit", sans-serif; color: #000; }
            .wf-rcp-title { font-size: 1.9rem; font-weight: bold; }
            .wf-rcp-sub { font-size: 1.5rem; font-weight: bold; }
            .wf-rcp-row { font-size: 1.45rem; }
            .wf-rcp-amt { font-size: 2.1rem; font-weight: bold; }
        </style>
        <div class="p-2">
            <div class="text-center mb-2">
                <div class="wf-rcp-title">${wfEsc(receipt.org_name || 'กองทุนฌาปนกิจชุมชน')}</div>
                <div class="wf-rcp-sub">${wfEsc(receipt.receipt_type || 'ใบเสร็จรับเงิน')}</div>
                <div class="wf-rcp-row">เลขที่: ${wfEsc(receipt.receipt_no || '-')}</div>
                <div class="wf-rcp-row">วันที่: ${wfEsc(receipt.paid_at || '-')}</div>
            </div>
            <div class="border-top border-dark my-2"></div>
            <div class="wf-rcp-row mb-1">สมาชิก: <strong>${wfEsc(receipt.member_name)}</strong></div>
            <div class="wf-rcp-row mb-1">โทร: ${wfEsc(receipt.phone || '-')}</div>
            <div class="wf-rcp-row mb-1">ที่อยู่: ${wfEsc(receipt.address || '-')}</div>
            ${receipt.deceased_name ? `<div class="wf-rcp-row mb-1">เคส: ${wfEsc(receipt.deceased_name)}</div>` : ''}
            <div class="wf-rcp-row mb-1">ชำระโดย: ${wfEsc(receipt.payment_method || '-')}</div>
            <div class="border-top border-dark my-2"></div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="wf-rcp-sub">รวมรับเงิน</span>
                <span class="wf-rcp-amt">${Number(receipt.amount || 0).toFixed(2)} บ.</span>
            </div>
            ${receipt.prepaid_balance !== undefined ? `<div class="wf-rcp-row mt-1">ยอดฝากล่วงหน้าคงเหลือ: ${Number(receipt.prepaid_balance).toFixed(2)} บ.</div>` : ''}
            <div class="border-top border-dark my-2"></div>
            <div class="text-center wf-rcp-row">ผู้รับเงิน: ${wfEsc(receipt.collector_name || 'เจ้าหน้าที่')}</div>
            <div class="text-center wf-rcp-row mt-1">ขอบคุณที่ร่วมสร้างสวัสดิการชุมชน</div>
        </div>
    `);
    await printReceipt();
    $('#card-reciept').html('');
}

// ==========================================
// ✂️ ระบบตัด / ต่อมิเตอร์ (Web Mobile /acc)
// ==========================================
let mobCutRequireWorkflow = false;
let mobCutStaffOptions = [];

function buildMobStaffPickerHtml(preselectedIds) {
    const currentUserId = Number(sessionStorage.getItem('staff_user_id') || 0);
    const selectedSet = new Set((preselectedIds && preselectedIds.length ? preselectedIds : [currentUserId]).map(Number));
    if (!mobCutStaffOptions.length) return '';
    return `
        <div class="mt-2">
            <label class="form-label small fw-bold d-block mb-1">👥 ทีมเจ้าหน้าที่ผู้รับผิดชอบ (เลือกได้มากกว่า 1 คน)</label>
            <div class="border rounded-3 p-2 bg-light" style="max-height:135px;overflow-y:auto;">
                ${mobCutStaffOptions.map(st => `
                    <div class="form-check">
                        <input class="form-check-input swal-cut-staff-chk" type="checkbox" value="${st.id}" id="mobCutSt_${st.id}" ${selectedSet.has(Number(st.id)) ? 'checked' : ''}>
                        <label class="form-check-label small" for="mobCutSt_${st.id}">${wfEsc(st.name)}</label>
                    </div>
                `).join('')}
            </div>
        </div>
    `;
}

function getSelectedMobStaffIds() {
    const ids = [];
    document.querySelectorAll('.swal-cut-staff-chk:checked').forEach(el => {
        const v = Number(el.value);
        if (v > 0) ids.push(v);
    });
    return ids;
}

function switchMobCutTab(tab) {
    if (tab === 'tickets') {
        $('#btnMobTabImmediate').removeClass('active');
        $('#btnMobTabTickets').addClass('active');
        $('#mobCutImmediatePane').addClass('d-none');
        $('#mobCutTicketsPane').removeClass('d-none');
    } else {
        $('#btnMobTabTickets').removeClass('active');
        $('#btnMobTabImmediate').addClass('active');
        $('#mobCutTicketsPane').addClass('d-none');
        $('#mobCutImmediatePane').removeClass('d-none');
    }
}

async function loadTabwaterCutmeters() {
    const token = sessionStorage.getItem('staff_token');
    const orgId = sessionStorage.getItem('staff_org_id');
    const search = ($('#mobCutSearchInput').val() || '').trim();

    try {
        const res = await fetch(`${API_BASE_URL}/staff/tabwater/cutmeters`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Staff-Token': token || ''
            },
            body: JSON.stringify({ org_id: orgId, staff_token: token, search: search })
        });
        const json = await res.json();
        if (json.code !== 200 || !json.data) return;

        mobCutRequireWorkflow = !!json.data.require_workflow;
        mobCutStaffOptions = json.data.staff_options || [];
        $('#mobCutmeterPolicyBanner').html(
            mobCutRequireWorkflow
                ? `📋 <strong>โหมดองค์กร:</strong> ต้องขออนุมัติตาม Workflow (${wfEsc(json.data.workflow_name || 'อัตโนมัติ')}) ก่อนตัด/ต่อ`
                : `⚡ <strong>โหมดองค์กร:</strong> เจ้าหน้าที่ตัดมิเตอร์หน้างานได้ทันที (บันทึกลง tw_cutmeter)`
        );

        const meters = json.data.active_meters || [];
        $('#mobActiveMetersList').html(meters.length ? meters.map(m => `
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3 d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <div class="fw-bold text-dark">${wfEsc(m.owner_name)}</div>
                        <div class="small text-primary">มิเตอร์: <code>${wfEsc(m.meternumber)}</code> | เลขล่าสุด: ${m.last_reading}</div>
                        <div class="text-muted" style="font-size:11px;">${wfEsc(m.address)} (${wfEsc(m.zone)}) ${m.owe_count > 0 ? `• <span class="text-danger fw-bold">ค้าง ${m.owe_count} รอบ</span>` : ''}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-bold flex-shrink-0"
                        onclick="promptMobileImmediateCut(${m.meter_id}, '${wfEsc(m.meternumber)}', ${m.last_reading})">
                        ✂️ ตัดเลย
                    </button>
                </div>
            </div>
        `).join('') : '<div class="text-center text-muted small py-4">ไม่พบมิเตอร์ที่ active</div>');

        const tickets = json.data.tickets || [];
        $('#mobCutTicketsList').html(tickets.length ? tickets.map(t => `
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="fw-bold text-primary">${wfEsc(t.doc_no)}</span>
                            <span class="badge bg-dark ms-1" style="font-size:10px;">${wfEsc(t.status_label)}</span>
                        </div>
                        <a href="${wfEsc(t.approval_url)}" target="_blank" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size:11px;">📄 เอกสาร/อนุมัติ</a>
                    </div>
                    <div class="fw-bold small">${wfEsc(t.owner_name)} (<code>${wfEsc(t.meternumber)}</code>)</div>
                    <div class="text-muted mb-1" style="font-size:11px;">เหตุผล: ${wfEsc(t.reason)}</div>
                    ${(t.cut_team_names && t.cut_team_names.length) ? `<div class="mb-2"><span class="badge bg-light text-dark border" style="font-size:10px;">👥 ทีมตัด: ${wfEsc(t.cut_team_names.join(', '))}</span></div>` : ''}
                    ${(t.reconnect_team_names && t.reconnect_team_names.length) ? `<div class="mb-2"><span class="badge bg-success bg-opacity-10 text-success border" style="font-size:10px;">🔧 ทีมต่อ: ${wfEsc(t.reconnect_team_names.join(', '))}</span></div>` : ''}
                    <div class="d-flex gap-2">
                        ${(t.status === 'approved' || t.status === 'pending') ? `
                            <button type="button" class="btn btn-sm btn-danger rounded-pill flex-grow-1" onclick='executeMobileCutTicket(${t.id}, ${t.cut_meter_reading}, ${JSON.stringify(t.cut_staff_ids || [])})'>✂️ บันทึกตัดจริงหน้างาน</button>
                        ` : ''}
                        ${(t.status === 'cutmeter' || t.status === 'install') ? `
                            <button type="button" class="btn btn-sm btn-success rounded-pill flex-grow-1" onclick="reconnectMobileCutTicket(${t.id}, ${t.cut_meter_reading})">🔄 ต่อมิเตอร์กลับคืน</button>
                        ` : ''}
                    </div>
                </div>
            </div>
        `).join('') : '<div class="text-center text-muted small py-4">ยังไม่มีรายการตัด/ต่อมิเตอร์</div>');
    } catch (e) {
        console.error('loadTabwaterCutmeters error', e);
    }
}

async function promptMobileImmediateCut(meterId, meterNumber, lastReading) {
    const res = await Swal.fire({
        title: `ตัดมิเตอร์ ${meterNumber}`,
        html: `
            <div class="text-start">
                <label class="form-label small fw-bold">เหตุผลการตัดมิเตอร์</label>
                <input id="swalCutReason" class="form-control mb-2" value="สั่งตัดมิเตอร์หน้างาน">
                <label class="form-label small fw-bold">เลขหน้าปัดมิเตอร์ขณะตัด</label>
                <input id="swalCutReading" type="number" step="0.01" class="form-control" value="${lastReading}">
                ${buildMobStaffPickerHtml()}
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: mobCutRequireWorkflow ? 'ส่งขออนุมัติ (Workflow)' : 'ยืนยันตัดมิเตอร์ทันที',
        confirmButtonColor: '#dc2626',
        cancelButtonText: 'ยกเลิก',
        preConfirm: () => ({
            reason: document.getElementById('swalCutReason').value.trim() || 'สั่งตัดมิเตอร์ทันที',
            reading: document.getElementById('swalCutReading').value,
            staff_ids: getSelectedMobStaffIds()
        })
    });
    if (!res.isConfirmed) return;

    const token = sessionStorage.getItem('staff_token');
    const resp = await fetch(`${API_BASE_URL}/staff/tabwater/cutmeters/create`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Staff-Token': token || '' },
        body: JSON.stringify({
            meter_id: meterId,
            request_type: 'immediate',
            reason: res.value.reason,
            cut_meter_reading: res.value.reading,
            staff_ids: res.value.staff_ids,
            execute_now: !mobCutRequireWorkflow
        })
    });
    const json = await resp.json();
    await Swal.fire(json.code === 200 ? 'สำเร็จ' : 'แจ้งเตือน', json.message, json.code === 200 ? 'success' : 'error');
    if (json.code === 200) loadTabwaterCutmeters();
}

async function executeMobileCutTicket(id, defaultReading, existingStaffIds) {
    const res = await Swal.fire({
        title: 'บันทึกตัดมิเตอร์จริงหน้างาน',
        html: `
            <div class="text-start">
                <label class="form-label small fw-bold">เลขมิเตอร์ขณะตัดจริง</label>
                <input id="swalExecCutReading" type="number" step="0.01" class="form-control" value="${defaultReading}">
                ${buildMobStaffPickerHtml(existingStaffIds)}
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'บันทึกตัดมิเตอร์',
        confirmButtonColor: '#dc2626',
        preConfirm: () => ({
            reading: document.getElementById('swalExecCutReading').value,
            staff_ids: getSelectedMobStaffIds()
        })
    });
    if (!res.isConfirmed) return;

    const token = sessionStorage.getItem('staff_token');
    const resp = await fetch(`${API_BASE_URL}/staff/tabwater/cutmeters/${id}/execute-cut`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Staff-Token': token || '' },
        body: JSON.stringify({
            cut_meter_reading: res.value.reading,
            staff_ids: res.value.staff_ids
        })
    });
    const json = await resp.json();
    await Swal.fire(json.code === 200 ? 'สำเร็จ' : 'ผิดพลาด', json.message, json.code === 200 ? 'success' : 'error');
    loadTabwaterCutmeters();
}

async function reconnectMobileCutTicket(id, defaultReading) {
    const res = await Swal.fire({
        title: 'ต่อมิเตอร์เดิมกลับมาใช้งาน',
        html: `
            <div class="text-start">
                <label class="form-label small fw-bold">เลขตั้งต้นตอนต่อกลับ (หรือ 0 ถ้าเปลี่ยนเรือนใหม่)</label>
                <input id="swalRcReading" type="number" step="0.01" class="form-control mb-2" value="${defaultReading}">
                <label class="form-label small fw-bold">รหัสโรงงานใหม่ (ถ้าเปลี่ยนมิเตอร์)</label>
                <input id="swalRcFactory" class="form-control" placeholder="เว้นว่างถ้าใช้เรือนเดิม">
                ${buildMobStaffPickerHtml()}
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'ยืนยันต่อมิเตอร์',
        confirmButtonColor: '#16a34a',
        preConfirm: () => ({
            reading: document.getElementById('swalRcReading').value,
            factory: document.getElementById('swalRcFactory').value.trim(),
            staff_ids: getSelectedMobStaffIds()
        })
    });
    if (!res.isConfirmed) return;

    const token = sessionStorage.getItem('staff_token');
    const resp = await fetch(`${API_BASE_URL}/staff/tabwater/cutmeters/${id}/reconnect`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Staff-Token': token || '' },
        body: JSON.stringify({
            installed_meter_reading: res.value.reading,
            new_factory_no: res.value.factory,
            staff_ids: res.value.staff_ids
        })
    });
    const json = await resp.json();
    await Swal.fire(json.code === 200 ? 'สำเร็จ' : 'ผิดพลาด', json.message, json.code === 200 ? 'success' : 'error');
    loadTabwaterCutmeters();
}
