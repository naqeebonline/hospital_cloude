@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id'); @endphp

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
<div class="container-xxl flex-grow-1 hrd px-3 px-md-4 py-4">
    @include('reports.hospital_reports._chrome')

    <div class="hrd-kpis">
        <div class="hrd-kpi hero">
            <div class="k">Net Owner Result</div>
            <div class="v">Rs {{ $fmt($owner_result) }}</div>
            <div class="hint">Sum of department results below</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Pharmacy Net Profit</div>
            <div class="v {{ $pharmacy['net_profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($pharmacy['net_profit']) }}</div>
            <div class="hint">From daily-product-sales formula</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Lab Profit</div>
            <div class="v {{ $lab['profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($lab['profit']) }}</div>
            <div class="hint">Net sale − inv_amount</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">IPD Balance</div>
            <div class="v {{ $ipd['totals']['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($ipd['totals']['balance']) }}</div>
            <div class="hint">Procedure − case costs</div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-7">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Department P&amp;L Comparison</h5>
                        <p class="sub">Income vs expense vs result</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-pl-compare" class="hrd-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Result Breakdown</h5>
                        <p class="sub">Owner-facing contribution</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-pl-result" class="hrd-chart sm"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Profit &amp; Loss Statement</h5>
                <p class="sub">All figures calculated from existing operational data</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>Department</th>
                        <th class="text-end">Income / Revenue</th>
                        <th class="text-end">Cost / Expense</th>
                        <th class="text-end">Result</th>
                        <th>Basis</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($pl_rows as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row['department'] }}</td>
                            <td class="text-end">{{ $fmt($row['income']) }}</td>
                            <td class="text-end">{{ $fmt($row['expense']) }}</td>
                            <td class="text-end {{ $row['result'] >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($row['result']) }}</td>
                            <td><small class="text-muted">{{ $row['note'] }}</small></td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td>Owner Net Result</td>
                        <td class="text-end">{{ $fmt(collect($pl_rows)->sum('income')) }}</td>
                        <td class="text-end">{{ $fmt(collect($pl_rows)->sum('expense')) }}</td>
                        <td class="text-end {{ $owner_result >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($owner_result) }}</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Pharmacy Snapshot</h5><p class="sub">Accurate daily-product-sales logic</p></div></div>
                <div class="hrd-panel-b">
                    <div class="row g-2">
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Revenue</div><div class="v">Rs {{ $fmt($pharmacy['total_revenue']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Cost</div><div class="v">Rs {{ $fmt($pharmacy['total_cost']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Discount</div><div class="v">Rs {{ $fmt($pharmacy['total_discount']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Net Profit</div><div class="v {{ $pharmacy['net_profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($pharmacy['net_profit']) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Lab Snapshot</h5><p class="sub">Row-level cost vs sale</p></div></div>
                <div class="hrd-panel-b">
                    <div class="row g-2">
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Net Sale</div><div class="v">Rs {{ $fmt($lab['net_sale']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Cost</div><div class="v">Rs {{ $fmt($lab['total_cost']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Tests</div><div class="v">{{ number_format($lab['total_tests']) }}</div></div></div>
                        <div class="col-6"><div class="hrd-kpi"><div class="k">Profit</div><div class="v {{ $lab['profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($lab['profit']) }}</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('reports.hospital_reports._scripts')
<script>
hrdEnsureApex(function () {
    var rows = @json($pl_rows);
    var labels = rows.map(function (r) { return r.department.replace(' — ', '\n'); });

    new ApexCharts(document.querySelector('#chart-pl-compare'), {
        chart: { type: 'bar', height: 360, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
        dataLabels: { enabled: false },
        colors: ['#2563eb', '#94a3b8', '#0f766e'],
        series: [
            { name: 'Income', data: rows.map(function (r) { return Number(r.income); }) },
            { name: 'Expense', data: rows.map(function (r) { return Number(r.expense); }) },
            { name: 'Result', data: rows.map(function (r) { return Number(r.result); }) }
        ],
        xaxis: { categories: labels, labels: { style: { fontSize: '11px' } } },
        legend: { position: 'top' },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-pl-result'), {
        chart: { type: 'radialBar', height: 320, fontFamily: 'inherit' },
        series: rows.map(function (r) {
            var max = Math.max.apply(null, rows.map(function (x) { return Math.abs(Number(x.result)); })) || 1;
            return Math.round((Math.abs(Number(r.result)) / max) * 100);
        }),
        labels: rows.map(function (r) { return r.department.split('—')[0].trim(); }),
        colors: ['#2563eb', '#64748b', '#0f766e', '#7c3aed', '#c2410c'],
        plotOptions: {
            radialBar: {
                dataLabels: {
                    total: {
                        show: true,
                        label: 'Owner',
                        formatter: function () { return hrdMoney(@json($owner_result)); }
                    }
                }
            }
        }
    }).render();
});
</script>
@endpush
