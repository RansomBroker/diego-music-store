<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discount_events', function (Blueprint $table) {
            if (! Schema::hasColumn('discount_events', 'included_sale_categories')) {
                $table->json('included_sale_categories')->nullable()->after('included_categories');
            }
        });
    }

    public function down(): void
    {
        Schema::table('discount_events', function (Blueprint $table) {
            if (Schema::hasColumn('discount_events', 'included_sale_categories')) {
                $table->dropColumn('included_sale_categories');
            }
        });
    }
};

