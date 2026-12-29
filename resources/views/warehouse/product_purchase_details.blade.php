<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Details â€” {{ $product->ProductName ?? 'Product' }}</title>
    <style>
        @import url("{{ asset('assets/css/offline-fonts.css') }}");

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Inter", "Segoe UI", sans-serif;
            margin: 0;
            padding: 24px 16px 40px;
            background: linear-gradient(180deg, #eef2f7 0%, #f8fafc 100%);
            color: #1e293b;
            min-height: 100vh;
        }

        .page-shell {
            max-width: 1280px;
            margin: 0 auto;
        }

        .page-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            overflow: hidden;
        }

        .page-header {
            padding: 22px 24px;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 55%, #0f766e 100%);
            color: #ffffff;
        }

        .page-header-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }

        .page-title {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.3;
        }

        .page-subtitle {
            margin: 6px 0 0;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.82);
            font-weight: 500;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            padding: 18px 24px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
        }

        .summary-label {
            display: block;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
        }

        .summary-value.accent {
            color: #0f766e;
        }

        .table-section {
            padding: 18px 24px 24px;
        }

        .table-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .table-toolbar h3 {
            margin: 0;
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
        }

        .record-info {
            margin: 0;
            font-size: 0.78rem;
            color: #64748b;
            font-weight: 500;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #dbe3ee;
            border-radius: 10px;
            background: #ffffff;
        }

        .purchase-table {
            width: 100%;
            min-width: 980px;
            border-collapse: collapse;
            table-layout: auto;
        }

        .purchase-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #334155;
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 10px 8px;
            border: 1px solid #475569;
            white-space: nowrap;
        }

        .purchase-table tbody td {
            padding: 8px;
            border: 1px solid #e2e8f0;
            font-size: 0.78rem;
            color: #334155;
            vertical-align: middle;
        }

        .purchase-table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .purchase-table tbody tr:hover {
            background: #eff6ff;
        }

        .purchase-table tfoot td {
            padding: 10px 8px;
            border: 1px solid #cbd5e1;
            background: #f1f5f9;
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f172a;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        .text-muted {
            color: #64748b;
        }

        .num {
            font-variant-numeric: tabular-nums;
        }

        .empty-row td {
            padding: 28px 12px;
            text-align: center;
            color: #64748b;
            font-size: 0.9rem;
            background: #ffffff;
        }

        .pagination-wrap {
            margin-top: 18px;
            display: flex;
            justify-content: center;
        }

        .pagination-wrap nav {
            width: 100%;
            display: flex;
            justify-content: center;
        }

        .pagination-wrap .pagination {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .pagination-wrap .page-item .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #334155;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .pagination-wrap .page-item.active .page-link {
            background: #0f766e;
            border-color: #0f766e;
            color: #ffffff;
        }

        .pagination-wrap .page-item.disabled .page-link {
            background: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
        }

        .pagination-wrap .page-item:not(.disabled):not(.active) .page-link:hover {
            background: #ecfeff;
            border-color: #14b8a6;
            color: #0f766e;
        }

        @media print {
            body {
                padding: 0;
                background: #ffffff;
            }

            .page-card {
                box-shadow: none;
                border: none;
            }

            .pagination-wrap,
            .record-info {
                display: none !important;
            }

            .purchase-table thead th {
                position: static;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 12px 8px 24px;
            }

            .page-header,
            .summary-grid,
            .table-section {
                padding-left: 14px;
                padding-right: 14px;
            }

            .page-title {
                font-size: 1.2rem;
            }
        }
    </style>
</head>

<body>
    <div class="page-shell">
        <div class="page-card">
            <div class="page-header">
                <div class="page-header-top">
                    <div>
                        <h1 class="page-title">{{ $product->ProductName ?? 'Product Purchase Details' }}</h1>
                        <p class="page-subtitle">Purchase history and remaining stock breakdown</p>
                    </div>
                </div>
            </div>

            @php
                $avaliable_qty = $available_qty ?? 0;
                $lineTotalSum = $line_total_sum ?? 0;
            @endphp

            <div class="summary-grid">
                <div class="summary-card">
                    <span class="summary-label">Available Quantity</span>
                    <span class="summary-value">{{ number_format($avaliable_qty, 2) }}</span>
                </div>
                <div class="summary-card">
                    <span class="summary-label">Total Stock Value</span>
                    <span class="summary-value accent">{{ number_format($lineTotalSum, 2) }}</span>
                </div>
                @if(isset($data) && $data->total() > 0)
                    <div class="summary-card">
                        <span class="summary-label">Total Records</span>
                        <span class="summary-value">{{ number_format($data->total()) }}</span>
                    </div>
                @endif
            </div>

            <section class="table-section">
                <div class="table-toolbar">
                    <h3>Purchase Records</h3>
                    @if($data->total() > 0)
                        <p class="record-info">
                            Showing {{ $data->count() }} of {{ number_format($data->total()) }} records (100 per page). Footer totals include all records.
                        </p>
                    @endif
                </div>

                <div class="table-responsive">
                    <table class="purchase-table">
                        <thead>
                            <tr>
                                <th>S.No</th>
                                <th>Product Name</th>
                                <th>InvoiceNo</th>
                                <th>Dated</th>
                                <th>Pack Price</th>
                                <th>Pack Size</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>RemainingQuantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($data as $key => $value)
                                @php
                                    $remaining = (float) ($value->RemainingQuantity ?? 0);
                                    $unitPrice = (float) ($value->UnitPrice ?? 0);
                                    $lineTotal = $remaining * $unitPrice;
                                @endphp
                                <tr>
                                    <td class="text-center num">{{ ($data->firstItem() ?? 0) + $key }}</td>
                                    <td>{{ $product->ProductName ?? '' }}</td>
                                    <td>
                                        @if(!empty($value->SCID) && !empty($value->grn_request_id))
                                            <a target="_blank" href="{{ route('pos.print_purchase_request', [$value->SCID, $value->grn_request_id]) }}">{{ $value->InvoiceNo ?? '' }}</a>
                                        @else
                                            {{ $value->InvoiceNo ?? '' }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $value->Dated ?? '' }}</td>
                                    <td class="text-right num">{{ $value->pack_price ?? '' }}</td>
                                    <td class="text-center num">{{ $value->pack_size ?? '' }}</td>
                                    <td class="text-right num">{{ $value->UnitPrice ?? '' }}</td>
                                    <td class="text-center num">{{ $value->Quantity ?? '' }}</td>
                                    <td class="text-center num">{{ $value->RemainingQuantity ?? '' }}</td>
                                    <td class="text-right num">{{ number_format($lineTotal, 2) }}</td>
                                </tr>
                            @empty
                                <tr class="empty-row">
                                    <td colspan="10">No purchase records found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="8" class="text-right">Available Quantity</td>
                                <td class="text-center num">{{ number_format($avaliable_qty, 2) }}</td>
                                <td></td>
                            </tr>
                            <tr>
                                <td colspan="8" class="text-right">Total Stock Value</td>
                                <td></td>
                                <td class="text-right num">{{ number_format($lineTotalSum, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if($data->hasPages())
                    <div class="pagination-wrap">
                        {{ $data->links() }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</body>

</html>
