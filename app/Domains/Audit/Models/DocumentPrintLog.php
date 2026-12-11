<?php

namespace App\Domains\Audit\Models;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'printable_type',
    'printable_id',
    'document_group',
    'document_format',
    'print_number',
    'printed_by',
    'approval_request_id',
    'approved_by',
    'authorization_type',
    'reason',
    'ip_address',
    'printed_at',
])]
class DocumentPrintLog extends Model
{
    protected $table = 'document_print_logs';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_group' => DocumentPrintGroup::class,
            'print_number' => 'integer',
            'printed_at' => 'datetime',
        ];
    }

    public function printable(): MorphTo
    {
        return $this->morphTo();
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'printed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(PrintApprovalRequest::class, 'approval_request_id');
    }

    public function isCopy(): bool
    {
        return $this->print_number > 1;
    }

    public function formatLabel(): string
    {
        return match ($this->document_format) {
            'faktur_a4' => 'Faktur A4/A5',
            'struk_thermal' => 'Struk Thermal',
            'surat_jalan_a4' => 'Surat Jalan A4/A5',
            'surat_jalan_thermal' => 'Surat Jalan Thermal',
            'thermal_paket' => 'Paket Struk + SJ Thermal',
            default => strtoupper(str_replace('_', ' ', (string) $this->document_format)),
        };
    }

    public function authorizationLabel(): string
    {
        return match ($this->authorization_type) {
            'original' => 'Cetak Asli (#1)',
            'approved_request' => 'Izin Online Owner',
            'otp_token' => 'Kode Token OTP',
            'direct_bypass' => 'Cetak Langsung (Akses Khusus)',
            default => (string) $this->authorization_type,
        };
    }
}
