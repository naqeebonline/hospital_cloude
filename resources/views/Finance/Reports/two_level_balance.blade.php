<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Two-Level Balance Report</title>
    <style>
        :root {
            --ink: #1a2332;
            --muted: #5c6b7a;
            --line: #d5dde5;
            --bg: #eef2f6;
            --card: #ffffff;
            --accent: #0d6e6e;
            --accent-soft: #e6f3f3;
            --positive: #0f766e;
            --negative: #b91c1c;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 20px;
            font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            background:
                radial-gradient(circle at top right, rgba(13, 110, 110, 0.08), transparent 28%),
                var(--bg);
            color: var(--ink);
            font-size: 13px;
        }

        .page {
            max-width: 1220px;
            margin: 0 auto;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 28px rgba(26, 35, 50, 0.07);
        }

        .page-header {
            padding: 22px 28px 16px;
            border-bottom: 1px solid var(--line);
            background: linear-gradient(180deg, #fbfdff 0%, #ffffff 100%);
        }

        .page-header h1 {
            margin: 0 0 4px;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .page-header .company {
            font-size: 14px;
            color: var(--accent);
            font-weight: 700;
        }

        .page-header .subtitle {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
            max-width: 820px;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: end;
            justify-content: space-between;
            padding: 14px 28px;
            background: var(--accent-soft);
            border-bottom: 1px solid var(--line);
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: end;
        }

        .filters label {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .filters input[type="date"],
        .filters select {
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 13px;
            min-width: 150px;
            background: #fff;
            color: var(--ink);
        }

        .filters select {
            min-width: 190px;
            max-width: 280px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            border-radius: 6px;
            padding: 9px 14px;
            font-size: 13px;
            font-weight: 650;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            background: var(--accent);
        }

        .btn-secondary { background: #334155; }
        .btn-ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
        .btn-clear { background: #64748b; }

        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .content { padding: 18px 28px 26px; }

        .note {
            margin: 0 0 14px;
            padding: 10px 12px;
            border-left: 3px solid var(--accent);
            background: #f7fbfb;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .active-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #e2e8f0;
            color: #334155;
            font-size: 11px;
            font-weight: 650;
        }

        .badge strong { font-weight: 700; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }

        .stat {
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 14px 16px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        }

        .stat .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            font-weight: 700;
        }

        .stat .value {
            margin-top: 6px;
            font-size: 18px;
            font-weight: 750;
            font-variant-numeric: tabular-nums;
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin: 16px 0 8px;
        }

        .section-title {
            margin: 0;
            font-size: 14px;
            font-weight: 750;
        }

        .section-hint {
            color: var(--muted);
            font-size: 11px;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            font-variant-numeric: tabular-nums;
        }

        table.report th,
        table.report td {
            border: 1px solid var(--line);
            padding: 8px 10px;
            text-align: left;
            vertical-align: middle;
        }

        table.report th {
            background: #e8eef3;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #334155;
            white-space: nowrap;
        }

        table.report td.num,
        table.report th.num { text-align: right; }

        table.report tbody tr:nth-child(even) { background: #fbfcfd; }
        table.report tbody tr:hover { background: #f0f7f7; }
        table.report tbody tr.is-active-type { background: #ecfeff !important; }
        table.report tbody tr.is-selected-head { background: #f0fdf4 !important; }

        .type-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            background: #e2e8f0;
            color: #334155;
        }

        .type-asset { background: #dbeafe; color: #1e40af; }
        .type-liability { background: #ffedd5; color: #9a3412; }
        .type-income { background: #dcfce7; color: #166534; }
        .type-expense { background: #fee2e2; color: #991b1b; }
        .type-capital { background: #ede9fe; color: #5b21b6; }

        .pos { color: var(--positive); font-weight: 700; }
        .neg { color: var(--negative); font-weight: 700; }

        .link-balance {
            color: var(--accent);
            font-weight: 750;
            text-decoration: none;
            border-bottom: 1px dashed var(--accent);
        }

        .link-balance:hover { color: #095555; }

        .type-link {
            color: inherit;
            text-decoration: none;
        }

        .type-link:hover .type-pill {
            box-shadow: 0 0 0 2px rgba(13, 110, 110, 0.2);
        }

        .muted { color: var(--muted); font-size: 11px; }

        .totals-row td {
            background: #eef4f4 !important;
            font-weight: 750;
        }

        footer.page-footer {
            padding: 12px 28px 18px;
            color: var(--muted);
            font-size: 11px;
            border-top: 1px solid var(--line);
        }

        @media (max-width: 980px) {
            .summary-grid { grid-template-columns: 1fr 1fr; }
            .filters select { min-width: 160px; max-width: 100%; }
        }

        @media print {
            @page { size: A4 landscape; margin: 8mm; }

            body {
                background: #fff !important;
                padding: 0 !important;
                font-size: 9px !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .page {
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
                max-width: none !important;
            }

            .no-print { display: none !important; }

            .page-header { padding: 0 0 6px !important; }
            .page-header h1 { font-size: 13px !important; }
            .content { padding: 6px 0 0 !important; }
            .note, .formula { font-size: 8px !important; padding: 4px 6px !important; margin-bottom: 6px !important; }
            .summary-grid { gap: 4px !important; margin-bottom: 6px !important; }
            .stat { padding: 5px 6px !important; border-radius: 0 !important; }
            .stat .label { font-size: 7px !important; }
            .stat .value { font-size: 10px !important; }
            .section-head { margin: 6px 0 3px !important; }
            .section-title { font-size: 10px !important; }
            table.report th, table.report td { padding: 2px 4px !important; font-size: 8px !important; }
            table.report th { font-size: 7px !important; }
            a.link-balance { color: inherit !important; border: none !important; }
            footer.page-footer { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $cls = fn ($n) => ((float) $n) < 0 ? 'neg' : 'pos';
    $accountType = $account_type ?? '';
    $headId = (int) ($head_id ?? 0);
    $selectedHead = collect($level2Heads ?? [])->firstWhere('id', $headId);
@endphp

<div class="page">
    <div class="page-header">
        <div class="company">{{ env('COMPANY_NAME', 'Hospital') }}</div>
        <h1>Two-Level Chart of Accounts Balance</h1>
        <div class="subtitle">
            Opening balance before the from-date, period activity, and closing balance for each Level-2 head.
            Use <strong>Account Type</strong> and <strong>Level-2 Head</strong> filters to focus the report.
            Click a closing balance for entry-wise details.
        </div>
    </div>

    <form class="toolbar" method="GET" action="{{ route('pos.twoLevelBalanceReport') }}" id="balance-filter-form">
        <div class="filters">
            <div>
                <label for="from_date">From Date</label>
                <input type="date" id="from_date" name="from_date" value="{{ $from_date }}" required>
            </div>
            <div>
                <label for="to_date">To Date</label>
                <input type="date" id="to_date" name="to_date" value="{{ $to_date }}" required>
            </div>
            <div>
                <label for="account_type">Account Type</label>
                <select name="account_type" id="account_type">
                    <option value="">All types</option>
                    @foreach(['asset','liability','income','expense','capital'] as $typeOption)
                        <option value="{{ $typeOption }}" @selected($accountType === $typeOption)>
                            {{ ucfirst($typeOption) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="head_id">Level-2 Head</label>
                <select name="head_id" id="head_id">
                    <option value="">All level-2 heads</option>
                    @foreach($level2Heads as $h)
                        <option
                            value="{{ $h->id }}"
                            data-type="{{ $h->type }}"
                            @selected($headId === (int) $h->id)
                        >
                            {{ $h->head_code ? $h->head_code . ' — ' : '' }}{{ $h->name }} ({{ ucfirst($h->type) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Apply</button>
            @if(!empty($has_filters))
                <a class="btn btn-clear" href="{{ $clear_url }}">Clear Filters</a>
            @endif
        </div>
        <div class="actions no-print">
            <a class="btn" href="{{ route('finance-heads.index') }}" target="_blank" title="Create or manage finance heads">
                + Create Heads
            </a>
            <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
        </div>
    </form>

    <div class="content">
        <p class="note">
            Period: <strong>{{ \Carbon\Carbon::parse($from_date)->format('d M Y') }}</strong>
            to <strong>{{ \Carbon\Carbon::parse($to_date)->format('d M Y') }}</strong>.
            Opening = postings before from-date.
            Assets/Expenses = Debit − Credit;
            Liabilities/Income/Capital = Credit − Debit.
        </p>

        @if(!empty($has_filters))
            <div class="active-filters no-print">
                @if($accountType !== '')
                    <span class="badge">Type: <strong>{{ ucfirst($accountType) }}</strong></span>
                @endif
                @if($selectedHead)
                    <span class="badge">Head: <strong>{{ $selectedHead->name }}</strong></span>
                @endif
            </div>
        @endif

        <div class="summary-grid">
            <div class="stat">
                <div class="label">{{ !empty($has_filters) ? 'Filtered Opening' : 'Total Opening' }}</div>
                <div class="value {{ $cls($summary['opening']) }}">{{ $fmt($summary['opening']) }}</div>
            </div>
            <div class="stat">
                <div class="label">Period Debit</div>
                <div class="value">{{ $fmt($summary['period_debit']) }}</div>
            </div>
            <div class="stat">
                <div class="label">Period Credit</div>
                <div class="value">{{ $fmt($summary['period_credit']) }}</div>
            </div>
            <div class="stat">
                <div class="label">{{ !empty($has_filters) ? 'Filtered Closing' : 'Total Closing' }}</div>
                <div class="value {{ $cls($summary['closing']) }}">{{ $fmt($summary['closing']) }}</div>
            </div>
        </div>

        <div class="section-head">
            <h2 class="section-title">
                Summary by Account Type
                @if(!empty($has_filters))
                    <span class="badge" style="margin-left:6px;">Filtered</span>
                @endif
            </h2>
            <div class="section-hint no-print">Click a type to filter · Clear filters to show all</div>
        </div>
        <table class="report" style="margin-bottom: 16px;">
            <thead>
            <tr>
                <th>Type</th>
                <th class="num">Heads</th>
                <th class="num">Opening</th>
                <th class="num">Period Debit</th>
                <th class="num">Period Credit</th>
                <th class="num">Closing</th>
            </tr>
            </thead>
            <tbody>
            @forelse($byType as $t)
                @php
                    $typeFilterUrl = route('pos.twoLevelBalanceReport', array_filter([
                        'from_date' => $from_date,
                        'to_date' => $to_date,
                        'account_type' => $t['type'],
                        'head_id' => null,
                    ]));
                @endphp
                <tr class="{{ $accountType === $t['type'] ? 'is-active-type' : '' }}">
                    <td>
                        <a class="type-link" href="{{ $typeFilterUrl }}" title="Filter by {{ ucfirst($t['type']) }}">
                            <span class="type-pill type-{{ $t['type'] }}">{{ ucfirst($t['type']) }}</span>
                        </a>
                    </td>
                    <td class="num">{{ $t['heads'] }}</td>
                    <td class="num {{ $cls($t['opening']) }}">{{ $fmt($t['opening']) }}</td>
                    <td class="num">{{ $fmt($t['period_debit']) }}</td>
                    <td class="num">{{ $fmt($t['period_credit']) }}</td>
                    <td class="num {{ $cls($t['closing']) }}">{{ $fmt($t['closing']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding: 16px;">No account-type totals available.</td>
                </tr>
            @endforelse
            </tbody>
        </table>

        <div class="section-head">
            <h2 class="section-title">
                Level-2 Heads — Opening → Period → Closing
                @if(!empty($has_filters))
                    <span class="badge" style="margin-left:6px;">Filtered ({{ count($report) }})</span>
                @endif
            </h2>
            <div class="section-hint no-print">{{ count($report) }} head(s) shown</div>
        </div>

        <table class="report">
            <thead>
            <tr>
                <th style="width: 70px;">Code</th>
                <th>Head Name</th>
                <th style="width: 90px;">Type</th>
                <th class="num">Opening Balance</th>
                <th class="num">Period Debit</th>
                <th class="num">Period Credit</th>
                <th class="num">Period Net</th>
                <th class="num">Closing Balance</th>
                <th class="num no-print">Entries</th>
            </tr>
            </thead>
            <tbody>
            @forelse($report as $row)
                <tr class="{{ $headId === (int) $row['id'] ? 'is-selected-head' : '' }}">
                    <td>{{ $row['head_code'] ?: '—' }}</td>
                    <td>
                        <div>{{ $row['name'] }}</div>
                        <div class="muted">{{ $row['child_count'] }} child head(s)</div>
                    </td>
                    <td><span class="type-pill type-{{ $row['type'] }}">{{ $row['type_label'] }}</span></td>
                    <td class="num {{ $cls($row['opening_balance']) }}">{{ $fmt($row['opening_balance']) }}</td>
                    <td class="num">{{ $fmt($row['period_debit']) }}</td>
                    <td class="num">{{ $fmt($row['period_credit']) }}</td>
                    <td class="num {{ $cls($row['period_movement']) }}">{{ $fmt($row['period_movement']) }}</td>
                    <td class="num">
                        <a class="link-balance {{ $cls($row['closing_balance']) }}"
                           href="{{ $row['detail_url'] }}"
                           title="View entry-wise details">
                            {{ $fmt($row['closing_balance']) }}
                        </a>
                    </td>
                    <td class="num no-print">
                        <a class="link-balance" href="{{ $row['detail_url'] }}">{{ $row['entry_count'] }}</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align:center; padding: 24px;">
                        No Level-2 heads match the selected filters.
                    </td>
                </tr>
            @endforelse
            </tbody>
            @if(count($report))
                <tfoot>
                <tr class="totals-row">
                    <td colspan="3">Totals ({{ !empty($has_filters) ? 'filtered' : 'all Level-2' }})</td>
                    <td class="num {{ $cls($summary['opening']) }}">{{ $fmt($summary['opening']) }}</td>
                    <td class="num">{{ $fmt($summary['period_debit']) }}</td>
                    <td class="num">{{ $fmt($summary['period_credit']) }}</td>
                    <td class="num">{{ $fmt($summary['closing'] - $summary['opening']) }}</td>
                    <td class="num {{ $cls($summary['closing']) }}">{{ $fmt($summary['closing']) }}</td>
                    <td class="num no-print">—</td>
                </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <footer class="page-footer">
        Generated {{ now()->format('d M Y h:i A') }} ·
        Account-type summary and Level-2 heads both follow the selected filters (all when no filter).
    </footer>
</div>

<script>
    (function () {
        var typeSelect = document.getElementById('account_type');
        var headSelect = document.getElementById('head_id');
        if (!typeSelect || !headSelect) return;

        function filterHeadOptions() {
            var type = (typeSelect.value || '').toLowerCase();
            var options = headSelect.querySelectorAll('option');
            var selectedStillVisible = false;

            options.forEach(function (opt) {
                if (!opt.value) {
                    opt.hidden = false;
                    return;
                }
                var optType = (opt.getAttribute('data-type') || '').toLowerCase();
                var show = !type || optType === type;
                opt.hidden = !show;
                if (show && opt.selected) selectedStillVisible = true;
            });

            if (!selectedStillVisible) {
                headSelect.value = '';
            }
        }

        typeSelect.addEventListener('change', filterHeadOptions);
        filterHeadOptions();
    })();
</script>
</body>
</html>
