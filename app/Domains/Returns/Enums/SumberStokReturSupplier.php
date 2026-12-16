<?php

namespace App\Domains\Returns\Enums;

enum SumberStokReturSupplier: string
{
    case StokGudang = 'stok_gudang';
    case BarangBs = 'barang_bs';

    public function label(): string
    {
        return match ($this) {
            self::StokGudang => 'Dari Stok Gudang (Potong Stok)',
            self::BarangBs => 'Barang BS / Non-Stok (Tidak Potong Stok)',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::StokGudang => 'Stok Gudang',
            self::BarangBs => 'Barang BS',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::StokGudang => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::BarangBs => 'bg-danger-subtle text-danger border border-danger-subtle',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::StokGudang => 'bi-box-arrow-up',
            self::BarangBs => 'bi-exclamation-triangle-fill',
        };
    }

    public function deductsStock(): bool
    {
        return $this === self::StokGudang;
    }
}
