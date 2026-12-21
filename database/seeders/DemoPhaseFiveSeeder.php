<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class DemoPhaseFiveSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(AccountingService::class);

        foreach (Tenant::all() as $tenant) {
            $service->ensureDefaultAccounts($tenant->id);
        }
    }
}
