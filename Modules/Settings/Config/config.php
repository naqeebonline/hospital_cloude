<?php

return [
    'name' => 'Settings',
    'app_id' => 1,
    'active_layout' => 'app_screen_frest',
    'company_title' => 'Organization',
    'section_title' => 'Unit',

    /*
    | Prescription / appointment print pad
    | 1 = default (print_doctor_slip)
    | 2 = Allied Specialist Hospital style (print_doctor_slip_allied)
    */
    'prescription_print_template' => (int) env('PRESCRIPTION_PRINT_TEMPLATE', 1),

    // Used by template 2 letterhead (override per hospital deploy)
    'prescription_hospital_title' => env('PRESCRIPTION_HOSPITAL_TITLE', 'ALLIED SPECIALIST HOSPITAL'),
    'prescription_logo_top' => env('PRESCRIPTION_LOGO_TOP', 'ALLIED HOSPITAL'),
    'prescription_logo_bottom' => env('PRESCRIPTION_LOGO_BOTTOM', 'TOPI'),
    'prescription_timings_line1' => env('PRESCRIPTION_TIMINGS_LINE1', 'روزانہ شام 5 بجے تا 8 بجے'),
    'prescription_timings_line2' => env('PRESCRIPTION_TIMINGS_LINE2', 'اتوار صبح 9 بجے تا دوپہر 2 بجے'),
];
