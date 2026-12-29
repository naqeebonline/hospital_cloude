@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id'); @endphp

@section('content')
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $c = $comparison;
@endphp
<div class="container-xxl flex-grow-1 hrd px-3 px-md-4 py-4">
    @include('reports.hospital_reports._chrome')

    <div class="hrd-kpis" style="grid-template-columns: 1.3fr repeat(4, 1fr);">
        <div class="hrd-kpi hero">
            <div class="k">Owner Combined Result</div>
            <div class="v">Rs {{ $fmt($c['combined_owner_result']) }}</div>
            <div class="hint">Hospital share + Pharmacy profit + Lab profit + IPD balance</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Appointments</div>
            <div class="v">{{ number_format($c['appointments']['total_appointments']) }}</div>
            <div class="hint">Hospital Rs {{ $fmt($c['appointments']['hospital_share']) }}</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Pharmacy Net Profit</div>
            <div class="v {{ $c['pharmacy']['net_profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($c['pharmacy']['net_profit']) }}</div>
            <div class="hint">Margin {{ $c['pharmacy']['profit_margin'] }}%</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Lab Profit</div>
            <div class="v {{ $c['lab']['profit'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($c['lab']['profit']) }}</div>
            <div class="hint">{{ number_format($c['lab']['total_tests']) }} tests</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">IPD Balance</div>
            <div class="v {{ $c['ipd']['totals']['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">Rs {{ $fmt($c['ipd']['totals']['balance']) }}</div>
            <div class="hint">{{ number_format($c['ipd']['totals']['admissions']) }} admissions</div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Department Result Trend</h5>
                        <p class="sub">Daily / monthly contribution by department</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-dept-trend" class="hrd-chart"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Profit Mix</h5>
                        <p class="sub">Share of owner result by department</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-profit-mix" class="hrd-chart sm"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Activity Volume</h5>
                        <p class="sub">Counts across departments</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-activity" class="hrd-chart sm"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h">
                    <div>
                        <h5>Top Doctors (Appointments)</h5>
                        <p class="sub">By appointment count</p>
                    </div>
                </div>
                <div class="hrd-panel-b">
                    <div id="chart-top-doctors" class="hrd-chart sm"></div>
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
    var trend = @json($c['daily_trend']);
    var profitMix = @json($c['department_profit']);
    var activity = @json($c['department_activity']);
    var doctors = @json($c['doctors']['top_by_appointments']);

    new ApexCharts(document.querySelector('#chart-dept-trend'), {
        chart: { type: 'area', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        stroke: { curve: 'smooth', width: 2 },
        dataLabels: { enabled: false },
        colors: ['#0f766e', '#7c3aed', '#2563eb', '#c2410c'],
        series: [
            { name: 'Pharmacy Profit', data: trend.map(function (r) { return Number(r.pharmacy_profit); }) },
            { name: 'Lab Profit', data: trend.map(function (r) { return Number(r.lab_profit); }) },
            { name: 'Appt Hospital', data: trend.map(function (r) { return Number(r.appointment_hospital); }) },
            { name: 'IPD Balance', data: trend.map(function (r) { return Number(r.ipd_balance); }) }
        ],
        xaxis: { categories: trend.map(function (r) { return r.label; }), labels: { rotate: -35 } },
        yaxis: { labels: { formatter: function (v) { return Math.round(v); } } },
        legend: { position: 'top' },
        fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-profit-mix'), {
        chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
        labels: profitMix.map(function (r) { return r.name; }),
        series: profitMix.map(function (r) { return Math.abs(Number(r.value)); }),
        colors: ['#2563eb', '#0f766e', '#7c3aed', '#c2410c'],
        legend: { position: 'bottom' },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-activity'), {
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { borderRadius: 6, columnWidth: '45%', distributed: true } },
        dataLabels: { enabled: true },
        colors: ['#2563eb', '#7c3aed', '#0f766e', '#c2410c'],
        series: [{ name: 'Volume', data: activity.map(function (r) { return Number(r.value); }) }],
        xaxis: { categories: activity.map(function (r) { return r.name; }) },
        legend: { show: false },
        tooltip: { y: { formatter: function (v) { return Number(v).toLocaleString(); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-top-doctors'), {
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '65%' } },
        dataLabels: { enabled: false },
        colors: ['#0f766e'],
        series: [{ name: 'Appointments', data: doctors.map(function (r) { return Number(r.appointments); }) }],
        xaxis: { categories: doctors.map(function (r) { return r.doctor_name; }) },
        tooltip: { y: { formatter: function (v) { return Number(v).toLocaleString() + ' appts'; } } }
    }).render();
});
</script>
@endpush
