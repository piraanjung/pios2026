@extends('layouts.admin1')

@section('nav-header', 'จัดการใบแจ้งหนี้')
@section('nav-main', 'ขอแก้ไขมิเตอร์ / ปรับปรุงใบแจ้งหนี้')
@section('nav-topic')
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h5 class="font-weight-bolder mb-0 text-dark">
                <i class="fas fa-tools text-primary me-2"></i> ขอแก้ไขเลขมิเตอร์และปรับปรุงใบแจ้งหนี้
            </h5>
            <p class="text-xs text-muted mb-0">
                ผู้ใช้น้ำ: <b>{{ trim(($usermeter_infos->user->firstname ?? '') . ' ' . ($usermeter_infos->user->lastname ?? '')) ?: '-' }}</b>
                | รหัสมิเตอร์: <b>{{ $usermeter_infos->meternumber }}</b>
                | เลขจดล่าสุดในทะเบียน: <b class="text-primary">{{ number_format((int) $usermeter_infos->last_meter_recording) }}</b>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tabwater.adjustments.index') }}" class="btn btn-sm btn-outline-primary mb-0">
                <i class="fas fa-tasks me-1"></i> ศูนย์อนุมัติคำขอแก้ไข
            </a>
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
    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger text-white text-sm">
            <ul class="mb-0">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Workflow Configuration Status Banner -->
    <div class="card shadow-xs border mb-3">
        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            @if($activeWorkflow)
                <div class="text-xs">
                    <span class="badge bg-success me-1">สายงานอนุมัติพร้อมใช้งาน</span>
                    <b>{{ $activeWorkflow->name }}:</b>
                    @foreach($activeWorkflow->steps as $st)
                        <span class="badge bg-light text-dark border ms-1">
                            ขั้น {{ $st->step_order }}:
                            {{ $st->role_name ?: '' }}
                            @if($st->specificUser)
                                ({{ $st->specificUser->firstname }} {{ $st->specificUser->lastname }})
                            @endif
                        </span>
                    @endforeach
                </div>
            @else
                <div class="text-xs text-danger fw-bold">
                    ⚠️ องค์กรยังไม่ได้ตั้งค่า "สายงานอนุมัติ" จึงยังไม่สามารถส่งคำขอแก้ไขได้
                </div>
            @endif

            @hasanyrole('Admin|Super Admin')
                <a href="{{ route('admin.workflows.index') }}" class="btn btn-xs btn-outline-dark mb-0">
                    <i class="fas fa-sitemap me-1"></i> ตั้งค่าสายงานอนุมัติขององค์กร
                </a>
            @endhasanyrole
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="card shadow-xs border mb-4">
        <div class="card-header pb-2 border-bottom">
            <h6 class="font-weight-bold mb-0">รายการใบแจ้งหนี้ (เรียงตามรอบบิล)</h6>
            <p class="text-xs text-muted mb-0">การแก้ไขทุกครั้งจะต้องยื่นคำขอผ่านสายงานอนุมัติ และบันทึกหลักฐานลง Audit Log ถาวร (ไม่แก้ตัวเลขเงินในใบเสร็จเก่าโดยพลการ)</p>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-items-center mb-0 text-xs">
                    <thead class="bg-gray-100 text-dark font-weight-bold">
                        <tr>
                            <th class="ps-3">รอบบิล</th>
                            <th class="text-end">ก่อนจด</th>
                            <th class="text-end">หลังจด</th>
                            <th class="text-end">ใช้น้ำ (หน่วย)</th>
                            <th class="text-end">ค่าน้ำ (บาท)</th>
                            <th class="text-end">รักษามิเตอร์</th>
                            <th class="text-end">VAT</th>
                            <th class="text-end">ยอดค้าง/เครดิตยกมา</th>
                            <th class="text-end">รวมสุทธิ</th>
                            <th class="text-center">สถานะ / ใบเสร็จ</th>
                            <th class="text-end pe-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($usermeter_infos->invoice as $inv)
                            @php
                                $openAdj = $adjustmentRequests->first(fn($a) => (int) $a->target_invoice_id === (int) $inv->id && in_array($a->status, ['pending', 'in_review'], true));
                            @endphp
                            <tr>
                                <td class="ps-3 fw-bold">
                                    {{ $inv->invoice_period->inv_p_name ?? ('รอบ #' . $inv->inv_period_id_fk) }}
                                    <div class="text-xxs text-muted">ID: #{{ $inv->id }}</div>
                                </td>
                                <td class="text-end">{{ number_format((int) $inv->lastmeter) }}</td>
                                <td class="text-end fw-bold">{{ number_format((int) $inv->currentmeter) }}</td>
                                <td class="text-end">{{ number_format((int) $inv->water_used) }}</td>
                                <td class="text-end">{{ number_format((float) $inv->paid, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $inv->reserve_meter, 2) }}</td>
                                <td class="text-end">{{ number_format((float) $inv->vat, 2) }}</td>
                                <td class="text-end {{ ((float) ($inv->previous_balance ?? 0)) < 0 ? 'text-success fw-bold' : '' }}">
                                    {{ number_format((float) ($inv->previous_balance ?? 0), 2) }}
                                </td>
                                <td class="text-end fw-bold text-dark">{{ number_format((float) $inv->totalpaid, 2) }}</td>
                                <td class="text-center">
                                    @if($inv->status === 'paid')
                                        <span class="badge bg-success">ชำระแล้ว</span>
                                        @if($inv->acc_trans_id_fk)
                                            <div class="text-xxs text-muted mt-1">Trans #{{ $inv->acc_trans_id_fk }}</div>
                                        @endif
                                    @elseif($inv->status === 'invoice')
                                        <span class="badge bg-info">แจ้งหนี้แล้ว</span>
                                    @elseif($inv->status === 'owe')
                                        <span class="badge bg-danger">ค้างชำระ</span>
                                    @elseif($inv->status === 'init')
                                        <span class="badge bg-secondary">ยังไม่จด (init)</span>
                                    @else
                                        <span class="badge bg-dark">{{ $inv->status }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    @if($openAdj)
                                        <a href="{{ route('tabwater.adjustments.show', $openAdj->id) }}" class="btn btn-xs btn-warning mb-0">
                                            ⏳ รออนุมัติ ({{ $openAdj->request_no }})
                                        </a>
                                    @elseif($inv->status !== 'deleted')
                                        @php
                                            $invPayload = [
                                                'id' => $inv->id,
                                                'period' => $inv->invoice_period->inv_p_name ?? ('#' . $inv->inv_period_id_fk),
                                                'status' => $inv->status,
                                                'lastmeter' => (int) $inv->lastmeter,
                                                'currentmeter' => (int) $inv->currentmeter,
                                                'water_used' => (int) $inv->water_used,
                                                'totalpaid' => (float) $inv->totalpaid,
                                                'acc_trans_id' => $inv->acc_trans_id_fk,
                                            ];
                                        @endphp
                                        <button type="button"
                                            class="btn btn-xs btn-primary mb-0"
                                            data-inv='@json($invPayload)'
                                            onclick="openAdjustModal(JSON.parse(this.dataset.inv))"
                                            {{ !$activeWorkflow ? 'disabled' : '' }}>
                                            <i class="fas fa-edit me-1"></i> ขอแก้ไข/ปรับปรุง
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4 text-muted">ไม่พบข้อมูลใบแจ้งหนี้ในรอบปีงบประมาณนี้</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Adjustment Requests History for this Meter -->
    <div class="card shadow-xs border">
        <div class="card-header pb-2 border-bottom">
            <h6 class="font-weight-bold mb-0"><i class="fas fa-history text-secondary me-1"></i> ประวัติคำขอแก้ไขมิเตอร์ของรหัสนี้</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-items-center mb-0 text-xs">
                    <thead class="bg-gray-100 text-dark">
                        <tr>
                            <th class="ps-3">เลขที่คำขอ</th>
                            <th>รูปแบบการปรับปรุง</th>
                            <th>ค่าเดิม → ค่าใหม่</th>
                            <th>ผู้ยื่นคำขอ</th>
                            <th class="text-center">สถานะ</th>
                            <th class="text-end pe-3">รายละเอียด</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustmentRequests as $adj)
                            @php
                                $b = $adj->before_snapshot['target_invoice'] ?? [];
                                $a = $adj->after_snapshot ?? [];
                            @endphp
                            <tr>
                                <td class="ps-3 fw-bold">{{ $adj->request_no }}</td>
                                <td>{{ $adj->modeLabel() }}</td>
                                <td>
                                    <span class="text-muted">{{ $b['lastmeter'] ?? 0 }}–{{ $b['currentmeter'] ?? 0 }}</span>
                                    →
                                    <b class="text-primary">{{ $a['new_lastmeter'] ?? 0 }}–{{ $a['new_currentmeter'] ?? 0 }}</b>
                                    ({{ ($a['diff_units'] ?? 0) >= 0 ? '+' : '' }}{{ $a['diff_units'] ?? 0 }} หน่วย)
                                </td>
                                <td>{{ trim(($adj->requester->firstname ?? '') . ' ' . ($adj->requester->lastname ?? '')) ?: '-' }}</td>
                                <td class="text-center">
                                    @if($adj->status === 'approved')
                                        <span class="badge bg-success">อนุมัติแล้ว</span>
                                    @elseif($adj->status === 'rejected')
                                        <span class="badge bg-danger">ไม่อนุมัติ</span>
                                    @elseif($adj->status === 'cancelled')
                                        <span class="badge bg-secondary">ยกเลิก</span>
                                    @else
                                        <span class="badge bg-warning text-dark">รออนุมัติ (ขั้น {{ $adj->current_step_order }})</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <a href="{{ route('tabwater.adjustments.show', $adj->id) }}" class="btn btn-xs btn-outline-dark mb-0">
                                        ดูไทม์ไลน์ / อนุมัติ
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-3 text-muted">ยังไม่มีประวัติคำขอแก้ไข</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: ยื่นคำขอปรับปรุงมิเตอร์ / ใบแจ้งหนี้ -->
<div class="modal fade" id="modalRequestAdjustment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('tabwater.adjustments.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="target_invoice_id" id="adjTargetInvoiceId">

            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title text-white mb-0">
                    <i class="fas fa-file-signature me-1"></i> ยื่นคำขอแก้ไขเลขมิเตอร์ (<span id="adjPeriodTitle"></span>)
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-light border text-xs mb-3 py-2" id="adjOriginalSummary"></div>

                <!-- Paid Mode Selection (shown only when status === 'paid') -->
                <div id="adjPaidModeBox" class="mb-3 d-none">
                    <label class="form-label fw-bold text-dark text-xs">
                        บิลนี้ชำระเงินและออกใบเสร็จแล้ว (<span id="adjAccTransLabel"></span>) — เลือกวิธีจัดการทางบัญชี:
                    </label>
                    <div class="list-group text-xs">
                        <label class="list-group-item d-flex gap-2 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="adjustment_mode" value="baseline_reset" checked>
                            <div>
                                <b>1. ปรับฐานมิเตอร์รอบถัดไปอย่างเดียว (คงใบเสร็จเดิม & ไม่แก้รายงานบัญชีเก่า)</b>
                                <div class="text-muted">เหมาะกับเคสเคลียร์ยอดเงินแล้ว แค่ปรับ <code>lastmeter</code> รอบปัจจุบันให้ตรงหน้าปัดจริง (เช่น แก้จาก 2001 เป็น 1001)</div>
                            </div>
                        </label>
                        <label class="list-group-item d-flex gap-2 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="adjustment_mode" value="credit_carry">
                            <div>
                                <b>2. ปรับฐาน + ยกยอดเงินส่วนต่างไปหัก/บวกในรอบบิลปัจจุบัน (Credit/Debit Carry-Forward)</b>
                                <div class="text-muted">คงใบเสร็จเดิมไว้ แต่ยกเงินที่จ่ายเกิน/ขาดไปหักลบหรือทบเพิ่มในบิลรอบปัจจุบันที่ยังไม่ชำระ</div>
                            </div>
                        </label>
                        <label class="list-group-item d-flex gap-2 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="adjustment_mode" value="void_reissue">
                            <div>
                                <b class="text-danger">3. ยกเลิกใบเสร็จเดิม (`Void`) และออกบิลใหม่</b>
                                <div class="text-muted">เปลี่ยนสถานะ `tw_acc_transactions` เดิมเป็นยกเลิก (`0`) และเปิดบิลนี้ให้รับชำระใหม่ตามยอดจริง (ทำเมื่อมีการคืนเงินสด/ออกใบเสร็จใหม่)</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Unpaid hidden radio fallback -->
                <input type="radio" name="adjustment_mode" id="adjModeUnpaid" value="unpaid_direct" class="d-none">

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-xs">เลขก่อนจดใหม่ (`lastmeter`) *</label>
                        <input type="number" name="new_lastmeter" id="adjNewLast" class="form-control" min="0" required oninput="updateAdjPreviewUnits()">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-xs">เลขหลังจดใหม่ (`currentmeter`) *</label>
                        <input type="number" name="new_currentmeter" id="adjNewCurr" class="form-control" min="0" required oninput="updateAdjPreviewUnits()">
                    </div>
                </div>

                <div class="alert alert-info py-2 px-3 text-xs mb-3">
                    หน่วยใช้น้ำใหม่: <b id="adjPreviewUnits">0</b> ลบ.ม.
                    <span class="text-muted ms-2">(ค่าน้ำ, ค่ารักษามิเตอร์ และ VAT จะคำนวณตามเรทองค์กรให้อัตโนมัติเมื่อยื่นคำขอ)</span>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-bold text-xs">เหตุผลประกอบการขอแก้ไข * (บังคับระบุเพื่อใช้ตรวจสอบ)</label>
                    <textarea name="reason" rows="2" class="form-control" required minlength="5" placeholder="เช่น พนักงานคีย์เลขหลักพันผิดจาก 1001 เป็น 2001 ตามรูปถ่ายหน้าปัดแนบ"></textarea>
                </div>

                <div class="mb-0">
                    <label class="form-label fw-bold text-xs">รูปถ่ายหน้าปัดมิเตอร์ / หลักฐานประกอบ (แนะนำสำหรับบิลที่จ่ายแล้ว)</label>
                    <input type="file" name="evidence_photo" class="form-control form-control-sm" accept="image/*">
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-paper-plane me-1"></i> ส่งคำขอเข้าสายงานอนุมัติ
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function openAdjustModal(inv) {
        document.getElementById('adjTargetInvoiceId').value = inv.id;
        document.getElementById('adjPeriodTitle').textContent = inv.period;
        document.getElementById('adjNewLast').value = inv.lastmeter;
        document.getElementById('adjNewCurr').value = inv.currentmeter;
        document.getElementById('adjOriginalSummary').innerHTML =
            `<b>ข้อมูลเดิมบิล #${inv.id}:</b> ก่อนจด <b>${inv.lastmeter}</b> → หลังจด <b>${inv.currentmeter}</b> ` +
            `(ใช้น้ำ <b>${inv.water_used}</b> หน่วย • รวมสุทธิ <b>${Number(inv.totalpaid).toFixed(2)}</b> บาท • สถานะ: <b>${inv.status}</b>)`;

        const paidBox = document.getElementById('adjPaidModeBox');
        const unpaidRadio = document.getElementById('adjModeUnpaid');
        if (inv.status === 'paid') {
            paidBox.classList.remove('d-none');
            unpaidRadio.disabled = true;
            unpaidRadio.checked = false;
            const firstPaidRadio = paidBox.querySelector('input[type="radio"]');
            if (firstPaidRadio) firstPaidRadio.checked = true;
            paidBox.querySelectorAll('input[type="radio"]').forEach(r => r.disabled = false);
            document.getElementById('adjAccTransLabel').textContent = inv.acc_trans_id ? `Trans #${inv.acc_trans_id}` : 'ชำระแล้ว';
        } else {
            paidBox.classList.add('d-none');
            paidBox.querySelectorAll('input[type="radio"]').forEach(r => { r.disabled = true; r.checked = false; });
            unpaidRadio.disabled = false;
            unpaidRadio.checked = true;
        }

        updateAdjPreviewUnits();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalRequestAdjustment')).show();
    }

    function updateAdjPreviewUnits() {
        const l = parseInt(document.getElementById('adjNewLast').value || '0', 10);
        const c = parseInt(document.getElementById('adjNewCurr').value || '0', 10);
        document.getElementById('adjPreviewUnits').textContent = Math.max(0, c - l).toLocaleString();
    }
</script>
@endsection
