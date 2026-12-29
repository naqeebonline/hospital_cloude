<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Finance\FinanceTransaction;
use App\Models\Finance\FinanceVoucher;
use App\Models\Grn;
use App\Models\GrnAudit;
use App\Models\GrnAuditDetails;
use App\Models\GrnAuditStockLog;
use App\Models\GrnDetails;
use App\Models\GrnRequest;
use App\Models\GrnRequestDetails;
use App\Models\Market;
use App\Models\PaymentDetail;
use App\Models\Product;
use App\Models\ProductConsumption;
use App\Models\Sale;
use App\Models\Store;
use App\Models\Users;
use App\Services\InventoryAuditService;
use App\Services\Sync\SyncQueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\Facades\DataTables;

class StockController extends Controller
{

    public function set_user_store_id($store_id = '')
    {
        $store = Store::whereId($store_id)->first();
        if($store){
            session(['store_id' => $store_id]);
            session(['store_name' => $store->store_name]);
            session(['is_free' => $store->use_purchase_price_as_sale_price]);
        }else{
            session(['store_id' => '']);
            session(['store_name' => '']);
            session(['is_free' => 0]);
        }

        $type = $_GET['type'] ?? "";
        if($type == 'next'){
            return redirect()->to(session()->pull('intended_url', '/'));
        }else{
            return redirect()->back();
        }

    }

    public function select_store()
    {
        $stores = Store::all();
        return view('warehouse.select_store', compact('stores'));
    }
    public function add_new_stock()
    {

        $data["title"] = "Add New Stock";
        $data['store'] = Store::get();
        $data['products'] = collect(); // loaded via AJAX Select2 (pos.get_products)
        $data['suppliers'] = Customer::where(["Type" => 1])->orderBy("Name", "ASC")->get(['SCID', 'Name']);

        return view("warehouse.new_stock", $data);
    }

    public function get_products(Request $request){
        $search = $request->input('q', ''); // Search term
        $page = $request->input('page', 1);
        $limit = 10; // Items per page
        $offset = ($page - 1) * $limit;

        $query = Product::with(["generic_name"]);

        if (!empty($search)) {
            $query->where('ProductName', 'LIKE', "%{$search}%")
                ->where("pack_size","!=",0)->where("pack_price","!=",0)
            ->orWhereHas('generic_name', function ($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%"); 
            });
           
        }

        $items = $query->skip($offset)->take($limit)->get();

        foreach($items as $key => $value){
            $value->ProductName = ($value->ProductName)." | PS:".$value->pack_size;
        }

        return response()->json([
            'items' => $items,
            'more' => $items->count() === $limit, // Check if more data is available
        ]);
    }

    public function ware_house_stock()
    {
        $data["title"] = "Warehouse";
        $data['market'] = Market::where(["IsActive" => 1])->get()->sortBy('Name');
        $data['products'] = Product::orderBy("ProductName", "ASC")
            ->when(session('store_id'),function ($q){
                $q->where('store_id',session('store_id'));
            })
            ->get();
        $data['store'] = Store::get();
        $data['selected_store_id'] = $_GET['store_id'] ?? 1;
        $totalAmount=0;
        // foreach($data['products'] as $getQuantity){
        //     $newAvaliableQty = GrnDetails::where(["ProductID"=> $getQuantity->ProductID])->sum('RemainingQuantity');
        //     $getQuantity->AvailableQuantity = $newAvaliableQty;
        //     $getQuantity->TotalProductAmount=$this->total_product_price($getQuantity->ProductID);
        //     $totalAmount=($totalAmount)+($getQuantity->TotalProductAmount);
        // }
        $data['totalAmount'] = $totalAmount;
        return view("warehouse.warehouse", $data);
    }

    public function get_ware_house_stock()
    {

        $data = Product::orderBy("ProductName", "ASC")
            ->when(session('store_id'),function ($q){
                $q->where('store_id',session('store_id'));
            });
    return DataTables::of($data)
        ->addColumn('action', function ($cert) {
            return '<a href="' . route('pos.product_purchase_details',[$cert->ProductID]) .'" class="btn btn-success ">Purchase Details</a>';
        })
        ->addColumn('AvailableQuantity', function ($cert) {
            $newAvaliableQty = $this->avaliableQuantity($cert->ProductID);
            $cert->AvailableQuantity = $newAvaliableQty;
            return $newAvaliableQty;

        })
        ->addColumn('TotalProductAmount', function ($cert) {
            //$newAvaliableQty = GrnDetails::where(["ProductID"=> $cert->ProductID])->sum('RemainingQuantity');

            $this->total_product_purchase_price($cert->ProductID);
            return $this->total_product_price($cert->ProductID);

        })
        ->rawColumns(["AvailableQuantity","TotalProductAmount", "action"])
        ->make(true);
    }

    public function list_customer()
    {
        $res = Customer::with("market")->where(["IsActive" => 1]);

        return DataTables::of($res)
            ->addColumn('action', function ($cert) {
                $details = json_encode($cert);
                if (in_array(auth()->user()->roles->pluck('name')[0], ["Super Admin", "District Super Admin"])) {
                    $html = '<a href="javascript:void(0)" class="btn btn-warning btn-icon btn-sm edit_record" data-details=\'' . $details . '\'  data-id="' . $cert->SCID . '"><i class="tf-icons bx bx-pencil"></i></a>';
                    $html .= '<button class="btn btn-danger btn-icon btn-sm delete_record" data-id="' . $cert->SCID . '" type="submit"><i class="bx bx-trash tf-icons"></i></button>';
                } else {
                    $html = "";
                }

                return $html;
            })
            ->addColumn('customType', function ($cert) {
                $cert->customType;
                if ($cert->Type == 2) {
                    return $cert->customType = "Customer";
                } else {
                    return $cert->customType = "Supplier";
                }
            })
            ->rawColumns(["customType", "action"])
            ->make(true);
    }

    public function save_customer()
    {


        Customer::updateOrCreate(
            ["SCID" => request()->id],
            request()->except(["id", "_token"])
        );
        return ["status" => true, "message" => "Record saved successfully"];
    }

    




    public function save_stock(Request $request)
    {

        /*return response()->json([
            "data" => $request->all()
        ]);*/
        $Invoice = request()->invoice_number ?? "";
        $store_id = request()->store_id ?? "";
        $SupplierID = request()->SID;
        $Freight = 0;
        $PDate = date("Y-m-d",strtotime(request()->bill_date));
        $Desc = request()->BillDiscription;
        $discount = request()->bill_discount;
        $demage = 0;
        $paid_amount = request()->ReceivedAmount;
        $userID = auth()->user()->id;
        $totalTax = 0;
        $TotalPurchase = request()->BillAmount;
        $total_gst = request()->total_gst ?? 0;
        $total_advance_tax = request()->total_advance_tax ?? 0;
        /*foreach(request()->ProductList as $row){
            $totalTax = ($totalTax) + ($row['taxAmount']);
        }*/
        $total = ($TotalPurchase) + $totalTax;
        $bill_json_form = json_encode(request()->ProductList);

        $PurchaseArray = array(
            'SCID'          => $SupplierID,
            'bill_json_form'          => "nill",
            'store_id'          => $store_id,
            'InvoiceNo'     => $Invoice,
            'Freight'       => 0,
            'Dated'         => $PDate,
            'Description'   => $Desc,
            'TotalPurchase'  => 0,
            'paid_amount'  => 0,
            'Discount'      => $discount,
            'CreatedBy'     => $userID,
            'total_gst'     => 0,
            'total_advance_tax'     => 0,
            'CreatedAt'     => date('Y-m-d'),
            'CreatedBy'     => auth()->user()->id
        );
        //dd($PurchaseArray);
        $grn = GrnRequest::create($PurchaseArray);
        return ["status"=>true,"message"=>"Stock Added Successfully","id"=>$grn->GRNID];

        /*$last_id = $grn->GRNID;
        foreach(request()->ProductList as $row){
            $Detail_array = array(
                'GRNID'  =>    $last_id,
                'ProductID' => $row['ProductID'],
                'Quantity'  => $row['Quantity'] * $row['pack_size'],
                'Damage'  =>   $demage,
                'batch_no'  =>   $row['batch_no'],
                'UnitPrice'  => $row['unit_price'],
                'pack_price'  =>   $row['pack_price'],
                'pack_size'  =>   $row['pack_size'],
                'taxPercentage'  => $row['taxPercentage'],
                'taxAmount'  => $row['taxAmount'],
                'gst_tax_amount'  => $row['gst_tax_amount'],
                'advance_tax_amount'  => $row['advance_tax_amount'],
                'advance_tax'  => $row['advance_tax'],
                'gst_tax'  => $row['gst_tax'],
                'RemainingQuantity'=>($row['Quantity'] * $row['pack_size'])
            );
            GrnRequestDetails::create($Detail_array);
        }*/


        return ["status"=>true,"message"=>"Stock Added Successfully","id"=>$last_id];


    }

    function total_product_price($product_id){
        $result = GrnDetails::where(["ProductID"=>$product_id,"ProductStatus"=>1])->get();
        $totalAmount=0;
        foreach($result as $row=>$value){
            $discountPer = $value->discount / 100;
            $gstTax = $value->gst_tax / 100;
            $advance_tax = $value->advance_tax / 100;
            $gst_taxAmount = (($value->RemainingQuantity)*($value->UnitPrice)) * $gstTax;
            $advance_taxAmount = (($value->RemainingQuantity)*($value->UnitPrice)) * $advance_tax;
            $DiscountAmount = (($value->RemainingQuantity)*($value->UnitPrice)) * $discountPer;
            $totalAmount=($totalAmount)+(($value->RemainingQuantity)*($value->UnitPrice)) + ($gst_taxAmount + $advance_taxAmount) - ($DiscountAmount);
        }
        Product::where(["ProductID"=>$product_id])->update(["total_amount_of_avaliable_stock"=>$totalAmount]);
        return $totalAmount;
    }

    function total_product_purchase_price($product_id){
        $result = GrnDetails::where(["ProductID"=>$product_id])->get();
        $totalAmount=0;
        foreach($result as $row=>$value){
            $discountPer = $value->discount / 100;
            $gstTax = $value->gst_tax / 100;
            $advance_tax = $value->advance_tax / 100;
            $gst_taxAmount = (($value->Quantity)*($value->UnitPrice)) * $gstTax;
            $advance_taxAmount = (($value->Quantity)*($value->UnitPrice)) * $advance_tax;
            $DiscountAmount = (($value->Quantity)*($value->UnitPrice)) * $discountPer;
            $totalAmount=($totalAmount)+(($value->Quantity)*($value->UnitPrice)) + ($gst_taxAmount + $advance_taxAmount) - ($DiscountAmount);
        }
        Product::where(["ProductID"=>$product_id])->update(["total_amount_of_purchase_stock"=>$totalAmount]);
        return $totalAmount;
    }

    public function edit_purchase_bill($id)
    {
        $data['title'] = "Edit Purchase Bill";
        $data['id'] = $id;
        $data['grn'] = Grn::where(["GRNID"=>$id])->first();
        return view('warehouse.edit_purchase_bill',$data);
    }

    public function update_grn(){

        $id = 0;

         

        foreach(request()->GDID as $key=>$value){
            $gst = (request()->gst_tax[$key])/100 ;
            $discount = (request()->discount[$key])/100 ;
            $row_amount = (request()->pack_price[$key] * request()->pack_qty[$key]);
            $row_discount = $row_amount * $discount;
           

            $gst_tax_amount = ((request()->pack_price[$key] * request()->pack_qty[$key]) - $row_discount) * $gst;
            $advance_tax = (request()->advance_tax[$key])/100 ;
            $advance_tax_amount = ((request()->pack_price[$key] * request()->pack_qty[$key]) - $row_discount) * $advance_tax;
            
          
            $data = array(
                'Quantity' => request()->Quantity[$key],
                'pack_price' => request()->pack_price[$key],
                'UnitPrice' => request()->pack_price[$key]/request()->pack_size[$key],
                'advance_tax' => request()->advance_tax[$key],
                'gst_tax' => request()->gst_tax[$key],
                'expiry_date' => request()->expiry_date[$key],
                'gst_tax_amount' => $gst_tax_amount,
                'advance_tax_amount' => $advance_tax_amount,
                'RemainingQuantity' => request()->Quantity[$key],
                'discount' => request()->discount[$key],
            );
            

            $id = $value;
            GrnRequestDetails::where(["GDID"=>$value])->update($data);

            // Update product prices in products table
            if(isset(request()->ProductID[$key])){
                $packPrice = request()->pack_price[$key];
                $packSize = request()->pack_size[$key];
                $unitPurchasePrice = $packPrice / $packSize;
                
                $updateData = [
                    'pack_price' => $packPrice,
                    'PurchasePrice' => $unitPurchasePrice
                ];
                
                // Update sale prices if provided and valid
                if(isset(request()->sale_price[$key])){
                    $salePrice = request()->sale_price[$key];
                    
                    // Validate sale price is not less than pack price
                    if($salePrice >= $packPrice){
                        $unitSalePrice = $salePrice / $packSize;
                        $updateData['SalePrice'] = $salePrice;
                        $updateData['unit_sale_price'] = $unitSalePrice;
                    }
                }
                
                // Update products table
                DB::table('products')
                    ->where('ProductID', request()->ProductID[$key])
                    ->update($updateData);
            }
        }
        $this->calculateBill(request()->GRNID);
        return redirect()->route('pos.add_bill_items', [
            'id' => request()->GRNID,                // Route parameter
            'edit_id' => $id,       // Query string parameter
            'page' => request()->page,       // Query string parameter

        ]);

    }

    public function add_item_to_bill(){

        $data = request()->except(["id","_token"]);
        $packPrice = request()->pack_price;
        $packSize = request()->pack_size;
        $unitPurchasePrice = $packPrice / $packSize;

        $itemExists = GrnRequestDetails::where(["GRNID"=>request()->GRNID,"ProductID"=>request()->ProductID])->exists();
        if ($itemExists) {
            // Redirect back with error message
            return redirect()->back()->withErrors(['item_exist' => 'The item already exist in bill. please update quantity.']);
        }


        $data['RemainingQuantity'] = request()->Quantity;


        $gst = (request()->gst_tax) / 100;
        $gst_tax_amount = (request()->UnitPrice * request()->Quantity) * $gst;
        $advance_tax = (request()->advance_tax) / 100;
        $advance_tax_amount = (request()->UnitPrice * request()->Quantity) * $advance_tax;

        $data['gst_tax_amount'] = $gst_tax_amount;
        $data['advance_tax_amount'] = $advance_tax_amount;
        $data['UnitPrice'] =  $unitPurchasePrice;
        $data['store_id'] = request()->store_id;
        GrnRequestDetails::create($data);
        
        // Update product prices in products table
        
        
        
        DB::table('products')
            ->where('ProductID', request()->ProductID)
            ->update([
                'pack_price' => $packPrice,
                'PurchasePrice' => $unitPurchasePrice
            ]);
        
        $this->calculateBill(request()->GRNID);
        return redirect()->route('pos.add_bill_items', [
            'id' => request()->GRNID,                // Route parameter
        ]);
       // return redirect()->back();
    }

    public function delete_item_from_bill($id){
           $g_details = GrnRequestDetails::where(["GDID"=>$id])->first();

           $grn_id = $g_details->GRNID;
           
            GrnRequestDetails::where(["GDID"=>$id])->delete();
            $this->calculateBill($grn_id);
            return redirect()->back();
    }

    public function calculateBill($grnID){
        $totalAmount = 0;
        $totalGst = 0;
        $totalAdvanceTax = 0;
        $per_item_discount = 0;
        $total_per_item_discount = 0;
        $items = GrnRequestDetails::where(["GRNID" => $grnID])->where(["ProductStatus"=>1])->get();


        foreach($items as $key => $value){

        
            $pack_qty = $value->Quantity/$value->pack_size;
            $discount = ($value->discount)/100 ;
            $row_amount = ($value->pack_price * $pack_qty);
            $row_discount = $row_amount * $discount;

            $gst = ($value->gst_tax) / 100;
            $gst_tax_amount = (($value->pack_price * $pack_qty) - $row_discount) * $gst;
            //dd($gst_tax_amount);  
            $advance_tax = ($value->advance_tax) / 100;
            $advance_tax_amount = (($value->pack_price * $pack_qty) - $row_discount) * $advance_tax;

            $item_dicount = ($value->discount) / 100;
            $per_item_discount = ($value->pack_price * $pack_qty) * $item_dicount;


            $qty = $pack_qty;
            //$total_amount = $qty * $value->pack_price;
            $total_amount = $value->Quantity * $value->UnitPrice;
           // echo ($value->Quantity). "*". $value->UnitPrice ." ==".$value->Quantity * $value->UnitPrice."<br>";
            $totalAmount += $total_amount;
            $totalAdvanceTax += $advance_tax_amount;
            $totalGst += $gst_tax_amount;
            $total_per_item_discount += $per_item_discount;
        }

         $final_total = ($totalAmount) + ($totalAdvanceTax) + ($totalGst) - ($total_per_item_discount);







        //dd(["ModifiedBy"=>auth()->user()->id,"TotalPurchase" => ($totalAmount + $totalAdvanceTax + $totalGst), "total_gst" => $totalGst, "total_advance_tax" => $totalAdvanceTax]);
        //GrnRequest::where(["GRNID" => $grnID])->update(["ModifiedBy"=>auth()->user()->id,"per_item_discount"=>$total_per_item_discount,"TotalPurchase" => ($totalAmount + $totalAdvanceTax + $totalGst - $per_item_discount), "total_gst" => $totalGst, "total_advance_tax" => $totalAdvanceTax]);
        GrnRequest::where(["GRNID" => $grnID])->update(["ModifiedBy"=>auth()->user()->id,"per_item_discount"=>$total_per_item_discount,"TotalPurchase" => $final_total, "total_gst" => $totalGst, "total_advance_tax" => $totalAdvanceTax]);
        return true;

    }

    public function grn_request()
    {

        $data["title"] = "Add Supplier Bill";
        return view("warehouse.grn_request", $data);
    }

    public function grn_request_status($id = null)
    {
        return view('warehouse.grn_request_status', $this->grnRequestStatusData($id));
    }

    public function print_grn_request_status($id = null)
    {
        return view('reports.print_grn_request_status', $this->grnRequestStatusData($id));
    }

    public function grn_status_products(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        $supplierId = (int) $request->get('supplier_id');

        if ($term !== '') {
            $products = Product::query()
                ->where(function ($query) use ($term) {
                    $query->where('ProductName', 'like', '%' . $term . '%');
                    if (ctype_digit($term)) {
                        $query->orWhere('ProductID', (int) $term);
                    }
                })
                ->orderBy('ProductName')
                ->limit(40)
                ->get(['ProductID', 'ProductName']);
        } elseif ($supplierId > 0) {
            $products = DB::table('grn_request_details as d')
                ->join('grn_request as r', 'r.GRNID', '=', 'd.GRNID')
                ->join('products as p', 'p.ProductID', '=', 'd.ProductID')
                ->where('r.SCID', $supplierId)
                ->when(session('store_id'), function ($query) {
                    $query->where('r.store_id', session('store_id'));
                })
                ->groupBy('d.ProductID', 'p.ProductName')
                ->orderByDesc(DB::raw('MAX(r.Dated)'))
                ->orderByDesc(DB::raw('MAX(r.GRNID)'))
                ->limit(80)
                ->get(['d.ProductID', 'p.ProductName']);
        } else {
            $products = collect();
        }

        return response()->json([
            'results' => $products->map(function ($product) {
                return [
                    'id' => $product->ProductID,
                    'text' => $product->ProductName,
                ];
            })->values(),
        ]);
    }

    protected function grnRequestStatusData($id = null): array
    {
        $supplierId = (int) request('supplier_id');
        $productIds = array_values(array_unique(array_filter(array_map('intval', (array) request('product_ids')))));
        $fromDate = $this->grnStatusDate(request('from_date'));
        $toDate = $this->grnStatusDate(request('to_date'));
        if ($fromDate && $toDate && $fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }
        $filtered = $supplierId > 0 || count($productIds) > 0 || $fromDate || $toDate;
        $singleId = (!$filtered && $id) ? (int) $id : null;

        $suppliers = Customer::where('Type', 1)->orderBy('Name')->get(['SCID', 'Name']);
        $selectedProducts = $productIds
            ? Product::whereIn('ProductID', $productIds)->orderBy('ProductName')->get(['ProductID', 'ProductName'])
            : collect();

        $requests = collect();
        $truncated = false;
        if ($filtered || $singleId) {
            $requestQuery = GrnRequest::with(['supplier', 'store'])
                ->when($singleId, function ($query) use ($singleId) {
                    $query->where('GRNID', $singleId);
                })
                ->when(!$singleId && session('store_id'), function ($query) {
                    $query->where('store_id', session('store_id'));
                })
                ->when($supplierId > 0, function ($query) use ($supplierId) {
                    $query->where('SCID', $supplierId);
                })
                ->when(count($productIds) > 0, function ($query) use ($productIds) {
                    $query->whereExists(function ($exists) use ($productIds) {
                        $exists->select(DB::raw(1))
                            ->from('grn_request_details')
                            ->whereColumn('grn_request_details.GRNID', 'grn_request.GRNID')
                            ->whereIn('grn_request_details.ProductID', $productIds);
                    });
                })
                ->when($fromDate, function ($query) use ($fromDate) {
                    $query->whereDate('Dated', '>=', $fromDate);
                })
                ->when($toDate, function ($query) use ($toDate) {
                    $query->whereDate('Dated', '<=', $toDate);
                })
                ->orderByDesc('Dated')
                ->orderByDesc('GRNID');

            if (!$singleId) {
                $matched = (clone $requestQuery)->count();
                $truncated = $matched > 300;
                $requests = $requestQuery->limit(300)->get();
            } else {
                $requests = $requestQuery->get();
            }
        }

        $requestIds = $requests->pluck('GRNID');
        $grnsByRequest = $requestIds->isEmpty()
            ? collect()
            : Grn::whereIn('grn_request_id', $requestIds)->get()->groupBy('grn_request_id');
        $stockGrnIds = $grnsByRequest->flatten()->pluck('GRNID');
        $stockByGrn = $stockGrnIds->isEmpty()
            ? collect()
            : GrnDetails::with('products')->whereIn('GRNID', $stockGrnIds)->orderBy('GDID')->get()->groupBy('GRNID');
        $requestLines = $requestIds->isEmpty()
            ? collect()
            : GrnRequestDetails::with('products')->whereIn('GRNID', $requestIds)->orderBy('GDID')->get()->groupBy('GRNID');

        $groups = $requests->map(function ($requestBill) use ($grnsByRequest, $stockByGrn, $requestLines, $productIds) {
            $postedGrns = $grnsByRequest->get($requestBill->GRNID, collect());
            $stockRows = $postedGrns->flatMap(function ($grn) use ($stockByGrn) {
                return $stockByGrn->get($grn->GRNID, collect());
            })->values();
            $requestedRows = $requestLines->get($requestBill->GRNID, collect());
            $posted = $postedGrns->isNotEmpty();

            if ($posted) {
                $stockProductIds = $stockRows->pluck('ProductID')->map(function ($productId) {
                    return (int) $productId;
                });
                $rows = $stockRows->map(function ($row) {
                    return $this->grnStatusLine($row, true);
                });
                $missing = $requestedRows->filter(function ($row) use ($stockProductIds) {
                    return !$stockProductIds->contains((int) $row->ProductID);
                })->map(function ($row) {
                    return $this->grnStatusLine($row, false);
                });
                $rows = $rows->concat($missing)->values();
            } else {
                $rows = $requestedRows->map(function ($row) {
                    return $this->grnStatusLine($row, false);
                })->values();
            }

            if (count($productIds) > 0) {
                $rows = $rows->filter(function ($line) use ($productIds) {
                    return in_array((int) $line->product_id, $productIds, true);
                })->values();
            }

            return (object) [
                'request_id' => $requestBill->GRNID,
                'invoice' => $requestBill->InvoiceNo,
                'date' => $requestBill->Dated,
                'supplier' => optional($requestBill->supplier)->Name ?: '—',
                'store' => optional($requestBill->store)->store_name ?: '—',
                'posted' => $posted,
                'lines' => $rows,
            ];
        })->filter(function ($group) {
            return $group->lines->isNotEmpty();
        })->values();

        $lines = $groups->flatMap(function ($group) {
            return $group->lines;
        });
        $this->attachGrnSalePrices($lines);
        $receivedTotal = (float) $lines->sum('received');
        $soldTotal = (float) $lines->sum('sold');
        $remainingTotal = (float) $lines->sum('remaining');
        $requestBill = $singleId ? $requests->first() : null;

        if ($requestBill && !(int) $requestBill->bill_status) {
            $overall = 'Pending approval';
        } elseif ($lines->isEmpty() && ($fromDate || $toDate)) {
            $overall = 'Sales in the selected dates';
        } elseif ($lines->isEmpty()) {
            $overall = $filtered || $singleId ? 'No items' : '';
        } elseif ($remainingTotal <= 0 && $lines->every(function ($line) {
            return $line->posted;
        })) {
            $overall = 'Sold out';
        } elseif ($soldTotal > 0) {
            $overall = 'Partially sold';
        } elseif ($lines->contains(function ($line) {
            return !$line->posted;
        })) {
            $overall = 'Pending approval';
        } else {
            $overall = 'In stock';
        }

        if ($fromDate || $toDate) {
            $saleReport = $this->supplierSaleReport($supplierId, $productIds, $fromDate, $toDate);
            $productSales = $saleReport['products'];
            $supplierSales = $saleReport['suppliers'];
            $saleTotal = $saleReport['sale_total'];
            $cogsTotal = $saleReport['cogs_total'];
        } else {
            $productSales = $lines->groupBy('product_id')->map(function ($productLines) {
                $first = $productLines->first();

                return (object) [
                    'product_id' => $first->product_id,
                    'product' => $first->product,
                    'sold' => round((float) $productLines->sum('sale_qty'), 2),
                    'sale_amount' => round((float) $productLines->sum('sale_amount'), 2),
                    'cogs' => round((float) $productLines->sum('cogs'), 2),
                ];
            })->filter(function ($row) {
                return abs($row->sold) > 0.00001 || abs($row->sale_amount) > 0.00001 || abs($row->cogs) > 0.00001;
            })->sortByDesc('sale_amount')->values();
            $supplierSales = $groups->groupBy('supplier')->map(function ($supplierGroups) {
                $supplierLines = $supplierGroups->flatMap(function ($group) {
                    return $group->lines;
                });

                return (object) [
                    'supplier' => $supplierGroups->first()->supplier,
                    'sold' => round((float) $supplierLines->sum('sale_qty'), 2),
                    'sale_amount' => round((float) $supplierLines->sum('sale_amount'), 2),
                    'cogs' => round((float) $supplierLines->sum('cogs'), 2),
                ];
            })->sortByDesc('sale_amount')->values();
            $saleTotal = (float) $productSales->sum('sale_amount');
            $cogsTotal = (float) $productSales->sum('cogs');
        }

        return [
            'title' => 'GRN Status',
            'grn_request' => $requestBill,
            'groups' => $groups,
            'lines' => $lines,
            'posted' => $requestBill ? $groups->every(function ($group) {
                return $group->posted;
            }) : true,
            'overall' => $overall,
            'received_total' => $receivedTotal,
            'sold_total' => $soldTotal,
            'returned_total' => (float) $lines->sum('returned'),
            'remaining_total' => $remainingTotal,
            'suppliers' => $suppliers,
            'supplier_id' => $supplierId,
            'product_ids' => $productIds,
            'selected_products' => $selectedProducts,
            'filtered' => $filtered,
            'truncated' => $truncated,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'sale_by_date' => (bool) ($fromDate || $toDate),
            'sale_total' => $saleTotal,
            'cogs_total' => $cogsTotal,
            'product_sales' => $productSales,
            'supplier_sales' => $supplierSales,
        ];
    }

    protected function grnStatusDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d', $value);

        return ($date && $date->format('Y-m-d') === $value) ? $value : null;
    }

    protected function attachGrnSalePrices($lines): void
    {
        $gdids = $lines->pluck('gdid')->filter()->unique()->values();
        $netQty = '(IFNULL(sale_details.Quantity, 0) - IFNULL(sale_details.ReturnQuantity, 0))';
        $costSql = $this->grnSoldCostSql();
        $query = DB::table('sale_details')->leftJoin('grn_details', 'grn_details.GDID', '=', 'sale_details.GDID');
        if (Schema::hasTable('temp_grn_details') && Schema::hasColumn('temp_grn_details', 'GDID') && Schema::hasColumn('temp_grn_details', 'PurchasePrice')) {
            $query->leftJoin('temp_grn_details', 'temp_grn_details.GDID', '=', 'sale_details.GDID');
        }

        $sales = $gdids->isEmpty()
            ? collect()
            : $query
                ->whereIn('sale_details.GDID', $gdids->all())
                ->groupBy('sale_details.GDID')
                ->selectRaw("
                    sale_details.GDID,
                    SUM({$netQty}) as sale_qty,
                    SUM({$netQty} * IFNULL(sale_details.UnitePrice, 0)) as sale_amount,
                    SUM({$netQty} * ({$costSql})) as cogs,
                    MIN(CASE WHEN {$netQty} > 0 THEN sale_details.UnitePrice END) as sale_price_min,
                    MAX(CASE WHEN {$netQty} > 0 THEN sale_details.UnitePrice END) as sale_price_max
                ")
                ->get()
                ->keyBy('GDID');

        foreach ($lines as $line) {
            $sale = $sales->get($line->gdid);
            $line->sale_qty = (float) ($sale->sale_qty ?? 0);
            $line->sale_amount = round((float) ($sale->sale_amount ?? 0), 2);
            $line->cogs = round((float) ($sale->cogs ?? 0), 2);
            $line->sale_price_min = $sale && $sale->sale_price_min !== null ? (float) $sale->sale_price_min : null;
            $line->sale_price_max = $sale && $sale->sale_price_max !== null ? (float) $sale->sale_price_max : null;

            if ($line->sale_qty > $line->sold) {
                $line->sold = $line->sale_qty;
            }

            $unpricedQty = round((float) $line->sold - (float) $line->sale_qty, 4);
            $unitSale = (float) $line->unit_sale_price;
            if ($line->sale_price_min === null && $unitSale > 0) {
                $line->sale_price_min = $unitSale;
                $line->sale_price_max = $unitSale;
            }
            if ($unpricedQty > 0 && $unitSale > 0) {
                $line->sale_amount = round($line->sale_amount + ($unpricedQty * $unitSale), 2);
                $unitCost = (float) ($line->unit_cost ?? 0);
                if ($unitCost > 0) {
                    $line->cogs = round($line->cogs + ($unpricedQty * $unitCost), 2);
                }
            }
        }
    }

    protected function grnSoldCostSql(): string
    {
        $parts = [];

        if (Schema::hasColumn('grn_details', 'PurchasePrice')) {
            $parts[] = 'NULLIF(grn_details.PurchasePrice, 0)';
        }
        if (Schema::hasTable('temp_grn_details') && Schema::hasColumn('temp_grn_details', 'GDID') && Schema::hasColumn('temp_grn_details', 'PurchasePrice')) {
            $parts[] = 'NULLIF(temp_grn_details.PurchasePrice, 0)';
        }
        if (Schema::hasColumn('grn_details', 'UnitPrice')) {
            $parts[] = 'NULLIF(grn_details.UnitPrice, 0)';
        }
        if (Schema::hasColumn('sale_details', 'PurchasePrice')) {
            $parts[] = 'NULLIF(sale_details.PurchasePrice, 0)';
        }

        if (empty($parts)) {
            return '0';
        }

        return 'IFNULL(COALESCE(' . implode(', ', $parts) . '), 0)';
    }

    protected function supplierSaleReport(int $supplierId, array $productIds, ?string $fromDate, ?string $toDate): array
    {
        $netQty = '(IFNULL(sale_details.Quantity, 0) - IFNULL(sale_details.ReturnQuantity, 0))';
        $costSql = $this->grnSoldCostSql();
        $query = DB::table('sale_details')
            ->join('sale', 'sale.SaleID', '=', 'sale_details.SaleID')
            ->join('grn_details', 'grn_details.GDID', '=', 'sale_details.GDID')
            ->join('grn', 'grn.GRNID', '=', 'grn_details.GRNID')
            ->join('grn_request', 'grn_request.GRNID', '=', 'grn.grn_request_id')
            ->leftJoin('products', 'products.ProductID', '=', 'sale_details.ProductID')
            ->leftJoin('sup_cus_details', 'sup_cus_details.SCID', '=', 'grn_request.SCID')
            ->when($supplierId > 0, function ($q) use ($supplierId) {
                $q->where('grn_request.SCID', $supplierId);
            })
            ->when(count($productIds) > 0, function ($q) use ($productIds) {
                $q->whereIn('sale_details.ProductID', $productIds);
            })
            ->when($fromDate, function ($q) use ($fromDate) {
                $q->whereDate('sale.Date', '>=', $fromDate);
            })
            ->when($toDate, function ($q) use ($toDate) {
                $q->whereDate('sale.Date', '<=', $toDate);
            })
            ->when(session('store_id'), function ($q) {
                $q->where('sale.store_id', session('store_id'));
            })
            ->whereRaw($netQty . ' <> 0');

        if (Schema::hasTable('temp_grn_details') && Schema::hasColumn('temp_grn_details', 'GDID') && Schema::hasColumn('temp_grn_details', 'PurchasePrice')) {
            $query->leftJoin('temp_grn_details', 'temp_grn_details.GDID', '=', 'sale_details.GDID');
        }

        $products = (clone $query)
            ->groupBy('sale_details.ProductID', 'products.ProductName')
            ->selectRaw("
                sale_details.ProductID as product_id,
                IFNULL(products.ProductName, CONCAT('Product #', sale_details.ProductID)) as product,
                SUM({$netQty}) as sold,
                SUM({$netQty} * IFNULL(sale_details.UnitePrice, 0)) as sale_amount,
                SUM({$netQty} * ({$costSql})) as cogs
            ")
            ->orderByDesc('sale_amount')
            ->get()
            ->map(function ($row) {
                return (object) [
                    'product_id' => (int) $row->product_id,
                    'product' => $row->product,
                    'sold' => round((float) $row->sold, 2),
                    'sale_amount' => round((float) $row->sale_amount, 2),
                    'cogs' => round((float) $row->cogs, 2),
                ];
            })
            ->filter(function ($row) {
                return abs($row->sold) > 0.00001 || abs($row->sale_amount) > 0.00001 || abs($row->cogs) > 0.00001;
            })
            ->values();

        $suppliers = (clone $query)
            ->groupBy('grn_request.SCID', 'sup_cus_details.Name')
            ->selectRaw("
                IFNULL(sup_cus_details.Name, '—') as supplier,
                SUM({$netQty}) as sold,
                SUM({$netQty} * IFNULL(sale_details.UnitePrice, 0)) as sale_amount,
                SUM({$netQty} * ({$costSql})) as cogs
            ")
            ->orderByDesc('sale_amount')
            ->get()
            ->map(function ($row) {
                return (object) [
                    'supplier' => $row->supplier,
                    'sold' => round((float) $row->sold, 2),
                    'sale_amount' => round((float) $row->sale_amount, 2),
                    'cogs' => round((float) $row->cogs, 2),
                ];
            })
            ->values();

        return [
            'products' => $products,
            'suppliers' => $suppliers,
            'sale_total' => round((float) $products->sum('sale_amount'), 2),
            'cogs_total' => round((float) $products->sum('cogs'), 2),
        ];
    }

    protected function grnStatusLine($row, bool $posted): object
    {
        $received = (float) ($row->Quantity ?? 0);
        $sold = $posted ? (float) ($row->SoldQuantity ?? 0) : 0;
        $returned = $posted ? (float) ($row->TotalReturn ?? 0) : 0;
        $remaining = $posted ? (float) ($row->RemainingQuantity ?? 0) : $received;
        $product = $row->products;
        $unitSale = (float) (optional($product)->unit_sale_price ?? 0);
        if ($unitSale <= 0 && $product) {
            $packSize = (float) ($row->pack_size ?? 0);
            $packSale = (float) ($product->SalePrice ?? 0);
            $unitSale = ($packSize > 0 && $packSale > 0) ? ($packSale / $packSize) : $packSale;
        }

        if (!$posted) {
            $status = 'Pending';
        } elseif ($remaining <= 0) {
            $status = 'Sold out';
        } elseif ($sold > 0) {
            $status = 'Partial';
        } else {
            $status = 'In stock';
        }

        return (object) [
            'product_id' => (int) $row->ProductID,
            'product' => optional($row->products)->ProductName ?: ('Product #' . $row->ProductID),
            'batch' => $row->batch_no ?? '',
            'pack_size' => (float) ($row->pack_size ?? 0),
            'received' => $received,
            'sold' => $sold,
            'returned' => $returned,
            'unit_cost' => (float) ($row->UnitPrice ?? 0),
            'unit_sale_price' => round($unitSale, 2),
            'gdid' => $posted ? (int) ($row->GDID ?? 0) : 0,
            'sale_qty' => 0,
            'sale_amount' => 0,
            'cogs' => 0,
            'sale_price_min' => null,
            'sale_price_max' => null,
            'remaining' => $remaining,
            'status' => $status,
            'posted' => $posted,
        ];
    }

    private function filteredGrnRequests()
    {
        $from = request('from_date');
        $to = request('to_date');

        return GrnRequest::query()
            ->when(session('store_id'), function ($q) {
                $q->where('store_id', session('store_id'));
            })
            ->when($from, function ($q) use ($from) {
                $q->whereDate('Dated', '>=', $from);
            })
            ->when($to, function ($q) use ($to) {
                $q->whereDate('Dated', '<=', $to);
            });
    }

    public function grn_request_purchase_summary()
    {
        $row = $this->filteredGrnRequests()
            ->selectRaw('COUNT(*) as bills')
            ->selectRaw('SUM(COALESCE(TotalPurchase,0) + COALESCE(per_item_discount,0)) as amount')
            ->selectRaw('SUM(COALESCE(Discount,0)) as discount')
            ->selectRaw('SUM(COALESCE(TotalPurchase,0) - COALESCE(Discount,0)) as final_amount')
            ->first();

        return response()->json([
            'bills' => (int) ($row->bills ?? 0),
            'amount' => round((float) ($row->amount ?? 0), 2),
            'discount' => round((float) ($row->discount ?? 0), 2),
            'final_amount' => round((float) ($row->final_amount ?? 0), 2),
        ]);
    }

    public function print_grn_purchase_report()
    {
        $rows = $this->filteredGrnRequests()
            ->with(['supplier', 'store'])
            ->orderBy('Dated')
            ->orderBy('GRNID')
            ->get();

        return view('reports.print_grn_purchase_report', [
            'rows' => $rows,
            'from_date' => request('from_date'),
            'to_date' => request('to_date'),
            'bills' => $rows->count(),
            'amount' => $rows->sum(function ($row) {
                return (float) $row->TotalPurchase + (float) $row->per_item_discount;
            }),
            'discount' => $rows->sum(function ($row) {
                return (float) $row->Discount;
            }),
            'final_amount' => $rows->sum(function ($row) {
                return (float) $row->TotalPurchase - (float) $row->Discount;
            }),
        ]);
    }

    public function list_grn_request()
    {

        $data = $this->filteredGrnRequests()
            ->with(["supplier","store"])
            ->orderBy("GRNID","DESC");
        //  <a class="btn btn-sm btn-primary" href="'.route('pos.edit_purchase_bill',[$data->GRNID]).'">Edit</a>
        return DataTables::of($data)
            ->addColumn('action', function ($data) {

                $buttons = '';
                if($data->bill_status == 0){

                    $buttons= '<a  target="_blank" class="btn btn-sm btn-success" href="'.route('pos.add_bill_items',[$data->GRNID]).'">Edit</a>&nbsp;&nbsp;';
                    /*$buttons = $buttons.'<a class="btn btn-sm btn-danger">Delete</a>';*/
                    if (in_array(auth()->user()->roles->pluck('name')[0], ["Super Admin", "District Super Admin"])) {
                      $buttons = $buttons.'<a class="btn btn-sm btn-primary approve_bill" bill_id="'.$data->GRNID.'">Approve Bill</a>&nbsp;&nbsp;';
                    
                    }
                } elseif ((int) $data->bill_status === 1
                    && in_array(auth()->user()->roles->pluck('name')[0], ["Super Admin", "District Super Admin"])) {
                    // Repair button when approved GRN has fewer detail rows than the request
                    $reqCount = GrnRequestDetails::where('GRNID', $data->GRNID)->count();
                    $grnId = Grn::where('grn_request_id', $data->GRNID)->orderByDesc('GRNID')->value('GRNID');
                    $grnCount = $grnId ? GrnDetails::where('GRNID', $grnId)->count() : 0;
                    if ($reqCount > $grnCount) {
                        $buttons .= '<a class="btn btn-sm btn-warning approve_bill" bill_id="'.$data->GRNID.'" title="Request has '.$reqCount.' items, GRN has '.$grnCount.'">Fix Missing Items ('.$grnCount.'/'.$reqCount.')</a>&nbsp;&nbsp;';
                    }
                }
                $buttons = $buttons.'<a target="_blank" class="btn btn-sm btn-info" href="'.route('pos.grn_request_status', [$data->GRNID]).'">GRN Status</a>&nbsp;&nbsp;';
                $buttons = $buttons.'<a target="_blank" class="btn btn-sm btn-success" href="'.route('pos.print_purchase_request',[$data->SCID, $data->GRNID]).'">Print</a>';
                return $buttons;
            })
            ->addColumn('TotalPurchase', function ($data) {

                return (($data->TotalPurchase) + ($data->per_item_discount));
            })
            ->addColumn('bill_c_status', function ($data) {

                return ($data->bill_status == 0) ? "Pending" : "Approved";
            })
            ->addColumn('bill_source', function ($data) {
                if (!empty($data->purchase_request_id)) {
                    return '<span class="badge bg-info">Purchase Request #' . $data->purchase_request_id . '</span>';
                }

                return '<span class="badge bg-secondary">GRN Request</span>';
            })
            ->addColumn('final_bill', function ($data) {

                return (($data->TotalPurchase) - ($data->Discount));
            })
            ->rawColumns(['bill_c_status', 'bill_source', 'action']) // Allow raw HTML for action buttons
            ->make(true);
    }

    public function approve_grn_bill()
    {
        $requestId = (int) request()->id;

        try {
            $result = DB::transaction(function () use ($requestId) {
                // Lock request row so double-click / parallel approve cannot create 2 GRNs
                $grnRequest = GrnRequest::where('GRNID', $requestId)->lockForUpdate()->first();
                if (!$grnRequest) {
                    throw new \RuntimeException('GRN request not found.');
                }

                // Unique by request detail GDID (code-level; no DB constraint)
                $requestDetails = GrnRequestDetails::where('GRNID', $requestId)
                    ->orderBy('GDID')
                    ->get()
                    ->unique('GDID')
                    ->values();

                if ($requestDetails->isEmpty()) {
                    throw new \RuntimeException('No items found in this GRN request.');
                }

                $expected = $requestDetails->count();
                $wasApproved = (int) $grnRequest->bill_status === 1;
                $existingGrn = Grn::where('grn_request_id', $requestId)->orderByDesc('GRNID')->lockForUpdate()->first();

                // Case A: GRN already exists → sync missing lines only (never duplicate)
                if ($existingGrn) {
                    $grnId = (int) $existingGrn->GRNID;
                    $added = $this->syncMissingRequestDetailsToGrn($requestDetails, $grnId);
                    $this->assertGrnDetailsComplete($requestDetails, $grnId);

                    if (!$wasApproved) {
                        GrnRequest::where('GRNID', $requestId)->update(['bill_status' => 1]);
                    }

                    return [
                        'mode' => $wasApproved ? 'repair' : 'resume',
                        'grn_id' => $grnId,
                        'expected' => $expected,
                        'added' => $added,
                        'run_finance' => !$wasApproved,
                    ];
                }

                // Case B: first approve → create GRN once, copy ALL request lines exactly once
                $payload = $grnRequest->toArray();
                unset($payload['GRNID'], $payload['bill_json_form'], $payload['bill_status'], $payload['id']);
                $grnColumns = Schema::getColumnListing('grn');
                $payload = array_intersect_key($payload, array_flip($grnColumns));
                $payload['grn_request_id'] = $requestId;

                $grn = Grn::create($payload);
                $grnId = (int) $grn->GRNID;

                $inserted = $this->copyRequestDetailsToGrn($requestDetails, $grnId, true);
                if ($inserted !== $expected) {
                    throw new \RuntimeException("GRN details incomplete: saved {$inserted} of {$expected} request items.");
                }
                $this->assertGrnDetailsComplete($requestDetails, $grnId);

                GrnRequest::where('GRNID', $requestId)->update(['bill_status' => 1]);

                return [
                    'mode' => 'approve',
                    'grn_id' => $grnId,
                    'expected' => $expected,
                    'added' => $inserted,
                    'run_finance' => true,
                ];
            });

            if (!empty($result['run_finance'])) {
                $this->createPharmacyPurchaseFinanceForRequest($requestId);
            }

            if ($result['mode'] === 'approve') {
                $message = 'Bill approved. All ' . $result['expected'] . ' item(s) saved to GRN #' . $result['grn_id'] . '.';
            } elseif ($result['mode'] === 'resume') {
                $message = 'Approval completed. Synced ' . $result['added'] . ' missing item(s). Total ' . $result['expected'] . ' in GRN #' . $result['grn_id'] . '.';
            } else {
                $message = $result['added'] > 0
                    ? 'Synced ' . $result['added'] . ' missing item(s). Total now ' . $result['expected'] . ' in GRN #' . $result['grn_id'] . '.'
                    : 'Already approved. All ' . $result['expected'] . ' request item(s) are already in GRN details (no duplicates).';
            }

            return response()->json(['status' => true, 'message' => $message]);
        } catch (\Throwable $e) {
            return response()->json([
                'status' => false,
                'message' => 'Approve failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Create finance voucher for pharmacy purchase (first approve / resumed approve only).
     */
    protected function createPharmacyPurchaseFinanceForRequest(int $requestId): void
    {
        $grn = GrnRequest::with('supplier')->where('GRNID', $requestId)->first();
        if (!$grn) {
            return;
        }

        $voucher = generateVoucherNumber('pharmacy_purchase', auth()->user()->id);
        $voucherModel = FinanceVoucher::create([
            'voucher_number' => $voucher,
            'user_id' => auth()->user()->id,
            'voucher_type' => 'pharmacy_purchase',
            'voucher_date' => date('Y-m-d'),
            'total_amount' => $grn['TotalPurchase'],
            'remarks' => 'Grn approved by  ' . auth()->user()->name,
            'created_by' => auth()->user()->id,
            'approved_by' => auth()->user()->id,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);

        $amount = ($grn['TotalPurchase']);
        $remarks = 'Pharmacy product purchased from supplier. grn_request approved by ' . auth()->user()->name;

        make_entry($voucherModel->id, financeHeadId('pharmacy_purchase'), $amount, 0, 'grn', $grn->GRNID, $grn->CreatedBy, $remarks);
        if (!empty($grn->supplier->finance_head_id)) {
            make_entry($voucherModel->id, $grn->supplier->finance_head_id, 0, $amount, 'grn', $grn->GRNID, $grn->CreatedBy, $remarks);
        }
    }

    /**
     * Copy request detail rows into grn_details.
     * - Strips id/GDID (avoids id collisions)
     * - Skips duplicate keys already present in target GRN (code-level)
     * - $strictAll=true means this is a fresh GRN: every request line must insert
     */
    protected function copyRequestDetailsToGrn($requestDetails, int $grnId, bool $strictAll = false): int
    {
        $detailColumns = Schema::getColumnListing('grn_details');
        $skip = ['GDID', 'id'];
        $inserted = 0;
        $seenInThisRun = [];

        $existingKeys = [];
        if (!$strictAll) {
            foreach (GrnDetails::where('GRNID', $grnId)->get(['ProductID', 'Quantity', 'UnitPrice', 'batch_no']) as $ex) {
                $key = $this->grnDetailMatchKey($ex->ProductID, $ex->Quantity, $ex->UnitPrice, $ex->batch_no);
                $existingKeys[$key] = ($existingKeys[$key] ?? 0) + 1;
            }
        }

        SyncQueueService::suspend();
        try {
            foreach ($requestDetails as $detail) {
                $row = is_array($detail) ? $detail : $detail->toArray();
                $sourceGdid = $row['GDID'] ?? null;

                // Same request detail must never insert twice in one run
                if ($sourceGdid !== null) {
                    $sourceKey = 'src:' . $sourceGdid;
                    if (isset($seenInThisRun[$sourceKey])) {
                        continue;
                    }
                    $seenInThisRun[$sourceKey] = true;
                }

                $matchKey = $this->grnDetailMatchKey(
                    $row['ProductID'] ?? null,
                    $row['Quantity'] ?? null,
                    $row['UnitPrice'] ?? null,
                    $row['batch_no'] ?? null
                );

                // Code-level duplicate guard against rows already in this GRN
                if (!$strictAll && ($existingKeys[$matchKey] ?? 0) > 0) {
                    $existingKeys[$matchKey]--;
                    continue;
                }

                foreach ($skip as $col) {
                    unset($row[$col]);
                }
                $row = array_intersect_key($row, array_flip($detailColumns));
                $row['GRNID'] = $grnId;

                if (!isset($row['RemainingQuantity']) || $row['RemainingQuantity'] === null || $row['RemainingQuantity'] === '') {
                    $row['RemainingQuantity'] = $row['Quantity'] ?? 0;
                }
                if (!isset($row['SoldQuantity']) || $row['SoldQuantity'] === null || $row['SoldQuantity'] === '') {
                    $row['SoldQuantity'] = 0;
                }
                if (!isset($row['ProductStatus']) || $row['ProductStatus'] === null || $row['ProductStatus'] === '') {
                    $row['ProductStatus'] = 1;
                }
                if (empty($row['ProductID'])) {
                    throw new \RuntimeException('Cannot approve: a request detail has empty ProductID (GDID ' . ($sourceGdid ?? '?') . ').');
                }

                GrnDetails::create($row);
                $inserted++;
            }
        } finally {
            SyncQueueService::resume();
        }

        return $inserted;
    }

    /**
     * Add only missing request lines into an existing GRN (no duplicates).
     */
    protected function syncMissingRequestDetailsToGrn($requestDetails, int $grnId): int
    {
        return $this->copyRequestDetailsToGrn($requestDetails, $grnId, false);
    }

    /**
     * Ensure every request line is represented in grn_details (by match key counts).
     * Throws if any request item is still missing. Does not use DB constraints.
     */
    protected function assertGrnDetailsComplete($requestDetails, int $grnId): void
    {
        $existing = GrnDetails::where('GRNID', $grnId)->get(['ProductID', 'Quantity', 'UnitPrice', 'batch_no']);
        $pool = [];
        foreach ($existing as $ex) {
            $key = $this->grnDetailMatchKey($ex->ProductID, $ex->Quantity, $ex->UnitPrice, $ex->batch_no);
            $pool[$key] = ($pool[$key] ?? 0) + 1;
        }

        $missing = 0;
        foreach ($requestDetails as $detail) {
            $row = is_array($detail) ? (object) $detail : $detail;
            $key = $this->grnDetailMatchKey($row->ProductID ?? null, $row->Quantity ?? null, $row->UnitPrice ?? null, $row->batch_no ?? null);
            if (($pool[$key] ?? 0) > 0) {
                $pool[$key]--;
                continue;
            }
            $missing++;
        }

        if ($missing > 0) {
            throw new \RuntimeException("GRN details still incomplete: {$missing} request item(s) missing after sync.");
        }
    }

    protected function grnDetailMatchKey($productId, $qty, $unitPrice, $batchNo): string
    {
        return implode('|', [
            (string) $productId,
            (string) ((float) $qty),
            (string) round((float) $unitPrice, 4),
            trim((string) ($batchNo ?? '')),
        ]);
    }

    public function product_purchase_details($productID)
    {
        $product = Product::where('ProductID', $productID)->first(['ProductID', 'ProductName']);

        $baseQuery = DB::table('grn_details')
            ->where('grn_details.ProductID', $productID)
            ->leftJoin('grn', 'grn.GRNID', '=', 'grn_details.GRNID')
            ->leftJoin('sup_cus_details', 'sup_cus_details.SCID', '=', 'grn.SCID');

        $totals = (clone $baseQuery)->selectRaw(
            'SUM(grn_details.RemainingQuantity) as available_qty,
             SUM(grn_details.RemainingQuantity * grn_details.UnitPrice) as line_total_sum'
        )->first();

        $data['data'] = (clone $baseQuery)
            ->select([
                'grn.InvoiceNo',
                'grn.Dated',
                'grn.SCID',
                'grn.grn_request_id',
                'sup_cus_details.Name as SupplierName',
                'grn_details.ProductID',
                'grn_details.Quantity',
                'grn_details.RemainingQuantity',
                'grn_details.UnitPrice',
                'grn_details.pack_price',
                'grn_details.pack_size',
            ])
            ->orderBy('grn.Dated', 'DESC')
            ->paginate(100)
            ->withQueryString();
        $data['product'] = $product;
        $data['product_stock_value'] = $this->total_product_price($productID);
        $data['available_qty'] = (float) ($totals->available_qty ?? 0);
        $data['line_total_sum'] = (float) ($totals->line_total_sum ?? 0);

        return view('warehouse.product_purchase_details', $data);
    }

    public function print_pharmacy_audit_form()
    {
        /*$datas = Product::orderBy("ProductName", "ASC")->where("IsActive",1)->get();
        foreach ($datas as $key => $cert){
            $cert->newAvaliableQty = GrnDetails::where(["ProductID"=> $cert->ProductID])->sum('RemainingQuantity');
            $this->total_product_purchase_price($cert->ProductID);
            $this->total_product_price($cert->ProductID);
            Product::where(["ProductID"=>$cert->ProductID])->update(["avaliable_quantity"=>$cert->newAvaliableQty]);
        }*/

        $data['data'] = Product::with(["generic_name"])->orderBy('avaliable_quantity',"desc")->where("IsActive",1)->get();
        return view("PatientReports.print_audit_form", $data);


    }



    public function pharmacy_audit()
    {
        $data['is_active_audit'] = GrnAudit::where(["status"=>0])->exists();

        $data['users'] = Users::whereHas('roles', function ($query) {
            $query->where('name', 'Pharmacy User')->orWhere('name',"Super Admin");
        })->get();

        return view("warehouse.pharmacy_audit", $data);
    }

    public function list_audit()
    {
        $res = GrnAudit::with("users")->orderBy("id","desc");
        $lastApprovedId = GrnAudit::where('status', 1)->orderByDesc('id')->value('id');

        return DataTables::of($res)
            ->addColumn('actions', function ($cert) use ($lastApprovedId) {
                $html = '';
                $isSuper = in_array(auth()->user()->roles->pluck('name')[0], ["Super Admin", "District Super Admin"]);

                if ($isSuper && $cert->status == 0) {
                    $html .= ' <a  href="'.route('pos.start_pharmacy_audit',[$cert->id]).'" class="btn btn-primary " data-id="' . $cert->id . '">Add Items</a>';
                    $html .= ' <a href="javascript:void(0)" class="btn btn-success approve_audit_btn" data-id="' . $cert->id . '" data-href="'.route('pos.approve_close_audit',[$cert->id]).'?type=calculate_stock">Approve</a>';
                } else {
                    if ($cert->status == 0) {
                        $html .= ' <a href="'.route('pos.start_pharmacy_audit',[$cert->id]).'" class="btn btn-primary " data-id="' . $cert->id . '">Add Item</a>';
                    } else {
                        $html .= ' <a href="'.route('pos.start_pharmacy_audit',[$cert->id]).'" class="btn btn-warning " data-id="' . $cert->id . '">View</a>';
                    }
                }

                // Undo only for the latest approved audit that still has active stock logs
                if ($isSuper && (int) $cert->status === 1 && (int) $cert->id === (int) $lastApprovedId) {
                    $canUndo = GrnAuditStockLog::where('audit_id', $cert->id)->whereNull('undone_at')->exists();
                    if ($canUndo) {
                        $html .= ' <a href="javascript:void(0)" class="btn btn-danger undo_audit_btn" data-id="' . $cert->id . '" data-href="'.route('pos.undo_pharmacy_audit',[$cert->id]).'">Undo</a>';
                    }
                }

                return $html;
            })

            ->rawColumns(["customType", "actions"])
            ->make(true);
    }

    public function store_audit()
    {
        $data = request()->except(["id","_token"]);
        if(request()->id == 0){
            $data['audit_no'] = $this->generateAuditNumber();
        }

        //GrnAudit::where(["status"=>0])->update(["status"=>1]);
        GrnAudit::updateOrCreate(
            ["id" => request()->id],
            $data
        );
        return ["status" => true, "message" => "Record saved successfully"];
    }

    public function start_pharmacy_audit($id)
    {
        /*if(isset($_GET['type'])){

            $datas = Product::orderBy("ProductName", "ASC")->where("IsActive",1)->get();
            foreach ($datas as $key => $cert){
                $cert->newAvaliableQty = GrnDetails::where(["ProductID"=> $cert->ProductID])->sum('RemainingQuantity');
                $this->total_product_purchase_price($cert->ProductID);
                $this->total_product_price($cert->ProductID);
                Product::where(["ProductID"=>$cert->ProductID])->update(["avaliable_quantity"=>$cert->newAvaliableQty]);
            }
        }*/
        $data['audit_id'] = $id;
        $data['audit'] = GrnAudit::where("id",$id)->first();

        // For open audits, refresh each row's available qty from live inventory
        // so Available Quantity always matches current stock at view/add time.
        if ($data['audit'] && (int) $data['audit']->status === 0) {
            $this->refreshOpenAuditLiveQuantities($id);
        }

        $data['items'] = GrnAuditDetails::with(['product.generic_name'])
            ->where('grn_audit_details.audit_id', $id)
            ->leftJoin('products', 'products.ProductID', '=', 'grn_audit_details.product_id')
            ->orderByRaw('UPPER(TRIM(COALESCE(products.ProductName, "")))')
            ->select('grn_audit_details.*')
            ->get();
        $product_ids = $data['items']->pluck("product_id");

        // Top 500 sold products first (not full catalog)
        $soldSub = DB::table('sale_details')
            ->select('ProductID', DB::raw('SUM(Quantity - COALESCE(ReturnQuantity, 0)) as sold_qty'))
            ->groupBy('ProductID');

        $data['data'] = Product::query()
            ->with(['generic_name'])
            ->leftJoinSub($soldSub, 'sales', function ($join) {
                $join->on('products.ProductID', '=', 'sales.ProductID');
            })
            ->where('products.IsActive', 1)
            ->when($product_ids->isNotEmpty(), function ($q) use ($product_ids) {
                $q->whereNotIn('products.ProductID', $product_ids);
            })
            ->orderByDesc(DB::raw('COALESCE(sales.sold_qty, 0)'))
            ->orderByDesc('products.avaliable_quantity')
            ->select('products.*')
            ->limit(500)
            ->get();

        return view("warehouse.start_pharmacy_audit", $data);
    }

    public function search_pharmacy_audit_products(Request $request)
    {
        $term = trim((string) $request->get('q', ''));
        $auditId = $request->get('audit_id');

        if ($term === '') {
            return response()->json(['results' => []]);
        }

        $excludeIds = GrnAuditDetails::where('audit_id', $auditId)->pluck('product_id');

        $results = Product::query()
            ->with(['generic_name'])
            ->where('IsActive', 1)
            ->when($excludeIds->isNotEmpty(), function ($q) use ($excludeIds) {
                $q->whereNotIn('ProductID', $excludeIds);
            })
            ->where(function ($q) use ($term) {
                $q->where('ProductName', 'like', '%' . $term . '%')
                    ->orWhereHas('generic_name', function ($gq) use ($term) {
                        $gq->where('name', 'like', '%' . $term . '%');
                    });
            })
            ->orderBy('ProductName')
            ->limit(50)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->ProductID,
                    'text' => $product->ProductName . ' - ' . ($product->generic_name->name ?? ''),
                ];
            })
            ->values();

        return response()->json(['results' => $results]);
    }

    public function update_audit()
    {
        $id = request()->id;
        $detail = GrnAuditDetails::where('id', $id)->first();
        $wantsJson = request()->ajax() || request()->wantsJson();

        if (!$detail) {
            if ($wantsJson) {
                return response()->json(['status' => false, 'message' => 'Audit line not found.'], 404);
            }
            return redirect()->back()->with('error', 'Audit line not found.');
        }

        $phyQty = (float) request()->phy_avaliable_quantity;
        $audit = GrnAudit::where('id', $detail->audit_id)->first();
        $isOpen = $audit && (int) $audit->status === 0;

        if ($isOpen) {
            $storeId = $this->resolveProductStoreId($detail->product_id, $detail->store_id);
            $availableQty = $this->getLiveInventoryQuantity($detail->product_id, $storeId);
        } else {
            // Approved audit keeps the stored system qty. Only the physical count changes.
            $storeId = $detail->store_id;
            $availableQty = (float) $detail->avaliable_quantity;
        }

        $difference = $phyQty - $availableQty;

        GrnAuditDetails::where('id', $detail->id)->update([
            'phy_avaliable_quantity' => $phyQty,
            'avaliable_quantity' => $availableQty,
            'diffrence' => $difference,
            'store_id' => $storeId,
        ]);

        if ($wantsJson) {
            return response()->json([
                'status' => true,
                'id' => (int) $detail->id,
                'phy_avaliable_quantity' => $phyQty,
                'avaliable_quantity' => $availableQty,
                'diffrence' => $difference,
            ]);
        }

        return redirect()->back();
    }

    public function add_product_to_audit()
    {
        $productId = request()->product_id;
        $auditId = request()->audit_id;
        $phyQty = (float) request()->phy_avaliable_quantity;

        if (empty($productId) || empty($auditId)) {
            return redirect()->back()->with('error', 'Product and audit are required.');
        }

        $exist = GrnAuditDetails::where([
            "audit_id" => $auditId,
            "product_id" => $productId,
        ])->exists();

        if ($exist) {
            return redirect()->back()->with('error', 'Product already added in this audit.');
        }

        $storeId = $this->resolveProductStoreId($productId);
        // Runtime actual inventory qty at the moment of add
        $liveQty = $this->getLiveInventoryQuantity($productId, $storeId);

        $data = request()->except(["id", "_token"]);
        $data['avaliable_quantity'] = $liveQty;
        $data['diffrence'] = $phyQty - $liveQty;
        $data['store_id'] = $storeId;

        GrnAuditDetails::create($data);

        return redirect()->back()->with('success', 'Product added with live available quantity: ' . $liveQty);
    }

    /**
     * Add every product that is missing from this audit and still has stock.
     * Physical qty is 0 so the line is on the audit and can be counted.
     * Does not change live GRN stock.
     */
    public function import_missing_products_to_audit($auditId)
    {
        $result = $this->insertMissingStockProductsIntoAudit((int) $auditId);

        return redirect()
            ->route('pos.start_pharmacy_audit', [$auditId])
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function insertMissingStockProductsIntoAudit(int $auditId): array
    {
        $audit = GrnAudit::where('id', $auditId)->first();
        if (!$audit) {
            return ['ok' => false, 'message' => 'Audit not found.', 'added' => 0];
        }

        $missing = app(InventoryAuditService::class)->buildMissingAuditProducts($auditId, 'gt_zero');
        if (empty($missing['ok'])) {
            return ['ok' => false, 'message' => $missing['message'] ?? 'Could not load missing products.', 'added' => 0];
        }

        $rows = collect($missing['rows'] ?? []);
        if ($rows->isEmpty()) {
            return ['ok' => true, 'message' => 'No missing products with quantity greater than 0.', 'added' => 0];
        }

        $existing = GrnAuditDetails::where('audit_id', $auditId)
            ->pluck('product_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->flip();

        $productIds = $rows->pluck('product_id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->filter()
            ->unique()
            ->values();

        $productStores = Product::whereIn('ProductID', $productIds->all())
            ->pluck('store_id', 'ProductID');

        $stockStores = DB::table('grn_details')
            ->select(
                'ProductID',
                'store_id',
                DB::raw('SUM(CASE WHEN RemainingQuantity > 0 THEN RemainingQuantity ELSE 0 END) as qty')
            )
            ->whereIn('ProductID', $productIds->all())
            ->groupBy('ProductID', 'store_id')
            ->get()
            ->groupBy('ProductID');

        $inserts = [];
        $seen = [];
        foreach ($rows as $row) {
            $productId = (int) $row->product_id;
            $available = (float) $row->available_qty;
            if ($productId <= 0 || $available <= 0 || isset($existing[$productId]) || isset($seen[$productId])) {
                continue;
            }
            $seen[$productId] = true;

            $storeId = $this->storeIdForMissingAuditProduct(
                $productId,
                $productStores,
                $stockStores,
                $audit->store_id
            );

            $inserts[] = [
                'store_id' => $storeId,
                'audit_id' => $auditId,
                'product_id' => $productId,
                'phy_avaliable_quantity' => 0,
                'avaliable_quantity' => $available,
                'diffrence' => round(0 - $available, 2),
                'is_sync' => 0,
            ];
        }

        foreach (array_chunk($inserts, 200) as $chunk) {
            GrnAuditDetails::insert($chunk);
        }

        $added = count($inserts);

        return [
            'ok' => true,
            'added' => $added,
            'message' => $added . ' products added to this audit with physical quantity 0. System quantity is current stock. Live stock was not changed.',
        ];
    }

    protected function storeIdForMissingAuditProduct($productId, $productStores, $stockStores, $auditStoreId): int
    {
        $lots = $stockStores->get($productId);
        if ($lots && $lots->count()) {
            $best = $lots->sortByDesc(function ($lot) {
                return (float) $lot->qty;
            })->first();
            if ($best && !empty($best->store_id) && (float) $best->qty > 0) {
                return (int) $best->store_id;
            }
        }

        $productStore = $productStores[$productId] ?? null;
        if (!empty($productStore)) {
            return (int) $productStore;
        }

        return (int) ($auditStoreId ?: 1);
    }

    /**
     * Refresh open-audit detail rows with current inventory quantities.
     */
    protected function refreshOpenAuditLiveQuantities($auditId): void
    {
        $items = GrnAuditDetails::where('audit_id', $auditId)->get();
        foreach ($items as $item) {
            if (empty($item->product_id)) {
                continue;
            }

            $storeId = $this->resolveProductStoreId($item->product_id, $item->store_id);
            $liveQty = $this->getLiveInventoryQuantity($item->product_id, $storeId);
            $phyQty = (float) $item->phy_avaliable_quantity;
            $diff = $phyQty - $liveQty;

            // Only write when values changed to keep updates light
            if (
                (float) $item->avaliable_quantity !== $liveQty
                || (float) $item->diffrence !== $diff
                || (string) $item->store_id !== (string) $storeId
            ) {
                GrnAuditDetails::where('id', $item->id)->update([
                    'avaliable_quantity' => $liveQty,
                    'diffrence' => $diff,
                    'store_id' => $storeId,
                ]);
            }
        }
    }

    /**
     * Resolve the store that actually holds the product stock.
     * Prefer product.store_id, then GRN stock store, then session/fallback.
     */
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

        if (!empty($fallbackStoreId)) {
            return $fallbackStoreId;
        }

        return session('store_id') ?? null;
    }

    /**
     * Live inventory qty from GRN remaining stock (and sync product.avaliable_quantity).
     * If a store filter returns 0 but stock exists elsewhere, fall back to all stores.
     */
    protected function getLiveInventoryQuantity($productId, $storeId = null): float
    {
        if ($storeId === null || $storeId === '') {
            $storeId = $this->resolveProductStoreId($productId);
        }

        $qty = (float) $this->avaliableQuantity($productId, $storeId);

        // Safety: if store filter hid stock, use total remaining across stores
        if ($qty <= 0) {
            $allQty = (float) GrnDetails::where('ProductID', $productId)->sum('RemainingQuantity');
            if ($allQty > 0) {
                Product::where('ProductID', $productId)->update(['avaliable_quantity' => $allQty]);
                return $allQty;
            }
        }

        return $qty;
    }

    public function approve_close_audit($id)
    {
        $audit = GrnAudit::where("id", $id)->first();
        if (!$audit) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Audit not found.');
        }

        if ((int) $audit->status === 1) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'This audit is already approved. Stock was not adjusted again.');
        }

        $items = GrnAuditDetails::with(['product'])->where(["audit_id" => $id])
            ->orderBy("id", "desc")
            ->get();

        $processedProducts = [];
        $storeId = session('store_id') ?? null;

        DB::beginTransaction();
        try {
            // Fresh logs for this approve cycle
            GrnAuditStockLog::where('audit_id', $id)->delete();

            foreach ($items as $item) {
                $productId = $item->product_id;
                $auditId = $item->audit_id;
                $targetQty = (float) $item->phy_avaliable_quantity;

                if (empty($productId)) {
                    continue;
                }

                // Same product must not be adjusted twice in one audit
                if (isset($processedProducts[$productId])) {
                    continue;
                }

                $product = Product::where(["ProductID" => $productId])->first();
                if (!$product) {
                    continue;
                }

                $productStoreId = $this->resolveProductStoreId($productId, $storeId ?: ($product->store_id ?? null));

                // Live system qty from GRN lots (source of truth)
                $currentQty = (float) $this->getLiveInventoryQuantity($productId, $productStoreId);

                $diffrence = $targetQty - $currentQty;
                $beforeProductQty = $currentQty;

                // Freeze audit history: system qty BEFORE stock adjust + deficiency.
                // Do NOT overwrite these with post-approve qty — View must show deficiency.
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

                if ($diffrence < 0) {
                    $alreadyConsumed = ProductConsumption::where([
                        "product_id" => $productId,
                        "audit_id" => $auditId,
                    ])->exists();

                    if ($alreadyConsumed) {
                        $this->avaliableQuantity($productId, $productStoreId);
                        $processedProducts[$productId] = true;
                        continue;
                    }

                    $soldQuantity = abs($diffrence);
                    $adjustedQty = 0;
                    $grnLots = GrnDetails::where([
                        "ProductID" => $productId,
                        "ProductStatus" => 1,
                    ])
                        ->when($productStoreId, function ($q) use ($productStoreId) {
                            $q->where('store_id', $productStoreId);
                        })
                        ->where('RemainingQuantity', '>', 0)
                        ->orderBy('GDID', 'asc')
                        ->get();

                    foreach ($grnLots as $lot) {
                        if ($soldQuantity <= 0) {
                            break;
                        }

                        $lotRemaining = (float) $lot->RemainingQuantity;
                        if ($lotRemaining <= 0) {
                            continue;
                        }

                        $beforeSold = (float) $lot->SoldQuantity;
                        $beforeStatus = (int) $lot->ProductStatus;

                        if ($soldQuantity <= $lotRemaining) {
                            $deduct = $soldQuantity;
                            $remainingQuantity = $lotRemaining - $deduct;
                            $afterSold = $beforeSold + $deduct;
                            $afterStatus = $remainingQuantity == 0 ? 0 : 1;

                            GrnDetails::where(["GDID" => $lot->GDID])->update([
                                'RemainingQuantity' => $remainingQuantity,
                                'SoldQuantity' => $afterSold,
                                'ProductStatus' => $afterStatus,
                            ]);

                            $this->logAuditStockChange([
                                'audit_id' => $auditId,
                                'product_id' => $productId,
                                'store_id' => $productStoreId,
                                'gdid' => $lot->GDID,
                                'action_type' => 'reduce',
                                'quantity_changed' => $deduct,
                                'before_remaining' => $lotRemaining,
                                'after_remaining' => $remainingQuantity,
                                'before_sold' => $beforeSold,
                                'after_sold' => $afterSold,
                                'before_status' => $beforeStatus,
                                'after_status' => $afterStatus,
                                'is_new_lot' => 0,
                                'before_product_qty' => $beforeProductQty,
                            ]);

                            $adjustedQty += $deduct;
                            $soldQuantity = 0;
                        } else {
                            $deduct = $lotRemaining;
                            $afterSold = $beforeSold + $deduct;

                            GrnDetails::where(['GDID' => $lot->GDID])->update([
                                'RemainingQuantity' => 0,
                                'SoldQuantity' => $afterSold,
                                'ProductStatus' => 0,
                            ]);

                            $this->logAuditStockChange([
                                'audit_id' => $auditId,
                                'product_id' => $productId,
                                'store_id' => $productStoreId,
                                'gdid' => $lot->GDID,
                                'action_type' => 'reduce',
                                'quantity_changed' => $deduct,
                                'before_remaining' => $lotRemaining,
                                'after_remaining' => 0,
                                'before_sold' => $beforeSold,
                                'after_sold' => $afterSold,
                                'before_status' => $beforeStatus,
                                'after_status' => 0,
                                'is_new_lot' => 0,
                                'before_product_qty' => $beforeProductQty,
                            ]);

                            $soldQuantity = $soldQuantity - $deduct;
                            $adjustedQty += $deduct;
                        }
                    }

                    // Audit trail only — does NOT reduce stock again in avaliableQuantity()
                    if ($adjustedQty > 0) {
                        ProductConsumption::create([
                            "product_id" => $productId,
                            "quantity" => $adjustedQty,
                            "audit_id" => $auditId,
                            "store_id" => $productStoreId,
                            "created_by" => auth()->user()->id,
                            "created_at" => date("Y-m-d H:i:s"),
                        ]);
                    }
                } else {
                    $batchNo = "audit_adjustment|" . $auditId;
                    $alreadyAdjusted = GrnDetails::where([
                        "ProductID" => $productId,
                        "batch_no" => $batchNo,
                    ])->exists();

                    if ($alreadyAdjusted) {
                        $this->avaliableQuantity($productId, $productStoreId);
                        $processedProducts[$productId] = true;
                        continue;
                    }

                    $newLot = GrnDetails::create([
                        "ProductID" => $productId,
                        "GRNID" => 0,
                        "store_id" => $productStoreId,
                        "batch_no" => $batchNo,
                        "Quantity" => $diffrence,
                        "UnitPrice" => 0,
                        "discount" => 0,
                        "pack_price" => $product->pack_price,
                        "pack_size" => $product->pack_size,
                        "taxPercentage" => 0,
                        "RemainingQuantity" => $diffrence,
                        "SoldQuantity" => 0,
                        "ProductStatus" => 1,
                    ]);

                    $this->logAuditStockChange([
                        'audit_id' => $auditId,
                        'product_id' => $productId,
                        'store_id' => $productStoreId,
                        'gdid' => $newLot->GDID,
                        'action_type' => 'increase',
                        'quantity_changed' => $diffrence,
                        'before_remaining' => 0,
                        'after_remaining' => $diffrence,
                        'before_sold' => 0,
                        'after_sold' => 0,
                        'before_status' => 0,
                        'after_status' => 1,
                        'is_new_lot' => 1,
                        'before_product_qty' => $beforeProductQty,
                    ]);
                }

                // Sync product master qty to match GRN after adjustment.
                // Keep grn_audit_details.avaliable_quantity / diffrence as the
                // pre-approve history (already saved above) so View shows deficiency.
                $finalQty = $this->avaliableQuantity($productId, $productStoreId);

                GrnAuditStockLog::where('audit_id', $auditId)
                    ->where('product_id', $productId)
                    ->whereNull('undone_at')
                    ->whereNull('after_product_qty')
                    ->update(['after_product_qty' => $finalQty]);

                $processedProducts[$productId] = true;
            }

            GrnAudit::where("id", $id)->update([
                "status" => 1,
                "approve_by" => auth()->user()->id,
                "aprove_date" => date("Y-m-d H:i:s"),
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Approve failed: ' . $e->getMessage());
        }

        // Non-blocking: capture qty+value snapshot / alerts for inventory audit reports
        $snapshotMsg = '';
        try {
            $capture = app(\App\Http\Controllers\Admin\InventoryAuditController::class)->captureApprovedAudit((int) $id);
            if (!empty($capture['message'])) {
                $snapshotMsg = ' ' . $capture['message'];
            }
        } catch (\Throwable $e) {
            $snapshotMsg = ' (Inventory snapshot skipped: ' . $e->getMessage() . ')';
        }

        return redirect()->route('pos.pharmacy_audit')->with('success', 'Audit approved and stock adjusted successfully.' . $snapshotMsg);
    }

    /**
     * Undo stock changes of the latest approved audit and restore previous lot state.
     */
    public function undo_pharmacy_audit($id)
    {
        $audit = GrnAudit::where("id", $id)->first();
        if (!$audit) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Audit not found.');
        }

        if ((int) $audit->status !== 1) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Only an approved audit can be undone.');
        }

        $lastApprovedId = GrnAudit::where('status', 1)->orderByDesc('id')->value('id');
        if ((int) $lastApprovedId !== (int) $id) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Only the last approved audit can be undone.');
        }

        $logs = GrnAuditStockLog::where('audit_id', $id)
            ->whereNull('undone_at')
            ->orderByDesc('id')
            ->get();

        if ($logs->isEmpty()) {
            return redirect()->route('pos.pharmacy_audit')->with('error', 'No undo logs found for this audit. Older audits approved before tracking cannot be undone.');
        }

        DB::beginTransaction();
        try {
            $touchedProducts = [];

            foreach ($logs as $log) {
                if ((int) $log->is_new_lot === 1 && $log->gdid) {
                    // Remove the lot created by this audit
                    GrnDetails::where('GDID', $log->gdid)->delete();
                } elseif ($log->gdid) {
                    // Restore previous lot values
                    $lot = GrnDetails::where('GDID', $log->gdid)->first();
                    if ($lot) {
                        GrnDetails::where('GDID', $log->gdid)->update([
                            'RemainingQuantity' => $log->before_remaining,
                            'SoldQuantity' => $log->before_sold,
                            'ProductStatus' => $log->before_status,
                        ]);
                    }
                }

                $touchedProducts[$log->product_id] = $log->store_id;
                $log->undone_at = date('Y-m-d H:i:s');
                $log->undone_by = auth()->user()->id;
                $log->save();
            }

            // Remove consumption rows created by this audit
            ProductConsumption::where('audit_id', $id)->delete();

            // Recalculate product available qty
            foreach ($touchedProducts as $productId => $storeId) {
                $this->avaliableQuantity($productId, $storeId);
            }

            // Re-open audit so it can be corrected and approved again
            GrnAudit::where('id', $id)->update([
                'status' => 0,
                'approve_by' => null,
                'aprove_date' => null,
            ]);

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->route('pos.pharmacy_audit')->with('error', 'Undo failed: ' . $e->getMessage());
        }

        try {
            app(\App\Http\Controllers\Admin\InventoryAuditController::class)->clearAuditCapture((int) $id);
        } catch (\Throwable $e) {
            // ignore — undo stock already succeeded
        }

        return redirect()->route('pos.pharmacy_audit')->with('success', 'Audit undone. Stock restored to previous state.');
    }

    protected function logAuditStockChange(array $data): void
    {
        GrnAuditStockLog::create([
            'audit_id' => $data['audit_id'],
            'product_id' => $data['product_id'],
            'store_id' => $data['store_id'] ?? null,
            'gdid' => $data['gdid'] ?? null,
            'action_type' => $data['action_type'],
            'quantity_changed' => $data['quantity_changed'] ?? 0,
            'before_remaining' => $data['before_remaining'] ?? null,
            'after_remaining' => $data['after_remaining'] ?? null,
            'before_sold' => $data['before_sold'] ?? null,
            'after_sold' => $data['after_sold'] ?? null,
            'before_status' => $data['before_status'] ?? null,
            'after_status' => $data['after_status'] ?? null,
            'is_new_lot' => $data['is_new_lot'] ?? 0,
            'before_product_qty' => $data['before_product_qty'] ?? null,
            'after_product_qty' => $data['after_product_qty'] ?? null,
            'created_by' => auth()->user()->id ?? null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function delete_product_from_audit($id)
    {
        GrnAuditDetails::where("id", $id)->delete();

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'status' => true,
                'id' => $id,
            ]);
        }

        return redirect()->back();
    }




    function generateAuditNumber() {
        $prefix = "Aud-";
        $appointment = DB::table('grn_audit')->orderBy("id","desc")->first();
        $number = $appointment ? $appointment->id : 0;
        $number = ($number + 1);
        // Calculate the required length (based on the number of digits)
        $currentLength = strlen((string) $number); // Length of the current number
        $paddingLength = max(4, $currentLength + 1); // Start with 4 digits, increase dynamically

        // Pad the number to the calculated length
        $paddedNumber = str_pad($number, $paddingLength, '0', STR_PAD_LEFT);

        // Combine prefix and padded number
        return $prefix . $paddedNumber;
    }

    public function avaliableQuantity($productID, $store_id = null)
    {
        if ($store_id === null) {
            $store_id = session('store_id') ?? '';
        }

        // GRN RemainingQuantity is the stock source of truth.
        // ProductConsumption is audit/history only — do NOT subtract again
        // (approve already reduces RemainingQuantity for shortages).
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

    public function import_all_products_to_bill()
    {
        $products = Product::where(["store_id"=>2])->get();
        foreach ($products as $key => $value){
            $fields = [
                'store_id'            => 2,
                'ProductID'           => $value->ProductID,
                'GRNID'               => 1,
                'batch_no'            => 0,
                'Quantity'            => 0,
                'Damage'              => 0,
                'UnitPrice'           => $value->PurchasePrice,
                'discount'            => 0,
                'pack_price'          => $value->pack_price,
                'pack_size'           => $value->pack_size,
                'taxPercentage'       => 0,
                'taxAmount'           => 0,
                'gst_tax_amount'      => 0,
                'advance_tax_amount'  => 0,
                'advance_tax'         => 0,
                'gst_tax'             => 0,
                'SoldQuantity'        => 0,
                'TotalReturn'         => 0,
                'RemainingQuantity'   => 0,
                'ProductStatus'       => 1,
                'expiry_date'         => "2026-04-21",
            ];
            GrnRequestDetails::create($fields);
        }
        return ["status"=>true,"message"=>"All Products added successfully"];

    }


    public function add_is_sync_field()
    {
        $tables = DB::select('SHOW TABLES');
        $dbName = DB::getDatabaseName();
        $key = "Tables_in_" . $dbName;

        foreach ($tables as $table) {
            $tableName = $table->$key;

            // Skip migrations table
            if ($tableName === 'migrations') {
                continue;
            }

            if (!Schema::hasColumn($tableName, 'is_sync')) {
                DB::statement("ALTER TABLE `$tableName` ADD `is_sync` TINYINT(1) NOT NULL DEFAULT 0");
                print_r("Added is_sync column to: $tableName <br>");
            } else {
                print_r("Skipped (already has is_sync): $tableName <br>");
            }
        }

        print_r('Done ✅');
       exit;
    }

    public function low_sale_price_products(Request $request){
        $filter = $request->get('filter', 'sale_price_issue');
        $qty_filter = $request->get('qty_filter', '');
        $search = $request->get('search', '');
        
        // Start with base query
        $query = Product::where('IsActive', 1)->where('pack_price', ">", 0);
        
        // Apply product name search (wildcard search)
        if (!empty($search)) {
            $query->where('ProductName', 'LIKE', '%' . $search . '%');
        }
        
        // Apply price/profit filters based on selection
        switch($filter) {
            case 'all_active':
                // Show all active products - no additional filter needed
                break;
                
            case 'sale_price_issue':
                // Show products where sale_price <= pack_price
                $query->whereRaw('SalePrice <= pack_price');
                break;
                
            case 'profit_less_15':
                // Show products with less than 15% profit
                // Profit % = ((SalePrice - pack_price) / pack_price) * 100 < 15
                $query->whereRaw('((SalePrice - pack_price) / pack_price * 100) < 15');
                break;
                
            case 'profit_less_10':
                // Show products with less than 10% profit
                // Profit % = ((SalePrice - pack_price) / pack_price) * 100 < 10
                $query->whereRaw('((SalePrice - pack_price) / pack_price * 100) < 10');
                break;
                
            case 'profit_less_5':
                // Show products with less than 5% profit
                // Profit % = ((SalePrice - pack_price) / pack_price) * 100 < 5
                $query->whereRaw('((SalePrice - pack_price) / pack_price * 100) < 5');
                break;
        }
        
        // Apply quantity filter separately
        switch($qty_filter) {
            case 'qty_greater_than_zero':
                // Show products with available quantity > 0
                $query->where('avaliable_quantity', '>', 0);
                break;
                
            case 'qty_greater_equal_zero':
                // Show products with available quantity >= 0 (including zero stock)
                $query->where('avaliable_quantity', '>=', 0);
                break;
            // If empty, no quantity filter is applied
        }
        
        // Add subquery to get last purchase price from grn_details
        $query->leftJoin(DB::raw('(SELECT ProductID, pack_price as last_purchase_price 
                                     FROM grn_details 
                                     WHERE id IN 
                                         (SELECT MAX(id) 
                                          FROM grn_details 
                                          GROUP BY ProductID)
                                    ) as last_grn'), 'products.ProductID', '=', 'last_grn.ProductID')
              ->select('products.*', 'last_grn.last_purchase_price');
        
        $products = $query->orderBy('ProductName', 'asc')->paginate(50);
        
        // Append filter parameters to pagination links
        $products->appends(['filter' => $filter, 'qty_filter' => $qty_filter, 'search' => $search]);

        return view('reports.low_sale_price_products', compact('products', 'filter', 'qty_filter', 'search'));
    }

    public function update_product_price(Request $request){
        $productID = $request->ProductID;
        $packPrice = $request->pack_price;
        $packSize = $request->pack_size;
        $salePrice = $request->sale_price;

        // Validate sale price is not less than pack price
        if($salePrice < $packPrice){
            return redirect()->back()->withErrors(['price_error' => 'Sale Price cannot be less than Pack Price for this product.']);
        }

        // Calculate unit prices
        $unitPurchasePrice = $packPrice / $packSize;
        $unitSalePrice = $salePrice / $packSize;

        // Update product
        DB::table('products')
            ->where('ProductID', $productID)
            ->update([
                'pack_price' => $packPrice,
                'PurchasePrice' => $unitPurchasePrice,
                'SalePrice' => $salePrice,
                'unit_sale_price' => $unitSalePrice,
                'pack_size' => $packSize
            ]);

        return redirect()->back()->with('success', 'Product prices updated successfully!');
    }
}

