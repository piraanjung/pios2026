@php
    $slots = $signatoryData['slots'] ?? [];
    $signLayout = $layout ?? ($signatoryData['sign_layout'] ?? 'horizontal');
    $isCompact = !empty($compact);
    $showDates = $showDate ?? !$isCompact;
    $showCardBox = !empty($boxed);
    $useGrid = !empty($grid);
    $slotCount = count($slots);
    $colsPerRow = $isCompact
        ? min(max($slotCount, 2), 3)
        : ($slotCount <= 2 ? 2 : ($slotCount === 3 || $slotCount === 5 || $slotCount === 6 ? 3 : 4));
@endphp

@if($slotCount > 0)
    @once
        <style>
            .doc-sign-grid {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-around;
                align-items: flex-end;
                gap: 16px 12px;
                margin-top: 22px;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .doc-sign-grid.is-vertical {
                flex-direction: column;
                align-items: flex-end;
                gap: 18px;
            }
            .doc-sign-grid.is-compact {
                margin-top: 8px;
                gap: 6px 8px;
            }
            .doc-sign-item {
                text-align: center;
                line-height: 1.5;
                font-size: 10pt;
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .doc-sign-grid.is-boxed .doc-sign-item {
                border: 1px solid #dee2e6;
                border-radius: 8px;
                padding: 10px 8px;
                background: #fff;
            }
            .doc-sign-grid.is-grid {
                justify-content: flex-start;
                gap: 12px 0;
            }
            .doc-sign-grid.is-grid .doc-sign-item {
                flex: 0 0 auto;
                min-width: 0;
            }
            .doc-sign-grid.is-compact .doc-sign-item {
                font-size: 8.8pt;
                line-height: 1.25;
            }
            .doc-sign-grid.is-vertical .doc-sign-item {
                width: 280px !important;
                max-width: 100%;
            }
            .doc-sign-role-top {
                font-weight: 700;
                margin-bottom: 4px;
            }
            .doc-sign-img-wrap {
                min-height: 20px;
                display: flex;
                align-items: flex-end;
                justify-content: center;
                margin-bottom: 2px;
            }
            .doc-sign-grid.is-compact .doc-sign-img-wrap {
                min-height: 26px;
            }
            .doc-sign-img-wrap img {
                max-height: 44px;
                max-width: 140px;
                object-fit: contain;
            }
            .doc-sign-grid.is-compact .doc-sign-img-wrap img {
                max-height: 28px;
                max-width: 110px;
            }
            .doc-sign-line-dots {
                letter-spacing: 0.5px;
                white-space: nowrap;
            }
            .doc-sign-pos {
                margin-top:0.5em;
                /* font-size: 1em; */
                color: #333;
            }
            .doc-sign-date {
                font-size: 0.85em;
                color: #555;
            }
            @media print {
                .doc-sign-badge-noprint {
                    display: none !important;
                }
            }
        </style>
    @endonce

    <div class="doc-sign-grid {{ $useGrid ? 'is-grid row' : '' }} {{ $signLayout === 'vertical' ? 'is-vertical' : '' }} {{ $isCompact ? 'is-compact' : '' }} {{ $showCardBox ? 'is-boxed' : '' }}">
        @foreach($slots as $slot)
            @php
                $colBasis = $signLayout === 'vertical' ? '280px' : (match ($colsPerRow) {
                    2 => 'calc(48% - 8px)',
                    4 => 'calc(24% - 10px)',
                    default => 'calc(32% - 8px)',
                });
                $slotName = trim((string) ($slot['name'] ?? ''));
                $slotPos = trim((string) ($slot['position'] ?? ''));
                $slotLabel = trim((string) ($slot['label'] ?? ''));
                $slotSigUrl = $slot['signature_url'] ?? null;
                $slotDate = $slot['date_text'] ?? null;
                $slotStatus = $slot['status'] ?? null;
            @endphp
            <div class="{{ $useGrid ? 'col-6' : '' }} doc-sign-item" @if(!$useGrid) style="flex: 0 1 {{ $colBasis }}; min-width: {{ $isCompact ? '130px' : '180px' }};" @endif>
                @if($slotLabel !== '')
                    <div class="doc-sign-role-top">{{ $slotLabel }}</div>
                @endif

                <div class="doc-sign-img-wrap">
                    @if($slotSigUrl)
                        <img src="{{ $slotSigUrl }}" alt="ลายเซ็น {{ $slotLabel ?: $slotName }}">
                    @elseif($slotStatus === 'APPROVED')
                        <span class="badge bg-success text-white doc-sign-badge-noprint" style="font-size: 9px;">✓ อนุมัติออนไลน์แล้ว</span>
                    @endif
                </div>

                <div class="doc-sign-line-dots"> ............................................</div>
                <div>(&nbsp;&nbsp;{{ $slotName !== '' ? $slotName : '........................................' }}&nbsp;&nbsp;)</div>
                @if($slotPos !== '')
                    <div class="doc-sign-pos">{{ $slotPos }}</div>
                @endif
                @if($showDates)
                    <div class="doc-sign-date">
                        {{ $slotDate ? ('วันที่ ' . $slotDate) : 'วันที่ ........../........../..........' }}
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endif
