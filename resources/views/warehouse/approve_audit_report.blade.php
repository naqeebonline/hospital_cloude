@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp
@php
    $title = 'Pharmacy Inventory Deficiency Report #' . ($audit->audit_no ?? $audit->id);
    $t = $totals ?? [];
    $valBefore = (float) ($t['pharmacy_value_before'] ?? $t['pharmacy_value_system'] ?? $t['value_before'] ?? 0);
    $valAfter = (float) ($t['pharmacy_value_after'] ?? $t['pharmacy_value_physical'] ?? $t['value_after'] ?? 0);
    $invDef = (float) ($t['inventory_deficiency_value'] ?? ($valBefore - $valAfter));
    $invDefQty = (float) ($t['inventory_deficiency_qty'] ?? 0);
    $shortageAmt = (float) ($t['decrease_amount'] ?? 0);
    $surplusAmt = (float) ($t['increase_amount'] ?? 0);
    $defAmt = (float) ($t['deficiency_amount'] ?? 0);
@endphp

@push('stylesheets')
<style>
    .audit-decision .num { text-align: right; white-space: nowrap; }
    .audit-decision .up { color: #0a7a3e; font-weight: 700; }
    .audit-decision .down { color: #c00; font-weight: 700; }
    .audit-decision table { font-size: 12px; }
    .audit-decision th { background: #e9eef3; white-space: nowrap; }
    .hero-def {
        border: 2px solid #b42318;
        background: linear-gradient(180deg, #fff5f5 0%, #fff 100%);
        padding: 14px 16px;
        margin: 0 0 14px;
        border-radius: 6px;
    }
    .hero-def h5 { margin: 0 0 8px; font-size: 15px; color: #7a1c14; }
    .hero-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 10px;
    }
    .hero-grid .cell {
        background: #fff;
        border: 1px solid #e5c7c4;
        padding: 10px 12px;
        border-radius: 4px;
    }
    .hero-grid .cell.main {
        border-color: #b42318;
        background: #fff1f0;
        grid-column: span 1;
    }
    .hero-grid .label { display: block; font-size: 11px; color: #666; margin-bottom: 2px; }
    .hero-grid .val { font-size: 20px; font-weight: 800; letter-spacing: -0.02em; }
    .hero-grid .hint { display: block; font-size: 11px; color: #777; margin-top: 2px; }
    .decision-box {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 10px;
        margin: 0 0 18px;
    }
    .decision-box .cell {
        border: 1px solid #cfd8e3;
        background: #f8fafc;
        padding: 10px 12px;
        border-radius: 4px;
    }
    .decision-box .label { display: block; font-size: 11px; color: #556; margin-bottom: 2px; }
    .decision-box .val { font-size: 15px; font-weight: 700; }
    .protocol-note {
        border-left: 4px solid #0d6efd;
        background: #f0f6ff;
        padding: 10px 12px;
        margin-bottom: 14px;
        font-size: 13px;
    }
    .sticky-actions {
        position: sticky;
        bottom: 0;
        background: #fff;
        border-top: 1px solid #ddd;
        padding: 12px 0;
        margin-top: 16px;
        z-index: 5;
    }
    @media print {
        .no-print { display: none !important; }
    }
</style>
@endpush

@section('content')
<div class="row audit-decision">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2 no-print">
                    <div>
                        <h4 class="mb-1">{{ $title }}</h4>
                        <div class="text-muted" style="font-size:13px;">
                            Audit date: <strong>{{ $audit->dated }}</strong>
                            &nbsp;|&nbsp; Status: <strong>Open — pending approve</strong>
                            &nbsp;|&nbsp; Items: <strong>{{ $t['total_items'] ?? 0 }}</strong>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ $cancel_url }}" class="btn btn-secondary btn-sm">Back to Audits</a>
                        <a href="{{ route('pos.start_pharmacy_audit', [$audit->id]) }}" class="btn btn-outline-primary btn-sm">Edit Counts</a>
                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">Print Report</button>
                    </div>
                </div>

                <div class="protocol-note no-print">
                    <strong>Kaise decision lein:</strong>
                    Pehle pharmacy system value dekho → phir physical count ke baad value →
                    dono ka farq hi <strong>inventory deficiency</strong> hai jo audit record karega.
                    Confirm ke baad stock physical qty par set ho jata hai.
                </div>

                <div class="hero-def">
                    <h5>INVENTORY DEFICIENCY SUMMARY (for decision)</h5>
                    <div class="hero-grid">
                        <div class="cell">
                            <span class="label">1) Pharmacy Value BEFORE Audit</span>
                            <span class="val">{{ number_format($valBefore, 2) }}</span>
                            <span class="hint">System stock × unit cost (audit se pehle)</span>
                        </div>
                        <div class="cell">
                            <span class="label">2) Pharmacy Value AFTER Audit</span>
                            <span class="val">{{ number_format($valAfter, 2) }}</span>
                            <span class="hint">Physical count × unit cost (audit ke baad)</span>
                        </div>
                        <div class="cell main">
                            <span class="label">3) Inventory Deficiency Recorded</span>
                            <span class="val {{ $invDef > 0 ? 'down' : ($invDef < 0 ? 'up' : '') }}">
                                {{ number_format($invDef, 2) }}
                            </span>
                            <span class="hint">
                                Before − After
                                @if($invDef > 0)
                                    · Shortage / loss in inventory
                                @elseif($invDef < 0)
                                    · Net surplus (physical &gt; system)
                                @else
                                    · No net deficiency
                                @endif
                                · Qty {{ number_format($invDefQty, 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="decision-box">
                    <div class="cell">
                        <span class="label">Shortage Amount (decrease items)</span>
                        <span class="val down">{{ number_format($shortageAmt, 2) }}</span>
                        <small class="text-muted">{{ $t['shortage_count'] ?? 0 }} items · Qty −{{ number_format($t['decrease_qty'] ?? 0, 2) }}</small>
                    </div>
                    <div class="cell">
                        <span class="label">Surplus Amount (increase items)</span>
                        <span class="val up">{{ number_format($surplusAmt, 2) }}</span>
                        <small class="text-muted">{{ $t['increase_count'] ?? 0 }} items · Qty +{{ number_format($t['increase_qty'] ?? 0, 2) }}</small>
                    </div>
                    <div class="cell">
                        <span class="label">Accurate Items</span>
                        <span class="val">{{ $t['accurate_count'] ?? 0 }} / {{ $t['total_items'] ?? 0 }}</span>
                        <small class="text-muted">System qty = Physical qty</small>
                    </div>
                    <div class="cell">
                        <span class="label">Check: Shortage − Surplus</span>
                        <span class="val {{ $invDef > 0 ? 'down' : 'up' }}">{{ number_format($shortageAmt - $surplusAmt, 2) }}</span>
                        <small class="text-muted">Must equal Deficiency above</small>
                    </div>
                </div>

                <div class="no-print mb-3 d-flex flex-wrap gap-2 align-items-center" id="inv-filter-bar">
                    <strong class="me-1">Show:</strong>
                    <button type="button" class="btn btn-sm btn-dark inv-filter-btn" data-filter="all">All ({{ $t['total_items'] ?? 0 }})</button>
                    <button type="button" class="btn btn-sm btn-outline-success inv-filter-btn" data-filter="increase">Increase ({{ $t['increase_count'] ?? 0 }})</button>
                    <button type="button" class="btn btn-sm btn-outline-danger inv-filter-btn" data-filter="decrease">Decrease ({{ $t['shortage_count'] ?? 0 }})</button>
                    <button type="button" class="btn btn-sm btn-outline-primary inv-filter-btn" data-filter="accurate">Accurate ({{ $t['accurate_count'] ?? 0 }})</button>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-sm mb-0" id="inv-valuation-table">
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Generic</th>
                            <th class="num">Unit Cost</th>
                            <th class="num">System Qty</th>
                            <th class="num">Physical Qty</th>
                            <th class="num">Deficiency Qty</th>
                            <th class="num">Value Before</th>
                            <th class="num">Value After</th>
                            <th class="num">Value Diff</th>
                            <th>Action on Approve</th>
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
                                data-vdiff="{{ (float) $r->value_diff }}"
                                data-diff="{{ $diff }}">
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
                                <td>{{ $r->alert_note ?: 'No change' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot>
                        <tr class="fw-bold">
                            <td colspan="4">TOTAL (visible)</td>
                            <td class="num" id="tot-system">{{ number_format($t['system_qty'] ?? 0, 2) }}</td>
                            <td class="num" id="tot-phy">{{ number_format($t['phy_qty'] ?? 0, 2) }}</td>
                            <td class="num" id="tot-diff">{{ number_format($t['qty_diff'] ?? 0, 2) }}</td>
                            <td class="num" id="tot-vbefore">{{ number_format($t['value_before'] ?? 0, 2) }}</td>
                            <td class="num" id="tot-vafter">{{ number_format($t['value_after'] ?? 0, 2) }}</td>
                            <td class="num" id="tot-vdiff">{{ number_format($t['value_diff'] ?? 0, 2) }}</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    </table>
                </div>

                <p class="text-muted mt-2 mb-0" style="font-size:11px;">
                    Unit cost = product PurchasePrice (unit). System Qty = live GRN remaining at decision time (same basis used on approve).
                    Deficiency Amount (Inc − Dec) is the net pharmacy deficiency that will be recorded.
                </p>

                <div class="sticky-actions no-print d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div style="font-size:13px;">
                        <strong>Decision:</strong>
                        Before <strong>{{ number_format($valBefore, 2) }}</strong>
                        → After <strong>{{ number_format($valAfter, 2) }}</strong>
                        · Deficiency recorded:
                        <span class="{{ $invDef > 0 ? 'down' : 'up' }}">{{ number_format($invDef, 2) }}</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ $cancel_url }}" class="btn btn-secondary">Cancel</a>
                        <a href="javascript:void(0)"
                           id="confirm_approve_btn"
                           class="btn btn-success"
                           data-href="{{ $approve_url }}">
                            Confirm Approve &amp; Adjust Stock
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var activeClasses = { all: 'btn-dark', increase: 'btn-success', decrease: 'btn-danger', accurate: 'btn-primary' };
    var outlineClasses = { all: 'btn-outline-dark', increase: 'btn-outline-success', decrease: 'btn-outline-danger', accurate: 'btn-outline-primary' };

    function applyFilter(filter) {
        var system = 0, phy = 0, diff = 0, vb = 0, va = 0, vd = 0, sn = 0;
        document.querySelectorAll('#inv-valuation-table .inv-row').forEach(function (tr) {
            var show = filter === 'all' || tr.getAttribute('data-type') === filter;
            tr.style.display = show ? '' : 'none';
            if (!show) return;
            sn++;
            tr.querySelector('.inv-sn').textContent = sn;
            system += parseFloat(tr.children[4].textContent.replace(/,/g, '')) || 0;
            phy += parseFloat(tr.children[5].textContent.replace(/,/g, '')) || 0;
            diff += parseFloat(tr.getAttribute('data-diff')) || 0;
            vb += parseFloat(tr.children[7].textContent.replace(/,/g, '')) || 0;
            va += parseFloat(tr.children[8].textContent.replace(/,/g, '')) || 0;
            vd += parseFloat(tr.getAttribute('data-vdiff')) || 0;
        });
        function fmt(n) { return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
        document.getElementById('tot-system').textContent = fmt(system);
        document.getElementById('tot-phy').textContent = fmt(phy);
        document.getElementById('tot-diff').textContent = fmt(diff);
        document.getElementById('tot-vbefore').textContent = fmt(vb);
        document.getElementById('tot-vafter').textContent = fmt(va);
        document.getElementById('tot-vdiff').textContent = fmt(vd);

        document.querySelectorAll('.inv-filter-btn').forEach(function (btn) {
            var f = btn.getAttribute('data-filter');
            btn.className = 'btn btn-sm inv-filter-btn ' + (f === filter ? activeClasses[f] : outlineClasses[f]);
        });
    }

    document.querySelectorAll('.inv-filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            applyFilter(btn.getAttribute('data-filter'));
        });
    });

    var confirmBtn = document.getElementById('confirm_approve_btn');
    if (confirmBtn) {
        confirmBtn.addEventListener('click', function (e) {
            e.preventDefault();
            var href = confirmBtn.getAttribute('data-href');
            var msg = "Confirm pharmacy audit approve?\n\n"
                + "Pharmacy value BEFORE audit: {{ number_format($valBefore, 2) }}\n"
                + "Pharmacy value AFTER audit:  {{ number_format($valAfter, 2) }}\n"
                + "Inventory DEFICIENCY recorded: {{ number_format($invDef, 2) }}\n"
                + "  (Shortage {{ number_format($shortageAmt, 2) }} − Surplus {{ number_format($surplusAmt, 2) }})\n\n"
                + "Stock will be adjusted to physical quantity.\n"
                + "Undo only available for the last approved audit.";
            if (!confirm(msg)) return;
            confirmBtn.classList.add('disabled');
            confirmBtn.style.pointerEvents = 'none';
            confirmBtn.textContent = 'Approving… please wait';
            window.location.href = href;
        });
    }
})();
</script>
@endpush
