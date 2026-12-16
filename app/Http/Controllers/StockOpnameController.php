<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StockOpnameController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('StockOpnames/Index', [
            'opnames' => StockOpname::with(['warehouse:id,name', 'items.product'])
                ->latest('opname_date')->latest()->paginate(10),
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'unit']),
            // Stok sistem per gudang: { warehouse_id: { product_id: stok } }.
            'stocks' => DB::table('product_warehouse')
                ->get(['warehouse_id', 'product_id', 'stock'])
                ->groupBy('warehouse_id')
                ->map(fn ($rows) => $rows->pluck('stock', 'product_id')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => [
                'required', 'integer',
                Rule::exists('warehouses', 'id')->where('is_active', true),
            ],
            'opname_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required', 'integer', 'distinct', 'exists:products,id',
            ],
            'items.*.physical_stock' => [
                'required', 'integer', 'min:0', 'max:1000000',
            ],
        ]);

        $warehouseId = (int) $validated['warehouse_id'];

        DB::transaction(function () use ($validated, $warehouseId) {
            $productIds = collect($validated['items'])
                ->pluck('product_id')->sort()->values();

            // Urutan kunci sama dengan transaksi lain: produk dulu, lalu stok gudang.
            $products = Product::whereIn('id', $productIds)
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            if ($products->count() !== $productIds->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Sebagian produk tidak ditemukan. Muat ulang halaman dan coba kembali.',
                ]);
            }

            $balances = DB::table('product_warehouse')
                ->where('warehouse_id', $warehouseId)
                ->whereIn('product_id', $productIds)
                ->orderBy('product_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $opname = StockOpname::create([
                'opname_code' => 'OPN-'.now()->format('Ymd').'-'.Str::upper(Str::random(6)),
                'opname_date' => $validated['opname_date'],
                'warehouse_id' => $warehouseId,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product = $products->get($item['product_id']);
                $balance = $balances->get($product->id);

                // Stok sistem diambil dari server (stok gudang ini), bukan dari input.
                $systemStock = (int) ($balance->stock ?? 0);
                $physicalStock = (int) $item['physical_stock'];
                $difference = $physicalStock - $systemStock;

                $opname->items()->create([
                    'product_id' => $product->id,
                    'system_stock' => $systemStock,
                    'physical_stock' => $physicalStock,
                    'difference' => $difference,
                ]);

                if ($difference === 0) {
                    continue;
                }

                if ($balance) {
                    DB::table('product_warehouse')->where('id', $balance->id)
                        ->update(['stock' => $physicalStock, 'updated_at' => now()]);
                } else {
                    DB::table('product_warehouse')->insert([
                        'product_id' => $product->id,
                        'warehouse_id' => $warehouseId,
                        'stock' => $physicalStock,
                        'minimum_stock' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                StockMovement::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'type' => 'opname',
                    'reference_code' => $opname->opname_code,
                    'quantity' => $difference,
                    'stock_before' => $systemStock,
                    'stock_after' => $physicalStock,
                    'movement_date' => $validated['opname_date'],
                    'notes' => $validated['notes'] ?? 'Penyesuaian stock opname',
                ]);

                // Kolom lama products.stock = total seluruh gudang (dijaga sinkron).
                $product->update([
                    'stock' => DB::table('product_warehouse')->where('product_id', $product->id)->sum('stock'),
                ]);
            }
        });

        return redirect()->route('stock-opnames.index')
            ->with('success', 'Stock opname berhasil disimpan dan stok gudang telah disesuaikan.');
    }
}
