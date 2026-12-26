<?php

use App\Models\Account;
use App\Models\Branch;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('operational_types')) {
            Schema::create('operational_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->string('code', 100);
                $table->string('name', 255);
                $table->foreignId('account_id')->nullable()->constrained('accounts')->nullOnDelete();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['branch_id', 'code'], 'operational_types_branch_code_unique');
                $table->unique(['branch_id', 'name'], 'operational_types_branch_name_unique');
            });
        }

        // Backfill default operational types for every existing branch (zero data loss)
        $defaults = [
            'operasional_toko' => 'Operasional Toko',
            'complimentary' => 'Complimentary',
            'csr' => 'CSR',
        ];

        $now = now();
        $branches = Branch::query()->orderBy('id')->get();
        foreach ($branches as $branch) {
            $defaultAccount = Account::query()
                ->where('branch_id', (int) $branch->id)
                ->where('code', '611901001')
                ->where('is_header', false)
                ->first()
                ?? Account::firstOrCreate(
                    [
                        'branch_id' => (int) $branch->id,
                        'code' => '611901001',
                    ],
                    [
                        'name' => 'BEBAN OPERASIONAL STOK',
                        'classification' => 'expense',
                        'normal_balance' => 'debit',
                        'is_header' => false,
                        'is_active' => true,
                    ]
                );
            $defaultAccountId = (int) $defaultAccount->id;

            foreach ($defaults as $code => $name) {
                DB::table('operational_types')->updateOrInsert(
                    [
                        'branch_id' => (int) $branch->id,
                        'code' => $code,
                    ],
                    [
                        'name' => $name,
                        'account_id' => $defaultAccountId,
                        'is_active' => true,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operational_types');
    }
};

