<?php

namespace App\Domains\Audit\Models;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Enums\PrintApprovalStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'printable_type',
    'printable_id',
    'document_group',
    'requested_by',
    'reason',
    'status',
    'approval_token',
    'reviewed_by',
    'review_note',
    'reviewed_at',
    'expires_at',
    'used_by',
    'used_at',
])]
class PrintApprovalRequest extends Model
{
    protected $table = 'print_approval_requests';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_group' => DocumentPrintGroup::class,
            'status' => PrintApprovalStatus::class,
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function printable(): MorphTo
    {
        return $this->morphTo();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    public function printLogs(): HasMany
    {
        return $this->hasMany(DocumentPrintLog::class, 'approval_request_id');
    }

    public function scopeActiveApproved(Builder $query): Builder
    {
        return $query
            ->where('status', PrintApprovalStatus::Approved->value)
            ->where(function (Builder $q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isUsable(): bool
    {
        if ($this->status !== PrintApprovalStatus::Approved) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return true;
    }

    public function formattedToken(): ?string
    {
        if (! filled($this->approval_token)) {
            return null;
        }

        $clean = preg_replace('/\D+/', '', (string) $this->approval_token);
        if (strlen($clean) === 6) {
            return substr($clean, 0, 3).'-'.substr($clean, 3, 3);
        }

        return (string) $this->approval_token;
    }
}
