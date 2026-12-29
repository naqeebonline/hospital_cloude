@extends('layouts.'.config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css') }}" />
<style>
    .hmis-dashboard {
        padding-bottom: 1.5rem;
    }

    .hmis-dashboard .page-title {
        font-weight: 700;
        letter-spacing: -0.02em;
        color: #2f3a4a;
    }

    .hmis-dashboard .page-subtitle {
        color: #6c7a8a;
        max-width: 42rem;
    }

    .hmis-dashboard .section-label {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #8494a7;
        margin-bottom: .85rem;
    }

    .hmis-dashboard .stat-card {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 .65rem 1.75rem rgba(15, 23, 42, 0.07);
        height: 100%;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .hmis-dashboard .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .85rem 2rem rgba(15, 23, 42, 0.11);
    }

    .hmis-dashboard .stat-icon {
        width: 2.75rem;
        height: 2.75rem;
        border-radius: .85rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: #fff;
        flex-shrink: 0;
    }

    .hmis-dashboard .stat-card[data-variant="primary"] .stat-icon {
        background: linear-gradient(135deg, #5a8dee 0%, #7aa2f7 100%);
    }

    .hmis-dashboard .stat-card[data-variant="success"] .stat-icon {
        background: linear-gradient(135deg, #28c76f 0%, #48da89 100%);
    }

    .hmis-dashboard .stat-card[data-variant="info"] .stat-icon {
        background: linear-gradient(135deg, #00cfe8 0%, #4f9efc 100%);
    }

    .hmis-dashboard .stat-card[data-variant="warning"] .stat-icon {
        background: linear-gradient(135deg, #ff9f43 0%, #ffc078 100%);
        color: #4a1a00;
    }

    .hmis-dashboard .stat-card[data-variant="danger"] .stat-icon {
        background: linear-gradient(135deg, #ff5b5c 0%, #ff8f8f 100%);
    }

    .hmis-dashboard .stat-card[data-variant="secondary"] .stat-icon {
        background: linear-gradient(135deg, #69809a 0%, #8ea0b5 100%);
    }

    .hmis-dashboard .stat-value {
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.2;
        color: #2f3a4a;
        margin-bottom: .15rem;
    }

    .hmis-dashboard .stat-label {
        font-size: .82rem;
        color: #6c7a8a;
        margin: 0;
    }

    .hmis-dashboard .chart-card {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 .65rem 1.75rem rgba(15, 23, 42, 0.07);
        height: 100%;
    }

    .hmis-dashboard .chart-card .card-header {
        background: transparent;
        border-bottom: 1px solid rgba(15, 23, 42, 0.06);
        padding: 1rem 1.25rem .85rem;
    }

    .hmis-dashboard .chart-card .card-title {
        font-size: .95rem;
        font-weight: 700;
        color: #2f3a4a;
        margin: 0;
    }

    .hmis-dashboard .chart-card .card-subtitle {
        font-size: .75rem;
        color: #8494a7;
        margin: .2rem 0 0;
    }

    .hmis-dashboard .chart-body {
        min-height: 280px;
    }

    .hmis-dashboard .procedure-item + .procedure-item {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid rgba(15, 23, 42, 0.06);
    }

    .hmis-dashboard .procedure-meta {
        font-size: .82rem;
        color: #6c7a8a;
    }

    .hmis-dashboard .filter-card {
        border: 0;
        border-radius: 1rem;
        box-shadow: 0 .65rem 1.75rem rgba(15, 23, 42, 0.07);
    }

    .hmis-dashboard .dashboard-filter-row {
        width: 100%;
        white-space: nowrap;
    }

    .hmis-dashboard .dashboard-filter-row .filter-field {
        width: 10.5rem;
    }

    .hmis-dashboard .filter-card .form-label {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #8494a7;
        margin-bottom: .35rem;
    }

    .hmis-dashboard .filter-card .form-control {
        border-radius: .75rem;
        min-width: 10.5rem;
    }

    .hmis-dashboard .preset-btn {
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
        padding: .35rem .85rem;
        white-space: nowrap;
    }

    .hmis-dashboard .range-chip {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        background: #eef4ff;
        color: #3b6fd8;
        border-radius: 999px;
        padding: .35rem .8rem;
        font-size: .8rem;
        font-weight: 600;
    }

    #dashboardDayAppointmentsModal {
        z-index: 20050 !important;
    }

    #dashboardDayAppointmentsModal .modal-dialog {
        margin: 0;
        max-width: 100%;
        width: 100%;
        height: 100%;
    }

    #dashboardDayAppointmentsModal.modal-fullscreen .modal-content,
    #dashboardDayAppointmentsModal .modal-content {
        border: 0;
        border-radius: 0;
        overflow: hidden;
        min-height: 100vh;
        height: 100%;
    }

    #dashboardDayAppointmentsModal .modal-header {
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        padding: 1rem 1.25rem;
        background: #fff;
        position: sticky;
        top: 0;
        z-index: 3;
    }

    #dashboardDayAppointmentsModal .modal-body {
        padding: 0;
        background: #f7f9fc;
        flex: 1 1 auto;
        overflow: auto;
    }

    #dashboardDayAppointmentsModal .modal-footer {
        border-top: 1px solid rgba(15, 23, 42, 0.08);
        background: #fff;
        position: sticky;
        bottom: 0;
        z-index: 3;
    }

    #dashboardDayAppointmentsModal .appt-table-wrap {
        background: #fff;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    #dashboardDayAppointmentsModal .appt-table {
        margin: 0;
        min-width: 720px;
    }

    #dashboardDayAppointmentsModal .appt-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f3f6fb;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #6c7a8a;
        white-space: nowrap;
        border-bottom-width: 1px;
    }

    #dashboardDayAppointmentsModal .appt-table td {
        vertical-align: middle;
        font-size: .875rem;
        white-space: nowrap;
    }

    #dashboardDayAppointmentsModal .appt-table td.patient-cell {
        white-space: normal;
        min-width: 160px;
    }

    #dashboardDayAppointmentsModal .popup-filters {
        background: #fff;
        border-bottom: 1px solid rgba(15, 23, 42, 0.08);
        padding: .9rem 1.25rem;
        position: sticky;
        top: 0;
        z-index: 4;
    }

    #dashboardDayAppointmentsModal .popup-filters .form-label {
        font-size: .7rem;
        font-weight: 700;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #8494a7;
        margin-bottom: .3rem;
    }

    #dashboardDayAppointmentsModal .popup-filters .form-control,
    #dashboardDayAppointmentsModal .popup-filters .form-select {
        border-radius: .65rem;
        font-size: .875rem;
    }

    #dashboardDayAppointmentsModal .popup-results {
        min-height: 280px;
        padding: 1rem 1.25rem 1.25rem;
    }

    #dashboardDayAppointmentsModal .dataTables_wrapper .dataTables_filter input {
        border-radius: .65rem;
        border: 1px solid #d9e2ef;
        padding: .35rem .75rem;
        margin-left: .35rem;
    }

    #dashboardDayAppointmentsModal .dataTables_wrapper .dataTables_length select {
        border-radius: .65rem;
        border: 1px solid #d9e2ef;
        padding: .25rem .5rem;
    }

    #dashboardDayAppointmentsModal .dataTables_wrapper .dataTables_info,
    #dashboardDayAppointmentsModal .dataTables_wrapper .dataTables_paginate {
        padding-top: .85rem;
    }

    #dashboardDayAppointmentsModal table.dataTable thead th {
        background: #eef3fb !important;
        color: #516377;
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        border-bottom: 0 !important;
        white-space: nowrap;
    }

    #dashboardDayAppointmentsModal table.dataTable tbody td {
        vertical-align: middle;
        font-size: .875rem;
        border-color: #eef1f6;
    }

    #dashboardDayAppointmentsModal table.dataTable tbody tr:hover {
        background: #f5f9ff;
    }

    #dashboardDayAppointmentsModal .patient-cell .patient-name {
        font-weight: 600;
        color: #2f3a4a;
    }

    #dashboardDayAppointmentsModal .badge-soft {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: .2rem .65rem;
        font-size: .75rem;
        font-weight: 600;
        background: #eef4ff;
        color: #3b6fd8;
    }



    #monthlyAppointmentsChart {
        cursor: pointer;
    }

    body > .modal-backdrop.dashboard-appt-backdrop,
    .modal-backdrop.dashboard-appt-backdrop {
        z-index: 20040 !important;
        background-color: rgba(15, 23, 42, 0.55) !important;
        opacity: 1 !important;
    }

    @media (max-width: 575.98px) {
        #dashboardDayAppointmentsModal .appt-table {
            min-width: 560px;
        }

        #dashboardDayAppointmentsModal .appt-table td,
        #dashboardDayAppointmentsModal .appt-table th {
            font-size: .78rem;
            padding: .55rem .65rem;
        }
    }



    @media (max-width: 575.98px) {
        .hmis-dashboard .chart-body {
            min-height: 240px;
        }
    }
</style>
@endpush

@section('content')
    <div class="container-xxl flex-grow-1 hmis-dashboard px-3 px-md-4 py-3">
        @include('partials.role_shortcuts')

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 1rem;">
            <div class="card-body py-3 px-3 px-md-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div>
                        <div class="text-uppercase small fw-bold text-muted mb-1" style="letter-spacing:.08em;">Dashboards &amp; Reports</div>
                        <p class="text-muted mb-0 small">Quick access to reception, appointments, pharmacy, procedures, and owner reports.</p>
                    </div>
                    @php
                        $canSeeAdminDashboards = in_array(getUserRole(), ['Super Admin', 'Finance'], true)
                            || userHasRoleSlug(['super.admin', 'finance', 'finance.user']);
                    @endphp
                    <div class="d-flex flex-nowrap gap-1 overflow-auto pb-1" style="max-width:100%;">
                        <a href="{{ route('pos.reception_desk') }}"
                           class="btn btn-sm btn-primary text-nowrap px-2">
                            <i class="bx bx-desktop"></i> Reception Desk
                        </a>
                        <a href="{{ route('appointment.dashboard') }}"
                           class="btn btn-sm btn-info text-white text-nowrap px-2">
                            <i class="bx bx-calendar-check"></i> Appointment Dashboard
                        </a>
                        @if($canSeeAdminDashboards)
                            <a href="{{ route('reports.dashboard') }}"
                               class="btn btn-sm btn-success text-nowrap px-2">
                                <i class="bx bx-plus-medical"></i> Pharmacy Dashboard
                            </a>
                            <a href="{{ route('reports.procedure_dashboard') }}"
                               class="btn btn-sm btn-secondary text-nowrap px-2">
                                <i class="bx bx-clinic"></i> Procedure Dashboard
                            </a>
                            <a href="{{ route('reports.hospital_statistics') }}"
                               class="btn btn-sm btn-warning text-nowrap px-2">
                                <i class="bx bx-pie-chart-alt-2"></i> Hospital Dashboard
                            </a>
                            <a href="{{ route('reports.hospital_reports.overview') }}"
                               class="btn btn-sm btn-danger text-nowrap px-2">
                                <i class="bx bx-bar-chart-alt-2"></i> Hospital Summary Report
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @if(!empty($show_dashboard_charts))
            <div class="card filter-card mb-4">
                <div class="card-body py-3">
                    <form method="GET" action="{{ route('settings.home') }}" id="dashboard-filter-form"
                          class="dashboard-filter-row d-flex flex-nowrap align-items-end gap-2 overflow-auto">
                        <div class="filter-field flex-shrink-0">
                            <label for="from_date" class="form-label mb-1">From</label>
                            <input type="date" id="from_date" name="from_date" class="form-control form-control-sm"
                                   value="{{ $from_date ?? '' }}" required>
                        </div>
                        <div class="filter-field flex-shrink-0">
                            <label for="to_date" class="form-label mb-1">To</label>
                            <input type="date" id="to_date" name="to_date" class="form-control form-control-sm"
                                   value="{{ $to_date ?? '' }}" required>
                        </div>
                        <div class="d-flex flex-nowrap align-items-center gap-1 flex-shrink-0 pb-1">
                            <button type="button" class="btn btn-sm btn-outline-primary preset-btn" data-preset="today">Today</button>
                            <button type="button" class="btn btn-sm btn-outline-primary preset-btn" data-preset="week">This Week</button>
                            <button type="button" class="btn btn-sm btn-outline-primary preset-btn" data-preset="month">This Month</button>
                            <button type="button" class="btn btn-sm btn-outline-primary preset-btn" data-preset="year">This Year</button>
                        </div>
                        <div class="d-flex flex-nowrap align-items-center gap-1 flex-shrink-0 ms-auto pb-1">
                            <button type="submit" class="btn btn-sm btn-primary text-nowrap">
                                <i class="bx bx-filter-alt me-1"></i>Apply
                            </button>
                            <a href="{{ route('settings.home') }}" class="btn btn-sm btn-outline-secondary text-nowrap">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="section-label">Patient Snapshot</div>
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="primary">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-group"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($total_patients) }}</div>
                                <p class="stat-label">Total Patients</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="success">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-plus-medical"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($admitted_patients) }}</div>
                                <p class="stat-label">Admitted</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="info">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-check-circle"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($discharged_patients) }}</div>
                                <p class="stat-label">Discharged</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="danger">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-x-circle"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($canceled_patients) }}</div>
                                <p class="stat-label">Cancelled</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="warning">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-transfer"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($reffered_patients) }}</div>
                                <p class="stat-label">Referred</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="card stat-card" data-variant="secondary">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="stat-icon"><i class="bx bx-heart"></i></span>
                            <div>
                                <div class="stat-value">{{ number_format($total_nvd_cases) }}</div>
                                <p class="stat-label">NVD Cases</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-label">Appointments</div>
            <div class="row g-3 mb-4">
                <div class="col-12">
                    <div class="card chart-card">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <h5 class="card-title">Daily Appointments</h5>
                                <p class="card-subtitle mb-0">
                                    {{ ($monthly_appointments['mode'] ?? '') === 'monthly' ? 'Monthly' : 'Daily' }}
                                    · {{ $monthly_appointments['month_label'] ?? ($date_range_label ?? '') }}
                                    · {{ number_format($monthly_appointments['total'] ?? 0) }} total
                                </p>
                            </div>
                            <a href="{{ route('appointment.dashboard') }}" class="btn btn-sm btn-outline-primary">
                                <i class="bx bx-calendar me-1"></i> Full Appointment Dashboard
                            </a>
                        </div>
                        <div class="card-body">
                            <div id="monthlyAppointmentsChart" class="chart-body" style="min-height: 320px;"></div>
                            <p class="text-muted small mb-0 mt-2">
                                <i class="bx bx-pointer me-1"></i>Click a bar to view the patient appointment list.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-label">Admission Trends</div>
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <div class="card chart-card">
                        <div class="card-header">
                            <h5 class="card-title">Daily Admissions</h5>
                            <p class="card-subtitle">{{ $date_range_label ?? now()->format('F Y') }}</p>
                        </div>
                        <div class="card-body">
                            <div id="dailyAdmissionsChart" class="chart-body"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card chart-card">
                        <div class="card-header">
                            <h5 class="card-title">Total Procedures</h5>
                            <p class="card-subtitle">By procedure name · in-patient</p>
                        </div>
                        <div class="card-body">
                            <div id="totalProcedures" class="chart-body"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card chart-card">
                        <div class="card-header">
                            <h5 class="card-title">Monthly Admissions</h5>
                            <p class="card-subtitle">{{ $yearly_admissions['subtitle'] ?? ('Year ' . date('Y')) }}</p>
                        </div>
                        <div class="card-body">
                            <div id="monthlyAdmissions" class="chart-body"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-label">Clinical Overview</div>
            <div class="row g-3 mb-4">
                <div class="col-lg-6">
                    <div class="card chart-card">
                        <div class="card-header">
                            <h5 class="card-title">Patient Summary</h5>
                            <p class="card-subtitle">In-patient status · {{ $date_range_label ?? '' }}</p>
                        </div>
                        <div class="card-body">
                            <div id="patients_summary" class="chart-body"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card chart-card">
                        <div class="card-header">
                            <h5 class="card-title">Investigations Done So Far</h5>
                            <p class="card-subtitle">Amount by sub-category · {{ $date_range_label ?? '' }}</p>
                        </div>
                        <div class="card-body">
                            <div id="investigation_chart" class="chart-body"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-label">Procedure Mix</div>
            <div class="row g-3">
                <div class="col-12">
                    <div class="card chart-card">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <h5 class="card-title">Total Procedures Done</h5>
                                <p class="card-subtitle mb-0">
                                    From in-patient admissions · {{ $date_range_label ?? '' }}
                                    · {{ number_format($surgery_total ?? 0) }} total
                                </p>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="proceduresDoneChart" class="chart-body" style="min-height: 340px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @if(!empty($show_dashboard_charts))
    <div class="modal fade" id="dashboardDayAppointmentsModal" tabindex="-1" aria-hidden="true"
         data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header align-items-start">
                    <div>
                        <h5 class="modal-title mb-1">
                            Appointments
                            <span class="day-appointments-date text-primary"></span>
                        </h5>
                        <div class="text-muted small day-appointments-count"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column p-0">
                    <div class="popup-filters">
                        <div class="row g-2 align-items-end">
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="popup_from_date" class="form-label">From Date</label>
                                <input type="date" id="popup_from_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-6 col-md-3 col-xl-2">
                                <label for="popup_to_date" class="form-label">To Date</label>
                                <input type="date" id="popup_to_date" class="form-control form-control-sm">
                            </div>
                            <div class="col-12 col-md-3 col-xl-3">
                                <label for="popup_consultant_id" class="form-label">Consultant</label>
                                <select id="popup_consultant_id" class="form-select form-select-sm">
                                    <option value="">All Consultants</option>
                                    @foreach(($appointment_consultants ?? []) as $consultant)
                                        <option value="{{ $consultant->id }}">{{ $consultant->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-3 col-xl-3">
                                <label for="popup_opd_type_id" class="form-label">OPD Type</label>
                                <select id="popup_opd_type_id" class="form-select form-select-sm">
                                    <option value="">All OPD Types</option>
                                    @foreach(($appointment_opd_types ?? []) as $opd)
                                        <option value="{{ $opd->id }}">{{ $opd->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-xl-2 d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-sm btn-primary flex-grow-1" id="popup_apply_filters">
                                    <i class="bx bx-filter-alt me-1"></i>Apply
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="popup_reset_filters" title="Reset filters">
                                    <i class="bx bx-reset"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="popup-results flex-grow-1">
                        <div class="day-appointments-loading text-center py-5">
                            <div class="spinner-border text-primary" role="status"></div>
                            <p class="text-muted mt-3 mb-0">Loading appointments...</p>
                        </div>
                        <div class="day-appointments-empty text-center py-5 d-none">
                            <i class="bx bx-calendar-x display-5 text-muted"></i>
                            <p class="text-muted mt-2 mb-0">No appointments found for the selected filters.</p>
                        </div>
                        <div class="day-appointments-table-wrapper d-none">
                            <div class="table-responsive">
                                <table id="dashboardAppointmentsTable" class="table table-hover align-middle w-100">
                                    <thead>
                                        <tr>
                                            <th style="width: 4%;">#</th>
                                            <th>Patient</th>
                                            <th>Consultant</th>
                                            <th>OPD Type</th>
                                            <th>Date / Time</th>
                                            <th>Created By</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer flex-wrap justify-content-end gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    @endif
@endsection

@push('scripts')
    @if(!empty($show_dashboard_charts))
        <script src="{{ asset('assets/vendors/js/charts/apexcharts.js') }}"></script>
        <script src="{{ asset('assets/vendor/libs/datatables/jquery.dataTables.js') }}"></script>
        <script src="{{ asset('assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js') }}"></script>
        <script src="{{ asset('js/highcharts.js') }}"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
            const axisColor = '#a8b1bb';
            const borderColor = '#e9ecee';

            const chartColors = {
                daily: '#5a8dee',
                procedures: '#39da8a',
                monthly: '#00cfe8'
            };

            const appointmentLabels = @json($monthly_appointments['months'] ?? []);
            const appointmentCounts = @json(array_values($monthly_appointments['amount'] ?? []));
            const appointmentDates = @json(array_values($monthly_appointments['dates'] ?? []));
            const appointmentMode = @json($monthly_appointments['mode'] ?? 'daily');
            const dashboardFromDate = @json($from_date ?? null);
            const dashboardToDate = @json($to_date ?? null);
            const dayDetailsEndpoint = @json(route('appointment.dashboard.day'));
            const appointmentsPerPage = 15;
            let appointmentsTable = null;
            let barClickLock = false;

            let modalCurrentFrom = null;
            let modalCurrentTo = null;
            let modalBaseFrom = null;
            let modalBaseTo = null;
            let modalCurrentPage = 1;

            const modalEl = document.getElementById('dashboardDayAppointmentsModal');
            let modalInstance = null;
            if (modalEl) {
                // Move outside layout wrappers so it sits above fixed header/sidebar.
                if (modalEl.parentElement !== document.body) {
                    document.body.appendChild(modalEl);
                }

                function elevateModalLayer() {
                    modalEl.style.zIndex = '20050';
                    document.querySelectorAll('.modal-backdrop').forEach(function (backdrop) {
                        backdrop.classList.add('dashboard-appt-backdrop');
                        backdrop.style.setProperty('z-index', '20040', 'important');
                    });
                }

                if (window.bootstrap && typeof window.bootstrap.Modal === 'function') {
                    modalInstance = new bootstrap.Modal(modalEl, {
                        backdrop: true,
                        keyboard: true,
                        focus: true
                    });
                    modalEl.addEventListener('show.bs.modal', elevateModalLayer);
                    modalEl.addEventListener('shown.bs.modal', elevateModalLayer);
                } else if (window.jQuery && typeof window.jQuery(modalEl).modal === 'function') {
                    modalInstance = {
                        show: function () {
                            window.jQuery(modalEl).modal('show');
                            setTimeout(elevateModalLayer, 10);
                        },
                        hide: function () {
                            window.jQuery(modalEl).modal('hide');
                        }
                    };
                    window.jQuery(modalEl).on('shown.bs.modal', elevateModalLayer);
                }
            }

            const modalDateEl = modalEl ? modalEl.querySelector('.day-appointments-date') : null;
            const modalCountEl = modalEl ? modalEl.querySelector('.day-appointments-count') : null;
            const modalTableWrapper = modalEl ? modalEl.querySelector('.day-appointments-table-wrapper') : null;
            const modalLoadingState = modalEl ? modalEl.querySelector('.day-appointments-loading') : null;
            const modalEmptyState = modalEl ? modalEl.querySelector('.day-appointments-empty') : null;
            const popupFromInput = document.getElementById('popup_from_date');
            const popupToInput = document.getElementById('popup_to_date');
            const popupConsultantInput = document.getElementById('popup_consultant_id');
            const popupOpdInput = document.getElementById('popup_opd_type_id');
            const popupApplyBtn = document.getElementById('popup_apply_filters');
            const popupResetBtn = document.getElementById('popup_reset_filters');
            const defaultEmptyMessage = modalEmptyState ? modalEmptyState.innerHTML : '';

            function getPopupFilters() {
                let fromDate = popupFromInput && popupFromInput.value ? popupFromInput.value : modalCurrentFrom;
                let toDate = popupToInput && popupToInput.value ? popupToInput.value : modalCurrentTo;

                if (fromDate && toDate && fromDate > toDate) {
                    const tmp = fromDate;
                    fromDate = toDate;
                    toDate = tmp;
                    if (popupFromInput) popupFromInput.value = fromDate;
                    if (popupToInput) popupToInput.value = toDate;
                }

                return {
                    from_date: fromDate,
                    to_date: toDate,
                    consultant_id: popupConsultantInput ? popupConsultantInput.value : '',
                    opd_type_id: popupOpdInput ? popupOpdInput.value : ''
                };
            }

            function syncModalTitleFromFilters(filters, fallbackLabel) {
                if (!modalDateEl) {
                    return;
                }
                if (filters.from_date && filters.to_date) {
                    if (filters.from_date === filters.to_date) {
                        modalDateEl.textContent = filters.from_date;
                    } else {
                        modalDateEl.textContent = filters.from_date + ' – ' + filters.to_date;
                    }
                } else if (fallbackLabel) {
                    modalDateEl.textContent = fallbackLabel;
                }
            }

            function setModalState(state) {
                if (!modalEl) {
                    return;
                }
                if (modalLoadingState) {
                    modalLoadingState.classList.toggle('d-none', state !== 'loading');
                }
                if (modalTableWrapper) {
                    modalTableWrapper.classList.toggle('d-none', state !== 'data');
                }
                if (modalEmptyState) {
                    if (state === 'empty') {
                        modalEmptyState.classList.remove('d-none');
                    } else {
                        modalEmptyState.classList.add('d-none');
                        modalEmptyState.innerHTML = defaultEmptyMessage;
                    }
                }
            }

            function destroyAppointmentsTable() {
                if (appointmentsTable) {
                    appointmentsTable.destroy();
                    appointmentsTable = null;
                }
                const table = document.getElementById('dashboardAppointmentsTable');
                if (table) {
                    const tbody = table.querySelector('tbody');
                    if (tbody) {
                        tbody.innerHTML = '';
                    }
                }
            }

            function initAppointmentsDataTable() {
                if (typeof window.jQuery === 'undefined' || !window.jQuery.fn.DataTable) {
                    setModalState('empty');
                    if (modalEmptyState) {
                        modalEmptyState.innerHTML = '<p class="text-danger mb-0">DataTables library is unavailable.</p>';
                    }
                    return;
                }

                destroyAppointmentsTable();
                setModalState('data');

                appointmentsTable = window.jQuery('#dashboardAppointmentsTable').DataTable({
                    processing: true,
                    serverSide: true,
                    searching: true,
                    ordering: false,
                    pageLength: appointmentsPerPage,
                    lengthMenu: [[10, 15, 25, 50], [10, 15, 25, 50]],
                    autoWidth: false,
                    responsive: true,
                    deferRender: true,
                    language: {
                        search: 'Search:',
                        searchPlaceholder: 'Patient, MR#, consultant...',
                        lengthMenu: 'Show _MENU_',
                        info: 'Showing _START_ to _END_ of _TOTAL_ appointments',
                        infoEmpty: 'No appointments found',
                        zeroRecords: 'No matching appointments',
                        processing: 'Loading appointments...'
                    },
                    dom: '<"row align-items-center mb-3"<"col-sm-6"l><"col-sm-6 text-sm-end"f>>rt<"row align-items-center mt-2"<"col-sm-5"i><"col-sm-7"p>>',
                    ajax: {
                        url: dayDetailsEndpoint,
                        data: function (d) {
                            const filters = getPopupFilters();
                            d.from_date = filters.from_date;
                            d.to_date = filters.to_date;
                            if (filters.consultant_id) {
                                d.consultant_id = filters.consultant_id;
                            }
                            if (filters.opd_type_id) {
                                d.opd_type_id = filters.opd_type_id;
                            }
                        },
                        dataSrc: function (json) {
                            if (modalDateEl && json.date_label) {
                                modalDateEl.textContent = json.date_label;
                            }
                            if (modalCountEl) {
                                const total = json.recordsFiltered ?? json.total ?? 0;
                                modalCountEl.textContent = total
                                    ? (total + (total === 1 ? ' appointment' : ' appointments'))
                                    : 'No appointments';
                            }
                            return json.data || [];
                        },
                        error: function () {
                            setModalState('empty');
                            if (modalEmptyState) {
                                modalEmptyState.innerHTML = '<i class="bx bx-error-circle display-6 text-danger"></i><p class="text-danger mt-2 mb-0">Unable to fetch appointments for the selected filters.</p>';
                            }
                        }
                    },
                    columns: [
                        {
                            data: 'DT_RowIndex',
                            className: 'text-muted',
                            width: '48px'
                        },
                        {
                            data: 'patient_name',
                            render: function (data, type, row) {
                                let html = '<div class="patient-cell"><div class="patient-name">' + (data || 'N/A') + '</div>';
                                if (row.mr_no) {
                                    html += '<div class="text-muted small">MR# ' + row.mr_no + '</div>';
                                }
                                if (row.contact) {
                                    html += '<div class="text-muted small">' + row.contact + '</div>';
                                }
                                html += '</div>';
                                return html;
                            }
                        },
                        {
                            data: 'consultant',
                            render: function (data) {
                                return data ? '<span class="badge-soft">' + data + '</span>' : '-';
                            }
                        },
                        {
                            data: 'opd_type',
                            defaultContent: '-'
                        },
                        {
                            data: 'appointment_datetime',
                            defaultContent: '-'
                        },
                        {
                            data: 'created_by',
                            defaultContent: '-'
                        }
                    ]
                });
            }

            function reloadAppointmentsTable() {
                const filters = getPopupFilters();
                if (!filters.from_date || !filters.to_date) {
                    return;
                }
                modalCurrentFrom = filters.from_date;
                modalCurrentTo = filters.to_date;
                syncModalTitleFromFilters(filters);

                if (!appointmentsTable) {
                    setModalState('loading');
                    initAppointmentsDataTable();
                    return;
                }

                appointmentsTable.ajax.reload(null, true);
            }

            function openAppointmentsModal(fromDate, toDate, label) {
                if (!modalInstance) {
                    return;
                }
                modalBaseFrom = fromDate;
                modalBaseTo = toDate;
                modalCurrentFrom = fromDate;
                modalCurrentTo = toDate;
                modalCurrentPage = 1;

                if (popupFromInput) popupFromInput.value = fromDate || '';
                if (popupToInput) popupToInput.value = toDate || '';
                if (popupConsultantInput) popupConsultantInput.value = '';
                if (popupOpdInput) popupOpdInput.value = '';

                if (modalDateEl) {
                    modalDateEl.textContent = label || '';
                }
                if (modalCountEl) {
                    modalCountEl.textContent = '';
                }
                if (modalEmptyState) {
                    modalEmptyState.innerHTML = defaultEmptyMessage;
                }

                destroyAppointmentsTable();
                setModalState('loading');
                modalInstance.show();

                setTimeout(function () {
                    initAppointmentsDataTable();
                }, 180);
            }

            if (popupApplyBtn) {
                popupApplyBtn.addEventListener('click', function () {
                    reloadAppointmentsTable();
                });
            }

            if (popupResetBtn) {
                popupResetBtn.addEventListener('click', function () {
                    if (popupFromInput) popupFromInput.value = modalBaseFrom || '';
                    if (popupToInput) popupToInput.value = modalBaseTo || '';
                    if (popupConsultantInput) popupConsultantInput.value = '';
                    if (popupOpdInput) popupOpdInput.value = '';
                    reloadAppointmentsTable();
                });
            }

            [popupFromInput, popupToInput, popupConsultantInput, popupOpdInput].forEach(function (el) {
                if (!el) {
                    return;
                }
                el.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        reloadAppointmentsTable();
                    }
                });
            });

            function handleAppointmentBarClick(index, data) {
                if (barClickLock) {
                    return;
                }
                if (typeof index !== 'number' || index < 0) {
                    return;
                }
                const range = resolveBarRange(index);
                if (!range || !data[index]) {
                    return;
                }
                barClickLock = true;
                openAppointmentsModal(range.from, range.to, range.label);
                setTimeout(function () {
                    barClickLock = false;
                }, 600);
            }

            function resolveBarRange(index) {
                const key = appointmentDates[index];
                if (!key) {
                    return null;
                }

                if (appointmentMode === 'monthly') {
                    const monthStart = new Date(key + 'T00:00:00');
                    const monthEnd = new Date(monthStart.getFullYear(), monthStart.getMonth() + 1, 0);
                    const pad = function (n) { return String(n).padStart(2, '0'); };
                    const format = function (d) {
                        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
                    };

                    let from = format(monthStart);
                    let to = format(monthEnd);
                    if (dashboardFromDate && from < dashboardFromDate) {
                        from = dashboardFromDate;
                    }
                    if (dashboardToDate && to > dashboardToDate) {
                        to = dashboardToDate;
                    }
                    return { from: from, to: to, label: appointmentLabels[index] || from };
                }

                return {
                    from: key,
                    to: key,
                    label: appointmentLabels[index] || key
                };
            }


            function renderDashboardCharts() {
                if (typeof window.ApexCharts === 'undefined') {
                    const chartEl = document.querySelector('#monthlyAppointmentsChart');
                    if (chartEl) {
                        chartEl.innerHTML = '<div class="text-center text-muted py-5">Unable to load chart library.</div>';
                    }
                    return;
                }

                populateAppointmentsChart(appointmentLabels, appointmentCounts, appointmentMode);
                populateChartData(
                    'dailyAdmissionsChart',
                    @json($daily_admissions['months'] ?? []),
                    @json(array_values($daily_admissions['amount'] ?? [])),
                    chartColors.daily
                );
                populateChartData(
                    'totalProcedures',
                    @json($total_procedures['months'] ?? []),
                    @json(array_values($total_procedures['amount'] ?? [])),
                    chartColors.procedures
                );
                populateChartData(
                    'monthlyAdmissions',
                    @json($yearly_admissions['months'] ?? []),
                    @json(array_values($yearly_admissions['amount'] ?? [])),
                    chartColors.monthly
                );
                populateProceduresDoneChart(
                    @json($surgery['labels'] ?? []),
                    @json(array_values($surgery['amount'] ?? []))
                );
            }

            function populateProceduresDoneChart(labels, data) {
                const el = document.querySelector('#proceduresDoneChart');
                if (!el) {
                    return;
                }

                if (!labels.length) {
                    el.innerHTML = '<div class="text-center text-muted py-5">No procedure data available from in-patient admissions.</div>';
                    return;
                }

                const chartHeight = Math.max(320, labels.length * 42);

                const chart = new ApexCharts(el, {
                    chart: {
                        height: chartHeight,
                        type: 'bar',
                        toolbar: { show: false },
                        fontFamily: 'inherit'
                    },
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 6,
                            barHeight: '62%',
                            distributed: true,
                            dataLabels: {
                                position: 'top'
                            }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        formatter: function (val) {
                            return val;
                        },
                        offsetX: 8,
                        style: {
                            fontSize: '12px',
                            fontWeight: 600,
                            colors: ['#2f3a4a']
                        }
                    },
                    colors: ['#5a8dee', '#39da8a', '#00cfe8', '#ff9f43', '#ff5b5c', '#9b59b6', '#20c997', '#fdac41'],
                    series: [{
                        name: 'Procedures',
                        data: data
                    }],
                    grid: {
                        borderColor: borderColor,
                        strokeDashArray: 4,
                        xaxis: { lines: { show: true } },
                        yaxis: { lines: { show: false } }
                    },
                    xaxis: {
                        categories: labels,
                        labels: {
                            style: { colors: axisColor, fontSize: '12px' }
                        }
                    },
                    yaxis: {
                        labels: {
                            style: {
                                colors: '#516377',
                                fontSize: '12px',
                                fontWeight: 600
                            }
                        }
                    },
                    legend: { show: false },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return val + ' cases';
                            }
                        }
                    }
                });
                chart.render();
            }

            function populateAppointmentsChart(labels, data, mode) {
                const el = document.querySelector('#monthlyAppointmentsChart');
                if (!el) {
                    return;
                }

                if (!labels.length) {
                    el.innerHTML = '<div class="text-center text-muted py-5">No appointments found for the selected date range.</div>';
                    return;
                }

                const showLabels = labels.length <= 40;
                const chart = new ApexCharts(el, {
                    chart: {
                        height: 360,
                        type: 'bar',
                        toolbar: {
                            show: labels.length > 31,
                            tools: {
                                download: false,
                                selection: false,
                                zoom: true,
                                zoomin: true,
                                zoomout: true,
                                pan: true,
                                reset: true
                            }
                        },
                        fontFamily: 'inherit',
                        events: {
                            dataPointSelection: function (event, chartContext, config) {
                                handleAppointmentBarClick(config.dataPointIndex, data);
                            }
                        }
                    },
                    plotOptions: {
                        bar: {
                            columnWidth: labels.length > 60 ? '70%' : '52%',
                            borderRadius: 6
                        }
                    },
                    states: {
                        active: {
                            filter: { type: 'none' }
                        }
                    },
                    dataLabels: {
                        enabled: showLabels,
                        formatter: function (val) {
                            return val > 0 ? val : '';
                        },
                        offsetY: -14,
                        style: {
                            fontSize: '11px',
                            colors: ['#304758']
                        }
                    },
                    colors: ['#5A8DEE'],
                    series: [{
                        name: 'Appointments',
                        data: data
                    }],
                    grid: {
                        borderColor: borderColor,
                        strokeDashArray: 4,
                        padding: { bottom: -8 }
                    },
                    xaxis: {
                        categories: labels,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: {
                            rotate: mode === 'monthly' ? 0 : -30,
                            hideOverlappingLabels: true,
                            style: { colors: axisColor, fontSize: '11px' }
                        }
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        labels: {
                            style: { colors: axisColor },
                            formatter: function (val) {
                                return Math.floor(val);
                            }
                        }
                    },
                    legend: { show: false },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return val + ' appointments · click to view list';
                            }
                        }
                    }
                });
                chart.render();
            }

            function populateChartData(id, months, data, color) {
                const el = document.querySelector('#' + id);
                if (!el) {
                    return;
                }

                const chart = new ApexCharts(el, {
                    chart: {
                        height: 260,
                        type: 'bar',
                        toolbar: { show: false },
                        fontFamily: 'inherit'
                    },
                    plotOptions: {
                        bar: {
                            horizontal: false,
                            columnWidth: '45%',
                            borderRadius: 4
                        }
                    },
                    dataLabels: { enabled: false },
                    colors: [color],
                    series: [{
                        name: '{{ date('Y') }}',
                        data: data
                    }],
                    grid: {
                        borderColor: borderColor,
                        strokeDashArray: 4,
                        padding: { bottom: -8 }
                    },
                    xaxis: {
                        categories: months,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: {
                            style: { colors: axisColor, fontSize: '11px' },
                            rotate: -45,
                            hideOverlappingLabels: true
                        }
                    },
                    yaxis: {
                        min: 0,
                        tickAmount: 4,
                        labels: {
                            style: { colors: axisColor }
                        }
                    },
                    legend: { show: false },
                    tooltip: {
                        y: {
                            formatter: function (val) {
                                return 'Total: ' + val;
                            }
                        }
                    }
                });
                chart.render();
            }

            if (typeof window.ApexCharts !== 'undefined') {
                renderDashboardCharts();
            } else {
                const fallback = document.createElement('script');
                fallback.src = "{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}";
                fallback.onload = renderDashboardCharts;
                fallback.onerror = function () {
                    const chartEl = document.querySelector('#monthlyAppointmentsChart');
                    if (chartEl) {
                        chartEl.innerHTML = '<div class="text-center text-muted py-5">Unable to load chart library.</div>';
                    }
                };
                document.head.appendChild(fallback);
            }

            populateChart(
                'investigation_chart',
                @json($investigation_chart_title ?? []),
                @json($investigation_chart_data ?? [])
            );

            function populateChart(chartId, categoriesName, categoryData) {
                if (typeof Highcharts === 'undefined' || !document.getElementById(chartId)) {
                    return;
                }
                Highcharts.chart(chartId, {
                    chart: { type: 'column', backgroundColor: 'transparent' },
                    title: { text: null },
                    credits: { enabled: false },
                    xAxis: {
                        categories: categoriesName,
                        labels: { enabled: false },
                        title: { text: null }
                    },
                    yAxis: {
                        min: 0,
                        title: {
                            text: 'Investigations Cost',
                            align: 'high'
                        },
                        labels: { overflow: 'justify' },
                        gridLineColor: '#eef1f4'
                    },
                    tooltip: { valuePrefix: 'PKR: ' },
                    legend: { enabled: false },
                    plotOptions: {
                        column: {
                            borderRadius: 3,
                            dataLabels: { enabled: false }
                        }
                    },
                    series: [{
                        name: 'Amount',
                        data: categoryData,
                        colorByPoint: true,
                        colors: ['#FF5733', '#3357FF', '#20c997', '#fdac41', '#9b59b6', '#f1c40f', '#e74c3c', '#2ecc71', '#3498db', '#1abc9c']
                    }]
                });
            }

            if (typeof Highcharts !== 'undefined' && document.getElementById('patients_summary')) {
            Highcharts.chart('patients_summary', {
                chart: { type: 'column', backgroundColor: 'transparent' },
                title: { text: null },
                credits: { enabled: false },
                xAxis: {
                    categories: ['Total Patients', 'Discharged', 'Admitted', 'Cancelled', 'Referred'],
                    title: { text: null }
                },
                yAxis: {
                    min: 0,
                    title: { text: 'Total Patients', align: 'high' },
                    labels: { overflow: 'justify' },
                    gridLineColor: '#eef1f4'
                },
                tooltip: { valuePrefix: '' },
                legend: { enabled: false },
                plotOptions: {
                    column: {
                        borderRadius: 3,
                        dataLabels: { enabled: false }
                    }
                },
                series: [{
                    name: 'Patients',
                    data: [
                        {{ (int) ($total_patients ?? 0) }},
                        {{ (int) ($discharged_patients ?? 0) }},
                        {{ (int) ($admitted_patients ?? 0) }},
                        {{ (int) ($canceled_patients ?? 0) }},
                        {{ (int) ($reffered_patients ?? 0) }}
                    ],
                    colorByPoint: true,
                    colors: ['#FF5733', '#3357FF', '#20c997', '#fdac41', '#9b59b6']
                }]
            });
            }

            (function initDashboardDateFilter() {
                function formatDate(date) {
                    const y = date.getFullYear();
                    const m = String(date.getMonth() + 1).padStart(2, '0');
                    const d = String(date.getDate()).padStart(2, '0');
                    return y + '-' + m + '-' + d;
                }

                const fromInput = document.getElementById('from_date');
                const toInput = document.getElementById('to_date');
                const form = document.getElementById('dashboard-filter-form');
                if (!fromInput || !toInput || !form) {
                    return;
                }

                form.addEventListener('submit', function (e) {
                    if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
                        e.preventDefault();
                        alert('From Date cannot be greater than To Date.');
                    }
                });

                document.querySelectorAll('[data-preset]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        const preset = btn.getAttribute('data-preset');
                        const today = new Date();
                        let from = new Date(today);
                        let to = new Date(today);

                        if (preset === 'today') {
                            from = today;
                            to = today;
                        } else if (preset === 'week') {
                            const day = today.getDay() || 7;
                            from = new Date(today);
                            from.setDate(today.getDate() - day + 1);
                            to = today;
                        } else if (preset === 'month') {
                            from = new Date(today.getFullYear(), today.getMonth(), 1);
                            to = today;
                        } else if (preset === 'year') {
                            from = new Date(today.getFullYear(), 0, 1);
                            to = today;
                        }

                        fromInput.value = formatDate(from);
                        toInput.value = formatDate(to);
                        form.submit();
                    });
                });
            })();
            });
        </script>
    @endif
@endpush
