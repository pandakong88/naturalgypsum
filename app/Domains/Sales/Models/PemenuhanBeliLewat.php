<?php

namespace App\Domains\Sales\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'penjualan_id',
    'detail_penjualan_id',
    'produk_id',
    'gudang_id',
    'supplier_id',
    'qty_total_jual',
    'qty_dari_gudang',
    'qty_beli_lewat',
    'status',
    'pembelian_id',
    'catatan',
    'created_by',
    'fulfilled_by',
    'fulfilled_at',
])]
class PemenuhanBeliLewat extends Model
{
    protected $table = 'pemenuhan_beli_lewat';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_total_jual' => 'decimal:3',
            'qty_dari_gudang' => 'decimal:3',
            'qty_beli_lewat' => 'decimal:3',
            'status' => StatusBeliLewat::class,
            'fulfilled_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', StatusBeliLewat::Menunggu->value)
            ->whereHas('penjualan', fn (Builder $q) => $q->whereNull('deleted_at')->whereNull('dibatalkan_at'));
    }

    public function isMenunggu(): bool
    {
        return $this->status === StatusBeliLewat::Menunggu;
    }

    public function isTerpenuhi(): bool
    {
        return $this->status === StatusBeliLewat::Terpenuhi;
    }

    public function isDibatalkan(): bool
    {
        return $this->status === StatusBeliLewat::Dibatalkan;
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id')->withTrashed();
    }

    public function detailPenjualan(): BelongsTo
    {
        return $this->belongsTo(DetailPenjualan::class, 'detail_penjualan_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id')->withTrashed();
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id')->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function fulfiller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fulfilled_by');
    }

    /**
     * Format quantity with physical packaging description if applicable (e.g. "120 m (2 Dus)").
     */
    public function formatQtyWithKemasan(float $qty): string
    {
        $satuan = $this->produk?->satuan?->label() ?? 'Unit';
        $qtyFormatted = number_format($qty, $qty == floor($qty) ? 0 : 2, ',', '.');
        $base = "{$qtyFormatted} {$satuan}";

        if ($qty <= 0 || ! $this->produk) {
            return $base;
        }

        $konv = $this->produk->getKonversiFisik($qty);
        if (! empty($konv['has_conversion']) && ! empty($konv['badge_text'])) {
            return "{$base} ({$konv['badge_text']})";
        }

        return $base;
    }

    public function getGudangBreakdownText(): string
    {
        return $this->formatQtyWithKemasan((float) $this->qty_dari_gudang);
    }

    public function getSupplierBreakdownText(): string
    {
        return $this->formatQtyWithKemasan((float) $this->qty_beli_lewat);
    }
}
