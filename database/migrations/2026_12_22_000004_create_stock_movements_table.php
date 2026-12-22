<?php

use App\Services\StockLedgerService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3 (3.1/3.2): stock movement ledger + weighted-average cost.
     *
     * - stock_movements records every product/tank stock change with a
     *   running balance, so ledger balance always equals current stock.
     * - products.average_cost is the weighted-average unit cost used
     *   for COGS journals; existing products start from purchase_price.
     * - Opening balances are backfilled from current stock (and the
     *   Inventory account is trued-up to stock value at average cost)
     *   so day one reconciles. Resumable / idempotent.
     */
    public function up(): void
    {
        if (! Schema::hasTable('stock_movements')) {
            Schema::create('stock_movements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('station_id')->nullable()->constrained('stations')->nullOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('tank_id')->nullable()->constrained('fuel_tanks')->nullOnDelete();
                $table->string('movement_type', 30);
                $table->decimal('qty_in', 14, 2)->default(0);
                $table->decimal('qty_out', 14, 2)->default(0);
                $table->decimal('balance_after', 14, 2)->default(0);
                $table->decimal('tank_qty_in', 14, 2)->default(0);
                $table->decimal('tank_qty_out', 14, 2)->default(0);
                $table->decimal('tank_balance_after', 14, 2)->nullable();
                $table->decimal('unit_cost', 14, 4)->default(0);
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->string('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['tenant_id', 'product_id', 'created_at'], 'stock_mov_tenant_product_idx');
                $table->index(['tenant_id', 'tank_id', 'created_at'], 'stock_mov_tenant_tank_idx');
                $table->index(['reference_type', 'reference_id'], 'stock_mov_reference_idx');
            });
        }

        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'average_cost')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('average_cost', 14, 4)->default(0)->after('purchase_price');
            });

            DB::table('products')->where('average_cost', 0)
                ->update(['average_cost' => DB::raw('purchase_price')]);
        }

        if (Schema::hasTable('tenants') && Schema::hasTable('products')) {
            app(StockLedgerService::class)->backfillOpeningBalances();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');

        if (Schema::hasTable('products') && Schema::hasColumn('products', 'average_cost')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('average_cost');
            });
        }
    }
};
