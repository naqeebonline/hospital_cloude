<?php

namespace App\Services;

use App\Models\GrnAudit;
use App\Models\GrnAuditDetails;
use App\Models\GrnDetails;
use App\Models\InventoryAuditAlert;
use App\Models\InventoryAuditSnapshot;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Auditable inventory layer — does NOT change live RemainingQuantity math.
 * Snapshots approved audits (qty + value) and builds audit-to-audit reports
 * from existing GRN / sale / transfer documents.
 */
class InventoryAuditService
{
    public function tablesReady(): bool
    {
        return Schema::hasTable('inventory_audit_snapshots')
            && Schema::hasTable('inventory_audit_alerts');
    }

    /**
     * Capture frozen qty+value snapshot after an audit is approved.
     * Safe to call multiple times (replaces rows for that audit_id).
     */
    public function captureApprovedAudit(int $auditId, ?int $userId = null): array
    {
        if (!$this->tablesReady()) {
            return ['ok' => false, 'message' => 'inventory_audit tables missing. Run database/sql/inventory_audit_module.sql'];
        }

        $audit = GrnAudit::where('id', $auditId)->first();
        if (!$audit || (int) $audit->status !== 1) {
            return ['ok' => false, 'message' => 'Audit not found or not approved.'];
        }

        $items = GrnAuditDetails::where('audit_id', $auditId)
            ->orderBy('id')
            ->get();
        if ($items->isEmpty()) {
            return ['ok' => false, 'message' => 'No audit detail rows.'];
        }

        // One snapshot per product — duplicate detail rows (same product_id) collapse to latest
        $items = $items
            ->filter(function ($item) {
                return !empty($item->product_id);
            })
            ->groupBy('product_id')
            ->map(function ($group) {
                return $group->last();
            })
            ->values();

        $prevAudit = GrnAudit::where('status', 1)
            ->where('id', '<', $auditId)
            ->orderByDesc('id')
            ->first();

        $approvedAt = $audit->aprove_date ?: date('Y-m-d H:i:s');
        $now = date('Y-m-d H:i:s');
        $userId = $userId ?: (auth()->id() ?? null);

        InventoryAuditSnapshot::where('audit_id', $auditId)->delete();
        InventoryAuditAlert::where('audit_id', $auditId)->delete();

        $saved = 0;
        $alerts = 0;

        foreach ($items as $item) {
            $storeId = $item->store_id ?: $audit->store_id;
            $systemQty = (float) $item->avaliable_quantity;
            $phyQty = (float) $item->phy_avaliable_quantity;
            $qtyDiff = isset($item->diffrence) ? (float) $item->diffrence : ($phyQty - $systemQty);

            $unitCost = $this->resolveUnitCost((int) $item->product_id, $storeId);
            $valueBefore = round($systemQty * $unitCost, 2);
            $valueAfter = round($phyQty * $unitCost, 2);
            $valueDiff = round($valueAfter - $valueBefore, 2);

            $alertFlag = 0;
            $alertNote = null;

            // Unexpected increase at approve: physical > system (stock gain without GRN path)
            if ($qtyDiff > 0) {
                $alertFlag = 1;
                $alertNote = 'Unexpected increase on audit approve (physical > system).';
                $this->createAlert([
                    'audit_id' => $auditId,
                    'from_audit_id' => $prevAudit->id ?? null,
                    'store_id' => $storeId,
                    'product_id' => $item->product_id,
                    'alert_type' => 'unexpected_increase',
                    'severity' => $qtyDiff >= 10 || $valueDiff >= 5000 ? 'critical' : 'warning',
                    'qty_expected' => $systemQty,
                    'qty_actual' => $phyQty,
                    'qty_gap' => $qtyDiff,
                    'value_gap' => $valueDiff,
                    'message' => sprintf(
                        'Product #%s increased by %s units (value %+0.2f) on audit #%s without matching purchase path in audit adjust.',
                        $item->product_id,
                        $qtyDiff,
                        $valueDiff,
                        $audit->audit_no ?? $auditId
                    ),
                    'created_by' => $userId,
                    'created_at' => $now,
                ]);
                $alerts++;
            } elseif ($qtyDiff < 0 && (abs($qtyDiff) >= 20 || abs($valueDiff) >= 10000)) {
                $this->createAlert([
                    'audit_id' => $auditId,
                    'from_audit_id' => $prevAudit->id ?? null,
                    'store_id' => $storeId,
                    'product_id' => $item->product_id,
                    'alert_type' => 'large_shortage',
                    'severity' => abs($valueDiff) >= 25000 ? 'critical' : 'warning',
                    'qty_expected' => $systemQty,
                    'qty_actual' => $phyQty,
                    'qty_gap' => $qtyDiff,
                    'value_gap' => $valueDiff,
                    'message' => sprintf(
                        'Large shortage on audit #%s: %s units / value %+0.2f.',
                        $audit->audit_no ?? $auditId,
                        $qtyDiff,
                        $valueDiff
                    ),
                    'created_by' => $userId,
                    'created_at' => $now,
                ]);
                $alerts++;
            }

            InventoryAuditSnapshot::updateOrCreate(
                [
                    'audit_id' => $auditId,
                    'product_id' => $item->product_id,
                ],
                [
                    'audit_no' => $audit->audit_no,
                    'store_id' => $storeId,
                    'system_qty_before' => $systemQty,
                    'phy_qty' => $phyQty,
                    'qty_diff' => $qtyDiff,
                    'unit_cost' => $unitCost,
                    'value_before' => $valueBefore,
                    'value_after' => $valueAfter,
                    'value_diff' => $valueDiff,
                    'alert_flag' => $alertFlag,
                    'alert_note' => $alertNote,
                    'approved_at' => $approvedAt,
                    'created_by' => $userId,
                    'created_at' => $now,
                ]
            );
            $saved++;
        }

        // Period unexplained gains vs previous audit (uses existing docs, no sale hooks)
        if ($prevAudit) {
            $periodAlerts = $this->flagUnexplainedPeriodGains($prevAudit, $audit, $userId);
            $alerts += $periodAlerts;
        }

        return [
            'ok' => true,
            'message' => "Snapshot saved ({$saved} products). Alerts: {$alerts}.",
            'saved' => $saved,
            'alerts' => $alerts,
        ];
    }

    /**
     * Remove snapshot/alerts when audit is undone (keeps module consistent).
     */
    public function clearAuditCapture(int $auditId): void
    {
        if (!$this->tablesReady()) {
            return;
        }
        InventoryAuditSnapshot::where('audit_id', $auditId)->delete();
        InventoryAuditAlert::where('audit_id', $auditId)->delete();
    }

    public function resolveUnitCost(int $productId, $storeId = null): float
    {
        $q = GrnDetails::where('ProductID', $productId)
            ->where('RemainingQuantity', '>', 0);

        if (!empty($storeId)) {
            $q->where('store_id', $storeId);
        }

        $rows = $q->get(['RemainingQuantity', 'UnitPrice']);
        $qty = (float) $rows->sum('RemainingQuantity');
        $val = (float) $rows->sum(function ($r) {
            return ((float) $r->RemainingQuantity) * ((float) $r->UnitPrice);
        });

        if ($qty > 0 && $val > 0) {
            return round($val / $qty, 4);
        }

        // Fallback: last purchase unit price
        $last = GrnDetails::where('ProductID', $productId)
            ->where('UnitPrice', '>', 0)
            ->orderByDesc('GDID')
            ->value('UnitPrice');

        if ($last) {
            return round((float) $last, 4);
        }

        $salePrice = Product::where('ProductID', $productId)->value('PurchasePrice');
        return round((float) ($salePrice ?? 0), 4);
    }

    /**
     * Build audit-to-audit reconciliation using snapshots + existing documents.
     */
    public function buildAuditToAuditReport(int $fromAuditId, int $toAuditId): array
    {
        $from = GrnAudit::find($fromAuditId);
        $to = GrnAudit::find($toAuditId);
        if (!$from || !$to) {
            return ['ok' => false, 'message' => 'Select two valid audits.'];
        }
        if ((int) $from->status !== 1 || (int) $to->status !== 1) {
            return ['ok' => false, 'message' => 'Both audits must be approved.'];
        }
        if ($from->id >= $to->id) {
            return ['ok' => false, 'message' => 'From-audit must be older than To-audit.'];
        }

        $fromDate = date('Y-m-d', strtotime($from->aprove_date ?: $from->dated));
        $toDate = date('Y-m-d', strtotime($to->aprove_date ?: $to->dated));

        // Ensure snapshots exist
        if (InventoryAuditSnapshot::where('audit_id', $fromAuditId)->count() === 0) {
            $this->captureApprovedAudit($fromAuditId);
        }
        if (InventoryAuditSnapshot::where('audit_id', $toAuditId)->count() === 0) {
            $this->captureApprovedAudit($toAuditId);
        }

        $opening = InventoryAuditSnapshot::where('audit_id', $fromAuditId)->get()->keyBy('product_id');
        $closing = InventoryAuditSnapshot::where('audit_id', $toAuditId)->get()->keyBy('product_id');
        $productIds = $opening->keys()->merge($closing->keys())->unique()->values();

        $purchases = $this->sumPurchasesByProduct($fromDate, $toDate);
        $sales = $this->sumSalesByProduct($fromDate, $toDate);
        $transfers = $this->sumTransfersByProduct($fromDate, $toDate);

        $products = Product::whereIn('ProductID', $productIds)
            ->with('generic_name')
            ->get()
            ->keyBy('ProductID');

        $rows = [];
        $totals = [
            'opening_qty' => 0, 'opening_value' => 0,
            'purchased_qty' => 0, 'purchased_value' => 0,
            'sold_qty' => 0, 'sold_value' => 0,
            'transfer_qty' => 0, 'transfer_value' => 0,
            'expected_qty' => 0, 'expected_value' => 0,
            'closing_qty' => 0, 'closing_value' => 0,
            'gap_qty' => 0, 'gap_value' => 0,
            'unexplained_gain_count' => 0,
        ];

        foreach ($productIds as $pid) {
            $open = $opening->get($pid);
            $close = $closing->get($pid);
            $p = $purchases->get($pid);
            $s = $sales->get($pid);
            $t = $transfers->get($pid);
            $prod = $products->get($pid);

            $openQty = (float) ($open->phy_qty ?? 0);
            $openVal = (float) ($open->value_after ?? 0);
            $unitCost = (float) ($close->unit_cost ?? $open->unit_cost ?? $this->resolveUnitCost((int) $pid));

            $purchQty = (float) ($p->qty ?? 0);
            $purchVal = (float) ($p->value ?? 0);
            $soldQty = (float) ($s->qty ?? 0);
            $soldVal = (float) ($s->value ?? 0);
            $trQty = (float) ($t->qty ?? 0);
            $trVal = round($trQty * $unitCost, 2);

            $expectedQty = $openQty + $purchQty - $soldQty - $trQty;
            $expectedVal = round($openVal + $purchVal - $soldVal - $trVal, 2);

            $closeQty = (float) ($close->phy_qty ?? 0);
            $closeVal = (float) ($close->value_after ?? round($closeQty * $unitCost, 2));

            $gapQty = round($closeQty - $expectedQty, 2);
            $gapVal = round($closeVal - $expectedVal, 2);

            $flag = null;
            if ($gapQty > 0.0001) {
                $flag = 'unexplained_gain';
                $totals['unexplained_gain_count']++;
            } elseif ($gapQty < -0.0001) {
                $flag = 'unexplained_loss';
            }

            $rows[] = [
                'product_id' => $pid,
                'product_name' => $prod->ProductName ?? ('#' . $pid),
                'generic_name' => $prod->generic_name->name ?? '',
                'unit_cost' => $unitCost,
                'opening_qty' => $openQty,
                'opening_value' => $openVal,
                'purchased_qty' => $purchQty,
                'purchased_value' => $purchVal,
                'sold_qty' => $soldQty,
                'sold_value' => $soldVal,
                'transfer_qty' => $trQty,
                'transfer_value' => $trVal,
                'expected_qty' => $expectedQty,
                'expected_value' => $expectedVal,
                'closing_qty' => $closeQty,
                'closing_value' => $closeVal,
                'gap_qty' => $gapQty,
                'gap_value' => $gapVal,
                'flag' => $flag,
            ];

            $totals['opening_qty'] += $openQty;
            $totals['opening_value'] += $openVal;
            $totals['purchased_qty'] += $purchQty;
            $totals['purchased_value'] += $purchVal;
            $totals['sold_qty'] += $soldQty;
            $totals['sold_value'] += $soldVal;
            $totals['transfer_qty'] += $trQty;
            $totals['transfer_value'] += $trVal;
            $totals['expected_qty'] += $expectedQty;
            $totals['expected_value'] += $expectedVal;
            $totals['closing_qty'] += $closeQty;
            $totals['closing_value'] += $closeVal;
            $totals['gap_qty'] += $gapQty;
            $totals['gap_value'] += $gapVal;
        }

        usort($rows, function ($a, $b) {
            return abs($b['gap_value']) <=> abs($a['gap_value']);
        });

        return [
            'ok' => true,
            'from' => $from,
            'to' => $to,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    public function buildAuditValuation(int $auditId, string $deficiencyFilter = 'all'): array
    {
        $audit = GrnAudit::find($auditId);
        if (!$audit || (int) $audit->status !== 1) {
            return ['ok' => false, 'message' => 'Approved audit required.'];
        }

        if (InventoryAuditSnapshot::where('audit_id', $auditId)->count() === 0) {
            $this->captureApprovedAudit($auditId);
        }

        $allRows = InventoryAuditSnapshot::with(['product.generic_name'])
            ->where('audit_id', $auditId)
            ->orderByDesc('alert_flag')
            ->orderByDesc(DB::raw('ABS(value_diff)'))
            ->get();

        $isAccurate = function ($r) {
            return abs((float) $r->qty_diff) < 0.0001
                || abs((float) $r->system_qty_before - (float) $r->phy_qty) < 0.0001;
        };

        $accurateCount = (int) $allRows->filter($isAccurate)->count();
        $increaseRows = $allRows->filter(function ($r) use ($isAccurate) {
            return !$isAccurate($r) && (float) $r->qty_diff > 0;
        });
        $decreaseRows = $allRows->filter(function ($r) use ($isAccurate) {
            return !$isAccurate($r) && (float) $r->qty_diff < 0;
        });
        $increaseCount = (int) $increaseRows->count();
        $shortageCount = (int) $decreaseRows->count();

        // Full-audit amounts (never changed by UI filter)
        $increaseAmount = round((float) $increaseRows->sum('value_diff'), 2);
        $decreaseAmount = round(abs((float) $decreaseRows->sum('value_diff')), 2);
        $deficiencyAmount = round($increaseAmount - $decreaseAmount, 2);
        $increaseQty = round((float) $increaseRows->sum('qty_diff'), 2);
        $decreaseQty = round(abs((float) $decreaseRows->sum('qty_diff')), 2);
        $deficiencyQty = round($increaseQty - $decreaseQty, 2);

        $filter = strtolower(trim($deficiencyFilter ?: 'all'));
        if (!in_array($filter, ['all', 'increase', 'decrease', 'accurate'], true)) {
            $filter = 'all';
        }

        $rows = $allRows;
        if ($filter === 'increase') {
            $rows = $increaseRows->values();
        } elseif ($filter === 'decrease') {
            $rows = $decreaseRows->values();
        } elseif ($filter === 'accurate') {
            $rows = $allRows->filter($isAccurate)->values();
        }

        $totals = [
            'system_qty' => (float) $rows->sum('system_qty_before'),
            'phy_qty' => (float) $rows->sum('phy_qty'),
            'qty_diff' => (float) $rows->sum('qty_diff'),
            'value_before' => (float) $rows->sum('value_before'),
            'value_after' => (float) $rows->sum('value_after'),
            'value_diff' => (float) $rows->sum('value_diff'),
            'total_items' => (int) $allRows->count(),
            'filtered_items' => (int) $rows->count(),
            'accurate_count' => $accurateCount,
            'increase_count' => $increaseCount,
            'shortage_count' => $shortageCount,
            'increase_amount' => $increaseAmount,
            'decrease_amount' => $decreaseAmount,
            'deficiency_amount' => $deficiencyAmount,
            'increase_qty' => $increaseQty,
            'decrease_qty' => $decreaseQty,
            'deficiency_qty' => $deficiencyQty,
        ];

        return [
            'ok' => true,
            'audit' => $audit,
            'rows' => $rows,
            'totals' => $totals,
            'deficiency_filter' => $filter,
        ];
    }

    /**
     * Products NOT included in a given audit.
     * Available qty is live GRN remaining stock across every store.
     * Do not limit stock to grn_audit.store_id — a product can hold quantity
     * on another store and still be missing from this audit (e.g. product 3032).
     * $qtyFilter: all | gt_zero | zero
     */
    public function buildMissingAuditProducts(int $auditId, string $qtyFilter = 'all'): array
    {
        $audit = GrnAudit::find($auditId);
        if (!$audit) {
            return ['ok' => false, 'message' => 'Audit not found.'];
        }

        $auditedCount = (int) GrnAuditDetails::where('audit_id', $auditId)
            ->whereNotNull('product_id')
            ->distinct()
            ->count('product_id');

        $notInThisAudit = function ($query, string $productColumn) use ($auditId) {
            $query->whereNotExists(function ($sub) use ($auditId, $productColumn) {
                $sub->select(DB::raw(1))
                    ->from('grn_audit_details')
                    ->where('grn_audit_details.audit_id', $auditId)
                    ->whereColumn('grn_audit_details.product_id', $productColumn);
            });
        };

        // Positive remaining lots only. A zero/negative lot must not cancel real stock.
        $qtySub = DB::table('grn_details')
            ->select(
                'ProductID',
                DB::raw('SUM(CASE WHEN RemainingQuantity > 0 THEN RemainingQuantity ELSE 0 END) as available_qty')
            )
            ->groupBy('ProductID');

        $catalog = DB::table('products')
            ->leftJoinSub($qtySub, 'stock', function ($join) {
                $join->on('products.ProductID', '=', 'stock.ProductID');
            })
            ->leftJoin('item_generic_name', 'products.generic_name_id', '=', 'item_generic_name.id')
            ->where(function ($q) {
                // Active catalog (including zero stock) plus any inactive product that still has stock.
                $q->where('products.IsActive', 1)
                    ->orWhere('stock.available_qty', '>', 0);
            });
        $notInThisAudit($catalog, 'products.ProductID');

        $catalogRows = $catalog->select(
            'products.ProductID as product_id',
            'products.ProductName as product_name',
            DB::raw('COALESCE(item_generic_name.name, "") as generic_name'),
            DB::raw('COALESCE(stock.available_qty, 0) as available_qty')
        )->get();

        // Stock rows whose ProductID is not in the products table at all.
        $orphanQuery = DB::table('grn_details')
            ->leftJoin('products', 'products.ProductID', '=', 'grn_details.ProductID')
            ->whereNull('products.ProductID');
        $notInThisAudit($orphanQuery, 'grn_details.ProductID');

        $orphanRows = $orphanQuery
            ->groupBy('grn_details.ProductID')
            ->havingRaw('SUM(CASE WHEN grn_details.RemainingQuantity > 0 THEN grn_details.RemainingQuantity ELSE 0 END) > 0')
            ->select(
                'grn_details.ProductID as product_id',
                DB::raw('CONCAT("Product #", grn_details.ProductID) as product_name'),
                DB::raw('"" as generic_name'),
                DB::raw('SUM(CASE WHEN grn_details.RemainingQuantity > 0 THEN grn_details.RemainingQuantity ELSE 0 END) as available_qty')
            )
            ->get();

        $allRows = $catalogRows->concat($orphanRows)->map(function ($r) {
            $r->available_qty = (float) $r->available_qty;
            if ($r->available_qty < 0) {
                $r->available_qty = 0;
            }
            $r->qty_group = $r->available_qty > 0 ? 'gt_zero' : 'zero';
            return $r;
        })->sortBy([
            ['available_qty', 'desc'],
            ['product_name', 'asc'],
        ])->values();

        $gtZero = $allRows->where('qty_group', 'gt_zero')->values();
        $zero = $allRows->where('qty_group', 'zero')->values();

        $filter = strtolower(trim($qtyFilter ?: 'all'));
        if (!in_array($filter, ['all', 'gt_zero', 'zero'], true)) {
            $filter = 'all';
        }

        $rows = $allRows;
        if ($filter === 'gt_zero') {
            $rows = $gtZero;
        } elseif ($filter === 'zero') {
            $rows = $zero;
        }

        return [
            'ok' => true,
            'audit' => $audit,
            'rows' => $rows,
            'qty_filter' => $filter,
            'totals' => [
                'audited_count' => $auditedCount,
                'missing_total' => $allRows->count(),
                'missing_gt_zero' => $gtZero->count(),
                'missing_zero' => $zero->count(),
                'missing_qty_sum' => (float) $gtZero->sum('available_qty'),
            ],
        ];
    }

    public function buildCurrentLiveValuation($storeId = null): array
    {
        $q = DB::table('grn_details')
            ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
            ->leftJoin('item_generic_name', 'products.generic_name_id', '=', 'item_generic_name.id')
            ->where('grn_details.RemainingQuantity', '>', 0)
            ->when($storeId, function ($query) use ($storeId) {
                $query->where('grn_details.store_id', $storeId);
            })
            ->select(
                'products.ProductID as product_id',
                'products.ProductName as product_name',
                DB::raw('COALESCE(item_generic_name.name, "") as generic_name'),
                DB::raw('SUM(grn_details.RemainingQuantity) as qty'),
                DB::raw('SUM(grn_details.RemainingQuantity * IFNULL(grn_details.UnitPrice, 0)) as value'),
                DB::raw('CASE WHEN SUM(grn_details.RemainingQuantity) > 0 THEN SUM(grn_details.RemainingQuantity * IFNULL(grn_details.UnitPrice, 0)) / SUM(grn_details.RemainingQuantity) ELSE 0 END as unit_cost')
            )
            ->groupBy('products.ProductID', 'products.ProductName', 'item_generic_name.name')
            ->orderBy('products.ProductName')
            ->get();

        return [
            'ok' => true,
            'as_of' => date('Y-m-d H:i:s'),
            'store_id' => $storeId,
            'rows' => $q,
            'totals' => [
                'qty' => (float) $q->sum('qty'),
                'value' => (float) $q->sum('value'),
                'skus' => $q->count(),
            ],
        ];
    }

    protected function flagUnexplainedPeriodGains(GrnAudit $from, GrnAudit $to, $userId): int
    {
        // Lightweight check only (no nested capture / full report rebuild)
        if (InventoryAuditSnapshot::where('audit_id', $from->id)->count() === 0) {
            return 0;
        }

        $fromDate = date('Y-m-d', strtotime($from->aprove_date ?: $from->dated));
        $toDate = date('Y-m-d', strtotime($to->aprove_date ?: $to->dated));

        $opening = InventoryAuditSnapshot::where('audit_id', $from->id)->get()->keyBy('product_id');
        $closing = InventoryAuditSnapshot::where('audit_id', $to->id)->get()->keyBy('product_id');
        $purchases = $this->sumPurchasesByProduct($fromDate, $toDate);
        $sales = $this->sumSalesByProduct($fromDate, $toDate);
        $transfers = $this->sumTransfersByProduct($fromDate, $toDate);

        $count = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($closing as $pid => $close) {
            $openQty = (float) ($opening->get($pid)->phy_qty ?? 0);
            $purchQty = (float) ($purchases->get($pid)->qty ?? 0);
            $soldQty = (float) ($sales->get($pid)->qty ?? 0);
            $trQty = (float) ($transfers->get($pid)->qty ?? 0);
            $expected = $openQty + $purchQty - $soldQty - $trQty;
            $actual = (float) $close->phy_qty;
            $gapQty = round($actual - $expected, 2);
            $gapVal = round(((float) $close->value_after) - ($expected * (float) $close->unit_cost), 2);

            // Only unexpected increases (stock appeared without purchase/transfer-in trail)
            if ($gapQty < 1) {
                continue;
            }

            $this->createAlert([
                'audit_id' => $to->id,
                'from_audit_id' => $from->id,
                'store_id' => $to->store_id,
                'product_id' => $pid,
                'alert_type' => 'unexplained_gain',
                'severity' => ($gapQty >= 10 || $gapVal >= 5000) ? 'critical' : 'warning',
                'qty_expected' => $expected,
                'qty_actual' => $actual,
                'qty_gap' => $gapQty,
                'value_gap' => $gapVal,
                'message' => sprintf(
                    'Unexplained gain between audit #%s and #%s: +%s units / value %+0.2f (expected %s, counted %s).',
                    $from->audit_no ?? $from->id,
                    $to->audit_no ?? $to->id,
                    $gapQty,
                    $gapVal,
                    $expected,
                    $actual
                ),
                'created_by' => $userId,
                'created_at' => $now,
            ]);
            $count++;
        }

        return $count;
    }

    protected function createAlert(array $data): void
    {
        InventoryAuditAlert::create($data);
    }

    protected function sumPurchasesByProduct(string $fromDate, string $toDate)
    {
        // Exclusive of from date day start after opening audit, inclusive to date
        return DB::table('grn_details')
            ->join('grn', 'grn_details.GRNID', '=', 'grn.GRNID')
            ->whereDate('grn.Dated', '>', $fromDate)
            ->whereDate('grn.Dated', '<=', $toDate)
            ->select(
                'grn_details.ProductID as product_id',
                DB::raw('SUM(IFNULL(grn_details.Quantity,0) - IFNULL(grn_details.Damage,0)) as qty'),
                DB::raw('SUM((IFNULL(grn_details.Quantity,0) - IFNULL(grn_details.Damage,0)) * IFNULL(grn_details.UnitPrice,0)) as value')
            )
            ->groupBy('grn_details.ProductID')
            ->get()
            ->keyBy('product_id');
    }

    protected function sumSalesByProduct(string $fromDate, string $toDate)
    {
        return DB::table('sale_details')
            ->join('sale', 'sale_details.SaleID', '=', 'sale.SaleID')
            ->whereDate('sale.Date', '>', $fromDate)
            ->whereDate('sale.Date', '<=', $toDate)
            ->select(
                'sale_details.ProductID as product_id',
                DB::raw('SUM(IFNULL(sale_details.Quantity,0) - IFNULL(sale_details.ReturnQuantity,0)) as qty'),
                DB::raw('SUM((IFNULL(sale_details.Quantity,0) - IFNULL(sale_details.ReturnQuantity,0)) * IFNULL(NULLIF(sale_details.PurchasePrice,0), IFNULL(sale_details.UnitePrice,0))) as value')
            )
            ->groupBy('sale_details.ProductID')
            ->get()
            ->keyBy('product_id');
    }

    protected function sumTransfersByProduct(string $fromDate, string $toDate)
    {
        if (!Schema::hasTable('pharmacy_transfer_details') || !Schema::hasTable('pharmacy_transfer')) {
            return collect();
        }

        return DB::table('pharmacy_transfer_details')
            ->join('pharmacy_transfer', 'pharmacy_transfer_details.temp_sale_id', '=', 'pharmacy_transfer.id')
            ->whereDate('pharmacy_transfer.Date', '>', $fromDate)
            ->whereDate('pharmacy_transfer.Date', '<=', $toDate)
            ->select(
                'pharmacy_transfer_details.ProductID as product_id',
                DB::raw('SUM(IFNULL(pharmacy_transfer_details.Quantity,0) - IFNULL(pharmacy_transfer_details.ReturnQuantity,0)) as qty')
            )
            ->groupBy('pharmacy_transfer_details.ProductID')
            ->get()
            ->keyBy('product_id');
    }
}
