<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy Audit</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $jq = public_path('assets/vendor/libs/jquery/jquery.js');
        $s2c = public_path('assets/vendor/libs/select2/select2.css');
        $s2j = public_path('assets/vendor/libs/select2/select2.js');
        $bs = public_path('assets/css/bootstrap.min.css');
    @endphp
    <script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}?v={{ @filemtime($jq) }}"></script>
    <link rel="stylesheet" href="{{ asset('assets/vendor/libs/select2/select2.css') }}?v={{ @filemtime($s2c) }}" />
    <link href="{{ asset('assets/css/bootstrap.min.css') }}?v={{ @filemtime($bs) }}" rel="stylesheet" type="text/css">
    <script src="{{ asset('assets/vendor/libs/select2/select2.js') }}?v={{ @filemtime($s2j) }}"></script>

    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f9f9f9;
            color: #333;
        }

        strong,
        p {
            font-size: 10px;
            margin: 0;
            font-weight: 600;
            line-height: 1.2;
        }

        table {
            border-collapse: collapse;
        }

        table th,
        td {
            padding: 0 3px;
            border: 1px solid #000;
            font-size: 10px;
        }

        table th {
            background-color: #B2BBC3;
            font-weight: 600;
            padding: 3px;
        }

        tr.audit-letter td {
            background: #1f3b4d;
            color: #fff;
            font-size: 16px !important;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 6px 8px !important;
        }

        .text-blue{
            color: rgb(0, 151, 211);
        }

        .text-red {
            color: rgb(231, 12, 12);
        }
        body{
            padding: 10px 20px;
            background-color: #fff;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0px auto;
            /* padding: 10px 20px; */
            background: #fff;
            /* border: 1px solid #ddd; */
            border-radius: 5px;
        }

        header {
            display: flex;
            justify-content: space-between;
            padding: 0px 0px;
            padding-bottom: 0px;
            width: 100%;

        }

        .company-details {
            width: 50%;
        }

        .header-right{
            width: 50%;
        }
        .header-right table{
            margin-left: auto;
        }

        .company-details h1 {
            margin: 0;
            font-size: 20px;
            color: #333;
            font-weight: 500;
            line-height: 1;
            margin-bottom: 3px;
        }

        .company-details p {
            margin: 0;
            font-weight: 600;
            text-transform: uppercase;
        }

        .logo img {
            max-width: 80px;
            margin-bottom: 10px;
        }

        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            margin-bottom: 10px;
        }
        .invoice-details>div{
            width: 50%;
        }


        .to-details h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
            line-height: 1;
            margin-bottom: 3px;
        }

        .to-details p {
            margin: 0;

        }


        .invoice-meta table tbody tr td:first-child {
            background-color: #B2BBC3;
            min-width: 120px;
            font-weight: 600;
        }


        .text-center {
            text-align: center !important;
        }

        .items table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .items table th,
        .items table td {
            text-align: left;
            font-size: 10px;
        }

        .items table th {}

        .items table td {
            padding: 2px 3px;

        }



        .totals {
            display: flex;
            justify-content: end;
        }

        .totals table strong {
            font-size: 10px !important;
        }

        .totals table td:first-child {
            background-color: #B2BBC3;
        }

        .totals table td:last-child {
            width: 110px;
            font-weight: 600;
        }

        .totals-row {
            margin: 5px 0;
        }

        .total-balance {
            font-size: 18px;
            color: #d00;
        }

        footer {
            text-align: center;
            margin-top: 20px;
            font-size: 10px;
            color: #666;
        }
        .select2-results__option:hover {
            background-color: green !important;
            color: white !important;
        }

        /* Change selected item background */
        .select2-results__option--highlighted {
            background-color: darkgreen !important;
            color: white !important;
        }

        .select2-container--default .select2-selection--single:hover {
            border-color: green !important;
        }
        .select2-container--default .select2-selection--single {
            border: 1px solid #ccc !important; /* Adjust color as needed */
            border-radius: 4px; /* Optional: Adjust for rounded corners */
            padding: 4px; /* Optional: Adjust spacing */
        }
    </style>
</head>

<body>
<div class="invoice-container">
    <header>
        <div class="company-details">
            <h1 style="text-align: center;margin-left: 50%;width: 100%;">Pharmacy Audit</h1>
            <a class="btn btn-primary" href="{{route('pos.pharmacy_audit')}}">Back</a>
            <form method="post" action="{{ route('pos.import_missing_products_to_audit', [$audit_id]) }}" style="display:inline-block;margin-left:8px;" onsubmit="return confirm('Add every product with stock that is not in this audit? Physical quantity will be 0. Live stock will not change.');">
                @csrf
                <button type="submit" class="btn btn-warning">Add unaudited products (qty &gt; 0)</button>
            </form>
            @if(session('success'))
                <p style="margin-top:8px;font-size:12px;color:#0a5;">{{ session('success') }}</p>
            @endif
            @if(session('error'))
                <p style="margin-top:8px;font-size:12px;color:#c00;">{{ session('error') }}</p>
            @endif
            @if((int) $audit->status === 1)
                <p style="margin-top:8px;font-size:12px;color:#0a5;">
                    Approved audit history — System Qty is stock <strong>before</strong> approve;
                    Avaliable in Pharmacy is the audited count (pharmacy state after approve).
                </p>
            @endif

        </div>

        <div class="invoice-meta header-right">


        </div>
    </header>



    <section class="items">
        @if($audit->status == 0)
        <table>
            <tr>
                <form method="post" action="{{ route('pos.add_product_to_audit') }}">
                    @csrf
                <td style="width: 50%">
                    <input type="hidden" name="audit_id" value="{{$audit_id}}">
                    <label style="font-weight: bold">Product Name</label>
                    <select id="product_name" class="form-select" name="product_id" data-audit-id="{{ $audit_id }}" data-search-url="{{ route('pos.search_pharmacy_audit_products') }}">
                        <option value="">Select Product</option>
                        @foreach($data as $key => $value)
                            <option value="{{$value->ProductID}}">{{$value->ProductName}} - {{$value->generic_name->name ?? ''}}</option>
                        @endforeach
                    </select>
                </td>
                <td style="width: 25%">
                    <label style="font-weight: bold">Physical Avaliable Qty</label>
                    <input type="number" style="height: 30px !important;" class="form-control" name="phy_avaliable_quantity" value="">
                </td>
                <td style="width: 25%">
                    <button type="submit" class="btn btn-success">Add Item</button>
                </td>
                </form>
            </tr>
        </table>
        @endif


        <table id="audit-items-table" style="margin-top: 5px; width: 100% !important;" data-update-url="{{ route('pos.update_audit') }}">
            <thead>
            <tr>
                <th style="width: 5%;">S.N</th>
                <th style="width:20% !important;">Product Name</th>
                <th style="width:10%; ">Generic Name</th>
                <th style="width: 12%;" title="System stock at audit time (before approve)">Avaliable Quantity</th>
                <th style="width: 12%;" title="Physical count entered in this audit (= pharmacy stock after approve)">Avaliable in Pharmacy</th>
                <th style="width: 8%;">Defficency</th>
                <th style="width: 10%;"></th>

            </tr>
            </thead>
            <tbody>
            @php
                $sn = 0;
                $groupedItems = $items->groupBy(function ($item) {
                    $name = trim((string) optional($item->product)->ProductName);
                    $letter = $name === '' ? '#' : mb_strtoupper(mb_substr($name, 0, 1));
                    return preg_match('/^[A-Z]$/', $letter) ? $letter : '#';
                });
                $letters = $groupedItems->keys()->sort()->values();
                if ($letters->contains('#')) {
                    $letters = $letters->reject(function ($letter) {
                        return $letter === '#';
                    })->values()->push('#');
                }
            @endphp
            @foreach($letters as $letter)
                <tr class="audit-letter">
                    <td colspan="7">{{ $letter }}</td>
                </tr>
            @foreach($groupedItems[$letter] as $value)
                @php
                    $sn++;
                    $systemQty = (float) $value->avaliable_quantity;
                    $phyQty = (float) ($value->phy_avaliable_quantity ?? 0);
                    $diffQty = isset($value->diffrence) ? (float) $value->diffrence : ($phyQty - $systemQty);
                    $diffColor = $diffQty < 0 ? 'color:#c00;' : ($diffQty > 0 ? 'color:#080;' : '');
                @endphp

                <tr data-line-id="{{ $value->id }}">
                        <td >{{ $sn }}</td>
                        <td>
                            {{$value->product->ProductName ?? ''}}
                        </td>
                        <td >{{$value->product->generic_name->name ?? ''}}</td>
                        <td class="js-system-qty">
                            {{ $systemQty }}
                        </td>
                        <td >
                            <input type="number"
                                   class="js-phy-qty"
                                   style="width: 70px"
                                   step="any"
                                   value="{{ $phyQty }}"
                                   data-id="{{ $value->id }}"
                                   data-saved="{{ $phyQty }}">
                            <span class="js-phy-state" style="font-size:10px;margin-left:4px;"></span>
                        </td>
                        <td >
                            <span class="js-diff" style="{{ $diffColor }}font-weight:600;">{{ $diffQty }}</span>
                        </td>
                        <td  >
                            @if($audit->status == 0)
                            <a class="btn btn-sm btn-danger js-delete-audit-item" href="{{route('pos.delete_product_from_audit',[$value->id])}}">x</a>
                            @endif
                        </td>
                </tr>
            @endforeach
            @endforeach

            </tbody>

        </table>
    </section>

    <script type="text/javascript">
        $(function () {
            var $product = $("#product_name");
            if (!$product.length) return;

            var searchUrl = $product.data('search-url');
            var auditId = $product.data('audit-id');

            function localOptions() {
                var local = [];
                $product.find('option').each(function () {
                    var val = $(this).attr('value');
                    if (!val) return;
                    local.push({ id: val, text: $(this).text() });
                });
                return local;
            }

            $product.select2({
                width: '100%',
                placeholder: 'Select Product / type to search all',
                allowClear: true,
                minimumInputLength: 0,
                ajax: {
                    url: searchUrl,
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term || '',
                            audit_id: auditId
                        };
                    },
                    transport: function (params, success, failure) {
                        var term = ((params.data && params.data.q) || '').toString().trim();
                        // First open / empty search => top 500 already in <option>
                        if (!term) {
                            success({ results: localOptions() });
                            return { abort: function () {} };
                        }
                        var request = $.ajax(params);
                        request.then(success);
                        request.fail(failure);
                        return request;
                    },
                    processResults: function (data) {
                        return { results: data.results || [] };
                    },
                    cache: false
                }
            });

            requestAnimationFrame(function () {
                setTimeout(function () { $product.select2('open'); }, 50);
            });
        });

        $(function () {
            var updateUrl = $('#audit-items-table').data('update-url');
            var token = $('meta[name="csrf-token"]').attr('content');
            if (!updateUrl) return;

            function paintDiff($row, diff) {
                var $diff = $row.find('.js-diff');
                $diff.text(diff);
                $diff.css('color', diff < 0 ? '#c00' : (diff > 0 ? '#080' : ''));
            }

            function savePhy($input) {
                var raw = $.trim(String($input.val()));
                if (raw === '') {
                    $input.val($input.data('saved'));
                    return;
                }

                var phy = parseFloat(raw);
                if (isNaN(phy)) {
                    $input.val($input.data('saved'));
                    return;
                }
                if (String(phy) === String($input.data('saved'))) {
                    return;
                }

                var seq = ($input.data('seq') || 0) + 1;
                $input.data('seq', seq);
                var $row = $input.closest('tr');
                var $state = $row.find('.js-phy-state');
                $state.css('color', '#666').text('Saving');

                $.ajax({
                    url: updateUrl,
                    method: 'POST',
                    dataType: 'json',
                    headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
                    data: {
                        _token: token,
                        id: $input.data('id'),
                        phy_avaliable_quantity: phy
                    }
                }).done(function (res) {
                    if ($input.data('seq') !== seq) return;
                    if (!res || !res.status) {
                        $state.css('color', '#c00').text('Not saved');
                        return;
                    }
                    $input.data('saved', res.phy_avaliable_quantity);
                    $input.val(res.phy_avaliable_quantity);
                    $row.find('.js-system-qty').text(res.avaliable_quantity);
                    paintDiff($row, res.diffrence);
                    $state.css('color', '#0a5').text('Saved');
                    setTimeout(function () {
                        if ($input.data('seq') === seq) $state.text('');
                    }, 1200);
                }).fail(function () {
                    if ($input.data('seq') !== seq) return;
                    $state.css('color', '#c00').text('Not saved');
                });
            }

            $(document).on('change', '.js-phy-qty', function () {
                savePhy($(this));
            });

            $(document).on('keydown', '.js-phy-qty', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    $(this).blur();
                }
            });
        });

        $(document).on('click', '.js-delete-audit-item', function (e) {
            e.preventDefault();
            var $btn = $(this);
            if ($btn.data('busy')) return;

            var $row = $btn.closest('tr');
            $btn.data('busy', 1).css('pointer-events', 'none');

            $.ajax({
                url: $btn.attr('href'),
                method: 'GET',
                dataType: 'json',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).done(function (res) {
                if (!res || !res.status) {
                    $btn.data('busy', 0).css('pointer-events', '').text('x');
                    return;
                }

                var $letter = $row.prevAll('tr.audit-letter').first();
                $row.remove();
                if ($letter.length) {
                    var $next = $letter.next();
                    if (!$next.length || $next.hasClass('audit-letter')) {
                        $letter.remove();
                    }
                }

                var sn = 0;
                $('#audit-items-table tbody tr').each(function () {
                    if ($(this).hasClass('audit-letter')) return;
                    sn++;
                    $(this).children('td').eq(0).text(sn);
                });
            }).fail(function () {
                $btn.data('busy', 0).css('pointer-events', '').text('x');
            });
        });
    </script>


</div>
</body>

</html>