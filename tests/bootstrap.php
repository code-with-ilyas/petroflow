<?php

/*
|--------------------------------------------------------------------------
| Phase 5 (5.1) — Fresh-database test bootstrap
|--------------------------------------------------------------------------
|
| The suite no longer depends on a manually seeded development database
| or on SEED_DEMO. Before any test runs, this bootstrap:
|
|   1. Points the app at a dedicated TESTING database
|      (SQLite: database/testing.sqlite, MySQL: <db>_testing),
|      never the development database.
|   2. Runs migrate:fresh on it.
|   3. Seeds test fixtures (roles, demo tenants/stations/products/
|      tanks/nozzles and operational data) by calling the fixture
|      seeders directly — DatabaseSeeder's SEED_DEMO production
|      guard is untouched and not involved.
|
| Each test then runs inside a transaction (DatabaseTransactions)
| that rolls back, so tests stay isolated from each other.
|
| Escape hatches (verification runs only):
|   PETROFLOW_TEST_SKIP_SETUP=1  use the configured database as-is
|                               (e.g. an already demo-seeded copy)
*/

require __DIR__.'/../vendor/autoload.php';

if (getenv('PETROFLOW_TEST_SKIP_SETUP') === '1') {
    return;
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = config('database.default');
$driver = config("database.connections.{$connection}.driver");

if ($driver === 'sqlite') {
    $testingDatabase = database_path('testing.sqlite');
    if (! file_exists($testingDatabase)) {
        touch($testingDatabase);
    }
} elseif ($driver === 'mysql') {
    $configured = (string) config("database.connections.{$connection}.database");
    $testingDatabase = getenv('DB_TEST_DATABASE') ?: $configured.'_testing';

    if (! str_contains($testingDatabase, 'test')) {
        fwrite(STDERR, "Refusing to run tests: testing database '{$testingDatabase}' does not contain 'test'.\n");
        exit(1);
    }

    $cfg = config("database.connections.{$connection}");
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']}",
        $cfg['username'],
        $cfg['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$testingDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} else {
    fwrite(STDERR, "Refusing to run tests: unsupported database driver '{$driver}'.\n");
    exit(1);
}

// Persist the testing database choice for every app instance the
// tests create (Dotenv will not override already-set variables).
putenv("DB_DATABASE={$testingDatabase}");
$_ENV['DB_DATABASE'] = $testingDatabase;
$_SERVER['DB_DATABASE'] = $testingDatabase;

config(["database.connections.{$connection}.database" => $testingDatabase]);
Illuminate\Support\Facades\DB::purge($connection);

Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);

foreach ([
    Database\Seeders\RoleAndPermissionSeeder::class,
    Database\Seeders\DemoTenantSeeder::class,
    Database\Seeders\DemoPhaseThreeSeeder::class,
    Database\Seeders\DemoPhaseFourSeeder::class,
    Database\Seeders\DemoPhaseFiveSeeder::class,
] as $fixtureSeeder) {
    Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--class' => $fixtureSeeder,
        '--force' => true,
    ]);
}

// Opening stock-ledger balances so ledger = stock from day one,
// same as the demo seed path in DatabaseSeeder.
app(App\Services\StockLedgerService::class)->backfillOpeningBalances();

fwrite(STDERR, "Test database ready: {$testingDatabase} (fresh migrate + fixtures, SEED_DEMO not required)\n");

// Laravel's kernel bootstrap registered its own error/exception
// handlers; hand control back to PHPUnit's handlers so tests are
// not flagged risky.
restore_error_handler();
restore_exception_handler();
