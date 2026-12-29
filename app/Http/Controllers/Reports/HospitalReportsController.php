<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\HospitalReportAnalytics;
use Illuminate\Http\Request;

class HospitalReportsController extends Controller
{
    protected HospitalReportAnalytics $analytics;

    public function __construct(HospitalReportAnalytics $analytics)
    {
        $this->analytics = $analytics;
    }

    protected function range(Request $request): array
    {
        return $this->analytics->resolveDateRange(
            $request->input('from_date'),
            $request->input('to_date')
        );
    }

    protected function baseViewData(Request $request, string $active): array
    {
        $range = $this->range($request);

        return [
            'title' => 'Hospital Reports',
            'from_date' => $range['from_date'],
            'to_date' => $range['to_date'],
            'date_range_label' => $range['label'],
            'active_report' => $active,
            'report_nav' => [
                [
                    'key' => 'overview',
                    'label' => 'Overview',
                    'route' => 'reports.hospital_reports.overview',
                    'icon' => 'bx-grid-alt',
                ],
                [
                    'key' => 'profit_loss',
                    'label' => 'Profit & Loss',
                    'route' => 'reports.hospital_reports.profit_loss',
                    'icon' => 'bx-wallet',
                ],
                [
                    'key' => 'doctors',
                    'label' => 'Doctors',
                    'route' => 'reports.hospital_reports.doctors',
                    'icon' => 'bx-user-voice',
                ],
                [
                    'key' => 'procedures',
                    'label' => 'Admissions & Procedures',
                    'route' => 'reports.hospital_reports.procedures',
                    'icon' => 'bx-clinic',
                ],
                [
                    'key' => 'departments',
                    'label' => 'Pharmacy & Lab',
                    'route' => 'reports.hospital_reports.departments',
                    'icon' => 'bx-analyse',
                ],
            ],
        ];
    }

    public function overview(Request $request)
    {
        $data = $this->baseViewData($request, 'overview');
        $comparison = $this->analytics->departmentComparison($data['from_date'], $data['to_date']);

        return view('reports.hospital_reports.overview', array_merge($data, [
            'page_title' => 'Executive Overview',
            'comparison' => $comparison,
        ]));
    }

    public function profitLoss(Request $request)
    {
        $data = $this->baseViewData($request, 'profit_loss');
        $pharmacy = $this->analytics->pharmacySummary($data['from_date'], $data['to_date']);
        $lab = $this->analytics->labSummary($data['from_date'], $data['to_date']);
        $appointments = $this->analytics->appointmentSummary($data['from_date'], $data['to_date']);
        $ipd = $this->analytics->admissionSummary($data['from_date'], $data['to_date']);

        $pl = [
            ['department' => 'Appointments — Hospital Share', 'income' => $appointments['hospital_share'], 'expense' => 0, 'result' => $appointments['hospital_share'], 'note' => 'Stored hospital_share'],
            ['department' => 'Appointments — Consultant Share', 'income' => $appointments['consultant_share'], 'expense' => $appointments['consultant_share'], 'result' => 0, 'note' => 'Paid to consultants'],
            ['department' => 'Pharmacy', 'income' => $pharmacy['total_revenue'], 'expense' => $pharmacy['total_cost'] + $pharmacy['total_discount'], 'result' => $pharmacy['net_profit'], 'note' => 'Same as daily-product-sales'],
            ['department' => 'Laboratory', 'income' => $lab['net_sale'], 'expense' => $lab['total_cost'], 'result' => $lab['profit'], 'note' => 'sale − discount − inv_amount'],
            ['department' => 'IPD Case Balance', 'income' => $ipd['totals']['procedure_amount'], 'expense' => $ipd['totals']['investigation'] + $ipd['totals']['medicine'] + $ipd['totals']['consultant_share'] + $ipd['totals']['service_charges'], 'result' => $ipd['totals']['balance'], 'note' => 'Procedure − case costs'],
        ];

        $ownerResult = collect($pl)->sum('result');

        return view('reports.hospital_reports.profit_loss', array_merge($data, [
            'page_title' => 'Profit & Loss Statement',
            'pharmacy' => $pharmacy,
            'lab' => $lab,
            'appointments' => $appointments,
            'ipd' => $ipd,
            'pl_rows' => $pl,
            'owner_result' => $ownerResult,
        ]));
    }

    public function doctors(Request $request)
    {
        $data = $this->baseViewData($request, 'doctors');
        $doctors = $this->analytics->doctorAppointmentPerformance($data['from_date'], $data['to_date']);
        $appointments = $this->analytics->appointmentSummary($data['from_date'], $data['to_date']);
        $ipd = $this->analytics->admissionSummary($data['from_date'], $data['to_date']);

        return view('reports.hospital_reports.doctors', array_merge($data, [
            'page_title' => 'Doctor Performance',
            'doctors' => $doctors,
            'appointments' => $appointments,
            'ipd_by_doctor' => $ipd['by_doctor'],
        ]));
    }

    public function procedures(Request $request)
    {
        $data = $this->baseViewData($request, 'procedures');
        $ipd = $this->analytics->admissionSummary($data['from_date'], $data['to_date']);

        return view('reports.hospital_reports.procedures', array_merge($data, [
            'page_title' => 'Admissions & Procedures',
            'ipd' => $ipd,
        ]));
    }

    public function departments(Request $request)
    {
        $data = $this->baseViewData($request, 'departments');
        $pharmacy = $this->analytics->pharmacySummary($data['from_date'], $data['to_date']);
        $lab = $this->analytics->labSummary($data['from_date'], $data['to_date']);

        return view('reports.hospital_reports.departments', array_merge($data, [
            'page_title' => 'Pharmacy & Laboratory',
            'pharmacy' => $pharmacy,
            'lab' => $lab,
        ]));
    }
}
