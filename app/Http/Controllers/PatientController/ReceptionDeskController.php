<?php

namespace App\Http\Controllers\PatientController;

use App\Http\Controllers\Controller;

class ReceptionDeskController extends Controller
{
    public function index()
    {
        $data['title'] = 'Reception Desk';

        $data['tabs'] = [
            [
                'id' => 'appointment',
                'label' => 'Appointment',
                'icon' => 'bx-calendar',
                'url' => route('pos.appointments', ['desk' => 1]),
            ],
            [
                'id' => 'investigation',
                'label' => 'Investigation',
                'icon' => 'bx-test-tube',
                'url' => route('pos.general_patient_investigation', ['desk' => 1]),
            ],
            [
                'id' => 'admission',
                'label' => 'Patient Admission',
                'icon' => 'bx-log-in-circle',
                'url' => route('pos.hospital_patient_admission', ['desk' => 1]),
            ],
            [
                'id' => 'discharge',
                'label' => 'Primary Discharge',
                'icon' => 'bx-log-out-circle',
                'url' => route('pos.in_patient_admission_list', ['desk' => 1]),
            ],
            [
                'id' => 'ipd_investigation',
                'label' => 'IPD Investigation',
                'icon' => 'bx-plus-medical',
                'url' => route('pos.in_patient_investigation', ['desk' => 1]),
                'align' => 'end',
                'variant' => 'danger',
            ],
        ];

        return view('patients.reception_desk', $data);
    }
}
