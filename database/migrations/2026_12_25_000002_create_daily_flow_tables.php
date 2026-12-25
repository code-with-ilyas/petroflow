<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('daily_sale_payments')) {
            Schema::create('daily_sale_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('station_id')->constrained()->cascadeOnDelete();
                $table->date('sale_date');
                $table->string('shift_label', 50)->default('Daily');
                $table->decimal('fuel_total', 14, 2)->default(0);
                $table->decimal('lub_total', 14, 2)->default(0);
                $table->decimal('total_amount', 14, 2)->default(0);
                $table->decimal('cash_amount', 14, 2)->default(0);
                $table->decimal('pso_card_amount', 14, 2)->default(0);
                $table->decimal('bank_amount', 14, 2)->default(0);
                $table->decimal('udhar_amount', 14, 2)->default(0);
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['tenant_id', 'station_id', 'sale_date', 'shift_label'], 'daily_sale_pay_unique');
            });
        }
        if (! Schema::hasTable('cash_book_entries')) {
            Schema::create('cash_book_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->foreignId('station_id')->constrained()->cascadeOnDelete();
                $table->date('entry_date');
                $table->string('party_name');
                $table->string('entry_type', 50)->default('Cash');
                $table->decimal('debit', 14, 2)->default(0);
                $table->decimal('credit', 14, 2)->default(0);
                $table->string('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['tenant_id', 'station_id', 'entry_date'], 'cash_book_date_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_book_entries');
        Schema::dropIfExists('daily_sale_payments');
    }
};
