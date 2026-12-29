<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$sqlFile = __DIR__ . '/inventory_audit_module.sql';
$sql = file_get_contents($sqlFile);

// Split on semicolons that end statements
$parts = preg_split('/;\s*\n/', $sql);
foreach ($parts as $part) {
    $clean = trim(preg_replace('/^--.*$/m', '', $part));
    if ($clean === '' || stripos($clean, 'CREATE TABLE') !== 0) {
        continue;
    }
    try {
        DB::unprepared($clean);
        echo "Created OK\n";
    } catch (Throwable $e) {
        echo "Skip/ERR: " . $e->getMessage() . "\n";
    }
}

echo 'snapshots=' . (Schema::hasTable('inventory_audit_snapshots') ? 'yes' : 'no') . PHP_EOL;
echo 'alerts=' . (Schema::hasTable('inventory_audit_alerts') ? 'yes' : 'no') . PHP_EOL;

if (Schema::hasTable('inventory_audit_snapshots')) {
    $svc = app(\App\Services\InventoryAuditService::class);
    $r = $svc->captureApprovedAudit(1);
    print_r($r);
    echo 'snap_rows=' . \App\Models\InventoryAuditSnapshot::where('audit_id', 1)->count() . PHP_EOL;
    echo 'alert_rows=' . \App\Models\InventoryAuditAlert::where('audit_id', 1)->count() . PHP_EOL;
}
