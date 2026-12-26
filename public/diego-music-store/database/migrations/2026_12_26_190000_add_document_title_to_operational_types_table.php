<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('operational_types', 'document_title')) {
            Schema::table('operational_types', function (Blueprint $table) {
                $table->string('document_title', 255)
                    ->default('Berita Acara Serah Terima (BAST)')
                    ->after('name');
            });
        }

        DB::table('operational_types')
            ->where('code', 'operasional_toko')
            ->update(['document_title' => 'Bukti Pemakaian Barang Internal']);

        DB::table('operational_types')
            ->where('code', '!=', 'operasional_toko')
            ->where(function ($q) {
                $q->whereNull('document_title')->orWhere('document_title', '');
            })
            ->update(['document_title' => 'Berita Acara Serah Terima (BAST)']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('operational_types', 'document_title')) {
            Schema::table('operational_types', function (Blueprint $table) {
                $table->dropColumn('document_title');
            });
        }
    }
};

