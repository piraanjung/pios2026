<?php
use App\Http\Controllers\Api\FunctionsController;
use App\Support\OrgPrintHelper;
use Illuminate\Support\Str;

$fnc = new FunctionsController();
$firstInv = $invoicesPaidForPrint[0] ?? null;
$rcAccTrans = $firstInv?->tw_acc_transactions;

$exp = explode(' ', (string) ($rcAccTrans?->updated_at ?? date('Y-m-d H:i:s')));
$receipt_th_date = $fnc->engDateToThaiDateFormat($exp[0]);

$rcReceiptNo = $rcAccTrans?->receipt_no ?? null;

$rcOrgId = (int) ($firstInv?->org_id_fk ?? $firstInv?->tw_meter_infos?->org_id_fk ?? 0);
$resolvedOrg = (isset($orgCtx) && is_array($orgCtx) && ($rcOrgId === 0 || (int) ($orgCtx['org_id'] ?? 0) === $rcOrgId))
    ? $orgCtx
    : OrgPrintHelper::resolve($rcOrgId ?: null);

// เลขที่ใบเสร็จรับเงิน (RC-) — ข้อมูลเก่าที่ยังไม่มี receipt_no ให้สร้างจาก org_code + ปี พ.ศ. ของวันที่รับเงิน + acc_trans id
// (ไม่ใช้เลขใบแจ้งหนี้ INV- ของบิลใดบิลหนึ่ง เพราะ 1 ใบเสร็จมีได้หลายใบแจ้งหนี้)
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
    $rcReceiptDisplayNo = 'RC-' . $rcOrgCode . '-' . $rcYy . '-' . str_pad((string) $rcAccTrans->id, 5, '0', STR_PAD_LEFT);
}

// ค่าที่ส่งมาจาก parent (หน้าหลังบันทึก = เลขรันถัดไป, หน้าอื่น = เลขล่าสุดจาก tw_receipt_print_logs)
if (($receiptNoValue ?? null) !== null && $receiptNoValue !== '') {
    $rcReceiptDisplayNo = $receiptNoValue;
}

// ใช้ tw_acc_transactions.id (หัก offset เฉพาะ org ที่กำหนด) เป็นเลขที่ใบเสร็จ
$rcAccTransId = (int) ($rcAccTrans?->id ?? $firstInv?->acc_trans_id_fk ?? 0);
$rcDisplayReceiptNo = \App\Support\ReceiptNumberCounter::displayReceiptNumber(
    $rcAccTransId,
    (int) ($resolvedOrg['org_id'] ?? $rcOrgId)
);
if ($rcDisplayReceiptNo !== '' && !empty($rcReceiptDisplayNo)) {
    // คงรูปแบบเดิม RC-{org}-{yy}-{running} แต่ใช้เลขรันเดียวกับหัวใบเสร็จ
    $rcReceiptDisplayNo = preg_replace('/\d+$/', $rcDisplayReceiptNo, (string) $rcReceiptDisplayNo);
}

$cashierUser = $rcAccTrans?->cashier_info;
$cashierFullName = $cashierUser
    ? trim(($cashierUser->prefix ?? '') . ($cashierUser->firstname ?? '') . ' ' . ($cashierUser->lastname ?? ''))
    : '';
$receiverSigImg = $cashierUser?->signature_img ?? null;
$collectorSig = $resolvedOrg['signatories']['fin_head'] ?? ['name' => '', 'position' => '', 'signature_img' => null];
$finHeadDisplayName = !empty($collectorSig['name']) ? $collectorSig['name'] : '........................................';

// ช่องลงนามตามสายงานอนุมัติขององค์กร (doc_type = receipt) — ถ้าไม่มี workflow จะได้ slots ว่าง แล้วไปใช้ตาราง 2 ลายเซ็นเดิม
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

$rcMeterInfo = $firstInv->tw_meter_infos ?? null;
$rcMeterAddr = trim((string) ($rcMeterInfo->meter_address ?? ''));
$rcUserAddr  = trim((string) ($rcMeterInfo?->user?->address ?? ''));
$rcDisplayAddr = ($rcMeterAddr !== '' && $rcMeterAddr !== '-') ? $rcMeterAddr : ($rcUserAddr !== '' ? $rcUserAddr : '');
?>

{{-- ฟอร์มสำหรับองค์กรที่มีกระดาษใบเสร็จสำเร็จรูป: พิมพ์เฉพาะข้อมูล ไม่มีหัวข้อ/เส้นตาราง --}}
<table  width="100%" style="{{ $page == 1 ? "margin-top:13px !important;"  : "margin-top:10px !important;" }}">
    <tr>
        <td colspan="7" class="text-center head pt-2 pb-2 header-bg">
            &nbsp;
            <div class="tax_number header-bg">
                &nbsp;
            </div>
        </td>
        <td colspan="3" class="text-center head2 pt-2 pb-2">
            <div class="tax_number pt-1">
                &nbsp;
            </div>
            <div class="header-bg" style="font-size: 1.4rem; font-weight:bolder">
                &nbsp;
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
        <td colspan="7" class="text-left text-primary row2">
            &nbsp;
            <div class="address2">
                &nbsp;
            </div>
        </td>
        <td colspan="3" class="text-center pt-4 pb-0 row2">
                {{ $receipt_th_date }}

            @if ($receipt_th_date < $fnc->engDateToThaiDateFormat(date('Y-m-d')))
                <div style="font-size: 0.7rem;"> ( ปริ้น: {{ $fnc->engDateToThaiDateFormat(date('Y-m-d')) }} ) </div>
            @endif
              &nbsp;
        </td>
    </tr>
    <tr>
        <td colspan="2" class="waterUsedHisHead pl-2 header-bg">
            &nbsp;
        </td>
        <td colspan="5" class="{{ $page ==1 ? 'pl-5' : 'pl-4' }}"
            style="height: 3rem !important;">
          <span class="{{ $page ==2 ? 'pl-1' : '' }}">
             {{ $rcMeterInfo?->user?->prefix . '' . $rcMeterInfo?->user?->firstname . ' ' . $rcMeterInfo?->user?->lastname }}
        </span>
            </td>

        <td colspan="3" rowspan="2" class="text-center border-0" >
            &nbsp;
        </td>
    </tr>

    <tr>
        <td colspan="2" class="waterUsedHisHead pl-3 header-bg">
            &nbsp;
        </td>
        <td colspan="5" class="address pt-2 {{ $page ==1 ? 'pl-5' : 'pl-4' }}"
         style="height: 3rem !important; padding-top: 15px !important;">
        <span class="{{ $page ==2 ? 'pl-1' : '' }}">
            {{ $rcDisplayAddr }}
            {{ $rcMeterInfo?->undertake_zone?->zone_name ?? $rcMeterInfo?->user?->user_zone?->zone_name }}
            ต.{{ $rcMeterInfo?->user?->user_tambon?->tambon_name ?? '' }}
            อ.{{ $rcMeterInfo?->user?->user_district?->district_name ?? '' }}
            จ.{{ $rcMeterInfo?->user?->user_province?->province_name ?? '' }}
            {{ $rcMeterInfo?->user?->user_tambon?->zipcode ?? '' }}
        </span>
        </td>
    </tr>

</table>

<table border="0" width="100%" style="margin-top:0px !important">
    <tr>
        <td width="30%" class="waterUsedHisHead pl-2 header-bg">
            &nbsp;
        </td>
        <td width="25%" class="text-left pl-2 pt-3">
            &nbsp;
        </td>
        <td width="14%" class="border-0">&nbsp;</td>
        <td width="8%" class="waterUsedHisHead pl-2 header-bg">
            &nbsp;
        </td>
        <td width="20%" class="text-left pt-3 {{ $page == 1 ? 'pl-3' : 'pl-3' }}">
            {{ optional($rcMeterInfo)->meternumber ?? '-' }}
        </td>
    </tr>
</table>

<table border="0" width="{{ $page == 1  ? '97%' : '99%'}}" id="tabwater_info"
style="margin-top:10px !important;{{ $page == 1  ? 'margin-left:0.4rem !important' : 'margin-left:-0.5rem !important'}}"
>
    <tr>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>&nbsp;</div>
            <div>&nbsp;</div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>&nbsp;</div>
            &nbsp;
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="9%">
            <div>&nbsp;</div>
            &nbsp;
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="8%">
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="10%">
            <div>&nbsp;</div>
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="9%">
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
        <td class="waterUsedHisHead2 header-bg text-center" width="13%">
            <div>&nbsp;</div>
            <div><sup>&nbsp;</sup></div>
        </td>
    </tr>
    <?php $total = 0;
    $reserveMeter = 0;
    $totalVat7 = 0;
    ?>

    @if (strlen($firstInv['currentmeter'] ?? '') >= 4)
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
        <tr id="{{ collect($invoicesPaidForPrint)->count() > 6 ? 'info_over6' : 'info' }}">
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
            </td>

            <td class="text-right inf">
                <?php echo number_format($item['currentmeter']); ?>
            </td>
            <td class="text-right inf">
                <?php echo number_format($item['lastmeter']); ?>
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
                </span>
            </td>
            <td class="text-right number inf">
                {{ number_format($used_price, 2) }}
            </td>
            <td class="text-right number inf">
                <?php echo number_format($reserveMeter, 2); ?>
            </td>
            <td class="text-right number inf">{{ number_format($vat7, 2) }}</td>
            <td class="text-right number t2-pr-3 inf">
                {{ number_format($rowTotal, 2) }}
            </td>
        </tr>
    @endforeach

    @for ($i = collect($invoicesPaidForPrint)->count(); $i < 5; $i++)
        <tr id="{{ $i == 5 ? '' : 'info' }}">
            @for ($j = 0; $j < 9; $j++)
                <td class="border-0">&nbsp;</td>
            @endfor
        </tr>
    @endfor

 <tr>
        <td colspan="9" style="padding:4px !important;"></td>
    </tr>
 <tr>
        <td colspan="4" class="text-center border-0" rowspan="3">
            &nbsp;
              <div style="font-size: 0.9rem; font-weight:bolder; text-align:center; margin-top:1rem">เลขที่ใบเสร็จรับเงิน </div>
               <div>{{ $rcReceiptDisplayNo ?: '-' }}</div>
        </td>
        <td class="pl-2 summary_text" colspan="4">
            &nbsp;
        </td>
        <td class="text-right t2-pr-3 ">
            {{ number_format($total, 2) }}
        </td>
    </tr>

    <tr>
        <td class="pl-3 summary_text" colspan="4">
            &nbsp;
        </td>
        <td class="text-right t2-pr-3 pt-2">
            {{ number_format($totalVat7, 2) }}
        </td>
    </tr>
    <tr>
        <td class="pl-2 pt-0 summary_text" colspan="5">
            <div class="row">
                <div class="col-8 pt-1">
                    <span style="font-size: 0.95rem">
                        &nbsp;
                       
                        &nbsp;
                     </span>
                </div>
                <div class="col-4 text-right t2-pr-3 pt-2 header-bg">
                    <h5>
                        {{ number_format($total + $totalVat7, 2) }}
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
<table border="0" width="96%" class="mt-2">
    <tr>
        <td colspan="3" class="text-center border-right-none">
            <div style="padding-bottom:20px !important">
                &nbsp;
            </div>

            (&nbsp;&nbsp;{{ $cashierFullName !== '' ? $cashierFullName : '........................................' }}&nbsp;&nbsp;)

            <div>&nbsp;
            </div>

        </td>
        <td colspan="3" class="text-center border-left-none">
            <div style="padding-bottom:20px !important">
                &nbsp;
            </div>
                ( &nbsp;&nbsp;{{ $finHeadDisplayName }}&nbsp;&nbsp;  )
            <div>
                &nbsp;
            </div>

        </td>
    </tr>
</table>
@endif
