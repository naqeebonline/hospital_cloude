@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@php
    $fmt = function ($n) {
        return number_format((float) $n, 2);
    };
    $moneyClass = function ($n) {
        return ((float) $n) >= 0 ? 'is-profit' : 'is-loss';
    };
@endphp

@push('stylesheets')
<style>
    .hs {
        --hs-ink: #1e293b;
        --hs-muted: #64748b;
        --hs-line: #e2e8f0;
        --hs-bg: #f8fafc;
        --hs-accent: #0f766e;
        --hs-accent-soft: #ccfbf1;
        --hs-profit: #15803d;
        --hs-loss: #b91c1c;
        --hs-card: #ffffff;
        color: var(--hs-ink);
        padding-bottom: 2rem;
    }

    .hs .hs-header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .hs .hs-header h4 {
        margin: 0;
        font-weight: 700;
        letter-spacing: -0.02em;
    }

    .hs .hs-header p {
        margin: .35rem 0 0;
        color: var(--hs-muted);
        font-size: .95rem;
    }

    .hs .hs-range-chip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        background: var(--hs-accent-soft);
        color: var(--hs-accent);
        border-radius: 999px;
        padding: .4rem .85rem;
        font-size: .82rem;
        font-weight: 600;
    }

    .hs .hs-filter {
        background: var(--hs-card);
        border: 1px solid var(--hs-line);
        border-radius: .9rem;
        padding: 1rem 1.15rem;
        margin-bottom: 1.25rem;
    }

    .hs .hs-filter .form-label {
        font-size: .72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--hs-muted);
        margin-bottom: .35rem;
    }

    .hs .hs-filter .form-control,
    .hs .hs-filter .form-select {
        border-radius: .65rem;
        border-color: #cbd5e1;
        min-height: 2.55rem;
    }

    .hs .hs-summary {
        display: grid;
        grid-template-columns: 1.4fr repeat(4, 1fr);
        gap: .85rem;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 991.98px) {
        .hs .hs-summary {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media (max-width: 575.98px) {
        .hs .hs-summary {
            grid-template-columns: 1fr;
        }
    }

    .hs .hs-summary-main,
    .hs .hs-summary-item {
        background: var(--hs-card);
        border: 1px solid var(--hs-line);
        border-radius: .9rem;
        padding: 1rem 1.1rem;
    }

    .hs .hs-summary-main {
        background: linear-gradient(145deg, #0f766e 0%, #134e4a 100%);
        border: 0;
        color: #fff;
    }

    .hs .hs-summary-main .k {
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .06em;
        opacity: .85;
        margin-bottom: .25rem;
    }

    .hs .hs-summary-main .v {
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .hs .hs-summary-main .hint {
        margin-top: .45rem;
        font-size: .78rem;
        opacity: .88;
        line-height: 1.35;
    }

    .hs .hs-summary-item .k {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--hs-muted);
        font-weight: 700;
        margin-bottom: .3rem;
    }

    .hs .hs-summary-item .v {
        font-size: 1.2rem;
        font-weight: 700;
    }

    .hs .hs-section {
        background: var(--hs-card);
        border: 1px solid var(--hs-line);
        border-radius: .9rem;
        margin-bottom: 1.15rem;
        overflow: hidden;
    }

    .hs .hs-section-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .95rem 1.15rem;
        border-bottom: 1px solid var(--hs-line);
        background: var(--hs-bg);
    }

    .hs .hs-section-head .left {
        display: flex;
        align-items: center;
        gap: .75rem;
    }

    .hs .hs-badge {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: .65rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .hs .hs-badge.appt { background: #2563eb; }
    .hs .hs-badge.pharm { background: #0f766e; }
    .hs .hs-badge.lab { background: #7c3aed; }
    .hs .hs-badge.ipd { background: #c2410c; }

    .hs .hs-section-head h5 {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
    }

    .hs .hs-section-head .sub {
        margin: .15rem 0 0;
        color: var(--hs-muted);
        font-size: .82rem;
    }

    .hs .hs-section-body {
        padding: 1.1rem 1.15rem 1.2rem;
    }

    .hs .hs-metrics {
        display: grid;
        gap: .75rem;
        margin-bottom: 1rem;
    }

    .hs .hs-metrics.cols-4 { grid-template-columns: repeat(4, 1fr); }
    .hs .hs-metrics.cols-6 { grid-template-columns: repeat(6, 1fr); }

    @media (max-width: 991.98px) {
        .hs .hs-metrics.cols-4,
        .hs .hs-metrics.cols-6 {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 575.98px) {
        .hs .hs-metrics.cols-4,
        .hs .hs-metrics.cols-6 {
            grid-template-columns: 1fr;
        }
    }

    .hs .hs-metric {
        background: var(--hs-bg);
        border: 1px solid var(--hs-line);
        border-radius: .75rem;
        padding: .85rem .95rem;
    }

    .hs .hs-metric .label {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--hs-muted);
        font-weight: 700;
        margin-bottom: .25rem;
    }

    .hs .hs-metric .value {
        font-size: 1.1rem;
        font-weight: 700;
        word-break: break-word;
    }

    .hs .is-profit { color: var(--hs-profit) !important; }
    .hs .is-loss { color: var(--hs-loss) !important; }

    .hs .hs-table-wrap {
        border: 1px solid var(--hs-line);
        border-radius: .75rem;
        overflow: auto;
    }

    .hs table.hs-table {
        margin: 0;
        width: 100%;
    }

    .hs table.hs-table thead th {
        background: #f1f5f9;
        border-bottom: 1px solid var(--hs-line);
        color: var(--hs-muted);
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        white-space: nowrap;
        padding: .7rem .75rem;
        font-weight: 700;
    }

    .hs table.hs-table td {
        padding: .7rem .75rem;
        border-top: 1px solid var(--hs-line);
        vertical-align: middle;
        font-size: .9rem;
    }

    .hs table.hs-table tfoot td {
        background: #f8fafc;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
    }

    .hs .hs-empty {
        text-align: center;
        color: var(--hs-muted);
        padding: 1.75rem .5rem;
    }

    .hs .btn-view {
        border-radius: .5rem;
        font-size: .78rem;
        padding: .2rem .55rem;
    }
</style>
@endpush

@section('content')
<div class="container-xxl flex-grow-1 hs px-3 px-md-4 py-4">
    <div class="hs-header">
        <div>
            <h4>Hospital Owner Statistics</h4>
            <p>One place to review appointments, pharmacy, lab, and IPD results.</p>
        </div>
        <span class="hs-range-chip">
            <i class="bx bx-calendar"></i>
            {{ $date_range_label }}
        </span>
    </div>

    <div class="hs-filter">
        <form method="GET" action="{{ route('reports.hospital_statistics') }}" id="hs-filter-form" class="row g-3 align-items-end">
            <div class="col-md-3 col-lg-2">
                <label for="quick_range" class="form-label">Quick Range</label>
                <select id="quick_range" class="form-select">
                    <option value="">Custom dates</option>
                    <option value="today">Today</option>
                    <option value="yesterday">Yesterday</option>
                    <option value="week">This Week</option>
                    <option value="month">This Month</option>
                    <option value="last_month">Last Month</option>
                    <option value="year">This Year</option>
                </select>
            </div>
            <div class="col-md-3 col-lg-3">
                <label for="from_date" class="form-label">From Date</label>
                <input type="date" id="from_date" name="from_date" class="form-control"
                       value="{{ $from_date }}" required>
            </div>
            <div class="col-md-3 col-lg-3">
                <label for="to_date" class="form-label">To Date</label>
                <input type="date" id="to_date" name="to_date" class="form-control"
                       value="{{ $to_date }}" required>
            </div>
            <div class="col-md-3 col-lg-4">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bx bx-refresh me-1"></i> Apply Filter
                </button>
            </div>
        </form>
    </div>

    <div class="hs-summary">
        <div class="hs-summary-main">
            <div class="k">Owner Combined Result</div>
            <div class="v {{ $moneyClass($overview['combined_profit']) }}" style="color:#fff !important;">
                Rs {{ $fmt($overview['combined_profit']) }}
            </div>
            <div class="hint">Hospital share + IPD balance + Pharmacy profit + Lab profit</div>
        </div>
        <div class="hs-summary-item">
            <div class="k">Appointments</div>
            <div class="v">Rs {{ $fmt($overview['appointments_hospital_share']) }}</div>
        </div>
        <div class="hs-summary-item">
            <div class="k">IPD Balance</div>
            <div class="v {{ $moneyClass($overview['ipd_balance']) }}">Rs {{ $fmt($overview['ipd_balance']) }}</div>
        </div>
        <div class="hs-summary-item">
            <div class="k">Pharmacy Profit</div>
            <div class="v {{ $moneyClass($overview['pharmacy_profit']) }}">Rs {{ $fmt($overview['pharmacy_profit']) }}</div>
        </div>
        <div class="hs-summary-item">
            <div class="k">Lab Profit</div>
            <div class="v {{ $moneyClass($overview['lab_profit']) }}">Rs {{ $fmt($overview['lab_profit']) }}</div>
        </div>
    </div>

    {{-- Appointments --}}
    <section class="hs-section">
        <div class="hs-section-head">
            <div class="left">
                <span class="hs-badge appt"><i class="bx bx-calendar-check"></i></span>
                <div>
                    <h5>1. Appointments</h5>
                    <p class="sub">OPD fee split by appointment date</p>
                </div>
            </div>
        </div>
        <div class="hs-section-body">
            <div class="hs-metrics cols-4">
                <div class="hs-metric">
                    <div class="label">Total Appointments</div>
                    <div class="value">{{ number_format($appointments['total_appointments']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Total Amount</div>
                    <div class="value">Rs {{ $fmt($appointments['total_amount']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Hospital Share</div>
                    <div class="value">Rs {{ $fmt($appointments['hospital_share']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Consultant Share</div>
                    <div class="value">Rs {{ $fmt($appointments['consultant_share']) }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Pharmacy --}}
    <section class="hs-section">
        <div class="hs-section-head">
            <div class="left">
                <span class="hs-badge pharm"><i class="bx bx-plus-medical"></i></span>
                <div>
                    <h5>2. Pharmacy</h5>
                    <p class="sub">Sale vs purchase cost · net of returns &amp; discount</p>
                </div>
            </div>
        </div>
        <div class="hs-section-body">
            <div class="hs-metrics cols-4">
                <div class="hs-metric">
                    <div class="label">Revenue</div>
                    <div class="value">Rs {{ $fmt($pharmacy['total_revenue']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Cost</div>
                    <div class="value">Rs {{ $fmt($pharmacy['total_cost']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Discount</div>
                    <div class="value">Rs {{ $fmt($pharmacy['total_discount']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Net Profit ({{ $pharmacy['profit_margin'] }}%)</div>
                    <div class="value {{ $moneyClass($pharmacy['net_profit']) }}">Rs {{ $fmt($pharmacy['net_profit']) }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Lab --}}
    <section class="hs-section">
        <div class="hs-section-head">
            <div class="left">
                <span class="hs-badge lab"><i class="bx bx-test-tube"></i></span>
                <div>
                    <h5>3. Laboratory</h5>
                    <p class="sub">Each test: sale price − discount − cost (inv_amount)</p>
                </div>
            </div>
            <span class="text-muted small fw-semibold">{{ number_format($lab['totals']['count']) }} tests</span>
        </div>
        <div class="hs-section-body">
            <div class="hs-metrics cols-4">
                <div class="hs-metric">
                    <div class="label">Total Cost</div>
                    <div class="value">Rs {{ $fmt($lab['totals']['cost']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Total Sale</div>
                    <div class="value">Rs {{ $fmt($lab['totals']['sale']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Net Sale</div>
                    <div class="value">Rs {{ $fmt($lab['totals']['net_sale']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Lab Profit</div>
                    <div class="value {{ $moneyClass($lab['totals']['profit']) }}">Rs {{ $fmt($lab['totals']['profit']) }}</div>
                </div>
            </div>

            <div class="hs-table-wrap">
                <table class="table hs-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Patient</th>
                        <th>Investigation</th>
                        <th class="text-end">Cost</th>
                        <th class="text-end">Sale</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Sale</th>
                        <th class="text-end">Profit</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($lab['items'] as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $row['inv_date'] ? \Carbon\Carbon::parse($row['inv_date'])->format('d-m-Y') : '—' }}</td>
                            <td>{{ $row['patient_name'] }}</td>
                            <td>{{ $row['investigation'] }}</td>
                            <td class="text-end">{{ $fmt($row['cost']) }}</td>
                            <td class="text-end">{{ $fmt($row['sale']) }}</td>
                            <td class="text-end">{{ $fmt($row['discount']) }}</td>
                            <td class="text-end">{{ $fmt($row['net_sale']) }}</td>
                            <td class="text-end {{ $moneyClass($row['profit']) }}">{{ $fmt($row['profit']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="hs-empty">No lab investigations in this date range.</td></tr>
                    @endforelse
                    </tbody>
                    @if(count($lab['items']))
                        <tfoot>
                        <tr>
                            <td colspan="4" class="text-end">Totals</td>
                            <td class="text-end">{{ $fmt($lab['totals']['cost']) }}</td>
                            <td class="text-end">{{ $fmt($lab['totals']['sale']) }}</td>
                            <td class="text-end">{{ $fmt($lab['totals']['discount']) }}</td>
                            <td class="text-end">{{ $fmt($lab['totals']['net_sale']) }}</td>
                            <td class="text-end {{ $moneyClass($lab['totals']['profit']) }}">{{ $fmt($lab['totals']['profit']) }}</td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </section>

    {{-- IPD --}}
    <section class="hs-section">
        <div class="hs-section-head">
            <div class="left">
                <span class="hs-badge ipd"><i class="bx bx-hotel"></i></span>
                <div>
                    <h5>4. IPD Cases</h5>
                    <p class="sub">Case balance = Procedure − (Investigation + Medicine + Consultant + Services)</p>
                </div>
            </div>
            <span class="text-muted small fw-semibold">{{ number_format($ipd['totals']['admissions']) }} admissions</span>
        </div>
        <div class="hs-section-body">
            <div class="hs-metrics cols-6">
                <div class="hs-metric">
                    <div class="label">Procedure</div>
                    <div class="value">Rs {{ $fmt($ipd['totals']['procedure_amount']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Investigation</div>
                    <div class="value">Rs {{ $fmt($ipd['totals']['investigation']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Medicine</div>
                    <div class="value">Rs {{ $fmt($ipd['totals']['medicine']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Consultant</div>
                    <div class="value">Rs {{ $fmt($ipd['totals']['consultant_share']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Services</div>
                    <div class="value">Rs {{ $fmt($ipd['totals']['service_charges']) }}</div>
                </div>
                <div class="hs-metric">
                    <div class="label">Balance</div>
                    <div class="value {{ $moneyClass($ipd['totals']['balance']) }}">Rs {{ $fmt($ipd['totals']['balance']) }}</div>
                </div>
            </div>

            <div class="hs-table-wrap">
                <table class="table hs-table mb-0">
                    <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Admitted</th>
                        <th>Procedure</th>
                        <th>Consultant</th>
                        <th class="text-end">Procedure</th>
                        <th class="text-end">Investigation</th>
                        <th class="text-end">Medicine</th>
                        <th class="text-end">Consultant</th>
                        <th class="text-end">Services</th>
                        <th class="text-end">Balance</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($ipd['cases'] as $i => $case)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>
                                <div class="fw-semibold">{{ $case['patient_name'] }}</div>
                                @if($case['mr_no'])
                                    <small class="text-muted">{{ $case['mr_no'] }}</small>
                                @endif
                            </td>
                            <td>
                                {{ $case['admission_date'] ? \Carbon\Carbon::parse($case['admission_date'])->format('d-m-Y') : '—' }}
                                <div><small class="text-muted">{{ $case['admission_status'] }}</small></div>
                            </td>
                            <td>
                                {{ $case['procedure'] }}
                                @if($case['is_medical'])
                                    <div><small class="text-muted">{{ $case['days'] }} day(s)</small></div>
                                @endif
                            </td>
                            <td>{{ $case['consultant'] }}</td>
                            <td class="text-end">{{ $fmt($case['procedure_amount']) }}</td>
                            <td class="text-end">{{ $fmt($case['investigation']) }}</td>
                            <td class="text-end">{{ $fmt($case['medicine']) }}</td>
                            <td class="text-end">{{ $fmt($case['consultant_share']) }}</td>
                            <td class="text-end">{{ $fmt($case['service_charges']) }}</td>
                            <td class="text-end {{ $moneyClass($case['balance']) }}">{{ $fmt($case['balance']) }}</td>
                            <td class="text-end">
                                <a href="{{ $case['summary_url'] }}" class="btn btn-sm btn-outline-secondary btn-view" target="_blank">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" class="hs-empty">No IPD admissions in this date range.</td></tr>
                    @endforelse
                    </tbody>
                    @if(count($ipd['cases']))
                        <tfoot>
                        <tr>
                            <td colspan="5" class="text-end">Totals</td>
                            <td class="text-end">{{ $fmt($ipd['totals']['procedure_amount']) }}</td>
                            <td class="text-end">{{ $fmt($ipd['totals']['investigation']) }}</td>
                            <td class="text-end">{{ $fmt($ipd['totals']['medicine']) }}</td>
                            <td class="text-end">{{ $fmt($ipd['totals']['consultant_share']) }}</td>
                            <td class="text-end">{{ $fmt($ipd['totals']['service_charges']) }}</td>
                            <td class="text-end {{ $moneyClass($ipd['totals']['balance']) }}">{{ $fmt($ipd['totals']['balance']) }}</td>
                            <td></td>
                        </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        function toDateInputValue(date) {
            var y = date.getFullYear();
            var m = String(date.getMonth() + 1).padStart(2, '0');
            var d = String(date.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + d;
        }

        function applyPreset(preset) {
            var fromInput = document.getElementById('from_date');
            var toInput = document.getElementById('to_date');
            if (!preset || !fromInput || !toInput) return;

            var now = new Date();
            var from = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            var to = new Date(now.getFullYear(), now.getMonth(), now.getDate());

            if (preset === 'today') {
                // already set
            } else if (preset === 'yesterday') {
                from.setDate(from.getDate() - 1);
                to.setDate(to.getDate() - 1);
            } else if (preset === 'week') {
                var day = now.getDay() || 7;
                from.setDate(now.getDate() - day + 1);
            } else if (preset === 'month') {
                from = new Date(now.getFullYear(), now.getMonth(), 1);
            } else if (preset === 'last_month') {
                from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
                to = new Date(now.getFullYear(), now.getMonth(), 0);
            } else if (preset === 'year') {
                from = new Date(now.getFullYear(), 0, 1);
            }

            fromInput.value = toDateInputValue(from);
            toInput.value = toDateInputValue(to);
            document.getElementById('hs-filter-form').submit();
        }

        var quickRange = document.getElementById('quick_range');
        if (quickRange) {
            quickRange.addEventListener('change', function () {
                if (this.value) {
                    applyPreset(this.value);
                }
            });
        }

        ['from_date', 'to_date'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('change', function () {
                    if (quickRange) quickRange.value = '';
                });
            }
        });
    })();
</script>
@endpush
