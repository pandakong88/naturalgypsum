<?php

namespace App\Domains\Purchasing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'pembelian_id',
    'no_penerimaan',
    'tanggal_diterima',
    'no_surat_jalan',
    'no_faktur_supplier',
    'no_polisi',
    'nilai_diterima',
    'catatan',
    'diterima_by',
])]
class PenerimaanPembelian extends Model
{
    protected $table = 'penerimaan_pembelian';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_diterima' => 'date',
            'nilai_diterima' => 'decimal:2',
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
     * Get the items received in this shipment.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailPenerimaanPembelian::class, 'penerimaan_pembelian_id');
    }

    /**
     * Get the user who verified and received this delivery.
     */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_by');
    }
}
