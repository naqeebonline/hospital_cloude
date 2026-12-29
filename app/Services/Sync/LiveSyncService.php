<?php

namespace App\Services\Sync;

use App\Models\SyncQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LiveSyncService
{
    protected SyncQueueService $queueService;

    public function __construct(SyncQueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    public function process(int $limit = null): array
    {
        if (! config('sync.enabled', true) || config('sync.mode', 'local') !== 'local') {
            return ['processed' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0, 'message' => 'Sync disabled or not in local mode'];
        }

        $limit = $limit ?: (int) config('sync.batch_size', 50);
        $workerId = substr(uniqid('sync_', true), 0, 32);
        $summary = ['processed' => 0, 'success' => 0, 'failed' => 0, 'skipped' => 0];

        $items = $this->claimBatch($limit, $workerId);

        foreach ($items as $item) {
            $summary['processed']++;

            try {
                $this->processItem($item);
                $item->delete(); // hard delete on success
                $summary['success']++;
            } catch (Throwable $e) {
                $this->markFailed($item, $e);
                $summary['failed']++;
                Log::error('Live sync item failed', [
                    'queue_id' => $item->id,
                    'table' => $item->table_name,
                    'record_key' => $item->record_key,
                    'operation' => $item->operation,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $summary;
    }

    /**
     * @return \Illuminate\Support\Collection<int, SyncQueue>
     */
    protected function claimBatch(int $limit, string $workerId)
    {
        $lockMinutes = (int) config('sync.lock_minutes', 10);
        $maxAttempts = (int) config('sync.max_attempts', 10);
        $now = now();

        return DB::connection(config('sync.local_connection'))->transaction(function () use ($limit, $workerId, $lockMinutes, $maxAttempts, $now) {
            $query = SyncQueue::query()
                ->where(function ($q) use ($lockMinutes, $now) {
                    $q->whereIn('status', [SyncQueue::STATUS_PENDING, SyncQueue::STATUS_FAILED])
                        ->orWhere(function ($q2) use ($lockMinutes, $now) {
                            $q2->where('status', SyncQueue::STATUS_PROCESSING)
                                ->where(function ($q3) use ($lockMinutes, $now) {
                                    $q3->whereNull('locked_at')
                                        ->orWhere('locked_at', '<', $now->copy()->subMinutes($lockMinutes));
                                });
                        });
                })
                ->where('attempts', '<', $maxAttempts)
                ->orderBy('priority')
                ->orderBy('id')
                ->limit($limit)
                ->lockForUpdate();

            $items = $query->get();

            foreach ($items as $item) {
                $item->status = SyncQueue::STATUS_PROCESSING;
                $item->locked_at = $now;
                $item->locked_by = $workerId;
                $item->attempts = (int) $item->attempts + 1;
                $item->save();
            }

            return $items;
        });
    }

    protected function processItem(SyncQueue $item): void
    {
        $local = config('sync.local_connection');
        $live = config('sync.live_connection');
        $table = $item->table_name;
        $pk = $item->primary_key ?: $this->queueService->primaryKeyFor($table);
        $key = $item->record_key;

        if (! Schema::connection($local)->hasTable($table)) {
            throw new \RuntimeException("Local table missing: {$table}");
        }

        if (! Schema::connection($live)->hasTable($table)) {
            throw new \RuntimeException("Live table missing: {$table}");
        }

        SyncQueueService::suspend();

        try {
            if ($item->operation === SyncQueue::OP_DELETE) {
                DB::connection($live)->table($table)->where($pk, $key)->delete();

                return;
            }

            // Always read latest local state before INSERT/UPDATE
            $row = DB::connection($local)->table($table)->where($pk, $key)->first();

            if (! $row) {
                // Local row gone: if it was INSERT, drop silently; if UPDATE, delete on live
                if ($item->operation === SyncQueue::OP_INSERT) {
                    return;
                }

                DB::connection($live)->table($table)->where($pk, $key)->delete();

                return;
            }

            $data = (array) $row;

            DB::connection($live)->table($table)->updateOrInsert(
                [$pk => $key],
                $data
            );
        } finally {
            SyncQueueService::resume();
        }
    }

    protected function markFailed(SyncQueue $item, Throwable $e): void
    {
        $item->status = SyncQueue::STATUS_FAILED;
        $item->last_error = mb_substr($e->getMessage(), 0, 2000);
        $item->locked_at = null;
        $item->locked_by = null;
        $item->save();
    }
}
