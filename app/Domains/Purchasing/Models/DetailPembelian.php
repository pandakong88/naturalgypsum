<?php

namespace App\Domains\Purchasing\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use Database\Factories\DetailPembelianFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pembelian_id',
    'produk_id',
    'gudang_id',
    'qty_lembar',
    'panjang_meter',
    'jumlah',
    'jumlah_diterima',
    'harga_bruto',
    'diskon_satuan',
    'harga_beli_satuan',
    'subtotal',
])]
class DetailPembelian extends Model
{
    /** @use HasFactory<DetailPembelianFactory> */
    use HasFactory;

    protected $table = 'detail_pembelian';

    protected static function newFactory(): DetailPembelianFactory
    {
        return DetailPembelianFactory::new();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'qty_lembar' => 'decimal:3',
            'panjang_meter' => 'decimal:2',
            'jumlah' => 'decimal:3',
            'jumlah_diterima' => 'decimal:3',
            'harga_bruto' => 'decimal:2',
            'diskon_satuan' => 'decimal:2',
            'harga_beli_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Get the parent purchase transaction.
     */
    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id');
    }

    /**
     * Get the product for this line item.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /**
     * Get the warehouse where this item is stored.
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    /**
     * Get partial/full receipt entries for this line item.
     */
    public function penerimaanDetails(): HasMany
    {
        return $this->hasMany(DetailPenerimaanPembelian::class, 'detail_pembelian_id');
    }

    /**
     * Remaining quantity not yet received at warehouse.
     */
    public function sisaBelumDiterima(): float
    {
        return max(0.0, round((float) $this->jumlah - (float) $this->jumlah_diterima, 3));
    }

    /**
     * Whether this line item has been fully received.
     */
    public function isFullyReceived(): bool
    {
        return $this->sisaBelumDiterima() <= 0.0001;
    }

    /**
     * Received monetary value for this line item (avoids rounding drift when 100% received).
     */
    public function nilaiDiterima(): float
    {
        $diterima = (float) $this->jumlah_diterima;
        if ($diterima <= 0.0) {
            return 0.00;
        }

        if ($this->isFullyReceived()) {
            return round((float) $this->subtotal, 2);
        }

        return round($diterima * (float) $this->harga_beli_satuan, 2);
    }
}
