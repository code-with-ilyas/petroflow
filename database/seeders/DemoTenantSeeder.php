<?php

namespace Database\Seeders;

use App\Models\Station;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin (Platform Owner, no tenant_id)
        $superAdmin = User::firstOrCreate(
            ['email' => 'net3ilyas@gmail.com'],
            [
                'name' => 'Muhammad Ilyas',
                'password' => Hash::make('Faizan123@!'),
                'is_active' => true,
            ]
        );
        $superAdmin->assignRole('Super Admin');

        // 2. Single Pump Client (1 Station, Lifetime Subscription)
        $singleTenant = Tenant::firstOrCreate(
            ['slug' => 'al-noor-petrol-pump'],
            [
                'name' => 'Al-Noor Petrol Pump',
                'owner_name' => 'Tariq Mahmood',
                'email' => 'single@pso-erp.com',
                'phone' => '0300-1112233',
                'address' => 'GT Road, Gujranwala',
                'pump_mode' => 'single',
                'station_limit' => 1,
                'status' => 'active',
            ]
        );

        $singleStation = Station::firstOrCreate(
            ['tenant_id' => $singleTenant->id, 'code' => 'ANP-01'],
            [
                'name' => 'Al-Noor Filling Station',
                'city' => 'Gujranwala',
                'address' => 'Main GT Road',
                'phone' => '055-3214567',
                'is_active' => true,
                'has_petrol' => true,
                'has_diesel' => true,
                'has_cng' => true,
            ]
        );

        Subscription::firstOrCreate(
            ['tenant_id' => $singleTenant->id, 'plan_name' => 'Lifetime Single Pump'],
            [
                'billing_type' => 'lifetime',
                'amount' => 150000,
                'starts_at' => now(),
                'status' => 'active',
            ]
        );

        $singleOwner = User::firstOrCreate(
            ['email' => 'single@pso-erp.com'],
            [
                'tenant_id' => $singleTenant->id,
                'current_station_id' => $singleStation->id,
                'name' => 'Tariq Mahmood',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $singleOwner->assignRole('Business Owner');
        $singleOwner->stations()->syncWithoutDetaching([$singleStation->id => ['is_primary' => true]]);

        // 3. Multiple Pump Client (Limit 3 Stations, 2 Active Stations)
        $multiTenant = Tenant::firstOrCreate(
            ['slug' => 'pso-highway-network'],
            [
                'name' => 'PSO Highway Network',
                'owner_name' => 'Salman Qureshi',
                'email' => 'multi@pso-erp.com',
                'phone' => '0321-9876543',
                'address' => 'Lahore - Islamabad M2',
                'pump_mode' => 'multiple',
                'station_limit' => 3,
                'status' => 'active',
            ]
        );

        $mainBranch = Station::firstOrCreate(
            ['tenant_id' => $multiTenant->id, 'code' => 'PHN-01'],
            [
                'name' => 'Main Branch',
                'city' => 'Lahore',
                'address' => 'Thokar Niaz Baig',
                'is_active' => true,
                'has_petrol' => true,
                'has_diesel' => true,
                'has_cng' => true,
            ]
        );

        $highwayBranch = Station::firstOrCreate(
            ['tenant_id' => $multiTenant->id, 'code' => 'PHN-02'],
            [
                'name' => 'Highway Branch',
                'city' => 'Sheikhupura',
                'address' => 'M2 Service Area',
                'is_active' => true,
                'has_petrol' => true,
                'has_diesel' => true,
                'has_cng' => false,
            ]
        );

        Subscription::firstOrCreate(
            ['tenant_id' => $multiTenant->id, 'plan_name' => 'Lifetime Multi-Pump'],
            [
                'billing_type' => 'lifetime',
                'amount' => 350000,
                'starts_at' => now(),
                'status' => 'active',
            ]
        );

        $multiOwner = User::firstOrCreate(
            ['email' => 'multi@pso-erp.com'],
            [
                'tenant_id' => $multiTenant->id,
                'current_station_id' => $mainBranch->id,
                'name' => 'Salman Qureshi',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $multiOwner->assignRole('Business Owner');
        $multiOwner->stations()->syncWithoutDetaching([
            $mainBranch->id => ['is_primary' => true],
            $highwayBranch->id => ['is_primary' => false],
        ]);
    }
}
