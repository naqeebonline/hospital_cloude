@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id'); @endphp

@section('content')
@php $fmt = fn ($n) => number_format((float) $n, 2); @endphp
<div class="container-xxl flex-grow-1 hrd px-3 px-md-4 py-4">
    @include('reports.hospital_reports._chrome')

    <div class="hrd-kpis">
        <div class="hrd-kpi hero">
            <div class="k">Active Doctors (Appts)</div>
            <div class="v">{{ number_format($doctors['total_doctors']) }}</div>
            <div class="hint">With at least one appointment in range</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Total Appointments</div>
            <div class="v">{{ number_format($appointments['total_appointments']) }}</div>
            <div class="hint">All consultants</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Hospital Share</div>
            <div class="v">Rs {{ $fmt($appointments['hospital_share']) }}</div>
            <div class="hint">From appointments</div>
        </div>
        <div class="hrd-kpi">
            <div class="k">Consultant Share</div>
            <div class="v">Rs {{ $fmt($appointments['consultant_share']) }}</div>
            <div class="hint">From appointments</div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Appointments by Doctor</h5><p class="sub">Volume ranking</p></div></div>
                <div class="hrd-panel-b"><div id="chart-doc-appts" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>Fee Split by Doctor</h5><p class="sub">Hospital vs consultant share</p></div></div>
                <div class="hrd-panel-b"><div id="chart-doc-shares" class="hrd-chart"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>OPD Type Mix</h5><p class="sub">Appointment distribution</p></div></div>
                <div class="hrd-panel-b"><div id="chart-opd-mix" class="hrd-chart sm"></div></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="hrd-panel">
                <div class="hrd-panel-h"><div><h5>IPD Cases by Doctor</h5><p class="sub">Admission procedure volume</p></div></div>
                <div class="hrd-panel-b"><div id="chart-ipd-docs" class="hrd-chart sm"></div></div>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Doctor Appointment Performance</h5>
                <p class="sub">Complete ranking for the selected period</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th class="text-end">Appointments</th>
                        <th class="text-end">Hospital Share</th>
                        <th class="text-end">Consultant Share</th>
                        <th class="text-end">Total Amount</th>
                        <th class="text-end">Avg / Appt</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($doctors['doctors'] as $i => $doc)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $doc->doctor_name }}</td>
                            <td class="text-end">{{ number_format($doc->appointments) }}</td>
                            <td class="text-end">{{ $fmt($doc->hospital_share) }}</td>
                            <td class="text-end">{{ $fmt($doc->consultant_share) }}</td>
                            <td class="text-end">{{ $fmt($doc->total_amount) }}</td>
                            <td class="text-end">{{ $fmt($doc->avg_amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="hrd-empty">No appointment activity in this range.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="hrd-panel">
        <div class="hrd-panel-h">
            <div>
                <h5>Doctor IPD / Procedure Performance</h5>
                <p class="sub">From in-patient admissions in date range</p>
            </div>
        </div>
        <div class="hrd-panel-b">
            <div class="hrd-table-wrap">
                <table class="table hrd-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Doctor</th>
                        <th class="text-end">Cases</th>
                        <th class="text-end">Procedure Amount</th>
                        <th class="text-end">Consultant Share</th>
                        <th class="text-end">Case Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($ipd_by_doctor as $i => $doc)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-semibold">{{ $doc['doctor'] }}</td>
                            <td class="text-end">{{ number_format($doc['count']) }}</td>
                            <td class="text-end">{{ $fmt($doc['procedure_amount']) }}</td>
                            <td class="text-end">{{ $fmt($doc['consultant_share']) }}</td>
                            <td class="text-end {{ $doc['balance'] >= 0 ? 'is-profit' : 'is-loss' }}">{{ $fmt($doc['balance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="hrd-empty">No IPD cases in this range.</td></tr>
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
    var docs = @json($doctors['top_by_appointments']);
    var opd = @json($appointments['by_opd']);
    var ipdDocs = @json($ipd_by_doctor->take(12)->values());

    new ApexCharts(document.querySelector('#chart-doc-appts'), {
        chart: { type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '70%' } },
        colors: ['#0f766e'],
        dataLabels: { enabled: false },
        series: [{ name: 'Appointments', data: docs.map(function (d) { return Number(d.appointments); }) }],
        xaxis: { categories: docs.map(function (d) { return d.doctor_name; }) }
    }).render();

    new ApexCharts(document.querySelector('#chart-doc-shares'), {
        chart: { type: 'bar', height: 340, stacked: true, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '70%' } },
        colors: ['#2563eb', '#f59e0b'],
        dataLabels: { enabled: false },
        series: [
            { name: 'Hospital Share', data: docs.map(function (d) { return Number(d.hospital_share); }) },
            { name: 'Consultant Share', data: docs.map(function (d) { return Number(d.consultant_share); }) }
        ],
        xaxis: { categories: docs.map(function (d) { return d.doctor_name; }) },
        tooltip: { y: { formatter: function (v) { return hrdMoney(v); } } }
    }).render();

    new ApexCharts(document.querySelector('#chart-opd-mix'), {
        chart: { type: 'donut', height: 300, fontFamily: 'inherit' },
        labels: opd.map(function (r) { return r.opd_name; }),
        series: opd.map(function (r) { return Number(r.total); }),
        colors: ['#2563eb', '#0f766e', '#7c3aed', '#c2410c', '#0891b2', '#ca8a04'],
        legend: { position: 'bottom' }
    }).render();

    new ApexCharts(document.querySelector('#chart-ipd-docs'), {
        chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '50%' } },
        colors: ['#c2410c'],
        dataLabels: { enabled: false },
        series: [{ name: 'Cases', data: ipdDocs.map(function (d) { return Number(d.count); }) }],
        xaxis: { categories: ipdDocs.map(function (d) { return d.doctor; }), labels: { rotate: -30 } }
    }).render();
});
</script>
@endpush
