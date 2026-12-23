<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ใบเสร็จรับเงิน {{ $fiscalYear }}</title>
    <style>
        @font-face {
            font-family: THSarabunNew;
            src: url("{{ asset('fonts/THSarabunNew.ttf') }}") format('truetype');
            font-weight: 400;
        }
        @font-face {
            font-family: THSarabunNew;
            src: url("{{ asset('fonts/THSarabunNew Bold.ttf') }}") format('truetype');
            font-weight: 700;
        }
        * { box-sizing: border-box; }
        body { margin: 0; color: #17212b; font-family: THSarabunNew, sans-serif; font-size: 11pt; background: #e8edf0; }
        .print-toolbar { position: sticky; top: 0; z-index: 3; display: flex; justify-content: center; gap: 8px; padding: 10px; background: #263d4c; }
        .print-toolbar button, .print-toolbar a { border: 0; border-radius: 4px; padding: 7px 14px; color: #fff; background: #147d69; font: inherit; text-decoration: none; cursor: pointer; }
        .receipt-sheet { width: 202mm; height: 140mm; margin: 12px auto; display: grid; grid-template-columns: 1fr 1fr; background: #fff; box-shadow: 0 2px 12px rgba(0,0,0,.15); page-break-after: always; break-after: page; overflow: hidden; }
        .receipt-copy { min-width: 0; height: 140mm; padding: 5mm; display: flex; flex-direction: column; border-right: 1px dashed #59646d; }
        .receipt-copy:last-child { border-right: 0; }
        .receipt-header { display: flex; justify-content: space-between; gap: 6px; padding-bottom: 4px; border-bottom: 1px solid #293f4c; }
        .receipt-title { font-size: 16pt; line-height: 1; font-weight: 700; }
        .copy-label { color: #526879; font-size: 9pt; }
        .org-name { margin-top: 2px; font-size: 10pt; font-weight: 700; }
        .org-address { font-size: 8.5pt; line-height: 1.1; }
        .receipt-ident { text-align: right; white-space: nowrap; font-size: 8.5pt; }
        .customer { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; padding: 5px 0; border-bottom: 1px solid #ccd4da; font-size: 9pt; }
        .customer strong { display: block; color: #435565; }
        .payment-table { width: 100%; margin-top: 5px; border-collapse: collapse; font-size: 9pt; }
        .payment-table th, .payment-table td { border: 1px solid #7e8992; padding: 3px 4px; }
        .payment-table th { background: #edf2f4; text-align: left; }
        .payment-table .amount { width: 29%; text-align: right; white-space: nowrap; }
        .payment-table-grid { table-layout: fixed; font-size: 8.3pt; }
        .payment-table-grid th, .payment-table-grid td { padding: 2px 3px; }
        .payment-table-grid th { font-size: 7.8pt; line-height: 1.1; white-space: normal; text-align: center; }
        .payment-table-grid .month-cell { width: 17%; text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .payment-table-grid .amount { width: 8%; text-align: right; white-space: nowrap; }
        .payment-table-grid .total-label { text-align: right; }
        .payment-table-two-rows { table-layout: auto; font-size: 6.5pt; }
        .payment-table-two-rows th, .payment-table-two-rows td { padding: 1.5px 2px; }
        .payment-table-two-rows th { font-size: 6pt; }
        .payment-table-two-rows .month-cell { width: 10.3%; font-size: 6.5pt; }
        .payment-table-two-rows .amount { width: 6.36%; font-size: 6pt; }
        .payment-table-two-rows .unselected-cell { color: #8a94a0; font-style: italic; font-size: 5.6pt; }
        .payment-note { margin-top: 3px; font-size: 7.2pt; color: #526879; }
        .totals { margin-top: inherit; padding-top: 6px; text-align: right; font-size: 9.5pt; }
        .total-amount { font-size: 14pt; font-weight: 700; }
        .signature { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 9px; text-align: center; font-size: 9pt; }
        .signature-line { margin-top: 15px; padding-top: 3px; border-top: 1px solid #58636c; }
        @page { size: A5 landscape; margin: 4mm; }
        @media print {
            html, body { width: 202mm; margin: 0; padding: 0; background: #fff; }
            .print-toolbar { display: none !important; }
            .receipt-sheet { width: 202mm; height: 140mm; margin: 0; box-shadow: none; page-break-after: always; break-after: page; }
            .receipt-copy { height: 140mm; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <button type="button" onclick="window.print()">พิมพ์ใบเสร็จ</button>
        <a href="{{ route('keptkayas.annual_payments.index', ['fy' => $fiscalYear]) }}">กลับหน้ารับชำระ</a>
    </div>

    @foreach($receiptSheets as $sheet)
        @php
            $subscription = $sheet['subscription'];
            $bin = $subscription->AnnualTrash;
            $user = $bin?->user;
            $receiptItems = $sheet['payments']->sortBy('pay_mon')->values();
        @endphp
        <main class="receipt-sheet">
            @foreach(['ต้นขั้ว', 'สำเนา'] as $copyLabel)
                <section class="receipt-copy">
                    <header class="receipt-header">
                        <div>
                            <div class="receipt-title">ใบเสร็จรับเงิน</div>
                            <div class="copy-label">({{ $copyLabel }}) · ค่าธรรมเนียมเก็บขยะรายปี</div>
                            <div class="org-name">{{ $orgInfos['org_type_name'] ?? '' }} {{ $orgInfos['org_name'] ?? '' }}</div>
                            <div class="org-address">
                                {{ $orgInfos['org_address'] ?? '' }}
                                @if(!empty($orgInfos['org_zone'])) หมู่ {{ $orgInfos['org_zone'] }} @endif
                                {{ $orgInfos['org_tambon'] ?? '' }} {{ $orgInfos['org_district'] ?? '' }} {{ $orgInfos['org_province'] ?? '' }} {{ $orgInfos['org_zipcode'] ?? '' }}
                            </div>
                        </div>
                        <div class="receipt-ident">
                            <div><strong>เลขที่</strong> {{ $sheet['receipt_code'] }}</div>
                            <div><strong>วันที่</strong> {{ \Carbon\Carbon::parse($paymentDate)->locale('th')->isoFormat('D MMM YYYY') }}</div>
                            <div><strong>ปีงบประมาณ</strong> {{ $fiscalYear }}</div>
                        </div>
                    </header>

                    <div class="customer">
                        <div><strong>ผู้ชำระ</strong>{{ $user->firstname ?? '-' }} {{ $user->lastname ?? '' }}</div>
                        <div><strong>เลขสมาชิก / รหัสถัง</strong>{{ $user->annualTrashMember->formatted_member_number ?? '-' }} / {{ $bin->bin_code ?? '-' }}</div>
                        <div><strong>ที่อยู่</strong>{{ $user->address ?? '-' }}</div>
                        <div><strong>ประเภท</strong>{{ $bin->kpUserGroup->usergroup_name ?? 'ทั่วไป' }}</div>
                    </div>

                    @php
                        // แสดงครบทุก 12 เดือนของปีงบประมาณ (ต.ค. - ก.ย.) แบบ 2 แถว แถวละ 6 เดือน
                        $fiscalYearAD = $fiscalYear > 2500 ? $fiscalYear - 543 : $fiscalYear;
                        $fiscalStart = \Carbon\Carbon::create($fiscalYearAD - 1, 10, 1);
                        $paymentsByMonth = $receiptItems->keyBy(fn ($p) => (int) $p->pay_mon . '|' . (int) $p->pay_yr);

                        $monthEntries = [];
                        for ($i = 0; $i < 12; $i++) {
                            $monthDate = $fiscalStart->copy()->addMonths($i);
                            $key = $monthDate->month . '|' . $monthDate->year;
                            $monthEntries[] = [
                                'label' => $monthDate->locale('th')->isoFormat('MMM YYYY'),
                                'payment' => $paymentsByMonth->get($key),
                            ];
                        }
                        $monthRows = array_chunk($monthEntries, 2);
                    @endphp
                    <table class="payment-table payment-table-grid payment-table-two-rows">
                        <thead>
                            <tr>
                                @for($i = 0; $i < 2; $i++)
                                    <th class="month-cell">เดือน</th>
                                    <th class="amount">บาท</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthRows as $rowMonths)
                                <tr>
                                    @foreach($rowMonths as $entry)
                                        <td class="month-cell">{{ $entry['label'] }}</td>
                                        @if($entry['payment'])
                                            <td class="amount">{{ number_format($entry['payment']->amount_paid, 2) }}</td>
                                        @else
                                            <td class="amount unselected-cell">ไม่ได้ชำระ</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th colspan="3" class="total-label">รวมรับเงิน</th>
                                <th class="amount">{{ number_format($sheet['amount'], 2) }}</th>
                            </tr>
                        </tbody>
                    </table>
                    <div class="payment-note">* หมายเหตุ: ช่องที่ระบุ "ไม่ได้ชำระ" คือเดือนที่ไม่ได้เลือกชำระในครั้งนี้</div>

                    <div class="totals">
                        <div>({{ \App\Http\Controllers\Api\FunctionsController::convertAmountToLetter(number_format($sheet['amount'], 2)) }})</div>
                        <div class="total-amount">รับเงิน {{ number_format($sheet['amount'], 2) }} บาท</div>
                    </div>

                    @if(!empty($documentSignatories['slots']))
                        @include('components.document_signatories', ['signatoryData' => $documentSignatories, 'compact' => true, 'showDate' => false])
                    @else
                        <footer class="signature">
                            <div><div class="signature-line">ผู้ชำระเงิน</div></div>
                            <div><div class="signature-line">เจ้าหน้าที่ผู้รับเงิน</div>{{ $staff->firstname ?? '' }} {{ $staff->lastname ?? '' }}</div>
                        </footer>
                    @endif
                </section>
            @endforeach
        </main>
    @endforeach

    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
