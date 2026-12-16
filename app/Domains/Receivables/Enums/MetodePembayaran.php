<?php

namespace App\Domains\Receivables\Enums;

enum MetodePembayaran: string
{
    case Tunai = 'tunai';
    case Transfer = 'transfer';
    case SaldoKredit = 'saldo_kredit';
    case Lainnya = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai (Cash)',
            self::Transfer => 'Transfer Bank',
            self::SaldoKredit => 'Saldo Kredit Retur',
            self::Lainnya => 'Lainnya',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Tunai => 'bg-success-subtle text-success border border-success-subtle',
            self::Transfer => 'bg-primary-subtle text-primary border border-primary-subtle',
            self::SaldoKredit => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Lainnya => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
    }
}
