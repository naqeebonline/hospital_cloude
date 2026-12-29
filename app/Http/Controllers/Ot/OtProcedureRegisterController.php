<?php

namespace App\Http\Controllers\Ot;

use App\Http\Controllers\Controller;
use App\Models\OtProcedureRegister;
use App\Models\Patient\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OtProcedureRegisterController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', date('Y-m'));
        $records = $this->recordsForMonth($month);
        $edit = null;

        if ($request->filled('edit')) {
            $edit = OtProcedureRegister::where('id', $request->edit)->where('is_active', 1)->first();
        }

        return view('ot.procedure_register.index', [
            'title' => 'OT Procedure Register',
            'records' => $records,
            'edit' => $edit,
            'month' => $month,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $id = (int) $request->input('id');

        if ($id > 0) {
            $row = OtProcedureRegister::where('id', $id)->where('is_active', 1)->first();
            if (!$row) {
                return redirect()->route('ot.procedure_register')->with('error', 'Register entry was not found.');
            }
            $data['updated_by'] = auth()->id();
            $row->update($data);
            $message = 'OT procedure register entry updated.';
        } else {
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();
            $data['is_active'] = 1;
            OtProcedureRegister::create($data);
            $message = 'OT procedure register entry saved.';
        }

        $month = date('Y-m', strtotime($data['register_date']));

        return redirect()
            ->route('ot.procedure_register', ['month' => $month])
            ->with('success', $message);
    }

    public function destroy($id)
    {
        $row = OtProcedureRegister::where('id', $id)->where('is_active', 1)->first();
        if (!$row) {
            return redirect()->back()->with('error', 'Register entry was not found.');
        }

        $row->update([
            'is_active' => 0,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->back()->with('success', 'OT procedure register entry removed.');
    }

    /**
     * Select2: last 60 days by default. If the typed name is not in that set, search all patients.
     */
    public function searchPatients(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        $from = Carbon::now()->subDays(60)->startOfDay();

        $recent = Patient::query()
            ->where('is_active', 1)
            ->where(function ($query) use ($from) {
                $query->where('regdate', '>=', $from)
                    ->orWhere(function ($inner) use ($from) {
                        $inner->whereNull('regdate')->where('created_at', '>=', $from);
                    });
            });

        $this->applyPatientSearch($recent, $term);
        $patients = $recent
            ->orderByDesc('created_at')
            ->orderBy('name')
            ->limit($term === '' ? 80 : 40)
            ->get(['id', 'name', 'mr_no', 'age', 'months', 'days', 'dob', 'gender']);

        $source = 'recent';
        if ($patients->isEmpty() && $term !== '') {
            $fallback = Patient::query()->where('is_active', 1);
            $this->applyPatientSearch($fallback, $term);
            $patients = $fallback
                ->orderBy('name')
                ->limit(40)
                ->get(['id', 'name', 'mr_no', 'age', 'months', 'days', 'dob', 'gender']);
            $source = 'all';
        }

        return response()->json([
            'source' => $source,
            'results' => $patients->map(function (Patient $patient) {
                return $this->patientOption($patient);
            })->values(),
        ]);
    }

    public function print(Request $request)
    {
        $month = $request->get('month', date('Y-m'));

        return view('ot.procedure_register.print', [
            'records' => $this->recordsForMonth($month),
            'month' => $month,
            'hospital' => config('app.COMPANY_NAME', 'Akakhel Medical Complex'),
        ]);
    }

    protected function recordsForMonth($month)
    {
        $query = OtProcedureRegister::query()->where('is_active', 1);

        if ($month && $month !== 'all') {
            $query->whereYear('register_date', (int) substr($month, 0, 4))
                ->whereMonth('register_date', (int) substr($month, 5, 2));
        }

        return $query->orderBy('register_date')->orderBy('ot_no')->orderBy('id')->get();
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'register_date' => ['required', 'date'],
            'ot_no' => ['nullable', 'string', 'max:50'],
            'mr_no' => ['nullable', 'string', 'max:50'],
            'patient_name' => ['required', 'string', 'max:200'],
            'age' => ['nullable', 'string', 'max:20'],
            'sex' => ['nullable', Rule::in(['M', 'F'])],
            'anaesthesia_type' => ['nullable', Rule::in(['GA', 'SA', 'LA', 'EA'])],
            'duration_hours' => ['nullable', 'integer', 'min:0', 'max:48'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'provisional_diagnosis' => ['nullable', 'string'],
            'investigation_details' => ['nullable', 'string'],
            'preop_details' => ['nullable', Rule::in(['Positive', 'Negative'])],
            'surgery_title' => ['nullable', 'string'],
            'operating_surgeon' => ['nullable', 'string', 'max:200'],
            'anaesthetist' => ['nullable', 'string', 'max:200'],
            'ota_scrub_nurse' => ['nullable', 'string', 'max:200'],
            'anaesthesia_tech' => ['nullable', 'string', 'max:200'],
            'material_for_hpe' => ['nullable', Rule::in(['yes', 'no'])],
        ]);

        foreach (['ot_no', 'mr_no', 'age', 'sex', 'anaesthesia_type', 'provisional_diagnosis', 'investigation_details', 'preop_details', 'surgery_title', 'operating_surgeon', 'anaesthetist', 'ota_scrub_nurse', 'anaesthesia_tech', 'material_for_hpe'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        $data['duration_hours'] = $request->filled('duration_hours') ? (int) $data['duration_hours'] : null;
        $data['duration_minutes'] = $request->filled('duration_minutes') ? (int) $data['duration_minutes'] : null;

        return $data;
    }

    protected function applyPatientSearch($query, string $term): void
    {
        if ($term === '') {
            return;
        }

        $query->where(function ($inner) use ($term) {
            $inner->where('name', 'like', '%' . $term . '%')
                ->orWhere('mr_no', 'like', '%' . $term . '%')
                ->orWhere('cnic', 'like', '%' . $term . '%')
                ->orWhere('contact_no', 'like', '%' . $term . '%');
        });
    }

    protected function patientOption(Patient $patient): array
    {
        $gender = strtolower(trim((string) $patient->gender));
        $sex = '';
        if (in_array($gender, ['m', 'male'], true)) {
            $sex = 'M';
        } elseif (in_array($gender, ['f', 'female'], true)) {
            $sex = 'F';
        }

        $age = '';
        if ((int) $patient->age > 0) {
            $age = (string) $patient->age;
        } elseif (!empty($patient->getRawOriginal('dob'))) {
            $age = (string) Carbon::parse($patient->getRawOriginal('dob'))->age;
        } elseif ((int) $patient->months > 0) {
            $age = $patient->months . 'm';
        } elseif ((int) $patient->days > 0) {
            $age = $patient->days . 'd';
        }

        return [
            'id' => $patient->id,
            'text' => trim(($patient->name ?? '') . ' | ' . ($patient->mr_no ?? '')),
            'name' => $patient->name ?? '',
            'mr_no' => $patient->mr_no ?? '',
            'age' => $age,
            'sex' => $sex,
        ];
    }
}
