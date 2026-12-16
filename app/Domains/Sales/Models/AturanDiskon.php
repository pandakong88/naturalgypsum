<?php

namespace App\Domains\Sales\Models;

use App\Domains\Catalog\Enums\TipePelanggan;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AturanDiskon extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'aturan_diskon';

    protected $fillable = [
        'nama',
        'keterangan',
        'target_pelanggan',
        'pelanggan_id',
        'target_produk',
        'kategori_id',
        'merek_id',
        'produk_id',
        'jenis_diskon',
        'nilai_diskon',
        'min_kuantiti',
        'satuan_min_qty',
        'hanya_kelipatan_kemasan',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
        'priority',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_diskon' => 'decimal:2',
            'min_kuantiti' => 'decimal:2',
            'hanya_kelipatan_kemasan' => 'boolean',
            'is_active' => 'boolean',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'priority' => 'integer',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function kategoris(): BelongsToMany
    {
        return $this->belongsToMany(Kategori::class, 'aturan_diskon_kategori', 'aturan_diskon_id', 'kategori_id');
    }

    public function merek(): BelongsTo
    {
        return $this->belongsTo(Merek::class, 'merek_id');
    }

    public function mereks(): BelongsToMany
    {
        return $this->belongsToMany(Merek::class, 'aturan_diskon_merek', 'aturan_diskon_id', 'merek_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function produks(): BelongsToMany
    {
        return $this->belongsToMany(Produk::class, 'aturan_diskon_produk', 'aturan_diskon_id', 'produk_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeValidToday(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query->where(function ($q) use ($today) {
            $q->whereNull('tanggal_mulai')->orWhere('tanggal_mulai', '<=', $today);
        })->where(function ($q) use ($today) {
            $q->whereNull('tanggal_selesai')->orWhere('tanggal_selesai', '>=', $today);
        });
    }

    /**
     * Determine if this rule applies to given product, customer, and quantity.
     */
    public function appliesTo(Produk $produk, ?Pelanggan $pelanggan, float $qty): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = Carbon::today();
        if ($this->tanggal_mulai && $today->lt($this->tanggal_mulai)) {
            return false;
        }
        if ($this->tanggal_selesai && $today->gt($this->tanggal_selesai)) {
            return false;
        }

        // Check packaging requirements & minimum quantity
        $satuanMinQty = strtolower((string) ($this->satuan_min_qty ?: 'satuan_dasar'));
        $jenisDiskon = strtolower((string) $this->jenis_diskon);
        $kapasitasKemasan = ($satuanMinQty === 'kemasan' || $jenisDiskon === 'harga_kemasan')
            ? $produk->getBaseQtyPerKemasan()
            : null;

        if ($jenisDiskon === 'harga_kemasan' && ($kapasitasKemasan === null || $kapasitasKemasan <= 0)) {
            return false;
        }

        if ($satuanMinQty === 'kemasan') {
            if ($kapasitasKemasan === null || $kapasitasKemasan <= 0) {
                return false;
            }

            $minKemasan = max(1.0, (float) $this->min_kuantiti);
            $minQtyDasar = $minKemasan * $kapasitasKemasan;
            if ($qty + 0.0001 < $minQtyDasar) {
                return false;
            }
        } elseif ($this->min_kuantiti > 0 && $qty < (float) $this->min_kuantiti) {
            return false;
        }

        // Check customer target
        $targetPelanggan = strtolower((string) $this->target_pelanggan);
        if ($targetPelanggan === 'spesifik') {
            if (! $pelanggan || $pelanggan->id !== $this->pelanggan_id) {
                return false;
            }
        } elseif ($targetPelanggan === 'umum') {
            $tipe = $pelanggan?->tipe instanceof TipePelanggan
                ? $pelanggan->tipe->value
                : (string) $pelanggan?->tipe;
            if ($tipe !== 'umum') {
                return false;
            }
        } elseif ($targetPelanggan === 'pemborong') {
            $tipe = $pelanggan?->tipe instanceof TipePelanggan
                ? $pelanggan->tipe->value
                : (string) $pelanggan?->tipe;
            if ($tipe !== 'pemborong') {
                return false;
            }
        } elseif ($targetPelanggan === 'langganan') {
            $tipe = $pelanggan?->tipe instanceof TipePelanggan
                ? $pelanggan->tipe->value
                : (string) $pelanggan?->tipe;
            if ($tipe !== 'langganan') {
                return false;
            }
        }

        // Check product target
        $targetProduk = strtolower((string) $this->target_produk);
        if ($targetProduk === 'spesifik') {
            // Support pivot multi-products & legacy single product_id
            $matchingProductIds = $this->relationLoaded('produks')
                ? $this->produks->pluck('id')->all()
                : $this->produks()->pluck('produk.id')->all();

            if (! empty($matchingProductIds)) {
                if (! in_array($produk->id, $matchingProductIds, true)) {
                    return false;
                }
            } elseif ($produk->id !== $this->produk_id) {
                return false;
            }
        } elseif ($targetProduk === 'kategori') {
            // Support pivot multi-categories & legacy single kategori_id
            $matchingCategoryIds = $this->relationLoaded('kategoris')
                ? $this->kategoris->pluck('id')->all()
                : $this->kategoris()->pluck('kategori.id')->all();

            $prodCatIds = array_filter([
                $produk->kategori_id,
                $produk->kategori?->parent_id,
            ]);

            if (! empty($matchingCategoryIds)) {
                if (empty(array_intersect($prodCatIds, $matchingCategoryIds))) {
                    return false;
                }
            } elseif (! in_array($this->kategori_id, $prodCatIds, true)) {
                return false;
            }
        } elseif ($targetProduk === 'merek') {
            // Support pivot multi-brands & legacy single merek_id
            $matchingMerekIds = $this->relationLoaded('mereks')
                ? $this->mereks->pluck('id')->all()
                : $this->mereks()->pluck('merek.id')->all();

            if (! empty($matchingMerekIds)) {
                if (! $produk->merek_id || ! in_array($produk->merek_id, $matchingMerekIds, true)) {
                    return false;
                }
            } elseif (! $produk->merek_id || $produk->merek_id !== $this->merek_id) {
                return false;
            }
        }

        return true;
    }

    /**
     * Calculate unit discount amount based on product price.
     */
    public function calculateUnitDiscount(float $hargaSatuan, ?Produk $produk = null): float
    {
        $jenis = strtolower((string) $this->jenis_diskon);
        $nilai = (float) $this->nilai_diskon;

        if ($jenis === 'persentase') {
            return round(($hargaSatuan * $nilai) / 100, 2);
        }

        if ($jenis === 'harga_khusus') {
            return $nilai < $hargaSatuan ? round($hargaSatuan - $nilai, 2) : 0.0;
        }

        if ($jenis === 'harga_kemasan') {
            $kapasitas = $produk?->getBaseQtyPerKemasan();
            if (! $kapasitas || $kapasitas <= 0) {
                return 0.0;
            }

            $hargaPerUnitKhusus = $nilai / $kapasitas;

            return $hargaPerUnitKhusus < $hargaSatuan ? round($hargaSatuan - $hargaPerUnitKhusus, 4) : 0.0;
        }

        // Nominal discount per unit, capped at unit price
        return min($nilai, $hargaSatuan);
    }

    /**
     * Calculate exact total discount for a given product, base unit price, and order quantity,
     * supporting packaging-based minimum qty, whole-package-only mode, and fixed unit/package prices.
     *
     * @return array{
     *     eligible_qty: float,
     *     sisa_eceran_qty: float,
     *     kemasan_utuh: int,
     *     total_diskon: float,
     *     is_partial_packaging: bool,
     *     promo_detail: ?string
     * }
     */
    public function calculateForOrder(Produk $produk, float $hargaSatuan, float $qty): array
    {
        if ($qty <= 0 || $hargaSatuan <= 0) {
            return [
                'eligible_qty' => 0.0,
                'sisa_eceran_qty' => max(0.0, $qty),
                'kemasan_utuh' => 0,
                'total_diskon' => 0.0,
                'is_partial_packaging' => false,
                'promo_detail' => null,
            ];
        }

        $jenis = strtolower((string) $this->jenis_diskon);
        $nilai = (float) $this->nilai_diskon;
        $satuanMinQty = strtolower((string) ($this->satuan_min_qty ?: 'satuan_dasar'));
        $kapasitas = $produk->getBaseQtyPerKemasan();

        $eligibleQty = $qty;
        $sisaEceranQty = 0.0;
        $kemasanUtuh = 0;

        if ($satuanMinQty === 'kemasan' && $kapasitas && $kapasitas > 0) {
            $kemasanUtuh = (int) floor(($qty + 0.0001) / $kapasitas);
            if ($this->hanya_kelipatan_kemasan) {
                $eligibleQty = round($kemasanUtuh * $kapasitas, 4);
                $sisaEceranQty = max(0.0, round($qty - $eligibleQty, 4));
            }
        } elseif ($jenis === 'harga_kemasan' && $kapasitas && $kapasitas > 0) {
            $kemasanUtuh = (int) floor(($qty + 0.0001) / $kapasitas);
        }

        if ($eligibleQty <= 0) {
            return [
                'eligible_qty' => 0.0,
                'sisa_eceran_qty' => $qty,
                'kemasan_utuh' => 0,
                'total_diskon' => 0.0,
                'is_partial_packaging' => false,
                'promo_detail' => null,
            ];
        }

        $totalDiskon = 0.0;
        $promoDetail = null;
        $kemasanLabel = $produk->getKemasanLabel();
        $satuanLabel = $produk->satuan?->label() ?? 'Unit';

        if ($jenis === 'persentase') {
            $unitDiskon = round(($hargaSatuan * $nilai) / 100, 2);
            $totalDiskon = round($unitDiskon * $eligibleQty, 2);
            $promoDetail = rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',').'%';
        } elseif ($jenis === 'harga_khusus') {
            if ($nilai < $hargaSatuan) {
                $totalDiskon = round(($hargaSatuan - $nilai) * $eligibleQty, 2);
                $promoDetail = 'Harga Khusus Rp '.number_format($nilai, 0, ',', '.').'/'.$satuanLabel;
            }
        } elseif ($jenis === 'harga_kemasan') {
            if ($kapasitas && $kapasitas > 0) {
                $hargaNormalEligible = $hargaSatuan * $eligibleQty;
                $hargaKhususEligible = ($eligibleQty / $kapasitas) * $nilai;
                if ($hargaKhususEligible < $hargaNormalEligible) {
                    $totalDiskon = round($hargaNormalEligible - $hargaKhususEligible, 2);
                    $promoDetail = 'Harga '.$kemasanLabel.' Rp '.number_format($nilai, 0, ',', '.').'/'.$kemasanLabel;
                }
            }
        } else {
            // Nominal per unit
            $unitDiskon = min($nilai, $hargaSatuan);
            $totalDiskon = round($unitDiskon * $eligibleQty, 2);
            $promoDetail = 'Potongan Rp '.number_format($unitDiskon, 0, ',', '.').'/'.$satuanLabel;
        }

        $isPartialPackaging = $sisaEceranQty > 0.0001;
        if ($isPartialPackaging && $promoDetail !== null && $kemasanUtuh > 0) {
            $sisaFormatted = rtrim(rtrim(number_format($sisaEceranQty, 2, ',', '.'), '0'), ',');
            $promoDetail .= " ({$kemasanUtuh} {$kemasanLabel} utuh, {$sisaFormatted} {$satuanLabel} ecer)";
        }

        return [
            'eligible_qty' => $eligibleQty,
            'sisa_eceran_qty' => $sisaEceranQty,
            'kemasan_utuh' => $kemasanUtuh,
            'total_diskon' => max(0.0, $totalDiskon),
            'is_partial_packaging' => $isPartialPackaging,
            'promo_detail' => $totalDiskon > 0 ? $promoDetail : null,
        ];
    }
}
