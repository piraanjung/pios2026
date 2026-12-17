@extends('layouts.admin1')

@section('nav-payment-search', 'active')
@section('nav-header', 'จัดการใบเสร็จรับเงิน')
@section('nav-main')
    <a href="{{ route('payment.search') }}">ค้นหาใบเสร็จรับเงิน</a>
@endsection
@section('nav-topic', 'ค้นหาใบเสร็จรับเงิน')

@section('style')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        /* ปรับให้ Select2 เต็มความกว้างของ Container แม่ */
        .select2-container {
            width: 100% !important;
        }
        .select2-container .select2-selection--single {
            height: 45px; /* ปรับความสูงให้พอดีสวยงาม */
            padding-top: 8px;
            font-size: 1rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
            top: 2px;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #6c757d;
        }
        .form-check-input{
            border: 1px solid #000000 !important;
        }

        .hidden { display: none; }

        .budgetyear-div {
            cursor: pointer;
            transition: all 0.3s ease; /* Smooth transition */
        }
        .budgetyear-div:hover {
            transform: translateY(-5px); /* ขยับขึ้นเล็กน้อยเมื่อ Hover */
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        /* จัดตัวเลขในตารางให้ชิดขวา */
        .text-num {
            text-align: right;
        }

        .batch-print-toolbar {
            position: sticky;
            top: 10px;
            z-index: 100;
            background: rgba(255, 255, 255, 0.97);
            backdrop-filter: blur(6px);
            border: 1px solid #dee2e6;
            border-radius: 0.75rem;
            box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08);
        }

        .period-receipt-row {
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .period-receipt-row.is-selected {
            background-color: #eef6ff !important;
        }

        .period-receipt-row:hover {
            background-color: #f8fafc;
        }

        .deleted-meter-card {
            border: 1px solid #f5c2c7 !important;
            background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%);
        }

        .deleted-receipt-card {
            border: 1px solid #f5c2c7 !important;
        }

        .deleted-receipt-card .card-header {
            background-color: #fff0f1 !important;
            border-bottom: 1px solid #f5c2c7 !important;
        }

        .deleted-row {
            background-color: rgba(220, 53, 69, 0.05) !important;
        }

        .deleted-amount {
            text-decoration: line-through;
            color: #9ca3af !important;
        }
    </style>
@endsection

@section('content')
    {{-- Preloader --}}
    <div class="preloader-wrapper text-center my-3">
        <button class="btn btn-primary btn-sm mb-2" type="button" disabled>
            <span class="spinner-border spinner-border-sm" role="status"></span>
            กำลังโหลดข้อมูล...
        </button>
    </div>

    {{-- Search Section --}}
    <div class="row justify-content-center mb-4">
        <div class="col-lg-10 col-md-11 col-12">
            <div class="card card-body shadow-sm">
                <h6 class="mb-2"><i class="fa fa-search me-2"></i>ค้นหาใบเสร็จรับเงิน : รอบบิล / เลขใบเสร็จ / สถานะ / ชื่อผู้ใช้น้ำ</h6>
                <form action="{{ route('payment.search') }}" method="POST" id="searchform">
                    @csrf
                    <div class="row g-2 align-items-end">
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">รอบบิล (inv_period)</label>
                            <select class="form-control" name="inv_period_id_fk" id="invPeriodSelect">
                                <option value="all">-- ทุกรอบบิล --</option>
                                @foreach ($inv_periods ?? [] as $prd)
                                    <option value="{{ $prd->id }}" {{ request('inv_period_id_fk') == $prd->id ? 'selected' : '' }}>
                                        {{ $prd->inv_p_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">เลขใบเสร็จ (inv_no)</label>
                            <input type="text" class="form-control" name="inv_no" value="{{ request('inv_no') }}"
                                placeholder="เช่น 216 หรือ SWAT17000216">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs mb-1">สถานะ (status)</label>
                            @php $curStatusFilter = $statusFilter ?? request('status_filter', 'paid'); @endphp
                            <select class="form-control {{ $curStatusFilter === 'deleted' ? 'border-danger text-danger fw-bold' : '' }}" name="status_filter" id="statusFilterSelect">
                                <option value="paid" @selected($curStatusFilter === 'paid')>ชำระแล้ว (paid)</option>
                                <option value="all" @selected($curStatusFilter === 'all')>ทั้งหมด (รวม deleted)</option>
                                <option value="deleted" @selected($curStatusFilter === 'deleted')>ยกเลิก / ลบแล้ว (deleted)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-xs mb-1">ชื่อ / ที่อยู่ / เลขมิเตอร์</label>
                            <select class="js-example-basic-single form-control" name="user_info" data-placeholder="-- เลือกผู้ใช้น้ำ --">
                                <option value="" {{ request('user_info') === null || request('user_info') === '' || request('user_info') === 'all' ? 'selected' : '' }}>
                                    -- เลือกผู้ใช้น้ำ --
                                </option>
                                <option value="all" {{ request('user_info') === 'all' ? 'selected' : '' }}>
                                    ทั้งหมด
                                </option>
                                @foreach ($users as $user)
                                    @foreach ($user->usermeterinfos as $usermeterinfo)
                                        @php
                                            $mStat = $usermeterinfo->status ?? 'active';
                                            $mStatTag = $mStat === 'deleted' ? ' [ยกเลิกมิเตอร์/deleted]' : ($mStat === 'inactive' ? ' [ระงับชั่วคราว]' : '');
                                        @endphp
                                        <option value="{{ $usermeterinfo->meter_id }}"
                                            data-meter-status="{{ $mStat }}"
                                            {{ request('user_info') == $usermeterinfo->meter_id ? 'selected' : '' }}>
                                            {{ $user->prefix . $user->firstname . ' ' . $user->lastname }}
                                            [บ้านเลขที่ {{ $usermeterinfo->meter_address ?: $user->address }} {{ optional($user->user_zone)->zone_name }}]
                                            - [มิเตอร์: {{ $usermeterinfo->meternumber }}]{{ $mStatTag }}
                                        </option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-1">
                            <button type="submit" class="btn btn-primary flex-grow-1 mb-0">
                                <i class="fa fa-search me-1"></i> ค้นหา
                            </button>
                            <a href="{{ route('payment.search') }}" class="btn btn-outline-secondary mb-0 px-2" title="ล้างตัวกรอง">
                                <i class="fas fa-undo"></i>
                            </a>
                        </div>
                    </div>
                </form>

                <script>
                    $(document).ready(function () {
                        $('.js-example-basic-single').select2({
                            placeholder: '-- เลือกผู้ใช้น้ำ --',
                            allowClear: true,
                            width: '100%'
                        });
                    });
                </script>
            </div>
        </div>
    </div>

    @if (($searchMode ?? 'user') === 'deleted')
        @if (collect($deletedRecords ?? [])->isNotEmpty())
            <div class="container-fluid my-3 py-2">
                <div class="batch-print-toolbar p-3 mb-3 border-danger">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-gradient-danger px-3 py-2">
                                    <i class="fas fa-trash-alt me-1"></i> ข้อมูลย้อนหลังสถานะ deleted
                                    @if(!empty($selectedPeriod))
                                        • รอบบิล {{ $selectedPeriod->inv_p_name }}
                                    @endif
                                </span>
                                <span class="text-sm text-dark">
                                    พบ <strong id="visibleDeletedCount">{{ $deletedRecords->count() }}</strong> มิเตอร์
                                    • บิลสถานะ deleted <strong class="text-danger" id="visibleDeletedInvCount">{{ $deletedRecords->sum('deleted_invoice_count') }}</strong> รายการ
                                </span>
                            </div>
                            <small class="text-muted d-block mt-1">
                                ระบบเก็บข้อมูลที่ยกเลิกมิเตอร์หรือยกเลิกบิล (`status = deleted`) ไว้เพื่อการตรวจสอบย้อนหลัง ไม่มีการลบแถวออกจากฐานข้อมูล
                            </small>
                        </div>
                    </div>

                    <div class="row g-2 mt-2 pt-2 border-top align-items-center">
                        <div class="col-md-4">
                            <select id="deletedSubzoneFilter" class="form-control form-control-sm">
                                <option value="all">-- ทุกสายจด / โซน --</option>
                                @foreach ($deletedSubzones ?? [] as $sz)
                                    <option value="{{ $sz['id'] }}">{{ $sz['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="text" id="deletedTextFilter" class="form-control form-control-sm"
                                placeholder="🔍 กรองเร็ว: พิมพ์ชื่อผู้ใช้น้ำ, บ้านเลขที่, เลขมิเตอร์...">
                        </div>
                        <div class="col-md-3 text-md-end text-xs text-muted">
                            <i class="fas fa-history me-1"></i> กด "ดูประวัติย้อนหลัง" เพื่อดูบิลทั้งหมด
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm border-danger">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-items-center mb-0 table-hover">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-3">เลขมิเตอร์ / สถานะมิเตอร์</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">ผู้ใช้น้ำ / ที่อยู่</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">บิลสถานะ deleted</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">บิลชำระแล้วย้อนหลัง</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">เลขมาตรล่าสุด</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">อัปเดตล่าสุด</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center pe-3">ดูประวัติ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($deletedRecords as $dr)
                                        @php
                                            $delHaystack = mb_strtolower(implode(' ', [
                                                $dr['meternumber'],
                                                $dr['user_name'],
                                                $dr['address'],
                                                $dr['zone_name'],
                                                $dr['subzone_name'],
                                            ]));
                                        @endphp
                                        <tr class="deleted-summary-row {{ $dr['meter_status'] === 'deleted' ? 'deleted-row' : '' }}"
                                            data-meter-id="{{ $dr['meter_id'] }}"
                                            data-subzone-id="{{ $dr['subzone_id'] }}"
                                            data-inv-count="{{ $dr['deleted_invoice_count'] }}"
                                            data-search="{{ $delHaystack }}">
                                            <td class="ps-3">
                                                <div class="fw-bold text-dark text-sm">{{ $dr['meternumber'] }}</div>
                                                @if($dr['meter_status'] === 'deleted')
                                                    <span class="badge bg-danger text-white" style="font-size: 10px;">🗑️ ยกเลิกมิเตอร์ (deleted)</span>
                                                @else
                                                    <span class="badge bg-secondary text-white" style="font-size: 10px;">มิเตอร์: {{ $dr['meter_status'] }}</span>
                                                @endif
                                                @if ($dr['deleted_invoice_count'] > 0)
                                                    <button type="button"
                                                        class="btn btn-link btn-xs p-0 ms-1 text-danger text-decoration-none btn-toggle-deleted-detail"
                                                        data-target="#deleted-detail-{{ $dr['meter_id'] }}">
                                                        <i class="fas fa-chevron-down me-1"></i> ดู {{ $dr['deleted_invoice_count'] }} บิล
                                                    </button>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark text-sm">{{ $dr['user_name'] }}</div>
                                                <small class="text-muted">บ้านเลขที่ {{ $dr['address'] }} • {{ $dr['zone_name'] }} / {{ $dr['subzone_name'] }}</small>
                                            </td>
                                            <td class="text-center">
                                                @if($dr['deleted_invoice_count'] > 0)
                                                    <span class="badge bg-danger text-white">{{ $dr['deleted_invoice_count'] }} รอบบิล</span>
                                                    <div class="text-xs text-muted mt-1 deleted-amount">{{ number_format($dr['deleted_total'], 2) }} ฿</div>
                                                @else
                                                    <span class="text-xs text-muted">-</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                @if($dr['paid_invoice_count'] > 0)
                                                    <span class="badge bg-success text-white">{{ $dr['paid_invoice_count'] }} ใบเสร็จ</span>
                                                @else
                                                    <span class="text-xs text-muted">0</span>
                                                @endif
                                            </td>
                                            <td class="text-num text-sm fw-bold">{{ number_format($dr['last_meter_recording'], 0) }}</td>
                                            <td class="text-center text-xs text-muted">{{ $dr['updated_at'] }}</td>
                                            <td class="text-center pe-3">
                                                <form action="{{ route('payment.search') }}" method="POST" class="d-inline mb-0">
                                                    @csrf
                                                    <input type="hidden" name="user_info" value="{{ $dr['meter_id'] }}">
                                                    <input type="hidden" name="status_filter" value="all">
                                                    <button type="submit" class="btn btn-outline-dark btn-xs mb-0 px-2 py-1">
                                                        <i class="fas fa-history me-1"></i> ดูประวัติย้อนหลัง
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                        @if ($dr['deleted_invoice_count'] > 0)
                                            <tr class="deleted-detail-row bg-light d-none" id="deleted-detail-{{ $dr['meter_id'] }}">
                                                <td colspan="7" class="p-2 ps-5">
                                                    <table class="table table-sm table-bordered mb-0 bg-white text-xs">
                                                        <thead>
                                                            <tr class="bg-gray-100">
                                                                <th>สถานะ</th>
                                                                <th>เลขใบแจ้งหนี้/ใบเสร็จ</th>
                                                                <th>รอบบิล</th>
                                                                <th class="text-num">ก่อนจด</th>
                                                                <th class="text-num">หลังจด</th>
                                                                <th class="text-num">ใช้น้ำ</th>
                                                                <th class="text-num">ยอดเงิน</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($dr['items'] as $dItem)
                                                                <tr class="deleted-row">
                                                                    <td><span class="badge bg-danger text-white" style="font-size: 10px;">deleted</span></td>
                                                                    <td>{{ $dItem['inv_no'] }}</td>
                                                                    <td>{{ $dItem['period_name'] }}</td>
                                                                    <td class="text-num">{{ $dItem['lastmeter'] }}</td>
                                                                    <td class="text-num">{{ $dItem['currentmeter'] }}</td>
                                                                    <td class="text-num">{{ $dItem['water_used'] }}</td>
                                                                    <td class="text-num deleted-amount">{{ number_format($dItem['totalpaid'], 2) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="container text-center mt-5">
                <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" width="140" alt="no data" class="opacity-5 mb-3">
                <h4 class="text-muted">ไม่พบข้อมูลสถานะ deleted</h4>
                <p>ยังไม่มีมิเตอร์หรือใบแจ้งหนี้ที่ถูกยกเลิก (`status = deleted`) ในเงื่อนไขที่เลือก</p>
            </div>
        @endif
    @elseif (($searchMode ?? 'user') === 'period')
        @if (collect($periodReceipts ?? [])->isNotEmpty())
            <div class="container-fluid my-3 py-2">
                {{-- Sticky Batch Action & Quick Filter Toolbar --}}
                <div class="batch-print-toolbar p-3 mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-gradient-info px-3 py-2">
                                    <i class="fas fa-calendar-alt me-1"></i> รอบบิล: {{ $selectedPeriod->inv_p_name ?? '-' }}
                                </span>
                                <span class="text-sm text-dark">
                                    แสดงอยู่ <strong id="visibleReceiptCount">{{ $periodReceipts->count() }}</strong> ใบเสร็จ
                                    • ยอดรวม <strong class="text-primary" id="visibleTotalAmount">{{ number_format($periodReceipts->sum('totalpaid'), 2) }}</strong> ฿
                                    • เลือกแล้ว <strong class="text-success" id="selectedReceiptCount">0</strong> ใบ
                                </span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <form id="multiPrintForm" action="{{ route('payment.receipt_print_multi') }}" method="POST" target="_blank" class="d-inline-flex gap-2 mb-0">
                                @csrf
                                <div id="multiPrintHiddenInputs"></div>
                                <button type="button" id="btnPrintSelected" class="btn btn-success btn-sm mb-0" disabled>
                                    <i class="fas fa-print me-1"></i> พิมพ์ที่เลือก (<span id="btnPrintSelectedCount">0</span>)
                                </button>
                                <button type="button" id="btnPrintVisibleAll" class="btn btn-primary btn-sm mb-0">
                                    <i class="fas fa-copy me-1"></i> พิมพ์ทั้งหมดที่แสดง (<span id="btnPrintAllCount">{{ $periodReceipts->count() }}</span>)
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Quick Filter ในตาราง (ไม่ต้องรีโหลดหน้า) --}}
                    <div class="row g-2 mt-2 pt-2 border-top align-items-center">
                        <div class="col-md-4">
                            <select id="quickSubzoneFilter" class="form-control form-control-sm">
                                <option value="all">-- ทุกสายจด / โซน --</option>
                                @foreach ($periodSubzones ?? [] as $sz)
                                    <option value="{{ $sz['id'] }}">{{ $sz['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="text" id="quickTextFilter" class="form-control form-control-sm"
                                placeholder="🔍 กรองเร็ว: พิมพ์ชื่อผู้ใช้น้ำ, บ้านเลขที่, เลขมิเตอร์ หรือเลขใบเสร็จ...">
                        </div>
                        <div class="col-md-3 text-md-end text-xs text-muted">
                            <i class="fas fa-info-circle me-1"></i> กด Shift+คลิก เพื่อเลือกหลายแถวต่อเนื่อง
                        </div>
                    </div>
                </div>

                {{-- Compact Batch Receipt Table --}}
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-items-center mb-0 table-hover" id="periodReceiptsTable">
                                <thead class="bg-gray-100">
                                    <tr>
                                        <th class="text-center ps-3" style="width: 44px;">
                                            <div class="form-check d-flex justify-content-center mb-0">
                                                <input class="form-check-input" type="checkbox" id="checkAllVisible" title="เลือกทั้งหมดที่แสดงอยู่">
                                            </div>
                                        </th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">เลขใบเสร็จ</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">ผู้ใช้น้ำ / เลขมิเตอร์</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">ที่อยู่ / สายจด</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">ก่อน → หลัง (หน่วย)</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">ยอดสุทธิ (฿)</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">วันที่ชำระ</th>
                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center pe-3">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($periodReceipts as $r)
                                        @php
                                            $searchHaystack = mb_strtolower(implode(' ', [
                                                $r['receipt_no'],
                                                $r['user_name'],
                                                $r['meternumber'],
                                                $r['address'],
                                                $r['zone_name'],
                                                $r['subzone_name'],
                                            ]));
                                        @endphp
                                        <tr class="period-receipt-row"
                                            data-acc-trans-id="{{ $r['acc_trans_id'] }}"
                                            data-subzone-id="{{ $r['subzone_id'] }}"
                                            data-total="{{ $r['totalpaid'] }}"
                                            data-search="{{ $searchHaystack }}">
                                            <td class="text-center ps-3">
                                                <div class="form-check d-flex justify-content-center mb-0">
                                                    <input class="form-check-input receipt-select-checkbox"
                                                        type="checkbox"
                                                        value="{{ $r['acc_trans_id'] }}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-primary text-sm">{{ $r['receipt_no'] }}</div>
                                                @if ($r['invoice_count'] > 1)
                                                    <button type="button"
                                                        class="btn btn-link btn-xs p-0 text-info text-decoration-none btn-toggle-detail"
                                                        data-target="#detail-trans-{{ $r['acc_trans_id'] }}">
                                                        <i class="fas fa-chevron-down me-1"></i> รวม {{ $r['invoice_count'] }} รอบบิล
                                                    </button>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark text-sm">
                                                    {{ $r['user_name'] }}
                                                    @if (($r['meter_status'] ?? 'active') === 'deleted')
                                                        <span class="badge bg-danger text-white ms-1" style="font-size: 10px;">ยกเลิกมิเตอร์</span>
                                                    @endif
                                                <small class="text-muted">
                                                    <i class="fas fa-tachometer-alt me-1"></i>{{ $r['meternumber'] }}
                                                    @if ($r['submeter_name'] !== '')
                                                        ({{ $r['submeter_name'] }})
                                                    @endif
                                                </small>
                                            </td>
                                            <td>
                                                <div class="text-sm text-dark">{{ $r['address'] }}</div>
                                                <small class="text-muted">{{ $r['zone_name'] }} / {{ $r['subzone_name'] }}</small>
                                            </td>
                                            <td class="text-num text-sm">
                                                <span>{{ number_format($r['lastmeter'], 0) }} → {{ number_format($r['currentmeter'], 0) }}</span>
                                                <div class="text-xs text-info fw-bold">{{ number_format($r['water_used'], 0) }} หน่วย</div>
                                            </td>
                                            <td class="text-num fw-bold text-dark text-sm">
                                                {{ number_format($r['totalpaid'], 2) }}
                                            </td>
                                            <td class="text-center text-sm text-muted">
                                                {{ $r['paid_date'] }}
                                            </td>
                                            <td class="text-center pe-3">
                                                <div class="d-inline-flex gap-1">
                                                    <a href="{{ route('payment.receipt_print_history', $r['acc_trans_id']) }}"
                                                        target="_blank"
                                                        class="btn btn-outline-primary btn-xs mb-0 px-2 py-1"
                                                        title="พิมพ์ใบเสร็จนี้">
                                                        <i class="fas fa-print"></i> พิมพ์
                                                    </a>
                                                    <form action="{{ route('payment.destroy', $r['acc_trans_id']) }}"
                                                        method="post"
                                                        class="d-inline mb-0"
                                                        onsubmit="return confirm('ยืนยันการยกเลิกใบเสร็จนี้? การกระทำนี้ไม่สามารถย้อนกลับได้');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-outline-danger btn-xs mb-0 px-2 py-1" title="ยกเลิกใบเสร็จ">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        @if ($r['invoice_count'] > 1)
                                            <tr class="period-receipt-detail bg-light d-none" id="detail-trans-{{ $r['acc_trans_id'] }}" data-parent-trans="{{ $r['acc_trans_id'] }}">
                                                <td colspan="8" class="p-2 ps-5">
                                                    <table class="table table-sm table-bordered mb-0 bg-white text-xs">
                                                        <thead>
                                                            <tr class="bg-gray-100">
                                                                <th>รอบบิล</th>
                                                                <th>เลขใบแจ้งหนี้</th>
                                                                <th class="text-num">ก่อนจด</th>
                                                                <th class="text-num">หลังจด</th>
                                                                <th class="text-num">ใช้น้ำ</th>
                                                                <th class="text-num">ค่าน้ำ</th>
                                                                <th class="text-num">บริการ</th>
                                                                <th class="text-num">VAT</th>
                                                                <th class="text-num">รวม</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($r['items'] as $item)
                                                                <tr>
                                                                    <td>{{ $item['period_name'] }}</td>
                                                                    <td>{{ $item['inv_no'] }}</td>
                                                                    <td class="text-num">{{ $item['lastmeter'] }}</td>
                                                                    <td class="text-num">{{ $item['currentmeter'] }}</td>
                                                                    <td class="text-num">{{ $item['water_used'] }}</td>
                                                                    <td class="text-num">{{ number_format($item['paid'], 2) }}</td>
                                                                    <td class="text-num">{{ number_format($item['reserve_meter'], 2) }}</td>
                                                                    <td class="text-num">{{ number_format($item['vat'], 2) }}</td>
                                                                    <td class="text-num fw-bold">{{ number_format($item['totalpaid'], 2) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="container text-center mt-5">
                <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" width="140" alt="no data" class="opacity-5 mb-3">
                <h4 class="text-muted">ไม่พบรายการชำระเงินในรอบบิล {{ $selectedPeriod->inv_p_name ?? '' }}</h4>
                <p>ยังไม่มีใบเสร็จที่ชำระเงินแล้วในรอบบิลที่เลือก</p>
            </div>
        @endif
    @elseif (collect($inv_by_budgetyear)->isNotEmpty() || !empty($searchedMeter))
        @php
            $firstItem = $inv_by_budgetyear[0][0] ?? null;
            $meterInfo = is_array($firstItem) ? ($firstItem['tw_meter_infos'] ?? null) : ($searchedMeter ? $searchedMeter->toArray() : null);
            $userInfo = is_array($meterInfo) ? ($meterInfo['user'] ?? null) : null;
            $meterStatus = $meterInfo['status'] ?? ($searchedMeter?->status ?? 'active');
            $curStatusFilter = $statusFilter ?? request('status_filter', 'paid');
        @endphp

        <div class="container-fluid my-3 py-3">
            @if ($meterStatus === 'deleted')
                <div class="alert alert-danger d-flex flex-wrap justify-content-between align-items-center gap-2 text-white shadow-sm mb-3">
                    <div>
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>มิเตอร์นี้ถูกยกเลิกแล้ว (Status: deleted)</strong>
                        — แสดงข้อมูลย้อนหลังเพื่อการตรวจสอบเท่านั้น ไม่สามารถออกใบเสร็จรับเงินใหม่ได้
                    </div>
                    @if ($curStatusFilter !== 'all' && !empty($meterInfo['meter_id']))
                        <form action="{{ route('payment.search') }}" method="POST" class="mb-0">
                            @csrf
                            <input type="hidden" name="user_info" value="{{ $meterInfo['meter_id'] }}">
                            <input type="hidden" name="status_filter" value="all">
                            <button type="submit" class="btn btn-sm btn-white text-danger fw-bold mb-0">
                                <i class="fas fa-history me-1"></i> ดูบิลย้อนหลังทั้งหมด (Paid + Deleted)
                            </button>
                        </form>
                    @endif
                </div>
            @endif
            <div class="row">
                
                {{-- Left Sidebar: Budget Year Navigation --}}
                <div class="col-lg-3 mb-4">
                    <div class="position-sticky top-1" style="z-index: 99;">
                        <h6 class="text-secondary ps-2">เลือกปีงบประมาณ</h6>
                        @foreach ($inv_by_budgetyear as $budgetyear)
                            @php
                                $byInfo = $budgetyear[0]['invoice_period']['budgetyear'] ?? null;
                                $byId = $budgetyear[0]['invoice_period']['budgetyear_id'] ?? 'unknown';
                                $isActive = ($byInfo['status'] ?? '') == 'active';
                                $lastmeter_sum = collect($budgetyear)->sum('lastmeter');
                                $currentmeter_sum = collect($budgetyear)->sum('currentmeter');
                                $net = $currentmeter_sum - $lastmeter_sum;
                                $inv_period_count = collect($budgetyear)->count();
                            @endphp
                            
                            <div class="card mb-3 budgetyear-div">
                                <span class="mask {{ $isActive ? 'bg-gradient-info' : 'bg-gradient-dark' }} opacity-9 border-radius-xl"></span>
                                <div class="card-body p-3 position-relative">
                                    <a href="#by{{ $byId }}" class="text-decoration-none">
                                        <div class="row">
                                            <div class="col-12 d-flex justify-content-between align-items-center">
                                                <div class="icon icon-shape bg-white shadow text-center border-radius-md">
                                                    <i class="ni ni-calendar-grid-58 text-dark text-gradient text-lg opacity-10"></i>
                                                </div>
                                                <div class="text-end">
                                                    <span class="text-white text-sm d-block opacity-8">ปีงบประมาณ</span>
                                                    <h5 class="text-white font-weight-bolder mb-0">
                                                        {{ $byInfo['budgetyear_name'] ?? '-' }}
                                                    </h5>
                                                </div>
                                            </div>
                                            <div class="col-12 mt-3 pt-2 border-top border-white-50">
                                                <div class="d-flex justify-content-between text-white text-sm">
                                                    <span><i class="ni ni-paper-diploma me-1"></i> {{ $inv_period_count }} รอบบิล</span>
                                                    <span><i class="ni ni-drop me-1"></i> {{ number_format($net) }} ลิตร</span>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Right Content: Invoices --}}
                <div class="col-lg-9">
                    
                    {{-- User Profile Card --}}
                    @if($userInfo || $meterInfo)
                    <div class="card card-body mb-4 shadow-sm {{ $meterStatus === 'deleted' ? 'deleted-meter-card' : 'border-0' }}" id="profile">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-xl position-relative me-3">
                                    <img src="{{ asset('soft-ui/assets/img/bruce-mars.jpg') }}" alt="profile" class="w-100 border-radius-lg shadow-sm">
                                </div>
                                <div>
                                    <h5 class="mb-1 font-weight-bolder text-dark">
                                        {{ trim(($userInfo['firstname'] ?? '') . ' ' . ($userInfo['lastname'] ?? '')) ?: '-' }}
                                        <span class="text-muted text-sm fw-normal ms-2"><i class="fas fa-tachometer-alt"></i> {{ $meterInfo['meternumber'] ?? '-' }}</span>
                                        @if ($meterStatus === 'deleted')
                                            <span class="badge bg-danger text-white ms-2" style="font-size: 11px;">🗑️ ยกเลิกมิเตอร์ (deleted)</span>
                                        @elseif ($meterStatus === 'inactive')
                                            <span class="badge bg-warning text-dark ms-2" style="font-size: 11px;">⏸️ ระงับใช้งาน (inactive)</span>
                                        @else
                                            <span class="badge bg-success text-white ms-2" style="font-size: 11px;">✓ ใช้งานปกติ</span>
                                        @endif
                                    </h5>
                                    <p class="mb-0 text-sm text-secondary">
                                        <i class="fas fa-map-marker-alt text-danger me-1"></i>
                                        {{ $meterInfo['undertake_subzone']['undertake_subzone_name'] ?? '-' }} ::
                                        {{ $meterInfo['meter_address'] ?: ($userInfo['address'] ?? '-') }}
                                        {{ $meterInfo['undertake_zone']['undertake_zone_name'] ?? '-' }}
                                        ต.{{ $userInfo['user_tambon']['tambon_name'] ?? '-' }}
                                        อ.{{ $userInfo['user_district']['district_name'] ?? '-' }}
                                        จ.{{ $userInfo['user_province']['province_name'] ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if (collect($inv_by_budgetyear)->isEmpty())
                        <div class="card card-body text-center py-5 border shadow-xs">
                            <i class="fas fa-folder-open fa-2x text-muted mb-2"></i>
                            <h6 class="text-muted mb-1">ไม่พบรายการบิลในสถานะ "{{ $curStatusFilter }}" สำหรับมิเตอร์นี้</h6>
                            @if ($curStatusFilter !== 'all' && !empty($meterInfo['meter_id']))
                                <form action="{{ route('payment.search') }}" method="POST" class="mt-2 mb-0">
                                    @csrf
                                    <input type="hidden" name="user_info" value="{{ $meterInfo['meter_id'] }}">
                                    <input type="hidden" name="status_filter" value="all">
                                    <button type="submit" class="btn btn-sm btn-outline-primary mb-0">
                                        <i class="fas fa-history me-1"></i> แสดงบิลทุกสถานะ (ชำระแล้ว + ลบแล้ว)
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Invoice Lists by Budget Year --}}
                    @foreach ($inv_by_budgetyear as $budgetyear)
                        @php
                            $grouped = collect($budgetyear)->groupBy(function ($item, $idx) {
                                return !empty($item['acc_trans_id_fk'])
                                    ? 'trans_' . $item['acc_trans_id_fk']
                                    : 'deleted_inv_' . ($item['id'] ?? $idx);
                            });
                            $byInfoLoop = $budgetyear[0]['invoice_period']['budgetyear'] ?? null;
                            $yearId = $budgetyear[0]['invoice_period']['budgetyear_id'] ?? 'unknown';
                            $yearName = $byInfoLoop['budgetyear_name'] ?? '-';
                            $isYearActive = ($byInfoLoop['status'] ?? '') == 'active';
                        @endphp

                        <div class="mb-5 scroll-mt-5" id="by{{ $yearId }}" style="scroll-margin-top: 20px;">
                            <div class="d-flex align-items-center mb-3">
                                <span class="badge {{ $isYearActive ? 'bg-gradient-info' : 'bg-gradient-secondary' }} me-2 p-2">
                                    <i class="ni ni-bookmark-04 text-lg"></i>
                                </span>
                                <h4 class="mb-0 text-dark">ปีงบประมาณ {{ $yearName }}</h4>
                            </div>

                            @foreach ($grouped as $groupKey => $group)
                                @php
                                    $acc_trans_id = $group[0]['acc_trans_id_fk'] ?? null;
                                    $allDeleted = collect($group)->every(fn ($g) => ($g['status'] ?? '') === 'deleted');
                                    $hasDeleted = collect($group)->contains(fn ($g) => ($g['status'] ?? '') === 'deleted');
                                    $docLabel = $allDeleted
                                        ? ('บิลยกเลิก/ลบแล้ว: ' . ($group[0]['full_inv_no'] ?? $group[0]['inv_no'] ?? $group[0]['id'] ?? '-'))
                                        : ('ใบเสร็จเลขที่: ' . ($group[0]['full_inv_no'] ?? $group[0]['inv_no'] ?? $acc_trans_id));
                                @endphp
                                <div class="card mb-4 shadow-sm {{ $allDeleted ? 'deleted-receipt-card' : 'border-1' }}">
                                    <div class="card-header bg-light p-3">
                                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                                            <div>
                                                <h6 class="mb-0 {{ $allDeleted ? 'text-danger' : 'text-primary' }}">
                                                    <i class="fas {{ $allDeleted ? 'fa-trash-alt' : 'fa-file-invoice-dollar' }} me-1"></i>
                                                    {{ $docLabel }}
                                                    @if ($allDeleted)
                                                        <span class="badge bg-danger text-white ms-2" style="font-size: 11px;">deleted</span>
                                                    @elseif ($hasDeleted)
                                                        <span class="badge bg-warning text-dark ms-2" style="font-size: 11px;">มีรายการถูกลบ</span>
                                                    @elseif ($meterStatus === 'deleted')
                                                        <span class="badge bg-secondary text-white ms-2" style="font-size: 11px;">มิเตอร์เดิมถูกยกเลิก</span>
                                                    @endif
                                                </h6>
                                                <small class="text-muted">
                                                    {{ $allDeleted ? 'วันที่ยกเลิก/อัปเดต:' : 'วันที่ชำระ:' }}
                                                    {{ !empty($group[0]['updated_at']) ? date('d/m/Y', strtotime($group[0]['updated_at'])) : '-' }}
                                                </small>
                                            </div>
                                            @if(!$allDeleted && !empty($acc_trans_id))
                                            <div class="d-flex gap-2 mt-2 mt-sm-0">
                                                <a href="{{ route('payment.receipt_print_history', $acc_trans_id) }}" target="_blank" class="btn btn-outline-primary btn-sm mb-0">
                                                    <i class="fas fa-print me-1"></i> พิมพ์
                                                </a>
                                                @if ($meterStatus !== 'deleted')
                                                <form action="{{ route('payment.destroy', $acc_trans_id) }}" method="post" onsubmit="return confirm('ยืนยันการยกเลิกใบเสร็จนี้? การกระทำนี้ไม่สามารถย้อนกลับได้');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm mb-0">
                                                        <i class="fas fa-ban me-1"></i> ยกเลิก
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                            @elseif ($allDeleted)
                                                <span class="badge bg-light text-danger border border-danger">ข้อมูลอ้างอิงย้อนหลัง (ไม่สามารถพิมพ์ใบเสร็จได้)</span>
                                            @endif
                                        </div>
                                    </div>
                                    
                                    <div class="card-body p-0">
                                        <div class="table-responsive">
                                            <table class="table align-items-center mb-0 table-striped">
                                                <thead class="bg-gray-100">
                                                    <tr>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">สถานะ</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">ใบแจ้งหนี้</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">รอบบิล</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">ก่อนจด</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">หลังจด</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">ใช้น้ำ</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">ค่าน้ำ</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">บริการ</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num">Vat</th>
                                                        <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-num pe-4">รวม</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @php $totalpaid = 0; @endphp
                                                    @foreach ($group as $invoice)
                                                        @php
                                                            $invStatus = $invoice['status'] ?? 'paid';
                                                            $isRowDeleted = $invStatus === 'deleted';
                                                            if (!$isRowDeleted) {
                                                                $totalpaid += $invoice['totalpaid'];
                                                            }
                                                        @endphp
                                                        <tr class="{{ $isRowDeleted ? 'deleted-row' : '' }}">
                                                            <td class="ps-2">
                                                                @if ($isRowDeleted)
                                                                    <span class="badge bg-danger text-white" style="font-size: 10px;">deleted</span>
                                                                @elseif ($invoice['totalpaid'] == 0)
                                                                    <a href="javascript:;" class="text-danger del_dup_inv" data-inv_id="{{ $invoice['id'] }}" title="ลบรายการซ้ำ">
                                                                        <i class="fas fa-trash-alt"></i>
                                                                    </a>
                                                                @else
                                                                    <span class="badge bg-success text-white" style="font-size: 10px;">ชำระแล้ว</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-center font-weight-bold {{ $isRowDeleted ? 'text-danger' : '' }}">{{ $invoice['full_inv_no'] ?? $invoice['inv_no'] ?? $invoice['id'] }}</td>
                                                            <td>
                                                                <span class="badge badge-dot me-4">
                                                                    <i class="{{ $isRowDeleted ? 'bg-danger' : 'bg-info' }}"></i>
                                                                    <span class="text-dark text-xs">{{ $invoice['invoice_period']['inv_p_name'] ?? '-' }}</span>
                                                                </span>
                                                            </td>
                                                            <td class="text-num text-sm">{{ $invoice['lastmeter'] }}</td>
                                                            <td class="text-num text-sm">{{ $invoice['currentmeter'] }}</td>
                                                            <td class="text-num text-sm fw-bold text-dark">{{ $invoice['water_used'] }}</td>
                                                            <td class="text-num text-sm">{{ $invoice['inv_type'] == 'u' ? number_format($invoice['paid'], 2) : '-' }}</td>
                                                            <td class="text-num text-sm">{{ $invoice['inv_type'] == 'r' ? number_format(10, 2) : '-' }}</td>
                                                            <td class="text-num text-sm">{{ number_format($invoice['vat'], 2) }}</td>
                                                            <td class="text-num fw-bold pe-4 {{ $isRowDeleted ? 'deleted-amount' : 'text-dark' }}">{{ number_format($invoice['totalpaid'], 2) }}</td>
                                                        </tr>
                                                    @endforeach
                                                    <tr class="bg-gray-50">
                                                        <td colspan="9" class="text-end text-uppercase text-secondary text-xs font-weight-bolder opacity-7">
                                                            ยอดรวมสุทธิ
                                                        </td>
                                                        <td class="text-num font-weight-bolder text-primary text-sm pe-4">
                                                            {{ number_format($totalpaid, 2) }} ฿
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach

                </div>
            </div>
        </div>
    @else
        {{-- กรณีไม่มีข้อมูล --}}
        @if(request()->isMethod('post') || request()->hasAny(['user_info', 'inv_period_id_fk', 'inv_no', 'status_filter']))
            <div class="container text-center mt-5">
                <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" width="150" alt="no data" class="opacity-5 mb-3">
                <h4 class="text-muted">ไม่พบประวัติการชำระเงิน</h4>
                <p>กรุณาลองค้นหาใหม่อีกครั้ง หรือผู้ใช้นี้ยังไม่มีการชำระเงินในระบบ</p>
            </div>
        @endif
    @endif

@endsection

@section('script')
    <script src="https://www.jqueryscript.net/demo/Export-Html-Table-To-Excel-Spreadsheet-using-jQuery-table2excel/src/jquery.table2excel.js"></script>
    {{-- <script src="https://code.jquery.com/ui/1.13.1/jquery-ui.js"></script> --}} <script>
        $(document).ready(function() {
            // Setup Select2
            $('.js-example-basic-single').select2({
                placeholder: "ค้นหาผู้ใช้น้ำ...",
                allowClear: true,
                width: '100%' // สำคัญ: บังคับให้เต็มจอ
            });

            // Hide Preloader
            $('.preloader-wrapper').fadeOut();
        });

        // Event เมื่อเลือก User ใน Select2 หรือเปลี่ยนรอบบิล ให้ Submit Form ทันที
        $('.js-example-basic-single').on('select2:select', function (e) {
            $('.preloader-wrapper').removeClass('hidden').fadeIn();
            $('#searchform').submit();
        });

        $('#invPeriodSelect, #statusFilterSelect').on('change', function () {
            $('.preloader-wrapper').removeClass('hidden').fadeIn();
            $('#searchform').submit();
        });

        // ====== Deleted Mode: Quick Filter & Detail Toggle ======
        (function () {
            const $delRows = $('.deleted-summary-row');
            if ($delRows.length === 0) return;

            function applyDeletedQuickFilter() {
                const sz = $('#deletedSubzoneFilter').val() || 'all';
                const kw = ($('#deletedTextFilter').val() || '').toLowerCase().trim();
                let visCount = 0;
                let visInvCount = 0;

                $delRows.each(function () {
                    const $row = $(this);
                    const matchSz = sz === 'all' || String($row.data('subzone-id') || '') === String(sz);
                    const matchKw = kw === '' || String($row.data('search') || '').includes(kw);
                    const show = matchSz && matchKw;
                    const meterId = $row.data('meter-id');

                    $row.toggleClass('d-none', !show);
                    if (!show) {
                        $(`#deleted-detail-${meterId}`).addClass('d-none');
                    } else {
                        visCount++;
                        visInvCount += parseInt($row.data('inv-count') || 0, 10);
                    }
                });

                $('#visibleDeletedCount').text(visCount);
                $('#visibleDeletedInvCount').text(visInvCount);
            }

            $('#deletedSubzoneFilter').on('change', applyDeletedQuickFilter);
            $('#deletedTextFilter').on('input', applyDeletedQuickFilter);
            $(document).on('click', '.btn-toggle-deleted-detail', function () {
                const target = $(this).data('target');
                $(target).toggleClass('d-none');
            });
        })();

        // ====== Batch Period Mode: Quick Filter, Select All / Shift+Click, and Multi-Print ======
        (function () {
            const $rows = $('.period-receipt-row');
            if ($rows.length === 0) return;

            let lastCheckedRowIndex = null;
            let lastCheckboxShiftKey = false;

            function getVisibleRows() {
                return $rows.filter(':not(.d-none)');
            }

            function syncSelectionSummary() {
                const $visible = getVisibleRows();
                let visibleTotal = 0;
                $visible.each(function () {
                    visibleTotal += parseFloat($(this).data('total')) || 0;
                });

                const $checkedVisible = $visible.find('.receipt-select-checkbox:checked');
                const $checkedAll = $rows.find('.receipt-select-checkbox:checked');
                const selectedCount = $checkedAll.length;
                const visibleCount = $visible.length;

                $('#visibleReceiptCount').text(visibleCount);
                $('#visibleTotalAmount').text(visibleTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                $('#selectedReceiptCount').text(selectedCount);
                $('#btnPrintSelectedCount').text(selectedCount);
                $('#btnPrintAllCount').text(visibleCount);

                $('#btnPrintSelected').prop('disabled', selectedCount === 0);
                $('#btnPrintVisibleAll').prop('disabled', visibleCount === 0);

                const allVisibleChecked = visibleCount > 0 && $checkedVisible.length === visibleCount;
                const someVisibleChecked = $checkedVisible.length > 0 && !allVisibleChecked;
                const checkAllEl = document.getElementById('checkAllVisible');
                if (checkAllEl) {
                    checkAllEl.checked = allVisibleChecked;
                    checkAllEl.indeterminate = someVisibleChecked;
                }

                $rows.each(function () {
                    const isChecked = $(this).find('.receipt-select-checkbox').is(':checked');
                    $(this).toggleClass('is-selected', isChecked);
                });
            }

            function applyQuickFilters() {
                const subzoneFilter = $('#quickSubzoneFilter').val() || 'all';
                const keyword = ($('#quickTextFilter').val() || '').toLowerCase().trim();

                $rows.each(function () {
                    const $row = $(this);
                    const rowSubzone = String($row.data('subzone-id') || '');
                    const rowSearch = String($row.data('search') || '');
                    const transId = $row.data('acc-trans-id');

                    const matchesSubzone = subzoneFilter === 'all' || rowSubzone === String(subzoneFilter);
                    const matchesText = keyword === '' || rowSearch.includes(keyword);
                    const isVisible = matchesSubzone && matchesText;

                    $row.toggleClass('d-none', !isVisible);
                    if (!isVisible) {
                        $(`#detail-trans-${transId}`).addClass('d-none');
                    }
                });

                syncSelectionSummary();
            }

            $('#quickSubzoneFilter').on('change', applyQuickFilters);
            $('#quickTextFilter').on('input', applyQuickFilters);

            $('#checkAllVisible').on('change', function () {
                const checked = this.checked;
                getVisibleRows().find('.receipt-select-checkbox').prop('checked', checked);
                syncSelectionSummary();
            });

            $(document).on('click', '.period-receipt-row', function (e) {
                if ($(e.target).closest('a, button, form, input').length > 0) {
                    return;
                }
                const $cb = $(this).find('.receipt-select-checkbox');
                const nextChecked = !$cb.prop('checked');
                $cb.prop('checked', nextChecked).trigger('change', [e.shiftKey]);
            });

            $(document).on('click', '.receipt-select-checkbox', function (e) {
                lastCheckboxShiftKey = Boolean(e.shiftKey);
            });

            $(document).on('change', '.receipt-select-checkbox', function (e, isShiftFromRow) {
                const $visibleCheckboxes = getVisibleRows().find('.receipt-select-checkbox');
                const currentIdx = $visibleCheckboxes.index(this);
                const useShift = Boolean(e.shiftKey || isShiftFromRow || lastCheckboxShiftKey);
                lastCheckboxShiftKey = false;

                if (useShift && lastCheckedRowIndex !== null && currentIdx !== -1) {
                    const start = Math.min(lastCheckedRowIndex, currentIdx);
                    const end = Math.max(lastCheckedRowIndex, currentIdx);
                    const state = this.checked;
                    $visibleCheckboxes.slice(start, end + 1).prop('checked', state);
                }

                if (currentIdx !== -1) {
                    lastCheckedRowIndex = currentIdx;
                }
                syncSelectionSummary();
            });

            $(document).on('click', '.btn-toggle-detail', function (e) {
                e.stopPropagation();
                const target = $(this).data('target');
                $(target).toggleClass('d-none');
            });

            function submitMultiPrint(ids) {
                if (!ids.length) return;
                const $container = $('#multiPrintHiddenInputs');
                $container.empty();
                ids.forEach((id) => {
                    $container.append($('<input>', { type: 'hidden', name: 'acc_trans_ids[]', value: id }));
                });
                document.getElementById('multiPrintForm').submit();
            }

            $('#btnPrintSelected').on('click', function () {
                const ids = $rows.find('.receipt-select-checkbox:checked').map(function () {
                    return $(this).val();
                }).get();

                if (ids.length > 80 && !confirm(`คุณกำลังสั่งพิมพ์ใบเสร็จ ${ids.length} ใบพร้อมกัน ยืนยันหรือไม่?`)) {
                    return;
                }
                submitMultiPrint(ids);
            });

            $('#btnPrintVisibleAll').on('click', function () {
                const ids = getVisibleRows().map(function () {
                    return $(this).data('acc-trans-id');
                }).get();

                if (!ids.length) return;
                if (ids.length > 50 && !confirm(`คุณกำลังสั่งพิมพ์ใบเสร็จทั้งหมด ${ids.length} ใบในรายการที่แสดง ยืนยันหรือไม่?`)) {
                    return;
                }
                submitMultiPrint(ids);
            });

            syncSelectionSummary();
        })();

        // Delete Logic
        $(document).on('click', '.del_dup_inv', function(){
            let inv_id = $(this).data('inv_id');
            if(confirm('ต้องการลบข้อมูลรายการนี้ใช่หรือไม่? (การกระทำนี้ไม่สามารถย้อนกลับได้)')) {
                // แก้ไข URL จาก invioice เป็น invoice
                $.get('/invoice/delete_duplicate_inv/' + inv_id)
                .done(function(res) {
                    alert('ลบข้อมูลสำเร็จ');
                    location.reload(); // รีโหลดหน้าเพื่ออัปเดตข้อมูล
                })
                .fail(function() {
                    alert('เกิดข้อผิดพลาดในการลบข้อมูล');
                });
            }
        });
    </script>
@endsection