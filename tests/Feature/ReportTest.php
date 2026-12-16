<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\StockIn;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOut;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTransfer;

/**
 * Siapkan katalog kecil: 2 kategori, 2 barang, 1 supplier, 2 gudang (Gudang Utama sudah ada dari migration).
 */
function reportFixtures(): object
{
    $elektronik = Category::create(['name' => 'Elektronik']);
    $atk = Category::create(['name' => 'ATK']);

    $supplier = Supplier::create(['supplier_code' => 'SUP-001', 'name' => 'PT Sumber Makmur']);

    $mouse = Product::create([
        'category_id' => $elektronik->id, 'sku' => 'MSE-001', 'name' => 'Mouse Wireless',
        'unit' => 'pcs', 'purchase_price' => 50000, 'selling_price' => 80000, 'stock' => 0, 'minimum_stock' => 0,
    ]);
    $pulpen = Product::create([
        'category_id' => $atk->id, 'sku' => 'PLP-001', 'name' => 'Pulpen Hitam',
        'unit' => 'box', 'purchase_price' => 12000, 'selling_price' => 20000, 'stock' => 0, 'minimum_stock' => 0,
    ]);

    return (object) [
        'main' => Warehouse::where('code', 'MAIN')->firstOrFail(),
        'cabang' => Warehouse::create(['code' => 'CBG', 'name' => 'Gudang Cabang']),
        'supplier' => $supplier,
        'elektronik' => $elektronik,
        'atk' => $atk,
        'mouse' => $mouse,
        'pulpen' => $pulpen,
    ];
}

function postStockIn(object $f, Product $product, int $qty, float $price, string $date, ?Warehouse $warehouse = null): void
{
    test()->post('/stock-ins', [
        'supplier_id' => $f->supplier->id,
        'warehouse_id' => ($warehouse ?? $f->main)->id,
        'transaction_date' => $date,
        'items' => [['product_id' => $product->id, 'quantity' => $qty, 'purchase_price' => $price]],
    ])->assertSessionHasNoErrors();
}

function postStockOut(object $f, Product $product, int $qty, string $date, string $recipient = 'Bagian Produksi'): void
{
    test()->post('/stock-outs', [
        'warehouse_id' => $f->main->id,
        'recipient' => $recipient,
        'purpose' => 'Kebutuhan operasional',
        'transaction_date' => $date,
        'items' => [['product_id' => $product->id, 'quantity' => $qty]],
    ])->assertSessionHasNoErrors();
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
    $this->staff = User::factory()->create(['name' => 'Petugas Satu']);
});

/*
|--------------------------------------------------------------------------
| Hak akses
|--------------------------------------------------------------------------
*/

test('reports are admin only', function () {
    foreach (['/reports', '/reports/print', '/reports/export'] as $url) {
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs($this->staff)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertOk();
    }
});

/*
|--------------------------------------------------------------------------
| Jejak audit: siapa yang mencatat transaksi
|--------------------------------------------------------------------------
*/

test('transactions record who created them', function () {
    $f = reportFixtures();
    $this->actingAs($this->staff);

    postStockIn($f, $f->mouse, 20, 50000, '2026-12-01');
    postStockOut($f, $f->mouse, 5, '2026-12-02');

    $this->post('/transfers', [
        'from_warehouse_id' => $f->main->id,
        'to_warehouse_id' => $f->cabang->id,
        'transaction_date' => '2026-12-03',
        'items' => [['product_id' => $f->mouse->id, 'quantity' => 3]],
    ])->assertSessionHasNoErrors();

    $this->post('/stock-opnames', [
        'warehouse_id' => $f->main->id,
        'opname_date' => '2026-12-04',
        'items' => [['product_id' => $f->mouse->id, 'physical_stock' => 10]],
    ])->assertSessionHasNoErrors();

    expect(StockIn::first()->created_by)->toBe($this->staff->id)
        ->and(StockOut::first()->created_by)->toBe($this->staff->id)
        ->and(WarehouseTransfer::first()->created_by)->toBe($this->staff->id)
        ->and(StockOpname::first()->created_by)->toBe($this->staff->id)
        ->and(StockMovement::count())->toBeGreaterThan(0)
        ->and(StockMovement::whereNull('created_by')->count())->toBe(0);
});

test('created_by cannot be spoofed through request input', function () {
    $f = reportFixtures();
    $this->actingAs($this->staff);

    $this->post('/stock-ins', [
        'supplier_id' => $f->supplier->id,
        'warehouse_id' => $f->main->id,
        'transaction_date' => '2026-12-01',
        'created_by' => $this->admin->id,
        'items' => [['product_id' => $f->mouse->id, 'quantity' => 1, 'purchase_price' => 1000]],
    ]);

    expect(StockIn::firstOrFail()->created_by)->toBe($this->staff->id);
});

test('deleting a user keeps their transactions', function () {
    $f = reportFixtures();
    $this->actingAs($this->staff);
    postStockIn($f, $f->mouse, 5, 1000, '2026-12-01');

    $this->actingAs($this->admin)->delete("/users/{$this->staff->id}");

    $stockIn = StockIn::firstOrFail();
    expect($stockIn->created_by)->toBeNull()
        ->and($stockIn->creator)->toBeNull();
});

/*
|--------------------------------------------------------------------------
| Laporan Barang Masuk
|--------------------------------------------------------------------------
*/

test('stock in report lists rows with accurate summary', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');
    postStockIn($f, $f->pulpen, 100, 12000, '2026-12-05');

    $this->get('/reports?type=stock_in')->assertInertia(fn ($page) => $page
        ->component('Reports/Index')
        ->where('report.title', 'Laporan Barang Masuk')
        ->has('report.rows.data', 2)
        ->where('report.rows.data.0.product', 'Pulpen Hitam')   // terbaru dulu
        ->where('report.rows.data.0.subtotal', 1200000)
        ->where('report.rows.data.0.creator', 'Admin Utama')
        ->where('report.summary.0.value', 2)                    // jumlah transaksi
        ->where('report.summary.1.value', 110)                  // total unit
        ->where('report.summary.2.value', 1700000)              // 10*50.000 + 100*12.000
    );
});

test('stock in report respects date range, product, category and warehouse filters', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    postStockIn($f, $f->mouse, 10, 50000, '2026-11-15');
    postStockIn($f, $f->mouse, 20, 50000, '2026-12-10');
    postStockIn($f, $f->pulpen, 30, 12000, '2026-12-10');
    postStockIn($f, $f->mouse, 40, 50000, '2026-12-10', $f->cabang);

    $count = fn (string $query) => $this->get('/reports?type=stock_in&'.$query)
        ->assertInertia(fn ($page) => $page->has('report.rows.data'))
        ->viewData('page')['props']['report']['rows']['total'];

    expect($count(''))->toBe(4)
        ->and($count('from=2026-12-01&to=2026-12-31'))->toBe(3)
        ->and($count('from=2026-12-11'))->toBe(0)
        ->and($count('to=2026-11-30'))->toBe(1)
        ->and($count("product_id={$f->pulpen->id}"))->toBe(1)
        ->and($count("category_id={$f->elektronik->id}"))->toBe(3)
        ->and($count("warehouse_id={$f->cabang->id}"))->toBe(1)
        ->and($count("category_id={$f->elektronik->id}&from=2026-12-01&warehouse_id={$f->main->id}"))->toBe(1);
});

test('date range includes transactions on the boundary days', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    postStockIn($f, $f->mouse, 1, 1000, '2026-12-01');
    postStockIn($f, $f->mouse, 2, 1000, '2026-12-15');
    postStockIn($f, $f->mouse, 3, 1000, '2026-12-31');
    postStockOut($f, $f->mouse, 1, '2026-12-31');

    $this->get('/reports?type=stock_in&from=2026-12-01&to=2026-12-31')
        ->assertInertia(fn ($page) => $page->where('report.rows.total', 3)->where('report.summary.1.value', 6));

    $this->get('/reports?type=stock_in&from=2026-12-31&to=2026-12-31')
        ->assertInertia(fn ($page) => $page->where('report.rows.total', 1)->where('report.rows.data.0.date', '2026-12-31'));

    $this->get('/reports?type=stock_out&from=2026-12-31&to=2026-12-31')
        ->assertInertia(fn ($page) => $page->where('report.rows.total', 1));
});

test('summary covers the whole result, not only the current page', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    foreach (range(1, 30) as $day) {
        postStockIn($f, $f->mouse, 1, 1000, '2026-12-'.str_pad((string) (($day % 28) + 1), 2, '0', STR_PAD_LEFT));
    }

    $this->get('/reports?type=stock_in')->assertInertia(fn ($page) => $page
        ->has('report.rows.data', 25)
        ->where('report.rows.total', 30)
        ->where('report.summary.0.value', 30)
        ->where('report.summary.1.value', 30)
    );
});

/*
|--------------------------------------------------------------------------
| Laporan Barang Keluar
|--------------------------------------------------------------------------
*/

test('stock out report lists rows with summary', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    postStockIn($f, $f->mouse, 50, 50000, '2026-12-01');
    postStockOut($f, $f->mouse, 8, '2026-12-02', 'Divisi Sales');
    postStockOut($f, $f->mouse, 2, '2026-12-09', 'Divisi IT');

    $this->get('/reports?type=stock_out&from=2026-12-05')->assertInertia(fn ($page) => $page
        ->where('report.title', 'Laporan Barang Keluar')
        ->has('report.rows.data', 1)
        ->where('report.rows.data.0.recipient', 'Divisi IT')
        ->where('report.summary.0.value', 1)
        ->where('report.summary.1.value', 2)
    );
});

/*
|--------------------------------------------------------------------------
| Laporan Stok
|--------------------------------------------------------------------------
*/

test('stock report shows current position, status and value', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');
    postStockIn($f, $f->pulpen, 4, 12000, '2026-12-01');
    postStockOut($f, $f->pulpen, 4, '2026-12-02');

    DB::table('product_warehouse')->where('product_id', $f->mouse->id)->update(['minimum_stock' => 10]);

    $this->get('/reports')->assertInertia(fn ($page) => $page
        ->where('report.type', 'stock')
        ->where('report.usesDateRange', false)
        ->where('report.period', 'Posisi stok saat ini')
        ->has('report.rows.data', 2)
        ->where('report.rows.data.0.product', 'Mouse Wireless')
        ->where('report.rows.data.0.status', 'Menipis')
        ->where('report.rows.data.0.value', 500000)
        ->where('report.rows.data.1.status', 'Habis')
        ->where('report.summary.1.value', 10)      // total unit
        ->where('report.summary.2.value', 500000)  // nilai persediaan
        ->where('report.summary.3.value', 1)       // menipis
        ->where('report.summary.4.value', 1)       // habis
    );
});

test('stock report ignores the date range', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');

    $this->get('/reports?type=stock&from=2030-01-01&to=2030-12-31')
        ->assertInertia(fn ($page) => $page->has('report.rows.data', 1));
});

/*
|--------------------------------------------------------------------------
| Validasi
|--------------------------------------------------------------------------
*/

test('report filters are validated', function () {
    $this->actingAs($this->admin);

    $this->get('/reports?from=2026-12-10&to=2026-12-01')->assertSessionHasErrors('to');
    $this->get('/reports?type=rahasia')->assertSessionHasErrors('type');
    $this->get('/reports?product_id=9999')->assertSessionHasErrors('product_id');
    $this->get('/reports?from=bukan-tanggal')->assertSessionHasErrors('from');
});

/*
|--------------------------------------------------------------------------
| Unduh CSV
|--------------------------------------------------------------------------
*/

test('csv export contains header and rows with a utf-8 bom', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');

    $response = $this->get('/reports/export?type=stock_in')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($response->headers->get('Content-Disposition'))->toContain('stock-in-')->toContain('.csv');

    $csv = $response->streamedContent();

    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue();

    $lines = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))));

    expect($lines)->toHaveCount(2)
        ->and($lines[0])->toContain('Tanggal', 'Kode Transaksi', 'Barang', 'Dicatat Oleh')
        ->and($lines[1])->toContain('Mouse Wireless', '2026-12-01', 'PT Sumber Makmur', 'Admin Utama')
        ->and($lines[1])->toContain('500000');
});

test('csv export neutralises spreadsheet formula injection', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');
    postStockOut($f, $f->mouse, 1, '2026-12-02', '=HYPERLINK("http://jahat.example","klik")');
    postStockOut($f, $f->mouse, 1, '2026-12-03', '@SUM(1+1)');

    $csv = $this->get('/reports/export?type=stock_out')->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")
        ->and($csv)->toContain("'@SUM")
        ->and($csv)->not->toContain(',=HYPERLINK')
        ->and($csv)->not->toContain(',"=HYPERLINK');
});

test('csv export respects filters', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-11-01');
    postStockIn($f, $f->pulpen, 10, 12000, '2026-12-01');

    $csv = $this->get('/reports/export?type=stock_in&from=2026-12-01')->streamedContent();

    expect($csv)->toContain('Pulpen Hitam')->not->toContain('Mouse Wireless');
});

/*
|--------------------------------------------------------------------------
| Cetak
|--------------------------------------------------------------------------
*/

test('print page renders the report and escapes user content', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');
    postStockOut($f, $f->mouse, 1, '2026-12-02', '<script>alert(1)</script>');

    $this->get('/reports/print?type=stock_out&from=2026-12-01&to=2026-12-31')
        ->assertOk()
        ->assertSee('Laporan Barang Keluar')
        ->assertSee('01/12/2026 s/d 31/12/2026')
        ->assertSee('Mouse Wireless')
        ->assertSee('Admin Utama')
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('print page lists active filters and handles empty results', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);

    $this->get("/reports/print?type=stock_in&category_id={$f->atk->id}")
        ->assertOk()
        ->assertSee('Kategori')
        ->assertSee('ATK')
        ->assertSee('Tidak ada data untuk filter yang dipilih.');
});

test('legacy rows without a creator show a dash', function () {
    $f = reportFixtures();
    $this->actingAs($this->admin);
    postStockIn($f, $f->mouse, 10, 50000, '2026-12-01');
    StockIn::query()->update(['created_by' => null]);

    $this->get('/reports?type=stock_in')
        ->assertInertia(fn ($page) => $page->where('report.rows.data.0.creator', '-'));
});
