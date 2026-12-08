@extends('layouts.admin1')

@section('nav-cutmeter', 'active')
@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main')<a href="{{ route('cutmeter.index') }}">ตัด/ต่อมิเตอร์น้ำ</a>@endsection
@section('nav-topic', 'ระบบตัดมิเตอร์ & ต่อมิเตอร์กลับคืน')

@section('content')
<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success text-white alert-dismissible fade show">{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white alert-dismissible fade show">{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- แถบสถานะนโยบายองค์กร -->
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
            <div>
                <h5 class="fw-bold mb-1">✂️ จัดการตัดมิเตอร์ &amp; ลงทะเบียนมิเตอร์เดิมกลับมาใช้ใหม่</h5>
                <div class="small text-secondary">
                    โหมดขององค์กร:
                    @if($workflowCfg['require_workflow'])
                        <span class="badge bg-warning text-dark">ต้องส่งอนุมัติตาม Workflow ก่อนดำเนินการ ({{ $workflowCfg['workflow']->name ?? 'อัตโนมัติ' }})</span>
                    @else
                        <span class="badge bg-success">เจ้าหน้าที่ดำเนินการตัด/ต่อหน้างานได้เลย (บันทึกใน tw_cutmeter)</span>
                    @endif
                    | เกณฑ์ค้างชำระ: <strong>&ge; {{ $threshold }} รอบบิล</strong>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.settings.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill mb-0">
                    <i class="fas fa-cog me-1"></i> ตั้งค่าโหมดตัดมิเตอร์
                </a>
                <a href="{{ route('admin.workflows.index') }}" class="btn btn-sm btn-outline-info rounded-pill mb-0">
                    <i class="fas fa-sitemap me-1"></i> ตั้งค่า Workflow
                </a>
            </div>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-3 gap-2" id="cutmeterTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active fw-bold" data-bs-toggle="pill" data-bs-target="#tab-queue" type="button">
                📋 ติดตามสถานะตัด/ต่อ ({{ $cutTickets->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-immediate" type="button">
                ⚡ สั่งตัดมิเตอร์ทันที (ไม่ต้องมีเงื่อนไข)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-overdue" type="button">
                ⚠️ ค้างชำระเข้าเกณฑ์ ({{ $overdueMeters->count() }})
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link fw-bold" data-bs-toggle="pill" data-bs-target="#tab-staff-perf" type="button">
                🏆 สรุปผลงาน Staff ({{ collect($staffPerformances ?? [])->count() }})
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: รายการติดตามสถานะ tw_cutmeter -->
        <div class="tab-pane fade show active" id="tab-queue">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-sm mb-0" id="oweTable">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">เลขเอกสาร / ประเภท</th>
                                    <th>ผู้ใช้น้ำ / มิเตอร์</th>
                                    <th>โซน / สาย</th>
                                    <th class="text-center">สถานะ &amp; Workflow</th>
                                    <th class="text-center">ค้างปัจจุบัน</th>
                                    <th class="text-end pe-3">ดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cutTickets as $ticket)
                                    @php
                                        $m = $ticket->usermeterinfo;
                                        $u = $m?->user;
                                        $unpaid = $unpaidByMeter[$ticket->meter_id_fk] ?? null;
                                        $badgeMap = [
                                            'pending_approval' => 'bg-warning text-dark',
                                            'approved' => 'bg-info text-dark',
                                            'cutmeter' => 'bg-danger',
                                            'reconnect_pending' => 'bg-warning text-dark',
                                            'install' => 'bg-primary',
                                            'complete' => 'bg-success',
                                            'rejected' => 'bg-dark',
                                            'cancel' => 'bg-secondary',
                                        ];
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            <div class="fw-bold text-primary">{{ $ticket->doc_no ?: 'CUT-' . $ticket->id }}</div>
                                            <span class="badge bg-light text-dark border" style="font-size:10px;">
                                                {{ $ticket->request_type === 'immediate' ? '⚡ ตัดทันทีไม่มีเงื่อนไข' : ($ticket->request_type === 'reconnect' ? '🔄 ขอต่อกลับ' : '⚠️ ค้างเกินเกณฑ์') }}
                                            </span>
                                            @if($ticket->reason)
                                                <div class="text-xs text-muted mt-1">{{ \Illuminate\Support\Str::limit($ticket->reason, 45) }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-bold">{{ trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) ?: '-' }}</div>
                                            <small class="text-muted">มิเตอร์: <code>{{ $m?->meternumber ?? $ticket->meter_id_fk }}</code> | ปัจจุบัน: {{ $m?->last_meter_recording ?? 0 }}</small>
                                        </td>
                                        <td class="text-xs">
                                            <div>{{ $m?->undertake_zone?->zone_name ?? '-' }} / {{ $m?->undertake_subzone?->subzone_name ?? '-' }}</div>
                                            @php
                                                $cutTeam = $ticket->staffAssignments->where('task_type', 'cut')->map(fn($a) => trim(($a->staffUser->firstname ?? '') . ' ' . ($a->staffUser->lastname ?? '')))->filter()->values();
                                                $rcTeam = $ticket->staffAssignments->where('task_type', 'reconnect')->map(fn($a) => trim(($a->staffUser->firstname ?? '') . ' ' . ($a->staffUser->lastname ?? '')))->filter()->values();
                                            @endphp
                                            @if($cutTeam->isNotEmpty())
                                                <div class="mt-1">
                                                    <span class="badge bg-secondary-subtle text-dark border" style="font-size:10px;">
                                                        👥 ทีมตัด: {{ $cutTeam->implode(', ') }}
                                                    </span>
                                                </div>
                                            @endif
                                            @if($rcTeam->isNotEmpty())
                                                <div class="mt-1">
                                                    <span class="badge bg-success-subtle text-success border" style="font-size:10px;">
                                                        🔧 ทีมต่อ: {{ $rcTeam->implode(', ') }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $badgeMap[$ticket->status] ?? 'bg-secondary' }}">{{ $ticket->status_label }}</span>
                                            @if($ticket->requires_workflow && $ticket->current_step_order)
                                                <div class="text-xs text-muted mt-1">ขั้นตอนที่ {{ $ticket->current_step_order }}</div>
                                            @endif
                                        </td>
                                        <td class="text-center text-xs">
                                            @if($unpaid && $unpaid->bills_count > 0)
                                                <span class="text-danger fw-bold">{{ $unpaid->bills_count }} บิล ({{ number_format($unpaid->total_due, 2) }} บ.)</span>
                                            @else
                                                <span class="text-success fw-bold">ไม่ค้างชำระ</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 text-nowrap">
                                            <a href="{{ route('cutmeter.approval_page', $ticket->id) }}" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2 mb-1">
                                                📄 เอกสาร / อนุมัติ
                                            </a>

                                            @if(in_array($ticket->status, ['approved', 'pending'], true))
                                                <button type="button" class="btn btn-sm btn-danger py-1 px-2 mb-1"
                                                    onclick='openExecuteCutModal({{ $ticket->id }}, @json($ticket->doc_no), {{ $m?->last_meter_recording ?? 0 }}, @json($ticket->cut_staff_ids))'>
                                                    ✂️ บันทึกตัดจริง
                                                </button>
                                            @elseif($ticket->status === 'cutmeter')
                                                <button type="button" class="btn btn-sm btn-success py-1 px-2 mb-1"
                                                    onclick="openReconnectModal({{ $ticket->id }}, '{{ $ticket->doc_no }}', {{ $ticket->cut_meter_reading ?? ($m?->last_meter_recording ?? 0) }}, {{ $unpaid->bills_count ?? 0 }}, {{ $unpaid->total_due ?? 0 }})">
                                                    🔄 ต่อมิเตอร์กลับคืน
                                                </button>
                                            @elseif($ticket->status === 'install')
                                                <form action="{{ route('cutmeter.complete_reconnect', $ticket->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success py-1 px-2 mb-1" onclick="return confirm('ยืนยันติดตั้งมิเตอร์กลับมาใช้งานปกติแล้ว?')">
                                                        ✅ ยืนยันติดตั้งแล้ว
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">ยังไม่มีรายการตัด/ต่อมิเตอร์</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: สั่งตัดมิเตอร์ทันทีไม่มีเงื่อนไข -->
        <div class="tab-pane fade" id="tab-immediate">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <form method="GET" action="{{ route('cutmeter.index') }}" class="row g-2 mb-3">
                        <input type="hidden" name="tab" value="immediate">
                        <div class="col-md-5">
                            <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="ค้นหาชื่อผู้ใช้น้ำ, บ้านเลขที่, เลขมิเตอร์...">
                        </div>
                        <div class="col-auto">
                            <button type="submit" class="btn btn-sm btn-primary mb-0">ค้นหามิเตอร์ที่ใช้งานอยู่</button>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขมิเตอร์</th>
                                    <th>ชื่อผู้ใช้น้ำ</th>
                                    <th>หมู่บ้าน / สายจด</th>
                                    <th class="text-center">เลขมิเตอร์ล่าสุด</th>
                                    <th class="text-end">สั่งตัดทันที</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($activeMeters as $m)
                                    <tr>
                                        <td><code>{{ $m->meternumber }}</code></td>
                                        <td class="fw-bold">{{ trim(($m->user->prefix ?? '') . ($m->user->firstname ?? '') . ' ' . ($m->user->lastname ?? '')) ?: '-' }}</td>
                                        <td class="text-xs">{{ $m->undertake_zone->zone_name ?? '-' }} / {{ $m->undertake_subzone->subzone_name ?? '-' }}</td>
                                        <td class="text-center">{{ number_format($m->last_meter_recording ?? 0) }}</td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-danger py-1 px-3 mb-0"
                                                onclick="openCreateCutModal({{ $m->meter_id }}, '{{ $m->meternumber }}', '{{ addslashes(trim(($m->user->firstname ?? '') . ' ' . ($m->user->lastname ?? ''))) }}', 'immediate', {{ $m->last_meter_recording ?? 0 }})">
                                                ✂️ สั่งตัดมิเตอร์ทันที
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">ไม่พบมิเตอร์ที่ active</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: ค้างชำระเข้าเกณฑ์ -->
        <div class="tab-pane fade" id="tab-overdue">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>เลขมิเตอร์</th>
                                    <th>ชื่อผู้ใช้น้ำ</th>
                                    <th>โซน</th>
                                    <th class="text-center">ค้างชำระ (รอบบิล)</th>
                                    <th class="text-end">ดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($overdueMeters as $om)
                                    <tr>
                                        <td><code>{{ $om->meternumber }}</code></td>
                                        <td class="fw-bold">{{ trim(($om->user->prefix ?? '') . ($om->user->firstname ?? '') . ' ' . ($om->user->lastname ?? '')) ?: '-' }}</td>
                                        <td class="text-xs">{{ $om->undertake_zone->zone_name ?? '-' }}</td>
                                        <td class="text-center"><span class="badge bg-danger">{{ $om->owe_count }} รอบ</span></td>
                                        <td class="text-end">
                                            <button type="button" class="btn btn-sm btn-warning text-dark py-1 px-3 mb-0"
                                                onclick="openCreateCutModal({{ $om->meter_id }}, '{{ $om->meternumber }}', '{{ addslashes(trim(($om->user->firstname ?? '') . ' ' . ($om->user->lastname ?? ''))) }}', 'overdue', {{ $om->last_meter_recording ?? 0 }})">
                                                ✂️ ตัดมิเตอร์ (ค้างชำระ)
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">ไม่มีผู้ค้างชำระเกินเกณฑ์</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: สรุปผลงาน Staff ผู้ตัด/ต่อมิเตอร์ -->
        <div class="tab-pane fade" id="tab-staff-perf">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">🏆 บันทึกผลงานเจ้าหน้าที่ปฏิบัติงานตัด &amp; ต่อมิเตอร์ (นับรายคนจากงานจริงที่ออกเป็นทีม)</h6>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>ชื่อเจ้าหน้าที่ (Staff)</th>
                                    <th class="text-center">งานตัดมิเตอร์ (ครั้ง)</th>
                                    <th class="text-center">งานต่อมิเตอร์กลับคืน (ครั้ง)</th>
                                    <th class="text-center">รวมทั้งหมด (งาน)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($staffPerformances ?? [] as $idx => $perf)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td class="fw-bold text-dark">{{ $perf['name'] }}</td>
                                        <td class="text-center"><span class="badge bg-danger">{{ $perf['cut_count'] }}</span></td>
                                        <td class="text-center"><span class="badge bg-success">{{ $perf['reconnect_count'] }}</span></td>
                                        <td class="text-center"><span class="badge bg-primary">{{ $perf['total_count'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">ยังไม่มีประวัติผลงานเจ้าหน้าที่</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: สร้างคำขอตัดมิเตอร์ -->
<div class="modal fade" id="createCutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('cutmeter.store') }}" method="POST" class="w-100">
            @csrf
            <input type="hidden" name="meter_id" id="cmMeterId">
            <input type="hidden" name="request_type" id="cmRequestType" value="immediate">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-danger text-white">
                    <h6 class="modal-title fw-bold mb-0">✂️ สั่งตัดมิเตอร์: <span id="cmTitleMeter"></span></h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small mb-2">ผู้ใช้น้ำ: <strong id="cmOwnerName"></strong></p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เหตุผลการตัดมิเตอร์</label>
                        <input type="text" name="reason" class="form-control" placeholder="เช่น ผู้ใช้น้ำแจ้งขอระงับ / ค้างชำระ / ปรับปรุงระบบ" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เลขหน้าปัดมิเตอร์ล่าสุด (หากตัดหน้างานทันที)</label>
                        <input type="number" step="0.01" name="cut_meter_reading" id="cmLastReading" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">👥 เจ้าหน้าที่ผู้รับผิดชอบ (เลือกได้มากกว่า 1 คนเพื่อบันทึกผลงาน)</label>
                        <div class="border rounded-3 p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                            @foreach($twmans as $st)
                                @php $stName = trim(($st->prefix ?? '') . ($st->firstname ?? '') . ' ' . ($st->lastname ?? '')) ?: ($st->username ?? 'Staff #' . $st->id); @endphp
                                <div class="form-check">
                                    <input class="form-check-input cm-staff-chk" type="checkbox" name="staff_ids[]" value="{{ $st->id }}" id="cmStaff_{{ $st->id }}" @checked((int) $st->id === (int) auth()->id())>
                                    <label class="form-check-label small" for="cmStaff_{{ $st->id }}">{{ $stName }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @if(!$workflowCfg['require_workflow'])
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="execute_now" value="1" id="cmExecuteNow" checked>
                            <label class="form-check-label small fw-bold" for="cmExecuteNow">ตัดมิเตอร์ทันทีตอนนี้เลย (เปลี่ยนสถานะใน tw_cutmeter &amp; ระงับมิเตอร์)</label>
                        </div>
                    @else
                        <div class="alert alert-warning small mb-0">
                            องค์กรเปิดใช้งาน Workflow อนุมัติ — ระบบจะสร้างเอกสารกระดาษและส่งอีเมลให้ผู้อนุมัติออนไลน์ทันที
                        </div>
                    @endif
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-sm btn-danger mb-0">ยืนยันดำเนินการ</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: บันทึกตัดมิเตอร์จริงหน้างาน (หลังอนุมัติแล้ว) -->
<div class="modal fade" id="executeCutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="executeCutForm" method="POST" class="w-100">
            @csrf
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold mb-0">✂️ บันทึกผลการตัดมิเตอร์จริง (<span id="ecDocNo"></span>)</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เลขมิเตอร์ขณะตัดจริง</label>
                        <input type="number" step="0.01" name="cut_meter_reading" id="ecReading" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">👥 ทีมเจ้าหน้าที่ที่ออกไปตัดหน้างาน (เลือกได้มากกว่า 1 คน)</label>
                        <div class="border rounded-3 p-2 bg-light" style="max-height: 150px; overflow-y: auto;">
                            @foreach($twmans as $st)
                                @php $stName = trim(($st->prefix ?? '') . ($st->firstname ?? '') . ' ' . ($st->lastname ?? '')) ?: ($st->username ?? 'Staff #' . $st->id); @endphp
                                <div class="form-check">
                                    <input class="form-check-input ec-staff-chk" type="checkbox" name="staff_ids[]" value="{{ $st->id }}" id="ecStaff_{{ $st->id }}">
                                    <label class="form-check-label small" for="ecStaff_{{ $st->id }}">{{ $stName }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">หมายเหตุช่าง</label>
                        <input type="text" name="comment" class="form-control" placeholder="เช่น ถอดมิเตอร์/ล็อควาล์วเรียบร้อย">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-sm btn-danger mb-0">บันทึกตัดมิเตอร์</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: ลงทะเบียนทำมิเตอร์เดิมกลับมาใช้งานใหม่ (Reconnect) -->
<div class="modal fade" id="reconnectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="reconnectForm" method="POST" class="w-100">
            @csrf
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h6 class="modal-title fw-bold mb-0">🔄 ต่อมิเตอร์เดิมกลับมาใช้งาน (<span id="rcDocNo"></span>)</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="rcUnpaidAlert" class="alert alert-danger small d-none"></div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เลขตั้งต้นตอนต่อกลับ (เลขเดิมตอนตัด หรือ 0 ถ้าเปลี่ยนเรือนใหม่)</label>
                        <input type="number" step="0.01" name="installed_meter_reading" id="rcReading" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เลขรหัสโรงงานมิเตอร์ใหม่ (เว้นว่างถ้าใช้เรือนเดิม)</label>
                        <input type="text" name="new_factory_no" class="form-control" placeholder="ระบุเฉพาะกรณีเปลี่ยนตัวมิเตอร์ใหม่">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">ค่าธรรมเนียมต่อมิเตอร์ (บาท)</label>
                            <input type="number" step="0.01" name="reconnect_fee" class="form-control" value="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">หมายเหตุ</label>
                            <input type="text" name="reason" class="form-control" value="ชำระค้างครบ / ขอต่อมิเตอร์กลับ">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">👥 ทีมเจ้าหน้าที่ผู้ติดตั้งต่อกลับ (เลือกได้มากกว่า 1 คน)</label>
                        <div class="border rounded-3 p-2 bg-light" style="max-height: 140px; overflow-y: auto;">
                            @foreach($twmans as $st)
                                @php $stName = trim(($st->prefix ?? '') . ($st->firstname ?? '') . ' ' . ($st->lastname ?? '')) ?: ($st->username ?? 'Staff #' . $st->id); @endphp
                                <div class="form-check">
                                    <input class="form-check-input rc-staff-chk" type="checkbox" name="staff_ids[]" value="{{ $st->id }}" id="rcStaff_{{ $st->id }}" @checked((int) $st->id === (int) auth()->id())>
                                    <label class="form-check-label small" for="rcStaff_{{ $st->id }}">{{ $stName }}</label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @if(!$workflowCfg['require_workflow'])
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="execute_now" value="1" id="rcExecNow" checked>
                            <label class="form-check-label small fw-bold" for="rcExecNow">เปิดใช้งานมิเตอร์เป็น Active ทันที</label>
                        </div>
                    @endif
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-sm btn-success mb-0">ยืนยันขอต่อมิเตอร์กลับคืน</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('script')
<script>
    function openCreateCutModal(meterId, meternumber, ownerName, type, reading) {
        document.getElementById('cmMeterId').value = meterId;
        document.getElementById('cmRequestType').value = type;
        document.getElementById('cmTitleMeter').textContent = meternumber;
        document.getElementById('cmOwnerName').textContent = ownerName;
        document.getElementById('cmLastReading').value = reading;
        new bootstrap.Modal(document.getElementById('createCutModal')).show();
    }

    function openExecuteCutModal(id, docNo, reading, existingStaffIds) {
        document.getElementById('executeCutForm').action = `/cutmeter/${id}/execute-cut`;
        document.getElementById('ecDocNo').textContent = docNo;
        document.getElementById('ecReading').value = reading;
        const selectedSet = new Set((existingStaffIds || []).map(Number));
        document.querySelectorAll('.ec-staff-chk').forEach(chk => {
            chk.checked = selectedSet.size > 0
                ? selectedSet.has(Number(chk.value))
                : Number(chk.value) === {{ (int) auth()->id() }};
        });
        new bootstrap.Modal(document.getElementById('executeCutModal')).show();
    }

    function openReconnectModal(id, docNo, reading, unpaidBills, unpaidAmt) {
        document.getElementById('reconnectForm').action = `/cutmeter/${id}/request-reconnect`;
        document.getElementById('rcDocNo').textContent = docNo;
        document.getElementById('rcReading').value = reading;
        const alertEl = document.getElementById('rcUnpaidAlert');
        if (unpaidBills > 0) {
            alertEl.classList.remove('d-none');
            alertEl.innerHTML = `⚠️ มิเตอร์นี้ยังมียอดค้างชำระ <strong>${unpaidBills} บิล (${Number(unpaidAmt).toFixed(2)} บาท)</strong> แนะนำให้รับชำระค้างก่อนต่อกลับ หรือระบุหมายเหตุการผ่อนผัน`;
        } else {
            alertEl.classList.add('d-none');
        }
        new bootstrap.Modal(document.getElementById('reconnectModal')).show();
    }

    @if($tab === 'immediate')
        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.querySelector('[data-bs-target="#tab-immediate"]');
            if (btn) bootstrap.Tab.getOrCreateInstance(btn).show();
        });
    @endif
</script>
@endsection
