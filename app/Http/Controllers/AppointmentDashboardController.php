<?php

namespace App\Http\Controllers;

use App\Models\Appointments\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AppointmentDashboardController extends Controller
{
    public function index(Request $request)
    {
        $from_date = $request->input('from_date');
        $to_date = $request->input('to_date');
         

        $usedDefaultRange = !$request->filled('from_date') && !$request->filled('to_date');

        $now = Carbon::now();
        if (!$from_date) {
            $from_date = $now->copy()->subDays(0)->toDateString();
        }
        if (!$to_date) {
            $to_date = $now->toDateString();
        }
        if (Carbon::parse($from_date)->greaterThan(Carbon::parse($to_date))) {
            [$from_date, $to_date] = [$to_date, $from_date];
        }

        $consultant_id = $request->input('consultant_id');
        $opd_type_id = $request->input('opd_type_id');

        $query = DB::table('appointments')
            ->whereDate('appointment_date', '>=', $from_date)
            ->whereDate('appointment_date', '<=', $to_date)
            ->where('is_active', 1);
        if ($consultant_id) {
            $query->where('consultant_id', $consultant_id);
        }
        if ($opd_type_id) {
            $query->where('opd_type_id', $opd_type_id);
        }

        $total_appointments = $query->count();
        $total_hospital_share = (clone $query)->sum('hospital_share');
        $total_consultant_share = (clone $query)->sum('consultant_share');
        $total_amount = $total_hospital_share + $total_consultant_share;

        $opd_type_counts_query = DB::table('appointments')
            ->select('opd_type_id', DB::raw('count(*) as total'))
            ->whereDate('appointment_date', '>=', $from_date)
            ->whereDate('appointment_date', '<=', $to_date)
            ->where('is_active', 1);
        if ($consultant_id) {
            $opd_type_counts_query->where('consultant_id', $consultant_id);
        }
        if ($opd_type_id) {
            $opd_type_counts_query->where('opd_type_id', $opd_type_id);
        }
        $opd_type_counts = $opd_type_id
            ? $opd_type_counts_query->groupBy('opd_type_id')->get()->filter(fn($row) => $row->opd_type_id == $opd_type_id)
            : $opd_type_counts_query->groupBy('opd_type_id')->get();

        $daily_counts_query = DB::table('appointments')
            ->select(DB::raw('DATE(appointment_date) as appointment_day'), DB::raw('COUNT(*) as total'))
            ->whereDate('appointment_date', '>=', $from_date)
            ->whereDate('appointment_date', '<=', $to_date)
            ->where('is_active', 1);
        if ($consultant_id) {
            $daily_counts_query->where('consultant_id', $consultant_id);
        }
        if ($opd_type_id) {
            $daily_counts_query->where('opd_type_id', $opd_type_id);
        }
        $daily_counts_collection = $daily_counts_query->groupBy('appointment_day')->orderBy('appointment_day')->get();

        $daily_counts_map = $daily_counts_collection->pluck('total', 'appointment_day');



        $doctor_summary = DB::table('appointments')

            ->join('consultants', 'consultants.id', '=', 'appointments.consultant_id')

            ->select('appointments.consultant_id', 'consultants.name as consultant_name', DB::raw('COUNT(*) as total'))

            ->whereDate('appointments.appointment_date', '>=', $from_date)

            ->whereDate('appointments.appointment_date', '<=', $to_date)

            ->where('appointments.is_active', 1);



        if ($consultant_id) {

            $doctor_summary->where('appointments.consultant_id', $consultant_id);

        }



        if ($opd_type_id) {

            $doctor_summary->where('appointments.opd_type_id', $opd_type_id);

        }



        $doctor_summary = $doctor_summary

            ->groupBy('appointments.consultant_id', 'consultants.name')

            ->having('total', '>', 0)

            ->orderByDesc('total')

            ->get();

        $period = CarbonPeriod::create($from_date, $to_date);
        $daily_appointment_labels = [];

        $daily_appointment_dates = [];
        $daily_appointment_totals = [];
        foreach ($period as $date) {
            $day_key = $date->toDateString();
            $daily_appointment_labels[] = $date->format('d M');
            $daily_appointment_totals[] = (int) ($daily_counts_map[$day_key] ?? 0);

            $daily_appointment_dates[] = $day_key;
        }

        $from_carbon = Carbon::parse($from_date);
        $to_carbon = Carbon::parse($to_date);
        if ($usedDefaultRange && $from_carbon->diffInDays($to_carbon) >= 29) {
            $daily_chart_title = 'Last 30 Days (' . $from_carbon->format('d M Y') . ' - ' . $to_carbon->format('d M Y') . ')';
        } elseif ($from_carbon->isSameMonth($to_carbon) && $from_carbon->isSameYear($to_carbon)) {
            $daily_chart_title = $from_carbon->format('F Y');
        } else {
            $daily_chart_title = $from_carbon->format('d M Y') . ' - ' . $to_carbon->format('d M Y');
        }


        $consultants = DB::table('consultants')->select('id', 'name')->get();
        $opd_types = DB::table('opd_type')->select('id', 'name')->get();

        return view('appointment_dashboard', [
            'total_appointments' => $total_appointments,
            'total_hospital_share' => $total_hospital_share,
            'total_consultant_share' => $total_consultant_share,
            'total_amount' => $total_amount,
            'opd_type_counts' => $opd_type_counts,
            'consultants' => $consultants,
            'opd_types' => $opd_types,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'date_range_label' => $daily_chart_title,
            'daily_appointment_labels' => $daily_appointment_labels,
            'daily_appointment_totals' => $daily_appointment_totals,

            'daily_appointment_dates' => $daily_appointment_dates,

            'doctor_summary' => $doctor_summary,

            'selected_consultant' => $consultant_id,
            'selected_opd_type' => $opd_type_id,
        ]);
    }

    public function dayAppointments(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date', 'required_without:from_date'],
            'from_date' => ['nullable', 'date', 'required_without:date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'consultant_id' => ['nullable', 'integer'],
            'opd_type_id' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
            'draw' => ['nullable', 'integer'],
            'start' => ['nullable', 'integer', 'min:0'],
            'length' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable'],
        ]);

        if (!empty($validated['from_date'])) {
            $fromDate = Carbon::parse($validated['from_date'])->toDateString();
            $toDate = Carbon::parse($validated['to_date'] ?? $validated['from_date'])->toDateString();
            $dateLabel = $fromDate === $toDate
                ? Carbon::parse($fromDate)->format('d M Y')
                : Carbon::parse($fromDate)->format('d M Y') . ' – ' . Carbon::parse($toDate)->format('d M Y');
        } else {
            $fromDate = Carbon::parse($validated['date'])->toDateString();
            $toDate = $fromDate;
            $dateLabel = Carbon::parse($fromDate)->format('d M Y');
        }

        $baseQuery = Appointment::query()
            ->where('is_active', 1)
            ->whereDate('appointment_date', '>=', $fromDate)
            ->whereDate('appointment_date', '<=', $toDate);

        if ($request->filled('consultant_id')) {
            $baseQuery->where('consultant_id', $request->input('consultant_id'));
        }

        if ($request->filled('opd_type_id')) {
            $baseQuery->where('opd_type_id', $request->input('opd_type_id'));
        }

        $recordsTotal = (clone $baseQuery)->count();

        $query = (clone $baseQuery)->with(['patient', 'consultant', 'opd_type', 'created_by_user']);

        $searchTerm = null;
        if (is_array($request->input('search'))) {
            $searchTerm = trim((string) ($request->input('search.value') ?? ''));
        } else {
            $searchTerm = trim((string) ($request->input('search') ?? ''));
        }

        if ($searchTerm !== '') {
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('patient', function ($patientQuery) use ($searchTerm) {
                    $patientQuery->where('name', 'like', '%' . $searchTerm . '%')
                        ->orWhere('mr_no', 'like', '%' . $searchTerm . '%')
                        ->orWhere('contact_no', 'like', '%' . $searchTerm . '%');
                })
                    ->orWhereHas('consultant', function ($consultantQuery) use ($searchTerm) {
                        $consultantQuery->where('name', 'like', '%' . $searchTerm . '%');
                    })
                    ->orWhereHas('opd_type', function ($opdQuery) use ($searchTerm) {
                        $opdQuery->where('name', 'like', '%' . $searchTerm . '%');
                    })
                    ->orWhereHas('created_by_user', function ($userQuery) use ($searchTerm) {
                        $userQuery->where('name', 'like', '%' . $searchTerm . '%')
                            ->orWhere('username', 'like', '%' . $searchTerm . '%');
                    });
            });
        }

        $mapAppointment = function (Appointment $appointment, int $index = 0) {
            $appointmentDate = Carbon::parse($appointment->getRawOriginal('appointment_date'));
            $patient = $appointment->patient;

            return [
                'id' => $appointment->id,
                'DT_RowIndex' => $index + 1,
                'patient_name' => optional($patient)->name ?? ($appointment->name ?? 'N/A'),
                'mr_no' => optional($patient)->mr_no ?? optional($patient)->mrno,
                'consultant' => optional($appointment->consultant)->name,
                'opd_type' => optional($appointment->opd_type)->name,
                'appointment_time' => $appointmentDate->format('h:i A'),
                'appointment_datetime' => $appointmentDate->format('d M Y h:i A'),
                'contact' => optional($patient)->contact_no ?? optional($patient)->phone ?? optional($patient)->mobile ?? null,
                'hospital_share' => $appointment->hospital_share,
                'consultant_share' => $appointment->consultant_share,
                'created_by' => optional($appointment->created_by_user)->name,
            ];
        };

        // DataTables server-side request
        if ($request->has('draw')) {
            $draw = (int) $request->input('draw', 1);
            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 15);
            if ($length < 1) {
                $length = 15;
            }

            $recordsFiltered = (clone $query)->count();
            $rows = $query->orderBy('appointment_date')
                ->skip($start)
                ->take($length)
                ->get()
                ->values()
                ->map(function (Appointment $appointment, $index) use ($mapAppointment, $start) {
                    $row = $mapAppointment($appointment, $start + $index);
                    return $row;
                })
                ->values();

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $rows,
                'date_label' => $dateLabel,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'total' => $recordsFiltered,
            ]);
        }

        $wantsPagination = $request->has('page') || $request->has('per_page');

        if ($wantsPagination) {
            $perPage = (int) ($validated['per_page'] ?? 15);
            $paginator = $query->orderBy('appointment_date')->paginate($perPage);
            $appointments = $paginator->getCollection()->values()->map(function (Appointment $appointment, $index) use ($mapAppointment, $paginator) {
                return $mapAppointment($appointment, (($paginator->currentPage() - 1) * $paginator->perPage()) + $index);
            })->values();

            return response()->json([
                'date_label' => $dateLabel,
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'appointments' => $appointments,
            ]);
        }

        $appointments = $query->orderBy('appointment_date')->get()->values()->map(function (Appointment $appointment, $index) use ($mapAppointment) {
            return $mapAppointment($appointment, $index);
        })->values();

        return response()->json([
            'date_label' => $dateLabel,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'total' => $appointments->count(),
            'appointments' => $appointments,
        ]);
    }

}
