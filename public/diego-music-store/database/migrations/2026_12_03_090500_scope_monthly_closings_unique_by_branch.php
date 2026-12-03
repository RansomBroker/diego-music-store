<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('monthly_closings')) {
            return;
        }

        Schema::table('monthly_closings', function (Blueprint $table) {
            try {
                $table->dropUnique('monthly_closings_period_key_unique');
            } catch (\Throwable $e) {
                // Ignore if already dropped
            }

            $table->unique(['period_key', 'branch_id'], 'monthly_closings_period_branch_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('monthly_closings')) {
            return;
        }

        Schema::table('monthly_closings', function (Blueprint $table) {
            try {
                $table->dropUnique('monthly_closings_period_branch_unique');
            } catch (\Throwable $e) {
                // Ignore
            }

            $table->unique('period_key', 'monthly_closings_period_key_unique');
        });
    }
};

