<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;

function invProduct(string $sku, string $name, int $stock, int $minimum, ?Warehouse $warehouse = null): Product
{
    $category = Category::firstOrCreate(['name' => 'Umum']);

    $product = Product::firstOrCreate(['sku' => $sku], [
        'category_id' => $category->id, 'name' => $name, 'unit' => 'pcs',
        'purchase_price' => 1000, 'selling_price' => 2000, 'stock' => 0, 'minimum_stock' => 0,
    ]);

    DB::table('product_warehouse')->insert([
        'product_id' => $product->id,
        'warehouse_id' => ($warehouse ?? Warehouse::where('code', 'MAIN')->firstOrFail())->id,
        'stock' => $stock, 'minimum_stock' => $minimum,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return $product;
}

beforeEach(function () {
    $this->actingAs(User::factory()->create());   // Petugas Gudang: halaman ini terbuka untuk semua peran

    $this->cabang = Warehouse::create(['code' => 'CBG', 'name' => 'Gudang Cabang']);

    invProduct('MSE-1', 'Mouse Wireless', 50, 10);
    invProduct('KBD-1', 'Keyboard Mekanik', 4, 10);
    invProduct('LPT-1', 'Laptop Kerja', 0, 5);
    invProduct('PLP-1', 'Pulpen Hitam', 20, 0);
    invProduct('MSE-1', 'Mouse Wireless', 0, 3, $this->cabang);   // barang sama, gudang lain: habis
});

$names = fn ($page) => collect($page->viewData('page')['props']['rows']['data'])->pluck('name')->all();

test('inventory page lists balances with a status on every row', function () {
    $this->get('/inventory/report')->assertInertia(fn ($page) => $page
        ->component('Inventory/Report')
        ->where('rows.total', 5)
        ->where('counts', ['all' => 5, 'safe' => 2, 'low' => 1, 'empty' => 2])
        ->where('rows.data.0.name', 'Keyboard Mekanik')
        ->where('rows.data.0.status', 'low')
        ->has('rows.data.0.product_id')
    );
});

test('rows with zero stock are "empty", not "low", even without a minimum', function () {
    invProduct('ZZZ-1', 'Barang Nol', 0, 0);

    $rows = collect($this->get('/inventory/report?status=empty')->viewData('page')['props']['rows']['data']);

    expect($rows->pluck('name')->all())->toContain('Barang Nol', 'Laptop Kerja')
        ->and($rows->pluck('status')->unique()->all())->toBe(['empty']);
});

test('it filters by status', function () use ($names) {
    expect($names($this->get('/inventory/report?status=low')))->toBe(['Keyboard Mekanik'])
        ->and($names($this->get('/inventory/report?status=safe')))->toBe(['Mouse Wireless', 'Pulpen Hitam'])
        ->and($names($this->get('/inventory/report?status=empty')))->toBe(['Laptop Kerja', 'Mouse Wireless']);
});

test('an unknown status is ignored', function () {
    $this->get('/inventory/report?status=ngawur')->assertInertia(fn ($page) => $page
        ->where('rows.total', 5)
        ->where('filters.status', null)
    );
});

test('it searches by name or sku', function () use ($names) {
    expect($names($this->get('/inventory/report?search=mouse')))->toBe(['Mouse Wireless', 'Mouse Wireless'])
        ->and($names($this->get('/inventory/report?search=KBD')))->toBe(['Keyboard Mekanik'])
        ->and($names($this->get('/inventory/report?search=tidak-ada')))->toBe([]);
});

test('it filters by warehouse', function () {
    $this->get("/inventory/report?warehouse_id={$this->cabang->id}")->assertInertia(fn ($page) => $page
        ->where('rows.total', 1)
        ->where('rows.data.0.warehouse', 'Gudang Cabang')
        ->where('counts', ['all' => 1, 'safe' => 0, 'low' => 0, 'empty' => 1])
    );
});

test('status tab counts follow search and warehouse but not the status itself', function () {
    $this->get('/inventory/report?search=mouse&status=safe')->assertInertia(fn ($page) => $page
        ->where('rows.total', 1)
        ->where('counts', ['all' => 2, 'safe' => 1, 'low' => 0, 'empty' => 1])
    );
});

test('filters survive pagination links', function () {
    foreach (range(1, 25) as $i) {
        invProduct("BULK-{$i}", "Bulk {$i}", 0, 0);
    }

    $links = collect($this->get('/inventory/report?status=empty&search=Bulk')->viewData('page')['props']['rows']['links']);

    expect($links->pluck('url')->filter()->every(fn ($url) => str_contains($url, 'status=empty') && str_contains($url, 'search=Bulk')))->toBeTrue();
});

test('movements can be narrowed to a single product', function () {
    $mouse = Product::where('sku', 'MSE-1')->firstOrFail();
    $keyboard = Product::where('sku', 'KBD-1')->firstOrFail();

    foreach ([[$mouse, 5], [$mouse, 3], [$keyboard, 9]] as [$product, $qty]) {
        StockMovement::create([
            'product_id' => $product->id, 'warehouse_id' => 1, 'type' => 'stock_in', 'reference_code' => 'R',
            'quantity' => $qty, 'stock_before' => 0, 'stock_after' => $qty, 'movement_date' => '2026-12-01',
        ]);
    }

    $this->get('/inventory/movements')->assertInertia(fn ($page) => $page->has('movements.data', 3)->where('product', null));

    $this->get("/inventory/movements?product_id={$mouse->id}")->assertInertia(fn ($page) => $page
        ->has('movements.data', 2)
        ->where('product.sku', 'MSE-1')
        ->where('filters.product_id', (string) $mouse->id)
    );
});
