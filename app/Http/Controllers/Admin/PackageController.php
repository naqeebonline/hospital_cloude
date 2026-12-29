<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuration\InvestigationSubCategory;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class PackageController extends Controller
{
    /**
     * Display a listing of packages
     */
    public function index()
    {
        $data["title"] = "Package List";
        return view("packages.list", $data);
    }

    /**
     * Get packages for DataTables
     */
    public function list_packages()
    {
        $packages = Package::with(['products', 'investigations'])->where('is_active', 1)->latest();

        return DataTables::of($packages)
            ->addColumn('products_count', function ($package) {
                return $package->products->count();
            })
            ->addColumn('investigations_count', function ($package) {
                return $package->investigations->count();
            })
            ->addColumn('action', function ($package) {
                $html = '<a href="' . route('pos.edit_package', $package->id) . '" class="btn btn-warning btn-icon btn-sm"><i class="tf-icons bx bx-pencil"></i></a>';
                $html .= ' <button class="btn btn-danger btn-icon btn-sm delete_package" data-id="' . $package->id . '" type="button"><i class="bx bx-trash tf-icons"></i></button>';
                return $html;
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    /**
     * Show the form for creating a new package
     */
    public function create()
    {
        $data["title"] = "Create Package";
        $data["products"] = Product::where('IsActive', 1)->orderBy('ProductName', 'asc')->get();
        $data["investigations"] = InvestigationSubCategory::where('is_active', 1)->orderBy('name', 'asc')->get();
        $data["package"] = null;
        return view("packages.form", $data);
    }

    /**
     * Store a newly created package
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        try {
            $package = Package::create([
                'name' => $request->name,
                'description' => $request->description,
                'price' => $request->price,
                'is_active' => 1,
            ]);

            // Attach products with quantities
            if ($request->has('products') && is_array($request->products)) {
                $productData = [];
                foreach ($request->products as $productId) {
                    $quantity = $request->input('product_quantities.' . $productId, 1);
                    $productData[$productId] = ['quantity' => $quantity];
                }
                $package->products()->attach($productData);
            }

            // Attach investigations
            if ($request->has('investigations') && is_array($request->investigations)) {
                $package->investigations()->attach($request->investigations);
            }

            return response()->json([
                'status' => true,
                'message' => 'Package created successfully',
                'package_id' => $package->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error creating package: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing a package
     */
    public function edit($id)
    {
        $data["title"] = "Edit Package";
        $data["products"] = Product::where('IsActive', 1)->orderBy('ProductName', 'asc')->get();
        $data["investigations"] = InvestigationSubCategory::where('is_active', 1)->orderBy('name', 'asc')->get();
        $data["package"] = Package::with(['products', 'investigations'])->findOrFail($id);
        return view("packages.form", $data);
    }

    /**
     * Update the specified package
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
        ]);

        try {
            $package = Package::findOrFail($id);

            $package->update([
                'name' => $request->name,
                'description' => $request->description,
                'price' => $request->price,
            ]);

            // Sync products with quantities
            if ($request->has('products') && is_array($request->products)) {
                $productData = [];
                foreach ($request->products as $productId) {
                    $quantity = $request->input('product_quantities.' . $productId, 1);
                    $productData[$productId] = ['quantity' => $quantity];
                }
                $package->products()->sync($productData);
            } else {
                $package->products()->detach();
            }

            // Sync investigations
            if ($request->has('investigations') && is_array($request->investigations)) {
                $package->investigations()->sync($request->investigations);
            } else {
                $package->investigations()->detach();
            }

            return response()->json([
                'status' => true,
                'message' => 'Package updated successfully',
                'package_id' => $package->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error updating package: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified package
     */
    public function destroy($id)
    {
        try {
            $package = Package::findOrFail($id);
            $package->update(['is_active' => 0]);

            return response()->json([
                'status' => true,
                'message' => 'Package deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Error deleting package: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get package details
     */
    public function get_package($id)
    {
        try {
            $package = Package::with(['products', 'investigations'])->findOrFail($id);

            return response()->json([
                'status' => true,
                'data' => $package
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Package not found'
            ], 404);
        }
    }
}
