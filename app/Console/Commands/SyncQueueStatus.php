<?php

namespace App\Console\Commands;

use App\Models\SyncQueue;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SyncQueueStatus extends Command
{
    protected $signature = 'sync:status';

    protected $description = 'Show sync_queue pending/failed counts';

    public function handle(): int
    {
        if (! Schema::hasTable('sync_queue')) {
            $this->error('sync_queue table does not exist. Run migrations first.');

            return self::FAILURE;
        }

        $this->info('APP_DATA_MODE: ' . config('sync.mode'));
        $this->info('SYNC_ENABLED:  ' . (config('sync.enabled') ? 'true' : 'false'));
        $this->info('Live connection: ' . config('sync.live_connection'));
        $this->newLine();

        $counts = SyncQueue::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $this->table(['Status', 'Count'], collect($counts)->map(fn ($c, $s) => [$s, $c])->values()->all() ?: [['(empty)', 0]]);

        $failed = SyncQueue::query()->where('status', SyncQueue::STATUS_FAILED)->orderByDesc('id')->limit(10)->get(['id', 'table_name', 'record_key', 'operation', 'attempts', 'last_error']);

        if ($failed->isNotEmpty()) {
            $this->warn('Recent failures:');
            $this->table(
                ['ID', 'Table', 'Key', 'Op', 'Attempts', 'Error'],
                $failed->map(fn ($r) => [$r->id, $r->table_name, $r->record_key, $r->operation, $r->attempts, mb_substr((string) $r->last_error, 0, 80)])->all()
            );
        }

        return self::SUCCESS;
    }
}
