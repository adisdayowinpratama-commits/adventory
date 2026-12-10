<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockOut;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Illuminate\Validation\ValidationException;

class StockOutController extends Controller
{
    public function index()
    {
        $stockOuts = StockOut::with('items.product')
            ->latest()
            ->paginate(10);

        return Inertia::render('StockOuts/Index', [
            'stockOuts' => $stockOuts,
            'products' => Product::orderBy('name')->get([
                'id',
                'name',
                'sku',
                'stock',
                'unit',
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'recipient' => ['required', 'string', 'max:150'],
            'purpose' => ['required', 'string', 'max:150'],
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
        ]);

        DB::transaction(function () use ($validated) {
            // Kunci semua produk dalam urutan ID agar transaksi bersamaan
            // tidak mengurangi stok yang sama secara tidak aman.
            $productIds = collect($validated['items'])
                ->pluck('product_id')
                ->sort()
                ->values();

            $lockedProducts = Product::whereIn('id', $productIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Periksa seluruh stok sebelum membuat transaksi.
            foreach ($validated['items'] as $item) {
                $product = $lockedProducts->get($item['product_id']);

                if (!$product || $product->stock < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok produk tidak mencukupi. Periksa kembali jumlah barang yang akan dikeluarkan.',
                    ]);
                }
            }

            $stockOut = StockOut::create([
                'transaction_code' => 'STOUT-' .
                    now()->format('Ymd') . '-' .
                    Str::upper(Str::random(6)),
                'recipient' => $validated['recipient'],
                'purpose' => $validated['purpose'],
                'transaction_date' => $validated['transaction_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $product = $lockedProducts->get($item['product_id']);

                $stockOut->items()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                ]);

                $product->decrement('stock', $item['quantity']);
            }
        });

        return redirect()->route('stock-outs.index')
            ->with('success', 'Transaksi stok keluar berhasil disimpan.');
    }
}