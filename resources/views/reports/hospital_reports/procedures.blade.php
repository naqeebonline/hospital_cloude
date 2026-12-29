@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id'); @endphp

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); $t = $ipd['totals']; @endphp
<div class="container-xxl flex-grow-1 hrd px-3 px-md-4 py-4">
    @include('reports.hospital_reports._chrome')

    <div class="hrd-kpis" style="grid-template-columns: repeat(6, 1fr);">
        <div class="hrd-kpi hero">
            <div class="k">Admissions</div>
            <div class="v">{{ number_format($t['admissions']) }}</div>
            <div class="hint">{{ $t['admit'] }} admit · {{ $t['discharged'] }} discharged</div>
        </div>
        <div class="hrd-kpi"><div class="k">Procedure Amt</div><div class="v">Rs {{ $fmt($t['procedure_amount']) }}</div></div>
        <div class="hrd-kpi"><div class="k">Investigation</div><div class="v">Rs {{ $fmt($t['investigation']) }}</div></div>
        <div class="hrd-kpi"><div class="k">Medicine</div><div class="v">Rs {{ $fmt($t['medicine']) }}</div></div>
        <div class="hrd-kpi"><div class="k">Consultant</div><div class="v">Rs {{ $fmt($t['consultant_share']) }}</div></div>
        <div class="hrd-kpi"><div class="k">Balance</div><div class="v {{ $t['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($t['balance']) }}</div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Procedure Performance</h5><p class="sub">Top procedures by case count</p></div></div>
                <div class="hrd-panel-b"><div id="chart-proc-count" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Procedure Amount vs Balance</h5><p class="sub">Revenue vs remaining balance</p></div></div>
                <div class="hrd-panel-b"><div id="chart-proc-amount" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>By Procedure Type</h5><p class="sub">Medical / Surgical / etc.</p></div></div>
                <div class="hrd-panel-b"><div id="chart-proc-type" class="hrd-chart sm"></div></div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Admission Trend</h5><p class="sub">Cases and balance over time</p></div></div>
                <div class="hrd-panel-b"><div id="chart-admit-trend" class="hrd-chart sm"></div></div>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Procedure-wise Performance</h5>
                <p class="sub">Aggregated from in-patient admissions</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Procedure</th>
                        <th>Type</th>
                        <th class="text-end">Cases</th>
                        <th class="text-end">Procedure Amount</th>
                        <th class="text-end">Consultant Share</th>
                        <th class="text-end">Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($ipd['by_procedure'] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $row['procedure'] }}</td>
                            <td>{{ $row['type'] }}</td>
                            <td class="text-end">{{ number_format($row['count']) }}</td>
                            <td class="text-end">{{ $fmt($row['procedure_amount']) }}</td>
                            <td class="text-end">{{ $fmt($row['consultant_share']) }}</td>
                            <td class="text-end {{ $row['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($row['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="hrd-empty">No procedures in this range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Admission Case Detail</h5>
                <p class="sub">Same cost structure as in-patient summary</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Procedure</th>
                        <th>Doctor</th>
                        <th class="text-end">Procedure</th>
                        <th class="text-end">Inv</th>
                        <th class="text-end">Med</th>
                        <th class="text-end">Share</th>
                        <th class="text-end">Svc</th>
                        <th class="text-end">Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($ipd['cases'] as $i => $case)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $case['patient_name'] }}</div>
                                @if(!empty($case['mr_no']))
                                    <small class="text-muted">{{ $case['mr_no'] }}</small>
                                @endif
                            </td>
                            <td>{{ $case['admission_date'] ? \Carbon\Carbon::parse($case['admission_date'])->format('d-m-Y') : '—' }}</td>
                            <td>
                                {{ $case['procedure'] }}
                                <div>
                                    <small class="text-muted">
                                        {{ $case['procedure_type'] }}
                                        @if(!empty($case['is_medical']))
                                            · {{ $case['days'] }}d
                                        @endif
                                    </small>
                                </div>
                            </td>
                            <td>{{ $case['consultant'] }}</td>
                            <td class="text-end">{{ $fmt($case['procedure_amount']) }}</td>
                            <td class="text-end">{{ $fmt($case['investigation']) }}</td>
                            <td class="text-end">{{ $fmt($case['medicine']) }}</td>
                            <td class="text-end">{{ $fmt($case['consultant_share']) }}</td>
                            <td class="text-end">{{ $fmt($case['service_charges']) }}</td>
                            <td class="text-end {{ $case['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($case['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="hrd-empty">No admissions in this range.</td></tr>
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
    var procs = @json($ipd['by_procedure']->take(12)->values());
    var types = @json($ipd['by_type']);
    var daily = @json($ipd['daily']);

    new ApexCharts(document.querySelector('#chart-proc-count'), {
        chart: { type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '70%' } },
        colors: ['#c2410c'],
        dataLabels: { enabled: false },
        series: [{ name: 'Cases', data: procs.map(function (p) { return Number(p.count); }) }],
        xaxis: { categories: procs.map(function (p) { return p.procedure; }) }
    }).render();

    new ApexCharts(document.querySelector('#chart-proc-amount'), {
        chart: { type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '70%' } },
        colors: ['#2563eb', '#0f766e'],
        dataLabels: { enabled: false },
        series: [
            { name: 'Procedure Amount', data: procs.map(function (p) { return Number(p.procedure_amount); }) },
            { name: 'Balance', data: procs.map(function (p) { return Number(p.balance); }) }
        ],
        xaxis: { categories: procs.map(function (p) { return p.procedure; }) },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-proc-type'), {
        chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
        labels: types.map(function (t) { return t.type; }),
        series: types.map(function (t) { return Number(t.count); }),
        colors: ['#0f766e', '#2563eb', '#7c3aed', '#c2410c', '#ca8a04'],
        legend: { position: 'bottom' }
    }).render();

    new ApexCharts(document.querySelector('#chart-admit-trend'), {
        chart: { type: 'line', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        stroke: { width: [0, 3], curve: 'smooth' },
        colors: ['#94a3b8', '#c2410c'],
        series: [
            { name: 'Admissions', type: 'column', data: daily.map(function (d) { return Number(d.admissions); }) },
            { name: 'Balance', type: 'line', data: daily.map(function (d) { return Number(d.balance); }) }
        ],
        xaxis: {
            categories: daily.map(function (d) {
                try { return new Date(d.day).toLocaleDateString(undefined, { day: '2-digit', month: 'short' }); }
                catch (e) { return d.day; }
            })
        },
        yaxis: [
            { title: { text: 'Cases' } },
            { opposite: true, title: { text: 'Balance' }, labels: { formatter: function (v) { return Math.round(v); } } }
        ],
        tooltip: {
            shared: true,
            y: {
                formatter: function (v, opts) {
                    return opts.seriesIndex === 1 ? hrdMoney(v) : Number(v).toLocaleString();
                }
            }
        }
    }).render();
});
</script>
@endpush
