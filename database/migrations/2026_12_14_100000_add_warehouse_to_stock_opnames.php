<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nullable: opname lama dilakukan sebelum ada pilihan gudang dan tidak bisa
        // dipetakan ke gudang tertentu, jadi dibiarkan kosong (tampil "Semua gudang (lama)").
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('opname_date')
                ->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_id');
        });
    }
};
