@extends('layouts.welfare')

@section('style')
<style>
    body {
        font-family: 'Sarabun', sans-serif;
        background-color: #f4f6f9;
        color: #333;
    }

    .a4-document {
        width: 100%;
        max-width: 210mm;
        min-height: 297mm;
        margin: 0 auto;
        background: #ffffff;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08);
        border-radius: 8px;
        padding: 40px;
    }

    .timeline-steps {
        position: relative;
        padding-left: 10px;
        margin-top: 10px;
    }

    .timeline-steps::before {
        content: '';
        position: absolute;
        top: 15px;
        bottom: 25px;
        left: 24px;
        width: 2px;
        background: #dee2e6;
        z-index: 1;
    }

    .timeline-step {
        position: relative;
        display: flex;
        align-items: flex-start;
        margin-bottom: 24px;
        z-index: 2;
    }

    .timeline-step-icon {
        width: 30px;
        height: 30px;
        min-width: 30px;
        border-radius: 50%;
        background: #e9ecef;
        color: #6c757d;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: bold;
        margin-right: 15px;
        border: 2px solid #fff;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
        z-index: 3;
    }

    .timeline-step.completed .timeline-step-icon {
        background: #198754;
        color: #fff;
    }

    .timeline-step.active .timeline-step-icon {
        background: #ffc107;
        color: #000;
        box-shadow: 0 0 0 3px rgba(255, 193, 7, 0.3);
    }

    .timeline-step.rejected .timeline-step-icon {
        background: #dc3545;
        color: #fff;
    }

    .timeline-step-content {
        flex-grow: 1;
        padding-top: 2px;
    }

    .preview-scroll {
        max-height: 88vh;
        overflow-y: auto;
        padding: 10px;
    }

    @media print {
        .no-print {
            display: none !important;
        }
        body * {
            visibility: hidden;
        }
        #print-area, #print-area * {
            visibility: visible;
        }
        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .a4-document {
            box-shadow: none !important;
            padding: 15mm !important;
            border: none !important;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4 px-lg-5">
    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-3 no-print">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-3 no-print">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4 no-print">
            <div class="sticky-top" style="top: 20px;">
                <div class="card border-0 shadow-sm rounded-3 mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-print me-2 text-primary"></i>จัดการเอกสาร</h5>
                        <div class="d-grid gap-2">
                            <button onclick="window.print()" class="btn btn-primary py-2 fw-bold rounded-pill">
                                <i class="fas fa-print me-1"></i> พิมพ์ใบขออนุมัติจ่ายสวัสดิการ
                            </button>
                            @if($payout->status === 'paid')
                                <a href="{{ route('admin.welfare.payout.voucher', $payout->id) }}" target="_blank" class="btn btn-success py-2 fw-bold rounded-pill">
                                    <i class="fas fa-file-invoice-dollar me-1"></i> พิมพ์ใบสำคัญจ่าย ({{ $payout->voucher_no ?? '#' . $payout->id }})
                                </a>
                            @endif
                            <a href="{{ route('admin.welfare.dashboard') }}" class="btn btn-outline-secondary py-2 rounded-pill">
                                &larr; กลับหน้าหลักสวัสดิการ
                            </a>
                        </div>
                    </div>
                </div>

                <div class="preview-scroll">
                    <div class="card border-0 shadow-sm rounded-3 mb-3 border-start border-4 border-primary">
                        <div class="card-body">
                            <h6 class="fw-bold text-primary mb-3">📋 การพิจารณาอนุมัติคำร้อง</h6>

                            <div class="bg-light p-3 rounded-3 mb-4 text-center shadow-sm">
                                @if($payout->status === 'pending_approval')
                                    <div class="mb-2 small text-muted">
                                        ขั้นตอนปัจจุบัน: <strong class="text-primary">{{ $payout->currentStep->role_name ?? ($payout->currentStep->specificUser->firstname ?? 'รออนุมัติ') }}</strong>
                                    </div>
                                    @if($canApprove)
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#approveModal">
                                                ✅ อนุมัติขั้นตอนนี้
                                            </button>
                                            <button type="button" class="btn btn-warning fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#returnModal">
                                                ↩️ ตีกลับให้แก้ไข
                                            </button>
                                            <button type="button" class="btn btn-danger fw-bold" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                                ❌ ปฏิเสธคำร้อง
                                            </button>
                                        </div>
                                    @else
                                        <div class="alert alert-warning mb-0 py-2 small rounded-3">
                                            <i class="fas fa-lock me-1"></i> คุณไม่มีสิทธิ์อนุมัติในขั้นตอนนี้<br>
                                            (รอสิทธิ์: <strong>{{ $payout->currentStep->role_name ?? 'ผู้มีรายชื่อเฉพาะ' }}</strong>)
                                        </div>
                                    @endif
                                @elseif($payout->status === 'returned')
                                    <div class="text-warning fw-bold mb-2">
                                        <i class="fas fa-undo me-1"></i> คำร้องถูกตีกลับให้แก้ไข
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#resubmitModal">
                                        <i class="fas fa-paper-plane me-1"></i> แก้ไขและส่งอนุมัติใหม่
                                    </button>
                                @elseif($payout->status === 'paid')
                                    <div class="text-success fw-bold">
                                        <i class="fas fa-check-circle me-1"></i> อนุมัติและจ่ายเงินเรียบร้อยแล้ว
                                    </div>
                                    <div class="small text-muted mt-1">
                                        ช่องทาง: {{ $payout->payout_channel === 'bank_transfer' ? 'โอนเงินธนาคาร' : 'เงินสด' }} | {{ $payout->voucher_no }}
                                    </div>
                                @elseif($payout->status === 'rejected')
                                    <div class="text-danger fw-bold">
                                        <i class="fas fa-times-circle me-1"></i> คำร้องนี้ถูกปฏิเสธแล้ว
                                    </div>
                                @endif
                            </div>

                            <h6 class="fw-bold text-dark mb-3">ลำดับขั้นตอนการอนุมัติ</h6>
                            <div class="timeline-steps">
                                <div class="timeline-step completed">
                                    <div class="timeline-step-icon">✓</div>
                                    <div class="timeline-step-content">
                                        <div class="fw-bold text-dark small">ผู้ยื่นคำร้อง</div>
                                        <div class="text-muted text-xs mb-1">{{ trim(($payout->requester->firstname ?? '') . ' ' . ($payout->requester->lastname ?? '')) ?: '-' }}</div>
                                        <div class="text-success fw-bold text-xxs">
                                            ยื่นเมื่อ: {{ \Carbon\Carbon::parse($payout->created_at)->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                </div>

                                @foreach($workflowSteps as $wfStep)
                                    @php
                                        $stepLog = $payoutLogs->where('step_id', $wfStep->id)->sortByDesc('id')->first();
                                        $isCurrent = ($payout->status === 'pending_approval' && (int)$payout->current_step_id === (int)$wfStep->id);
                                        $stClass = '';
                                        $icon = $wfStep->step_order;
                                        if ($stepLog && $stepLog->status === 'approved') {
                                            $stClass = 'completed';
                                            $icon = '✓';
                                        } elseif ($stepLog && $stepLog->status === 'rejected') {
                                            $stClass = 'rejected';
                                            $icon = '✕';
                                        } elseif ($isCurrent) {
                                            $stClass = 'active';
                                            $icon = '⏱';
                                        }
                                    @endphp
                                    <div class="timeline-step {{ $stClass }}">
                                        <div class="timeline-step-icon">{{ $icon }}</div>
                                        <div class="timeline-step-content">
                                            <div class="fw-bold text-dark small">
                                                ขั้นที่ {{ $wfStep->step_order }}: {{ $wfStep->role_name ?: 'ผู้พิจารณาเฉพาะ' }}
                                                @if($wfStep->specificUser)
                                                    ({{ $wfStep->specificUser->firstname }} {{ $wfStep->specificUser->lastname }})
                                                @endif
                                            </div>
                                            @if($stepLog)
                                                <div class="text-muted text-xs mb-1">
                                                    โดย: {{ trim(($stepLog->actionBy->firstname ?? '') . ' ' . ($stepLog->actionBy->lastname ?? '')) ?: '-' }}
                                                </div>
                                                @if($stepLog->note)
                                                    <div class="text-secondary text-xxs fst-italic">"{{ $stepLog->note }}"</div>
                                                @endif
                                                <span class="badge {{ $stepLog->status === 'approved' ? 'bg-success' : ($stepLog->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }} text-xxs mt-1">
                                                    {{ $stepLog->status === 'approved' ? 'อนุมัติแล้ว' : ($stepLog->status === 'rejected' ? 'ปฏิเสธ' : 'ตีกลับ') }}
                                                </span>
                                            @elseif($isCurrent)
                                                <span class="badge bg-warning text-dark text-xxs">กำลังรอพิจารณา</span>
                                            @else
                                                <span class="text-muted text-xxs">รอดำเนินการ</span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div id="print-area">
                <div class="a4-document">
                    <div class="text-center my-4">
                        <h4 class="fw-bold text-dark mb-1">ใบขออนุมัติจ่ายเงินสวัสดิการฌาปนกิจ</h4>
                        <p class="text-muted small">องค์กร/เทศบาล: {{ $org->org_name ?? 'องค์กรปกครองส่วนท้องถิ่น' }}</p>
                    </div>

                    <div class="row mb-4 bg-light p-3 border rounded-3 g-2">
                        <div class="col-sm-7">
                            <p class="mb-1"><strong>สมาชิกเจ้าของสิทธิ์:</strong> {{ trim(($payout->user->firstname ?? '') . ' ' . ($payout->user->lastname ?? '')) ?: '-' }}</p>
                            <p class="mb-1"><strong>ชื่อผู้เสียชีวิต:</strong> <span class="text-danger fw-bold">{{ $payout->deceased_name }}</span></p>
                            <p class="mb-1"><strong>ชื่อทายาทผู้รับผลประโยชน์:</strong> {{ $payout->beneficiary_name }}</p>
                            @if($payout->beneficiary_bank_info)
                                <p class="mb-1 small"><strong>บัญชีรับโอนทายาท:</strong> {{ $payout->beneficiary_bank_info }}</p>
                            @endif
                            <p class="mb-0"><strong>วันที่ยื่นคำร้อง:</strong> {{ \Carbon\Carbon::parse($payout->created_at)->format('d/m/Y H:i') }}</p>
                        </div>
                        <div class="col-sm-5 text-sm-end d-flex flex-column justify-content-center align-items-sm-end">
                            <p class="mb-1 text-muted small">เลขที่คำร้อง: <strong class="text-dark">#PAY-{{ str_pad($payout->id, 5, '0', STR_PAD_LEFT) }}</strong></p>
                            @if($payout->voucher_no)
                                <p class="mb-1 text-muted small">ใบสำคัญจ่าย: <strong class="text-success">{{ $payout->voucher_no }}</strong></p>
                            @endif
                            <div>
                                @if($payout->status === 'paid')
                                    <span class="badge bg-success px-3 py-2">APPROVED / จ่ายเงินแล้ว</span>
                                @elseif($payout->status === 'rejected')
                                    <span class="badge bg-danger px-3 py-2">REJECTED / ไม่อนุมัติ</span>
                                @elseif($payout->status === 'returned')
                                    <span class="badge bg-warning text-dark px-3 py-2">RETURNED / ตีกลับแก้ไข</span>
                                @else
                                    <span class="badge bg-warning text-dark px-3 py-2">PENDING / รอการอนุมัติ</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th width="10%">ลำดับ</th>
                                    <th>รายการเงินช่วยเหลือสวัสดิการ</th>
                                    <th width="25%">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td class="text-start">
                                        <div class="fw-bold">เงินสงเคราะห์ฌาปนกิจศพประจำเคส</div>
                                        <small class="text-muted">แหล่งเงิน: กองทุนกลาง ฿{{ number_format($payout->fund_subsidy_amount, 2) }} | เป้าหมายสมทบสมาชิก ฿{{ number_format($payout->member_collected_target, 2) }}</small>
                                    </td>
                                    <td class="fw-bold text-success fs-5">
                                        ฿ {{ number_format($payout->amount, 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2" class="text-end fw-bold">รวมจำนวนเงินทั้งสิ้น</td>
                                    <td class="fw-bold text-primary fs-5">฿ {{ number_format($payout->amount, 2) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if($payout->note)
                        <div class="mb-4 p-3 bg-light rounded-3 border">
                            <small class="fw-bold text-muted d-block">หมายเหตุ/รายละเอียดคำร้อง:</small>
                            <span class="text-dark small">{{ $payout->note }}</span>
                        </div>
                    @endif

                    @if($payout->death_certificate_img || $payout->transfer_slip_img)
                        <div class="mb-4 row g-3 no-print">
                            @if($payout->death_certificate_img)
                                <div class="col-md-6">
                                    <div class="small fw-bold text-muted mb-1">หลักฐานใบมรณบัตร:</div>
                                    <a href="{{ asset('storage/' . $payout->death_certificate_img) }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill">
                                        <i class="fas fa-image me-1"></i> เปิดดูใบมรณบัตร
                                    </a>
                                </div>
                            @endif
                            @if($payout->transfer_slip_img)
                                <div class="col-md-6">
                                    <div class="small fw-bold text-muted mb-1">สลิปโอนเงินจ่ายทายาท:</div>
                                    <a href="{{ asset('storage/' . $payout->transfer_slip_img) }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill">
                                        <i class="fas fa-receipt me-1"></i> เปิดดูสลิปโอนเงิน
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endif

                    <div class="row mt-5 pt-4 text-center g-4">
                        <div class="col-4">
                            <div class="p-3 border rounded-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="fw-bold text-secondary d-block mb-1">ผู้ยื่นคำร้อง</span>
                                    <div class="my-3 text-muted">.......................................</div>
                                </div>
                                <div>
                                    <span class="small d-block text-dark fw-bold">( {{ trim(($payout->requester->firstname ?? '') . ' ' . ($payout->requester->lastname ?? '')) ?: '-' }} )</span>
                                    <small class="text-muted" style="font-size: 11px;">วันที่: {{ \Carbon\Carbon::parse($payout->created_at)->format('d/m/Y') }}</small>
                                </div>
                            </div>
                        </div>

                        @foreach($workflowSteps as $step)
                            @php
                                $stepLog = $payoutLogs->where('step_id', $step->id)->where('status', 'approved')->sortByDesc('id')->first();
                            @endphp
                            <div class="col-4">
                                <div class="p-3 border rounded-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <span class="fw-bold text-secondary d-block mb-1">{{ $step->role_name ?: 'ผู้อนุมัติ' }}</span>
                                        <div class="my-3 text-muted">.......................................</div>
                                    </div>
                                    <div>
                                        <span class="small d-block text-dark fw-bold">
                                            ( {{ $stepLog && $stepLog->actionBy ? trim($stepLog->actionBy->firstname . ' ' . $stepLog->actionBy->lastname) : 'รอการอนุมัติ' }} )
                                        </span>
                                        <small class="text-muted" style="font-size: 11px;">
                                            @if($stepLog)
                                                อนุมัติเมื่อ: {{ \Carbon\Carbon::parse($stepLog->created_at)->format('d/m/Y') }}
                                            @else
                                                วันที่ ....../....../......
                                            @endif
                                        </small>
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

<!-- Modal อนุมัติ -->
<div class="modal fade no-print" id="approveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.welfare.payout.approve', $payout->id) }}" method="POST" enctype="multipart/form-data" class="w-100">
            @csrf
            <input type="hidden" name="action" value="approve">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-success text-white border-0">
                    <h5 class="modal-title fw-bold">✅ ยืนยันการอนุมัติเบิกจ่ายสวัสดิการ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start p-4">
                    <p class="mb-2">คุณกำลังจะอนุมัติคำร้องของ: <strong class="text-success">{{ $payout->deceased_name }}</strong></p>
                    <p class="mb-3 text-muted small">ยอดเงินช่วยเหลือ: ฿ {{ number_format($payout->amount, 2) }}</p>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">ช่องทางจ่ายเงิน (ใช้เมื่ออนุมัติขั้นสุดท้าย):</label>
                        <select name="payout_channel" class="form-select border-0 bg-light rounded-3">
                            <option value="cash" {{ ($payout->payout_channel ?? 'cash') === 'cash' ? 'selected' : '' }}>เงินสด / เช็ค</option>
                            <option value="bank_transfer" {{ ($payout->payout_channel ?? '') === 'bank_transfer' ? 'selected' : '' }}>โอนเข้าบัญชีธนาคารทายาท</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">เลขบัญชีทายาท / ชื่อธนาคาร (ถ้าโอน):</label>
                        <input type="text" name="beneficiary_bank_info" class="form-control border-0 bg-light rounded-3" value="{{ $payout->beneficiary_bank_info }}" placeholder="เช่น ธ.ก.ส. 012-3-45678-9">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">แนบสลิปการโอนเงิน (ถ้าจ่ายทันที):</label>
                        <input type="file" name="transfer_slip_img" class="form-control border-0 bg-light rounded-3" accept="image/*">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary">แนบเอกสารเซ็นอนุมัติ / คำสั่ง (ถ้ามี):</label>
                        <input type="file" name="signed_doc" class="form-control border-0 bg-light rounded-3" accept=".pdf,image/*">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-secondary">ความเห็นเพิ่มเติม / หมายเหตุ:</label>
                        <textarea class="form-control border-0 bg-light rounded-3" name="note" rows="2" placeholder="ระบุความเห็นการอนุมัติ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4 shadow-sm">ยืนยันอนุมัติ</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal ตีกลับ -->
<div class="modal fade no-print" id="returnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.welfare.payout.approve', $payout->id) }}" method="POST" class="w-100">
            @csrf
            <input type="hidden" name="action" value="return">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-warning border-0">
                    <h5 class="modal-title fw-bold text-dark">↩️ ตีกลับคำร้องให้แก้ไข</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start p-4">
                    <div class="mb-0">
                        <label class="form-label small fw-bold text-dark">ระบุจุดที่ต้องแก้ไข (จำเป็น):</label>
                        <textarea class="form-control border-warning rounded-3" name="note" rows="3" required placeholder="เช่น แนบใบมรณบัตรไม่ชัดเจน..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 shadow-sm fw-bold">ยืนยันตีกลับแก้ไข</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal ส่งคำร้องใหม่หลังถูกตีกลับ -->
<div class="modal fade no-print" id="resubmitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.welfare.payout.resubmit', $payout->id) }}" method="POST" class="w-100">
            @csrf
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-primary text-white border-0">
                    <h5 class="modal-title fw-bold">📤 แก้ไขและยื่นขออนุมัติใหม่</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-start p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">ชื่อผู้เสียชีวิต</label>
                        <input type="text" name="deceased_name" class="form-control bg-light border-0" value="{{ $payout->deceased_name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">ชื่อทายาทผู้รับเงิน</label>
                        <input type="text" name="beneficiary_name" class="form-control bg-light border-0" value="{{ $payout->beneficiary_name }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">จำนวนเงิน (บาท)</label>
                        <input type="number" name="amount" class="form-control bg-light border-0" value="{{ $payout->amount }}" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-bold">หมายเหตุการแก้ไข</label>
                        <textarea name="resubmit_note" class="form-control bg-light border-0" rows="2">แก้ไขข้อมูลครบถ้วนแล้วยื่นใหม่</textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">ยื่นเข้าสายอนุมัติใหม่</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal ปฏิเสธ -->
<div class="modal fade no-print" id="rejectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('admin.welfare.payout.approve', $payout->id) }}" method="POST" class="w-100">
            @csrf
            <input type="hidden" name="action" value="reject">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header bg-danger text-white border-0">
                    <h5 class="modal-title fw-bold">❌ ยืนยันการปฏิเสธคำร้อง</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-start p-4">
                    <p class="text-danger small fw-bold mb-2">⚠️ คำเตือน: การปฏิเสธจะยุติคำร้องนี้ทันที</p>
                    <div class="mb-3 mt-3">
                        <label class="form-label small fw-bold text-danger">ระบุเหตุผลที่ไม่อนุมัติ (จำเป็น):</label>
                        <textarea class="form-control border-danger rounded-3" name="note" rows="3" required placeholder="โปรดระบุเหตุผล..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 shadow-sm">ยืนยันปฏิเสธคำร้อง</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
