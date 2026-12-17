@php
    $firstUmf = $umfs->first();
    $firstInv = $firstUmf?->tw_invoices?->first();
    $resolvedPeriod = $period ?? $firstInv?->invoice_period;
    $budgetYearName = $resolvedPeriod?->budgetyear?->budgetyear_name ?? '-';
    $periodName = $resolvedPeriod?->inv_p_name ?? '-';
    $firstTwman = $firstUmf?->undertake_subzone?->undertaker_subzone?->first()?->twman_info;
    $twmanName = $firstTwman ? trim(($firstTwman->prefix ?? '') . ($firstTwman->firstname ?? '') . ' ' . ($firstTwman->lastname ?? '')) : '-';
@endphp

<table class="table">
    <thead>
        <tr>
            <th colspan="19" style="text-align: center; font-size: 12px;">
                ประจำปีงบประมาณ {{ $budgetYearName }}
            </th>
        </tr>
        <tr>
            <th colspan="19" style="text-align: center; font-size: 12px;">
                ประจำเดือน {{ $periodName }}
                &nbsp;&nbsp;&nbsp;&nbsp;( {{ $twmanName }} ผู้จดมิเตอร์)
            </th>
        </tr>

        <tr>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">#</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ชื่อ-สกุล</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">บ้าน<br/>เลขที่</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">หมู่ที่</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เส้นทาง</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">รหัสผู้ใช้น้ำ</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">รหัสสมาชิก</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขผู้ใช้น้ำ</th>
            
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขจาก<br/>โรงงาน</th>
            <th  colspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขอ่านของมาตรวัดน้ำ</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">จำนวน<br/>หน่วย</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">อัตรา<br/>ค่าน้ำ</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">คิด<br/>เป็นเงิน</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ค่าธรรม<br/>เนียม</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">รวมเป็น<br/>เงินบาท</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขใบ<br/>แจ้งหนี้</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ใบเสร็จ<br/>เลขที่</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">หมายเหตุ</th>
            
        </tr>
        <tr>
            <th style="border: 1px solid white;background-color: black;color:white; text-align: center;">จาก</th>
            <th style="border: 1px solid white;background-color: black;color:white; text-align: center;">ถึง</th>
        </tr>
    </thead>
    <tbody>
        @php
            $i = 1;
            $sum_water_used = 0;
            $sum_paid = 0;
            $sum_reserve = 0;
            $sum_totalpaid = 0;
        @endphp
        @foreach ($umfs as $umf)
            @php
                $inv = $umf->tw_invoices?->first();
                if (!$inv) continue;
                $waterUsed = (float) ($inv->water_used ?? 0);
                $paid = (float) ($inv->paid ?? 0);
                $reserveMeter = (float) ($inv->reserve_meter ?? 0);
                $totalPaid = (float) ($inv->totalpaid ?? 0);
                $unitRate = $waterUsed > 0 ? round($paid / $waterUsed, 2) : 0;

                $sum_water_used += $waterUsed;
                $sum_paid += $paid;
                $sum_reserve += $reserveMeter;
                $sum_totalpaid += $totalPaid;
            @endphp
        <tr>
            <td style="border: 1px solid black;">{{ $i++ }}</td>
             <td style="border: 1px solid black;">
                {{ trim(($umf->user->prefix ?? '') . ($umf->user->firstname ?? '') . ' ' . ($umf->user->lastname ?? '')) }}
                {{ $umf->submeter_name }}
            </td>
            <td style="border: 1px solid black;text-align: right;">{{ $umf->meter_address ?? '-' }}</td>
            <td style="border: 1px solid black; text-align: center;">{{ $umf->undertake_zone->zone_name ?? '-' }}</td>
            <td style="border: 1px solid black; text-align: center;">{{ $umf->undertake_subzone->subzone_name ?? '-' }}</td>
            <td style="border: 1px solid black;text-align: center;">{{ $umf->meter_id }}</td>
            <td style="border: 1px solid black;text-align: center;">{{ $umf->user_id }}</td>
            <td style="border: 1px solid black;text-align: center;">{{ $umf->meternumber }}</td>
            <td style="border: 1px solid black; text-align: right;width:60px">{{ $umf->factory_no }}</td>
            <td style="border: 1px solid black; font-weight: bold;width:80px; text-align: right;">{{ $inv->lastmeter }}</td>
            <td style="border: 1px solid black;width:80px; text-align: right;">{{ $inv->currentmeter }}</td>
            <td style="border: 1px solid black; color:black;  text-align: right;">{{ $waterUsed }}</td>
            <td style="border: 1px solid black; color:black;  text-align: right;">{{ $waterUsed > 0 ? number_format($unitRate, 2) : '-' }}</td>
            <td style="border: 1px solid black; color:black;  text-align: right;">{{ number_format($paid, 2) }}</td>
            <td style="border: 1px solid black; color:black;  text-align: right;">{{ number_format($reserveMeter, 2) }}</td>
            <td style="border: 1px solid black; color:black;  text-align: right;">{{ number_format($totalPaid, 2) }}</td>
            <td style="border: 1px solid black; color:black;  text-align: center;">{{ \App\Models\Tabwater\TwInvoice::formatInvoiceRef($inv, $budgetYearName) }}</td>
            <td style="border: 1px solid black; color:black;  text-align: center;">{{ $inv->inv_no ?: '-' }}</td>
            <td style="border: 1px solid black; color:black; text-align: center;"></td>
        </tr>
        @endforeach
        <tr>
            <th colspan="11" style="text-align: center">รวม</th>
            <th style="text-align: right">{{ number_format($sum_water_used, 2) }}</th>
            <th></th>
            <th style="text-align: right">{{ number_format($sum_paid, 2) }}</th>
            <th style="text-align: right">{{ number_format($sum_reserve, 2) }}</th>
            <th style="text-align: right">{{ number_format($sum_totalpaid, 2) }}</th>
            <td style="text-align: right"></td>
            <td style="text-align: right"></td>
            <td style="text-align: right"></td>
        </tr>
    </tbody>
    <tfoot>
        <tr>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">#</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ชื่อ-สกุล</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">บ้าน<br/>เลขที่</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">หมู่ที่</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เส้นทาง</th>
            <th rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขผู้ใช้น้ำ</th>
            
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขจาก<br/>โรงงาน</th>
            <th  colspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขอ่านของมาตรวัดน้ำ</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">จำนวน<br/>หน่วย</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">อัตรา<br/>ค่าน้ำ</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">คิด<br/>เป็นเงิน</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ค่าธรรม<br/>เนียม</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">รวมเป็น<br/>เงินบาท</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">เลขใบ<br/>แจ้งหนี้</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">ใบเสร็จ<br/>เลขที่</th>
            <th  rowspan="2" style="border: 1px solid white;background-color: black;color:white; text-align: center;">หมายเหตุ</th>
            
        </tr>
         <tr>
            <th style="border: 1px solid white;background-color: black;color:white; text-align: center;">จาก</th>
            <th style="border: 1px solid white;background-color: black;color:white; text-align: center;">ถึง</th>
        </tr>
    </tfoot>
</table>


    
