<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sync master switch
    |--------------------------------------------------------------------------
    |
    | When false, local writes are not queued and the sync processor no-ops.
    |
    */
    'enabled' => env('SYNC_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Application data mode
    |--------------------------------------------------------------------------
    |
    | local = writable source of truth (queues sync to live)
    | live  = read-only online application (blocks mutating HTTP requests)
    |
    */
    'mode' => env('APP_DATA_MODE', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Live database connection name (see config/database.php)
    |--------------------------------------------------------------------------
    */
    'live_connection' => env('SYNC_LIVE_CONNECTION', 'live_mysql'),

    /*
    |--------------------------------------------------------------------------
    | Local connection that should be tracked
    |--------------------------------------------------------------------------
    */
    'local_connection' => env('DB_CONNECTION', 'mysql'),

    /*
    |--------------------------------------------------------------------------
    | Sync queue table (new table only — never alter business tables)
    |--------------------------------------------------------------------------
    */
    'queue_table' => 'sync_queue',

    /*
    |--------------------------------------------------------------------------
    | Processor settings
    |--------------------------------------------------------------------------
    */
    'batch_size' => (int) env('SYNC_BATCH_SIZE', 50),
    'max_attempts' => (int) env('SYNC_MAX_ATTEMPTS', 10),
    'lock_minutes' => (int) env('SYNC_LOCK_MINUTES', 10),

    /*
    |--------------------------------------------------------------------------
    | Tables excluded from synchronization
    |--------------------------------------------------------------------------
    */
    'exclude_tables' => [
        'sync_queue',
        'migrations',
        'jobs',
        'failed_jobs',
        'job_batches',
        'sessions',
        'password_resets',
        'personal_access_tokens',
        'temporary_files',
        'cache',
        'cache_locks',
        'telescope_entries',
        'telescope_entries_tags',
        'telescope_monitoring',
        // No reliable primary key in schema
        'permission_routes',
    ],

    /*
    |--------------------------------------------------------------------------
    | Primary keys for tables that do not use `id`
    |--------------------------------------------------------------------------
    */
    'primary_keys' => [
        'expense_sub' => 'ESID',
        'expenses' => 'ExpenseID',
        'general_expenses' => 'GXID',
        'grn' => 'GRNID',
        'grn_damage' => 'DamageID',
        'grn_details' => 'GDID',
        'grn_request' => 'GRNID',
        'grn_request_details' => 'GDID',
        'grn_return_details' => 'ReturnDetailID',
        'grn_returns' => 'ReturnID',
        'payment_type' => 'payment_type_id',
        'payments_details' => 'PDID',
        'products' => 'ProductID',
        'receivables_details' => 'RDID',
        'sale' => 'SaleID',
        'sale_details' => 'SDID',
        'saleman_details' => 'SMDID',
        'sup_cus_details' => 'SCID',
    ],

    /*
    |--------------------------------------------------------------------------
    | Sync priority (lower = earlier). Unlisted tables default to 500.
    | Used to respect foreign-key / parent→child order.
    |--------------------------------------------------------------------------
    */
    'table_priority' => [
        // Org / geo / auth
        'districts' => 10,
        'tehsils' => 15,
        'company_types' => 20,
        'company_levels' => 25,
        'companies' => 30,
        'departments' => 35,
        'sections' => 40,
        'apps' => 45,
        'menus' => 50,
        'roles' => 55,
        'permissions' => 60,
        'users' => 70,
        'role_user' => 80,
        'permission_role' => 85,
        'permission_user' => 90,
        'permission_routes' => 95,

        // Catalog masters
        'main_category' => 100,
        'sub_category' => 105,
        'item_form' => 110,
        'item_make' => 115,
        'item_generic_name' => 120,
        'market' => 125,
        'store' => 130,
        'payment_type' => 135,
        'products' => 140,
        'product_kits' => 145,

        // Clinical masters
        'consultant_department' => 150,
        'consultant_speciality' => 155,
        'consultant_type' => 160,
        'consultants' => 165,
        'procedure_type' => 170,
        'service_type' => 175,
        'consultant_procedures' => 180,
        'consultant_procedure_pricing' => 185,
        'opd_type' => 190,
        'opd_type_products' => 195,
        'opd_type_investigations' => 200,
        'investigation_category' => 205,
        'investigation_sub_category' => 210,
        'parameter_heading' => 215,
        'investigation_sub_category_parameters' => 220,
        'wards' => 225,
        'ward_beds' => 230,
        'machine_categories' => 235,
        'machine_shifts' => 240,
        'relations' => 245,
        'patient_locations' => 250,
        'finance_heads' => 255,
        'sup_cus_details' => 260,

        // Patients & encounters
        'patients' => 300,
        'appointments' => 310,
        'hx_complaints' => 320,
        'patient_admissions' => 330,
        'in_patient_admissions' => 340,
        'patient_vitals' => 350,
        'patient_baby' => 355,
        'patient_nurse_notes' => 360,
        'patient_ot_notes' => 365,
        'patient_discharge_checklist' => 370,
        'patient_service_charges' => 375,
        'patient_refunds' => 380,
        'in_patient_payments' => 385,
        'patient_investigations' => 390,
        'patient_investigation_result' => 400,
        'patient_investigations_payments' => 410,
        'machine_patients' => 420,

        // Inventory
        'grn_request' => 450,
        'grn_request_details' => 460,
        'grn' => 470,
        'grn_details' => 480,
        'grn_audit' => 490,
        'grn_audit_details' => 500,
        'grn_damage' => 510,
        'grn_returns' => 520,
        'grn_return_details' => 530,

        // Sales / pharmacy
        'temp_sale' => 550,
        'temp_sale_details' => 560,
        'sale' => 570,
        'sale_details' => 580,
        'sale_payments' => 590,
        'pharmacy_transfer' => 600,
        'pharmacy_transfer_details' => 610,
        'pharmacy_return_items' => 620,
        'ward_request' => 630,
        'ward_request_details' => 640,
        'product_consumption' => 650,

        // Finance / expenses / payments
        'finance_vouchers' => 700,
        'finance_transactions' => 710,
        'daily_user_closings' => 720,
        'expenses' => 730,
        'expense_sub' => 740,
        'general_expenses' => 750,
        'payments_details' => 760,
        'receivables_details' => 770,
        'saleman_details' => 780,
        'consultant_shares_payment_invoice' => 790,
        'consultant_sc_payments_details' => 800,
    ],

];
