<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_tasks', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_tasks', 'type')) {
                $table->string('type', 30)->default('task')->after('branch_id');
                $table->index(['branch_id', 'type'], 'employee_tasks_branch_type_idx');
            }
        });

        Schema::table('employee_tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('employee_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('employee_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('employee_tasks', 'type')) {
                $table->dropIndex('employee_tasks_branch_type_idx');
                $table->dropColumn('type');
            }
        });
    }
};

