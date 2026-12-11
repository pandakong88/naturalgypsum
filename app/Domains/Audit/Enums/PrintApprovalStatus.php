<?php

namespace App\Domains\Audit\Enums;

enum PrintApprovalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Used = 'used';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu ACC',
            self::Approved => 'Disetujui (Aktif)',
            self::Rejected => 'Ditolak',
            self::Used => 'Sudah Dipakai',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            self::Approved => 'bg-success-subtle text-success border border-success-subtle',
            self::Rejected => 'bg-danger-subtle text-danger border border-danger-subtle',
            self::Used => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            self::Expired => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        };
    }
}
