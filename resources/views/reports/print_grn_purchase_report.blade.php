<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase report</title>
    <link href="{{ asset('assets/css/bootstrap.min.css') }}" rel="stylesheet" type="text/css">
    <style>
        body { color: #111; }
        h1, h2, p { margin: 0; }
        h1 { font-size: 22px; }
        h2 { font-size: 16px; margin-top: 4px; }
        table { width: 100%; }
        th, td { font-size: 12px; padding: 4px 6px !important; }
        .no-print { margin: 12px 0; }
        @media print {
            .no-print { display: none; }
            th, td { font-size: 11px; }
        }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="no-print">
        <button class="btn btn-success btn-sm" onclick="window.print()">Print</button>
    </div>

    <h1>{{ config('app.COMPANY_NAME') }}</h1>
    <h2>Purchase report</h2>
    <p>
        From: {{ $from_date ? date('d-m-Y', strtotime($from_date)) : 'Start' }}
        · To: {{ $to_date ? date('d-m-Y', strtotime($to_date)) : 'End' }}
    </p>
    <p>
        Bills: {{ $bills }}
        · Purchase: {{ number_format($amount, 2) }}
        · Discount: {{ number_format($discount, 2) }}
        · Final amount: {{ number_format($final_amount, 2) }}
    </p>

    <table class="table table-bordered mt-3">
        <thead>
        <tr>
            <th>#</th>
            <th>Date</th>
            <th>Invoice</th>
            <th>Supplier</th>
            <th>Store</th>
            <th class="text-end">Amount</th>
            <th class="text-end">Discount</th>
            <th class="text-end">Final amount</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $index => $row)
            @php
                $rowAmount = (float) $row->TotalPurchase + (float) $row->per_item_discount;
                $rowFinal = (float) $row->TotalPurchase - (float) $row->Discount;
            @endphp
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ !empty($row->Dated) ? date('d-m-Y', strtotime($row->Dated)) : '—' }}</td>
                <td>{{ $row->InvoiceNo }}</td>
                <td>{{ $row->supplier->Name ?? '' }}</td>
                <td>{{ $row->store->store_name ?? '' }}</td>
                <td class="text-end">{{ number_format($rowAmount, 2) }}</td>
                <td class="text-end">{{ number_format((float) $row->Discount, 2) }}</td>
                <td class="text-end">{{ number_format($rowFinal, 2) }}</td>
                <td>{{ (int) $row->bill_status === 0 ? 'Pending' : 'Approved' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9">No purchases in this date range.</td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <th colspan="5" class="text-end">Total</th>
            <th class="text-end">{{ number_format($amount, 2) }}</th>
            <th class="text-end">{{ number_format($discount, 2) }}</th>
            <th class="text-end">{{ number_format($final_amount, 2) }}</th>
            <th></th>
        </tr>
        </tfoot>
    </table>
</div>
</body>
</html>
