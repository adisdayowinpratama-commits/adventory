<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class StockInController extends Controller
{
    public function index()
    {
        $stockIns = StockIn::with(['supplier', 'items.product'])
            ->latest()
            ->paginate(10);

        return Inertia::render('StockIns/Index', [
            'stockIns' => $stockIns,
            'suppliers' => Supplier::orderBy('name')->get([
                'id', 'name', 'supplier_code'
            ]),
            'products' => Product::orderBy('name')->get([
                'id', 'name', 'sku', 'stock', 'unit', 'purchase_price'
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'transaction_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                'exists:products,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'items.*.purchase_price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999.99',
            ],
        ]);

        DB::transaction(function () use ($validated) {
            $stockIn = StockIn::create([
                'transaction_code' => 'STIN-' .
                    now()->format('Ymd') . '-' .
                    Str::upper(Str::random(6)),
                'supplier_id' => $validated['supplier_id'],
                'transaction_date' => $validated['transaction_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::whereKey($item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $stockIn->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['purchase_price'],
                ]);

                // Tambahkan stok produk secara otomatis.
                $product->increment('stock', $item['quantity']);
            }
        });

        return redirect()->route('stock-ins.index')
            ->with('success', 'Transaksi stok masuk berhasil disimpan.');
    }
}
