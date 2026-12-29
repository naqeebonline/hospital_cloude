<?php

namespace App\Providers;

use App\Models\SyncQueue;
use App\Services\Sync\SyncQueueService;
use App\Services\Sync\SyncWriteQueryParser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class SyncServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(SyncQueueService::class);
        $this->app->singleton(SyncWriteQueryParser::class);
    }

    public function boot()
    {
        if (! config('sync.enabled', true)) {
            return;
        }

        $this->registerEloquentTracking();
        $this->registerQueryTracking();
    }

    protected function registerEloquentTracking(): void
    {
        Model::created(function (Model $model) {
            if ($model instanceof SyncQueue) {
                return;
            }

            // Soft-created always INSERT
            app(SyncQueueService::class)->recordFromModel($model, SyncQueue::OP_INSERT);
        });

        Model::updated(function (Model $model) {
            if ($model instanceof SyncQueue) {
                return;
            }

            app(SyncQueueService::class)->recordFromModel($model, SyncQueue::OP_UPDATE);
        });

        Model::deleted(function (Model $model) {
            if ($model instanceof SyncQueue) {
                return;
            }

            // Soft delete = UPDATE of deleted_at on live
            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                app(SyncQueueService::class)->recordFromModel($model, SyncQueue::OP_UPDATE);

                return;
            }

            app(SyncQueueService::class)->recordFromModel($model, SyncQueue::OP_DELETE);
        });
    }

    protected function registerQueryTracking(): void
    {
        Event::listen(QueryExecuted::class, function (QueryExecuted $event) {
            $local = config('sync.local_connection');

            if ($event->connectionName !== $local && $event->connectionName !== config('database.default')) {
                return;
            }

            if (SyncQueueService::isSuspended()) {
                return;
            }

            /** @var SyncQueueService $queue */
            $queue = app(SyncQueueService::class);

            if (! $queue->isEnabled()) {
                return;
            }

            $parsed = app(SyncWriteQueryParser::class)->parse($event->sql, $event->bindings ?? []);

            if (! $parsed) {
                return;
            }

            $table = $parsed['table'];

            if ($table === config('sync.queue_table', 'sync_queue')) {
                return;
            }

            if (! $queue->shouldTrackTable($table)) {
                return;
            }

            $pk = $parsed['primary_key'] ?? $queue->primaryKeyFor($table);
            $operation = strtoupper($parsed['operation'] ?? '');

            // CRITICAL: never write to sync_queue during an INSERT QueryExecuted callback.
            // Eloquent insertGetId() reads lastInsertId() AFTER the query event fires;
            // inserting into sync_queue here steals that ID and breaks Model::create()
            // (patient gets wrong/missing id → "No query results for model [Patient]").
            // Eloquent Model::created already queues INSERTs safely after insertGetId.
            // DB::table inserts are deferred until request end.
            if ($operation === SyncQueue::OP_INSERT) {
                if (! empty($parsed['record_key'])) {
                    $queue->deferTableChange($table, $parsed['record_key'], $operation, $pk);
                }

                return;
            }

            if (isset($parsed['record_keys'])) {
                foreach ($parsed['record_keys'] as $key) {
                    $queue->recordTableChange($table, $key, $operation, $pk);
                }

                return;
            }

            if (! empty($parsed['record_key'])) {
                $queue->recordTableChange($table, $parsed['record_key'], $operation, $pk);
            }
        });

        Event::listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, function () {
            app(SyncQueueService::class)->flushDeferred();
        });
    }
}
