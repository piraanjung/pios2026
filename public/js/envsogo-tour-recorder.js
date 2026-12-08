(function () {
    'use strict';
    if (window.__envsogoRecorderInitialized) return;
    window.__envsogoRecorderInitialized = true;

    function normalizePath(path) {
        let clean = '/' + String(path || window.location.pathname).replace(/^\/+|\/+$/g, '');
        if (clean !== '/') {
            clean = clean.replace(/\/\d+(?=\/|$)/g, '/*');
        }
        return clean;
    }

    const pagePattern = normalizePath(window.location.pathname);
    const STORAGE_KEY = 'eg_rec_state::' + pagePattern;

    let state = loadState();
    let pickCallback = null;

    function loadState() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (parsed && Array.isArray(parsed.steps)) return parsed;
            }
        } catch (_) {}
        return {
            recording: false,
            mode: 'record_and_run', // 'record_and_run' | 'pick_only'
            id: null,
            tour_key: '',
            route_pattern: pagePattern,
            menu_group: detectGroupFromPath(pagePattern),
            title: document.title.split('|')[0].trim() || 'แนะนำการใช้งานหน้านี้',
            steps: []
        };
    }

    function detectGroupFromPath(p) {
        if (/keptkaya|kiosk|recycle|annual|waste|purchase|sell|batches/.test(p)) return 'keptkaya';
        if (/welfare/.test(p)) return 'welfare';
        if (/acc/.test(p)) return 'mobile_acc';
        return 'tabwater';
    }

    function saveState() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch (_) {}
        updateDockUi();
    }

    function injectRecorderStyles() {
        if (document.getElementById('egRecorderStyles')) return;
        const st = document.createElement('style');
        st.id = 'egRecorderStyles';
        st.textContent = `
            #egRecorderDock {
                position: fixed; left: 16px; bottom: 16px; z-index: 100010;
                background: #0f172a; color: #f8fafc; border-radius: 14px;
                padding: 10px 14px; box-shadow: 0 12px 32px rgba(15,23,42,.45);
                font-family: 'Sarabun', sans-serif; max-width: calc(100vw - 32px);
                border: 2px solid #ef4444;
            }
            #egHoverBox {
                position: fixed; z-index: 100005; pointer-events: none;
                border: 2px dashed #f43f5e; background: rgba(244, 63, 94, 0.12);
                border-radius: 6px; display: none;
            }
            #egRecorderModalBackdrop {
                position: fixed; inset: 0; background: rgba(15,23,42,.55);
                z-index: 100020; display: none; align-items: center; justify-content: center; padding: 16px;
            }
            #egRecorderModal {
                background: #fff; color: #0f172a; border-radius: 16px;
                width: 780px; max-width: 100%; max-height: 90vh;
                display: flex; flex-direction: column; overflow: hidden;
                box-shadow: 0 24px 50px rgba(15,23,42,.45); font-family: 'Sarabun', sans-serif;
            }
            #egRecorderModalBody { overflow-y: auto; padding: 16px; flex: 1; }
        `;
        document.head.appendChild(st);
    }

    function isOwnUi(el) {
        return !!(el && el.closest && (
            el.closest('#egRecorderDock') ||
            el.closest('#egRecorderModalBackdrop') ||
            el.closest('#envsogoHelpFloating') ||
            el.closest('.eg-tour-card') ||
            el.closest('.eg-tour-spotlight')
        ));
    }

    function resolveInteractiveElement(raw) {
        if (!raw || raw.nodeType !== 1 || isOwnUi(raw)) return null;
        // ข้าม backdrop หรือกล่องคลุม modal เปล่าๆ
        if (raw.classList.contains('modal-backdrop') || raw.classList.contains('modal')) return null;

        // 1. เช็ก element โต้ตอบหลักก่อน (ปุ่ม, ช่องกรอก, ลิงก์, checkbox, select)
        const directControl = raw.closest('button, a, input, select, textarea, .stat-box, .nav-link, [data-bs-toggle], [role="button"], .card-header-custom');
        if (directControl && !isOwnUi(directControl)) return directControl;

        // 2. เช็กแถวในตารางที่คลิกเพื่อเปิด Modal ได้ (เช่น #invoiceTable tbody tr ใน /payment)
        const row = raw.closest('table tbody tr');
        if (row && !isOwnUi(row)) return row;

        // 3. เช็กส่วนสำคัญภายใน modal (เช่น #qrcode)
        const specialBlock = raw.closest('#qrcode, #payment_res, .card');
        if (specialBlock && !isOwnUi(specialBlock)) return specialBlock;

        return raw;
    }

    function isUnique(sel) {
        try {
            return document.querySelectorAll(sel).length === 1;
        } catch (_) {
            return false;
        }
    }

    function cssEscape(str) {
        return window.CSS && CSS.escape ? CSS.escape(str) : String(str).replace(/([ #;?%&,.+*~\':"!^$[\]()=>|\/@])/g, '\\$1');
    }

    function buildSmartSelector(el) {
        if (!el || el.nodeType !== 1) return '';

        const openModal = el.closest && el.closest('.modal.show');
        const modalPrefix = (openModal && openModal.id) ? ('#' + cssEscape(openModal.id) + ' ') : '';

        // 0. แถวตารางใน tbody (เช่น #invoiceTable tbody tr) — ใช้ selector กลางไม่ผูกแถวใดแถวหนึ่งตายตัว
        if (el.tagName === 'TR' && el.closest('tbody')) {
            const tbl = el.closest('table');
            if (tbl && tbl.id && !/^\d+$/.test(tbl.id)) {
                return `#${cssEscape(tbl.id)} tbody tr`;
            }
            if (modalPrefix) return `${modalPrefix}table tbody tr`;
            return 'table tbody tr';
        }

        // 1. Checkbox / dynamic class ใน modal ที่มี ID ผูกกับ record (เช่น modalcheckbox, cash_from_user)
        if (el.classList && el.classList.contains('modalcheckbox') && modalPrefix) {
            return `${modalPrefix}.modalcheckbox`;
        }
        if (el.classList && el.classList.contains('cash_from_user')) {
            return 'input[name="cash_from_user"], .cash_from_user';
        }
        if (el.classList && el.classList.contains('reciept_money_btn')) {
            return `${modalPrefix}.reciept_money_btn, .submitbtn`;
        }

        // 2. ID ที่มีความหมาย (ไม่ใช่ตัวเลขท้าย row เช่น meter_123 / inv_45)
        if (el.id && !/^\d+$/.test(el.id) && !/[-_]\d+$/.test(el.id) && !/select2/i.test(el.id)) {
            const byId = '#' + cssEscape(el.id);
            if (isUnique(byId)) return byId;
        }

        // 3. [name="..."] สำหรับ input/select/textarea/button (เว้น name แบบ array มีตัวเลข id เฉพาะ)
        const nameAttr = el.getAttribute('name');
        if (nameAttr && !/\[\d+\]/.test(nameAttr)) {
            const byName = `${el.tagName.toLowerCase()}[name="${nameAttr.replace(/"/g, '\\"')}"]`;
            if (isUnique(modalPrefix + byName)) return modalPrefix + byName;
            if (isUnique(byName)) return byName;
            const form = el.closest('form');
            if (form && form.id) {
                const scoped = `#${cssEscape(form.id)} ${byName}`;
                if (isUnique(scoped)) return scoped;
            }
            return modalPrefix + byName;
        }

        // 4. [data-bs-target="..."] สำหรับปุ่มเปิด Modal/Collapse (ข้ามถ้าลงท้ายตัวเลข row)
        const bsTarget = el.getAttribute('data-bs-target');
        if (bsTarget && !/\d+$/.test(bsTarget)) {
            const sel = `${el.tagName.toLowerCase()}[data-bs-target="${bsTarget.replace(/"/g, '\\"')}"]`;
            if (isUnique(sel)) return sel;
        }

        // 5. ลิงก์ <a href="...">
        if (el.tagName === 'A') {
            const rawHref = el.getAttribute('href') || '';
            if (rawHref.startsWith('#') && rawHref.length > 1) {
                const byHash = `${modalPrefix}a[href="${rawHref.replace(/"/g, '\\"')}"]`;
                if (isUnique(byHash)) return byHash;
            } else if (rawHref && !rawHref.startsWith('javascript')) {
                const pathOnly = rawHref.split('?')[0].replace(/^https?:\/\/[^/]+/, '');
                const parts = pathOnly.split('/').filter(Boolean);
                const tail = parts.slice(-2).join('/');
                if (tail) {
                    const byHref = `a[href*="${tail.replace(/"/g, '\\"')}"]`;
                    if (isUnique(byHref)) return byHref;
                }
            }
        }

        // 6. Fallback: สร้าง path จาก container ที่มี ID (เช่น #modal-success, #payment_res)
        const segments = [];
        let cur = el;
        while (cur && cur.nodeType === 1 && cur !== document.body && segments.length < 5) {
            if (cur.id && !/^\d+$/.test(cur.id) && !/[-_]\d+$/.test(cur.id)) {
                segments.unshift('#' + cssEscape(cur.id));
                const joined = segments.join(' > ');
                if (isUnique(joined)) return joined;
                break;
            }
            const tag = cur.tagName.toLowerCase();
            const siblings = cur.parentElement
                ? Array.from(cur.parentElement.children).filter(c => c.tagName === cur.tagName)
                : [];
            let part = tag;
            if (cur.classList.contains('material-card')) part = '.material-card';
            else if (cur.classList.contains('stat-box')) part = '.stat-box';
            else if (cur.classList.contains('modal-body')) part = '.modal-body';
            if (siblings.length > 1) {
                part += `:nth-of-type(${siblings.indexOf(cur) + 1})`;
            }
            segments.unshift(part);
            const candidate = segments.join(' > ');
            if (isUnique(candidate)) return candidate;
            cur = cur.parentElement;
        }
        return segments.join(' > ') || el.tagName.toLowerCase();
    }

    function cleanLabel(str) {
        return String(str || '').replace(/\s+/g, ' ').trim().slice(0, 60);
    }

    function findElementLabel(el) {
        if (el.tagName === 'TR') {
            return 'แถวรายการในตาราง (เพื่อเปิดหน้าต่าง)';
        }
        if (el.id === 'qrcode') return 'QR Code ชำระเงิน';
        if (el.id) {
            const lbl = document.querySelector(`label[for="${cssEscape(el.id)}"]`);
            if (lbl && lbl.innerText) return cleanLabel(lbl.innerText);
        }
        const statLabel = el.querySelector && el.querySelector('.stat-label');
        if (statLabel && statLabel.innerText) return cleanLabel(statLabel.innerText);

        const wrappedLabel = el.closest && el.closest('label');
        if (wrappedLabel && wrappedLabel.innerText) return cleanLabel(wrappedLabel.innerText);

        const group = el.closest && el.closest('.mb-2, .mb-3, .form-group, .ms-3, .card-body, .col-md-3, .col-md-4, .col-md-6, .col-12');
        if (group) {
            const formLbl = group.querySelector('label, .form-label, p.font-weight-bold, p.fw-bold, h6');
            if (formLbl && formLbl.innerText) return cleanLabel(formLbl.innerText);
        }

        return cleanLabel(
            el.getAttribute('aria-label') ||
            el.getAttribute('title') ||
            el.innerText ||
            el.getAttribute('placeholder') ||
            el.value ||
            'จุดนี้'
        );
    }

    function inferThaiStep(el) {
        const tag = el.tagName.toLowerCase();
        const type = (el.getAttribute('type') || '').toLowerCase();
        const label = findElementLabel(el);

        if (tag === 'tr') {
            return {
                title: 'เลือกรายการในตาราง',
                text: 'คลิกที่แถวรายชื่อเพื่อเปิดหน้าต่าง (Modal) ทำรายการ'
            };
        }
        if (type === 'checkbox' || type === 'radio' || (el.classList && el.classList.contains('form-check-input'))) {
            return {
                title: `เลือก / ติ๊ก "${label}"`,
                text: `ติ๊กเลือก "${label}" ที่ต้องการดำเนินการ`
            };
        }
        if (tag === 'select') {
            return {
                title: `เลือก "${label}"`,
                text: `คลิกเลือกตัวเลือกในช่อง "${label}"`
            };
        }
        if (tag === 'input' || tag === 'textarea') {
            if (type === 'submit') {
                return {
                    title: `กดปุ่ม "${label}"`,
                    text: `ตรวจสอบข้อมูลให้ครบถ้วนแล้วกด "${label}" เพื่อบันทึก`
                };
            }
            return {
                title: `กรอกข้อมูล "${label}"`,
                text: `พิมพ์ข้อมูลลงในช่อง "${label}"`
            };
        }
        return {
            title: `คลิก "${label}"`,
            text: `กดที่ "${label}" เพื่อดำเนินการขั้นตอนถัดไป`
        };
    }

    function recordElement(el) {
        const selector = buildSmartSelector(el);
        if (!selector) return;

        // ป้องกันการบันทึกซ้ำติดกันที่ selector เดียวกัน
        const last = state.steps[state.steps.length - 1];
        if (last && last.selector === selector) return;

        const copy = inferThaiStep(el);
        const stepNum = state.steps.length + 1;
        const openModal = el.closest && el.closest('.modal.show');

        const stepObj = {
            selector: selector,
            title: `${stepNum}. ${copy.title}`,
            text: copy.text
        };
        if (openModal && openModal.id) {
            stepObj.modal = '#' + cssEscape(openModal.id);
        }

        state.steps.push(stepObj);
        saveState();
    }

    function ensureUi() {
        injectRecorderStyles();

        if (!document.getElementById('egHoverBox')) {
            const hb = document.createElement('div');
            hb.id = 'egHoverBox';
            document.body.appendChild(hb);
        }

        if (!document.getElementById('egRecorderDock')) {
            const dock = document.createElement('div');
            dock.id = 'egRecorderDock';
            dock.innerHTML = `
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span id="egRecStatusBadge" class="badge bg-danger">🔴 พร้อมอัด</span>
                    <select id="egRecMode" class="form-select form-select-sm bg-dark text-white border-secondary" style="width:auto;font-size:12px;">
                        <option value="record_and_run">ใช้งานจริง + อัดไปด้วย (รองรับ Modal)</option>
                        <option value="pick_only">จิ้มเลือกจุดอย่างเดียว (ไม่ส่งฟอร์ม)</option>
                    </select>
                    <button type="button" id="egBtnToggleRec" class="btn btn-sm btn-danger py-0 px-2 mb-0" style="font-size:12px;">เริ่มอัด</button>
                    <button type="button" id="egBtnOpenEditor" class="btn btn-sm btn-info text-dark fw-bold py-0 px-2 mb-0" style="font-size:12px;">📝 แก้ไขขั้นตอน (<span id="egRecCount">0</span>)</button>
                    <button type="button" id="egBtnCloseDock" class="btn btn-sm btn-outline-light py-0 px-2 mb-0" style="font-size:12px;">✕ ปิด</button>
                </div>
            `;
            document.body.appendChild(dock);

            document.getElementById('egRecMode').onchange = (e) => {
                state.mode = e.target.value;
                saveState();
            };
            document.getElementById('egBtnToggleRec').onclick = () => {
                state.recording = !state.recording;
                saveState();
                if (!state.recording && document.getElementById('egHoverBox')) {
                    document.getElementById('egHoverBox').style.display = 'none';
                }
            };
            document.getElementById('egBtnOpenEditor').onclick = () => openEditorModal(false);
            document.getElementById('egBtnCloseDock').onclick = () => {
                state.recording = false;
                saveState();
                dock.style.display = 'none';
                const hb = document.getElementById('egHoverBox');
                if (hb) hb.style.display = 'none';
            };
        }

        if (!document.getElementById('egRecorderModalBackdrop')) {
            const bd = document.createElement('div');
            bd.id = 'egRecorderModalBackdrop';
            bd.innerHTML = `
                <div id="egRecorderModal">
                    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
                        <h6 class="mb-0 fw-bold">🎬 จัดการลำดับขั้นตอนการสอน (Super Admin)</h6>
                        <button type="button" id="egModalCloseX" class="btn-close" aria-label="ปิด"></button>
                    </div>
                    <div id="egRecorderModalBody">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <label class="form-label text-xs fw-bold mb-1">Route Pattern หน้านี้</label>
                                <input type="text" id="egEdRoute" class="form-control form-control-sm font-monospace">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label text-xs fw-bold mb-1">ชื่อเมนู / ชุดการสอน (แสดงใน /manual)</label>
                                <input type="text" id="egEdTitle" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-xs fw-bold mb-1">หมวดหมู่ใน /manual</label>
                                <select id="egEdGroup" class="form-select form-select-sm">
                                    <option value="tabwater">💧 น้ำประปา</option>
                                    <option value="keptkaya">♻️ ธนาคารขยะ</option>
                                    <option value="welfare">🙏 กองทุนฌาปนกิจ</option>
                                    <option value="mobile_acc">📱 แอป /acc</option>
                                    <option value="admin">⚙️ ตั้งค่ากลาง</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" id="egEdAddStep" class="btn btn-sm btn-success mb-0">➕ เพิ่มขั้นตอนเปล่า</button>
                                <button type="button" id="egEdPickNew" class="btn btn-sm btn-warning text-dark mb-0">🎯 จิ้มเพิ่มจุดจากหน้าจอ</button>
                                <button type="button" id="egEdLoadExisting" class="btn btn-sm btn-outline-primary mb-0">📥 ดึงขั้นตอนเดิมของหน้านี้</button>
                            </div>
                            <button type="button" id="egEdClearSteps" class="btn btn-sm btn-outline-danger mb-0">🗑️ ล้างทั้งหมด</button>
                        </div>

                        <div id="egEdStepList" class="d-flex flex-column gap-2"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 border-top bg-light">
                        <button type="button" id="egEdPreview" class="btn btn-sm btn-outline-dark mb-0">▶️ ทดลองเล่น (Preview)</button>
                        <div class="d-flex gap-2">
                            <button type="button" id="egEdCancel" class="btn btn-sm btn-outline-secondary mb-0">ปิดหน้าต่าง</button>
                            <button type="button" id="egEdSaveDb" class="btn btn-sm btn-primary mb-0">💾 บันทึกลงระบบ</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(bd);

            document.getElementById('egModalCloseX').onclick = closeEditorModal;
            document.getElementById('egEdCancel').onclick = closeEditorModal;
            document.getElementById('egEdAddStep').onclick = () => {
                state.steps.push({ selector: '', title: `${state.steps.length + 1}. หัวข้อใหม่`, text: '' });
                saveState();
                renderEditorSteps();
            };
            document.getElementById('egEdPickNew').onclick = () => startSinglePick(-1);
            document.getElementById('egEdLoadExisting').onclick = () => loadExistingTourIntoEditor(true);
            document.getElementById('egEdClearSteps').onclick = () => {
                if (confirm('ล้างรายการขั้นตอนที่อัดไว้ในหน้านี้ทั้งหมด?')) {
                    state.steps = [];
                    saveState();
                    renderEditorSteps();
                }
            };
            document.getElementById('egEdPreview').onclick = () => previewCurrentSteps();
            document.getElementById('egEdSaveDb').onclick = () => saveToDatabase();
        }
    }

    function updateDockUi() {
        const dock = document.getElementById('egRecorderDock');
        if (!dock) return;
        const badge = document.getElementById('egRecStatusBadge');
        const toggleBtn = document.getElementById('egBtnToggleRec');
        const modeSel = document.getElementById('egRecMode');
        const countEl = document.getElementById('egRecCount');

        if (modeSel) modeSel.value = state.mode || 'record_and_run';
        if (countEl) countEl.textContent = state.steps.length;
        if (state.recording) {
            badge.className = 'badge bg-danger';
            badge.textContent = `🔴 กำลังอัด... (${state.steps.length})`;
            toggleBtn.className = 'btn btn-sm btn-warning text-dark py-0 px-2 mb-0';
            toggleBtn.textContent = '⏹️ หยุดอัด';
        } else {
            badge.className = 'badge bg-secondary';
            badge.textContent = `⏸ พักการอัด`;
            toggleBtn.className = 'btn btn-sm btn-danger py-0 px-2 mb-0';
            toggleBtn.textContent = '🔴 อัดต่อ';
        }
    }

    function showModal() {
        document.getElementById('egRecorderModalBackdrop').style.display = 'flex';
    }

    function closeEditorModal() {
        document.getElementById('egRecorderModalBackdrop').style.display = 'none';
    }

    function openEditorModal(autoLoadIfEmpty = false) {
        ensureUi();
        if (autoLoadIfEmpty && state.steps.length === 0) {
            loadExistingTourIntoEditor(false).then(() => {
                populateEditorHeader();
                renderEditorSteps();
                showModal();
            });
            return;
        }
        populateEditorHeader();
        renderEditorSteps();
        showModal();
    }

    function populateEditorHeader() {
        document.getElementById('egEdRoute').value = state.route_pattern || pagePattern;
        document.getElementById('egEdTitle').value = state.title || '';
        document.getElementById('egEdGroup').value = state.menu_group || detectGroupFromPath(pagePattern);
    }

    async function loadExistingTourIntoEditor(askConfirm) {
        if (askConfirm && state.steps.length > 0 && !confirm('แทนที่รายการปัจจุบันด้วยข้อมูลเดิมของหน้านี้?')) {
            return;
        }
        try {
            const res = await fetch(`/admin/tours/fetch?path=${encodeURIComponent(window.location.pathname)}`, {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const data = await res.json();
                if (data.found && data.tour) {
                    state.id = data.tour.id;
                    state.tour_key = data.tour.tour_key;
                    state.route_pattern = data.tour.route_pattern;
                    state.menu_group = data.tour.menu_group || detectGroupFromPath(pagePattern);
                    state.title = data.tour.title;
                    state.steps = JSON.parse(JSON.stringify(data.tour.steps || []));
                    saveState();
                    populateEditorHeader();
                    renderEditorSteps();
                    return;
                }
            }
        } catch (_) {}

        if (window.EnvsogoTour && window.EnvsogoTour.getBuiltInTourByPath) {
            const builtIn = window.EnvsogoTour.getBuiltInTourByPath(window.location.pathname);
            if (builtIn) {
                state.id = null;
                state.tour_key = builtIn.tour_key;
                state.route_pattern = pagePattern;
                state.menu_group = detectGroupFromPath(pagePattern);
                state.title = builtIn.tour.title;
                state.steps = JSON.parse(JSON.stringify(builtIn.tour.steps || []));
                saveState();
                populateEditorHeader();
                renderEditorSteps();
                return;
            }
        }

        if (askConfirm) {
            alert('ยังไม่มีชุดขั้นตอนเดิมสำหรับหน้านี้ สามารถกด "เริ่มอัด" หรือ "จิ้มเพิ่มจุดจากหน้าจอ" ได้เลย');
        }
    }

    function startSinglePick(stepIndex) {
        closeEditorModal();
        const prevRec = state.recording;
        state.recording = false;
        updateDockUi();

        pickCallback = (el) => {
            const sel = buildSmartSelector(el);
            const copy = inferThaiStep(el);
            const openModal = el.closest && el.closest('.modal.show');
            if (stepIndex >= 0 && state.steps[stepIndex]) {
                state.steps[stepIndex].selector = sel;
                if (openModal && openModal.id) state.steps[stepIndex].modal = '#' + cssEscape(openModal.id);
                else delete state.steps[stepIndex].modal;
                if (!state.steps[stepIndex].title) state.steps[stepIndex].title = copy.title;
                if (!state.steps[stepIndex].text) state.steps[stepIndex].text = copy.text;
            } else {
                const obj = {
                    selector: sel,
                    title: `${state.steps.length + 1}. ${copy.title}`,
                    text: copy.text
                };
                if (openModal && openModal.id) obj.modal = '#' + cssEscape(openModal.id);
                state.steps.push(obj);
            }
            pickCallback = null;
            state.recording = prevRec;
            saveState();
            const hb = document.getElementById('egHoverBox');
            if (hb) hb.style.display = 'none';
            openEditorModal(false);
        };
    }

    function renderEditorSteps() {
        const list = document.getElementById('egEdStepList');
        list.innerHTML = '';

        if (state.steps.length === 0) {
            list.innerHTML = `<div class="text-center text-muted small py-4 border rounded-3 bg-light">ยังไม่มีขั้นตอน — กด <strong>"🎯 จิ้มเพิ่มจุดจากหน้าจอ"</strong> หรือ <strong>"📥 ดึงขั้นตอนเดิมของหน้านี้"</strong> หรือปิดหน้าต่างเพื่ออัดจากการคลิกจริง</div>`;
            return;
        }

        state.steps.forEach((step, idx) => {
            const card = document.createElement('div');
            card.className = 'card border bg-light p-2';
            const modalTag = step.modal ? `<span class="badge bg-purple text-white" style="background:#7c3aed;font-size:10px;">ใน Modal: ${step.modal}</span>` : '';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-1">
                    <div class="d-flex align-items-center gap-1">
                        <span class="badge bg-dark">ขั้นที่ ${idx + 1}</span>
                        ${modalTag}
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" ${idx === 0 ? 'disabled' : ''} data-act="up">⬆</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2" ${idx === state.steps.length - 1 ? 'disabled' : ''} data-act="down">⬇</button>
                        <button type="button" class="btn btn-outline-danger py-0 px-2" data-act="del">🗑️ ลบ</button>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-md-5">
                        <input type="text" class="form-control form-control-sm ed-title" placeholder="หัวข้อขั้นตอนนี้">
                    </div>
                    <div class="col-md-7">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control font-monospace ed-sel" placeholder="CSS Selector">
                            <button type="button" class="btn btn-warning text-dark mb-0 ed-pick" title="คลิกเพื่อจิ้มเลือกจุดบนหน้าเว็บใหม่">🎯 จิ้มจุด</button>
                        </div>
                    </div>
                    <div class="col-12">
                        <textarea class="form-control form-control-sm ed-text" rows="2" placeholder="คำอธิบายที่จะแสดงให้ผู้ใช้"></textarea>
                    </div>
                </div>
            `;
            const tIn = card.querySelector('.ed-title');
            const sIn = card.querySelector('.ed-sel');
            const dIn = card.querySelector('.ed-text');
            tIn.value = step.title || '';
            sIn.value = step.selector || '';
            dIn.value = step.text || '';

            tIn.oninput = () => { state.steps[idx].title = tIn.value; saveState(); };
            sIn.oninput = () => { state.steps[idx].selector = sIn.value; saveState(); };
            dIn.oninput = () => { state.steps[idx].text = dIn.value; saveState(); };

            card.querySelector('.ed-pick').onclick = () => startSinglePick(idx);
            card.querySelector('[data-act="up"]').onclick = () => {
                const tmp = state.steps[idx]; state.steps[idx] = state.steps[idx - 1]; state.steps[idx - 1] = tmp;
                saveState(); renderEditorSteps();
            };
            card.querySelector('[data-act="down"]').onclick = () => {
                const tmp = state.steps[idx]; state.steps[idx] = state.steps[idx + 1]; state.steps[idx + 1] = tmp;
                saveState(); renderEditorSteps();
            };
            card.querySelector('[data-act="del"]').onclick = () => {
                state.steps.splice(idx, 1);
                saveState(); renderEditorSteps();
            };

            list.appendChild(card);
        });
    }

    function ensureTourEngineLoaded(cb) {
        if (window.EnvsogoTour) return cb();
        const s = document.createElement('script');
        s.src = '/js/envsogo-tour.js?v=4';
        s.onload = cb;
        document.body.appendChild(s);
    }

    function previewCurrentSteps() {
        const title = document.getElementById('egEdTitle').value.trim() || state.title;
        if (!state.steps.length) {
            alert('ยังไม่มีขั้นตอนให้ทดลองเล่น');
            return;
        }
        closeEditorModal();
        state.recording = false;
        saveState();
        ensureTourEngineLoaded(() => {
            if (window.EnvsogoTour && window.EnvsogoTour.previewSteps) {
                window.EnvsogoTour.previewSteps(title, state.steps);
            }
        });
    }

    async function saveToDatabase() {
        state.route_pattern = document.getElementById('egEdRoute').value.trim() || pagePattern;
        state.title = document.getElementById('egEdTitle').value.trim() || 'แนะนำการใช้งานหน้านี้';
        state.menu_group = document.getElementById('egEdGroup').value || 'tabwater';

        if (!state.steps.length) {
            alert('กรุณาเพิ่มอย่างน้อย 1 ขั้นตอนก่อนบันทึก');
            return;
        }
        const invalid = state.steps.find(s => !s.selector.trim() || !s.title.trim() || !s.text.trim());
        if (invalid) {
            alert('กรุณากรอก หัวข้อ, CSS Selector และคำอธิบายให้ครบทุกขั้นตอน');
            return;
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const res = await fetch('/admin/tours/save', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({
                id: state.id,
                tour_key: state.tour_key,
                route_pattern: state.route_pattern,
                menu_group: state.menu_group,
                title: state.title,
                steps: state.steps,
                is_active: true,
                show_in_manual: true
            })
        });
        const data = await res.json();
        if (!res.ok) {
            alert(data.message || 'บันทึกไม่สำเร็จ');
            return;
        }

        state.id = data.tour?.id || state.id;
        state.tour_key = data.tour?.tour_key || state.tour_key;
        state.recording = false;
        saveState();
        closeEditorModal();

        const btnTour = document.getElementById('btnStartPageTour');
        if (btnTour) btnTour.classList.remove('d-none');

        alert('✅ บันทึกขั้นตอนการสอนลงระบบแล้ว และแสดงเป็นเมนูในหน้า /manual เรียบร้อย');
    }

    // ป้องกัน Bootstrap 5 Modal FocusTrap ขัดขวางการพิมพ์/คลิกในแถบอัดและ Editor
    document.addEventListener('focusin', function (e) {
        if (isOwnUi(e.target)) {
            e.stopImmediatePropagation();
            return;
        }
        if (state.recording && e.target && /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName)) {
            const target = resolveInteractiveElement(e.target);
            if (target) recordElement(target);
        }
    }, true);

    document.addEventListener('mousemove', function (e) {
        if (!state.recording && !pickCallback) return;
        const hb = document.getElementById('egHoverBox');
        if (!hb) return;
        const target = resolveInteractiveElement(e.target);
        if (!target) {
            hb.style.display = 'none';
            return;
        }
        const r = target.getBoundingClientRect();
        hb.style.display = 'block';
        hb.style.top = r.top + 'px';
        hb.style.left = r.left + 'px';
        hb.style.width = r.width + 'px';
        hb.style.height = r.height + 'px';
    }, true);

    document.addEventListener('click', function (e) {
        if (isOwnUi(e.target)) return;
        const target = resolveInteractiveElement(e.target);
        if (!target) return;

        if (pickCallback) {
            e.preventDefault();
            e.stopPropagation();
            pickCallback(target);
            return;
        }

        if (!state.recording) return;

        if (state.mode === 'pick_only') {
            e.preventDefault();
            e.stopPropagation();
        }
        recordElement(target);
    }, true);

    document.addEventListener('change', function (e) {
        if (!state.recording || isOwnUi(e.target)) return;
        const target = resolveInteractiveElement(e.target);
        if (target) recordElement(target);
    }, true);

    window.EnvsogoTourRecorder = {
        startRecording: function () {
            ensureUi();
            document.getElementById('egRecorderDock').style.display = 'block';
            state.recording = true;
            saveState();
        },
        openEditor: function () {
            ensureTourEngineLoaded(() => openEditorModal(true));
        }
    };

    if (state.recording) {
        ensureUi();
        document.getElementById('egRecorderDock').style.display = 'block';
        updateDockUi();
    }
})();
