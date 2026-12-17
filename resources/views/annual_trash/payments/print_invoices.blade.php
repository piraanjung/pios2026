@extends('annual_trash.layout')
@section('page-topic', 'พิมพ์ใบแจ้งหนี้')
@section('nav-current', 'พิมพ์ใบแจ้งหนี้')
@section('nav-keptkayas.annual_payments.invoice', 'active')
@section('route-header')
 {{ route('keptkayas.annual_payments.invoice') }}
@endsection
@section('nav-main', 'ออกใบแจ้งหนี้')


@section('content')
    <div class="container my-3">
        <div class="text-end mb-3 no-print">
            <button class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="fas fa-print me-1"></i> พิมพ์ใบแจ้งหนี้
            </button>
            <a href="{{ route('keptkayas.annual_payments.invoice') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> กลับหน้าใบแจ้งหนี้
            </a>
        </div>
        @foreach($invoicesByUser as $invoice)
            @php
                $firstInv = $invoice[0];
                $invUser = $firstInv->AnnualTrash?->user;
                $invMember = $invUser?->annualTrashMember;
            @endphp
            <div class="card shadow-sm mb-4 print-page-break border">
                <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h5 class="mb-0 fw-bold">{{ $orgPrint['org_name'] ?? ($orgInfos['org_name'] ?? 'องค์กรปกครองส่วนท้องถิ่น') }}</h5>
                        @if(!empty($orgPrint['full_address']))
                            <div class="text-xs text-secondary">{{ $orgPrint['full_address'] }}</div>
                        @endif
                        @if(!empty($orgPrint['tax_id_formatted']) && $orgPrint['tax_id_formatted'] !== '-')
                            <div class="text-xs text-secondary">เลขประจำตัวผู้เสียภาษีอากร: {{ $orgPrint['tax_id_formatted'] }}</div>
                        @endif
                    </div>
                    <div class="text-end">
                        <span class="badge bg-dark">ใบแจ้งหนี้ค่าจัดเก็บขยะรายปี</span>
                        <div class="text-xs text-secondary mt-1">ปีงบประมาณ {{ $firstInv->fiscal_year }}</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3 text-sm">
                        <div class="col-md-6">
                            <strong>เลขที่ใบแจ้งหนี้:</strong> AT-{{ $firstInv->fiscal_year }}-{{ str_pad($firstInv->id, 6, '0', STR_PAD_LEFT) }}
                        </div>
                        <div class="col-md-6 text-md-end">
                            <strong>วันที่ออกใบแจ้งหนี้:</strong> {{ optional($firstInv->created_at)->addYears(543)->format('d/m/Y') ?? '-' }}
                        </div>
                    </div>

                    <div class="row mb-4 text-sm">
                        <div class="col-md-6">
                            <strong>ผู้ใช้งาน:</strong> {{ trim(($invUser->prefix ?? '') . ($invUser->firstname ?? '') . ' ' . ($invUser->lastname ?? '')) ?: '-' }}
                            @if($invMember)
                                <span class="text-xs text-secondary">({{ $invMember->formatted_member_number }})</span>
                            @endif
                            <div class="text-xs text-secondary">ที่อยู่: {{ $invUser->address ?? '-' }} {{ $invUser?->user_zone?->zone_name ?? '' }}</div>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <strong>รอบชำระ:</strong> ปีงบประมาณ {{ $firstInv->fiscal_year }}
                        </div>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-striped">
                            <thead class="table-light">
                                <tr>
                                    <th>หมายเลขถัง</th>
                                    <th>ประเภท</th>
                                    <th class="text-end">ยอดที่ต้องชำระ</th>
                                    <th class="text-end">ชำระแล้ว</th>
                                    <th class="text-end">ค้างชำระ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $sum = 0;
                                    $vat = 0;
                                @endphp
                                @foreach ($invoice as $bin)
                                    @php
                                        $diff = max((float) $bin->annual_fee - (float) $bin->total_paid_amt, 0);
                                        $sum += $diff;
                                    @endphp
                                    <tr>
                                        <td>{{ $bin->AnnualTrash->bin_code ?? '-' }}</td>
                                        <td>{{ $bin->AnnualTrash?->kpUserGroup?->usergroup_name ?? ($bin->AnnualTrash->bin_type ?? '-') }}</td>
                                        <td class="text-end">{{ number_format($bin->annual_fee, 2) }} บาท</td>
                                        <td class="text-end">{{ number_format($bin->total_paid_amt, 2) }} บาท</td>
                                        <td class="text-end fw-bold">{{ number_format($diff, 2) }} บาท</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td colspan="4" class="text-end">ภาษี 7%</td>
                                    <td class="text-end">{{ number_format($vat, 2) }} บาท</td>
                                </tr>
                                <tr class="fw-bold">
                                    <td colspan="4" class="text-end">รวมค้างชำระ</td>
                                    <td class="text-end">{{ number_format($sum + $vat, 2) }} บาท</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($documentSignatories['slots']))
                        <div class="mt-4 pt-2 border-top">
                            @include('components.document_signatories', ['signatoryData' => $documentSignatories])
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <style>
        @media print {
            .sidenav, .navbar-main, .page-header, .annual-trash-hero-card, .no-print, .btn {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
            }
            .container {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-page-break {
                box-shadow: none !important;
                page-break-after: always;
                break-after: page;
            }
            .print-page-break:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
@endsection