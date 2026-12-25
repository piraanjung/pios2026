@extends('layouts.admin1')

@php
    $curModule = $module ?? 'water';
    $modTitle = $moduleInfo['title'] ?? 'ระบบประปาและแหล่งน้ำอัจฉริยะ';
    $modSub = $moduleInfo['subtitle'] ?? 'แผนที่ 3 มิติพร้อมเครื่องมือวางจุด ลากเส้น และวิเคราะห์ความสูงภูมิประเทศ (No API Key)';
    $modIcon = $moduleInfo['icon'] ?? '💧';
    $modBadge = $moduleInfo['badge'] ?? 'ระบบประปา';

    $palettes = [
        'elec' => [
            'lines' => [
                ['kind' => 'wireLow',   'level' => 'sub',  'color' => '#eab308', 'weight' => 4,   'label' => 'สายไฟแรงต่ำ (LV)'],
                ['kind' => 'wireHigh',  'level' => 'main', 'color' => '#ef4444', 'weight' => 5,   'label' => 'สายไฟแรงสูง (HV)'],
                ['kind' => 'wireUnder', 'level' => 'raw',  'color' => '#a855f7', 'weight' => 4,   'label' => 'สายโซลาร์ / ใต้ดิน'],
            ],
            'icons' => [
                ['type' => 'concrete_pole', 'prefix' => 'EP', 'color' => '#eab308', 'emoji' => '💡', 'label' => 'เสาไฟคอนกรีต 8ม.'],
                ['type' => 'steel_pole',    'prefix' => 'ST', 'color' => '#f59e0b', 'emoji' => '🔦', 'label' => 'เสาไฟเหล็กกิ่งเดี่ยว'],
                ['type' => 'led_lamp',      'prefix' => 'LD', 'color' => '#38bdf8', 'emoji' => '🌞', 'label' => 'โคมไฟถนน LED'],
                ['type' => 'solar_lamp',    'prefix' => 'SL', 'color' => '#10b981', 'emoji' => '☀️', 'label' => 'โคมไฟโซลาร์เซลล์'],
                ['type' => 'transformer',   'prefix' => 'TR', 'color' => '#ef4444', 'emoji' => '⚡', 'label' => 'หม้อแปลงไฟฟ้า'],
                ['type' => 'mdb_box',       'prefix' => 'MB', 'color' => '#6366f1', 'emoji' => '🔌', 'label' => 'ตู้ควบคุมไฟ (MDB)'],
            ],
            'lineLayerLabel' => '⚡ แนวสายไฟฟ้าในระบบ',
            'itemLayerLabel' => '💡 หมุดเสาไฟ / อุปกรณ์ไฟฟ้า',
        ],
        'water' => [
            'lines' => [
                ['kind' => 'pipeRaw',  'level' => 'raw',  'color' => '#b45309', 'weight' => 5,   'label' => 'ท่อน้ำดิบ'],
                ['kind' => 'pipeMain', 'level' => 'main', 'color' => '#2563eb', 'weight' => 5.5, 'label' => 'ท่อเมนประปา'],
                ['kind' => 'pipeSub',  'level' => 'sub',  'color' => '#06b6d4', 'weight' => 3.5, 'label' => 'ท่อแยก/ท่อย่อย'],
            ],
            'icons' => [
                ['type' => 'plant',         'prefix' => 'WTP', 'color' => '#db2777', 'emoji' => '🏭', 'label' => 'โรงผลิตน้ำประปา'],
                ['type' => 'pump_raw',      'prefix' => 'PMP', 'color' => '#7c3aed', 'emoji' => '⚙️', 'label' => 'โรงสูบน้ำดิบ'],
                ['type' => 'floating_pump', 'prefix' => 'FLT', 'color' => '#ec4899', 'emoji' => '🛟', 'label' => 'แพลอยสูบน้ำดิบ'],
                ['type' => 'house',         'prefix' => 'HSE', 'color' => '#ea580c', 'emoji' => '🏠', 'label' => 'บ้านผู้ใช้น้ำ'],
                ['type' => 'meter',         'prefix' => 'MTR', 'color' => '#0284c7', 'emoji' => '⏲️', 'label' => 'มิเตอร์น้ำ'],
                ['type' => 'elec_meter',    'prefix' => 'EM',  'color' => '#f59e0b', 'emoji' => '⚡', 'label' => 'มิเตอร์ไฟฟ้า', 'iconHtml' => '<svg viewBox="0 0 24 28" width="15" height="18" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align:-3px;margin-right:2px;"><path d="M12 1C6.477 1 2 5.477 2 11c0 7.1 10 16 10 16s10-8.9 10-16c0-5.523-4.477-10-10-10z" fill="#f59e0b" stroke="#ffffff" stroke-width="1.8"/><path d="M13.2 5.5L8.2 12.2h3.6l-1 5.3 5-6.7h-3.6l1-5.3z" fill="#ffffff"/></svg>'],
                ['type' => 'valve',         'prefix' => 'VLV', 'color' => '#0f766e', 'emoji' => '⋈',  'label' => 'วาล์วเปิดปิดน้ำ'],
                ['type' => 'hydrant',       'prefix' => 'HYD', 'color' => '#dc2626', 'emoji' => '🧯', 'label' => 'ท่อดับเพลิง'],
                ['type' => 'drain',         'prefix' => 'DRN', 'color' => '#475569', 'emoji' => '⬇️', 'label' => 'จุดเดนน้ำทิ้ง'],
            ],
            'lineLayerLabel' => '🔵 แนวท่อในระบบประปา',
            'itemLayerLabel' => '💧 หมุดมิเตอร์ / อุปกรณ์ประปา',
        ],
        'road' => [
            'lines' => [
                ['kind' => 'roadConcrete', 'level' => 'main', 'color' => '#94a3b8', 'weight' => 5.5, 'label' => 'ถนนคอนกรีต (คสล.)'],
                ['kind' => 'roadAsphalt',  'level' => 'raw',  'color' => '#475569', 'weight' => 5.5, 'label' => 'ถนนลาดยาง'],
                ['kind' => 'roadWalk',     'level' => 'sub',  'color' => '#f59e0b', 'weight' => 4,   'label' => 'ทางเท้า / ซอย'],
                ['kind' => 'roadDrain',    'level' => 'sub',  'color' => '#06b6d4', 'weight' => 4,   'label' => 'ท่อ/รางระบายน้ำ'],
            ],
            'icons' => [
                ['type' => 'road_point',    'prefix' => 'RD', 'color' => '#64748b', 'emoji' => '🛣️', 'label' => 'จุดสำรวจถนน'],
                ['type' => 'bridge',        'prefix' => 'BR', 'color' => '#0ea5e9', 'emoji' => '🌉', 'label' => 'สะพาน / ท่อลอด'],
                ['type' => 'road_fault',    'prefix' => 'RF', 'color' => '#ef4444', 'emoji' => '🚧', 'label' => 'จุดชำรุด / หลุมบ่อ'],
                ['type' => 'traffic_light', 'prefix' => 'TF', 'color' => '#f59e0b', 'emoji' => '🚦', 'label' => 'สัญญาณไฟ / ป้าย'],
                ['type' => 'manhole',       'prefix' => 'MH', 'color' => '#0284c7', 'emoji' => '🕳️', 'label' => 'บ่อพักระบายน้ำ'],
                ['type' => 'uturn',         'prefix' => 'UT', 'color' => '#10b981', 'emoji' => '🔄', 'label' => 'จุดกลับรถ / ทางแยก'],
            ],
            'lineLayerLabel' => '🛣️ แนวถนน / ท่อระบายน้ำ',
            'itemLayerLabel' => '🚧 หมุดสำรวจถนน / สะพาน',
        ],
        'bldg' => [
            'lines' => [
                ['kind' => 'bldgFence',  'level' => 'main', 'color' => '#8b5cf6', 'weight' => 4.5, 'label' => 'แนวขอบเขตพื้นที่ / รั้ว'],
                ['kind' => 'bldgAccess', 'level' => 'sub',  'color' => '#10b981', 'weight' => 4,   'label' => 'ทางเข้า-ออกอาคาร'],
            ],
            'icons' => [
                ['type' => 'office',       'prefix' => 'BD', 'color' => '#8b5cf6', 'emoji' => '🏛️', 'label' => 'อาคารสำนักงาน อปท.'],
                ['type' => 'school',       'prefix' => 'SC', 'color' => '#3b82f6', 'emoji' => '🏫', 'label' => 'ศูนย์พัฒนาเด็กเล็ก / รร.'],
                ['type' => 'clinic',       'prefix' => 'HC', 'color' => '#ef4444', 'emoji' => '🏥', 'label' => 'รพ.สต. / สาธารณสุข'],
                ['type' => 'park',         'prefix' => 'PK', 'color' => '#10b981', 'emoji' => '🏞️', 'label' => 'สวนสาธารณะ / ลานกีฬา'],
                ['type' => 'fire_station', 'prefix' => 'FS', 'color' => '#f97316', 'emoji' => '🚒', 'label' => 'สถานีดับเพลิง / กู้ภัย'],
                ['type' => 'community',    'prefix' => 'CM', 'color' => '#eab308', 'emoji' => '🏪', 'label' => 'ตลาด / ศาลาประชาคม'],
            ],
            'lineLayerLabel' => '📐 แนวเขตอาคาร / ทางเข้า',
            'itemLayerLabel' => '🏢 หมุดอาคาร / สิ่งปลูกสร้าง',
        ],
    ];

    $activePalette = $palettes[$curModule] ?? $palettes['water'];
    $defaultLine = $activePalette['lines'][0];

    $orgLatVal = is_array($orgInfos) ? ($orgInfos['lat'] ?? null) : null;
    $orgLngVal = is_array($orgInfos) ? ($orgInfos['lng'] ?? ($orgInfos['long'] ?? null)) : null;
    $orgLat = !empty($orgLatVal) ? (float) $orgLatVal : (float) ($config->center_lat ?? 13.690000);
    $orgLng = !empty($orgLngVal) ? (float) $orgLngVal : (float) ($config->center_lng ?? 101.200000);
@endphp

@section('nav-header', 'ผังเมือง & สาธารณูปโภค')
@section('nav-main', $modTitle . ' (3D GIS)')
@section('nav-topic')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="font-weight-bolder mb-0 text-dark">
                <span class="me-1">{{ $modIcon }}</span> {{ $modTitle }} <span class="badge bg-dark text-info ms-1 text-xxs">3D Earth Mode</span>
            </h5>
            <p class="text-xs text-muted mb-0">{{ $modSub }}</p>
        </div>
        <div class="d-flex align-items-center gap-1 flex-wrap">
            <div class="btn-group btn-group-sm me-1">
                <a href="{{ route('smart_utility.elec') }}" class="btn btn-xs {{ $curModule === 'elec' ? 'btn-warning text-dark' : 'btn-outline-secondary' }} mb-0">💡 ไฟฟ้า</a>
                <a href="{{ route('smart_utility.water') }}" class="btn btn-xs {{ $curModule === 'water' ? 'btn-info text-white' : 'btn-outline-secondary' }} mb-0">💧 ประปา</a>
                <a href="{{ route('smart_utility.road') }}" class="btn btn-xs {{ $curModule === 'road' ? 'btn-dark text-white' : 'btn-outline-secondary' }} mb-0">🛣️ ถนน</a>
                <a href="{{ route('smart_utility.bldg') }}" class="btn btn-xs {{ $curModule === 'bldg' ? 'btn-primary text-white' : 'btn-outline-secondary' }} mb-0">🏢 อาคาร</a>
            </div>
            <a href="{{ route('smart_utility.' . $curModule, ['mode' => '2d']) }}" class="btn btn-xs btn-outline-primary mb-0 shadow-sm">
                <i class="fas fa-map me-1"></i> โหมด 2D เดิม
            </a>
            <a href="{{ route('smart_utility.reports') }}" class="btn btn-xs btn-outline-secondary mb-0">
                <i class="fas fa-chart-pie me-1"></i> รายงาน
            </a>
        </div>
    </div>
@endsection

@section('styles')
    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css" />
    <style>
        .earth-wrapper {
            position: relative;
            width: 100%;
            height: calc(100vh - 190px);
            min-height: 750px;
            border-radius: 16px;
            overflow: hidden;
            background: #0b1120;
            box-shadow: 0 14px 38px rgba(15, 23, 42, 0.28);
            border: 1px solid rgba(51, 65, 85, 0.6);
        }

        .earth-wrapper:fullscreen,
        .earth-wrapper.is-fullscreen {
            border-radius: 0;
            height: 100vh !important;
            width: 100vw !important;
        }
        .earth-wrapper.is-fullscreen {
            position: fixed;
            inset: 0;
            z-index: 2000;
            min-height: 100vh;
        }
        body.earth-fullscreen-active {
            overflow: hidden;
        }

        .ge-route-dialog {
            position: absolute;
            inset: 0;
            z-index: 60;
            display: none;
            align-items: center;
            justify-content: center;
            background: rgba(2, 6, 23, 0.6);
        }
        .ge-route-dialog.show {
            display: flex;
        }
        .ge-route-dialog-card {
            width: min(430px, 92%);
            padding: 16px;
            pointer-events: auto;
        }

        #earthMap {
            width: 100%;
            height: 100%;
        }

        /* Google Earth Dark Glass HUD */
        .ge-glass {
            background: rgba(20, 24, 33, 0.90);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            color: #f1f5f9;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.45);
        }

        /* Single stacked container for Row 1 (Controls) + Row 2 (Palette) — prevents ANY overlap */
        .ge-hud-top-stack {
            position: absolute;
            top: 10px;
            left: 12px;
            right: 12px;
            z-index: 22;
            display: flex;
            flex-direction: column;
            gap: 8px;
            pointer-events: none;
        }

        .ge-top-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            pointer-events: none;
        }

        .ge-top-left,
        .ge-top-right {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            pointer-events: auto;
        }

        .ge-search-box {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            min-width: 240px;
            max-width: 340px;
        }

        .ge-search-box input {
            background: transparent;
            border: none;
            color: #fff;
            font-size: 12.5px;
            width: 100%;
            outline: none;
        }

        .ge-search-box input::placeholder {
            color: #94a3b8;
        }

        .ge-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px;
            padding: 4px 6px;
        }

        .ge-btn {
            background: rgba(30, 41, 59, 0.88);
            color: #e2e8f0;
            border: 1px solid rgba(148, 163, 184, 0.2);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .ge-btn:hover {
            background: rgba(51, 65, 85, 0.95);
            color: #fff;
        }

        .ge-btn.active {
            background: #2563eb;
            color: #ffffff;
            border-color: #60a5fa;
        }

        .ge-btn.active-measure {
            background: #f59e0b;
            color: #0f172a;
            border-color: #fde68a;
            box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.35);
        }

        /* Row 2 inside stack: Module Drawing & Icon Palette Bar */
        .ge-palette-bar {
            pointer-events: auto;
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            overflow-x: auto;
            scrollbar-width: thin;
            width: 100%;
        }

        .ge-palette-bar::-webkit-scrollbar {
            height: 4px;
        }
        .ge-palette-bar::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.35);
            border-radius: 4px;
        }
        .ge-pal-divider {
            width: 1px;
            height: 22px;
            background: rgba(148, 163, 184, 0.25);
            flex-shrink: 0;
            margin: 0 2px;
        }
        .ge-pal-btn {
            background: rgba(30, 41, 59, 0.88);
            color: #e2e8f0;
            border: 1px solid rgba(148, 163, 184, 0.22);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.14s ease;
        }
        .ge-pal-btn:hover {
            background: rgba(51, 65, 85, 0.95);
            color: #fff;
            border-color: rgba(148, 163, 184, 0.45);
        }
        .ge-pal-btn.active {
            background: #60a5fa;
            color: #0f172a;
            border-color: #93c5fd;
            box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.35);
        }
        .ge-line-swatch {
            display: inline-block;
            width: 18px;
            height: 4px;
            border-radius: 3px;
            flex-shrink: 0;
        }

        /* Custom Asset Marker on 3D Map */
        .ge-water-pin {
            display: flex;
            flex-direction: column;
            align-items: center;
            cursor: pointer;
            user-select: none;
            transition: transform 0.12s ease;
        }
        .ge-water-pin:hover {
            transform: scale(1.14) translateY(-2px);
            z-index: 50;
        }
        .ge-water-pin-badge {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            border: 2px solid #ffffff;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.45);
            color: #ffffff;
        }
        .ge-water-pin-label {
            margin-top: 2px;
            background: rgba(15, 23, 42, 0.86);
            color: #f8fafc;
            font-size: 10.5px;
            font-weight: 600;
            padding: 1px 6px;
            border-radius: 4px;
            border: 1px solid rgba(148, 163, 184, 0.3);
            white-space: nowrap;
            max-width: 135px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ge-water-pin.is-dragging .ge-water-pin-badge {
            box-shadow: 0 0 0 4px rgba(250, 204, 21, 0.75), 0 6px 14px rgba(0, 0, 0, 0.6);
            transform: scale(1.15);
        }
        .ge-water-pin-svg {
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 3px 6px rgba(0, 0, 0, 0.45));
        }
        .ge-water-pin.is-dragging .ge-water-pin-svg {
            filter: drop-shadow(0 0 6px rgba(250, 204, 21, 0.95));
            transform: scale(1.15);
        }

        /* Side Floating Cards — top value updated automatically below geHudTopStack */
        .ge-measure-panel {
            position: absolute;
            top: 120px;
            right: 14px;
            width: 350px;
            max-width: calc(100% - 28px);
            z-index: 20;
            padding: 13px;
            display: none;
        }
        .ge-measure-panel.show {
            display: block;
        }

        .ge-layer-panel {
            position: absolute;
            top: 120px;
            left: 14px;
            width: 280px;
            z-index: 20;
            padding: 12px 14px;
            display: none;
        }
        .ge-layer-panel.show {
            display: block;
        }

        .ge-stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px;
            margin: 8px 0;
        }
        .ge-stat-item {
            background: rgba(15, 23, 42, 0.65);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 8px;
            padding: 7px 10px;
        }
        .ge-stat-label {
            font-size: 11px;
            color: #94a3b8;
            display: block;
        }
        .ge-stat-value {
            font-size: 15px;
            font-weight: 700;
            color: #38bdf8;
        }
        .ge-chart-wrap {
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 10px;
            padding: 10px;
            margin-top: 8px;
            height: 185px;
            position: relative;
        }

        /* Bottom HUD Status Bar */
        .ge-bottom-bar {
            position: absolute;
            bottom: 12px;
            left: 14px;
            right: 14px;
            z-index: 19;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
            pointer-events: none;
        }
        .ge-bottom-pill {
            pointer-events: auto;
            padding: 6px 12px;
            font-size: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        /* Search Dropdown */
        .ge-search-results {
            position: absolute;
            top: 44px;
            left: 0;
            width: 100%;
            max-height: 260px;
            overflow-y: auto;
            z-index: 35;
            display: none;
            padding: 6px;
        }
        .ge-search-results.show {
            display: block;
        }
        .ge-search-item {
            padding: 8px 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12.5px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
        }
        .ge-search-item:hover {
            background: rgba(59, 130, 246, 0.25);
        }

        /* Live Pre-Click Distance Tooltip */
        .ge-preview-tooltip {
            position: absolute;
            z-index: 30;
            pointer-events: none;
            display: none;
            background: rgba(113, 75, 18, 0.94);
            color: #fef3c7;
            border: 1px solid rgba(250, 204, 21, 0.7);
            border-radius: 7px;
            padding: 4px 10px;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.25;
            white-space: nowrap;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.48);
        }
        .ge-preview-tooltip small {
            display: block;
            font-size: 10.5px;
            font-weight: 500;
            color: #fde68a;
            opacity: 0.92;
        }

        .maplibregl-ctrl-bottom-right {
            bottom: 52px !important;
            right: 14px !important;
        }
        .maplibregl-popup-content {
            border-radius: 10px;
            padding: 10px 12px;
            color: #0f172a;
            font-size: 12.5px;
        }

        /* Interactive Pipe Edit Vertices & Midpoints */
        .ge-edit-vertex {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #ffffff;
            border: 3px solid #f59e0b;
            color: #0f172a;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: grab;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.55);
            user-select: none;
        }
        .ge-edit-vertex.is-selected {
            background: #ef4444;
            border-color: #ffffff;
            color: #ffffff;
            transform: scale(1.18);
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.4);
        }
        .ge-edit-midpoint {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: rgba(56, 189, 248, 0.92);
            border: 2px solid #ffffff;
            color: #0f172a;
            font-size: 12px;
            font-weight: 800;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
            opacity: 0.85;
        }
        .ge-edit-midpoint:hover {
            opacity: 1;
            transform: scale(1.15);
        }
        .ge-ticket-pin {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(220, 38, 38, 0.95);
            border: 2px solid #fef08a;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 0 12px rgba(239, 68, 68, 0.85);
            animation: gePulse 1.2s infinite;
        }
        .ge-pipe-size-select {
            background: rgba(30, 41, 59, 0.9);
            color: #f8fafc;
            border: 1px solid rgba(148, 163, 184, 0.4);
            border-radius: 8px;
            font-size: 12px;
            padding: 4px 8px;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .earth-wrapper {
                height: calc(100vh - 150px);
                min-height: 580px;
            }
            .ge-search-box {
                min-width: 190px;
                max-width: 100%;
                width: 100%;
            }
            .ge-measure-panel {
                width: calc(100% - 28px);
                top: auto !important;
                bottom: 58px;
            }
        }
    </style>
@endsection

@section('content')
<div class="container-fluid py-2 px-3">
    <div class="earth-wrapper" id="earthWrapper">
        <div id="earthMap"></div>
        <div id="gePreviewTooltip" class="ge-preview-tooltip"></div>

        <!-- Stacked Top HUD (Row 1: Search + Controls | Row 2: Module Palette) -->
        <div class="ge-hud-top-stack" id="geHudTopStack">
            <div class="ge-top-row">
                <!-- Search + Quick Jumps -->
                <div class="ge-top-left position-relative">
                    <div class="ge-glass ge-search-box">
                        <i class="fas fa-search text-info"></i>
                        <input type="text" id="geSearchInput" placeholder="ค้นหาสถานที่, หมู่บ้าน, รหัสจุด/เส้น..." autocomplete="off">
                        <button type="button" class="btn btn-xs btn-primary mb-0 py-1 px-2" id="btnGeSearch">ค้นหา</button>
                    </div>

                    <div class="ge-glass ge-search-results" id="geSearchResults"></div>

                    <div class="ge-glass ge-toolbar">
                        <button type="button" class="ge-btn" id="btnJumpOrg" title="ไปตำแหน่ง อปท. ในฐานข้อมูล">📍 อปท.</button>
                        @if($curModule === 'water')
                            <button type="button" class="ge-btn" id="btnJumpSample" title="ดูตัวอย่างพื้นที่บ้านห้องแซง อ.เลิงนกทา">🏡 ตัวอย่างบ้านห้องแซง</button>
                            @if(count($stations ?? []) > 0)
                                <select id="geStationJump" class="form-select form-select-sm bg-dark text-white border-secondary text-xs py-1" style="width: auto; max-width: 155px;">
                                    <option value="">🏭 สถานีน้ำ ({{ count($stations) }})</option>
                                    @foreach($stations as $st)
                                        <option value="{{ $st->id }}" data-lat="{{ $st->lat }}" data-lng="{{ $st->lng }}">
                                            {{ $st->name }} ({{ $st->code }})
                                        </option>
                                    @endforeach
                                </select>
                            @endif
                        @endif
                    </div>
                </div>

                <!-- Map Controls -->
                <div class="ge-top-right">
                    <div class="ge-glass ge-toolbar">
                        <button type="button" class="ge-btn active-measure" id="btnToggleMeasure" title="เปิด/ปิดแผงวัดระยะและกราฟความสูง">
                            📏 กราฟความสูง
                        </button>
                        <button type="button" class="ge-btn" id="btnMeasureUndo" title="ย้อนกลับ (Undo)">↩️ ย้อน</button>
                        <button type="button" class="ge-btn" id="btnMeasureRedo" title="ทำซ้ำ (Redo)">↪️ ทำซ้ำ</button>
                        <button type="button" class="ge-btn" id="btnMeasureClear" title="ล้างเส้นที่กำลังวาด">🗑️ ล้างเส้น</button>
                        <button type="button" class="ge-btn" id="btnToggle3D" title="สลับ 3D ภูมิประเทศ / 2D">🏔️ 3D: <span id="lbl3dState">เปิด</span></button>
                        <button type="button" class="ge-btn" id="btnCycleTile" title="สลับภาพดาวเทียม Google Hybrid / Esri / ถนน">🛰️ <span id="lblTileName">ดาวเทียม + ชื่อ</span></button>
                        <button type="button" class="ge-btn" id="btnToggleLayers" title="เปิด/ปิดชั้นข้อมูลบนแผนที่">🗂️ เลเยอร์</button>
                        <button type="button" class="ge-btn" id="btnGeFullscreen" title="ขยายเต็มหน้าจอ">⛶ เต็มจอ</button>
                    </div>
                </div>
            </div>

            <!-- Row 2: Module-Specific Unified Tool Palette -->
            <div class="ge-glass ge-palette-bar" id="gePaletteBar">
                <button type="button" class="ge-pal-btn" data-tool="select" title="เลือก, ดูข้อมูล, ลากย้ายตำแหน่งไอคอน">
                    👆 เลือก/ย้าย
                </button>
                <div class="ge-pal-divider"></div>

                @foreach($activePalette['lines'] as $idx => $ln)
                    <button type="button"
                        class="ge-pal-btn {{ $idx === 0 ? 'active' : '' }}"
                        data-tool="line"
                        data-kind="{{ $ln['kind'] }}"
                        data-level="{{ $ln['level'] }}"
                        data-color="{{ $ln['color'] }}"
                        data-weight="{{ $ln['weight'] }}"
                        data-label="{{ $ln['label'] }}">
                        <span class="ge-line-swatch" style="background:{{ $ln['color'] }};"></span> {{ $ln['label'] }}
                    </button>
                @endforeach

                @if($curModule === 'water')
                    <select id="activePipeSizeSelect" class="ge-pipe-size-select" title="เลือกขนาดท่อ (รูปแบบเส้นประจะเปลี่ยนตามขนาด)"></select>
                    <button type="button" class="ge-pal-btn" id="btnOpenPipeSizeModal" data-tool="config_pipe_size" title="ตั้งค่าขนาดท่อและรูปแบบเส้นประ">
                        ⚙️ ขนาด/เส้นประ
                    </button>
                @endif

                <div class="ge-pal-divider"></div>

                @foreach($activePalette['icons'] as $ic)
                    <button type="button"
                        class="ge-pal-btn"
                        data-tool="icon"
                        data-icon-type="{{ $ic['type'] }}"
                        data-prefix="{{ $ic['prefix'] }}"
                        data-color="{{ $ic['color'] }}"
                        data-emoji="{{ $ic['emoji'] }}"
                        data-label="{{ $ic['label'] }}">
                        {!! $ic['iconHtml'] ?? e($ic['emoji']) !!} {{ $ic['label'] }}
                    </button>
                @endforeach
            </div>
        </div>

        <!-- Layer Control Panel (Left) -->
        <div class="ge-glass ge-layer-panel" id="geLayerPanel">
            <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom border-secondary">
                <span class="text-xs font-weight-bold text-info"><i class="fas fa-layer-group me-1"></i> ชั้นข้อมูล ({{ $modBadge }})</span>
                <button type="button" class="btn-close btn-close-white btn-xs" id="btnCloseLayerPanel"></button>
            </div>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="chkTerrain3d" checked>
                <label class="form-check-label text-xs" for="chkTerrain3d">🏔️ ความสูงภูมิประเทศ 3D (DEM)</label>
            </div>
            <div class="mb-2">
                <label class="text-xs text-muted d-flex justify-content-between">
                    <span>ความนูนภูมิประเทศ (Exaggeration)</span>
                    <b id="lblExag" class="text-white">2.5x</b>
                </label>
                <input type="range" class="form-range" id="rangeExag" min="1" max="5" step="0.5" value="2.5">
            </div>
            <hr class="border-secondary my-2">
            @if($curModule === 'water')
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="stations" id="chkLyrStations" checked>
                    <label class="form-check-label text-xs" for="chkLyrStations">🏭 โรงผลิตน้ำ (<span id="cntStations">0</span>)</label>
                </div>
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="nodes" id="chkLyrNodes" checked>
                    <label class="form-check-label text-xs" for="chkLyrNodes">🔀 ประตูน้ำ/จุดแยก (<span id="cntNodes">0</span>)</label>
                </div>
            @endif
            <div class="form-check form-switch mb-1">
                <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="pipes" id="chkLyrPipes" checked>
                <label class="form-check-label text-xs" for="chkLyrPipes">{{ $activePalette['lineLayerLabel'] }} (<span id="cntPipes">0</span>)</label>
            </div>
            <div class="form-check form-switch mb-1">
                <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="pipe_labels" id="chkLyrPipeLabels" checked>
                <label class="form-check-label text-xs" for="chkLyrPipeLabels">🏷️ ชื่อเส้นท่อตามแนว</label>
            </div>
            <div class="form-check form-switch mb-1">
                <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="items" id="chkLyrItems" checked>
                <label class="form-check-label text-xs" for="chkLyrItems">{{ $activePalette['itemLayerLabel'] }} (<span id="cntItems">0</span>)</label>
            </div>
            <div class="form-check form-switch mb-1">
                <input class="form-check-input ge-layer-chk" type="checkbox" data-layer="zones" id="chkLyrZones" checked>
                <label class="form-check-label text-xs" for="chkLyrZones">⬡ พื้นที่ / โซน (<span id="cntZones">0</span>)</label>
            </div>
            @if($curModule === 'water')
                <hr class="border-secondary my-2">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-xs font-weight-bold text-info">📏 คู่มือขนาดท่อ (เส้นประ)</span>
                    <button type="button" class="btn btn-xs btn-outline-info py-0 px-1 mb-0" onclick="openPipeSizeConfigModal()">ตั้งค่า</button>
                </div>
                <div id="pipeSizeLegend" class="d-flex flex-column gap-1" style="max-height: 170px; overflow-y: auto;"></div>
            @endif
            <hr class="border-secondary my-2">
            <div class="text-xs text-muted">
                💡 กด <b>คลิกขวา + ลากเมาส์</b> หรือ <b>Ctrl + ลาก</b> เพื่อเอียงมุมมอง 3D และหมุนทิศทาง
            </div>
        </div>

        <!-- Measure + Elevation Profile Card (Right) -->
        <div class="ge-glass ge-measure-panel show" id="geMeasurePanel">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="font-weight-bold text-sm text-white">
                    📏 วัดระยะ & ความสูง
                    <span class="badge ms-1 text-xxs" id="activeDrawBadge" style="background:{{ $defaultLine['color'] }};">{{ $defaultLine['label'] }}</span>
                </span>
                <button type="button" class="btn btn-xs btn-outline-light mb-0 py-0 px-2" id="btnMinimizeMeasure" title="ซ่อน/เปิดหน้าต่างวัด">
                    <i class="fas fa-minus"></i>
                </button>
            </div>
            <p class="text-xs text-muted mb-2" id="measureHintText">
                คลิกจุดบนแผนที่เพื่อลากเส้น [{{ $defaultLine['label'] }}] (ดับเบิลคลิกหรือกดบันทึกเพื่อจบเส้น)
            </p>

            <!-- Pipe Edit Mode Controls (แสดงเมื่อกดปุ่มแก้ไขเส้นท่อ) -->
            <div id="pipeEditBanner" class="p-2 rounded mb-2 d-none" style="background: rgba(245, 158, 11, 0.16); border: 1px solid rgba(245, 158, 11, 0.55);">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-xs font-weight-bold text-warning">✏️ กำลังแก้ไขเส้นท่อ</span>
                    <button type="button" class="btn btn-xs btn-outline-light py-0 px-2 mb-0" onclick="cancelEditPipeShape()">ยกเลิก</button>
                </div>
                <div class="mb-1">
                    <input type="text" id="editPipeNameInput" class="form-control form-control-sm bg-dark text-white border-secondary" placeholder="ชื่อเส้นท่อ">
                </div>
                <div class="row g-1 mb-1">
                    <div class="col-6">
                        <select id="editPipeKindSelect" class="form-select form-select-sm bg-dark text-white border-secondary text-xs">
                            @foreach($activePalette['lines'] as $ln)
                                <option value="{{ $ln['kind'] }}">{{ $ln['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <select id="editPipeSizeSelect" class="form-select form-select-sm bg-dark text-white border-secondary text-xs"></select>
                    </div>
                </div>
                <div id="selectedVertexBox" class="text-xs text-light d-flex justify-content-between align-items-center mt-1">
                    <span>คลิกจุดสีเหลืองเพื่อเลือก/ลบ หรือลากย้าย หรือกด + เพื่อแทรกจุด</span>
                </div>
            </div>

            <div class="ge-stat-grid">
                <div class="ge-stat-item">
                    <span class="ge-stat-label">ความยาวรวม (Length)</span>
                    <span class="ge-stat-value" id="statTotalLength">0.00 m</span>
                </div>
                <div class="ge-stat-item">
                    <span class="ge-stat-label">จุดยอด (Nodes)</span>
                    <span class="ge-stat-value text-warning" id="statPointCount">0 จุด</span>
                </div>
                <div class="ge-stat-item">
                    <span class="ge-stat-label">ระดับต่ำสุด – สูงสุด (MSL)</span>
                    <span class="ge-stat-value text-info" id="statMinMaxElev">-</span>
                </div>
                <div class="ge-stat-item">
                    <span class="ge-stat-label">ความต่างระดับ / ความชัน</span>
                    <span class="ge-stat-value text-success" id="statElevDiff">-</span>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-1">
                <span class="text-xs font-weight-bold text-light">📈 กราฟระดับความสูง (Elevation Profile)</span>
                <span class="text-xs text-info" id="elevStatusBadge">พร้อมวัด</span>
            </div>
            <div class="ge-chart-wrap">
                <canvas id="elevationChart"></canvas>
            </div>
            <div class="text-xs text-warning mt-2" id="pipeEngineeringHint">
                {{ $modIcon }} คลิกอย่างน้อย 2 จุดเพื่อวัดระยะทางและวิเคราะห์ความลาดชันภูมิประเทศ
            </div>

            <div class="d-flex gap-1 mt-2 flex-wrap">
                <button type="button" class="btn btn-xs btn-success flex-fill mb-0" id="btnSaveMeasuredPipe">
                    <i class="fas fa-save me-1"></i> บันทึกแนวเส้นลงระบบ
                </button>
                <button type="button" class="btn btn-xs btn-outline-info mb-0" id="btnExportKml" disabled title="ส่งออกไฟล์ .kml ไปเปิดใน Google Earth">
                    <i class="fas fa-download me-1"></i> KML
                </button>
                @if($curModule === 'water')
                    <button type="button" class="btn btn-xs btn-outline-light mb-0" id="btnLoadSampleRoute" title="ทดลองวาดแนวท่อตัวอย่างที่บ้านห้องแซง ~1.1 กม.">
                        ตัวอย่างเส้น
                    </button>
                @endif
            </div>
        </div>

        <!-- Bottom HUD Status Bar -->
        <div class="ge-bottom-bar">
            <div class="ge-glass ge-bottom-pill">
                <span>🌐 <b id="cursorLatLng">{{ number_format($orgLat, 6) }}, {{ number_format($orgLng, 6) }}</b></span>
                <span>🔍 ซูม: <b id="mapZoomVal">16.2</b></span>
                <span>📐 มุมเอียง: <b id="mapPitchVal">52°</b></span>
                <span id="dbSyncStatus" class="text-info"><i class="fas fa-spinner fa-spin me-1"></i> กำลังโหลดข้อมูล {{ $modBadge }}...</span>
            </div>

            <div class="ge-glass ge-bottom-pill">
                <button type="button" class="btn btn-xs btn-outline-light mb-0 py-0 px-2" id="btnResetNorth" title="ตั้งทิศเหนือ & มุมเอียง">
                    🧭 ทิศเหนือ
                </button>
                <span class="text-xs text-muted">Free 3D GIS • MapLibre + Terrarium + Open-Meteo Elevation</span>
            </div>
        </div>

        <!-- Modal ตั้งค่าขนาดท่อและรูปแบบเส้นประยาวสลับกัน (อยู่ภายใน #earthWrapper เพื่อให้ใช้ได้ในโหมดเต็มจอ) -->
        <div class="modal fade" id="pipeSizeConfigModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content bg-dark text-white border border-secondary">
                    <div class="modal-header border-secondary">
                        <h6 class="modal-title fw-bold mb-0">⚙️ ตั้งค่าขนาดท่อ &amp; รูปแบบเส้นประยาวสลับกัน</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-xs text-muted mb-2">
                            กดปุ่ม <b>เส้นยาว</b>, <b>เส้นประ</b> และ <b>จุด</b> เพื่อออกแบบรูปแบบเส้นตามลำดับ (กด <b>เส้นยาว</b> ติดกันหลายครั้งจะต่อเป็นเส้นยาวเส้นเดียวกัน หรือกด <b>เส้นทึบ</b> สำหรับเส้นต่อเนื่อง)
                            เมื่อมีจุดแจ้งเตือนท่อแตกบนแผนที่ จะดูลายเส้นแล้วรู้ทันทีว่าต้องเตรียมท่อขนาดใดไปเปลี่ยน
                        </p>
                        <div class="table-responsive">
                            <table class="table table-sm table-dark table-bordered align-middle mb-2 text-xs">
                                <thead>
                                    <tr>
                                        <th style="width:105px;">ขนาดท่อ</th>
                                        <th style="width:145px;">ชื่อแสดง</th>
                                        <th style="width:70px;">ความหนา</th>
                                        <th>รูปแบบเส้น (กดปุ่มเพื่อเรียงลำดับ)</th>
                                        <th style="width:155px;">ตัวอย่างเส้น</th>
                                        <th style="width:45px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="pipeSizeModalTbody"></tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-xs btn-outline-info mb-0" onclick="addPipeSizeModalRow()">+ เพิ่มขนาดท่อ</button>
                                <button type="button" class="btn btn-xs btn-outline-warning mb-0" onclick="resetPipeSizesToDefault()">คืนค่าเริ่มต้น (1/2" – 6")</button>
                            </div>
                            <span class="text-xs text-muted">คลิกปุ่ม <b>+ เส้นยาว / + เส้นประ / + จุด</b> ในแต่ละแถวเพื่อออกแบบลายเส้นได้ทันที</span>
                        </div>
                        <div id="pipeSizeConfigMsg" class="text-xs text-warning mt-2"></div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-sm btn-secondary mb-0" data-bs-dismiss="modal">ปิด</button>
                        <button type="button" class="btn btn-sm btn-success mb-0" id="btnSavePipeSizesConfig" onclick="savePipeSizesConfigToDB()">💾 บันทึกการตั้งค่าขนาดท่อ</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- In-page dialog (must stay inside #earthWrapper so it works in native fullscreen) -->
        <div class="ge-route-dialog" id="geRouteNameDialog" aria-hidden="true">
            <div class="ge-glass ge-route-dialog-card">
                <div class="fw-bold text-white mb-2" id="geRouteDialogTitle">💾 บันทึกแนวเส้นลงระบบ</div>
                <label class="text-xs text-muted mb-1" for="geRouteNameInput">ชื่อแนวเส้น / รายละเอียด</label>
                <input type="text" id="geRouteNameInput" class="form-control form-control-sm bg-dark text-white border-secondary mb-3" placeholder="เช่น ท่อเมนประปาสายหลัก">
                <div class="d-flex gap-2 justify-content-end">
                    <button type="button" class="btn btn-xs btn-outline-light mb-0" id="geRouteDialogCancel">ยกเลิก</button>
                    <button type="button" class="btn btn-xs btn-success mb-0" id="geRouteDialogOk">💾 บันทึก</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const CURRENT_MODULE = @json($curModule);
    const MODULE_BADGE = @json($modBadge);
    const API_BASE = "{{ url('smart-utility/api') }}";
    const CSRF_TOKEN = "{{ csrf_token() }}";
    const ORG_DEFAULT = {
        lat: {{ $orgLat }},
        lng: {{ $orgLng }},
        name: @json($config->org_name ?? 'อปท.')
    };
    const HONG_SAENG_SAMPLE = {
        lat: 16.274006,
        lng: 104.409143,
        zoom: 16.5,
        samplePath: [
            [104.40798, 16.27495],
            [104.40735, 16.27335],
            [104.40848, 16.27302],
            [104.40880, 16.27405],
            [104.40998, 16.27368],
            [104.41022, 16.27445],
            [104.41125, 16.27416],
            [104.41178, 16.27562],
            [104.41058, 16.27602],
            [104.40912, 16.27565],
            [104.40886, 16.27470]
        ]
    };

    const ELEC_METER_PIN_SVG_SM = '<svg viewBox="0 0 24 28" width="16" height="19" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align:-3px;margin-right:2px;"><path d="M12 1C6.477 1 2 5.477 2 11c0 7.1 10 16 10 16s10-8.9 10-16c0-5.523-4.477-10-10-10z" fill="#f59e0b" stroke="#ffffff" stroke-width="1.8"/><path d="M13.2 5.5L8.2 12.2h3.6l-1 5.3 5-6.7h-3.6l1-5.3z" fill="#ffffff"/></svg>';
    const ELEC_METER_PIN_SVG_LG = '<svg viewBox="0 0 24 28" width="30" height="35" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 1C6.477 1 2 5.477 2 11c0 7.1 10 16 10 16s10-8.9 10-16c0-5.523-4.477-10-10-10z" fill="#f59e0b" stroke="#ffffff" stroke-width="1.8"/><path d="M13.2 5.5L8.2 12.2h3.6l-1 5.3 5-6.7h-3.6l1-5.3z" fill="#ffffff"/></svg>';

    const MODULE_ICON_META = {
        // Electricity
        concrete_pole: { emoji: '💡', color: '#eab308', label: 'เสาไฟคอนกรีต 8ม.', prefix: 'EP' },
        steel_pole:    { emoji: '🔦', color: '#f59e0b', label: 'เสาไฟเหล็กกิ่งเดี่ยว', prefix: 'ST' },
        led_lamp:      { emoji: '🌞', color: '#38bdf8', label: 'โคมไฟถนน LED', prefix: 'LD' },
        solar_lamp:    { emoji: '☀️', color: '#10b981', label: 'โคมไฟโซลาร์เซลล์', prefix: 'SL' },
        transformer:   { emoji: '⚡', color: '#ef4444', label: 'หม้อแปลงไฟฟ้า', prefix: 'TR' },
        mdb_box:       { emoji: '🔌', color: '#6366f1', label: 'ตู้ควบคุมไฟ (MDB)', prefix: 'MB' },
        elec:          { emoji: '💡', color: '#eab308', label: 'อุปกรณ์ไฟฟ้า', prefix: 'EP' },
        // Water
        plant:         { emoji: '🏭', color: '#db2777', label: 'โรงผลิตน้ำประปา', prefix: 'WTP' },
        pump_raw:      { emoji: '⚙️', color: '#7c3aed', label: 'โรงสูบน้ำดิบ', prefix: 'PMP' },
        floating_pump: { emoji: '🛟', color: '#ec4899', label: 'แพลอยสูบน้ำดิบ', prefix: 'FLT' },
        house:         { emoji: '🏠', color: '#ea580c', label: 'บ้านผู้ใช้น้ำ', prefix: 'HSE' },
        meter:         { emoji: '⏲️', color: '#0284c7', label: 'มิเตอร์น้ำ', prefix: 'MTR' },
        elec_meter:    { emoji: '⚡', color: '#f59e0b', label: 'มิเตอร์ไฟฟ้า', prefix: 'EM', iconHtml: ELEC_METER_PIN_SVG_SM, pinSvg: ELEC_METER_PIN_SVG_LG },
        valve:         { emoji: '⋈',  color: '#0f766e', label: 'วาล์วเปิดปิดน้ำ', prefix: 'VLV' },
        hydrant:       { emoji: '🧯', color: '#dc2626', label: 'ท่อดับเพลิง', prefix: 'HYD' },
        drain:         { emoji: '⬇️', color: '#475569', label: 'จุดเดนน้ำทิ้ง', prefix: 'DRN' },
        water:         { emoji: '💧', color: '#0284c7', label: 'อุปกรณ์ประปา', prefix: 'WTR' },
        // Road
        road_point:    { emoji: '🛣️', color: '#64748b', label: 'จุดสำรวจถนน', prefix: 'RD' },
        bridge:        { emoji: '🌉', color: '#0ea5e9', label: 'สะพาน / ท่อลอด', prefix: 'BR' },
        road_fault:    { emoji: '🚧', color: '#ef4444', label: 'จุดชำรุด / หลุมบ่อ', prefix: 'RF' },
        traffic_light: { emoji: '🚦', color: '#f59e0b', label: 'สัญญาณไฟ / ป้าย', prefix: 'TF' },
        manhole:       { emoji: '🕳️', color: '#0284c7', label: 'บ่อพักระบายน้ำ', prefix: 'MH' },
        uturn:         { emoji: '🔄', color: '#10b981', label: 'จุดกลับรถ / ทางแยก', prefix: 'UT' },
        road:          { emoji: '🛣️', color: '#64748b', label: 'ถนน/ทางระบายน้ำ', prefix: 'RD' },
        // Buildings
        office:        { emoji: '🏛️', color: '#8b5cf6', label: 'อาคารสำนักงาน อปท.', prefix: 'BD' },
        school:        { emoji: '🏫', color: '#3b82f6', label: 'ศูนย์พัฒนาเด็กเล็ก / รร.', prefix: 'SC' },
        clinic:        { emoji: '🏥', color: '#ef4444', label: 'รพ.สต. / สาธารณสุข', prefix: 'HC' },
        park:          { emoji: '🏞️', color: '#10b981', label: 'สวนสาธารณะ / ลานกีฬา', prefix: 'PK' },
        fire_station:  { emoji: '🚒', color: '#f97316', label: 'สถานีดับเพลิง / กู้ภัย', prefix: 'FS' },
        community:     { emoji: '🏪', color: '#eab308', label: 'ตลาด / ศาลาประชาคม', prefix: 'CM' },
        bldg:          { emoji: '🏢', color: '#8b5cf6', label: 'อาคาร/สิ่งปลูกสร้าง', prefix: 'BD' }
    };

    let map = null;
    let isEarthFullscreen = false;
    let is3DEnabled = true;
    let currentExaggeration = 2.5;
    let currentTileMode = 'hybrid';

    // Default active tool matches first line button of active module
    let activeTool = {
        mode: 'line',
        kind: @json($defaultLine['kind']),
        level: @json($defaultLine['level']),
        color: @json($defaultLine['color']),
        weight: {{ $defaultLine['weight'] }},
        label: @json($defaultLine['label']),
        iconType: null,
        prefix: CURRENT_MODULE.toUpperCase(),
        emoji: @json($modIcon)
    };
    let isMeasureMode = true;

    let measurePoints = [];
    let measureHistory = [[]];
    let measureHistoryIndex = 0;
    let elevationProfileData = [];
    let elevChart = null;
    let hoverMarker = null;
    let elevFetchTimeout = null;
    let lastCursorLngLat = null;
    let lastCursorPoint = null;
    let placePopup = null;
    let placedItemMarkers = [];

    const DEFAULT_PIPE_SIZES = [
        { key: '1/2"',   label: '1/2" (4 หุน)',       dash: [16, 3.2],                           weight: 3.0 },
        { key: '3/4"',   label: '3/4" (6 หุน)',       dash: [4.5, 3.2],                          weight: 3.5 },
        { key: '1"',     label: '1" (1 นิ้ว)',        dash: [16, 3.2, 1.3, 3.2],                 weight: 4.0 },
        { key: '1 1/2"', label: '1 1/2" (นิ้วครึ่ง)', dash: [16, 3.2, 4.5, 3.2],                 weight: 4.5 },
        { key: '2"',     label: '2" (2 นิ้ว)',        dash: [16, 3.2, 4.5, 3.2, 1.3, 3.2],       weight: 5.0 },
        { key: '2 1/2"', label: '2 1/2" (2 นิ้วครึ่ง)', dash: [32, 3.2, 4.5, 3.2, 4.5, 3.2, 1.3, 3.2], weight: 5.5 },
        { key: '3"',     label: '3" (3 นิ้ว)',        dash: [32, 3.2, 4.5, 3.2],                 weight: 6.0 },
        { key: '4"',     label: '4" (4 นิ้ว)',        dash: [32, 3.2, 1.3, 3.2, 1.3, 3.2],       weight: 6.8 },
        { key: '6"',     label: '6" (6 นิ้ว - ทึบ)',  dash: [],                                  weight: 7.5 }
    ];

    let pipeSizesConfig = DEFAULT_PIPE_SIZES.map(s => ({ ...s, dash: [...s.dash] }));
    let activePipeSizeKey = '1"';
    let modalPipeSizeDraft = [];

    let dbStations = [];
    let dbNodes = [];
    let dbPipes = [];
    let dbItems = [];
    let dbZones = [];
    let dbTickets = [];
    let placedTicketMarkers = [];

    let editingPipeShape = null;
    let selectedEditVertexIdx = null;
    let movingEditVertexIdx = null;
    let editVertexMarkers = [];
    let editMidpointMarkers = [];
    let editVertexPopup = null;
    const boundPipeClickLayers = new Set();
    let dynamicPipeSizeLayerIds = [];
    let registeredPipeLabelIcons = new Set();

    document.addEventListener('DOMContentLoaded', () => {
        initMapLibreEarth();
        initElevationChart();
        setupEarthUI();
        setupDynamicHudSpacing();
    });

    // Dynamically adjust top offset of side floating cards so they NEVER overlap Row 1 / Row 2
    function syncTopOverlayOffsets() {
        const stack = document.getElementById('geHudTopStack');
        if (!stack) return;
        const bottomEdge = stack.offsetTop + stack.offsetHeight + 8;
        const measureCard = document.getElementById('geMeasurePanel');
        const layerCard = document.getElementById('geLayerPanel');
        if (measureCard && window.innerWidth > 768) measureCard.style.top = `${bottomEdge}px`;
        if (layerCard) layerCard.style.top = `${bottomEdge}px`;
    }

    function setupDynamicHudSpacing() {
        const stack = document.getElementById('geHudTopStack');
        if (!stack) return;
        syncTopOverlayOffsets();
        if (typeof ResizeObserver !== 'undefined') {
            new ResizeObserver(() => syncTopOverlayOffsets()).observe(stack);
        }
        window.addEventListener('resize', syncTopOverlayOffsets);
    }

    function buildBaseStyle() {
        return {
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
                { id: 'layer-esri',   type: 'raster', source: 'tile-esri',   layout: { visibility: 'none' } },
                { id: 'layer-osm',    type: 'raster', source: 'tile-osm',    layout: { visibility: 'none' } }
            ],
            terrain: { source: 'terrain-dem', exaggeration: currentExaggeration }
        };
    }

    function initMapLibreEarth() {
        map = new maplibregl.Map({
            container: 'earthMap',
            style: buildBaseStyle(),
            center: [ORG_DEFAULT.lng, ORG_DEFAULT.lat],
            zoom: 16.2,
            pitch: 52,
            bearing: 0,
            maxPitch: 80,
            antialias: true
        });

        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'bottom-right');
        map.addControl(new maplibregl.ScaleControl({ maxWidth: 120, unit: 'metric' }), 'bottom-left');

        map.on('load', () => {
            addGISOverlayLayers();
            addMeasureOverlayLayers();
            loadSmartUtilityData();
            updateCursorMode();
        });

        const handleFullscreenUiChange = () => {
            const wrapper = document.getElementById('earthWrapper');
            if (document.fullscreenElement === wrapper || document.webkitFullscreenElement === wrapper) {
                isEarthFullscreen = true;
                wrapper?.classList.add('is-fullscreen');
                document.body.classList.add('earth-fullscreen-active');
            }
            setTimeout(() => { try { map?.resize(); } catch (e) {} }, 120);
        };
        document.addEventListener('fullscreenchange', handleFullscreenUiChange);
        document.addEventListener('webkitfullscreenchange', handleFullscreenUiChange);
        document.addEventListener('keydown', (e) => {
            const tag = (e.target?.tagName || '').toLowerCase();
            const typing = tag === 'input' || tag === 'textarea' || tag === 'select';
            if (!typing && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
                e.preventDefault();
                if (e.shiftKey) redoMeasurePoint();
                else undoMeasurePoint();
                return;
            }
            if (!typing && (e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
                e.preventDefault();
                redoMeasurePoint();
                return;
            }
            if (e.key !== 'Escape' || !isEarthFullscreen) return;
            if (document.querySelector('.ge-route-dialog.show') || document.querySelector('.modal.show')) return;
            setEarthFullscreen(false);
        });

        map.on('mousemove', (e) => {
            document.getElementById('cursorLatLng').textContent =
                `${e.lngLat.lat.toFixed(6)}, ${e.lngLat.lng.toFixed(6)}`;
            lastCursorLngLat = [e.lngLat.lng, e.lngLat.lat];
            lastCursorPoint = e.point;
            updateMeasurePreview();
        });

        map.getCanvas().addEventListener('mouseleave', () => clearMeasurePreview());

        map.on('zoom', () => {
            document.getElementById('mapZoomVal').textContent = map.getZoom().toFixed(1);
        });

        map.on('pitch', () => {
            document.getElementById('mapPitchVal').textContent = `${Math.round(map.getPitch())}°`;
        });

        map.on('click', (e) => {
            if (editingPipeShape && movingEditVertexIdx !== null) {
                const idx = movingEditVertexIdx;
                movingEditVertexIdx = null;
                measurePoints[idx] = [e.lngLat.lng, e.lngLat.lat];
                selectedEditVertexIdx = idx;
                renderMeasureLayers();
                recomputeDistanceAndScheduleElev();
                recordMeasureHistory();
                map.getCanvas().style.cursor = '';
                const hint = document.getElementById('measureHintText');
                if (hint) hint.textContent = '✏️ กำลังแก้ไขแนวเส้น: ลากจุดสีเหลืองเพื่อย้าย, คลิกจุดเพื่อแสดงปุ่มลบ/ย้าย, คลิก + เพื่อแทรกจุด หรือคลิกบนแผนที่เพื่อเพิ่มจุด';
                document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-arrows-alt text-success me-1"></i> ย้ายจุดที่ ${idx + 1} ไปตำแหน่งใหม่แล้ว`;
                openEditVertexPopup(idx);
                return;
            }
            if (activeTool.mode === 'line' || editingPipeShape) {
                addMeasurePoint([e.lngLat.lng, e.lngLat.lat]);
            } else if (activeTool.mode === 'icon') {
                openIconPlacePopup([e.lngLat.lng, e.lngLat.lat]);
            }
        });

        map.on('dblclick', (e) => {
            if ((activeTool.mode === 'line' || editingPipeShape) && measurePoints.length >= 2) {
                e.preventDefault();
                saveMeasuredPipeToDB();
            }
        });
    }

    function addGISOverlayLayers() {
        const emptyFC = { type: 'FeatureCollection', features: [] };

        map.addSource('db-zones', { type: 'geojson', data: emptyFC });
        map.addSource('db-pipes', { type: 'geojson', data: emptyFC });
        map.addSource('db-nodes', { type: 'geojson', data: emptyFC });
        map.addSource('db-stations', { type: 'geojson', data: emptyFC });

        map.addLayer({
            id: 'lyr-db-zones-fill',
            type: 'fill',
            source: 'db-zones',
            paint: { 'fill-color': '#10b981', 'fill-opacity': 0.22 }
        });
        map.addLayer({
            id: 'lyr-db-zones-line',
            type: 'line',
            source: 'db-zones',
            paint: { 'line-color': '#34d399', 'line-width': 2 }
        });

        map.addLayer({
            id: 'lyr-db-pipes-casing',
            type: 'line',
            source: 'db-pipes',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#0f172a', 'line-width': 7.5, 'line-opacity': 0.55 }
        });
        map.addLayer({
            id: 'lyr-db-pipes',
            type: 'line',
            source: 'db-pipes',
            filter: ['!', ['has', 'pipe_size_key']],
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': ['coalesce', ['get', 'pipe_color'], '#38bdf8'],
                'line-width': ['coalesce', ['get', 'pipe_weight'], 4]
            }
        });
        map.addLayer({
            id: 'lyr-db-pipes-labels',
            type: 'symbol',
            source: 'db-pipes',
            layout: {
                'symbol-placement': 'line',
                'symbol-spacing': 210,
                'icon-image': ['get', 'pipe_label_icon'],
                'icon-rotation-alignment': 'map',
                'icon-keep-upright': true,
                'icon-allow-overlap': false,
                'icon-ignore-placement': false,
                'icon-padding': 4
            }
        });

        map.addLayer({
            id: 'lyr-db-nodes',
            type: 'circle',
            source: 'db-nodes',
            paint: {
                'circle-radius': 6.5,
                'circle-color': '#f97316',
                'circle-stroke-width': 2,
                'circle-stroke-color': '#ffffff'
            }
        });

        map.addLayer({
            id: 'lyr-db-stations',
            type: 'circle',
            source: 'db-stations',
            paint: {
                'circle-radius': 9,
                'circle-color': '#6366f1',
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#ffffff'
            }
        });

        ['lyr-db-stations', 'lyr-db-nodes'].forEach(layerId => {
            map.on('click', layerId, (e) => {
                if (activeTool.mode !== 'select') return;
                const props = e.features[0].properties || {};
                const html = `
                    <div style="min-width:190px;">
                        <div class="fw-bold text-primary">${escapeHtml(props.title || 'ข้อมูลในระบบ')}</div>
                        <div class="text-xs text-muted mt-1">${escapeHtml(props.subtitle || '')}</div>
                    </div>
                `;
                new maplibregl.Popup().setLngLat(e.lngLat).setHTML(html).addTo(map);
            });
        });

        bindPipeLayerInteractions('lyr-db-pipes');
        syncPipeDashLayers();
    }

    function bindPipeLayerInteractions(layerId) {
        if (!map || boundPipeClickLayers.has(layerId)) return;
        boundPipeClickLayers.add(layerId);

        map.on('mouseenter', layerId, () => {
            if (activeTool.mode === 'select') map.getCanvas().style.cursor = 'pointer';
        });
        map.on('mouseleave', layerId, () => {
            if (activeTool.mode === 'select') map.getCanvas().style.cursor = '';
        });

        map.on('click', layerId, (e) => {
            if (activeTool.mode !== 'select' || editingPipeShape) return;
            const props = e.features[0].properties || {};
            const sizeKey = props.pipe_size_key || '';
            const sizeObj = getPipeSizeConfigByKey(sizeKey);
            const dashPreviewHtml = sizeObj
                ? `<div class="mt-1 d-flex align-items-center gap-2"><span class="text-xs fw-bold">ขนาด: ${escapeHtml(sizeObj.label)}</span>${buildDashSvgPreview(sizeObj.dash, props.pipe_color || '#2563eb', 3.2, 84)}</div>`
                : '';

            const actionBtns = (props.src === 'gis' && props.db_id)
                ? `<div class="d-flex gap-1 mt-2">
                        <button type="button" class="btn btn-xs btn-warning flex-fill mb-0" onclick="startEditPipeShape(${props.db_id})">✏️ แก้ไขเส้นท่อ</button>
                        <button type="button" class="btn btn-xs btn-outline-danger mb-0" onclick="deleteShapePipeFromDB(${props.db_id})">🗑️ ลบ</button>
                   </div>`
                : '';
            const html = `
                <div style="min-width:215px;">
                    <div class="fw-bold text-primary">${escapeHtml(props.title || 'แนวเส้น')}</div>
                    <div class="text-xs text-muted mt-1">${escapeHtml(props.subtitle || '')}</div>
                    ${dashPreviewHtml}
                    ${actionBtns}
                </div>
            `;
            if (placePopup) placePopup.remove();
            placePopup = new maplibregl.Popup({ offset: 12 }).setLngLat(e.lngLat).setHTML(html).addTo(map);
        });
    }

    function normalizePipeSizeRows(rows) {
        return (Array.isArray(rows) ? rows : []).map(r => {
            const key = String(r?.key ?? '').trim();
            const dash = Array.isArray(r?.dash)
                ? r.dash.map(Number).filter(n => !isNaN(n) && n > 0)
                : parseDashString(r?.dash);
            const weightRaw = parseFloat(r?.weight ?? 4);
            return {
                key,
                label: String(r?.label ?? key).trim() || key,
                weight: isNaN(weightRaw) ? 4 : Math.min(20, Math.max(1, weightRaw)),
                dash
            };
        }).filter(r => r.key);
    }

    window.selectActivePipeSizeByIndex = function (idx) {
        const row = pipeSizesConfig[idx];
        if (!row) return;
        activePipeSizeKey = row.key;
        renderPipeSizeLegend();
    };

    function renderPipeSizeLegend() {
        const wrap = document.getElementById('pipeSizeLegend');
        const sel = document.getElementById('activePipeSizeSelect');
        if (pipeSizesConfig.length && !pipeSizesConfig.some(s => s.key === activePipeSizeKey)) {
            activePipeSizeKey = pipeSizesConfig[0].key;
        }
        if (sel) {
            sel.innerHTML = pipeSizesConfig.map(s => `<option value="${escapeHtml(s.key)}">${escapeHtml(s.key)} • ${escapeHtml(s.label)}</option>`).join('');
            sel.value = activePipeSizeKey;
        }
        if (!wrap) return;
        wrap.innerHTML = pipeSizesConfig.map((s, idx) => {
            const active = s.key === activePipeSizeKey;
            return `<button type="button" class="btn btn-xs mb-0 py-1 px-2 d-flex align-items-center justify-content-between gap-2 ${active ? 'btn-info text-white' : 'btn-outline-light text-light'}" style="font-size:11px;" onclick="selectActivePipeSizeByIndex(${idx})" title="เลือกขนาดท่อ ${escapeHtml(s.key)}">
                <span class="text-start">${escapeHtml(s.label)}</span>
                ${buildDashSvgPreview(s.dash, active ? '#ffffff' : '#38bdf8', 3, 64)}
            </button>`;
        }).join('');
    }

    // Architectural / CAD drafting proportions (multipliers of line-width in MapLibre)
    const PIPE_PATTERN_UNIT = { long: 16, dash: 4.5, dot: 1.3, gap: 3.2 };

    function tokensToDashArray(tokens) {
        if (!Array.isArray(tokens) || tokens.length === 0) return [];
        const result = [];
        let prevToken = null;
        tokens.forEach(tok => {
            if (tok === 'long' && prevToken === 'long' && result.length >= 2) {
                result[result.length - 2] = +(result[result.length - 2] + PIPE_PATTERN_UNIT.long).toFixed(2);
            } else {
                const len = tok === 'long' ? PIPE_PATTERN_UNIT.long : (tok === 'dash' ? PIPE_PATTERN_UNIT.dash : PIPE_PATTERN_UNIT.dot);
                result.push(len, PIPE_PATTERN_UNIT.gap);
            }
            prevToken = tok;
        });
        return result;
    }

    function dashArrayToTokens(dash) {
        if (!Array.isArray(dash) || dash.length === 0) return [];
        const tokens = [];
        for (let i = 0; i < dash.length; i += 2) {
            const on = Number(dash[i]);
            if (!(on > 0)) continue;
            if (on >= 5.5) {
                const count = Math.max(1, Math.round(on / PIPE_PATTERN_UNIT.long));
                for (let c = 0; c < count; c++) tokens.push('long');
            } else if (on >= 2.2) {
                tokens.push('dash');
            } else {
                tokens.push('dot');
            }
        }
        return tokens;
    }

    function buildPipePatternChipsHtml(tokens) {
        if (!Array.isArray(tokens) || tokens.length === 0) {
            return '<span class="badge bg-secondary text-white-50 fw-normal">━━ เส้นทึบ (ไม่มีรอยประ)</span>';
        }
        const chips = [];
        for (let i = 0; i < tokens.length; i++) {
            const tok = tokens[i];
            if (tok === 'long') {
                let count = 1;
                while (i + 1 < tokens.length && tokens[i + 1] === 'long') {
                    count++;
                    i++;
                }
                const label = count > 1 ? `${'━'.repeat(Math.min(count + 1, 5))} ยาว×${count}` : '━━ ยาว';
                chips.push(`<span class="badge bg-info text-dark">${label}</span>`);
            } else if (tok === 'dash') {
                chips.push('<span class="badge bg-primary">╌ ประ</span>');
            } else {
                chips.push('<span class="badge bg-light text-dark">• จุด</span>');
            }
        }
        return chips.join('<span class="text-muted mx-1">+</span>');
    }

    function renderPipeSizeModalRows() {
        const tbody = document.getElementById('pipeSizeModalTbody');
        if (!tbody) return;
        tbody.innerHTML = modalPipeSizeDraft.map((row, idx) => {
            const dash = Array.isArray(row.dash) ? row.dash : [];
            const tokens = Array.isArray(row.pattern) ? row.pattern : dashArrayToTokens(dash);
            row.pattern = tokens;
            return `<tr>
                <td><input type="text" class="form-control form-control-sm bg-dark text-white border-secondary" value="${escapeHtml(row.key)}" oninput="updatePipeSizeDraft(${idx},'key',this.value)"></td>
                <td><input type="text" class="form-control form-control-sm bg-dark text-white border-secondary" value="${escapeHtml(row.label)}" oninput="updatePipeSizeDraft(${idx},'label',this.value)"></td>
                <td><input type="number" min="1" max="20" step="0.1" class="form-control form-control-sm bg-dark text-white border-secondary" value="${escapeHtml(row.weight)}" oninput="updatePipeSizeDraft(${idx},'weight',this.value)"></td>
                <td>
                    <div class="p-1 rounded bg-dark border border-secondary d-flex align-items-center flex-wrap gap-1 mb-1" style="min-height:28px;">
                        ${buildPipePatternChipsHtml(tokens)}
                    </div>
                    <div class="d-flex gap-1 flex-wrap">
                        <button type="button" class="btn btn-xs btn-outline-info py-0 px-2 mb-0" onclick="appendPipePatternToken(${idx},'long')">+ ━━ เส้นยาว</button>
                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 mb-0" onclick="appendPipePatternToken(${idx},'dash')">+ ╌ เส้นประ</button>
                        <button type="button" class="btn btn-xs btn-outline-light py-0 px-2 mb-0" onclick="appendPipePatternToken(${idx},'dot')">+ • จุด</button>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 mb-0" onclick="popPipePatternToken(${idx})" title="ลบตัวท้ายสุด" ${tokens.length ? '' : 'disabled'}>⌫ ลบ</button>
                        <button type="button" class="btn btn-xs btn-outline-warning py-0 px-2 mb-0" onclick="clearPipePattern(${idx})" title="เปลี่ยนเป็นเส้นทึบ">เส้นทึบ</button>
                    </div>
                </td>
                <td data-pipe-preview="${idx}">${buildDashSvgPreview(dash, '#38bdf8', 3.2, 120)}</td>
                <td><button type="button" class="btn btn-xs btn-outline-danger py-0 px-1 mb-0" onclick="removePipeSizeModalRow(${idx})">🗑️</button></td>
            </tr>`;
        }).join('');
    }

    window.updatePipeSizeDraft = function (idx, field, value) {
        const row = modalPipeSizeDraft[idx];
        if (!row) return;
        if (field === 'weight') row.weight = parseFloat(value) || 4;
        else if (field === 'dash') row.dash = parseDashString(value);
        else row[field] = value;

        if (field === 'dash') {
            const cell = document.querySelector(`[data-pipe-preview="${idx}"]`);
            if (cell) cell.innerHTML = buildDashSvgPreview(row.dash, '#38bdf8', 3.2, 120);
        }
    };

    window.appendPipePatternToken = function (idx, token) {
        const row = modalPipeSizeDraft[idx];
        if (!row) return;
        const tokens = Array.isArray(row.pattern) ? [...row.pattern] : dashArrayToTokens(row.dash);
        tokens.push(token);
        row.pattern = tokens;
        row.dash = tokensToDashArray(tokens);
        renderPipeSizeModalRows();
    };

    window.popPipePatternToken = function (idx) {
        const row = modalPipeSizeDraft[idx];
        if (!row) return;
        const tokens = Array.isArray(row.pattern) ? [...row.pattern] : dashArrayToTokens(row.dash);
        if (!tokens.length) return;
        tokens.pop();
        row.pattern = tokens;
        row.dash = tokensToDashArray(tokens);
        renderPipeSizeModalRows();
    };

    window.clearPipePattern = function (idx) {
        const row = modalPipeSizeDraft[idx];
        if (!row) return;
        row.pattern = [];
        row.dash = [];
        renderPipeSizeModalRows();
    };

    window.addPipeSizeModalRow = function () {
        modalPipeSizeDraft.push({ key: '', label: '', weight: 4, dash: [] });
        renderPipeSizeModalRows();
    };

    window.removePipeSizeModalRow = function (idx) {
        modalPipeSizeDraft.splice(idx, 1);
        renderPipeSizeModalRows();
    };

    window.resetPipeSizesToDefault = function () {
        modalPipeSizeDraft = DEFAULT_PIPE_SIZES.map(s => ({ key: s.key, label: s.label, weight: s.weight, dash: [...s.dash] }));
        renderPipeSizeModalRows();
    };

    function showPipeSizeConfigModalEl() {
        const el = document.getElementById('pipeSizeConfigModal');
        if (!el) return;
        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else {
            el.classList.add('show');
            el.style.display = 'block';
            el.removeAttribute('aria-hidden');
        }
    }

    function hidePipeSizeConfigModalEl() {
        const el = document.getElementById('pipeSizeConfigModal');
        if (!el) return;
        if (window.bootstrap?.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).hide();
        } else {
            el.classList.remove('show');
            el.style.display = 'none';
            el.setAttribute('aria-hidden', 'true');
        }
    }

    window.openPipeSizeConfigModal = function () {
        modalPipeSizeDraft = pipeSizesConfig.map(s => ({ key: s.key, label: s.label, weight: s.weight, dash: [...s.dash] }));
        const msg = document.getElementById('pipeSizeConfigMsg');
        if (msg) msg.textContent = '';
        renderPipeSizeModalRows();
        showPipeSizeConfigModalEl();
    };

    window.savePipeSizesConfigToDB = async function () {
        const msg = document.getElementById('pipeSizeConfigMsg');
        const normalized = normalizePipeSizeRows(modalPipeSizeDraft);
        if (!normalized.length) {
            if (msg) msg.textContent = 'กรุณามีขนาดท่ออย่างน้อย 1 รายการ';
            return;
        }
        const keys = normalized.map(r => r.key);
        if (new Set(keys).size !== keys.length) {
            if (msg) msg.textContent = 'ขนาดท่อ (key) ต้องไม่ซ้ำกัน';
            return;
        }

        const wasFullscreen = captureEarthFullscreen();
        const btn = document.getElementById('btnSavePipeSizesConfig');
        if (btn) btn.disabled = true;
        if (msg) msg.textContent = 'กำลังบันทึก...';

        try {
            const res = await fetch(`${API_BASE}/config`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify({ extra: { pipe_sizes: normalized } })
            });
            const json = await res.json();
            if (!res.ok || !json.ok) throw new Error(json.message || 'บันทึกการตั้งค่าไม่สำเร็จ');

            pipeSizesConfig = normalized;
            if (!pipeSizesConfig.some(s => s.key === activePipeSizeKey)) {
                activePipeSizeKey = pipeSizesConfig[0].key;
            }
            renderPipeSizeLegend();
            syncPipeDashLayers();
            if (editingPipeShape) {
                populateEditPipeSizeOptions(document.getElementById('editPipeSizeSelect')?.value || '');
            }
            hidePipeSizeConfigModalEl();
            await restoreEarthFullscreen(wasFullscreen);
            document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-check-circle text-success me-1"></i> บันทึกการตั้งค่าขนาดท่อ/เส้นประ (${normalized.length} ขนาด) เรียบร้อยแล้ว`;
        } catch (err) {
            console.error(err);
            if (msg) msg.textContent = 'บันทึกไม่สำเร็จ: ' + err.message;
            await restoreEarthFullscreen(wasFullscreen);
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    function getPipeSizeConfigByKey(key) {
        if (!key) return null;
        return pipeSizesConfig.find(s => s.key === key) || null;
    }

    function parseDashString(str) {
        if (!str) return [];
        const parts = String(str).split(/[\s,]+/).map(n => parseFloat(n)).filter(n => !isNaN(n) && n > 0);
        if (parts.length % 2 === 1) parts.push(parts[parts.length - 1]);
        return parts;
    }

    function buildDashSvgPreview(dashArray, color = '#38bdf8', strokeWidth = 3, widthPx = 110) {
        const hasDash = Array.isArray(dashArray) && dashArray.length > 0;
        const totalUnits = hasDash ? dashArray.reduce((sum, v) => sum + (Number(v) || 0), 0) : 0;
        const scale = totalUnits > 0 ? Math.min(2.8, Math.max(1.4, (widthPx - 8) / totalUnits)) : 2.5;
        const dashAttr = hasDash
            ? `stroke-dasharray="${dashArray.map(v => +(v * scale).toFixed(1)).join(' ')}"`
            : '';
        return `<svg width="${widthPx}" height="12" viewBox="0 0 ${widthPx} 12" style="vertical-align:middle;"><line x1="2" y1="6" x2="${widthPx - 2}" y2="6" stroke="${escapeHtml(color)}" stroke-width="${strokeWidth}" stroke-linecap="butt" ${dashAttr}/></svg>`;
    }

    function ensurePipeLabelImage(text, colorHex) {
        if (!map) return '';
        const cleanText = String(text || '').trim().slice(0, 40) || 'ท่อ';
        const iconId = `pipe-lbl-${btoa(unescape(encodeURIComponent(cleanText + '|' + colorHex))).replace(/[^a-zA-Z0-9]/g, '').slice(0, 32)}`;
        if (map.hasImage(iconId) || registeredPipeLabelIcons.has(iconId)) return iconId;

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        const dpr = 2;
        ctx.font = `600 ${12 * dpr}px "Kanit", sans-serif`;
        const textWidth = Math.ceil(ctx.measureText(cleanText).width);
        const padX = 10 * dpr;
        const dotSpace = 12 * dpr;
        const w = Math.max(48 * dpr, textWidth + padX * 2 + dotSpace);
        const h = 22 * dpr;
        canvas.width = w;
        canvas.height = h;

        const r = h / 2;
        ctx.fillStyle = 'rgba(15, 23, 42, 0.86)';
        ctx.beginPath();
        ctx.roundRect(1, 1, w - 2, h - 2, r);
        ctx.fill();
        ctx.lineWidth = 1.5 * dpr;
        ctx.strokeStyle = colorHex || '#38bdf8';
        ctx.stroke();

        ctx.fillStyle = colorHex || '#38bdf8';
        ctx.beginPath();
        ctx.arc(padX + 2 * dpr, h / 2, 3.5 * dpr, 0, Math.PI * 2);
        ctx.fill();

        ctx.font = `600 ${11.5 * dpr}px "Kanit", sans-serif`;
        ctx.fillStyle = '#f8fafc';
        ctx.textBaseline = 'middle';
        ctx.fillText(cleanText, padX + dotSpace, h / 2 + 1);

        const imgData = ctx.getImageData(0, 0, w, h);
        map.addImage(iconId, imgData, { pixelRatio: dpr });
        registeredPipeLabelIcons.add(iconId);
        return iconId;
    }

    function syncPipeDashLayers() {
        if (!map || !map.getSource('db-pipes')) return;
        const showPipes = document.getElementById('chkLyrPipes')?.checked ?? true;
        const vis = showPipes ? 'visible' : 'none';

        dynamicPipeSizeLayerIds.forEach(id => {
            if (map.getLayer(id)) map.removeLayer(id);
        });
        dynamicPipeSizeLayerIds = [];

        const knownKeys = [];
        pipeSizesConfig.forEach((sz, idx) => {
            const layerId = `lyr-db-pipes-sz-${idx}`;
            knownKeys.push(sz.key);
            const dash = Array.isArray(sz.dash) ? sz.dash.filter(n => n > 0) : [];
            const paint = {
                'line-color': ['coalesce', ['get', 'pipe_color'], '#38bdf8'],
                'line-width': ['coalesce', ['get', 'pipe_weight'], sz.weight || 4.5]
            };
            if (dash.length >= 2) {
                paint['line-dasharray'] = dash;
            }

            map.addLayer({
                id: layerId,
                type: 'line',
                source: 'db-pipes',
                filter: ['==', ['get', 'pipe_size_key'], sz.key],
                layout: {
                    'visibility': vis,
                    'line-cap': dash.length >= 2 ? 'butt' : 'round',
                    'line-join': 'round'
                },
                paint
            }, map.getLayer('lyr-db-pipes-labels') ? 'lyr-db-pipes-labels' : undefined);

            bindPipeLayerInteractions(layerId);
            dynamicPipeSizeLayerIds.push(layerId);
        });

        if (map.getLayer('lyr-db-pipes')) {
            map.setFilter('lyr-db-pipes', ['!', ['in', ['coalesce', ['get', 'pipe_size_key'], ''], ['literal', knownKeys]]]);
            map.setLayoutProperty('lyr-db-pipes', 'visibility', vis);
        }
    }

    function addMeasureOverlayLayers() {
        const emptyFC = { type: 'FeatureCollection', features: [] };
        map.addSource('measure-preview-line', { type: 'geojson', data: emptyFC });
        map.addSource('measure-line', { type: 'geojson', data: emptyFC });
        map.addSource('measure-points', { type: 'geojson', data: emptyFC });

        map.addLayer({
            id: 'lyr-measure-preview-casing',
            type: 'line',
            source: 'measure-preview-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#0f172a', 'line-width': 3.5, 'line-opacity': 0.55 }
        });
        map.addLayer({
            id: 'lyr-measure-preview',
            type: 'line',
            source: 'measure-preview-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#f8fafc', 'line-width': 1.8, 'line-dasharray': [3, 2], 'line-opacity': 0.92 }
        });

        map.addLayer({
            id: 'lyr-measure-glow',
            type: 'line',
            source: 'measure-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': '#0f172a', 'line-width': 7.5, 'line-opacity': 0.55 }
        });

        map.addLayer({
            id: 'lyr-measure-line',
            type: 'line',
            source: 'measure-line',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: { 'line-color': activeTool.color || '#facc15', 'line-width': activeTool.weight || 4.5 }
        });

        map.addLayer({
            id: 'lyr-measure-points',
            type: 'circle',
            source: 'measure-points',
            paint: {
                'circle-radius': 5.5,
                'circle-color': '#ffffff',
                'circle-stroke-width': 2.5,
                'circle-stroke-color': '#eab308'
            }
        });
    }

    function toLngLat(pt) {
        if (!pt) return null;
        let a, b;
        if (Array.isArray(pt)) {
            a = parseFloat(pt[0]);
            b = parseFloat(pt[1]);
        } else if (typeof pt === 'object') {
            if (pt.lng !== undefined && pt.lat !== undefined) return [parseFloat(pt.lng), parseFloat(pt.lat)];
            if (pt.long !== undefined && pt.lat !== undefined) return [parseFloat(pt.long), parseFloat(pt.lat)];
        }
        if (isNaN(a) || isNaN(b)) return null;
        if (Math.abs(a) <= 50 && Math.abs(b) > 50) return [b, a];
        if (Math.abs(a) > 50 && Math.abs(b) <= 50) return [a, b];
        return [b, a];
    }

    function refreshPipeSourceData() {
        if (!map || !map.getSource('db-pipes')) return;
        map.getSource('db-pipes').setData({
            type: 'FeatureCollection',
            features: dbPipes.map(p => {
                if (editingPipeShape && p.src === 'gis' && Number(p.id) === Number(editingPipeShape.id)) {
                    return null;
                }
                const raw = Array.isArray(p.coordinates) ? p.coordinates : [];
                const coords = raw.map(toLngLat).filter(Boolean);
                if (coords.length < 2) return null;
                const lvl = p.level || p.meta?.level || 'main';
                const defaultColor = CURRENT_MODULE === 'water'
                    ? (lvl === 'raw' ? '#b45309' : (lvl === 'main' ? '#2563eb' : '#06b6d4'))
                    : (CURRENT_MODULE === 'elec' ? '#eab308' : (CURRENT_MODULE === 'road' ? '#94a3b8' : '#8b5cf6'));
                const color = p.color || p.properties?.color || defaultColor;
                const weight = parseFloat(p.weight || p.properties?.weight || 4);
                const typeLbl = p.meta?.line_type_label || p.meta?.pipe_type_label || MODULE_BADGE;
                return {
                    type: 'Feature',
                    geometry: { type: 'LineString', coordinates: coords },
                    properties: {
                        src: p.src,
                        db_id: p.id || null,
                        title: `${p.label || p.name || p.pipe_code || 'แนวเส้น'}`,
                        subtitle: `${typeLbl} ${(p.size_mm || p.meta?.size) ? '• ขนาด ' + (p.size_mm || p.meta?.size) : ''} ${p.meta?.length_m ? '• ยาว ' + p.meta.length_m + ' ม.' : ''}`,
                        pipe_color: color,
                        pipe_weight: isNaN(weight) ? 4 : weight,
                        pipe_size_key: p.properties?.pipe_size_key || p.meta?.pipe_size_key || ''
                    }
                };
            }).filter(Boolean)
        });
    }

    async function loadSmartUtilityData() {
        const statusEl = document.getElementById('dbSyncStatus');
        try {
            const res = await fetch(`${API_BASE}/init`);
            const data = await res.json();
            if (!data.ok) throw new Error('API error');

            const sys = CURRENT_MODULE === 'water' ? (data.system_water || {}) : {};
            dbStations = sys.stations || [];
            dbNodes = sys.pipe_nodes || [];

            const gisLines = ((data.shapes?.[CURRENT_MODULE]?.lines) || []).map(l => ({
                ...l,
                src: 'gis',
                level: l.meta?.level || l.kind || 'main'
            }));
            dbPipes = CURRENT_MODULE === 'water'
                ? [...(sys.pipelines || []).map(p => ({ ...p, src: 'tabwater' })), ...gisLines]
                : gisLines;

            dbItems = data.items?.[CURRENT_MODULE] || [];
            dbZones = data.shapes?.[CURRENT_MODULE]?.zones || [];

            map.getSource('db-stations').setData({
                type: 'FeatureCollection',
                features: dbStations.filter(s => s.lat && s.lng).map(s => ({
                    type: 'Feature',
                    geometry: { type: 'Point', coordinates: [parseFloat(s.lng), parseFloat(s.lat)] },
                    properties: { title: `🏭 ${s.name}`, subtitle: `รหัส: ${s.code} • อุปกรณ์: ${s.devices_count || 0}` }
                }))
            });

            map.getSource('db-nodes').setData({
                type: 'FeatureCollection',
                features: dbNodes.filter(n => n.lat && n.lng).map(n => ({
                    type: 'Feature',
                    geometry: { type: 'Point', coordinates: [parseFloat(n.lng), parseFloat(n.lat)] },
                    properties: { title: `🔀 ${n.name || n.node_code}`, subtitle: `ประเภท: ${n.type || '-'} ${n.remark || ''}` }
                }))
            });

            refreshPipeSourceData();

            if (CURRENT_MODULE === 'water') {
                const savedPipeSizes = data.config?.extra?.pipe_sizes;
                if (Array.isArray(savedPipeSizes) && savedPipeSizes.length) {
                    const normalizedSizes = normalizePipeSizeRows(savedPipeSizes);
                    if (normalizedSizes.length) pipeSizesConfig = normalizedSizes;
                }
                renderPipeSizeLegend();
                if (map.getSource('db-pipes')) syncPipeDashLayers();
            }

            renderPlacedItemMarkers();

            map.getSource('db-zones').setData({
                type: 'FeatureCollection',
                features: dbZones.map(z => {
                    const raw = Array.isArray(z.coordinates) ? z.coordinates : [];
                    const ring = raw.map(toLngLat).filter(Boolean);
                    if (ring.length < 3) return null;
                    if (ring[0][0] !== ring[ring.length - 1][0] || ring[0][1] !== ring[ring.length - 1][1]) {
                        ring.push(ring[0]);
                    }
                    return {
                        type: 'Feature',
                        geometry: { type: 'Polygon', coordinates: [ring] },
                        properties: { title: `⬡ ${z.name || 'โซนพื้นที่'}` }
                    };
                }).filter(Boolean)
            });

            if (document.getElementById('cntStations')) document.getElementById('cntStations').textContent = dbStations.length;
            if (document.getElementById('cntNodes')) document.getElementById('cntNodes').textContent = dbNodes.length;
            document.getElementById('cntPipes').textContent = dbPipes.length;
            document.getElementById('cntItems').textContent = dbItems.length;
            document.getElementById('cntZones').textContent = dbZones.length;

            statusEl.innerHTML = `<i class="fas fa-check-circle text-success me-1"></i> ซิงค์ ${MODULE_BADGE} แล้ว (${dbPipes.length} เส้น, ${dbItems.length} จุด)`;

            if (CURRENT_MODULE === 'water' && dbStations.length > 0 && (ORG_DEFAULT.lat === 13.69 && ORG_DEFAULT.lng === 101.2)) {
                map.flyTo({ center: [parseFloat(dbStations[0].lng), parseFloat(dbStations[0].lat)], zoom: 16.2, pitch: 52 });
            }
        } catch (err) {
            console.error(err);
            statusEl.innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-1"></i> โหลดข้อมูลฐานข้อมูลไม่สำเร็จ (ยังทดสอบบนแผนที่ 3D ได้)`;
        }
    }

    // ==================== Undo / Redo History ====================
    function snapshotMeasurePoints(points = measurePoints) {
        return (points || []).map(p => [Number(p[0]), Number(p[1])]);
    }

    function sameMeasurePoints(a, b) {
        if (!Array.isArray(a) || !Array.isArray(b) || a.length !== b.length) return false;
        for (let i = 0; i < a.length; i++) {
            if (Math.abs(Number(a[i][0]) - Number(b[i][0])) > 1e-9) return false;
            if (Math.abs(Number(a[i][1]) - Number(b[i][1])) > 1e-9) return false;
        }
        return true;
    }

    function updateMeasureHistoryButtons() {
        const undoBtn = document.getElementById('btnMeasureUndo');
        const redoBtn = document.getElementById('btnMeasureRedo');
        if (undoBtn) undoBtn.disabled = measureHistoryIndex <= 0;
        if (redoBtn) redoBtn.disabled = measureHistoryIndex >= measureHistory.length - 1;
    }

    function resetMeasureHistory(points = measurePoints) {
        measureHistory = [snapshotMeasurePoints(points)];
        measureHistoryIndex = 0;
        updateMeasureHistoryButtons();
    }

    function recordMeasureHistory() {
        const snap = snapshotMeasurePoints();
        const current = measureHistory[measureHistoryIndex] || [];
        if (sameMeasurePoints(current, snap)) return;
        measureHistory = measureHistory.slice(0, measureHistoryIndex + 1);
        measureHistory.push(snap);
        measureHistoryIndex = measureHistory.length - 1;
        updateMeasureHistoryButtons();
    }

    function applyMeasureHistoryIndex(newIndex) {
        if (newIndex < 0 || newIndex >= measureHistory.length) return;
        measureHistoryIndex = newIndex;
        measurePoints = snapshotMeasurePoints(measureHistory[measureHistoryIndex]);
        selectedEditVertexIdx = null;
        movingEditVertexIdx = null;
        closeEditVertexPopup();
        renderMeasureLayers();
        recomputeDistanceAndScheduleElev();
        if (editingPipeShape) syncEditSaveButtonState();
        updateMeasurePreview();
        updateMeasureHistoryButtons();
    }

    // ==================== Measure & Pre-Click Preview Logic ====================
    function addMeasurePoint(lngLat) {
        measurePoints.push(lngLat);
        renderMeasureLayers();
        recomputeDistanceAndScheduleElev();
        updateMeasurePreview();
        recordMeasureHistory();
    }

    function undoMeasurePoint() {
        if (measureHistoryIndex <= 0) return;
        applyMeasureHistoryIndex(measureHistoryIndex - 1);
    }

    function redoMeasurePoint() {
        if (measureHistoryIndex >= measureHistory.length - 1) return;
        applyMeasureHistoryIndex(measureHistoryIndex + 1);
    }

    function clearMeasurePoints(recordHistory = false) {
        const beforeSnapshot = recordHistory ? snapshotMeasurePoints() : null;
        measurePoints = [];
        elevationProfileData = [];
        renderMeasureLayers();
        clearMeasurePreview();
        if (hoverMarker) {
            hoverMarker.remove();
            hoverMarker = null;
        }
        document.getElementById('statTotalLength').textContent = '0.00 m';
        document.getElementById('statPointCount').textContent = '0 จุด';
        document.getElementById('statMinMaxElev').textContent = '-';
        document.getElementById('statElevDiff').textContent = '-';
        document.getElementById('elevStatusBadge').textContent = 'พร้อมวัด';
        document.getElementById('pipeEngineeringHint').textContent = '📍 คลิกอย่างน้อย 2 จุดเพื่อวัดระยะทางและวิเคราะห์ความลาดชันภูมิประเทศ';
        document.getElementById('btnSaveMeasuredPipe').disabled = false;
        document.getElementById('btnExportKml').disabled = true;
        updateElevationChart([]);

        if (recordHistory) {
            measureHistory = [beforeSnapshot, []];
            measureHistoryIndex = 1;
            updateMeasureHistoryButtons();
        } else {
            resetMeasureHistory([]);
        }
    }

    // ==================== Saved Route (Pipe/Line) Edit Mode ====================
    function getPaletteLineButton(kindOrLevel) {
        const buttons = Array.from(document.querySelectorAll('#gePaletteBar .ge-pal-btn[data-tool="line"]'));
        if (!buttons.length) return null;
        return buttons.find(b => b.dataset.kind === kindOrLevel)
            || buttons.find(b => b.dataset.level === kindOrLevel)
            || null;
    }

    function populateEditPipeSizeOptions(selectedKey) {
        const sel = document.getElementById('editPipeSizeSelect');
        if (!sel) return;
        sel.innerHTML = '<option value="">-- ไม่ระบุขนาด --</option>'
            + pipeSizesConfig.map(s => `<option value="${escapeHtml(s.key)}">${escapeHtml(s.label)}</option>`).join('');
        sel.value = pipeSizesConfig.some(s => s.key === selectedKey) ? selectedKey : '';
    }

    function removeEditVertexMarkers() {
        editVertexMarkers.forEach(m => m.remove());
        editVertexMarkers = [];
        editMidpointMarkers.forEach(m => m.remove());
        editMidpointMarkers = [];
    }

    function updateSelectedVertexBox() {
        const box = document.getElementById('selectedVertexBox');
        if (!box) return;
        if (!editingPipeShape) {
            box.innerHTML = '<span>คลิกจุดสีเหลืองเพื่อแสดงปุ่มลบ/ย้ายที่จุดนั้น หรือลากจุดเพื่อย้าย หรือกด + เพื่อแทรกจุด</span>';
            return;
        }
        if (selectedEditVertexIdx === null || !measurePoints[selectedEditVertexIdx]) {
            box.innerHTML = `<span>จุดทั้งหมด ${measurePoints.length} จุด — คลิกจุดสีเหลืองเพื่อแสดงปุ่มลบ/ย้ายที่จุดนั้น หรือลากจุดเพื่อย้าย หรือกด + เพื่อแทรกจุด</span>`;
            return;
        }
        const pt = measurePoints[selectedEditVertexIdx];
        box.innerHTML = `<span>จุดที่ ${selectedEditVertexIdx + 1}: ${pt[1].toFixed(6)}, ${pt[0].toFixed(6)} <span class="text-info">(ใช้ปุ่มลบ/ย้ายที่จุดนั้น)</span></span>`;
    }

    function closeEditVertexPopup() {
        if (editVertexPopup) {
            editVertexPopup.remove();
            editVertexPopup = null;
        }
    }

    function openEditVertexPopup(idx) {
        closeEditVertexPopup();
        if (!map || !editingPipeShape) return;
        const pt = measurePoints[idx];
        if (!pt) return;
        const html = `
            <div style="display:flex;gap:6px;white-space:nowrap;">
                <button type="button" onclick="event.stopPropagation(); startMoveSelectedEditVertex()" style="padding:4px 8px;border:0;border-radius:6px;background:#f59e0b;color:#111;font-weight:700;font-size:12px;cursor:pointer;">✋ ย้ายจุดนี้</button>
                <button type="button" onclick="event.stopPropagation(); deleteSelectedEditVertex()" style="padding:4px 8px;border:0;border-radius:6px;background:#ef4444;color:#fff;font-weight:700;font-size:12px;cursor:pointer;">🗑️ ลบจุดนี้</button>
            </div>
        `;
        editVertexPopup = new maplibregl.Popup({
            closeButton: false,
            closeOnClick: false,
            offset: 22,
            className: 'ge-vertex-popup'
        }).setLngLat(pt).setHTML(html).addTo(map);
    }

    function renderEditVertexMarkers() {
        closeEditVertexPopup();
        removeEditVertexMarkers();
        if (!map || !editingPipeShape) {
            updateSelectedVertexBox();
            return;
        }

        measurePoints.forEach((pt, idx) => {
            const el = document.createElement('div');
            el.className = 'ge-edit-vertex' + (selectedEditVertexIdx === idx ? ' is-selected' : '');
            el.textContent = String(idx + 1);
            el.title = `จุดที่ ${idx + 1}: ${pt[1].toFixed(6)}, ${pt[0].toFixed(6)} (ลากเพื่อย้าย)`;
            const marker = new maplibregl.Marker({ element: el, draggable: true, anchor: 'center' })
                .setLngLat(pt)
                .addTo(map);

            marker.on('dragstart', () => {
                closeEditVertexPopup();
                movingEditVertexIdx = null;
            });
            marker.on('drag', () => {
                const pos = marker.getLngLat();
                measurePoints[idx] = [pos.lng, pos.lat];
                renderMeasureLayers(true);
            });
            marker.on('dragend', () => {
                const pos = marker.getLngLat();
                measurePoints[idx] = [pos.lng, pos.lat];
                renderMeasureLayers(true);
                recomputeDistanceAndScheduleElev();
                recordMeasureHistory();
                selectedEditVertexIdx = idx;
                renderEditVertexMarkers();
                openEditVertexPopup(idx);
            });
            el.addEventListener('click', (ev) => {
                ev.stopPropagation();
                movingEditVertexIdx = null;
                selectedEditVertexIdx = idx;
                renderEditVertexMarkers();
                openEditVertexPopup(idx);
            });
            editVertexMarkers.push(marker);
        });

        for (let i = 0; i < measurePoints.length - 1; i++) {
            const mid = [
                (measurePoints[i][0] + measurePoints[i + 1][0]) / 2,
                (measurePoints[i][1] + measurePoints[i + 1][1]) / 2
            ];
            const el = document.createElement('div');
            el.className = 'ge-edit-midpoint';
            el.textContent = '+';
            el.title = 'แทรกจุดใหม่ตรงนี้';
            const marker = new maplibregl.Marker({ element: el, anchor: 'center' })
                .setLngLat(mid)
                .addTo(map);
            el.addEventListener('click', (ev) => {
                ev.stopPropagation();
                movingEditVertexIdx = null;
                measurePoints.splice(i + 1, 0, mid);
                selectedEditVertexIdx = i + 1;
                renderMeasureLayers();
                recomputeDistanceAndScheduleElev();
                recordMeasureHistory();
                openEditVertexPopup(i + 1);
            });
            editMidpointMarkers.push(marker);
        }

        updateSelectedVertexBox();
    }

    function syncEditSaveButtonState() {
        const btn = document.getElementById('btnSaveMeasuredPipe');
        if (!btn) return;
        btn.disabled = false;
        btn.innerHTML = editingPipeShape
            ? '<i class="fas fa-save me-1"></i> บันทึกการแก้ไขเส้น'
            : '<i class="fas fa-save me-1"></i> บันทึกแนวเส้นลงระบบ';
    }

    window.deleteSelectedEditVertex = function () {
        if (!editingPipeShape || selectedEditVertexIdx === null) return;
        const deletedIdx = selectedEditVertexIdx;
        closeEditVertexPopup();
        movingEditVertexIdx = null;
        measurePoints.splice(deletedIdx, 1);
        selectedEditVertexIdx = null;
        renderMeasureLayers();
        recomputeDistanceAndScheduleElev();
        syncEditSaveButtonState();
        recordMeasureHistory();
        document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-trash text-warning me-1"></i> ลบจุดที่ ${deletedIdx + 1} แล้ว (เหลือ ${measurePoints.length} จุด)`;
    };

    window.startMoveSelectedEditVertex = function () {
        if (!editingPipeShape || selectedEditVertexIdx === null) return;
        movingEditVertexIdx = selectedEditVertexIdx;
        closeEditVertexPopup();
        const hint = document.getElementById('measureHintText');
        if (hint) hint.textContent = `✋ โหมดย้ายจุดที่ ${movingEditVertexIdx + 1}: คลิกตำแหน่งใหม่บนแผนที่`;
        document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-arrows-alt text-warning me-1"></i> โหมดย้ายจุดที่ ${movingEditVertexIdx + 1}: คลิกตำแหน่งใหม่บนแผนที่`;
        try { map.getCanvas().style.cursor = 'crosshair'; } catch (e) {}
    };

    window.startEditPipeShape = function (shapeId) {
        const pipe = dbPipes.find(p => p.src === 'gis' && Number(p.id) === Number(shapeId));
        if (!pipe) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> ไม่พบข้อมูลแนวเส้นในระบบ';
            return;
        }
        if (editingPipeShape) clearEditModeUI(false);

        const coords = (Array.isArray(pipe.coordinates) ? pipe.coordinates : []).map(toLngLat).filter(Boolean);
        if (coords.length < 2) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> แนวเส้นนี้มีจุดน้อยกว่า 2 จุด';
            return;
        }

        if (placePopup) { placePopup.remove(); placePopup = null; }
        document.querySelectorAll('.maplibregl-popup').forEach(p => p.remove());

        const matchedBtn = getPaletteLineButton(pipe.kind)
            || getPaletteLineButton(pipe.meta?.level)
            || document.querySelector('#gePaletteBar .ge-pal-btn[data-tool="line"]');

        const kindSelect = document.getElementById('editPipeKindSelect');
        if (kindSelect && matchedBtn) kindSelect.value = matchedBtn.dataset.kind || '';
        const nameInput = document.getElementById('editPipeNameInput');
        if (nameInput) nameInput.value = pipe.label || pipe.name || pipe.pipe_code || '';
        populateEditPipeSizeOptions(pipe.meta?.pipe_size_key || pipe.properties?.pipe_size_key || '');

        editingPipeShape = {
            id: pipe.id,
            kind: pipe.kind || matchedBtn?.dataset.kind || '',
            name: pipe.label || pipe.name || pipe.pipe_code || 'แนวเส้น',
            color: pipe.color || pipe.properties?.color || null,
            weight: parseFloat(pipe.weight || pipe.properties?.weight || 4) || 4,
            level: pipe.meta?.level || pipe.kind || 'main',
            line_label: pipe.meta?.line_type_label || pipe.meta?.pipe_type_label || null,
            meta: Object.assign({}, pipe.meta || {})
        };
        measurePoints = coords.map(pt => [pt[0], pt[1]]);
        resetMeasureHistory(measurePoints);
        selectedEditVertexIdx = null;
        movingEditVertexIdx = null;
        closeEditVertexPopup();
        refreshPipeSourceData();

        document.getElementById('geMeasurePanel')?.classList.add('show');
        document.getElementById('pipeEditBanner')?.classList.remove('d-none');
        const btn = document.getElementById('btnSaveMeasuredPipe');
        if (btn) btn.innerHTML = '<i class="fas fa-save me-1"></i> บันทึกการแก้ไขเส้น';
        renderMeasureLayers();
        recomputeDistanceAndScheduleElev();
        syncEditSaveButtonState();
        const hint = document.getElementById('measureHintText');
        if (hint) hint.textContent = '✏️ กำลังแก้ไขแนวเส้น: คลิกจุดเพื่อแสดงปุ่มลบ/ย้ายที่จุดนั้น, ลากจุดเพื่อย้าย, คลิก + เพื่อแทรกจุด หรือคลิกบนแผนที่เพื่อเพิ่มจุด';
        document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-pen text-warning me-1"></i> กำลังแก้ไข "${escapeHtml(pipe.label || pipe.name || 'แนวเส้น')}" (${coords.length} จุด)`;
    };

    function clearEditModeUI(resetMeasure = true) {
        editingPipeShape = null;
        selectedEditVertexIdx = null;
        movingEditVertexIdx = null;
        closeEditVertexPopup();
        removeEditVertexMarkers();
        document.getElementById('pipeEditBanner')?.classList.add('d-none');
        const btn = document.getElementById('btnSaveMeasuredPipe');
        if (btn) btn.innerHTML = '<i class="fas fa-save me-1"></i> บันทึกแนวเส้นลงระบบ';
        updateSelectedVertexBox();
        refreshPipeSourceData();
        if (resetMeasure) clearMeasurePoints();
        updateCursorMode();
        syncEditSaveButtonState();
    }

    window.cancelEditPipeShape = function () {
        clearEditModeUI(true);
    };

    function askRouteName(defaultValue) {
        return new Promise(resolve => {
            const dlg = document.getElementById('geRouteNameDialog');
            const input = document.getElementById('geRouteNameInput');
            const okBtn = document.getElementById('geRouteDialogOk');
            const cancelBtn = document.getElementById('geRouteDialogCancel');
            if (!dlg || !input || !okBtn || !cancelBtn) {
                resolve(defaultValue);
                return;
            }
            input.value = defaultValue;
            dlg.classList.add('show');
            dlg.setAttribute('aria-hidden', 'false');

            const cleanup = (val) => {
                dlg.classList.remove('show');
                dlg.setAttribute('aria-hidden', 'true');
                okBtn.onclick = null;
                cancelBtn.onclick = null;
                input.onkeydown = null;
                resolve(val);
            };
            okBtn.onclick = () => {
                const val = input.value.trim();
                if (!val) return;
                cleanup(val);
            };
            cancelBtn.onclick = () => cleanup(null);
            input.onkeydown = (e) => {
                if (e.key === 'Enter') { e.preventDefault(); okBtn.click(); }
                if (e.key === 'Escape') { e.preventDefault(); cleanup(null); }
            };
            setTimeout(() => { input.focus(); input.select(); }, 30);
        });
    }

    function setEarthFullscreen(on) {
        const wrapper = document.getElementById('earthWrapper');
        if (!wrapper) return;
        isEarthFullscreen = !!on;
        wrapper.classList.toggle('is-fullscreen', isEarthFullscreen);
        document.body.classList.toggle('earth-fullscreen-active', isEarthFullscreen);
        const btn = document.getElementById('btnGeFullscreen');
        if (btn) btn.innerHTML = isEarthFullscreen ? '⛶ ย่อจอ' : '⛶ เต็มจอ';

        if (isEarthFullscreen) {
            try {
                if (!document.fullscreenElement && wrapper.requestFullscreen) {
                    const p = wrapper.requestFullscreen();
                    if (p && typeof p.catch === 'function') p.catch(() => {});
                }
            } catch (err) {}
        } else if (document.fullscreenElement === wrapper) {
            try { document.exitFullscreen?.(); } catch (err) {}
        }
        setTimeout(() => { try { map?.resize(); } catch (err) {} }, 150);
    }

    function captureEarthFullscreen() {
        const wrapper = document.getElementById('earthWrapper');
        return isEarthFullscreen
            || !!wrapper?.classList.contains('is-fullscreen')
            || !!(document.fullscreenElement || document.webkitFullscreenElement);
    }

    async function restoreEarthFullscreen(wasFullscreen) {
        if (!wasFullscreen) return;
        const wrapper = document.getElementById('earthWrapper');
        if (!wrapper) return;
        if (!wrapper.classList.contains('is-fullscreen')) {
            isEarthFullscreen = true;
            wrapper.classList.add('is-fullscreen');
            document.body.classList.add('earth-fullscreen-active');
            const btn = document.getElementById('btnGeFullscreen');
            if (btn) btn.innerHTML = '⛶ ย่อจอ';
        }
        if (!document.fullscreenElement && wrapper.requestFullscreen) {
            try { await wrapper.requestFullscreen(); } catch (err) {}
        }
        setTimeout(() => { try { map?.resize(); } catch (err) {} }, 150);
    }

    function renderMeasureLayers(skipEditHandles = false) {
        if (!map || !map.getSource('measure-points')) return;

        map.getSource('measure-points').setData({
            type: 'FeatureCollection',
            features: measurePoints.map((pt, idx) => ({
                type: 'Feature',
                geometry: { type: 'Point', coordinates: pt },
                properties: { idx }
            }))
        });

        const lineFeatures = measurePoints.length >= 2
            ? [{ type: 'Feature', geometry: { type: 'LineString', coordinates: measurePoints } }]
            : [];

        map.getSource('measure-line').setData({
            type: 'FeatureCollection',
            features: lineFeatures
        });

        if (editingPipeShape && !skipEditHandles) {
            renderEditVertexMarkers();
        }
    }

    function clearMeasurePreview() {
        const tip = document.getElementById('gePreviewTooltip');
        if (tip) tip.style.display = 'none';
        if (map && map.getSource('measure-preview-line')) {
            map.getSource('measure-preview-line').setData({ type: 'FeatureCollection', features: [] });
        }
    }

    function updateMeasurePreview() {
        if (!map || !map.getSource('measure-preview-line')) return;
        if (!isMeasureMode || measurePoints.length === 0 || !lastCursorLngLat || !lastCursorPoint) {
            clearMeasurePreview();
            return;
        }

        const lastPt = measurePoints[measurePoints.length - 1];
        const segDist = haversineMeters(lastPt, lastCursorLngLat);

        let baseDist = 0;
        for (let i = 0; i < measurePoints.length - 1; i++) {
            baseDist += haversineMeters(measurePoints[i], measurePoints[i + 1]);
        }
        const totalProjected = baseDist + segDist;

        map.getSource('measure-preview-line').setData({
            type: 'FeatureCollection',
            features: [{
                type: 'Feature',
                geometry: { type: 'LineString', coordinates: [lastPt, lastCursorLngLat] }
            }]
        });

        const tip = document.getElementById('gePreviewTooltip');
        const wrapper = document.getElementById('earthWrapper');
        if (!tip || !wrapper) return;

        const fmtTotal = totalProjected >= 1000
            ? `${totalProjected.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} m (${(totalProjected / 1000).toFixed(2)} km)`
            : `${totalProjected.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} m`;

        tip.innerHTML = `${fmtTotal}<small>ช่วงนี้ +${segDist.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} m</small>`;
        tip.style.display = 'block';

        const maxLeft = Math.max(12, wrapper.clientWidth - tip.offsetWidth - 14);
        const maxTop = Math.max(12, wrapper.clientHeight - tip.offsetHeight - 14);
        tip.style.left = `${Math.min(maxLeft, Math.max(12, lastCursorPoint.x + 16))}px`;
        tip.style.top = `${Math.min(maxTop, Math.max(12, lastCursorPoint.y + 16))}px`;
    }

    function haversineMeters(lngLatA, lngLatB) {
        const R = 6371000;
        const toRad = d => (d * Math.PI) / 180;
        const dLat = toRad(lngLatB[1] - lngLatA[1]);
        const dLng = toRad(lngLatB[0] - lngLatA[0]);
        const lat1 = toRad(lngLatA[1]);
        const lat2 = toRad(lngLatB[1]);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;
        return 2 * R * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    function formatLength(meters) {
        if (meters >= 1000) {
            return `${meters.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} m (${(meters / 1000).toFixed(2)} km)`;
        }
        return `${meters.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} m`;
    }

    function samplePointsAlongPath(points, maxSamples = 60) {
        if (points.length < 2) return [];
        const segLens = [];
        let total = 0;
        for (let i = 0; i < points.length - 1; i++) {
            const len = haversineMeters(points[i], points[i + 1]);
            segLens.push(len);
            total += len;
        }
        if (total <= 0) return [{ lng: points[0][0], lat: points[0][1], dist: 0 }];

        const count = Math.min(maxSamples, Math.max(12, Math.ceil(total / 20)));
        const samples = [];
        for (let s = 0; s <= count; s++) {
            const targetDist = (total * s) / count;
            let acc = 0;
            let placed = false;
            for (let i = 0; i < segLens.length; i++) {
                const seg = segLens[i];
                if (acc + seg >= targetDist || i === segLens.length - 1) {
                    const ratio = seg > 0 ? Math.min(1, Math.max(0, (targetDist - acc) / seg)) : 0;
                    const lng = points[i][0] + (points[i + 1][0] - points[i][0]) * ratio;
                    const lat = points[i][1] + (points[i + 1][1] - points[i][1]) * ratio;
                    samples.push({ lng, lat, dist: targetDist });
                    placed = true;
                    break;
                }
                acc += seg;
            }
            if (!placed) {
                const last = points[points.length - 1];
                samples.push({ lng: last[0], lat: last[1], dist: total });
            }
        }
        return samples;
    }

    function recomputeDistanceAndScheduleElev() {
        document.getElementById('statPointCount').textContent = `${measurePoints.length} จุด`;

        let totalDist = 0;
        for (let i = 0; i < measurePoints.length - 1; i++) {
            totalDist += haversineMeters(measurePoints[i], measurePoints[i + 1]);
        }
        document.getElementById('statTotalLength').textContent = formatLength(totalDist);

        const canExport = measurePoints.length >= 2;
        document.getElementById('btnSaveMeasuredPipe').disabled = false;
        document.getElementById('btnExportKml').disabled = !canExport;

        if (!canExport) {
            document.getElementById('statMinMaxElev').textContent = '-';
            document.getElementById('statElevDiff').textContent = '-';
            document.getElementById('elevStatusBadge').textContent = 'ต้องการอีก 1 จุด';
            updateElevationChart([]);
            return;
        }

        clearTimeout(elevFetchTimeout);
        document.getElementById('elevStatusBadge').innerHTML = '<i class="fas fa-spinner fa-spin"></i> ดึงความสูง...';
        elevFetchTimeout = setTimeout(() => fetchElevationForPath(measurePoints, totalDist), 280);
    }

    async function fetchElevationForPath(points, totalDist) {
        const samples = samplePointsAlongPath(points, 55);
        if (samples.length < 2) return;

        let elevations = null;
        let sourceLabel = 'Open-Meteo DEM';

        try {
            const lats = samples.map(s => s.lat.toFixed(6)).join(',');
            const lngs = samples.map(s => s.lng.toFixed(6)).join(',');
            const url = `https://api.open-meteo.com/v1/elevation?latitude=${lats}&longitude=${lngs}`;
            const res = await fetch(url);
            if (!res.ok) throw new Error('Open-Meteo HTTP ' + res.status);
            const json = await res.json();
            if (Array.isArray(json.elevation) && json.elevation.length === samples.length) {
                elevations = json.elevation.map(v => parseFloat(v));
            }
        } catch (err) {
            console.warn('Open-Meteo fallback to local MapLibre terrain query:', err);
        }

        if (!elevations && map && map.getTerrain()) {
            sourceLabel = 'Terrarium 3D DEM';
            elevations = samples.map(s => {
                const h = map.queryTerrainElevation([s.lng, s.lat]);
                return h !== null && !isNaN(h) ? h / currentExaggeration : 0;
            });
        }

        if (!elevations) {
            document.getElementById('elevStatusBadge').textContent = 'ดึงข้อมูลไม่สำเร็จ';
            return;
        }

        elevationProfileData = samples.map((s, idx) => ({
            dist: s.dist,
            elev: Number(elevations[idx].toFixed(1)),
            lng: s.lng,
            lat: s.lat
        }));

        const elevValues = elevationProfileData.map(d => d.elev);
        const minE = Math.min(...elevValues);
        const maxE = Math.max(...elevValues);
        const netDiff = elevValues[elevValues.length - 1] - elevValues[0];
        const slopePct = totalDist > 0 ? ((Math.abs(netDiff) / totalDist) * 100).toFixed(2) : '0.00';

        document.getElementById('statMinMaxElev').textContent = `${minE.toFixed(1)} – ${maxE.toFixed(1)} m`;
        const arrow = netDiff < -0.5 ? '↘ ลงเนิน' : (netDiff > 0.5 ? '↗ ขึ้นเนิน' : '➡ ราบ');
        document.getElementById('statElevDiff').textContent = `${netDiff >= 0 ? '+' : ''}${netDiff.toFixed(1)} m (${arrow})`;
        document.getElementById('elevStatusBadge').textContent = sourceLabel;

        const hintEl = document.getElementById('pipeEngineeringHint');
        if (CURRENT_MODULE === 'water') {
            if (netDiff < -1.0) {
                hintEl.className = 'text-xs text-success mt-2';
                hintEl.textContent = `✅ น้ำไหลตามแรงโน้มถ่วงได้ดี (ต้นทางสูงกว่าปลายทาง ${Math.abs(netDiff).toFixed(1)} ม. • ความชัน ${slopePct}%)`;
            } else if (netDiff > 1.0) {
                hintEl.className = 'text-xs text-warning mt-2';
                hintEl.textContent = `⚠️ ปลายทางสูงกว่าต้นทาง +${netDiff.toFixed(1)} ม. (ความชัน ${slopePct}%) — ต้องคำนวณแรงดันปั๊ม/เช็ควาล์ว`;
            } else {
                hintEl.className = 'text-xs text-info mt-2';
                hintEl.textContent = `ℹ️ พื้นที่ค่อนข้างราบเรียบ (ต่างระดับ ${netDiff.toFixed(1)} ม. • ความชัน ${slopePct}%)`;
            }
        } else {
            hintEl.className = 'text-xs text-info mt-2';
            hintEl.textContent = `📐 ความต่างระดับ ${netDiff >= 0 ? '+' : ''}${netDiff.toFixed(1)} ม. (ความชันเฉลี่ย ${slopePct}%)`;
        }

        updateElevationChart(elevationProfileData);
    }

    function initElevationChart() {
        const ctx = document.getElementById('elevationChart').getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 175);
        gradient.addColorStop(0, 'rgba(56, 189, 248, 0.48)');
        gradient.addColorStop(1, 'rgba(56, 189, 248, 0.03)');

        elevChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'ความสูง (เมตร รทก.)',
                    data: [],
                    borderColor: '#38bdf8',
                    borderWidth: 2,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.25,
                    pointRadius: 0,
                    pointHoverRadius: 5,
                    pointHoverBackgroundColor: '#facc15'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.92)',
                        titleColor: '#facc15',
                        bodyColor: '#fff',
                        callbacks: {
                            title: (items) => `ระยะทาง: ${items[0]?.label || ''}`,
                            label: (item) => `ระดับสูง: ${item.parsed.y} ม.`
                        }
                    }
                },
                scales: {
                    x: { ticks: { color: '#94a3b8', font: { size: 10 }, maxTicksLimit: 5 }, grid: { color: 'rgba(148, 163, 184, 0.12)' } },
                    y: { ticks: { color: '#94a3b8', font: { size: 10 }, callback: v => `${v} m` }, grid: { color: 'rgba(148, 163, 184, 0.14)' } }
                },
                onHover: (evt, activeEls) => {
                    if (!map) return;
                    if (activeEls && activeEls.length > 0) {
                        const pt = elevationProfileData[activeEls[0].index];
                        if (pt) {
                            if (!hoverMarker) {
                                const el = document.createElement('div');
                                el.style.cssText = 'width:14px;height:14px;border-radius:50%;background:#facc15;border:2px solid #0f172a;box-shadow:0 0 10px #facc15;';
                                hoverMarker = new maplibregl.Marker({ element: el }).setLngLat([pt.lng, pt.lat]).addTo(map);
                            } else {
                                hoverMarker.setLngLat([pt.lng, pt.lat]);
                            }
                        }
                    }
                }
            }
        });
    }

    function updateElevationChart(data) {
        if (!elevChart) return;
        elevChart.data.labels = data.map(d => `${Math.round(d.dist)} m`);
        elevChart.data.datasets[0].data = data.map(d => d.elev);
        elevChart.update('none');
    }

    // ==================== Custom Asset Markers (Place / Move / Edit) ====================
    function renderPlacedItemMarkers() {
        placedItemMarkers.forEach(m => m.remove());
        placedItemMarkers = [];

        const showItems = document.getElementById('chkLyrItems')?.checked ?? true;
        if (!showItems) return;

        dbItems.filter(it => it.lat && it.lng).forEach(it => {
            const meta = MODULE_ICON_META[it.item_type] || MODULE_ICON_META[CURRENT_MODULE] || MODULE_ICON_META.water;
            const el = document.createElement('div');
            el.className = 'ge-water-pin';
            const badgeHtml = meta.pinSvg
                ? `<div class="ge-water-pin-svg">${meta.pinSvg}</div>`
                : `<div class="ge-water-pin-badge" style="background:${meta.color};">${meta.emoji}</div>`;
            el.innerHTML = `
                ${badgeHtml}
                <div class="ge-water-pin-label">${escapeHtml(it.name || it.item_code || meta.label)}</div>
            `;

            const marker = new maplibregl.Marker({ element: el, anchor: 'center', draggable: false })
                .setLngLat([parseFloat(it.lng), parseFloat(it.lat)])
                .addTo(map);

            marker.on('dragend', async () => {
                const pos = marker.getLngLat();
                el.classList.remove('is-dragging');
                marker.setDraggable(false);
                await saveItemPointToDB({
                    id: it.id,
                    module: CURRENT_MODULE,
                    item_code: it.item_code,
                    name: it.name,
                    item_type: it.item_type,
                    lat: Number(pos.lat.toFixed(6)),
                    lng: Number(pos.lng.toFixed(6)),
                    village: it.village,
                    note: it.note
                }, true);
            });

            el.addEventListener('click', (ev) => {
                if (activeTool.mode === 'line') {
                    ev.stopPropagation();
                    addMeasurePoint([parseFloat(it.lng), parseFloat(it.lat)]);
                    return;
                }
                if (activeTool.mode === 'icon') return;
                ev.stopPropagation();

                const popupHtml = `
                    <div style="min-width:210px;">
                        <div class="fw-bold text-dark mb-1">${meta.iconHtml || meta.emoji} ${escapeHtml(it.name || meta.label)}</div>
                        <div class="text-xs text-muted mb-1">ประเภท: <b>${escapeHtml(meta.label)}</b> • รหัส: <b>${escapeHtml(it.item_code)}</b></div>
                        <div class="text-xs text-muted mb-1">พิกัด: ${Number(it.lat).toFixed(6)}, ${Number(it.lng).toFixed(6)}</div>
                        ${it.note ? `<div class="text-xs text-dark bg-light p-1 rounded mb-2">${escapeHtml(it.note)}</div>` : ''}
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <button type="button" class="btn btn-xs btn-primary flex-fill mb-0" onclick="openEditIconPopup(${it.id})">✏️ แก้ไขข้อมูล</button>
                            <button type="button" class="btn btn-xs btn-outline-warning flex-fill mb-0" onclick="enableMoveIconMarker(${it.id})">✋ ย้ายตำแหน่ง</button>
                            <button type="button" class="btn btn-xs btn-outline-danger mb-0" onclick="deleteItemPointFromDB(${it.id})">🗑️ ลบ</button>
                        </div>
                    </div>
                `;
                if (placePopup) placePopup.remove();
                placePopup = new maplibregl.Popup({ offset: 18 }).setLngLat([parseFloat(it.lng), parseFloat(it.lat)]).setHTML(popupHtml).addTo(map);
            });

            marker._itemId = it.id;
            placedItemMarkers.push(marker);
        });
    }

    window.enableMoveIconMarker = function (itemId) {
        if (placePopup) placePopup.remove();
        const found = placedItemMarkers.find(m => m._itemId === itemId);
        if (!found) return;
        found.setDraggable(true);
        found.getElement().classList.add('is-dragging');
        document.getElementById('measureHintText').textContent = '✋ ลากไอคอนที่กระพริบไปยังตำแหน่งใหม่แล้วปล่อยเมาส์ เพื่อบันทึกพิกัดอัตโนมัติ';
    };

    window.openEditIconPopup = function (itemId) {
        const it = dbItems.find(i => Number(i.id) === Number(itemId));
        if (!it) return;
        const meta = MODULE_ICON_META[it.item_type] || MODULE_ICON_META[CURRENT_MODULE] || MODULE_ICON_META.water;
        const formId = `editItemForm_${it.id}`;
        const typeOptions = Object.entries(MODULE_ICON_META)
            .map(([key, m]) => `<option value="${escapeHtml(key)}" ${key === it.item_type ? 'selected' : ''}>${m.emoji} ${escapeHtml(m.label)}</option>`)
            .join('');
        const html = `
            <div style="min-width:255px;">
                <div class="fw-bold text-dark mb-2">${meta.iconHtml || meta.emoji} แก้ไขข้อมูลหมุด</div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">รหัสจุด</label>
                    <input type="text" id="${formId}_code" class="form-control form-control-sm" value="${escapeHtml(it.item_code || '')}">
                </div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">ชื่อจุด / รายละเอียด</label>
                    <input type="text" id="${formId}_name" class="form-control form-control-sm" value="${escapeHtml(it.name || '')}">
                </div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">ประเภทหมุด</label>
                    <select id="${formId}_type" class="form-control form-control-sm">${typeOptions}</select>
                </div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">หมายเหตุ</label>
                    <input type="text" id="${formId}_note" class="form-control form-control-sm" value="${escapeHtml(it.note || '')}">
                </div>
                <div class="row g-1 mb-2">
                    <div class="col-6">
                        <label class="text-xxs text-muted mb-0">ละติจูด (Lat)</label>
                        <input type="number" step="0.000001" id="${formId}_lat" class="form-control form-control-sm" value="${Number(it.lat).toFixed(6)}">
                    </div>
                    <div class="col-6">
                        <label class="text-xxs text-muted mb-0">ลองจิจูด (Lng)</label>
                        <input type="number" step="0.000001" id="${formId}_lng" class="form-control form-control-sm" value="${Number(it.lng).toFixed(6)}">
                    </div>
                </div>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-success flex-fill mb-0" onclick="submitEditIconForm('${formId}', ${it.id})">💾 บันทึกการแก้ไข</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary mb-0" onclick="placePopup && placePopup.remove()">ยกเลิก</button>
                </div>
            </div>
        `;
        if (placePopup) placePopup.remove();
        placePopup = new maplibregl.Popup({ closeOnClick: false, offset: 18 })
            .setLngLat([parseFloat(it.lng), parseFloat(it.lat)])
            .setHTML(html)
            .addTo(map);
    };

    window.submitEditIconForm = async function (formId, itemId) {
        const original = dbItems.find(i => Number(i.id) === Number(itemId));
        const code = document.getElementById(`${formId}_code`)?.value?.trim();
        const name = document.getElementById(`${formId}_name`)?.value?.trim();
        const itemType = document.getElementById(`${formId}_type`)?.value;
        const note = document.getElementById(`${formId}_note`)?.value?.trim();
        const lat = parseFloat(document.getElementById(`${formId}_lat`)?.value);
        const lng = parseFloat(document.getElementById(`${formId}_lng`)?.value);
        if (!code) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> กรุณาระบุรหัสจุด';
            return;
        }
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> พิกัดไม่ถูกต้อง';
            return;
        }
        const payload = {
            id: itemId,
            module: CURRENT_MODULE,
            item_code: code,
            name: name || code,
            item_type: itemType || original?.item_type || CURRENT_MODULE,
            lat: Number(lat.toFixed(6)),
            lng: Number(lng.toFixed(6)),
            note: note || null
        };
        ['category', 'village', 'status', 'condition', 'year_be', 'area_sqm', 'value_baht', 'owner'].forEach(k => {
            if (original && original[k] !== undefined && original[k] !== null) payload[k] = original[k];
        });
        if (original && Array.isArray(original.meta)) payload.meta = original.meta;
        await saveItemPointToDB(payload, false);
    };

    function openIconPlacePopup(lngLat) {
        const meta = MODULE_ICON_META[activeTool.iconType] || MODULE_ICON_META[CURRENT_MODULE] || MODULE_ICON_META.water;
        const nextNum = String(dbItems.filter(i => i.item_type === activeTool.iconType).length + 1).padStart(4, '0');
        const autoCode = `${meta.prefix}-${nextNum}`;
        const defaultName = `${meta.label} #${parseInt(nextNum, 10)}`;

        const formId = `placeForm_${Date.now()}`;
        const html = `
            <div style="min-width:235px;">
                <div class="fw-bold text-dark mb-2">${meta.iconHtml || meta.emoji} วาง ${escapeHtml(meta.label)}</div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">รหัสจุด</label>
                    <input type="text" id="${formId}_code" class="form-control form-control-sm" value="${escapeHtml(autoCode)}">
                </div>
                <div class="mb-1">
                    <label class="text-xxs text-muted mb-0">ชื่อจุด / รายละเอียด</label>
                    <input type="text" id="${formId}_name" class="form-control form-control-sm" value="${escapeHtml(defaultName)}">
                </div>
                <div class="mb-2">
                    <label class="text-xxs text-muted mb-0">หมายเหตุ (ถ้ามี)</label>
                    <input type="text" id="${formId}_note" class="form-control form-control-sm" placeholder="ระบุสถานที่ / ขนาด / รายละเอียด">
                </div>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-xs btn-primary flex-fill mb-0" onclick="submitPlaceIconForm('${formId}', '${activeTool.iconType}', ${lngLat[1]}, ${lngLat[0]})">💾 บันทึกจุด</button>
                    <button type="button" class="btn btn-xs btn-outline-secondary mb-0" onclick="placePopup && placePopup.remove()">ยกเลิก</button>
                </div>
            </div>
        `;
        if (placePopup) placePopup.remove();
        placePopup = new maplibregl.Popup({ closeOnClick: false, offset: 14 }).setLngLat(lngLat).setHTML(html).addTo(map);
    }

    window.submitPlaceIconForm = async function (formId, iconType, lat, lng) {
        const code = document.getElementById(`${formId}_code`)?.value?.trim();
        const name = document.getElementById(`${formId}_name`)?.value?.trim();
        const note = document.getElementById(`${formId}_note`)?.value?.trim();
        if (!code) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> กรุณาระบุรหัสจุด';
            return;
        }
        await saveItemPointToDB({
            module: CURRENT_MODULE,
            item_code: code,
            name: name || code,
            item_type: iconType,
            lat: Number(lat.toFixed(6)),
            lng: Number(lng.toFixed(6)),
            status: 'good',
            note: note || null
        }, false);
    };

    async function saveItemPointToDB(payload, silent = false) {
        const wasFullscreen = captureEarthFullscreen();
        try {
            const res = await fetch(`${API_BASE}/item`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!res.ok || !json.ok) throw new Error(json.message || 'บันทึกจุดไม่สำเร็จ');
            if (placePopup) placePopup.remove();
            await loadSmartUtilityData();
            await restoreEarthFullscreen(wasFullscreen);
            if (!silent) {
                document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-check-circle text-success me-1"></i> บันทึกจุด "${escapeHtml(payload.name)}" สำเร็จ`;
            }
        } catch (err) {
            console.error(err);
            await restoreEarthFullscreen(wasFullscreen);
            document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-1"></i> บันทึกจุดไม่สำเร็จ: ${escapeHtml(err.message)}`;
        }
    }

    window.deleteItemPointFromDB = async function (itemId) {
        if (!confirm('ยืนยันลบจุด/ไอคอนนี้?')) return;
        try {
            const res = await fetch(`${API_BASE}/item/${itemId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok || !json.ok) throw new Error('ลบจุดไม่สำเร็จ');
            if (placePopup) placePopup.remove();
            loadSmartUtilityData();
        } catch (err) {
            alert('ไม่สามารถลบจุดได้: ' + err.message);
        }
    };

    window.deleteShapePipeFromDB = async function (shapeId) {
        if (!confirm('ยืนยันลบแนวเส้นนี้?')) return;
        try {
            const res = await fetch(`${API_BASE}/shape/${shapeId}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok || !json.ok) throw new Error('ลบแนวเส้นไม่สำเร็จ');
            document.querySelectorAll('.maplibregl-popup').forEach(p => p.remove());
            loadSmartUtilityData();
        } catch (err) {
            alert('ไม่สามารถลบแนวเส้นได้: ' + err.message);
        }
    };

    // ==================== Controls & Tool Palette ====================
    function updateCursorMode() {
        const canvas = map.getCanvas();
        const btn = document.getElementById('btnToggleMeasure');
        const hint = document.getElementById('measureHintText');
        const badge = document.getElementById('activeDrawBadge');

        if (activeTool.mode === 'line') {
            isMeasureMode = true;
            canvas.style.cursor = 'crosshair';
            btn.classList.add('active-measure');
            if (badge) {
                badge.textContent = activeTool.label;
                badge.style.background = activeTool.color;
            }
            if (map.getLayer('lyr-measure-line')) {
                map.setPaintProperty('lyr-measure-line', 'line-color', activeTool.color || '#facc15');
                map.setPaintProperty('lyr-measure-line', 'line-width', activeTool.weight || 4.5);
            }
            hint.textContent = `กำลังลากเส้น [${activeTool.label}] — คลิกทีละจุดบนแผนที่ (ดับเบิลคลิกหรือกดบันทึกเพื่อจบเส้น)`;
            updateMeasurePreview();
        } else if (activeTool.mode === 'icon') {
            isMeasureMode = false;
            canvas.style.cursor = 'copy';
            btn.classList.remove('active-measure');
            if (badge) {
                badge.textContent = `วางไอคอน: ${activeTool.label}`;
                badge.style.background = activeTool.color;
            }
            hint.textContent = `โหมดวางไอคอน: คลิกบนแผนที่เพื่อวาง [${activeTool.emoji} ${activeTool.label}]`;
            clearMeasurePreview();
        } else {
            isMeasureMode = false;
            canvas.style.cursor = '';
            btn.classList.remove('active-measure');
            if (badge) {
                badge.textContent = 'เลือก / ย้าย';
                badge.style.background = '#475569';
            }
            hint.textContent = 'โหมดเลือก/ย้าย: คลิกที่ไอคอนหรือแนวเส้นเพื่อดูรายละเอียด แก้ไข ย้ายตำแหน่ง หรือลบ';
            clearMeasurePreview();
        }
    }

    function selectPaletteTool(btnEl) {
        if (editingPipeShape) clearEditModeUI(true);
        if (btnEl.dataset.tool === 'config_pipe_size') {
            openPipeSizeConfigModal();
            return;
        }
        document.querySelectorAll('#gePaletteBar .ge-pal-btn').forEach(b => b.classList.remove('active'));
        btnEl.classList.add('active');

        const toolMode = btnEl.dataset.tool;
        if (toolMode === 'line') {
            activeTool = {
                mode: 'line',
                kind: btnEl.dataset.kind || 'main',
                level: btnEl.dataset.level || 'main',
                color: btnEl.dataset.color || '#2563eb',
                weight: parseFloat(btnEl.dataset.weight || '4.5'),
                label: btnEl.dataset.label || 'แนวเส้น',
                iconType: null,
                prefix: CURRENT_MODULE.toUpperCase(),
                emoji: '📏'
            };
            document.getElementById('geMeasurePanel').classList.add('show');
        } else if (toolMode === 'icon') {
            activeTool = {
                mode: 'icon',
                kind: null,
                level: null,
                color: btnEl.dataset.color || '#0284c7',
                weight: 4,
                label: btnEl.dataset.label || 'จุด',
                iconType: btnEl.dataset.iconType || CURRENT_MODULE,
                prefix: btnEl.dataset.prefix || CURRENT_MODULE.toUpperCase(),
                emoji: btnEl.dataset.emoji || '📍'
            };
        } else {
            activeTool = {
                mode: 'select',
                kind: null,
                level: null,
                color: '#475569',
                weight: 4,
                label: 'เลือก/ย้าย',
                iconType: null,
                prefix: CURRENT_MODULE.toUpperCase(),
                emoji: '👆'
            };
        }
        updateCursorMode();
    }

    function setupEarthUI() {
        document.querySelectorAll('#gePaletteBar .ge-pal-btn').forEach(btn => {
            btn.addEventListener('click', () => selectPaletteTool(btn));
        });

        document.getElementById('activePipeSizeSelect')?.addEventListener('change', (e) => {
            activePipeSizeKey = e.target.value || activePipeSizeKey;
            renderPipeSizeLegend();
            const statusEl = document.getElementById('dbSyncStatus');
            if (statusEl && activePipeSizeKey) {
                statusEl.innerHTML = `<i class="fas fa-ruler-horizontal text-info me-1"></i> ขนาดท่อที่เลือก: <b>${escapeHtml(activePipeSizeKey)}</b>`;
            }
        });

        document.getElementById('btnToggleMeasure').addEventListener('click', () => {
            if (activeTool.mode === 'line') {
                const selBtn = document.querySelector('#gePaletteBar .ge-pal-btn[data-tool="select"]');
                if (selBtn) selectPaletteTool(selBtn);
            } else {
                const firstLineBtn = document.querySelector('#gePaletteBar .ge-pal-btn[data-tool="line"]');
                if (firstLineBtn) selectPaletteTool(firstLineBtn);
                document.getElementById('geMeasurePanel').classList.add('show');
            }
        });

        document.getElementById('btnMinimizeMeasure').addEventListener('click', () => {
            document.getElementById('geMeasurePanel').classList.toggle('show');
        });

        document.getElementById('btnMeasureUndo').addEventListener('click', undoMeasurePoint);
        document.getElementById('btnMeasureRedo')?.addEventListener('click', redoMeasurePoint);
        document.getElementById('btnMeasureClear').addEventListener('click', () => clearMeasurePoints(true));
        updateMeasureHistoryButtons();

        document.getElementById('btnToggle3D').addEventListener('click', () => {
            is3DEnabled = !is3DEnabled;
            document.getElementById('lbl3dState').textContent = is3DEnabled ? 'เปิด' : '2D';
            document.getElementById('chkTerrain3d').checked = is3DEnabled;
            if (is3DEnabled) {
                map.setTerrain({ source: 'terrain-dem', exaggeration: currentExaggeration });
                map.easeTo({ pitch: 55, duration: 600 });
            } else {
                map.setTerrain(null);
                map.easeTo({ pitch: 0, bearing: 0, duration: 600 });
            }
        });

        document.getElementById('chkTerrain3d').addEventListener('change', (e) => {
            is3DEnabled = e.target.checked;
            document.getElementById('lbl3dState').textContent = is3DEnabled ? 'เปิด' : '2D';
            if (is3DEnabled) {
                map.setTerrain({ source: 'terrain-dem', exaggeration: currentExaggeration });
                if (map.getPitch() < 15) map.easeTo({ pitch: 52, duration: 500 });
            } else {
                map.setTerrain(null);
                map.easeTo({ pitch: 0, duration: 500 });
            }
        });

        document.getElementById('rangeExag').addEventListener('input', (e) => {
            currentExaggeration = parseFloat(e.target.value);
            document.getElementById('lblExag').textContent = `${currentExaggeration}x`;
            if (is3DEnabled) map.setTerrain({ source: 'terrain-dem', exaggeration: currentExaggeration });
        });

        document.getElementById('btnCycleTile').addEventListener('click', () => {
            const order = ['hybrid', 'esri', 'osm'];
            const labels = { hybrid: 'ดาวเทียม + ชื่อ', esri: 'ดาวเทียม (Esri)', osm: 'แผนที่ถนน' };
            const next = order[(order.indexOf(currentTileMode) + 1) % order.length];
            currentTileMode = next;
            document.getElementById('lblTileName').textContent = labels[next];
            map.setLayoutProperty('layer-hybrid', 'visibility', next === 'hybrid' ? 'visible' : 'none');
            map.setLayoutProperty('layer-esri',   'visibility', next === 'esri'   ? 'visible' : 'none');
            map.setLayoutProperty('layer-osm',    'visibility', next === 'osm'    ? 'visible' : 'none');
        });

        document.getElementById('btnToggleLayers').addEventListener('click', () => {
            document.getElementById('geLayerPanel').classList.toggle('show');
        });
        document.getElementById('btnCloseLayerPanel').addEventListener('click', () => {
            document.getElementById('geLayerPanel').classList.remove('show');
        });

        document.querySelectorAll('.ge-layer-chk').forEach(chk => {
            chk.addEventListener('change', (e) => {
                const vis = e.target.checked ? 'visible' : 'none';
                const grp = e.target.dataset.layer;
                const mapLayers = {
                    stations: ['lyr-db-stations'],
                    pipes: ['lyr-db-pipes', 'lyr-db-pipes-casing'],
                    nodes: ['lyr-db-nodes'],
                    zones: ['lyr-db-zones-fill', 'lyr-db-zones-line']
                };
                (mapLayers[grp] || []).forEach(id => {
                    if (map.getLayer(id)) map.setLayoutProperty(id, 'visibility', vis);
                });
                if (grp === 'items') renderPlacedItemMarkers();
            });
        });

        document.getElementById('btnGeFullscreen').addEventListener('click', () => {
            setEarthFullscreen(!isEarthFullscreen);
        });

        document.getElementById('btnResetNorth').addEventListener('click', () => {
            map.easeTo({ bearing: 0, pitch: is3DEnabled ? 52 : 0, duration: 500 });
        });

        document.getElementById('btnJumpOrg').addEventListener('click', () => {
            map.flyTo({ center: [ORG_DEFAULT.lng, ORG_DEFAULT.lat], zoom: 16.5, pitch: is3DEnabled ? 52 : 0 });
        });

        document.getElementById('btnJumpSample')?.addEventListener('click', () => {
            map.flyTo({ center: [HONG_SAENG_SAMPLE.lng, HONG_SAENG_SAMPLE.lat], zoom: HONG_SAENG_SAMPLE.zoom, pitch: is3DEnabled ? 55 : 0 });
        });

        document.getElementById('btnLoadSampleRoute')?.addEventListener('click', () => {
            const firstLineBtn = document.querySelector('#gePaletteBar .ge-pal-btn[data-tool="line"]');
            if (firstLineBtn) selectPaletteTool(firstLineBtn);
            map.flyTo({ center: [HONG_SAENG_SAMPLE.lng, HONG_SAENG_SAMPLE.lat], zoom: HONG_SAENG_SAMPLE.zoom, pitch: is3DEnabled ? 55 : 0 });
            measurePoints = [...HONG_SAENG_SAMPLE.samplePath];
            measureHistory = [[], snapshotMeasurePoints(measurePoints)];
            measureHistoryIndex = 1;
            updateMeasureHistoryButtons();
            renderMeasureLayers();
            recomputeDistanceAndScheduleElev();
        });

        document.getElementById('geStationJump')?.addEventListener('change', (e) => {
            const opt = e.target.selectedOptions[0];
            const lat = parseFloat(opt?.dataset?.lat);
            const lng = parseFloat(opt?.dataset?.lng);
            if (!isNaN(lat) && !isNaN(lng)) map.flyTo({ center: [lng, lat], zoom: 17, pitch: is3DEnabled ? 52 : 0 });
        });

        const searchInput = document.getElementById('geSearchInput');
        document.getElementById('btnGeSearch').addEventListener('click', () => performSearch(searchInput.value));
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { e.preventDefault(); performSearch(searchInput.value); }
        });

        document.getElementById('btnSaveMeasuredPipe').addEventListener('click', saveMeasuredPipeToDB);
        document.getElementById('btnExportKml').addEventListener('click', exportMeasuredKML);
    }

    async function performSearch(query) {
        const q = (query || '').trim();
        const box = document.getElementById('geSearchResults');
        if (!q) { box.classList.remove('show'); return; }

        const results = [];
        dbStations.forEach(s => {
            if (`${s.name} ${s.code}`.toLowerCase().includes(q.toLowerCase())) {
                results.push({ label: `🏭 สถานี: ${s.name} (${s.code})`, lng: parseFloat(s.lng), lat: parseFloat(s.lat), zoom: 17.5 });
            }
        });
        dbItems.forEach(i => {
            if (`${i.name || ''} ${i.item_code || ''}`.toLowerCase().includes(q.toLowerCase())) {
                const em = (MODULE_ICON_META[i.item_type] || MODULE_ICON_META[CURRENT_MODULE] || MODULE_ICON_META.water).emoji;
                results.push({ label: `${em} ${i.item_code} - ${i.name || ''}`, lng: parseFloat(i.lng), lat: parseFloat(i.lat), zoom: 18 });
            }
        });

        try {
            const url = `https://nominatim.openstreetmap.org/search?format=json&limit=5&countrycodes=th&q=${encodeURIComponent(q)}`;
            const res = await fetch(url, { headers: { 'Accept-Language': 'th,en' } });
            const places = await res.json();
            (places || []).forEach(p => {
                results.push({ label: `📍 ${p.display_name}`, lng: parseFloat(p.lon), lat: parseFloat(p.lat), zoom: 16.5 });
            });
        } catch (err) {
            console.warn('Nominatim search error:', err);
        }

        if (results.length === 0) {
            box.innerHTML = `<div class="ge-search-item text-muted">ไม่พบผลลัพธ์สำหรับ "${escapeHtml(q)}"</div>`;
        } else {
            box.innerHTML = results.map((r, idx) => `<div class="ge-search-item" data-idx="${idx}">${escapeHtml(r.label)}</div>`).join('');
            box.querySelectorAll('.ge-search-item').forEach((el, idx) => {
                el.addEventListener('click', () => {
                    const item = results[idx];
                    map.flyTo({ center: [item.lng, item.lat], zoom: item.zoom, pitch: is3DEnabled ? 52 : 0 });
                    box.classList.remove('show');
                });
            });
        }
        box.classList.add('show');
    }

    async function saveMeasuredPipeToDB() {
        const wasFullscreen = captureEarthFullscreen();
        const isEditing = !!editingPipeShape;

        // แก้ไขเส้นเดิมแล้วเหลือ کمترจาก 2 จุด: ลบแนวเส้นเดิมออกจากระบบทันที
        if (isEditing && measurePoints.length < 2) {
            const shapeId = editingPipeShape.id;
            const shapeName = editingPipeShape.name || 'แนวเส้น';
            const remainingCount = measurePoints.length;
            try {
                const res = await fetch(`${API_BASE}/shape/${shapeId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' }
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok || !json.ok) throw new Error(json.message || 'ลบแนวเส้นไม่สำเร็จ');
                document.querySelectorAll('.maplibregl-popup').forEach(p => p.remove());
                clearEditModeUI(true);
                await loadSmartUtilityData();
                await restoreEarthFullscreen(wasFullscreen);
                document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-trash text-warning me-1"></i> ลบแนวเส้น "${escapeHtml(shapeName)}" ออกจากระบบแล้ว (เหลือ ${remainingCount} จุด)`;
            } catch (err) {
                console.error(err);
                await restoreEarthFullscreen(wasFullscreen);
                document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-1"></i> ไม่สามารถลบแนวเส้นได้: ${escapeHtml(err.message)}`;
            }
            syncEditSaveButtonState();
            return;
        }

        if (measurePoints.length === 0) {
            document.getElementById('dbSyncStatus').innerHTML = '<i class="fas fa-exclamation-triangle text-warning me-1"></i> ยังไม่มีจุดบนแนวเส้น กรุณาคลิกบนแผนที่เพื่อเพิ่มจุดก่อนบันทึก';
            return;
        }

        let lineLabel = activeTool.mode === 'line' ? (activeTool.label || 'แนวเส้น') : 'แนวเส้น';
        let lineKind = activeTool.mode === 'line' ? (activeTool.kind || 'main') : 'main';
        let lineLevel = activeTool.mode === 'line' ? (activeTool.level || 'main') : 'main';
        let lineColor = activeTool.mode === 'line' ? (activeTool.color || '#2563eb') : '#2563eb';
        let lineWeight = activeTool.mode === 'line' ? Math.round(activeTool.weight || 4) : 4;
        let sizeKey = '';

        let name;
        if (isEditing) {
            name = document.getElementById('editPipeNameInput')?.value?.trim()
                || editingPipeShape.name
                || editingPipeShape.meta?.label
                || 'แนวเส้น';
            const kindSel = document.getElementById('editPipeKindSelect');
            const selectedKind = kindSel?.value || editingPipeShape.kind || 'pipeMain';
            const palBtn = getPaletteLineButton(selectedKind)
                || getPaletteLineButton(editingPipeShape.meta?.level)
                || document.querySelector('#gePaletteBar .ge-pal-btn[data-tool="line"]');
            lineKind = selectedKind;
            lineLevel = palBtn?.dataset.level || editingPipeShape.meta?.level || editingPipeShape.level || 'main';
            lineLabel = palBtn?.dataset.label || editingPipeShape.meta?.line_type_label || editingPipeShape.line_label || lineLabel;
            lineColor = palBtn?.dataset.color || editingPipeShape.color || lineColor;
            lineWeight = parseFloat(palBtn?.dataset.weight || editingPipeShape.weight || lineWeight || 4) || 4;
            sizeKey = document.getElementById('editPipeSizeSelect')?.value || '';
        } else {
            name = await askRouteName(`${lineLabel} (${new Date().toLocaleDateString('th-TH')})`);
            if (!name) return;
            sizeKey = CURRENT_MODULE === 'water' ? (activePipeSizeKey || '') : '';
        }

        const leafletCoords = measurePoints.map(pt => [Number(pt[1].toFixed(6)), Number(pt[0].toFixed(6))]);
        const btn = document.getElementById('btnSaveMeasuredPipe');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังบันทึก...';

        let totalLenM = 0;
        for (let i = 0; i < measurePoints.length - 1; i++) {
            totalLenM += haversineMeters(measurePoints[i], measurePoints[i + 1]);
        }

        const meta = Object.assign({}, isEditing ? (editingPipeShape.meta || {}) : {}, {
            level: lineLevel,
            line_type_label: lineLabel,
            source: 'smart_utility_earth_3d',
            elevation_summary: document.getElementById('statMinMaxElev').textContent,
            length_m: Math.round(totalLenM),
            pipe_size_key: sizeKey || null
        });
        const payload = {
            module: CURRENT_MODULE,
            shape_type: 'line',
            kind: lineKind,
            label: name,
            color: lineColor,
            weight: lineWeight,
            coordinates: leafletCoords,
            meta
        };
        if (isEditing) payload.id = editingPipeShape.id;

        try {
            const res = await fetch(`${API_BASE}/shape`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN, 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            const json = await res.json();
            if (!res.ok || !json.ok) throw new Error(json.message || 'บันทึกไม่สำเร็จ');

            if (isEditing) {
                clearEditModeUI(true);
            } else {
                clearMeasurePoints();
            }
            await loadSmartUtilityData();
            await restoreEarthFullscreen(wasFullscreen);
            document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-check-circle text-success me-1"></i> ${isEditing ? 'บันทึกการแก้ไข' : 'บันทึก'} "${escapeHtml(name)}" (${Math.round(totalLenM)} ม.) เรียบร้อยแล้ว`;
        } catch (err) {
            console.error(err);
            await restoreEarthFullscreen(wasFullscreen);
            document.getElementById('dbSyncStatus').innerHTML = `<i class="fas fa-exclamation-triangle text-warning me-1"></i> ไม่สามารถบันทึกได้: ${escapeHtml(err.message)}`;
        } finally {
            btn.disabled = false;
            syncEditSaveButtonState();
        }
    }

    function exportMeasuredKML() {
        if (measurePoints.length < 2) return;
        const coordString = measurePoints.map((pt, i) => `${pt[0].toFixed(6)},${pt[1].toFixed(6)},${elevationProfileData[i]?.elev ?? 0}`).join(' ');
        const kml = `<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
  <Document>
    <name>${escapeHtml(MODULE_BADGE)} (Smart Utility GIS)</name>
    <Placemark>
      <name>${escapeHtml(activeTool.label || 'แนวเส้น')} (${document.getElementById('statTotalLength').textContent})</name>
      <LineString><tessellate>1</tessellate><coordinates>${coordString}</coordinates></LineString>
    </Placemark>
  </Document>
</kml>`;
        const blob = new Blob([kml], { type: 'application/vnd.google-earth.kml+xml' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `smart-utility-${CURRENT_MODULE}-${Date.now()}.kml`;
        a.click();
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
</script>
@endsection
