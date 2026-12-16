<?php

namespace App\Domains\Purchasing\Models;

use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Enums\StatusPembayaranPembelian;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use App\Models\User;
use Database\Factories\PembelianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'supplier_id',
    'user_id',
    'no_pembelian',
    'no_faktur_supplier',
    'no_surat_jalan',
    'no_kontainer',
    'no_polisi',
    'tanggal',
    'total',
    'nilai_diterima',
    'status',
    'status_pembayaran',
    'tanggal_jatuh_tempo',
    'nominal_bayar',
    'sisa_hutang',
    'tanggal_diterima',
    'diterima_by',
    'keterangan',
    'created_by',
    'updated_by',
])]
class Pembelian extends Model
{
    /** @use HasFactory<PembelianFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'pembelian';

    protected static function newFactory(): PembelianFactory
    {
        return PembelianFactory::new();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_diterima' => 'date',
            'total' => 'decimal:2',
            'nilai_diterima' => 'decimal:2',
            'nominal_bayar' => 'decimal:2',
            'sisa_hutang' => 'decimal:2',
            'status' => StatusPembelian::class,
            'status_pembayaran' => StatusPembayaranPembelian::class,
        ];
    }

    /**
     * Get the supplier for this purchase.
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    /**
     * Get the user assigned to this purchase.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the purchase line items.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'pembelian_id');
    }

    /**
     * Alias for details relationship.
     */
    public function detailPembelian(): HasMany
    {
        return $this->hasMany(DetailPembelian::class, 'pembelian_id');
    }

    /**
     * Get warehouse receipt / truck delivery history for this purchase.
     */
    public function penerimaan(): HasMany
    {
        return $this->hasMany(PenerimaanPembelian::class, 'pembelian_id')
            ->orderBy('tanggal_diterima')
            ->orderBy('id');
    }

    /**
     * Get payment history for this purchase.
     */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranPembelian::class, 'pembelian_id');
    }

    /**
     * Get supplier returns linked to this purchase.
     */
    public function returs(): HasMany
    {
        return $this->hasMany(ReturSupplier::class, 'pembelian_id');
    }

    /**
     * Get direct-from-supplier fulfillment items (Beli Lewat) fulfilled by this purchase.
     */
    public function pemenuhanBeliLewat(): HasMany
    {
        return $this->hasMany(PemenuhanBeliLewat::class, 'pembelian_id');
    }

    /**
     * Total active supplier return credit (Nota Debet) cutting this purchase debt.
     */
    public function totalPotongRetur(): float
    {
        return round((float) $this->returs()
            ->whereNull('deleted_at')
            ->where('status', StatusReturSupplier::Selesai->value)
            ->sum('nilai_potong_hutang'), 2);
    }

    /**
     * Recalculate remaining supplier debt and payment status after payments or supplier return credit notes.
     */
    public function recalculateHutang(?int $userId = null): self
    {
        if ($this->isCancelled() || $this->isOrdered()) {
            return $this;
        }

        $tagihanAktif = $this->tagihanAktif();
        $totalPotongRetur = $this->totalPotongRetur();
        $tagihanNetto = max(0.00, round($tagihanAktif - $totalPotongRetur, 2));
        $nominalBayar = round((float) $this->nominal_bayar, 2);
        $sisaHutang = max(0.00, round($tagihanNetto - $nominalBayar, 2));

        $newStatus = match (true) {
            $sisaHutang <= 0.00 && ($this->isReceived() || ($nominalBayar + $totalPotongRetur) >= (float) $this->total) => StatusPembayaranPembelian::Lunas,
            ($nominalBayar + $totalPotongRetur) > 0.00 => StatusPembayaranPembelian::Sebagian,
            default => StatusPembayaranPembelian::Tempo,
        };

        $updateData = [
            'sisa_hutang' => $sisaHutang,
            'status_pembayaran' => $newStatus,
        ];
        if ($userId !== null) {
            $updateData['updated_by'] = $userId;
        }

        $this->update($updateData);

        return $this;
    }

    /**
     * Get the user who received the goods at warehouse.
     */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_by');
    }

    /**
     * Get the user who created this record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this record.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isReceived(): bool
    {
        return $this->status === StatusPembelian::Received;
    }

    public function isPartial(): bool
    {
        return $this->status === StatusPembelian::Partial;
    }

    public function isOrdered(): bool
    {
        return $this->status === StatusPembelian::Ordered;
    }

    public function canReceive(): bool
    {
        return $this->status === StatusPembelian::Ordered || $this->status === StatusPembelian::Partial;
    }

    public function hasReceivedGoods(): bool
    {
        return $this->status === StatusPembelian::Received || $this->status === StatusPembelian::Partial;
    }

    /**
     * Active billable amount based on goods physically received in the warehouse.
     */
    public function tagihanAktif(): float
    {
        if ($this->isOrdered() || $this->isCancelled()) {
            return 0.00;
        }

        $nilaiDiterima = (float) $this->nilai_diterima;
        if ($this->isReceived() && $nilaiDiterima <= 0.00 && (float) $this->total > 0.00) {
            return (float) $this->total;
        }

        return round($nilaiDiterima, 2);
    }

    /**
     * Remaining PO value for items not yet received at warehouse.
     */
    public function estimasiSisaBelumDatang(): float
    {
        if ($this->isReceived() || $this->isCancelled()) {
            return 0.00;
        }

        return max(0.00, round((float) $this->total - (float) $this->nilai_diterima, 2));
    }

    /**
     * Percentage of PO value physically received (0-100).
     */
    public function persentaseDiterima(): int
    {
        if ($this->isReceived()) {
            return 100;
        }

        $total = (float) $this->total;
        if ($this->isCancelled() || $total <= 0.00) {
            return 0;
        }

        return (int) min(100, max(0, round(((float) $this->nilai_diterima / $total) * 100)));
    }

    /**
     * Resolve payment status consistently based on received billable value and recorded payments.
     */
    public static function resolveStatusPembayaran(
        StatusPembelian $status,
        float $total,
        float $nilaiDiterima,
        float $nominalBayar
    ): StatusPembayaranPembelian {
        $tagihanAktif = ($status === StatusPembelian::Ordered || $status === StatusPembelian::Cancelled)
            ? 0.00
            : $nilaiDiterima;

        $sisaHutang = max(0.00, round($tagihanAktif - $nominalBayar, 2));

        return match (true) {
            $sisaHutang <= 0.00 && $nominalBayar >= $total && $total > 0.00 => StatusPembayaranPembelian::Lunas,
            $sisaHutang <= 0.00 && $status === StatusPembelian::Received => StatusPembayaranPembelian::Lunas,
            $nominalBayar > 0.00 => StatusPembayaranPembelian::Sebagian,
            default => StatusPembayaranPembelian::Tempo,
        };
    }

    public function isTempo(): bool
    {
        return $this->status_pembayaran === StatusPembayaranPembelian::Tempo || $this->status_pembayaran === StatusPembayaranPembelian::Sebagian;
    }

    public function isLunas(): bool
    {
        return $this->status_pembayaran === StatusPembayaranPembelian::Lunas;
    }

    public function isCancelled(): bool
    {
        return $this->status === StatusPembelian::Cancelled;
    }
}
