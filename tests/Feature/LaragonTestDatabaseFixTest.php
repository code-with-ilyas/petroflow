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

    /**
     * Second Laragon incident (same day): bootstrap migrated
     * petroflow_testing, yet every test app booted connected to
     * the dev database because phpdotenv rewrote the DB_DATABASE
     * it had set itself from .env. Env, config and the live
     * connection must all agree on the testing database, even
     * when a config cache existed at bootstrap time.
     */
    public function test_env_config_and_connection_agree_on_testing_database(): void
    {
        $live = (string) DB::connection()->getDatabaseName();
        $connection = (string) config('database.default');
        $configured = (string) config("database.connections.{$connection}.database");

        $this->assertSame(basename($live), basename($configured));
        $this->assertStringContainsString('test', basename((string) env('DB_DATABASE')));
        $this->assertSame(
            basename($live),
            basename((string) getenv('PETROFLOW_TEST_DATABASE'))
        );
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
