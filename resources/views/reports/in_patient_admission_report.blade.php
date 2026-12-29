<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <link rel="stylesheet" href="{{asset('')}}Jameel Noori Nastaleeq Regular.ttf">
    <!-- <link rel="stylesheet" href="style.css"> -->
    <style>
        @import url("{{ asset('assets/css/offline-fonts.css') }}");

        body {
            font-family: "Poppins", serif;
            margin: 0;
            padding: 0;
            color: #333;
        }

        @font-face {
            font-family: 'CustomFont';
            /* Name of the font */
            src: url('{{asset('')}}Jameel Noori Nastaleeq Regular.ttf') format('truetype');
            /* Path to the .ttf file */
            font-weight: normal;
            /* Optional: define font weight */
            font-style: normal;
            /* Optional: define font style */
        }

        strong,
        p {
            font-size: 20px;
            margin: 0;
            /* font-weight: 600; */
            line-height: 1.4;
            color: #000;
        }

        .invoice-container {
            max-width: 800px;
            height: calc(100%);
            margin: 0px auto;
            background: #fff;
            border-radius: 5px;
        }


        footer {
            position: absolute;
            bottom: 0;
            margin-top: 20px;
            font-size: 14px;
            color: #000;
        }

        footer p{
            font-size: 14px
        }

        .out-range {
            border-bottom: 2px dashed #000 !important;
        }



        @page {
            size: A4;
        }

        @media print {
            footer {
                position: absolute;
                bottom: 0;
                left: 0;
                width: 100%;


            }
        }

        #circular-text {
            font-size: 60px;
            font-weight: bold;
            font-family: "Graduate", serif;
        }

        .logo {
            position: absolute;
            left: 50%;
            top: 230px;
            transform: translateX(-50%);
        }

        .main {
            margin-top: 120px;
        }

        .birth {
            font-family: "Graduate", serif;
            font-weight: bold;
            text-underline-offset: 7px;
        }

        .certify {
            font-family: "Graduate", serif;
            text-underline-offset: 7px;

        }

        .page-break {
            page-break-before: always; /* Forces a new page */
        }

    </style>
    <style>
        .main_body {

            font-family: 'CustomFont', sans-serif;
            direction: rtl;
            text-align: right;
            font-weight: bold;
            margin: 20px;
            font-size: 18px !important;
        }
        .container {
            border: 1px solid #000;
            padding: 16px;
            margin: 0 auto;
            max-width: 800px;
            line-height: 1.8;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5em;
            font-weight: bold;
            text-decoration: underline;
        }
        .content {
            font-size: 1.1em;
        }
        .signature {
            margin-top: 20px;
            font-size: 1em;
            line-height: 2;
        }
        .signature span {
            display: inline-block;
            width: 200px;
            border-bottom: 1px solid #000;
            margin-left: 10px;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 0.9em;
        }
    </style>

</head>

<body>





<div class="invoice-container">

        <header class="header text-center">
            <div class="text-center">
                <h1>{{env('COMPANY_NAME')}}</h1>
                <h4>Registration No: {{ $patient->patient->mr_no }}</h4>
            </div>
            <div class="d-flex justify-content-between mt-4">
                <h5 class="text-end">Sehat Card Ref# : {{ $patient->sc_ref_no }}</h5>

                <h5 class="text-end">Admitted By: {{$patient->user->name ?? ""}}</h5>
            </div>
        </header>
        <main>

            <div class="row justify-content-between my-4 patient-detail ">
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Patient Name:</p>
                    <p class="w-50 text-capitalize"> {{ $patient->patient->name }}</p>
                </div>
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Guardian's Name:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->father_husband_name }}</p>
                </div>
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Patient Age:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->age }}-years</p>
                </div>
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Gender:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->gender }}</p>
                </div>
                <div class="col-6 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Consultant:</p>
                    <p class="w-50 text-capitalize">{{ $patient->consultant->name }}</p>
                </div>
                <div class="col-5 my-1 d-flex ">
                    <p style="min-width: 150px; font-weight:600" >Address:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->location->name .", ".$patient->patient->district->name }} </p>
                </div>
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Admission Date:</p>
                    <p class="w-50 text-capitalize">{{ \Carbon\Carbon::parse($patient->admission_date)->format("d-m-Y") }}</p>
                </div>
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">CNIC:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->cnic }}</p>
                </div>
                @if($patient->discharge_date)
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Discharge Date:</p>
                    <p class="w-50 text-capitalize">{{ $patient->discharge_date }}</p>
                </div>
                @endif
                <div class="col-5 my-1 d-flex">
                    <p style="min-width: 150px; font-weight:600">Contact #:</p>
                    <p class="w-50 text-capitalize">{{ $patient->patient->contact_no }}</p>
                </div>
                <div class="col-5 my-1 d-flex">
                    {{--<p style="min-width: 150px; font-weight:600">SSP Visit No.:</p>
                    <p class="w-50">123----</p>--}}
                </div>
            </div>


            <div class="concern text-center" style="border: 1px solid grey;">
                <h2 class="m-0 text-capitalize py-1">{{ $patient->consultant_procedure->procedure->name }}
                @if($patient->sec_procedure)
                  + {{$patient->sec_procedure->name}}
                @endif
                </h2>
            </div>

            <table class="table table-bordered mt-3" style="border-color: grey;" border="1" cellspacing="0">
                <tbody>
                    <tr>
                        <th>Ward</th>
                        <th>Room</th>
                        <th>Bed Name</th>
                        <th>Status</th>

                    </tr>
                    <tr>
                        <td>{{ $patient->ward->name }}</td>
                        <td>{{ $patient->ward->name }}</td>
                        <td>{{ $patient->bed->name }}</td>
                        <td>{{ $patient->admission_status }}</td>
                    </tr>
                </tbody>
            </table>





        </main>

        <footer>
            <div class="row mb-2">
                <div class="col-5">
                    <div class="d-flex">
                       <p style="width: 100px;">Contact #:</p>
                        <p class="w-50">0938-481111 <br /> 0316-8481111</p>
                    </div>
                </div>

                <div class="col-7">
                    <div class="d-flex">
                        <p style="width: 100px;">Address:</p>
                        <p class="w-100">AMC, Opposite Waleed Filling Station, Gar Munara, District & Tehsil Swabi</p>
                    </div>
                </div>
            </div>

        </footer>
    </div>

@if($patient->consultant_procedure->procedure->type == 'Dialysis')
    <div class="page-break"></div>

<div class="main_body">
    <div class="container">
        <div class="header">Ø§Ø¬Ø§Ø²Ø§Øª Ù†Ø§Ù…Û Ø¨Ø±Ø§Ø¦Û’ ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø²</div>
        <div class="signature">
            Ù…ÛŒÚº Ù…Ø³Ù…ÛŒ ÙˆÙ…Ø³Ù…Ø§Ûƒ<span>&nbsp;&nbsp;&nbsp;{{ucfirst($patient->guardian_name) ?? ''}}</span>ÙˆØ§Ù„Ø¯/Ø´ÙˆÛØ±<span>&nbsp;&nbsp;&nbsp;-</span>
            Ø³Ø§Ú©Ù† <span>&nbsp;&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span>
            Ù…Ø³Ù…ÛŒ/Ù…Ø³Ù…Ø§<span>&nbsp;&nbsp;&nbsp;{{ucfirst($patient->patient->name) ?? ''}}</span> ÙˆØ§Ù„Ø¯/Ø²ÙˆØ¬Û<span>&nbsp;&nbsp;&nbsp;{{ucfirst($patient->patient->father_husband_name) ?? ''}}</span> Ø§Ù¾Ù†Û’ Ù…Ø±ÛŒØ¶ ÛŒØ§ Ù…Ø±ÛŒØ¶Û
            Ø³Ú©Ù†Û<span>&nbsp;&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span> Ù…Ø­Ù„Û <span>&nbsp;&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span>
            Ú©Ø§ ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ø§Ù¾Ù†ÛŒ Ù…Ø±Ø¶ÛŒ Ø³Û’Ø§Ú©Ø§Ø®ÛŒÙ„ Ù…ÛŒÚˆÛŒÚ©Ù„ Ú©Ù…Ù¾Ù„ÛŒÚ©Ø³ Ú¯Ø§Ú‘ Ù…Ù†Ø§Ø±Û ØµÙˆØ§Ø¨ÛŒ Ù…ÛŒÚº Ú©Ø±Ø§Ù†Ø§ Ú†Ø§ÛØªØ§/Ú†Ø§ÛØªÛŒ ÛÙˆÚºÛ” Ù…Ø¬Ú¾Û’ Ø§Ø³ Ø³Ù†Ù¹Ø± Ú©Û’ Ø§Ù†ØªØ·Ø§Ù…Ø§ØªØŒ Ø³Ù¹Ø§ Ù Ø§ÙˆØ± ÚˆØ§Ú©Ù¹Ø± Ø² Ú©ÛŒ Ù‚Ø§Ø¨Ù„ÛŒØª Ù¾Ø± Ù…Ú©Ù…Ù„ Ø§Ø¹ØªÙ…Ø§Ø¯ ÛÛ’Û” Ù…ÙˆØ¬ÙˆØ¯Û ÙˆÙ‚Øª Ù…ÛŒÚº Ø§Ø³ Ù…Ø±ÛŒØ¶ Ú©Ø§ Ù…ÛŒÚº Ø³Ø¨ Ø³Û’ Ø²ÛŒØ§Ø¯Û Ù‚Ø±ÛŒØ¨ÛŒ Ø§ÙˆØ± Ø²Ù…Û Ø¯Ø§Ø± Ø±Ø´ØªÛ Ø¯Ø§Ø± ÛÙˆÚºÛ” Ù…ÛŒÚº Ø§Ù¾Ù†Û’ Ù…Ø±ÛŒØ¶ Ú©ÛŒ ÛØ± Ù‚Ø³Ù… Ø§Ø¬Ø§Ø²Øª Ø¯ÛŒØªØ§ ÛÙˆÚº Ø§ÙˆØ± Ø§Ú¯Ø± Ø¯ÙˆØ±Ø§Ù† ÚˆØ¦ÛŒÙ„Ø§Ø³Ø² ÛŒØ§ Ø§Ø³ Ú©Û’ Ø¨Ø¹Ø¯ Ú©Ø³ÛŒ Ø¨Ú¾ÛŒ Ù¾ÛŒÚ†ÛŒØ¯Ú¯ÛŒ Ú©Ø§ Ù…ÛŒÚº Ú©Ø³ÛŒ Ú©Ùˆ Ø¨Ú¾ÛŒ Ø°Ù…Û Ø¯Ø§Ø± Ù†ÛÛŒÚº Ù¹Ú¾Ø±Ø§ÙˆÙ†Ú¯Ø§Û”
            <br>
            Ø¯ÙˆØ±Ø§Ù† ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² ÛŒØ§ Ø§Ø³ Ú©Û’ Ø¨Ø¹Ø¯ Ù…ÛŒØ±Û’ Ù…Ø±ÛŒØ¶ Ú©ÛŒ Ù…ÙˆØª ÙˆØ§Ù‚Ø¹ ÛÙˆÙ†Û’ Ú©ÛŒ ØµÙˆØ±Øª Ù…ÛŒÚº ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ù¹ÛŒÚ©Ù†ÛŒØ´Ù†ØŒ ÚˆØ§Ú©Ù¹Ø±Ø² ÛŒØ§ Ø¹Ù…Ù„Û’ Ú©Û’ Ú©Ø³ÛŒ ÙØ±Ø¯ Ú©Ùˆ Ø²Ù…Û Ø¯Ø§Ø± Ù†ÛÛŒÚº Ù¹Ú¾Ø±Ø§ÙˆÙ†Ú¯Ø§Û”
            <br>
            Ù…ÛŒØ±Û’ Ù…Ø±ÛŒØ¶ Ú©Ø§ ÚˆØ¦ÛŒÙ„Ø§Ø³Ø² Ù…Ø¹Ù…ÙˆÙ„ÛŒ Ù…Ø¹Ø§ÙˆØ¶Û’ Ù…ÛŒÚº Ú©Ø±Ø§ÛŒÛ Ø¬Ø§Ø±ÛØ§ ÛÛ’Û” Ù…ÛŒÚº ØºÛŒØ± Ù…Ø¹Ù…ÙˆÙ„ÛŒ Ø³ÛÙˆÙ„ÛŒØ§ØªØŒ Ø¢Ù„Ø§ØªØŒ Ø§Ù†ØªØ·Ø§Ù…Ø§Øª Ú©Ø§ Ø¯Ø¹ÙˆÛŒ Ù†ÛÛŒÚº Ú©Ø±ÙˆÙ†Ú¯Ø§Û” Ù…ÛŒÚº Ù…ÛŒØ±Û’ Ø±Ø´ØªÛ Ø¯Ø§Ø± Ú©Ø³ÛŒ Ù‚Ø³Ù… Ú©ÛŒ Ù‚Ø§Ù†ÙˆÙ†ÛŒ Ú†Ø§Ø±Û Ø¬ÙˆØ¦ÛŒ Ú©Ø§ Ú©ÙˆØ¦ÛŒ Ø­Ù‚ Ù†ÛÛŒÚº Ø±Ú©Ú¾ØªÛ’Û”
            <br>
            1- Ù…ÛŒØ±Û’ Ù…Ø±ÛŒØ¶ Ú©ÛŒ Ø­Ø§Ù„Øª Ø¨ÛŒÙ…Ø§Ø±ÛŒ Ø§Ù†ØªÛØ§Ø¦ÛŒ ØªØ´ÙˆÛŒØ´Ù†Ø§Ú© ÛÛ’Û”<br>
            2- ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ú©ÛŒ Ø¨ØºÛŒØ± Ú©ÙˆØ¦ÛŒ Ú†Ø§Ø±Û Ù†ÛÛŒÚºÛ”<br>
            3- Ù…ÛŒØ±Û’ Ù¾Ø§Ø³ Ø®ÙˆÙ† Ú©Ø§ Ø§Ù†ØªØ·Ø§Ù… Ù†ÛÛŒÚºÛ”<br>
            4- ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ú©ÛŒ Ø¨ØºÛŒØ± Ù…ÛŒØ±Û’ Ù…Ø±ÛŒØ¶ Ú©Û’ Ø²Ù†Ø¯Û Ø¨Ú†Ù†Û’ Ú©ÛŒ Ú©ÙˆØ¦ÛŒ Ø§Ù…ÛŒØ¯ Ù†ÛÛŒÚºÛ”<br>
            5- ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ú©Û’ Ø¯ÙˆØ±Ø§Ù† ÚˆØ¦ÛŒÙ„Ø§Ø³Ø² Ù…Ù†Ø³ÙˆØ­ ÛÙˆÙ†Û’ Ú©ÛŒ ØµÙˆØ±Øª Ù…ÛŒÚº ÚˆØ¦ÛŒÙ„Ø§Ø³Ø² Ú©Ù¹ Ú†Ø§Ø±Ø¬ Ú©ÛŒØ§ Ø¬Ø§Ø¦ÛŒÚ¯Ø§Û”
            <br><br>
            Ù…Ù†Ø¯Ø±Ø¬Û Ø¨Ø§Ù„Ø§ ØªØ­Ø±ÛŒØ± Ù…ÛŒÚº Ù†Û’ Ø®ÙˆØ¯ Ù¾Ú‘Ú¾Ø§ Ø§ÙˆØ± Ø³Ù…Ø¬Ú¾Ø§ØŒ Ù¾Ú‘Ú¾Ø§ÛŒØ§ Ø§ÙˆØ± Ø³Ù…Ø¬Ú¾Ø§ Ú¯ÛŒØ§Û”
        </div>
        <div class="signature">
            ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø²: <span></span> Ù†Ø§Ù… ÚˆØ§Ú©Ù¹Ø± /Ù¹ÛŒÚ©Ù†ÛŒØ´Ù†: <span>&nbsp;&nbsp;&nbsp;&nbsp;{{$patient->consultant->name ?? ''}}</span><br>
            Ø¯Ø³ØªØ®Ø· Ø§Ù†Ú¯ÙˆÙ¹Ú¾Ø§: <span></span> Ø¹Ù…Ø±: <span>&nbsp;&nbsp;&nbsp;&nbsp;
                @if($patient->patient->age !="" && $patient->patient->age != 0)
                    {{($patient->patient->age)}} Ø³Ø§Ù„
                @elseif($patient->patient->months !="" && $patient->patient->months != 0)
                    {{($patient->patient->months)}} Months
                @else
                    {{($patient->patient->days)}} days
                @endif
                &nbsp;&nbsp;&nbsp;&nbsp;
            </span><br>
            Ù…Ø±ÛŒØ¶ Ú©Û’ Ø³Ø§ØªÚ¾ Ø±Ø´ØªÛ: <span>&nbsp;&nbsp;&nbsp;{{$patient->relation->name ?? ''}}</span> Ø±ÙˆÙ… Ù†Ù…Ø¨Ø±: <span>-</span> ÙˆØ§Ø±Úˆ: <span style="font-size: 14px">&nbsp;&nbsp;&nbsp;{{$patient->ward->name ?? ''}}</span> Ø¨ÛŒÚˆ Ù†Ù…Ø¨Ø±: <span >&nbsp;&nbsp;&nbsp;{{$patient->bed->name ?? ''}}</span><br>
            Ø´Ù†Ø§Ø®ØªÛŒ Ú©Ø§Ø±Úˆ Ù†Ù…Ø¨Ø± : <span>&nbsp;&nbsp;&nbsp;{{$patient->patient->cnic ?? ''}}</span> ÚˆØ§Ø¦ÛŒÙ„Ø§Ø³Ø² Ù¹ÛŒÚ©Ù†ÛŒØ´Ù†: <span></span><br>
            ØªØ§Ø±ÛŒØ®: <span></span> ÙÙˆÙ†: <span></span>
        </div>
        <div class="footer">
            Â© 2025 Ø§Ú©Ø§ Ø®ÛŒÙ„ Ù…ÛŒÚˆÛŒÚ©Ù„ Ú©Ù…Ù¾Ù„ÛŒÚ©Ø³ Ú¯Ø§Ú‘ Ù…Ù†Ø§Ø±Û ØµÙˆØ§Ø¨ÛŒ
        </div>
    </div>
</div>
@endif


<div class="page-break"></div>

<div class="nursing_line">
    <div class="containers">
        <div class="logos">
            <img src="{{asset('')}}/amc.jpeg" alt="AMC Logo">
            <div class="headers">Ø§Ú©Ø§Ø®ÛŒÙ„ Ù…ÛŒÚˆÛŒÚ©Ù„ Ú©Ù…Ù¾Ù„ÛŒÚ©Ø³</div>
        </div>
        <div class="contents">
            <p>Ù…ÛŒÚº Ù…Ø³Ù…ÛŒ <span class="lines">&nbsp;&nbsp;&nbsp;{{ucfirst($patient->guardian_name) ?? ''}}</span> ÙˆØ§Ù„Ø¯/Ø´ÙˆÛØ± <span class="lines"> &nbsp;&nbsp;&nbsp;-  </span></p><br>
            <p>Ø³Ø§Ú©Ù† <span class="lines"> &nbsp;&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span></p><br>
            <p>Ù…Ø³Ù…ÛŒ/Ù…Ø³Ù…Ø§Û <span class="lines">&nbsp;&nbsp;&nbsp;{{ucfirst($patient->patient->name) ?? ''}}</span> ÙˆØ§Ù„Ø¯/Ø²ÙˆØ¬Û <span class="lines">&nbsp;&nbsp;&nbsp;{{ucfirst($patient->patient->father_husband_name) ?? ''}} </span></p><br>
            <p>Ø³Ú©Ù†Û <span class="lines">&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span> Ù…Ø­Ù„Û <span class="lines"> &nbsp;&nbsp;&nbsp;{{$patient->patient->location->name ?? ''}}</span></p><br>
            <p>Ø´Ù†Ø§Ø®ØªÛŒ Ú©Ø§Ø±Úˆ Ù†Ù…Ø¨Ø±</p><br>
            <div class="grids">
                @foreach($cnic_array as $key => $value)

                    <div>{{$value}}</div>
                    @if($key == 5 || $key == 12)
                        <div>-</div>
                    @endif
                @endforeach

            </div>
            <br><p>
                Ù…ÛŒØ±Ø§ Ø§Ú©Ø§Ø®ÛŒÙ„ Ù…ÛŒÚˆÛŒÚ©Ù„ Ú©Ù…Ù¾Ù„ÛŒÚ©Ø³ Ú¯Ø§Ú‘ Ù…Ù†Ø§Ø±Û Ù…ÛŒÚº <span class="lines" style="font-size: 14px">&nbsp;&nbsp;{{$patient->procedure_type->name ?? ''}}</span> Ø§Ù¾Ø±ÛŒØ´Ù† ÛÙˆØ§ ÛÛ’Û” Ù…ÛŒØ±Ø§ ÛŒÛØ§Úº Ú©Û’ Ø³Ù¹Ø§Ù Ø³Û’ Ú©ÙˆØ¦ÛŒ Ø´Ú©Ø§ÛŒØª Ù†ÛÛŒÚº ÛÛ’Û”
                Ø§ÙˆØ± Ù…ÛŒØ±Ø§ Ú©ÙˆØ¦ÛŒ Ø®Ø±Ú†Û Ù†ÛÛŒÚº ÛÙˆØ§ Ø§ÙˆØ± Ù†Û ÛÛŒ Ø¨Ø§ÛØ± Ø³Û’ Ú©ÙˆØ¦ÛŒ Ø¯ÙˆØ§Ø¦ÛŒ ÛŒØ§ Ù¹ÛŒØ³Ù¹ Ú©Û’ Ù¾ÛŒØ³Û’ Ù„Ú¯Û’ ÛÛŒÚºÛ” Ø§ÙˆØ± Ú¯Ú¾Ø± Ú©Û’ Ù„Ø¦Û’ Ø¨Ú¾ÛŒ Ø¯ÙˆØ§Ø¦ÛŒ Ù…Ù„ Ú¯Ø¦ÛŒ ÛÛ’Û”
            </p>
            <p><strong>Ù†ÙˆÙ¹:</strong> Ù…ÛŒØ±Ø§ ÛØ³Ù¾ØªØ§Ù„ Ø³Û’ Ú©Ø³ÛŒ Ù‚Ø³Ù… Ú©ÛŒ Ú©ÙˆØ¦ÛŒ Ø´Ú©Ø§ÛŒØª Ù†ÛÛŒÚºÛ”</p>
        </div>
        <div class="signaturess">
            <div>
                <br><br>
                <p>Mobile No: </p>
                <p>Patient/Attendant Sign and Thumb</p>
            </div>
            <div>
                <br>
                <br>
                <p>Administration / Focal Person Sign & Stamp</p>
            </div>
        </div>
        <div class="footers" style="font-weight: bold; font-size: 18px">
            Ø§Ú©Ø§Ø®ÛŒÙ„ Ù…ÛŒÚˆÛŒÚ©Ù„ Ú©Ù…Ù¾Ù„ÛŒÚ©Ø³ Ù†Ø²Ø¯ ÙˆÙ„ÛŒØ¯ ÙÙ„Ù†Ú¯ Ø³Ù¹ÛŒØ´Ù† Ú¯Ø§Ú‘ Ù…Ù†Ø§Ø±Û Ø¶Ù„Ø¹ Ùˆ ØªØ­ØµÛŒÙ„ ØµÙˆØ§Ø¨ÛŒ
            <br>
            Website: www.amch.org.pk | Mobile: 0333-6941111, 0316-6941111 | Email: info@amch.org.pk
        </div>
    </div>
</div>
<style>
    .nursing_line {
        font-family: 'CustomFont', sans-serif;
        direction: rtl;
        text-align: right;
        font-weight: bold;
        margin: 20px;
        font-size: 18px !important;
    }
    .containers {
        border: 2px solid #007bff;
        padding: 20px;
        margin: 0 auto;
        max-width: 800px;
        line-height: 2.4;
    }
    .headers {
        text-align: center;
        font-size: 1.5em;
        font-weight: bold;
        margin-bottom: 10px;
    }
    .logos {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 10px;
    }
    .logos img {
        width: 170px;
    }
    .contents {
        font-size: 18px;
        line-height: 1.8;
    }
    .contents .lines {
        display: inline-block;
        border-bottom: 1px solid #000;
        width: 30%;
        margin-bottom: 5px;
    }
    .contents .grids {
        display: grid;
        grid-template-columns: repeat(15, 1fr);
        gap: 5px;
    }
    .contents .grids div {
        border: 1px solid #000;
        text-align: center;
        padding: 5px;
    }
    .footers {
        margin-top: 20px;
        text-align: center;
        font-size: 0.9em;
        border-top: 1px solid #000;
        padding-top: 10px;
    }
    .signaturess {
        display: flex;
        justify-content: space-between;
        margin-top: 20px;
    }
    .signaturess div {
        text-align: center;
        width: 45%;
        border: 1px solid #000;
        padding: 10px;
    }
</style>


    <script src="{{ asset('assets/js/circletype.min.js') }}"></script>

    <script>
        var circularText = document.getElementById("circular-text");
        if (circularText) {
            new CircleType(circularText).dir(1).radius(380);
        }

        window.addEventListener('load', function () {
            window.print();
        });
    </script>

</body>

</html>