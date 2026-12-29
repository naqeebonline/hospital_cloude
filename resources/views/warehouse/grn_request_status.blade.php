@extends('layouts.'.config('settings.active_layout'))
@php
    $app_id = config('settings.app_id');
    $printParams = array_filter([
        'supplier_id' => $supplier_id ?: null,
        'product_ids' => $product_ids ?: null,
        'from_date' => $from_date ?: null,
        'to_date' => $to_date ?: null,
    ]);
    $printUrl = $filtered
        ? route('pos.print_grn_request_status') . ($printParams ? '?' . http_build_query($printParams) : '')
        : route('pos.print_grn_request_status', optional($grn_request)->GRNID);
@endphp

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">
                            @if($grn_request)
                                GRN status — Invoice {{ $grn_request->InvoiceNo }}
                            @else
                                GRN item status
                            @endif
                        </h5>
                        @if($grn_request)
                            <div>
                                {{ $grn_request->supplier->Name ?? '' }}
                                @if(!empty($grn_request->Dated))
                                    · {{ date('d-m-Y', strtotime($grn_request->Dated)) }}
                                @endif
                                @if(!empty($grn_request->store))
                                    · {{ $grn_request->store->store_name }}
                                @endif
                            </div>
                        @else
                            <div class="text-muted">Latest GRN is shown first. Filter by supplier, items, or purchase dates.</div>
                        @endif
                    </div>
                    <div>
                        @if($groups->isNotEmpty())
                            <a class="btn btn-success" target="_blank" href="{{ $printUrl }}">Print</a>
                        @endif
                        <a class="btn btn-secondary" href="{{ route('pos.grn_request') }}">Back</a>
                    </div>
                </div>
                <div class="card-body">
                    <form method="get" action="{{ route('pos.grn_request_status') }}" class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label for="supplier_id" class="form-label">Supplier</label>
                            <select name="supplier_id" id="supplier_id" class="form-select">
                                <option value="">All suppliers</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->SCID }}" @selected((int) $supplier_id === (int) $supplier->SCID)>{{ $supplier->Name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="from_date" class="form-label">From date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control" value="{{ $from_date }}">
                        </div>
                        <div class="col-md-2">
                            <label for="to_date" class="form-label">To date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control" value="{{ $to_date }}">
                        </div>
                        <div class="col-md-5">
                            <label for="product_ids" class="form-label">Items</label>
                            <select name="product_ids[]" id="product_ids" class="form-select" multiple>
                                @foreach($selected_products as $product)
                                    <option value="{{ $product->ProductID }}" selected>{{ $product->ProductName }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Choose a supplier to list that supplier’s items. Type a name to search every item, with or without a supplier.</small>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Show</button>
                            <a class="btn btn-outline-secondary" href="{{ route('pos.grn_request_status') }}">Clear</a>
                        </div>
                    </form>

                    @if($overall !== '')
                        <div class="mb-3">
                            <strong>Status:</strong> {{ $overall }}
                            @if($grn_request && !$posted)
                                <span class="text-muted">This bill is not approved, so nothing has been received into stock yet.</span>
                            @endif
                            @if($truncated)
                                <span class="text-muted">Showing the latest 300 GRNs.</span>
                            @endif
                        </div>
                    @elseif(!$filtered)
                        <p class="text-muted">Select a supplier, items, or a from and to date, then click Show.</p>
                    @endif

                    @if(($filtered || $grn_request) && ($supplier_sales->isNotEmpty() || $product_sales->isNotEmpty()))
                        <h6 class="mb-2">Supplier sale</h6>
                        @if($sale_by_date)
                            <p class="text-muted">Sales from {{ $from_date ? date('d-m-Y', strtotime($from_date)) : 'the start' }} to {{ $to_date ? date('d-m-Y', strtotime($to_date)) : 'today' }} of this supplier’s purchased products.</p>
                        @endif
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered" style="max-width: 980px;">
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
                                                <span style="color:#c00;">Loss: {{ number_format(abs($supplierProfit), 2) }}</span>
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
                                            <span style="color:#c00;">Loss: {{ number_format(abs($totalProfit), 2) }}</span>
                                        @else
                                            Profit: {{ number_format($totalProfit, 2) }}
                                        @endif
                                    </th>
                                </tr>
                                </tfoot>
                            </table>
                        </div>

                        <h6 class="mb-2">Products sold against the supplier</h6>
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered table-striped">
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
                                                <span style="color:#c00;">Loss: {{ number_format(abs($productProfit), 2) }}</span>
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
                                                <span style="color:#c00;">Loss: {{ number_format(abs($productProfitTotal), 2) }}</span>
                                            @else
                                                Profit: {{ number_format($productProfitTotal, 2) }}
                                            @endif
                                        </th>
                                    </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    @endif

                    @if($filtered || $grn_request)
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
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
                                    <tr>
                                        <td colspan="{{ $colspan }}" style="background:#1f2937;color:#fff;font-weight:700;">
                                            {{ !empty($group->date) ? date('d-m-Y', strtotime($group->date)) : '—' }}
                                            · {{ $group->supplier }}
                                            · Invoice
                                            <a href="{{ route('pos.grn_request_status', $group->request_id) }}" style="color:#fff;text-decoration:underline;">{{ $group->invoice }}</a>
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
                                                <td>
                                                    <a href="{{ route('pos.grn_request_status', $group->request_id) }}">{{ $group->invoice }}</a>
                                                </td>
                                            @endif
                                            <td>
                                                {{ $line->product }}
                                                @if($line->pack_size > 0)
                                                    <span class="text-muted">(pack {{ rtrim(rtrim(number_format($line->pack_size, 2, '.', ''), '0'), '.') }})</span>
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
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('#supplier_id').select2({
                placeholder: 'All suppliers',
                allowClear: true,
                width: '100%'
            });

            function initProducts() {
                var $products = $('#product_ids');
                if ($products.data('select2')) {
                    $products.select2('destroy');
                }
                $products.select2({
                    placeholder: 'Search items',
                    allowClear: true,
                    width: '100%',
                    multiple: true,
                    minimumInputLength: 0,
                    ajax: {
                        url: '{{ route('pos.grn_status_products') }}',
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return {
                                q: params.term || '',
                                supplier_id: $('#supplier_id').val() || ''
                            };
                        },
                        processResults: function (data) {
                            return { results: data.results || [] };
                        }
                    },
                    language: {
                        noResults: function () {
                            return $('#supplier_id').val() ? 'No items for this supplier' : 'Type an item name';
                        }
                    }
                });
            }

            initProducts();
            $('#supplier_id').on('change', initProducts);
        });
    </script>
@endpush
