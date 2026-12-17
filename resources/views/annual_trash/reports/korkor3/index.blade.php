@extends('annual_trash.layout')

@section('title_page', 'ทะเบียนคุมผู้ชำระค่าธรรมเนียม (กค.3)')
@section('nav-header', 'รายงาน')
@section('nav-main', 'ทะเบียนคุม กค.3')
@section('nav-current', 'ทะเบียนคุมผู้ชำระค่าธรรมเนียม (กค.3)')
@section('page-topic', 'ทะเบียนคุมผู้ชำระค่าธรรมเนียม (กค.3)')

@section('content')
    <div class="container-fluid py-2">
        
        {{-- SECTION 1: Dashboard สรุปยอดเงิน --}}
        <div class="row g-3 mb-4 no-print">
            {{-- Card 1: จำนวนราย --}}
            <div class="col-xl-3 col-sm-6">
                <div class="card h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-sm mb-1 text-secondary">ลูกหนี้ทั้งหมด</p>
                            <h4 class="mb-0">{{ number_format($totalItems) }} ราย</h4>
                            <span class="text-success text-xs font-weight-bolder">ปีงบ {{ $fiscalYear }}</span>
                        </div>
                        <div class="icon icon-lg icon-shape bg-gradient-dark shadow-dark text-center border-radius-xl">
                            <i class="fas fa-users opacity-10"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 2: ยอดประเมินรวม --}}
            <div class="col-xl-3 col-sm-6">
                <div class="card h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-sm mb-1 text-secondary">ยอดประเมินรวม</p>
                            <h4 class="mb-0">{{ number_format($totalRevenue, 2) }} ฿</h4>
                            <span class="text-xs text-secondary">เป้าหมายการจัดเก็บ</span>
                        </div>
                        <div class="icon icon-lg icon-shape bg-gradient-primary shadow-primary text-center border-radius-xl">
                            <i class="fas fa-money-bill-wave opacity-10"></i>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Card 3: เก็บได้แล้ว --}}
            <div class="col-xl-3 col-sm-6">
                <div class="card h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-sm mb-1 text-secondary">เก็บได้แล้ว</p>
                                <h4 class="mb-0 text-success">{{ number_format($totalCollected, 2) }} ฿</h4>
                            </div>
                            <div class="icon icon-lg icon-shape bg-gradient-success shadow-success text-center border-radius-xl">
                                <i class="fas fa-hand-holding-usd opacity-10"></i>
                            </div>
                        </div>
                        <div class="progress mt-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $collectionProgress }}%"></div>
                        </div>
                        <p class="mb-0 text-xs mt-1">ความคืบหน้า {{ number_format($collectionProgress, 1) }}%</p>
                    </div>
                </div>
            </div>

            {{-- Card 4: ค้างชำระ --}}
            <div class="col-xl-3 col-sm-6">
                <div class="card h-100">
                    <div class="card-body p-3 d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-sm mb-1 text-secondary">ค้างชำระ</p>
                            <h4 class="mb-0 text-danger">{{ number_format($totalOutstanding, 2) }} ฿</h4>
                            <span class="text-xs text-secondary">ที่ต้องติดตาม</span>
                        </div>
                        <div class="icon icon-lg icon-shape bg-gradient-danger shadow-danger text-center border-radius-xl">
                            <i class="fas fa-exclamation-circle opacity-10"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SECTION 2: Filter & Table --}}
        <div class="card">
            <div class="card-header p-3 pb-0">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="mb-0 text-primary font-weight-bold">
                            <i class="fas fa-book me-2"></i>ทะเบียนคุมผู้ชำระค่าธรรมเนียม (กค.3) ปีงบประมาณ {{ $fiscalYear }}
                        </h6>
                        @if(!empty($orgPrint['org_name']))
                            <small class="text-secondary">{{ $orgPrint['org_name'] }}</small>
                        @endif
                    </div>
                    <div class="d-flex gap-2 no-print">
                        <a href="{{ route('keptkayas.korkor3.export', request()->query()) }}" target="_blank" class="btn btn-outline-success btn-sm mb-0">
                            <i class="fas fa-file-excel me-1"></i> Export Excel
                        </a>
                        <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm mb-0">
                            <i class="fas fa-print me-1"></i> พิมพ์รายงาน
                        </button>
                    </div>
                </div>
                
                {{-- Form ค้นหา --}}
                <form action="{{ route('keptkayas.korkor3.index') }}" method="GET" class="no-print">
                    <div class="row bg-gray-100 border-radius-lg p-3 mx-0">
                        <div class="col-md-3">
                            <label class="form-label text-xs font-weight-bold">ค้นหา (ชื่อ / รหัสถัง)</label>
                            <div class="input-group input-group-outline bg-white">
                                <input type="text" name="search" class="form-control" value="{{ request('search') }}" placeholder="พิมพ์คำค้นหา...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs font-weight-bold">ปีงบประมาณ</label>
                            <div class="input-group input-group-outline bg-white">
                                <select name="fy" class="form-control" onchange="this.form.submit()">
                                    @foreach($availableFiscalYears as $year)
                                        <option value="{{ $year }}" {{ $year == $fiscalYear ? 'selected' : '' }}>{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-xs font-weight-bold">สถานะการชำระ</label>
                            <div class="input-group input-group-outline bg-white">
                                <select name="status" class="form-control" onchange="this.form.submit()">
                                    <option value="">ทั้งหมด</option>
                                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>ค้างชำระ</option>
                                    <option value="paid" {{ request('status') == 'paid' ? 'selected' : '' }}>ชำระครบแล้ว</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary btn-sm mb-0 w-100">
                                <i class="fas fa-search"></i> ค้นหา
                            </button>
                        </div>
                        <div class="col-md-3 d-flex align-items-end justify-content-end">
                             @if(request('search') || request('status'))
                                <a href="{{ route('keptkayas.korkor3.index') }}" class="text-xs text-secondary font-weight-bold cursor-pointer">
                                    <i class="fas fa-times me-1"></i> ล้างการค้นหา
                                </a>
                             @endif
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body px-0 pb-2">
                <div class="table-responsive p-0">
                    <table class="table align-items-center mb-0 table-hover">
                        <thead class="bg-light">
                            <tr>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center" style="width: 5%">ลำดับ</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">ผู้ชำระภาษี / ที่อยู่</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 ps-2">รหัสทรัพย์สิน (ถัง)</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">ประเภท</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">ยอดประเมิน</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-end">ค้างชำระ</th>
                                <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 text-center">สถานะ</th>
                                <th class="text-secondary opacity-7"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($registries as $index => $item)
                                @php
                                    $bin = $item->AnnualTrash;
                                    $user = $bin?->user;
                                @endphp
                                <tr>
                                    <td class="align-middle text-center">
                                        <span class="text-secondary text-xs font-weight-bold">
                                            {{ $registries->firstItem() + $index }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex px-2 py-1">
                                            <div class="d-flex flex-column justify-content-center">
                                                <h6 class="mb-0 text-sm">{{ $user->firstname ?? '-' }} {{ $user->lastname ?? '' }}</h6>
                                                <p class="text-xs text-secondary mb-0">
                                                    <i class="fas fa-map-marker-alt text-xxs me-1"></i>
                                                    {{ Str::limit($user->address ?? '-', 30) }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <p class="text-xs font-weight-bold mb-0 text-primary">{{ $bin->bin_code ?? '-' }}</p>
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-sm bg-gradient-light text-dark">
                                            {{ $bin?->kpUserGroup?->usergroup_name ?? 'ทั่วไป' }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-end">
                                        <span class="text-secondary text-xs font-weight-bold">
                                            {{ number_format($item->annual_fee, 2) }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-end">
                                        @php $debt = $item->annual_fee - $item->total_paid_amt; @endphp
                                        <span class="text-xs font-weight-bold {{ $debt > 0 ? 'text-danger' : 'text-success' }}">
                                            {{ number_format($debt, 2) }}
                                        </span>
                                    </td>
                                    <td class="align-middle text-center text-sm">
                                        @if($item->status == 'paid')
                                            <span class="badge badge-sm bg-gradient-success">ครบถ้วน</span>
                                        @elseif($item->total_paid_amt > 0)
                                            <span class="badge badge-sm bg-gradient-warning">บางส่วน</span>
                                        @else
                                            <span class="badge badge-sm bg-gradient-danger">ค้างชำระ</span>
                                        @endif
                                    </td>
                                    <td class="align-middle no-print">
                                        @if($bin)
                                            <a href="{{ route('keptkayas.waste_bins.edit', [$bin->user_id, $bin->id]) }}" class="btn btn-link text-dark px-2 mb-0" data-bs-toggle="tooltip" title="แก้ไขข้อมูลถัง">
                                                <i class="fas fa-pencil-alt text-xs"></i>
                                            </a>
                                            <a href="{{ route('keptkayas.annual_payments.show', $item->id) }}" class="btn btn-link text-primary px-2 mb-0" data-bs-toggle="tooltip" title="ไปหน้าชำระเงิน">
                                                <i class="fas fa-coins text-xs"></i>
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center p-4">
                                        <div class="text-secondary opacity-5">
                                            <i class="fas fa-folder-open fa-3x mb-3"></i>
                                            <p>ไม่พบข้อมูลในทะเบียนคุม ปี {{ $fiscalYear }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div class="d-flex justify-content-center mt-3 no-print">
                    {{ $registries->appends(request()->input())->links('pagination::bootstrap-5') }}
                </div>

                @if(!empty($documentSignatories['slots']))
                    <div class="mt-4 pt-3 px-3 border-top">
                        @include('components.document_signatories', ['signatoryData' => $documentSignatories])
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection