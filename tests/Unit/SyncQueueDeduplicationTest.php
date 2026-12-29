<?php

namespace Tests\Unit;

use App\Models\SyncQueue;
use App\Services\Sync\SyncQueueService;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SyncQueueDeduplicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('sync_queue')) {
            $this->markTestSkipped('sync_queue table missing');
        }

        config([
            'sync.enabled' => true,
            'sync.mode' => 'local',
            'sync.local_connection' => config('database.default'),
        ]);

        SyncQueueService::suspend();
        SyncQueue::query()->where('table_name', 'patients')->whereIn('record_key', ['100', '50', '77', '88'])->delete();
        SyncQueueService::resume();
    }

    public function test_insert_then_updates_remain_single_insert_row(): void
    {
        /** @var SyncQueueService $service */
        $service = app(SyncQueueService::class);

        $service->enqueue('patients', '100', 'id', 'INSERT');
        $service->enqueue('patients', '100', 'id', 'UPDATE');
        $service->enqueue('patients', '100', 'id', 'UPDATE');

        $this->assertSame(1, SyncQueue::where('table_name', 'patients')->where('record_key', '100')->count());
        $row = SyncQueue::where('table_name', 'patients')->where('record_key', '100')->first();
        $this->assertSame('INSERT', $row->operation);
    }

    public function test_updates_dedupe_to_single_update(): void
    {
        $service = app(SyncQueueService::class);

        $service->enqueue('patients', '50', 'id', 'UPDATE');
        $service->enqueue('patients', '50', 'id', 'UPDATE');
        $service->enqueue('patients', '50', 'id', 'UPDATE');

        $this->assertSame(1, SyncQueue::where('table_name', 'patients')->where('record_key', '50')->count());
        $this->assertSame('UPDATE', SyncQueue::where('table_name', 'patients')->where('record_key', '50')->value('operation'));
    }

    public function test_insert_then_delete_removes_queue_row(): void
    {
        $service = app(SyncQueueService::class);

        $service->enqueue('patients', '77', 'id', 'INSERT');
        $service->enqueue('patients', '77', 'id', 'UPDATE');
        $service->enqueue('patients', '77', 'id', 'DELETE');

        $this->assertSame(0, SyncQueue::where('table_name', 'patients')->where('record_key', '77')->count());
    }

    public function test_update_then_delete_becomes_delete(): void
    {
        $service = app(SyncQueueService::class);

        $service->enqueue('patients', '88', 'id', 'UPDATE');
        $service->enqueue('patients', '88', 'id', 'DELETE');

        $this->assertSame(1, SyncQueue::where('table_name', 'patients')->where('record_key', '88')->count());
        $this->assertSame('DELETE', SyncQueue::where('table_name', 'patients')->where('record_key', '88')->value('operation'));
    }

    protected function tearDown(): void
    {
        if (Schema::hasTable('sync_queue')) {
            SyncQueueService::suspend();
            SyncQueue::query()->where('table_name', 'patients')->whereIn('record_key', ['100', '50', '77', '88'])->delete();
            SyncQueueService::resume();
        }

        parent::tearDown();
    }
}
