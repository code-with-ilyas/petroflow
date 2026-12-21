<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->string('trip_no', 50)->unique();
            $table->string('driver_name');
            $table->string('driver_phone', 50)->nullable();
            $table->string('vehicle_no', 50);
            $table->string('route_from');
            $table->string('route_to');
            $table->date('trip_date');
            $table->decimal('litres_issued', 12, 2)->default(0);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('fuel_amount', 14, 2)->default(0);
            $table->decimal('trip_allowance', 14, 2)->default(0);
            $table->string('payment_method', 30)->default('cash');
            $table->string('status', 20)->default('ongoing');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_trips');
    }
};
