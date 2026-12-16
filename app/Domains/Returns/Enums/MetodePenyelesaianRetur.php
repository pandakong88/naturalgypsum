<?php

namespace App\Domains\Returns\Enums;

enum MetodePenyelesaianRetur: string
{
    case PotongPiutang = 'potong_piutang';
    case Refund = 'refund';
    case TukarBarang = 'tukar_barang';
    case SaldoKredit = 'saldo_kredit';

    public function label(): string
    {
        return match ($this) {
            self::PotongPiutang => 'Potong Piutang Faktur',
            self::Refund => 'Refund Uang (Tunai / Transfer)',
            self::TukarBarang => 'Tukar Barang (Ganti Motif / Baru)',
            self::SaldoKredit => 'Saldo Kredit / Deposit',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::PotongPiutang => 'Potong Piutang',
            self::Refund => 'Refund Dana',
            self::TukarBarang => 'Tukar Barang',
            self::SaldoKredit => 'Saldo Kredit',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PotongPiutang => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Refund => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::TukarBarang => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::SaldoKredit => 'bg-primary-subtle text-primary border border-primary-subtle',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::PotongPiutang => 'bi-journal-minus',
            self::Refund => 'bi-cash-coin',
            self::TukarBarang => 'bi-arrow-left-right',
            self::SaldoKredit => 'bi-wallet2',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::PotongPiutang => 'Kurangi sisa tagihan faktur yang belum lunas secara otomatis.',
            self::Refund => 'Kembalikan uang tunai atau transfer bank ke pelanggan.',
            self::TukarBarang => 'Ganti dengan barang/motif lain & hitung selisih harga.',
            self::SaldoKredit => 'Simpan sebagai deposit pelanggan untuk transaksi berikutnya.',
        };
    }
}
