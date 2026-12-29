@if(empty($print))
@extends('layouts.' . config('settings.active_layout'))
@section('content')
@endif
@php $app_id = config('settings.app_id') @endphp

<style>
    .inv-print { font-family: Arial, sans-serif; font-size: 11px; color: #222; }
    .inv-print h2 { margin: 0 0 6px; font-size: 18px; }
    .inv-print table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    .inv-print th, .inv-print td { border: 1px solid #444; padding: 3px 5px; }
    .inv-print th { background: #e9eef3; }
    .inv-print .num { text-align: right; }
    .inv-print .up { color: #0a7; font-weight: 700; }
    .inv-print .meta { margin-bottom: 8px; }
    .inv-print .totals td { font-weight: 700; background: #f7f7f7; }
    .inv-filter-bar .btn { margin-right: 4px; margin-bottom: 4px; }
    @media print {
        .no-print { display: none !important; }
        .inv-print { font-size: 10px; }
    }
</style>

<div class="@if(empty($print)) card @endif">
    <div class="@if(empty($print)) card-body @endif inv-print">
        <div class="no-print mb-2 d-flex gap-2 flex-wrap">
            <a href="{{ route('inventory_audit.index') }}" class="btn btn-sm btn-secondary">Back</a>
            @if(!empty($audit))
                <a href="{{ route('inventory_audit.valuation', ['audit_id' => $audit->id]) }}" class="btn btn-sm btn-outline-secondary">Audit Valuation</a>
            @endif
            <a id="inv-print-btn"
               href="{{ route('inventory_audit.print_missing_products', ['audit_id' => $audit->id, 'qty' => 'gt_zero']) }}"
               target="_blank"
               class="btn btn-sm btn-primary"
               data-base="{{ route('inventory_audit.print_missing_products', ['audit_id' => $audit->id]) }}">Print</a>
        </div>

        @if(empty($print))
        <div class="no-print inv-filter-bar mb-3">
            <strong class="me-2">Available qty filter:</strong>
            <button type="button" class="btn btn-sm btn-dark inv-qty-filter-btn" data-filter="all">
                All ({{ $totals['missing_total'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-success inv-qty-filter-btn" data-filter="gt_zero">
                Qty &gt; 0 ({{ $totals['missing_gt_zero'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary inv-qty-filter-btn" data-filter="zero">
                Qty = 0 ({{ $totals['missing_zero'] ?? 0 }})
            </button>
        </div>
        @endif

        <h2>Products Not Included in Audit #{{ $audit->audit_no ?? $audit->id }}</h2>
        <div class="meta">
            <div><strong>Audit date:</strong> {{ $audit->dated }} &nbsp;|&nbsp;
                <strong>Approved:</strong> {{ $audit->aprove_date ?: 'Open / not approved' }} &nbsp;|&nbsp;
                <strong>Store:</strong> {{ $audit->store_id ?: 'All / product store' }}</div>
            <div>
                Audited products: {{ $totals['audited_count'] ?? 0 }}
                &nbsp;|&nbsp; Not audited: {{ $totals['missing_total'] ?? 0 }}
                &nbsp;|&nbsp; With stock (&gt; 0): <span class="up">{{ $totals['missing_gt_zero'] ?? 0 }}</span>
                &nbsp;|&nbsp; Zero stock: {{ $totals['missing_zero'] ?? 0 }}
            </div>
            <div>
                <strong>Filter:</strong> <span id="inv-filter-label">All</span>
                &nbsp;|&nbsp; Showing <span id="inv-showing-count">{{ $rows->count() }}</span>
                &nbsp;|&nbsp; Sum available qty (visible): <span id="inv-qty-sum">{{ number_format($totals['missing_qty_sum'] ?? 0, 2) }}</span>
            </div>
        </div>

        <table id="inv-missing-table">
            <thead>
            <tr>
                <th style="width:6%">#</th>
                <th style="width:12%">Product ID</th>
                <th>Product Name</th>
                <th>Generic Name</th>
                <th class="num" style="width:14%">Available Qty</th>
                <th style="width:14%">Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $i => $r)
                <tr class="inv-row"
                    data-type="{{ $r->qty_group }}"
                    data-qty="{{ $r->available_qty }}">
                    <td class="inv-sn">{{ $i + 1 }}</td>
                    <td>{{ $r->product_id }}</td>
                    <td>{{ $r->product_name }}</td>
                    <td>{{ $r->generic_name }}</td>
                    <td class="num {{ $r->available_qty > 0 ? 'up' : '' }}">{{ number_format($r->available_qty, 2) }}</td>
                    <td>{{ $r->available_qty > 0 ? 'Has stock — not audited' : 'Zero stock — not audited' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">All active products are included in this audit.</td></tr>
            @endforelse
            <tr class="totals">
                <td colspan="4">TOTAL (visible)</td>
                <td class="num" id="tot-qty">{{ number_format($totals['missing_qty_sum'] ?? 0, 2) }}</td>
                <td></td>
            </tr>
            </tbody>
        </table>

        <p style="margin-top:10px;font-size:10px;color:#666;">
            These products were not added to this audit.
            Available Qty is live GRN RemainingQuantity across all stores, so stock on a store other than the audit store is still counted.
        </p>

        @if(empty($print))
        <div class="no-print inv-filter-bar mt-3">
            <strong class="me-2">Available qty filter:</strong>
            <button type="button" class="btn btn-sm btn-dark inv-qty-filter-btn" data-filter="all">
                All ({{ $totals['missing_total'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-success inv-qty-filter-btn" data-filter="gt_zero">
                Qty &gt; 0 ({{ $totals['missing_gt_zero'] ?? 0 }})
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary inv-qty-filter-btn" data-filter="zero">
                Qty = 0 ({{ $totals['missing_zero'] ?? 0 }})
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
    var labels = { all: 'All', gt_zero: 'Qty > 0', zero: 'Qty = 0' };
    var active = { all: 'btn-dark', gt_zero: 'btn-success', zero: 'btn-secondary' };
    var outline = { all: 'btn-outline-dark', gt_zero: 'btn-outline-success', zero: 'btn-outline-secondary' };

    function fmt(n) {
        return (Math.round(n * 100) / 100).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function applyFilter(filter) {
        var sn = 0, sumQty = 0;
        document.querySelectorAll('#inv-missing-table tr.inv-row').forEach(function (row) {
            var type = row.getAttribute('data-type');
            var show = filter === 'all' || type === filter;
            row.style.display = show ? '' : 'none';
            if (!show) return;
            sn += 1;
            row.querySelector('.inv-sn').textContent = sn;
            sumQty += parseFloat(row.getAttribute('data-qty')) || 0;
        });
        document.getElementById('inv-filter-label').textContent = labels[filter] || 'All';
        document.getElementById('inv-showing-count').textContent = sn;
        document.getElementById('inv-qty-sum').textContent = fmt(sumQty);
        document.getElementById('tot-qty').textContent = fmt(sumQty);

        document.querySelectorAll('.inv-qty-filter-btn').forEach(function (btn) {
            var f = btn.getAttribute('data-filter');
            btn.className = 'btn btn-sm inv-qty-filter-btn ' + (f === filter ? active[f] : outline[f]);
        });

        var printBtn = document.getElementById('inv-print-btn');
        if (printBtn) {
            var base = printBtn.getAttribute('data-base');
            printBtn.href = base + (base.indexOf('?') >= 0 ? '&' : '?') + 'qty=' + encodeURIComponent(filter);
        }
    }

    document.querySelectorAll('.inv-qty-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-filter') || 'all');
        });
    });

    applyFilter('gt_zero');
})();
</script>
@endsection
@endif
