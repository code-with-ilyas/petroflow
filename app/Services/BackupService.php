<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Phase 4 (4.4): real full-database backup + restore.
 *
 * Method: portable JSON snapshot of every table (works the same on
 * MySQL/Laragon and SQLite — no mysqldump dependency on shared
 * hosting). Full restore replaces all data and is therefore Super
 * Admin only; a Business Owner downloads a tenant-scoped backup of
 * only their own rows. A safety backup of the current database is
 * always written to storage/app/backups before any restore.
 */
class BackupService
{
    /** Transient tables never restored. */
    private const SKIP_ON_RESTORE = [
        'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches',
        'failed_jobs', 'password_reset_tokens', 'migrations',
    ];

    public function directory(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /** @return array<string, mixed> */
    public function fullPayload(): array
    {
        $tables = [];
        foreach ($this->tableNames() as $table) {
            $tables[$table] = DB::table($table)->get()
                ->map(fn ($row) => (array) $row)->all();
        }

        return [
            'app' => 'petroflow',
            'version' => 1,
            'scope' => 'full',
            'exported_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];
    }

    /** Tenant-scoped payload: only rows belonging to this tenant. */
    public function tenantPayload(int $tenantId): array
    {
        $tables = [];
        foreach ($this->tableNames() as $table) {
            if ($table === 'tenants') {
                $tables[$table] = DB::table($table)->where('id', $tenantId)->get()
                    ->map(fn ($row) => (array) $row)->all();
            } elseif (Schema::hasColumn($table, 'tenant_id')) {
                $tables[$table] = DB::table($table)->where('tenant_id', $tenantId)->get()
                    ->map(fn ($row) => (array) $row)->all();
            }
        }

        return [
            'app' => 'petroflow',
            'version' => 1,
            'scope' => 'tenant',
            'tenant_id' => $tenantId,
            'exported_at' => now()->toIso8601String(),
            'tables' => $tables,
        ];
    }

    /** Write a full backup file and prune old ones (keep last 7). */
    public function writeFullBackupFile(string $prefix = 'petroflow_backup'): string
    {
        $path = $this->directory() . DIRECTORY_SEPARATOR
            . $prefix . '_' . now()->format('Y-m-d_His') . '.json';
        file_put_contents($path, json_encode($this->fullPayload(), JSON_PRETTY_PRINT));
        $this->pruneOldBackups(7);

        return $path;
    }

    /** @return array<int, array{name:string,path:string,size:int,modified:int}> */
    public function listBackups(): array
    {
        $files = glob($this->directory() . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $list = array_map(fn ($path) => [
            'name' => basename($path),
            'path' => $path,
            'size' => filesize($path),
            'modified' => filemtime($path),
        ], $files);
        usort($list, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return $list;
    }

    public function pruneOldBackups(int $keep = 7): void
    {
        foreach (array_slice($this->listBackups(), $keep) as $old) {
            @unlink($old['path']);
        }
    }

    /**
     * Restore a full backup payload. Returns the safety-backup path
     * created from the current database before anything changed.
     */
    public function restoreFull(array $payload): string
    {
        if (($payload['app'] ?? null) !== 'petroflow'
            || ($payload['scope'] ?? null) !== 'full'
            || ! isset($payload['tables']) || ! is_array($payload['tables'])) {
            throw new RuntimeException('This file is not a full Petroflow backup.');
        }

        $safetyPath = $this->writeFullBackupFile('pre_restore_safety');

        $existing = $this->tableNames();

        $tables = array_filter(
            $payload['tables'],
            fn ($table) => ! in_array($table, self::SKIP_ON_RESTORE, true)
                && in_array($table, $existing, true),
            ARRAY_FILTER_USE_KEY
        );

        // Parents before children on insert, reverse on delete, so
        // foreign keys hold even where checks cannot be disabled
        // mid-transaction (SQLite). Checks are also disabled where
        // the driver allows it, as a second safety net.
        $ordered = $this->orderByForeignKeys(array_keys($tables));

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tables, $ordered) {
                foreach (array_reverse($ordered) as $table) {
                    DB::table($table)->delete();
                }
                foreach ($ordered as $table) {
                    foreach (array_chunk($tables[$table], 500) as $chunk) {
                        if ($chunk) {
                            DB::table($table)->insert($chunk);
                        }
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $safetyPath;
    }

    /** @return string[] */
    private function tableNames(): array
    {
        // MySQL: Schema::getTables() with no schema returns tables
        // from EVERY database on the server (Laragon/shared hosting
        // hold other projects too), and the backup then dies on a
        // foreign table that does not exist here. Always scope to
        // the current database; SQLite has a single schema.
        $database = DB::connection()->getDriverName() === 'mysql'
            ? DB::connection()->getDatabaseName()
            : null;

        $names = [];
        foreach (Schema::getTables($database) as $table) {
            if ($database !== null && ($table['schema'] ?? $database) !== $database) {
                continue;
            }
            $names[] = $table['name'];
        }
        sort($names);

        return $names;
    }

    /**
     * Topological order: a table comes after the tables it references.
     *
     * @param  string[]  $tables
     * @return string[]
     */
    private function orderByForeignKeys(array $tables): array
    {
        $deps = array_fill_keys($tables, []);
        $driver = DB::connection()->getDriverName();

        foreach ($tables as $table) {
            if ($driver === 'sqlite') {
                foreach (DB::select("PRAGMA foreign_key_list(\"{$table}\")") as $fk) {
                    if ($fk->table !== $table && isset($deps[$fk->table])) {
                        $deps[$table][$fk->table] = true;
                    }
                }
            } elseif ($driver === 'mysql') {
                $refs = DB::table('information_schema.KEY_COLUMN_USAGE')
                    ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                    ->where('TABLE_NAME', $table)
                    ->whereNotNull('REFERENCED_TABLE_NAME')
                    ->pluck('REFERENCED_TABLE_NAME');
                foreach ($refs as $ref) {
                    if ($ref !== $table && isset($deps[$ref])) {
                        $deps[$table][$ref] = true;
                    }
                }
            }
        }

        $ordered = [];
        $remaining = $tables;
        while ($remaining) {
            $progress = false;
            foreach ($remaining as $i => $table) {
                $unmet = array_diff(array_keys($deps[$table]), $ordered);
                if (! $unmet) {
                    $ordered[] = $table;
                    unset($remaining[$i]);
                    $progress = true;
                }
            }
            if (! $progress) {
                // Cycle: append the rest (FK checks disabled covers it).
                $ordered = array_merge($ordered, array_values($remaining));
                break;
            }
        }

        return $ordered;
    }
}
