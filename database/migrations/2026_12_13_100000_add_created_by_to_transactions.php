<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private array $tables = [
        'stock_ins',
        'stock_outs',
        'stock_opnames',
        'warehouse_transfers',
        'stock_movements',
    ];

    public function up(): void
    {
        // Nullable: transaksi lama tidak diketahui pelakunya, dan jika akun dihapus
        // riwayat transaksinya tetap utuh (nullOnDelete).
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }
};
