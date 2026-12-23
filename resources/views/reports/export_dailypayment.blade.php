@php
    $thStyle = 'background-color: #00ffff; border: 1px solid black; text-align: center; vertical-align: middle;';
    $sumStyle = 'background-color: #00ffff; border: 1px solid black;';
@endphp

<table class="table" id="example">
    <thead>
        <tr>
            <th colspan="16" style="text-align: center">ตารางรายงานการรับชำระค่าน้ำประจำวันที่ {{ $fromdateThTopic }} - {{ $todateThTopic }}</th>
        </tr>
        <tr>
            <th colspan="3">
                ปีงบประมาณ : {{ $request_selected['budgeryear'][0] }}
            </th>
            <th colspan="3">
                รอบบิลที่ : {{ $request_selected['inv_period'][0] }}
            </th>
            <th colspan="3">
                หมู่ที่ : {{ $request_selected['zone'][0] }}
            </th>
            <th colspan="3">
                เส้นทางจด : {{ $request_selected['subzone'][0] }}
            </th>
            <th colspan="4">
                ผู้รับเงิน : {{ $request_selected['cashier'][0]['firstname'] . ' ' . $request_selected['cashier'][0]['lastname'] }}
            </th>
        </tr>
        <tr>
            <th colspan="16"></th>
        </tr>
        <tr>
            <th style="{{ $thStyle }}">ลำดับ<br>ที่</th>
            <th style="{{ $thStyle }}">เลขผู้ใช้น้ำ</th>
            <th style="{{ $thStyle }}">ชื่อ-สกุล</th>
            <th style="{{ $thStyle }}">บ้านเลขที่</th>
            <th style="{{ $thStyle }}">เส้นทางจด<br>มิเตอร์</th>
            <th style="{{ $thStyle }}">วันที่รับเงิน</th>
            <th style="{{ $thStyle }}">เลขใบแจ้งหนี้</th>
            <th style="{{ $thStyle }}">เลขใบเสร็จรับเงิน</th>
            <th style="{{ $thStyle }}">รอบบิล</th>
            <th style="{{ $thStyle }}">ก่อนจด<br>หน่วย</th>
            <th style="{{ $thStyle }}">หลังจด<br>หน่วย</th>
            <th style="{{ $thStyle }}">ใช้น้ำหน่วย</th>
            <th style="{{ $thStyle }}">เป็นเงิน<br>บาท</th>
            <th style="{{ $thStyle }}">รักษา<br>มิเตอร์<br>บาท</th>
            <th style="{{ $thStyle }}">Vat<br>7%บาท</th>
            <th style="{{ $thStyle }}">รวมเป็นเงิน<br>บาท</th>
        </tr>
    </thead>
    <tbody>
        <?php $i = 1; $water_used = 0; $paid = 0; $vat = 0; $reserve = 0; $totalpaid = 0; ?>
        @foreach ($paidInfos as $key => $infos)
            <?php $firstRow = 1; ?>
            @foreach ($infos as $owe)
                @php
                    $meterInfo    = optional($owe->tw_meter_infos);
                    $meterUser    = optional($meterInfo->user);
                    $rowWaterUsed = (float) ($owe->water_used ?? 0);
                    $rowPaid      = (float) ($owe->paid ?? 0);
                    $rowReserve   = (float) ($owe->reserve_meter ?? 0);
                    $rowVat       = (float) ($owe->vat ?? 0);
                    $rowTotalPaid = (float) ($owe->totalpaid ?? 0);

                    // วันที่รับเงิน format dd/mm/yyyy (พ.ศ.)
                    $paidAt = $owe->updated_at;
                    $rowPaidDate = $paidAt
                        ? date('d/m/', strtotime((string) $paidAt)) . ((int) date('Y', strtotime((string) $paidAt)) + 543)
                        : '-';

                    // เลขใบแจ้งหนี้ = tw_invoice.inv_no
                    $rowInvoiceNo = $owe->inv_no ?: '-';

                    // เลขใบเสร็จรับเงิน = tw_acc_transactions.receipt_no
                    $rowReceiptNo = optional($owe->tw_acc_transactions)->receipt_no ?: '-';

                    // รอบบิล: "พฤศจิกายน 2569" -> "11/69"
                    $invPName = trim((string) optional($owe->invoice_period)->inv_p_name);
                    $rowBillPeriod = '-';
                    if ($invPName !== '') {
                        $parts = preg_split('/[\s\-]+/', $invPName);
                        $monthPart = trim($parts[0] ?? '');
                        $yearPart = trim($parts[1] ?? '');
                        $yearShort = strlen($yearPart) >= 4 ? substr($yearPart, -2) : $yearPart;
                        $monthNum = is_numeric($monthPart)
                            ? str_pad($monthPart, 2, '0', STR_PAD_LEFT)
                            : \App\Http\Controllers\Api\FunctionsController::fullThaiMonth($monthPart);
                        $rowBillPeriod = $monthNum . ($yearShort !== '' ? '/' . $yearShort : '');
                    }
                @endphp
                <tr>
                    @if ($firstRow == 1)
                        <td>{{ $i }}</td>
                        <td class="text-right" style="mso-number-format:'\@';">{{ $meterInfo->meternumber ?? '-' }}</td>
                        <td class="text-start">
                            {{ ($meterUser->prefix ?? '') . ($meterUser->firstname ?? '') . ' ' . ($meterUser->lastname ?? '') }}
                        </td>
                        <td class="text-right" style="mso-number-format:'\@';">{{ $meterUser->address ?? '-' }}</td>
                        <td class="text-right">
                            {{ optional($meterUser->user_subzone)->subzone_name ?? '-' }}
                        </td>
                        <td class="text-center">{{ $rowPaidDate }}</td>
                        <?php $firstRow = 0; ?>
                    @else
                        <td class="info_blur">{{ $i }}</td>
                        <td class="info_blur text-right" style="mso-number-format:'\@';">
                            {{ $meterInfo->meternumber ?? '-' }}
                        </td>
                        <td class="info_blur text-start">
                            {{ ($meterUser->prefix ?? '') . ($meterUser->firstname ?? '') . ' ' . ($meterUser->lastname ?? '') }}
                        </td>
                        <td class="info_blur text-end" style="mso-number-format:'\@';">
                            {{ $meterUser->address ?? '-' }}
                        </td>
                        <td class="info_blur text-center">
                            {{ optional($meterUser->user_subzone)->subzone_name ?? '-' }}
                        </td>
                        <td class="info_blur text-center">{{ $rowPaidDate }}</td>
                    @endif
                    <td class="text-center" style="mso-number-format:'\@';">{{ $rowInvoiceNo }}</td>
                    <td class="text-center" style="mso-number-format:'\@';">{{ $rowReceiptNo }}</td>
                    <td class="text-end">{{ $rowBillPeriod }}</td>
                    <td class="text-end">{{ $owe->lastmeter }}</td>
                    <td class="text-end">{{ $owe->currentmeter }}</td>
                    <td class="text-end">{{ $rowWaterUsed }}</td>
                    <td class="text-end">{{ $rowPaid }}</td>
                    <td class="text-end">{{ $rowReserve }}</td>
                    <td class="text-end">{{ $rowVat }}</td>
                    <td class="text-end">{{ $rowTotalPaid }}</td>

                    @php
                        $water_used += $rowWaterUsed;
                        $paid       += $rowPaid;
                        $reserve    += $rowReserve;
                        $vat        += $rowVat;
                        $totalpaid  += $rowTotalPaid;
                    @endphp
                </tr>
            @endforeach
            <?php $i++; ?>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th colspan="11"></th>
            <th style="{{ $sumStyle }}">{{ $water_used }}</th>
            <th style="{{ $sumStyle }}">{{ $paid }}</th>
            <th style="{{ $sumStyle }}">{{ $reserve }}</th>
            <th style="{{ $sumStyle }}">{{ $vat }}</th>
            <th style="{{ $sumStyle }}">{{ $totalpaid }}</th>
        </tr>
    </tfoot>
</table>
