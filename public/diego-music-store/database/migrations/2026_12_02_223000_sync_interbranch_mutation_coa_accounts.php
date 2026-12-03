<?php

use App\Actions\Branch\EnsureBranchCoaAccounts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('branches') || ! Schema::hasTable('accounts')) {
            return;
        }

        EnsureBranchCoaAccounts::syncAllInterbranchAccounts();
    }

    public function down(): void
    {
        // Non-destructive data sync migration
    }
};

