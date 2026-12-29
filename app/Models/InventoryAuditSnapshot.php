<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryAuditSnapshot extends Model
{
    protected $table = 'inventory_audit_snapshots';
    protected $guarded = ['id'];
    public $timestamps = false;

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'ProductID');
    }

    public function audit()
    {
        return $this->belongsTo(GrnAudit::class, 'audit_id', 'id');
    }
}
