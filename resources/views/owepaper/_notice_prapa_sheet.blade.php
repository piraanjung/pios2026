@php
    $meter = $item['meter'];
    $invoices = $item['res'];
    $latest = $item['latest'];
    $user = $meter?->user;
    $periodBreakdown = $item['period_breakdown'] ?? [];

    $fullName = trim(($user->prefix ?? '') . ($user->firstname ?? '-') . ' ' . ($user->lastname ?? ''));
    $userAddress = $meter?->meter_address ?: ($user?->address ?? '-');
    $zoneName = $meter?->undertake_zone?->zone_name ?? ($user?->user_zone?->zone_name ?? '');
    $addressWithZone = trim($userAddress . ($zoneName !== '' && !str_contains($userAddress, 'หมู่') ? ' ' . $zoneName : ''));
    $grandTotal = (float) $item['owe_sum'];
    $monthsCount = count($periodBreakdown) > 0 ? count($periodBreakdown) : $invoices->count();

    $meterDisplay = $meter?->meternumber ?: ($meter?->meter_id ?? '-');
    $orgTambonName = $org?->tambons?->tambon_name ?? '-';
    $orgDistrictName = $org?->districts?->district_name ?? '-';
    $orgProvinceName = $org?->provinces?->province_name ?? '-';
    $orgZip = $org?->org_zipcode ?? '';
    $orgPhoneStr = $org?->org_dept_phone ?: ($org?->org_phone ?? '-');
    $orgDisplayName = trim(($org?->orgType?->name ?? '') . ($org?->org_name ?? ''));
    $orgOfficeLine2 = 'ตำบล' . $orgTambonName;
    $orgOfficeLine3 = trim($org?->org_route ?: ($org?->org_address ?? ''));

    $formatPeriodCell = function (string $periodName): array {
        $clean = trim($periodName);
        if (preg_match('/^(\d{1,2})\s*[-_\/]\s*(\d{2,4})$/', $clean, $m)) {
            $yr = strlen($m[2]) === 4 ? substr($m[2], -2) : $m[2];
            return [$m[1], '-', $yr];
        }
        return [$clean];
    };

    $periodChunks = array_chunk($periodBreakdown, 7);
    if (empty($periodChunks)) {
        $periodChunks = [[]];
    }

    $showSignatureImage = !empty($isApproved) && !empty($signerSignatureImg)
        && !\Illuminate\Support\Str::endsWith(strtolower($signerSignatureImg), '.pdf');
@endphp

<div class="prapa-notice-page">
    @if(!empty($showDraftWatermark))
        <div class="prapa-draft-banner no-print">
            ⏳ เอกสารฉบับร่าง (รอการอนุมัติตาม Workflow ครบทุกขั้นก่อนลงนามและสั่งพิมพ์ส่งผู้ใช้น้ำ)
        </div>
    @endif

    {{-- ส่วนบน: ที่อยู่ผู้ส่ง --}}
    <div class="prapa-sender-block">
        <div>กิจการประปา{{ $orgDisplayName }}</div>
        <div>{{ $org?->org_address ?? '-' }} ต.{{ $orgTambonName }}</div>
        <div>อ.{{ $orgDistrictName }} จ.{{ $orgProvinceName }} {{ $orgZip }}</div>
    </div>

    {{-- ส่วนที่อยู่ผู้รับ (สำหรับซองหน้าต่าง) --}}
    <div class="prapa-recipient-wrap">
        <div class="prapa-recipient-spacer"></div>
        <div class="prapa-recipient-block">
            <div>เรียน &nbsp; {{ $fullName }}</div>
            <div class="prapa-recipient-indent">{{ $addressWithZone }} ต.{{ $orgTambonName }}</div>
            <div class="prapa-recipient-indent">อ.{{ $orgDistrictName }} จ.{{ $orgProvinceName }} {{ $orgZip }}</div>
        </div>
    </div>

    <hr class="prapa-hr">

    {{-- หัวหนังสือราชการตราครุฑ --}}
    <div class="prapa-garuda-header">
        <div class="prapa-garuda-left">
            {{ $docPrefix ?: 'ที่ ' }}
        </div>
        <div class="prapa-garuda-center">
            <img src="{{ asset('logo/krut.png') }}" alt="ตราครุฑ" class="prapa-krut-img">
        </div>
        <div class="prapa-garuda-right">
            <div>สำนักงาน{{ $org?->orgType?->name ?? 'เทศบาล' }}</div>
            <div>{{ $orgOfficeLine2 }}</div>
            <div>{{ trim($orgOfficeLine3 . ' ' . $orgZip) }}</div>
        </div>
    </div>

    <div class="prapa-date-row">
        <div class="prapa-date-spacer"></div>
        <div class="prapa-date-val">วันที่ {{ $noticeDateThai }}</div>
    </div>

    <div class="mt-3">เรื่อง ขอให้ชำระหนี้ค้างค่าน้ำประปา</div>
    <div class="mt-2">เรียน &nbsp; <b>{{ $fullName }}</b></div>

    <div class="mt-2 prapa-indent">
        <div style="letter-spacing: 0.8px;">
            ตามที่ท่านเป็นผู้ใช้น้ำของ กิจการประปา{{ $orgDisplayName }}
            เลขที่ผู้ใช้น้ำ <b>{{ $meterDisplay }}</b>
        </div>
        ในนามของ <b>{{ $fullName }}</b> ซึ่งมีหนี้ค้างชำระค่าน้ำประปา ดังนี้
    </div>

    {{-- ตารางสรุปหนี้ค้างชำระแนวนอน --}}
    @foreach($periodChunks as $cIdx => $chunk)
        @php $isLastChunk = ($cIdx === count($periodChunks) - 1); @endphp
        <table class="prapa-table">
            <tr>
                <th class="prapa-label-col">ประจำเดือน</th>
                @foreach($chunk as $p)
                    @php $lines = $formatPeriodCell((string) ($p['period_name'] ?? '-')); @endphp
                    <th>
                        @foreach($lines as $line)
                            <div>{{ $line }}</div>
                        @endforeach
                        @if(!empty($p['invoice_ref']) && $p['invoice_ref'] !== '-')
                            <div style="font-size: 7.5pt; font-weight: normal;">{{ $p['invoice_ref'] }}</div>
                        @endif
                    </th>
                @endforeach
                @if($isLastChunk)
                    <th class="prapa-textsum-area">รวม (บาท)</th>
                @endif
            </tr>
            <tr>
                <th class="prapa-label-col">จำนวนเงิน(บาท)</th>
                @foreach($chunk as $p)
                    <td class="prapa-amt-cell">{{ number_format((float) ($p['amount'] ?? 0), 2) }}</td>
                @endforeach
                @if($isLastChunk)
                    <th class="prapa-textsum-area prapa-amt-cell">{{ number_format($grandTotal, 2) }}</th>
                @endif
            </tr>
        </table>
    @endforeach

    <div class="prapa-indent fw-bold font-weight-bold">
        ค้างชำระ <b>{{ $monthsCount }}</b> เดือน รวมเป็นเงินที่ต้องชำระทั้งสิ้น <b>{{ number_format($grandTotal, 2) }}</b> บาท
    </div>

    <div class="mt-1 prapa-indent">
        <div style="letter-spacing: -0.35px;">
            ในการนี้ จึงขอให้ท่านโปรดติดต่อชำระค่าน้ำประปา ได้ที่ กองคลัง{{ $orgDisplayName }} ให้แล้วเสร็จ
        </div>
        ภายในวันที่ <span class="due-date-text prapa-due-underline">{{ $dueDateDisplay !== '' ? $dueDateDisplay : '_________________________' }}</span>
        หากเกินกำหนด กิจการประปามีความจำเป็นต้องระงับการใช้น้ำในวันถัดไป
        และจะจ่ายน้ำใหม่หลังจากได้รับการชำระหนี้ค้างทั้งหมดพร้อมทั้งค่าธรรมเนียมการใช้น้ำแล้ว
    </div>

    <div class="mt-1 prapa-indent">
        จึงเรียนมาเพื่อโปรดชำระค่าน้ำประปาภายในกำหนด หวังเป็นอย่างยิ่งคงได้รับความร่วมมือด้วยดีเช่นเคย
        ขอขอบพระคุณมา ณ โอกาสนี้ หรือหากท่านชำระค่าน้ำประปาแล้วต้องขออภัยไว้ ณ ที่นี้ด้วย
    </div>

    {{-- ส่วนท้าย: QR Code (ซ้าย) + ลายเซ็นผู้ลงนาม (ขวา) --}}
    <div class="prapa-footer-row">
        <div class="prapa-qr-col">
            <div class="prapa-qr-card">
                <div style="font-size: 0.9rem;">สแกน QR CODE</div>
                <div class="prapa-qr-title-sub">ชำระเงินค่าน้ำประปา</div>
                <div style="font-size: 0.85rem; margin-bottom: 4px;">จำนวนที่ต้องชำระ {{ number_format($grandTotal, 2) }} บาท</div>
                <textarea class="qrcode_text d-none" data-target="qr_prapa_{{ $qrSuffix }}">{{ $item['qrcode'] }}</textarea>
                <div id="qr_prapa_{{ $qrSuffix }}" class="d-inline-block"></div>
            </div>
        </div>

        <div class="prapa-sign-col">
            <div class="prapa-respect-row">
                <div class="prapa-respect-spacer"></div>
                <div class="prapa-respect-text">ขอแสดงความนับถือ</div>
            </div>
            @php
                $wfSlots = $documentSignatories['slots'] ?? [];
                $useMultiSigners = !empty($documentSignatories['has_workflow']) && count($wfSlots) > 1;
                $singleSlot = (!empty($documentSignatories['has_workflow']) && count($wfSlots) === 1) ? $wfSlots[0] : null;
                $effSignerName = $singleSlot && !empty($singleSlot['name']) ? $singleSlot['name'] : $signerName;
                $effSignerPos = $singleSlot && !empty($singleSlot['position']) ? $singleSlot['position'] : $signerPosition;
                $effSignerUrl = $singleSlot ? ($singleSlot['signature_url'] ?? null) : ($showSignatureImage ? asset($signerSignatureImg) : null);
            @endphp
            @if($useMultiSigners)
                <div class="mt-2">
                    @include('components.document_signatories', ['signatoryData' => $documentSignatories, 'compact' => true, 'showDate' => false])
                </div>
            @else
                <div class="prapa-sign-block-row">
                    <div class="prapa-sign-spacer"></div>
                    <div class="prapa-sign-inner">
                        <div class="prapa-sign-img-wrap">
                            @if($effSignerUrl)
                                <img src="{{ $effSignerUrl }}" alt="ลายเซ็นผู้ลงนาม" style="max-height: 48px; object-fit: contain;">
                            @endif
                        </div>
                        <div>( {{ $effSignerName ?: '..............................................' }} )</div>
                        <div>{{ $effSignerPos ?: ('นายก' . ($org?->orgType?->name ?? '') . ($org?->org_name ?? '')) }}</div>
                    </div>
                </div>
            @endif
            <div class="prapa-org-footer">
                <div>กิจการประปา {{ $orgDisplayName }}</div>
                <div>โทร {{ $orgPhoneStr }}</div>
            </div>
        </div>
    </div>
</div>
