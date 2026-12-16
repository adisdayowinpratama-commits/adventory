<?php

namespace App\Reports;

use App\Support\StockStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Definisi 3 laporan inventaris: stok, barang masuk, dan barang keluar.
 *
 * Satu kelas ini dipakai oleh pratinjau (Inertia), cetak (Blade), dan unduh (CSV),
 * sehingga angka yang tampil selalu sama di ketiganya.
 */
final class InventoryReport
{
    public const STOCK = 'stock';

    public const STOCK_IN = 'stock_in';

    public const STOCK_OUT = 'stock_out';

    public const TYPES = [
        self::STOCK => 'Laporan Stok Barang',
        self::STOCK_IN => 'Laporan Barang Masuk',
        self::STOCK_OUT => 'Laporan Barang Keluar',
    ];

    /**
     * @param  array{from?: ?string, to?: ?string, product_id?: ?int, category_id?: ?int, warehouse_id?: ?int}  $filters
     */
    public function __construct(
        public readonly string $type,
        public readonly array $filters = [],
    ) {
        if (! isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException("Jenis laporan tidak dikenal: {$type}");
        }
    }

    public function title(): string
    {
        return self::TYPES[$this->type];
    }

    /** Laporan stok adalah posisi saat ini, sehingga filter tanggal tidak berlaku. */
    public function usesDateRange(): bool
    {
        return $this->type !== self::STOCK;
    }

    public function periodLabel(): string
    {
        if (! $this->usesDateRange()) {
            return 'Posisi stok saat ini';
        }

        $from = $this->filters['from'] ?? null;
        $to = $this->filters['to'] ?? null;

        return match (true) {
            $from && $to => $this->date($from).' s/d '.$this->date($to),
            (bool) $from => 'Mulai '.$this->date($from),
            (bool) $to => 'Sampai '.$this->date($to),
            default => 'Semua periode',
        };
    }

    /**
     * Filter non-tanggal yang aktif, untuk judul laporan cetak.
     *
     * @return array<string, string>
     */
    public function activeFilterLabels(): array
    {
        $labels = [];

        if ($id = $this->filters['product_id'] ?? null) {
            $product = DB::table('products')->where('id', $id)->first(['sku', 'name']);
            $labels['Barang'] = $product ? "{$product->sku} - {$product->name}" : (string) $id;
        }

        if ($id = $this->filters['category_id'] ?? null) {
            $labels['Kategori'] = DB::table('categories')->where('id', $id)->value('name') ?? (string) $id;
        }

        if ($id = $this->filters['warehouse_id'] ?? null) {
            $labels['Gudang'] = DB::table('warehouses')->where('id', $id)->value('name') ?? (string) $id;
        }

        return $labels;
    }

    /**
     * @return array<int, array{key: string, label: string, type: string, align: string}>
     */
    public function columns(): array
    {
        return match ($this->type) {
            self::STOCK => [
                $this->col('sku', 'SKU'),
                $this->col('product', 'Barang'),
                $this->col('category', 'Kategori'),
                $this->col('warehouse', 'Gudang'),
                $this->col('stock', 'Stok', 'number'),
                $this->col('unit', 'Satuan'),
                $this->col('minimum_stock', 'Minimum', 'number'),
                $this->col('status', 'Status'),
                $this->col('value', 'Nilai Persediaan (Rp)', 'money'),
            ],
            self::STOCK_IN => [
                $this->col('date', 'Tanggal', 'date'),
                $this->col('code', 'Kode Transaksi'),
                $this->col('supplier', 'Supplier'),
                $this->col('warehouse', 'Gudang'),
                $this->col('sku', 'SKU'),
                $this->col('product', 'Barang'),
                $this->col('category', 'Kategori'),
                $this->col('quantity', 'Jumlah', 'number'),
                $this->col('price', 'Harga Beli (Rp)', 'money'),
                $this->col('subtotal', 'Subtotal (Rp)', 'money'),
                $this->col('creator', 'Dicatat Oleh'),
            ],
            self::STOCK_OUT => [
                $this->col('date', 'Tanggal', 'date'),
                $this->col('code', 'Kode Transaksi'),
                $this->col('warehouse', 'Gudang'),
                $this->col('recipient', 'Penerima'),
                $this->col('purpose', 'Tujuan'),
                $this->col('sku', 'SKU'),
                $this->col('product', 'Barang'),
                $this->col('category', 'Kategori'),
                $this->col('quantity', 'Jumlah', 'number'),
                $this->col('creator', 'Dicatat Oleh'),
            ],
        };
    }

    /** Query baris laporan, sudah terurut. */
    public function query(): Builder
    {
        return match ($this->type) {
            self::STOCK => $this->stockBase()
                ->select([
                    'p.sku', 'p.name as product', 'c.name as category', 'w.name as warehouse',
                    'p.unit', 'pw.stock', 'pw.minimum_stock', 'p.purchase_price',
                ])
                ->orderBy('p.name')->orderBy('w.name'),

            self::STOCK_IN => $this->stockInBase()
                ->select([
                    't.transaction_date as date', 't.transaction_code as code', 's.name as supplier',
                    'w.name as warehouse', 'p.sku', 'p.name as product', 'c.name as category',
                    'i.quantity', 'i.purchase_price as price', 'u.name as creator',
                ])
                ->orderByDesc('t.transaction_date')->orderByDesc('t.id')->orderBy('p.name'),

            self::STOCK_OUT => $this->stockOutBase()
                ->select([
                    't.transaction_date as date', 't.transaction_code as code', 'w.name as warehouse',
                    't.recipient', 't.purpose', 'p.sku', 'p.name as product', 'c.name as category',
                    'i.quantity', 'u.name as creator',
                ])
                ->orderByDesc('t.transaction_date')->orderByDesc('t.id')->orderBy('p.name'),
        };
    }

    /**
     * Ringkasan keseluruhan hasil filter (bukan hanya halaman yang tampil).
     *
     * @return array<int, array{label: string, value: int|float, type: string}>
     */
    public function summary(): array
    {
        if ($this->type === self::STOCK) {
            $row = $this->stockBase()->selectRaw(
                'COUNT(*) as row_count,
                 COALESCE(SUM(pw.stock), 0) as total_units,
                 COALESCE(SUM(pw.stock * p.purchase_price), 0) as total_value,
                 COALESCE(SUM(CASE WHEN pw.stock = 0 THEN 1 ELSE 0 END), 0) as empty_count,
                 COALESCE(SUM(CASE WHEN pw.stock > 0 AND pw.minimum_stock > 0 AND pw.stock <= pw.minimum_stock THEN 1 ELSE 0 END), 0) as low_count'
            )->first();

            return [
                ['label' => 'Baris Persediaan', 'value' => (int) $row->row_count, 'type' => 'number'],
                ['label' => 'Total Unit', 'value' => (int) $row->total_units, 'type' => 'number'],
                ['label' => 'Nilai Persediaan (Rp)', 'value' => (float) $row->total_value, 'type' => 'money'],
                ['label' => 'Stok Menipis', 'value' => (int) $row->low_count, 'type' => 'number'],
                ['label' => 'Stok Habis', 'value' => (int) $row->empty_count, 'type' => 'number'],
            ];
        }

        if ($this->type === self::STOCK_IN) {
            $row = $this->stockInBase()->selectRaw(
                'COUNT(DISTINCT t.id) as transaction_count,
                 COALESCE(SUM(i.quantity), 0) as total_units,
                 COALESCE(SUM(i.quantity * i.purchase_price), 0) as total_value'
            )->first();

            return [
                ['label' => 'Jumlah Transaksi', 'value' => (int) $row->transaction_count, 'type' => 'number'],
                ['label' => 'Total Unit Masuk', 'value' => (int) $row->total_units, 'type' => 'number'],
                ['label' => 'Total Nilai Pembelian (Rp)', 'value' => (float) $row->total_value, 'type' => 'money'],
            ];
        }

        $row = $this->stockOutBase()->selectRaw(
            'COUNT(DISTINCT t.id) as transaction_count, COALESCE(SUM(i.quantity), 0) as total_units'
        )->first();

        return [
            ['label' => 'Jumlah Transaksi', 'value' => (int) $row->transaction_count, 'type' => 'number'],
            ['label' => 'Total Unit Keluar', 'value' => (int) $row->total_units, 'type' => 'number'],
        ];
    }

    /**
     * Ubah baris database menjadi nilai mentah per kolom.
     *
     * @return array<string, string|int|float|null>
     */
    public function mapRow(object $row): array
    {
        $category = $row->category ?? null;
        $creator = $row->creator ?? null;

        return match ($this->type) {
            self::STOCK => [
                'sku' => $row->sku,
                'product' => $row->product,
                'category' => $category ?? '-',
                'warehouse' => $row->warehouse,
                'stock' => (int) $row->stock,
                'unit' => $row->unit,
                'minimum_stock' => (int) $row->minimum_stock,
                'status' => $this->stockStatus((int) $row->stock, (int) $row->minimum_stock),
                'value' => (float) $row->stock * (float) $row->purchase_price,
            ],
            self::STOCK_IN => [
                'date' => substr((string) $row->date, 0, 10),
                'code' => $row->code,
                'supplier' => $row->supplier ?? '-',
                'warehouse' => $row->warehouse,
                'sku' => $row->sku,
                'product' => $row->product,
                'category' => $category ?? '-',
                'quantity' => (int) $row->quantity,
                'price' => (float) $row->price,
                'subtotal' => (float) $row->quantity * (float) $row->price,
                'creator' => $creator ?? '-',
            ],
            self::STOCK_OUT => [
                'date' => substr((string) $row->date, 0, 10),
                'code' => $row->code,
                'warehouse' => $row->warehouse,
                'recipient' => $row->recipient,
                'purpose' => $row->purpose,
                'sku' => $row->sku,
                'product' => $row->product,
                'category' => $category ?? '-',
                'quantity' => (int) $row->quantity,
                'creator' => $creator ?? '-',
            ],
        };
    }

    /** Format nilai untuk tampilan cetak (pratinjau memformat sendiri di Vue). */
    public function formatValue(string $type, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($type) {
            'number' => number_format((float) $value, 0, ',', '.'),
            'money' => number_format((float) $value, fmod((float) $value, 1) === 0.0 ? 0 : 2, ',', '.'),
            'date' => $this->date((string) $value),
            default => (string) $value,
        };
    }

    private function stockStatus(int $stock, int $minimum): string
    {
        return StockStatus::label(StockStatus::of($stock, $minimum));
    }

    private function stockBase(): Builder
    {
        return DB::table('product_warehouse as pw')
            ->join('products as p', 'p.id', '=', 'pw.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->join('warehouses as w', 'w.id', '=', 'pw.warehouse_id')
            ->when($this->filters['product_id'] ?? null, fn (Builder $q, $id) => $q->where('p.id', $id))
            ->when($this->filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('p.category_id', $id))
            ->when($this->filters['warehouse_id'] ?? null, fn (Builder $q, $id) => $q->where('pw.warehouse_id', $id));
    }

    private function stockInBase(): Builder
    {
        return $this->transactionFilters(
            DB::table('stock_in_items as i')
                ->join('stock_ins as t', 't.id', '=', 'i.stock_in_id')
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                ->leftJoin('suppliers as s', 's.id', '=', 't.supplier_id')
                ->join('warehouses as w', 'w.id', '=', 't.warehouse_id')
                ->leftJoin('users as u', 'u.id', '=', 't.created_by')
        );
    }

    private function stockOutBase(): Builder
    {
        return $this->transactionFilters(
            DB::table('stock_out_items as i')
                ->join('stock_outs as t', 't.id', '=', 'i.stock_out_id')
                ->join('products as p', 'p.id', '=', 'i.product_id')
                ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
                ->join('warehouses as w', 'w.id', '=', 't.warehouse_id')
                ->leftJoin('users as u', 'u.id', '=', 't.created_by')
        );
    }

    private function transactionFilters(Builder $query): Builder
    {
        return $query
            // whereDate: kolom bisa tersimpan sebagai "2026-12-31 00:00:00" (cast date pada model),
            // sehingga perbandingan string biasa akan membuang transaksi di hari batas.
            ->when($this->filters['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('t.transaction_date', '>=', $d))
            ->when($this->filters['to'] ?? null, fn (Builder $q, $d) => $q->whereDate('t.transaction_date', '<=', $d))
            ->when($this->filters['product_id'] ?? null, fn (Builder $q, $id) => $q->where('p.id', $id))
            ->when($this->filters['category_id'] ?? null, fn (Builder $q, $id) => $q->where('p.category_id', $id))
            ->when($this->filters['warehouse_id'] ?? null, fn (Builder $q, $id) => $q->where('t.warehouse_id', $id));
    }

    /**
     * @return array{key: string, label: string, type: string, align: string}
     */
    private function col(string $key, string $label, string $type = 'text'): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'type' => $type,
            'align' => in_array($type, ['number', 'money'], true) ? 'right' : 'left',
        ];
    }

    private function date(string $value): string
    {
        return date('d/m/Y', strtotime($value));
    }
}
