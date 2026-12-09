<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = [
            'cancellation_reason' => fn (Blueprint $table) => $table->string('cancellation_reason', 250)->nullable(),
            'cancellation_request_status' => fn (Blueprint $table) => $table->string('cancellation_request_status', 20)->nullable(),
            'cancellation_requested_at' => fn (Blueprint $table) => $table->timestamp('cancellation_requested_at')->nullable(),
            'cancellation_resolved_at' => fn (Blueprint $table) => $table->timestamp('cancellation_resolved_at')->nullable(),
        ];
        foreach ($columns as $name => $definition) {
            if (!Schema::hasColumn('orders', $name)) {
                Schema::table('orders', $definition);
            }
        }
    }

    public function down(): void
    {
        foreach (['cancellation_reason', 'cancellation_request_status', 'cancellation_requested_at', 'cancellation_resolved_at'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
