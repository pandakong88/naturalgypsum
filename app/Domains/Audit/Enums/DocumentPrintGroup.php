<?php

namespace App\Domains\Audit\Enums;

enum DocumentPrintGroup: string
{
    case Nota = 'nota';
    case SuratJalan = 'surat_jalan';
    case Paket = 'paket';

    public function label(): string
    {
        return match ($this) {
            self::Nota => 'Faktur / Struk Penjualan',
            self::SuratJalan => 'Surat Jalan',
            self::Paket => 'Paket Struk + Surat Jalan',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Nota => 'Faktur / Struk',
            self::SuratJalan => 'Surat Jalan',
            self::Paket => 'Paket (Struk + SJ)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Nota => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::SuratJalan => 'bg-success-subtle text-success border border-success-subtle',
            self::Paket => 'bg-dark-subtle text-dark border border-dark-subtle',
        };
    }
}
