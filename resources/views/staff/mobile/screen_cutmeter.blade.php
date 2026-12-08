<div id="tabwaterCutmeterHeader" class="mobile-sub-header bg-danger text-white p-3 d-flex align-items-center justify-content-between rounded-bottom-4 shadow-sm mb-2">
    <button type="button" onclick="navigateTo('tabwaterScreen')" class="btn btn-sm btn-light rounded-pill px-3 fw-bold">
        ⬅️ งานประปา
    </button>
    <div class="text-center">
        <small class="d-block text-white-50" style="font-size: 0.72rem;">ตัด / ต่อมิเตอร์</small>
        <h6 class="fw-bold mb-0 text-white">✂️ จัดการตัดมิเตอร์</h6>
    </div>
    <button type="button" onclick="loadTabwaterCutmeters()" class="btn btn-sm btn-light rounded-pill px-2 fw-bold">
        🔄
    </button>
</div>

<div class="container px-2 pb-5" style="max-width: 600px; margin: 0 auto;">
    <div id="mobCutmeterPolicyBanner" class="alert alert-light border shadow-sm py-2 px-3 small mb-2">
        กำลังโหลดข้อมูลนโยบายองค์กร...
    </div>

    <ul class="nav nav-pills nav-fill bg-white p-1 rounded-pill shadow-sm mb-3 small">
        <li class="nav-item">
            <button type="button" class="nav-link active rounded-pill fw-bold" id="btnMobTabImmediate" onclick="switchMobCutTab('immediate')">
                ⚡ สั่งตัดทันที
            </button>
        </li>
        <li class="nav-item">
            <button type="button" class="nav-link rounded-pill fw-bold" id="btnMobTabTickets" onclick="switchMobCutTab('tickets')">
                📋 ติดตาม &amp; ต่อมิเตอร์
            </button>
        </li>
    </ul>

    <!-- Panel 1: สั่งตัดทันที (ไม่ต้องรอค้างชำระ) -->
    <div id="mobCutImmediatePane">
        <div class="input-group mb-3 shadow-sm">
            <input type="text" id="mobCutSearchInput" class="form-control border-0" placeholder="🔍 ค้นหาชื่อ, บ้านเลขที่, เลขมิเตอร์...">
            <button type="button" class="btn btn-danger fw-bold" onclick="loadTabwaterCutmeters()">ค้นหา</button>
        </div>
        <div id="mobActiveMetersList" class="d-flex flex-column gap-2 pb-4"></div>
    </div>

    <!-- Panel 2: รายการ tw_cutmeter & ต่อมิเตอร์กลับคืน -->
    <div id="mobCutTicketsPane" class="d-none">
        <div id="mobCutTicketsList" class="d-flex flex-column gap-2 pb-4"></div>
    </div>
</div>
