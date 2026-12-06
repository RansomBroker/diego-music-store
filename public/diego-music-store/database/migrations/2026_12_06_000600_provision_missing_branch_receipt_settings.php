<?php

use App\Actions\Branch\ProvisionBranchReceiptSetting;
use App\Models\Branch;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $provisioner = app(ProvisionBranchReceiptSetting::class);

        Branch::query()
            ->whereDoesntHave('receiptSetting')
            ->orderBy('id')
            ->each(function (Branch $branch) use ($provisioner): void {
                $provisioner->execute($branch);
            });
    }

    public function down(): void
    {
        // Non-destructive: keep branch receipt settings intact on rollback
    }
};

