@if(empty($print))
@extends('layouts.' . config('settings.active_layout'))
@section('content')
@endif
@php $app_id = config('settings.app_id') @endphp
@php
    $title = 'Audit Inventory Valuation #' . ($audit->audit_no ?? $audit->id);
    $filter = $deficiency_filter ?? 'all';
@endphp

<style>
    .inv-print { font-family: Arial, sans-serif; font-size: 11px; color: #222; }
    .inv-print h2 { margin: 0 0 6px; font-size: 18px; }
    .inv-print table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .inv-print th, .inv-print td { border: 1px solid #444; padding: 3px 5px; }
    .inv-print th { background: #e9eef3; }
    .inv-print .num { text-align: right; }
    .inv-print .up { color: #0a7; font-weight: 700; }
    .inv-print .down { color: #c00; font-weight: 700; }
    .inv-print .meta { margin-bottom: 8px; }
    .inv-print .totals td { font-weight: 700; background: #f7f7f7; }
    .inv-filter-bar .btn { margin-right: 4px; margin-bottom: 4px; }
    .inv-def-box {
        border: 1px solid #444;
        padding: 8px 10px;
        margin: 8px 0 12px;
        background: #f8fafc;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 6px 14px;
    }
    .inv-def-box .label { color: #555; font-size: 10px; display: block; }
    .inv-def-box .val { font-size: 13px; font-weight: 700; }
    @media print {
        .no-print { display: none !important; }
        .inv-print { font-size: 10px; }
    }
</style>

<div class="@if(empty($print)) card @endif">
    <div class="@if(empty($print)) card-body @endif inv-print">
        <div class="no-print mb-2 d-flex gap-2 flex-wrap">
            <a href="{{ route('inventory_audit.index') }}" class="btn btn-sm btn-secondary">Back</a>
            <a id="inv-print-btn"
               href="{{ route('inventory_audit.print_valuation', ['audit_id' => $audit->id, 'deficiency' => $filter]) }}"
               target="_blank"
               class="btn btn-sm btn-primary"
               data-base="{{ route('inventory_audit.print_valuation', ['audit_id' => $audit->id]) }}">Print</a>
            <a href="{{ route('inventory_audit.missing_products', ['audit_id' => $audit->id]) }}"
               class="btn btn-sm btn-warning">
                Not Audited Products
            </a>
        </div>

        @if(empty($print))
        <div class="no-print inv-filter-bar mb-3" id="inv-filter-bar">
            <strong class="me-2">Deficiency filter:</strong>
            <button type="button" class="btn btn-sm btn-dark inv-filter-btn" data-filter="all">
                All ({{ $totals['total_items'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-success inv-filter-btn" data-filter="increase">
                Increase ({{ $totals['increase_count'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger inv-filter-btn" data-filter="decrease">
                Decrease ({{ $totals['shortage_count'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary inv-filter-btn" data-filter="accurate">
                Accurate ({{ $totals['accurate_count'] ?? 0 }})
            </button>
        </div>
        @endif

        <h2>{{ $title }}</h2>
        <div class="meta">
            <div><strong>Audit date:</strong> {{ $audit->dated }} &nbsp;|&nbsp;
                <strong>Approved:</strong> {{ $audit->aprove_date }} &nbsp;|&nbsp;
                <strong>Store:</strong> {{ $audit->store_id ?: '-' }}</div>
            <div>
                <strong>Filter:</strong> <span id="inv-filter-label">All items</span>
                &nbsp;|&nbsp; Showing <span id="inv-showing-count">{{ $rows->count() }}</span>
                of {{ $totals['total_items'] ?? $rows->count() }} items
            </div>
            <div><strong>Pharmacy inventory value (filtered):</strong> <span id="inv-val-after">{{ number_format($totals['value_after'], 2) }}</span></div>
            <div><strong>System value before (filtered):</strong> <span id="inv-val-before">{{ number_format($totals['value_before'], 2) }}</span> &nbsp;|&nbsp;
                <strong>Value difference:</strong>
                <span id="inv-val-diff" class="{{ $totals['value_diff'] >= 0 ? 'up' : 'down' }}">{{ number_format($totals['value_diff'], 2) }}</span>
            </div>
            <div>
                <strong>Accurate items:</strong>
                <span class="up">{{ $totals['accurate_count'] ?? 0 }}</span>
                / {{ $totals['total_items'] ?? $rows->count() }}
                <span style="color:#666;">(Available Qty = Physical Qty)</span>
                &nbsp;|&nbsp; Increases: {{ $totals['increase_count'] }}
                &nbsp;|&nbsp; Decreases: {{ $totals['shortage_count'] }}
            </div>
        </div>

        {{-- Full audit deficiency summary — NOT changed by list filter --}}
        <div class="inv-def-box" id="inv-deficiency-summary">
            <div>
                <span class="label">Total Increase Amount (all items)</span>
                <span class="val up">{{ number_format($totals['increase_amount'] ?? 0, 2) }}</span>
            </div>
            <div>
                <span class="label">Total Decrease Amount (all items)</span>
                <span class="val down">{{ number_format($totals['decrease_amount'] ?? 0, 2) }}</span>
            </div>
            <div>
                <span class="label">Deficiency Amount (Increase − Decrease)</span>
                <span class="val {{ ($totals['deficiency_amount'] ?? 0) >= 0 ? 'up' : 'down' }}">
                    {{ number_format($totals['deficiency_amount'] ?? 0, 2) }}
                </span>
            </div>
            <div>
                <span class="label">Qty: Inc {{ number_format($totals['increase_qty'] ?? 0, 2) }}
                    − Dec {{ number_format($totals['decrease_qty'] ?? 0, 2) }}
                    = {{ number_format($totals['deficiency_qty'] ?? 0, 2) }}</span>
            </div>
        </div>

        <table id="inv-valuation-table">
            <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Generic</th>
                <th class="num">Unit Cost</th>
                <th class="num">System Qty (Before)</th>
                <th class="num">Available in Pharmacy</th>
                <th class="num">Deficiency</th>
                <th class="num">Value Before</th>
                <th class="num">Value After</th>
                <th class="num">Value Diff</th>
                <th>Alert</th>
            </tr>
            </thead>
            <tbody>
            @foreach($rows as $i => $r)
                @php
                    $diff = (float) $r->qty_diff;
                    $type = abs($diff) < 0.0001 ? 'accurate' : ($diff > 0 ? 'increase' : 'decrease');
                @endphp
                <tr class="inv-row"
                    data-type="{{ $type }}"
                    data-system="{{ (float) $r->system_qty_before }}"
                    data-phy="{{ (float) $r->phy_qty }}"
                    data-diff="{{ $diff }}"
                    data-vbefore="{{ (float) $r->value_before }}"
                    data-vafter="{{ (float) $r->value_after }}"
                    data-vdiff="{{ (float) $r->value_diff }}">
                    <td class="inv-sn">{{ $i + 1 }}</td>
                    <td>{{ $r->product->ProductName ?? ('#'.$r->product_id) }}</td>
                    <td>{{ $r->product->generic_name->name ?? '' }}</td>
                    <td class="num">{{ number_format($r->unit_cost, 4) }}</td>
                    <td class="num">{{ number_format($r->system_qty_before, 2) }}</td>
                    <td class="num"><strong>{{ number_format($r->phy_qty, 2) }}</strong></td>
                    <td class="num {{ $diff > 0 ? 'up' : ($diff < 0 ? 'down' : '') }}">{{ number_format($diff, 2) }}</td>
                    <td class="num">{{ number_format($r->value_before, 2) }}</td>
                    <td class="num">{{ number_format($r->value_after, 2) }}</td>
                    <td class="num {{ $r->value_diff > 0 ? 'up' : ($r->value_diff < 0 ? 'down' : '') }}">{{ number_format($r->value_diff, 2) }}</td>
                    <td>{{ $r->alert_flag ? ($r->alert_note ?: 'Increase') : '' }}</td>
                </tr>
            @endforeach
            <tr class="totals" id="inv-totals-row">
                <td colspan="4">TOTAL</td>
                <td class="num" id="tot-system">{{ number_format($totals['system_qty'], 2) }}</td>
                <td class="num" id="tot-phy">{{ number_format($totals['phy_qty'], 2) }}</td>
                <td class="num" id="tot-diff">{{ number_format($totals['qty_diff'], 2) }}</td>
                <td class="num" id="tot-vbefore">{{ number_format($totals['value_before'], 2) }}</td>
                <td class="num" id="tot-vafter">{{ number_format($totals['value_after'], 2) }}</td>
                <td class="num" id="tot-vdiff">{{ number_format($totals['value_diff'], 2) }}</td>
                <td></td>
            </tr>
            </tbody>
        </table>

        <p style="margin-top:10px;font-size:10px;color:#666;">
            Available in Pharmacy = audited physical count (pharmacy state after approve).
            System Qty = stock before approve. Unit cost = weighted average of GRN lot UnitPrice.
            Deficiency Amount always uses full audit (not affected by filter).
        </p>

        @if(empty($print))
        <div class="no-print inv-filter-bar mt-3" id="inv-filter-bar-footer">
            <strong class="me-2">Deficiency filter:</strong>
            <button type="button" class="btn btn-sm btn-dark inv-filter-btn" data-filter="all">
                All ({{ $totals['total_items'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-success inv-filter-btn" data-filter="increase">
                Increase ({{ $totals['increase_count'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger inv-filter-btn" data-filter="decrease">
                Decrease ({{ $totals['shortage_count'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary inv-filter-btn" data-filter="accurate">
                Accurate ({{ $totals['accurate_count'] ?? 0 }})
            </button>
        </div>
        @endif
    </div>
</div>

@if(!empty($print))
<script>window.addEventListener('load', function () { window.print(); });</script>
@endif

@if(empty($print))
<script>
(function () {
    var labels = {
        all: 'All items',
        increase: 'Increase only',
        decrease: 'Decrease only',
        accurate: 'Accurate only'
    };
    var activeClasses = {
        all: 'btn-dark',
        increase: 'btn-success',
        decrease: 'btn-danger',
        accurate: 'btn-primary'
    };
    var outlineClasses = {
        all: 'btn-outline-dark',
        increase: 'btn-outline-success',
        decrease: 'btn-outline-danger',
        accurate: 'btn-outline-primary'
    };

    function fmt(n) {
        return (Math.round(n * 100) / 100).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function applyFilter(filter) {
        var rows = document.querySelectorAll('#inv-valuation-table tr.inv-row');
        var sn = 0;
        var sumSystem = 0, sumPhy = 0, sumDiff = 0, sumVb = 0, sumVa = 0, sumVd = 0;

        rows.forEach(function (row) {
            var type = row.getAttribute('data-type');
            var show = filter === 'all' || type === filter;
            row.style.display = show ? '' : 'none';
            if (!show) return;

            sn += 1;
            row.querySelector('.inv-sn').textContent = sn;
            sumSystem += parseFloat(row.getAttribute('data-system')) || 0;
            sumPhy += parseFloat(row.getAttribute('data-phy')) || 0;
            sumDiff += parseFloat(row.getAttribute('data-diff')) || 0;
            sumVb += parseFloat(row.getAttribute('data-vbefore')) || 0;
            sumVa += parseFloat(row.getAttribute('data-vafter')) || 0;
            sumVd += parseFloat(row.getAttribute('data-vdiff')) || 0;
        });

        document.getElementById('inv-filter-label').textContent = labels[filter] || 'All items';
        document.getElementById('inv-showing-count').textContent = sn;
        document.getElementById('inv-val-after').textContent = fmt(sumVa);
        document.getElementById('inv-val-before').textContent = fmt(sumVb);

        var diffEl = document.getElementById('inv-val-diff');
        diffEl.textContent = fmt(sumVd);
        diffEl.className = sumVd >= 0 ? 'up' : 'down';

        document.getElementById('tot-system').textContent = fmt(sumSystem);
        document.getElementById('tot-phy').textContent = fmt(sumPhy);
        document.getElementById('tot-diff').textContent = fmt(sumDiff);
        document.getElementById('tot-vbefore').textContent = fmt(sumVb);
        document.getElementById('tot-vafter').textContent = fmt(sumVa);
        document.getElementById('tot-vdiff').textContent = fmt(sumVd);

        document.querySelectorAll('.inv-filter-btn').forEach(function (btn) {
            var f = btn.getAttribute('data-filter');
            btn.className = 'btn btn-sm inv-filter-btn ' + (f === filter ? activeClasses[f] : outlineClasses[f]);
        });

        var printBtn = document.getElementById('inv-print-btn');
        if (printBtn) {
            var base = printBtn.getAttribute('data-base');
            printBtn.href = base + (base.indexOf('?') >= 0 ? '&' : '?') + 'deficiency=' + encodeURIComponent(filter);
        }
    }

    document.querySelectorAll('.inv-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-filter') || 'all');
        });
    });
})();
</script>
@endsection
@endif
