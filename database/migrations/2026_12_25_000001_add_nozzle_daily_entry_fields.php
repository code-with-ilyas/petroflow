<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stations')) {
            Schema::table('stations', function (Blueprint $table) {
                if (! Schema::hasColumn('stations', 'has_hobc')) {
                    $table->boolean('has_hobc')->default(false);
                }
                if (! Schema::hasColumn('stations', 'nozzle_entry_mode')) {
                    // one_shift = roz ek entry; shift_wise = Morning/Evening/Night.
                    $table->string('nozzle_entry_mode', 20)->default('one_shift');
                }
            });
        }

        if (Schema::hasTable('meter_readings')) {
            Schema::table('meter_readings', function (Blueprint $table) {
                if (! Schema::hasColumn('meter_readings', 'gross_quantity')) {
                    $table->decimal('gross_quantity', 14, 2)->default(0);
                }
                if (! Schema::hasColumn('meter_readings', 'test_quantity')) {
                    // Testing litre wapas tank mein jata hai, sale se minus.
                    $table->decimal('test_quantity', 14, 2)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('meter_readings')) {
            Schema::table('meter_readings', function (Blueprint $table) {
                foreach (['gross_quantity', 'test_quantity'] as $column) {
                    if (Schema::hasColumn('meter_readings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('stations')) {
            Schema::table('stations', function (Blueprint $table) {
                foreach (['has_hobc', 'nozzle_entry_mode'] as $column) {
                    if (Schema::hasColumn('stations', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
