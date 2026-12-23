@extends('layouts.print')

<?php
use App\Http\Controllers\Api\FunctionsController;

$index = 0;
$year = date('Y') + 543;
$year2 = date('y') + 43;
$a = 1;
$c2 = 1;

// หน้านี้ใช้เฉพาะโหมดกระดาษ A4 (หัวข้อ+เส้นตาราง+ข้อมูลเต็ม) — โหมด preprinted แยกไปหน้าอื่นแล้ว
$printMode = 'a4';
?>
@section('style')
    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    {{-- <script src="{{ asset('/js/jquery-1.11.3.min.js') }}"></script> --}}
    {{-- <script src="{{ asset('/js/ajax/libs/popper.js/1.14.3/umd/popper.min.js') }}"></script> --}}
    {{-- <script src="{{ asset('/js/bootstrap/4.5.2/js/bootstrap.min.js') }}"></script> --}}
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.css') }}">
    <style>
        * {
            font: 10.3pt "Sarabun";
            font-weight: bold;
            /* color:blue !important */
        }

        td {
            padding: 4.7pt !important;
            border: 1px solid black !important
        }

        .address {
            font-size: 10pt;
        }

        .address2 {
            font-size: 10pt;
        }

        .number {
            padding-top: 2px !important;
            padding-bottom: 2px !important
        }

        .t2-pr-3 {
            padding-right: 0.8rem !important;
        }

        td.waterUsedHisHead {
            /* font-size: 10pt; */
            padding: 2pt;
        }
        td.waterUsedHisHead div {
            font-size: 1pt;
        }


        .head {
            font-size: 14pt;
            font-weight: bold
        }

        .head2 {
            font-size: 12pt;
        }

        body {
            -webkit-print-color-adjust: exact !important;
        }

        .head {
            height: 3pc;
        }

        .noneborder_top_left {
            border-top: 1px solid white;
            border-right: 1px solid white;
        }

        .barcode {
            height: 50pt;
            width: 160pt
        }

        .border-bottom-none {
            border-bottom: 1px solid white;
        }

        .border-right-none {
            border-right: 1px solid white;
        }

        .border-top-none {
            border-top: 1px solid white;
            padding-left: 10px
        }

        .border-left-none {
            border-left: 1px solid white;
        }

        .border-bottom-fill {
            border-bottom: 1px solid black;
        }

        .border-right-fill {
            border-right: 1px solid black;
        }

        .border-top-fill {
            border-top: 1px solid black;
        }

        .border-left-fill {
            border-left: 1px solid black;
        }

        .unit_usedtext {
            font-size: 8pt;
        }

        .inv_number_text {
            font-size: 1.3rem
        }

        .print {
            page-break-after: always;
        }

        .t2 {
            /* margin-left: 72px !important; */
            margin-left: 30px !important;
        }
        .t2_for_name_address {
            margin-left: 62px !important;
            /* margin-left: 8px !important; */
        }
        .t2_r {
            /* margin-left: 41px !important; */
            margin-left: 10px !important;
        }
        .waterUsedHisHead2,
        .waterUsedHisHead2 div {
            font-size: 16px;
            font-weight: bold;
            padding-top: 1px !important;
            padding-bottom: 1px !important
        }

        .waterUsedHisHead2,
        .waterUsedHisHead2_r {
            /* border-bottom: 1px solid #000; */
        }

        .waterUsedHisHead2,
        .waterUsedHisHead2 div {
            /* font-weight: bold; */
        }

        .baht {
            font-size: 0.8rem;
        }

        .bookbank {
            border-top: 0.1rem solid black;
            border-bottom: 0.1rem solid black;
        }

        .bookbank div {
            text-align: center;
            font-size: 0.9rem;
        }

        td {
            border: 1px solid white
        }
        

        .qrcode_description {
            padding-left: 0.6rem;
            font-size: 1rem;

        }

        .header-bg {
            /* background-color: #1955b0; */
            /* color: black */
            color: #000;
        }

        #ref td {
            padding: 0px !important;
            border-top: 1px solid white
        }

        .ref td {
            /* padding: 0px !important; */
            border-right: 1px solid white
        }

        .summary_text {
            font-size: 0.96rem;
            padding-top: 1.5px !important;
            padding-bottom: 1.5px !important
        }

        .tax_number {
            font-size: 1.1rem;
            font-weight: bold
        }

        #info td {
            width: 0.9rem !important;
            padding-top: 4px !important;
            padding-bottom: 4px !important
        }

        .t {
            margin-left: 2px !important
        }

        .print-only {
            display: none;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: inline !important;
            }
          
            .waterUsedHisHead2,
            .waterUsedHisHead2 div {
                font-size: .80rem;
                font-weight: bold;
                padding-top: 1px !important;
                padding-bottom: 1px !important
            }

            .waterUsedHisHead2_r div {
                font-size: .8rem !important;
                font-weight: bold;

            }

            #ref td {
                padding: 0px !important;
                border-top: 1px solid white
            }

            #info td {
                width: 0.9rem !important;
                padding-top: 4px !important;
                padding-bottom: 4px !important
            }
            #info_over6 td{
                padding-top: 4px !important;
                padding-bottom: 0px !important;
            }

            .t {
                margin-left: 2px !important
            }

            .summary_text {
                font-size: 0.96rem;
                padding-top: 4px !important;
                padding-bottom: 4px !important
            }

            .number {
                padding-top: 4px !important;
                padding-bottom: 4px !important
            }
            .row_info{
                opacity: 1 !important;
            }
        }
        .imgtest{
            position: absolute;
            z-index: 100;
            float: right;
            width: 40%;
            height:40px !important;
            margin-top: -6%;
            margin-left: 10%
        }
        .row_sign{
            margin-top: -0.5% !important
        }
    
    </style>
@endsection
@section('content')
    <input type="hidden" id="type" value="{{ $type }}">
    @php
        $rcpOrgId = (int) ($orgCtx['org_id'] ?? ($invoicesPaidForPrint[0]->org_id_fk ?? (Auth::user()->org_id_fk ?? 0)));
        $rcpKey = 'rcp0';
        $rcToggleAccTransId = (int) ($invoicesPaidForPrint[0]->acc_trans_id_fk ?? 0);
        $allowReceiptEdit = (bool) ($allowReceiptEdit ?? false);

        if ($allowReceiptEdit) {
            // หน้าหลังบันทึกการชำระเงิน (store): แก้เลขได้ + รันเลขถัดไปอัตโนมัติ
            $rcpNext = \App\Support\ReceiptNumberCounter::nextForOrg($rcpOrgId);
            $rcpValue = \App\Support\ReceiptNumberCounter::format($rcpNext);
        } else {
            // หน้าอื่น: ดึงเลขที่ใบเสร็จล่าสุดจาก tw_receipt_print_logs มาแสดงแบบอ่านอย่างเดียว
            $rcpValue = $receiptNoValue
                ?? \App\Support\ReceiptNumberCounter::latestForTransaction($rcToggleAccTransId)
                ?: ($invoicesPaidForPrint[0]->tw_acc_transactions->receipt_no ?? '');
        }

        // ปุ่มสลับไปโหมดกระดาษใบเสร็จสำเร็จรูป
        $rcToggleMode = 'preprinted';
        $currentRouteName = request()->route()?->getName();
        if (in_array($currentRouteName, ['payment.receipt_print', 'payment.receipt_print_history'], true)) {
            $rcToggleUrl = request()->fullUrlWithQuery(['print_mode' => $rcToggleMode]);
        } elseif ($rcToggleAccTransId > 0) {
            $rcToggleUrl = route('payment.receipt_print', ['account_id_fk' => $rcToggleAccTransId, 'print_mode' => $rcToggleMode]);
        } else {
            $rcToggleUrl = request()->fullUrlWithQuery(['print_mode' => $rcToggleMode]);
        }
    @endphp
    <div class="no-print" style="text-align:center;padding:10px;background:#1e293b;color:#fff;">
        @if ($allowReceiptEdit)
        <span style="margin-right:12px;">เลขที่ใบเสร็จ (แก้ช่องเลขที่มุมขวาบนก่อนพิมพ์ได้) — พิมพ์ครั้งถัดไปจะรันเลขต่อให้เอง</span>
        @else
        <span style="margin-right:12px;">เลขที่ใบเสร็จ (จากประวัติการพิมพ์ — อ่านอย่างเดียว)</span>
        @endif
        <span style="margin-right:12px;">
            โหมดพิมพ์:
            <strong>กระดาษ A4 (หัวข้อ+ข้อมูลเต็ม)</strong>
        </span>
        <a href="{{ $rcToggleUrl }}" style="padding:4px 14px;background:#f59e0b;color:#111;border-radius:4px;font-weight:bold;text-decoration:none;margin-right:8px;">
            สลับเป็นกระดาษใบเสร็จสำเร็จรูป
        </a>
        <button type="button" id="rcpPrintBtn" style="padding:4px 14px;background:#16a34a;color:#fff;border:0;border-radius:4px;font-weight:bold;">พิมพ์ใบเสร็จ</button>
    </div>
    <br>
    <div class="row row_info" style="opacity: 1">
        <div class="col-6">
            <div>
                @include('payment._rc_right_ref_form', ['page' => 1, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue, 'receiptKey' => $rcpKey, 'printMode' => $printMode, 'allowReceiptEdit' => $allowReceiptEdit])
            </div>
        </div>
        <div class="col-6">
            <div class="right">
                @include('payment._rc_right_ref_form', ['page' => 2, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue, 'receiptKey' => $rcpKey, 'printMode' => $printMode, 'allowReceiptEdit' => $allowReceiptEdit])
            </div>
        </div>
    </div>

    <form action="{{ route('payment.search') }}" method = "post" style="opacity: 0">
        @csrf
        <input type ="submit">
        <input type = "hidden" value = "nav" name = "nav">

    </form>
@endsection

@section('script')
    <script src="https://cdn.jsdelivr.net/npm/jquery.qrcode@1.0.3/jquery.qrcode.min.js"></script>
    <script>
        $(document).ready(function() {
            // sync เลขที่หัวใบเสร็จ (ต้นขั้ว/สำเนา ใช้ key เดียวกัน)
            $(document).on('input', '.rcp-no-input', function() {
                var key = $(this).data('rcp-key');
                var val = $(this).val();
                $('.rcp-no-print[data-rcp-key="' + key + '"]').find('.rcp-no-value').text(val);
                $('.rcp-no-input[data-rcp-key="' + key + '"]').not(this).val(val);
            });

            var printing = false;
            $('#rcpPrintBtn').on('click', function() {
                if (printing) return;
                printing = true;
                var btn = $(this);
                btn.prop('disabled', true).text('กำลังพิมพ์...');

                var seen = {}, items = [];
                $('.rcp-no-input').each(function() {
                    var key = $(this).data('rcp-key');
                    if (seen[key]) return;
                    seen[key] = true;
                    items.push({
                        receipt_no: $(this).val(),
                        acc_trans_id_fk: $(this).data('acc-trans-id') || null
                    });
                });

                var token = $('input[name="_token"]').first().val();
                var logUrl = "{{ route('payment.receipt_print_log') }}";

                var chain = Promise.resolve();
                items.forEach(function(it) {
                    chain = chain.then(function() {
                        return fetch(logUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': token,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(it)
                        }).catch(function() {});
                    });
                });

                chain.then(function() {
                    window.print();
                    if ($('#type').val() == 'paid_receipt') {
                        setTimeout(function() { window.location.href = '/payment'; }, 300);
                    } else {
                        setTimeout(function() {
                            document.querySelector("form").addEventListener("submit", function(evt) { evt.preventDefault(); });
                            $("input[type='submit']").click();
                        }, 300);
                    }
                });
            });
        });
    </script>
@endsection
