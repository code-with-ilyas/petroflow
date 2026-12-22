<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safety guard (Laragon/MySQL incident, 2026-12-22): if a
        // cached config or a stray .env ever points the suite at
        // the development database again, fail loudly on the first
        // test instead of producing dozens of misleading 403s —
        // and never let test data touch the dev database.
        if (getenv('PETROFLOW_TEST_SKIP_SETUP') === '1') {
            return;
        }

        $database = (string) DB::connection()->getDatabaseName();

        if (! str_contains(basename($database), 'test')) {
            throw new RuntimeException(
                "Tests are connected to '{$database}', not a testing database. "
                .'Run: php artisan config:clear, then php artisan test again.'
            );
        }
    }
}
