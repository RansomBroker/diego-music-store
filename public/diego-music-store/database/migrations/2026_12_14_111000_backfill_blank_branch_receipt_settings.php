<?php

use App\Actions\Branch\ProvisionBranchReceiptSetting;
use App\Models\Branch;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(ProvisionBranchReceiptSetting::class);

        foreach (Branch::query()->orderBy('id')->get() as $branch) {
            $provisioner->execute($branch, repairIfBlank: true);
        }
    }

    public function down(): void
    {
        // Safe data backfill migration: nothing to roll back.
    }
};

