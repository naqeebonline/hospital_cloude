<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\GrnDetails;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait LoadsBillItemProducts
{
    public function search_bill_item_products(Request $request)
    {
        $search = trim($request->input('q', ''));
        $page = max(1, (int) $request->input('page', 1));
        $limit = 20;
        $storeId = $request->input('store_id') ?: session('store_id');

        $query = $this->billItemProductQuery($storeId);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('ProductName', 'LIKE', '%' . $search . '%')
                    ->orWhereHas('generic_name', function ($q2) use ($search) {
                        $q2->where('name', 'LIKE', '%' . $search . '%');
                    });
            });

            $query->reorder()
                ->orderByRaw('CASE WHEN ProductName LIKE ? THEN 0 ELSE 1 END', [$search . '%'])
                ->orderBy('ProductName', 'ASC');
        }

        $products = $query
            ->skip(($page - 1) * $limit)
            ->take($limit)
            ->get();

        $this->attachAvailableQtyToProducts($products);

        return response()->json([
            'results' => $products->map(fn ($product) => $this->formatBillItemProductForSelect($product))->values(),
            'pagination' => ['more' => $products->count() === $limit],
        ]);
    }

    protected function billItemProductQuery($storeId = null)
    {
        $storeId = $storeId ?: session('store_id');

        return Product::with('generic_name')
            ->when($storeId, function ($q) use ($storeId) {
                $q->where('store_id', $storeId);
            })
            ->orderBy('ProductName', 'ASC')
            ->where('ProductName', '!=', '')
            ->where('IsActive', 1)
            ->where('pack_size', '!=', 0)
            ->where('pack_price', '!=', 0);
    }

    protected function loadBillItemProducts($supplierId, $storeId = null)
    {
        $supplierProductIds = $this->getSupplierGrnProductIds($supplierId);

        if ($supplierProductIds->isNotEmpty()) {
            $products = $this->billItemProductQuery($storeId)
                ->whereIn('ProductID', $supplierProductIds)
                ->limit(300)
                ->get();

            if ($products->isNotEmpty()) {
                return $products;
            }
        }

        $lastSaleProductIds = $this->getLastSaleProductIds(300);

        if ($lastSaleProductIds->isNotEmpty()) {
            return $this->billItemProductQuery($storeId)
                ->whereIn('ProductID', $lastSaleProductIds)
                ->limit(300)
                ->get();
        }

        return $this->billItemProductQuery($storeId)
            ->orderBy('ProductID', 'DESC')
            ->limit(300)
            ->get();
    }

    protected function getSupplierGrnProductIds($supplierId)
    {
        $fromGrnRequest = DB::table('grn_request_details')
            ->join('grn_request', 'grn_request.GRNID', '=', 'grn_request_details.GRNID')
            ->where('grn_request.SCID', $supplierId)
            ->whereNotNull('grn_request_details.ProductID')
            ->distinct()
            ->pluck('grn_request_details.ProductID');

        $fromGrn = DB::table('grn_details')
            ->join('grn', 'grn.GRNID', '=', 'grn_details.GRNID')
            ->where('grn.SCID', $supplierId)
            ->whereNotNull('grn_details.ProductID')
            ->distinct()
            ->pluck('grn_details.ProductID');

        return $fromGrnRequest->merge($fromGrn)->unique()->filter()->values();
    }

    protected function getLastSaleProductIds($limit = 300)
    {
        return DB::table('sale_details')
            ->join('sale', 'sale.SaleID', '=', 'sale_details.SaleID')
            ->whereNotNull('sale_details.ProductID')
            ->orderByDesc('sale_details.SDID')
            ->limit($limit * 5)
            ->pluck('sale_details.ProductID')
            ->unique()
            ->take($limit)
            ->values();
    }

    protected function attachAvailableQtyToProducts($products): void
    {
        foreach ($products as $product) {
            $product->avaliable_qty = GrnDetails::where(['ProductID' => $product->ProductID])->sum('RemainingQuantity');
        }
    }

    protected function formatBillItemProductForSelect(Product $product): array
    {
        return [
            'id' => $product->ProductID,
            'text' => $product->ProductName . ' | ( ' . ($product->generic_name?->name ?? '') . ' ) | PS: ' . $product->pack_size,
            'purchasePrice' => $product->PurchasePrice,
            'salePrice' => $product->SalePrice ?? 0,
            'taxPercentage' => $product->taxPercentage,
            'pack_price' => $product->pack_price,
            'avaliable_qty' => $product->avaliable_qty ?? 0,
            'packsize' => $product->pack_size,
        ];
    }
}
