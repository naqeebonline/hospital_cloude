@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp
@section('content')
<div class="card">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="mb-1">Inventory Audit Alerts</h4>
                <p class="small text-muted mb-0">Unexpected increases / unexplained gains / large shortages for pharmacy oversight.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('inventory_audit.index') }}" class="btn btn-sm btn-secondary">Back</a>
                <a href="{{ route('inventory_audit.alerts', ['open_only' => 1]) }}" class="btn btn-sm btn-warning">Open only</a>
                <a href="{{ route('inventory_audit.alerts', ['open_only' => 0]) }}" class="btn btn-sm btn-outline-secondary">All</a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="table-responsive">
            <table class="table table-sm table-striped">
                <thead>
                <tr>
                    <th>When</th>
                    <th>Severity</th>
                    <th>Type</th>
                    <th>Product</th>
                    <th>Audit</th>
                    <th class="text-end">Gap Qty</th>
                    <th class="text-end">Gap Value</th>
                    <th>Message</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($alerts as $alert)
                    <tr class="{{ $alert->severity === 'critical' ? 'table-danger' : ($alert->severity === 'warning' ? 'table-warning' : '') }}">
                        <td>{{ $alert->created_at }}</td>
                        <td><span class="badge bg-{{ $alert->severity === 'critical' ? 'danger' : 'warning' }}">{{ $alert->severity }}</span></td>
                        <td>{{ str_replace('_', ' ', $alert->alert_type) }}</td>
                        <td>{{ $alert->product->ProductName ?? ('#'.$alert->product_id) }}</td>
                        <td>#{{ $alert->audit->audit_no ?? $alert->audit_id }}</td>
                        <td class="text-end">{{ number_format($alert->qty_gap, 2) }}</td>
                        <td class="text-end">{{ number_format($alert->value_gap, 2) }}</td>
                        <td style="max-width:360px;">{{ $alert->message }}</td>
                        <td>
                            @if(!(int)$alert->is_acknowledged)
                                <form method="post" action="{{ route('inventory_audit.acknowledge', $alert->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success">Ack</button>
                                </form>
                            @else
                                <span class="text-muted small">Acked</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-muted">No alerts.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
