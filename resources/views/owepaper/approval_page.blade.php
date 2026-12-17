@extends('layouts.admin1')

@section('owepaper', 'active')
@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main')<a href="{{ route('admin.owepaper.index') }}">พิมพ์ใบแจ้งหนี้ / แจ้งเตือนค้างชำระ</a>@endsection
@section('nav-topic', 'เอกสาร & ติดตามสถานะอนุมัติ (' . $batch->batch_no . ')')

@section('style')
<style>
    .owe-wf-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
        margin-top: 8px;
    }
    .owe-wf-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    .owe-wf-item.is-completed { background: #f0fdf4; border-color: #bbf7d0; }
    .owe-wf-item.is-active { background: #fffbeb; border-color: #fde68a; }
    .owe-wf-item.is-rejected { background: #fef2f2; border-color: #fecaca; }
    .owe-wf-badge {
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
    .owe-wf-item.is-completed .owe-wf-badge { background: #16a34a; color: #fff; }
    .owe-wf-item.is-active .owe-wf-badge { background: #f59e0b; color: #fff; }
    .owe-wf-item.is-rejected .owe-wf-badge { background: #dc2626; color: #fff; }
    .owe-wf-body { flex: 1; min-width: 0; line-height: 1.4; }

    @page {
        size: A4 portrait;
        margin: 8mm;
    }
    @media print {
        html, body, .main-content, .ps, .container-fluid, .owe-approval-row, .owe-doc-col, #print-area {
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
    }
</style>
<style>
    @include('owepaper._notice_prapa_styles')
</style>
@endsection

@section('content')
@php
    $fnc = new \App\Http\Controllers\Api\FunctionsController();
    $noticeTs = $batch->notice_date ? strtotime((string) $batch->notice_date) : time();
    $noticeDateThai = date('j', $noticeTs) . ' ' . $fnc->fullThaiMonth(date('m', $noticeTs)) . ' ' . ((int) date('Y', $noticeTs) + 543);
    $isApproved = in_array($batch->status, ['approved', 'printed'], true);
    $requesterName = trim(($batch->requester->prefix ?? '') . ($batch->requester->firstname ?? '') . ' ' . ($batch->requester->lastname ?? '')) ?: ($batch->requester->username ?? '-');
@endphp

<div class="container-fluid py-3">
    @if(session('success'))
        <div class="alert alert-success text-white no-print">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white no-print">{{ session('error') }}</div>
    @endif

    <div class="row g-4 owe-approval-row">
        {{-- คอลัมน์ซ้าย: ติดตามสถานะ Workflow & อนุมัติออนไลน์ --}}
        <div class="col-lg-4 no-print">
            <div class="card border-0 shadow-sm rounded-4 mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-2">📄 ชุดหนังสือแจ้งเตือนชำระหนี้</h6>
                    <div class="small text-muted mb-3">
                        เลขที่ชุด: <strong>{{ $batch->batch_no }}</strong> | จำนวน <strong>{{ number_format($batch->total_meters) }}</strong> ราย | รวม <strong>{{ number_format($batch->total_amount, 2) }}</strong> บาท
                    </div>

                    <div class="d-grid gap-2 mb-3">
                        @if($isApproved)
                            <button type="button" id="btnPrintNotices" class="btn btn-primary btn-sm fw-bold mb-0">
                                🖨️ พิมพ์หนังสือแจ้งเตือน (A4 - {{ count($oweArray) }} ฉบับ)
                            </button>
                        @else
                            <button type="button" id="btnPrintDraftNotices" class="btn btn-outline-secondary btn-sm fw-bold mb-0">
                                🖨️ พิมพ์ฉบับร่าง (รออนุมัติ)
                            </button>
                        @endif
                        <a href="{{ route('admin.owepaper.index') }}" class="btn btn-outline-secondary btn-sm mb-0">
                            ← กลับหน้าพิมพ์ใบแจ้งเตือน
                        </a>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mb-3 text-center">
                        <div class="small text-muted mb-1">สถานะชุดเอกสารปัจจุบัน</div>
                        <span class="badge {{ $isApproved ? 'bg-success' : ($batch->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }} fs-6 mb-2">
                            {{ $batch->status_label }}
                        </span>

                        @if($currentApproval && $permission['allowed'])
                            <div class="d-grid gap-2 mt-2">
                                <button type="button" class="btn btn-success btn-sm fw-bold mb-0" data-bs-toggle="modal" data-bs-target="#approveOweModal">
                                    ✅ อนุมัติขั้นที่ {{ $currentApproval->step_order }}
                                </button>
                                <button type="button" class="btn btn-danger btn-sm fw-bold mb-0" data-bs-toggle="modal" data-bs-target="#rejectOweModal">
                                    ❌ ตีกลับ / ไม่อนุมัติ
                                </button>
                            </div>
                        @elseif($currentApproval)
                            <div class="small text-warning fw-bold mt-1">⏳ {{ $permission['reason'] }}</div>
                        @endif
                    </div>

                    <h6 class="fw-bold small text-primary mb-2">📋 สายการอนุมัติ ({{ $batch->workflow->name ?? 'อนุมัติทันที' }})</h6>
                    <div class="owe-wf-list">
                        <div class="owe-wf-item is-completed">
                            <div class="owe-wf-badge">✓</div>
                            <div class="owe-wf-body">
                                <div class="small fw-bold text-dark">ผู้จัดทำคำขอ</div>
                                <div class="text-xs text-muted">{{ $requesterName }} ({{ $batch->created_at?->format('d/m/Y H:i') }})</div>
                            </div>
                        </div>

                        @forelse($batch->approvals as $step)
                            @php
                                $st = $step->status === 'APPROVED' ? 'is-completed' : ($step->status === 'PENDING' ? 'is-active' : ($step->status === 'REJECTED' ? 'is-rejected' : ''));
                            @endphp
                            <div class="owe-wf-item {{ $st }}">
                                <div class="owe-wf-badge">
                                    {{ $step->status === 'APPROVED' ? '✓' : ($step->status === 'REJECTED' ? '✕' : $step->step_order) }}
                                </div>
                                <div class="owe-wf-body">
                                    <div class="small fw-bold text-dark">{{ $step->step_name ?? ('ขั้นที่ ' . $step->step_order) }}</div>
                                    <div class="text-xs text-muted">
                                        {{ trim((optional($step->approver)->prefix ?? '') . (optional($step->approver)->firstname ?? '') . ' ' . (optional($step->approver)->lastname ?? '')) ?: 'รอผู้มีสิทธิ์' }}
                                    </div>
                                    @if($step->status === 'APPROVED')
                                        <div class="text-xs text-success fw-bold mt-1">✅ อนุมัติเมื่อ {{ $step->action_at?->format('d/m/Y H:i') }}</div>
                                    @elseif($step->status === 'REJECTED')
                                        <div class="text-xs text-danger fw-bold mt-1">❌ ตีกลับ: {{ $step->comment }}</div>
                                    @elseif($step->status === 'PENDING')
                                        <div class="text-xs text-warning fw-bold mt-1">⏳ รออนุมัติ</div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="small text-muted p-2 border rounded bg-light">องค์กรไม่ได้เปิดบังคับ Workflow — สามารถพิมพ์เอกสารได้ทันที</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- คอลัมน์ขวา: พรีวิว & สั่งพิมพ์หนังสือแจ้งเตือนแบบ ประปา.pdf --}}
        <div class="col-lg-8 owe-doc-col">
            <div id="print-area">
                @foreach($oweArray as $idx => $item)
                    @php
                        $meter = $item['meter'];
                    @endphp
                    @include('owepaper._notice_prapa_sheet', [
                        'item' => $item,
                        'org' => $org,
                        'docPrefix' => $batch->doc_prefix ?: 'ที่ ',
                        'noticeDateThai' => $noticeDateThai,
                        'dueDateDisplay' => $batch->due_date_text ?? '',
                        'signerName' => $batch->signer_name,
                        'signerPosition' => $batch->signer_position,
                        'signerSignatureImg' => $batch->signer_signature_img,
                        'documentSignatories' => $documentSignatories ?? null,
                        'isApproved' => $isApproved,
                        'showDraftWatermark' => !$isApproved,
                        'qrSuffix' => ($meter->meter_id ?? $idx) . '_' . $idx,
                    ])
                @endforeach
            </div>
        </div>
    </div>
</div>

@if($currentApproval && $permission['allowed'])
    <div class="modal fade no-print" id="approveOweModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.owepaper.approve', $batch->id) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-success">✅ ยืนยันอนุมัติชุดหนังสือแจ้งเตือน ({{ $batch->batch_no }})</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-bold">ความเห็นเพิ่มเติม (ถ้ามี)</label>
                    <textarea name="comment" class="form-control" rows="3" placeholder="อนุมัติให้ออกหนังสือแจ้งเตือนชำระหนี้..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success btn-sm fw-bold">ยืนยันอนุมัติ</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade no-print" id="rejectOweModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('admin.owepaper.reject', $batch->id) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger">❌ ตีกลับ / ไม่อนุมัติ ({{ $batch->batch_no }})</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label small fw-bold">เหตุผลที่ตีกลับ <span class="text-danger">*</span></label>
                    <textarea name="comment" class="form-control" rows="3" required placeholder="ระบุสาเหตุที่ไม่อนุมัติ / ขอแก้ไข..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-danger btn-sm fw-bold">ยืนยันตีกลับ</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.qrcode_text').forEach(function (el) {
                const targetId = el.dataset.target;
                const box = document.getElementById(targetId);
                if (!box || typeof QRCode === 'undefined') return;
                box.innerHTML = '';
                try {
                    new QRCode(box, {
                        text: el.value || '',
                        width: 112,
                        height: 112,
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } catch (_) {}
            });

            const markPrintedUrl = "{{ route('admin.owepaper.mark_printed', $batch->id) }}";
            document.getElementById('btnPrintNotices')?.addEventListener('click', function () {
                fetch(markPrintedUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': "{{ csrf_token() }}",
                        'Accept': 'application/json'
                    }
                }).catch(() => {});
                window.print();
            });

            document.getElementById('btnPrintDraftNotices')?.addEventListener('click', function () {
                window.print();
            });
        });
    </script>
@endsection
