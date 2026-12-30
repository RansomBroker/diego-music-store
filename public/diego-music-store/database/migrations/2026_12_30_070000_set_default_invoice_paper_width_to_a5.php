<?php

use App\Models\ReceiptSetting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ReceiptSetting::query()->each(function (ReceiptSetting $setting): void {
            $cats = is_array($setting->category_settings) ? $setting->category_settings : null;
            if (! $cats) {
                return;
            }

            $invoicePaper = $cats['invoice']['paper_width'] ?? 'A4';
            if ($invoicePaper === 'A4') {
                $cats['invoice']['paper_width'] = 'A5';
                $setting->update(['category_settings' => $cats]);
            }
        });
    }

    public function down(): void
    {
        // Non-destructive: preserve per-branch paper width choices on rollback.
    }
};

