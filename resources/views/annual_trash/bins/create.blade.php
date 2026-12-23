@extends('annual_trash.layout')

@section('nav-header', 'เพิ่มถังขยะใหม่')
@section('nav-current', 'เพิ่มถังขยะใหม่')

@section('style')
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
<style>
    .form-control:read-only {
        background-color: #e9ecef;
        opacity: 1;
        cursor: not-allowed;
    }
    .map-container {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    #map {
        z-index: 1;
        height: 500px;
        width: 100%;
    }
    .map-bin-marker {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        transform: translate(-50%, -100%);
        pointer-events: auto;
        cursor: grab;
    }
    .map-bin-marker:active {
        cursor: grabbing;
    }
    .map-bin-dot {
        width: 22px;
        height: 22px;
        border-radius: 50% 50% 50% 0;
        transform: rotate(-45deg);
        background: var(--pin-color, #2563eb);
        border: 2px solid #ffffff;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
        position: relative;
    }
    .map-bin-dot::after {
        content: '';
        position: absolute;
        inset: 5px;
        border-radius: 50%;
        background: #ffffff;
        transform: rotate(45deg);
    }
    .map-bin-label {
        margin-top: 2px;
        background: rgba(15, 23, 42, 0.88);
        color: #f8fafc;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 5px;
        border-radius: 4px;
        white-space: nowrap;
        border: 1px solid rgba(148, 163, 184, 0.35);
    }
    .map-bin-marker.is-draft .map-bin-dot {
        background: var(--pin-color, #f59e0b);
        width: 26px;
        height: 26px;
    }
    .map-bin-marker.is-saving {
        opacity: 0.55;
    }
    .map-toast {
        position: absolute;
        left: 50%;
        bottom: 14px;
        transform: translateX(-50%);
        z-index: 500;
        background: rgba(15, 23, 42, 0.92);
        color: #fff;
        font-size: 12px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 999px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
        opacity: 0;
        pointer-events: none;
        transition: opacity 0.2s ease;
    }
    .map-toast.show {
        opacity: 1;
    }
    /* MapLibre Earth-style HUD (no water menus) */
    .map-hud-glass {
        background: rgba(20, 24, 33, 0.90);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        color: #f1f5f9;
        border: 1px solid rgba(148, 163, 184, 0.22);
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
    }
    .map-hud-top-stack {
        position: absolute;
        top: 10px;
        left: 10px;
        right: 10px;
        z-index: 7;
        display: flex;
        flex-direction: column;
        gap: 8px;
        pointer-events: none;
    }
    .map-hud-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        justify-content: space-between;
        gap: 8px;
        pointer-events: none;
    }
    .map-hud-row > * {
        pointer-events: auto;
    }
    .map-hud-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding: 5px 6px;
    }
    .map-hud-toolbar .btn {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-weight: 600;
        background: rgba(30, 41, 59, 0.88);
        color: #e2e8f0;
        border: 1px solid rgba(148, 163, 184, 0.28);
        box-shadow: none;
    }
    .map-hud-toolbar .btn:hover {
        background: rgba(51, 65, 85, 0.95);
        color: #ffffff;
    }
    .map-hud-toolbar .btn-primary,
    .map-hud-toolbar .btn-dark {
        background: #2563eb;
        border-color: #60a5fa;
        color: #ffffff;
    }
    .map-hud-toolbar .btn-warning {
        background: #f59e0b;
        border-color: #fde68a;
        color: #0f172a;
    }
    .map-hud-toolbar .btn-outline-warning {
        color: #fcd34d;
        border-color: rgba(245, 158, 11, 0.65);
    }
    .map-hud-toolbar .btn-outline-warning:hover {
        background: rgba(245, 158, 11, 0.25);
        color: #fff;
    }
    .map-hud-toolbar .form-check-label {
        color: #e2e8f0;
    }
    .map-hud-toolbar .btn-group .btn {
        border-radius: 6px !important;
        margin-left: 0 !important;
    }
    .map-hud-toolbar .btn svg {
        width: 14px;
        height: 14px;
        display: block;
    }
    .map-search-wrap {
        position: relative;
        z-index: 6;
        width: min(340px, 100%);
    }
    .map-search-box {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 6px 10px;
    }
    .map-search-box input {
        flex: 1 1 auto;
        min-width: 0;
        background: transparent;
        border: 0;
        outline: none;
        color: #ffffff;
        font-size: 12.5px;
    }
    .map-search-box input::placeholder {
        color: #94a3b8;
    }
    .map-search-box button {
        border: 0;
        border-radius: 6px;
        padding: 3px 10px;
        font-size: 12px;
        font-weight: 700;
        background: #2563eb;
        color: #ffffff;
        cursor: pointer;
    }
    .map-search-results {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        display: none;
        max-height: 230px;
        overflow-y: auto;
        padding: 6px;
    }
    .map-search-results.show {
        display: block;
    }
    .map-search-item {
        padding: 7px 9px;
        border-radius: 7px;
        font-size: 12px;
        cursor: pointer;
        border-bottom: 1px solid rgba(148, 163, 184, 0.14);
    }
    .map-search-item:hover {
        background: rgba(59, 130, 246, 0.25);
    }
    .map-status-bar {
        position: absolute;
        left: 12px;
        right: 12px;
        bottom: 10px;
        z-index: 6;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 8px;
        pointer-events: none;
    }
    .map-status-pill {
        pointer-events: auto;
        padding: 5px 12px;
        font-size: 11.5px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .earth-pin-marker {
        display: flex;
        flex-direction: column;
        align-items: center;
        cursor: grab;
        user-select: none;
    }
    .earth-pin-marker:active {
        cursor: grabbing;
    }
    .earth-pin-badge {
        width: 28px;
        height: 28px;
        border-radius: 50% 50% 50% 0;
        transform: rotate(-45deg);
        background: var(--pin-color, #2563eb);
        border: 2px solid #ffffff;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.45);
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .earth-pin-emoji {
        color: #ffffff;
        transform: rotate(45deg);
        display: flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
    }
    .earth-pin-emoji svg {
        width: 100%;
        height: 100%;
        display: block;
    }
    .earth-pin-marker.is-draft .earth-pin-emoji {
        width: 18px;
        height: 18px;
    }
    .earth-pin-label {
        margin-top: 4px;
        background: rgba(15, 23, 42, 0.88);
        color: #f8fafc;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 4px;
        white-space: nowrap;
        border: 1px solid rgba(148, 163, 184, 0.3);
    }
    .earth-pin-marker.is-draft .earth-pin-badge {
        width: 30px;
        height: 30px;
    }
    .earth-pin-marker.is-saving {
        opacity: 0.55;
    }
    .maplibregl-ctrl-bottom-right {
        bottom: 44px !important;
    }
    .maplibregl-popup-content {
        border-radius: 10px;
        padding: 10px 12px;
        color: #0f172a;
        font-size: 12.5px;
        line-height: 1.5;
    }
    .bin-map-shell.is-fullscreen,
    .bin-map-shell:fullscreen {
        position: fixed;
        inset: 0;
        z-index: 2000;
        width: 100vw;
        height: 100vh;
        background: #ffffff;
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .bin-map-shell.is-fullscreen .map-container,
    .bin-map-shell:fullscreen .map-container {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        margin-bottom: 0 !important;
        min-height: 0;
    }
    .bin-map-shell.is-fullscreen #map,
    .bin-map-shell:fullscreen #map {
        flex: 1 1 auto;
        height: auto !important;
        min-height: 0;
    }
</style>
@endsection

@section('content')
    <div class="container-fluid py-4">

        {{-- 1. ส่วนแสดงข้อมูลผู้ใช้งาน (User Context) --}}
        <div class="row mb-4">
            <div class="col-12 col-md-10 col-lg-8 mx-auto">
                <div class="card card-body border-0 shadow-sm">
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-lg bg-gradient-primary me-3 text-white text-center rounded-circle shadow">
                            <i class="fas fa-user fa-lg mt-2"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 font-weight-bold">{{ $w_user->firstname }} {{ $w_user->lastname }}</h6>
                            <p class="text-xs text-secondary mb-0">
                                <i class="fas fa-map-marker-alt me-1"></i> {{ $w_user->address ?? 'ไม่ระบุที่อยู่' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-md-10 col-lg-8 mx-auto">
                <form action="{{ route('keptkayas.waste_bins.store', $w_user->id) }}" method="POST">
                    @csrf

                    {{-- 2. การ์ดฟอร์มหลัก --}}
                    <div class="card mb-4">
                        <div class="card-header pb-0">
                            <h6 class="font-weight-bolder text-primary">
                                <i class="fas fa-trash-alt me-2"></i>ข้อมูลถังขยะ
                            </h6>
                            <hr class="horizontal dark mt-2 mb-0">
                        </div>

                        <div class="card-body">
                            {{-- Section: Bin Info --}}
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label for="bin_code" class="form-label font-weight-bold">รหัสถังขยะ</label>
                                    <div class="input-group input-group-outline">
                                        {{-- <input type="text" class="form-control fw-bold text-primary @error('bin_code') is-invalid @enderror"
                                            id="bin_code" readonly name="bin_code" value="{{ $bin_code }}"> --}}
                                            <select name="bin_code" id="bin_code" class="form-select fw-bold text-primary @error('bin_code') is-invalid @enderror">
                                                <option value="">-- เลือกจากสต็อก หรือเว้นว่างให้สร้างอัตโนมัติ --</option>
                                                @foreach ($active_bins as $bin)
                                                    <option value="{{ $bin->bin_code }}" {{ old('bin_code') == $bin->bin_code ? 'selected' : '' }}>{{ $bin->bin_code }}</option>
                                                @endforeach
                                            </select>
                                    </div>
                                    @error('bin_code')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="user_group" class="form-label font-weight-bold">ประเภทผู้ใช้งาน <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-outline">
                                        <select name="user_group" id="user_group" class="form-control px-2 border rounded" required>
                                            <option value="">-- เลือกประเภท --</option>
                                            @foreach ($user_groups as $group)
                                                <option value="{{ $group->id }}" data-usergroupname="{{$group->usergroup_name}}">
                                                    {{ $group->usergroup_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('user_group')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12 col-md-4">
                                    <label for="bin_type" class="form-label font-weight-bold">ประเภทถัง (Auto)</label>
                                    <div class="input-group input-group-outline">
                                        <input type="text" class="form-control @error('bin_type') is-invalid @enderror"
                                            id="bin_type" name="bin_type" value="{{ old('bin_type') }}" readonly placeholder="รอการเลือกประเภท...">
                                    </div>
                                    @error('bin_type')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            {{-- Section: Location & Map --}}
                            <div class="row mt-4">
                                <h6 class="font-weight-bolder text-primary mb-3">
                                    <i class="fas fa-map-marked-alt me-2"></i>ตำแหน่งที่ตั้ง
                                </h6>

                                <div class="col-12 mb-3">
                                    <label for="location_description" class="form-label font-weight-bold">รายละเอียดจุดตั้งถัง</label>
                                    <div class="input-group input-group-outline">
                                        <textarea class="form-control @error('location_description') is-invalid @enderror"
                                        id="location_description" name="location_description"
                                        rows="2" placeholder="เช่น หน้าบ้าน ติดเสาไฟฟ้า...">{{ $w_user->address }}</textarea>
                                    </div>
                                    @error('location_description')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-12">
                                    <div id="binMapShell" class="bin-map-shell">
                                        <div class="map-container mb-3 border position-relative">
                                            <div id="map"></div>

                                            <div class="map-hud-top-stack">
                                                <div class="map-hud-row">
                                                    <div class="map-search-wrap">
                                                        <div class="map-hud-glass map-search-box">
                                                            <i class="fas fa-search text-info"></i>
                                                            <input type="text" id="mapPlaceSearch" placeholder="ค้นหาสถานที่ / หมู่บ้าน / รหัสถัง..." autocomplete="off">
                                                            <button type="button" id="btnMapPlaceSearch">ค้นหา</button>
                                                        </div>
                                                        <div id="mapSearchResults" class="map-hud-glass map-search-results"></div>
                                                    </div>
                                                    <div class="map-hud-glass map-hud-toolbar">
                                                        <button type="button" class="btn btn-outline-warning btn-sm mb-0" id="btnPinMode" title="กดแล้วคลิกบนแผนที่เพื่อปักหมุดถังขยะและอ่านค่า lat/lng">ปักหมุดถังขยะ</button>
                                                        <button type="button" class="btn btn-dark btn-sm mb-0" id="btnMap3D" title="สลับโหมด 3D ภูมิประเทศ / 2D">🏔️ 3D: <span id="lblMap3D">เปิด</span></button>
                                                        <button type="button" class="btn btn-outline-primary btn-sm mb-0" id="btnMapFitAll" title="ซูมให้เห็นถังทั้งหมด">🔍 พอดีทั้งหมด</button>
                                                        <button type="button" class="btn btn-outline-primary btn-sm mb-0" id="btnMapResetView" title="กลับไปตำแหน่งเริ่มต้น">📍 ตำแหน่งตั้งต้น</button>
                                                        <button type="button" class="btn btn-outline-primary btn-sm mb-0" id="btnMapMyLocation" title="ไปตำแหน่งปัจจุบันของคุณ">🎯 ตำแหน่งฉัน</button>
                                                        <button type="button" class="btn btn-outline-dark btn-sm mb-0" id="btnMapFullscreen" title="ขยายแผนที่เต็มจอ">⛶ เต็มจอ</button>
                                                    </div>
                                                </div>
                                                <div class="map-hud-row">
                                                    <div class="map-hud-glass map-hud-toolbar">
                                                        <div class="btn-group btn-group-sm" role="group" aria-label="รูปแบบแผนที่">
                                                            <button type="button" class="btn btn-primary btn-sm mb-0 active" id="btnTileSatLabel">🛰️ ดาวเทียม + ชื่อ</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm mb-0" id="btnTileSat">🛰️ ดาวเทียม</button>
                                                            <button type="button" class="btn btn-outline-secondary btn-sm mb-0" id="btnTileStreet">🗺️ ถนน</button>
                                                        </div>
                                                        <div class="form-check form-switch mb-0 ms-1">
                                                            <input class="form-check-input" type="checkbox" id="chkShowBins" checked>
                                                            <label class="form-check-label text-xs" for="chkShowBins">
                                                                แสดงจุดถังเดิม ({{ ($mapBins ?? collect())->count() }})
                                                            </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="map-status-bar">
                                                <div class="map-hud-glass map-status-pill">
                                                    <span>🌐 <b id="mapCursorLatLng">{{ number_format($mapCenterLat, 6) }}, {{ number_format($mapCenterLng, 6) }}</b></span>
                                                    <span>🔍 ซูม: <b id="mapZoomVal">16.0</b></span>
                                                    <span>📐 มุมเงย: <b id="mapPitchVal">45°</b></span>
                                                </div>
                                                <div class="map-hud-glass map-status-pill">
                                                    <span>กดปุ่มปักหมุดถังขยะ แล้วคลิกบนแผนที่เพื่อปักหมุด/อ่านค่า lat lng • ลากหมุดถังเดิม = ย้ายตำแหน่ง</span>
                                                </div>
                                            </div>

                                            <div id="mapToast" class="map-toast"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-6 col-md-4">
                                    <label class="form-label text-xs">Lat</label>
                                    <input type="number" step="any" class="form-control form-control-sm border ps-2 bg-light"
                                           id="latitude" name="latitude" value="{{ old('latitude') }}" readonly>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-xs">Long</label>
                                    <input type="number" step="any" class="form-control form-control-sm border ps-2 bg-light"
                                           id="longitude" name="longitude" value="{{ old('longitude') }}" readonly>
                                </div>
                            </div>

                            <hr class="horizontal dark my-4">

                            {{-- Section: Status & Settings --}}
                            <div class="row align-items-center">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <label for="status" class="form-label font-weight-bold">สถานะเริ่มต้น</label>
                                    <select class="form-select px-3 border @error('status') is-invalid @enderror" id="status" name="status" required>
                                        <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>🟢 Active (ใช้งานปกติ)</option>
                                        <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>⚪ Inactive (ยังไม่ใช้งาน)</option>
                                        <option value="damaged" {{ old('status') == 'damaged' ? 'selected' : '' }}>🟠 Damaged (ชำรุด)</option>
                                        <option value="removed" {{ old('status') == 'removed' ? 'selected' : '' }}>🔴 Removed (ยกเลิก/ถอนถัง)</option>
                                    </select>
                                    @error('status')<div class="text-danger text-xs mt-1">{{ $message }}</div>@enderror
                                </div>

                                <div class="col-md-6">
                                    <div class="p-3 border rounded bg-gray-100 d-flex align-items-center justify-content-between">
                                        <div>
                                            <h6 class="mb-0 text-sm font-weight-bold">บริการรายปี</h6>
                                            <p class="text-xs text-secondary mb-0">คิดค่าบริการแบบเหมาจ่ายรายปี</p>
                                        </div>
                                        <div class="form-check form-switch ps-0">
                                            <input class="form-check-input ms-auto" type="checkbox"
                                                id="is_active_for_annual_collection" name="is_active_for_annual_collection"
                                                value="1" {{ old('is_active_for_annual_collection', true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Actions --}}
                            <div class="d-flex justify-content-end mt-4 pt-3">
                                <a href="{{ route('keptkayas.waste_bins.index', $w_user->id) }}" class="btn btn-light me-2">
                                    <i class="fas fa-times me-1"></i> ยกเลิก
                                </a>
                                <button type="submit" class="btn bg-gradient-primary">
                                    <i class="fas fa-save me-1"></i> บันทึกข้อมูล
                                </button>
                            </div>

                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @php
        $mapBinsPayload = ($mapBins ?? collect())->map(function ($bin) {
            $u = $bin->user;
            return [
                'id' => (int) $bin->id,
                'bin_code' => (string) $bin->bin_code,
                'user_name' => trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')),
                'lat' => (float) $bin->latitude,
                'lng' => (float) $bin->longitude,
                'status' => (string) $bin->status,
            ];
        })->values();

        $mapCenterLat = $mapCenterLat ?? (float) ($mapBinsPayload->first()['lat'] ?? 16.274006);
        $mapCenterLng = $mapCenterLng ?? (float) ($mapBinsPayload->first()['lng'] ?? 104.409143);
    @endphp
    <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
    <script>
        $(document).ready(function() {
            // Logic เดิม: เลือก User Group แล้ว Auto Fill Bin Type
            $('#user_group').on('change', function () {
                var selectedOption = $(this).find('option:selected');
                var userGroupName = selectedOption.data('usergroupname');

                if (userGroupName) {
                    $('#bin_type').val(userGroupName).addClass('is-valid').removeClass('is-invalid');
                } else {
                    $('#bin_type').val('').removeClass('is-valid');
                }
            });
        });
    </script>
    <script>
        (function initBinMap() {
            if (typeof maplibregl === 'undefined') return;

            const CSRF_TOKEN = "{{ csrf_token() }}";
            const POSITION_URL_TEMPLATE = @json(route('keptkayas.waste_bins.update_position', ['waste_bin' => '__ID__']));
            const EXISTING_BINS = @json($mapBinsPayload);
            const DEFAULT_CENTER = [{{ $mapCenterLng }}, {{ $mapCenterLat }}];

            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const binCodeSelect = document.getElementById('bin_code');
            const toastEl = document.getElementById('mapToast');
            let toastTimer = null;

            function escapeHtml(value) {
                return String(value ?? '').replace(/[&<>"']/g, ch => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                })[ch]);
            }

            function showToast(message) {
                if (!toastEl) return;
                toastEl.textContent = message;
                toastEl.classList.add('show');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => toastEl.classList.remove('show'), 2200);
            }

            const TRASH_BIN_SVG = `<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5.5 7h13l-1.1 12a2 2 0 0 1-2 1.8H8.6A2 2 0 0 1 6.6 19L5.5 7Z" fill="currentColor" stroke="none"/>
                <path d="M4.5 5h15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                <path d="M9.3 5V3.7h5.4V5" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                <path d="M10.3 10.5v6.8M13.7 10.5v6.8" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" opacity=".45"/>
            </svg>`;

            function createPinElement(color, label, isDraft) {
                const el = document.createElement('div');
                el.className = 'earth-pin-marker' + (isDraft ? ' is-draft' : '');
                el.style.setProperty('--pin-color', color);
                el.innerHTML = `<span class="earth-pin-badge"><span class="earth-pin-emoji">${TRASH_BIN_SVG}</span></span><span class="earth-pin-label">${escapeHtml(label)}</span>`;
                return el;
            }

            // ---------- MapLibre Earth-style map (satellite + place names, no water menus) ----------
            const map = new maplibregl.Map({
                container: 'map',
                style: {
                    version: 8,
                    sources: {
                        'tile-hybrid': {
                            type: 'raster',
                            tiles: ['https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'],
                            tileSize: 256,
                            maxzoom: 20,
                            attribution: 'Google Satellite Hybrid'
                        },
                        'tile-esri': {
                            type: 'raster',
                            tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                            tileSize: 256,
                            maxzoom: 19,
                            attribution: 'Esri World Imagery'
                        },
                        'tile-osm': {
                            type: 'raster',
                            tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                            tileSize: 256,
                            maxzoom: 19,
                            attribution: '© OpenStreetMap'
                        },
                        'terrain-dem': {
                            type: 'raster-dem',
                            tiles: ['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'],
                            encoding: 'terrarium',
                            tileSize: 256,
                            maxzoom: 15
                        }
                    },
                    layers: [
                        { id: 'layer-hybrid', type: 'raster', source: 'tile-hybrid', layout: { visibility: 'visible' } },
                        { id: 'layer-esri', type: 'raster', source: 'tile-esri', layout: { visibility: 'none' } },
                        { id: 'layer-osm', type: 'raster', source: 'tile-osm', layout: { visibility: 'none' } }
                    ]
                },
                center: DEFAULT_CENTER,
                zoom: 16,
                pitch: 40,
                bearing: 0,
                maxPitch: 75,
                antialias: true
            });

            map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
            map.addControl(new maplibregl.ScaleControl({ maxWidth: 120, unit: 'metric' }), 'bottom-left');

            let is3DEnabled = true;
            const TERRAIN_EXAGGERATION = 1.8;

            function applyTerrain() {
                if (!map.getSource('terrain-dem')) return;
                try {
                    if (is3DEnabled) {
                        map.setTerrain({ source: 'terrain-dem', exaggeration: TERRAIN_EXAGGERATION });
                    } else {
                        map.setTerrain(null);
                    }
                } catch (err) {}
            }

            map.on('load', function () {
                applyTerrain();
            });

            map.on('mousemove', function (e) {
                const el = document.getElementById('mapCursorLatLng');
                if (el) el.textContent = `${e.lngLat.lat.toFixed(6)}, ${e.lngLat.lng.toFixed(6)}`;
            });
            map.on('zoom', function () {
                const el = document.getElementById('mapZoomVal');
                if (el) el.textContent = map.getZoom().toFixed(1);
            });
            map.on('pitch', function () {
                const el = document.getElementById('mapPitchVal');
                if (el) el.textContent = `${Math.round(map.getPitch())}°`;
            });

            function setTileMode(mode) {
                const layerByMode = {
                    satlabel: 'layer-hybrid',
                    sat: 'layer-esri',
                    street: 'layer-osm'
                };
                const activeLayer = layerByMode[mode] || layerByMode.satlabel;
                Object.values(layerByMode).forEach(layerId => {
                    if (map.getLayer(layerId)) {
                        map.setLayoutProperty(layerId, 'visibility', layerId === activeLayer ? 'visible' : 'none');
                    }
                });

                const buttons = {
                    satlabel: document.getElementById('btnTileSatLabel'),
                    sat: document.getElementById('btnTileSat'),
                    street: document.getElementById('btnTileStreet')
                };
                Object.entries(buttons).forEach(([key, btn]) => {
                    if (!btn) return;
                    btn.classList.toggle('btn-primary', key === mode);
                    btn.classList.toggle('btn-outline-secondary', key !== mode);
                    btn.classList.toggle('active', key === mode);
                });
            }
            document.getElementById('btnTileSatLabel')?.addEventListener('click', () => setTileMode('satlabel'));
            document.getElementById('btnTileSat')?.addEventListener('click', () => setTileMode('sat'));
            document.getElementById('btnTileStreet')?.addEventListener('click', () => setTileMode('street'));

            document.getElementById('btnMap3D')?.addEventListener('click', function () {
                is3DEnabled = !is3DEnabled;
                applyTerrain();
                map.easeTo({ pitch: is3DEnabled ? 40 : 0, duration: 500 });
                const lbl = document.getElementById('lblMap3D');
                if (lbl) lbl.textContent = is3DEnabled ? 'เปิด' : 'ปิด';
                this.classList.toggle('btn-dark', is3DEnabled);
                this.classList.toggle('btn-outline-dark', !is3DEnabled);
            });

            // ---------- Existing bins (draggable + auto save) ----------
            const binMarkers = [];

            function existingBinPopup(bin) {
                return `<strong>${escapeHtml(bin.bin_code)}</strong><br>
                        ${bin.user_name ? 'ผู้ใช้: ' + escapeHtml(bin.user_name) + '<br>' : ''}
                        พิกัด: ${bin.lat.toFixed(6)}, ${bin.lng.toFixed(6)}<br>
                        <span class="text-muted">ลากหมุดเพื่อย้ายตำแหน่ง (บันทึกอัตโนมัติ)</span>`;
            }

            EXISTING_BINS.forEach(bin => {
                const color = bin.status === 'active' ? '#2563eb' : '#64748b';
                const marker = new maplibregl.Marker({
                    element: createPinElement(color, bin.bin_code, false),
                    anchor: 'bottom',
                    draggable: true
                })
                    .setLngLat([bin.lng, bin.lat])
                    .setPopup(new maplibregl.Popup({ offset: 24 }).setHTML(existingBinPopup(bin)))
                    .addTo(map);

                binMarkers.push(marker);

                marker.on('dragend', async function () {
                    const pos = marker.getLngLat();
                    const pinEl = marker.getElement();
                    pinEl?.classList.add('is-saving');

                    try {
                        const response = await fetch(POSITION_URL_TEMPLATE.replace('__ID__', bin.id), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': CSRF_TOKEN
                            },
                            body: JSON.stringify({ latitude: pos.lat, longitude: pos.lng })
                        });
                        if (!response.ok) throw new Error('save failed');

                        bin.lat = pos.lat;
                        bin.lng = pos.lng;
                        marker.getPopup()?.setHTML(existingBinPopup(bin));
                        showToast('บันทึกตำแหน่ง ' + bin.bin_code + ' แล้ว');
                    } catch (err) {
                        marker.setLngLat([bin.lng, bin.lat]);
                        alert('บันทึกตำแหน่งไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
                    } finally {
                        pinEl?.classList.remove('is-saving');
                    }
                });
            });

            const chkShowBins = document.getElementById('chkShowBins');
            chkShowBins?.addEventListener('change', function () {
                binMarkers.forEach(marker => {
                    if (this.checked) {
                        marker.addTo(map);
                    } else {
                        marker.remove();
                    }
                });
            });

            // ---------- New bin draft marker ----------
            function currentBinLabel() {
                const selected = binCodeSelect && binCodeSelect.value ? binCodeSelect.value : '';
                return selected || 'ถังใหม่';
            }

            function updateInputs(lngLat) {
                if (latInput) latInput.value = lngLat.lat.toFixed(6);
                if (lngInput) lngInput.value = lngLat.lng.toFixed(6);
            }

            function draftPopupHtml() {
                const pos = draftMarker.getLngLat();
                return `<strong>${escapeHtml(currentBinLabel())}</strong><br>
                        พิกัด: ${pos.lat.toFixed(6)}, ${pos.lng.toFixed(6)}<br>
                        <span class="text-muted">คลิกบนแผนที่หรือลากหมุดเพื่อกำหนดตำแหน่ง</span>`;
            }

            const draftMarker = new maplibregl.Marker({
                element: createPinElement('#f59e0b', currentBinLabel(), true),
                anchor: 'bottom',
                draggable: true
            })
                .setLngLat(DEFAULT_CENTER)
                .addTo(map);

            // ต้องสร้าง draftMarker เสร็จก่อน จึงเรียก draftPopupHtml() (ซึ่งอ่าน draftMarker.getLngLat())
            draftMarker.setPopup(new maplibregl.Popup({ offset: 24 }).setHTML(draftPopupHtml()));

            function moveDraftTo(lngLat) {
                draftMarker.setLngLat(lngLat);
                updateInputs(lngLat);
                draftMarker.getPopup()?.setHTML(draftPopupHtml());
            }

            // ---------- Pin mode: ปักหมุดรูปถังขยะเพื่ออ่านค่า lat/lng ----------
            const btnPinMode = document.getElementById('btnPinMode');
            let isPinMode = false;

            function setPinMode(on) {
                isPinMode = !!on;
                if (btnPinMode) {
                    btnPinMode.classList.toggle('active', isPinMode);
                    btnPinMode.classList.toggle('btn-warning', isPinMode);
                    btnPinMode.classList.toggle('btn-outline-warning', !isPinMode);
                    btnPinMode.innerHTML = TRASH_BIN_SVG + ' ' + (isPinMode ? 'คลิกบนแผนที่เพื่อปักหมุด...' : 'ปักหมุดถังขยะ');
                }
                if (map.getCanvas()) {
                    map.getCanvas().style.cursor = isPinMode ? 'crosshair' : '';
                }
            }
            setPinMode(false);

            btnPinMode?.addEventListener('click', function () {
                setPinMode(!isPinMode);
                if (isPinMode) {
                    showToast('คลิกบนแผนที่เพื่อปักหมุดถังขยะ');
                }
            });

            map.on('click', function (e) {
                const target = e.originalEvent && e.originalEvent.target;
                if (target && target.closest && target.closest('.maplibregl-marker')) return;
                moveDraftTo(e.lngLat);
                if (isPinMode) {
                    setPinMode(false);
                    showToast(`ปักหมุดถังขยะที่ ${e.lngLat.lat.toFixed(6)}, ${e.lngLat.lng.toFixed(6)} แล้ว`);
                }
            });

            draftMarker.on('dragend', function () {
                moveDraftTo(draftMarker.getLngLat());
            });

            binCodeSelect?.addEventListener('change', function () {
                const labelEl = draftMarker.getElement()?.querySelector('.earth-pin-label');
                if (labelEl) labelEl.textContent = currentBinLabel();
                draftMarker.getPopup()?.setHTML(draftPopupHtml());
            });

            // กำหนดค่า lat/lng เริ่มต้นจากหมุดถ้าฟอร์มยังว่าง
            if (latInput && !latInput.value) {
                updateInputs(draftMarker.getLngLat());
            } else if (latInput && latInput.value && lngInput && lngInput.value) {
                const oldLatNum = parseFloat(latInput.value);
                const oldLngNum = parseFloat(lngInput.value);
                if (!Number.isNaN(oldLatNum) && !Number.isNaN(oldLngNum)) {
                    draftMarker.setLngLat([oldLngNum, oldLatNum]);
                    map.jumpTo({ center: [oldLngNum, oldLatNum], zoom: 16 });
                    updateInputs(draftMarker.getLngLat());
                    draftMarker.getPopup()?.setHTML(draftPopupHtml());
                }
            }

            // ---------- View controls (fullscreen / fit / reset / my location) ----------
            const shellEl = document.getElementById('binMapShell');
            const fsBtn = document.getElementById('btnMapFullscreen');

            function refreshMapSize() {
                if (!map) return;
                map.resize();
                setTimeout(() => map.resize(), 120);
                setTimeout(() => map.resize(), 350);
            }

            if (shellEl && typeof ResizeObserver !== 'undefined') {
                new ResizeObserver(function () {
                    requestAnimationFrame(() => map && map.resize());
                }).observe(shellEl);
            }

            function setShellFullscreen(on) {
                if (!shellEl) return;
                shellEl.classList.toggle('is-fullscreen', !!on);
                if (fsBtn) {
                    fsBtn.textContent = on ? '✕ ออกเต็มจอ' : '⛶ เต็มจอ';
                }
                refreshMapSize();
            }

            function handleFullscreenChange() {
                const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
                setShellFullscreen(fsEl === shellEl);
            }

            fsBtn?.addEventListener('click', function () {
                if (!shellEl) return;
                const fsEl = document.fullscreenElement || document.webkitFullscreenElement;
                const currentlyFullscreen = fsEl === shellEl || shellEl.classList.contains('is-fullscreen');

                if (currentlyFullscreen) {
                    if (fsEl === shellEl) {
                        try {
                            const exitFn = document.exitFullscreen || document.webkitExitFullscreen;
                            if (exitFn) exitFn.call(document);
                        } catch (err) {}
                    }
                    setShellFullscreen(false);
                    return;
                }

                // เปิด class ก่อนเพื่อให้แผนที่ขยายเต็มจอทันที (fallback กรณีเบราว์เซอร์ไม่รองรับ Fullscreen API)
                setShellFullscreen(true);

                try {
                    if (shellEl.requestFullscreen) {
                        const promise = shellEl.requestFullscreen();
                        if (promise && promise.catch) promise.catch(function () {});
                    } else if (shellEl.webkitRequestFullscreen) {
                        shellEl.webkitRequestFullscreen();
                    }
                } catch (err) {}
            });
            document.addEventListener('fullscreenchange', handleFullscreenChange);
            document.addEventListener('webkitfullscreenchange', handleFullscreenChange);
            window.addEventListener('resize', refreshMapSize);

            document.getElementById('btnMapFitAll')?.addEventListener('click', function () {
                if (EXISTING_BINS.length === 0) {
                    const draftPos = draftMarker.getLngLat();
                    map.flyTo({ center: [draftPos.lng, draftPos.lat], zoom: 17, pitch: is3DEnabled ? 40 : 0 });
                    return;
                }

                const bounds = new maplibregl.LngLatBounds();
                EXISTING_BINS.forEach(bin => bounds.extend([bin.lng, bin.lat]));
                const draftPos = draftMarker.getLngLat();
                bounds.extend([draftPos.lng, draftPos.lat]);

                map.fitBounds(bounds, {
                    padding: 50,
                    maxZoom: 18,
                    pitch: is3DEnabled ? 40 : 0
                });
            });

            document.getElementById('btnMapResetView')?.addEventListener('click', function () {
                map.flyTo({
                    center: DEFAULT_CENTER,
                    zoom: 16,
                    pitch: is3DEnabled ? 40 : 0,
                    bearing: 0
                });
            });

            let myLocationMarker = null;
            document.getElementById('btnMapMyLocation')?.addEventListener('click', function () {
                if (!navigator.geolocation) {
                    alert('เบราว์เซอร์ไม่รองรับ GPS');
                    return;
                }
                navigator.geolocation.getCurrentPosition(function (pos) {
                    const lat = pos.coords.latitude;
                    const lng = pos.coords.longitude;
                    map.flyTo({ center: [lng, lat], zoom: 17, pitch: is3DEnabled ? 40 : 0 });

                    if (myLocationMarker) {
                        myLocationMarker.remove();
                    }

                    const locEl = document.createElement('div');
                    locEl.style.cssText = 'width:18px;height:18px;border-radius:50%;background:#3b82f6;border:3px solid #ffffff;box-shadow:0 0 0 4px rgba(59,130,246,.35);';

                    myLocationMarker = new maplibregl.Marker({ element: locEl })
                        .setLngLat([lng, lat])
                        .setPopup(new maplibregl.Popup({ offset: 16 }).setHTML(
                            'คุณอยู่ที่นี่ (ความแม่นยำ ±' + Math.round(pos.coords.accuracy) + ' ม.)'
                        ))
                        .addTo(map);
                    myLocationMarker.togglePopup();
                }, function (err) {
                    alert('ไม่สามารถระบุตำแหน่งได้: ' + err.message);
                }, { enableHighAccuracy: true, timeout: 10000 });
            });

            // ---------- Place / bin search ----------
            async function performPlaceSearch(query) {
                const q = (query || '').trim();
                const box = document.getElementById('mapSearchResults');
                if (!box) return;
                if (!q) {
                    box.classList.remove('show');
                    return;
                }

                const results = [];
                EXISTING_BINS.forEach(bin => {
                    const haystack = `${bin.bin_code} ${bin.user_name || ''}`.toLowerCase();
                    if (haystack.includes(q.toLowerCase())) {
                        results.push({
                            label: '🗑️ ' + bin.bin_code + (bin.user_name ? ' - ' + bin.user_name : ''),
                            lng: bin.lng,
                            lat: bin.lat,
                            zoom: 18
                        });
                    }
                });

                try {
                    const url = `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=th&q=${encodeURIComponent(q)}`;
                    const res = await fetch(url, { headers: { 'Accept-Language': 'th,en' } });
                    const places = await res.json();
                    (places || []).forEach(p => {
                        results.push({
                            label: '📍 ' + p.display_name,
                            lng: parseFloat(p.lon),
                            lat: parseFloat(p.lat),
                            zoom: 16.5
                        });
                    });
                } catch (err) {}

                if (results.length === 0) {
                    box.innerHTML = `<div class="map-search-item text-muted">ไม่พบผลลัพธ์สำหรับ "${escapeHtml(q)}"</div>`;
                } else {
                    box.innerHTML = results.map((r, idx) =>
                        `<div class="map-search-item" data-idx="${idx}">${escapeHtml(r.label)}</div>`
                    ).join('');
                    box.querySelectorAll('.map-search-item[data-idx]').forEach(el => {
                        el.addEventListener('click', () => {
                            const item = results[parseInt(el.dataset.idx, 10)];
                            if (!item) return;
                            map.flyTo({
                                center: [item.lng, item.lat],
                                zoom: item.zoom,
                                pitch: is3DEnabled ? 40 : 0
                            });
                            box.classList.remove('show');
                        });
                    });
                }
                box.classList.add('show');
            }

            const mapSearchInput = document.getElementById('mapPlaceSearch');
            document.getElementById('btnMapPlaceSearch')?.addEventListener('click', function () {
                performPlaceSearch(mapSearchInput ? mapSearchInput.value : '');
            });
            mapSearchInput?.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    performPlaceSearch(this.value);
                }
            });
        })();
    </script>
@endsection
