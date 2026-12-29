@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id'); @endphp

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
<div class="container-xxl flex-grow-1 hrd px-3 px-md-4 py-4">
    @include('reports.hospital_reports._chrome')

    <div class="row g-3 mb-1">
        <div class="col-lg-6">
            <div class="hrd-kpis" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
                <div class="hrd-kpi hero">
                    <div class="k">Pharmacy Net Profit</div>
                    <div class="v">Rs {{ $fmt($pharmacy['net_profit']) }}</div>
                    <div class="hint">daily-product-sales formula · {{ $pharmacy['profit_margin'] }}% margin</div>
                </div>
                <div class="hrd-kpi">
                    <div class="k">Pharmacy Revenue</div>
                    <div class="v">Rs {{ $fmt($pharmacy['total_revenue']) }}</div>
                    <div class="hint">Cost Rs {{ $fmt($pharmacy['total_cost']) }} · Disc Rs {{ $fmt($pharmacy['total_discount']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-kpis" style="grid-template-columns: 1fr 1fr; margin-bottom: 0;">
                <div class="hrd-kpi hero" style="background: linear-gradient(145deg,#5b21b6,#4c1d95);">
                    <div class="k">Lab Profit</div>
                    <div class="v">Rs {{ $fmt($lab['profit']) }}</div>
                    <div class="hint">{{ number_format($lab['total_tests']) }} tests · net sale − cost</div>
                </div>
                <div class="hrd-kpi">
                    <div class="k">Lab Net Sale</div>
                    <div class="v">Rs {{ $fmt($lab['net_sale']) }}</div>
                    <div class="hint">Cost Rs {{ $fmt($lab['total_cost']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Pharmacy Daily Profit</h5><p class="sub">Revenue &amp; net profit trend</p></div></div>
                <div class="hrd-panel-b"><div id="chart-pharm-daily" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Lab Daily Profit</h5><p class="sub">Tests &amp; profit trend</p></div></div>
                <div class="hrd-panel-b"><div id="chart-lab-daily" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Top Products by Revenue</h5><p class="sub">Pharmacy product performance</p></div></div>
                <div class="hrd-panel-b"><div id="chart-top-products" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Top Investigations by Profit</h5><p class="sub">Lab test profitability</p></div></div>
                <div class="hrd-panel-b"><div id="chart-top-inv" class="hrd-chart"></div></div>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Pharmacy Product P&amp;L</h5>
                <p class="sub">Same calculation as /daily-product-sales (with cost)</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th class="text-end">Qty Sold</th>
                        <th class="text-end">Revenue</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Profit</th>
                        <th class="text-end">Margin %</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($pharmacy['products']->take(50) as $i => $p)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $p->ProductName }}</td>
                            <td class="text-end">{{ number_format($p->total_quantity_sold, 2) }}</td>
                            <td class="text-end">{{ $fmt($p->total_revenue) }}</td>
                            <td class="text-end">{{ $fmt($p->total_cost) }}</td>
                            <td class="text-end">{{ $fmt($p->total_discount) }}</td>
                            <td class="text-end {{ $p->net_profit >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($p->net_profit) }}</td>
                            <td class="text-end">{{ $fmt($p->profit_margin) }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="hrd-empty">No pharmacy sales in this range.</td></tr>
                    @endforelse
                    </tbody>
                    @if($pharmacy['products']->count())
                        <tfoot>
                        <tr>
                            <td colspan="3" class="text-end">Totals</td>
                            <td class="text-end">{{ $fmt($pharmacy['total_revenue']) }}</td>
                            <td class="text-end">{{ $fmt($pharmacy['total_cost']) }}</td>
                            <td class="text-end">{{ $fmt($pharmacy['total_discount']) }}</td>
                            <td class="text-end {{ $pharmacy['net_profit'] >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($pharmacy['net_profit']) }}</td>
                            <td class="text-end">{{ $fmt($pharmacy['profit_margin']) }}%</td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Lab Investigation Profit Ranking</h5>
                <p class="sub">Profit = (sale_price − discount) − inv_amount</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Investigation</th>
                        <th class="text-end">Tests</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Net Sale</th>
                        <th class="text-end">Profit</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($lab['top_investigations'] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $row->investigation_name ?? '—' }}</td>
                            <td class="text-end">{{ number_format($row->tests) }}</td>
                            <td class="text-end">{{ $fmt($row->cost) }}</td>
                            <td class="text-end">{{ $fmt($row->net_sale) }}</td>
                            <td class="text-end {{ $row->profit >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($row->profit) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="hrd-empty">No lab investigations in this range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('reports.hospital_reports._scripts')
<script>
hrdEnsureApex(function () {
    var pharmDaily = @json($pharmacy['daily']);
    var labDaily = @json($lab['daily']);
    var products = @json($pharmacy['top_products']);
    var invs = @json($lab['top_investigations']);

    new ApexCharts(document.querySelector('#chart-pharm-daily'), {
        chart: { type: 'area', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
        colors: ['#2563eb', '#0f766e'],
        stroke: { curve: 'smooth', width: 2 },
        dataLabels: { enabled: false },
        series: [
            { name: 'Revenue', data: pharmDaily.map(function (r) { return Number(r.revenue); }) },
            { name: 'Net Profit', data: pharmDaily.map(function (r) { return Number(r.net_profit); }) }
        ],
        xaxis: {
            categories: pharmDaily.map(function (r) {
                try { return new Date(r.day).toLocaleDateString(undefined, { day: '2-digit', month: 'short' }); }
                catch (e) { return r.day; }
            })
        },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-lab-daily'), {
        chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
        stroke: { width: [0, 3], curve: 'smooth' },
        colors: ['#94a3b8', '#7c3aed'],
        series: [
            { name: 'Tests', type: 'column', data: labDaily.map(function (r) { return Number(r.tests); }) },
            { name: 'Profit', type: 'line', data: labDaily.map(function (r) { return Number(r.profit); }) }
        ],
        xaxis: {
            categories: labDaily.map(function (r) {
                try { return new Date(r.day).toLocaleDateString(undefined, { day: '2-digit', month: 'short' }); }
                catch (e) { return r.day; }
            })
        },
        yaxis: [
            { title: { text: 'Tests' } },
            { opposite: true, labels: { formatter: function (v) { return Math.round(v); } } }
        ]
    }).render();

    new ApexCharts(document.querySelector('#chart-top-products'), {
        chart: { type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '70%' } },
        colors: ['#0f766e'],
        dataLabels: { enabled: false },
        series: [{ name: 'Revenue', data: products.map(function (p) { return Number(p.total_revenue); }) }],
        xaxis: { categories: products.map(function (p) { return p.ProductName; }) },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-top-inv'), {
        chart: { type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '70%' } },
        colors: ['#7c3aed'],
        dataLabels: { enabled: false },
        series: [{ name: 'Profit', data: invs.map(function (p) { return Number(p.profit); }) }],
        xaxis: { categories: invs.map(function (p) { return p.investigation_name || '—'; }) },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();
});
</script>
@endpush
