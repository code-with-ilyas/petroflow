<?php

namespace Database\Seeders;

use App\Models\Dispenser;
use App\Models\FuelTank;
use App\Models\Nozzle;
use App\Models\Product;
use App\Models\Station;
use Illuminate\Database\Seeder;

class DemoPhaseThreeSeeder extends Seeder
{
    public function run(): void
    {
        $stations = Station::all();

        foreach ($stations as $station) {
            $petrol = Product::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'Super Petrol'],
                [
                    'category' => 'petrol',
                    'unit' => 'Litre',
                    'purchase_price' => 255.00,
                    'selling_price' => 268.00,
                    'current_stock' => 15600.00,
                    'minimum_stock_alert' => 3000.00,
                ]
            );

            $diesel = Product::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'High Speed Diesel'],
                [
                    'category' => 'diesel',
                    'unit' => 'Litre',
                    'purchase_price' => 264.00,
                    'selling_price' => 278.00,
                    'current_stock' => 14200.00,
                    'minimum_stock_alert' => 3000.00,
                ]
            );

            $cng = null;
            if ($station->has_cng) {
                $cng = Product::firstOrCreate(
                    ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'CNG Gas'],
                    [
                        'category' => 'cng',
                        'unit' => 'Kg',
                        'purchase_price' => 180.00,
                        'selling_price' => 210.00,
                        'current_stock' => 9800.00,
                        'minimum_stock_alert' => 1500.00,
                    ]
                );
            }

            Product::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'PSO Carient 10W-40 (4L)'],
                [
                    'category' => 'engine_oil',
                    'unit' => 'Bottle',
                    'purchase_price' => 4200.00,
                    'selling_price' => 4850.00,
                    'current_stock' => 45.00,
                    'minimum_stock_alert' => 10.00,
                ]
            );

            $petrolTank = FuelTank::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'Tank 1 — Super Petrol'],
                [
                    'product_id' => $petrol->id,
                    'capacity' => 20000.00,
                    'current_stock' => 15600.00,
                    'minimum_stock_alert' => 3000.00,
                ]
            );

            $dieselTank = FuelTank::firstOrCreate(
                ['tenant_id' => $station->tenant_id, 'station_id' => $station->id, 'name' => 'Tank 2 — Diesel'],
                [
                    'product_id' => $diesel->id,
                    'capacity' => 20000.00,
                    'current_stock' => 14200.00,
                    'minimum_stock_alert' => 3000.00,
                ]
            );

            $dispenser = Dispenser::firstOrCreate(
                ['station_id' => $station->id, 'code' => 'DISP-01'],
                [
                    'tenant_id' => $station->tenant_id,
                    'name' => 'Dispenser Unit 1',
                ]
            );

            Nozzle::firstOrCreate(
                ['dispenser_id' => $dispenser->id, 'nozzle_number' => 'N1'],
                [
                    'tenant_id' => $station->tenant_id,
                    'station_id' => $station->id,
                    'tank_id' => $petrolTank->id,
                    'product_id' => $petrol->id,
                    'name' => 'Petrol Nozzle 1',
                    'current_reading' => 12500.00,
                ]
            );

            Nozzle::firstOrCreate(
                ['dispenser_id' => $dispenser->id, 'nozzle_number' => 'N2'],
                [
                    'tenant_id' => $station->tenant_id,
                    'station_id' => $station->id,
                    'tank_id' => $dieselTank->id,
                    'product_id' => $diesel->id,
                    'name' => 'Diesel Nozzle 2',
                    'current_reading' => 8400.00,
                ]
            );
        }
    }
}
