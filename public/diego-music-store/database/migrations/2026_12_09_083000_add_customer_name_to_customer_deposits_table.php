<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_deposits', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_id')->nullable()->change();
            if (! Schema::hasColumn('customer_deposits', 'customer_name')) {
                $table->string('customer_name', 255)->nullable()->after('customer_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('customer_deposits', function (Blueprint $table) {
            if (Schema::hasColumn('customer_deposits', 'customer_name')) {
                $table->dropColumn('customer_name');
            }
        });
    }
};

