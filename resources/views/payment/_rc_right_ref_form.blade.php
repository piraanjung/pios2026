<?php
use App\Http\Controllers\Api\FunctionsController;
use App\Support\OrgPrintHelper;
use Illuminate\Support\Str;

$fnc = new FunctionsController();

$firstInv = $invoicesPaidForPrint[0] ?? null;
$rcAccTrans = $firstInv?->tw_acc_transactions;

// เลขที่ใบเสร็จรับเงิน = ระดับหัวใบเสร็จ (tw_acc_transactions.receipt_no)
// 1 ใบเสร็จสามารถมีได้หลายใบแจ้งหนี้ จึงต้องไม่ใช้เลขใบแจ้งหนี้ (inv_no) ของบิลใดบิลหนึ่ง
$rcReceiptNo = $rcAccTrans?->receipt_no ?? null;
$legacyReceiptCode = $firstInv?->id !== null
    ? (substr('00000', strlen((string) $firstInv->id)) . $firstInv->id)
    : '';
$legacyInvoiceNo = $firstInv
    ? ($firstInv->full_inv_no ?? (substr('00000', strlen((string) $firstInv->inv_no)) . $firstInv->inv_no))
    : '';

// แก้ไข/auto-run เลขที่หัวใบเสร็จได้เฉพาะหน้าหลังบันทึกการชำระเงิน (store / store_by_inv_no)
$allowReceiptEdit = (bool) ($allowReceiptEdit ?? false);

$rcReceiptKey = $receiptKey ?? ('rcp' . ($page ?? 0));
$rcOrgId = (int) ($firstInv?->org_id_fk ?? $firstInv?->tw_meter_infos?->org_id_fk ?? 0);
$resolvedOrg = (isset($orgCtx) && is_array($orgCtx) && ($rcOrgId === 0 || (int) ($orgCtx['org_id'] ?? 0) === $rcOrgId))
    ? $orgCtx
    : OrgPrintHelper::resolve($rcOrgId ?: null);

// เลขที่หัวใบเสร็จ = tw_acc_transactions.id (หัก offset เฉพาะ org ที่กำหนด)
$rcAccTransId = (int) ($rcAccTrans?->id ?? $firstInv?->acc_trans_id_fk ?? 0);
$rcDisplayReceiptNo = \App\Support\ReceiptNumberCounter::displayReceiptNumber(
    $rcAccTransId,
    (int) ($resolvedOrg['org_id'] ?? $rcOrgId)
);
if ($rcDisplayReceiptNo !== '') {
    $rcReceiptNoValue = $rcDisplayReceiptNo;
} else {
    $rcReceiptNoValue = $receiptNoValue ?? ($rcReceiptNo ?: ($legacyReceiptCode !== '' ? $legacyReceiptCode : ''));
}

$resolvedPrintMode = in_array(($printMode ?? null), ['preprinted', 'a4'], true)
    ? $printMode
    : (in_array(($resolvedOrg['receipt_print_mode'] ?? null), ['preprinted', 'a4'], true)
        ? $resolvedOrg['receipt_print_mode']
        : 'preprinted');

// เลขที่ใบเสร็จรับเงิน (RC-) — ข้อมูลเก่าที่ยังไม่มี receipt_no ให้สร้างจาก org_code + ปี พ.ศ. ของวันที่รับเงิน + acc_trans id
$rcReceiptDisplayNo = $rcReceiptNo;
if (($rcReceiptDisplayNo === null || $rcReceiptDisplayNo === '') && $rcAccTrans) {
    $rcOrgCode = trim((string) ($resolvedOrg['org']->org_code ?? ''));
    if ($rcOrgCode === '') {
        $rcOrgCode = 'ORG';
    }
    $rcCreatedAt = (string) ($rcAccTrans->created_at ?? $rcAccTrans->updated_at ?? '');
    $rcBeYear = $rcCreatedAt !== ''
        ? ((int) date('Y', strtotime($rcCreatedAt)) + 543)
        : ((int) date('Y') + 543);
    $rcYy = substr((string) $rcBeYear, -2);
    $rcReceiptDisplayNo = 'RC-' . $rcOrgCode . '-' . $rcYy . '-' . str_pad((string) ($rcAccTrans->id ?? $firstInv?->acc_trans_id_fk ?? 0), 5, '0', STR_PAD_LEFT);
}

// โหมดอ่านอย่างเดียว (หน้าอื่นที่ไม่ใช่ store / store_by_inv_no) ให้แสดงเลขที่จาก log ล่าสุด หรือ fallback เป็นเลขที่ใบเสร็จเดิม
if (!$allowReceiptEdit && ($rcReceiptNoValue === null || $rcReceiptNoValue === '') && $rcReceiptDisplayNo) {
    $rcReceiptNoValue = $rcReceiptDisplayNo;
}

// ช่อง "เลขที่ใบเสร็จรับเงิน" ด้านล่าง: คงรูปแบบเดิม RC-{org}-{yy}-{running} แต่ใช้เลขรันเดียวกับหัวใบเสร็จ
if (!empty($rcDisplayReceiptNo) && !empty($rcReceiptDisplayNo)) {
    $rcReceiptDisplayNo = preg_replace('/\d+$/', $rcDisplayReceiptNo, (string) $rcReceiptDisplayNo);
}

$exp = explode(' ', (string) ($rcAccTrans?->updated_at ?? date('Y-m-d H:i:s')));
$receipt_th_date = $fnc->engDateToThaiDateFormat($exp[0]);

$cashierUser = $rcAccTrans?->cashier_info;
$cashierFullName = $cashierUser
    ? trim(($cashierUser->prefix ?? '') . ($cashierUser->firstname ?? '') . ' ' . ($cashierUser->lastname ?? ''))
    : '';
$collectorSig = $resolvedOrg['signatories']['fin_head'] ?? ['name' => '', 'position' => 'ผู้อำนวยการกองคลัง', 'signature_img' => null];
$receiverDisplayName = $cashierFullName !== '' ? $cashierFullName : ($collectorSig['name'] ?: '........................................');
$receiverSigImg = $cashierUser?->signature_img ?? null;
$finHeadDisplayName = !empty($collectorSig['name']) ? $collectorSig['name'] : '........................................';
$finHeadPosition = !empty($collectorSig['position']) ? $collectorSig['position'] : 'ผู้อำนวยการกองคลัง';
$finHeadSigImg = $collectorSig['signature_img'] ?? null;

$effectiveRcOrgId = (int) ($resolvedOrg['org_id'] ?? $rcOrgId);
$receiptSignatories = $effectiveRcOrgId > 0
    ? (new \App\Services\DocumentSignatoryService())->resolveDocumentSignatories($effectiveRcOrgId, 'receipt', [
        'requester' => [
            'name' => $cashierFullName !== '' ? $cashierFullName : ($collectorSig['name'] ?? ''),
            'position' => '',
            'signature_img' => $receiverSigImg,
        ],
        'show_requester_signature' => true,
        'is_approved' => true,
    ])
    : ['has_workflow' => false, 'slots' => []];
?>


<div class="rc-sheet {{ $resolvedPrintMode === 'a4' ? 'rc-a4' : 'rc-preprinted' }}" data-print-mode="{{ $resolvedPrintMode }}">
<table  width="99.5%" style="{{ $page == 1 ? "margin-top:13px !important;"  : "margin-top:13px !important;" }}">
    <tr>
        <td colspan="7" class="text-center head pt-2 pb-2 header-bg">
            <span class="rc-label">{{ $page == 1 ? 'ต้นขั้ว' : 'สำเนา' }}ใบเสร็จรับเงิน/ใบกำกับภาษี</span>
            &nbsp;
            <div class="tax_number header-bg rc-preprinted-hide">
                @if (!empty($resolvedOrg['tax_id']))
                    เลขที่ผู้เสียภาษี {{ $resolvedOrg['tax_id_formatted'] }}
                @endif
                &nbsp;
            </div>
        </td>
        {{-- <td colspan="1" class="text-center header-bg head2 pt-2 pb-2 border-right-none inv_number_text">เลขที่</td> --}}
        <td colspan="3" class="text-start head2 pt-1 pb-1">
            <div  style="border-bottom: 1px solid #000;font-size: 1.2rem; font-weight:bolder">
                 @if ($allowReceiptEdit)
                 <span class="no-print">เลขที่
                     <input type="text" class="rcp-no-input" data-rcp-key="{{ $rcReceiptKey }}"
                         data-acc-trans-id="{{ (int) ($firstInv->acc_trans_id_fk ?? 0) }}"
                         value="{{ $rcReceiptNoValue }}"
                         style="width:110px;font-size:1.05rem;font-weight:bolder;text-align:center;border:1px solid #999;border-radius:3px;padding:1px 4px;">
                 </span>
                 <span class="print-only rcp-no-print" data-rcp-key="{{ $rcReceiptKey }}"><span class="rc-label">เลขที่ </span><span class="rcp-no-value">{{ $rcReceiptNoValue }}</span></span>
                 @else
                 {{-- หน้าอื่นที่ไม่ใช่ store / store_by_inv_no: แสดงเลขจาก tw_receipt_print_logs แบบอ่านอย่างเดียว --}}
                 <input type="hidden" class="rcp-no-input" data-rcp-key="{{ $rcReceiptKey }}"
                     data-acc-trans-id="{{ (int) ($firstInv->acc_trans_id_fk ?? 0) }}"
                     value="{{ $rcReceiptNoValue }}">
                 <span class="rc-label">เลขที่ </span><span class="rcp-no-value">{{ $rcReceiptNoValue ?: '-' }}</span>
                 @endif
                &nbsp;
            </div>
            <div class="header-bg rc-preprinted-hide" style="">
              
               <div style="font-size: 0.9rem; font-weight:bolder">เลขที่ใบเสร็จรับเงิน </div>
               <div style="text-indent: 10px">{{ $rcReceiptDisplayNo ?: '-' }}</div>
            </div>
        </td>
    </tr>
    <tr class="ref">
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>
        <td width="10%" class=" border-0"></td>

    </tr>
    <tr>
        <td colspan="7" class="text-left text-primary row2 rc-label">
             {{ $resolvedOrg['org_name'] ?: '-' }}
            &nbsp;
            <div class="address2">
               {{ $resolvedOrg['full_address'] ?: '-' }}
                &nbsp;
            </div>
        </td>
        <td colspan="3" class="text-center pt-4 pb-0 row2">
                <div style="font-weight:bolder" class="rc-label">วันที่ออกใบเสร็จรับเงิน</div>
                <div>{{ $receipt_th_date }}</div>

            @if ($receipt_th_date < $fnc->engDateToThaiDateFormat(date('Y-m-d')))
                {{-- <div style="font-size: 0.7rem;"> ( ปริ้น: {{ $fnc->engDateToThaiDateFormat(date('Y-m-d')) }} ) </div> --}}
            @endif
              &nbsp;
        </td>
    </tr>
    {{-- <tr>
        <td colspan="10" style=" padding:0px !important">  &nbsp;</td>
    </tr> --}}
    <tr>
        <td colspan="2" class="waterUsedHisHead pl-2 header-bg">
             ชื่อผู้ใช้น้ำ 
            &nbsp;
        </td>
        <td colspan="5" class="{{ $page ==1 ? 'pl-5' : 'pl-4' }}"
            style="height: 3rem !important;">
            {{-- &nbsp; --}}
          <span class="{{ $page ==2 ? 'pl-1' : '' }}">
             {{ $invoicesPaidForPrint[0]->tw_meter_infos->user->prefix . '' . $invoicesPaidForPrint[0]->tw_meter_infos->user->firstname . ' ' . $invoicesPaidForPrint[0]->tw_meter_infos->user->lastname }}
        </span>
            </td>

        <td colspan="3" rowspan="2" class="text-center border-0" >
            &nbsp;
             <img src="{{ $resolvedOrg['logo_url'] }}" width="100" alt="Logo" class="rc-preprinted-hide" onerror="this.style.display='none'"> 
        </td>
    </tr>

    <tr>
        <td colspan="2" class="waterUsedHisHead pl-3 header-bg">
             ที่อยู่ 
            &nbsp;
        </td>
        <td colspan="5" class="address pt-2 {{ $page ==1 ? 'pl-5' : 'pl-4' }}"
         style="height: 3rem !important; padding-top: 15px !important;">
          {{-- &nbsp;
        <br> --}}
        {{-- {{ dd($invoicesPaidForPrint[0]) }} --}}
        <span class="{{ $page ==2 ? 'pl-1' : '' }}">
            @php
                $rcMeterInfo = $invoicesPaidForPrint[0]->tw_meter_infos ?? null;
                $rcMeterAddr = trim((string) ($rcMeterInfo->meter_address ?? ''));
                $rcUserAddr  = trim((string) ($rcMeterInfo?->user?->address ?? ''));
                $rcDisplayAddr = ($rcMeterAddr !== '' && $rcMeterAddr !== '-') ? $rcMeterAddr : ($rcUserAddr !== '' ? $rcUserAddr : '-');
            @endphp
            {{ $rcDisplayAddr }}
            {{ $rcMeterInfo?->undertake_zone?->zone_name ?? $rcMeterInfo?->user?->user_zone?->zone_name }}
            ต.{{ $rcMeterInfo?->user?->user_tambon?->tambon_name ?? '-' }}
            อ.{{ $rcMeterInfo?->user?->user_district?->district_name ?? '-' }}
            จ.{{ $rcMeterInfo?->user?->user_province?->province_name ?? '-' }}
            {{ $rcMeterInfo?->user?->user_tambon?->zipcode ?? '' }}
        </span>
        </td>

    </tr>

</table>

<table border="0" width="100%" style="margin-top:5px !important">
    <tr>

        <td width="30%" class="waterUsedHisHead pl-2 header-bg">
             เลขที่ผู้เสียภาษีผู้ใช้น้ำ 
            <!-- &nbsp; -->
        </td>
        <td width="25%" class="text-left pl-2 pt-3 text-center">
            {{-- {{ $invoicesPaidForPrint[0]->tw_meter_infos->user->id_card }} --}}
            <!-- &nbsp; -->
             -

        </td>
        <td width="4%" class="border-0">&nbsp;</td>
        <td width="18%" class="waterUsedHisHead pl-2 header-bg">
             เลขมิเตอร์ 
            <!-- &nbsp; -->
        </td>
        <td width="20%" class="text-left pt-3 {{ $page == 1 ? 'pl-3' : 'pl-3' }}">
            <!-- {{-- &nbsp; --}} -->

            {{ optional($invoicesPaidForPrint[0]->tw_meter_infos)->meternumber ?? '-' }}
        </td>
    </tr>
</table>

<table border="0" width="{{ $page == 1  ? '100%' : '100%'}}" id="tabwater_info"
style="margin-top:10px !important;"
>

    <tr>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>
                 ประจำ
                &nbsp;
            </div>
            <div>
                 เดือน
                &nbsp;
            </div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>
                 วันที่
                &nbsp;
            </div>
            {{-- <div> --}}
                &nbsp;
                 จดมาตร 
            </div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="9%">
            <div>
                 มิเตอร์ 
                <!-- &nbsp; -->
            </div>
            <div> 
                <!-- &nbsp; -->
                 ปัจจุบัน 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (หน่วย) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>
                <!-- &nbsp; -->
                  มิเตอร์ 
            </div>
            <div>
                <!-- &nbsp; -->
                  ครั้งก่อน 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                      (หน่วย) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="8%">
            <div>
                <!-- &nbsp; -->
                จำนวน 
            </div>
            <div>
                <!-- &nbsp; -->
                 น้ำที่ใช้ 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (หน่วย) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>
                <!-- &nbsp; -->
                 ค่าน้ำ 
            </div>
            <div>
                <!-- &nbsp; -->
                 ประปา 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (บาท) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>
                <!-- &nbsp; -->
                 ค่ารักษา 
            </div>
            <div>
                <!-- &nbsp; -->
                 มิเตอร์ 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (บาท) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="9%">
            <div>
                <!-- &nbsp; -->
                 Vat 7% 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (บาท) 
                </sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="13%">
            <div>
                <!-- &nbsp; -->
                 จำนวนเงิน 
            </div>
            <div><sup>
                    <!-- &nbsp; -->
                     (บาท) 
                </sup></div>
        </td>
    </tr>
    <?php $total = 0;
    $reserveMeter = 0;
    $totalVat7 = 0;
    ?>

    @if (strlen($invoicesPaidForPrint[0]['currentmeter']) >= 4)
        <style>
            .inv_p {
                font-size: 12px !important
            }

            .inf {
                font-size: 12px !important
            }
        </style>
    @endif
    <tr>
        <td colspan="9" style="padding:2px !important;"></td>
    </tr>
    @foreach ($invoicesPaidForPrint as $key => $item)
        <tr id="{{ collect($invoicesPaidForPrint)->count() > 3 ? 'info_over6' : 'info' }}">
            <td class="text-right inv_p">
                <?php
                $invPName = trim($item->invoice_period->inv_p_name ?? '');
                $exp = preg_split('/[\s\-]+/', $invPName);
                $monthPart = trim($exp[0] ?? '');
                $yearPart = $exp[1] ?? '';
                $year = strlen($yearPart) >= 4 ? substr($yearPart, 2) : $yearPart;
                $monthNum = is_numeric($monthPart) ? str_pad($monthPart, 2, '0', STR_PAD_LEFT) : $fnc->fullThaiMonth($monthPart);
                echo $monthNum . ($year !== '' ? "/" . $year : '');
                ?>
                <!-- {{-- &nbsp; --}} -->
            </td>
            <td class="text-center inf">
                <?php
                $rawRecordDate = $item->meter_recorded_at ?? $item->updated_at ?? $item->created_at;
                if ($rawRecordDate) {
                    $recordDateStr = Str::substr((string) $rawRecordDate, 0, 10);
                    $thRecordDate = $fnc->engDateToThaiDateFormat($recordDateStr);
                    $dateArray = explode("/", $thRecordDate);
                    echo ($dateArray[0] ?? '') . "/" . ($dateArray[1] ?? '') . "/" . Str::substr($dateArray[2] ?? '', 2, 2);
                } else {
                    $dateArray = explode("/", $receipt_th_date);
                    echo ($dateArray[0] ?? '') . "/" . ($dateArray[1] ?? '') . "/" . Str::substr($dateArray[2] ?? '', 2, 2);
                }
                ?>
                <!-- {{-- &nbsp; --}} -->
            </td>

            <td class="text-right inf">
                <?php echo number_format($item['currentmeter']); ?>
                <!-- {{-- &nbsp; --}} -->
            </td>
            <td class="text-right inf">
                <?php echo number_format($item['lastmeter']); ?>
                {{-- &nbsp; --}}
            </td>
            <td class="text-right number inf">
                <?php
                $waterUsedNet = isset($item['water_used']) ? floatval($item['water_used']) : (intval($item['currentmeter']) - intval($item['lastmeter']));
                $reserveMeter = isset($item['reserve_meter']) ? floatval($item['reserve_meter']) : ($waterUsedNet == 0 ? 10 : 0);
                $used_price = isset($item['paid']) ? floatval($item['paid']) : ($waterUsedNet * 8);
                $paid = $used_price + $reserveMeter;
                $vat7 = isset($item['vat']) ? floatval($item['vat']) : ($paid * 0.07);
                $rowTotal = isset($item['totalpaid']) ? floatval($item['totalpaid']) : ($paid + $vat7);
                $total += $paid;
                $totalVat7 += $vat7;
                ?>
                <span id="unit_used">
                    {{ number_format($waterUsedNet) }}
                    {{-- &nbsp; --}}
                </span>
            </td>
            <td class="text-right number inf">
                {{ number_format($used_price, 2) }}
            </td>
            <td class="text-right number inf">
                <?php echo number_format($reserveMeter, 2); ?>
            <!-- &nbsp; -->
            </td>
            <td class="text-right number inf">{{ number_format($vat7, 2) }}</td>
            <td class="text-right number t2-pr-3 inf">
                {{ number_format($rowTotal, 2) }}
                <!-- {{-- &nbsp; --}} -->
            </td>
        </tr>
    @endforeach
    {{-- @endfor --}}

    @for ($i = collect($invoicesPaidForPrint)->count(); $i <2;$i++)
        <tr id="{{ $i == 2? '' : 'info' }}">
            @for ($j = 0; $j < 9; $j++)
                <td class="border-0">&nbsp;</td>
            @endfor
        </tr>
    @endfor

 <tr>
        <td colspan="9" style="padding:4px !important;border-top: 1px solid #FFF !important; 
        border-left: 1px solid #FFF !important; border-right: 1px solid #FFF !important;"></td>
    </tr>
 <tr>
        <td colspan="4" class="text-center border-0" rowspan="3" style="border-top: white solid 2px !important">
            &nbsp;
            @if (!empty($resolvedOrg['phone']))
                <div class="rc-preprinted-hide">{{ $resolvedOrg['dept_name'] }} โทร. {{ $resolvedOrg['phone'] }}</div>
            @else
                <div class="rc-preprinted-hide">{{ $resolvedOrg['dept_name'] }}</div>
            @endif
        </td>
        <td class="pl-2 summary_text" colspan="4">
            <!-- &nbsp; -->
             <span class="rc-label">รวมเป็นเงิน <span class="baht"> (บาท)</span></span> 
        </td>
        <td class="text-right t2-pr-3 ">
            <!-- {{-- &nbsp; --}} -->
            {{ number_format($total, 2) }}
        </td>
    </tr>

    <tr>
        <td class="pl-3 summary_text" colspan="4">
            <!-- &nbsp; -->
             <span class="rc-label">ภาษีมูลค่าเพิ่ม {{ $resolvedOrg['vat_percent'] > 0 ? rtrim(rtrim(number_format($resolvedOrg['vat_percent'], 2), '0'), '.') . '%' : '' }} <span class="baht"> (บาท)</span></span> 
        </td>
        <td class="text-right t2-pr-3 pt-2">
            <!-- {{-- &nbsp; --}} -->
            {{ number_format($totalVat7, 2) }}
        </td>
    </tr>
    <tr>
        <td class="pl-2 pt-0 summary_text" colspan="5">
            <div class="row">
                <div class="col-8 pt-1">
                    <span style="font-size: 0.95rem">
                        <!-- &nbsp; -->
                         <span class="rc-label">รวมที่ต้องชำระทั้งสิ้น</span></span> 
                     <span class="baht rc-label">
                        (บาท)

                     </span>
                </div>
                <div class="col-4 text-right t2-pr-3 pt-2 header-bg">
                    <h5>
                        {{ number_format($total + $totalVat7, 2) }}
                        <!-- {{-- &nbsp; --}} -->
                    </h5>
                </div>
            </div>
            <div class="text-right t2-pr-3" style="font-size: 0.8rem">
                ({{ App\Http\Controllers\Api\FunctionsController::convertAmountToLetter(number_format($total + $totalVat7, 2)) }})
            </div>

        </td>
    </tr>
</table>

@if(!empty($receiptSignatories['has_workflow']) && !empty($receiptSignatories['slots']))
    @include('components.document_signatories', ['signatoryData' => $receiptSignatories, 'compact' => true, 'showDate' => false])
@else
<table border="0" width="100%" class="mt-2">
    <tr>
         <td colspan="3" class="text-center border-left-none">
            <div style="padding-bottom:20px !important">
             <span class="rc-label">(ลงชื่อ)</span> 
            @if (!empty($receiverSigImg) && !Str::endsWith(strtolower($receiverSigImg), '.pdf'))
                <img src="{{ asset($receiverSigImg) }}" width="130" height="40" class="rc-preprinted-hide" style="position: absolute; margin-top:-5px; margin-left: -70px; object-fit: contain;">
            @endif
            </div>
                ( &nbsp;&nbsp;{{ $receiverDisplayName }}&nbsp;&nbsp;)
            </div>
            <div class="rc-label">
                 ผู้รับเงิน
            </div>

        </td>
        <td colspan="3" class="text-center border-left-none">
            <div style="padding-bottom:20px !important">
             <span class="rc-label">(ลงชื่อ)</span> 
            @if (!empty($finHeadSigImg) && !Str::endsWith(strtolower($finHeadSigImg), '.pdf'))
                <img src="{{ asset($finHeadSigImg) }}" width="130" height="40" class="rc-preprinted-hide" style="position: absolute; margin-top:-5px; margin-left: -70px; object-fit: contain;">
            @endif
            </div>
                ( &nbsp;&nbsp;{{ $finHeadDisplayName }}&nbsp;&nbsp;)
            </div>
            <div class="rc-label">
                 {{ $finHeadPosition }}
            </div>

        </td>
    </tr>
</table>
@endif
</div>

