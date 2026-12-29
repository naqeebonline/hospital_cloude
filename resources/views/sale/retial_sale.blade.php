<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retail Sale</title>
    <link href="{{asset('assets/css/bootstrap.min.css')}}" rel="stylesheet">
    <script src="{{asset('assets/js/jquery-3.5.1.min.js')}}"></script>
    <script src="{{asset('assets/js/bootstrap.bundle.min.js')}}"></script>
    <link href="{{asset('assets/css/select2.min.css')}}" rel="stylesheet" />
    <script src="{{asset('assets/js/select2.min.js')}}"></script>
    <script src="{{asset('assets/js/ckeditor.js')}}"></script>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">

    <style>
        :root {
            --pos-green: #1f8f45;
            --pos-green-dark: #167338;
            --pos-green-soft: #e8f6ec;
            --pos-red: #b42318;
            --pos-ink: #1c2430;
            --pos-muted: #5b6775;
            --pos-line: #d5dde6;
            --pos-card: #ffffff;
            --pos-bg: #edf3ef;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background:
                radial-gradient(circle at top right, rgba(31, 143, 69, 0.12), transparent 28%),
                linear-gradient(180deg, #f4f8f5 0%, var(--pos-bg) 100%);
            color: var(--pos-ink);
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .pos-shell {
            padding: 12px 14px 130px;
        }

        .ckeditor-full-height .cke_inner { height: 100% !important; }
        .ckeditor-full-height .cke_contents { height: calc(100% - 70px) !important; }

        #popu-message {
            width: 100%;
            padding: 14px 20px;
            text-align: center;
            font-weight: 700;
            font-size: 14px;
            position: fixed;
            display: none;
            color: #fff;
            z-index: 100000;
            box-shadow: 0 8px 24px rgba(0,0,0,.18);
        }

        .header-section {
            background: linear-gradient(135deg, var(--pos-green) 0%, var(--pos-green-dark) 100%);
            padding: 14px 16px 16px;
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(22, 115, 56, 0.22);
        }

        .header-section label {
            color: rgba(255,255,255,.92);
            font-weight: 700;
            font-size: 0.78rem !important;
            margin-bottom: 4px;
            letter-spacing: .02em;
            text-transform: uppercase;
        }

        .header-section .form-control,
        .header-section .form-select {
            border: 1px solid rgba(255,255,255,.35) !important;
            background: rgba(255,255,255,.96);
            color: var(--pos-ink);
        }

        .pos-main-card,
        .sidebar,
        .footer-section,
        .pos-actions {
            background: var(--pos-card);
            border: 1px solid var(--pos-line);
            border-radius: 14px;
            box-shadow: 0 8px 20px rgba(28, 36, 48, 0.06);
        }

        .pos-main-card {
            padding: 14px;
            min-height: 520px;
        }

        .pos-field-label {
            font-size: 12px;
            line-height: 1.2;
            font-weight: 700;
            color: var(--pos-muted);
            margin: 0 0 6px;
        }

        .table-header {
            background: linear-gradient(135deg, #8f1d22, #b42318);
            color: #fff;
            font-weight: 700;
            text-align: center;
        }

        .table {
            background-color: #fff;
            border-color: var(--pos-line) !important;
            margin-bottom: 0;
        }

        .tableHead {
            margin-bottom: 0 !important;
            overflow: hidden;
            border-radius: 10px 10px 0 0;
        }

        .tableHead tr th {
            padding: 8px 6px !important;
            font-size: 13px;
            border-color: transparent !important;
            white-space: nowrap;
        }

        .table_scroll {
            height: 385px;
            overflow-y: auto;
            scroll-behavior: smooth;
            border: 1px solid var(--pos-line);
            border-top: 0;
            border-radius: 0 0 10px 10px;
            background: #fff;
        }

        .table_scroll::-webkit-scrollbar { width: 8px; }
        .table_scroll::-webkit-scrollbar-thumb {
            background: #b7c4b9;
            border-radius: 8px;
        }

        .table_scroll table { border-top: 0 !important; }
        .table_scroll table td {
            padding: 7px 6px !important;
            font-weight: 500;
            height: 20px;
            font-size: 13px;
            text-align: center;
            vertical-align: middle;
            border-color: #e8eef2 !important;
        }
        .table_scroll table td:nth-child(2) { text-align: left !important; }
        .table_scroll table tbody tr:hover { background: #f4faf6; }

        .form-control,
        .form-select {
            padding: 7px 10px !important;
            border-radius: 8px !important;
            font-size: 0.9rem;
            border: 1px solid var(--pos-line) !important;
            box-shadow: none !important;
            min-height: 38px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--pos-green) !important;
            box-shadow: 0 0 0 3px rgba(31, 143, 69, 0.15) !important;
        }

        #SalePrice_text.form-control {
            display: flex;
            align-items: center;
            background: var(--pos-green-soft);
            color: var(--pos-green-dark);
            font-weight: 700;
        }

        .select2-container .select2-selection--single {
            height: 38px !important;
            border-radius: 8px !important;
            border-color: var(--pos-line) !important;
            padding-top: 4px;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
        }

        .sidebar {
            background: linear-gradient(180deg, #f7fbf8 0%, #eef6f1 100%);
            border: 1px solid #cfe3d5;
            padding: 14px;
        }

        .sidebar button { width: 45%; margin-bottom: 10px; }

        .previous-bills {
            background: #fff;
            overflow: auto;
            border: 1px solid var(--pos-line);
            border-radius: 10px;
            padding: 4px;
            margin-top: 0;
        }

        .previous-bills table tr th,
        .previous-bills table tr td {
            padding: 6px 4px;
            font-size: 13px;
        }

        .previous-bills table tr th {
            background: #f1f6f2;
            color: var(--pos-muted);
            font-weight: 700;
            border-bottom: 1px solid var(--pos-line);
        }

        .previous-bills table tr td:first-child { width: 90px; }
        .previous-bills table tr th:last-child,
        .previous-bills table tr td:last-child { width: 110px; min-width: 110px; }
        .previous-bills table tr td a {
            font-size: 12px;
            padding: 3px 7px;
            border-radius: 6px;
        }
        .previous-bills .prev-bill-icon-btn {
            width: 30px;
            height: 30px;
            padding: 0 !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }
        .previous-bills .prev-bill-icon-btn svg {
            display: block;
        }

        .pos-footer-fixed {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 1050;
            padding: 8px 14px 10px;
            background: rgba(237, 243, 239, 0.92);
            backdrop-filter: blur(8px);
            border-top: 1px solid var(--pos-line);
            box-shadow: 0 -8px 24px rgba(28, 36, 48, 0.12);
        }

        .footer-section {
            background: linear-gradient(135deg, #1f8f45 0%, #156b36 100%);
            color: #fff;
            font-weight: 700;
            padding: 10px 14px;
            margin-top: 0;
            border-radius: 12px;
            border: 0;
            box-shadow: none;
        }

        .footer-section label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: .03em;
            opacity: .92;
            margin-bottom: 3px;
        }

        .footer-section .form-control,
        .footer-section .form-select {
            background: rgba(255,255,255,.97);
            border: 0 !important;
            font-weight: 700;
            height: 40px;
            min-height: 40px;
            padding: 4px 8px !important;
            line-height: 1.2;
        }

        .footer-section #BillAmount,
        .footer-section #invoice_discount,
        .footer-section #ReceivedAmount,
        .footer-section #ReceivedAmountFromCustomer,
        .footer-section #ReturnToCustomer {
            font-size: 18px !important;
        }

        .footer-section .footer-field {
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            min-height: 62px;
        }

        .pos-footer-actions {
            display: flex;
            flex-wrap: nowrap;
            gap: 6px;
            align-items: center;
            justify-content: flex-end;
            width: 100%;
            height: 40px;
        }

        .btn-custom {
            background: #fff;
            color: var(--pos-green-dark) !important;
            border: none;
            border-radius: 8px;
            padding: 0 12px;
            font-weight: 800;
            font-size: 13px;
            height: 40px;
            min-height: 40px;
            line-height: 40px;
            white-space: nowrap;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12);
            transition: transform .15s ease, background .15s ease;
        }

        .btn-custom:hover {
            background: #f3fff6;
            color: var(--pos-green-dark) !important;
            transform: translateY(-1px);
        }

        .btn-custom#save_bill {
            background: #ffd666;
            color: #1c2430 !important;
        }

        .btn-custom.go_to_home,
        a.btn-custom.go_to_home {
            background: #0f5132 !important;
            color: #fff !important;
        }

        .no-photo {
            width: 100%;
            height: 90px;
            border-radius: 10px;
            margin-bottom: 10px;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: var(--pos-green-soft);
            box-shadow: 0 8px 24px rgba(149, 157, 165, 0.15);
        }

        .no-photo h5 {
            font-size: 1.2rem;
            text-align: center;
            margin: 0;
        }

        .ward_request_table_class {
            background: #fff;
            height: 250px;
            overflow: auto;
            border-radius: 10px;
        }

        .horizontal-menu {
            list-style: none;
            padding: 0;
            margin: 8px 0 0;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .horizontal-menu li {
            background: #9f1c4a;
            color: #fff;
            padding: 4px 12px;
            border-radius: 999px;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
        }

        @media (max-width: 991px) {
            .pos-shell { padding-bottom: 240px; }
            .pos-main-card, .sidebar { margin-bottom: 12px; }
            .table_scroll { height: 260px; }
            .footer-section #BillAmount,
            .footer-section #invoice_discount,
            .footer-section #ReceivedAmount,
            .footer-section #ReceivedAmountFromCustomer,
            .footer-section #ReturnToCustomer {
                font-size: 16px !important;
            }
            .pos-footer-actions {
                justify-content: flex-end;
                margin-top: 0;
                height: 40px;
            }
            .pos-footer-actions .btn-custom {
                flex: 0 0 auto;
            }
        }

        @media (max-width: 575px) {
            .pos-shell { padding-bottom: 280px; }
            .pos-footer-fixed { padding: 6px 8px 8px; }
            .pos-footer-actions {
                flex-wrap: wrap;
                height: auto;
            }
            .pos-footer-actions .btn-custom {
                flex: 1 1 calc(33.33% - 6px);
            }
        }
    </style>
</head>

<body>
    <div id="popu-message">Error Occur</div>
    <div class="container-fluid pos-shell">
        <!-- Header Section -->
        <div class="row header-section g-2 align-items-end">

            <div class="col-md-2" style="display: none">
                <label for="invoice_number">Barcode</label>
                <input type="text" id="barcode" class="form-control" placeholder="Barcode">
            </div>
            <div class="col-md-1">
                <label for="invoice_number">Invoice Number</label>
                <input type="text" id="invoice_number" style="pointer-events: none;" required="required" value="{{$invoiceNo ?? ''}}" class="form-control" value="">
            </div>

            <div class="col-md-2" style="display: none;">
                <label for="date">Medicine Type</label>
                <select class="form-select" id="medicine_type">
                    <option value="">Select Medicine Type...</option>
                    <option value="Ward" {{($type == "Ward") ? "selected" : ""}}>Ward Medicine</option>
                    <option value="OT" {{($type == "OT") ? "selected" : ""}}>OT Medicine</option>
                    <option value="Home" selected="selected">Home Medicine</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="received">Appointment Number</label>
                <select id="appointment_id" name="appointment_id" class="form-control">
                    <option value="">Please Select Appointment...</option>
                    {{-- <option data-admission_id="0" value="2" selected="selected">Walking Customer </option>--}}
                    <?php foreach ($appointments as $key => $value) { ?>
                        <option value="<?php echo $value->id; ?>"><?php echo $value->patient->name . " | Appointment# " . $value->appointment_number . " | MR#: " . $value->patient->mr_no; ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="received">Select Patient</label>
                <select id="SID" name="SID" class="form-control">
                    <option value="">Please Select Patient...</option>
                    {{-- <option data-admission_id="0" value="2" selected="selected">Walking Customer </option>--}}
                    <?php foreach ($admitted_patients as $key => $value) { ?>
                        <option data-admission_id="0" value="<?php echo $value->id; ?>" {{($value->patient_type == "walking_customer") ? "selected" : "selected"}}><?php echo $value->name; ?></option>
                    <?php } ?>
                </select>
            </div>



            <div class="col-md-2">
                <label for="date">Date</label>
                <input type="date" id="bill_date" class="form-control" value="<?php echo date("Y-m-d") ?>">
            </div>


            <div class="col-md-2">
                <label for="balance">Description</label>
                <input type="text" id="previous_balance" class="form-control" value="" style="font-weight: bold;">
            </div>

        </div>

        <!-- Item Input Section -->
        <div class="row mt-3 g-3">
            <div class="col-md-8">
                <div class="pos-main-card">
                <div class="row g-2">
                    <!--<div class="col-md-3">
                    <input type="text" class="form-control" placeholder="Item/Bar Code">
                </div>-->
                    @if($type !='' || $type == '')
                    <div class="col-md-6">
                        <p class="pos-field-label">Product Name</p>
                        <select class="form-control" id="product_id">
                            <option value="">Select Product...</option>
                            <?php foreach ($products as $key => $value): ?>
                                @if($value->ProductName != '' && $value->ProductName != '-' && $value->avaliable_qty != 0)
                                <option value="{{$value->ProductID}}" data-purchasePrice={{$value->unit_sale_price}} data-taxPercentage="{{$value->taxPercentage}}" data-allowPercentage="{{$value->allow_percentage ?? 0}}">{{$value->ProductName}} | {{$value->generic_name?->name ?? ''}} | PS: {{$value->pack_size}} | Qty {{$value->avaliable_qty}}</option>
                                @endif
                            <?php endforeach; ?>
                        </select>
                        {{--<input type="text" name="product_name" id="product_name" class="form-control" placeholder="Product Name">--}}
                    </div>


                    @if($type == "Home" || $type == "Ward")
                    <div class="col-md-2">
                        <p class="pos-field-label">Dose Type</p>
                        <select class="form-select" id="dose_type">
                            <option value="">Select Dose Type...</option>
                            <option value="-" selected>-</option>
                            <option value="TDS">TDS (صبح ,دوپہر ,شام )</option>
                            <option value="BD">BD (صبح ,شام )</option>
                            <option value="OD">OD (صبح )</option>

                            <option value="HS">HS (رات کو)</option>
                            <option value="QID">QID (ہر 6 گھنٹے بعد)</option>
                        </select>
                    </div>
                    @endif




                    <div class="col-md-2">
                        <p class="pos-field-label">Qty</p>
                        <input type="number" class="form-control" id="sale_quantity" placeholder="Quantity" value="1">
                    </div>
                    <div class="col-md-2">
                        <p class="pos-field-label">Unit Price</p>
                        <strong id="SalePrice_text" class="form-control"></strong>
                        <input type="number" style="display: none;" id="SalePrice" class="form-control" placeholder="Unit Price">
                    </div>







                    <div class="col-md-2" style="display: none">
                        <p class="pos-field-label">Avaliable Qty</p>
                        <input type="text" disabled class="form-control" id="avaliable_qty" placeholder="Avaliable Quantity" readonly>
                    </div>
                    @endif
                </div>

                <!-- Items List Section -->
                <ul class="horizontal-menu"></ul>

                <table class="table table-bordered mt-2 tableHead">
                    <thead class="table-header">
                        <tr>
                            <th style="width: 5%">#</th>
                            <th style="width: 20%">Product Name</th>
                            <th style="width: 10%">Quantity</th>
                            <th style="width: 10%">Rate</th>
                            <th style="width: 10%">Amount</th>
                            <th style="width: 10%">Dose</th>
                            <th style="">Available Unit Qty</th>

                            <th style="width: 10%">Actions</th>
                        </tr>
                    </thead>
                </table>
                <div class="table_scroll">
                    <table class="table table-bordered table-striped">
                        <tbody id="product_table">









                        </tbody>
                    </table>
                </div>

                <!-- Footer Section -->

                </div>
            </div>

            <!-- Sidebar Section -->
            <div class="col-md-4">
            <div class="sidebar h-100">
                <!--<div class="no-photo">
                <h5><?php /*echo Company_Name; */ ?></h5>
            </div>-->
                {{--<table class="table table-bordered">
                <tr>
                    <td width="50%">Previous Balance</td>
                    <td><span id="prv_balance" style="font-weight: bold; font-size: 14px"></span></td>
                </tr>
                <tr>
                    <td>Current Bill</td>
                    <td><span id="current_bill" style="font-weight: bold; font-size: 14px"></span></td>
                </tr>

                <tr>
                    <td>Total</td>
                    <td><span id="total_bill" style="font-weight: bold; font-size: 14px"></span></td>
                </tr>
            </table>--}}




                <div class="previous-bills">
                    <table class="table table-bordered" style="width: 100%" id="previous-bill-table">
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Patient</th>
                                <th>Amount</th>
                                <th>Created By</th>
                                <th style="width: 30%">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

            </div>
            </div>
        </div>

        <div class="pos-footer-fixed">
            <div class="footer-section">
                <div class="row g-2 align-items-end">
                    <div class="col-xl-2 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Total Bill</label>
                            <input type="number" readonly id="BillAmount" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-1 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Disc %</label>
                            <select class="form-control" id="discount_id">
                                <option value="0">Select...</option>
                                <option value="2">2%</option>
                                <option value="3">3%</option>
                                <option value="4">4%</option>
                                <option value="5">5%</option>
                                <option value="6">6%</option>
                                <option value="7">7%</option>
                                <option value="8">8%</option>
                                <option value="9">9%</option>
                                <option value="10">10%</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-1 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Bill Disc</label>
                            <input type="number" readonly style="color:green;" id="discount_amount" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-1 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Inv Disc</label>
                            <input type="number" id="invoice_discount" style="color:red;" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Net Amount</label>
                            <input type="number" id="ReceivedAmount" disabled style="color:red;" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-md-4" style="display: none;">
                        <label for="remarks">Bill Description</label>
                        <input type="text" name="BillDiscription" id="BillDiscription" value="-" class="form-control">
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Received Amount</label>
                            <input type="number" name="ReceivedAmountFromCustomer" id="ReceivedAmountFromCustomer" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-1 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="remarks">Return</label>
                            <input type="number" name="ReturnToCustomer" id="ReturnToCustomer" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-12 col-12">
                        <div class="footer-field">
                            <label class="d-none d-xl-block">&nbsp;</label>
                            <div class="pos-footer-actions">
                                <button class="btn btn-custom" id="save_bill" type="button">Save Bill</button>
                                <a class="btn btn-custom" href="{{route('pos.retail_pharmacy_sale')}}" target="_blank">New Bill</a>
                                <a class="btn btn-custom go_to_home" href="javascript:void(0)">Home</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons Section -->

    </div>
    <script src="{{ asset('assets/vendor/libs/datatables/jquery.dataTables.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-responsive/datatables.responsive.js') }}"></script>
    <script src="{{ asset('assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.js') }}"></script>

    <script src="{{ asset('assets/js/jquery.form.min.js') }}"></script>

    <script>
        $("body").on("click", ".view_ward_request", function() {
            var id = $(this).attr('data_ward_request_id');
            var url = "{{route('pos.add_new_sale')}}?type=Ward&ward_request=" + id;
            window.location = url;
        });

        $("body").on("click", ".js-print-popup", function(e) {
            e.preventDefault();
            var url = $(this).attr('href');
            if (!url) return;
            var w = 480, h = 720;
            var left = Math.max(0, (screen.width - w) / 2);
            var top = Math.max(0, (screen.height - h) / 2);
            window.open(
                url,
                'PrintBill',
                'width=' + w + ',height=' + h + ',left=' + left + ',top=' + top + ',scrollbars=yes,resizable=yes'
            );
        });

        $("body").on("keyup", "#ReceivedAmountFromCustomer", function() {

            calculateReturnAmount();
        });

        $("body").on("keyup", "#invoice_discount", function() {


            reload_table();
        });

        function calculateReturnAmount() {
            var bill_amount = $("#ReceivedAmount").val();
            var invoice_discount = $("#invoice_discount").val();
            if (invoice_discount == '') {
                invoice_discount = 0;
            }
            var ReceivedAmountFromCustomer = $("#ReceivedAmountFromCustomer").val();
            if (bill_amount == '') {
                bill_amount = 0;
            }
            if (ReceivedAmountFromCustomer == '') {
                ReceivedAmountFromCustomer = 0;
            }

            var return_amount = (ReceivedAmountFromCustomer) - (bill_amount);
            $("#ReturnToCustomer").val(return_amount);
        }

        previous_bill_table = $('#previous-bill-table').DataTable({
            processing: true,
            serverSide: true,

            lengthMenu: [
                [100, 250, 500, 1000],
                ['100', '250', '500', '1000']
            ],
            pageLength: 8,
            ajax: {
                url: `{{ route('pos.retail_previous_bills') }}`,

            },

            columns: [

                {
                    data: 'InvoiceNo',
                    name: 'InvoiceNo',
                    searchable: true
                },

                {
                    data: 'patient.name',
                    name: 'patient.name',
                    searchable: true
                },
                {
                    data: 'received_amount',
                    name: 'received_amount',
                    searchable: true
                },
                {
                    data: 'created_by.name',
                    name: 'created_by.name',
                    searchable: true
                },
                {
                    data: 'action',
                    name: 'action',
                    searchable: true
                }
            ],

            responsive: true,
            processing: true,
            serverSide: true,
            searching: true,
            sorting: true,
            paging: true,
            dom: 'Bfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });
    </script>
    <script type="text/javascript">
        var preValue = '';
        var selectedRow = "";
        var ProductList = [];
        var PreviousBalance = 0;
        var taxPercentage = 0;
        var currentAvailableQuantity = 0;
        var patient_admission_id = 0;
        var currentAllowPercentage = 0;
        var currentProductAllowPercentages = {};
        ward_request_id = 0;

        @if(count($list_products) > 0)
        ProductList = @json($list_products);
        @endif
        reload_table();

        setTimeout(function() {
            @if($patient_id != '')
            ward_request_id = "{{$ward_request}}";
            $("#SID").val("{{$patient_id}}").trigger("change");
            @endif

        }, 500);

        $(document).on('click', '.go_to_home', function(e) {
            e.preventDefault();

            // Show confirm alert
            if (confirm("Are you sure you want to go back ?")) {
                window.location.href = "{{route('settings.home')}}";

            }
        });



        $(document).ready(function() {
            $("#product_id").select2();
            $("#SID").select2();
            // $("#appointment_id").select2();
            $('#appointment_id').select2({
                placeholder: "Please Select Appointment...",
                allowClear: true,
                minimumInputLength: 1,
                ajax: {
                    transport: function(params, success, failure) {
                        // Check if local options already match
                        var term = params.data.q ? params.data.q.toLowerCase() : '';
                        var localMatch = [];

                        $('#appointment_id option').each(function() {
                            var text = $(this).text().toLowerCase();
                            if (text.indexOf(term) > -1) {
                                localMatch.push({
                                    id: $(this).val(),
                                    text: $(this).text()
                                });
                            }
                        });

                        // If found locally → return without ajax
                        if (localMatch.length > 0) {
                            success(localMatch);
                            return;
                        }

                        // Else → send ajax request
                        $.ajax(params, success, failure);
                    },
                    url: "{{ route('pos.search_appointment') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function(params) {
                        return {
                            q: params.term
                        };
                    },
                    processResults: function(data) {
                        return {
                            results: data
                        };
                    }
                }
            });




            // $("#product_id").select2();

            $("body").on("change", "#medicine_type", function() {
                var value = $(this).val();
                window.location = "{{route('pos.retail_pharmacy_sale')}}?type=" + value;
            });

            $("body").on("change", "#discount_id", function() {
                validateAndApplyDiscount();
            });
            $("body").on("change", "#SID", function() {
                patient_admission_id = $('#SID option:selected').attr('data-admission_id');
                get_prev_balance();
            });

            $("body").on("change", "#barcode", function() {

                var values = $(this).val();
                $(this).val('');

                var barcode_number = values.trim();
                $.ajax({
                    type: "post",
                    dataType: "json",
                    data: {
                        barcode: barcode_number,
                        "_token": "{{ csrf_token() }}"
                    },
                    url: "{{route('pos.get_items_by_barcode')}}",
                    success: function(response) {
                        if (response != false) {
                            $.each(response.data, function(key, value) {

                                ProductID = value.ProductID;
                                Product = value.ProductName;
                                UnitePrice = value.SalePrice;
                                Name = value.Specification_name;
                                AvailableQuantity = value.AvailableQuantity;
                                taxPercentage = value.taxPercentage;


                            });
                            if (AvailableQuantity <= 0) {
                                alert("Item is out of stock");
                                return false;
                            } else {
                                setTimeout(function() {
                                    var dose_type = '';
                                    add_item_to_grid(ProductID, Product, UnitePrice, Name, AvailableQuantity, 1, taxPercentage, dose_type);
                                    //clearForm();
                                    $("#barcode").focus();
                                }, 300);

                            }

                        } else {
                            popupMsg("Item is Not Registered in Inventory", "error");
                            $("#PID").data('kendoDropDownList').value('');
                            return;
                        }
                    }
                });
            });
            // Make table cells editable on click
            $("body").on("click", ".editable", function() {



                var $cell = $(this);
                selectedRow = $(this);
                var currentValue = $cell.text();
                if (currentValue == '') {
                    currentValue = preValue;
                } else {
                    preValue = currentValue;
                }
                $cell.html('<input type="number" class="form-control editable-input" value="' + currentValue + '">');
                $cell.find(".editable-input").focus();

            });


            $(document).on("blur", ".editable-input", function() {

                var $input = $(this);
                var newValue = $input.val();
                $input.parent().text(newValue);
                if (newValue == '' || newValue == null) {
                    return false;
                }
                var quantity = selectedRow.closest("tr").find("td:eq(2)").text();
                var rate = selectedRow.closest("tr").find("td:eq(3)").text();
                var avaliable_qty = selectedRow.closest("tr").find("td:eq(6)").text();


                if (parseInt(quantity) > parseInt(avaliable_qty)) {
                    selectedRow.closest("tr").find("td:eq(2)").text(preValue);
                    quantity = preValue;
                    popupMsg("Exceeding Available Quantity. You can't change the value.", "error");

                }


                if (quantity == '' || rate == '' || quantity == null || rate == null) {
                    return false;
                }
                var total = parseFloat(quantity) * parseFloat(rate);

                selectedRow.closest("tr").find("td:eq(4)").text(total);
                var product_id = selectedRow.closest("tr").find("td:eq(0)").attr("data-id");
                updateProductByID(product_id, quantity, rate, total);


            });

            $(document).on("change", "#product_id", function() {
                var purchasePrice = $('#product_id option:selected').attr('data-purchasePrice');
                taxPercentage = $('#product_id option:selected').attr('data-taxPercentage');
                currentAllowPercentage = $('#product_id option:selected').attr('data-allowPercentage') || 0;
                $("#SalePrice").val(purchasePrice);
                $("#SalePrice_text").html(purchasePrice);
                getItemDetails();
            });

            $("body").on("blur", "#sale_quantity", function() {
                saveItemToBill();
            });

            $("body").on("click", ".remove_item", function() {
                removeProductByID($(this).attr("data-id"));

            });


            $("body").on("click", "#save_bill", function() {
                var count_error_items = $('.horizontal-menu li').length;
                var invoice_discount = $("#invoice_discount").val();
                if (invoice_discount == '') {
                    invoice_discount = 0;
                }
                if (invoice_discount > 9) {
                    alert("Invoice Discount Limit Exceed. Limit Rs:9 only/-");
                    return false;
                }

                var return_amount = $("#ReturnToCustomer").val();
                if (return_amount < 0) {
                    alert("Please collect amount from customer");
                    $("#ReceivedAmountFromCustomer").focus();
                    return false;
                }

                if (count_error_items > 0) {
                    popupMsg("Please Add grn of pending item of KIT or Skip low quantity Items", "error");
                    return false;
                }


                SID = $("#SID").val();
                company_name = $("#company_name").val();
                invoice_number = $("#invoice_number").val();
                discount_amount = $("#discount_amount").val();
                medicine_type = $("#medicine_type").val();
                appointment_id = $("#appointment_id").val();
                currency_type = $("#currency_type").val();
                bill_date = $("#bill_date").val();
                customer_name = $("#customer_name").val();
                previous_balance = $("#previous_balance").val();
                ReceivedAmount = $("#ReceivedAmount").val();
                BillDiscription = $("#BillDiscription").val();
                BillAmount = $("#BillAmount").val();
                ReceivedAmountFromCustomer = $("#ReceivedAmountFromCustomer").val();
                bill_address = '';
                discount_percentage = $("#discount_id").val();
                $("#save_bill").hide();

                net_Billamount = parseInt(BillAmount) - parseInt(discount_amount);


                if (SID == '') {
                    popupMsg("Please Select Customer", "error");
                    $("#SID").focus();
                    $("#SID").select2('open');
                    $("#save_bill").show();
                    return false;
                }

                /*if(ReceivedAmount < net_Billamount){
                    alert("Please collect full amount from customer.");
                    $("#ReceivedAmount").focus();
                    $("#save_bill").show();
                    return false;
                }*/


                if (medicine_type == '') {
                    popupMsg("Please Select Medicine Type", "error");
                    $("#medicine_type").focus();
                    $("#save_bill").show();
                    return false;
                }
                if (invoice_number == '') {
                    popupMsg("enter invoice number", "error");

                    $("#invoice_number").focus();
                    $("#save_bill").show();
                    return false;
                }
                if (company_name == '') {
                    popupMsg("Enter Company Name", "error");
                    $("#company_name").focus();
                    $("#save_bill").show();
                    return false;
                }
                if (currency_type == '') {
                    popupMsg("Select Currency Type", "error");
                    $("#currency_type").focus();
                    $("#currency_type").trigger('click');
                    $("#save_bill").show();
                    return false;
                }
                if (bill_date == '') {
                    popupMsg("Enter Bill Date", "error");
                    $("#bill_date").focus();
                    $("#save_bill").show();
                    return false;
                }

                if (ProductList.length <= 0) {
                    popupMsg("Please Add Items to Bill", "error");
                    $("#save_bill").show();
                    return false;
                }



                var patient_id = SID;
                $.ajax({
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        SID,
                        patient_id,
                        ReceivedAmountFromCustomer,
                        ward_request_id,
                        patient_admission_id,
                        discount_percentage,
                        company_name,
                        invoice_number,
                        medicine_type,
                        appointment_id,
                        discount_amount,
                        currency_type,
                        bill_date,
                        customer_name,
                        previous_balance,
                        bill_address,
                        ReceivedAmount,
                        BillDiscription,
                        BillAmount,
                        invoice_discount,
                        ProductList,
                        "_token": "{{ csrf_token() }}"
                    },
                    url: "{{ route('pos.save_retail_sale') }}",
                    success: function(response) {
                        $("#save_bill").show();
                        sale_id_for_print = response.id;
                        setTimeout(function() {
                            window.location.reload();
                            //window.location="{{route('pos.retail_pharmacy_sale')}}";
                        }, 1500);


                        url = "{{route('pos.print_customer_bill')}}/" + sale_id_for_print;
                        window.open(url, '_blank');




                    }
                });
                //console.log(CKEDITOR.getData());

            });



            $("body").on("click", ".print_bill", function() {

                SID = $("#SID").val();
                company_name = $("#company_name").val();
                invoice_number = $("#invoice_number").val();
                currency_type = $("#currency_type").val();
                bill_date = $("#bill_date").val();
                customer_name = $("#customer_name").val();
                previous_balance = $("#previous_balance").val();
                ReceivedAmount = $("#ReceivedAmount").val();
                BillDiscription = $("#BillDiscription").val();
                BillAmount = $("#BillAmount").val();
                bill_address = '';
                $("#save_bill").hide();
                if (SID == '') {
                    popupMsg("Please Select Customer", "error");
                    $("#SID").focus();
                    $("#SID").select2('open');
                    $("#save_bill").show();
                    return false;
                }
                if (invoice_number == '') {
                    popupMsg("enter invoice number", "error");
                    $("#invoice_number").focus();
                    $("#save_bill").show();
                    return false;
                }
                if (company_name == '') {
                    popupMsg("Enter Company Name", "error");
                    $("#company_name").focus();
                    $("#save_bill").show();
                    return false;
                }
                if (currency_type == '') {
                    popupMsg("Select Currency Type", "error");
                    $("#currency_type").focus();
                    $("#currency_type").trigger('click');
                    $("#save_bill").show();
                    return false;
                }
                if (bill_date == '') {
                    popupMsg("Enter Bill Date", "error");
                    $("#bill_date").focus();
                    $("#save_bill").show();
                    return false;
                }

                if (ProductList.length <= 0) {
                    popupMsg("Please Add Items to Bill", "error");
                    $("#save_bill").show();
                    return false;
                }




                $.ajax({
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        SID,
                        company_name,
                        invoice_number,
                        currency_type,
                        bill_date,
                        customer_name,
                        previous_balance,
                        bill_address,
                        ReceivedAmount,
                        BillDiscription,
                        BillAmount,
                        ProductList,
                        "_token": "{{ csrf_token() }}"
                    },
                    url: "{{ route('pos.temp_save_sale') }}",
                    success: function(response) {
                        $("#save_bill").show();
                        sale_id_for_print = response.id;


                        // window.location.reload();
                        var date = "{{ date('Y - m - d ')}}";
                        url = "{{route('pos.print_temp_sale')}}/1/" + SID + "/" + date + "/" + ReceivedAmount;
                        window.open(url, 'Direct Bill', 'width=1200,height=600,scrollbars=yes');



                        //window.location.reload();



                    }
                });
                //console.log(CKEDITOR.getData());

            });
        });

        function removeProductByID(productID) {
            ProductList = ProductList.filter(product => product.ProductID != productID);
            reload_table();
        }

        function updateProductByID(product_id, quantity, rate, total) {

            let product = ProductList.find(product => product.ProductID == product_id);
            if (product) {

                product.Quantity = quantity;
                product.UnitePrice = rate;
                product.Total = total;

                reload_table();
            } else {
                reload_table();
                // console.log(`Product with ID ${productID} not found.`);
            }
        }

        $("body").on("click", ".remove_low_qty_item", function() {
            var id = $(this).attr("data-item_id");
            $(`#${id}`).remove();
        });

        function getItemDetails() {
            currentAvailableQuantity = 0;
            var p_id = $("#product_id").val();
            if (p_id == '') {
                return false;
            }
            $.ajax({
                type: "post",
                dataType: "json",
                data: {
                    p_id: p_id,
                    _token: '{{ csrf_token() }}'
                },
                url: "{{route('pos.get_items_by_product_id')}}",
                success: function(response) {

                    if (response.status == true) {
                        $.each(response.data, function(key, value) {
                            if (value.is_product_kit) {
                                if (value.AvailableQuantity < value.qty) {
                                    $(".horizontal-menu").append(`<li id='product_id_${value.product.ProductID}'>${value.product.ProductName} (Qty: ${value.AvailableQuantity}) <span data-item_id="product_id_${value.product.ProductID}" class="btn btn-warning remove_low_qty_item">x</span></li>`);
                                }

                                add_item_to_grid(value.product.ProductID, value.product.ProductName, value.product.unit_sale_price, value.product.name, value.AvailableQuantity, value.qty, '');
                            } else {

                                currentAvailableQuantity = value.AvailableQuantity ? value.AvailableQuantity : 0;
                                if (currentAvailableQuantity > 0) {
                                    $(`#product_id_${value.ProductID}`).remove();

                                }
                            }

                        });

                    } else {
                        popupMsg("Item is Not Registered in Inventory", "error");
                        return;
                    }
                }
            });

        }

        function saveItemToBill() {
            var medicine_type = "{{$type}}";
            var dose_type = '';
            if (medicine_type == 'Home' || medicine_type == "Ward") {
                dose_type = $("#dose_type").val();
                if (dose_type == '') {
                    popupMsg("Please Select Dose Type. ", "error");
                    return false;
                }
            }

            ProductID = $('#product_id').val();
            Product = $('#product_id option:selected').text();

            Name = $('#product_id option:selected').text();
            AvailableQuantity = currentAvailableQuantity;

            var quantity = $("#sale_quantity").val();
            UnitePrice = $("#SalePrice").val();

            if (ProductID == '' || Name == '' || quantity == '' || UnitePrice == '') {
                popupMsg("Please Fill All required fields.. ", "error");
                return false;
            }

            add_item_to_grid(ProductID, Product, UnitePrice, Name, AvailableQuantity, quantity, dose_type);
            clearForm();
            return true;


        }

        function clearForm() {
            $("#product_name").val('');


            $("#sale_quantity").val(1);
            $("#SalePrice").val('');
            $("#SalePrice_text").html('');

            $("#product_id").val(null).trigger('change');
            $("#product_id").focus();
            $("#product_id").select2('open');
            $("#dose_type").val('-');
            taxPercentage = 0;
            currentAvailableQuantity = 0;

        }

        function get_prev_balance(e) {

            var value = $("#SID").val();
            var name = $('#SID').select2('data')[0]['text'];
            var serverBaseUrl = "";
            $("#page_title").text(name);
            if (value != '') {
                $.ajax({
                    type: "get",
                    url: "{{route('pos.customer_previous_balance')}}/" + value,
                    success: function(response) {

                        PreviousBalance = parseFloat(response).toFixed(2);
                        $("#previous_balance").val(PreviousBalance);
                        calculateBalance();

                    }
                });
            } else {
                $("#prev_balance").val(0);
            }
        }

        function calculateBalance() {
            $("#prv_balance").text(PreviousBalance);
            $("#current_bill").text($("#BillAmount").val());
            var total_bill = (parseFloat($("#BillAmount").val()) + parseFloat(PreviousBalance)).toFixed(2);
            $("#total_bill").text(total_bill);
        }

        function add_item_to_grid(ProductID, Product, UnitPrice, Name, AvailableQuantity, quantity = '', dose_type = '') {

            if (AvailableQuantity == 0) {
                popupMsg(Product + " Is not Available in Stock", "error");
                return false;
            }
            if (quantity > AvailableQuantity) {
                popupMsg("You are Exceeding Available Quantity.", "error");
                return false;
            }

            Quantity = 1;
            if (quantity != '') {
                Quantity = quantity;
            }
            let exists = ProductList.some(item => item.ProductID === ProductID);

            if (!exists) {
                Quantity = 1;
                if (quantity != '') {
                    Quantity = quantity;
                }
                var totalAmount = (Quantity * UnitPrice).toFixed(2);
                var taxRate = taxPercentage / 100; // 12% as a decimal
                var taxAmount = (totalAmount * taxRate).toFixed(2);

                var data_array = {
                    ProductID: ProductID,
                    Product: Product,
                    Name: Product,
                    UnitePrice: UnitPrice,
                    Quantity: Quantity,
                    Total: Quantity * UnitPrice,
                    AvailableQuantity: AvailableQuantity,
                    taxAmount: taxAmount,
                    taxPercentage: taxPercentage,
                    currentAvailableQuantity: currentAvailableQuantity,
                    dose_type: dose_type,
                    allow_percentage: currentAllowPercentage,
                    discount_percentage: 0,
                    discount_percentage_amount: 0

                };
                currentProductAllowPercentages[ProductID] = currentAllowPercentage;
                ProductList.push(data_array);

                // Apply current discount to the new product if any discount is selected
                var currentDiscount = parseInt($("#discount_id").val()) || 0;
                if (currentDiscount > 0) {
                    validateAndApplyDiscount();
                } else {
                    reload_table();
                }
            } else {
                popupMsg("Select Product already exist in list", "error");
                return false;
            }


        }

        function reload_table() {
            $("#product_table").html('');
            var total_amount = 0;
            ProductList.forEach((value, key) => {
                var html = `<tr>
                        <td style="width: 5%" data-id="${value.ProductID}">${key+1}</td>
                        <td style="width: 20%">${value.Name}</td>

                        <td style="width: 10%" class="editable" data-field="quantity">${value.Quantity}</td>
                        <td style="width: 10%"  data-field="rate">${value.UnitePrice}</td>
                        <td style="width: 10%">${value.Total}</td>
                        <td style="width: 10%">${value.dose_type}</td>
                        <td style="">${value.AvailableQuantity}</td>

                        <td style="width: 10%">
                            <a class="btn btn-sm btn-danger remove_item" data-id="${value.ProductID}">x<a/>
                        </td>


                    </tr>`;
                total_amount = parseFloat(total_amount) + parseFloat(value.Total) + parseFloat(value.taxAmount);
                $("#product_table").prepend(html);
                setTimeout(function() {
                    calculateBalance();

                }, 1000);

            });
            // Calculate total discount amount from individual product discounts
            var total_product_discount_amount = 0;
            ProductList.forEach(function(product) {
                if (product.discount_percentage_amount) {
                    total_product_discount_amount += parseFloat(product.discount_percentage_amount);
                }
            });

            var invoice_discount = $("#invoice_discount").val();
            if (invoice_discount == '') {
                invoice_discount = 0;
            }

            $("#discount_amount").val(total_product_discount_amount);
            $("#BillAmount").val(Math.ceil(total_amount));
            $("#ReceivedAmount").val(Math.ceil(total_amount - total_product_discount_amount - invoice_discount));


            if (ProductList.length < 15) {
                var length = (15) - (ProductList.length);
                var i = 1;
                for (i = 1; i <= length; i++) {
                    var html = `<tr>
                        <td style="width: 5%" >&nbsp;</td>
                        <td style="width: 20%"></td>

                        <td style="width: 10%" class="editable" data-field="quantity"></td>
                        <td style="width: 10%" class="" data-field="rate"></td>
                        <td style="width: 10%"></td>
                        <td style="width: 10%"></td>
                        <td style=""></td>

                        <td style="width: 10%">

                        </td>


                    </tr>`;
                    $("#product_table").append(html);
                }
            }

            calculateReturnAmount();

        }


        function validateAndApplyDiscount() {
            var requestedDiscount = parseInt($("#discount_id").val());
            var hasProducts = ProductList.length > 0;

            console.log("Applying discount:", requestedDiscount + "%");

            // Update individual product discounts based on allow_percentage logic
            ProductList.forEach(function(product) {
                var productAllowPercentage = parseInt(product.allow_percentage) || 0;
                var productDiscount = 0;

                console.log("Product:", product.Name, "Allow:", productAllowPercentage + "%", "Requested:", requestedDiscount + "%");

                if (productAllowPercentage === 0) {
                    // If allow_percentage is zero, don't apply any discount
                    productDiscount = 0;
                    console.log("Allow percentage is 0, no discount applied");
                } else if (productAllowPercentage > 0) {
                    // If product has allow_percentage limit
                    if (requestedDiscount <= productAllowPercentage) {
                        // User's discount is within limit - apply user's discount
                        productDiscount = requestedDiscount;
                        console.log("Applied user discount:", productDiscount + "%");
                    } else {
                        // User's discount exceeds limit - apply product's allow_percentage
                        productDiscount = productAllowPercentage;
                        console.log("Applied product limit:", productDiscount + "%");
                    }
                } else {
                    // No allow_percentage field set (null/undefined) - apply user's discount
                    productDiscount = requestedDiscount;
                    console.log("No allow_percentage set, applied:", productDiscount + "%");
                }

                product.discount_percentage = productDiscount;
                product.discount_percentage_amount = (product.Total * productDiscount) / 100;
                console.log("Final discount amount:", product.discount_percentage_amount);
            });

            reload_table();
        }

        function popupMsg(msg, msgtype) {
            var color = '#dd1144';
            if (msgtype.toLowerCase() == 'success') {
                var color = '#00CC00';
            }

            $("#popu-message").css('background-color', color).html(msg).slideDown().delay(2000).slideUp();

        }
    </script>

</body>

</html>