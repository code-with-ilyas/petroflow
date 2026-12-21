<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_stock_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('station_id')->constrained()->cascadeOnDelete();
            $table->string('report_month', 7); // YYYY-MM
            $table->unsignedInteger('total_products')->default(0);
            $table->decimal('total_stock_qty', 14, 2)->default(0);
            $table->decimal('total_cost_value', 14, 2)->default(0);
            $table->decimal('total_retail_value', 14, 2)->default(0);
            $table->json('snapshot_data');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['tenant_id', 'station_id', 'report_month'], 'monthly_stock_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_stock_reports');
    }
};
