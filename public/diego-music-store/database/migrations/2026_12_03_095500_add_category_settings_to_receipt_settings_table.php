<?php

use App\Models\ReceiptSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('receipt_settings')) {
            return;
        }

        if (! Schema::hasColumn('receipt_settings', 'category_settings')) {
            Schema::table('receipt_settings', function (Blueprint $table) {
                $table->json('category_settings')->nullable()->after('paper_width');
            });
        }

        // Backfill default per-category settings for existing branch receipt_settings
        foreach (ReceiptSetting::all() as $setting) {
            if (empty($setting->category_settings)) {
                $setting->category_settings = ReceiptSetting::defaultCategorySettings($setting->paper_width ?: '80mm');
                $setting->save();
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('receipt_settings') && Schema::hasColumn('receipt_settings', 'category_settings')) {
            Schema::table('receipt_settings', function (Blueprint $table) {
                $table->dropColumn('category_settings');
            });
        }
    }
};

