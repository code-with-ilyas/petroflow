<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\DriverTrip;
use App\Models\MonthlyStockReport;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PhaseTwelveTripsAndStockReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_driver_trip_dispatches_fuel_sale_updates_stock_and_prints_slip(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $product = Product::where('tenant_id', $owner->tenant_id)
            ->where('category', 'diesel')
            ->firstOrFail();
        $initialStock = (float) $product->current_stock;

        $this->post(route('trips.store'), [
            'station_id' => $product->station_id,
            'driver_name' => 'Muhammad Usman',
            'driver_phone' => '0300-1234567',
            'vehicle_no' => 'TLP-452',
            'route_from' => 'Lahore Pump',
            'route_to' => 'Multan Depot',
            'trip_date' => now()->toDateString(),
            'product_id' => $product->id,
            'litres_issued' => 50,
            'unit_price' => 280,
            'trip_allowance' => 1500,
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $trip = DriverTrip::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->assertNotNull($trip->sale_id);
        $this->assertEquals(14000.0, (float) $trip->fuel_amount);
        $this->assertEquals($initialStock - 50, (float) $product->fresh()->current_stock);

        $this->assertDatabaseHas('sales', [
            'id' => $trip->sale_id,
            'status' => 'completed',
            'total_amount' => 14000.00,
        ]);

        $this->get(route('trips.print', $trip))
            ->assertStatus(200)
            ->assertSee('Muhammad Usman')
            ->assertSee('TLP-452')
            ->assertSee('14,000.00');

        $this->post(route('trips.status', $trip), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertEquals('completed', $trip->fresh()->status);
    }

    public function test_month_end_stock_report_snapshot_command_and_print_work(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $month = now()->format('Y-m');

        $this->get(route('reports.stock', ['month' => $month]))
            ->assertStatus(200)
            ->assertSee('Current &amp; Month-End Stock Report', false);

        $this->post(route('reports.stock.snapshot'), ['month' => $month])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('monthly_stock_reports', [
            'tenant_id' => $owner->tenant_id,
            'report_month' => $month,
        ]);

        $this->artisan('stock:month-end-report', ['--month' => $month])
            ->assertExitCode(0);

        $this->assertGreaterThan(0, MonthlyStockReport::where('report_month', $month)->count());

        $this->get(route('reports.stock.print', ['month' => $month]))
            ->assertStatus(200)
            ->assertSee('Current &amp; Month-End Stock Report', false);
    }

    public function test_saved_driver_crud_and_trip_linking_work(): void
    {
        $owner = User::where('email', 'single@pso-erp.com')->firstOrFail();
        $this->actingAs($owner);

        $station = $owner->accessibleStations()->firstOrFail();

        $this->post(route('drivers.store'), [
            'station_id' => $station->id,
            'name' => 'Kamran Driver',
            'phone' => '0311-9988776',
            'vehicle_no' => 'kht-778',
            'cnic' => '35202-1112223-1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $driver = Driver::where('tenant_id', $owner->tenant_id)->latest('id')->firstOrFail();
        $this->assertEquals('KHT-778', $driver->vehicle_no);

        $this->get(route('drivers.edit', $driver))
            ->assertStatus(200)
            ->assertSee('Kamran Driver');

        $this->post(route('drivers.update', $driver), [
            'station_id' => $station->id,
            'name' => 'Kamran Updated',
            'phone' => '0311-0000000',
            'vehicle_no' => 'KHT-999',
            'default_route_from' => 'Lahore Pump',
            'default_route_to' => 'Multan Depot',
            'default_allowance' => 1200,
        ])->assertRedirect(route('drivers.index'));

        $this->assertEquals('Kamran Updated', $driver->fresh()->name);

        // Dispatch trip selecting ONLY saved driver without typing name/vehicle/route
        $this->post(route('trips.store'), [
            'station_id' => $station->id,
            'driver_id' => $driver->id,
            'trip_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('driver_trips', [
            'driver_id' => $driver->id,
            'driver_name' => 'Kamran Updated',
            'vehicle_no' => 'KHT-999',
            'route_from' => 'Lahore Pump',
            'route_to' => 'Multan Depot',
            'trip_allowance' => 1200.00,
        ]);
    }
}
