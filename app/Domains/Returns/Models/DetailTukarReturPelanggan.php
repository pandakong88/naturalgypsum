<?php

namespace App\Domains\Returns\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'retur_pelanggan_id',
    'produk_id',
    'gudang_id',
    'jumlah',
    'harga_satuan',
    'subtotal',
])]
class DetailTukarReturPelanggan extends Model
{
    protected $table = 'detail_tukar_retur_pelanggan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function returPelanggan(): BelongsTo
    {
        return $this->belongsTo(ReturPelanggan::class, 'retur_pelanggan_id');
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
