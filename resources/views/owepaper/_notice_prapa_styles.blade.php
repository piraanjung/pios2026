.prapa-notice-page {
    background: #ffffff;
    width: 100%;
    max-width: 215mm;
    min-height: 285mm;
    margin: 0 auto 16px auto;
    padding: 12mm 10mm 12mm 18mm;
    box-sizing: border-box;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    font-family: "Sarabun", sans-serif;
    font-size: 1.15rem;
    line-height: 1.45;
    color: #111111;
    position: relative;
    page-break-after: always;
}
.prapa-notice-page:last-child {
    page-break-after: auto;
}
.prapa-notice-page td div,
.prapa-notice-page th div {
    padding-top: 2px !important;
    padding-bottom: 2px !important;
}
.prapa-draft-banner {
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #f59e0b;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.95rem;
    font-weight: 700;
    text-align: center;
    margin-bottom: 10px;
}
.prapa-sender-block {
    margin-top: 1.25rem;
    font-size: 1.12rem;
    line-height: 1.45;
}
.prapa-recipient-wrap {
    margin-top: 1.25rem;
    margin-bottom: 1.25rem;
    display: flex;
    width: 100%;
}
.prapa-recipient-spacer {
    flex: 0 0 38%;
    max-width: 38%;
}
.prapa-recipient-block {
    flex: 0 0 62%;
    max-width: 62%;
    padding-top: 0.75rem;
    padding-left: 1.5rem;
    font-size: 1.12rem;
    line-height: 1.45;
}
.prapa-recipient-indent {
    padding-left: 3rem;
}
.prapa-hr {
    border: 0;
    border-top: 1px solid #cbd5e1;
    margin: 0.9rem 0 1.4rem 0;
}
.prapa-garuda-header {
    display: flex;
    align-items: flex-end;
    width: 100%;
    font-size: 1.15rem;
}
.prapa-garuda-left {
    flex: 0 0 33.3333%;
    max-width: 33.3333%;
}
.prapa-garuda-center {
    flex: 0 0 33.3333%;
    max-width: 33.3333%;
    text-align: center;
}
.prapa-garuda-right {
    flex: 0 0 33.3333%;
    max-width: 33.3333%;
    padding-left: 28pt;
    line-height: 1.4;
}
.prapa-krut-img {
    width: 3.6cm;
    height: 3.6cm;
    object-fit: contain;
    display: inline-block;
}
.prapa-date-row {
    display: flex;
    margin-top: 1.2rem;
    font-size: 1.15rem;
}
.prapa-date-spacer {
    flex: 0 0 42%;
    max-width: 42%;
}
.prapa-date-val {
    flex: 0 0 58%;
    max-width: 58%;
    padding-left: 3.5rem;
}
.prapa-indent {
    text-indent: 5rem;
}
.prapa-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1.2rem;
    margin-bottom: 0.9rem;
    font-size: 1.2rem;
    text-align: center;
}
.prapa-table th,
.prapa-table td {
    border: 1px solid #cbd5e1;
    padding: 6px 8px;
    vertical-align: middle;
}
.prapa-table th.prapa-label-col {
    width: 145px;
    font-weight: 700;
    background: #ffffff;
    color: #111111;
}
.prapa-table td.prapa-amt-cell,
.prapa-table th.prapa-amt-cell {
    padding-top: 42px !important;
    padding-bottom: 10px !important;
}
.prapa-textsum-area {
    width: 135px;
    background: #000000 !important;
    color: #ffffff !important;
    border-color: #000000 !important;
    font-weight: 700;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}
.prapa-due-underline {
    display: inline-block;
    min-width: 165px;
    border-bottom: 1px solid #111111;
    text-align: center;
    padding: 0 6px;
}
.prapa-footer-row {
    display: flex;
    align-items: flex-start;
    margin-top: 1.1rem;
    width: 100%;
}
.prapa-qr-col {
    flex: 0 0 28%;
    max-width: 28%;
}
.prapa-qr-card {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 8px 6px;
    text-align: center;
    background: #ffffff;
    color: #000000;
}
.prapa-qr-title-sub {
    font-size: 0.9rem;
    border-bottom: 1px solid #000000;
    padding-bottom: 2px;
    margin-bottom: 4px;
}
.prapa-sign-col {
    flex: 0 0 72%;
    max-width: 72%;
    padding-left: 16px;
}
.prapa-respect-row {
    display: flex;
    margin-bottom: 0.5rem;
}
.prapa-respect-spacer {
    flex: 0 0 34%;
}
.prapa-respect-text {
    flex: 0 0 66%;
    padding-left: 42px;
}
.prapa-sign-block-row {
    display: flex;
    margin-top: 1.5rem;
}
.prapa-sign-spacer {
    flex: 0 0 32%;
}
.prapa-sign-inner {
    flex: 0 0 68%;
    text-align: center;
    line-height: 1.5rem;
}
.prapa-sign-img-wrap {
    min-height: 48px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 4px;
}
.prapa-org-footer {
    margin-top: 1.1rem;
    font-size: 1rem;
    line-height: 1.5rem;
}

@media print {
    .prapa-notice-page {
        width: 100% !important;
        max-width: 100% !important;
        min-height: 0 !important;
        margin: 0 !important;
        padding: 8mm 8mm 8mm 16mm !important;
        box-shadow: none !important;
        font-size: 1.18rem !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .prapa-table {
        font-size: 1.25rem !important;
    }
    .prapa-table td.prapa-amt-cell,
    .prapa-table th.prapa-amt-cell {
        padding-top: 50px !important;
    }
    .prapa-krut-img {
        width: 4cm !important;
        height: 4cm !important;
    }
    .prapa-garuda-right {
        padding-left: 52pt !important;
    }
}
