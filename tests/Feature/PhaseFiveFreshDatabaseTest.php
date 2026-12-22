<?php

namespace Tests\Feature;

use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Station;
use App\Models\FuelTank;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 5 (5.1) — the suite runs on a fresh migrated testing
 * database with fixture data; no manual db:seed and no
 * SEED_DEMO=true are required (see tests/bootstrap.php).
 */
class PhaseFiveFreshDatabaseTest extends TestCase
{
    use DatabaseTransactions;

    public function test_suite_runs_on_isolated_testing_database(): void
    {
        $database = (string) DB::connection()->getDatabaseName();

        $this->assertStringContainsString('test', basename($database));
    }

    public function test_fixtures_exist_without_seed_demo(): void
    {
        $this->assertFalse(filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN));

        $this->assertTrue(Role::where('name', 'Super Admin')->exists());
        $this->assertTrue(Tenant::where('slug', 'al-noor-petrol-pump')->exists());
        $this->assertGreaterThan(0, Station::count());
        $this->assertGreaterThan(0, Product::count());
        $this->assertGreaterThan(0, FuelTank::count());
        $this->assertGreaterThan(0, Nozzle::count());
    }
}
