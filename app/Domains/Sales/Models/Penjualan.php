<?php

namespace App\Domains\Sales\Models;

use App\Domains\Audit\Models\DocumentPrintLog;
use App\Domains\Audit\Models\PrintApprovalRequest;
use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Receivables\Models\AlokasiPembayaran;
use App\Domains\Returns\Models\ReturPelanggan;
use App\Domains\Sales\Enums\JenisDiskon;
use App\Domains\Sales\Enums\StatusPembayaran;
use App\Models\User;
use Database\Factories\PenjualanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'pelanggan_id',
    'gudang_id',
    'user_id',
    'no_penjualan',
    'tanggal',
    'biaya_ongkir',
    'total_akhir',
    'status_pembayaran',
    'metode_pembayaran',
    'total_dibayar',
    'sisa_piutang',
    'keterangan',
    'nama_sopir',
    'plat_nomor',
    'alamat_pengiriman',
    'alasan_batal',
    'dibatalkan_by',
    'dibatalkan_at',
    'created_by',
    'updated_by',
])]
class Penjualan extends Model
{
    /** @use HasFactory<PenjualanFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'penjualan';

    protected static function newFactory(): PenjualanFactory
    {
        return PenjualanFactory::new();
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
            'biaya_ongkir' => 'decimal:2',
            'total_akhir' => 'decimal:2',
            'total_dibayar' => 'decimal:2',
            'sisa_piutang' => 'decimal:2',
            'status_pembayaran' => StatusPembayaran::class,
            'dibatalkan_at' => 'datetime',
        ];
    }

    /**
     * Get the customer for this sale.
     */
    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id')->withTrashed();
    }

    /**
     * Get the warehouse source for this sale.
     */
    public function gudang(): BelongsTo
    {
        return $this->belongsTo(Gudang::class, 'gudang_id')->withTrashed();
    }

    /**
     * Get the sales staff / user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the line items for this sale.
     */
    public function details(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'penjualan_id');
    }

    /**
     * Get direct-from-supplier fulfillment items (Beli Lewat) linked to this sale.
     */
    public function pemenuhanBeliLewat(): HasMany
    {
        return $this->hasMany(PemenuhanBeliLewat::class, 'penjualan_id');
    }

    /**
     * Get customer returns linked to this sale.
     */
    public function returs(): HasMany
    {
        return $this->hasMany(ReturPelanggan::class, 'penjualan_id');
    }

    /**
     * Alias for details relationship.
     */
    public function detailPenjualan(): HasMany
    {
        return $this->hasMany(DetailPenjualan::class, 'penjualan_id');
    }

    /**
     * Get payment allocations for this invoice.
     */
    public function alokasiPembayarans(): HasMany
    {
        return $this->hasMany(AlokasiPembayaran::class, 'penjualan_id');
    }

    /**
     * Get all print audit logs for this invoice and its delivery slips.
     */
    public function printLogs(): MorphMany
    {
        return $this->morphMany(DocumentPrintLog::class, 'printable')->orderByDesc('printed_at')->orderByDesc('id');
    }

    /**
     * Get all reprint approval requests for this sale.
     */
    public function printApprovalRequests(): MorphMany
    {
        return $this->morphMany(PrintApprovalRequest::class, 'printable')->latest();
    }

    /**
     * Get user-friendly payment method label.
     */
    public function getMetodeLabel(): string
    {
        if ($this->metode_pembayaran === 'transfer') {
            return 'Transfer Bank';
        }

        if ($this->metode_pembayaran === 'belum_bayar' || $this->metode_pembayaran === 'tempo') {
            return 'Tempo (Piutang)';
        }

        if ($this->metode_pembayaran === 'tunai') {
            return 'Tunai (Cash POS)';
        }

        // Fallback based on payment records or status
        $firstAlloc = $this->alokasiPembayarans()->with('pembayaran')->first();
        if ($firstAlloc && $firstAlloc->pembayaran?->metode) {
            return $firstAlloc->pembayaran->metode->label();
        }

        return $this->status_pembayaran === StatusPembayaran::Lunas ? 'Tunai (Cash)' : 'Tempo (Piutang)';
    }

    /**
     * Get the user who created this record.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated this record.
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Get the user who cancelled this record.
     */
    public function dibatalkanBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_by');
    }

    /**
     * Determine if this transaction has been cancelled.
     */
    public function isDibatalkan(): bool
    {
        return $this->trashed() || ! is_null($this->dibatalkan_at);
    }

    /**
     * Get line items aggregated by product and unit price for clean commercial invoice/receipt.
     * When items were split across multiple warehouses, this merges them back into single lines.
     *
     * @return Collection<int, object>
     */
    public function getGroupedDetailsForInvoice(): Collection
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, DetailPenjualan> $details */
        $details = $this->relationLoaded('details')
            ? $this->details
            : $this->details()->with(['produk', 'gudang'])->get();

        $grouped = [];

        foreach ($details as $detail) {
            $produkId = (int) $detail->produk_id;
            $priceKey = number_format((float) $detail->harga_satuan, 2, '.', '');
            $groupKey = "{$produkId}_{$priceKey}";

            $gudangName = $detail->gudang?->nama_gudang ?? ($this->gudang?->nama_gudang ?? '-');
            $qty = (float) $detail->jumlah;
            $price = (float) $detail->harga_satuan;
            $subtotal = (float) $detail->subtotal;
            $gross = $qty * $price;
            $diskonNominal = max(0.0, $gross - $subtotal);

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'produk' => $detail->produk,
                    'produk_id' => $produkId,
                    'gudang_names' => [$gudangName],
                    'jumlah' => $qty,
                    'harga_satuan' => $price,
                    'harga_normal' => (float) ($detail->harga_normal ?? $price),
                    'total_gross' => $gross,
                    'total_diskon' => $diskonNominal,
                    'subtotal' => $subtotal,
                    'jenis_diskon' => $detail->jenis_diskon,
                    'nilai_diskon' => (float) ($detail->nilai_diskon ?? 0),
                    'is_consistent_percentage' => $detail->jenis_diskon === JenisDiskon::Persentase,
                ];
            } else {
                $grouped[$groupKey]['jumlah'] += $qty;
                $grouped[$groupKey]['total_gross'] += $gross;
                $grouped[$groupKey]['total_diskon'] += $diskonNominal;
                $grouped[$groupKey]['subtotal'] += $subtotal;

                if (! in_array($gudangName, $grouped[$groupKey]['gudang_names'], true)) {
                    $grouped[$groupKey]['gudang_names'][] = $gudangName;
                }

                if ($detail->jenis_diskon !== JenisDiskon::Persentase || abs((float) $detail->nilai_diskon - (float) $grouped[$groupKey]['nilai_diskon']) > 0.001) {
                    $grouped[$groupKey]['is_consistent_percentage'] = false;
                }
            }
        }

        return collect(array_values($grouped))->map(function (array $item) {
            $gudangLabel = implode(' & ', $item['gudang_names']);

            $finalJenisDiskon = null;
            $finalNilaiDiskon = 0.0;

            if ($item['total_diskon'] > 0.001) {
                if ($item['is_consistent_percentage']) {
                    $finalJenisDiskon = JenisDiskon::Persentase;
                    $finalNilaiDiskon = $item['nilai_diskon'];
                } else {
                    $finalJenisDiskon = JenisDiskon::Nominal;
                    $finalNilaiDiskon = $item['total_diskon'];
                }
            }

            return (object) [
                'produk' => $item['produk'],
                'produk_id' => $item['produk_id'],
                'gudang' => (object) ['nama_gudang' => $gudangLabel],
                'gudang_label' => $gudangLabel,
                'jumlah' => $item['jumlah'],
                'harga_satuan' => $item['harga_satuan'],
                'harga_normal' => $item['harga_normal'],
                'jenis_diskon' => $finalJenisDiskon,
                'nilai_diskon' => $finalNilaiDiskon,
                'subtotal' => $item['subtotal'],
            ];
        });
    }

    /**
     * Hitung ringkasan muatan fisik yang akurat untuk Surat Jalan & Gudang.
     * Memisahkan satuan fisik (lembar, batang, zak, dus, roll, pcs, meter) agar
     * panjang meter Plafon PVC (mis. 6m + 4m + 5m + 5m) dihitung sebagai "4 lbr (20 m)",
     * bukan dijumlahkan mentah menjadi "20 unit".
     *
     * @return array{total_jenis: int, parts: array<int, string>, summary_text: string}
     */
    public function getRingkasanMuatanFisik(): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, DetailPenjualan> $details */
        $details = $this->relationLoaded('details')
            ? $this->details
            : $this->details()->with('produk')->get();

        $uniqueProductIds = [];
        $lbrFromMeter = 0.0;
        $meterOfLbr = 0.0;
        $lbrDirect = 0.0;
        $rollCount = 0.0;
        $rollMeters = 0.0;
        $pureMeters = 0.0;
        $buckets = [
            'btg' => 0.0,
            'zak' => 0.0,
            'dus' => 0.0,
            'pcs' => 0.0,
            'unit' => 0.0,
        ];

        foreach ($details as $detail) {
            $qty = (float) $detail->jumlah;
            if ($qty <= 0) {
                continue;
            }

            $uniqueProductIds[(int) $detail->produk_id] = true;
            $produk = $detail->produk;
            $satuan = $produk?->satuan;
            $pkgNote = $produk?->getKonversiFisik($qty);

            if ($satuan === SatuanProduk::Meter && $pkgNote && ($pkgNote['qty_lembar'] ?? null) !== null) {
                $lbrFromMeter += (float) $pkgNote['qty_lembar'];
                $meterOfLbr += $qty;

                continue;
            }

            if ($produk && $produk->isRollProduct() && $pkgNote && ((int) ($pkgNote['jumlah_kemasan_utuh'] ?? 0)) > 0) {
                $rollCount += (int) $pkgNote['jumlah_kemasan_utuh'];
                $sisa = (float) ($pkgNote['sisa_eceran'] ?? 0);
                $rollMeters += max(0.0, $qty - $sisa);
                if ($sisa > 0) {
                    $pureMeters += $sisa;
                }

                continue;
            }

            match ($satuan) {
                SatuanProduk::Lembar => $lbrDirect += $qty,
                SatuanProduk::Meter => $pureMeters += $qty,
                SatuanProduk::Batang => $buckets['btg'] += $qty,
                SatuanProduk::Zak => $buckets['zak'] += $qty,
                SatuanProduk::Dus => $buckets['dus'] += $qty,
                SatuanProduk::Pcs => $buckets['pcs'] += $qty,
                default => $buckets['unit'] += $qty,
            };
        }

        $fmt = static function (float $val): string {
            $rounded = round($val, 2);

            return number_format($rounded, $rounded == floor($rounded) ? 0 : 2, ',', '.');
        };

        $parts = [];
        $totalLbr = $lbrFromMeter + $lbrDirect;
        if ($totalLbr > 0) {
            if ($lbrFromMeter > 0 && $lbrDirect == 0.0) {
                $parts[] = $fmt($totalLbr).' lbr ('.$fmt($meterOfLbr).' m)';
            } elseif ($lbrFromMeter > 0) {
                $parts[] = $fmt($totalLbr).' lbr (PVC '.$fmt($meterOfLbr).' m)';
            } else {
                $parts[] = $fmt($totalLbr).' lbr';
            }
        }

        if ($rollCount > 0) {
            $parts[] = $rollMeters > 0
                ? $fmt($rollCount).' roll ('.$fmt($rollMeters).' m)'
                : $fmt($rollCount).' roll';
        }

        foreach ($buckets as $label => $total) {
            if ($total > 0) {
                $parts[] = $fmt($total).' '.$label;
            }
        }

        if ($pureMeters > 0) {
            $parts[] = $fmt($pureMeters).' m';
        }

        return [
            'total_jenis' => count($uniqueProductIds),
            'parts' => $parts,
            'summary_text' => empty($parts) ? '0 unit' : implode(', ', $parts),
        ];
    }
}
