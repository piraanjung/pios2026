@extends('layouts.keptkaya')
@section('nav-header', 'ตั้งค่าข้อมูล')
@section('page-topic', 'ตรวจสอบวัตถุ Unknown จากตู้ Kiosk')
@section('style')
    <style>
        .table-img { width: 60px; height: 60px; object-fit: cover; cursor: pointer; transition: transform 0.2s; border: 2px solid #e2e8f0; }
        .table-img:hover { transform: scale(1.12); border-color: #3b82f6; }
        .filter-tab-btn.active { background: linear-gradient(310deg, #2152ff 0%, #21d4fd 100%); color: #fff !important; border-color: transparent !important; }
    </style>
@endsection

@section('content')
<!-- สรุปสถานะรายการ Unknown -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-xs text-secondary mb-1 font-weight-bold">รอแอดมินตรวจสอบ (Pending Review)</p>
                    <h4 class="font-weight-bolder text-warning mb-0" id="cnt-pending">0</h4>
                </div>
                <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                    <i class="fas fa-hourglass-half text-lg opacity-10"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-xs text-secondary mb-1 font-weight-bold">อนุมัติเป็นขวดเข้าบิลหลักแล้ว (Verified)</p>
                    <h4 class="font-weight-bolder text-success mb-0" id="cnt-verified">0</h4>
                </div>
                <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                    <i class="fas fa-check-circle text-lg opacity-10"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-3 d-flex align-items-center justify-content-between">
                <div>
                    <p class="text-xs text-secondary mb-1 font-weight-bold">ไม่ใช่ขวด / แจ้งเตือน User แล้ว (Rejected)</p>
                    <h4 class="font-weight-bolder text-danger mb-0" id="cnt-rejected">0</h4>
                </div>
                <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                    <i class="fas fa-exclamation-triangle text-lg opacity-10"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header pb-2">
        <div class="d-lg-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-1"><i class="fas fa-robot text-primary me-2"></i>ระบบตรวจสอบวัตถุ Unknown จากตู้คืนขวดอัตโนมัติ (Kiosk)</h6>
                <p class="text-sm text-secondary mb-0">
                    หากตรวจพบว่าเป็น <b>ขวดจริง</b> สามารถเลือกประเภทขวดเพื่อโอนเข้า <code>kp_purchase_transactions_details</code> และบวกเงิน/แต้มให้สมาชิกทันที |
                    หาก <b>ไม่ใช่ขวด</b> กดปฏิเสธและส่งคำเตือนให้แสดงหน้าตู้เมื่อผู้ใช้ล็อกอินครั้งหน้า
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2 mt-lg-0">
                <button type="button" class="btn btn-sm btn-outline-primary filter-tab-btn active mb-0" data-status="pending_review" onclick="switchStatusFilter('pending_review', this)">
                    ⏳ รอตรวจสอบ
                </button>
                <button type="button" class="btn btn-sm btn-outline-success filter-tab-btn mb-0" data-status="verified" onclick="switchStatusFilter('verified', this)">
                    ✅ อนุมัติเป็นขวดแล้ว
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger filter-tab-btn mb-0" data-status="rejected" onclick="switchStatusFilter('rejected', this)">
                    ⚠️ ไม่ใช่ขวด (เตือนผู้ใช้)
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary filter-tab-btn mb-0" data-status="all" onclick="switchStatusFilter('all', this)">
                    ทั้งหมด
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm mb-0" onclick="fetchPendingItems()">
                    <i class="fas fa-sync-alt me-1"></i> รีเฟรช
                </button>
            </div>
        </div>
    </div>
    <div class="card-body px-0 pt-2 pb-2">
        <div class="table-responsive p-0">
            <table class="table align-items-center mb-0" id="unknown-table">
                <thead>
                    <tr>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4">รูปภาพ (224×224)</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">เลขที่บิลหลัก</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">สมาชิกผู้หย่อน</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">AI Detect / ความมั่นใจ</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">สถานะ / หมายเหตุ</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">วันที่-เวลา</th>
                        <th class="text-end text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 pe-4">จัดการ</th>
                    </tr>
                </thead>
                <tbody id="items-list">
                    <tr>
                        <td colspan="7" class="text-center py-5 text-secondary text-sm">
                            <div class="spinner-border text-primary mb-2" role="status"></div>
                            <div>กำลังโหลดรายการวัตถุ Unknown...</div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal อนุมัติว่าเป็นขวดจริงและย้ายเข้า kp_purchase_transactions_details -->
<div class="modal fade" id="verifyModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fas fa-check-circle text-success me-1"></i> ยืนยันว่าเป็นขวดจริง & โอนแต้มเข้าบิลหลัก</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-3">
                    <img id="modal-preview-img" src="" alt="ขยะหน้าตู้" class="img-fluid border-radius-lg shadow-sm" style="max-height: 220px; object-fit: contain; background: #000;">
                    <div class="mt-2 text-secondary text-sm fw-bold" id="modal-detected-hint"></div>
                    <div class="text-xs text-muted" id="modal-member-hint"></div>
                </div>

                <input type="hidden" id="target-item-id">

                <div class="mb-3">
                    <label class="form-label fw-bold">เลือกประเภทขวดและเรทราคาที่ถูกต้อง</label>
                    <select class="form-select" id="correct-rate-select">
                        <option value="">-- กำลังโหลดรายการขวดจากฐานข้อมูล --</option>
                    </select>
                </div>

                <div class="mb-2">
                    <label class="form-label fw-bold">จำนวนขวด (ชิ้น)</label>
                    <input type="number" class="form-control" id="amount-units" value="1" min="1">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn bg-gradient-success mb-0" onclick="submitVerifyCorrection()">
                    <i class="fas fa-check me-1"></i> บันทึกเข้าบิลหลัก & เพิ่มแต้มสมาชิก
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const API_BASE_URL = window.location.origin + '/api';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    let verifyModalObj = null;
    let currentStatusFilter = 'pending_review';
    let availableBottleRates = [];

    document.addEventListener('DOMContentLoaded', () => {
        verifyModalObj = new bootstrap.Modal(document.getElementById('verifyModal'));
        fetchPendingItems();
    });

    function switchStatusFilter(status, btnEl) {
        currentStatusFilter = status;
        document.querySelectorAll('.filter-tab-btn').forEach(b => b.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        fetchPendingItems();
    }

    function populateRatesDropdown(rates) {
        availableBottleRates = rates || [];
        const select = document.getElementById('correct-rate-select');
        if (!select) return;

        let html = '<option value="">-- กรุณาเลือกประเภทขวดที่ถูกต้อง --</option>';
        availableBottleRates.forEach(r => {
            html += `<option value="${r.pricepoint_id}">${r.item_name} (ราคา ${parseFloat(r.price).toFixed(2)} บาท | +${r.point} แต้ม)</option>`;
        });
        select.innerHTML = html;
    }

    async function fetchPendingItems() {
        const tbody = document.getElementById('items-list');
        try {
            const response = await fetch(`${API_BASE_URL}/kiosk/unknown-items/pending?status=${encodeURIComponent(currentStatusFilter)}`);
            const res = await response.json();

            if (res.summary) {
                document.getElementById('cnt-pending').innerText = res.summary.pending_count ?? 0;
                document.getElementById('cnt-verified').innerText = res.summary.verified_count ?? 0;
                document.getElementById('cnt-rejected').innerText = res.summary.rejected_count ?? 0;
            }

            if (res.rates) {
                populateRatesDropdown(res.rates);
            }

            if (!res.success || !res.data || res.data.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-secondary text-sm">🎉 ไม่พบรายการในสถานะที่เลือก</td></tr>`;
                return;
            }

            let html = '';
            res.data.forEach(item => {
                const imgSrc = item.image_path ? window.location.origin + '/' + item.image_path : 'https://placehold.co/150x150/e2e8f0/64748b?text=Unknown';
                const confClass = item.confidence_score >= 80 ? 'bg-gradient-success' : 'bg-gradient-warning';
                const createdDate = item.created_at ? new Date(item.created_at).toLocaleString('th-TH') : '-';

                let statusBadge = '';
                if (item.status === 'pending_review') {
                    statusBadge = `<span class="badge badge-sm bg-gradient-warning">รอตรวจสอบ</span>`;
                } else if (item.status === 'verified') {
                    statusBadge = `<span class="badge badge-sm bg-gradient-success">อนุมัติเข้าบิลหลักแล้ว</span>`;
                } else if (item.status === 'rejected') {
                    const warnedTag = item.user_warned_at
                        ? `<span class="badge bg-light text-dark border ms-1">User รับทราบแล้ว (${item.user_warned_at})</span>`
                        : `<span class="badge bg-danger text-white ms-1">รอเตือน User ครั้งหน้า</span>`;
                    statusBadge = `<span class="badge badge-sm bg-gradient-danger">ไม่ใช่ขวด (เตือนผู้ใช้)</span> ${warnedTag}`;
                }

                const noteHtml = item.admin_note
                    ? `<div class="text-xs text-secondary mt-1"><i class="fas fa-comment-dots me-1"></i>${item.admin_note}</div>`
                    : '';

                const actionButtons = item.status === 'pending_review'
                    ? `
                        <button type="button" class="btn btn-sm bg-gradient-danger mb-0 me-1 px-3" onclick='triggerWarning(${JSON.stringify(item)})'>
                            <i class="fas fa-bell me-1"></i> ไม่ใช่ขวด (เตือน User)
                        </button>
                        <button type="button" class="btn btn-sm bg-gradient-success mb-0 px-3" onclick='openVerifyModal(${JSON.stringify(item)})'>
                            <i class="fas fa-check me-1"></i> เป็นขวดจริง (โอนเข้าบิล)
                        </button>
                    `
                    : `<span class="text-xs text-secondary">${item.reviewer_name ? 'ตรวจโดย ' + item.reviewer_name : 'ตรวจสอบแล้ว'} ${item.reviewed_at ? '(' + item.reviewed_at + ')' : ''}</span>`;

                html += `
                    <tr>
                        <td class="ps-4">
                            <img src="${imgSrc}" class="table-img border-radius-lg" onclick="previewImage('${imgSrc}')" title="คลิกเพื่อดูภาพขยาย">
                        </td>
                        <td>
                            <h6 class="mb-0 text-sm">${item.trans_no}</h6>
                            <small class="text-xxs text-secondary">Trans ID: #${item.kp_purchase_trans_id}</small>
                        </td>
                        <td>
                            <div class="text-xs font-weight-bold text-dark">${item.user_name}</div>
                            <small class="text-xxs text-secondary">ID: ${item.user_id_fk} | โทร: ${item.user_phone}</small>
                        </td>
                        <td>
                            <span class="text-xs font-weight-bold text-primary d-block">${item.detected_label}</span>
                            <span class="badge badge-sm ${confClass} mt-1">
                                <i class="fas fa-robot"></i> ${item.confidence_score}%
                            </span>
                        </td>
                        <td>
                            ${statusBadge}
                            ${noteHtml}
                        </td>
                        <td><p class="text-xs text-secondary mb-0">${createdDate}</p></td>
                        <td class="text-end pe-4 text-nowrap">
                            ${actionButtons}
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        } catch (error) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-5 text-danger text-sm">❌ ไม่สามารถดึงข้อมูลได้ กรุณาตรวจสอบการเชื่อมต่อ API</td></tr>`;
        }
    }

    function triggerWarning(item) {
        const imgSrc = item.image_path ? window.location.origin + '/' + item.image_path : '';
        Swal.fire({
            title: 'ยืนยันว่า "ไม่ใช่ขวดจริง" & แจ้งเตือนผู้ใช้',
            html: `
                <div class="text-start">
                    ${imgSrc ? `<div class="text-center mb-2"><img src="${imgSrc}" style="max-height:140px;border-radius:10px;background:#000;"></div>` : ''}
                    <div class="small text-muted mb-2">สมาชิก: <b>${item.user_name}</b> (${item.user_phone}) | บิล: <b>${item.trans_no}</b></div>
                    <label class="form-label fw-bold small">ข้อความตักเตือนที่จะแสดงบนหน้าจอตู้เมื่อผู้ใช้ล็อกอินครั้งหน้า:</label>
                    <textarea id="swal-warn-note" class="form-control text-sm" rows="3">ตรวจพบการหย่อนวัตถุที่ไม่ใช่ขวดพลาสติกใส PET (${item.detected_label}) ลงในตู้รับคืนขวด กรุณาหย่อนเฉพาะขวดน้ำพลาสติกที่กำหนดเท่านั้นในครั้งถัดไป</textarea>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'บันทึก & ตั้งเตือนครั้งหน้า',
            cancelButtonText: 'ยกเลิก',
            preConfirm: () => {
                return document.getElementById('swal-warn-note')?.value || '';
            }
        }).then(async (result) => {
            if (result.isConfirmed) {
                try {
                    const response = await fetch(`${API_BASE_URL}/kiosk/unknown-items/${item.id}/warn`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ admin_note: result.value })
                    });
                    const res = await response.json();
                    if (res.success) {
                        Swal.fire('ตั้งค่าแจ้งเตือนสำเร็จ!', res.message, 'success');
                        fetchPendingItems();
                    } else {
                        Swal.fire('ผิดพลาด', res.message || 'ไม่สามารถบันทึกได้', 'error');
                    }
                } catch (e) {
                    Swal.fire('ผิดพลาด!', 'การเชื่อมต่อผิดพลาด', 'error');
                }
            }
        });
    }

    function openVerifyModal(item) {
        document.getElementById('target-item-id').value = item.id;
        const imgSrc = item.image_path ? window.location.origin + '/' + item.image_path : 'https://placehold.co/150x150/e2e8f0/64748b?text=Unknown';
        document.getElementById('modal-preview-img').src = imgSrc;
        document.getElementById('modal-detected-hint').innerText = `AI ตรวจจับเดิม: ${item.detected_label} (${item.confidence_score}%)`;
        document.getElementById('modal-member-hint').innerText = `สมาชิก: ${item.user_name} | เลขที่บิล: ${item.trans_no}`;
        document.getElementById('correct-rate-select').value = "";
        document.getElementById('amount-units').value = 1;
        verifyModalObj.show();
    }

    async function submitVerifyCorrection() {
        const id = document.getElementById('target-item-id').value;
        const correctRateId = document.getElementById('correct-rate-select').value;
        const units = document.getElementById('amount-units').value;

        if (!correctRateId) {
            Swal.fire('คำเตือน', 'กรุณาเลือกประเภทขวดที่ถูกต้องก่อนครับ', 'warning');
            return;
        }

        Swal.fire({ title: 'กำลังโอนข้อมูลเข้าบิลหลักและเพิ่มแต้ม...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

        try {
            const response = await fetch(`${API_BASE_URL}/kiosk/unknown-items/${id}/verify`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ correctRateId: correctRateId, amount_in_units: units })
            });
            const res = await response.json();
            if (res.success) {
                verifyModalObj.hide();
                Swal.fire('สำเร็จ!', res.message, 'success');
                fetchPendingItems();
            } else {
                throw new Error(res.message || 'บันทึกไม่สำเร็จ');
            }
        } catch (e) {
            Swal.fire('ผิดพลาด', e.message, 'error');
        }
    }

    function previewImage(url) {
        Swal.fire({ imageUrl: url, imageWidth: 420, showConfirmButton: false, background: '#000' });
    }
</script>
@endsection
