<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            if (! Schema::hasColumn('sales', 'operational_purpose')) {
                $table->string('operational_purpose', 255)->nullable()->after('is_operational_only');
            }
            if (! Schema::hasColumn('sales', 'operational_recipient')) {
                $table->string('operational_recipient', 255)->nullable()->after('operational_purpose');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('sales', 'operational_recipient')) {
                $columns[] = 'operational_recipient';
            }
            if (Schema::hasColumn('sales', 'operational_purpose')) {
                $columns[] = 'operational_purpose';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

