<?php

namespace App\Console\Commands;

use App\Services\Sync\LiveSyncService;
use Illuminate\Console\Command;

class ProcessSyncQueue extends Command
{
    protected $signature = 'sync:process {--limit= : Max queue rows to process}';

    protected $description = 'Process pending local→live sync_queue entries (latest local state)';

    public function handle(LiveSyncService $service): int
    {
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;

        $this->info('Processing sync queue...');

        $result = $service->process($limit);

        $this->line('Processed: ' . ($result['processed'] ?? 0));
        $this->line('Success:   ' . ($result['success'] ?? 0));
        $this->line('Failed:    ' . ($result['failed'] ?? 0));

        if (! empty($result['message'])) {
            $this->warn($result['message']);
        }

        return self::SUCCESS;
    }
}
