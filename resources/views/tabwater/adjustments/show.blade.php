@extends('layouts.admin1')

@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main', 'พิจารณาคำขอแก้ไข: ' . $adj->request_no)
@section('nav-topic')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="font-weight-bolder mb-0 text-dark">
                <i class="fas fa-file-contract text-primary me-2"></i> คำขอปรับปรุง {{ $adj->request_no }}
            </h5>
            <p class="text-xs text-muted mb-0">
                ผู้ใช้น้ำ: <b>{{ trim(($adj->meter->user->firstname ?? '') . ' ' . ($adj->meter->user->lastname ?? '')) ?: '-' }}</b>
                | รหัสมิเตอร์: <b>{{ $adj->meter->meternumber ?? ('#' . $adj->meter_id_fk) }}</b>
                | สายงาน: <b>{{ $adj->workflow->name ?? '-' }}</b>
            </p>
        </div>
        <div class="d-flex gap-2 no-print">
            <button type="button" onclick="window.print()" class="btn btn-sm btn-dark mb-0">
                <i class="fas fa-print me-1"></i> พิมพ์เอกสาร
            </button>
            <a href="{{ route('usermeter_infos.edit_invoices', $adj->meter_id_fk) }}" class="btn btn-sm btn-outline-primary mb-0">ดูบิลของผู้ใช้น้ำนี้</a>
            <a href="{{ route('tabwater.adjustments.index') }}" class="btn btn-sm btn-outline-secondary mb-0">⬅️ กลับศูนย์อนุมัติ</a>
        </div>
    </div>
@endsection

@section('content')
@php
    $beforeInv = $adj->before_snapshot['target_invoice'] ?? [];
    $beforeAcc = $adj->before_snapshot['acc_transaction'] ?? null;
    $after = $adj->after_snapshot ?? [];
@endphp
<div class="container-fluid py-2">
    @if(session('success'))
        <div class="alert alert-success text-white text-sm font-weight-bold">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger text-white text-sm font-weight-bold">{{ session('error') }}</div>
    @endif

    <div class="row g-3">
        <!-- Left: Before vs After & Evidence -->
        <div class="col-lg-7">
            <div class="card shadow-xs border mb-3">
                <div class="card-header pb-2 border-bottom d-flex justify-content-between align-items-center">
                    <h6 class="font-weight-bold mb-0">1. เปรียบเทียบข้อมูลก่อนแก้ – หลังแก้</h6>
                    <span class="badge {{ $adj->status === 'approved' ? 'bg-success' : ($adj->status === 'rejected' ? 'bg-danger' : 'bg-warning text-dark') }}">
                        {{ strtoupper($adj->status) }}
                    </span>
                </div>
                <div class="card-body">
                    <div class="mb-2 text-xs">
                        <b>รูปแบบการปรับปรุง:</b> <span class="badge bg-info text-white">{{ $adj->modeLabel() }}</span>
                        @if($beforeAcc)
                            <span class="badge bg-dark ms-1">ใบเสร็จเดิม Trans #{{ $beforeAcc['id'] }} ({{ number_format($beforeAcc['totalpaidsum'], 2) }} บ.)</span>
                        @endif
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-bordered text-xs mb-3">
                            <thead class="table-light">
                                <tr>
                                    <th>รายการ</th>
                                    <th class="text-end">ค่าเดิม (Before)</th>
                                    <th class="text-end">ค่าใหม่ (After)</th>
                                    <th class="text-end">ผลต่าง</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>เลขก่อนจด (`lastmeter`)</td>
                                    <td class="text-end">{{ number_format($beforeInv['lastmeter'] ?? 0) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($after['new_lastmeter'] ?? 0) }}</td>
                                    <td class="text-end">{{ ($after['new_lastmeter'] ?? 0) - ($beforeInv['lastmeter'] ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <td>เลขหลังจด (`currentmeter`)</td>
                                    <td class="text-end">{{ number_format($beforeInv['currentmeter'] ?? 0) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($after['new_currentmeter'] ?? 0) }}</td>
                                    <td class="text-end">{{ ($after['new_currentmeter'] ?? 0) - ($beforeInv['currentmeter'] ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <td>หน่วยน้ำที่ใช้ (ลบ.ม.)</td>
                                    <td class="text-end">{{ number_format($beforeInv['water_used'] ?? 0) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format($after['new_water_used'] ?? 0) }}</td>
                                    <td class="text-end fw-bold">{{ ($after['diff_units'] ?? 0) >= 0 ? '+' : '' }}{{ number_format($after['diff_units'] ?? 0) }}</td>
                                </tr>
                                <tr>
                                    <td>ยอดรวมสุทธิ (บาท)</td>
                                    <td class="text-end">{{ number_format((float) ($beforeInv['totalpaid'] ?? 0), 2) }}</td>
                                    <td class="text-end fw-bold text-primary">{{ number_format((float) ($after['new_totalpaid'] ?? 0), 2) }}</td>
                                    <td class="text-end fw-bold {{ ($after['diff_amount'] ?? 0) < 0 ? 'text-success' : 'text-danger' }}">
                                        {{ ($after['diff_amount'] ?? 0) >= 0 ? '+' : '' }}{{ number_format((float) ($after['diff_amount'] ?? 0), 2) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="bg-light rounded p-2 text-xs mb-2">
                        <b>เหตุผลที่ยื่นขอแก้ไข:</b> {{ $adj->reason }}<br>
                        <span class="text-muted">ผู้ยื่น: {{ trim(($adj->requester->firstname ?? '') . ' ' . ($adj->requester->lastname ?? '')) ?: '-' }} • {{ $adj->created_at?->format('d/m/Y H:i:s') }}</span>
                    </div>

                    @if($adj->evidence_photo)
                        <div class="mt-2">
                            <div class="text-xs fw-bold mb-1">📷 รูปถ่ายหลักฐานหน้าปัดมิเตอร์:</div>
                            <a href="{{ asset($adj->evidence_photo) }}" target="_blank">
                                <img src="{{ asset($adj->evidence_photo) }}" alt="Evidence Photo" class="img-fluid rounded border" style="max-height: 280px;">
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right: Dynamic Approval Timeline & Action -->
        <div class="col-lg-5">
            <div class="card shadow-xs border mb-3">
                <div class="card-header pb-2 border-bottom">
                    <h6 class="font-weight-bold mb-0">2. ลำดับขั้นสายงานอนุมัติ</h6>
                </div>
                <div class="card-body">
                    <ul class="list-group list-group-flush text-xs mb-3">
                        @foreach($adj->approvalSteps as $stepRow)
                            @php
                                $wfDef = $adj->workflow?->steps?->firstWhere('step_order', $stepRow->step_order);
                            @endphp
                            <li class="list-group-item px-0 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold">ขั้นที่ {{ $stepRow->step_order }}:</span>
                                        <span class="text-dark">
                                            {{ $wfDef?->role_name ? "Role: {$wfDef->role_name}" : '' }}
                                            @if($wfDef?->specificUser)
                                                ({{ $wfDef->specificUser->firstname }} {{ $wfDef->specificUser->lastname }})
                                            @endif
                                        </span>
                                    </div>
                                    @if($stepRow->status === 'APPROVED')
                                        <span class="badge bg-success">✅ อนุมัติแล้ว</span>
                                    @elseif($stepRow->status === 'REJECTED')
                                        <span class="badge bg-danger">❌ ไม่อนุมัติ</span>
                                    @else
                                        <span class="badge {{ (int) $adj->current_step_order === (int) $stepRow->step_order ? 'bg-warning text-dark' : 'bg-light text-dark border' }}">
                                            {{ (int) $adj->current_step_order === (int) $stepRow->step_order ? '⏳ รอขั้นนี้' : 'รอลำดับ' }}
                                        </span>
                                    @endif
                                </div>
                                @if($stepRow->status !== 'PENDING')
                                    <div class="text-xxs text-muted mt-1">
                                        โดย: {{ trim(($stepRow->approver->firstname ?? '') . ' ' . ($stepRow->approver->lastname ?? '')) ?: ('User #' . $stepRow->approver_id) }}
                                        • {{ $stepRow->action_at }}
                                        @if($stepRow->comment)
                                            <div class="text-dark">ความเห็น: {{ $stepRow->comment }}</div>
                                        @endif
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if(in_array($adj->status, ['pending', 'in_review'], true))
                        @if($permission['allowed'])
                            <form action="{{ route('tabwater.adjustments.approve_step', $adj->id) }}" method="POST" class="border rounded p-3 bg-light">
                                @csrf
                                <label class="form-label fw-bold text-xs">ความเห็นผู้อนุมัติ (บังคับระบุหากไม่อนุมัติ):</label>
                                <textarea name="comment" rows="2" class="form-control mb-2" placeholder="ความเห็นประกอบการอนุมัติ / เหตุผลที่ตีกลับ"></textarea>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="decision" value="approved" class="btn btn-sm btn-success flex-fill mb-0" onclick="return confirm('ยืนยันอนุมัติขั้นตอนนี้?')">
                                        ✅ อนุมัติขั้นตอนนี้
                                    </button>
                                    <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-danger flex-fill mb-0" onclick="return confirm('ยืนยันไม่อนุมัติ/ตีกลับคำขอนี้?')">
                                        ❌ ตีกลับ/ไม่อนุมัติ
                                    </button>
                                </div>
                            </form>
                        @else
                            <div class="alert alert-secondary text-xs mb-2">
                                <i class="fas fa-lock me-1"></i> {{ $permission['reason'] }}
                            </div>
                        @endif

                        @if((int) $adj->requested_by === (int) auth()->id() || auth()->user()->hasRole('Super Admin'))
                            <form action="{{ route('tabwater.adjustments.cancel', $adj->id) }}" method="POST" class="mt-2">
                                @csrf
                                <button type="submit" class="btn btn-xs btn-outline-danger w-100 mb-0" onclick="return confirm('ยืนยันยกเลิกคำขอนี้?')">
                                    ยกเลิกคำขอของตนเอง
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Audit Log for this Request -->
            <div class="card shadow-xs border no-print">
                <div class="card-header pb-2 border-bottom">
                    <h6 class="font-weight-bold mb-0"><i class="fas fa-shield-alt text-success me-1"></i> Audit Trail ของคำขอนี้</h6>
                </div>
                <div class="card-body p-2">
                    @foreach($adj->auditLogs as $log)
                        <div class="border-bottom py-1 text-xs">
                            <span class="badge bg-dark">{{ $log->action }}</span>
                            <b>{{ trim(($log->actor->firstname ?? '') . ' ' . ($log->actor->lastname ?? '')) ?: ('#' . $log->actor_id) }}</b>
                            <span class="text-muted">({{ $log->created_at?->format('d/m H:i') }})</span>
                            @if($log->remark)
                                <div class="text-muted">{{ $log->remark }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    @if(!empty($documentSignatories['slots']))
        <div class="card shadow-xs border mt-3">
            <div class="card-body">
                @include('components.document_signatories', ['signatoryData' => $documentSignatories, 'boxed' => true])
            </div>
        </div>
    @endif
</div>
@endsection
