<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GRN status</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <style>
        body { color: #111; }
        h1, h2, p { margin: 0; }
        h1 { font-size: 22px; }
        h2 { font-size: 16px; margin-top: 4px; }
        table { width: 100%; }
        th, td { font-size: 12px; padding: 4px 6px !important; }
        .no-print { margin: 12px 0; }
        .grn-head td { background: #eee; font-weight: 700; }
        @media print {
            .no-print { display: none; }
            th, td { font-size: 11px; }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="no-print">
        <button class="btn btn-success btn-sm" onclick="window.print()">Print</button>
    </div>

    <h1>{{ config('app.COMPANY_NAME') }}</h1>
    <h2>GRN status</h2>
    @if($grn_request)
        <p>Invoice: {{ $grn_request->InvoiceNo }}</p>
        <p>Date: {{ !empty($grn_request->Dated) ? date('d-m-Y', strtotime($grn_request->Dated)) : '—' }}</p>
        <p>Supplier: {{ $grn_request->supplier->Name ?? '—' }}</p>
        <p>Store: {{ $grn_request->store->store_name ?? '—' }}</p>
    @else
        <p>Supplier: {{ $suppliers->firstWhere('SCID', $supplier_id)->Name ?? 'All suppliers' }}</p>
        <p>Items: {{ $selected_products->pluck('ProductName')->implode(', ') ?: 'All items on the matching GRNs' }}</p>
        <p>From: {{ $from_date ? date('d-m-Y', strtotime($from_date)) : '—' }} · To: {{ $to_date ? date('d-m-Y', strtotime($to_date)) : '—' }}</p>
    @endif
    @if($overall !== '')
        <p>Status: {{ $overall }}</p>
    @endif
    @if($truncated)
        <p>Showing the latest 300 GRNs.</p>
    @endif

    @if($supplier_sales->isNotEmpty() || $product_sales->isNotEmpty())
        <h2 class="mt-3">Supplier sale</h2>
        @if($sale_by_date)
            <p>Sales from {{ $from_date ? date('d-m-Y', strtotime($from_date)) : 'the start' }} to {{ $to_date ? date('d-m-Y', strtotime($to_date)) : 'today' }} of this supplier’s purchased products.</p>
        @endif
        <table class="table table-bordered mt-2" style="max-width: 980px;">
            <thead>
            <tr>
                <th>Supplier</th>
                <th class="text-end">Sold qty</th>
                <th class="text-end">Sale amount</th>
                <th class="text-end">Cost of goods sold</th>
                <th class="text-end">Profit / Loss</th>
            </tr>
            </thead>
            <tbody>
            @foreach($supplier_sales as $supplierSale)
                @php $supplierProfit = round($supplierSale->sale_amount - $supplierSale->cogs, 2); @endphp
                <tr>
                    <td>{{ $supplierSale->supplier }}</td>
                    <td class="text-end">{{ number_format($supplierSale->sold, 2) }}</td>
                    <td class="text-end">{{ number_format($supplierSale->sale_amount, 2) }}</td>
                    <td class="text-end">{{ number_format($supplierSale->cogs, 2) }}</td>
                    <td class="text-end">
                        @if($supplierProfit < 0)
                            Loss: {{ number_format(abs($supplierProfit), 2) }}
                        @else
                            Profit: {{ number_format($supplierProfit, 2) }}
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
            <tfoot>
            @php $totalProfit = round($sale_total - $cogs_total, 2); @endphp
            <tr>
                <th>Total</th>
                <th class="text-end">{{ number_format($sold_total, 2) }}</th>
                <th class="text-end">{{ number_format($sale_total, 2) }}</th>
                <th class="text-end">{{ number_format($cogs_total, 2) }}</th>
                <th class="text-end">
                    @if($totalProfit < 0)
                        Loss: {{ number_format(abs($totalProfit), 2) }}
                    @else
                        Profit: {{ number_format($totalProfit, 2) }}
                    @endif
                </th>
            </tr>
            </tfoot>
        </table>

        <h2 class="mt-3">Products sold against the supplier</h2>
        <table class="table table-bordered mt-2">
            <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="text-end">Sold qty</th>
                <th class="text-end">Sale amount</th>
                <th class="text-end">Cost of goods sold</th>
                <th class="text-end">Profit / Loss</th>
            </tr>
            </thead>
            <tbody>
            @forelse($product_sales as $productSale)
                @php $productProfit = round($productSale->sale_amount - $productSale->cogs, 2); @endphp
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $productSale->product }}</td>
                    <td class="text-end">{{ number_format($productSale->sold, 2) }}</td>
                    <td class="text-end">{{ number_format($productSale->sale_amount, 2) }}</td>
                    <td class="text-end">{{ number_format($productSale->cogs, 2) }}</td>
                    <td class="text-end">
                        @if($productProfit < 0)
                            Loss: {{ number_format(abs($productProfit), 2) }}
                        @else
                            Profit: {{ number_format($productProfit, 2) }}
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">No products from these GRNs have been sold.</td>
                </tr>
            @endforelse
            </tbody>
            @if($product_sales->isNotEmpty())
                @php
                    $productSaleTotal = (float) $product_sales->sum('sale_amount');
                    $productCogsTotal = (float) $product_sales->sum('cogs');
                    $productProfitTotal = round($productSaleTotal - $productCogsTotal, 2);
                @endphp
                <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="text-end">{{ number_format($product_sales->sum('sold'), 2) }}</th>
                    <th class="text-end">{{ number_format($productSaleTotal, 2) }}</th>
                    <th class="text-end">{{ number_format($productCogsTotal, 2) }}</th>
                    <th class="text-end">
                        @if($productProfitTotal < 0)
                            Loss: {{ number_format(abs($productProfitTotal), 2) }}
                        @else
                            Profit: {{ number_format($productProfitTotal, 2) }}
                        @endif
                    </th>
                </tr>
                </tfoot>
            @endif
        </table>
    @endif

    <table class="table table-bordered mt-3">
        <thead>
        <tr>
            <th>#</th>
            <th>Purchase date</th>
            @if($filtered)
                <th>Supplier</th>
                <th>Invoice</th>
            @endif
            <th>Item</th>
            <th>Batch</th>
            <th class="text-end">Received</th>
            <th class="text-end">Sold qty</th>
            <th class="text-end">Sale price</th>
            <th class="text-end">Sale amount</th>
            <th class="text-end">Returned</th>
            <th class="text-end">Remaining</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        @php $sn = 0; $colspan = $filtered ? 13 : 11; @endphp
        @forelse($groups as $group)
            <tr class="grn-head">
                <td colspan="{{ $colspan }}">
                    {{ !empty($group->date) ? date('d-m-Y', strtotime($group->date)) : '—' }}
                    · {{ $group->supplier }}
                    · Invoice {{ $group->invoice }}
                    · {{ $group->store }}
                    · {{ $group->posted ? 'Approved' : 'Pending' }}
                </td>
            </tr>
            @foreach($group->lines as $line)
                @php $sn++; @endphp
                <tr>
                    <td>{{ $sn }}</td>
                    <td>{{ !empty($group->date) ? date('d-m-Y', strtotime($group->date)) : '—' }}</td>
                    @if($filtered)
                        <td>{{ $group->supplier }}</td>
                        <td>{{ $group->invoice }}</td>
                    @endif
                    <td>
                        {{ $line->product }}
                        @if($line->pack_size > 0)
                            (pack {{ rtrim(rtrim(number_format($line->pack_size, 2, '.', ''), '0'), '.') }})
                        @endif
                    </td>
                    <td>{{ $line->batch }}</td>
                    <td class="text-end">{{ number_format($line->received, 2) }}</td>
                    <td class="text-end">{{ number_format($line->sold, 2) }}</td>
                    <td class="text-end">
                        @if($line->sale_price_min !== null)
                            {{ number_format($line->sale_price_min, 2) }}
                            @if(abs($line->sale_price_min - $line->sale_price_max) > 0.001)
                                – {{ number_format($line->sale_price_max, 2) }}
                            @endif
                        @else
                            —
                        @endif
                    </td>
                    <td class="text-end">{{ number_format($line->sale_amount, 2) }}</td>
                    <td class="text-end">{{ number_format($line->returned, 2) }}</td>
                    <td class="text-end">{{ number_format($line->remaining, 2) }}</td>
                    <td>{{ $line->status }}</td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="{{ $colspan }}">No GRN contains the selected items.</td>
            </tr>
        @endforelse
        </tbody>
        @if($groups->isNotEmpty())
            <tfoot>
            <tr>
                <th colspan="{{ $filtered ? 6 : 4 }}">Total</th>
                <th class="text-end">{{ number_format($received_total, 2) }}</th>
                <th class="text-end">{{ number_format($sold_total, 2) }}</th>
                <th></th>
                <th class="text-end">{{ number_format($sale_total, 2) }}</th>
                <th class="text-end">{{ number_format($returned_total, 2) }}</th>
                <th class="text-end">{{ number_format($remaining_total, 2) }}</th>
                <th></th>
            </tr>
            </tfoot>
        @endif
    </table>
</div>
</body>
</html>
