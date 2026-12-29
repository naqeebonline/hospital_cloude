<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Balance Details — {{ $head->name }}@if(!empty($filter_label)) — {{ $filter_label }}@endif</title>
    <style>
        :root {
            --ink: #1a2332;
            --muted: #5c6b7a;
            --line: #d5dde5;
            --bg: #f4f7fa;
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
            background: var(--bg);
            color: var(--ink);
            font-size: 13px;
        }

        .page {
            max-width: 1180px;
            margin: 0 auto;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(26, 35, 50, 0.06);
        }

        .page-header {
            padding: 18px 24px 14px;
            border-bottom: 1px solid var(--line);
        }

        .page-header h1 {
            margin: 4px 0;
            font-size: 20px;
            font-weight: 650;
        }

        .company { color: var(--accent); font-weight: 600; font-size: 14px; }
        .meta { color: var(--muted); font-size: 12px; margin-top: 4px; }

        .toolbar {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            align-items: end;
            padding: 12px 24px;
            background: var(--accent-soft);
            border-bottom: 1px solid var(--line);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: end;
        }

        .filter-form label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .filter-form select {
            min-width: 260px;
            max-width: 420px;
            border: 1px solid var(--line);
            border-radius: 6px;
            padding: 8px 10px;
            font-size: 13px;
            background: #fff;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border: none;
            border-radius: 6px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
            background: var(--accent);
        }

        .btn-secondary { background: #334155; }
        .btn-ghost { background: #fff; color: var(--ink); border: 1px solid var(--line); }
        .btn-clear { background: #64748b; }

        .actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .content { padding: 16px 24px 24px; }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 14px;
        }

        .stat {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 12px 14px;
            background: #fafcfd;
        }

        .stat .label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--muted);
            font-weight: 600;
        }

        .stat .value {
            margin-top: 4px;
            font-size: 17px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .formula {
            margin: 0 0 12px;
            padding: 8px 10px;
            border-left: 3px solid var(--accent);
            background: #f7fbfb;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .filter-badge {
            display: inline-block;
            margin-left: 6px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1e40af;
            font-size: 11px;
            font-weight: 600;
        }

        .section-title {
            margin: 14px 0 8px;
            font-size: 14px;
            font-weight: 700;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            font-variant-numeric: tabular-nums;
        }

        table.report th,
        table.report td {
            border: 1px solid var(--line);
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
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
        table.report tbody tr.is-selected { background: #ecfeff !important; }

        .opening-row td { background: #fff7ed !important; font-weight: 600; }
        .closing-row td { background: #eef4f4 !important; font-weight: 700; }

        .pos { color: var(--positive); font-weight: 600; }
        .neg { color: var(--negative); font-weight: 600; }
        .muted { color: var(--muted); font-size: 11px; }

        @media (max-width: 900px) {
            .summary-grid { grid-template-columns: 1fr 1fr; }
            .filter-form select { min-width: 100%; }
        }

        /* Compact print: fit more rows per page */
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 7mm;
            }

            html, body {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 9px !important;
                color: #000 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .page {
                max-width: none !important;
                margin: 0 !important;
                border: none !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
            }

            .no-print { display: none !important; }

            .page-header {
                padding: 0 0 4px !important;
                border-bottom: 1px solid #999 !important;
            }

            .page-header h1 {
                font-size: 12px !important;
                margin: 1px 0 !important;
            }

            .company { font-size: 10px !important; }
            .meta { font-size: 8px !important; margin-top: 1px !important; }

            .content { padding: 4px 0 0 !important; }

            .formula {
                margin: 4px 0 6px !important;
                padding: 3px 6px !important;
                font-size: 8px !important;
                line-height: 1.25 !important;
            }

            .summary-grid {
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 4px !important;
                margin-bottom: 6px !important;
            }

            .stat {
                padding: 4px 6px !important;
                border-radius: 0 !important;
            }

            .stat .label { font-size: 7px !important; }
            .stat .value { font-size: 10px !important; margin-top: 1px !important; }

            .section-title {
                margin: 6px 0 3px !important;
                font-size: 9px !important;
            }

            .filter-badge {
                font-size: 8px !important;
                padding: 0 5px !important;
            }

            table.report th,
            table.report td {
                padding: 2px 3px !important;
                border-color: #bbb !important;
                font-size: 8px !important;
                line-height: 1.2 !important;
                vertical-align: middle !important;
            }

            table.report th {
                font-size: 7px !important;
                background: #e5e5e5 !important;
            }

            .muted { font-size: 7px !important; }

            /* Collapse multi-line cells for density */
            table.report td div { display: inline; }
            table.report td div.muted::before { content: " · "; }

            table.report tbody tr:nth-child(even) { background: #f7f7f7 !important; }
            table.report tbody tr.is-selected { background: #efefef !important; }

            .opening-row td,
            .closing-row td { background: #ececec !important; }

            /* Avoid breaking rows across pages awkwardly */
            table.report { page-break-inside: auto; }
            table.report tr { page-break-inside: avoid; page-break-after: auto; }
            thead { display: table-header-group; }
            tfoot { display: table-footer-group; }
        }
    </style>
</head>
<body>
@php
    $fmt = fn ($n) => number_format((float) $n, 2);
    $cls = fn ($n) => ((float) $n) < 0 ? 'neg' : 'pos';
    $type = strtolower((string) $head->type);
    $childHeadId = (int) ($child_head_id ?? 0);
@endphp

<div class="page">
    <div class="page-header">
        <div class="company">{{ env('COMPANY_NAME', 'Hospital') }}</div>
        <h1>
            {{ $head->name }}
            @if(!empty($filter_label))
                <span class="filter-badge">{{ $filter_label }}</span>
            @endif
        </h1>
        <div class="meta">
            Code: <strong>{{ $head->head_code ?: '—' }}</strong>
            · Type: <strong>{{ ucfirst($head->type) }}</strong>
            · Period: <strong>{{ \Carbon\Carbon::parse($from_date)->format('d M Y') }}</strong>
            to <strong>{{ \Carbon\Carbon::parse($to_date)->format('d M Y') }}</strong>
            @if($childHeadId > 0)
                · Filtered child head
            @else
                · All child heads
            @endif
        </div>
    </div>

    <div class="toolbar no-print">
        <form class="filter-form" method="GET" action="{{ route('pos.twoLevelBalanceReport.details', ['head' => $head->id]) }}">
            <input type="hidden" name="from_date" value="{{ $from_date }}">
            <input type="hidden" name="to_date" value="{{ $to_date }}">
            <div>
                <label for="child_head_id">Child Head Filter</label>
                <select name="child_head_id" id="child_head_id">
                    <option value="">All child heads</option>
                    @foreach($childHeads as $child)
                        <option value="{{ $child->id }}" @selected($childHeadId === (int) $child->id)>
                            {{ $child->head_code ? $child->head_code . ' — ' : '' }}{{ $child->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn">Apply</button>
            @if($childHeadId > 0)
                <a class="btn btn-clear" href="{{ $clear_url }}">Clear Filter</a>
            @endif
        </form>

        <div class="actions">
            <a class="btn btn-ghost" href="{{ $back_url }}">← Back</a>
            <button type="button" class="btn btn-secondary" onclick="window.print()">Print</button>
        </div>
    </div>

    <div class="content">
        <p class="formula">
            <strong>How this balance is calculated:</strong>
            Opening (before {{ \Carbon\Carbon::parse($from_date)->format('d M Y') }})
            + period movement
            = closing.
            @if(in_array($type, ['asset', 'expense'], true))
                For {{ $type }} accounts, movement = Debit − Credit.
            @else
                For {{ $type }} accounts, movement = Credit − Debit.
            @endif
            @if($childHeadId > 0)
                Figures below are for the selected child head only.
            @endif
        </p>

        <div class="summary-grid">
            <div class="stat">
                <div class="label">Opening Balance</div>
                <div class="value {{ $cls($opening_balance) }}">{{ $fmt($opening_balance) }}</div>
            </div>
            <div class="stat">
                <div class="label">Period Debit</div>
                <div class="value">{{ $fmt($period_debit) }}</div>
            </div>
            <div class="stat">
                <div class="label">Period Credit</div>
                <div class="value">{{ $fmt($period_credit) }}</div>
            </div>
            <div class="stat">
                <div class="label">Closing Balance</div>
                <div class="value {{ $cls($closing_balance) }}">{{ $fmt($closing_balance) }}</div>
            </div>
        </div>

        @if(count($childBreakdown))
            <div class="section-title">
                Child Heads Contribution
                @if($childHeadId > 0)
                    <span class="filter-badge">Filtered</span>
                @endif
            </div>
            <table class="report" style="margin-bottom: 12px;">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Child Head</th>
                    <th class="num">Opening</th>
                    <th class="num">Period Debit</th>
                    <th class="num">Period Credit</th>
                    <th class="num">Closing</th>
                </tr>
                </thead>
                <tbody>
                @foreach($childBreakdown as $c)
                    <tr class="{{ $childHeadId === (int) $c['id'] ? 'is-selected' : '' }}">
                        <td>{{ $c['head_code'] ?: '—' }}</td>
                        <td>{{ $c['name'] }}</td>
                        <td class="num {{ $cls($c['opening']) }}">{{ $fmt($c['opening']) }}</td>
                        <td class="num">{{ $fmt($c['period_debit']) }}</td>
                        <td class="num">{{ $fmt($c['period_credit']) }}</td>
                        <td class="num {{ $cls($c['closing']) }}">{{ $fmt($c['closing']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @elseif($childHeads->count())
            <div class="section-title">Child Heads Contribution</div>
            <p class="muted" style="margin: 0 0 12px;">No child-head activity in this period for the current filter.</p>
        @endif

        <div class="section-title">
            Entry-wise Ledger ({{ $entries->count() }} {{ \Illuminate\Support\Str::plural('entry', $entries->count()) }})
            @if($childHeadId > 0)
                <span class="filter-badge">Filtered</span>
            @endif
        </div>
        <table class="report">
            <thead>
            <tr>
                <th style="width: 72px;">Date</th>
                <th>Voucher / Ref</th>
                <th>Ledger Head</th>
                <th>Particulars</th>
                <th class="num">Debit</th>
                <th class="num">Credit</th>
                <th class="num">Balance</th>
            </tr>
            </thead>
            <tbody>
            <tr class="opening-row">
                <td colspan="4">Opening balance before {{ \Carbon\Carbon::parse($from_date)->format('d M Y') }}@if(!empty($filter_label)) ({{ $filter_label }})@endif</td>
                <td class="num">—</td>
                <td class="num">—</td>
                <td class="num {{ $cls($opening_balance) }}">{{ $fmt($opening_balance) }}</td>
            </tr>

            @forelse($entries as $entry)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($entry->transaction_date)->format('d-m-Y') }}</td>
                    <td>
                        @if($entry->voucher_number)
                            <div><strong>{{ $entry->voucher_number }}</strong></div>
                            <div class="muted">{{ $entry->voucher_type }}</div>
                        @elseif($entry->reference_type)
                            <div>{{ $entry->reference_type }} #{{ $entry->reference_id }}</div>
                        @else
                            <div class="muted">—</div>
                        @endif
                        @if($entry->user_name)
                            <div class="muted">by {{ $entry->user_name }}</div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $entry->ledger_head_name }}</div>
                        <div class="muted">{{ $entry->ledger_head_code }}</div>
                    </td>
                    <td>{{ $entry->remarks ?: '—' }}</td>
                    <td class="num">{{ (float)$entry->debit > 0 ? $fmt($entry->debit) : '—' }}</td>
                    <td class="num">{{ (float)$entry->credit > 0 ? $fmt($entry->credit) : '—' }}</td>
                    <td class="num {{ $cls($entry->running_balance) }}">{{ $fmt($entry->running_balance) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding: 14px;">
                        No entries in the selected period@if($childHeadId > 0) for this child head@endif. Closing equals opening balance.
                    </td>
                </tr>
            @endforelse

            <tr class="closing-row">
                <td colspan="4">Closing balance as of {{ \Carbon\Carbon::parse($to_date)->format('d M Y') }}@if(!empty($filter_label)) ({{ $filter_label }})@endif</td>
                <td class="num">{{ $fmt($period_debit) }}</td>
                <td class="num">{{ $fmt($period_credit) }}</td>
                <td class="num {{ $cls($closing_balance) }}">{{ $fmt($closing_balance) }}</td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
