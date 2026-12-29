<?php

namespace App\Services\Sync;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Parses write SQL (INSERT/UPDATE/DELETE) so DB::table() and mass
 * Eloquent updates still feed the sync queue.
 */
class SyncWriteQueryParser
{
    public function parse(string $sql, array $bindings = []): ?array
    {
        $normalized = ltrim($sql);

        if ($normalized === '' || preg_match('/^\s*(select|show|describe|explain|set|start|commit|rollback|savepoint|release)\b/i', $normalized)) {
            return null;
        }

        if (preg_match('/^\s*insert\s+into\s+["`]?([a-zA-Z0-9_]+)["`]?/i', $normalized, $m)) {
            return $this->parseInsert($m[1], $normalized, $bindings);
        }

        if (preg_match('/^\s*update\s+["`]?([a-zA-Z0-9_]+)["`]?/i', $normalized, $m)) {
            return $this->parseUpdateOrDelete('UPDATE', $m[1], $normalized, $bindings);
        }

        if (preg_match('/^\s*delete\s+from\s+["`]?([a-zA-Z0-9_]+)["`]?/i', $normalized, $m)) {
            return $this->parseUpdateOrDelete('DELETE', $m[1], $normalized, $bindings);
        }

        return null;
    }

    protected function parseInsert(string $table, string $sql, array $bindings): ?array
    {
        $pk = app(SyncQueueService::class)->primaryKeyFor($table);
        $recordKey = null;

        // INSERT INTO t (cols...) VALUES (...)
        if (preg_match('/insert\s+into\s+["`]?' . preg_quote($table, '/') . '["`]?\s*\(([^)]+)\)\s*values\s*\((.+)\)/is', $sql, $m)) {
            $columns = array_map(function ($col) {
                return trim($col, " \t\n\r\0\x0B`\"'");
            }, explode(',', $m[1]));

            $pkIndex = array_search($pk, $columns, true);

            if ($pkIndex !== false && array_key_exists($pkIndex, $bindings)) {
                $recordKey = $bindings[$pkIndex];
            }
        }

        if ($recordKey === null || $recordKey === '') {
            try {
                $id = DB::connection(config('sync.local_connection'))->getPdo()->lastInsertId();
                if ($id !== false && $id !== null && $id !== '' && $id !== '0') {
                    $recordKey = $id;
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        if ($recordKey === null || $recordKey === '') {
            return null;
        }

        return [
            'table' => $table,
            'operation' => 'INSERT',
            'record_key' => (string) $recordKey,
            'primary_key' => $pk,
        ];
    }

    protected function parseUpdateOrDelete(string $operation, string $table, string $sql, array $bindings): ?array
    {
        $pk = app(SyncQueueService::class)->primaryKeyFor($table);
        $keys = $this->extractKeysFromWhere($sql, $bindings, $pk);

        if (empty($keys)) {
            return null;
        }

        return [
            'table' => $table,
            'operation' => $operation,
            'record_keys' => $keys,
            'primary_key' => $pk,
        ];
    }

    /**
     * Extract PK values from common WHERE patterns.
     *
     * @return array<int, string>
     */
    protected function extractKeysFromWhere(string $sql, array $bindings, string $pk): array
    {
        $parts = preg_split('/\bwhere\b/i', $sql, 2);
        $beforeWhere = $parts[0] ?? $sql;
        $wherePart = $parts[1] ?? '';
        $setPlaceholderCount = substr_count($beforeWhere, '?');
        $whereBindings = array_values(array_slice($bindings, $setPlaceholderCount));

        $keys = [];

        // WHERE `pk` = ?
        if (preg_match('/["`]?' . preg_quote($pk, '/') . '["`]?\s*=\s*\?/i', $wherePart)) {
            // Find position of this placeholder among where bindings
            $tokens = [];
            if (preg_match_all('/["`]?([a-zA-Z0-9_]+)["`]?\s*=\s*\?/i', $wherePart, $matches)) {
                foreach ($matches[1] as $index => $column) {
                    if (strcasecmp($column, $pk) === 0 && array_key_exists($index, $whereBindings)) {
                        $keys[] = (string) $whereBindings[$index];
                    }
                }
            }

            return array_values(array_filter($keys, fn ($k) => $k !== ''));
        }

        // WHERE `pk` IN (?, ?, ?)
        if (preg_match('/["`]?' . preg_quote($pk, '/') . '["`]?\s+in\s*\(([^)]+)\)/i', $wherePart, $m)) {
            $placeholders = substr_count($m[1], '?');
            // Approximate: take trailing placeholders of where bindings matching IN size
            if ($placeholders > 0 && count($whereBindings) >= $placeholders) {
                $slice = array_slice($whereBindings, -$placeholders);
                foreach ($slice as $value) {
                    $keys[] = (string) $value;
                }
            }

            return array_values(array_filter($keys, fn ($k) => $k !== ''));
        }

        // WHERE `pk` = 123 (literal)
        if (preg_match('/["`]?' . preg_quote($pk, '/') . '["`]?\s*=\s*[\'"]?([^\'"\s]+)[\'"]?/i', $wherePart, $m)) {
            if ($m[1] !== '?') {
                $keys[] = (string) $m[1];
            }
        }

        return array_values(array_filter($keys, fn ($k) => $k !== ''));
    }

    public function recordFromModelEvent(Model $model, string $operation): void
    {
        app(SyncQueueService::class)->recordFromModel($model, $operation);
    }
}
