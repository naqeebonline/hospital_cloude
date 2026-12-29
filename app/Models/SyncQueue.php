<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SyncQueue extends Model
{
    protected $table = 'sync_queue';

    protected $fillable = [
        'table_name',
        'record_key',
        'primary_key',
        'operation',
        'status',
        'attempts',
        'priority',
        'last_error',
        'locked_at',
        'locked_by',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'priority' => 'integer',
        'locked_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_FAILED = 'failed';

    public const OP_INSERT = 'INSERT';
    public const OP_UPDATE = 'UPDATE';
    public const OP_DELETE = 'DELETE';
}
