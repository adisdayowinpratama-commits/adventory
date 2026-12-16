<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case WarehouseStaff = 'warehouse_staff';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::WarehouseStaff => 'Petugas Gudang',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
