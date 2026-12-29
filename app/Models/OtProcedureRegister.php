<?php

namespace App\Models;

use App\Traits\Syncable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtProcedureRegister extends Model
{
    use HasFactory;
    use Syncable;

    protected $table = 'ot_procedure_registers';
    protected $guarded = ['id'];

    protected $casts = [
        'register_date' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(Users::class, 'created_by', 'id');
    }
}
