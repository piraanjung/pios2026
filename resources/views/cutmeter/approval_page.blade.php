@extends('layouts.admin1')

@section('nav-cutmeter', 'active')
@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main')<a href="{{ route('cutmeter.index') }}">ตัด/ต่อมิเตอร์น้ำ</a>@endsection
@section('nav-topic', 'เอกสาร & ติดตามสถานะการอนุมัติ (' . ($cutmeter->doc_no ?: 'CUT-' . $cutmeter->id) . ')')

@section('style')
<style>
    .a4-document {
        width: 100%;
        max-width: 210mm;
        min-height: 280mm;
        margin: 0 auto;
        background: #ffffff;
        box-shadow: 0 0.5rem 1.25rem rgba(0,0,0,0.08);
        border-radius: 8px;
        padding: 36px;
        font-family: 'Sarabun', sans-serif;
        color: #1e293b;
    }
    .cut-sign-space {
        min-height: 68px;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        align-items: center;
        padding-bottom: 6px;
    }
    .cut-sign-line {
        width: 85%;
        border-bottom: 1px dotted #475569;
        height: 46px;
        margin: 0 auto 6px auto;
    }
    .print-only { display: none; }
    .cut-wf-list {
        display: flex;
        flex-direction: column;
        gap: 14px;
        position: relative;
        padding-left: 0;
        margin-top: 8px;
    }
    .cut-wf-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        position: relative;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .cut-wf-item.is-completed { background: #f0fdf4; border-color: #bbf7d0; }
    .cut-wf-item.is-active { background: #fffbeb; border-color: #fde68a; }
    .cut-wf-item.is-rejected { background: #fef2f2; border-color: #fecaca; }
    .cut-wf-badge {
        flex: 0 0 28px;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #cbd5e1;
        color: #1e293b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 700;
        margin-top: 2px;
    }
    .cut-wf-item.is-completed .cut-wf-badge { background: #16a34a; color: #fff; }
    .cut-wf-item.is-active .cut-wf-badge { background: #f59e0b; color: #fff; }
    .cut-wf-item.is-rejected .cut-wf-badge { background: #dc2626; color: #fff; }
    .cut-wf-body { flex: 1; min-width: 0; line-height: 1.4; }

    @page {
        size: A4 portrait;
        margin: 12mm;
    }
    @media print {
        html, body, .main-content, .ps, .container-fluid, .cut-approval-row, .cut-doc-col, #print-area {
            position: static !important;
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
            max-height: none !important;
            min-height: 0 !important;
            overflow: visible !important;
            margin: 0 !important;
            padding: 0 !important;
            background: #ffffff !important;
            box-shadow: none !important;
            transform: none !important;
        }
        aside, #sidenav-main, nav.navbar, .navbar-main, #envsogoHelpFloating, #egRecorderDock, .no-print {
            display: none !important;
        }
        .print-only { display: block !important; }
        .a4-document {
            width: 100% !important;
            max-width: 100% !important;
            min-height: 0 !important;
            padding: 4mm !important;
            margin: 0 !important;
            border: none !important;
            box-shadow: none !important;
            color: #000000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .a4-document .row {
            display: flex !important;
            flex-wrap: wrap !important;
        }
        .a4-document .col-md-6 { width: 50% !important; flex: 0 0 50% !important; }
        .a4-document .col-12 { width: 100% !important; flex: 0 0 100% !important; }
        .a4-document .col-4 { width: 33.3333% !important; flex: 0 0 33.3333% !important; }
        .cut-sign-space { min-height: 72px !important; }
        .cut-sign-line { height: 52px !important; border-bottom: 1px dotted #000000 !important; }
        .table-bordered th, .table-bordered td { border: 1px solid #334155 !important; color: #000000 !important; }
    }
</style>
@endsection

@section('content')
@php
    $meter = $cutmeter->usermeterinfo;
    $owner = $meter?->user;
    $ownerName = trim(($owner->prefix ?? '') . ($owner->firstname ?? '') . ' ' . ($owner->lastname ?? '')) ?: '-';
    $requesterName = trim(($cutmeter->requester->prefix ?? '') . ($cutmeter->requester->firstname ?? '') . ' ' . ($cutmeter->requester->lastname ?? '')) ?: '-';
    $docNo = $cutmeter->doc_no ?: ('CUT-' . $cutmeter->id);
    $cutTeamNames = $cutmeter->staffAssignments->where('task_type', 'cut')->map(function ($a) {
        $u = $a->staffUser;
        return $u ? trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) : null;
    })->filter()->values()->all();
    $reconnectTeamNames = $cutmeter->staffAssignments->where('task_type', 'reconnect')->map(function ($a) {
        $u = $a->staffUser;
        return $u ? trim(($u->prefix ?? '') . ($u->firstname ?? '') . ' ' . ($u->lastname ?? '')) : null;
    })->filter()->values()->all();
@endphp

<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success text-white no-print">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white no-print">{{ session('error') }}</div>
    @endif

    <div class="row g-4 cut-approval-row">
        <!-- คอลัมน์ซ้าย: ติดตามสถานะ Workflow & ปุ่มอนุมัติออนไลน์ -->
        <div class="col-lg-4 no-print">
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">⚙️ จัดการเอกสาร &amp; อนุมัติออนไลน์</h6>
                    <div class="d-grid gap-2 mb-3">
                        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm fw-bold mb-0">
                            🖨️ พิมพ์เอกสารกระดาษ (A4)
                        </button>
                        <a href="{{ route('cutmeter.index') }}" class="btn btn-outline-secondary btn-sm mb-0">
                            ← กลับหน้าจัดการตัด/ต่อมิเตอร์
                        </a>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3 text-center">
                        <div class="small text-muted mb-1">สถานะเอกสารปัจจุบัน</div>
                        <span class="badge bg-dark fs-6 mb-2">{{ $cutmeter->status_label }}</span>

                        @if($currentApproval && $permission['allowed'])
                            <div class="d-grid gap-2 mt-2">
                                <button type="button" class="btn btn-success btn-sm fw-bold mb-0" data-bs-toggle="modal" data-bs-target="#approveCutModal">
                                    ✅ อนุมัติขั้นที่ {{ $currentApproval->step_order }}
                                </button>
                                <button type="button" class="btn btn-danger btn-sm fw-bold mb-0" data-bs-toggle="modal" data-bs-target="#rejectCutModal">
                                    ❌ ตีกลับ / ไม่อนุมัติ
                                </button>
                            </div>
                        @elseif($currentApproval)
                            <div class="small text-warning fw-bold mt-1">
                                ⏳ {{ $permission['reason'] }}
                            </div>
                        @endif
                    </div>

                    <h6 class="fw-bold small text-primary mb-2">📋 ลำดับขั้นการอนุมัติ ({{ $cutmeter->workflow->name ?? 'ตัดตรงหน้างาน' }})</h6>
                    <div class="cut-wf-list">
                        <div class="cut-wf-item is-completed">
                            <div class="cut-wf-badge">✓</div>
                            <div class="cut-wf-body">
                                <div class="small fw-bold text-dark">ผู้ยื่นคำขอ</div>
                                <div class="text-xs text-muted">{{ $requesterName }} ({{ $cutmeter->created_at?->format('d/m/Y H:i') }})</div>
                            </div>
                        </div>

                        @forelse($phaseApprovals as $step)
                            @php
                                $st = $step->status === 'APPROVED' ? 'is-completed' : ($step->status === 'PENDING' ? 'is-active' : ($step->status === 'REJECTED' ? 'is-rejected' : ''));
                            @endphp
                            <div class="cut-wf-item {{ $st }}">
                                <div class="cut-wf-badge">
                                    {{ $step->status === 'APPROVED' ? '✓' : ($step->status === 'REJECTED' ? '✕' : $step->step_order) }}
                                </div>
                                <div class="cut-wf-body">
                                    <div class="small fw-bold text-dark">{{ $step->step_name ?? ('ขั้นที่ ' . $step->step_order) }}</div>
                                    <div class="text-xs text-muted">
                                        {{ trim((optional($step->approver)->firstname ?? '') . ' ' . (optional($step->approver)->lastname ?? '')) ?: 'รอผู้มีสิทธิ์' }}
                                    </div>
                                    @if($step->status === 'APPROVED')
                                        <div class="text-xs text-success fw-bold mt-1">✅ อนุมัติเมื่อ {{ $step->action_at?->format('d/m/Y H:i') }}</div>
                                    @elseif($step->status === 'REJECTED')
                                        <div class="text-xs text-danger fw-bold mt-1">❌ ตีกลับ: {{ $step->comment }}</div>
                                    @elseif($step->status === 'PENDING')
                                        <div class="text-xs text-warning fw-bold mt-1">⏳ รออนุมัติ</div>
                                    @else
                                        <div class="text-xs text-muted mt-1">{{ $step->status }}</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="small text-muted p-2 border rounded bg-light">องค์กรไม่ได้เปิดบังคับ Workflow — ดำเนินการตัด/ต่อหน้างานได้ทันที</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- คอลัมน์ขวา: แบบฟอร์มเอกสารกระดาษ A4 สำหรับพิมพ์เซ็นและเก็บเข้าแฟ้ม -->
        <div class="col-lg-8 cut-doc-col">
            <div id="print-area">
                <div class="a4-document">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold mb-1">
                            {{ $phase === 'reconnect' ? 'คำขออนุมัติต่อมิเตอร์น้ำประปากลับคืน' : 'คำสั่ง / ขออนุมัติตัดมิเตอร์น้ำประปา' }}
                        </h4>
                        <div class="fw-bold text-secondary">{{ $org->org_name ?? 'องค์กรปกครองส่วนท้องถิ่น' }}</div>
                        <div class="small text-muted">เลขที่เอกสาร: <strong>{{ $docNo }}</strong> | วันที่ออกเอกสาร: {{ now()->format('d/m/Y H:i') }}</div>
                    </div>

                    <div class="border rounded-3 p-3 bg-light mb-4">
                        <div class="row g-2 small">
                            <div class="col-md-6"><strong>ชื่อผู้ใช้น้ำ:</strong> {{ $ownerName }}</div>
                            <div class="col-md-6"><strong>รหัสมิเตอร์:</strong> {{ $meter?->meternumber ?? $cutmeter->meter_id_fk }}</div>
                            <div class="col-md-6"><strong>ที่อยู่:</strong> {{ $owner->address ?? ($meter?->meter_address ?? '-') }} ({{ $meter?->undertake_zone?->zone_name ?? '-' }})</div>
                            <div class="col-md-6"><strong>ประเภทคำขอ:</strong> {{ $cutmeter->request_type === 'immediate' ? 'สั่งตัดทันที (ไม่มีเงื่อนไข)' : ($cutmeter->request_type === 'reconnect' ? 'ขอต่อกลับคืน' : 'ค้างชำระเกินเกณฑ์') }}</div>
                            <div class="col-md-6"><strong>เลขมิเตอร์ล่าสุด:</strong> {{ number_format($cutmeter->cut_meter_reading ?? $meter?->last_meter_recording ?? 0, 2) }}</div>
                            <div class="col-md-6"><strong>ผู้ยื่นคำขอ:</strong> {{ $requesterName }}</div>
                            <div class="col-12"><strong>ทีมเจ้าหน้าที่ผู้รับผิดชอบตัดมิเตอร์:</strong> {{ !empty($cutTeamNames) ? implode(', ', $cutTeamNames) : '-' }}</div>
                            @if(!empty($reconnectTeamNames))
                                <div class="col-12"><strong>ทีมเจ้าหน้าที่ผู้ติดตั้งต่อกลับ:</strong> {{ implode(', ', $reconnectTeamNames) }}</div>
                            @endif
                            <div class="col-12"><strong>เหตุผล / หมายเหตุ:</strong> {{ $cutmeter->reason ?: ($cutmeter->comment ?: '-') }}</div>
                        </div>
                    </div>

                    <h6 class="fw-bold mb-2">รายละเอียดหนี้ค้างชำระประกอบการพิจารณา ({{ $unpaidInvoices->count() }} งวด)</h6>
                    <table class="table table-bordered table-sm small mb-4">
                        <thead class="table-light text-center">
                            <tr>
                                <th>#</th>
                                <th>รอบบิล</th>
                                <th>เลขที่ใบแจ้งหนี้</th>
                                <th>หน่วยใช้น้ำ</th>
                                <th>ยอดสุทธิ (บาท)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($unpaidInvoices as $idx => $inv)
                                <tr>
                                    <td class="text-center">{{ $idx + 1 }}</td>
                                    <td class="text-center">{{ $inv->invoice_period->inv_p_name ?? $inv->inv_period_id_fk }}</td>
                                    <td class="text-center">{{ $inv->inv_no ?: $inv->id }}</td>
                                    <td class="text-end">{{ number_format($inv->water_used ?? 0) }}</td>
                                    <td class="text-end fw-bold">{{ number_format($inv->totalpaid ?? 0, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">ไม่มียอดค้างชำระ (กรณีตัดทันทีตามคำร้อง / เหตุฉุกเฉิน)</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    <!-- ช่องลงนามตามสายการอนุมัติจริง + ช่างภาคสนาม (เว้นพื้นที่ว่างสำหรับเซ็นด้วยปากกาตอนสั่งพิมพ์) -->
                    <div class="row g-3 text-center mt-4 pt-3">
                        <div class="col-4">
                            <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                                <div class="fw-bold small">ผู้ยื่นคำขอ / เจ้าหน้าที่ประปา</div>
                                <div class="cut-sign-space">
                                    <div class="cut-sign-line"></div>
                                </div>
                                <div>
                                    <div class="small fw-bold">( {{ $requesterName }} )</div>
                                    <div class="text-muted no-print" style="font-size:11px;">วันที่ {{ $cutmeter->created_at?->format('d/m/Y') }}</div>
                                    <div class="text-muted print-only" style="font-size:11px;">วันที่ ......./......./.............</div>
                                </div>
                            </div>
                        </div>
                        @foreach($phaseApprovals as $step)
                            <div class="col-4">
                                <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                                    <div class="fw-bold small">{{ $step->step_name ?? ('ผู้อนุมัติขั้นที่ ' . $step->step_order) }}</div>
                                    <div class="cut-sign-space">
                                        @if($step->status === 'APPROVED')
                                            <span class="badge bg-success-subtle text-success border border-success no-print mb-1" style="font-size:10px;">
                                                ✓ อนุมัติออนไลน์แล้ว
                                            </span>
                                        @endif
                                        <div class="cut-sign-line"></div>
                                    </div>
                                    <div>
                                        <div class="small fw-bold">( {{ trim((optional($step->approver)->firstname ?? '') . ' ' . (optional($step->approver)->lastname ?? '')) ?: '........................................' }} )</div>
                                        <div class="text-muted no-print" style="font-size:11px;">
                                            {{ $step->action_at ? ('วันที่ ' . $step->action_at->format('d/m/Y H:i')) : 'วันที่ ....../....../......' }}
                                        </div>
                                        <div class="text-muted print-only" style="font-size:11px;">
                                            วันที่ ......./......./.............
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal อนุมัติ / ตีกลับ -->
@if($currentApproval && $permission['allowed'])
    <div class="modal fade no-print" id="approveCutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('cutmeter.approve_step', $cutmeter->id) }}" method="POST" class="w-100">
                @csrf
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-success text-white">
                        <h6 class="modal-title fw-bold mb-0">✅ ยืนยันอนุมัติขั้นที่ {{ $currentApproval->step_order }}</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label small fw-bold">ความเห็นเพิ่มเติม (ถ้ามี)</label>
                        <textarea name="comment" class="form-control" rows="3" placeholder="ระบุหมายเหตุ..."></textarea>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-sm btn-success mb-0">ยืนยันอนุมัติ</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade no-print" id="rejectCutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('cutmeter.reject_step', $cutmeter->id) }}" method="POST" class="w-100">
                @csrf
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header bg-danger text-white">
                        <h6 class="modal-title fw-bold mb-0">❌ ตีกลับ / ไม่อนุมัติคำขอ</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body p-4">
                        <label class="form-label small fw-bold text-danger">ระบุเหตุผล (จำเป็น)</label>
                        <textarea name="comment" class="form-control border-danger" rows="3" required placeholder="ระบุเหตุผลที่ตีกลับ..."></textarea>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-sm btn-outline-secondary mb-0" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-sm btn-danger mb-0">ยืนยันตีกลับ</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection
