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
?>
@section("style")
    @include("payment._rc_preprinted_style")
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
        $currentRouteName = request()->route()?->getName();
        if (in_array($currentRouteName, ['payment.receipt_print', 'payment.receipt_print_history'], true)) {
            $rcToggleUrl = request()->fullUrlWithQuery(['print_mode' => 'a4']);
        } elseif ($rcToggleAccTransId > 0) {
            $rcToggleUrl = route('payment.receipt_print', ['account_id_fk' => $rcToggleAccTransId, 'print_mode' => 'a4']);
        } else {
            $rcToggleUrl = request()->fullUrlWithQuery(['print_mode' => 'a4']);
        }
    @endphp

    <div class="no-print no-print-bar">
        <span style="margin-right:12px;">โหมดพิมพ์: <strong>กระดาษใบเสร็จสำเร็จรูป (พิมพ์เฉพาะข้อมูล)</strong></span>
        <span style="margin-right:8px;">
            เลขที่ใบเสร็จ ({{ $allowReceiptEdit ? 'บันทึก log' : 'จากประวัติการพิมพ์' }}):
            @if ($allowReceiptEdit)
            <input type="text" class="rcp-no-input" data-rcp-key="{{ $rcpKey }}"
                data-acc-trans-id="{{ $rcToggleAccTransId }}"
                value="{{ $rcpValue }}"
                style="width:110px;font-size:1.05rem;font-weight:bolder;text-align:center;border:1px solid #999;border-radius:3px;padding:1px 4px;">
            @else
            <input type="hidden" class="rcp-no-input" data-rcp-key="{{ $rcpKey }}"
                data-acc-trans-id="{{ $rcToggleAccTransId }}"
                value="{{ $rcpValue }}">
            <strong>{{ $rcpValue ?: '-' }}</strong>
            @endif
        </span>
        <a href="{{ $rcToggleUrl }}" style="padding:4px 14px;background:#f59e0b;color:#111;border-radius:4px;font-weight:bold;text-decoration:none;margin-right:8px;">
            สลับเป็นกระดาษ A4
        </a>
        <button type="button" id="rcpPrintBtn" style="padding:4px 14px;background:#16a34a;color:#fff;border:0;border-radius:4px;font-weight:bold;">พิมพ์ใบเสร็จ</button>
    </div>

    <div class="row">
        <div class="col-6">
            <div class="right" style="position: absolute; z-index: 9999;top:0;margin-left:0%">
                @include('payment._rc_preprinted_form', ['page' => 1, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue])
            </div>
        </div>
        <div class="col-6">
            <div class="right">
                @include('payment._rc_preprinted_form', ['page' => 2, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpValue])
            </div>
        </div>
        <p style="page-break-after: avoid;"></p>
    </div>

    <form action="{{ route('payment.search') }}" method="post" style="opacity: 0">
        @csrf
        <input type="submit">
        <input type="hidden" value="nav" name="nav">
    </form>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            var printing = false;
            $('#rcpPrintBtn').on('click', function() {
                if (printing) return;
                printing = true;
                var btn = $(this);
                btn.prop('disabled', true).text('กำลังพิมพ์...');

                var items = [];
                $('.rcp-no-input').each(function() {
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
