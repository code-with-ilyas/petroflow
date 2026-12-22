<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('products','image_path')) Schema::table('products', fn(Blueprint $t)=>$t->string('image_path')->nullable());
  if (!Schema::hasColumn('sales','discount_amount')) Schema::table('sales', fn(Blueprint $t)=>$t->decimal('discount_amount',14,2)->default(0));
  if (!Schema::hasColumn('sales','received_amount')) Schema::table('sales', fn(Blueprint $t)=>$t->decimal('received_amount',14,2)->nullable());
  // Multi-item POS: several sale rows share one invoice_no.
  try { Schema::table('sales', fn(Blueprint $t)=>$t->dropUnique(['tenant_id','invoice_no'])); } catch (\Throwable) {}
  try { Schema::table('sales', fn(Blueprint $t)=>$t->index(['tenant_id','invoice_no'])); } catch (\Throwable) {}
 }
 public function down(): void {}
};
