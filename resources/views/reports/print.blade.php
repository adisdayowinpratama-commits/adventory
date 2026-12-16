<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report->title() }} - {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111827; }
        h1 { margin: 0 0 4px; font-size: 20px; }
        .muted { color: #6b7280; }
        .meta { margin: 12px 0 16px; line-height: 1.6; }
        .meta strong { display: inline-block; min-width: 90px; }
        .summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
        .summary div { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 12px; }
        .summary b { display: block; font-size: 15px; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .right { text-align: right; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .note { margin: 12px 0; padding: 8px 12px; border: 1px solid #f59e0b; background: #fffbeb; border-radius: 6px; }
        .toolbar { margin-bottom: 16px; }
        .toolbar button { padding: 8px 16px; font-size: 13px; cursor: pointer; }
        .footer { margin-top: 16px; font-size: 11px; }
        @media print {
            body { padding: 0; }
            .toolbar { display: none; }
            @page { size: A4 landscape; margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <span class="muted">Pilih "Simpan sebagai PDF" di dialog cetak untuk mengunduh PDF.</span>
    </div>

    <h1>{{ $report->title() }}</h1>
    <div class="muted">{{ config('app.name') }}</div>

    <div class="meta">
        <div><strong>Periode</strong>: {{ $report->periodLabel() }}</div>
        @foreach ($report->activeFilterLabels() as $label => $value)
            <div><strong>{{ $label }}</strong>: {{ $value }}</div>
        @endforeach
        <div><strong>Dicetak</strong>: {{ $generatedAt->format('d/m/Y H:i') }} oleh {{ $generatedBy }}</div>
    </div>

    <div class="summary">
        @foreach ($summary as $item)
            <div>{{ $item['label'] }}<b>{{ $report->formatValue($item['type'], $item['value']) }}</b></div>
        @endforeach
    </div>

    @if ($truncated)
        <div class="note">
            Hasil melebihi {{ number_format($printLimit, 0, ',', '.') }} baris, sehingga hanya sebagian yang dicetak.
            Persempit filter atau gunakan Unduh CSV untuk data lengkap.
        </div>
    @endif

    <table>
        <thead>
            <tr>
                <th class="right" style="width: 32px">No</th>
                @foreach ($columns as $column)
                    <th class="{{ $column['align'] === 'right' ? 'right' : '' }}">{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="right">{{ $index + 1 }}</td>
                    @foreach ($columns as $column)
                        <td class="{{ $column['align'] === 'right' ? 'right' : '' }}">
                            {{ $report->formatValue($column['type'], $row[$column['key']] ?? null) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) + 1 }}" class="muted" style="text-align:center; padding: 24px">
                        Tidak ada data untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer muted">Total {{ number_format($rows->count(), 0, ',', '.') }} baris ditampilkan.</div>

    <script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
