@if(empty($print))
@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp
@section('content')
@endif

<style>
    .inv-print { font-family: Arial, sans-serif; font-size: 11px; }
    .inv-print h2 { margin: 0 0 6px; font-size: 18px; }
    .inv-print table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .inv-print th, .inv-print td { border: 1px solid #444; padding: 3px 5px; }
    .inv-print th { background: #e9eef3; }
    .inv-print .num { text-align: right; }
    .inv-print .totals td { font-weight: 700; background: #f7f7f7; }
    @media print { .no-print { display: none !important; } }
</style>

<div class="@if(empty($print)) card @endif">
    <div class="@if(empty($print)) card-body @endif inv-print">
        <div class="no-print mb-3">
            <a href="{{ route('inventory_audit.index') }}" class="btn btn-sm btn-secondary">Back</a>
            <a href="{{ route('inventory_audit.print_live', ['store_id' => $selected_store_id]) }}" target="_blank" class="btn btn-sm btn-primary">Print</a>
            @if(empty($print))
            <form method="get" action="{{ route('inventory_audit.live') }}" class="d-inline-flex gap-2 ms-2">
                <select name="store_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All stores</option>
                    @foreach(($stores ?? []) as $s)
                        <option value="{{ $s->id }}" @selected((string)$selected_store_id === (string)$s->id)>{{ $s->store_name ?? ('Store '.$s->id) }}</option>
                    @endforeach
                </select>
            </form>
            @endif
        </div>

        <h2>Current Live Inventory Value</h2>
        <div>
            As of: {{ $as_of }} &nbsp;|&nbsp; Store: {{ $selected_store_id ?: 'All' }} &nbsp;|&nbsp;
            SKUs: {{ $totals['skus'] }} &nbsp;|&nbsp;
            <strong>Total Value: {{ number_format($totals['value'], 2) }}</strong>
            &nbsp;|&nbsp; Total Qty: {{ number_format($totals['qty'], 2) }}
        </div>
        <p class="small text-muted">Source: live GRN RemainingQuantity × UnitPrice (current system — not a historical date).</p>

        <table>
            <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Generic</th>
                <th class="num">Qty</th>
                <th class="num">Unit Cost</th>
                <th class="num">Value</th>
            </tr>
            </thead>
            <tbody>
            @foreach($rows as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->product_name }}</td>
                    <td>{{ $r->generic_name }}</td>
                    <td class="num">{{ number_format($r->qty, 2) }}</td>
                    <td class="num">{{ number_format($r->unit_cost, 4) }}</td>
                    <td class="num">{{ number_format($r->value, 2) }}</td>
                </tr>
            @endforeach
            <tr class="totals">
                <td colspan="3">TOTAL</td>
                <td class="num">{{ number_format($totals['qty'], 2) }}</td>
                <td></td>
                <td class="num">{{ number_format($totals['value'], 2) }}</td>
            </tr>
            </tbody>
        </table>
    </div>
</div>

@if(!empty($print))
<script>window.addEventListener('load', function () { window.print(); });</script>
@endif

@if(empty($print))
@endsection
@endif
