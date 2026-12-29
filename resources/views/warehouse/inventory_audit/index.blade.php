@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp
@section('content')
<div class="row">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="mb-1">Inventory Audit Control</h4>
                        <p class="text-muted mb-0 small">Pharmacy / Admin only — auditable inventory value from audit to audit (does not change live stock math).</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('pos.pharmacy_audit') }}" class="btn btn-outline-secondary btn-sm">Pharmacy Audits</a>
                        <a href="{{ route('inventory_audit.alerts') }}" class="btn btn-{{ $critical_alerts ? 'danger' : ($open_alerts ? 'warning' : 'outline-primary') }} btn-sm">
                            Alerts @if($open_alerts)<span class="badge bg-dark">{{ $open_alerts }}</span>@endif
                        </a>
                        <a href="{{ route('inventory_audit.live') }}" class="btn btn-primary btn-sm">Live Stock Value</a>
                    </div>
                </div>

                @if(session('success'))
                    <div class="alert alert-success mt-3 mb-0">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger mt-3 mb-0">{{ session('error') }}</div>
                @endif

                @if(!$tables_ready)
                    <div class="alert alert-warning mt-3 mb-0">
                        Tables missing. Run SQL file:
                        <code>database/sql/inventory_audit_module.sql</code>
                        on this database, then refresh.
                    </div>
                @endif
            </div>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-header"><strong>1) Audit Valuation Report</strong></div>
                    <div class="card-body">
                        <p class="small text-muted">Print qty + value at one approved audit (system before / pharmacy after / deficiency).</p>
                        <form method="get" action="{{ route('inventory_audit.valuation') }}">
                            <select name="audit_id" class="form-select mb-2" required>
                                <option value="">Select approved audit</option>
                                @foreach($audits as $a)
                                    <option value="{{ $a->id }}">#{{ $a->audit_no ?? $a->id }} — {{ $a->aprove_date ?? $a->dated }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-success btn-sm">Open Report</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-header"><strong>2) Audit → Audit Reconciliation</strong></div>
                    <div class="card-body">
                        <p class="small text-muted">Opening (Audit A) + purchases − sales − transfers = expected vs Audit B physical. Flags unexplained gains.</p>
                        <form method="get" action="{{ route('inventory_audit.audit_to_audit') }}">
                            <label class="form-label small">From (older)</label>
                            <select name="from_audit_id" class="form-select mb-2" required>
                                <option value="">Select</option>
                                @foreach($audits as $a)
                                    <option value="{{ $a->id }}">#{{ $a->audit_no ?? $a->id }} — {{ $a->aprove_date ?? $a->dated }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small">To (newer)</label>
                            <select name="to_audit_id" class="form-select mb-2" required>
                                <option value="">Select</option>
                                @foreach($audits as $a)
                                    <option value="{{ $a->id }}">#{{ $a->audit_no ?? $a->id }} — {{ $a->aprove_date ?? $a->dated }}</option>
                                @endforeach
                            </select>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" name="only_gaps" value="1" id="only_gaps">
                                <label class="form-check-label small" for="only_gaps">Show gaps only</label>
                            </div>
                            <button class="btn btn-success btn-sm">Open Report</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="card h-100 border-warning">
                    <div class="card-header bg-warning-subtle"><strong>Not Audited Products</strong></div>
                    <div class="card-body">
                        <p class="small text-muted">Active products missing from an audit (qty &gt; 0 or qty = 0). Print checklist for items not counted.</p>
                        <form method="get" action="{{ route('inventory_audit.missing_products') }}">
                            <select name="audit_id" class="form-select mb-2" required>
                                <option value="">Select audit</option>
                                @foreach(($all_audits ?? $audits) as $a)
                                    <option value="{{ $a->id }}">
                                        #{{ $a->audit_no ?? $a->id }} —
                                        {{ (int)$a->status === 1 ? 'Approved' : 'Open' }} —
                                        {{ $a->aprove_date ?? $a->dated }}
                                    </option>
                                @endforeach
                            </select>
                            <button class="btn btn-warning btn-sm">Open / Print List</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-header"><strong>3) Backfill Snapshot</strong></div>
                    <div class="card-body">
                        <p class="small text-muted">For audits approved before this module — build value snapshot + alerts once.</p>
                        <form method="post" action="{{ route('inventory_audit.backfill') }}">
                            @csrf
                            <select name="audit_id" class="form-select mb-2" required {{ !$tables_ready ? 'disabled' : '' }}>
                                <option value="">Select approved audit</option>
                                @foreach($audits as $a)
                                    <option value="{{ $a->id }}">#{{ $a->audit_no ?? $a->id }} — {{ $a->aprove_date ?? $a->dated }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-warning btn-sm" {{ !$tables_ready ? 'disabled' : '' }}>Capture Snapshot</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><strong>Recent Approved Audits</strong></div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                    <tr>
                        <th>Audit</th>
                        <th>Dated</th>
                        <th>Approved</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($audits as $a)
                        <tr>
                            <td>#{{ $a->audit_no ?? $a->id }}</td>
                            <td>{{ $a->dated }}</td>
                            <td>{{ $a->aprove_date }}</td>
                            <td class="d-flex flex-wrap gap-1">
                                <a class="btn btn-xs btn-outline-primary btn-sm" href="{{ route('inventory_audit.valuation', ['audit_id' => $a->id]) }}">Value</a>
                                <a class="btn btn-xs btn-outline-secondary btn-sm" href="{{ route('inventory_audit.print_valuation', ['audit_id' => $a->id]) }}" target="_blank">Print</a>
                                <a class="btn btn-xs btn-warning btn-sm" href="{{ route('inventory_audit.missing_products', ['audit_id' => $a->id]) }}">Not Audited</a>
                                <a class="btn btn-xs btn-outline-dark btn-sm" href="{{ route('pos.start_pharmacy_audit', [$a->id]) }}">View Audit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No approved audits yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
