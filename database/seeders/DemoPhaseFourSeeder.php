<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\FinancialAccount;
use App\Models\Station;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DemoPhaseFourSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Station::all() as $station) {
            FinancialAccount::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'Station Cash Drawer'],
                ['type' => 'cash', 'balance' => 150000.00]
            );

            FinancialAccount::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'HBL Business Account'],
                ['type' => 'bank', 'bank_name' => 'HBL', 'account_number' => 'PK00HABB0011223344', 'balance' => 500000.00]
            );

            Supplier::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'PSO Depot Supply'],
                ['company' => 'Pakistan State Oil', 'phone' => '0800-03000', 'balance' => 0.00]
            );

            Customer::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'Al-Karam Logistics'],
                ['phone' => '0300-5556677', 'vehicle_no' => 'LEA-9988', 'credit_limit' => 200000.00, 'balance' => 25000.00]
            );
        }
    }
}
