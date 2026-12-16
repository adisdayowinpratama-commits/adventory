<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

/**
 * Satu definisi status stok untuk Dashboard, Persediaan, dan Laporan.
 *
 *  - Habis   : stok = 0
 *  - Menipis : stok > 0, batas minimum diatur (> 0), dan stok <= minimum
 *  - Aman    : selain itu (termasuk barang tanpa batas minimum)
 */
final class StockStatus
{
    public const SAFE = 'safe';

    public const LOW = 'low';

    public const EMPTY = 'empty';

    public const ALL = [self::SAFE, self::LOW, self::EMPTY];

    public static function of(int $stock, int $minimum): string
    {
        return match (true) {
            $stock === 0 => self::EMPTY,
            $minimum > 0 && $stock <= $minimum => self::LOW,
            default => self::SAFE,
        };
    }

    public static function label(string $status): string
    {
        return match ($status) {
            self::EMPTY => 'Habis',
            self::LOW => 'Menipis',
            default => 'Aman',
        };
    }

    public static function isValid(?string $status): bool
    {
        return in_array($status, self::ALL, true);
    }

    /**
     * Batasi query product_warehouse (dengan alias tabel $table) ke satu status.
     */
    public static function apply(Builder $query, string $status, string $table = 'pw'): Builder
    {
        return match ($status) {
            self::EMPTY => $query->where("$table.stock", 0),

            self::LOW => $query
                ->where("$table.stock", '>', 0)
                ->where("$table.minimum_stock", '>', 0)
                ->whereColumn("$table.stock", '<=', "$table.minimum_stock"),

            self::SAFE => $query
                ->where("$table.stock", '>', 0)
                ->where(fn (Builder $q) => $q
                    ->where("$table.minimum_stock", 0)
                    ->orWhereColumn("$table.stock", '>', "$table.minimum_stock")),

            default => $query,
        };
    }
}
