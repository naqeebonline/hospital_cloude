<?php

namespace App\Services\Sync;

use App\Models\SyncQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncQueueService
{
    /** @var bool */
    protected static $suspended = false;

    /** @var array<int, array{table:string,record_key:string,operation:string,primary_key:?string}> */
    protected static $deferred = [];

    public static function suspend(): void
    {
        static::$suspended = true;
    }

    public static function resume(): void
    {
        static::$suspended = false;
    }

    public static function isSuspended(): bool
    {
        return static::$suspended;
    }

    /**
     * Queue a change without writing now (safe during INSERT QueryExecuted).
     */
    public function deferTableChange(string $table, $recordKey, string $operation, ?string $primaryKey = null): void
    {
        if (! $this->isEnabled() || ! $this->shouldTrackTable($table)) {
            return;
        }

        if ($recordKey === null || $recordKey === '') {
            return;
        }

        static::$deferred[] = [
            'table' => $table,
            'record_key' => (string) $recordKey,
            'operation' => strtoupper($operation),
            'primary_key' => $primaryKey,
        ];
    }

    public function flushDeferred(): void
    {
        if (empty(static::$deferred)) {
            return;
        }

        $items = static::$deferred;
        static::$deferred = [];

        foreach ($items as $item) {
            $this->recordTableChange(
                $item['table'],
                $item['record_key'],
                $item['operation'],
                $item['primary_key']
            );
        }
    }

    public function isEnabled(): bool
    {
        return (bool) config('sync.enabled', true)
            && config('sync.mode', 'local') === 'local'
            && ! static::$suspended;
    }

    public function shouldTrackTable(?string $table): bool
    {
        if (!$table) {
            return false;
        }

        $exclude = config('sync.exclude_tables', []);

        return ! in_array($table, $exclude, true);
    }

    public function primaryKeyFor(string $table, ?Model $model = null): string
    {
        $map = config('sync.primary_keys', []);

        if (isset($map[$table])) {
            return $map[$table];
        }

        if ($model) {
            return $model->getKeyName();
        }

        return 'id';
    }

    public function priorityFor(string $table): int
    {
        $map = config('sync.table_priority', []);

        return (int) ($map[$table] ?? 500);
    }

    public function recordFromModel(Model $model, string $operation): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        $table = $model->getTable();

        if (! $this->shouldTrackTable($table)) {
            return;
        }

        $pk = $this->primaryKeyFor($table, $model);
        $key = $model->getAttribute($pk);

        if ($key === null || $key === '') {
            $key = $model->getKey();
        }

        if ($key === null || $key === '') {
            return;
        }

        $this->enqueue($table, (string) $key, $pk, strtoupper($operation));
    }

    public function recordTableChange(string $table, $recordKey, string $operation, ?string $primaryKey = null): void
    {
        if (! $this->isEnabled() || ! $this->shouldTrackTable($table)) {
            return;
        }

        if ($recordKey === null || $recordKey === '') {
            return;
        }

        $pk = $primaryKey ?: $this->primaryKeyFor($table);
        $this->enqueue($table, (string) $recordKey, $pk, strtoupper($operation));
    }

    /**
     * Queue DELETE for all matching rows BEFORE a non-PK mass delete runs.
     */
    public function recordPendingDeletes(string $table, string $column, $value): void
    {
        if (! $this->isEnabled() || ! $this->shouldTrackTable($table)) {
            return;
        }

        $pk = $this->primaryKeyFor($table);

        $keys = DB::connection(config('sync.local_connection'))
            ->table($table)
            ->where($column, $value)
            ->pluck($pk);

        foreach ($keys as $key) {
            $this->recordTableChange($table, $key, SyncQueue::OP_DELETE, $pk);
        }
    }

    /**
     * Deduplicated enqueue: one pending/failed/processing row per table + record.
     *
     * Rules:
     * - INSERT then UPDATE → keep INSERT (latest local state sent on sync)
     * - UPDATE then UPDATE → keep UPDATE
     * - INSERT then DELETE → remove queue row (never existed on live)
     * - UPDATE then DELETE → become DELETE
     * - DELETE then INSERT → become INSERT
     */
    public function enqueue(string $table, string $recordKey, string $primaryKey, string $operation): void
    {
        $operation = strtoupper($operation);

        if (! in_array($operation, [SyncQueue::OP_INSERT, SyncQueue::OP_UPDATE, SyncQueue::OP_DELETE], true)) {
            return;
        }

        try {
            DB::connection(config('sync.local_connection'))->transaction(function () use ($table, $recordKey, $primaryKey, $operation) {
                /** @var SyncQueue|null $existing */
                $existing = SyncQueue::query()
                    ->where('table_name', $table)
                    ->where('record_key', $recordKey)
                    ->lockForUpdate()
                    ->first();

                if (! $existing) {
                    SyncQueue::create([
                        'table_name' => $table,
                        'record_key' => $recordKey,
                        'primary_key' => $primaryKey,
                        'operation' => $operation,
                        'status' => SyncQueue::STATUS_PENDING,
                        'attempts' => 0,
                        'priority' => $this->priorityFor($table),
                        'last_error' => null,
                        'locked_at' => null,
                        'locked_by' => null,
                    ]);

                    return;
                }

                $next = $this->resolveOperation($existing->operation, $operation);

                if ($next === null) {
                    $existing->delete();

                    return;
                }

                $existing->operation = $next;
                $existing->primary_key = $primaryKey;
                $existing->priority = $this->priorityFor($table);
                $existing->status = SyncQueue::STATUS_PENDING;
                $existing->locked_at = null;
                $existing->locked_by = null;
                $existing->last_error = null;
                $existing->save();
            });
        } catch (Throwable $e) {
            Log::error('Sync queue enqueue failed', [
                'table' => $table,
                'record_key' => $recordKey,
                'operation' => $operation,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return string|null Null means drop the queue entry entirely.
     */
    protected function resolveOperation(string $current, string $incoming): ?string
    {
        $current = strtoupper($current);
        $incoming = strtoupper($incoming);

        if ($incoming === SyncQueue::OP_DELETE) {
            if ($current === SyncQueue::OP_INSERT) {
                return null;
            }

            return SyncQueue::OP_DELETE;
        }

        if ($incoming === SyncQueue::OP_INSERT) {
            return SyncQueue::OP_INSERT;
        }

        // incoming UPDATE
        if ($current === SyncQueue::OP_INSERT) {
            return SyncQueue::OP_INSERT;
        }

        if ($current === SyncQueue::OP_DELETE) {
            // Deleted locally then re-created / restored under same key
            return SyncQueue::OP_UPDATE;
        }

        return SyncQueue::OP_UPDATE;
    }
}
