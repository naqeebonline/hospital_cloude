# Inventory Audit Module (Auditable Inventory Value)

Separate from live stock math. Relies on current GRN `RemainingQuantity` system.
Gives **accurate audit valuation** and **audit → audit reconciliation** for Pharmacy / Admin.

Copy this file + SQL + PHP files to the other pharmacy project and run the SQL there.

---

## 1) Run SQL (required on every DB)

File: `database/sql/inventory_audit_module.sql`

```bash
# MySQL / phpMyAdmin: import the file
# Or:
mysql -u USER -p DATABASE < database/sql/inventory_audit_module.sql
```

Creates:

- `inventory_audit_snapshots` — frozen qty + value per product per approved audit
- `inventory_audit_alerts` — unexpected increases / unexplained gains / large shortages

**No existing tables are altered.**

---

## 2) Files added / touched

### Added

| Path | Purpose |
|------|---------|
| `database/sql/inventory_audit_module.sql` | Table DDL for other systems |
| `app/Models/InventoryAuditSnapshot.php` | Snapshot model |
| `app/Models/InventoryAuditAlert.php` | Alert model |
| `app/Services/InventoryAuditService.php` | Capture + reports + alerts |
| `app/Http/Controllers/Admin/InventoryAuditController.php` | Separate UI controller |
| `resources/views/warehouse/inventory_audit/*` | Index, valuation, audit-to-audit, live, alerts |
| `INVENTORY_AUDIT_MODULE.md` | This guide |

### Light touches (do not change stock formulas)

| Path | Change |
|------|--------|
| `routes/web.php` | New `inventory-audit/*` routes |
| `StockController::approve_close_audit` | After successful commit → capture snapshot (try/catch, non-blocking) |
| `StockController::undo_pharmacy_audit` | After undo → clear snapshot/alerts for that audit |
| `pharmacy_audit.blade.php` | Link to Inventory Value / Audit Reports |
| `role_shortcuts.blade.php` | Pharmacy shortcut |

Live qty remains: `sum(grn_details.RemainingQuantity)`.

---

## 3) Routes

| URL | Name | Role |
|-----|------|------|
| `/inventory-audit` | `inventory_audit.index` | Pharmacy User / Super Admin / District Super Admin |
| `/inventory-audit/valuation?audit_id=` | `inventory_audit.valuation` | same |
| `/inventory-audit/print-valuation?audit_id=` | `inventory_audit.print_valuation` | same |
| `/inventory-audit/audit-to-audit?from_audit_id=&to_audit_id=` | `inventory_audit.audit_to_audit` | same |
| `/inventory-audit/print-audit-to-audit?...` | `inventory_audit.print_audit_to_audit` | same |
| `/inventory-audit/live` | `inventory_audit.live` | same |
| `/inventory-audit/print-live` | `inventory_audit.print_live` | same |
| `/inventory-audit/alerts` | `inventory_audit.alerts` | same |
| `POST /inventory-audit/backfill` | `inventory_audit.backfill` | same |
| `POST /inventory-audit/acknowledge/{id}` | `inventory_audit.acknowledge` | same |

Add menu item in DB (optional) pointing to `inventory-audit`.

---

## 4) What each report gives you

### A) Audit Valuation (print)

For one approved audit:

| Column | Meaning |
|--------|---------|
| System Qty (Before) | Stock before approve |
| Available in Pharmacy | Physical count (= pharmacy state after approve) |
| Deficiency | phy − system |
| Unit Cost | Weighted avg GRN `UnitPrice` |
| Value Before / After / Diff | qty × unit cost |

**Total Value After** = actual inventory value certified by that audit.

### B) Audit → Audit Reconciliation (print)

```
Opening (physical Audit A)
+ Purchases (GRN dated after A, up to B)
− Sales net (sale.Date after A, up to B)
− Pharmacy transfers (after A, up to B)
= Expected at Audit B

Closing = physical Audit B
Gap = Closing − Expected
```

- Gap **> 0** → unexplained increase (alert)
- Gap **< 0** → unexplained loss / miss-sale / waste

### C) Live Stock Value (print)

Current GRN remaining × UnitPrice (today only — not historical).

### D) Alerts

| Type | When |
|------|------|
| `unexpected_increase` | On approve, physical > system |
| `unexplained_gain` | Between audits, closing > expected |
| `large_shortage` | Large negative deficiency / value |

Pharmacy users can acknowledge alerts.

---

## 5) How to use (pharmacy)

1. Run SQL once.
2. Do pharmacy audit as usual → Approve.
3. Snapshot + alerts auto-created after approve.
4. Open **Inventory Value / Audit Reports** from Pharmacy Audit page (or `/inventory-audit`).
5. Print **Audit Valuation** for certified inventory value.
6. When next audit is approved, print **Audit → Audit** for period control.
7. Review **Alerts** for unexpected increases.

For old approved audits (before module): use **Backfill Snapshot** on the index page.

---

## 6) Port to other pharmacy project (same structure)

1. Copy SQL file → run on DB.
2. Copy Models + Service + Controller + views folder.
3. Add routes (same block as `routes/web.php`).
4. Add the two try/catch hooks in `approve_close_audit` / `undo_pharmacy_audit`.
5. Add link on pharmacy audit listing.
6. Clear cache / reload.

---

## 7) Accuracy promise

| Scope | Accuracy |
|-------|----------|
| Value at an approved audit | High (frozen snapshot) |
| Audit A → Audit B using GRN/sale/transfer docs | High for audited products |
| Arbitrary past date with no audit | Not claimed by this module |
| Live stock operations | Unchanged |

This is the **strict pharmacy eye** layer on top of the current inventory system.
