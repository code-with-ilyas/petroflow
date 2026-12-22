<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 2 (2.3): one CNG reading per station + product +
     * compressor + date, enforced by the database as well as the
     * code-level modal (same pattern as the Phase 1 meter unique).
     * Resumable: safe to re-run; existing duplicates (if any) keep
     * the earliest reading and remove later duplicates so the
     * unique index can be added without failing on live data.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cng_readings')) {
            return;
        }

        $duplicates = DB::table('cng_readings')
            ->select('station_id', 'product_id', 'compressor_name', 'reading_date', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->groupBy('station_id', 'product_id', 'compressor_name', 'reading_date')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicates as $group) {
            DB::table('cng_readings')
                ->where('station_id', $group->station_id)
                ->where('product_id', $group->product_id)
                ->where('compressor_name', $group->compressor_name)
                ->whereDate('reading_date', $group->reading_date)
                ->where('id', '!=', $group->keep_id)
                ->delete();
        }

        $indexExists = collect(Schema::getIndexes('cng_readings'))
            ->contains(fn ($index) => ($index['name'] ?? null) === 'cng_readings_station_product_comp_date_unique');

        if (! $indexExists) {
            Schema::table('cng_readings', function (Blueprint $table) {
                $table->unique(
                    ['station_id', 'product_id', 'compressor_name', 'reading_date'],
                    'cng_readings_station_product_comp_date_unique'
                );
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('cng_readings')) {
            return;
        }

        $indexExists = collect(Schema::getIndexes('cng_readings'))
            ->contains(fn ($index) => ($index['name'] ?? null) === 'cng_readings_station_product_comp_date_unique');

        if ($indexExists) {
            Schema::table('cng_readings', function (Blueprint $table) {
                $table->dropUnique('cng_readings_station_product_comp_date_unique');
            });
        }
    }
};
