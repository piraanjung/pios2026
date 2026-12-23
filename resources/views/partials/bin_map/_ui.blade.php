{{-- UI ร่วมของแผนที่ถังขยะ (เศษอาหาร / รายปี): MapLibre Earth-style + ตัวกรองตามเหตุแจ้ง + modal ผูกสมาชิก --}}
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
<style>
    .map-stage { position: relative; overflow: hidden; border-radius: 12px; background: #0b1120; border: 1px solid rgba(51, 65, 85, .6); box-shadow: 0 14px 38px rgba(15, 23, 42, .28); }
    #map { height: min(76vh, 820px); min-height: 520px; width: 100%; }
    .map-hud-glass { background: rgba(20, 24, 33, .90); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); color: #f1f5f9; border: 1px solid rgba(148, 163, 184, .22); border-radius: 12px; box-shadow: 0 10px 30px rgba(0, 0, 0, .45); }
    .map-hud-top-stack { position: absolute; top: 10px; left: 10px; right: 10px; z-index: 7; display: flex; flex-direction: column; gap: 8px; pointer-events: none; }
    .map-hud-row { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 8px; pointer-events: none; }
    .map-hud-row > * { pointer-events: auto; }
    .map-hud-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; padding: 5px 6px; }
    .map-hud-toolbar .btn { display: inline-flex; align-items: center; gap: 4px; font-weight: 600; background: rgba(30, 41, 59, .88); color: #e2e8f0; border: 1px solid rgba(148, 163, 184, .28); box-shadow: none; }
    .map-hud-toolbar .btn:hover { background: rgba(51, 65, 85, .95); color: #fff; }
    .map-hud-toolbar .btn-primary, .map-hud-toolbar .btn-dark { background: #2563eb; border-color: #60a5fa; color: #fff; }
    .map-hud-toolbar .btn-warning { background: #f59e0b; border-color: #fde68a; color: #0f172a; }
    .map-hud-toolbar .btn-outline-warning { color: #fcd34d; border-color: rgba(245, 158, 11, .65); }
    .map-hud-toolbar .btn-outline-warning:hover { background: rgba(245, 158, 11, .25); color: #fff; }
    .map-hud-toolbar .btn.active { background: #f59e0b; border-color: #fde68a; color: #0f172a; }
    .map-hud-toolbar .btn:disabled { opacity: .4; cursor: not-allowed; }
    .map-hud-toolbar .btn-group .btn { border-radius: 6px !important; margin-left: 0 !important; }
    .map-hud-toolbar .btn svg { width: 14px; height: 14px; display: block; }
    .map-search-wrap { position: relative; z-index: 6; width: min(320px, 100%); }
    .map-search-box { display: flex; align-items: center; gap: 6px; padding: 6px 10px; }
    .map-search-box input { flex: 1 1 auto; min-width: 0; background: transparent; border: 0; outline: none; color: #fff; font-size: 12.5px; }
    .map-search-box input::placeholder { color: #94a3b8; }
    .map-search-box button { border: 0; border-radius: 6px; padding: 3px 10px; font-size: 12px; font-weight: 700; background: #2563eb; color: #fff; cursor: pointer; }
    .map-search-results { position: absolute; top: calc(100% + 6px); left: 0; right: 0; display: none; max-height: 230px; overflow-y: auto; padding: 6px; }
    .map-search-results.show { display: block; }
    .map-search-item { padding: 7px 9px; border-radius: 7px; font-size: 12px; cursor: pointer; border-bottom: 1px solid rgba(148, 163, 184, .14); }
    .map-search-item:hover { background: rgba(59, 130, 246, .25); }
    .map-bin-pin { display: flex; flex-direction: column; align-items: center; cursor: pointer; user-select: none; }
    .map-bin-pin .pin-badge { width: 28px; height: 28px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); background: var(--pin-color, #167d69); border: 2px solid #fff; box-shadow: 0 3px 10px rgba(0, 0, 0, .45); display: flex; align-items: center; justify-content: center; color: #fff; }
    .map-bin-pin .pin-emoji { transform: rotate(45deg); width: 16px; height: 16px; display: flex; align-items: center; justify-content: center; }
    .map-bin-pin .pin-emoji svg { width: 100%; height: 100%; display: block; }
    .map-bin-pin.is-new .pin-badge { background: #dc2626; width: 32px; height: 32px; }
    .map-bin-pin.is-new .pin-emoji { width: 18px; height: 18px; }
    .map-bin-pin .pin-label { margin-top: 4px; background: rgba(15, 23, 42, .88); color: #f8fafc; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 4px; white-space: nowrap; border: 1px solid rgba(148, 163, 184, .3); }
    .map-hint { position: absolute; z-index: 8; left: 50%; bottom: 62px; transform: translateX(-50%); background: rgba(15, 23, 42, .92); color: #fff; padding: 6px 16px; border-radius: 20px; font-size: 13px; box-shadow: 0 6px 18px rgba(0, 0, 0, .35); }
    .map-stage.placing #map { cursor: crosshair; }
    .map-filter { position: absolute; z-index: 8; left: 14px; bottom: 54px; right: 14px; display: flex; flex-wrap: wrap; gap: 6px; }
    .map-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px 4px 8px; border: 1px solid rgba(148, 163, 184, .3); border-radius: 20px; background: rgba(20, 24, 33, .90); color: #f1f5f9; font-size: 12px; cursor: pointer; box-shadow: 0 2px 8px rgba(0, 0, 0, .35); user-select: none; }
    .map-chip .dot { width: 14px; height: 14px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 0 1px rgba(0, 0, 0, .25); }
    .map-chip.off { opacity: .45; background: rgba(30, 41, 59, .75); }
    .map-chip .cnt { color: #cbd5e1; }
    .map-status-bar { position: absolute; left: 12px; right: 12px; bottom: 10px; z-index: 8; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; pointer-events: none; }
    .map-status-pill { pointer-events: auto; padding: 5px 12px; font-size: 11.5px; display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    .map-toast { position: absolute; left: 50%; bottom: 110px; transform: translateX(-50%); z-index: 9; background: rgba(15, 23, 42, .92); color: #fff; font-size: 12px; font-weight: 600; padding: 6px 14px; border-radius: 999px; opacity: 0; pointer-events: none; transition: opacity .2s ease; }
    .map-toast.show { opacity: 1; }
    .select2-container { z-index: 2000; }
    /* Modal + Select2 ต้องอยู่เหนือ HUD แผนที่ และอยู่ได้ทั้งตอนเต็มจอ (top layer) */
    .map-stage .modal { z-index: 10050 !important; }
    .map-stage .select2-container { z-index: 10060 !important; }
    .map-stage .modal-backdrop { z-index: 10040 !important; }
    .maplibregl-ctrl-bottom-right { bottom: 44px !important; }
    .maplibregl-popup-content { border-radius: 10px; padding: 10px 12px; color: #0f172a; font-size: 12.5px; line-height: 1.5; }
    .map-stage.is-fullscreen, .map-stage:fullscreen { position: fixed; inset: 0; z-index: 2000; width: 100vw; height: 100vh; border-radius: 0; display: flex; flex-direction: column; }
    .map-stage.is-fullscreen #map, .map-stage:fullscreen #map { flex: 1 1 auto; height: auto !important; min-height: 0; }
    .map-stage:-webkit-full-screen { width: 100vw; height: 100vh; border-radius: 0; }
    .map-stage:-webkit-full-screen #map { height: 100vh; min-height: 100vh; }
    @media (max-width: 767px) { #map { height: 70vh; min-height: 420px; } }
</style>


<div class="map-stage" id="mapStage">
    <div id="map" data-latitude="{{ $mapCfg['lat'] ?? '' }}" data-longitude="{{ $mapCfg['lng'] ?? '' }}" aria-label="แผนที่ตำแหน่งถังขยะ"></div>

    <div class="map-hud-top-stack">
        <div class="map-hud-row">
            <div class="map-search-wrap">
                <div class="map-hud-glass map-search-box">
                    <i class="fas fa-search text-info"></i>
                    <input type="text" id="mapPlaceSearch" placeholder="ค้นหาสถานที่ / รหัสถัง / ชื่อสมาชิก..." autocomplete="off">
                    <button type="button" id="btnMapPlaceSearch">ค้นหา</button>
                </div>
                <div id="mapSearchResults" class="map-hud-glass map-search-results"></div>
            </div>

            <div class="map-hud-glass map-hud-toolbar">
                <button class="btn btn-outline-primary btn-sm mb-0" type="button" id="fitAllBinsButton" disabled title="แสดงถังทั้งหมด">🔍 พอดีทั้งหมด</button>
                <button class="btn btn-dark btn-sm mb-0" type="button" id="btnMap3D" title="สลับโหมด 3D ภูมิประเทศ / 2D">🏔️ 3D: <span id="lblMap3D">เปิด</span></button>
                <button class="btn btn-outline-primary btn-sm mb-0" type="button" id="btnMapResetView" title="กลับไปตำแหน่งเริ่มต้น">📍 ตำแหน่งตั้งต้น</button>
                <button class="btn btn-outline-primary btn-sm mb-0" type="button" id="btnMapMyLocation" title="ไปตำแหน่งปัจจุบันของคุณ">🎯 ตำแหน่งฉัน</button>
                <button class="btn btn-outline-dark btn-sm mb-0" type="button" id="fullscreenMapButton" title="ขยายแผนที่เต็มจอ">
                    <i class="fas fa-expand" id="fullscreenMapIcon" aria-hidden="true"></i> <span id="fullscreenMapLabel">เต็มจอ</span>
                </button>
            </div>
        </div>

        <div class="map-hud-row">
            <div class="map-hud-glass map-hud-toolbar">
                <div class="btn-group btn-group-sm" role="group" aria-label="รูปแบบแผนที่">
                    <button type="button" class="btn btn-primary btn-sm mb-0 active" id="btnTileSatLabel">🛰️ ดาวเทียม + ชื่อ</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-0" id="btnTileSat">🛰️ ดาวเทียม</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm mb-0" id="btnTileStreet">🗺️ ถนน</button>
                </div>
            </div>
        </div>
    </div>

    <div class="map-hint" id="mapHint" hidden></div>
    <div class="map-filter" id="issueFilter" aria-label="กรองตามเหตุแจ้ง"></div>

    <div class="map-status-bar">
        <div class="map-hud-glass map-status-pill">
            <span>🌐 <b id="mapCursorLatLng">{{ $mapCfg['lat'] ?? '-' }}, {{ $mapCfg['lng'] ?? '-' }}</b></span>
            <span>🔍 ซูม: <b id="mapZoomVal">17.0</b></span>
            <span>📐 มุมเงย: <b id="mapPitchVal">40°</b></span>
        </div>
        <div class="map-hud-glass map-status-pill">
            <span>คลิกบนแผนที่เพื่อปักหมุดถังขยะและผูกสมาชิกทันที • หมุดเหลือง = ยังไม่ชำระ, เขียว = ชำระแล้ว, สีอื่น = มีเหตุแจ้ง</span>
        </div>
    </div>

    <div id="mapToast" class="map-toast"></div>
</div>


<div class="modal fade" id="binModal" tabindex="-1" aria-labelledby="binModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="mapBinForm" class="modal-content" onsubmit="return false">
            <div class="modal-header">
                <h6 class="modal-title" id="binModalTitle"><i class="fas fa-trash-alt me-1"></i> ผูกถังกับสมาชิก</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger py-2" id="binFormError" hidden></div>
                <div class="mb-3">
                    <label class="form-label" for="member_id">สมาชิก</label>
                    <select class="form-select" id="member_id" style="width:100%"><option value=""></option></select>
                    <div class="text-warning text-xs mt-1" id="noMemberNote" hidden>ยังไม่มีสมาชิกให้เลือก</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="bin_ids">ถังที่ลงทะเบียนไว้ (เลือกได้หลายถัง)</label>
                    <select class="form-select" id="bin_ids" multiple style="width:100%"></select>
                    <div class="text-xs text-secondary mt-1" id="binOptNote">ถังแรกใช้พิกัดที่ปัก ถังถัดไปจะเลื่อนพิกัดเล็กน้อยเพื่อให้เห็นว่าซ้อนกัน</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="location_description">รายละเอียดตำแหน่ง</label>
                    <input class="form-control" id="location_description" maxlength="255" placeholder="บ้านเลขที่ / จุดสังเกต">
                </div>
                <div class="row g-2">
                    <div class="col-6"><label class="form-label">ละติจูด</label><input class="form-control" id="pin_lat" readonly></div>
                    <div class="col-6"><label class="form-label">ลองจิจูด</label><input class="form-control" id="pin_lng" readonly></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn bg-gradient-success" id="binSubmit"><i class="fas fa-save me-1"></i> บันทึก</button>
            </div>
        </form>
    </div>
</div>

