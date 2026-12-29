<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Exports\InventoryExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class GrnReportController extends Controller
{
    public function supplierPurchaseReport(Request $request)
    {
        $supplier_id = $request->get('supplier_id');
        $from_date = $request->get('from_date');
        $to_date = $request->get('to_date');
        $invoice_no = trim((string) $request->get('invoice_no', ''));
        $invoice_no = $invoice_no !== '' ? $invoice_no : null;
        $product_ids = array_values(array_filter(
            (array) $request->get('product_ids', []),
            fn ($id) => $id !== '' && $id !== null
        ));

        $allSuppliers = DB::table('sup_cus_details')
            ->where('Type', 1)
            ->where('IsActive', 1)
            ->select('SCID', 'Name')
            ->orderBy('Name')
            ->get();

        $supplier = null;
        $purchaseData = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 100, 1, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
        $availableProducts = collect();
        $totalItems = 0;
        $totalSubtotal = 0;
        $totalDiscount = 0;
        $totalAdvanceTax = 0;
        $totalGstTax = 0;
        $totalAmount = 0;
        $totalProducts = 0;
        $totalGRNs = 0;
        $uniqueProducts = 0;
        $showReport = (bool) ($supplier_id || $invoice_no);

        if ($showReport) {
            if ($supplier_id) {
                $supplier = DB::table('sup_cus_details')
                    ->where('SCID', $supplier_id)
                    ->where('Type', 1)
                    ->first();

                if (!$supplier) {
                    return redirect()->back()->with('error', 'Supplier not found');
                }
            }

            $purchaseQuery = $this->buildSupplierPurchaseQuery(
                $supplier_id,
                $from_date,
                $to_date,
                $invoice_no,
                $product_ids
            );

            $totals = $this->getSupplierPurchaseTotals(clone $purchaseQuery);
            $totalItems = (float) ($totals->totalItems ?? 0);
            $totalSubtotal = (float) ($totals->totalSubtotal ?? 0);
            $totalDiscount = (float) ($totals->totalDiscount ?? 0);
            $totalAdvanceTax = (float) ($totals->totalAdvanceTax ?? 0);
            $totalGstTax = (float) ($totals->totalGstTax ?? 0);
            $totalAmount = (float) ($totals->totalAmount ?? 0);
            $totalProducts = (int) ($totals->totalProducts ?? 0);
            $totalGRNs = (int) ($totals->totalGRNs ?? 0);
            $uniqueProducts = (int) ($totals->uniqueProducts ?? 0);

            $purchaseData = $purchaseQuery
                ->select($this->purchaseDetailSelectColumns())
                ->orderBy('grn.Dated', 'DESC')
                ->orderBy('grn.GRNID', 'DESC')
                ->paginate(100)
                ->withQueryString();

            if ($supplier_id) {
                $availableProducts = DB::table('grn_details')
                    ->join('grn', 'grn_details.GRNID', '=', 'grn.GRNID')
                    ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
                    ->where('grn.SCID', $supplier_id)
                    ->select('products.ProductID', 'products.ProductName')
                    ->distinct()
                    ->orderBy('products.ProductName')
                    ->get();
            }
        }

        $data = [
            'supplier' => $supplier,
            'purchaseData' => $purchaseData,
            'totalItems' => $totalItems,
            'totalSubtotal' => $totalSubtotal,
            'totalDiscount' => $totalDiscount,
            'totalAdvanceTax' => $totalAdvanceTax,
            'totalGstTax' => $totalGstTax,
            'totalAmount' => $totalAmount,
            'totalProducts' => $totalProducts,
            'totalGRNs' => $totalGRNs,
            'uniqueProducts' => $uniqueProducts,
            'supplier_id' => $supplier_id,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'invoice_no' => $invoice_no,
            'product_ids' => $product_ids,
            'allSuppliers' => $allSuppliers,
            'availableProducts' => $availableProducts,
            'showReport' => $showReport,
            'showSupplierColumn' => $invoice_no && !$supplier_id,
        ];

        return view('reports.grn_supplier_report', $data);
    }
    
    public function supplierPurchaseReportPdf(Request $request)
    {
        $supplier_id = $request->get('supplier_id');
        $from_date = $request->get('from_date');
        $to_date = $request->get('to_date');
        $invoice_no = trim((string) $request->get('invoice_no', ''));
        $invoice_no = $invoice_no !== '' ? $invoice_no : null;
        $product_ids = array_values(array_filter(
            (array) $request->get('product_ids', []),
            fn ($id) => $id !== '' && $id !== null
        ));

        if (!$supplier_id && !$invoice_no) {
            return redirect()->back()->with('error', 'Please select a supplier or enter an invoice number.');
        }

        $supplier = null;
        if ($supplier_id) {
            $supplier = DB::table('sup_cus_details')
                ->where('SCID', $supplier_id)
                ->where('Type', 1)
                ->first();

            if (!$supplier) {
                return redirect()->back()->with('error', 'Supplier not found');
            }
        }

        $purchaseQuery = $this->buildSupplierPurchaseQuery(
            $supplier_id,
            $from_date,
            $to_date,
            $invoice_no,
            $product_ids
        );

        $purchaseData = $purchaseQuery
            ->select($this->purchaseDetailSelectColumns())
            ->orderBy('grn.Dated', 'DESC')
            ->orderBy('grn.GRNID', 'DESC')
            ->get();

        $totals = $this->getSupplierPurchaseTotals(
            $this->buildSupplierPurchaseQuery($supplier_id, $from_date, $to_date, $invoice_no, $product_ids)
        );
        $totalItems = (float) ($totals->totalItems ?? 0);
        $totalSubtotal = (float) ($totals->totalSubtotal ?? 0);
        $totalDiscount = (float) ($totals->totalDiscount ?? 0);
        $totalAdvanceTax = (float) ($totals->totalAdvanceTax ?? 0);
        $totalGstTax = (float) ($totals->totalGstTax ?? 0);
        $totalAmount = (float) ($totals->totalAmount ?? 0);
        $totalProducts = (int) ($totals->totalProducts ?? 0);
        $totalGRNs = (int) ($totals->totalGRNs ?? 0);
        $uniqueProducts = (int) ($totals->uniqueProducts ?? 0);
        
        $data = [
            'supplier' => $supplier,
            'purchaseData' => $purchaseData,
            'totalItems' => $totalItems,
            'totalSubtotal' => $totalSubtotal,
            'totalDiscount' => $totalDiscount,
            'totalAdvanceTax' => $totalAdvanceTax,
            'totalGstTax' => $totalGstTax,
            'totalAmount' => $totalAmount,
            'totalProducts' => $totalProducts,
            'totalGRNs' => $totalGRNs,
            'uniqueProducts' => $uniqueProducts,
            'supplier_id' => $supplier_id,
            'from_date' => $from_date,
            'to_date' => $to_date,
            'invoice_no' => $invoice_no,
            'product_ids' => $product_ids,
        ];
        
        // Generate filename based on filters
        $filename = 'GRN_Supplier_Report';
        if ($supplier) {
            $filename .= '_' . $supplier->Name;
        }
        if ($invoice_no) {
            $filename .= '_Invoice_' . $invoice_no;
        }
        if (!empty($product_ids)) {
            $filename .= '_Products_' . count($product_ids);
        }
        if ($from_date) {
            $filename .= '_From_' . $from_date;
        }
        if ($to_date) {
            $filename .= '_To_' . $to_date;
        }
        $filename .= '_' . date('Y-m-d_H-i-s') . '.pdf';
        
        // Generate PDF
        $pdf = Pdf::loadView('reports.grn_supplier_report_pdf', $data);
        $pdf->setPaper('a4', 'portrait');
        
        return $pdf->download($filename);
    }
    
    public function inventorySummary(Request $request)
    {
        $from_date = $request->get('from_date') ?: null;
        $to_date = $request->get('to_date') ?: null;

        if ($from_date && $to_date && $from_date > $to_date) {
            return redirect()
                ->route('reports.inventory_summary')
                ->with('error', 'From Date cannot be greater than To Date.');
        }

        // Date-range mode: reconstruct stock & values from purchases and sales by date.
        if ($from_date || $to_date) {
            $effectiveFrom = $from_date ?: '1970-01-01';
            $effectiveTo = $to_date ?: now()->format('Y-m-d');

            $inventoryData = $this->buildDateWiseInventory($effectiveFrom, $effectiveTo);
            $isDateFiltered = true;
            $displayFrom = $from_date ?: $effectiveFrom;
            $displayTo = $to_date ?: $effectiveTo;
        } else {
            $inventoryData = $this->buildCurrentInventory();
            $isDateFiltered = false;
            $displayFrom = null;
            $displayTo = null;
        }

        if ($inventoryData === null) {
            return redirect()->back()->with('error', 'Unable to load inventory data. Please check your database connection and table structure.');
        }

        $totalProducts = $inventoryData->count();
        $totalQuantity = (float) $inventoryData->sum('total_available_quantity');
        $closingValue = (float) $inventoryData->sum('total_value');
        $openingValue = (float) $inventoryData->sum('opening_value');
        $purchasedValue = (float) $inventoryData->sum('purchased_value');
        $soldValue = (float) $inventoryData->sum('sold_value');
        $openingQuantity = (float) $inventoryData->sum('opening_quantity');
        $purchasedQuantity = (float) $inventoryData->sum('purchased_quantity');
        $soldQuantity = (float) $inventoryData->sum('sold_quantity');
        $averageValue = $totalProducts > 0 ? $closingValue / $totalProducts : 0;

        $lowStockProducts = $inventoryData->where('total_available_quantity', '<', 10);
        $highValueProducts = $inventoryData->sortByDesc('total_value')->take(10);

        $data = [
            'inventoryData' => $inventoryData,
            'totalProducts' => $totalProducts,
            'totalQuantity' => $totalQuantity,
            'totalValue' => number_format($closingValue, 2),
            'averageValue' => number_format($averageValue, 2),
            'lowStockProducts' => $lowStockProducts,
            'highValueProducts' => $highValueProducts,
            'totalInventoryValue' => number_format($closingValue, 2),
            'openingValue' => number_format($openingValue, 2),
            'purchasedValue' => number_format($purchasedValue, 2),
            'soldValue' => number_format($soldValue, 2),
            'closingValueRaw' => $closingValue,
            'openingValueRaw' => $openingValue,
            'purchasedValueRaw' => $purchasedValue,
            'soldValueRaw' => $soldValue,
            'openingQuantity' => $openingQuantity,
            'purchasedQuantity' => $purchasedQuantity,
            'soldQuantity' => $soldQuantity,
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'from_date' => $request->get('from_date') ?: null,
            'to_date' => $request->get('to_date') ?: null,
            'filter_from_date' => $displayFrom,
            'filter_to_date' => $displayTo,
            'isDateFiltered' => $isDateFiltered,
        ];

        return view('reports.inventory_summary', $data);
    }

    /**
     * Current live stock from RemainingQuantity.
     */
    private function buildCurrentInventory()
    {
        try {
            return DB::table('grn_details')
                ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
                ->leftJoin('grn', 'grn_details.GRNID', '=', 'grn.GRNID')
                ->leftJoin('item_generic_name', 'products.generic_name_id', '=', 'item_generic_name.id')
                ->where('grn_details.ProductStatus', 1)
                ->select(
                    'products.ProductID',
                    'products.ProductName',
                    DB::raw('COALESCE(item_generic_name.name, "N/A") as generic_name'),
                    DB::raw('SUM(grn_details.RemainingQuantity) as total_available_quantity'),
                    DB::raw('0 as opening_quantity'),
                    DB::raw('0 as purchased_quantity'),
                    DB::raw('0 as sold_quantity'),
                    DB::raw('0 as opening_value'),
                    DB::raw('0 as purchased_value'),
                    DB::raw('0 as sold_value'),
                    DB::raw('AVG(grn_details.UnitPrice) as average_unit_price'),
                    DB::raw('SUM(grn_details.RemainingQuantity * grn_details.UnitPrice) as total_value'),
                    DB::raw('COUNT(DISTINCT grn_details.GRNID) as purchase_entries'),
                    DB::raw('MIN(grn.Dated) as first_purchase_date'),
                    DB::raw('MAX(grn.Dated) as last_purchase_date')
                )
                ->groupBy('products.ProductID', 'products.ProductName', 'item_generic_name.name')
                ->orderBy('products.ProductName', 'ASC')
                ->get();
        } catch (\Exception $e) {
            try {
                return DB::table('grn_details')
                    ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
                    ->leftJoin('grn', 'grn_details.GRNID', '=', 'grn.GRNID')
                    ->where('grn_details.ProductStatus', 1)
                    ->select(
                        'products.ProductID',
                        'products.ProductName',
                        DB::raw('"N/A" as generic_name'),
                        DB::raw('SUM(grn_details.RemainingQuantity) as total_available_quantity'),
                        DB::raw('0 as opening_quantity'),
                        DB::raw('0 as purchased_quantity'),
                        DB::raw('0 as sold_quantity'),
                        DB::raw('0 as opening_value'),
                        DB::raw('0 as purchased_value'),
                        DB::raw('0 as sold_value'),
                        DB::raw('AVG(grn_details.UnitPrice) as average_unit_price'),
                        DB::raw('SUM(grn_details.RemainingQuantity * grn_details.UnitPrice) as total_value'),
                        DB::raw('COUNT(DISTINCT grn_details.GRNID) as purchase_entries'),
                        DB::raw('MIN(grn.Dated) as first_purchase_date'),
                        DB::raw('MAX(grn.Dated) as last_purchase_date')
                    )
                    ->groupBy('products.ProductID', 'products.ProductName')
                    ->having('total_available_quantity', '>', 0)
                    ->orderBy('products.ProductName', 'ASC')
                    ->get();
            } catch (\Exception $e2) {
                return null;
            }
        }
    }

    private function buildDateWiseInventory(string $from_date, string $to_date)
    {
        $netPurchaseExpr = '(IFNULL(grn_details.Quantity, 0) - IFNULL(grn_details.Damage, 0) - IFNULL(grn_details.TotalReturn, 0))';
        $netPurchaseValueExpr = "({$netPurchaseExpr} * IFNULL(grn_details.UnitPrice, 0))";
        $netSaleExpr = '(IFNULL(sale_details.Quantity, 0) - IFNULL(sale_details.ReturnQuantity, 0))';
        // Cost of stock issued (prefer PurchasePrice, fallback sale unit price)
        $netSaleCostExpr = "({$netSaleExpr} * IFNULL(NULLIF(sale_details.PurchasePrice, 0), IFNULL(sale_details.UnitePrice, 0)))";

        $purchases = DB::table('grn_details')
            ->join('grn', 'grn_details.GRNID', '=', 'grn.GRNID')
            ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
            ->leftJoin('item_generic_name', 'products.generic_name_id', '=', 'item_generic_name.id')
            ->where('grn_details.ProductStatus', 1)
            ->whereDate('grn.Dated', '<=', $to_date)
            ->select(
                'products.ProductID',
                'products.ProductName',
                DB::raw('COALESCE(item_generic_name.name, "N/A") as generic_name'),
                DB::raw("SUM(CASE WHEN DATE(grn.Dated) < ? THEN {$netPurchaseExpr} ELSE 0 END) as opening_purchased"),
                DB::raw("SUM(CASE WHEN DATE(grn.Dated) < ? THEN {$netPurchaseValueExpr} ELSE 0 END) as opening_purchased_value"),
                DB::raw("SUM(CASE WHEN DATE(grn.Dated) BETWEEN ? AND ? THEN {$netPurchaseExpr} ELSE 0 END) as purchased_in_range"),
                DB::raw("SUM(CASE WHEN DATE(grn.Dated) BETWEEN ? AND ? THEN {$netPurchaseValueExpr} ELSE 0 END) as purchased_value_in_range"),
                DB::raw("SUM({$netPurchaseExpr}) as purchased_upto_to"),
                DB::raw("SUM({$netPurchaseValueExpr}) as purchased_value_upto_to"),
                DB::raw('SUM(CASE WHEN DATE(grn.Dated) BETWEEN ? AND ? THEN 1 ELSE 0 END) as purchase_entries'),
                DB::raw('AVG(grn_details.UnitPrice) as average_unit_price'),
                DB::raw('MIN(grn.Dated) as first_purchase_date'),
                DB::raw('MAX(grn.Dated) as last_purchase_date')
            )
            ->addBinding([
                $from_date,
                $from_date,
                $from_date, $to_date,
                $from_date, $to_date,
                $from_date, $to_date,
            ], 'select')
            ->groupBy('products.ProductID', 'products.ProductName', 'item_generic_name.name')
            ->get()
            ->keyBy('ProductID');

        $sales = DB::table('sale_details')
            ->join('sale', 'sale_details.SaleID', '=', 'sale.SaleID')
            ->whereDate('sale.Date', '<=', $to_date)
            ->select(
                'sale_details.ProductID',
                DB::raw("SUM(CASE WHEN DATE(sale.Date) < ? THEN {$netSaleExpr} ELSE 0 END) as opening_sold"),
                DB::raw("SUM(CASE WHEN DATE(sale.Date) < ? THEN {$netSaleCostExpr} ELSE 0 END) as opening_sold_value"),
                DB::raw("SUM(CASE WHEN DATE(sale.Date) BETWEEN ? AND ? THEN {$netSaleExpr} ELSE 0 END) as sold_in_range"),
                DB::raw("SUM(CASE WHEN DATE(sale.Date) BETWEEN ? AND ? THEN {$netSaleCostExpr} ELSE 0 END) as sold_value_in_range"),
                DB::raw("SUM({$netSaleExpr}) as sold_upto_to"),
                DB::raw("SUM({$netSaleCostExpr}) as sold_value_upto_to")
            )
            ->addBinding([
                $from_date,
                $from_date,
                $from_date, $to_date,
                $from_date, $to_date,
            ], 'select')
            ->groupBy('sale_details.ProductID')
            ->get()
            ->keyBy('ProductID');

        $productIds = $purchases->keys()->merge($sales->keys())->unique();

        $missingProductIds = $productIds->filter(function ($productId) use ($purchases) {
            return !$purchases->has($productId);
        })->values();

        $missingProducts = $missingProductIds->isNotEmpty()
            ? DB::table('products')->whereIn('ProductID', $missingProductIds)->pluck('ProductName', 'ProductID')
            : collect();

        return $productIds->map(function ($productId) use ($purchases, $sales, $missingProducts) {
            $purchase = $purchases->get($productId);
            $sale = $sales->get($productId);

            $openingQty = (float) ($purchase->opening_purchased ?? 0) - (float) ($sale->opening_sold ?? 0);
            $purchasedQty = (float) ($purchase->purchased_in_range ?? 0);
            $soldQty = (float) ($sale->sold_in_range ?? 0);
            $closingQty = (float) ($purchase->purchased_upto_to ?? 0) - (float) ($sale->sold_upto_to ?? 0);

            $openingValue = (float) ($purchase->opening_purchased_value ?? 0) - (float) ($sale->opening_sold_value ?? 0);
            $purchasedValue = (float) ($purchase->purchased_value_in_range ?? 0);
            $soldValue = (float) ($sale->sold_value_in_range ?? 0);
            // Prefer continuous value equation; fallback to closing qty × avg cost
            $closingValue = $openingValue + $purchasedValue - $soldValue;
            $avgPrice = (float) ($purchase->average_unit_price ?? 0);
            if (abs($closingValue) < 0.00001 && abs($closingQty) > 0.00001 && $avgPrice > 0) {
                $closingValue = $closingQty * $avgPrice;
            }

            $productName = $purchase->ProductName ?? ($missingProducts[$productId] ?? ('Product #' . $productId));
            $genericName = $purchase->generic_name ?? 'N/A';

            return (object) [
                'ProductID' => $productId,
                'ProductName' => $productName,
                'generic_name' => $genericName,
                'opening_quantity' => $openingQty,
                'purchased_quantity' => $purchasedQty,
                'sold_quantity' => $soldQty,
                'total_available_quantity' => $closingQty,
                'opening_value' => $openingValue,
                'purchased_value' => $purchasedValue,
                'sold_value' => $soldValue,
                'average_unit_price' => $avgPrice,
                'total_value' => $closingValue,
                'purchase_entries' => (int) ($purchase->purchase_entries ?? 0),
                'first_purchase_date' => $purchase->first_purchase_date ?? null,
                'last_purchase_date' => $purchase->last_purchase_date ?? null,
            ];
        })
            ->filter(function ($row) {
                return abs($row->opening_quantity) > 0.00001
                    || abs($row->purchased_quantity) > 0.00001
                    || abs($row->sold_quantity) > 0.00001
                    || abs($row->total_available_quantity) > 0.00001
                    || abs($row->opening_value) > 0.00001
                    || abs($row->purchased_value) > 0.00001
                    || abs($row->sold_value) > 0.00001
                    || abs($row->total_value) > 0.00001;
            })
            ->sortBy('ProductName', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function totalInventoryValue($asOfDate = null)
    {
        $query = DB::table('grn_details as gd')
            ->join('grn as g', 'gd.GRNID', '=', 'g.GRNID')
            ->where('gd.RemainingQuantity', '>', 0)
            ->where('gd.ProductStatus', '=', 1);

        if ($asOfDate) {
            $query->whereDate('g.Dated', '<=', $asOfDate);
        }

        return $query->sum(
            DB::raw('
                (
                    gd.UnitPrice * gd.RemainingQuantity
                )
                - (
                    gd.UnitPrice * gd.RemainingQuantity * IFNULL(gd.discount, 0) / 100
                )
                + (
                    gd.UnitPrice * gd.RemainingQuantity * IFNULL(gd.gst_tax, 0) / 100
                )
                + (
                    gd.UnitPrice * gd.RemainingQuantity * IFNULL(gd.advance_tax, 0) / 100
                )
            ')
        );
    }

    /**
     * Export all inventory data to Excel
     */
    public function exportInventoryToExcel()
    {
        return Excel::download(new InventoryExport('all'), 'complete_inventory_report_' . date('Y-m-d_H-i-s') . '.xlsx');
    }

    /**
     * Export low stock inventory data to Excel
     */
    public function exportLowStockToExcel()
    {
        return Excel::download(new InventoryExport('low_stock'), 'low_stock_report_' . date('Y-m-d_H-i-s') . '.xlsx');
    }

    private function buildSupplierPurchaseQuery(
        $supplier_id,
        $from_date = null,
        $to_date = null,
        $invoice_no = null,
        $product_ids = []
    ) {
        $purchaseQuery = DB::table('grn')
            ->join('grn_details', 'grn.GRNID', '=', 'grn_details.GRNID')
            ->join('products', 'grn_details.ProductID', '=', 'products.ProductID')
            ->leftJoin('sup_cus_details', 'grn.SCID', '=', 'sup_cus_details.SCID');

        if ($supplier_id) {
            $purchaseQuery->where('grn.SCID', $supplier_id);
        }

        if ($from_date) {
            $purchaseQuery->where('grn.Dated', '>=', $from_date);
        }
        if ($to_date) {
            $purchaseQuery->where('grn.Dated', '<=', $to_date);
        }
        if ($invoice_no) {
            $escapedInvoice = addcslashes($invoice_no, '%_\\');
            $purchaseQuery->whereRaw('TRIM(grn.InvoiceNo) LIKE ?', ['%' . $escapedInvoice . '%']);
        }
        if (!empty($product_ids) && is_array($product_ids)) {
            $purchaseQuery->whereIn('grn_details.ProductID', $product_ids);
        }

        return $purchaseQuery;
    }

    private function purchaseDetailSelectColumns()
    {
        return [
            'grn.GRNID',
            'grn.InvoiceNo',
            'grn.Dated',
            'grn.SCID',
            'grn.grn_request_id',
            'sup_cus_details.Name as SupplierName',
            'products.ProductID',
            'products.ProductName',
            'grn_details.Quantity',
            'grn_details.UnitPrice',
            'grn_details.batch_no',
            'grn_details.expiry_date',
            'grn_details.discount',
            'grn_details.advance_tax',
            'grn_details.gst_tax',
            DB::raw('(grn_details.Quantity * grn_details.UnitPrice) as subtotal'),
            DB::raw('CASE
                WHEN grn_details.discount > 0 THEN
                    (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100)
                ELSE 0
            END as calculated_discount'),
            DB::raw('CASE
                WHEN grn_details.discount > 0 THEN
                    (grn_details.Quantity * grn_details.UnitPrice) - ((grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100))
                ELSE
                    (grn_details.Quantity * grn_details.UnitPrice)
            END as amount_after_discount'),
            DB::raw('CASE
                WHEN grn_details.advance_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.advance_tax / 100)
                ELSE 0
            END as calculated_advance_tax'),
            DB::raw('CASE
                WHEN grn_details.gst_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.gst_tax / 100)
                ELSE 0
            END as calculated_gst_tax'),
            DB::raw('(grn_details.Quantity * grn_details.UnitPrice) -
                CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END +
                CASE WHEN grn_details.advance_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.advance_tax / 100)
                ELSE 0 END +
                CASE WHEN grn_details.gst_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.gst_tax / 100)
                ELSE 0 END as total_amount'),
        ];
    }

    private function getSupplierPurchaseTotals($query)
    {
        return $query->select(
            DB::raw('SUM(grn_details.Quantity) as totalItems'),
            DB::raw('SUM(grn_details.Quantity * grn_details.UnitPrice) as totalSubtotal'),
            DB::raw('SUM(CASE
                WHEN grn_details.discount > 0 THEN
                    (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100)
                ELSE 0
            END) as totalDiscount'),
            DB::raw('SUM(CASE
                WHEN grn_details.advance_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.advance_tax / 100)
                ELSE 0
            END) as totalAdvanceTax'),
            DB::raw('SUM(CASE
                WHEN grn_details.gst_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.gst_tax / 100)
                ELSE 0
            END) as totalGstTax'),
            DB::raw('SUM((grn_details.Quantity * grn_details.UnitPrice) -
                CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END +
                CASE WHEN grn_details.advance_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.advance_tax / 100)
                ELSE 0 END +
                CASE WHEN grn_details.gst_tax > 0 THEN
                    ((grn_details.Quantity * grn_details.UnitPrice) -
                     CASE WHEN grn_details.discount > 0 THEN (grn_details.Quantity * grn_details.UnitPrice) * (grn_details.discount / 100) ELSE 0 END) *
                    (grn_details.gst_tax / 100)
                ELSE 0 END) as totalAmount'),
            DB::raw('COUNT(*) as totalProducts'),
            DB::raw('COUNT(DISTINCT grn.GRNID) as totalGRNs'),
            DB::raw('COUNT(DISTINCT products.ProductID) as uniqueProducts')
        )->first();
    }
}
