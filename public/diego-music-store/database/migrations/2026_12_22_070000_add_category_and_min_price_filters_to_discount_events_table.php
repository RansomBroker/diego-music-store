<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('discount_events', function (Blueprint $table) {
            $table->json('included_categories')->nullable()->after('max_discount_amount');
            $table->unsignedBigInteger('min_product_price')->nullable()->after('included_categories');
        });
    }

    public function down(): void
    {
        Schema::table('discount_events', function (Blueprint $table) {
            $table->dropColumn(['included_categories', 'min_product_price']);
        });
    }
};

