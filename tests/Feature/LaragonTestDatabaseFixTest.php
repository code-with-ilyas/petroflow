<?php

namespace Tests\Feature;

use App\Services\BackupService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Laragon/MySQL incident (2026-12-22): 66 tests failed on the
 * user's machine because a cached config pointed the suite at
 * the dev database (403s from old tenant/subscription state),
 * and backup enumerated tables from every database on the
 * MySQL server. These tests pin both fixes.
 */
class LaragonTestDatabaseFixTest extends TestCase
{
    use DatabaseTransactions;

    public function test_suite_is_connected_to_testing_database(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        $this->assertStringContainsString('test', basename($database));
    }

    public function test_backup_only_includes_tables_from_current_database(): void
    {
        $payload = app(BackupService::class)->fullPayload();

        $this->assertNotEmpty($payload['tables']);

        foreach (array_keys($payload['tables']) as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Backup included foreign/missing table '{$table}'"
            );
        }
    }
}
