@extends('layouts.super-admin')

@section('nav-main', 'Super Admin')
@section('nav-main-url', route('superadmin.dashboard'))
@section('nav-current', 'Command Center')
@section('nav-current-title', 'Super Admin Command Center')

@section('styles')
<style>
    .sa-kpi-card {
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .sa-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 24px -10px rgba(20, 20, 40, 0.14) !important;
    }
    .sa-module-chip {
        font-size: 0.72rem;
        padding: 0.2rem 0.5rem;
        border-radius: 0.5rem;
        background: #f1f5f9;
        color: #334155;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }
    .sa-chart-box {
        position: relative;
        height: 270px;
    }
</style>
@endsection

@section('content')
@php
    $pendingTotal = ($totals['pending_adjust'] ?? 0) + ($totals['pending_withdraws'] ?? 0);
    $totalUsersSafe = max(1, (int) ($totals['users'] ?? 0));
    $modulesAdoption = [
        ['label' => '💧 ประปาหมู่บ้าน (มิเตอร์ใช้งาน)', 'count' => $totals['meters'], 'color' => 'bg-gradient-info'],
        ['label' => '🗑️ จัดเก็บขยะรายปี', 'count' => $totals['annual_members'], 'color' => 'bg-gradient-warning'],
        ['label' => '♻️ ธนาคารขยะรีไซเคิล', 'count' => $totals['recycle_members'], 'color' => 'bg-gradient-success'],
        ['label' => '🌱 ธนาคารขยะเปียก', 'count' => $totals['foodwaste_members'], 'color' => 'bg-gradient-primary'],
        ['label' => '🤝 กองทุนสวัสดิการชุมชน', 'count' => $totals['welfare_members'], 'color' => 'bg-gradient-dark'],
    ];
@endphp

<div class="container-fluid px-0">

    {{-- Zone 1: Top Context Bar & Global Quick Actions --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-gradient-primary">Multi-Organization Platform</span>
                        @if($activeOrg)
                            <span class="badge bg-light text-dark border">
                                <i class="fas fa-building text-primary me-1"></i>
                                บริบทปัจจุบัน: {{ trim(($activeOrg->orgType?->org_type_name ?? '') . ($activeOrg->org_name ?? '')) }}
                                (ID: {{ $activeOrg->id }} · {{ $activeOrg->org_code }})
                            </span>
                        @else
                            <span class="badge bg-light text-dark border">
                                <i class="fas fa-globe text-success me-1"></i>
                                โหมดภาพรวมทุกองค์กร
                            </span>
                        @endif
                    </div>
                    <h4 class="font-weight-bolder text-dark mb-1">ศูนย์ควบคุมระบบกลาง (Super Admin Command Center)</h4>
                    <p class="text-sm text-secondary mb-0">
                        ติดตามภาพรวมทุก อปท./ทต. สลับบริบทองค์กร ตรวจสอบรายการรออนุมัติ และตั้งค่ามาตรฐานกลางของแพลตฟอร์ม
                    </p>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    @if(Route::has('admin.reset_org_context') && session()->has('active_org_id'))
                        <a href="{{ route('admin.reset_org_context') }}" class="btn btn-outline-secondary btn-sm mb-0">
                            <i class="fas fa-undo me-1"></i> ออกจากบริบทองค์กร
                        </a>
                    @endif
                    @if(Route::has('admin.org_selector'))
                        <a href="{{ route('admin.org_selector') }}" class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-exchange-alt me-1"></i> สลับองค์กร
                        </a>
                    @endif
                    @if(Route::has('admin.users.index'))
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-dark btn-sm mb-0">
                            <i class="fas fa-users me-1"></i> จัดการสมาชิกกลาง
                        </a>
                    @endif
                    @if(Route::has('org-admins.create'))
                        <a href="{{ route('org-admins.create') }}" class="btn bg-gradient-primary btn-sm mb-0">
                            <i class="fas fa-user-shield me-1"></i> + เพิ่ม Org Admin
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Zone 2: 4 Platform KPI Cards --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm sa-kpi-card h-100">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <p class="text-xs text-uppercase font-weight-bold text-secondary mb-1">องค์กรในระบบ</p>
                            <h4 class="font-weight-bolder mb-1">{{ number_format($totals['orgs']) }} <span class="text-sm font-weight-normal text-secondary">แห่ง</span></h4>
                            <p class="text-xs text-muted mb-0">{{ $orgTypeBreakdown ?: 'พร้อมใช้งาน' }}</p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-primary shadow text-center border-radius-md">
                                <i class="fas fa-city text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm sa-kpi-card h-100">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <p class="text-xs text-uppercase font-weight-bold text-secondary mb-1">Master Users ทั้งหมด</p>
                            <h4 class="font-weight-bolder mb-1">{{ number_format($totals['users']) }}</h4>
                            <p class="text-xs text-muted mb-0">
                                เจ้าหน้าที่/ผู้ดูแล {{ number_format($totals['staff_users']) }} · ประชาชน {{ number_format(max(0, $totals['users'] - $totals['staff_users'])) }}
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-info shadow text-center border-radius-md">
                                <i class="fas fa-users text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm sa-kpi-card h-100">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <p class="text-xs text-uppercase font-weight-bold text-secondary mb-1">ค่าน้ำประปา (รับชำระแล้ว)</p>
                            <h4 class="font-weight-bolder mb-1">฿{{ number_format($totals['paid_revenue'], 2) }}</h4>
                            <p class="text-xs text-muted mb-0">
                                มิเตอร์ใช้งาน {{ number_format($totals['meters']) }} · ค้างชำระ ฿{{ number_format($totals['unpaid_revenue'], 0) }}
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape bg-gradient-success shadow text-center border-radius-md">
                                <i class="fas fa-tint text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-sm-6">
            <div class="card border-0 shadow-sm sa-kpi-card h-100">
                <div class="card-body p-3">
                    <div class="row align-items-center">
                        <div class="col-8">
                            <p class="text-xs text-uppercase font-weight-bold text-secondary mb-1">รายการรอดำเนินการ</p>
                            <h4 class="font-weight-bolder mb-1 {{ $pendingTotal > 0 ? 'text-warning' : 'text-success' }}">
                                {{ number_format($pendingTotal) }}
                            </h4>
                            <p class="text-xs text-muted mb-0">
                                แก้ไขบิล/มิเตอร์ {{ number_format($totals['pending_adjust']) }} · รอจ่ายถอนเงิน {{ number_format($totals['pending_withdraws']) }}
                            </p>
                        </div>
                        <div class="col-4 text-end">
                            <div class="icon icon-shape {{ $pendingTotal > 0 ? 'bg-gradient-warning' : 'bg-gradient-secondary' }} shadow text-center border-radius-md">
                                <i class="fas fa-bell text-lg opacity-10"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Zone 3: Chart & 5-Module Service Adoption --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div>
                        <h6 class="font-weight-bolder mb-0">วิเคราะห์แนวโน้มและการใช้งานข้ามองค์กร</h6>
                        <p class="text-xs text-secondary mb-0">
                            สลับดูแนวโน้มรายรับ-หน่วยน้ำ 6 เดือนล่าสุด หรือเปรียบเทียบรายองค์กร
                        </p>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-primary mb-0 js-chart-mode" data-mode="trend">แนวโน้มค่าน้ำ 6 เดือน</button>
                        <button type="button" class="btn btn-outline-primary mb-0 js-chart-mode" data-mode="orgs">เปรียบเทียบรายองค์กร</button>
                    </div>
                </div>
                <div class="card-body pt-3">
                    <div class="sa-chart-box">
                        <canvas id="saMainChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0">
                    <h6 class="font-weight-bolder mb-0">สัดส่วนการใช้งาน 5 โมดูลบริการ</h6>
                    <p class="text-xs text-secondary mb-0">เทียบกับฐาน Master Users ({{ number_format($totals['users']) }} ราย)</p>
                </div>
                <div class="card-body pt-3 d-flex flex-column justify-content-between gap-3">
                    @foreach($modulesAdoption as $mod)
                        @php
                            $pct = $totals['users'] > 0 ? min(100, round(($mod['count'] / $totalUsersSafe) * 100, 1)) : 0;
                        @endphp
                        <div>
                            <div class="d-flex justify-content-between text-xs mb-1">
                                <span class="font-weight-bold text-dark">{{ $mod['label'] }}</span>
                                <span class="text-secondary">{{ number_format($mod['count']) }} ({{ $pct }}%)</span>
                            </div>
                            <div class="progress" style="height: 7px;">
                                <div class="progress-bar {{ $mod['color'] }}" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @endforeach

                    <div class="p-3 bg-gray-100 rounded-3 d-flex justify-content-between align-items-center mt-1">
                        <div>
                            <div class="text-xs text-secondary">ลดคาร์บอนสะสม (Recycle)</div>
                            <div class="text-sm font-weight-bolder text-success">{{ number_format($totals['carbon_saved'], 2) }} kgCO2e</div>
                        </div>
                        <span class="badge bg-white text-dark border">EF {{ $totals['emission_factors'] }} รายการ</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Zone 4: Organization Directory & Quick Context Switch --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent border-0 pb-2 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h6 class="font-weight-bolder mb-0">รายชื่อองค์กรและความพร้อมระบบ (Organization Directory)</h6>
                <p class="text-xs text-secondary mb-0">กดปุ่ม "สวมบริบท" เพื่อเข้าจัดการงานขององค์กรนั้นทันที</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <input type="search" id="saOrgSearch" class="form-control form-control-sm" style="min-width: 210px;" placeholder="ค้นหาชื่อ อปท. / รหัส / DB...">
                <select id="saOrgTypeFilter" class="form-select form-select-sm" style="width: auto;">
                    <option value="">ทุกประเภทองค์กร</option>
                    @foreach($orgTypes as $ot)
                        <option value="{{ $ot->org_type_name }}">{{ $ot->org_type_name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-items-center mb-0">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-4">องค์กร / Tenant DB</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">สมาชิกกลาง</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">มิเตอร์ประปา</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">โมดูลที่ใช้งาน</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">ความพร้อมตั้งค่า</th>
                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end pe-4">เข้าทำงาน</th>
                    </tr>
                </thead>
                <tbody id="saOrgTableBody">
                    @forelse($orgRows as $row)
                        <tr data-search="{{ strtolower($row['name'] . ' ' . $row['code'] . ' ' . $row['database'] . ' ' . $row['province']) }}"
                            data-type="{{ $row['type_name'] }}">
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div>
                                        <h6 class="mb-0 text-sm font-weight-bold">
                                            {{ $row['name'] }}
                                            @if($activeOrg && $activeOrg->id === $row['id'])
                                                <span class="badge bg-gradient-primary ms-1">กำลังเลือกอยู่</span>
                                            @endif
                                        </h6>
                                        <span class="text-xs text-secondary">
                                            รหัส: {{ $row['code'] }} · DB: <code>{{ $row['database'] }}</code> · จ.{{ $row['province'] }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="text-sm font-weight-bold">{{ number_format($row['users_count']) }}</div>
                                <span class="text-xxs text-secondary">Staff {{ number_format($row['staff_count']) }}</span>
                            </td>
                            <td class="text-end">
                                <div class="text-sm font-weight-bold text-info">{{ number_format($row['meters_count']) }}</div>
                                <span class="text-xxs text-secondary">฿{{ number_format($row['paid_revenue'], 0) }}</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @if($row['meters_count'] > 0) <span class="sa-module-chip">💧 ประปา</span> @endif
                                    @if($row['recycle_count'] > 0) <span class="sa-module-chip">♻️ รีไซเคิล ({{ $row['recycle_count'] }})</span> @endif
                                    @if($row['foodwaste_count'] > 0) <span class="sa-module-chip">🌱 ขยะเปียก ({{ $row['foodwaste_count'] }})</span> @endif
                                    @if($row['annual_count'] > 0) <span class="sa-module-chip">🗑️ รายปี ({{ $row['annual_count'] }})</span> @endif
                                    @if($row['welfare_count'] > 0) <span class="sa-module-chip">🤝 สวัสดิการ ({{ $row['welfare_count'] }})</span> @endif
                                    @if($row['meters_count'] + $row['recycle_count'] + $row['foodwaste_count'] + $row['annual_count'] + $row['welfare_count'] === 0)
                                        <span class="text-xs text-muted">ยังไม่มีสมาชิกโมดูล</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge {{ $row['has_admin'] ? 'bg-success' : 'bg-secondary' }}">Admin</span>
                                    <span class="badge {{ $row['has_workflow'] ? 'bg-success' : 'bg-warning text-dark' }}">สายอนุมัติ</span>
                                    <span class="badge {{ $row['has_qr'] ? 'bg-success' : 'bg-secondary' }}">QR รับเงิน</span>
                                </div>
                            </td>
                            <td class="text-end pe-4">
                                <form method="POST" action="{{ route('admin.set_org_context') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="org_id" value="{{ $row['id'] }}">
                                    <button type="submit" class="btn btn-sm {{ $activeOrg && $activeOrg->id === $row['id'] ? 'btn-outline-primary' : 'bg-gradient-primary' }} mb-0">
                                        <i class="fas fa-sign-in-alt me-1"></i> สวมบริบท
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-sm text-secondary">ยังไม่มีข้อมูลองค์กรในระบบ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Zone 5: Master Config Shortcuts & Recent System Audit Logs --}}
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <h6 class="font-weight-bolder mb-0">ความพร้อมตั้งค่ามาตรฐานกลาง</h6>
                    <span class="badge bg-light text-dark border">
                        {{ $readinessSummary['ready_orgs'] }}/{{ $totals['orgs'] }} องค์กรครบถ้วน
                    </span>
                </div>
                <div class="card-body pt-3 d-flex flex-column gap-2">
                    @if(Route::has('admin.workflows.index'))
                        <a href="{{ route('admin.workflows.index') }}" class="d-flex justify-content-between align-items-center p-3 bg-gray-100 rounded-3 text-decoration-none text-dark">
                            <div>
                                <div class="text-sm font-weight-bold"><i class="fas fa-sitemap text-primary me-2"></i>ตั้งค่าสายงานอนุมัติ</div>
                                <div class="text-xs text-secondary">กำหนดผู้อนุมัติแก้ไขบิล/มิเตอร์ประปา</div>
                            </div>
                            <span class="badge {{ $readinessSummary['missing_wf'] > 0 ? 'bg-warning text-dark' : 'bg-success' }}">
                                {{ $readinessSummary['missing_wf'] > 0 ? "ขาด {$readinessSummary['missing_wf']} แห่ง" : 'ครบแล้ว' }}
                            </span>
                        </a>
                    @endif

                    @if(Route::has('tabwater.adjustments.index'))
                        <a href="{{ route('tabwater.adjustments.index') }}" class="d-flex justify-content-between align-items-center p-3 bg-gray-100 rounded-3 text-decoration-none text-dark">
                            <div>
                                <div class="text-sm font-weight-bold"><i class="fas fa-clipboard-check text-warning me-2"></i>ศูนย์อนุมัติแก้ไขบิล/มิเตอร์</div>
                                <div class="text-xs text-secondary">ตรวจคำขอปรับปรุงเลขมิเตอร์ย้อนหลัง</div>
                            </div>
                            <span class="badge {{ $totals['pending_adjust'] > 0 ? 'bg-warning text-dark' : 'bg-success' }}">
                                รออนุมัติ {{ $totals['pending_adjust'] }}
                            </span>
                        </a>
                    @endif

                    @if(Route::has('org-admins.index'))
                        <a href="{{ route('org-admins.index') }}" class="d-flex justify-content-between align-items-center p-3 bg-gray-100 rounded-3 text-decoration-none text-dark">
                            <div>
                                <div class="text-sm font-weight-bold"><i class="fas fa-user-shield text-info me-2"></i>Org SuperAdmins</div>
                                <div class="text-xs text-secondary">จัดการผู้ดูแลระบบประจำองค์กร</div>
                            </div>
                            <span class="badge {{ $readinessSummary['missing_admin'] > 0 ? 'bg-warning text-dark' : 'bg-success' }}">
                                {{ $readinessSummary['missing_admin'] > 0 ? "ขาด {$readinessSummary['missing_admin']} แห่ง" : 'ครบแล้ว' }}
                            </span>
                        </a>
                    @endif

                    @if(Route::has('ef.index'))
                        <a href="{{ route('ef.index') }}" class="d-flex justify-content-between align-items-center p-3 bg-gray-100 rounded-3 text-decoration-none text-dark">
                            <div>
                                <div class="text-sm font-weight-bold"><i class="fas fa-leaf text-success me-2"></i>Emission Factor (EF)</div>
                                <div class="text-xs text-secondary">ค่าสัมประสิทธิ์คำนวณคาร์บอนกลาง</div>
                            </div>
                            <span class="badge bg-success">{{ $totals['emission_factors'] }} รายการ</span>
                        </a>
                    @endif

                    @if(Route::has('smart_utility.index'))
                        <a href="{{ route('smart_utility.index') }}" class="d-flex justify-content-between align-items-center p-3 bg-gray-100 rounded-3 text-decoration-none text-dark">
                            <div>
                                <div class="text-sm font-weight-bold"><i class="fas fa-map-marked-alt text-danger me-2"></i>Smart Utility GIS</div>
                                <div class="text-xs text-secondary">แผนที่โครงสร้างพื้นฐาน ไฟฟ้า-ประปา-ถนน</div>
                            </div>
                            <span class="badge bg-light text-dark border">เปิดแผนที่</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="font-weight-bolder mb-0">ประวัติเหตุการณ์และ Audit Trail ล่าสุด</h6>
                        <p class="text-xs text-secondary mb-0">บันทึกการขอ/อนุมัติแก้ไขเลขมิเตอร์และบิลประปา (ไม่สามารถลบย้อนหลังได้)</p>
                    </div>
                    @if(Route::has('tabwater.adjustments.index'))
                        <a href="{{ route('tabwater.adjustments.index') }}" class="text-xs font-weight-bold text-primary">ดูทั้งหมด &rarr;</a>
                    @endif
                </div>
                <div class="card-body pt-3">
                    @forelse($recentEvents as $ev)
                        <div class="d-flex justify-content-between align-items-start py-2 border-bottom">
                            <div class="pe-3">
                                <span class="badge bg-{{ $ev['badge'] }} me-1">{{ $ev['title'] }}</span>
                                <div class="text-xs text-secondary mt-1">{{ $ev['subtitle'] }}</div>
                            </div>
                            <span class="text-xxs text-muted text-nowrap">{{ $ev['time_human'] }}</span>
                        </div>
                    @empty
                        <div class="text-center py-5 text-sm text-secondary">
                            <i class="fas fa-history fs-4 mb-2 d-block opacity-5"></i>
                            ยังไม่มีประวัติ Audit Log ในบริบทนี้
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@section('script')
<script src="{{ asset('soft-ui/assets/js/plugins/chartjs.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Chart.js (Trend 6 เดือน <-> เปรียบเทียบรายองค์กร)
    var trendLabels = @json($monthlyTrend['labels']);
    var trendPaid   = @json($monthlyTrend['paid']);
    var trendUnits  = @json($monthlyTrend['units']);

    var orgLabels   = @json(collect($orgRows)->pluck('short_name')->values());
    var orgPaid     = @json(collect($orgRows)->pluck('paid_revenue')->values());
    var orgMeters   = @json(collect($orgRows)->pluck('meters_count')->values());

    var ctx = document.getElementById('saMainChart');
    var chartInstance = null;

    function buildChart(mode) {
        if (!ctx || typeof Chart === 'undefined') return;
        if (chartInstance) chartInstance.destroy();

        if (mode === 'orgs') {
            chartInstance = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: orgLabels,
                    datasets: [
                        {
                            label: 'ค่าน้ำรับชำระแล้ว (บาท)',
                            data: orgPaid,
                            backgroundColor: '#cb0c9f',
                            borderRadius: 6,
                            yAxisID: 'y'
                        },
                        {
                            label: 'มิเตอร์ประปาใช้งาน (เครื่อง)',
                            data: orgMeters,
                            backgroundColor: '#17c1e8',
                            borderRadius: 6,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y:  { beginAtZero: true, position: 'left' },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
                    }
                }
            });
        } else {
            chartInstance = new Chart(ctx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: trendLabels,
                    datasets: [
                        {
                            label: 'ค่าน้ำรับชำระแล้ว (บาท)',
                            data: trendPaid,
                            backgroundColor: '#5e72e4',
                            borderRadius: 6,
                            yAxisID: 'y'
                        },
                        {
                            label: 'หน่วยใช้น้ำรวม (ลบ.ม.)',
                            data: trendUnits,
                            type: 'line',
                            borderColor: '#17c1e8',
                            backgroundColor: 'rgba(23, 193, 232, 0.15)',
                            tension: 0.35,
                            fill: true,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y:  { beginAtZero: true, position: 'left' },
                        y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false } }
                    }
                }
            });
        }
    }

    buildChart('trend');

    document.querySelectorAll('.js-chart-mode').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-mode');
            document.querySelectorAll('.js-chart-mode').forEach(function (b) {
                b.classList.toggle('btn-primary', b === btn);
                b.classList.toggle('btn-outline-primary', b !== btn);
            });
            buildChart(mode);
        });
    });

    // 2. Client-side filter สำหรับ Organization Directory
    var searchEl = document.getElementById('saOrgSearch');
    var typeEl   = document.getElementById('saOrgTypeFilter');
    function filterOrgRows() {
        var q = (searchEl ? searchEl.value : '').trim().toLowerCase();
        var t = typeEl ? typeEl.value : '';
        document.querySelectorAll('#saOrgTableBody tr[data-search]').forEach(function (tr) {
            var text = tr.getAttribute('data-search') || '';
            var type = tr.getAttribute('data-type') || '';
            var okSearch = !q || text.indexOf(q) !== -1;
            var okType   = !t || type === t;
            tr.style.display = (okSearch && okType) ? '' : 'none';
        });
    }
    if (searchEl) searchEl.addEventListener('input', filterOrgRows);
    if (typeEl) typeEl.addEventListener('change', filterOrgRows);
});
</script>
@endsection
