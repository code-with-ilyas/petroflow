<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dispensers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['station_id', 'code']);
        });

        Schema::create('nozzles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('dispenser_id')->constrained('dispensers')->cascadeOnDelete();
            $table->foreignId('tank_id')->nullable()->constrained('fuel_tanks')->nullOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->string('nozzle_number', 30);
            $table->decimal('current_reading', 16, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['dispenser_id', 'nozzle_number']);
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('nozzle_id')->constrained('nozzles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->decimal('previous_reading', 16, 2);
            $table->decimal('current_reading', 16, 2);
            $table->decimal('quantity_sold', 14, 2);
            $table->decimal('rate', 12, 2);
            $table->decimal('total_amount', 14, 2);
            $table->date('reading_date');
            $table->string('shift_label', 50)->default('Morning');
            $table->boolean('is_rollover')->default(false);
            $table->boolean('is_replacement')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'station_id', 'reading_date']);
        });

        Schema::create('cng_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('compressor_name');
            $table->decimal('previous_meter', 16, 2);
            $table->decimal('current_meter', 16, 2);
            $table->decimal('kg_sold', 14, 2);
            $table->decimal('rate', 12, 2);
            $table->decimal('total_amount', 14, 2);
            $table->decimal('pressure_bar', 8, 2)->nullable();
            $table->date('reading_date');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tenant_id', 'station_id', 'reading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cng_readings');
        Schema::dropIfExists('meter_readings');
        Schema::dropIfExists('nozzles');
        Schema::dropIfExists('dispensers');
    }
};
