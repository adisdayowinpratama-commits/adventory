<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\StockStatus;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    private const TYPE_LABELS = [
        'stock_in' => 'Stok Masuk',
        'stock_out' => 'Stok Keluar',
        'transfer_in' => 'Transfer Masuk',
        'transfer_out' => 'Transfer Keluar',
        'opname' => 'Stock Opname',
    ];

    private const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    private const MONTHS = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public function __invoke(): Response
    {
        $balances = fn () => DB::table('product_warehouse as pw');

        $total = $balances()->count();
        $lowStock = StockStatus::apply($balances(), StockStatus::LOW)->count();
        $outOfStock = StockStatus::apply($balances(), StockStatus::EMPTY)->count();

        return Inertia::render('Dashboard', [
            'totalProducts' => Product::count(),
            'totalStock' => (int) $balances()->sum('pw.stock'),
            'lowStock' => $lowStock,
            'outOfStock' => $outOfStock,
            'inventoryHealth' => [
                'safe' => $total - $lowStock - $outOfStock,
                'low' => $lowStock,
                'empty' => $outOfStock,
                'total' => $total,
            ],
            'monthly' => $this->monthlyTransactions(),
            'movementChart' => $this->movementChart(),
            'warehouseStocks' => $this->warehouseStocks(),
            'lowStockProducts' => $this->lowStockProducts(),
            'transactions' => $this->recentTransactions(),
        ]);
    }

    /**
     * Jumlah transaksi & unit barang masuk/keluar pada bulan berjalan.
     *
     * @return array{label: string, incoming: array{count: int, units: int}, outgoing: array{count: int, units: int}}
     */
    private function monthlyTransactions(): array
    {
        $start = today()->startOfMonth();
        $end = today()->endOfMonth();

        $totals = fn (string $items, string $header, string $foreignKey) => (array) DB::table("$items as i")
            ->join("$header as t", 't.id', '=', "i.$foreignKey")
            ->whereDate('t.transaction_date', '>=', $start->toDateString())
            ->whereDate('t.transaction_date', '<=', $end->toDateString())
            ->selectRaw('COUNT(DISTINCT t.id) as tx_count, COALESCE(SUM(i.quantity), 0) as units')
            ->first();

        $in = $totals('stock_in_items', 'stock_ins', 'stock_in_id');
        $out = $totals('stock_out_items', 'stock_outs', 'stock_out_id');

        return [
            'label' => self::MONTHS[$start->month].' '.$start->year,
            'incoming' => ['count' => (int) $in['tx_count'], 'units' => (int) $in['units']],
            'outgoing' => ['count' => (int) $out['tx_count'], 'units' => (int) $out['units']],
        ];
    }

    /**
     * Unit masuk vs keluar per hari selama 7 hari terakhir (termasuk hari ini).
     *
     * @return array<int, array{day: string, date: string, incoming: int, outgoing: int}>
     */
    private function movementChart(): array
    {
        $from = today()->subDays(6);

        $incoming = $this->dailyUnits('stock_in_items', 'stock_ins', 'stock_in_id', $from);
        $outgoing = $this->dailyUnits('stock_out_items', 'stock_outs', 'stock_out_id', $from);

        return collect(range(0, 6))->map(function (int $offset) use ($from, $incoming, $outgoing) {
            $date = $from->copy()->addDays($offset);
            $key = $date->toDateString();

            return [
                'day' => self::DAYS[$date->dayOfWeek],
                'date' => $key,
                'incoming' => (int) ($incoming[$key] ?? 0),
                'outgoing' => (int) ($outgoing[$key] ?? 0),
            ];
        })->all();
    }

    /**
     * @return array<string, int|string>
     */
    private function dailyUnits(string $items, string $header, string $foreignKey, CarbonInterface $from): array
    {
        return DB::table("$items as i")
            ->join("$header as t", 't.id', '=', "i.$foreignKey")
            ->whereDate('t.transaction_date', '>=', $from->toDateString())
            ->whereDate('t.transaction_date', '<=', today()->toDateString())
            ->selectRaw('DATE(t.transaction_date) as tx_date, SUM(i.quantity) as units')
            ->groupBy(DB::raw('DATE(t.transaction_date)'))
            ->pluck('units', 'tx_date')
            ->all();
    }

    private function warehouseStocks()
    {
        return DB::table('warehouses')
            ->leftJoin('product_warehouse', 'product_warehouse.warehouse_id', '=', 'warehouses.id')
            ->where('warehouses.is_active', true)
            ->groupBy('warehouses.id', 'warehouses.name')
            ->orderBy('warehouses.name')
            ->select(
                'warehouses.id',
                'warehouses.name',
                DB::raw('COUNT(product_warehouse.id) as products_count'),
                DB::raw('COALESCE(SUM(product_warehouse.stock), 0) as stock_total'),
            )
            ->get()
            ->map(fn ($w) => [
                'id' => (int) $w->id,
                'name' => $w->name,
                'products_count' => (int) $w->products_count,
                'stock_total' => (int) $w->stock_total,
            ]);
    }

    private function lowStockProducts()
    {
        // minimum_stock > 0 supaya progress bar di Vue tidak membagi dengan 0.
        return DB::table('product_warehouse as pw')
            ->join('products', 'products.id', '=', 'pw.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->join('warehouses', 'warehouses.id', '=', 'pw.warehouse_id')
            ->where('pw.minimum_stock', '>', 0)
            ->whereColumn('pw.stock', '<=', 'pw.minimum_stock')
            ->orderBy('pw.stock')
            ->limit(5)
            ->select(
                'products.id as product_id',
                'products.name',
                'categories.name as category',
                'warehouses.name as warehouse',
                'pw.stock',
                'pw.minimum_stock as minimum',
            )
            ->get()
            ->map(fn ($p) => [
                'product_id' => (int) $p->product_id,
                'name' => $p->name,
                'category' => $p->category ?? '-',
                'warehouse' => $p->warehouse,
                'stock' => (int) $p->stock,
                'minimum' => (int) $p->minimum,
            ]);
    }

    private function recentTransactions()
    {
        return StockMovement::with('product:id,name')
            ->latest('movement_date')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (StockMovement $m) => [
                'code' => $m->reference_code ?? '-',
                'product' => $m->product?->name ?? '-',
                'type' => self::TYPE_LABELS[$m->type] ?? Str::headline($m->type),
                'quantity' => ($m->quantity > 0 ? '+' : '').$m->quantity,
                'date' => $m->movement_date?->format('d/m/Y'),
            ]);
    }
}
