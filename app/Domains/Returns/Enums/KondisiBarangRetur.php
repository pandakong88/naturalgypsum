<?php

namespace App\Domains\Returns\Enums;

enum KondisiBarangRetur: string
{
    case LayakJual = 'layak_jual';
    case Rusak = 'rusak';

    public function label(): string
    {
        return match ($this) {
            self::LayakJual => 'Layak Jual (Masuk Stok)',
            self::Rusak => 'Rusak / Cacat (BS)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::LayakJual => 'Layak Jual',
            self::Rusak => 'Rusak / BS',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LayakJual => 'bg-success-subtle text-success border border-success-subtle',
            self::Rusak => 'bg-danger-subtle text-danger border border-danger-subtle',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::LayakJual => 'bi-check-circle-fill',
            self::Rusak => 'bi-exclamation-triangle-fill',
        };
    }

    public function restoresStock(): bool
    {
        return $this === self::LayakJual;
    }
}
