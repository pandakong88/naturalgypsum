<?php

namespace App\Domains\Sales\Enums;

enum StatusBeliLewat: string
{
    case Menunggu = 'menunggu';
    case Terpenuhi = 'terpenuhi';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu Pembelian',
            self::Terpenuhi => 'Terpenuhi',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Menunggu => 'warning',
            self::Terpenuhi => 'success',
            self::Dibatalkan => 'secondary',
        };
    }
}
