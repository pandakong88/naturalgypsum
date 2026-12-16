<?php

namespace App\Domains\Returns\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Sales\Models\DetailPenjualan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'retur_pelanggan_id',
    'detail_penjualan_id',
    'produk_id',
    'gudang_id',
    'jumlah',
    'harga_asal',
    'potongan_persen',
    'harga_retur',
    'subtotal',
    'kondisi',
    'catatan',
])]
class DetailReturPelanggan extends Model
{
    protected $table = 'detail_retur_pelanggan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_asal' => 'decimal:2',
            'potongan_persen' => 'decimal:2',
            'harga_retur' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'kondisi' => KondisiBarangRetur::class,
        ];
    }

    public function returPelanggan(): BelongsTo
    {
        return $this->belongsTo(ReturPelanggan::class, 'retur_pelanggan_id');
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
}
