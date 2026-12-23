@extends('layouts.print')



<?php
use App\Http\Controllers\Api\FunctionsController;

?>


<?php $index = 0; ?>
<?php
$year = date('Y') + 543;
$year2 = date('y') + 43;
$a = 1;
$c2 = 1;
// $invoiceNumber = FunctionsController::invoice_last_record()->id + 1;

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

        /* โหมดพิมพ์ลงกระดาษ A4 (องค์กรที่ไม่มีฟอร์มใบเสร็จสำเร็จรูป) */
        .rc-a4-page {
            width: 100%;
            page-break-inside: avoid;
        }
        .rc-sheet.rc-a4 td {
            border: 1px solid #000 !important;
        }
        .rc-sheet.rc-a4 td.border-0,
        .rc-sheet.rc-a4 td.border-left-none,
        .rc-sheet.rc-a4 td.border-right-none {
            border: 0 !important;
        }
        .rc-sheet.rc-a4 .ref td {
            border: 1px solid transparent !important;
        }
        .rc-sheet.rc-a4 .header-bg {
            background-color: #f1f5f9;
        }
        .rc-page-break {
            page-break-after: always;
            break-after: page;
            height: 0;
            overflow: hidden;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm;
            }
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
        $rcpFirstItem = collect($arr)->first();
        $rcpOrgId = (int) ($orgCtx['org_id'] ?? (optional(collect($rcpFirstItem)->first())->org_id_fk ?? (Auth::user()->org_id_fk ?? 0)));
        $allowReceiptEdit = (bool) ($allowReceiptEdit ?? false);
        $rcpBase = $allowReceiptEdit ? \App\Support\ReceiptNumberCounter::nextForOrg($rcpOrgId) : 0;

        // ปุ่มสลับไปโหมดกระดาษใบเสร็จสำเร็จรูป — ส่ง POST กลับเข้า receipt_print_multi พร้อมรายการเดิม
        $rcToggleMode = 'preprinted';
        $rcToggleIds = collect($arr)->map(fn ($group) => (int) ($group->first()->acc_trans_id_fk ?? 0))->filter()->values();
    @endphp
    <div class="no-print" style="text-align:center;padding:10px;background:#1e293b;color:#fff;">
        @if ($allowReceiptEdit)
        <span style="margin-right:12px;">เลขที่ใบเสร็จ (แก้ช่องเลขที่มุมขวาบนก่อนพิมพ์ได้) — แต่ละใบจะรันเลขต่อกันให้เอง</span>
        @else
        <span style="margin-right:12px;">เลขที่ใบเสร็จ (จากประวัติการพิมพ์ — อ่านอย่างเดียว)</span>
        @endif
        <span style="margin-right:12px;">
            โหมดพิมพ์:
            <strong>กระดาษ A4 (หัวข้อ+ข้อมูลเต็ม)</strong>
        </span>
        <form method="POST" action="{{ route('payment.receipt_print_multi') }}" style="display:inline-block;margin-right:8px;">
            @csrf
            @foreach ($rcToggleIds as $rcToggleId)
                <input type="hidden" name="acc_trans_ids[]" value="{{ $rcToggleId }}">
            @endforeach
            <input type="hidden" name="print_mode" value="{{ $rcToggleMode }}">
            <button type="submit" style="padding:4px 14px;background:#f59e0b;color:#111;border:0;border-radius:4px;font-weight:bold;">
                สลับเป็นกระดาษใบเสร็จสำเร็จรูป
            </button>
        </form>
        <button type="button" id="rcpPrintBtn" style="padding:4px 14px;background:#16a34a;color:#fff;border:0;border-radius:4px;font-weight:bold;">พิมพ์ใบเสร็จ</button>
    </div>
    <br>
    @foreach ($arr as $invoicesPaidForPrint)
    @php
        $rcpKey = 'rcp' . $loop->index;
        if ($allowReceiptEdit) {
            $rcpValue = \App\Support\ReceiptNumberCounter::format($rcpBase + $loop->index);
        } else {
            $rcpValue = ($savedReceiptNos[$loop->index] ?? null)
                ?: ($invoicesPaidForPrint->first()?->tw_acc_transactions?->receipt_no ?? '');
        }
    @endphp
        <div class="row row_info rc-a4-page" style="opacity: 1">
            <div class="col-12">
                <div>
                    @include('payment._rc_right_ref_form', ['page' => 1, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue, 'receiptKey' => $rcpKey, 'printMode' => $printMode, 'allowReceiptEdit' => $allowReceiptEdit])
                </div>
            </div>
        </div>
        <div class="rc-page-break"></div>
        <div class="row row_info rc-a4-page" style="opacity: 1">
            <div class="col-12">
                <div>
                    @include('payment._rc_right_ref_form', ['page' => 2, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue, 'receiptKey' => $rcpKey, 'printMode' => $printMode, 'allowReceiptEdit' => $allowReceiptEdit])
                </div>
            </div>
        </div>
        @if (!$loop->last)
        <div class="rc-page-break"></div>
        @endif
    @endforeach

    {{-- <br class="print"> --}}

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
                });
            });
        });
    </script>
@endsection
