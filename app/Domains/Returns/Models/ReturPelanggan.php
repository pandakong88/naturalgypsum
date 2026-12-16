<?php

namespace App\Domains\Returns\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Sales\Models\Penjualan;
use App\Models\User;
use Database\Factories\ReturPelangganFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'no_retur',
    'tanggal',
    'pelanggan_id',
    'penjualan_id',
    'metode_penyelesaian',
    'metode_refund',
    'bank_refund',
    'referensi_refund',
    'produk_id',
    'gudang_id',
    'user_id',
    'jumlah',
    'harga_retur',
    'total_nilai_retur',
    'total_potongan',
    'nilai_potong_piutang',
    'nilai_refund',
    'nilai_saldo_kredit',
    'total_nilai_tukar',
    'selisih_tukar',
    'metode_selisih',
    'alasan',
    'alasan_batal',
    'dibatalkan_by',
    'dibatalkan_at',
    'created_by',
    'updated_by',
])]
class ReturPelanggan extends Model
{
    /** @use HasFactory<ReturPelangganFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'retur_pelanggan';

    protected static function newFactory(): ReturPelangganFactory
    {
        return ReturPelangganFactory::new();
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
            'metode_penyelesaian' => MetodePenyelesaianRetur::class,
            'jumlah' => 'decimal:3',
            'harga_retur' => 'decimal:2',
            'total_nilai_retur' => 'decimal:2',
            'total_potongan' => 'decimal:2',
            'nilai_potong_piutang' => 'decimal:2',
            'nilai_refund' => 'decimal:2',
            'nilai_saldo_kredit' => 'decimal:2',
            'total_nilai_tukar' => 'decimal:2',
            'selisih_tukar' => 'decimal:2',
            'dibatalkan_at' => 'datetime',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id')->withTrashed();
    }

    public function penjualan(): BelongsTo
    {
        return $this->belongsTo(Penjualan::class, 'penjualan_id')->withTrashed();
    }

    /**
     * Primary product reference (first returned product for backward compatibility).
     */
    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id')->withTrashed();
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id')->withTrashed();
    }

    /**
     * Multi-item returned products.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailReturPelanggan::class, 'retur_pelanggan_id');
    }

    /**
     * Multi-item replacement products (for Tukar Barang settlement).
     */
    public function tukarDetails(): HasMany
    {
        return $this->hasMany(DetailTukarReturPelanggan::class, 'retur_pelanggan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function dibatalkanBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isDibatalkan(): bool
    {
        return $this->trashed() || $this->dibatalkan_at !== null;
    }

    /**
     * Count of returned items with Layak Jual condition.
     */
    public function getLayakJualQtyAttribute(): float
    {
        $details = $this->relationLoaded('details') ? $this->details : $this->details()->get();

        return (float) $details
            ->filter(fn (DetailReturPelanggan $d) => $d->kondisi === KondisiBarangRetur::LayakJual)
            ->sum('jumlah');
    }

    /**
     * Count of returned items with Rusak / BS condition.
     */
    public function getRusakQtyAttribute(): float
    {
        $details = $this->relationLoaded('details') ? $this->details : $this->details()->get();

        return (float) $details
            ->filter(fn (DetailReturPelanggan $d) => $d->kondisi === KondisiBarangRetur::Rusak)
            ->sum('jumlah');
    }
}
