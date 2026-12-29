<?php

namespace App\Traits;

/**
 * Legacy is_sync flag for older HTTP sync UI.
 * Queue-based local→live sync is handled by SyncServiceProvider
 * (Eloquent model events + write-query tracking). No new columns are added.
 */
trait Syncable
{
    public static function bootSyncable()
    {
        static::creating(function ($model) {
            $model->is_sync = 0;
        });

        static::updating(function ($model) {
            $model->is_sync = 0;
        });
    }
}
