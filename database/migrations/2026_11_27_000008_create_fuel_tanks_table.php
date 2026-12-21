<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_tanks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('capacity', 14, 2);
            $table->decimal('current_stock', 14, 2)->default(0);
            $table->decimal('minimum_stock_alert', 14, 2)->default(1000);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['tenant_id', 'station_id']);
        });

        Schema::create('tank_dip_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('tank_id')->constrained('fuel_tanks')->cascadeOnDelete();
            $table->decimal('dip_mm', 10, 2)->nullable();
            $table->decimal('book_stock', 14, 2);
            $table->decimal('measured_stock', 14, 2);
            $table->decimal('variance', 14, 2);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('reading_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tank_dip_readings');
        Schema::dropIfExists('fuel_tanks');
    }
};
