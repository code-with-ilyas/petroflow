<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stations') && ! Schema::hasColumn('stations', 'closing_lock_enabled')) {
            Schema::table('stations', function (Blueprint $table) {
                // Default off: tick ho to approved closing lock lagega, warna nahi.
                $table->boolean('closing_lock_enabled')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stations') && Schema::hasColumn('stations', 'closing_lock_enabled')) {
            Schema::table('stations', function (Blueprint $table) {
                $table->dropColumn('closing_lock_enabled');
            });
        }
    }
};
