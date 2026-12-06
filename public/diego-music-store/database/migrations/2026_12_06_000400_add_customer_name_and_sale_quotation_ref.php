<?php

use App\Helpers\PermissionHelper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sales_quotations')) {
            Schema::table('sales_quotations', function (Blueprint $table) {
                $table->unsignedBigInteger('customer_id')->nullable()->change();
            });

            if (! Schema::hasColumn('sales_quotations', 'customer_name')) {
                Schema::table('sales_quotations', function (Blueprint $table) {
                    $table->string('customer_name', 255)->nullable()->after('customer_id');
                });
            }
        }

        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'sales_quotation_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('sales_quotation_id')
                    ->nullable()
                    ->after('pricing_tier_id')
                    ->constrained('sales_quotations')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            PermissionHelper::ensureAllPermissionsExist();
            $sqPermissions = [
                'fo.sales_quotations.view',
                'fo.sales_quotations.create',
                'fo.sales_quotations.edit',
                'fo.sales_quotations.delete',
                'fo.sales_quotations.convert',
            ];

            $ownerRole = Role::query()->where('name', 'owner')->where('guard_name', 'web')->first();
            if ($ownerRole) {
                $ownerRole->givePermissionTo(PermissionHelper::getAllPermissionNames());
            }

            $karyawanRole = Role::query()->where('name', 'karyawan')->where('guard_name', 'web')->first();
            if ($karyawanRole) {
                $karyawanRole->givePermissionTo($sqPermissions);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales') && Schema::hasColumn('sales', 'sales_quotation_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->dropConstrainedForeignId('sales_quotation_id');
            });
        }

        if (Schema::hasTable('sales_quotations') && Schema::hasColumn('sales_quotations', 'customer_name')) {
            Schema::table('sales_quotations', function (Blueprint $table) {
                $table->dropColumn('customer_name');
            });
        }
    }
};

