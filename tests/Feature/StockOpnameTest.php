<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;

function opnameFixtures(): object
{
    $category = Category::create(['name' => 'Umum']);

    $make = fn (string $sku, string $name) => Product::create([
        'category_id' => $category->id, 'sku' => $sku, 'name' => $name, 'unit' => 'pcs',
        'purchase_price' => 1000, 'selling_price' => 2000, 'stock' => 0, 'minimum_stock' => 0,
    ]);

    $f = (object) [
        'main' => Warehouse::where('code', 'MAIN')->firstOrFail(),
        'cabang' => Warehouse::create(['code' => 'CBG', 'name' => 'Gudang Cabang']),
        'a' => $make('AAA-001', 'Barang A'),
        'b' => $make('BBB-001', 'Barang B'),
    ];

    // Barang A: 10 di Utama + 4 di Cabang. Barang B: 6 di Utama saja.
    foreach ([[$f->a, $f->main, 10], [$f->a, $f->cabang, 4], [$f->b, $f->main, 6]] as [$product, $warehouse, $stock]) {
        DB::table('product_warehouse')->insert([
            'product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'stock' => $stock,
            'minimum_stock' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    $f->a->update(['stock' => 14]);
    $f->b->update(['stock' => 6]);

    return $f;
}

function stockAt(Warehouse $warehouse, Product $product): ?int
{
    $value = DB::table('product_warehouse')
        ->where(['warehouse_id' => $warehouse->id, 'product_id' => $product->id])->value('stock');

    return $value === null ? null : (int) $value;
}

function opnamePayload(object $f, array $physical, array $overrides = []): array
{
    return array_merge([
        'warehouse_id' => $f->main->id,
        'opname_date' => '2026-12-14',
        'notes' => 'Audit akhir bulan',
        'items' => collect($physical)->map(fn ($qty, $productId) => [
            'product_id' => $productId, 'physical_stock' => $qty,
        ])->values()->all(),
    ], $overrides);
}

beforeEach(function () {
    $this->staff = User::factory()->create(['name' => 'Petugas Satu']);
    $this->actingAs($this->staff);
    $this->f = opnameFixtures();
});

test('opname adjusts only the selected warehouse', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 7, $f->b->id => 9]))
        ->assertRedirect(route('stock-opnames.index'))
        ->assertSessionHasNoErrors();

    expect(stockAt($f->main, $f->a))->toBe(7)
        ->and(stockAt($f->main, $f->b))->toBe(9)
        ->and(stockAt($f->cabang, $f->a))->toBe(4);   // gudang lain tidak tersentuh
});

test('legacy products.stock stays equal to the sum of all warehouses', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 7]));

    expect((int) $f->a->refresh()->stock)->toBe(11)   // 7 (Utama) + 4 (Cabang)
        ->and((int) $f->b->refresh()->stock)->toBe(6);
});

test('opname records system stock from the warehouse, ignoring client input', function () {
    $f = $this->f;

    $payload = opnamePayload($f, [$f->a->id => 7]);
    $payload['items'][0]['system_stock'] = 999;

    $this->post('/stock-opnames', $payload);

    $item = StockOpname::firstOrFail()->items()->firstOrFail();

    expect($item->system_stock)->toBe(10)
        ->and($item->physical_stock)->toBe(7)
        ->and($item->difference)->toBe(-3);
});

test('opname writes signed stock movements for differences only', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 7, $f->b->id => 6]));

    $opname = StockOpname::firstOrFail();

    expect($opname->items)->toHaveCount(2);   // kedua barang terekam di audit

    $movements = StockMovement::where('type', 'opname')->get();

    expect($movements)->toHaveCount(1)        // hanya yang selisih
        ->and($movements[0]->product_id)->toBe($f->a->id)
        ->and($movements[0]->warehouse_id)->toBe($f->main->id)
        ->and($movements[0]->quantity)->toBe(-3)
        ->and($movements[0]->stock_before)->toBe(10)
        ->and($movements[0]->stock_after)->toBe(7)
        ->and($movements[0]->reference_code)->toBe($opname->opname_code)
        ->and($movements[0]->created_by)->toBe($this->staff->id);

    expect($opname->created_by)->toBe($this->staff->id)
        ->and($opname->warehouse_id)->toBe($f->main->id);
});

test('opname can add stock for a product that has no balance in that warehouse yet', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->b->id => 5], ['warehouse_id' => $f->cabang->id]))
        ->assertSessionHasNoErrors();

    expect(stockAt($f->cabang, $f->b))->toBe(5)
        ->and(stockAt($f->main, $f->b))->toBe(6)
        ->and((int) $f->b->refresh()->stock)->toBe(11);

    $movement = StockMovement::where('type', 'opname')->firstOrFail();

    expect($movement->stock_before)->toBe(0)
        ->and($movement->stock_after)->toBe(5)
        ->and($movement->quantity)->toBe(5);
});

test('stock out respects the stock corrected by an opname', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 2]));

    $this->post('/stock-outs', [
        'warehouse_id' => $f->main->id,
        'recipient' => 'Divisi X',
        'purpose' => 'Uji',
        'transaction_date' => '2026-12-15',
        'items' => [['product_id' => $f->a->id, 'quantity' => 5]],
    ])->assertSessionHasErrors('items');

    expect(stockAt($f->main, $f->a))->toBe(2);
});

test('opname is reflected in reports and the movements page', function () {
    $f = $this->f;
    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 7]));

    $this->actingAs(User::factory()->admin()->create());

    $this->get('/inventory/movements')->assertInertia(fn ($page) => $page
        ->where('movements.data.0.type', 'opname')
        ->where('movements.data.0.quantity', -3)
        ->where('movements.data.0.creator.name', 'Petugas Satu')
    );

    $this->get("/reports?type=stock&product_id={$f->a->id}&warehouse_id={$f->main->id}")
        ->assertInertia(fn ($page) => $page->where('report.rows.data.0.stock', 7));
});

test('opname validates warehouse and quantities', function (array $overrides, string $field) {
    $f = $this->f;
    $base = opnamePayload($f, [$f->a->id => 7]);

    $this->post('/stock-opnames', array_merge($base, $overrides))->assertSessionHasErrors($field);

    expect(StockOpname::count())->toBe(0)
        ->and(stockAt($f->main, $f->a))->toBe(10);
})->with([
    'warehouse required' => [['warehouse_id' => null], 'warehouse_id'],
    'warehouse unknown' => [['warehouse_id' => 9999], 'warehouse_id'],
    'negative stock' => [['items' => [['product_id' => 1, 'physical_stock' => -1]]], 'items.0.physical_stock'],
    'no items' => [['items' => []], 'items'],
    'bad date' => [['opname_date' => 'kemarin'], 'opname_date'],
]);

test('opname rejects an inactive warehouse', function () {
    $f = $this->f;
    $f->cabang->update(['is_active' => false]);

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 1], ['warehouse_id' => $f->cabang->id]))
        ->assertSessionHasErrors('warehouse_id');

    expect(stockAt($f->cabang, $f->a))->toBe(4);
});

test('a failed opname changes nothing', function () {
    $f = $this->f;

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 7, 999999 => 1]))
        ->assertSessionHasErrors();

    expect(StockOpname::count())->toBe(0)
        ->and(StockMovement::where('type', 'opname')->count())->toBe(0)
        ->and(stockAt($f->main, $f->a))->toBe(10);
});

test('opname page exposes warehouses and per-warehouse stock', function () {
    $f = $this->f;

    $this->get('/stock-opnames')->assertInertia(fn ($page) => $page
        ->component('StockOpnames/Index')
        ->has('warehouses', 2)
        ->where("stocks.{$f->main->id}.{$f->a->id}", 10)
        ->where("stocks.{$f->cabang->id}.{$f->a->id}", 4)
        ->has('products', 2)
    );
});

test('legacy opnames without a warehouse still list', function () {
    StockOpname::create(['opname_code' => 'OPN-LAMA', 'opname_date' => '2026-11-01']);

    $this->get('/stock-opnames')->assertInertia(fn ($page) => $page
        ->has('opnames.data', 1)
        ->where('opnames.data.0.warehouse', null)
    );
});

test('both roles can record an opname', function () {
    $f = $this->f;

    $this->actingAs(User::factory()->admin()->create());

    $this->post('/stock-opnames', opnamePayload($f, [$f->a->id => 8]))->assertSessionHasNoErrors();

    expect(stockAt($f->main, $f->a))->toBe(8);
});

/*
|--------------------------------------------------------------------------
| inventory:check-stock
|--------------------------------------------------------------------------
*/

test('check-stock reports products that are out of sync', function () {
    $f = $this->f;
    $f->a->update(['stock' => 99]);   // seharusnya 14

    $this->artisan('inventory:check-stock')
        ->expectsOutputToContain('1 barang tidak sinkron')
        ->expectsOutputToContain('AAA-001')
        ->assertSuccessful();

    expect((int) $f->a->refresh()->stock)->toBe(99);   // hanya membaca, tidak mengubah
});

test('check-stock confirms when everything is in sync', function () {
    $this->artisan('inventory:check-stock')
        ->expectsOutputToContain('Semua stok sinkron')
        ->assertSuccessful();
});
