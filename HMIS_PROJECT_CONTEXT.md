# HMIS Project Context & Flow

> **Purpose:** Single source of truth for this hospital HMIS codebase — structure, business flows, financial formulas, and where recent work stopped.  
> **Resume from:** Owner reporting suite + settings dashboard shortcuts (Sep 2026).  
> **Stack:** Laravel (PHP) · Blade · jQuery/DataTables · ApexCharts/Chart.js · WAMP (`d:\wamp64\www\hospital`) · URL base often `/public/...`

---

## 1. What this system is

Hospital Management Information System (HMIS) covering:

| Domain | Main work |
|--------|-----------|
| **Reception / OPD** | Appointments, general investigations, patient registration |
| **IPD** | Admission, ward/bed, procedures, IPD investigations, services, discharge, case summary |
| **Laboratory** | Patient investigations, results, cost vs sale |
| **Pharmacy** | Retail / IPD sales, GRN, inventory, P&L |
| **Owner reports** | Hospital statistics + multi-page analytics suite |

Auth is required for most routes (`middleware => auth`). Menus are largely **DB-driven** (Settings menus), not static blade menus.

---

## 2. Project layout (high level)

```
hospital/
├── app/
│   ├── Http/Controllers/
│   │   ├── HomeController.php              # /settings dashboard (hmis_dashboard)
│   │   ├── AppointmentDashboardController.php
│   │   ├── PatientController/
│   │   │   ├── ReceptionDeskController.php
│   │   │   ├── PatientAdmissionController.php   # IPD + view_in_patient_summary
│   │   │   ├── PatientInvestigationController.php
│   │   │   └── PatientExpenseController.php     # getInAdmissionDetails
│   │   └── Reports/
│   │       ├── HospitalStatisticsController.php # /hospital-statistics
│   │       ├── HospitalReportsController.php    # /hospital-reports/*
│   │       ├── DailyProductSalesController.php  # pharmacy P&L source of truth
│   │       ├── ProcedureDashboardController.php
│   │       └── ...
│   ├── Models/Patient/, Appointments/, Configuration/, SaleDetails.php
│   └── Services/
│       └── HospitalReportAnalytics.php          # shared owner analytics
├── resources/views/
│   ├── hmis_dashboard.blade.php                 # /settings
│   ├── partials/role_shortcuts.blade.php
│   ├── patients/reception_desk.blade.php
│   ├── patients/view_in_patient_summary.blade.php
│   ├── patients/in_patient_investigation.blade.php
│   ├── appointment_dashboard.blade.php
│   └── reports/
│       ├── hospital_statistics.blade.php
│       ├── hospital_reports/                    # 5-page suite
│       ├── daily_product_sales.blade.php
│       ├── procedure_dashboard.blade.php
│       └── dashboard.blade.php                  # pharmacy reports hub (/reports)
├── routes/
│   ├── web.php                                  # main routes
│   └── mainweb.php                              # reception/appointment/investigation routes
└── HMIS_PROJECT_CONTEXT.md                      # this file
```

**Do not alter DB schema** for owner reporting work unless explicitly asked — reports are read-only aggregates on existing tables.

---

## 3. Important public URLs & routes

| User URL (typical) | Route name | Controller |
|--------------------|------------|------------|
| `/public/settings` | `settings.home` (check web/settings module) | `HomeController@dashboard` → `hmis_dashboard` |
| `/public/reception-desk` | `pos.reception_desk` | `ReceptionDeskController@index` |
| `/public/appointment` | `pos.appointments` | AppointmentController |
| `/public/hospital-patient-admission` | `pos.hospital_patient_admission` | PatientAdmissionController |
| `/public/in_patient_investigation` | `pos.in_patient_investigation` | PatientAdmissionController |
| `/public/view_in_patient_summary/{patient}/{admission}` | `pos.view_in_patient_summary` | PatientAdmissionController |
| `/public/appointment-dashboard` | `appointment.dashboard` | AppointmentDashboardController |
| `/public/reports` | `reports.dashboard` | closure → `reports.dashboard` view |
| `/public/procedure-dashboard` | `reports.procedure_dashboard` | ProcedureDashboardController |
| `/public/daily-product-sales` | `reports.daily_product_sales` | DailyProductSalesController |
| `/public/hospital-statistics` | `reports.hospital_statistics` | HospitalStatisticsController |
| `/public/hospital-reports` | `reports.hospital_reports.overview` | HospitalReportsController |
| `/public/hospital-reports/profit-loss` | `...profit_loss` | |
| `/public/hospital-reports/doctors` | `...doctors` | |
| `/public/hospital-reports/procedures` | `...procedures` | |
| `/public/hospital-reports/pharmacy-lab` | `...departments` | |

Embed mode for Reception Desk iframes: append `?desk=1` — layout hides chrome via `reception-desk-embed` class (`app_screen_frest` layout).

---

## 4. Core business flows

### 4.1 Reception Desk (`reception-desk`)

Iframe tab shell. Tabs defined in `ReceptionDeskController`:

1. Appointment → `pos.appointments?desk=1`
2. Investigation → `pos.general_patient_investigation?desk=1`
3. Patient Admission → `pos.hospital_patient_admission?desk=1`
4. Primary Discharge → `pos.in_patient_admission_list?desk=1`
5. **IPD Investigation** (right-aligned, red) → `pos.in_patient_investigation?desk=1`

View: `patients/reception_desk.blade.php` — tab persistence key `hospital_reception_desk_active_tab_v1`.

### 4.2 IPD case summary (`view_in_patient_summary`)

Recalculated by `PatientAdmissionController::updateInAdmissionDetails` then displayed via `PatientExpenseController::getInAdmissionDetails`.

**Per-admission formulas (owner/IPD reporting must match this):**

| Metric | Formula |
|--------|---------|
| Procedure Amount | `procedure_rate`; if procedure type is **Medical**, × (days between admission and discharge/today + 1) |
| Consultant shares | Stored `consultant_share_amount` (flat; % calc commented out) |
| Investigation | Σ `investigation_sub_category.sale_price` for active `patient_investigations` on admission |
| Service Charges | Σ `patient_service_charges.service_rate` |
| Medicine | Σ `(Quantity − ReturnQuantity) × UnitePrice` on `sale_details` for admission |
| Total cost | consultant + investigation + services + medicine |
| **Balance** | procedure_amount − total_cost |

Tables: `in_patient_admissions`, `patient_investigations`, `patient_service_charges`, `sale_details`, `consultant_procedures` → `procedure_type`.

### 4.3 Appointments

- Booking stores `hospital_share` + `consultant_share` on `appointments`.
- Dashboard totals: count, `SUM(hospital_share)`, `SUM(consultant_share)`, total = hospital + consultant.
- Filter field: `appointment_date`, `is_active = 1`.

### 4.4 Pharmacy P&L (source of truth)

**Use `DailyProductSalesController::getProductSalesWithPurchasePrice` logic** (also in `HospitalReportAnalytics::pharmacySummary`):

- Join `sale_details` ↔ `sale` ↔ `products`
- Filter `sale.Date` in range
- `net_qty = Quantity − ReturnQuantity`
- Revenue = `UnitePrice × net_qty`
- Cost = `PurchasePrice × net_qty`
- Discount ≈ qty × UnitePrice × `sale.discount_percentage / 100`
- Gross profit = `(UnitePrice − PurchasePrice) × net_qty`
- **Net profit = gross − discount**

### 4.5 Laboratory P&L

Table `patient_investigations`:

| Column | Meaning |
|--------|---------|
| `inv_amount` | Cost (from subcategory `price`) |
| `sale_price` | Patient charge |
| `discount_amount` | Discount |
| `inv_date` | Date filter |

**Profit (row / aggregate):** `(sale_price − discount_amount) − inv_amount`

Note: IPD summary investigation total uses **catalog** `subCategory.sale_price`, not this row P&L. Owner lab P&L must use row `inv_amount` / `sale_price`.

### 4.6 IPD investigation UX note

On `in_patient_investigation`: selecting investigation autofills amount and **focuses `#inv_amount`**. After save, Select2 reopens for next entry.

---

## 5. Settings dashboard (`/settings`)

View: `hmis_dashboard.blade.php`.

**Dashboards & Reports** button row (small `btn-sm`, one line):

| Label | Target |
|-------|--------|
| Reception Desk | `pos.reception_desk` |
| Appointment Dashboard | `appointment.dashboard` |
| Pharmacy Dashboard | `reports.dashboard` (`/reports`) |
| Procedure Dashboard | `reports.procedure_dashboard` |
| Hospital Dashboard | `reports.hospital_statistics` |
| Hospital Summary Report | `reports.hospital_reports.overview` |

Role shortcuts (`partials/role_shortcuts.blade.php`): pharmacy retail / IPD sale, lab results — **Reception Desk removed** from top shortcuts (lives in button row above).

Charts on settings dashboard only for roles: `receiption.user`, `super.admin`, `fmc.admin`.

---

## 6. Owner reporting suite (recent work)

### 6.1 Hospital Statistics — `/hospital-statistics`

- Controller: `HospitalStatisticsController`
- View: `reports/hospital_statistics.blade.php`
- One page: appointments + pharmacy + lab row P&L + IPD cases for date range
- Quick Range = **dropdown**

### 6.2 Hospital Summary Report — `/hospital-reports/*`

- Service: `App\Services\HospitalReportAnalytics`
- Controller: `HospitalReportsController`
- Shared chrome: `reports/hospital_reports/_chrome.blade.php` + `_scripts.blade.php`
- Charts: ApexCharts (local + CDN fallback)

| Page | Path | Focus |
|------|------|--------|
| Overview | `/hospital-reports` | Combined KPIs + department trend charts |
| Profit & Loss | `/hospital-reports/profit-loss` | P&L statement |
| Doctors | `/hospital-reports/doctors` | Appointment + IPD doctor performance |
| Admissions & Procedures | `/hospital-reports/procedures` | Procedure ranking + case list |
| Pharmacy & Lab | `/hospital-reports/pharmacy-lab` | Product P&L + investigation profit |

**Owner combined result** ≈  
`appointment hospital_share + IPD balance + pharmacy net profit + lab profit`

Date filter persists across suite tabs via query string `from_date` / `to_date`.

---

## 7. Key tables (reporting)

| Table | Use |
|-------|-----|
| `appointments` | OPD volume & shares |
| `consultants` | Doctor names |
| `opd_type` | OPD type labels (not `opd_types`) |
| `in_patient_admissions` | IPD cases |
| `consultant_procedures` / `procedure_type` | Procedure name & type |
| `patient_investigations` | Lab rows |
| `investigation_sub_category` | Lab catalog prices |
| `patient_service_charges` | IPD services |
| `sale` / `sale_details` / `products` | Pharmacy |
| `patients` | Names, `mr_no` |

---

## 8. Design / Blade gotchas

- Prefer matching existing dashboard styles (appointment / HMIS), teal accent used in hospital reports — avoid purple-on-white AI cliché on new branded pages when building from scratch; internal dashboards may follow existing Bootstrap theme.
- Blade bug: never glue text to directives (`d@endif` is **not** parsed as `@endif`). Put `@endif` on its own line.
- Chart libs are **page-local** (not always in layout): ApexCharts on appointment/procedure/hospital-reports; Chart.js on daily-product-sales.

---

## 9. Where we stopped (resume checklist)

Completed in this conversation thread:

- [x] Reception Desk — IPD Investigation tab (right, red)
- [x] IPD investigation — focus amount after select
- [x] Hospital Statistics page
- [x] Hospital Reports 5-page suite + analytics service
- [x] Settings dashboard button row for all main dashboards
- [x] Button labels: Hospital Dashboard, Hospital Summary Report, Pharmacy Dashboard, etc.
- [x] Fixed procedures blade `@endif` syntax error

**Not done / possible next steps (if asked):**

- [ ] Wire hospital reports into DB sidebar menus (currently settings buttons + reports hub card)
- [ ] Export PDF/Excel for owner suite
- [ ] Role-based visibility on Dashboards & Reports buttons
- [ ] Performance: cache or paginate heavy IPD/lab ranges for “This Year”
- [ ] Align IPD investigation amount in summary with row `sale_price` if business wants that change

---

## 10. How to resume work quickly

1. Read this file.
2. For **financial truth**, open:
   - Pharmacy → `DailyProductSalesController::getProductSalesWithPurchasePrice`
   - IPD case → `PatientAdmissionController::updateInAdmissionDetails`
   - Appointments → `AppointmentDashboardController@index`
   - Owner aggregates → `HospitalReportAnalytics`
3. For **UI entry points**, open `hmis_dashboard.blade.php` (button row).
4. Do **not** create/alter migrations unless the user explicitly asks.
5. Prefer separate controller/view/route for new owner features (pattern already established).

---

## 11. Naming map (user-facing vs code)

| User label on settings | Route / meaning |
|------------------------|-----------------|
| Hospital Dashboard | `/hospital-statistics` — compact owner stats |
| Hospital Summary Report | `/hospital-reports` — full chart suite |
| Pharmacy Dashboard | `/reports` — pharmacy reports hub |
| Procedure Dashboard | `/procedure-dashboard` |
| Appointment Dashboard | `/appointment-dashboard` |
| Reception Desk | `/reception-desk` |

---

*Last updated from agent session ending Sep 2026 — keep this file updated when major flows or URLs change.*
