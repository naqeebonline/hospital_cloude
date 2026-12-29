<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>In-Patient Pharmacy Sale</title>
    {{-- Preload critical assets (browser-cached 30 min via public/assets/.htaccess) --}}
    <link rel="preload" href="{{ asset('assets/css/bootstrap.min.css') }}" as="style">
    <link rel="preload" href="{{ asset('assets/css/select2.min.css') }}" as="style">
    <link rel="preload" href="{{ asset('assets/js/jquery-3.5.1.min.js') }}" as="script">
    <link rel="preload" href="{{ asset('assets/js/bootstrap.bundle.min.js') }}" as="script">
    <link rel="preload" href="{{ asset('assets/js/select2.min.js') }}" as="script">

    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/select2.min.css') }}" rel="stylesheet">
    <script src="{{ asset('assets/js/jquery-3.5.1.min.js') }}"></script>
    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/js/ckeditor.js') }}" defer></script>

    <style>
        :root {
            --pos-red: #d64b32;
            --pos-red-dark: #9f1c20;
            --pos-red-soft: #f8e8e4;
            --pos-ink: #1c2430;
            --pos-muted: #5b6775;
            --pos-line: #e2d5d2;
            --pos-card: #ffffff;
            --pos-bg: #f6eeec;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background:
                radial-gradient(circle at top right, rgba(214, 75, 50, 0.14), transparent 28%),
                linear-gradient(180deg, #faf3f1 0%, var(--pos-bg) 100%);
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
            background: linear-gradient(135deg, var(--pos-red) 0%, var(--pos-red-dark) 100%);
            padding: 14px 16px 16px;
            border-radius: 14px;
            box-shadow: 0 10px 24px rgba(159, 28, 32, 0.22);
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
        .footer-section {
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

        .pos-sidebar-title {
            text-align: center;
            font-size: 1rem;
            font-weight: 800;
            color: var(--pos-red-dark);
            margin: 0 0 6px;
        }

        .pos-sidebar-subtitle {
            text-align: center;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--pos-red);
            margin: 0 0 10px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }

        .table-header {
            background: linear-gradient(135deg, #9f1c20, #d64b32);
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
            background: #d4b3ad;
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
            border-color: #f0e4e1 !important;
        }
        .table_scroll table td:nth-child(2) { text-align: left !important; }
        .table_scroll table tbody tr:hover { background: #faf3f1; }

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
            border-color: var(--pos-red) !important;
            box-shadow: 0 0 0 3px rgba(214, 75, 50, 0.15) !important;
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
            background: linear-gradient(180deg, #fbf7f6 0%, #f3e9e6 100%);
            border: 1px solid #e2c9c3;
            padding: 14px;
        }

        .sidebar button { width: 45%; margin-bottom: 10px; }

        .previous-bills {
            background: #fff;
            height: 450px;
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
            background: #f6eeec;
            color: var(--pos-muted);
            font-weight: 700;
            border-bottom: 1px solid var(--pos-line);
        }

        .previous-bills table tr td:first-child { width: 70px; }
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
            background: var(--pos-red) !important;
            border-color: var(--pos-red-dark) !important;
            color: #fff !important;
        }
        .previous-bills .prev-bill-icon-btn:hover {
            background: var(--pos-red-dark) !important;
            border-color: var(--pos-red-dark) !important;
            color: #fff !important;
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
            background: rgba(246, 238, 236, 0.92);
            backdrop-filter: blur(8px);
            border-top: 1px solid var(--pos-line);
            box-shadow: 0 -8px 24px rgba(28, 36, 48, 0.12);
        }

        .footer-section {
            background: linear-gradient(135deg, #d64b32 0%, #9f1c20 100%);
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
        .footer-section #discount_amount,
        .footer-section #PatientBalance {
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
            color: var(--pos-red-dark) !important;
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
            background: #fff5f3;
            color: var(--pos-red-dark) !important;
            transform: translateY(-1px);
        }

        .btn-custom#save_bill {
            background: #ffd666;
            color: #1c2430 !important;
        }

        .btn-custom.go_to_home,
        a.btn-custom.go_to_home {
            background: #6b1416 !important;
            color: #fff !important;
            float: none !important;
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
            background: var(--pos-red-soft);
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
            .footer-section #discount_amount,
            .footer-section #PatientBalance {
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

            <div class="col-md-2">
                <label for="date">Medicine Type</label>
                <select class="form-select" id="medicine_type">
                    <option value="">Select Medicine Type...</option>
                    <option value="Ward" {{($type == "Ward") ? "selected" : ""}}>Ward Medicine</option>
                    <option value="OT" {{($type == "OT") ? "selected" : ""}}>OT Medicine</option>
                    <option value="Home" {{($type == "Home") ? "selected" : ""}}>Home Medicine</option>
                </select>
            </div>

            <div class="col-md-3">
                <label for="received">Select Patient</label>
                <select id="SID" name="SID" class="form-control">
                    <option value="">Please Select Patient...</option>
                    {{-- <option data-admission_id="0" value="2" selected="selected">Walking Customer </option>--}}
                    <?php foreach ($admitted_patients as $key => $value) { ?>
                        <option data-admission_id="{{$value->id}}" value="<?php echo $value->patient_id; ?>" {{($value->patient_type == "walking_customer") ? "selected" : ""}}><?php echo $value->patient->name . " - " . $value->patient->mr_no; ?> Status:({{$value->admission_status}}) </option>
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
                    <div class="col-md-5">
                        <p class="pos-field-label">Product Name</p>
                        <select class="form-control" id="product_id">
                            <option value="">Select Product...</option>
                            <?php foreach ($products as $key => $value): ?>
                                @if($value->ProductName != '' && $value->ProductName != '-' && $value->avaliable_qty != 0)
                                <option value="{{$value->ProductID}}" data-purchasePrice={{$value->unit_sale_price}} data-taxPercentage="{{$value->taxPercentage}}" data-allowPercentage="{{$value->allow_percentage ?? 0}}">{{$value->ProductName}} | PS: {{$value->pack_size}} | Qty {{$value->avaliable_qty}}</option>
                                @endif
                            <?php endforeach; ?>
                        </select>
                        {{--<input type="text" name="product_name" id="product_name" class="form-control" placeholder="Product Name">--}}
                    </div>


                    @if($type == "Home" || $type == "Ward")
                    <div class="col-md-3">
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
                        <p class="pos-field-label">Unit Price</p>
                        <input type="number" id="SalePrice" class="form-control" placeholder="Unit Price">
                    </div>

                    <div class="col-md-2">
                        <p class="pos-field-label">Quantity</p>
                        <input type="number" class="form-control" id="sale_quantity" placeholder="Quantity" value="1">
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




                <h5 class="pos-sidebar-title">{{session('store_name')}}</h5>
                <h5 class="pos-sidebar-subtitle">Previous Bills</h5>
                <div class="previous-bills">

                    <table class="table table-bordered" style="width: 100%" id="previous-bill-table">
                        <thead>
                            <tr>
                                <th width="5%">Invoice #</th>
                                <th>Patient</th>
                                <th>Total Sale</th>
                                <th>After Discount</th>
                                <th>Created By</th>
                                <th style="width: 110px;">Actions</th>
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
                            <label for="BillAmount">Bill Amount</label>
                            <input type="number" readonly id="BillAmount" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="discount_id">Disc %</label>
                            <select class="form-control" id="discount_id">
                                <option value="0">Select...</option>
                                <option value="2">2%</option>
                                <option value="4">4%</option>
                                <option value="6">6%</option>
                                <option value="8">8%</option>
                                <option value="10">10%</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="discount_amount">Bill Disc</label>
                            <input type="number" readonly style="color:green;" id="discount_amount" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-1 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="invoice_discount">Inv Disc</label>
                            <input type="number" id="invoice_discount" style="color:red;" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="BillDiscription">Description</label>
                            <input type="text" name="BillDiscription" id="BillDiscription" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-4 col-6">
                        <div class="footer-field">
                            <label for="PatientBalance">Balance</label>
                            <input type="text" disabled="disabled" id="PatientBalance" style="pointer-events:none;color:red;" value="0" class="form-control">
                        </div>
                    </div>
                    <div class="col-xl-3 col-lg-12 col-md-12 col-12">
                        <div class="footer-field">
                            <label class="d-none d-xl-block">&nbsp;</label>
                            <div class="pos-footer-actions">
                                <button class="btn btn-custom" id="save_bill" type="button">Save Bill</button>
                                <a class="btn btn-custom" href="{{route('pos.in_patient_pharmacy_sale')}}" target="_blank">New Bill</a>
                                <a class="btn btn-custom go_to_home" href="javascript:void(0)">Home</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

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
        previous_bill_table = $('#previous-bill-table').DataTable({
            processing: true,
            serverSide: true,

            lengthMenu: [
                [100, 250, 500, 1000],
                ['100', '250', '500', '1000']
            ],
            pageLength: 50,
            ajax: {
                url: `{{ route('pos.in_patient_retail_previous_bills') }}`,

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
                    data: 'TotalSale',
                    name: 'TotalSale',
                    searchable: true
                },

                {
                    data: null,
                    name: 'TotalSale',
                    searchable: true,
                    render: function(data, type, row) {
                        return ((row.TotalSale) - (row.Discount)).toFixed(2);
                    }
                },
                {
                    data: 'created_by.name',
                    name: 'created_by.name',
                    searchable: true
                },
                {
                    data: 'action',
                    name: 'action',
                    searchable: false,
                    orderable: false,
                    className: 'text-nowrap'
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
            if (confirm("Are you sure to go back ?")) {
                // Redirect to logout URL if "Yes" is clicked
                window.location.href = "{{route('settings.home')}}";
            }
        });



        $(document).ready(function() {
            $("#product_id").select2();
            $("#SID").select2();




            // $("#product_id").select2();

            $("body").on("change", "#medicine_type", function() {
                var value = $(this).val();
                window.location = "{{route('pos.in_patient_pharmacy_sale')}}?type=" + value;
            });

            $("body").on("change", "#discount_id", function() {
                validateAndApplyDiscount();
            });

            $("body").on("keyup", "#invoice_discount", function() {
                reload_table();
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

            // Save the edited value on blur (when input loses focus)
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

                if (count_error_items > 0) {
                    popupMsg("Please Add grn of pending item of KIT or Skip low quantity Items", "error");
                    return false;
                }


                SID = $("#SID").val();
                company_name = $("#company_name").val();
                invoice_number = $("#invoice_number").val();
                discount_amount = $("#discount_amount").val();
                medicine_type = $("#medicine_type").val();
                currency_type = $("#currency_type").val();
                bill_date = $("#bill_date").val();
                customer_name = $("#customer_name").val();
                previous_balance = $("#previous_balance").val();
                ReceivedAmount = 0;
                BillDiscription = $("#BillDiscription").val();
                BillAmount = $("#BillAmount").val();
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
                        ward_request_id,
                        patient_admission_id,
                        discount_percentage,
                        company_name,
                        invoice_number,
                        medicine_type,
                        discount_amount,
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
                    url: "{{ route('pos.save_retail_sale') }}",
                    success: function(response) {
                        $("#save_bill").show();
                        sale_id_for_print = response.id;

                        setTimeout(function() {
                            window.location.reload();
                            //window.location="{{route('pos.retail_pharmacy_sale')}}";
                        }, 1500);



                        url = "{{route('pos.print_retail_thermel_purchase_details')}}/" + sale_id_for_print;
                        window.open(url, '_blank');

                        // window.location="{{route('pos.in_patient_pharmacy_sale')}}";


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
                ReceivedAmount = 0; //$("#ReceivedAmount").val();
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
                        invoice_discount: $("#invoice_discount").val() || 0,
                        "_token": "{{ csrf_token() }}"
                    },
                    url: "{{ route('pos.temp_save_sale') }}",
                    success: function(response) {
                        $("#save_bill").show();
                        sale_id_for_print = response.id;


                        // window.location.reload();
                        var date = "{{ date('Y - m - d') }}";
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

        function validateAndApplyDiscount() {
            var discountPercentage = parseFloat($("#discount_id").val()) || 0;

            if (discountPercentage <= 0) {
                // Reset all individual discounts
                ProductList.forEach(function(item) {
                    item.discount_percentage = 0;
                    item.discount_percentage_amount = 0;
                });
                reload_table();
                return;
            }

            var hasInvalidProducts = false;
            var invalidProductNames = [];

            // Check each product's allow_percentage
            ProductList.forEach(function(item) {
                var allowPercentage = parseFloat(item.allow_percentage) || 0;

                if (allowPercentage === 0) {
                    // If allow_percentage is 0, don't apply any discount
                    item.discount_percentage = 0;
                    item.discount_percentage_amount = 0;
                } else {
                    // Apply the minimum of requested discount and allowed percentage
                    var finalDiscount = Math.min(discountPercentage, allowPercentage);
                    item.discount_percentage = finalDiscount;

                    // Show info message if discount was capped
                    if (discountPercentage > allowPercentage) {
                        hasInvalidProducts = true;
                        invalidProductNames.push(item.Name + ` (applied ${finalDiscount}% instead of ${discountPercentage}%)`);
                    }
                }
            });

            // Skip showing discount adjustment messages
            // if (hasInvalidProducts) {
            //     var message = "Discount adjustments: " + invalidProductNames.join(", ");
            //     popupMsg(message, "info");
            // }

            reload_table();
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

                // Get allow_percentage for this specific product
                var productAllowPercentage = currentAllowPercentage;
                currentProductAllowPercentages[ProductID] = productAllowPercentage;

                var data_array = {
                    ProductID: ProductID,
                    Product: Product,
                    Name: Product,
                    UnitePrice: UnitPrice,
                    Quantity: Quantity,
                    ReturnQuantity: 0,
                    Total: Quantity * UnitPrice,
                    AvailableQuantity: AvailableQuantity,
                    taxAmount: taxAmount,
                    taxPercentage: taxPercentage,
                    currentAvailableQuantity: currentAvailableQuantity,
                    dose_type: dose_type,
                    allow_percentage: productAllowPercentage,
                    discount_percentage: 0,
                    discount_percentage_amount: 0

                };
                ProductList.push(data_array);

                // Apply current discount if any
                var currentDiscount = parseFloat($("#discount_id").val()) || 0;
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
                // Calculate quantities after returns
                var actualQuantity = parseFloat(value.Quantity) - parseFloat(value.ReturnQuantity || 0);

                // Bill Amount = (quantity - returnquantity) * UnitePrice (before discount)
                var itemTotal = actualQuantity * parseFloat(value.UnitePrice);
                value.Total = itemTotal; // Update the Total to reflect actual quantity

                var discountAmount = 0;

                // If quantity after return is zero, then discount_percentage_amount = 0
                if (actualQuantity <= 0) {
                    discountAmount = 0;
                    value.discount_percentage_amount = 0;
                } else if (value.discount_percentage > 0) {
                    discountAmount = (itemTotal * value.discount_percentage) / 100;
                    value.discount_percentage_amount = discountAmount;
                } else {
                    value.discount_percentage_amount = 0;
                }

                var finalItemAmount = itemTotal - discountAmount;

                var html = `<tr>
                        <td style="width: 5%" data-id="${value.ProductID}">${key+1}</td>
                        <td style="width: 20%">${value.Name}</td>

                        <td style="width: 10%" class="editable" data-field="quantity">${actualQuantity}</td>
                        <td style="width: 10%" class="" data-field="rate">${value.UnitePrice}</td>
                        <td style="width: 10%">${finalItemAmount.toFixed(2)}</td>
                        <td style="width: 10%">${value.dose_type}</td>
                        <td style="">${value.AvailableQuantity}</td>

                        <td style="width: 10%">
                            <a class="btn btn-sm btn-danger remove_item" data-id="${value.ProductID}">x<a/>
                        </td>


                    </tr>`;
                total_amount = parseFloat(total_amount) + finalItemAmount + parseFloat(value.taxAmount);
                $("#product_table").prepend(html);
                setTimeout(function() {
                    calculateBalance();

                }, 1000);

            });

            // Calculate total discount amount from individual products
            var total_discount_amount = 0;
            ProductList.forEach((value) => {
                total_discount_amount += parseFloat(value.discount_percentage_amount) || 0;
            });

            // Get invoice discount
            var invoice_discount = $("#invoice_discount").val();
            if (invoice_discount == '') {
                invoice_discount = 0;
            }
            invoice_discount = parseFloat(invoice_discount);

            $("#discount_amount").val(total_discount_amount.toFixed(2));
            // Bill Amount = before discount (quantity - returnquantity) * UnitePrice
            $("#BillAmount").val(Math.ceil(total_amount + total_discount_amount));
            $("#ReceivedAmount").val(0);
            // Balance is After discount = Bill Amount - Product Discounts - Invoice Discount
            $("#PatientBalance").val(Math.ceil(total_amount - invoice_discount));
            //$("#ReceivedAmount").val(0);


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