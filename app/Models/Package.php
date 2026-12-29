<?php

namespace App\Models;

use App\Models\Configuration\InvestigationSubCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $table = "packages";
    protected $guarded = ["id"];
    public $timestamps = true;

    /**
     * Get the products associated with the package
     */
    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'package_products',
            'package_id',
            'product_id',
            'id',
            'ProductID'
        )->withPivot('quantity')->withTimestamps();
    }

    /**
     * Get the investigations associated with the package
     */
    public function investigations()
    {
        return $this->belongsToMany(
            InvestigationSubCategory::class,
            'package_investigations',
            'package_id',
            'investigation_sub_category_id'
        )->withTimestamps();
    }
}
