<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loyalty_settings')) {
            Schema::create('loyalty_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->unique()->constrained('branches')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(true);
                $table->unsignedBigInteger('earn_spend_amount')->default(50000);
                $table->unsignedInteger('earn_points')->default(1);
                $table->unsignedBigInteger('point_value_rupiah')->default(1000);
                $table->unsignedBigInteger('min_spend_to_redeem')->default(200000);
                $table->unsignedInteger('default_membership_days')->nullable()->default(365);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('customer_branch_loyalties')) {
            Schema::create('customer_branch_loyalties', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->boolean('is_active')->default(true);
                $table->integer('points_balance')->default(0);
                $table->date('joined_at')->nullable();
                $table->date('expires_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['branch_id', 'customer_id'], 'cbl_branch_customer_unique');
                $table->index(['branch_id', 'is_active', 'expires_at'], 'cbl_branch_active_expires_idx');
            });
        }

        if (! Schema::hasTable('loyalty_point_transactions')) {
            Schema::create('loyalty_point_transactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('customer_branch_loyalty_id')->constrained('customer_branch_loyalties')->cascadeOnDelete();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->foreignId('sales_return_id')->nullable()->constrained('sales_returns')->nullOnDelete();
                $table->string('type', 40);
                $table->integer('points');
                $table->integer('balance_before');
                $table->integer('balance_after');
                $table->bigInteger('monetary_value')->default(0);
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['branch_id', 'customer_id', 'created_at'], 'lpt_branch_customer_created_idx');
                $table->index(['sale_id'], 'lpt_sale_id_idx');
                $table->index(['sales_return_id'], 'lpt_sales_return_id_idx');
            });
        }

        Schema::table('sales', function (Blueprint $table): void {
            if (! Schema::hasColumn('sales', 'loyalty_points_earned')) {
                $table->integer('loyalty_points_earned')->default(0)->after('discount_amount');
            }
            if (! Schema::hasColumn('sales', 'loyalty_points_redeemed')) {
                $table->integer('loyalty_points_redeemed')->default(0)->after('loyalty_points_earned');
            }
            if (! Schema::hasColumn('sales', 'loyalty_discount_amount')) {
                $table->bigInteger('loyalty_discount_amount')->default(0)->after('loyalty_points_redeemed');
            }
            if (! Schema::hasColumn('sales', 'loyalty_points_balance_after')) {
                $table->integer('loyalty_points_balance_after')->nullable()->after('loyalty_discount_amount');
            }
        });

        Schema::table('pos_held_transactions', function (Blueprint $table): void {
            if (! Schema::hasColumn('pos_held_transactions', 'redeem_points')) {
                $table->integer('redeem_points')->default(0)->after('use_points');
            }
        });

        // Safe zero-data-loss backfill
        $now = now();
        $branchIds = DB::table('branches')->orderBy('id')->pluck('id')->all();

        foreach ($branchIds as $branchId) {
            DB::table('loyalty_settings')->updateOrInsert(
                ['branch_id' => $branchId],
                [
                    'is_enabled' => true,
                    'earn_spend_amount' => 50000,
                    'earn_points' => 1,
                    'point_value_rupiah' => 1000,
                    'min_spend_to_redeem' => 200000,
                    'default_membership_days' => 365,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        $defaultBranchId = $branchIds[0] ?? null;
        if ($defaultBranchId && Schema::hasColumn('customers', 'is_loyalty_member')) {
            $existingMembers = DB::table('customers')
                ->where(function ($q): void {
                    $q->where('is_loyalty_member', true)
                        ->orWhere('loyalty_points', '>', 0);
                })
                ->orderBy('id')
                ->get(['id', 'loyalty_points', 'created_at']);

            foreach ($existingMembers as $customer) {
                $lastBranchId = DB::table('sales')
                    ->where('customer_id', $customer->id)
                    ->whereNotNull('branch_id')
                    ->orderByDesc('id')
                    ->value('branch_id');

                $targetBranchId = $lastBranchId ? (int) $lastBranchId : (int) $defaultBranchId;
                $points = max(0, (int) ($customer->loyalty_points ?? 0));

                $exists = DB::table('customer_branch_loyalties')
                    ->where('branch_id', $targetBranchId)
                    ->where('customer_id', $customer->id)
                    ->exists();

                if (! $exists) {
                    $membershipId = DB::table('customer_branch_loyalties')->insertGetId([
                        'branch_id' => $targetBranchId,
                        'customer_id' => $customer->id,
                        'is_active' => true,
                        'points_balance' => $points,
                        'joined_at' => $customer->created_at ? date('Y-m-d', strtotime($customer->created_at)) : $now->toDateString(),
                        'expires_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    if ($points > 0) {
                        DB::table('loyalty_point_transactions')->insert([
                            'branch_id' => $targetBranchId,
                            'customer_id' => $customer->id,
                            'customer_branch_loyalty_id' => $membershipId,
                            'sale_id' => null,
                            'sales_return_id' => null,
                            'type' => 'manual_set',
                            'points' => $points,
                            'balance_before' => 0,
                            'balance_after' => $points,
                            'monetary_value' => 0,
                            'description' => 'Migrasi saldo poin awal',
                            'created_by' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('pos_held_transactions', function (Blueprint $table): void {
            if (Schema::hasColumn('pos_held_transactions', 'redeem_points')) {
                $table->dropColumn('redeem_points');
            }
        });

        Schema::table('sales', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('sales', 'loyalty_points_balance_after') ? 'loyalty_points_balance_after' : null,
                Schema::hasColumn('sales', 'loyalty_discount_amount') ? 'loyalty_discount_amount' : null,
                Schema::hasColumn('sales', 'loyalty_points_redeemed') ? 'loyalty_points_redeemed' : null,
                Schema::hasColumn('sales', 'loyalty_points_earned') ? 'loyalty_points_earned' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('loyalty_point_transactions');
        Schema::dropIfExists('customer_branch_loyalties');
        Schema::dropIfExists('loyalty_settings');
    }
};

