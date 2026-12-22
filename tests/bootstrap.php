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
| Laragon/MySQL incidents (2026-12-22), root cause finally proven
| locally: phpdotenv's immutable repository still rewrites variables
| that Dotenv itself set earlier. The old bootstrap booted the kernel
| first (Dotenv loaded DB_DATABASE=petroflow from .env), then manually
| overwrote $_SERVER/$_ENV/putenv with petroflow_testing and migrated
| it — but every test app instance re-loaded .env on boot and Dotenv
| restored DB_DATABASE=petroflow, because that variable was
| Dotenv-managed. Result: "Test database ready: petroflow_testing"
| followed by every test connected to the dev database (403s first,
| then the TestCase guard refusing to run). A cached config
| (bootstrap/cache/config.php) produces the same symptom and is
| deleted below as well.
|
| Fix: read the configured database name by parsing the env file
| directly (no Dotenv), then set DB_DATABASE to the testing database
| in putenv/$_ENV/$_SERVER BEFORE the kernel ever boots. When Dotenv
| later loads .env, DB_DATABASE already exists and was not set by
| Dotenv, so the immutable repository leaves it alone — in this
| bootstrap app and in every test app instance. Tests\TestCase also
| actively switches the connection as a second line of defence.
|
| Escape hatches (verification runs only):
|   PETROFLOW_TEST_SKIP_SETUP=1  use the configured database as-is
|                               (e.g. an already demo-seeded copy)
*/

require __DIR__.'/../vendor/autoload.php';

if (getenv('PETROFLOW_TEST_SKIP_SETUP') === '1') {
    return;
}

$basePath = dirname(__DIR__);

// Self-heal: a cached config would bake the development database
// name into every test app instance. These caches are regenerable;
// removing them only affects this test run. Verify the deletion
// really happened (Windows file locks can make unlink fail).
foreach (['config.php', 'routes-v7.php', 'routes.php'] as $cacheName) {
    $cacheFile = $basePath.'/bootstrap/cache/'.$cacheName;
    clearstatcache(true, $cacheFile);
    if (is_file($cacheFile)) {
        @unlink($cacheFile);
        clearstatcache(true, $cacheFile);
        if (is_file($cacheFile)) {
            fwrite(STDERR, "Could not delete stale cache {$cacheFile}. Delete it manually (or run: php artisan config:clear), then run the tests again.\n");
            exit(1);
        }
        fwrite(STDERR, "Removed stale {$cacheName} cache so tests use the testing database.\n");
    }
}

// Read DB settings by parsing the env file directly. Using Dotenv
// here would mark DB_DATABASE as Dotenv-managed and let a later
// .env load overwrite our testing value (see header). Real
// environment variables win over the file, matching Dotenv's
// immutable semantics for pre-existing variables.
$appEnv = getenv('APP_ENV') ?: ($_SERVER['APP_ENV'] ?? $_ENV['APP_ENV'] ?? null);
$envFile = ($appEnv && is_file($basePath.'/.env.'.$appEnv))
    ? $basePath.'/.env.'.$appEnv
    : $basePath.'/.env';

$fileEnv = [];
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim(str_replace('export ', '', trim($key)));
        $value = trim($value);
        if (strlen($value) >= 2
            && (($value[0] === '"' && str_ends_with($value, '"'))
                || ($value[0] === "'" && str_ends_with($value, "'")))) {
            $value = substr($value, 1, -1);
        }
        $fileEnv[$key] = $value;
    }
}

$envValue = function (string $key, ?string $default = null) use ($fileEnv): ?string {
    $real = getenv($key);
    if ($real !== false && $real !== '') {
        return $real;
    }

    return $fileEnv[$key] ?? $default;
};

$driver = $envValue('DB_CONNECTION', 'sqlite');

if ($driver === 'sqlite') {
    $testingDatabase = $basePath.'/database/testing.sqlite';
    if (! file_exists($testingDatabase)) {
        touch($testingDatabase);
    }
} elseif ($driver === 'mysql' || $driver === 'mariadb') {
    $configured = (string) $envValue('DB_DATABASE', 'laravel');
    $testingDatabase = $envValue('DB_TEST_DATABASE') ?: $configured.'_testing';

    // Hard guard: migrate:fresh must never touch a database whose
    // name does not end in _testing.
    if (! str_ends_with($testingDatabase, '_testing')) {
        fwrite(STDERR, "Refusing to run tests: testing database '{$testingDatabase}' does not end in '_testing'.\n");
        exit(1);
    }

    try {
        $pdo = new PDO(
            'mysql:host='.$envValue('DB_HOST', '127.0.0.1').';port='.$envValue('DB_PORT', '3306'),
            $envValue('DB_USERNAME', 'root'),
            $envValue('DB_PASSWORD', ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$testingDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    } catch (PDOException $e) {
        fwrite(STDERR, "Could not create testing database '{$testingDatabase}': {$e->getMessage()}\n");
        fwrite(STDERR, "Create it manually in phpMyAdmin (Databases tab -> create '{$testingDatabase}', collation utf8mb4_unicode_ci), then run the tests again.\n");
        exit(1);
    }
} else {
    fwrite(STDERR, "Refusing to run tests: unsupported database driver '{$driver}'.\n");
    exit(1);
}

// Persist the testing database choice BEFORE the kernel boots, so
// Dotenv treats DB_DATABASE as pre-existing (not Dotenv-managed)
// and never overwrites it when .env is loaded — here or in any
// test app instance.
putenv("DB_DATABASE={$testingDatabase}");
$_ENV['DB_DATABASE'] = $testingDatabase;
$_SERVER['DB_DATABASE'] = $testingDatabase;
putenv("PETROFLOW_TEST_DATABASE={$testingDatabase}");
$_ENV['PETROFLOW_TEST_DATABASE'] = $testingDatabase;
$_SERVER['PETROFLOW_TEST_DATABASE'] = $testingDatabase;

$app = require $basePath.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$connection = config('database.default');

// A DB_URL in .env would override the database name when the
// connection is built; neutralise it for the test run.
config(["database.connections.{$connection}.url" => null]);
config(["database.connections.{$connection}.database" => $testingDatabase]);
Illuminate\Support\Facades\DB::purge($connection);

// Final safety check before the destructive migrate:fresh: the
// live connection must really be the testing database.
$liveDatabase = (string) Illuminate\Support\Facades\DB::connection()->getDatabaseName();
if (basename($liveDatabase) !== basename($testingDatabase)
    || ! str_contains(basename($liveDatabase), 'test')) {
    fwrite(STDERR, "Refusing to run tests: live database '{$liveDatabase}' is not the testing database '{$testingDatabase}'.\n");
    exit(1);
}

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
