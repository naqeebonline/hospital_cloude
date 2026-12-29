@if(empty($print))
@extends('layouts.' . config('settings.active_layout'))
@section('content')
@endif
@php $app_id = config('settings.app_id') @endphp
<style>
    .inv-print { font-family: Arial, sans-serif; font-size: 10px; color: #222; }
    .inv-print h2 { margin: 0 0 6px; font-size: 17px; }
    .inv-print table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .inv-print th, .inv-print td { border: 1px solid #444; padding: 2px 4px; }
    .inv-print th { background: #e9eef3; }
    .inv-print .num { text-align: right; white-space: nowrap; }
    .inv-print .up { color: #0a7; font-weight: 700; background: #eafff4; }
    .inv-print .down { color: #c00; font-weight: 700; background: #ffecec; }
    .inv-print .totals td { font-weight: 700; background: #f7f7f7; }
    @media print { .no-print { display: none !important; } }
</style>

@php
    $displayRows = $rows;
    if (!empty($only_gaps)) {
        $displayRows = array_values(array_filter($rows, function ($r) {
            return abs($r['gap_qty']) > 0.0001;
        }));
    }
@endphp

<div class="@if(empty($print)) card @endif">
    <div class="@if(empty($print)) card-body @endif inv-print">
        <div class="no-print mb-2 d-flex gap-2 flex-wrap">
            <a href="{{ route('inventory_audit.index') }}" class="btn btn-sm btn-secondary">Back</a>
            <a href="{{ route('inventory_audit.print_audit_to_audit', ['from_audit_id' => $from->id, 'to_audit_id' => $to->id, 'only_gaps' => !empty($only_gaps) ? 1 : 0]) }}"
               target="_blank" class="btn btn-sm btn-primary">Print</a>
        </div>

        <h2>Audit-to-Audit Inventory Reconciliation</h2>
        <div>
            <strong>From:</strong> #{{ $from->audit_no ?? $from->id }} ({{ $from_date }})
            &nbsp;→&nbsp;
            <strong>To:</strong> #{{ $to->audit_no ?? $to->id }} ({{ $to_date }})
        </div>
        <div>
            <strong>Closing pharmacy value (Audit To):</strong> {{ number_format($totals['closing_value'], 2) }}
            &nbsp;|&nbsp; <strong>Gap value:</strong>
            <span class="{{ $totals['gap_value'] >= 0 ? 'up' : 'down' }}">{{ number_format($totals['gap_value'], 2) }}</span>
            &nbsp;|&nbsp; Unexplained gains: {{ $totals['unexplained_gain_count'] }}
        </div>

        <table>
            <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th class="num">Open Qty</th>
                <th class="num">Open Val</th>
                <th class="num">+Purchase</th>
                <th class="num">−Sale</th>
                <th class="num">−Transfer</th>
                <th class="num">Expected</th>
                <th class="num">Close Qty</th>
                <th class="num">Close Val</th>
                <th class="num">Gap Qty</th>
                <th class="num">Gap Val</th>
                <th>Flag</th>
            </tr>
            </thead>
            <tbody>
            @foreach($displayRows as $i => $r)
                @php $cls = $r['gap_qty'] > 0 ? 'up' : ($r['gap_qty'] < 0 ? 'down' : ''); @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r['product_name'] }}</td>
                    <td class="num">{{ number_format($r['opening_qty'], 2) }}</td>
                    <td class="num">{{ number_format($r['opening_value'], 2) }}</td>
                    <td class="num">{{ number_format($r['purchased_qty'], 2) }}</td>
                    <td class="num">{{ number_format($r['sold_qty'], 2) }}</td>
                    <td class="num">{{ number_format($r['transfer_qty'], 2) }}</td>
                    <td class="num">{{ number_format($r['expected_qty'], 2) }}</td>
                    <td class="num"><strong>{{ number_format($r['closing_qty'], 2) }}</strong></td>
                    <td class="num">{{ number_format($r['closing_value'], 2) }}</td>
                    <td class="num {{ $cls }}">{{ number_format($r['gap_qty'], 2) }}</td>
                    <td class="num {{ $cls }}">{{ number_format($r['gap_value'], 2) }}</td>
                    <td>{{ $r['flag'] ? str_replace('_', ' ', $r['flag']) : '' }}</td>
                </tr>
            @endforeach
            <tr class="totals">
                <td colspan="2">TOTAL</td>
                <td class="num">{{ number_format($totals['opening_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['opening_value'], 2) }}</td>
                <td class="num">{{ number_format($totals['purchased_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['sold_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['transfer_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['expected_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['closing_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['closing_value'], 2) }}</td>
                <td class="num">{{ number_format($totals['gap_qty'], 2) }}</td>
                <td class="num">{{ number_format($totals['gap_value'], 2) }}</td>
                <td></td>
            </tr>
            </tbody>
        </table>

        <p style="margin-top:8px;color:#666;">
            Formula: Expected = Opening(physical Audit A) + Purchases − Sales(net) − Transfers.
            Gap = Closing(physical Audit B) − Expected. Positive gap = unexplained increase (alert).
        </p>
    </div>
</div>

@if(!empty($print))
<script>window.addEventListener('load', function () { window.print(); });</script>
@endif

@if(empty($print))
@endsection
@endif
