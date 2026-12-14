<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sale_items', 'technician_id')) {
            Schema::table('sale_items', function (Blueprint $table): void {
                $table->foreignId('technician_id')
                    ->nullable()
                    ->after('sales_rep_id')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sale_items', 'technician_id')) {
            Schema::table('sale_items', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('technician_id');
            });
        }
    }
};

