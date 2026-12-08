@extends('layouts.kiosk')
@section('nav-header', 'Smart Kiosk')
@section('nav-current', 'แผนที่ & สถานะตู้ Kiosk')
@section('page-topic', 'แผนที่พิกัด & วินิจฉัยสถานะตู้ Smart Kiosk')

@section('content')
@php
    $orgLabel = $org ? trim(($org->orgType?->name ?? '') . ($org->org_name ?? '')) : 'ทั้งหมดในระบบ';
@endphp
<div class="container-fluid py-2">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <p class="text-muted small mb-0">หน่วยงาน: <strong>{{ $orgLabel }}</strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('keptkayas.kiosks.sensors.alerts') }}" class="btn btn-sm btn-danger mb-0">
                <i class="fas fa-exclamation-triangle me-1"></i> ศูนย์แจ้งเตือนเซ็นเซอร์
            </a>
            <a href="{{ route('keptkayas.kiosks.index') }}" class="btn btn-sm btn-outline-primary mb-0">
                <i class="fas fa-list me-1"></i> ดูรายการแบบตาราง
            </a>
            <a href="{{ route('keptkayas.kiosks.create') }}" class="btn btn-sm btn-primary mb-0">
                <i class="fas fa-plus me-1"></i> เพิ่มตู้ใหม่
            </a>
        </div>
    </div>

    <!-- Map & Summary Layout -->
    <div class="row g-3">
        <!-- ฝั่งซ้าย: แผนที่ Leaflet -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-2">
                    <div id="kioskMap" class="rounded-3" style="height: 440px; width: 100%;"></div>
                </div>
            </div>
        </div>

        <!-- ฝั่งขวา: รายชื่อตู้และไฟสถานะ -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-bold mb-0"><i class="fas fa-map-pin text-danger me-1"></i> รายการตู้ ({{ $kiosks->count() }} ตู้)</h6>
                    <span class="text-xs text-muted">คลิกเพื่อซูมดูบนแผนที่</span>
                </div>
                <div class="card-body p-0" style="max-height: 400px; overflow-y: auto;">
                    <div class="list-group list-group-flush">
                        @forelse($kiosks as $kiosk)
                            @php
                                $hasCoords = $kiosk->lat !== null && $kiosk->lng !== null;
                                $issueCount = $kiosk->sensors->whereIn('status', ['error', 'warning', 'offline'])->count();
                                $statusColor = match($kiosk->status) {
                                    'active', 'idle' => $issueCount > 0 ? 'warning text-dark' : 'success',
                                    'maintenance' => 'danger',
                                    default => 'secondary',
                                };
                            @endphp
                            <button type="button"
                                    class="list-group-item list-group-item-action p-3 d-flex justify-content-between align-items-start"
                                    onclick="{{ $hasCoords ? "focusKiosk({$kiosk->lat}, {$kiosk->lng}, '{$kiosk->id}')" : '' }}">
                                <div class="text-start">
                                    <strong class="d-block text-primary">{{ $kiosk->name }} <small class="text-muted">(#{{ $kiosk->id }})</small></strong>
                                    <small class="text-muted d-block">{{ $kiosk->address ?: ($hasCoords ? "{$kiosk->lat}, {$kiosk->lng}" : 'ยังไม่ตั้งพิกัด GPS') }}</small>
                                    <small class="text-dark">
                                        <i class="fas fa-trash-alt me-1 text-secondary"></i>ความจุถัง: <b>{{ $kiosk->bin_fill_percent ?? 0 }}%</b>
                                        | ขวดสะสม: <b>{{ number_format($kiosk->total_waste_count) }}</b>
                                    </small>
                                    @if($issueCount > 0)
                                        <div class="text-danger text-xs fw-bold mt-1">
                                            <i class="fas fa-exclamation-triangle me-1"></i>พบเซ็นเซอร์มีปัญหา {{ $issueCount }} จุด
                                        </div>
                                    @endif
                                </div>
                                <span class="badge bg-{{ $statusColor }}">{{ strtoupper($kiosk->status) }}</span>
                            </button>
                        @empty
                            <div class="p-4 text-center text-muted">ไม่พบข้อมูลตู้ในหน่วยงานนี้</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- การ์ดแสดงสถานะตู้ Kiosk และเซ็นเซอร์ประจำตู้ -->
    <div class="row mt-4">
        <div class="col-12 mb-4">
            <div class="card z-index-2 border-0 shadow-sm">
                <div class="card-header pb-2 d-flex flex-wrap justify-content-between align-items-center gap-2 bg-white">
                    <h6 class="mb-0 fw-bold"><i class="fas fa-microchip text-primary me-2"></i>สถานะเซ็นเซอร์และวินิจฉัยข้อขัดข้องรายตู้</h6>
                    <span class="badge bg-gradient-info">จำนวนตู้ทั้งหมด {{ $kiosks->count() }} ตู้</span>
                </div>
                <div class="card-body p-3">
                    <div class="row">
                        @forelse($kiosks as $kiosk)
                            @php
                                $percent = (int) ($kiosk->bin_fill_percent ?? 0);
                                $progressClass = $percent >= 90 ? 'bg-gradient-danger' : ($percent >= 75 ? 'bg-gradient-warning' : 'bg-gradient-success');
                                $faultyCount = $kiosk->sensors->whereIn('status', ['error', 'warning', 'offline'])->count();
                            @endphp
                            <div class="col-lg-4 col-md-6 col-12 mb-4">
                                <div class="card border shadow-none h-100 {{ $faultyCount > 0 ? 'border-danger' : '' }}">
                                    <div class="card-header pb-2 d-flex justify-content-between align-items-start bg-transparent border-bottom">
                                        <div>
                                            <h6 class="mb-0 font-weight-bold">{{ $kiosk->name }}</h6>
                                            <small class="text-xs text-muted">ID: #{{ $kiosk->id }} | {{ $kiosk->address ?: 'ไม่ระบุที่อยู่' }}</small>
                                            <div class="text-xxs text-muted mt-1">
                                                @if($kiosk->lat && $kiosk->lng)
                                                    📍 {{ number_format((float)$kiosk->lat, 5) }}, {{ number_format((float)$kiosk->lng, 5) }}
                                                @else
                                                    📍 ยังไม่ระบุพิกัด
                                                @endif
                                            </div>
                                        </div>
                                        <span class="badge badge-sm bg-{{ $kiosk->status == 'offline' ? 'secondary' : ($kiosk->status == 'maintenance' || $percent >= 90 ? 'danger' : 'success') }}">
                                            {{ strtoupper($kiosk->status ?? 'OFFLINE') }}
                                        </span>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column">
                                        <!-- สถานะระดับถังจาก Ultrasonic -->
                                        <div class="mb-3">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="text-xs font-weight-bold">ระดับถังเก็บขวด (Ultrasonic)</span>
                                                <span class="text-xs font-weight-bold">
                                                    {{ $percent }}%
                                                    @if($kiosk->bin_distance_cm !== null)
                                                        ({{ number_format($kiosk->bin_distance_cm, 1) }} cm)
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar {{ $progressClass }}" role="progressbar" style="width: {{ $percent }}%;"></div>
                                            </div>
                                        </div>

                                        <!-- สถานะเซ็นเซอร์ย่อยประจำตู้ -->
                                        <div class="border-top pt-2 flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="text-xxs font-weight-bold text-uppercase text-secondary">เซ็นเซอร์ & อุปกรณ์</span>
                                                <a href="{{ route('keptkayas.kiosks.sensors.index', $kiosk->id) }}" class="text-xs text-primary fw-bold">จัดการทั้งหมด ➔</a>
                                            </div>
                                            <ul class="list-group list-group-flush">
                                                @forelse($kiosk->sensors as $sensor)
                                                    @php
                                                        $sBadge = match($sensor->status ?? 'ok') {
                                                            'ok' => 'bg-success',
                                                            'warning' => 'bg-warning text-dark',
                                                            'error' => 'bg-danger',
                                                            default => 'bg-secondary'
                                                        };
                                                    @endphp
                                                    <li class="list-group-item px-0 py-1 border-0 text-xs">
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <span class="text-truncate fw-semibold" style="max-width: 195px;" title="{{ $sensor->sensor_name }}">
                                                                {{ $sensor->sensor_name }}
                                                            </span>
                                                            <span class="badge badge-sm {{ $sBadge }}">{{ strtoupper($sensor->status ?? 'OK') }}</span>
                                                        </div>
                                                        <div class="d-flex justify-content-between text-xxs text-muted">
                                                            <span>ค่า: {{ $sensor->last_val ?? '-' }}</span>
                                                            <span>{{ $sensor->last_ping_at ? \Carbon\Carbon::parse($sensor->last_ping_at)->diffForHumans() : '' }}</span>
                                                        </div>
                                                        @if($sensor->error_message)
                                                            <div class="text-xxs text-danger fw-bold mt-1">↳ {{ $sensor->error_message }}</div>
                                                        @endif
                                                    </li>
                                                @empty
                                                    <li class="list-group-item px-0 py-2 text-xs text-muted border-0 text-center">
                                                        ยังไม่ได้ลงทะเบียนเซ็นเซอร์
                                                        <form action="{{ route('keptkayas.kiosks.sensors.seed_defaults', $kiosk->id) }}" method="POST" class="mt-2">
                                                            @csrf
                                                            <button type="submit" class="btn btn-xs btn-outline-info mb-0">+ เพิ่มเซ็นเซอร์มาตรฐาน (6 ตัว)</button>
                                                        </form>
                                                    </li>
                                                @endforelse
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center py-4 text-muted">ไม่พบข้อมูลตู้ Kiosk ในหน่วยงานนี้</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet Map + Satellite Layer Helper -->
@include('kiosk._leaflet_layers')

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const kiosks = @json($kiosks);
        const orgLat = @json($org?->lat);
        const orgLng = @json($org?->lng);

        let defaultLat = parseFloat(orgLat) || 13.7563;
        let defaultLng = parseFloat(orgLng) || 100.5018;
        let hasCenterCoords = !isNaN(parseFloat(orgLat)) && !isNaN(parseFloat(orgLng));

        const firstWithCoords = kiosks.find(k => k.lat !== null && k.lng !== null);
        if (firstWithCoords) {
            defaultLat = parseFloat(firstWithCoords.lat);
            defaultLng = parseFloat(firstWithCoords.lng);
            hasCenterCoords = true;
        }

        window.map = createKioskLeafletMap('kioskMap', defaultLat, defaultLng, hasCenterCoords ? 17 : 6);

        window.markers = {};

        kiosks.forEach(kiosk => {
            if (kiosk.lat !== null && kiosk.lng !== null) {
                const lat = parseFloat(kiosk.lat);
                const lng = parseFloat(kiosk.lng);
                if (isNaN(lat) || isNaN(lng)) return;

                let markerColor = '#2dce89';
                let statusBadge = '<span class="badge bg-success">พร้อมใช้งาน</span>';
                if (kiosk.status === 'offline') {
                    markerColor = '#8898aa';
                    statusBadge = '<span class="badge bg-secondary">ออฟไลน์</span>';
                } else if (kiosk.status === 'maintenance') {
                    markerColor = '#f5365c';
                    statusBadge = '<span class="badge bg-danger">ขัดข้อง / ถังเต็ม</span>';
                }

                const issueLine = kiosk.last_error_summary
                    ? `<p style="margin:4px 0 0 0; font-size:12px; color:#dc3545; font-weight:bold;">⚠️ ${kiosk.last_error_summary}</p>`
                    : '';

                const popupContent = `
                    <div style="min-width: 210px;">
                        <h6 style="margin: 0 0 4px 0; font-weight: bold;">${kiosk.name} (#${kiosk.id})</h6>
                        <p style="margin: 0; font-size: 12px; color: #666;">${kiosk.address || ''}</p>
                        <hr style="margin: 6px 0;">
                        <p style="margin: 0 0 4px 0; font-size: 13px;">สถานะ: ${statusBadge}</p>
                        <p style="margin: 0 0 4px 0; font-size: 13px;">ระดับถัง: <b>${kiosk.bin_fill_percent || 0}%</b></p>
                        <p style="margin: 0; font-size: 13px;">ขวดสะสม: <b>${kiosk.total_waste_count || 0}</b> ขวด</p>
                        ${issueLine}
                    </div>
                `;

                const marker = L.circleMarker([lat, lng], {
                    radius: 10,
                    fillColor: markerColor,
                    color: '#fff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.9
                }).addTo(window.map).bindPopup(popupContent);

                window.markers[kiosk.id] = marker;
            }
        });
    });

    function focusKiosk(lat, lng, kioskId) {
        if (window.map && window.markers[kioskId]) {
            window.map.setView([lat, lng], 18, { animate: true });
            window.markers[kioskId].openPopup();
        }
    }
</script>
@endsection
