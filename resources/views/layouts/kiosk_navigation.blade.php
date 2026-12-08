@php
    $alertSensorCount = 0;
    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('kiosk_sensors')) {
            $userOrgId = \Illuminate\Support\Facades\Auth::user()?->org_id_fk;
            $alertSensorCount = \App\Models\KioskSensor::whereHas('kiosk', function ($q) use ($userOrgId) {
                    if ($userOrgId) {
                        $q->where('org_id_fk', $userOrgId);
                    }
                })
                ->whereIn('status', ['error', 'warning', 'offline'])
                ->count();
        }
    } catch (\Throwable $e) {
        $alertSensorCount = 0;
    }
@endphp
<style>
    .navbar-vertical .navbar-nav>.nav-item>.nav-link .icon i { color: #344767; font-size: .8rem; }
    .navbar-vertical .navbar-nav>.nav-item>.nav-link.active .icon i { color: #fff; }
    .navbar-vertical .navbar-nav .nav .nav-link .badge { margin-left: auto; }
</style>
<ul class="navbar-nav">
    <li class="nav-item">
        <a class="nav-link active mb-2 bg-warning" href="{{ route('accessmenu') }}">
            <div class="icon icon-shape icon-sm bg-white shadow text-center border-radius-md me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-th-large"></i>
            </div>
            <span class="nav-link-text ms-1">กลับไปหน้าเมนูหลัก</span>
        </a>
    </li>

    <li class="nav-item mt-2">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">ระบบตู้รับซื้อขวด Smart Kiosk</h6>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('keptkayas.kiosks.dashboard') ? 'active' : '' }}" href="{{ route('keptkayas.kiosks.dashboard') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-map-marked-alt"></i>
            </div>
            <span class="nav-link-text ms-1">แผนที่ & สถานะตู้ Kiosk</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('keptkayas.kiosks.index') || request()->routeIs('keptkayas.kiosks.edit') ? 'active' : '' }}" href="{{ route('keptkayas.kiosks.index') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-desktop"></i>
            </div>
            <span class="nav-link-text ms-1">รายการตู้ & วินิจฉัยเซ็นเซอร์</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('keptkayas.kiosks.sensors.alerts') ? 'active' : '' }}" href="{{ route('keptkayas.kiosks.sensors.alerts') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-exclamation-triangle text-danger"></i>
            </div>
            <span class="nav-link-text ms-1">ศูนย์แจ้งเตือนเซ็นเซอร์ขัดข้อง</span>
            @if ($alertSensorCount > 0)
                <span class="badge badge-sm bg-gradient-danger ms-auto">{{ $alertSensorCount }}</span>
            @endif
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('keptkayas.kiosks.create') ? 'active' : '' }}" href="{{ route('keptkayas.kiosks.create') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-plus-circle"></i>
            </div>
            <span class="nav-link-text ms-1">ลงทะเบียนตู้ Kiosk ใหม่</span>
        </a>
    </li>

    <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">AI & แอปหน้าตู้</h6>
    </li>

    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('keptkayas.kiosk.unknown.review') ? 'active' : '' }}" href="{{ route('keptkayas.kiosk.unknown.review') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-camera"></i>
            </div>
            <span class="nav-link-text ms-1">ตรวจสอบวัตถุ Unknown</span>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link" href="{{ route('kiosk.app') }}" target="_blank" rel="noopener">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-tablet-alt"></i>
            </div>
            <span class="nav-link-text ms-1">เปิดหน้าจอแอปหน้าตู้</span>
        </a>
    </li>

    <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">เชื่อมโยงระบบอื่น</h6>
    </li>

    <li class="nav-item">
        <a class="nav-link" href="{{ route('keptkayas.dashboard') }}">
            <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
                <i class="fas fa-recycle"></i>
            </div>
            <span class="nav-link-text ms-1">ระบบธนาคารขยะ (Kept Kaya)</span>
        </a>
    </li>

    <li class="nav-item mt-4">
        <form method="POST" action="{{ route('logout') }}" class="mb-0">
            @csrf
            <button type="submit" class="nav-link w-100 text-start border border-danger bg-transparent">
                <div class="icon icon-shape icon-sm shadow border-radius-md bg-danger text-center me-2 d-flex align-items-center justify-content-center">
                    <i class="fas fa-sign-out-alt text-white text-sm"></i>
                </div>
                <span class="nav-link-text ms-1 text-danger">ออกจากระบบ</span>
            </button>
        </form>
    </li>
</ul>
