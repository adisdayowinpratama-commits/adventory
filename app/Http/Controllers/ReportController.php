<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Reports\InventoryReport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan inventaris. Hanya dapat diakses administrator (lihat routes/web.php).
 */
class ReportController extends Controller
{
    /** Batas baris pada halaman cetak agar browser tidak membeku. */
    private const PRINT_LIMIT = 5000;

    public function index(Request $request): Response
    {
        $report = $this->makeReport($request);

        $rows = $report->query()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (object $row) => $report->mapRow($row));

        return Inertia::render('Reports/Index', [
            'report' => [
                'type' => $report->type,
                'title' => $report->title(),
                'period' => $report->periodLabel(),
                'usesDateRange' => $report->usesDateRange(),
                'columns' => $report->columns(),
                'summary' => $report->summary(),
                'rows' => $rows,
            ],
            'filters' => [
                'type' => $report->type,
                'from' => $report->filters['from'] ?? null,
                'to' => $report->filters['to'] ?? null,
                'product_id' => $report->filters['product_id'] ?? null,
                'category_id' => $report->filters['category_id'] ?? null,
                'warehouse_id' => $report->filters['warehouse_id'] ?? null,
            ],
            'types' => collect(InventoryReport::TYPES)
                ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
                ->values(),
            'products' => Product::orderBy('name')->get(['id', 'sku', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'warehouses' => Warehouse::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function print(Request $request): View
    {
        $report = $this->makeReport($request);

        $rows = $report->query()->limit(self::PRINT_LIMIT + 1)->get();
        $truncated = $rows->count() > self::PRINT_LIMIT;

        return view('reports.print', [
            'report' => $report,
            'columns' => $report->columns(),
            'rows' => $rows->take(self::PRINT_LIMIT)->map(fn (object $row) => $report->mapRow($row)),
            'summary' => $report->summary(),
            'truncated' => $truncated,
            'printLimit' => self::PRINT_LIMIT,
            'generatedBy' => $request->user()->name,
            'generatedAt' => now(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->makeReport($request);
        $columns = $report->columns();
        $filename = sprintf('%s-%s.csv', str_replace('_', '-', $report->type), now()->format('Ymd-His'));

        return response()->streamDownload(function () use ($report, $columns) {
            $out = fopen('php://output', 'w');

            // BOM agar Excel membaca UTF-8 (nama barang berhuruf non-ASCII) dengan benar.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, array_column($columns, 'label'));

            foreach ($report->query()->cursor() as $row) {
                $mapped = $report->mapRow($row);

                fputcsv($out, array_map(
                    fn (array $column) => $this->csvCell($mapped[$column['key']] ?? null),
                    $columns,
                ));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function makeReport(Request $request): InventoryReport
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::in(array_keys(InventoryReport::TYPES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
        ]);

        return new InventoryReport(
            $validated['type'] ?? InventoryReport::STOCK,
            collect($validated)->except('type')->filter()->all(),
        );
    }

    /**
     * Netralkan "CSV injection": teks yang diawali = + - @ akan dieksekusi sebagai
     * rumus oleh Excel/Sheets, sedangkan kolom seperti penerima & tujuan diisi bebas.
     */
    private function csvCell(mixed $value): string|int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        $text = (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
