<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create the application, then actively switch its database
     * connection to the testing database prepared by
     * tests/bootstrap.php.
     *
     * Why: phpdotenv rewrites variables it set itself, so on
     * machines whose .env contains DB_DATABASE (e.g. Laragon/MySQL
     * with DB_DATABASE=petroflow) a test app boot could restore the
     * development database name even after the bootstrap selected
     * petroflow_testing. The bootstrap now sets DB_DATABASE before
     * Dotenv ever runs, and this switch is the second line of
     * defence: whatever the app booted with, the connection used by
     * the test (and by DatabaseTransactions, whose trait setup runs
     * after createApplication) is the testing database.
     */
    public function createApplication()
    {
        if (getenv('PETROFLOW_TEST_SKIP_SETUP') !== '1') {
            // A cached config would bake the dev database into the
            // app; the bootstrap deletes it, repeat here in case it
            // reappeared (e.g. the site was visited mid-run).
            foreach (['config.php', 'routes-v7.php', 'routes.php'] as $cacheName) {
                $cacheFile = dirname(__DIR__).'/bootstrap/cache/'.$cacheName;
                clearstatcache(true, $cacheFile);
                if (is_file($cacheFile)) {
                    @unlink($cacheFile);
                    clearstatcache(true, $cacheFile);
                }
            }
        }

        $app = parent::createApplication();

        if (getenv('PETROFLOW_TEST_SKIP_SETUP') === '1') {
            return $app;
        }

        $connection = (string) $app['config']->get('database.default');
        $driver = (string) $app['config']->get("database.connections.{$connection}.driver");
        $configured = (string) $app['config']->get("database.connections.{$connection}.database");

        $testingDatabase = getenv('PETROFLOW_TEST_DATABASE')
            ?: ($_SERVER['PETROFLOW_TEST_DATABASE'] ?? $_ENV['PETROFLOW_TEST_DATABASE'] ?? null);

        if (! $testingDatabase) {
            $testingDatabase = $driver === 'sqlite'
                ? $app->databasePath('testing.sqlite')
                : (str_ends_with($configured, '_testing') ? $configured : $configured.'_testing');
        }

        if (! str_contains(basename((string) $testingDatabase), 'test')) {
            throw new RuntimeException(
                "Refusing to run tests: '{$testingDatabase}' is not a testing database."
            );
        }

        if ($configured !== $testingDatabase
            || $app['config']->get("database.connections.{$connection}.url")) {
            $app['config']->set("database.connections.{$connection}.url", null);
            $app['config']->set("database.connections.{$connection}.database", $testingDatabase);
            DB::purge($connection);

            putenv("DB_DATABASE={$testingDatabase}");
            $_ENV['DB_DATABASE'] = $testingDatabase;
            $_SERVER['DB_DATABASE'] = $testingDatabase;
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Last-line safety guard: never let a test run against the
        // development database, whatever went wrong above.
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
