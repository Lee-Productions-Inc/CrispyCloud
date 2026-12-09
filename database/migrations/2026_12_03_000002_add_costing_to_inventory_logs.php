<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('inventory_logs', 'unit_cost_at_movement')) {
            Schema::table('inventory_logs', fn (Blueprint $table) => $table->decimal('unit_cost_at_movement', 14, 4)->nullable());
        }
        if (!Schema::hasColumn('inventory_logs', 'total_cost')) {
            Schema::table('inventory_logs', fn (Blueprint $table) => $table->decimal('total_cost', 18, 2)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_logs', 'total_cost')) {
            Schema::table('inventory_logs', fn (Blueprint $table) => $table->dropColumn('total_cost'));
        }
        if (Schema::hasColumn('inventory_logs', 'unit_cost_at_movement')) {
            Schema::table('inventory_logs', fn (Blueprint $table) => $table->dropColumn('unit_cost_at_movement'));
        }
    }
};
