@extends('layouts.welfare')
@section('title_page', 'กองทุนสวัสดิการ')

@section('content')
<div class="container-fluid py-4">
    <!-- Top Header & Action Toolbar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h2 class="fw-bold text-dark mb-1">🏢 กองทุนสวัสดิการฌาปนกิจ & ระบบบัญชีกองทุน</h2>
            <p class="text-muted mb-0">บริหารส่วนต่างกำไรขายขยะ เงินฝากล่วงหน้าสมาชิก สมุดบัญชีกองทุนกลาง และสายการอนุมัติเบิกจ่าย</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline-success rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#memberPrepaidModal">
                <i class="fas fa-piggy-bank me-1"></i> รับฝากล่วงหน้า / โอนจากขยะ
            </button>
            <button type="button" class="btn btn-outline-dark rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#fundOperationModal">
                <i class="fas fa-exchange-alt me-1"></i> ฝาก / ถอน / โอนเงินกองทุน
            </button>
            <a href="{{ route('admin.welfare.collections.index') }}" class="btn btn-warning rounded-pill px-3 shadow-sm fw-bold text-dark">
                <i class="fas fa-hand-holding-usd me-1"></i> รอจัดเก็บ ({{ $summary['pending_count'] }})
            </a>
            <button class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#addPayoutModal">
                <i class="fas fa-plus me-1"></i> ยื่นขอเบิกจ่ายสวัสดิการ
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Accounting KPI Grid -->
    <div class="row g-3 mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-success text-white h-100">
                <div class="card-body p-4">
                    <div class="opacity-75 text-uppercase fw-bold small mb-1">กองทุนกลางสุทธิ (ใช้ช่วยเคสได้)</div>
                    <h3 class="fw-bold mb-1">฿ {{ number_format($summary['central_fund_balance'], 2) }}</h3>
                    <div class="small opacity-75">
                        เงินสด/ธนาคารรวม ฿{{ number_format($summary['total_cash_in_fund'], 2) }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 border-start border-primary border-5">
                <div class="card-body p-4">
                    <div class="text-muted text-uppercase fw-bold small mb-1">กำไรขายขยะเข้ากองทุน ({{ number_format($config->bulk_sale_profit_share_percent ?? 100, 0) }}%)</div>
                    <h3 class="fw-bold text-primary mb-1">฿ {{ number_format($summary['bulk_sale_allocated'], 2) }}</h3>
                    <div class="small text-muted">
                        เงินฝากกองทุนเพิ่มเติม +฿{{ number_format($summary['fund_deposits_total'], 2) }}
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 border-start border-info border-5">
                <div class="card-body p-4">
                    <div class="text-muted text-uppercase fw-bold small mb-1">เงินสมทบเก็บได้แล้ว / เงินฝากสมาชิก</div>
                    <h3 class="fw-bold text-info mb-1">฿ {{ number_format($summary['contributions_collected'], 2) }}</h3>
                    <div class="small text-muted">
                        ฝากล่วงหน้าคงค้างหัก <strong>฿{{ number_format($summary['member_prepaid_total'], 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="card border-0 shadow-sm rounded-4 bg-white h-100 border-start border-danger border-5">
                <div class="card-body p-4">
                    <div class="text-muted text-uppercase fw-bold small mb-1">เบิกจ่ายสวัสดิการแล้ว / ค้างจัดเก็บ</div>
                    <h3 class="fw-bold text-danger mb-1">-฿ {{ number_format($summary['total_paid'], 2) }}</h3>
                    <div class="small text-warning fw-bold">
                        ค้างจัดเก็บสมาชิก {{ $summary['pending_count'] }} รายการ (฿{{ number_format($summary['pending_receivables'], 2) }})
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Treasury Split Pill -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-4 align-items-center">
                <div>
                    <span class="text-muted small d-block">💵 เงินสดหน้างาน (Cash on Hand)</span>
                    <strong class="fs-5 text-dark">฿ {{ number_format($summary['cash_on_hand'], 2) }}</strong>
                </div>
                <div class="vr d-none d-md-block"></div>
                <div>
                    <span class="text-muted small d-block">🏦 บัญชีธนาคาร &amp; ขยะ/โอน (Bank Reserve)</span>
                    <strong class="fs-5 text-primary">฿ {{ number_format($summary['bank_balance'], 2) }}</strong>
                </div>
                <div class="vr d-none d-md-block"></div>
                <div>
                    <span class="text-muted small d-block">⚖️ สายการอนุมัติที่ใช้งาน</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1">
                        {{ $workflow->name ?? 'ยังไม่ได้ตั้งค่า Workflow' }}
                    </span>
                </div>
            </div>
            <a href="{{ route('admin.welfare.config') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                <i class="fas fa-sliders-h me-1"></i> ตั้งค่านโยบาย &amp; ส่วนแบ่งกำไร
            </a>
        </div>
    </div>

    <!-- Navigation Tabs: 1. Payout Claims & Workflow  |  2. Accounting Ledger -->
    <ul class="nav nav-pills mb-3 gap-2" id="welfareTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active rounded-pill px-4 fw-bold shadow-sm" id="payouts-tab" data-bs-toggle="pill" data-bs-target="#payouts-pane" type="button">
                <i class="fas fa-file-signature me-1"></i> คำร้องเบิกจ่าย &amp; สถานะอนุมัติ ({{ $summary['pending_approvals_count'] }} รอพิจารณา)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link rounded-pill px-4 fw-bold shadow-sm bg-white text-dark" id="ledger-tab" data-bs-toggle="pill" data-bs-target="#ledger-pane" type="button">
                <i class="fas fa-book me-1"></i> สมุดบัญชีรายรับ-รายจ่าย กองทุนกลาง
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- TAB 1: PAYOUT REQUESTS & WORKFLOW -->
        <div class="tab-pane fade show active" id="payouts-pane">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-history me-2"></i>ประวัติการขออนุมัติเบิกจ่ายสวัสดิการ</h5>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-4">วันที่ / เลขที่</th>
                                <th>สมาชิกเจ้าของสิทธิ์</th>
                                <th>ผู้เสียชีวิต / ทายาทรับเงิน</th>
                                <th class="text-end">ยอดจ่าย (฿)</th>
                                <th class="text-center">เอกสาร</th>
                                <th class="text-center">สถานะอนุมัติ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentPayouts as $payout)
                                <tr>
                                    <td class="ps-4 text-muted small">
                                        <div class="fw-bold text-dark">{{ $payout->created_at->format('d/m/Y') }}</div>
                                        <div>#PAY-{{ str_pad($payout->id, 5, '0', STR_PAD_LEFT) }}</div>
                                        @if($payout->voucher_no)
                                            <span class="badge bg-success-subtle text-success">{{ $payout->voucher_no }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ trim(($payout->user->firstname ?? '') . ' ' . ($payout->user->lastname ?? '')) ?: '-' }}</div>
                                        <small class="text-muted">{{ $payout->user->address ?? '' }} {{ $payout->user->user_zone->zone_name ?? '' }}</small>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-danger">{{ $payout->deceased_name }}</div>
                                        <small class="text-muted">ผู้รับเงิน: {{ $payout->beneficiary_name }}</small>
                                    </td>
                                    <td class="text-end">
                                        <div class="fw-bold text-danger">฿ {{ number_format($payout->amount, 2) }}</div>
                                        @if($payout->status === 'paid')
                                            <small class="text-muted">{{ $payout->payout_channel === 'bank_transfer' ? 'โอนบัญชี' : 'เงินสด' }}</small>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.welfare.payout.approval_page', $payout->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">
                                            <i class="fas fa-file-alt"></i> ใบเสนออนุมัติ
                                        </a>
                                        @if($payout->status === 'paid')
                                            <a href="{{ route('admin.welfare.payout.voucher', $payout->id) }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill">
                                                <i class="fas fa-print"></i> ใบสำคัญจ่าย
                                            </a>
                                        @endif
                                        @if($payout->death_certificate_img)
                                            <a href="{{ asset('storage/' . $payout->death_certificate_img) }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill">
                                                <i class="fas fa-image"></i> มรณบัตร
                                            </a>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($payout->status === 'paid')
                                            <span class="badge bg-success-subtle text-success rounded-pill px-3">อนุมัติ/จ่ายเรียบร้อย</span>
                                        @elseif($payout->status === 'rejected')
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3">ไม่อนุมัติ</span>
                                        @elseif($payout->status === 'returned')
                                            <a href="{{ route('admin.welfare.payout.approval_page', $payout->id) }}" class="btn btn-sm btn-outline-warning rounded-pill px-3">
                                                <i class="fas fa-undo me-1"></i> ตีกลับให้แก้ไข
                                            </a>
                                        @else
                                            @if($payout->can_current_user_approve)
                                                <button class="btn btn-sm btn-warning rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#approveModal{{ $payout->id }}">
                                                    <i class="fas fa-check-double me-1"></i> พิจารณา ({{ $payout->currentStep->role_name ?? 'รออนุมัติ' }})
                                                </button>
                                            @else
                                                <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                                                    <i class="fas fa-lock me-1 text-muted"></i> รอ: {{ $payout->currentStep->role_name ?? 'ผู้มีสิทธิ์ในขั้นตอน' }}
                                                </span>
                                            @endif
                                        @endif
                                    </td>
                                </tr>

                                @if($payout->status === 'pending_approval' && $payout->can_current_user_approve)
                                    <div class="modal fade" id="approveModal{{ $payout->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <div class="modal-content border-0 shadow rounded-4">
                                                <div class="modal-header border-0">
                                                    <h5 class="fw-bold mb-0">พิจารณาอนุมัติขั้นตอน (#{{ str_pad($payout->id, 5, '0', STR_PAD_LEFT) }})</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form action="{{ route('admin.welfare.payout.approve', $payout->id) }}" method="POST" enctype="multipart/form-data">
                                                    @csrf
                                                    <div class="modal-body">
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <div class="p-3 bg-light rounded-3">
                                                                    <div><strong>สมาชิก:</strong> {{ trim(($payout->user->firstname ?? '') . ' ' . ($payout->user->lastname ?? '')) }}</div>
                                                                    <div><strong>ผู้เสียชีวิต:</strong> {{ $payout->deceased_name }}</div>
                                                                    <div><strong>ทายาทผู้รับเงิน:</strong> {{ $payout->beneficiary_name }}</div>
                                                                    <div><strong>จำนวนเงิน:</strong> ฿ {{ number_format($payout->amount, 2) }}</div>
                                                                    <div><strong>ขั้นตอนปัจจุบัน:</strong> <span class="badge bg-primary">{{ $payout->currentStep->role_name ?? '-' }}</span></div>
                                                                </div>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <h6 class="fw-bold small">ประวัติการพิจารณา:</h6>
                                                                <ul class="list-group list-group-flush small">
                                                                    @forelse($payout->logs as $log)
                                                                        <li class="list-group-item px-0 bg-transparent">
                                                                            <strong>{{ $log->step->role_name ?? 'ผู้ยื่นคำร้อง' }}:</strong>
                                                                            {{ trim(($log->actionBy->firstname ?? '') . ' ' . ($log->actionBy->lastname ?? '')) }}
                                                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                                                {{ $log->created_at->format('d/m/Y H:i') }} {{ $log->note ? "($log->note)" : '' }}
                                                                            </div>
                                                                        </li>
                                                                    @empty
                                                                        <li class="list-group-item px-0 bg-transparent text-muted">ยังไม่มีประวัติ</li>
                                                                    @endforelse
                                                                </ul>
                                                            </div>
                                                        </div>
                                                        <div class="row g-2 mb-3">
                                                            <div class="col-md-6">
                                                                <label class="form-label small fw-bold text-muted">ช่องทางจ่ายเงิน (ขั้นสุดท้าย)</label>
                                                                <select name="payout_channel" class="form-select border-0 bg-light">
                                                                    <option value="cash" {{ ($payout->payout_channel ?? 'cash') === 'cash' ? 'selected' : '' }}>เงินสด / เช็ค</option>
                                                                    <option value="bank_transfer" {{ ($payout->payout_channel ?? '') === 'bank_transfer' ? 'selected' : '' }}>โอนเข้าบัญชีธนาคารทายาท</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <label class="form-label small fw-bold text-muted">แนบสลิปโอนจ่าย / เอกสารลงนาม</label>
                                                                <input type="file" name="signed_doc" class="form-control border-0 bg-light" accept=".pdf,image/*">
                                                            </div>
                                                        </div>
                                                        <div class="mb-0">
                                                            <label class="form-label small fw-bold text-muted">ความเห็น / หมายเหตุ</label>
                                                            <textarea name="note" class="form-control rounded-3 border-0 bg-light" rows="2" placeholder="ระบุความเห็นหรือหมายเหตุ..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer border-0 d-flex justify-content-between">
                                                        <div class="d-flex gap-2">
                                                            <button type="submit" name="action" value="reject" class="btn btn-outline-danger rounded-pill px-3">ปฏิเสธ</button>
                                                            <button type="submit" name="action" value="return" class="btn btn-outline-warning rounded-pill px-3 text-dark">ตีกลับแก้ไข</button>
                                                        </div>
                                                        <button type="submit" name="action" value="approve" class="btn btn-success rounded-pill px-4 shadow-sm">
                                                            <i class="fas fa-check me-1"></i> ยืนยันอนุมัติ
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">ยังไม่มีประวัติการเบิกจ่ายสวัสดิการ</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white border-0 py-3">
                    {{ $recentPayouts->appends(request()->query())->links() }}
                </div>
            </div>
        </div>

        <!-- TAB 2: FUND ACCOUNTING LEDGER -->
        <div class="tab-pane fade" id="ledger-pane">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fas fa-book me-2 text-primary"></i>สมุดบัญชีรายรับ-รายจ่าย กองทุนสวัสดิการ</h5>
                    <span class="text-muted small">เงินคงเหลือรวมล่าสุด: <strong>฿{{ number_format($summary['total_cash_in_fund'], 2) }}</strong></span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0 table-sm">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th class="ps-4 py-3">เลขที่รายการ / วันที่</th>
                                <th>ประเภทธุรกรรม</th>
                                <th>สมาชิก / ผู้บันทึก</th>
                                <th>ช่องทาง</th>
                                <th class="text-end">จำนวนเงิน (฿)</th>
                                <th class="text-end pe-4">คงเหลือสุทธิ (฿)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $txLabels = [
                                    'bulk_sale_profit'         => ['label' => 'กำไรขายขยะล๊อตใหญ่', 'badge' => 'bg-primary-subtle text-primary'],
                                    'bulk_sale_adjust'         => ['label' => 'ปรับปรุงกำไรขายขยะ', 'badge' => 'bg-secondary-subtle text-secondary'],
                                    'member_prepaid_deposit'   => ['label' => 'ฝากเงินล่วงหน้าสมาชิก', 'badge' => 'bg-info-subtle text-info'],
                                    'wallet_to_welfare_transfer'=> ['label' => 'โอนจากกระเป๋าขยะเข้าฌาปนกิจ', 'badge' => 'bg-info-subtle text-info'],
                                    'contribution_cash'        => ['label' => 'เก็บเงินสมทบ (เงินสด)', 'badge' => 'bg-success-subtle text-success'],
                                    'contribution_transfer'    => ['label' => 'เก็บเงินสมทบ (โอนเงิน)', 'badge' => 'bg-success-subtle text-success'],
                                    'contribution_wallet_auto' => ['label' => 'หักสมทบจากกระเป๋าขยะ', 'badge' => 'bg-success-subtle text-success'],
                                    'fund_deposit'             => ['label' => 'นำเงินฝากเข้ากองทุนกลาง', 'badge' => 'bg-primary-subtle text-primary'],
                                    'fund_withdraw'            => ['label' => 'เบิกถอนเงินกองทุน', 'badge' => 'bg-danger-subtle text-danger'],
                                    'fund_transfer_internal'   => ['label' => 'โอนย้ายบัญชีภายในกองทุน', 'badge' => 'bg-warning-subtle text-dark'],
                                    'payout_disbursement'      => ['label' => 'เบิกจ่ายช่วยเหลือเคสเสียชีวิต', 'badge' => 'bg-danger-subtle text-danger'],
                                ];
                            @endphp
                            @forelse($ledgerTransactions as $tx)
                                @php
                                    $meta = $txLabels[$tx->tx_type] ?? ['label' => $tx->tx_type, 'badge' => 'bg-light text-dark'];
                                @endphp
                                <tr>
                                    <td class="ps-4 py-2">
                                        <div class="fw-bold small text-dark">{{ $tx->tx_no }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ \Carbon\Carbon::parse($tx->tx_date)->format('d/m/Y H:i') }}</div>
                                    </td>
                                    <td>
                                        <span class="badge {{ $meta['badge'] }} rounded-pill">{{ $meta['label'] }}</span>
                                        <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $tx->note }}</div>
                                    </td>
                                    <td class="small">
                                        @if($tx->user)
                                            <div class="text-dark fw-semibold">{{ $tx->user->firstname }} {{ $tx->user->lastname }}</div>
                                        @endif
                                        @if($tx->actor)
                                            <div class="text-muted" style="font-size: 0.72rem;">โดย: {{ $tx->actor->firstname }}</div>
                                        @endif
                                    </td>
                                    <td class="small">
                                        @if($tx->payment_method === 'cash') 💵 เงินสด
                                        @elseif($tx->payment_method === 'bank_transfer') 🏦 โอน/ธนาคาร
                                        @elseif($tx->payment_method === 'recycle_wallet') ♻️ กระเป๋าขยะ
                                        @else ⚙️ ระบบ
                                        @endif
                                        @if($tx->slip_img)
                                            <div><a href="{{ asset('storage/' . $tx->slip_img) }}" target="_blank" class="text-primary" style="font-size: 0.72rem;">ดูสลิป</a></div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold {{ $tx->direction === 'in' ? 'text-success' : 'text-danger' }}">
                                        {{ $tx->direction === 'in' ? '+' : '-' }}฿ {{ number_format($tx->amount, 2) }}
                                    </td>
                                    <td class="text-end pe-4 fw-bold text-dark">
                                        ฿ {{ number_format($tx->balance_after, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">ยังไม่มีรายการในสมุดบัญชีกองทุน</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer bg-white border-0 py-3">
                    {{ $ledgerTransactions->appends(request()->query())->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1: ยื่นคำร้องเบิกจ่าย -->
<div class="modal fade" id="addPayoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold mb-0">บันทึกขออนุมัติจ่ายเงินสวัสดิการ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.welfare.payout.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">เลือกสมาชิกกองทุน (เจ้าของสิทธิ์)</label>
                        <select name="user_id" id="welfareUserSelect" class="form-select rounded-3 bg-light border-0" required>
                            <option value="">-- ค้นหา / เลือกรายชื่อสมาชิกกองทุน --</option>
                            @foreach($welfareMembers as $member)
                                @if($member->user)
                                <option value="{{ $member->user->id }}">
                                    {{ trim($member->user->firstname . ' ' . $member->user->lastname) }}
                                    ({{ $member->membership_type === 'contribution_only' ? 'สมาชิกทั่วไป' : 'ธนาคารขยะ' }} | โทร: {{ $member->user->phone ?? '-' }})
                                </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div id="eligibilityResultBox" class="mb-3" style="display: none;">
                        <div class="p-3 rounded-3 small" id="eligibilityContent"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">ชื่อผู้เสียชีวิต</label>
                        <input type="text" name="deceased_name" id="deceasedNameInput" class="form-control rounded-3 bg-light border-0" required placeholder="ระบุชื่อ-นามสกุลผู้เสียชีวิต">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">ชื่อทายาทผู้รับเงิน</label>
                        <input type="text" name="beneficiary_name" class="form-control rounded-3 bg-light border-0" required placeholder="ระบุชื่อทายาทผู้รับเงินแทน">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">จำนวนเงิน (บาท)</label>
                            <input type="number" name="amount" id="payoutAmountInput" class="form-control rounded-3 bg-light border-0 fw-bold text-primary" required value="{{ $config->default_payout_amount ?? 5000 }}" step="0.01">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted">ช่องทางจ่ายเงินที่ต้องการ</label>
                            <select name="payout_channel" class="form-select rounded-3 bg-light border-0">
                                <option value="cash">เงินสด</option>
                                <option value="bank_transfer">โอนบัญชีธนาคาร</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">เลขบัญชีทายาท (กรณีรับโอน)</label>
                        <input type="text" name="beneficiary_bank_info" class="form-control rounded-3 bg-light border-0" placeholder="เช่น ธ.ก.ส. 020-xxx-xxxx">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">หลักฐานใบมรณบัตร (แนบรูปถ่าย)</label>
                        <input type="file" name="death_certificate_img" class="form-control rounded-3 bg-light border-0" accept="image/*">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold text-muted">หมายเหตุ / ข้อมูลเพิ่มเติม</label>
                        <textarea name="note" class="form-control rounded-3 bg-light border-0" rows="2" placeholder="เช่น เลขที่หนังสือเทศบาล..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" id="submitPayoutBtn" class="btn btn-primary rounded-pill px-4 shadow-sm">ยื่นเรื่องเข้าสู่ระบบอนุมัติ</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 2: ฝาก / ถอน / โอนเงินกองทุนกลาง -->
<div class="modal fade" id="fundOperationModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold mb-0"><i class="fas fa-university text-dark me-2"></i>จัดการบัญชีกองทุนกลาง (ฝาก / ถอน / โอน)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.welfare.fund.operation') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="bg-light rounded-3 p-3 mb-3 small">
                        <div>กองทุนกลางสุทธิ: <strong class="text-success">฿{{ number_format($summary['central_fund_balance'], 2) }}</strong></div>
                        <div>เงินสดหน้างาน: <strong>฿{{ number_format($summary['cash_on_hand'], 2) }}</strong> | บัญชีธนาคาร: <strong class="text-primary">฿{{ number_format($summary['bank_balance'], 2) }}</strong></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">ประเภทรายการ</label>
                        <select name="operation" id="fundOpType" class="form-select bg-light border-0" required>
                            <option value="deposit">นำเงินฝาก/อุดหนุนเข้ากองทุนกลาง (+)</option>
                            <option value="withdraw">เบิกถอนเงินออกจากกองทุนกลาง (-)</option>
                            <option value="transfer">โอนย้ายระหว่างเงินสดหน้างาน &lt;-&gt; บัญชีธนาคาร</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold" id="fundChannelLabel">ช่องทางเงิน</label>
                            <select name="payment_method" id="fundFromChannel" class="form-select bg-light border-0" required>
                                <option value="cash">เงินสดหน้างาน</option>
                                <option value="bank_transfer">บัญชีธนาคารกองทุน</option>
                            </select>
                        </div>
                        <div class="col-md-6" id="fundToChannelGroup" style="display:none;">
                            <label class="form-label small fw-bold">เข้าบัญชีปลายทาง</label>
                            <select name="to_method" class="form-select bg-light border-0">
                                <option value="bank_transfer">บัญชีธนาคารกองทุน</option>
                                <option value="cash">เงินสดหน้างาน</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">จำนวนเงิน (บาท)</label>
                        <input type="number" name="amount" class="form-control bg-light border-0 fw-bold text-primary" step="0.01" min="1" required placeholder="0.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">แนบหลักฐาน/สลิป (ถ้ามี)</label>
                        <input type="file" name="slip_img" class="form-control bg-light border-0" accept="image/*">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">คำอธิบาย / หมายเหตุบัญชี</label>
                        <textarea name="note" class="form-control bg-light border-0" rows="2" required placeholder="เช่น นำเงินสดที่เก็บได้ฝากเข้าบัญชีธนาคารเทศบาล..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-dark rounded-pill px-4">บันทึกรายการบัญชี</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 3: สมาชิกฝากเงินล่วงหน้าเข้ากองทุน หรือ โอนจากสมุดบัญชีธนาคารขยะ -->
<div class="modal fade" id="memberPrepaidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0">
                <h5 class="fw-bold mb-0"><i class="fas fa-piggy-bank text-success me-2"></i>รับฝากเงินล่วงหน้า / โอนจากกระเป๋าขยะ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('admin.welfare.members.prepaid') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">เลือกสมาชิกกองทุน</label>
                        <select name="user_id" class="form-select bg-light border-0" required>
                            <option value="">-- เลือกสมาชิก --</option>
                            @foreach($welfareMembers as $member)
                                @if($member->user)
                                @php
                                    $dueInfo = $pendingByUser->get($member->user_id);
                                    $walletBal = (float) ($member->user->recycleBankAccount->balance ?? 0);
                                @endphp
                                <option value="{{ $member->user_id }}">
                                    {{ trim($member->user->firstname . ' ' . $member->user->lastname) }}
                                    | ฝากล่วงหน้า ฿{{ number_format($member->prepaid_balance, 0) }}
                                    | ขยะ ฿{{ number_format($walletBal, 0) }}
                                    {{ $dueInfo ? "| ค้างจ่าย ฿" . number_format($dueInfo->total_due, 0) : '' }}
                                </option>
                                @endif
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">แหล่งเงินที่นำเข้ากองทุน</label>
                        <select name="source_type" class="form-select bg-light border-0" required>
                            <option value="cash">💵 เงินสดหน้างาน (สมาชิกทั่วไป / สมาชิกขยะเติมเพิ่ม)</option>
                            <option value="bank_transfer">🏦 โอนเงินเข้าบัญชีธนาคาร</option>
                            <option value="wallet_transfer">♻️ โอนจากสมุดบัญชีธนาคารขยะ -&gt; กองทุนฌาปนกิจ</option>
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                            หากเลือกโอนจากธนาคารขยะ ระบบจะหักเงินที่เกินยอดสำรองขั้นต่ำ ({{ number_format($config->min_wallet_balance ?? 300, 0) }} บ.) เข้ากองทุนให้อัตโนมัติ
                        </small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">จำนวนเงิน (บาท)</label>
                        <input type="number" name="amount" class="form-control bg-light border-0 fw-bold text-success" step="0.01" min="1" value="300" required>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="auto_settle_pending" value="1" id="autoSettleCheck" checked>
                        <label class="form-check-label small fw-bold" for="autoSettleCheck">
                            ตัดชำระยอดค้างรายเคสของสมาชิกคนนี้ให้อัตโนมัติทันที
                        </label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">สลิปการโอน (ถ้ามี)</label>
                        <input type="file" name="slip_img" class="form-control bg-light border-0" accept="image/*">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-bold">หมายเหตุ</label>
                        <input type="text" name="note" class="form-control bg-light border-0" placeholder="เช่น ฝากสำรองล่วงหน้า 5 เคส">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">บันทึกฝากเงิน</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
document.getElementById('fundOpType')?.addEventListener('change', function() {
    const isTransfer = this.value === 'transfer';
    document.getElementById('fundToChannelGroup').style.display = isTransfer ? 'block' : 'none';
    document.getElementById('fundChannelLabel').innerText = isTransfer ? 'บัญชีต้นทาง' : 'ช่องทางเงิน';
});

document.getElementById('welfareUserSelect')?.addEventListener('change', function() {
    let userId = this.value;
    let resultBox = document.getElementById('eligibilityResultBox');
    let contentBox = document.getElementById('eligibilityContent');
    let submitBtn = document.getElementById('submitPayoutBtn');

    if (!userId) {
        resultBox.style.display = 'none';
        return;
    }

    resultBox.style.display = 'block';
    contentBox.className = 'p-3 rounded-3 small bg-light text-muted';
    contentBox.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> กำลังตรวจสอบเกณฑ์สิทธิ์ของสมาชิก...';

    fetch(`/admin/welfare/check-eligibility/${userId}`)
        .then(response => response.json())
        .then(data => {
            let d = data.details;
            if (d.suggested_payout) {
                const amtInput = document.getElementById('payoutAmountInput');
                if (amtInput) amtInput.value = d.suggested_payout;
            }
            const extraWallet = `<div class="mt-1 pt-1 border-top">• เงินฝากล่วงหน้าฌาปนกิจ: <strong>฿${Number(d.prepaid_balance || 0).toFixed(2)}</strong> | ค้างชำระ: <strong>${d.pending_count || 0} เคส (฿${Number(d.pending_amount || 0).toFixed(2)})</strong></div>`;
            if (data.is_eligible) {
                contentBox.className = 'p-3 rounded-3 small bg-success-subtle text-success border border-success-subtle';
                contentBox.innerHTML = `
                    <div class="fw-bold mb-1"><i class="fas fa-check-circle me-1"></i> ผ่านเกณฑ์รับสวัสดิการกองทุน! (${d.is_contribution_only ? 'สมาชิกสมทบทั่วไป' : 'สมาชิกธนาคารขยะ'})</div>
                    <div>• ระยะเวลาสมาชิก: <strong>${d.months_active} เดือน</strong> (เกณฑ์ ${d.required_months} เดือน)</div>
                    ${d.is_contribution_only ? '' : `<div>• น้ำหนักขยะสะสม: <strong>${d.total_weight} กก.</strong> (เกณฑ์ ${d.required_weight} กก.)</div>`}
                    ${extraWallet}
                `;
                if (submitBtn) submitBtn.disabled = false;
            } else {
                contentBox.className = 'p-3 rounded-3 small bg-danger-subtle text-danger border border-danger-subtle';
                contentBox.innerHTML = `
                    <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> ไม่ผ่านเกณฑ์สวัสดิการกองทุน!</div>
                    <div>• ระยะเวลาสมาชิก: ${d.months_active} เดือน (ต้องการ ${d.required_months} เดือน)</div>
                    ${d.is_contribution_only ? '' : `<div>• น้ำหนักขยะสะสม: ${d.total_weight} กก. (ต้องการ ${d.required_weight} กก.)</div>`}
                    ${extraWallet}
                `;
            }
        })
        .catch(() => {
            resultBox.style.display = 'none';
        });
});
</script>
@endsection
