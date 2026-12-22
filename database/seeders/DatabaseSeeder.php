<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Phase 1 (1.6) production guard: demo tenants/users are only
     * seeded when SEED_DEMO=true AND the environment is not
     * production. In production only roles/permissions and one
     * Super Admin (from SUPER_ADMIN_* in .env) are created.
     */
    public function run(): void
    {
        $this->call([
            RoleAndPermissionSeeder::class,
        ]);

        $seedDemo = filter_var(env('SEED_DEMO', false), FILTER_VALIDATE_BOOLEAN)
            && ! app()->environment('production');

        if ($seedDemo) {
            $this->call([
                DemoTenantSeeder::class,
                DemoPhaseThreeSeeder::class,
                DemoPhaseFourSeeder::class,
                DemoPhaseFiveSeeder::class,
            ]);

            // Phase 3: opening stock-ledger balances for demo data so
            // ledger balance equals seeded stock from day one.
            app(\App\Services\StockLedgerService::class)->backfillOpeningBalances();

            return;
        }

        $this->seedSuperAdminFromEnv();
    }

    private function seedSuperAdminFromEnv(): void
    {
        $email = env('SUPER_ADMIN_EMAIL');
        $password = env('SUPER_ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('SUPER_ADMIN_EMAIL / SUPER_ADMIN_PASSWORD .env mein nahi hain — Super Admin nahi bana.');

            return;
        }

        $superAdmin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
                'password' => Hash::make($password),
                'is_active' => true,
            ]
        );

        $superAdmin->assignRole('Super Admin');
    }
}
