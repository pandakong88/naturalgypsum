<?php

namespace App\Domains\Returns\Models;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Models\User;
use Database\Factories\ReturSupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'no_retur',
    'tanggal',
    'supplier_id',
    'produk_id',
    'gudang_id',
    'user_id',
    'pembelian_id',
    'jumlah',
    'alasan',
    'status',
    'metode_penyelesaian',
    'metode_refund',
    'bank_refund',
    'referensi_refund',
    'total_nilai_retur',
    'nilai_potong_hutang',
    'nilai_refund',
    'nilai_saldo_kredit',
    'total_nilai_tukar',
    'selisih_tukar',
    'metode_selisih',
    'nama_sopir',
    'no_polisi',
    'no_referensi_supplier',
    'catatan_penyelesaian',
    'diselesaikan_by',
    'diselesaikan_at',
    'alasan_batal',
    'dibatalkan_by',
    'dibatalkan_at',
    'created_by',
    'updated_by',
])]
class ReturSupplier extends Model
{
    /** @use HasFactory<ReturSupplierFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'retur_supplier';

    protected static function newFactory(): ReturSupplierFactory
    {
        return ReturSupplierFactory::new();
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
            'jumlah' => 'decimal:3',
            'status' => StatusReturSupplier::class,
            'metode_penyelesaian' => MetodePenyelesaianReturSupplier::class,
            'total_nilai_retur' => 'decimal:2',
            'nilai_potong_hutang' => 'decimal:2',
            'nilai_refund' => 'decimal:2',
            'nilai_saldo_kredit' => 'decimal:2',
            'total_nilai_tukar' => 'decimal:2',
            'selisih_tukar' => 'decimal:2',
            'diselesaikan_at' => 'datetime',
            'dibatalkan_at' => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id')->withTrashed();
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id')->withTrashed();
    }

    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pembelian(): BelongsTo
    {
        return $this->belongsTo(Pembelian::class, 'pembelian_id')->withTrashed();
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailReturSupplier::class, 'retur_supplier_id');
    }

    public function tukarDetails(): HasMany
    {
        return $this->hasMany(DetailTukarReturSupplier::class, 'retur_supplier_id');
    }

    public function diselesaikanBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diselesaikan_by');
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

    public function isPending(): bool
    {
        return ! $this->isDibatalkan() && $this->status === StatusReturSupplier::MenungguSupplier;
    }

    public function isSelesai(): bool
    {
        return ! $this->isDibatalkan() && $this->status === StatusReturSupplier::Selesai;
    }

    public function getStokGudangQtyAttribute(): float
    {
        if ($this->relationLoaded('details') && $this->details->isNotEmpty()) {
            return (float) $this->details
                ->filter(fn (DetailReturSupplier $d) => $d->sumber_stok === SumberStokReturSupplier::StokGudang)
                ->sum('jumlah');
        }

        return (float) $this->jumlah;
    }

    public function getBarangBsQtyAttribute(): float
    {
        if ($this->relationLoaded('details') && $this->details->isNotEmpty()) {
            return (float) $this->details
                ->filter(fn (DetailReturSupplier $d) => $d->sumber_stok === SumberStokReturSupplier::BarangBs)
                ->sum('jumlah');
        }

        return 0.0;
    }
}
