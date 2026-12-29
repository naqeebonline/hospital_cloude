<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * When APP_DATA_MODE=live, block mutating HTTP requests so the online
 * application remains read-only. Sync ingest routes may be excluded via config.
 */
class EnsureLocalWriteAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (config('sync.mode', 'local') !== 'live') {
            return $next($request);
        }

        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        // Allow login / logout / session auth flows
        $path = trim($request->path(), '/');
        $allowed = [
            'login',
            'logout',
            'api/login',
            'api/logout',
        ];

        foreach ($allowed as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return $next($request);
            }
        }

        // Allow live ingest endpoint used by legacy push (optional)
        if ($path === 'api/sync' || str_starts_with($path, 'api/sync/')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'error',
                'message' => 'This online application is read-only. Data must be entered on the local system.',
            ], 403);
        }

        return response()->view('errors.read_only', [], 403);
    }
}
