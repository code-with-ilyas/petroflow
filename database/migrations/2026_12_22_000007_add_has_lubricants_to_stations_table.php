<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stations', 'has_lubricants')) {
            Schema::table('stations', function (Blueprint $table) {
                // Existing stations keep lubricants (they already sell
                // them); Super Admin can untick per client afterwards.
                $table->boolean('has_lubricants')->default(true)->after('has_cng');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stations', 'has_lubricants')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->dropColumn('has_lubricants');
            });
        }
    }
};
