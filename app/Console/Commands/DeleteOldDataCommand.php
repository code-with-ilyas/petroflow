<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Safely delete old/demo business data from the whole software so the
 * client can start fresh, without touching accounts or settings.
 *
 *   php artisan old-data:delete           list only (nothing deleted)
 *   php artisan old-data:delete --force   safety backup, then delete
 *   php artisan old-data:delete --all     list incl. setup/master data
 *   php artisan old-data:delete --all --force
 *
 * Default scope is old transactions/hisaab only (sales, purchases,
 * daily entries, cash book, expenses, udhar payments, readings,
 * stock movements, journal, reports, notifications, audit log).
 * Setup stays: products, tanks, dispensers/nozzles, customers and
 * suppliers stay, but their stock/balance is reset to zero so the
 * fresh start is clean. Nozzle current_reading is kept because it is
 * the physical meter reading, not old hisaab.
 *
 * --all additionally deletes setup/master records (customers,
 * suppliers, drivers, nozzles, dispensers, tanks, products).
 *
 * Always kept, in every mode: users (Super Admin included), tenants/
 * client accounts, stations, subscriptions, site settings, roles and
 * permissions, chart of accounts, financial accounts (balance reset
 * to zero) and cash book entry names.
 */
class DeleteOldDataCommand extends Command
{
    protected $signature = 'old-data:delete
        {--force : Actually delete (without this, only a list is shown)}
        {--all : Also delete setup/master data (customers, suppliers, drivers, nozzles, dispensers, tanks, products)}
        {--no-backup : Skip the automatic safety backup (not recommended)}';

    protected $description = 'List old business data, and with --force delete it (safety backup first; accounts/settings kept)';

    /** Old hisaab/transactions, children first. */
    private const TRANSACTION_TABLES = [
        'journal_entry_lines',
        'journal_entries',
        'purchase_returns',
        'supplier_payments',
        'purchases',
        'customer_payments',
        'sales',
        'daily_sale_payments',
        'cash_book_entries',
        'meter_readings',
        'cng_readings',
        'tank_dip_readings',
        'stock_movements',
        'product_price_histories',
        'expenses',
        'driver_trips',
        'daily_closings',
        'shifts',
        'monthly_stock_reports',
        'subscription_payments',
        'user_notifications',
        'audit_logs',
    ];

    /** Setup/master records, only deleted with --all. */
    private const MASTER_TABLES = [
        'customers',
        'suppliers',
        'drivers',
        'nozzles',
        'dispensers',
        'fuel_tanks',
        'products',
    ];

    /** Balances/stock reset to zero when their records are kept. */
    private const RESETS = [
        'products' => ['current_stock', 'average_cost'],
        'fuel_tanks' => ['current_stock'],
        'customers' => ['balance'],
        'suppliers' => ['balance'],
        'financial_accounts' => ['balance'],
    ];

    public function handle(BackupService $backups): int
    {
        $all = (bool) $this->option('all');
        $tables = array_values(array_filter(
            array_merge(self::TRANSACTION_TABLES, $all ? self::MASTER_TABLES : []),
            fn (string $table) => Schema::hasTable($table)
        ));

        $rows = [];
        $total = 0;
        foreach ($tables as $table) {
            $count = DB::table($table)->count();
            $total += $count;
            $rows[] = [$table, number_format($count)];
        }

        $this->info($all
            ? 'Old data (transactions + setup/master data):'
            : 'Old data (transactions/hisaab only, setup kept):');
        $this->table(['Table', 'Records'], $rows);
        $this->info('Total records: ' . number_format($total));
        $this->line('Kept safe: users (Super Admin included), client accounts, stations, '
            . 'subscriptions, site settings, roles/permissions, chart of accounts, '
            . 'financial accounts and cash book entry names.');
        if (! $all) {
            $this->line('Products, tanks, nozzles, customers and suppliers stay; '
                . 'their stock/balance will reset to zero. Nozzle meter reading stays.');
        }

        if (! $this->option('force')) {
            $this->warn('Nothing deleted. To delete this old data, run:');
            $this->line('php artisan old-data:delete' . ($all ? ' --all' : '') . ' --force');

            return self::SUCCESS;
        }

        if (! $this->option('no-backup')) {
            $path = $backups->writeFullBackupFile('pre_old_data_delete');
            $this->info('Safety backup written: ' . $path);
        }

        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($tables, $all) {
                foreach ($tables as $table) {
                    DB::table($table)->delete();
                }

                foreach (self::RESETS as $table => $columns) {
                    if ($all && in_array($table, self::MASTER_TABLES, true)) {
                        continue;
                    }
                    if (! Schema::hasTable($table)) {
                        continue;
                    }
                    $values = [];
                    foreach ($columns as $column) {
                        if (Schema::hasColumn($table, $column)) {
                            $values[$column] = 0;
                        }
                    }
                    if ($values) {
                        DB::table($table)->update($values);
                    }
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('Old data deleted: ' . number_format($total) . ' records. '
            . 'Accounts, settings and login are safe — software is ready for a fresh start.');

        return self::SUCCESS;
    }
}
