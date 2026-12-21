<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->string('default_route_from')->nullable()->after('vehicle_no');
            $table->string('default_route_to')->nullable()->after('default_route_from');
            $table->decimal('default_allowance', 14, 2)->default(0)->after('default_route_to');
        });
    }

    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
            $table->dropColumn(['default_route_from', 'default_route_to', 'default_allowance']);
        });
    }
};
