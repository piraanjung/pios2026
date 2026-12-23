    <link rel="stylesheet" href="{{ asset('adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('adminlte/plugins/fontawesome-free/css/all.css') }}">
    <style>
        * {
            font: 10.3pt "Sarabun";
            font-weight: bold;
        }

        td {
            padding: 4.7pt !important;
        }

        .address {
            font-size: 10pt;
        }

        .address2 {
            font-size: 10pt;
        }

        .number {
            padding-top: 2px !important;
            padding-bottom: 2px !important
        }

        .t2-pr-3 {
            padding-right: 0.8rem !important;
        }

        td.waterUsedHisHead {
            padding: 2pt;
        }

        .head {
            font-size: 16pt;
            font-weight: bold;
            height: 3pc;
        }

        .head2 {
            font-size: 14pt;
        }

        body {
            -webkit-print-color-adjust: exact !important;
        }

        .border-bottom-none {
            border-bottom: 1px solid white;
        }

        .border-right-none {
            border-right: 1px solid white;
        }

        .border-top-none {
            border-top: 1px solid white;
            padding-left: 10px
        }

        .border-left-none {
            border-left: 1px solid white;
        }

        .unit_usedtext {
            font-size: 8pt;
        }

        .inv_number_text {
            font-size: 1.3rem
        }

        .print {
            page-break-after: always;
        }

        .t2_r {
            margin-left: 8px !important;
        }

        .waterUsedHisHead2,
        .waterUsedHisHead2 div {
            font-size: 16px;
            font-weight: bold;
            padding-top: 1px !important;
            padding-bottom: 1px !important
        }

        .baht {
            font-size: 0.8rem;
        }

        td {
            border: none;
        }

        .header-bg {
            color: #000;
        }

        #ref td {
            padding: 0px !important;
            border-top: 1px solid white
        }

        .tax_number {
            font-size: 1.1rem;
            font-weight: bold
        }

        #info td {
            width: 0.9rem !important;
            padding-top: 4px !important;
            padding-bottom: 4px !important
        }

        .t {
            margin-left: 2px !important
        }

        .no-print-bar {
            text-align: center;
            padding: 10px;
            background: #1e293b;
            color: #fff;
            font-family: "Sarabun", sans-serif;
        }

        .right {
            width: 100%;
            color: black !important;
        }

        .right h5 {
            color: black !important;
        }

        .right td {
            border: none;
        }

        @media print {
            @page {
                /* size: A5 landscape; */
            }

            .no-print {
                display: none !important;
            }

            .print {
                page-break-after: always;
            }

            .waterUsedHisHead2,
            .waterUsedHisHead2 div {
                font-size: .80rem;
                font-weight: bold;
                padding: 1px !important;
            }

            #ref td {
                padding: 0px !important;
                border-top: 1px solid white
            }

            #info td {
                width: 0.9rem !important;
                padding-top: 2px !important;
                padding-bottom: 2px !important
            }

            #info_over6 td {
                padding-top: 4px !important;
                padding-bottom: 0px !important;
            }

            .t {
                margin-left: 2px !important
            }

            .summary_text {
                font-size: 0.96rem;
                padding-top: 4px !important;
                padding-bottom: 4px !important
            }

            .number {
                padding-top: 4px !important;
                padding-bottom: 4px !important
            }
        }
    </style>
