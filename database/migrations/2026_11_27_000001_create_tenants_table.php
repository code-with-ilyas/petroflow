<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('owner_name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->enum('pump_mode', ['single', 'multiple'])->default('single');
            $table->unsignedInteger('station_limit')->nullable()->comment('1 for single, N for multiple, null for unlimited');
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'pump_mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
