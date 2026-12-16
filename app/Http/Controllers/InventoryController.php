<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\StockStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    /** Persediaan: saldo stok tiap barang per gudang, dengan pencarian & filter status. */
    public function report(Request $request): Response
    {
        $warehouseId = $request->integer('warehouse_id') ?: null;
        $search = $request->string('search')->trim()->toString();
        $status = StockStatus::isValid($request->query('status')) ? $request->query('status') : null;

        $base = fn (): Builder => DB::table('product_warehouse as pw')
            ->join('products as p', 'p.id', '=', 'pw.product_id')
            ->join('warehouses as w', 'w.id', '=', 'pw.warehouse_id')
            ->when($warehouseId, fn (Builder $q) => $q->where('pw.warehouse_id', $warehouseId))
            ->when($search !== '', fn (Builder $q) => $q->where(
                fn (Builder $q) => $q->where('p.name', 'like', "%{$search}%")->orWhere('p.sku', 'like', "%{$search}%")
            ));

        // Jumlah per status mengikuti gudang & pencarian, tetapi tidak filter status itu sendiri.
        $totals = $base()->selectRaw(
            'COUNT(*) as all_count,
             COALESCE(SUM(CASE WHEN pw.stock = 0 THEN 1 ELSE 0 END), 0) as empty_count,
             COALESCE(SUM(CASE WHEN pw.stock > 0 AND pw.minimum_stock > 0 AND pw.stock <= pw.minimum_stock THEN 1 ELSE 0 END), 0) as low_count'
        )->first();

        $rows = StockStatus::apply($base(), $status ?? '')
            ->select(['pw.product_id', 'p.sku', 'p.name', 'p.unit', 'w.name as warehouse', 'pw.stock', 'pw.minimum_stock'])
            ->orderBy('p.name')->orderBy('w.name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (object $row) => [
                'product_id' => $row->product_id,
                'sku' => $row->sku,
                'name' => $row->name,
                'unit' => $row->unit,
                'warehouse' => $row->warehouse,
                'stock' => (int) $row->stock,
                'minimum_stock' => (int) $row->minimum_stock,
                'status' => StockStatus::of((int) $row->stock, (int) $row->minimum_stock),
            ]);

        return Inertia::render('Inventory/Report', [
            'rows' => $rows,
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
            'filters' => [
                'warehouse_id' => $warehouseId,
                'status' => $status,
                'search' => $search,
            ],
            'counts' => [
                'all' => (int) $totals->all_count,
                'safe' => (int) $totals->all_count - (int) $totals->low_count - (int) $totals->empty_count,
                'low' => (int) $totals->low_count,
                'empty' => (int) $totals->empty_count,
            ],
        ]);
    }

    /** Riwayat mutasi stok, dapat dipersempit per gudang, jenis, atau barang. */
    public function movements(Request $request): Response
    {
        $productId = $request->integer('product_id') ?: null;

        $movements = StockMovement::with(['product', 'warehouse', 'creator:id,name'])
            ->when($request->integer('warehouse_id'), fn ($q, $id) => $q->where('warehouse_id', $id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($productId, fn ($q, $id) => $q->where('product_id', $id))
            ->latest('movement_date')->latest()
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Inventory/Movements', [
            'movements' => $movements,
            'warehouses' => Warehouse::orderBy('name')->get(),
            'product' => $productId ? Product::find($productId, ['id', 'sku', 'name']) : null,
            'filters' => $request->only('warehouse_id', 'type', 'product_id'),
        ]);
    }
}
