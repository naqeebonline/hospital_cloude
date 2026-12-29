<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Add Bill Items â€” {{ $grn->store->store_name ?? 'Bill' }} #{{ $id }}</title>
    <link href="{{ asset('assets/css/select2.min.css') }}" rel="stylesheet" />
    <style>
        @import url("{{ asset('assets/css/offline-fonts.css') }}");

        *, *::before, *::after { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: "Inter", "Segoe UI", sans-serif;
            background: linear-gradient(180deg, #eef2f7 0%, #f8fafc 100%);
            color: #1e293b;
            min-height: 100vh;
            padding: 20px 14px 40px;
        }

        .wrapper {
            max-width: 1440px;
            margin: 0 auto;
        }

        /* â”€â”€ Header â”€â”€ */
        .page-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 55%, #0f766e 100%);
            border-radius: 14px;
            padding: 20px 24px;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 18px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.18);
        }

        .page-header-text h1 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .page-header-text p {
            margin: 4px 0 0;
            font-size: 0.82rem;
            color: rgba(255,255,255,0.78);
            font-weight: 500;
        }

        .page-header-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-nav {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            transition: all 0.15s ease;
            cursor: pointer;
        }

        .btn-nav-primary {
            background: rgba(255,255,255,0.15);
            color: #fff;
            border-color: rgba(255,255,255,0.3);
        }

        .btn-nav-primary:hover { background: rgba(255,255,255,0.25); color: #fff; }

        .btn-nav-ghost {
            background: #fff;
            color: #0f172a;
        }

        .btn-nav-ghost:hover { background: #f1f5f9; color: #0f172a; }

        /* â”€â”€ Add Item Panel â”€â”€ */
        .add-panel {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            margin-bottom: 18px;
            overflow: hidden;
        }

        .add-panel-header {
            padding: 14px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .add-panel-header h2 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
        }

        .add-panel-header span {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
        }

        .add-panel-body {
            padding: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 14px;
        }

        @media (min-width: 768px) {
            .form-grid-row2 {
                display: grid;
                grid-template-columns: 120px 120px 130px 140px 160px auto;
                gap: 12px;
                align-items: end;
            }
        }

        .field-group label {
            display: block;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 5px;
        }

        .field-group .field-hint {
            font-size: 0.72rem;
            color: #94a3b8;
            margin-top: 4px;
        }

        .form-control {
            width: 100%;
            height: 38px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #0f172a;
            background: #fff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .form-control:focus {
            outline: none;
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }

        .form-control[readonly] {
            background: #f1f5f9;
            color: #475569;
        }

        .avail-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #b45309;
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 6px;
            padding: 3px 10px;
            margin-left: 8px;
        }

        .avail-badge:empty { display: none; }

        .field-error {
            color: #dc2626;
            font-size: 0.78rem;
            font-weight: 600;
            margin-top: 4px;
        }

        .btn-add {
            height: 38px;
            padding: 0 22px;
            background: linear-gradient(135deg, #0f766e, #0d9488);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: opacity 0.15s, transform 0.1s;
            box-shadow: 0 2px 8px rgba(15, 118, 110, 0.35);
        }

        .btn-add:hover { opacity: 0.92; transform: translateY(-1px); }

        /* â”€â”€ Select2 overrides â”€â”€ */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            color: #0f172a;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #0f766e;
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.15);
        }
        .select2-dropdown {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            z-index: 9999;
        }
        .select2-results__option {
            font-size: 0.82rem;
            padding: 8px 12px;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background: #0f766e;
        }

        /* â”€â”€ Items Table â”€â”€ */
        .items-panel {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 4px 16px rgba(15, 23, 42, 0.06);
            overflow: hidden;
        }

        .items-panel-header {
            padding: 14px 20px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .items-panel-header h2 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
        }

        .items-panel-header span {
            font-size: 0.75rem;
            color: #64748b;
        }

        .table-scroll {
            width: 100%;
            overflow-x: auto;
        }

        .bill-table {
            width: 100%;
            min-width: 1200px;
            border-collapse: collapse;
        }

        .bill-table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            background: #334155;
            color: #fff;
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 10px 8px;
            border: 1px solid #475569;
            white-space: nowrap;
            text-align: center;
        }

        .bill-table thead th.col-name { text-align: left; }

        .bill-table tbody td {
            padding: 8px 6px;
            border: 1px solid #e2e8f0;
            font-size: 0.78rem;
            vertical-align: middle;
            text-align: center;
        }

        .bill-table tbody td.col-name {
            text-align: left;
            font-weight: 600;
            color: #0f172a;
            max-width: 200px;
            word-break: break-word;
        }

        .bill-table tbody tr:nth-child(even) { background: #f8fafc; }
        .bill-table tbody tr:hover { background: #eff6ff; }

        .bill-table input[type="number"],
        .bill-table input[type="date"],
        .bill-table input[type="text"] {
            width: 100%;
            min-width: 70px;
            max-width: 110px;
            height: 32px;
            padding: 0 6px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 0.78rem;
            font-weight: 600;
            color: #0f172a;
            text-align: center;
        }

        .bill-table input[type="date"] { max-width: 140px; }

        .bill-table input:focus {
            outline: none;
            border-color: #0f766e;
            box-shadow: 0 0 0 2px rgba(15, 118, 110, 0.12);
        }

        .unit-hint {
            display: block;
            font-size: 0.65rem;
            color: #94a3b8;
            margin-top: 3px;
            font-weight: 500;
        }

        .price-hint {
            display: block;
            font-size: 0.65rem;
            margin-top: 3px;
            font-weight: 600;
        }

        .price-hint.purchase { color: #dc2626; }
        .price-hint.sale { color: #2563eb; }

        .row-num {
            font-weight: 700;
            color: #64748b;
            font-size: 0.75rem;
        }

        .col-total {
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .row-actions {
            display: flex;
            gap: 4px;
            justify-content: center;
            align-items: center;
        }

        .btn-upd {
            height: 30px;
            padding: 0 10px;
            background: #0f766e;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-upd:hover { background: #0d9488; }

        .btn-del {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            background: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-del:hover { background: #fee2e2; color: #dc2626; }

        .low-sale-price-row { background: #fef2f2 !important; }
        .low-sale-price-row td { background: #fef2f2 !important; }
        .low-sale-price-row:hover td { background: #fee2e2 !important; }

        /* â”€â”€ Summary â”€â”€ */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
            padding: 16px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .summary-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 14px;
        }

        .summary-card.net {
            background: linear-gradient(135deg, #0f766e, #0d9488);
            border-color: transparent;
        }

        .summary-label {
            display: block;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .summary-card.net .summary-label { color: rgba(255,255,255,0.75); }

        .summary-value {
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
            font-variant-numeric: tabular-nums;
        }

        .summary-card.net .summary-value { color: #fff; font-size: 1.1rem; }

        .summary-sub {
            font-size: 0.72rem;
            color: #64748b;
            margin-top: 2px;
        }

        /* â”€â”€ Pagination â”€â”€ */
        .pagination-wrap {
            padding: 14px 20px;
            display: flex;
            justify-content: center;
        }

        .pagination-wrap nav { display: flex; justify-content: center; }

        .pagination-wrap .pagination {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .pagination-wrap .page-item .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #fff;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
        }

        .pagination-wrap .page-item.active .page-link {
            background: #0f766e;
            border-color: #0f766e;
            color: #fff;
        }

        .pagination-wrap .page-item.disabled .page-link {
            background: #f1f5f9;
            color: #94a3b8;
        }

        .no-print {}

        @media print {
            .no-print { display: none !important; }
            body { background: #fff; padding: 0; }
            .add-panel, .page-header-actions { display: none; }
        }

        @media (max-width: 767px) {
            .form-grid-row2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
            .btn-add { width: 100%; margin-top: 4px; }
        }
    </style>
</head>

<body>

<div class="wrapper">

    {{-- Header --}}
    <div class="page-header">
        <div class="page-header-text">
            <h1>{{ $grn->store->store_name ?? '' }} â€” Bill #{{ $id }}</h1>
            <p>Add &amp; update purchase bill items</p>
        </div>
        <div class="page-header-actions no-print">
            <a href="{{ route('settings.home') }}" class="btn-nav btn-nav-primary">Dashboard</a>
            <a href="{{ route('pos.grn_request') }}" class="btn-nav btn-nav-ghost">Back to Bills</a>
        </div>
    </div>

    {{-- Add Item Form --}}
    <div class="add-panel no-print">
        <div class="add-panel-header">
            <h2>Add New Item</h2>
            <span>Search product, enter quantity &amp; price, then add</span>
        </div>
        <div class="add-panel-body">
            <form method="post" action="{{ route('pos.add_item_to_bill') }}">
                @csrf
                <input type="hidden" id="GRNID" name="GRNID" value="{{ $id }}">
                <input type="hidden" id="store_id" name="store_id" value="{{ $grn->store_id }}">
                <input type="hidden" required name="UnitPrice" readonly id="UnitPrice">
                <input type="hidden" required name="pack_size" readonly id="pack_size">
                <input type="hidden" value="0" required name="discount" id="discount">
                <input type="hidden" value="0" required name="gst_tax" id="gst_tax">
                <input type="hidden" value="0" required name="advance_tax" id="advance_tax">

                <div class="form-grid">
                    <div class="field-group">
                        <label>
                            Product
                            <span class="avail-badge" id="label_avaliable_qty"></span>
                        </label>
                        @error('item_exist')
                        <div class="field-error">{{ $message }}</div>
                        @enderror
                        <select required class="form-select" id="product_id" name="ProductID">
                            <option value="">Select Product...</option>
                        </select>
                    </div>

                    <div class="form-grid-row2">
                        <div class="field-group">
                            <label>Pack Qty</label>
                            <input type="number" required id="pack_qty" class="form-control" min="1">
                            <div class="field-hint">PS = <span class="pack_size_text">â€”</span></div>
                        </div>
                        <div class="field-group">
                            <label>Total Units</label>
                            <input type="text" required name="Quantity" readonly id="Quantity" class="form-control">
                        </div>
                        <div class="field-group">
                            <label>Pack Price</label>
                            <input type="text" required name="pack_price" id="pack_price" class="form-control">
                        </div>
                        <div class="field-group">
                            <label>Batch No.</label>
                            <input type="text" required name="batch_no" id="batch_no" value="opening-001" class="form-control" placeholder="Batch No">
                        </div>
                        <div class="field-group">
                            <label>Expiry Date</label>
                            <input type="date" value="{{ date('Y-m-d', strtotime('+8 months')) }}" required name="expiry_date" id="expiry_date" class="form-control">
                        </div>
                        <div class="field-group">
                            <label>&nbsp;</label>
                            <button class="btn-add" type="submit">+ Add Item</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- Bill Items Table --}}
    @php
        $gstTotalAmount = 0;
        $advanceTaxTotalAmount = 0;
        $grantTotalAmount = 0;
        $billDiscount = $grn->Discount ?? 0;
        $grantPerItemTotalDiscount = 0;
    @endphp

    <div class="items-panel">
        <div class="items-panel-header">
            <h2>Bill Items</h2>
            <span>{{ $purchase->total() }} item(s) â€” Page {{ $purchase->currentPage() }} of {{ $purchase->lastPage() }}</span>
        </div>

        <div class="table-scroll">
            <table class="bill-table">
                <thead>
                    <tr>
                        <th style="width:40px">#</th>
                        <th class="col-name" style="width:16%">Product Name</th>
                        <th>Pack Qty</th>
                        <th>Units</th>
                        <th>Pack Price</th>
                        <th>Sale Price</th>
                        <th>Total</th>
                        <th>GST</th>
                        <th>Adv.Tax</th>
                        <th>Disc %</th>
                        <th>Adv.Tax%</th>
                        <th>GST%</th>
                        <th>Expiry</th>
                        <th style="width:90px">Action</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($purchase as $key => $item)
                    @php
                        $gstTotalAmount += $item->gst_tax_amount;
                        $qty = $item->Quantity / $item->pack_size;
                        $totalAmount = $item->Quantity * $item->UnitPrice;
                        $grantTotalAmount += $totalAmount;
                        $advanceTaxTotalAmount += $item->advance_tax_amount;
                        $item_dicount = ($item->discount) / 100;
                        $per_item_discount = ($totalAmount) * $item_dicount;
                        $grantPerItemTotalDiscount += $per_item_discount;
                        $rowClass = '';
                        $currentSalePrice = $item->products?->SalePrice ?? 0;
                        if ($currentSalePrice > 0 && $currentSalePrice < $item->pack_price) {
                            $rowClass = 'low-sale-price-row';
                        }
                    @endphp
                    <tr class="{{ $rowClass }}">
                        <form method="post" action="{{ route('pos.update_grn') }}">
                            @csrf
                            <input type="hidden" name="page" value="{{ $_GET['page'] ?? 1 }}">
                            <input type="hidden" name="GRNID" value="{{ $id }}">
                            <td><span class="row-num">{{ $key + 1 }}</span></td>
                            <td class="col-name">
                                <input type="hidden" name="GDID[]" value="{{ $item->GDID }}">
                                <input type="hidden" name="pack_size[]" value="{{ $item->pack_size }}">
                                {{ $item->products?->ProductName ?? '' }}
                            </td>
                            <td>
                                <input type="number" id="bill_item_{{ $item->GDID }}" onchange="handleChange(this, {{ $item->pack_size }})" name="pack_qty[]" value="{{ ceil($qty) }}">
                                <span class="unit-hint">{{ number_format($qty, 2) }} &times; {{ $item->pack_size }}</span>
                            </td>
                            <td>
                                <input type="number" name="Quantity[]" value="{{ $item->Quantity }}">
                            </td>
                            <td>
                                <input type="number" step="0.01" name="pack_price[]" data-pack-price="{{ $item->pack_price }}" class="pack_price_input" value="{{ $item->pack_price }}">
                                <span class="price-hint purchase">U.P: {{ $item->UnitPrice }}</span>
                            </td>
                            <td>
                                <input type="hidden" name="ProductID[]" value="{{ $item->ProductID }}">
                                <input type="number" step="0.01" name="sale_price[]" class="sale_price_input" data-gdid="{{ $item->GDID }}" value="{{ $item->products?->SalePrice ?? 0 }}">
                                <span class="price-hint sale">U.S: {{ $item->products?->unit_sale_price ?? 0 }}</span>
                            </td>
                            <td class="col-total">{{ $totalAmount }}</td>
                            <td>{{ $item->gst_tax_amount }}</td>
                            <td>{{ $item->advance_tax_amount }}</td>
                            <td><input type="number" step="0.01" name="discount[]" value="{{ $item->discount ?? '0' }}">%</td>
                            <td><input type="number" step="0.01" name="advance_tax[]" value="{{ $item->advance_tax }}"></td>
                            <td><input type="number" name="gst_tax[]" step="0.01" value="{{ $item->gst_tax }}"></td>
                            <td><input name="expiry_date[]" type="date" value="{{ ($item->expiry_date) ? date('Y-m-d', strtotime($item->expiry_date)) : '' }}"></td>
                            <td>
                                <div class="row-actions">
                                    <button type="submit" class="btn-upd">Update</button>
                                    <a class="btn-del delete_item" data_id="{{ $item->GDID }}" href="javascript:void(0)" title="Remove">&#10005;</a>
                                </div>
                            </td>
                        </form>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        @php $netAmount = ($grantTotalAmount + $gstTotalAmount + $advanceTaxTotalAmount) - ($grantPerItemTotalDiscount + $billDiscount); @endphp

        <div class="summary-grid">
            <div class="summary-card">
                <span class="summary-label">Gross Amount</span>
                <span class="summary-value">{{ number_format($grantTotalAmount, 2) }}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">GST</span>
                <span class="summary-value">{{ number_format($gstTotalAmount, 2) }}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Advance Tax</span>
                <span class="summary-value">{{ number_format($advanceTaxTotalAmount, 2) }}</span>
            </div>
            <div class="summary-card">
                <span class="summary-label">Discounts</span>
                <span class="summary-value">{{ number_format($grantPerItemTotalDiscount + $billDiscount, 2) }}</span>
                <div class="summary-sub">Bill: {{ number_format($billDiscount, 2) }} &nbsp;|&nbsp; Items: {{ number_format($grantPerItemTotalDiscount, 2) }}</div>
            </div>
            <div class="summary-card net">
                <span class="summary-label">Net Amount</span>
                <span class="summary-value">{{ number_format($netAmount, 2) }}</span>
            </div>
        </div>

        @if($purchase->hasPages())
        <div class="pagination-wrap no-print">
            {{ $purchase->links() }}
        </div>
        @endif
    </div>

</div>

<script src="{{ asset('assets/js/jquery-3.5.1.min.js') }}"></script>
<script src="{{ asset('assets/js/select2.min.js') }}"></script>
<script>
    var localBillItemProducts = @json($productsForSelect ?? []);
    var billItemProductSearchUrl = "{{ url('search-bill-item-products') }}";
    var billItemStoreId = {{ (int) ($billStoreId ?? ($grn->store_id ?? 0)) }};

    function formatQtyWithPacksJS(qty, packSize) {
        qty = parseInt(qty || 0, 10);
        packSize = parseInt(packSize || 0, 10);

        if (!qty || qty <= 0) {
            return "0";
        }
        if (!packSize || packSize <= 0) {
            return qty + " Unit";
        }

        var packs = Math.floor(qty / packSize);
        var units = qty % packSize;

        var parts = [];
        if (packs > 0) {
            parts.push(packs + " Pack");
        }
        if (units > 0) {
            parts.push(units + " Unit");
        }
        return parts.join(", ");
    }

    function getProductNameFromOptionText(text) {
        return (text || '').split('|')[0].trim();
    }

    function productSelect2Matcher(params, data) {
        if ($.trim(params.term) === '') {
            return data;
        }

        if (typeof data.text === 'undefined') {
            return null;
        }

        var term = params.term.toUpperCase().trim();
        var fullText = data.text.toUpperCase();
        var productName = getProductNameFromOptionText(data.text).toUpperCase();

        if (productName.indexOf(term) === 0 || fullText.indexOf(term) > -1) {
            return data;
        }

        return null;
    }

    function productSelect2Sorter(results) {
        var searchField = document.querySelector('.select2-container--open .select2-search__field');
        var term = searchField ? searchField.value.toUpperCase().trim() : '';

        if (!term || !results || !results.length) {
            return results;
        }

        var prefixMatches = [];
        var otherMatches = [];

        results.forEach(function (item) {
            var productName = getProductNameFromOptionText(item.text).toUpperCase();
            if (productName.indexOf(term) === 0) {
                prefixMatches.push(item);
            } else {
                otherMatches.push(item);
            }
        });

        if (prefixMatches.length === 0) {
            return results;
        }

        prefixMatches.sort(function (a, b) {
            return a.text.localeCompare(b.text);
        });
        otherMatches.sort(function (a, b) {
            return a.text.localeCompare(b.text);
        });

        return prefixMatches.concat(otherMatches);
    }

    function applyProductDataToOption($select, data) {
        if (!data || !data.id) {
            return;
        }

        var $opt = $select.find('option[value="' + data.id + '"]');
        if (!$opt.length) {
            $opt = $('<option></option>').val(data.id).text(data.text);
            $select.append($opt);
        }

        $opt.attr('data-purchasePrice', data.purchasePrice);
        $opt.attr('data-salePrice', data.salePrice);
        $opt.attr('data-taxPercentage', data.taxPercentage);
        $opt.attr('data-pack_price', data.pack_price);
        $opt.attr('data-avaliable_qty', data.avaliable_qty);
        $opt.attr('data-packsize', data.packsize);
    }

    function getSelectedProductData() {
        var selected = $('#product_id').select2('data');
        if (selected && selected.length && selected[0].purchasePrice !== undefined) {
            return selected[0];
        }

        var $opt = $('#product_id option:selected');
        return {
            purchasePrice: $opt.attr('data-purchaseprice'),
            salePrice: $opt.attr('data-saleprice'),
            taxPercentage: $opt.attr('data-taxpercentage'),
            pack_price: $opt.attr('data-pack_price'),
            avaliable_qty: $opt.attr('data-avaliable_qty'),
            packsize: $opt.attr('data-packsize'),
            text: $opt.text()
        };
    }

    function filterLocalBillItemProducts(term) {
        term = (term || '').toUpperCase().trim();
        if (!term) {
            return localBillItemProducts.slice();
        }

        return localBillItemProducts.filter(function (item) {
            var fullText = (item.text || '').toUpperCase();
            var productName = getProductNameFromOptionText(item.text).toUpperCase();
            return productName.indexOf(term) === 0 || fullText.indexOf(term) > -1;
        });
    }

    function sortBillItemProducts(results, term) {
        term = (term || '').toUpperCase().trim();
        if (!term || !results || !results.length) {
            return results;
        }

        var prefixMatches = [];
        var otherMatches = [];

        results.forEach(function (item) {
            var productName = getProductNameFromOptionText(item.text).toUpperCase();
            if (productName.indexOf(term) === 0) {
                prefixMatches.push(item);
            } else {
                otherMatches.push(item);
            }
        });

        prefixMatches.sort(function (a, b) { return a.text.localeCompare(b.text); });
        otherMatches.sort(function (a, b) { return a.text.localeCompare(b.text); });

        return prefixMatches.concat(otherMatches);
    }

    function populateProductFieldsFromSelection() {
        var data = getSelectedProductData();
        if (!data || !data.packsize) {
            return;
        }

        pack_size = data.packsize;
        unit_price = data.purchasePrice;
        pack_price = data.pack_price;
        avaliable_qty = data.avaliable_qty;
        var salePrice = parseFloat(data.salePrice);
        taxPercentage = data.taxPercentage;

        $(".pack_size_text").text(pack_size);
        $("#pack_price").val(pack_price);
        $("#UnitPrice").val(unit_price);
        $("#pack_size").val(pack_size);

        var packText = formatQtyWithPacksJS(avaliable_qty, pack_size);
        $("#label_avaliable_qty").text("Avaliable Qty:" + avaliable_qty + " (" + packText + ")");

        if (salePrice > 0 && salePrice < parseFloat(pack_price)) {
            alert("âš ï¸ WARNING: Sale Price (" + salePrice + ") is less than Pack Price (" + pack_price + ").\n\nPlease update the Sale Price immediately after adding this item!");
        }
    }

    $("#product_id").select2({
        placeholder: 'Select Product...',
        allowClear: true,
        width: '100%',
        minimumInputLength: 0,
        matcher: productSelect2Matcher,
        ajax: {
            delay: 300,
            transport: function (params, success, failure) {
                var term = (params.data.q || '').trim();
                var page = params.data.page || 1;

                if (page === 1 && term === '') {
                    var localResults = sortBillItemProducts(filterLocalBillItemProducts(term), term);
                    if (localResults.length > 0) {
                        success({
                            results: localResults,
                            pagination: { more: false }
                        });
                        return;
                    }
                }

                $.ajax({
                    url: billItemProductSearchUrl,
                    dataType: 'json',
                    data: { q: term, page: page, store_id: billItemStoreId }
                }).done(success).fail(function (xhr) {
                    console.error('Product search failed', xhr.status, xhr.responseText);
                    failure();
                });
            },
            data: function (params) {
                return {
                    q: params.term,
                    page: params.page || 1,
                    store_id: billItemStoreId
                };
            },
            processResults: function (data, params) {
                var term = (params.term || '').trim();
                return {
                    results: sortBillItemProducts(data.results || [], term),
                    pagination: data.pagination || { more: false }
                };
            }
        }
    });

    $('#product_id').on('select2:select', function (e) {
        applyProductDataToOption($(this), e.params.data);
        populateProductFieldsFromSelection();
    });

    setTimeout(function () {
        // $("#product_id").select2('open');
    },500);

    var edited_field = "{{$_GET['edit_id'] ?? ''}}";
    if(edited_field == ''){
        $("#product_id").select2('open');
    }else{
        $("#bill_item_"+edited_field).focus();
    }

    $(document).on("keyup", "#pack_qty", function() {
        var pack_qty = $(this).val();

        var totalqty = (pack_qty) * (pack_size);
        $("#Quantity").val(totalqty);

    });

    $(document).on("blur", "#pack_qty", function() {
        $("#pack_price").focus();

    });

    $(document).on("blur", "#pack_price", function() {
        var packPrice = parseFloat($(this).val());
        var salePrice = parseFloat(getSelectedProductData().salePrice);
        
        // Check if sale price exists and is less than the new pack price
        if (salePrice > 0 && salePrice < packPrice) {
            alert("âš ï¸ WARNING: Current Sale Price (" + salePrice + ") is less than Pack Price (" + packPrice + ").\n\nPlease update the Sale Price immediately after adding this item!");
        }
        
        $("#batch_no").focus();
    });
    $(document).on("change", "#product_id", function() {
        populateProductFieldsFromSelection();
    });
    $('.delete_item').on('click', function () {
        var id = $(this).attr("data_id");
        if (confirm('Do you want to proceed?')) {
            var url = "{{ route('pos.delete_item_from_bill') }}/"+id;
            window.location = url;
        } else {

        }
    });

    function handleChange(e, pack_size) {
        const nextInput = e.closest('td').nextElementSibling.querySelector('input');

        if (nextInput) {
            nextInput.value = e.value * pack_size;
        }


    }

    // Validate sale price on blur
    $(document).on("blur", ".sale_price_input", function() {
        var salePrice = parseFloat($(this).val());
        var packPriceInput = $(this).closest('tr').find('.pack_price_input');
        var packPrice = parseFloat(packPriceInput.val());
        var currentRow = $(this).closest('tr');
        
        // Update row highlighting
        if (salePrice < packPrice) {
            currentRow.addClass('low-sale-price-row');
            alert("Sale Price cannot be less than Pack Price (" + packPrice + ")");
            $(this).val(packPrice);
            $(this).focus();
            return false;
        } else {
            currentRow.removeClass('low-sale-price-row');
        }
    });

    // Also update highlighting when pack price changes
    $(document).on("blur", ".pack_price_input", function() {
        var packPrice = parseFloat($(this).val());
        var salePriceInput = $(this).closest('tr').find('.sale_price_input');
        var salePrice = parseFloat(salePriceInput.val());
        var currentRow = $(this).closest('tr');
        
        // Update row highlighting
        if (salePrice > 0 && salePrice < packPrice) {
            currentRow.addClass('low-sale-price-row');
        } else {
            currentRow.removeClass('low-sale-price-row');
        }
    });

    // Validate sale price before form submission
    $(document).on("submit", "form", function(e) {
        var isValid = true;
        var currentForm = $(this);
        
        // Check if this is the add_item_to_bill form
        if (currentForm.attr('action').includes('add_item_to_bill')) {
            var packPrice = parseFloat($("#pack_price").val());
            var selectedProduct = getSelectedProductData();
            var salePrice = parseFloat(selectedProduct.salePrice);
            var productName = selectedProduct.text || $('#product_id option:selected').text();
            
            if (salePrice > 0 && salePrice < packPrice) {
                if (!confirm("âš ï¸ WARNING: Sale Price (" + salePrice + ") is LESS than Pack Price (" + packPrice + ") for:\n" + productName + "\n\nPlease remember to update the Sale Price immediately!\n\nDo you want to continue adding this item?")) {
                    e.preventDefault();
                    return false;
                }
            }
        }
        
        // Only validate if this form contains sale price inputs (update form)
        if (currentForm.find('.sale_price_input').length > 0) {
            currentForm.find('.sale_price_input').each(function() {
                var salePrice = parseFloat($(this).val());
                var packPriceInput = $(this).closest('tr').find('.pack_price_input');
                var packPrice = parseFloat(packPriceInput.val());
                
                if (salePrice < packPrice) {
                    alert("Sale Price cannot be less than Pack Price (" + packPrice + "). Please check all sale prices.");
                    $(this).focus();
                    isValid = false;
                    return false;
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                return false;
            }
        }
    });
</script>
</body>

</html>
