@extends('layouts.admin1')

@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main', 'ศูนย์อนุมัติคำขอแก้ไขบิลประปา')
@section('nav-topic')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="font-weight-bolder mb-0 text-dark">
                <i class="fas fa-clipboard-check text-primary me-2"></i> ศูนย์อนุมัติคำขอแก้ไขมิเตอร์ & ใบแจ้งหนี้
            </h5>
            <p class="text-xs text-muted mb-0">
                ตรวจสอบและอนุมัติตามสายงานขององค์กร พร้อมบันทึกหลักฐานถาวร (Audit Trail)
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tabwater.members.index') }}" class="btn btn-sm btn-primary mb-0">
                <i class="fas fa-users me-1"></i> เลือกผู้ใช้น้ำเพื่อขอแก้ไขบิล
            </a>
            @hasanyrole('Admin|Super Admin')
                <a href="{{ route('admin.workflows.index') }}" class="btn btn-sm btn-outline-dark mb-0">
                    <i class="fas fa-sitemap me-1"></i> จัดการสายงานอนุมัติ
                </a>
            @endhasanyrole
        </div>
    </div>
@endsection

@section('content')
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success text-white text-sm font-weight-bold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white text-sm font-weight-bold">{{ session('error') }}</div>
    @endif

    <!-- Active Org Workflow Card -->
    <div class="card shadow-xs border mb-3">
        <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-xs">
                <span class="fw-bold text-dark"><i class="fas fa-project-diagram text-info me-1"></i> สายงานอนุมัติขององค์กร ({{ $org->org_name ?? '' }}):</span>
                @if($activeWorkflow)
                    <span class="badge bg-primary ms-1">{{ $activeWorkflow->name }}</span>
                    @foreach($activeWorkflow->steps as $st)
                        <span class="badge bg-light text-dark border ms-1">
                            ขั้น {{ $st->step_order }}: {{ $st->role_name ?: '' }}
                            @if($st->specificUser)
                                ({{ $st->specificUser->firstname }} {{ $st->specificUser->lastname }})
                            @endif
                        </span>
                    @endforeach
                @else
                    <span class="badge bg-danger ms-1">ยังไม่ได้ตั้งค่าสายงานอนุมัติ</span>
                @endif
            </div>

            @hasanyrole('Admin|Super Admin')
                <form action="{{ route('admin.workflows.set_tabwater') }}" method="POST" class="d-flex align-items-center gap-2 mb-0">
                    @csrf
                    <select name="tabwater_adjust_workflow_id" class="form-select form-select-sm" style="width:auto;">
                        <option value="">-- เลือกสายงานขององค์กร --</option>
                        @foreach($orgWorkflows as $wf)
                            <option value="{{ $wf->id }}" {{ ($org->tabwater_adjust_workflow_id ?? null) == $wf->id ? 'selected' : '' }}>
                                {{ $wf->name }} ({{ $wf->steps_count }} ขั้น)
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-xs btn-dark mb-0">บันทึกสายงาน</button>
                </form>
            @endhasanyrole
        </div>
    </div>

    <!-- Filter Tabs -->
    <div class="mb-3 d-flex gap-1 flex-wrap">
        <a href="{{ route('tabwater.adjustments.index', ['status' => 'open']) }}" class="btn btn-sm {{ $statusFilter === 'open' ? 'btn-warning text-dark' : 'btn-outline-secondary' }} mb-0">⏳ รอตรวจสอบ / รออนุมัติ</a>
        <a href="{{ route('tabwater.adjustments.index', ['status' => 'approved']) }}" class="btn btn-sm {{ $statusFilter === 'approved' ? 'btn-success' : 'btn-outline-secondary' }} mb-0">✅ อนุมัติแล้ว</a>
        <a href="{{ route('tabwater.adjustments.index', ['status' => 'rejected']) }}" class="btn btn-sm {{ $statusFilter === 'rejected' ? 'btn-danger' : 'btn-outline-secondary' }} mb-0">❌ ตีกลับ/ไม่อนุมัติ</a>
        <a href="{{ route('tabwater.adjustments.index', ['status' => 'all']) }}" class="btn btn-sm {{ $statusFilter === 'all' ? 'btn-dark' : 'btn-outline-secondary' }} mb-0">ทั้งหมด</a>
    </div>

    <!-- Requests Table -->
    <div class="card shadow-xs border mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-items-center mb-0 text-xs">
                    <thead class="bg-gray-100 text-dark font-weight-bold">
                        <tr>
                            <th class="ps-3">เลขคำขอ</th>
                            <th>ผู้ใช้น้ำ / มิเตอร์</th>
                            <th>รูปแบบปรับปรุง</th>
                            <th>เลขมิเตอร์ (เดิม → ใหม่)</th>
                            <th class="text-end">ยอดเงิน (เดิม → ใหม่)</th>
                            <th>ผู้ยื่น</th>
                            <th class="text-center">สถานะ / ขั้นตอน</th>
                            <th class="text-end pe-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($requests as $req)
                            @php
                                $b = $req->before_snapshot['target_invoice'] ?? [];
                                $a = $req->after_snapshot ?? [];
                            @endphp
                            <tr class="{{ $req->can_current_user_act ? 'table-warning' : '' }}">
                                <td class="ps-3">
                                    <div class="fw-bold text-dark">{{ $req->request_no }}</div>
                                    <div class="text-xxs text-muted">{{ $req->created_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>
                                    <div class="fw-bold">{{ trim(($req->meter->user->firstname ?? '') . ' ' . ($req->meter->user->lastname ?? '')) ?: '-' }}</div>
                                    <div class="text-xxs text-muted">{{ $req->meter->meternumber ?? ('#' . $req->meter_id_fk) }} • รอบ {{ $b['period_name'] ?? '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $req->modeLabel() }}</span>
                                    @if($req->acc_trans_id_fk)
                                        <div class="text-xxs text-muted mt-1">ใบเสร็จ Trans #{{ $req->acc_trans_id_fk }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="text-muted">{{ $b['lastmeter'] ?? 0 }} → {{ $b['currentmeter'] ?? 0 }}</span><br>
                                    <b class="text-primary">{{ $a['new_lastmeter'] ?? 0 }} → {{ $a['new_currentmeter'] ?? 0 }}</b>
                                    <span class="text-xxs">({{ ($a['diff_units'] ?? 0) >= 0 ? '+' : '' }}{{ $a['diff_units'] ?? 0 }} หน่วย)</span>
                                </td>
                                <td class="text-end">
                                    <span class="text-muted">{{ number_format((float) ($b['totalpaid'] ?? 0), 2) }}</span> →
                                    <b>{{ number_format((float) ($a['new_totalpaid'] ?? 0), 2) }}</b>
                                    <div class="text-xxs {{ ($a['diff_amount'] ?? 0) < 0 ? 'text-success' : 'text-danger' }}">
                                        ({{ ($a['diff_amount'] ?? 0) >= 0 ? '+' : '' }}{{ number_format((float) ($a['diff_amount'] ?? 0), 2) }} บ.)
                                    </div>
                                </td>
                                <td>{{ trim(($req->requester->firstname ?? '') . ' ' . ($req->requester->lastname ?? '')) ?: '-' }}</td>
                                <td class="text-center">
                                    @if($req->status === 'approved')
                                        <span class="badge bg-success">อนุมัติครบแล้ว</span>
                                    @elseif($req->status === 'rejected')
                                        <span class="badge bg-danger">ไม่อนุมัติ</span>
                                    @elseif($req->status === 'cancelled')
                                        <span class="badge bg-secondary">ยกเลิกแล้ว</span>
                                    @else
                                        <span class="badge bg-info">รออนุมัติขั้น {{ $req->current_step_order }}</span>
                                        @if($req->can_current_user_act)
                                            <div class="badge bg-danger mt-1">✋ รอคุณอนุมัติ</div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('tabwater.adjustments.show', $req->id) }}" class="btn btn-xs {{ $req->can_current_user_act ? 'btn-primary' : 'btn-outline-dark' }} mb-0">
                                        <i class="fas fa-search me-1"></i> {{ $req->can_current_user_act ? 'พิจารณาอนุมัติ' : 'ดูรายละเอียด' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">ไม่มีคำขอปรับปรุงในหมวดนี้</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(method_exists($requests, 'links'))
                <div class="p-3 border-top d-flex justify-content-end">
                    {{ $requests->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Immutable Audit Trail -->
    <div class="card shadow-xs border">
        <div class="card-header pb-2 border-bottom">
            <h6 class="font-weight-bold mb-0"><i class="fas fa-shield-alt text-success me-1"></i> ประวัติตรวจสอบบัญชีถาวร (Adjustment Audit Log)</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-items-center mb-0 text-xs">
                    <thead class="bg-gray-100 text-dark">
                        <tr>
                            <th class="ps-3">วัน-เวลา</th>
                            <th>เลขคำขอ</th>
                            <th>การกระทำ</th>
                            <th>ผู้ดำเนินการ</th>
                            <th>IP Address</th>
                            <th>หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($auditLogs as $log)
                            <tr>
                                <td class="ps-3 text-muted">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td class="fw-bold">{{ $log->request_no }}</td>
                                <td>
                                    <span class="badge {{ $log->action === 'final_approved' ? 'bg-success' : ($log->action === 'rejected' ? 'bg-danger' : 'bg-secondary') }}">
                                        {{ $log->action }} {{ $log->step_order ? '(ขั้น ' . $log->step_order . ')' : '' }}
                                    </span>
                                </td>
                                <td>{{ trim(($log->actor->firstname ?? '') . ' ' . ($log->actor->lastname ?? '')) ?: ('User #' . $log->actor_id) }}</td>
                                <td class="text-muted">{{ $log->ip_address ?: '-' }}</td>
                                <td>{{ $log->remark ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">ยังไม่มีประวัติ Audit Log</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
