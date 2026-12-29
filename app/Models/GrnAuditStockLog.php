<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrnAuditStockLog extends Model
{
    use HasFactory;

    protected $table = 'grn_audit_stock_logs';
    protected $primaryKey = 'id';
    protected $guarded = ['id'];
    public $timestamps = false;

    public function audit()
    {
        return $this->belongsTo(GrnAudit::class, 'audit_id', 'id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'ProductID');
    }
}
