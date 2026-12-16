<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with('category')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $product = Product::create($validated);
        $mainWarehouse = DB::table('warehouses')->where('code', 'MAIN')->first();
        if ($mainWarehouse) DB::table('product_warehouse')->insert(['product_id'=>$product->id,'warehouse_id'=>$mainWarehouse->id,'stock'=>$validated['stock'],'minimum_stock'=>$validated['minimum_stock'],'created_at'=>now(),'updated_at'=>now()]);

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'sku' => [
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')->ignore($product->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:30'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $product->update($validated);
        $mainWarehouse = DB::table('warehouses')->where('code', 'MAIN')->first();
        if ($mainWarehouse) {
            $otherStock = (int) DB::table('product_warehouse')->where('product_id',$product->id)->where('warehouse_id','!=',$mainWarehouse->id)->sum('stock');
            DB::table('product_warehouse')->updateOrInsert(['product_id'=>$product->id,'warehouse_id'=>$mainWarehouse->id], ['stock'=>max(0,$validated['stock']-$otherStock),'minimum_stock'=>$validated['minimum_stock'],'updated_at'=>now(),'created_at'=>now()]);
            $product->update(['stock'=>DB::table('product_warehouse')->where('product_id',$product->id)->sum('stock')]);
        }

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Produk berhasil dihapus.');
    }
}