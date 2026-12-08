@extends('layouts.kiosk')
@section('nav-header', 'Smart Kiosk')
@section('nav-current', 'แก้ไขข้อมูล & ตั้งค่าออนไลน์ตู้ Kiosk')
@section('page-topic', 'แก้ไขข้อมูล พิกัด & ตั้งค่าออนไลน์หน้าตู้ Kiosk')

@section('content')
@php
    $cfg = $kioskConfig ?? $kiosk->resolvedConfig();
@endphp
<div class="container py-2">
    <div class="card shadow-sm border-0" style="max-width: 960px; margin: auto;">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0 fw-bold">✏️ ตู้ Kiosk #{{ $kiosk->id }} — {{ $kiosk->name }}</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('kiosk.app', ['kiosk_id' => $kiosk->id]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-success mb-0">
                    <i class="fas fa-tablet-alt me-1"></i> เปิดหน้าจอตู้นี้ (/kiosk-app)
                </a>
                <a href="{{ route('keptkayas.kiosks.sensors.index', $kiosk->id) }}" class="btn btn-sm btn-outline-info mb-0">
                    <i class="fas fa-microchip me-1"></i> ดูเซ็นเซอร์ ({{ $kiosk->sensors->count() }})
                </a>
            </div>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger text-white">
                    @foreach($errors->all() as $err) <div>{{ $err }}</div> @endforeach
                </div>
            @endif

            <form action="{{ route('keptkayas.kiosks.update', $kiosk->id) }}" method="POST">
                @csrf
                @method('PUT')

                <h6 class="border-bottom pb-2 mb-3 text-primary fw-bold">1. ข้อมูลพื้นฐานและพิกัดจุดติดตั้ง</h6>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">ชื่อ / รหัสตู้ Kiosk <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $kiosk->name) }}" placeholder="เช่น KSK-001" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">จุดติดตั้ง / อาคาร</label>
                        <input type="text" name="address" class="form-control" value="{{ old('address', $kiosk->address) }}" placeholder="เช่น หน้าสำนักงานเทศบาล">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">สถานะตู้</label>
                        <select name="status" class="form-select">
                            <option value="idle" @selected(old('status', $kiosk->status) === 'idle')>IDLE (ว่าง / พร้อมใช้งาน)</option>
                            <option value="active" @selected(old('status', $kiosk->status) === 'active')>ACTIVE (กำลังใช้งาน)</option>
                            <option value="maintenance" @selected(old('status', $kiosk->status) === 'maintenance')>MAINTENANCE (ปิดปรับปรุง/ขัดข้อง)</option>
                            <option value="offline" @selected(old('status', $kiosk->status) === 'offline')>OFFLINE (ออฟไลน์)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">ความจุสูงสุด (ขวด)</label>
                        <input type="number" name="max_bottle_capacity" min="10" class="form-control" value="{{ old('max_bottle_capacity', $kiosk->max_bottle_capacity ?? 500) }}">
                    </div>
                </div>

                @include('kiosk.form')

                <h6 class="border-bottom pb-2 mt-4 mb-3 text-primary fw-bold">
                    2. ตั้งค่าระยะไกลสำหรับหน้าจอตู้นี้ (Remote Config -> `/kiosk-app`)
                    <small class="text-muted fw-normal d-block">ค่าที่บันทึกที่นี่จะถูกส่งไปปรับใช้กับแท็บเล็ตหน้าตู้และ NodeMCU ให้อัตโนมัติเมื่อเปิด `/kiosk-app?kiosk_id={{ $kiosk->id }}` หรือซิงก์สถานะ</small>
                </h6>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">โหมดเชื่อมต่อ WebSocket</label>
                        @php $wsMode = old('cfg_ws_mode', $cfg['ws_mode'] ?? 'lan'); @endphp
                        <select name="cfg_ws_mode" id="cfg_ws_mode" class="form-select" onchange="onAdminWsModeChange(this.value)">
                            <option value="lan" @selected($wsMode === 'lan')>1. 4G Router LAN (192.168.1.50)</option>
                            <option value="ap" @selected($wsMode === 'ap')>2. SoftAP (192.168.4.1)</option>
                            <option value="mdns" @selected($wsMode === 'mdns')>3. mDNS (kiosk.local)</option>
                            <option value="custom" @selected($wsMode === 'custom')>4. กำหนด URL เอง</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold">WebSocket URL (NodeMCU ESP8266)</label>
                        <input type="text" name="cfg_ws_url" id="cfg_ws_url" class="form-control" value="{{ old('cfg_ws_url', $cfg['ws_url'] ?? 'ws://192.168.1.50:81') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Admin PIN หน้าตู้</label>
                        <input type="text" name="cfg_admin_pin" class="form-control" value="{{ old('cfg_admin_pin', $cfg['admin_pin'] ?? '123456') }}" maxlength="20">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold">เวลาพักหน้าจอประหยัดไฟ (นาที)</label>
                        <input type="number" name="cfg_idle_timeout_minutes" class="form-control" min="1" max="120" value="{{ old('cfg_idle_timeout_minutes', $cfg['idle_timeout_minutes'] ?? 5) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">ระยะจับขวดช่องหย่อน (cm)</label>
                        <input type="number" step="0.5" name="cfg_ultrasonic_detect_cm" class="form-control" value="{{ old('cfg_ultrasonic_detect_cm', $cfg['ultrasonic_detect_cm'] ?? 13) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">ความสูงถังว่าง Ultrasonic (cm)</label>
                        <input type="number" step="0.5" name="cfg_bin_empty_cm" class="form-control" value="{{ old('cfg_bin_empty_cm', $cfg['bin_empty_cm'] ?? 70) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">ระยะถือว่าถังเต็ม (cm)</label>
                        <input type="number" step="0.5" name="cfg_bin_full_cm" class="form-control" value="{{ old('cfg_bin_full_cm', $cfg['bin_full_cm'] ?? 15) }}">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">กรอบ Zone Area Ref บนภาพกล้อง (% เทียบจอภาพ)</label>
                        <div class="row g-2">
                            <div class="col-3">
                                <small class="text-muted">ซ้าย (X%)</small>
                                <input type="number" name="cfg_zone_x" class="form-control" min="0" max="90" value="{{ old('cfg_zone_x', $cfg['zone_ref']['x'] ?? 20) }}">
                            </div>
                            <div class="col-3">
                                <small class="text-muted">บน (Y%)</small>
                                <input type="number" name="cfg_zone_y" class="form-control" min="0" max="90" value="{{ old('cfg_zone_y', $cfg['zone_ref']['y'] ?? 12) }}">
                            </div>
                            <div class="col-3">
                                <small class="text-muted">กว้าง (W%)</small>
                                <input type="number" name="cfg_zone_w" class="form-control" min="10" max="100" value="{{ old('cfg_zone_w', $cfg['zone_ref']['w'] ?? 60) }}">
                            </div>
                            <div class="col-3">
                                <small class="text-muted">สูง (H%)</small>
                                <input type="number" name="cfg_zone_h" class="form-control" min="10" max="100" value="{{ old('cfg_zone_h', $cfg['zone_ref']['h'] ?? 76) }}">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold">AI Model 1 URL (ตรวจจับขวด)</label>
                        <input type="url" name="cfg_model_main" class="form-control form-control-sm" value="{{ old('cfg_model_main', $cfg['models']['object_detect'] ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">AI Model 2 URL (โมเดลรอง)</label>
                        <input type="url" name="cfg_model_secondary" class="form-control form-control-sm" value="{{ old('cfg_model_secondary', $cfg['models']['secondary'] ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">AI Model 3 URL (ตรวจฝาขวด)</label>
                        <input type="url" name="cfg_model_cap" class="form-control form-control-sm" value="{{ old('cfg_model_cap', $cfg['models']['cap_detect'] ?? '') }}">
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <a href="{{ route('keptkayas.kiosks.index') }}" class="btn btn-secondary">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary px-4">💾 บันทึกข้อมูลและอัปเดต Config หน้าตู้</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function onAdminWsModeChange(mode) {
        const input = document.getElementById('cfg_ws_url');
        if (!input) return;
        if (mode === 'lan') input.value = 'ws://192.168.1.50:81';
        else if (mode === 'ap') input.value = 'ws://192.168.4.1:81';
        else if (mode === 'mdns') input.value = 'ws://kiosk.local:81';
    }
</script>
@endsection
