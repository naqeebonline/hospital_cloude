<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class SystemToolsController extends Controller
{
    public function runBackup(Request $request)
    {
        $role = function_exists('getUserRole') ? getUserRole() : null;
        $allowed = ['Super Admin', 'Finance'];
        if (!in_array($role, $allowed, true)) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to run backup.',
            ], 403);
        }

        try {
            $exitCode = Artisan::call('backup:run', ['--only-db' => true]);
            $output = trim(Artisan::output());

            if ($exitCode !== 0) {
                Log::warning('Manual DB backup failed', ['exit' => $exitCode, 'output' => $output]);

                return response()->json([
                    'success' => false,
                    'message' => 'Backup failed. Check server logs.',
                    'output' => $output,
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Database backup completed successfully.',
                'output' => $output,
            ]);
        } catch (\Throwable $e) {
            Log::error('Manual DB backup exception: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Backup error: ' . $e->getMessage(),
            ], 500);
        }
    }
}
