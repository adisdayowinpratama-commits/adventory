<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\StockOut;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;

/**
 * Buat barang dengan saldo di Gudang Utama.
 */
function dashProduct(string $sku, int $stock, int $minimum, ?Warehouse $warehouse = null): Product
{
    $category = Category::firstOrCreate(['name' => 'Umum']);

    $product = Product::create([
        'category_id' => $category->id, 'sku' => $sku, 'name' => "Barang {$sku}", 'unit' => 'pcs',
        'purchase_price' => 1000, 'selling_price' => 2000, 'stock' => $stock, 'minimum_stock' => $minimum,
    ]);

    DB::table('product_warehouse')->insert([
        'product_id' => $product->id,
        'warehouse_id' => ($warehouse ?? Warehouse::where('code', 'MAIN')->firstOrFail())->id,
        'stock' => $stock, 'minimum_stock' => $minimum,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return $product;
}

function dashStockIn(Product $product, int $qty, string $date): void
{
    $supplier = Supplier::firstOrCreate(['supplier_code' => 'SUP-D'], ['name' => 'Supplier D']);

    StockIn::create([
        'transaction_code' => 'IN-'.uniqid(), 'supplier_id' => $supplier->id, 'warehouse_id' => 1,
        'transaction_date' => $date,
    ])->items()->create(['product_id' => $product->id, 'quantity' => $qty, 'purchase_price' => 1000]);
}

function dashStockOut(Product $product, int $qty, string $date): void
{
    StockOut::create([
        'transaction_code' => 'OUT-'.uniqid(), 'warehouse_id' => 1, 'recipient' => 'X', 'purpose' => 'Y',
        'transaction_date' => $date,
    ])->items()->create(['product_id' => $product->id, 'quantity' => $qty]);
}

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

describe('dashboard data', function () {
    beforeEach(function () {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00'));   // Selasa
        $this->actingAs(User::factory()->create());
    });

    test('it renders sane defaults on an empty database', function () {
        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('totalProducts', 0)
            ->where('totalStock', 0)
            ->where('inventoryHealth', ['safe' => 0, 'low' => 0, 'empty' => 0, 'total' => 0])
            ->where('monthly.incoming', ['count' => 0, 'units' => 0])
            ->where('monthly.outgoing', ['count' => 0, 'units' => 0])
            ->has('movementChart', 7)
            ->has('transactions', 0)
            ->has('lowStockProducts', 0)
        );
    });

    test('kpi cards count this month only', function () {
        $p = dashProduct('A', 100, 0);

        dashStockIn($p, 10, '2026-12-01');   // bulan ini
        dashStockIn($p, 5, '2026-12-14');    // bulan ini
        dashStockIn($p, 99, '2026-11-30');   // bulan lalu: tidak dihitung
        dashStockOut($p, 7, '2026-12-10');
        dashStockOut($p, 50, '2026-11-15');  // bulan lalu

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('totalProducts', 1)
            ->where('totalStock', 100)
            ->where('monthly.label', 'Desember 2026')
            ->where('monthly.incoming', ['count' => 2, 'units' => 15])
            ->where('monthly.outgoing', ['count' => 1, 'units' => 7])
        );
    });

    test('movement chart covers the last 7 days ending today', function () {
        $p = dashProduct('A', 100, 0);

        dashStockIn($p, 10, '2026-12-15');   // hari ini (Selasa)
        dashStockIn($p, 4, '2026-12-15');    // dua transaksi di hari yang sama dijumlahkan
        dashStockIn($p, 6, '2026-12-09');    // 6 hari lalu = awal grafik (Rabu)
        dashStockIn($p, 77, '2026-12-08');   // 7 hari lalu: di luar grafik
        dashStockIn($p, 88, '2026-12-16');   // tanggal masa depan: di luar grafik
        dashStockOut($p, 3, '2026-12-12');

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->has('movementChart', 7)
            ->where('movementChart.0', ['day' => 'Rab', 'date' => '2026-12-09', 'incoming' => 6, 'outgoing' => 0])
            ->where('movementChart.3', ['day' => 'Sab', 'date' => '2026-12-12', 'incoming' => 0, 'outgoing' => 3])
            ->where('movementChart.6', ['day' => 'Sel', 'date' => '2026-12-15', 'incoming' => 14, 'outgoing' => 0])
        );
    });

    test('inventory health follows the shared stock status definition', function () {
        dashProduct('SAFE-1', 50, 10);   // aman
        dashProduct('SAFE-2', 5, 0);     // tanpa minimum: aman
        dashProduct('LOW-1', 10, 10);    // menyentuh minimum: menipis
        dashProduct('LOW-2', 3, 10);     // menipis
        dashProduct('EMPTY-1', 0, 10);   // habis
        dashProduct('EMPTY-2', 0, 0);    // habis meski tanpa minimum

        $this->get('/dashboard')->assertInertia(fn ($page) => $page
            ->where('inventoryHealth', ['safe' => 2, 'low' => 2, 'empty' => 2, 'total' => 6])
            ->where('lowStock', 2)
            ->where('outOfStock', 2)
            // daftar peringatan hanya barang yang punya batas minimum, terendah dulu
            ->has('lowStockProducts', 3)
            ->where('lowStockProducts.0.stock', 0)
        );
    });

    test('recent transactions use readable labels and dates', function () {
        $p = dashProduct('A', 10, 0);

        foreach (['stock_in' => 5, 'opname' => -2] as $type => $qty) {
            StockMovement::create([
                'product_id' => $p->id, 'warehouse_id' => 1, 'type' => $type, 'reference_code' => strtoupper($type).'-1',
                'quantity' => $qty, 'stock_before' => 10, 'stock_after' => 10 + $qty, 'movement_date' => '2026-12-14',
            ]);
        }

        $types = collect($this->get('/dashboard')->viewData('page')['props']['transactions']);

        expect($types->pluck('type')->all())->toContain('Stok Masuk', 'Stock Opname')
            ->and($types->firstWhere('type', 'Stock Opname')['quantity'])->toBe('-2')
            ->and($types->firstWhere('type', 'Stok Masuk')['quantity'])->toBe('+5')
            ->and($types[0]['date'])->toBe('14/12/2026');
    });
});

/*
|--------------------------------------------------------------------------
| Dashboard, Persediaan, dan Laporan harus sepakat soal status stok
|--------------------------------------------------------------------------
*/

test('dashboard, inventory page and stock report agree on stock status counts', function () {
    $this->actingAs(User::factory()->admin()->create());

    dashProduct('A', 50, 10);
    dashProduct('B', 5, 0);
    dashProduct('C', 10, 10);
    dashProduct('D', 2, 10);
    dashProduct('E', 0, 10);
    dashProduct('F', 0, 0);

    $dashboard = $this->get('/dashboard')->viewData('page')['props'];
    $inventory = $this->get('/inventory/report')->viewData('page')['props']['counts'];
    $report = collect($this->get('/reports?type=stock')->viewData('page')['props']['report']['summary'])->pluck('value', 'label');

    expect($dashboard['inventoryHealth']['low'])->toBe($inventory['low'])->toBe((int) $report['Stok Menipis'])
        ->and($dashboard['inventoryHealth']['empty'])->toBe($inventory['empty'])->toBe((int) $report['Stok Habis'])
        ->and($dashboard['inventoryHealth']['safe'])->toBe($inventory['safe'])
        ->and([$inventory['low'], $inventory['empty'], $inventory['safe']])->toBe([2, 2, 2]);
});
