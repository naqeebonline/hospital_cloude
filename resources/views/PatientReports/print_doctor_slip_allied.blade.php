<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prescription — {{ config('settings.prescription_hospital_title', 'ALLIED SPECIALIST HOSPITAL') }}</title>
    <style>
        @font-face {
            font-family: 'Jameel Noori Nastaleeq Regular';
            src: url('{{ asset("Jameel Noori Nastaleeq Regular.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 0;
            color: #000;
            background: #fff;
            font-family: "Times New Roman", Times, serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .pad {
            width: 100%;
            max-width: 190mm;
            margin: 0 auto;
            padding: 4mm 2mm 6mm;
        }

        .hospital-title {
            text-align: center;
            font-size: 26px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin: 0 0 4px;
            line-height: 1.15;
        }

        .title-rule {
            border: 0;
            border-top: 1.5px solid #000;
            margin: 0 0 8px;
        }

        .doc-row {
            display: table;
            width: 100%;
            table-layout: fixed;
            margin-bottom: 6px;
        }

        .doc-col {
            display: table-cell;
            vertical-align: top;
        }

        .doc-col.en {
            width: 34%;
            text-align: left;
            padding-right: 6px;
            font-size: 12px;
            line-height: 1.35;
        }

        .doc-col.en .role {
            font-size: 13px;
        }

        .doc-col.en .doc-name {
            font-size: 16px;
            font-weight: 700;
            margin: 2px 0 3px;
        }

        .doc-col.en .desc {
            font-size: 11px;
            line-height: 1.3;
        }

        .doc-col.logo {
            width: 32%;
            text-align: center;
            padding: 0 4px;
        }

        .seal {
            width: 88px;
            height: 88px;
            margin: 0 auto 4px;
            display: block;
        }

        .timings {
            font-family: 'Jameel Noori Nastaleeq Regular', 'JameelNoori', serif;
            font-size: 13px;
            line-height: 1.45;
            direction: rtl;
            text-align: center;
        }

        .doc-col.ur {
            width: 34%;
            text-align: right;
            padding-left: 6px;
            font-family: 'Jameel Noori Nastaleeq Regular', 'JameelNoori', serif;
            direction: rtl;
            font-size: 14px;
            line-height: 1.45;
        }

        .doc-col.ur .role {
            font-size: 15px;
        }

        .doc-col.ur .doc-name {
            font-size: 20px;
            font-weight: 700;
            margin: 2px 0 4px;
        }

        .doc-col.ur .desc {
            font-size: 13px;
            line-height: 1.4;
        }

        .patient-bar {
            border-top: 2px solid #000;
            border-bottom: 2px solid #000;
            padding: 7px 2px;
            margin: 4px 0 10px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            white-space: nowrap;
        }

        .patient-bar .field {
            display: inline-block;
            vertical-align: bottom;
            margin-right: 10px;
        }

        .patient-bar .lbl {
            font-weight: 700;
            margin-right: 4px;
        }

        .patient-bar .val {
            display: inline-block;
            border-bottom: 1px solid #000;
            min-width: 40px;
            padding: 0 4px 1px;
            font-weight: 600;
            text-align: center;
        }

        .patient-bar .name .val { min-width: 220px; text-align: left; }
        .patient-bar .age .val { min-width: 70px; }
        .patient-bar .sex .val { min-width: 60px; }
        .patient-bar .date .val { min-width: 95px; }

        .body {
            position: relative;
            min-height: 210mm;
            border-left: 1.5px solid #000;
            padding-left: 14px;
            margin-left: 2px;
        }

        .rx {
            font-family: "Times New Roman", Times, serif;
            font-size: 42px;
            font-weight: 700;
            font-style: italic;
            line-height: 1;
            margin: 2px 0 10px;
        }

        .meta-tiny {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #333;
            margin-top: 4px;
        }

        @media print {
            body { margin: 0; padding: 0; }
            .pad { max-width: none; padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
@php
    $hospitalTitle = config('settings.prescription_hospital_title', 'ALLIED SPECIALIST HOSPITAL');
    $logoTop = config('settings.prescription_logo_top', 'ALLIED HOSPITAL');
    $logoBottom = config('settings.prescription_logo_bottom', 'TOPI');
    $timing1 = config('settings.prescription_timings_line1', 'روزانہ شام 5 بجے تا 8 بجے');
    $timing2 = config('settings.prescription_timings_line2', 'اتوار صبح 9 بجے تا دوپہر 2 بجے');

    $docName = $data->consultant->name ?? '';
    $docDescHtml = $data->consultant->description ?? '';
    $docDesc = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $docDescHtml))));
    $docDescLines = array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $docDescHtml))))));

    $roleEn = 'Surgeon';
    if (!empty($data->consultant->consultant_type->name ?? null)) {
        $roleEn = ucfirst($data->consultant->consultant_type->name);
    }

    $patient = $data->patient ?? null;
    $ptName = $patient->name ?? '';
    $sex = ucfirst($patient->gender ?? '');
    if (!empty($patient->age) && (int) $patient->age !== 0) {
        $ageTxt = ((int) $patient->age) . ' Y';
    } elseif (!empty($patient->months) && (int) $patient->months !== 0) {
        $ageTxt = ((int) $patient->months) . ' M';
    } elseif (!empty($patient->days)) {
        $ageTxt = ((int) $patient->days) . ' D';
    } else {
        $ageTxt = '';
    }
    $dateTxt = !empty($data->appointment_date)
        ? date('d-m-Y', strtotime($data->appointment_date))
        : date('d-m-Y');
@endphp
<body>
<div class="pad">
    <h1 class="hospital-title">{{ $hospitalTitle }}</h1>
    <hr class="title-rule">

    <div class="doc-row">
        <div class="doc-col en">
            <div class="role">{{ $roleEn }}</div>
            <div class="doc-name">{{ $docName }}</div>
            @foreach($docDescLines as $line)
                <div class="desc">{{ $line }}</div>
            @endforeach
            @if(empty($docDescLines) && $docDesc !== '')
                <div class="desc">{{ $docDesc }}</div>
            @endif
            @if(!empty($data->consultant->pmdc_number))
                <div class="desc"><strong>PMDC#</strong> {{ $data->consultant->pmdc_number }}</div>
            @endif
        </div>

        <div class="doc-col logo">
            {{-- Circular Star of Life seal (no anatomical heart graphic) --}}
            <svg class="seal" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg" aria-label="Hospital seal">
                <circle cx="100" cy="100" r="96" fill="none" stroke="#000" stroke-width="4"/>
                <circle cx="100" cy="100" r="88" fill="none" stroke="#000" stroke-width="1.5"/>
                <path id="topArc" d="M 30,100 A 70,70 0 0 1 170,100" fill="none"/>
                <path id="botArc" d="M 170,100 A 70,70 0 0 1 30,100" fill="none"/>
                <text font-size="13" font-family="Arial, Helvetica, sans-serif" font-weight="700" letter-spacing="1">
                    <textPath href="#topArc" startOffset="50%" text-anchor="middle">{{ $logoTop }}</textPath>
                </text>
                <text font-size="14" font-family="Arial, Helvetica, sans-serif" font-weight="700" letter-spacing="2">
                    <textPath href="#botArc" startOffset="50%" text-anchor="middle">{{ $logoBottom }}</textPath>
                </text>
                {{-- Star of Life --}}
                <g transform="translate(100,100) scale(0.72)">
                    <polygon points="0,-52 14,-18 50,-18 22,4 32,40 0,18 -32,40 -22,4 -50,-18 -14,-18"
                             fill="none" stroke="#000" stroke-width="3" stroke-linejoin="round"/>
                    <rect x="-4" y="-28" width="8" height="56" fill="#000"/>
                    <rect x="-16" y="-4" width="32" height="8" fill="#000"/>
                    <path d="M 6,-10 Q 18,-18 16,0 Q 18,14 6,8" fill="none" stroke="#000" stroke-width="2.5"/>
                </g>
            </svg>
            <div class="timings">
                <div>{{ $timing1 }}</div>
                <div>{{ $timing2 }}</div>
            </div>
        </div>

        <div class="doc-col ur">
            <div class="role"> سرجن </div>
            <div class="doc-name">{{ $docName }}</div>
            @foreach($docDescLines as $line)
                <div class="desc">{{ $line }}</div>
            @endforeach
            @if(empty($docDescLines) && $docDesc !== '')
                <div class="desc">{{ $docDesc }}</div>
            @endif
        </div>
    </div>

    <div class="patient-bar">
        <span class="field name">
            <span class="lbl">Pt Name</span>
            <span class="val">{{ ucfirst($ptName) }}</span>
        </span>
        <span class="field age">
            <span class="lbl">Age</span>
            <span class="val">{{ $ageTxt }}</span>
        </span>
        <span class="field sex">
            <span class="lbl">Sex</span>
            <span class="val">{{ $sex }}</span>
        </span>
        <span class="field date">
            <span class="lbl">Date</span>
            <span class="val">{{ $dateTxt }}</span>
        </span>
    </div>

    <div class="body">
        <div class="rx">℞</div>
        <div class="meta-tiny no-print">
            Appt# {{ config('app.BRANCH_CODE') }}{{ $data->appointment_number ?? '' }}
            &nbsp;|&nbsp; MR# {{ config('app.BRANCH_CODE') }}{{ $patient->mr_no ?? '' }}
        </div>
    </div>
</div>

<script>
    window.onload = function () {
        window.print();
    };
</script>
</body>
</html>
