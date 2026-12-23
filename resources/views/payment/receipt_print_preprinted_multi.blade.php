@extends('layouts.print')

<?php
use App\Http\Controllers\Api\FunctionsController;
?>

@section('style')
    @include('payment._rc_preprinted_style')
@endsection
@section('content')
    <input type="hidden" id="type" value="{{ $type }}">
    @php
        $rcpFirstItem = collect($arr)->first();
        $rcpOrgId = (int) ($orgCtx['org_id'] ?? (optional(collect($rcpFirstItem)->first())->org_id_fk ?? (Auth::user()->org_id_fk ?? 0)));
        $allowReceiptEdit = (bool) ($allowReceiptEdit ?? false);
        $rcpBase = $allowReceiptEdit ? \App\Support\ReceiptNumberCounter::nextForOrg($rcpOrgId) : 0;
        $rcToggleIds = collect($arr)->map(fn ($group) => (int) ($group->first()->acc_trans_id_fk ?? 0))->filter()->values();
    @endphp

    <div class="no-print no-print-bar">
        <div style="margin-bottom:6px;">
            <span style="margin-right:12px;">โหมดพิมพ์: <strong>กระดาษใบเสร็จสำเร็จรูป (พิมพ์เฉพาะข้อมูล)</strong></span>
        </div>
        <div style="margin-bottom:6px;">
            <span style="margin-right:8px;">เลขที่ใบเสร็จ ({{ $allowReceiptEdit ? 'บันทึก log ตามลำดับ' : 'จากประวัติการพิมพ์' }}):</span>
            @foreach ($arr as $i => $group)
                @php
                    $rcpGroupValue = $allowReceiptEdit
                        ? \App\Support\ReceiptNumberCounter::format($rcpBase + $i)
                        : (($savedReceiptNos[$i] ?? null) ?: ($group->first()?->tw_acc_transactions?->receipt_no ?? ''));
                @endphp
                @if ($allowReceiptEdit)
                <input type="text" class="rcp-no-input" data-rcp-key="rcp{{ $i }}"
                    data-acc-trans-id="{{ (int) ($group->first()->acc_trans_id_fk ?? 0) }}"
                    value="{{ $rcpGroupValue }}"
                    style="width:90px;font-size:0.95rem;font-weight:bolder;text-align:center;border:1px solid #999;border-radius:3px;padding:1px 4px;margin-right:4px;">
                @else
                <input type="hidden" class="rcp-no-input" data-rcp-key="rcp{{ $i }}"
                    data-acc-trans-id="{{ (int) ($group->first()->acc_trans_id_fk ?? 0) }}"
                    value="{{ $rcpGroupValue }}">
                <strong style="margin-right:6px;">{{ $rcpGroupValue ?: '-' }}</strong>
                @endif
            @endforeach
        </div>
        <form method="POST" action="{{ route('payment.receipt_print_multi') }}" style="display:inline-block;margin-right:8px;">
            @csrf
            @foreach ($rcToggleIds as $rcToggleId)
                <input type="hidden" name="acc_trans_ids[]" value="{{ $rcToggleId }}">
            @endforeach
            <input type="hidden" name="print_mode" value="a4">
            <button type="submit" style="padding:4px 14px;background:#f59e0b;color:#111;border:0;border-radius:4px;font-weight:bold;">
                สลับเป็นกระดาษ A4
            </button>
        </form>
        <button type="button" id="rcpPrintBtn" style="padding:4px 14px;background:#16a34a;color:#fff;border:0;border-radius:4px;font-weight:bold;">พิมพ์ใบเสร็จ</button>
    </div>

    @foreach ($arr as $invoicesPaidForPrint)
        @php
            $rcpLoopValue = $allowReceiptEdit
                ? \App\Support\ReceiptNumberCounter::format($rcpBase + $loop->index)
                : (($savedReceiptNos[$loop->index] ?? null) ?: ($invoicesPaidForPrint->first()?->tw_acc_transactions?->receipt_no ?? ''));
        @endphp
        <div class="row">
            <div class="col-6">
                <div class="right" style="position: absolute; z-index: 9999;top:0;margin-left:0%">
                    @include('payment._rc_preprinted_form', ['page' => 1, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpLoopValue])
                </div>
            </div>
            <div class="col-6">
                <div class="right">
                    @include('payment._rc_preprinted_form', ['page' => 2, 'invoicesPaidForPrint' => $invoicesPaidForPrint, 'orgCtx' => $orgCtx ?? null, 'receiptNoValue' => $rcpLoopValue])
                </div>
            </div>
            @if (!$loop->last)
                <p style="overflow:hidden;page-break-after:always;"></p>
            @endif
        </div>
    @endforeach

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
                });
            });
        });
    </script>
@endsection
