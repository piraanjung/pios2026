@extends('layouts.admin1')

@section('content')
<div class="container-fluid pt-4 pb-5">
    @include('admin.settings.organization_registry')
</div>

{{-- Modal เพิ่มตำแหน่ง (Role) ใหม่แบบรวดเร็วโดยไม่รีเฟรชหน้า --}}
<div class="modal fade" id="quickAddRoleModal" tabindex="-1" aria-labelledby="quickAddRoleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="quickAddRoleModalLabel"><i class="fas fa-user-tag me-1 text-primary"></i> เพิ่มตำแหน่งใหม่ในระบบ (Role)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <form id="quickAddRoleForm">
                <div class="modal-body">
                    <label class="form-label small fw-bold" for="quickRoleNameInput">ชื่อตำแหน่ง (Role)</label>
                    <input type="text" class="form-control" id="quickRoleNameInput" placeholder="เช่น นายก อบต., ปลัด อบต., รองนายก" required maxlength="100">
                    <div id="quickRoleFeedback" class="small mt-2 d-none"></div>
                    <div class="form-text mt-2">
                        เมื่อสร้างตำแหน่งแล้ว สามารถเลือกใช้ทั้งในหน้าตั้งค่าองค์กรนี้และในระบบสายอนุมัติ (Workflow) ได้ทันที
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary btn-sm mb-0" id="btnSaveQuickRole">
                        <i class="fas fa-save me-1"></i> บันทึกตำแหน่ง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (() => {
            const province = document.getElementById('org_province_id_fk');
            const district = document.getElementById('org_district_id_fk');
            const tambon = document.getElementById('org_tambon_id_fk');
            const zone = document.getElementById('org_zone_id_fk');
            const optionsUrl = "{{ route('admin.settings.organization.location_options') }}";

            async function reloadOptions(select, type, parentId, placeholder, labelKey) {
                if (!select) return;
                select.replaceChildren(new Option(placeholder, ''));
                if (!parentId) return;
                const params = new URLSearchParams({ type, parent_id: parentId });
                const response = await fetch(`${optionsUrl}?${params}`, { headers: { Accept: 'application/json' } });
                if (!response.ok) return;
                (await response.json()).forEach(row => select.add(new Option(row[labelKey], row.id)));
            }

            province?.addEventListener('change', async () => {
                await reloadOptions(district, 'districts', province.value, 'เลือกอำเภอ', 'district_name');
                await reloadOptions(tambon, 'tambons', '', 'เลือกตำบล', 'tambon_name');
                await reloadOptions(zone, 'zones', '', 'เลือกโซน', 'zone_name');
            });
            district?.addEventListener('change', async () => {
                await reloadOptions(tambon, 'tambons', district.value, 'เลือกตำบล', 'tambon_name');
                await reloadOptions(zone, 'zones', '', 'เลือกโซน', 'zone_name');
            });
            tambon?.addEventListener('change', () => reloadOptions(zone, 'zones', tambon.value, 'เลือกโซน', 'zone_name'));

            // Live file image preview for org logo / QR / head licenses
            document.querySelectorAll('.org-file-preview-input').forEach(input => {
                input.addEventListener('change', () => {
                    const key = input.dataset.previewTarget;
                    const imgEl = document.getElementById(`preview_img_${key}`);
                    const emptyEl = document.getElementById(`preview_empty_${key}`);
                    const file = input.files?.[0];
                    if (!file || !imgEl) return;

                    if (file.type === 'application/pdf') {
                        imgEl.style.display = 'none';
                        if (emptyEl) {
                            emptyEl.style.display = 'block';
                            emptyEl.innerHTML = `<i class="fas fa-file-pdf fa-3x text-danger mb-2 d-block"></i><span class="small fw-bold text-danger">เลือกไฟล์ใหม่: ${file.name}</span>`;
                        }
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        imgEl.src = ev.target.result;
                        imgEl.style.display = 'block';
                        if (emptyEl) emptyEl.style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                });
            });

            // Bank QR Format toggle + Live payload & QR code preview
            const qrTypeEl = document.getElementById('payment_qr_type');
            const qrIdEl = document.getElementById('payment_qr_id');
            const qrFmtEl = document.getElementById('payment_qr_format');
            const ref1El = document.getElementById('payment_qr_ref1_source');
            const ref2El = document.getElementById('payment_qr_ref2_source');
            const refPadEl = document.getElementById('payment_qr_ref_pad');
            const orgCodeEl = document.getElementById('org_code');
            const bankBox = document.getElementById('bankFormatConfigBox');
            const qrPreviewBox = document.getElementById('bankQrPreviewBox');
            const qrPayloadText = document.getElementById('bankQrPayloadText');

            const sampleMap = {
                meter_id: '105',
                meternumber: 'TW00105',
                user_id: '88',
                id_card: '1409900123456',
                invoice_id: '2048',
                acc_trans_id_fk: '912',
                inv_no: '6900045',
                inv_period_id: '12'
            };

            function renderBankQrPreview() {
                if (!qrTypeEl || !bankBox) return;
                const isBankFmt = qrTypeEl.value === 'bank_format';
                bankBox.style.display = isBankFmt ? 'block' : 'none';
                if (!isBankFmt) return;

                const rawId = (qrIdEl?.value || '').trim();
                const billerId = rawId.replace(/\D+/g, '') || rawId;
                const padWidth = Math.max(0, Math.min(32, parseInt(refPadEl?.value || '18', 10) || 0));
                const orgCode = orgCodeEl?.value || 'ORG01';

                if (billerId === '') {
                    if (qrPayloadText) qrPayloadText.textContent = 'ยังไม่ได้กรอก Biller ID / รหัสพร้อมเพย์ (ต้องบันทึกก่อนจึงจะสร้าง QR ได้)';
                    if (qrPreviewBox) qrPreviewBox.innerHTML = '<span class="text-danger small">กรุณากรอก Biller ID / รหัสพร้อมเพย์ก่อน</span>';
                    return;
                }

                const rawR1 = ref1El?.value === 'org_code' ? orgCode : (sampleMap[ref1El?.value || 'meter_id'] || '105');
                const rawR2 = ref2El?.value === 'org_code' ? orgCode : (sampleMap[ref2El?.value || 'invoice_id'] || '2048');

                const ref1 = padWidth > 0 ? rawR1.padStart(padWidth, '0') : rawR1;
                const ref2 = padWidth > 0 ? rawR2.padStart(padWidth, '0') : rawR2;
                const amountSatang = '25000';
                const amountDecimal = '250.00';
                const amountPad10 = amountSatang.padStart(10, '0');

                const rawTpl = (qrFmtEl?.value || '|{biller_id}\n{ref1}\n{ref2}\n{amount_satang}');
                const payload = rawTpl
                    .replace(/\\r\\n/g, '\r\n')
                    .replace(/\\n/g, '\n')
                    .replace(/\{biller_id\}/g, billerId)
                    .replace(/\{ref1\}/g, ref1)
                    .replace(/\{ref2\}/g, ref2)
                    .replace(/\{ref1_raw\}/g, rawR1)
                    .replace(/\{ref2_raw\}/g, rawR2)
                    .replace(/\{amount_satang\}/g, amountSatang)
                    .replace(/\{amount\}/g, amountDecimal)
                    .replace(/\{amount_pad10\}/g, amountPad10)
                    .replace(/\{org_code\}/g, orgCode);

                if (qrPayloadText) qrPayloadText.textContent = payload;
                if (qrPreviewBox && typeof QRCode !== 'undefined') {
                    qrPreviewBox.innerHTML = '';
                    try {
                        new QRCode(qrPreviewBox, {
                            text: payload,
                            width: 128,
                            height: 128,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    } catch (_) {
                        qrPreviewBox.innerHTML = '<span class="text-danger small">ไม่สามารถสร้าง QR ตัวอย่างได้</span>';
                    }
                }
            }

            window.insertQrToken = function (token) {
                if (!qrFmtEl) return;
                const start = qrFmtEl.selectionStart ?? qrFmtEl.value.length;
                const end = qrFmtEl.selectionEnd ?? qrFmtEl.value.length;
                qrFmtEl.value = qrFmtEl.value.slice(0, start) + token + qrFmtEl.value.slice(end);
                qrFmtEl.focus();
                qrFmtEl.selectionStart = qrFmtEl.selectionEnd = start + token.length;
                renderBankQrPreview();
            };

            window.applyBankQrPreset = function (preset) {
                if (!qrFmtEl) return;
                qrFmtEl.value = preset === 'compact'
                    ? '|{biller_id}{ref1}{ref2}{amount_pad10}'
                    : '|{biller_id}\n{ref1}\n{ref2}\n{amount_satang}';
                renderBankQrPreview();
            };

            [qrTypeEl, qrIdEl, qrFmtEl, ref1El, ref2El, refPadEl, orgCodeEl].forEach(el => {
                el?.addEventListener('input', renderBankQrPreview);
                el?.addEventListener('change', renderBankQrPreview);
            });
            renderBankQrPreview();

            // Dynamic Signatory Cards (Role + User + Inline Signature Upload)
            const signatoriesContainer = document.getElementById('signatoriesContainer');
            const btnAddSignatoryRow = document.getElementById('btnAddSignatoryRow');
            @php
                $rolesPayload = $roles->map(fn($r) => ['id' => $r->id, 'name' => $r->name])->values();
                $staffPayload = $staffUsers->map(function ($u) {
                    $fullName = trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? ''));
                    $uRoles = $u->roles->pluck('name')->implode(', ');
                    return [
                        'id' => $u->id,
                        'label' => ($fullName !== '' ? $fullName : $u->username) . " ({$u->username})" . ($uRoles !== '' ? " [{$uRoles}]" : ''),
                        'signature' => $u->signature_img ?? '',
                    ];
                })->values();
            @endphp
            const rolesListData = @json($rolesPayload);
            const staffListData = @json($staffPayload);
            const assetBaseUrl = "{{ rtrim(asset(''), '/') }}/";
            let nextSignatoryIdx = {{ max(count($signatories), 0) }};

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function renumberSignatories() {
                if (!signatoriesContainer) return;
                signatoriesContainer.querySelectorAll('.signatory-item-card').forEach((card, i) => {
                    const badge = card.querySelector('.signatory-order-badge');
                    if (badge) badge.textContent = `ลำดับที่ ${i + 1}`;
                });
            }

            function bindSignatoryCardEvents(card) {
                if (!card) return;
                const roleSelect = card.querySelector('.signatory-role-select');
                const titleInput = card.querySelector('.signatory-title-input');
                const userSelect = card.querySelector('.signatory-user-select');
                const fileInput = card.querySelector('.signatory-file-input');
                const existingInput = card.querySelector('.signatory-existing-input');
                const previewImg = card.querySelector('.signatory-preview-img');
                const previewEmpty = card.querySelector('.signatory-preview-empty');
                const removeBtn = card.querySelector('.btn-remove-signatory');

                roleSelect?.addEventListener('change', () => {
                    const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
                    const roleName = selectedOpt?.dataset?.roleName || selectedOpt?.textContent?.trim() || '';
                    if (roleSelect.value && titleInput && titleInput.value.trim() === '') {
                        titleInput.value = roleName;
                    }
                });

                userSelect?.addEventListener('change', () => {
                    const opt = userSelect.options[userSelect.selectedIndex];
                    const userSig = opt?.dataset?.signature || '';
                    if (userSig && (!fileInput?.files?.length) && existingInput && !existingInput.value) {
                        existingInput.value = userSig;
                        const fullUrl = assetBaseUrl + userSig.replace(/^\/+/, '');
                        if (userSig.toLowerCase().endsWith('.pdf')) {
                            if (previewImg) previewImg.style.display = 'none';
                            if (previewEmpty) {
                                previewEmpty.style.display = 'block';
                                previewEmpty.className = 'text-danger signatory-preview-empty';
                                previewEmpty.innerHTML = '<i class="fas fa-file-pdf fa-2x mb-1 d-block"></i><span class="small fw-bold">ไฟล์ PDF เดิมของเจ้าหน้าที่</span>';
                            }
                        } else if (previewImg) {
                            previewImg.src = fullUrl;
                            previewImg.style.display = 'block';
                            if (previewEmpty) previewEmpty.style.display = 'none';
                        }
                    }
                });

                fileInput?.addEventListener('change', () => {
                    const file = fileInput.files?.[0];
                    if (!file || !previewImg) return;

                    if (file.type === 'application/pdf') {
                        previewImg.style.display = 'none';
                        if (previewEmpty) {
                            previewEmpty.style.display = 'block';
                            previewEmpty.className = 'text-danger signatory-preview-empty';
                            previewEmpty.innerHTML = `<i class="fas fa-file-pdf fa-2x mb-1 d-block"></i><span class="small fw-bold">เลือกไฟล์ใหม่: ${escapeHtml(file.name)}</span>`;
                        }
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        previewImg.src = ev.target.result;
                        previewImg.style.display = 'block';
                        if (previewEmpty) previewEmpty.style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                });

                removeBtn?.addEventListener('click', () => {
                    card.remove();
                    renumberSignatories();
                });
            }

            signatoriesContainer?.querySelectorAll('.signatory-item-card').forEach(bindSignatoryCardEvents);

            btnAddSignatoryRow?.addEventListener('click', () => {
                if (!signatoriesContainer) return;
                const idx = nextSignatoryIdx++;
                const roleOpts = ['<option value="">-- เลือกตำแหน่ง (Role) --</option>']
                    .concat(rolesListData.map(r => `<option value="${r.id}" data-role-name="${escapeHtml(r.name)}">${escapeHtml(r.name)}</option>`))
                    .join('');
                const staffOpts = ['<option value="">-- เลือกเจ้าหน้าที่ --</option>']
                    .concat(staffListData.map(u => `<option value="${u.id}" data-signature="${escapeHtml(u.signature)}">${escapeHtml(u.label)}</option>`))
                    .join('');

                const wrapper = document.createElement('div');
                wrapper.className = 'col-12 col-xl-6 signatory-item-card';
                wrapper.dataset.index = String(idx);
                wrapper.innerHTML = `
                    <div class="card border shadow-none h-100 bg-light bg-opacity-25">
                        <div class="card-header bg-white py-2 px-3 d-flex justify-content-between align-items-center border-bottom">
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 signatory-order-badge"></span>
                            <button type="button" class="btn btn-xs btn-outline-danger mb-0 btn-remove-signatory" title="ลบรายการนี้">
                                <i class="fas fa-trash-alt me-1"></i> ลบ
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <input type="hidden" name="signatories[${idx}][position_key]" value="custom_${idx + 1}">
                            <input type="hidden" class="signatory-existing-input" name="signatories[${idx}][existing_signature]" value="">
                            <div class="row g-2 align-items-start">
                                <div class="col-md-7">
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">ตำแหน่งในระบบ (Role)</label>
                                        <select class="form-select form-select-sm signatory-role-select" name="signatories[${idx}][role_id]">${roleOpts}</select>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-bold mb-1">ชื่อตำแหน่งแสดงบนเอกสาร</label>
                                        <input type="text" class="form-control form-control-sm signatory-title-input" name="signatories[${idx}][position_title]" placeholder="เช่น นายก อบต., หัวหน้าฝ่ายบริการ" maxlength="191">
                                    </div>
                                    <div>
                                        <label class="form-label small fw-bold mb-1">เจ้าหน้าที่ผู้รับผิดชอบ (จากระบบ)</label>
                                        <select class="form-select form-select-sm signatory-user-select" name="signatories[${idx}][user_id]">${staffOpts}</select>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label small fw-bold mb-1">ลายเซ็น / เอกสารประจำตัว</label>
                                    <div class="border rounded-3 bg-white d-flex flex-column align-items-center justify-content-center p-2 mb-2 text-center signatory-preview-box" style="min-height: 112px;">
                                        <img src="" alt="ลายเซ็น" class="img-fluid rounded signatory-preview-img" style="max-height: 92px; object-fit: contain; display:none;">
                                        <div class="text-muted small signatory-preview-empty">
                                            <i class="fas fa-signature fa-2x mb-1 d-block opacity-50"></i>
                                            ยังไม่มีลายเซ็น
                                        </div>
                                    </div>
                                    <input type="file" class="form-control form-control-sm signatory-file-input" name="signatories[${idx}][signature_file]" accept="image/*,.pdf">
                                </div>
                            </div>
                        </div>
                    </div>
                `;
                signatoriesContainer.appendChild(wrapper);
                bindSignatoryCardEvents(wrapper);
                renumberSignatories();
            });

            // Quick Add Role AJAX
            const quickAddRoleForm = document.getElementById('quickAddRoleForm');
            const quickRoleNameInput = document.getElementById('quickRoleNameInput');
            const quickRoleFeedback = document.getElementById('quickRoleFeedback');
            const quickRoleModalEl = document.getElementById('quickAddRoleModal');
            const quickRoleUrl = "{{ route('admin.settings.roles.quick_store') }}";

            quickAddRoleForm?.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!quickRoleNameInput) return;
                const roleName = quickRoleNameInput.value.trim();
                if (!roleName) return;

                quickRoleFeedback?.classList.add('d-none');
                try {
                    const res = await fetch(quickRoleUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                        },
                        body: JSON.stringify({ name: roleName })
                    });
                    const payload = await res.json();
                    if (!res.ok) {
                        const msg = payload?.errors?.name?.[0] || payload?.message || 'ไม่สามารถเพิ่มตำแหน่งได้';
                        if (quickRoleFeedback) {
                            quickRoleFeedback.className = 'small mt-2 text-danger';
                            quickRoleFeedback.textContent = msg;
                            quickRoleFeedback.classList.remove('d-none');
                        }
                        return;
                    }

                    rolesListData.push({ id: payload.id, name: payload.name });
                    document.querySelectorAll('.signatory-role-select').forEach(sel => {
                        const opt = new Option(payload.name, payload.id);
                        opt.dataset.roleName = payload.name;
                        sel.add(opt);
                    });

                    quickRoleNameInput.value = '';
                    if (typeof bootstrap !== 'undefined' && quickRoleModalEl) {
                        bootstrap.Modal.getInstance(quickRoleModalEl)?.hide();
                    }
                } catch (_) {
                    if (quickRoleFeedback) {
                        quickRoleFeedback.className = 'small mt-2 text-danger';
                        quickRoleFeedback.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                        quickRoleFeedback.classList.remove('d-none');
                    }
                }
            });
        })();
    </script>
@endsection
