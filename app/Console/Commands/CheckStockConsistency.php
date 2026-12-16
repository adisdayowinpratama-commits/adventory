<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckStockConsistency extends Command
{
    protected $signature = 'inventory:check-stock';

    protected $description = 'Cek barang yang kolom products.stock-nya berbeda dari total stok semua gudang (hanya membaca, tidak mengubah data).';

    public function handle(): int
    {
        $mismatches = DB::table('products as p')
            ->leftJoin(
                DB::raw('(select product_id, sum(stock) as wh_total from product_warehouse group by product_id) as pw'),
                'pw.product_id', '=', 'p.id',
            )
            ->whereRaw('p.stock <> COALESCE(pw.wh_total, 0)')
            ->orderBy('p.name')
            ->get(['p.sku', 'p.name', 'p.stock as legacy_stock', DB::raw('COALESCE(pw.wh_total, 0) as warehouse_total')]);

        if ($mismatches->isEmpty()) {
            $this->info('Semua stok sinkron: products.stock sama dengan total stok seluruh gudang.');

            return self::SUCCESS;
        }

        $this->warn("{$mismatches->count()} barang tidak sinkron (stok gudang dianggap acuan oleh seluruh aplikasi):");

        $this->table(
            ['SKU', 'Barang', 'products.stock', 'Total stok gudang'],
            $mismatches->map(fn ($row) => [$row->sku, $row->name, $row->legacy_stock, $row->warehouse_total]),
        );

        $this->line('Perbaiki dengan membuat Stock Opname per gudang untuk barang di atas.');

        return self::SUCCESS;
    }
}
