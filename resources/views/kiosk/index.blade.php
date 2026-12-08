@extends('layouts.kiosk')
@section('nav-header', 'Smart Kiosk')
@section('nav-current', 'รายการตู้ & วินิจฉัยเซ็นเซอร์')
@section('page-topic', 'ศูนย์ควบคุมตู้ Smart Kiosk & สถานะเซ็นเซอร์')

@section('content')
<div class="container-fluid py-2">
    <!-- Top Actions -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <p class="text-muted small mb-0">ตรวจสอบสถานะการทำงาน พิกัดติดตั้ง (Lat, Lng) ระดับถังเก็บขวด และอาการขัดข้องของเซ็นเซอร์รายตู้</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('keptkayas.kiosks.dashboard') }}" class="btn btn-sm btn-info mb-0">
                <i class="fas fa-map-marked-alt me-1"></i> แผนที่พิกัด & ภาพรวม
            </a>
            <a href="{{ route('keptkayas.kiosks.sensors.alerts') }}" class="btn btn-sm btn-danger mb-0">
                <i class="fas fa-exclamation-triangle me-1"></i> ศูนย์แจ้งเตือน ({{ $summary['sensor_issues'] ?? 0 }})
            </a>
            <a href="{{ route('keptkayas.kiosks.create') }}" class="btn btn-sm btn-primary mb-0">
                <i class="fas fa-plus me-1"></i> เพิ่มตู้ Kiosk ใหม่
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show text-white" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close text-white" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-secondary">ตู้ Kiosk ทั้งหมด</p>
                        <h4 class="font-weight-bolder mb-0">{{ $summary['total'] ?? 0 }} <small class="text-xs">ตู้</small></h4>
                    </div>
                    <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                        <i class="fas fa-desktop text-lg opacity-10"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-success">พร้อมให้บริการ</p>
                        <h4 class="font-weight-bolder text-success mb-0">{{ $summary['ready'] ?? 0 }} <small class="text-xs">ตู้</small></h4>
                    </div>
                    <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                        <i class="fas fa-check-circle text-lg opacity-10"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-danger">ขัดข้อง / ถังเต็ม</p>
                        <h4 class="font-weight-bolder text-danger mb-0">{{ $summary['maintenance'] ?? 0 }} <small class="text-xs">ตู้</small></h4>
                    </div>
                    <div class="icon icon-shape bg-gradient-danger shadow text-center border-radius-md">
                        <i class="fas fa-tools text-lg opacity-10"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-xs mb-0 text-uppercase font-weight-bold text-warning">เซ็นเซอร์แจ้งเตือน</p>
                        <h4 class="font-weight-bolder text-warning mb-0">{{ $summary['sensor_issues'] ?? 0 }} <small class="text-xs">จุด</small></h4>
                    </div>
                    <div class="icon icon-shape bg-gradient-warning shadow text-center border-radius-md">
                        <i class="fas fa-microchip text-lg opacity-10"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Kiosk List Card -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="mb-0 fw-bold">รายการตู้ Kiosk และผลการตรวจสอบอุปกรณ์</h6>
            <div class="btn-group btn-group-sm" role="group">
                <a href="{{ route('keptkayas.kiosks.index', ['filter' => 'all']) }}" class="btn {{ ($statusFilter ?? 'all') === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">ทั้งหมด</a>
                <a href="{{ route('keptkayas.kiosks.index', ['filter' => 'issues']) }}" class="btn {{ ($statusFilter ?? '') === 'issues' ? 'btn-danger' : 'btn-outline-danger' }}">พบปัญหา / Offline</a>
                <a href="{{ route('keptkayas.kiosks.index', ['filter' => 'ready']) }}" class="btn {{ ($statusFilter ?? '') === 'ready' ? 'btn-success' : 'btn-outline-success' }}">ทำงานปกติ</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-items-center mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3 text-xs text-uppercase font-weight-bolder">ตู้ Kiosk / จุดติดตั้ง</th>
                            <th class="text-xs text-uppercase font-weight-bolder">พิกัด (Lat, Lng)</th>
                            <th class="text-xs text-uppercase font-weight-bolder">ระดับถัง (Ultrasonic)</th>
                            <th class="text-xs text-uppercase font-weight-bolder">สถานะ & การวินิจฉัยเซ็นเซอร์</th>
                            <th class="text-xs text-uppercase font-weight-bolder text-center">Online ล่าสุด</th>
                            <th class="text-xs text-uppercase font-weight-bolder text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($kiosks as $kiosk)
                            @php
                                $faultySensors = $kiosk->sensors->whereIn('status', ['error', 'warning', 'offline']);
                                $okSensors = $kiosk->sensors->where('status', 'ok');
                                $fillPct = (int) ($kiosk->bin_fill_percent ?? 0);
                                $fillClass = $fillPct >= 90 ? 'bg-danger' : ($fillPct >= 75 ? 'bg-warning' : 'bg-success');
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-dark">#{{ $kiosk->id }}</span>
                                        <div>
                                            <div class="fw-bold text-dark">{{ $kiosk->name }}</div>
                                            <small class="text-muted d-block">{{ $kiosk->address ?: 'ยังไม่ระบุที่อยู่' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($kiosk->lat && $kiosk->lng)
                                        <small class="d-block font-monospace text-dark">{{ number_format((float)$kiosk->lat, 6) }}, {{ number_format((float)$kiosk->lng, 6) }}</small>
                                        <a href="https://maps.google.com/?q={{ $kiosk->lat }},{{ $kiosk->lng }}" target="_blank" rel="noopener" class="text-xs text-primary fw-bold">
                                            <i class="fas fa-map-marker-alt me-1"></i> เปิด Google Maps
                                        </a>
                                    @else
                                        <span class="badge bg-secondary text-xxs">ยังไม่ปักพิกัด</span>
                                        <a href="{{ route('keptkayas.kiosks.edit', $kiosk->id) }}" class="d-block text-xs text-primary mt-1">ปักหมุดพิกัด</a>
                                    @endif
                                </td>
                                <td style="min-width: 150px;">
                                    <div class="d-flex justify-content-between text-xs mb-1">
                                        <span class="fw-bold">{{ $fillPct }}%</span>
                                        <span class="text-muted">{{ $kiosk->bin_distance_cm !== null ? number_format($kiosk->bin_distance_cm, 1) . ' cm' : 'ยังไม่วัด' }}</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar {{ $fillClass }}" role="progressbar" style="width: {{ $fillPct }}%"></div>
                                    </div>
                                    <small class="text-xxs text-muted">สะสม {{ number_format($kiosk->total_waste_count) }} ขวด</small>
                                </td>
                                <td style="max-width: 320px; white-space: normal;">
                                    <div class="mb-1">
                                        @if($kiosk->status == 'active')
                                            <span class="badge bg-success">กำลังใช้งาน</span>
                                        @elseif($kiosk->status == 'idle')
                                            <span class="badge bg-info">ว่าง / พร้อมใช้งาน</span>
                                        @elseif($kiosk->status == 'maintenance')
                                            <span class="badge bg-danger">ขัดข้อง / ถังเต็ม</span>
                                        @else
                                            <span class="badge bg-secondary">Offline</span>
                                        @endif
                                    </div>

                                    @if($faultySensors->isNotEmpty())
                                        @foreach($faultySensors as $fs)
                                            <div class="text-xs text-danger fw-bold mt-1">
                                                <i class="fas fa-exclamation-circle me-1"></i>
                                                [{{ $fs->sensor_name }}] {{ $fs->error_message ?: strtoupper($fs->status) }}
                                            </div>
                                        @endforeach
                                    @elseif($kiosk->last_error_summary)
                                        <div class="text-xs text-danger fw-bold mt-1">{{ $kiosk->last_error_summary }}</div>
                                    @elseif($kiosk->sensors->isEmpty())
                                        <small class="text-xs text-muted">ยังไม่มีข้อมูลเซ็นเซอร์</small>
                                    @else
                                        <small class="text-xs text-success fw-bold">
                                            <i class="fas fa-check-circle me-1"></i> เซ็นเซอร์ปกติทั้งหมด ({{ $okSensors->count() }}/{{ $kiosk->sensors->count() }})
                                        </small>
                                    @endif
                                </td>
                                <td class="text-center text-xs text-muted">
                                    {{ $kiosk->last_online_at ? \Carbon\Carbon::parse($kiosk->last_online_at)->diffForHumans() : 'ยังไม่เคยออนไลน์' }}
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1 flex-wrap">
                                        <a href="{{ route('kiosk.app', ['kiosk_id' => $kiosk->id]) }}" target="_blank" rel="noopener" class="btn btn-xs btn-success mb-0" title="เปิดหน้าจอตู้นี้">
                                            <i class="fas fa-tablet-alt"></i> จอตู้
                                        </a>
                                        <a href="{{ route('keptkayas.kiosks.sensors.index', $kiosk->id) }}" class="btn btn-xs btn-info mb-0" title="ดูรายละเอียดเซ็นเซอร์รายตัว">
                                            <i class="fas fa-microchip me-1"></i> เซ็นเซอร์ ({{ $kiosk->sensors->count() }})
                                        </a>
                                        <a href="{{ route('keptkayas.kiosks.edit', $kiosk->id) }}" class="btn btn-xs btn-warning mb-0" title="แก้ไขพิกัดและตั้งค่าหน้าตู้">
                                            <i class="fas fa-cog"></i> ตั้งค่า
                                        </a>
                                        <form action="{{ route('keptkayas.kiosks.destroy', $kiosk->id) }}" method="POST" class="d-inline" onsubmit="return confirm('ยืนยันลบตู้นี้?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-danger mb-0"><i class="fas fa-trash"></i> ลบ</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">ไม่พบข้อมูลตู้ Kiosk ในเงื่อนไขที่เลือก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
