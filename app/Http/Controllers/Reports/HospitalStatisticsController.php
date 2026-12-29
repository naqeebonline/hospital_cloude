<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Patient\InPatientAdmission;
use App\Models\Patient\PatientInvestigation;
use App\Models\Patient\PatientServiceCharges;
use App\Models\SaleDetails;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HospitalStatisticsController extends Controller
{
    public function index(Request $request)
    {
        $from_date = $request->input('from_date');
        $to_date = $request->input('to_date');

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

        $ipd = $this->buildIpdSummary($from_date, $to_date);
        $appointments = $this->buildAppointmentSummary($from_date, $to_date);
        $pharmacy = $this->buildPharmacySummary($from_date, $to_date);
        $lab = $this->buildLabSummary($from_date, $to_date);

        $overview = [
            'appointments_hospital_share' => $appointments['hospital_share'],
            'appointments_consultant_share' => $appointments['consultant_share'],
            'ipd_procedure_amount' => $ipd['totals']['procedure_amount'],
            'ipd_balance' => $ipd['totals']['balance'],
            'pharmacy_revenue' => $pharmacy['total_revenue'],
            'pharmacy_profit' => $pharmacy['net_profit'],
            'lab_sale' => $lab['totals']['net_sale'],
            'lab_cost' => $lab['totals']['cost'],
            'lab_profit' => $lab['totals']['profit'],
            'combined_profit' =>
                (float) $appointments['hospital_share']
                + (float) $ipd['totals']['balance']
                + (float) $pharmacy['net_profit']
                + (float) $lab['totals']['profit'],
        ];

        $date_range_label = $from_date === $to_date
            ? Carbon::parse($from_date)->format('d M Y')
            : Carbon::parse($from_date)->format('d M Y') . ' – ' . Carbon::parse($to_date)->format('d M Y');

        return view('reports.hospital_statistics', [
            'title' => 'Hospital Owner Statistics',
            'from_date' => $from_date,
            'to_date' => $to_date,
            'date_range_label' => $date_range_label,
            'ipd' => $ipd,
            'appointments' => $appointments,
            'pharmacy' => $pharmacy,
            'lab' => $lab,
            'overview' => $overview,
        ]);
    }

    protected function buildAppointmentSummary(string $from_date, string $to_date): array
    {
        $query = DB::table('appointments')
            ->whereDate('appointment_date', '>=', $from_date)
            ->whereDate('appointment_date', '<=', $to_date)
            ->where('is_active', 1);

        $total_appointments = (clone $query)->count();
        $hospital_share = (float) (clone $query)->sum('hospital_share');
        $consultant_share = (float) (clone $query)->sum('consultant_share');

        return [
            'total_appointments' => $total_appointments,
            'total_amount' => $hospital_share + $consultant_share,
            'hospital_share' => $hospital_share,
            'consultant_share' => $consultant_share,
        ];
    }

    protected function buildPharmacySummary(string $from_date, string $to_date): array
    {
        $rows = SaleDetails::select([
            DB::raw('SUM(sale_details.UnitePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as total_revenue'),
            DB::raw('SUM(sale_details.PurchasePrice * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as total_cost'),
            DB::raw('SUM((sale_details.Quantity * sale_details.UnitePrice * COALESCE(sale.discount_percentage, 0) / 100)) as total_discount'),
            DB::raw('SUM((sale_details.UnitePrice - sale_details.PurchasePrice) * (sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0))) as gross_profit'),
            DB::raw('SUM(sale_details.Quantity - COALESCE(sale_details.ReturnQuantity, 0)) as total_quantity_sold'),
            DB::raw('COUNT(DISTINCT sale_details.SaleID) as total_transactions'),
        ])
            ->join('sale', 'sale_details.SaleID', '=', 'sale.SaleID')
            ->whereDate('sale.Date', '>=', $from_date)
            ->whereDate('sale.Date', '<=', $to_date)
            ->first();

        $total_revenue = (float) ($rows->total_revenue ?? 0);
        $total_cost = (float) ($rows->total_cost ?? 0);
        $total_discount = (float) ($rows->total_discount ?? 0);
        $gross_profit = (float) ($rows->gross_profit ?? 0);
        $net_profit = $gross_profit - $total_discount;
        $margin = $total_revenue > 0 ? round(($net_profit / $total_revenue) * 100, 2) : 0;

        return [
            'total_revenue' => $total_revenue,
            'total_cost' => $total_cost,
            'total_discount' => $total_discount,
            'gross_profit' => $gross_profit,
            'net_profit' => $net_profit,
            'profit_margin' => $margin,
            'total_quantity_sold' => (float) ($rows->total_quantity_sold ?? 0),
            'total_transactions' => (int) ($rows->total_transactions ?? 0),
        ];
    }

    protected function buildLabSummary(string $from_date, string $to_date): array
    {
        $rows = PatientInvestigation::query()
            ->where('is_active', 1)
            ->whereDate('inv_date', '>=', $from_date)
            ->whereDate('inv_date', '<=', $to_date)
            ->with(['subCategory', 'patient'])
            ->orderByDesc('inv_date')
            ->get();

        $items = [];
        $totals = [
            'count' => 0,
            'cost' => 0.0,
            'sale' => 0.0,
            'discount' => 0.0,
            'net_sale' => 0.0,
            'profit' => 0.0,
            'consultant_share' => 0.0,
        ];

        foreach ($rows as $row) {
            $cost = (float) ($row->inv_amount ?? 0);
            $sale = (float) ($row->sale_price ?? 0);
            $discount = (float) ($row->discount_amount ?? 0);
            $netSale = $sale - $discount;
            $profit = $netSale - $cost;
            $consultantShare = (float) ($row->consultant_share_amount ?? 0);

            $items[] = [
                'id' => $row->id,
                'inv_date' => $row->inv_date,
                'patient_name' => $row->patient->name ?? ($row->patient->patient_name ?? '—'),
                'investigation' => $row->subCategory->name ?? '—',
                'patient_type' => $row->patient_type ?? '',
                'cost' => $cost,
                'sale' => $sale,
                'discount' => $discount,
                'net_sale' => $netSale,
                'profit' => $profit,
                'consultant_share' => $consultantShare,
            ];

            $totals['count']++;
            $totals['cost'] += $cost;
            $totals['sale'] += $sale;
            $totals['discount'] += $discount;
            $totals['net_sale'] += $netSale;
            $totals['profit'] += $profit;
            $totals['consultant_share'] += $consultantShare;
        }

        return [
            'items' => $items,
            'totals' => $totals,
        ];
    }

    protected function buildIpdSummary(string $from_date, string $to_date): array
    {
        $admissions = InPatientAdmission::query()
            ->where('is_active', 1)
            ->whereDate('admission_date', '>=', $from_date)
            ->whereDate('admission_date', '<=', $to_date)
            ->with(['patient', 'consultant', 'consultant_procedure.procedure'])
            ->orderByDesc('admission_date')
            ->get();

        $admissionIds = $admissions->pluck('id')->all();

        $investigationByAdmission = [];
        if ($admissionIds) {
            $investigations = PatientInvestigation::with('subCategory')
                ->whereIn('admission_id', $admissionIds)
                ->where('is_active', 1)
                ->get();

            foreach ($investigations as $inv) {
                $aid = $inv->admission_id;
                if (!isset($investigationByAdmission[$aid])) {
                    $investigationByAdmission[$aid] = 0.0;
                }
                $investigationByAdmission[$aid] += (float) ($inv->subCategory->sale_price ?? $inv->sale_price ?? 0);
            }
        }

        $serviceByAdmission = [];
        if ($admissionIds) {
            $services = PatientServiceCharges::query()
                ->whereIn('admission_id', $admissionIds)
                ->where('is_active', 1)
                ->select('admission_id', DB::raw('SUM(service_rate) as total_service'))
                ->groupBy('admission_id')
                ->get();

            foreach ($services as $svc) {
                $serviceByAdmission[$svc->admission_id] = (float) $svc->total_service;
            }
        }

        $medicineByAdmission = [];
        if ($admissionIds) {
            $saleDetails = SaleDetails::query()
                ->whereIn('admission_id', $admissionIds)
                ->get(['admission_id', 'Quantity', 'ReturnQuantity', 'UnitePrice']);

            foreach ($saleDetails as $detail) {
                $aid = $detail->admission_id;
                if (!isset($medicineByAdmission[$aid])) {
                    $medicineByAdmission[$aid] = 0.0;
                }
                $consumed = (float) $detail->Quantity - (float) ($detail->ReturnQuantity ?? 0);
                $medicineByAdmission[$aid] += $consumed * (float) $detail->UnitePrice;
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
            'total_cost' => 0.0,
            'balance' => 0.0,
        ];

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
            $totalCost = $consultantShare + $investigation + $serviceCharges + $medicine;
            $balance = $procedureAmount - $totalCost;

            $cases[] = [
                'admission_id' => $admission->id,
                'patient_id' => $admission->patient_id,
                'patient_name' => $admission->patient->name ?? ($admission->patient->patient_name ?? '—'),
                'mr_no' => $admission->patient->mr_no ?? ($admission->patient->MRNo ?? ''),
                'admission_date' => $admission->admission_date,
                'discharge_date' => $admission->discharge_date,
                'admission_status' => $admission->admission_status,
                'consultant' => $admission->consultant->name ?? '—',
                'procedure' => optional(optional($admission->consultant_procedure)->procedure)->name ?? '—',
                'is_medical' => $isMedical,
                'days' => $days,
                'procedure_amount' => $procedureAmount,
                'investigation' => $investigation,
                'medicine' => $medicine,
                'consultant_share' => $consultantShare,
                'service_charges' => $serviceCharges,
                'total_cost' => $totalCost,
                'balance' => $balance,
                'summary_url' => route('pos.view_in_patient_summary', [$admission->patient_id, $admission->id]),
            ];

            $totals['admissions']++;
            $totals['procedure_amount'] += $procedureAmount;
            $totals['investigation'] += $investigation;
            $totals['medicine'] += $medicine;
            $totals['consultant_share'] += $consultantShare;
            $totals['service_charges'] += $serviceCharges;
            $totals['total_cost'] += $totalCost;
            $totals['balance'] += $balance;
        }

        return [
            'cases' => $cases,
            'totals' => $totals,
        ];
    }
}
