<?php

namespace App\Domains\Returns\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Purchasing\Models\DetailPembelian;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'retur_supplier_id',
    'detail_pembelian_id',
    'produk_id',
    'gudang_id',
    'jumlah',
    'harga_beli',
    'subtotal',
    'sumber_stok',
    'catatan',
])]
class DetailReturSupplier extends Model
{
    protected $table = 'detail_retur_supplier';

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_beli' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'sumber_stok' => SumberStokReturSupplier::class,
        ];
    }

    public function returSupplier(): BelongsTo
    {
        return $this->belongsTo(ReturSupplier::class, 'retur_supplier_id')->withTrashed();
    }

    public function detailPembelian(): BelongsTo
    {
        return $this->belongsTo(DetailPembelian::class, 'detail_pembelian_id');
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
