<?php

namespace App\Domains\Returns\Enums;

enum StatusReturSupplier: string
{
    case MenungguSupplier = 'menunggu_supplier';
    case Selesai = 'selesai';

    public function label(): string
    {
        return match ($this) {
            self::MenungguSupplier => 'Menunggu Penyelesaian Supplier',
            self::Selesai => 'Selesai',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::MenungguSupplier => 'Menunggu Supplier',
            self::Selesai => 'Selesai',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::MenungguSupplier => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Selesai => 'bg-success-subtle text-success border border-success-subtle',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::MenungguSupplier => 'bi-hourglass-split',
            self::Selesai => 'bi-check-circle-fill',
        };
    }
}
