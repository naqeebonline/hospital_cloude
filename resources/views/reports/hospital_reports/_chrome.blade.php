{{-- Shared chrome for Hospital Reports suite --}}
@php
    $fmt = $fmt ?? function ($n) {
        return number_format((float) $n, 2);
    };
@endphp

<style>
    .hrd {
        --hrd-ink: #0f172a;
        --hrd-muted: #64748b;
        --hrd-line: #e2e8f0;
        --hrd-bg: #f1f5f9;
        --hrd-card: #ffffff;
        --hrd-accent: #0f766e;
        --hrd-profit: #15803d;
        --hrd-loss: #b91c1c;
        color: var(--hrd-ink);
        padding-bottom: 2rem;
    }

    .hrd * { box-sizing: border-box; }

    .hrd-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1rem;
        align-items: flex-end;
        margin-bottom: 1rem;
    }

    .hrd-top h4 {
        margin: 0;
        font-weight: 700;
        letter-spacing: -0.02em;
    }

    .hrd-top .sub {
        margin: .3rem 0 0;
        color: var(--hrd-muted);
        font-size: .92rem;
    }

    .hrd-chip {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        background: #ccfbf1;
        color: #0f766e;
        border-radius: 999px;
        padding: .4rem .85rem;
        font-size: .8rem;
        font-weight: 700;
    }

    .hrd-nav {
        display: flex;
        flex-wrap: wrap;
        gap: .45rem;
        margin-bottom: 1rem;
        padding: .55rem;
        background: var(--hrd-card);
        border: 1px solid var(--hrd-line);
        border-radius: .85rem;
    }

    .hrd-nav a {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        padding: .5rem .85rem;
        border-radius: .65rem;
        text-decoration: none;
        color: var(--hrd-muted);
        font-weight: 600;
        font-size: .86rem;
        transition: .15s ease;
    }

    .hrd-nav a:hover {
        background: var(--hrd-bg);
        color: var(--hrd-ink);
    }

    .hrd-nav a.is-active {
        background: #0f766e;
        color: #fff;
    }

    .hrd-filter {
        background: var(--hrd-card);
        border: 1px solid var(--hrd-line);
        border-radius: .85rem;
        padding: .95rem 1.1rem;
        margin-bottom: 1.15rem;
    }

    .hrd-filter .form-label {
        font-size: .7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--hrd-muted);
        margin-bottom: .3rem;
    }

    .hrd-filter .form-control,
    .hrd-filter .form-select {
        border-radius: .6rem;
        min-height: 2.5rem;
        border-color: #cbd5e1;
    }

    .hrd-kpis {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: .75rem;
        margin-bottom: 1.15rem;
    }

    @media (max-width: 991.98px) {
        .hrd-kpis { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 575.98px) {
        .hrd-kpis { grid-template-columns: 1fr; }
    }

    .hrd-kpi {
        background: var(--hrd-card);
        border: 1px solid var(--hrd-line);
        border-radius: .85rem;
        padding: .95rem 1rem;
    }

    .hrd-kpi .k {
        font-size: .7rem;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--hrd-muted);
        font-weight: 700;
        margin-bottom: .25rem;
    }

    .hrd-kpi .v {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .hrd-kpi .hint {
        margin-top: .25rem;
        font-size: .75rem;
        color: var(--hrd-muted);
    }

    .hrd-kpi.hero {
        background: linear-gradient(145deg, #0f766e, #134e4a);
        border: 0;
        color: #fff;
    }

    .hrd-kpi.hero .k,
    .hrd-kpi.hero .hint { color: rgba(255,255,255,.8); }

    .hrd-panel {
        background: var(--hrd-card);
        border: 1px solid var(--hrd-line);
        border-radius: .85rem;
        margin-bottom: 1rem;
        overflow: hidden;
    }

    .hrd-panel-h {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: .75rem;
        padding: .85rem 1.1rem;
        border-bottom: 1px solid var(--hrd-line);
        background: #f8fafc;
    }

    .hrd-panel-h h5 {
        margin: 0;
        font-size: .95rem;
        font-weight: 700;
    }

    .hrd-panel-h .sub {
        margin: .15rem 0 0;
        font-size: .78rem;
        color: var(--hrd-muted);
    }

    .hrd-panel-b { padding: 1rem 1.1rem; }

    .hrd-chart {
        min-height: 300px;
    }

    .hrd-chart.sm { min-height: 260px; }

    .hrd .is-profit { color: var(--hrd-profit) !important; }
    .hrd .is-loss { color: var(--hrd-loss) !important; }

    .hrd-table-wrap {
        border: 1px solid var(--hrd-line);
        border-radius: .7rem;
        overflow: auto;
    }

    .hrd table.hrd-table {
        width: 100%;
        margin: 0;
    }

    .hrd table.hrd-table thead th {
        background: #f1f5f9;
        font-size: .7rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: var(--hrd-muted);
        white-space: nowrap;
        padding: .65rem .7rem;
        border-bottom: 1px solid var(--hrd-line);
        font-weight: 700;
    }

    .hrd table.hrd-table td {
        padding: .65rem .7rem;
        border-top: 1px solid var(--hrd-line);
        font-size: .88rem;
        vertical-align: middle;
    }

    .hrd table.hrd-table tfoot td {
        background: #f8fafc;
        font-weight: 700;
        border-top: 2px solid #cbd5e1;
    }

    .hrd-empty {
        text-align: center;
        color: var(--hrd-muted);
        padding: 1.5rem;
    }
</style>

<div class="hrd-top">
    <div>
        <h4>{{ $page_title ?? 'Hospital Reports' }}</h4>
        <p class="sub">Comprehensive hospital performance reporting — read-only from live data.</p>
    </div>
    <span class="hrd-chip"><i class="bx bx-calendar"></i> {{ $date_range_label }}</span>
</div>

<nav class="hrd-nav" aria-label="Hospital report sections">
    @foreach($report_nav as $item)
        <a href="{{ route($item['route'], request()->only(['from_date', 'to_date'])) }}"
           class="{{ ($active_report ?? '') === $item['key'] ? 'is-active' : '' }}">
            <i class="bx {{ $item['icon'] }}"></i>
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>

<div class="hrd-filter">
    <form method="GET" action="{{ url()->current() }}" id="hrd-filter-form" class="row g-3 align-items-end">
        <div class="col-md-3 col-lg-2">
            <label class="form-label" for="quick_range">Quick Range</label>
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
            <label class="form-label" for="from_date">From Date</label>
            <input type="date" class="form-control" id="from_date" name="from_date" value="{{ $from_date }}" required>
        </div>
        <div class="col-md-3 col-lg-3">
            <label class="form-label" for="to_date">To Date</label>
            <input type="date" class="form-control" id="to_date" name="to_date" value="{{ $to_date }}" required>
        </div>
        <div class="col-md-3 col-lg-4">
            <button type="submit" class="btn btn-primary w-100">
                <i class="bx bx-filter-alt me-1"></i> Apply Filter
            </button>
        </div>
    </form>
</div>
