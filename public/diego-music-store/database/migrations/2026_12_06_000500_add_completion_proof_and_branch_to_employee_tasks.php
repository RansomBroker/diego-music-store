<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_tasks', function (Blueprint $table): void {
            if (! Schema::hasColumn('employee_tasks', 'branch_id')) {
                $table->foreignId('branch_id')
                    ->nullable()
                    ->after('employee_id')
                    ->constrained('branches')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('employee_tasks', 'completion_photo_path')) {
                $table->string('completion_photo_path', 255)
                    ->nullable()
                    ->after('status');
            }

            if (! Schema::hasColumn('employee_tasks', 'completed_at')) {
                $table->timestamp('completed_at')
                    ->nullable()
                    ->after('completion_photo_path');
            }
        });

        // Safe zero-data-loss backfill of branch_id from employees table
        $employeeBranches = DB::table('employees')
            ->whereNotNull('branch_id')
            ->pluck('branch_id', 'id');

        foreach ($employeeBranches as $employeeId => $branchId) {
            DB::table('employee_tasks')
                ->where('employee_id', $employeeId)
                ->whereNull('branch_id')
                ->update(['branch_id' => $branchId]);
        }
    }

    public function down(): void
    {
        Schema::table('employee_tasks', function (Blueprint $table): void {
            if (Schema::hasColumn('employee_tasks', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
            if (Schema::hasColumn('employee_tasks', 'completion_photo_path')) {
                $table->dropColumn('completion_photo_path');
            }
            if (Schema::hasColumn('employee_tasks', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });
    }
};

