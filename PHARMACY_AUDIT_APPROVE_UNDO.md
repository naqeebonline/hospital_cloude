# Pharmacy Audit — Approve / Undo / Stock Fixes

Transfer this file to the other project copy and implement the same changes there.

## Goal

1. Confirm before approving an audit.
2. Fix approve crash (`product_id` null).
3. Fix wrong available quantity after approve (double counting).
4. Keep full stock change logs on approve.
5. Allow **Undo** only on the **last approved** audit to restore previous stock.
6. On `start_pharmacy_audit` (**open** audit), always use **runtime live inventory** for Available Quantity and save/update it in `grn_audit_details`.
7. After **approve**, keep the audit **history snapshot** so View shows previous system qty + deficiency; **Avaliable in Pharmacy** = audited physical count (= pharmacy state after approve).
8. Resolve product store correctly (avoid Available Qty = 0 when audit store ≠ product stock store).
9. **Inventory Audit Module** (separate): value reports + audit-to-audit + alerts — see `INVENTORY_AUDIT_MODULE.md` and `database/sql/inventory_audit_module.sql`.

---

## Files to change / add

### Add

| File | Purpose |
|------|---------|
| `database/migrations/2026_10_03_000001_create_grn_audit_stock_logs_table.php` | Stores lot-level before/after stock changes for undo |
| `app/Models/GrnAuditStockLog.php` | Eloquent model for `grn_audit_stock_logs` |
| `PHARMACY_AUDIT_APPROVE_UNDO.md` | This transfer guide (copy to other project) |

### Update

| File | Purpose |
|------|---------|
| `app/Http/Controllers/Admin/StockController.php` | Approve fix, qty fix, logging, undo, live qty, store resolve, history freeze |
| `resources/views/warehouse/pharmacy_audit.blade.php` | Approve + Undo confirmation JS |
| `resources/views/warehouse/start_pharmacy_audit.blade.php` | Open vs approved columns / history display |
| `routes/web.php` | Undo route |

---

## 1) Migration: `grn_audit_stock_logs`

Create table (skip if exists):

```php
Schema::create('grn_audit_stock_logs', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('audit_id')->index();
    $table->unsignedBigInteger('product_id')->index();
    $table->unsignedBigInteger('store_id')->nullable()->index();
    $table->unsignedBigInteger('gdid')->nullable()->index();
    $table->string('action_type', 20); // reduce | increase
    $table->decimal('quantity_changed', 12, 2)->default(0);
    $table->decimal('before_remaining', 12, 2)->nullable();
    $table->decimal('after_remaining', 12, 2)->nullable();
    $table->decimal('before_sold', 12, 2)->nullable();
    $table->decimal('after_sold', 12, 2)->nullable();
    $table->tinyInteger('before_status')->nullable();
    $table->tinyInteger('after_status')->nullable();
    $table->tinyInteger('is_new_lot')->default(0);
    $table->decimal('before_product_qty', 12, 2)->nullable();
    $table->decimal('after_product_qty', 12, 2)->nullable();
    $table->unsignedBigInteger('created_by')->nullable();
    $table->timestamp('created_at')->nullable();
    $table->timestamp('undone_at')->nullable();
    $table->unsignedBigInteger('undone_by')->nullable();
});
```

### Run on target project

```bash
php artisan migrate --force --path=database/migrations/2026_10_03_000001_create_grn_audit_stock_logs_table.php
```

### Model `App\Models\GrnAuditStockLog`

- Table: `grn_audit_stock_logs`
- `$guarded = ['id']`
- `$timestamps = false`
- Relations: `audit()`, `product()` (`product_id` → `products.ProductID`)

---

## 2) Route

In `routes/web.php` (auth group, near audit routes):

```php
Route::get("approve_close_audit/{id?}", [\App\Http\Controllers\Admin\StockController::class, 'approve_close_audit'])
    ->name('pos.approve_close_audit');

Route::get("undo_pharmacy_audit/{id?}", [\App\Http\Controllers\Admin\StockController::class, 'undo_pharmacy_audit'])
    ->name('pos.undo_pharmacy_audit');
```

---

## 3) Approve button confirmation (listing UI)

### In `list_audit()` action HTML

Replace direct Approve link with:

```php
$html .= ' <a href="javascript:void(0)"
    class="btn btn-success approve_audit_btn"
    data-id="' . $cert->id . '"
    data-href="'.route('pos.approve_close_audit',[$cert->id]).'?type=calculate_stock">Approve</a>';
```

### Undo button (only last approved audit with active logs)

```php
$lastApprovedId = GrnAudit::where('status', 1)->orderByDesc('id')->value('id');

if ($isSuper && (int) $cert->status === 1 && (int) $cert->id === (int) $lastApprovedId) {
    $canUndo = GrnAuditStockLog::where('audit_id', $cert->id)->whereNull('undone_at')->exists();
    if ($canUndo) {
        $html .= ' <a href="javascript:void(0)"
            class="btn btn-danger undo_audit_btn"
            data-id="' . $cert->id . '"
            data-href="'.route('pos.undo_pharmacy_audit',[$cert->id]).'">Undo</a>';
    }
}
```

### In `pharmacy_audit.blade.php` JS

```js
$("body").on("click", ".approve_audit_btn", function (e) {
    e.preventDefault();
    var btn = $(this);
    var href = btn.attr("data-href");
    if (!href) return false;

    if (!confirm("Are you sure you want to approve this audit?\n\nStock will be adjusted to physical quantity. You can Undo only the last approved audit.")) {
        return false;
    }

    btn.addClass("disabled").css("pointer-events", "none").text("Approving...");
    window.location.href = href;
});

$("body").on("click", ".undo_audit_btn", function (e) {
    e.preventDefault();
    var btn = $(this);
    var href = btn.attr("data-href");
    if (!href) return false;

    if (!confirm("Undo this audit?\n\nStock will be restored to the previous state for all products in this audit.\nOnly the last approved audit can be undone.")) {
        return false;
    }

    btn.addClass("disabled").css("pointer-events", "none").text("Undoing...");
    window.location.href = href;
});
```

---

## 4) Bug fix: `product_id` cannot be null on approve

### Error

```text
SQLSTATE[23000]: Column 'product_id' cannot be null
insert into product_consumption ...
```

### Cause

In `approve_close_audit`, nested `foreach` reused `$value` / `$key` / `$data`, so after GRN lot loop `$value` became a `GrnDetails` row (has `ProductID`, not `product_id`).

### Fix rules

- Do **not** reuse outer audit-item variable inside GRN lot loop.
- Use clear names: `$item`, `$lot`, `$productId`, `$auditId`.
- Skip empty `product_id`.
- Process each product only once per audit (`$processedProducts`).

---

## 5) Bug fix: available quantity wrong after approve

### Cause (double counting)

On shortage approve the code:

1. Reduced `grn_details.RemainingQuantity`
2. Inserted `product_consumption`
3. `avaliableQuantity()` did: `sum(RemainingQuantity) - sum(product_consumption.quantity)`

Shortage was subtracted twice.

### Correct rules

- **Source of truth** = `grn_details.RemainingQuantity` (same as sales).
- `product_consumption` = audit history only (do **not** subtract again).
- Approve should move stock to match `phy_avaliable_quantity`.
- Filter GRN lots by `store_id`.
- Set `store_id` on new audit adjustment lots.
- After each product adjustment, call `avaliableQuantity($productId, $storeId)` to sync `products.avaliable_quantity`.

### `avaliableQuantity()` target behavior

```php
public function avaliableQuantity($productID, $store_id = null)
{
    if ($store_id === null) {
        $store_id = session('store_id') ?? '';
    }

    $qty = (float) GrnDetails::where(["ProductID" => $productID])
        ->when($store_id, function ($q) use ($store_id) {
            $q->where('store_id', $store_id);
        })
        ->sum('RemainingQuantity');

    if ($qty < 0) {
        $qty = 0;
    }

    Product::where(["ProductID" => $productID])
        ->when($store_id, function ($q) use ($store_id) {
            $q->where('store_id', $store_id);
        })
        ->update(["avaliable_quantity" => $qty]);

    return $qty;
}
```

### Approve adjustment logic (summary)

For each audit detail product:

1. `$currentQty = sum(RemainingQuantity)` for product (+ store)
2. `$targetQty = phy_avaliable_quantity`
3. `$diffrence = $targetQty - $currentQty`
4. If `$diffrence < 0`: reduce lots FIFO, log each lot change, create `product_consumption` as trail
5. If `$diffrence > 0`: create GRN lot `batch_no = audit_adjustment|{audit_id}`, log as `is_new_lot = 1`
6. Sync product available qty
7. Mark audit `status = 1`

Also:

- Block re-approve if audit already `status = 1`
- Skip product if already consumed/adjusted for same audit
- Wrap in DB transaction

---

## 6) Keep complete audit stock log (for undo)

On every lot change during approve, insert into `grn_audit_stock_logs`:

- `reduce`: before/after remaining, sold, status, `gdid`, qty changed
- `increase`: new lot GDID, `is_new_lot = 1`
- `before_product_qty` / `after_product_qty`

Helper method idea:

```php
protected function logAuditStockChange(array $data): void
```

On approve start for an audit:

```php
GrnAuditStockLog::where('audit_id', $id)->delete(); // fresh logs for this approve cycle
```

---

## 7) Undo last approved audit

### Method

`StockController@undo_pharmacy_audit($id)`

### Rules

1. Audit must exist and `status = 1`.
2. Must be the **latest approved** audit (`orderByDesc id`, status=1).
3. Must have active logs (`undone_at` is null).
4. If no logs → show error: older audits approved before tracking cannot be undone.

### Undo steps (in transaction, reverse log order)

1. If `is_new_lot = 1` → delete that `grn_details` row (`gdid`).
2. Else restore lot:
   - `RemainingQuantity = before_remaining`
   - `SoldQuantity = before_sold`
   - `ProductStatus = before_status`
3. Mark log `undone_at`, `undone_by`.
4. Delete `product_consumption` where `audit_id = $id`.
5. Recalc `avaliableQuantity` for touched products.
6. Re-open audit:
   - `status = 0`
   - `approve_by = null`
   - `aprove_date = null`

---

## 8) Imports needed in `StockController`

```php
use App\Models\GrnAuditStockLog;
use Illuminate\Support\Facades\DB;
```

(`DB` may already exist.)

---

## 9) Live available quantity on `start_pharmacy_audit` (IMPORTANT)

### Requirement

On `public/start_pharmacy_audit/{id}`:

- **Available Quantity** must be the **runtime actual inventory** at that moment (from GRN remaining stock).
- When a product is **added** to the audit, save that live qty into `grn_audit_details.avaliable_quantity`.
- Also refresh existing open-audit rows when the page opens, so the table always shows current inventory (not an old stored value).
- Recalculate `diffrence = phy_avaliable_quantity - avaliable_quantity` every time.

### Why

Previously, `grn_audit_details.avaliable_quantity` could become stale (saved once, never refreshed). Approve must use / show real stock at add/view time.

### Implement in `StockController`

#### A) Helper: live inventory qty

```php
protected function getLiveInventoryQuantity($productId, $storeId = null): float
{
    if ($storeId === null || $storeId === '') {
        $storeId = session('store_id') ?? null;
    }

    return (float) $this->avaliableQuantity($productId, $storeId);
}
```

(`avaliableQuantity` must use only `sum(grn_details.RemainingQuantity)` — see section 5.)

#### B) Refresh all open-audit rows when page loads

In `start_pharmacy_audit($id)` **before** loading `$data['items']`:

```php
if ($data['audit'] && (int) $data['audit']->status === 0) {
    $this->refreshOpenAuditLiveQuantities($id);
}
```

```php
protected function refreshOpenAuditLiveQuantities($auditId): void
{
    $items = GrnAuditDetails::where('audit_id', $auditId)->get();
    foreach ($items as $item) {
        if (empty($item->product_id)) {
            continue;
        }

        $liveQty = $this->getLiveInventoryQuantity($item->product_id, $item->store_id);
        $phyQty = (float) $item->phy_avaliable_quantity;
        $diff = $phyQty - $liveQty;

        if (
            (float) $item->avaliable_quantity !== $liveQty
            || (float) $item->diffrence !== $diff
        ) {
            GrnAuditDetails::where('id', $item->id)->update([
                'avaliable_quantity' => $liveQty,
                'diffrence' => $diff,
            ]);
        }
    }
}
```

Only refresh when audit `status = 0` (open). Approved audits keep historical values.

#### C) On add product (`add_product_to_audit`)

Always recalculate live qty at insert time:

```php
$liveQty = $this->getLiveInventoryQuantity($productId);
$data['avaliable_quantity'] = $liveQty;
$data['diffrence'] = ((float) request()->phy_avaliable_quantity) - $liveQty;
$data['store_id'] = $data['store_id'] ?? (session('store_id') ?? null);
GrnAuditDetails::create($data);
```

Do **not** trust old `products.avaliable_quantity` column alone — compute from GRN.

#### D) On update physical qty (`update_audit`)

Also refresh system qty from live inventory:

```php
$avaliable_quantity = $this->getLiveInventoryQuantity($product_id);
$diffrence = ((float) $phy_avaliable_quantity) - $avaliable_quantity;
GrnAuditDetails::where('id', $id)->update([
    'phy_avaliable_quantity' => $phy_avaliable_quantity,
    'avaliable_quantity' => $avaliable_quantity,
    'diffrence' => $diffrence,
]);
```

### Store-id pitfall (caused Available Qty = 0)

If `grn_audit_details.store_id` / session store does not match the product’s real stock store, GRN sum becomes **0**.

Example found in production data:
- `grn_audit.store_id = 1`
- `products.store_id = 2` and GRN remaining is on store `2`
- Filtering by store `1` → available = 0 (wrong)

### Fix store resolution

Prefer product stock store, not audit/session store alone:

```php
protected function resolveProductStoreId($productId, $fallbackStoreId = null)
{
    $product = Product::where('ProductID', $productId)->first(['ProductID', 'store_id']);
    if ($product && !empty($product->store_id)) {
        return $product->store_id;
    }

    $grnStore = GrnDetails::where('ProductID', $productId)
        ->where('RemainingQuantity', '>', 0)
        ->orderByDesc('RemainingQuantity')
        ->value('store_id');
    if (!empty($grnStore)) {
        return $grnStore;
    }

    return $fallbackStoreId ?: (session('store_id') ?? null);
}
```

In `getLiveInventoryQuantity()`:
1. Resolve store via `resolveProductStoreId()`
2. Sum RemainingQuantity for that store
3. If result is 0 but product has stock in other stores, fall back to total RemainingQuantity across stores

Also save corrected `store_id` back into `grn_audit_details`.

### Acceptance for this part

- [ ] Opening `start_pharmacy_audit/{id}` (open audit) updates each row’s `avaliable_quantity` from live GRN stock
- [ ] Adding a product stores current live qty into `grn_audit_details`
- [ ] Difference uses live available qty (`phy - live`)
- [ ] Available qty is NOT 0 when GRN stock exists (store mismatch handled)
- [ ] Approved audit view does **not** overwrite historical qty

---

## 12) Approved audit history (deficiency must remain visible)

### Requirement (`public/start_pharmacy_audit/{id}` after approve)

| Column | Meaning after approve |
|--------|------------------------|
| **Avaliable Quantity** | System stock **before** this audit was approved (history) |
| **Avaliable in Pharmacy** | Physical count entered in this audit (= pharmacy stock state after approve) |
| **Defficency** | `phy - system_before` (must stay non-zero when short/over) |

Open audit (`status = 0`): refresh live system qty on page load.  
Approved audit (`status = 1`): **never** refresh / overwrite `avaliable_quantity` or `diffrence`.

### Bug that wiped history

Old `approve_close_audit` after adjusting GRN did:

```php
// WRONG — hides deficiency on View
GrnAuditDetails::where('id', $item->id)->update([
    'avaliable_quantity' => $finalQty,  // post-approve qty ≈ phy
    'diffrence' => $phy - $finalQty,    // becomes ~0
]);
```

### Fix in `approve_close_audit`

**Before** stock adjust, freeze the snapshot; **after** adjust, only sync `products.avaliable_quantity` / stock logs — do **not** rewrite detail history:

```php
$productStoreId = $this->resolveProductStoreId($productId, $storeId ?: ($product->store_id ?? null));
$currentQty = (float) $this->getLiveInventoryQuantity($productId, $productStoreId);
$diffrence = $targetQty - $currentQty;
$beforeProductQty = $currentQty;

// Freeze audit history for View / reports
GrnAuditDetails::where('id', $item->id)->update([
    'avaliable_quantity' => $beforeProductQty,
    'diffrence' => $diffrence,
    'store_id' => $productStoreId,
]);

if ($diffrence == 0) {
    $this->avaliableQuantity($productId, $productStoreId);
    $processedProducts[$productId] = true;
    continue;
}

// ... reduce / increase GRN lots + write GrnAuditStockLog ...

$finalQty = $this->avaliableQuantity($productId, $productStoreId);
// Update stock logs after_product_qty only — NOT grn_audit_details.avaliable_quantity
GrnAuditStockLog::where('audit_id', $auditId)
    ->where('product_id', $productId)
    ->whereNull('undone_at')
    ->whereNull('after_product_qty')
    ->update(['after_product_qty' => $finalQty]);
```

### Blade (`start_pharmacy_audit.blade.php`)

- When `audit.status == 1`: show banner that this is approved history; Pharmacy column is read-only bold value (not editable input).
- Deficiency uses stored `diffrence` (fallback `phy - avaliable_quantity`); color short/over.
- When `audit.status == 0`: keep editable physical qty + live refresh behavior from section 9.

### One-time repair for audits already approved with wiped history

If logs exist, restore from `grn_audit_stock_logs.before_product_qty`:

```php
$beforeMap = GrnAuditStockLog::where('audit_id', $auditId)
    ->select('product_id', DB::raw('MAX(before_product_qty) as before_qty'))
    ->groupBy('product_id')
    ->pluck('before_qty', 'product_id');

foreach (GrnAuditDetails::where('audit_id', $auditId)->get() as $item) {
    if (!$beforeMap->has($item->product_id)) {
        continue;
    }
    $before = (float) $beforeMap[$item->product_id];
    $phy = (float) $item->phy_avaliable_quantity;
    GrnAuditDetails::where('id', $item->id)->update([
        'avaliable_quantity' => $before,
        'diffrence' => $phy - $before,
    ]);
}
```

---

## 13) Helpers to copy into `StockController` (summary)

Copy these protected methods from hospital `StockController` into the pharmacy copy (same structure):

| Method | Purpose |
|--------|---------|
| `resolveProductStoreId($productId, $fallbackStoreId = null)` | Product → GRN → session store |
| `getLiveInventoryQuantity($productId, $storeId = null)` | GRN sum + all-store fallback |
| `refreshOpenAuditLiveQuantities($auditId)` | Open audit only |
| `logAuditStockChange(array $data)` | Write `grn_audit_stock_logs` row |
| `avaliableQuantity($productId, $storeId = null)` | **Only** `sum(RemainingQuantity)` — no consumption subtract |

Public methods to align:

| Method | Behavior |
|--------|----------|
| `start_pharmacy_audit` | Refresh live qty only if `status === 0` |
| `add_product_to_audit` | Save live qty + store_id + diffrence |
| `update_audit` | Refresh live qty + diffrence + store_id |
| `approve_close_audit` | Idempotent if already approved; freeze history; log lots; no double-count |
| `undo_pharmacy_audit` | Last approved only; reverse logs; reopen audit |
| `list_audit` | Approve confirm btn + Undo on last approved with logs |

---

## 14) Acceptance checklist

- [ ] Migration creates `grn_audit_stock_logs`
- [ ] Approve button shows confirmation popup
- [ ] Approve no longer throws `product_id` null
- [ ] After approve, **product/GRN** stock matches physical qty (no double subtract)
- [ ] After approve, **View** still shows previous Available Quantity + deficiency
- [ ] Avaliable in Pharmacy on approved View = audited physical count
- [ ] Stock lot changes are saved in `grn_audit_stock_logs`
- [ ] Undo button only on last approved audit
- [ ] Undo confirmation popup works
- [ ] Undo restores previous stock and re-opens audit
- [ ] Re-approve after undo works and writes new logs
- [ ] Open `start_pharmacy_audit` shows/saves **runtime live** available quantity
- [ ] Available qty is NOT 0 when GRN stock exists (store mismatch handled)

---

## 15) Porting order (do in one go on the other pharmacy project)

1. Copy migration + `GrnAuditStockLog` model → run migrate.
2. Add undo route in `routes/web.php`.
3. Patch `StockController`: helpers + `avaliableQuantity` + approve/undo/add/update/start/list.
4. Patch `pharmacy_audit.blade.php` (confirm Approve / Undo JS).
5. Patch `start_pharmacy_audit.blade.php` (open vs approved history UI).
6. Clear cache / reload.
7. Smoke test: open audit live qty → approve → View shows deficiency → Undo last → re-approve.

---

## 16) Notes for the other project

- Same DB structure expected:
  - Audit: `grn_audit`, `grn_audit_details` (`avaliable_quantity`, `phy_avaliable_quantity`, `diffrence`, `store_id`, `product_id`, `audit_id`)
  - Stock lots: `grn_details` (`GDID`, `ProductID`, `RemainingQuantity`, `SoldQuantity`, `ProductStatus`, `store_id`, `batch_no`)
  - Products: `products.ProductID`, `products.avaliable_quantity`, `products.store_id`
  - Consumption: `product_consumption` (audit trail only — must **not** reduce qty again in `avaliableQuantity`)
  - Logs: `grn_audit_stock_logs`
- Primary keys / naming may differ slightly — match local schema.
- Audits approved **before** logging cannot be undone (no logs).
- Audits approved with the old “overwrite detail qty” bug can be repaired from logs (section 12).
- After deploy: run migration + `/clear-cache` if that project has asset cache busting.

---

## Related routes (reference)

- Listing page: `public/pharmacy_audit` → `pos.pharmacy_audit`
- Start / add items: `public/start_pharmacy_audit/{id}` → `pos.start_pharmacy_audit`
- Add product: `pos.add_product_to_audit`
- Update physical qty: `pos.update_audit`
- Approve: `public/approve_close_audit/{id}?type=calculate_stock` → `pos.approve_close_audit`
- Undo: `public/undo_pharmacy_audit/{id}` → `pos.undo_pharmacy_audit`
- List AJAX: `pos.list_audit`
