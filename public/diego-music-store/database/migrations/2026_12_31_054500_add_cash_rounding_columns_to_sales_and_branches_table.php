<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            if (! Schema::hasColumn('sales', 'rounding_amount')) {
                $table->integer('rounding_amount')->default(0)->after('tax_amount');
            }
        });

        Schema::table('branches', function (Blueprint $table): void {
            if (! Schema::hasColumn('branches', 'cash_rounding_direction')) {
                $table->string('cash_rounding_direction', 10)->default('up');
            }
            if (! Schema::hasColumn('branches', 'cash_rounding_unit')) {
                $table->unsignedInteger('cash_rounding_unit')->default(100);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            if (Schema::hasColumn('sales', 'rounding_amount')) {
                $table->dropColumn('rounding_amount');
            }
        });

        Schema::table('branches', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('branches', 'cash_rounding_unit') ? 'cash_rounding_unit' : null,
                Schema::hasColumn('branches', 'cash_rounding_direction') ? 'cash_rounding_direction' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

