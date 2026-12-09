<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('order_stock_deductions', 'total_ingredient_cost')) {
            Schema::table('order_stock_deductions', fn (Blueprint $table) => $table->decimal('total_ingredient_cost', 18, 2)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('order_stock_deductions', 'total_ingredient_cost')) {
            Schema::table('order_stock_deductions', fn (Blueprint $table) => $table->dropColumn('total_ingredient_cost'));
        }
    }
};
