<?php

namespace App\Domains\Purchasing\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'penerimaan_pembelian_id',
    'detail_pembelian_id',
    'produk_id',
    'gudang_id',
    'jumlah_diterima',
    'harga_beli_satuan',
    'subtotal',
])]
class DetailPenerimaanPembelian extends Model
{
    protected $table = 'detail_penerimaan_pembelian';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_diterima' => 'decimal:3',
            'harga_beli_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * Get the parent receipt header.
     */
    public function penerimaan(): BelongsTo
    {
        return $this->belongsTo(PenerimaanPembelian::class, 'penerimaan_pembelian_id');
    }

    /**
     * Get the originating PO line item.
     */
    public function detailPembelian(): BelongsTo
    {
        return $this->belongsTo(DetailPembelian::class, 'detail_pembelian_id');
    }

    /**
     * Get the product received.
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    /**
     * Get the target warehouse.
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }
}
