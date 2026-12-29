<?php

namespace App\Services;

use App\Models\Patient\InPatientAdmission;
use App\Models\Patient\PatientInvestigation;
use App\Models\Patient\PatientServiceCharges;
use App\Models\SaleDetails;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Hospital owner analytics — read-only aggregates against existing tables.
 * Pharmacy P&L mirrors DailyProductSalesController::getProductSalesWithPurchasePrice.
 */
class HospitalReportAnalytics
{
    public function resolveDateRange(?string $from_date, ?string $to_date): array
    {
        $now = Carbon::now();
        if (!$from_date) {
            $from_date = $now->copy()->startOfMonth()->toDateString();
        }
        if (!$to_date) {
            $to_date = $now->toDateString();
        }
        if (Carbon::parse($from_date)->greaterThan(Carbon::parse($to_date))) {
            [$from_date, $to_date] = [$to_date, $from_date];
        }

        $label = $from_date === $to_date
            ? Carbon::parse($from_date)->format('d M Y')
            : Carbon::parse($from_date)->format('d M Y') . ' – ' . Carbon::parse($to_date)->format('d M Y');

        return compact('from_date', 'to_date', 'label');
    }

    /** Same formulas as public/daily-product-sales with-cost endpoint. */
    public function pharmacySummary(string $from, string $to): array
    {
        $productSales = SaleDetails::select([
            'products.ProductID',
            'products.ProductName',
            DB::raw('SUM(sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0)) as total_quantity_sold'),
            DB::raw('SUM(sale_details.UnitePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as total_revenue'),
            DB::raw('SUM(sale_details.PurchasePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as total_cost'),
            DB::raw('SUM((sale_details.Quantity * sale_details.UnitePrice * COALESCE(sale.discount_percentage, 0) / 100)) as total_discount'),
            DB::raw('SUM((sale_details.UnitePrice - sale_details.PurchasePrice) * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as gross_profit'),
            DB::raw('COUNT(DISTINCT sale_details.SaleID) as total_transactions'),
        ])
            ->join('products', 'sale_details.ProductID', '=', 'products.ProductID')
            ->join('sale', 'sale_details.SaleID', '=', 'sale.SaleID')
            ->whereDate('sale.Date', '>=', $from)
            ->whereDate('sale.Date', '<=', $to)
            ->groupBy('products.ProductID', 'products.ProductName')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($item) {
                $item->net_profit = (float) $item->gross_profit - (float) $item->total_discount;
                $item->profit_margin = $item->total_revenue > 0
                    ? round(($item->net_profit / $item->total_revenue) * 100, 2)
                    : 0;
                return $item;
            });

        $revenue = (float) $productSales->sum('total_revenue');
        $cost = (float) $productSales->sum('total_cost');
        $discount = (float) $productSales->sum('total_discount');
        $gross = (float) $productSales->sum('gross_profit');
        $net = $gross - $discount;

        $daily = SaleDetails::select([
            DB::raw('DATE(sale.Date) as day'),
            DB::raw('SUM(sale_details.UnitePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as revenue'),
            DB::raw('SUM(sale_details.PurchasePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as cost'),
            DB::raw('SUM((sale_details.UnitePrice - sale_details.PurchasePrice) * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as gross_profit'),
            DB::raw('SUM((sale_details.Quantity * sale_details.UnitePrice * COALESCE(sale.discount_percentage, 0) / 100)) as discount'),
        ])
            ->join('sale', 'sale_details.SaleID', '=', 'sale.SaleID')
            ->whereDate('sale.Date', '>=', $from)
            ->whereDate('sale.Date', '<=', $to)
            ->groupBy(DB::raw('DATE(sale.Date)'))
            ->orderBy('day')
            ->get()
            ->map(function ($row) {
                $row->net_profit = (float) $row->gross_profit - (float) $row->discount;
                return $row;
            });

        return [
            'total_revenue' => $revenue,
            'total_cost' => $cost,
            'total_discount' => $discount,
            'gross_profit' => $gross,
            'net_profit' => $net,
            'profit_margin' => $revenue > 0 ? round(($net / $revenue) * 100, 2) : 0,
            'total_products' => $productSales->count(),
            'total_quantity_sold' => (float) $productSales->sum('total_quantity_sold'),
            'total_transactions' => (int) $productSales->sum('total_transactions'),
            'top_products' => $productSales->take(12)->values(),
            'products' => $productSales,
            'daily' => $daily,
        ];
    }

    public function labSummary(string $from, string $to): array
    {
        $agg = PatientInvestigation::query()
            ->where('is_active', 1)
            ->whereDate('inv_date', '>=', $from)
            ->whereDate('inv_date', '<=', $to)
            ->selectRaw('
                COUNT(*) as total_tests,
                COALESCE(SUM(inv_amount), 0) as total_cost,
                COALESCE(SUM(sale_price), 0) as total_sale,
                COALESCE(SUM(discount_amount), 0) as total_discount,
                COALESCE(SUM(sale_price - COALESCE(discount_amount, 0)), 0) as net_sale,
                COALESCE(SUM((sale_price - COALESCE(discount_amount, 0)) - COALESCE(inv_amount, 0)), 0) as profit,
                COALESCE(SUM(consultant_share_amount), 0) as consultant_share
            ')
            ->first();

        $daily = PatientInvestigation::query()
            ->where('is_active', 1)
            ->whereDate('inv_date', '>=', $from)
            ->whereDate('inv_date', '<=', $to)
            ->selectRaw('
                DATE(inv_date) as day,
                COUNT(*) as tests,
                COALESCE(SUM(inv_amount), 0) as cost,
                COALESCE(SUM(sale_price - COALESCE(discount_amount, 0)), 0) as net_sale,
                COALESCE(SUM((sale_price - COALESCE(discount_amount, 0)) - COALESCE(inv_amount, 0)), 0) as profit
            ')
            ->groupBy(DB::raw('DATE(inv_date)'))
            ->orderBy('day')
            ->get();

        $byInvestigation = PatientInvestigation::query()
            ->where('patient_investigations.is_active', 1)
            ->whereDate('patient_investigations.inv_date', '>=', $from)
            ->whereDate('patient_investigations.inv_date', '<=', $to)
            ->leftJoin('investigation_sub_category as isc', 'isc.id', '=', 'patient_investigations.investigation_sub_category_id')
            ->selectRaw('
                isc.name as investigation_name,
                COUNT(*) as tests,
                COALESCE(SUM(patient_investigations.inv_amount), 0) as cost,
                COALESCE(SUM(patient_investigations.sale_price - COALESCE(patient_investigations.discount_amount, 0)), 0) as net_sale,
                COALESCE(SUM((patient_investigations.sale_price - COALESCE(patient_investigations.discount_amount, 0)) - COALESCE(patient_investigations.inv_amount, 0)), 0) as profit
            ')
            ->groupBy('isc.id', 'isc.name')
            ->orderByDesc('profit')
            ->limit(15)
            ->get();

        return [
            'total_tests' => (int) ($agg->total_tests ?? 0),
            'total_cost' => (float) ($agg->total_cost ?? 0),
            'total_sale' => (float) ($agg->total_sale ?? 0),
            'total_discount' => (float) ($agg->total_discount ?? 0),
            'net_sale' => (float) ($agg->net_sale ?? 0),
            'profit' => (float) ($agg->profit ?? 0),
            'consultant_share' => (float) ($agg->consultant_share ?? 0),
            'daily' => $daily,
            'top_investigations' => $byInvestigation,
        ];
    }

    public function appointmentSummary(string $from, string $to): array
    {
        $base = DB::table('appointments')
            ->where('is_active', 1)
            ->whereDate('appointment_date', '>=', $from)
            ->whereDate('appointment_date', '<=', $to);

        $count = (clone $base)->count();
        $hospital = (float) (clone $base)->sum('hospital_share');
        $consultant = (float) (clone $base)->sum('consultant_share');

        $daily = DB::table('appointments')
            ->where('is_active', 1)
            ->whereDate('appointment_date', '>=', $from)
            ->whereDate('appointment_date', '<=', $to)
            ->selectRaw('
                DATE(appointment_date) as day,
                COUNT(*) as total,
                COALESCE(SUM(hospital_share), 0) as hospital_share,
                COALESCE(SUM(consultant_share), 0) as consultant_share
            ')
            ->groupBy(DB::raw('DATE(appointment_date)'))
            ->orderBy('day')
            ->get();

        $byOpd = DB::table('appointments as a')
            ->leftJoin('opd_type as o', 'o.id', '=', 'a.opd_type_id')
            ->where('a.is_active', 1)
            ->whereDate('a.appointment_date', '>=', $from)
            ->whereDate('a.appointment_date', '<=', $to)
            ->selectRaw('
                COALESCE(o.name, "Unknown") as opd_name,
                COUNT(*) as total,
                COALESCE(SUM(a.hospital_share), 0) as hospital_share,
                COALESCE(SUM(a.consultant_share), 0) as consultant_share
            ')
            ->groupBy('a.opd_type_id', 'o.name')
            ->orderByDesc('total')
            ->get();

        return [
            'total_appointments' => $count,
            'hospital_share' => $hospital,
            'consultant_share' => $consultant,
            'total_amount' => $hospital + $consultant,
            'daily' => $daily,
            'by_opd' => $byOpd,
        ];
    }

    public function doctorAppointmentPerformance(string $from, string $to): array
    {
        $rows = DB::table('appointments as a')
            ->join('consultants as c', 'c.id', '=', 'a.consultant_id')
            ->where('a.is_active', 1)
            ->whereDate('a.appointment_date', '>=', $from)
            ->whereDate('a.appointment_date', '<=', $to)
            ->selectRaw('
                a.consultant_id,
                c.name as doctor_name,
                COUNT(*) as appointments,
                COALESCE(SUM(a.hospital_share), 0) as hospital_share,
                COALESCE(SUM(a.consultant_share), 0) as consultant_share,
                COALESCE(SUM(a.hospital_share + a.consultant_share), 0) as total_amount,
                COALESCE(AVG(a.hospital_share + a.consultant_share), 0) as avg_amount
            ')
            ->groupBy('a.consultant_id', 'c.name')
            ->orderByDesc('appointments')
            ->get();

        return [
            'doctors' => $rows,
            'total_doctors' => $rows->count(),
            'top_by_appointments' => $rows->take(12)->values(),
            'top_by_amount' => $rows->sortByDesc('total_amount')->take(12)->values()->values(),
        ];
    }

    public function admissionSummary(string $from, string $to): array
    {
        $admissions = InPatientAdmission::query()
            ->where('is_active', 1)
            ->whereDate('admission_date', '>=', $from)
            ->whereDate('admission_date', '<=', $to)
            ->with(['patient', 'consultant', 'consultant_procedure.procedure'])
            ->get();

        $ids = $admissions->pluck('id')->all();

        $investigationByAdmission = [];
        if ($ids) {
            $invRows = PatientInvestigation::with('subCategory')
                ->whereIn('admission_id', $ids)
                ->where('is_active', 1)
                ->get();
            foreach ($invRows as $inv) {
                $aid = $inv->admission_id;
                $investigationByAdmission[$aid] = ($investigationByAdmission[$aid] ?? 0)
                    + (float) ($inv->subCategory->sale_price ?? $inv->sale_price ?? 0);
            }
        }

        $serviceByAdmission = [];
        if ($ids) {
            foreach (
                PatientServiceCharges::query()
                    ->whereIn('admission_id', $ids)
                    ->where('is_active', 1)
                    ->select('admission_id', DB::raw('SUM(service_rate) as total_service'))
                    ->groupBy('admission_id')
                    ->get() as $svc
            ) {
                $serviceByAdmission[$svc->admission_id] = (float) $svc->total_service;
            }
        }

        $medicineByAdmission = [];
        if ($ids) {
            foreach (
                SaleDetails::query()
                    ->whereIn('admission_id', $ids)
                    ->get(['admission_id', 'Quantity', 'ReturnQuantity', 'UnitePrice']) as $detail
            ) {
                $aid = $detail->admission_id;
                $consumed = (float) $detail->Quantity - (float) ($detail->ReturnQuantity ?? 0);
                $medicineByAdmission[$aid] = ($medicineByAdmission[$aid] ?? 0)
                    + ($consumed * (float) $detail->UnitePrice);
            }
        }

        $cases = [];
        $totals = [
            'admissions' => 0,
            'procedure_amount' => 0.0,
            'investigation' => 0.0,
            'medicine' => 0.0,
            'consultant_share' => 0.0,
            'service_charges' => 0.0,
            'balance' => 0.0,
            'admit' => 0,
            'discharged' => 0,
        ];

        $procedureMap = [];
        $doctorMap = [];
        $dailyMap = [];

        foreach ($admissions as $admission) {
            $procedureAmount = (float) ($admission->procedure_rate ?? 0);
            $isMedical = optional(optional($admission->consultant_procedure)->procedure)->type === 'Medical';
            $days = 0;
            if ($isMedical) {
                $admissionDate = Carbon::parse($admission->admission_date);
                $dischargeDate = ($admission->discharge_date === '' || $admission->discharge_date === null)
                    ? Carbon::today()
                    : Carbon::parse($admission->discharge_date);
                $days = $admissionDate->diffInDays($dischargeDate) + 1;
                $procedureAmount *= $days;
            }

            $consultantShare = (float) ($admission->consultant_share_amount ?? 0);
            $investigation = (float) ($investigationByAdmission[$admission->id] ?? 0);
            $serviceCharges = (float) ($serviceByAdmission[$admission->id] ?? 0);
            $medicine = (float) ($medicineByAdmission[$admission->id] ?? 0);
            $balance = $procedureAmount - ($consultantShare + $investigation + $serviceCharges + $medicine);

            $procedureName = optional(optional($admission->consultant_procedure)->procedure)->name ?? 'Unknown';
            $procedureType = optional(optional($admission->consultant_procedure)->procedure)->type ?? 'Unknown';
            $doctorName = $admission->consultant->name ?? 'Unknown';
            $dayKey = Carbon::parse($admission->admission_date)->toDateString();

            $cases[] = [
                'admission_id' => $admission->id,
                'patient_name' => $admission->patient->name ?? '—',
                'mr_no' => $admission->patient->mr_no ?? '',
                'admission_date' => $admission->admission_date,
                'admission_status' => $admission->admission_status,
                'consultant' => $doctorName,
                'procedure' => $procedureName,
                'procedure_type' => $procedureType,
                'is_medical' => $isMedical,
                'days' => $days,
                'procedure_amount' => $procedureAmount,
                'investigation' => $investigation,
                'medicine' => $medicine,
                'consultant_share' => $consultantShare,
                'service_charges' => $serviceCharges,
                'balance' => $balance,
            ];

            $totals['admissions']++;
            $totals['procedure_amount'] += $procedureAmount;
            $totals['investigation'] += $investigation;
            $totals['medicine'] += $medicine;
            $totals['consultant_share'] += $consultantShare;
            $totals['service_charges'] += $serviceCharges;
            $totals['balance'] += $balance;
            if (($admission->admission_status ?? '') === 'Admit') {
                $totals['admit']++;
            }
            if (($admission->admission_status ?? '') === 'Discharged') {
                $totals['discharged']++;
            }

            if (!isset($procedureMap[$procedureName])) {
                $procedureMap[$procedureName] = [
                    'procedure' => $procedureName,
                    'type' => $procedureType,
                    'count' => 0,
                    'procedure_amount' => 0.0,
                    'consultant_share' => 0.0,
                    'balance' => 0.0,
                ];
            }
            $procedureMap[$procedureName]['count']++;
            $procedureMap[$procedureName]['procedure_amount'] += $procedureAmount;
            $procedureMap[$procedureName]['consultant_share'] += $consultantShare;
            $procedureMap[$procedureName]['balance'] += $balance;

            if (!isset($doctorMap[$doctorName])) {
                $doctorMap[$doctorName] = [
                    'doctor' => $doctorName,
                    'count' => 0,
                    'procedure_amount' => 0.0,
                    'consultant_share' => 0.0,
                    'balance' => 0.0,
                ];
            }
            $doctorMap[$doctorName]['count']++;
            $doctorMap[$doctorName]['procedure_amount'] += $procedureAmount;
            $doctorMap[$doctorName]['consultant_share'] += $consultantShare;
            $doctorMap[$doctorName]['balance'] += $balance;

            if (!isset($dailyMap[$dayKey])) {
                $dailyMap[$dayKey] = ['day' => $dayKey, 'admissions' => 0, 'procedure_amount' => 0.0, 'balance' => 0.0];
            }
            $dailyMap[$dayKey]['admissions']++;
            $dailyMap[$dayKey]['procedure_amount'] += $procedureAmount;
            $dailyMap[$dayKey]['balance'] += $balance;
        }

        $byProcedure = collect($procedureMap)->sortByDesc('count')->values();
        $byType = $byProcedure->groupBy('type')->map(function ($group, $type) {
            return [
                'type' => $type ?: 'Unknown',
                'count' => $group->sum('count'),
                'procedure_amount' => $group->sum('procedure_amount'),
                'balance' => $group->sum('balance'),
            ];
        })->values();

        ksort($dailyMap);

        return [
            'cases' => $cases,
            'totals' => $totals,
            'by_procedure' => $byProcedure,
            'by_type' => $byType,
            'by_doctor' => collect($doctorMap)->sortByDesc('count')->values(),
            'daily' => array_values($dailyMap),
        ];
    }

    public function departmentComparison(string $from, string $to): array
    {
        $pharmacy = $this->pharmacySummary($from, $to);
        $lab = $this->labSummary($from, $to);
        $appt = $this->appointmentSummary($from, $to);
        $ipd = $this->admissionSummary($from, $to);

        $combined = (float) $appt['hospital_share']
            + (float) $ipd['totals']['balance']
            + (float) $pharmacy['net_profit']
            + (float) $lab['profit'];

        $dailyTrend = $this->buildCombinedDailyTrend($from, $to, $pharmacy, $lab, $appt, $ipd);

        return [
            'pharmacy' => $pharmacy,
            'lab' => $lab,
            'appointments' => $appt,
            'ipd' => $ipd,
            'doctors' => $this->doctorAppointmentPerformance($from, $to),
            'combined_owner_result' => $combined,
            'department_profit' => [
                ['name' => 'Appointments (Hospital)', 'value' => round($appt['hospital_share'], 2)],
                ['name' => 'Pharmacy Profit', 'value' => round($pharmacy['net_profit'], 2)],
                ['name' => 'Lab Profit', 'value' => round($lab['profit'], 2)],
                ['name' => 'IPD Balance', 'value' => round($ipd['totals']['balance'], 2)],
            ],
            'department_activity' => [
                ['name' => 'Appointments', 'value' => $appt['total_appointments']],
                ['name' => 'Lab Tests', 'value' => $lab['total_tests']],
                ['name' => 'Pharmacy Txns', 'value' => $pharmacy['total_transactions']],
                ['name' => 'Admissions', 'value' => $ipd['totals']['admissions']],
            ],
            'daily_trend' => $dailyTrend,
        ];
    }

    protected function buildCombinedDailyTrend(
        string $from,
        string $to,
        array $pharmacy,
        array $lab,
        array $appt,
        array $ipd
    ): array {
        $map = [];
        foreach (CarbonPeriod::create($from, $to) as $date) {
            $key = $date->toDateString();
            $map[$key] = [
                'day' => $key,
                'label' => $date->format('d M'),
                'pharmacy_profit' => 0.0,
                'lab_profit' => 0.0,
                'appointment_hospital' => 0.0,
                'ipd_balance' => 0.0,
                'appointments' => 0,
                'admissions' => 0,
                'lab_tests' => 0,
            ];
        }

        foreach ($pharmacy['daily'] as $row) {
            $key = Carbon::parse($row->day)->toDateString();
            if (isset($map[$key])) {
                $map[$key]['pharmacy_profit'] = (float) $row->net_profit;
            }
        }
        foreach ($lab['daily'] as $row) {
            $key = Carbon::parse($row->day)->toDateString();
            if (isset($map[$key])) {
                $map[$key]['lab_profit'] = (float) $row->profit;
                $map[$key]['lab_tests'] = (int) $row->tests;
            }
        }
        foreach ($appt['daily'] as $row) {
            $key = Carbon::parse($row->day)->toDateString();
            if (isset($map[$key])) {
                $map[$key]['appointment_hospital'] = (float) $row->hospital_share;
                $map[$key]['appointments'] = (int) $row->total;
            }
        }
        foreach ($ipd['daily'] as $row) {
            $key = $row['day'];
            if (isset($map[$key])) {
                $map[$key]['ipd_balance'] = (float) $row['balance'];
                $map[$key]['admissions'] = (int) $row['admissions'];
            }
        }

        // Cap very long ranges for chart readability (monthly buckets)
        $days = count($map);
        if ($days > 45) {
            $monthly = [];
            foreach ($map as $row) {
                $mKey = Carbon::parse($row['day'])->format('Y-m');
                if (!isset($monthly[$mKey])) {
                    $monthly[$mKey] = [
                        'day' => $mKey . '-01',
                        'label' => Carbon::parse($mKey . '-01')->format('M Y'),
                        'pharmacy_profit' => 0.0,
                        'lab_profit' => 0.0,
                        'appointment_hospital' => 0.0,
                        'ipd_balance' => 0.0,
                        'appointments' => 0,
                        'admissions' => 0,
                        'lab_tests' => 0,
                    ];
                }
                foreach (['pharmacy_profit', 'lab_profit', 'appointment_hospital', 'ipd_balance', 'appointments', 'admissions', 'lab_tests'] as $f) {
                    $monthly[$mKey][$f] += $row[$f];
                }
            }
            return array_values($monthly);
        }

        return array_values($map);
    }
}
