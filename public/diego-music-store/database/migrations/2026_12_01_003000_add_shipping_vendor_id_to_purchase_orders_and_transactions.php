<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchase_orders', 'shipping_vendor_id')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->foreignId('shipping_vendor_id')
                    ->nullable()
                    ->after('shipping_carrier_name')
                    ->constrained('suppliers')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('purchase_transactions', 'shipping_vendor_id')) {
            Schema::table('purchase_transactions', function (Blueprint $table) {
                $table->foreignId('shipping_vendor_id')
                    ->nullable()
                    ->after('shipping_carrier_name')
                    ->constrained('suppliers')
                    ->nullOnDelete();
            });
        }

        // Backfill legacy text shipping_carrier_name -> shipping_vendor_id (matching Master Supplier/Vendor)
        $this->backfillShippingVendorIds('purchase_orders');
        $this->backfillShippingVendorIds('purchase_transactions');
    }

    private function backfillShippingVendorIds(string $table): void
    {
        $vendorsByName = [];
        $allByName = [];

        foreach (DB::table('suppliers')->select(['id', 'name', 'status'])->get() as $sup) {
            $normalized = strtoupper(trim((string) $sup->name));
            if ($normalized === '') {
                continue;
            }
            $allByName[$normalized] = $allByName[$normalized] ?? (int) $sup->id;
            if (strtoupper((string) $sup->status) === 'VENDOR') {
                $vendorsByName[$normalized] = $vendorsByName[$normalized] ?? (int) $sup->id;
            }
        }

        if (empty($allByName)) {
            return;
        }

        $rows = DB::table($table)
            ->where('shipping_borne_by', 'third_party')
            ->whereNull('shipping_vendor_id')
            ->whereNotNull('shipping_carrier_name')
            ->select(['id', 'shipping_carrier_name'])
            ->get();

        foreach ($rows as $row) {
            $carrier = strtoupper(trim((string) $row->shipping_carrier_name));
            if ($carrier === '') {
                continue;
            }

            $matchedVendorId = $vendorsByName[$carrier] ?? $allByName[$carrier] ?? null;
            if ($matchedVendorId) {
                DB::table($table)
                    ->where('id', $row->id)
                    ->update(['shipping_vendor_id' => $matchedVendorId]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('purchase_orders', 'shipping_vendor_id')) {
            Schema::table('purchase_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('shipping_vendor_id');
            });
        }

        if (Schema::hasColumn('purchase_transactions', 'shipping_vendor_id')) {
            Schema::table('purchase_transactions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('shipping_vendor_id');
            });
        }
    }
};

