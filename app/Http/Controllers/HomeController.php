<?php

namespace App\Http\Controllers;

use App\Jobs\SendSmsJob;
use App\Models\Configuration\Consultants;
use App\Models\Configuration\Ward;
use App\Models\Customer;
use App\Models\GeneralExpense;
use App\Models\Grn;
use App\Models\Patient\InPatientAdmission;
use App\Models\Patient\PatientAdmission;
use App\Models\Patient\PatientInvestigation;
use App\Models\PaymentDetail;
use App\Models\PoliceLine;
use App\Models\PoliceMobile;
use App\Models\PoliceStation;
use App\Models\Product;
use App\Models\ReceiveablesDetail;
use App\Models\Sale;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;
use Modules\Settings\Entities\MyApp;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        //  $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $user = Auth::user();


        $data = [
            'user' => $user,
            'apps' => []
        ];


        return redirect(route('login'));
        //  return view('layouts.landing_screen_frest', $data);
    }

    public function dashboard(Request $request)
    {
        if (userHasRoleSlug(['pharmacy.user'])) {
            return redirect()->route('reports.short_expiry');
        }

        $data['show_dashboard_charts'] = userHasRoleSlug(['receiption.user', 'super.admin', 'fmc.admin']);

        if (!$data['show_dashboard_charts']) {
            return view('hmis_dashboard', $data);
        }

        $from_date = $request->input('from_date');
        $to_date = $request->input('to_date');

        if (!$from_date && !$to_date) {
            $from_date = Carbon::now()->startOfMonth()->toDateString();
            $to_date = Carbon::now()->toDateString();
        } else {
            $from_date = $from_date ?: Carbon::now()->startOfMonth()->toDateString();
            $to_date = $to_date ?: Carbon::now()->toDateString();
        }

        if (Carbon::parse($from_date)->greaterThan(Carbon::parse($to_date))) {
            [$from_date, $to_date] = [$to_date, $from_date];
        }

        $fromCarbon = Carbon::parse($from_date);
        $toCarbon = Carbon::parse($to_date);
        $date_range_label = $fromCarbon->isSameDay($toCarbon)
            ? $fromCarbon->format('d M Y')
            : $fromCarbon->format('d M Y') . ' – ' . $toCarbon->format('d M Y');

        $notCanceled = ['Canceled', 'Cancelled'];
        $inPatientBase = fn () => InPatientAdmission::query()
            ->where('is_active', 1)
            ->whereDate('admission_date', '>=', $from_date)
            ->whereDate('admission_date', '<=', $to_date);

        $data['from_date'] = $from_date;
        $data['to_date'] = $to_date;
        $data['date_range_label'] = $date_range_label;

        $data['total_patients'] = DB::table('patients')
            ->where('is_active', 1)
            ->where(function ($query) use ($from_date, $to_date) {
                $query->where(function ($q) use ($from_date, $to_date) {
                    $q->whereNotNull('regdate')
                        ->whereDate('regdate', '>=', $from_date)
                        ->whereDate('regdate', '<=', $to_date);
                })->orWhere(function ($q) use ($from_date, $to_date) {
                    $q->whereNull('regdate')
                        ->whereDate('created_at', '>=', $from_date)
                        ->whereDate('created_at', '<=', $to_date);
                });
            })
            ->count();
        $data['admitted_patients'] = (clone $inPatientBase())->where('admission_status', 'Admit')->count();
        $data['discharged_patients'] = (clone $inPatientBase())->where('admission_status', 'Discharged')->count();
        $data['canceled_patients'] = (clone $inPatientBase())->whereIn('admission_status', $notCanceled)->count();
        $data['reffered_patients'] = (clone $inPatientBase())
            ->whereIn('admission_status', ['Reffered', 'Referred'])
            ->count();

        $data['surgery'] = $this->getInPatientProceduresByType($from_date, $to_date);
        $data['surgery_max'] = max(1, (int) collect($data['surgery']['amount'] ?? [])->max());
        $data['surgery_total'] = (int) array_sum($data['surgery']['amount'] ?? []);

        $data['daily_admissions'] = $this->getDailyAdmission($from_date, $to_date);
        $data['total_procedures'] = $this->getCategoryWiseProcedures($from_date, $to_date);
        $data['yearly_admissions'] = $this->getYearlyPatientAdmission($from_date, $to_date);
        $data['monthly_appointments'] = $this->getAppointmentsForRange($from_date, $to_date);

        $data['total_nvd_cases'] = InPatientAdmission::query()
            ->join('consultant_procedures', 'in_patient_admissions.consultant_procedure_id', '=', 'consultant_procedures.id')
            ->join('procedure_type', 'consultant_procedures.procedure_type_id', '=', 'procedure_type.id')
            ->where('in_patient_admissions.is_active', 1)
            ->whereDate('in_patient_admissions.admission_date', '>=', $from_date)
            ->whereDate('in_patient_admissions.admission_date', '<=', $to_date)
            ->whereNotIn('in_patient_admissions.admission_status', $notCanceled)
            ->where(function ($query) {
                $query->where('procedure_type.name', 'NVD')
                    ->orWhere('procedure_type.type', 'NVD');
            })
            ->count();

        $chartData = DB::table('patient_investigations')
            ->select(
                'investigation_sub_category.id as sub_category_id',
                DB::raw('COALESCE(investigation_sub_category.name, "Uncategorized") as sub_category_name'),
                DB::raw('COALESCE(SUM(patient_investigations.inv_amount), 0) as total_amount')
            )
            ->leftJoin(
                'investigation_sub_category',
                'patient_investigations.investigation_sub_category_id',
                '=',
                'investigation_sub_category.id'
            )
            ->where('patient_investigations.is_active', 1)
            ->whereDate('patient_investigations.inv_date', '>=', $from_date)
            ->whereDate('patient_investigations.inv_date', '<=', $to_date)
            ->groupBy('investigation_sub_category.id', 'investigation_sub_category.name')
            ->orderByDesc('total_amount')
            ->get();

        $data['investigation_chart_title'] = $chartData->pluck('sub_category_name')->values();
        $data['investigation_chart_data'] = $chartData->pluck('total_amount')->map(fn ($item) => (float) $item)->values();

        $data['appointment_consultants'] = DB::table('consultants')
            ->select('id', 'name')
            ->when(Schema::hasColumn('consultants', 'is_active'), function ($query) {
                $query->where('is_active', 1);
            })
            ->orderBy('name')
            ->get();

        $data['appointment_opd_types'] = DB::table('opd_type')
            ->select('id', 'name')
            ->when(Schema::hasColumn('opd_type', 'is_active'), function ($query) {
                $query->where('is_active', 1);
            })
            ->orderBy('name')
            ->get();

        return view('hmis_dashboard', $data);
    }

    public function pharmacy_dashboard()
    {
        $data['daily_saleData'] = $this->getDailySaleData();
        $data['monthly_saleData'] = $this->getYearlySaleData();
        $data['monthly_purchaseData'] = $this->getYearlyPurchaseData();
        $data['daily_saleData'] = $this->getDailySaleData();
        $data["totalSale"] = Sale::sum("TotalSale");
        $data["totalPurchase"] = Grn::sum("TotalPurchase");
        $data["expense"] = GeneralExpense::sum("Amount");

        $data["todaySale"] = Sale::where("Date", today())->sum("TotalSale");
        $data["cashInHand"] = PaymentDetail::where("Dated", today())->where("payment_type_id", 1)->sum("Amount");
        $data["cashByBank"] = PaymentDetail::where("Dated", today())->where("payment_type_id", 2)->sum("Amount");
        $data["todayPurchase"] = Grn::where("Dated", today())->sum("TotalPurchase");
       // $data["supplierPayment"] = ReceiveablesDetail::where("CreatedAt", today())->sum("Amount");
        $data["totalReceivables"] = $this->totalReceivables();

        return view('pharmacy_dashboard', $data);
    }


    public function getYearlySaleData()
    {
        $salesData = DB::table('sale')
            ->select(
                DB::raw("MONTH(Date) as month"),       // Extract month as a number (1-12)
                DB::raw("SUM(TotalSale) as total_sales") // Sum of TotalSale
            )
            ->whereYear('Date', date("Y"))
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->get();

        $months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

        // Step 3: Map sales data to the months
        $salesByMonth = array_fill(0, 12, 0); // Default array with 0 for all months
        foreach ($salesData as $sale) {
            $salesByMonth[$sale->month - 1] = $sale->total_sales; // Map total_sales to respective month
        }
        $monthNames = $months;
        $salesTotals = $salesByMonth;
        return [
            'months' => $monthNames,
            'amount' => $salesTotals,
        ];
    }

    public function getYearlyPurchaseData()
    {
        $salesData = DB::table('grn')
            ->select(
                DB::raw("MONTH(Dated) as month"),       // Extract month as a number (1-12)
                DB::raw("SUM(TotalPurchase) - SUM(Discount) - SUM(per_item_discount) as total_amount") // Sum of TotalSale
            )
            ->whereYear('Dated', date('Y'))
            ->groupBy('month')
            ->orderBy('month', 'ASC')
            ->get();

        $months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

        // Step 3: Map sales data to the months
        $salesByMonth = array_fill(0, 12, 0); // Default array with 0 for all months
        foreach ($salesData as $sale) {
            $salesByMonth[$sale->month - 1] = $sale->total_amount; // Map total_sales to respective month
        }
        $monthNames = $months;
        $salesTotals = $salesByMonth;
        return [
            'months' => $monthNames,
            'amount' => $salesTotals,
        ];
    }

    public function getDailySaleData()
    {

        $salesData = DB::table('sale')
        ->select(
            DB::raw("DATE(Date) as sale_date"),      // Extract date (YYYY-MM-DD format)
            DB::raw("SUM(TotalSale) as total_sales") // Sum of TotalSale for each day
        )
            ->whereYear('Date', date("Y")) // Filter for the year 2024
            ->whereMonth('Date', date("m")) // Filter for the year 2024
            ->groupBy('sale_date')    // Group by each date
            ->orderBy('sale_date', 'desc') // Order by date in ascending order

            ->get();



        // Step 2: Generate all dates for the year 2024
        $month_endDate = Carbon::now()->endOfMonth()->toDateString();
        $month_endDate = date("d",strtotime($month_endDate));
        $startDate = Carbon::create(date("Y"), date("m"), 1); // January 1, 2024
        $endDate = Carbon::create(date("Y"), date("m"), $month_endDate); // December 31, 2024
        $allDates = []; // Array to store all dates of the year

        while ($startDate->lte($endDate)) {
            $allDates[] = $startDate->format('Y-m-d'); // Add the date in 'YYYY-MM-DD' format
            $startDate->addDay(); // Move to the next day
        }


        // Step 3: Map sales data to all dates
        $salesDataMapped = array_fill_keys($allDates, 0); // Default array with 0 sales for all dates
        foreach ($salesData as $sale) {
            $salesDataMapped[$sale->sale_date] = $sale->total_sales; // Map total_sales to respective date
        }

        // Step 4: Prepare the response
        $dates = array_keys($salesDataMapped);        // Get all dates
        $salesTotals = array_values($salesDataMapped); // Get sales totals for each date

        return [
                'months' => $dates,       // Array of all dates (including those with no sales)
                'amount' => $salesTotals // Corresponding sales totals for each date
            ];



    }


    public function totalReceivables()
    {
        $customer = Customer::where(["Type"=>2])->get();
        $totalReceivable = 0;
        foreach ($customer as $key => $value){
            $balance = $this->customer_previous_balance($value->SCID);
            $totalReceivable = ($totalReceivable) + $balance;
        }

        return number_format($totalReceivable,2);
    }

    function customer_previous_balance($customer_id,$date=''){
        $customer = Customer::where(["sup_cus_details.SCID"=>$customer_id])->first();
        $openingBalance=$customer->OpeningBalance;
        if(!$openingBalance){
            $openingBalance=0;
        }
        $where=array('SCID'=>$customer_id);
        if($date!=''){
            $where['Date <']=$date;

        }
        $TotalSale = Sale::where(["SCID"=>$customer_id])
            ->when($date, function ($query) use ($date) {
                return $query->where('Date', '>=', date("Y-m-d",strtotime($date)));
            })->sum('TotalSale');
        $TotalPaid = ReceiveablesDetail::where(["SCID"=>$customer_id])
            ->when($date, function ($query) use ($date) {
                return $query->where('Date', '<', date("Y-m-d",strtotime($date)));
            })->sum('Amount');

        $TotalAmount = ($openingBalance + $TotalSale) - $TotalPaid;
        if($TotalAmount){
            return $TotalAmount;
        }else{
            return 0;
        }

    }

    public function dashboardAnalytics(){
        $data["consultants"] = Consultants::withCount("patients")->get();
        $data["wards"] = Ward::withCount([
        'beds'
    ])->get();

        return $data;
    }

    /**
     * Appointment counts for a date range (same source/logic as appointment dashboard).
     * Uses daily bars for short ranges; monthly bars when the range is long.
     */
    public function getAppointmentsForRange(string $from_date, string $to_date)
    {
        $fromCarbon = Carbon::parse($from_date)->startOfDay();
        $toCarbon = Carbon::parse($to_date)->startOfDay();
        $daySpan = $fromCarbon->diffInDays($toCarbon) + 1;

        $countsByDate = DB::table('appointments')
            ->select(
                DB::raw('DATE(appointment_date) as appointment_day'),
                DB::raw('COUNT(*) as total')
            )
            ->where('is_active', 1)
            ->whereDate('appointment_date', '>=', $from_date)
            ->whereDate('appointment_date', '<=', $to_date)
            ->groupBy('appointment_day')
            ->orderBy('appointment_day')
            ->pluck('total', 'appointment_day');

        $labels = [];
        $dates = [];
        $amounts = [];

        // Long ranges: monthly aggregation so the chart stays readable (same data as appointment dashboard).
        if ($daySpan > 45) {
            $monthlyTotals = [];
            foreach ($countsByDate as $day => $total) {
                $monthKey = Carbon::parse($day)->format('Y-m');
                $monthlyTotals[$monthKey] = ($monthlyTotals[$monthKey] ?? 0) + (int) $total;
            }

            $cursor = $fromCarbon->copy()->startOfMonth();
            $endMonth = $toCarbon->copy()->startOfMonth();
            while ($cursor->lte($endMonth)) {
                $monthKey = $cursor->format('Y-m');
                $labels[] = $cursor->format('M Y');
                $dates[] = $monthKey . '-01';
                $amounts[] = (int) ($monthlyTotals[$monthKey] ?? 0);
                $cursor->addMonth();
            }

            $mode = 'monthly';
        } else {
            $cursor = $fromCarbon->copy();
            while ($cursor->lte($toCarbon)) {
                $dayKey = $cursor->toDateString();
                $labels[] = $cursor->format('d M');
                $dates[] = $dayKey;
                $amounts[] = (int) ($countsByDate[$dayKey] ?? 0);
                $cursor->addDay();
            }
            $mode = 'daily';
        }

        $monthLabel = $fromCarbon->isSameMonth($toCarbon) && $fromCarbon->isSameYear($toCarbon)
            ? $fromCarbon->format('F Y')
            : $fromCarbon->format('d M Y') . ' – ' . $toCarbon->format('d M Y');

        return [
            'months' => $labels,
            'dates' => $dates,
            'amount' => $amounts,
            'total' => (int) array_sum($amounts),
            'month_label' => $monthLabel,
            'mode' => $mode,
        ];
    }

    /** @deprecated Use getAppointmentsForRange */
    public function getCurrentMonthAppointments()
    {
        return $this->getAppointmentsForRange(
            Carbon::now()->startOfMonth()->toDateString(),
            Carbon::now()->endOfMonth()->toDateString()
        );
    }

    public function getDailyAdmission(string $from_date = null, string $to_date = null)
    {
        $from_date = $from_date ?: Carbon::now()->startOfMonth()->toDateString();
        $to_date = $to_date ?: Carbon::now()->endOfMonth()->toDateString();

        $dateRange = [];
        $labels = [];
        $cursor = Carbon::parse($from_date)->startOfDay();
        $end = Carbon::parse($to_date)->startOfDay();
        while ($cursor->lte($end)) {
            $dateRange[] = $cursor->format('Y-m-d');
            $labels[] = $cursor->format('d M');
            $cursor->addDay();
        }

        $countsByDate = DB::table('in_patient_admissions')
            ->select(
                DB::raw('DATE(admission_date) as admission_day'),
                DB::raw('COUNT(*) as total_count')
            )
            ->where('is_active', 1)
            ->whereNotIn('admission_status', ['Canceled', 'Cancelled'])
            ->whereDate('admission_date', '>=', $from_date)
            ->whereDate('admission_date', '<=', $to_date)
            ->groupBy('admission_day')
            ->pluck('total_count', 'admission_day');

        $amounts = [];
        foreach ($dateRange as $date) {
            $amounts[] = (int) ($countsByDate[$date] ?? 0);
        }

        return [
            'months' => $labels,
            'amount' => $amounts,
        ];
    }

    public function getCategoryWiseProcedures(string $from_date = null, string $to_date = null)
    {
        $query = DB::table('in_patient_admissions')
            ->join('consultant_procedures', 'in_patient_admissions.consultant_procedure_id', '=', 'consultant_procedures.id')
            ->join('procedure_type', 'consultant_procedures.procedure_type_id', '=', 'procedure_type.id')
            ->select(
                'procedure_type.name as type',
                DB::raw('COUNT(in_patient_admissions.id) as total_count')
            )
            ->where('in_patient_admissions.is_active', 1)
            ->whereNotIn('in_patient_admissions.admission_status', ['Canceled', 'Cancelled'])
            ->where('procedure_type.name', '!=', '-')
            ->whereNotNull('in_patient_admissions.consultant_procedure_id');

        if ($from_date) {
            $query->whereDate('in_patient_admissions.admission_date', '>=', $from_date);
        }
        if ($to_date) {
            $query->whereDate('in_patient_admissions.admission_date', '<=', $to_date);
        }

        $procedureCounts = $query
            ->groupBy('procedure_type.id', 'procedure_type.name')
            ->orderByDesc('total_count')
            ->get();

        return [
            'months' => $procedureCounts->pluck('type')->values()->all(),
            'amount' => $procedureCounts->pluck('total_count')->map(fn ($count) => (int) $count)->values()->all(),
        ];
    }

    /**
     * Procedures grouped by type from in-patient admissions.
     */
    public function getInPatientProceduresByType(string $from_date = null, string $to_date = null)
    {
        $query = DB::table('in_patient_admissions')
            ->join('consultant_procedures', 'in_patient_admissions.consultant_procedure_id', '=', 'consultant_procedures.id')
            ->join('procedure_type', 'consultant_procedures.procedure_type_id', '=', 'procedure_type.id')
            ->select(
                'procedure_type.type',
                DB::raw('COUNT(in_patient_admissions.id) as total_count')
            )
            ->where('in_patient_admissions.is_active', 1)
            ->whereNotIn('in_patient_admissions.admission_status', ['Canceled', 'Cancelled'])
            ->where('procedure_type.type', '!=', '-')
            ->whereNotNull('in_patient_admissions.consultant_procedure_id');

        if ($from_date) {
            $query->whereDate('in_patient_admissions.admission_date', '>=', $from_date);
        }
        if ($to_date) {
            $query->whereDate('in_patient_admissions.admission_date', '<=', $to_date);
        }

        $rows = $query
            ->groupBy('procedure_type.type')
            ->orderByDesc('total_count')
            ->get();

        return [
            'labels' => $rows->pluck('type')->values()->all(),
            'amount' => $rows->pluck('total_count')->map(fn ($count) => (int) $count)->values()->all(),
        ];
    }

    public function getYearlyPatientAdmission(string $from_date = null, string $to_date = null)
    {
        $from_date = $from_date ?: Carbon::now()->startOfYear()->toDateString();
        $to_date = $to_date ?: Carbon::now()->endOfYear()->toDateString();

        $fromCarbon = Carbon::parse($from_date);
        $toCarbon = Carbon::parse($to_date);

        // Same calendar year: show Jan–Dec with filtered counts.
        // Cross-year range: show month labels as "Mon YY" for each month in range.
        if ($fromCarbon->year === $toCarbon->year) {
            $salesData = DB::table('in_patient_admissions')
                ->select(
                    DB::raw('MONTH(admission_date) as month'),
                    DB::raw('COUNT(*) as total_amount')
                )
                ->where('is_active', 1)
                ->whereNotIn('admission_status', ['Canceled', 'Cancelled'])
                ->whereDate('admission_date', '>=', $from_date)
                ->whereDate('admission_date', '<=', $to_date)
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            $salesByMonth = array_fill(0, 12, 0);

            foreach ($salesData as $sale) {
                $salesByMonth[$sale->month - 1] = (int) $sale->total_amount;
            }

            return [
                'months' => $months,
                'amount' => $salesByMonth,
                'subtitle' => 'Year ' . $fromCarbon->year,
            ];
        }

        $labels = [];
        $amounts = [];
        $cursor = $fromCarbon->copy()->startOfMonth();
        $end = $toCarbon->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            $labels[] = $cursor->format('M y');
            $amounts[$cursor->format('Y-m')] = 0;
            $cursor->addMonth();
        }

        $salesData = DB::table('in_patient_admissions')
            ->select(
                DB::raw("DATE_FORMAT(admission_date, '%Y-%m') as ym"),
                DB::raw('COUNT(*) as total_amount')
            )
            ->where('is_active', 1)
            ->whereNotIn('admission_status', ['Canceled', 'Cancelled'])
            ->whereDate('admission_date', '>=', $from_date)
            ->whereDate('admission_date', '<=', $to_date)
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        foreach ($salesData as $sale) {
            if (array_key_exists($sale->ym, $amounts)) {
                $amounts[$sale->ym] = (int) $sale->total_amount;
            }
        }

        return [
            'months' => $labels,
            'amount' => array_values($amounts),
            'subtitle' => $fromCarbon->format('M Y') . ' – ' . $toCarbon->format('M Y'),
        ];
    }
}
