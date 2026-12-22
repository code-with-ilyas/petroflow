<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 1 (1.5): one meter reading per nozzle + date + shift,
     * enforced by the database as well as the code-level modal.
     * Resumable: safe to re-run; existing duplicates (if any) keep
     * the earliest reading and remove later duplicates so the
     * unique index can be added without failing on live data.
     */
    public function up(): void
    {
        if (! Schema::hasTable('meter_readings')) {
            return;
        }

        // Remove later duplicates, keeping the earliest row per group.
        $duplicates = DB::table('meter_readings')
            ->select('nozzle_id', 'reading_date', 'shift_label', DB::raw('MIN(id) as keep_id'), DB::raw('COUNT(*) as total'))
            ->groupBy('nozzle_id', 'reading_date', 'shift_label')
            ->having('total', '>', 1)
            ->get();

        foreach ($duplicates as $group) {
            DB::table('meter_readings')
                ->where('nozzle_id', $group->nozzle_id)
                ->whereDate('reading_date', $group->reading_date)
                ->where('shift_label', $group->shift_label)
                ->where('id', '!=', $group->keep_id)
                ->delete();
        }

        $indexExists = collect(Schema::getIndexes('meter_readings'))
            ->contains(fn ($index) => ($index['name'] ?? null) === 'meter_readings_nozzle_date_shift_unique');

        if (! $indexExists) {
            Schema::table('meter_readings', function (Blueprint $table) {
                $table->unique(['nozzle_id', 'reading_date', 'shift_label'], 'meter_readings_nozzle_date_shift_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('meter_readings')) {
            return;
        }

        $indexExists = collect(Schema::getIndexes('meter_readings'))
            ->contains(fn ($index) => ($index['name'] ?? null) === 'meter_readings_nozzle_date_shift_unique');

        if ($indexExists) {
            Schema::table('meter_readings', function (Blueprint $table) {
                $table->dropUnique('meter_readings_nozzle_date_shift_unique');
            });
        }
    }
};
