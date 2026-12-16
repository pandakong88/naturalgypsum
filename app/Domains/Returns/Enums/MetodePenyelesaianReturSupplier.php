<?php

namespace App\Domains\Returns\Enums;

enum MetodePenyelesaianReturSupplier: string
{
    case PotongHutang = 'potong_hutang';
    case TukarBarang = 'tukar_barang';
    case Refund = 'refund';
    case SaldoKredit = 'saldo_kredit';

    public function label(): string
    {
        return match ($this) {
            self::PotongHutang => 'Potong Hutang Pembelian (Nota Debet)',
            self::TukarBarang => 'Tukar / Kirim Barang Pengganti',
            self::Refund => 'Refund Dana dari Supplier',
            self::SaldoKredit => 'Saldo Deposit / Kredit Supplier',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PotongHutang => 'Potong Hutang',
            self::TukarBarang => 'Tukar Pengganti',
            self::Refund => 'Refund Dana',
            self::SaldoKredit => 'Saldo Deposit',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PotongHutang => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::TukarBarang => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Refund => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::SaldoKredit => 'bg-success-subtle text-success border border-success-subtle',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PotongHutang => 'bi-journal-minus',
            self::TukarBarang => 'bi-arrow-left-right',
            self::Refund => 'bi-cash-coin',
            self::SaldoKredit => 'bi-wallet2',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PotongHutang => 'Kurangi sisa hutang faktur pembelian yang masih tempo secara otomatis.',
            self::TukarBarang => 'Supplier mengirim barang pengganti baru (otomatis menambah stok gudang).',
            self::Refund => 'Supplier mengembalikan uang via transfer bank atau tunai ke toko.',
            self::SaldoKredit => 'Simpan nilai klaim sebagai deposit di supplier untuk bayar hutang berikutnya.',
        };
    }
}
