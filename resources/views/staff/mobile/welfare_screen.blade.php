<div class="sub-header">
    <button type="button" onclick="backToMenu()" class="btn-back">⬅️ หน้าหลัก</button>
    <h5 class="fw-bold mb-0 text-white">🙏 กองทุนฌาปนกิจ</h5>
    <div style="width: 40px;"></div>
</div>

<div class="white-sheet-container mt-2">
    <div class="container px-2" style="padding-bottom: 90px;">
        <!-- KPI Summary Strip -->
        <div class="row g-2 mb-3">
            <div class="col-6">
                <div class="soft-card p-2 text-center border-start border-warning border-4">
                    <small class="text-muted d-block" style="font-size: 11px;">รอจัดเก็บ (<span id="wfSummaryPendingCount">0</span>)</small>
                    <strong class="text-danger fs-6">฿ <span id="wfSummaryPendingAmt">0.00</span></strong>
                </div>
            </div>
            <div class="col-6">
                <div class="soft-card p-2 text-center border-start border-success border-4">
                    <small class="text-muted d-block" style="font-size: 11px;">เก็บได้วันนี้ / กองทุนกลาง</small>
                    <strong class="text-success fs-6">฿ <span id="wfSummaryTodayCollected">0.00</span></strong>
                </div>
            </div>
        </div>

        <!-- Tabs: 1. รอจัดเก็บ | 2. สมาชิก & ฝากล่วงหน้า | 3. แจ้งขอเบิก -->
        <div class="tab-container d-flex mb-3 bg-light p-1 rounded-pill gap-1">
            <button type="button" id="wfTabBtnPending" onclick="switchWelfareTab('pending')"
                style="flex: 1; padding: 8px 4px; border: none; border-radius: 50px; font-weight: bold; background: #0d6efd; color: white; cursor: pointer; font-size: 12px;">
                ⏳ รอเก็บสมทบ
            </button>
            <button type="button" id="wfTabBtnMembers" onclick="switchWelfareTab('members')"
                style="flex: 1; padding: 8px 4px; border: none; border-radius: 50px; font-weight: bold; background: transparent; color: #333; cursor: pointer; font-size: 12px;">
                🪙 สมาชิก/ฝากเงิน
            </button>
            <button type="button" id="wfTabBtnClaims" onclick="switchWelfareTab('claims')"
                style="flex: 1; padding: 8px 4px; border: none; border-radius: 50px; font-weight: bold; background: transparent; color: #333; cursor: pointer; font-size: 12px;">
                📋 แจ้งขอเบิก
            </button>
        </div>

        <!-- Pane 1: Pending Collections -->
        <div id="wfPanePending">
            <div class="card p-2 mb-3 border-0 shadow-sm rounded-4">
                <div class="row g-2">
                    <div class="col-5">
                        <select id="wfZoneFilter" class="form-select form-select-sm rounded-pill" onchange="loadWelfareCollections()">
                            <option value="">ทุกโซน</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <input type="text" id="wfCollectionSearch" class="form-control form-control-sm rounded-pill px-3"
                            placeholder="🔍 ค้นหาชื่อ/เบอร์โทร..." oninput="loadWelfareCollections()">
                    </div>
                </div>
            </div>

            <div class="form-check form-switch mb-2 px-1 d-flex justify-content-between align-items-center">
                <span class="text-xs fw-bold text-secondary">รายการค้างชำระ (<span id="wfListCount">0</span>)</span>
                <label class="small fw-semibold text-success mb-0" style="font-size: 12px;">
                    <input type="checkbox" id="wfAutoPrintSwitch" class="form-check-input me-1" checked>
                    🖨️ พิมพ์สลิปอัตโนมัติ
                </label>
            </div>

            <div id="wfCollectionsList">
                <div class="text-center text-muted py-4 small">กำลังโหลดข้อมูล...</div>
            </div>
        </div>

        <!-- Pane 2: Members & Prepaid Deposit / Wallet Transfer -->
        <div id="wfPaneMembers" class="is-hidden">
            <div class="card p-2 mb-3 border-0 shadow-sm rounded-4">
                <input type="text" id="wfMemberSearch" class="form-control form-control-sm rounded-pill px-3"
                    placeholder="🔍 ค้นหาสมาชิกกองทุน ชื่อ หรือเบอร์โทร..." oninput="loadWelfareMembers()">
            </div>
            <div id="wfMembersList">
                <div class="text-center text-muted py-4 small">กำลังโหลดรายชื่อสมาชิก...</div>
            </div>
        </div>

        <!-- Pane 3: Submit Death Payout Claim & Track Approval -->
        <div id="wfPaneClaims" class="is-hidden">
            <div class="d-grid mb-3">
                <button type="button" class="btn btn-danger rounded-pill fw-bold shadow-sm py-2" onclick="openWelfareClaimModal()">
                    ➕ ยื่นเรื่องแจ้งเสียชีวิต / ขอเบิกสวัสดิการ
                </button>
            </div>
            <div id="wfClaimsList">
                <div class="text-center text-muted py-4 small">กำลังโหลดคำร้อง...</div>
            </div>
        </div>
    </div>
</div>
