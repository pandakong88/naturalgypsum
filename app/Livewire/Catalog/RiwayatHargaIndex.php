<?php

namespace App\Livewire\Catalog;

use App\Domains\Catalog\Actions\UpdateProdukAction;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\RiwayatHargaProduk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('layouts.app')]
#[Title('Riwayat Perubahan Harga Produk')]
class RiwayatHargaIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filterJenisHarga = '';

    #[Url(except: '')]
    public string $filterSumber = '';

    #[Url(except: '')]
    public string $filterArah = '';

    #[Url(except: '')]
    public string $filterKategori = '';

    #[Url(except: '')]
    public string $filterMerek = '';

    #[Url(except: '')]
    public string $startDate = '';

    #[Url(except: '')]
    public string $endDate = '';

    #[Url(except: false)]
    public bool $onlyNeedReview = false;

    // Modal 1: Quick Timeline per Produk
    public bool $isTimelineModalOpen = false;

    public ?int $timelineProdukId = null;

    // Modal 2: Sesuaikan Harga Jual Cepat
    public bool $isAdjustModalOpen = false;

    public ?int $adjustProdukId = null;

    public ?int $adjustRiwayatId = null;

    public float $adjustHppLama = 0.0;

    public float $adjustHppBaru = 0.0;

    public float $adjustHppDiff = 0.0;

    public float $adjustCurrentHargaJual = 0.0;

    public float|int|string $adjustHargaJual = 0;

    public float|int|string|null $adjustHargaAplikator = null;

    public float|int|string|null $adjustHargaGrosir = null;

    public bool $adjustShowTierPrices = false;

    public function mount(): void
    {
        abort_unless(
            Auth::user()?->can('view_price_history') || Auth::user()?->can('view_products'),
            403
        );

        if ($this->onlyNeedReview && ! (Auth::user()?->can('view_purchase_prices') ?? false)) {
            $this->onlyNeedReview = false;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterJenisHarga(): void
    {
        $this->resetPage();
    }

    public function updatingFilterSumber(): void
    {
        $this->resetPage();
    }

    public function updatingFilterArah(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKategori(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMerek(): void
    {
        $this->resetPage();
    }

    public function updatingStartDate(): void
    {
        $this->resetPage();
    }

    public function updatingEndDate(): void
    {
        $this->resetPage();
    }

    public function setJenisHargaFilter(string $jenis): void
    {
        $canViewPurchasePrices = Auth::user()?->can('view_purchase_prices') ?? false;
        if ($jenis === 'harga_beli' && ! $canViewPurchasePrices) {
            return;
        }

        $this->filterJenisHarga = $jenis;
        if ($jenis !== 'harga_beli') {
            $this->onlyNeedReview = false;
        }
        $this->resetPage();
    }

    public function applyKpiFilter(string $type): void
    {
        $this->onlyNeedReview = false;

        if ($type === 'all') {
            $this->filterArah = '';
            $this->startDate = '';
            $this->endDate = '';
        } elseif ($type === 'naik') {
            $this->filterArah = $this->filterArah === 'naik' ? '' : 'naik';
        } elseif ($type === 'turun') {
            $this->filterArah = $this->filterArah === 'turun' ? '' : 'turun';
        } elseif ($type === 'bulan_ini') {
            $start = now()->startOfMonth()->toDateString();
            $end = now()->endOfMonth()->toDateString();
            if ($this->startDate === $start && $this->endDate === $end) {
                $this->startDate = '';
                $this->endDate = '';
            } else {
                $this->startDate = $start;
                $this->endDate = $end;
            }
        }

        $this->resetPage();
    }

    public function applyDatePreset(string $preset): void
    {
        if ($preset === 'hari_ini') {
            $today = now()->toDateString();
            $this->startDate = $today;
            $this->endDate = $today;
        } elseif ($preset === '7_hari') {
            $this->startDate = now()->subDays(6)->toDateString();
            $this->endDate = now()->toDateString();
        } elseif ($preset === 'bulan_ini') {
            $this->startDate = now()->startOfMonth()->toDateString();
            $this->endDate = now()->endOfMonth()->toDateString();
        } else {
            $this->startDate = '';
            $this->endDate = '';
        }

        $this->resetPage();
    }

    public function toggleNeedReviewFilter(): void
    {
        if (! (Auth::user()?->can('view_purchase_prices') ?? false)) {
            return;
        }

        $this->onlyNeedReview = ! $this->onlyNeedReview;
        if ($this->onlyNeedReview) {
            $this->filterJenisHarga = 'harga_beli';
            $this->filterArah = 'naik';
        } else {
            $this->filterJenisHarga = '';
            $this->filterArah = '';
        }
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'filterJenisHarga',
            'filterSumber',
            'filterArah',
            'filterKategori',
            'filterMerek',
            'startDate',
            'endDate',
            'onlyNeedReview',
        ]);
        $this->resetPage();
    }

    // --- Modal 1: Quick Timeline per Produk ---
    public function openProductTimeline(int $produkId): void
    {
        $this->timelineProdukId = $produkId;
        $this->isTimelineModalOpen = true;
    }

    public function closeProductTimeline(): void
    {
        $this->isTimelineModalOpen = false;
        $this->timelineProdukId = null;
    }

    #[Computed]
    public function timelineProduk(): ?Produk
    {
        if (! $this->timelineProdukId) {
            return null;
        }

        return Produk::withTrashed()->with(['kategori', 'merek'])->find($this->timelineProdukId);
    }

    /**
     * @return Collection<int, RiwayatHargaProduk>
     */
    #[Computed]
    public function timelineRecords(): Collection
    {
        if (! $this->timelineProdukId) {
            return collect();
        }

        return $this->buildBaseQuery()
            ->where('produk_id', $this->timelineProdukId)
            ->with(['supplier', 'user'])
            ->latest('created_at')
            ->latest('id')
            ->limit(30)
            ->get();
    }

    // --- Modal 2: Sesuaikan Harga Jual Cepat ---
    public function openAdjustPriceModal(int $produkId, ?int $riwayatId = null): void
    {
        $produk = Produk::with(['kategori', 'merek'])->find($produkId);
        if (! $produk) {
            session()->flash('error', 'Produk tidak ditemukan atau sudah dihapus.');

            return;
        }

        Gate::authorize('update', $produk);

        $this->adjustProdukId = $produk->id;
        $this->adjustRiwayatId = $riwayatId;
        $this->adjustCurrentHargaJual = (float) $produk->harga_jual;
        $this->adjustHargaJual = (int) round((float) $produk->harga_jual);
        $this->adjustHargaAplikator = $produk->harga_aplikator !== null ? (int) round((float) $produk->harga_aplikator) : null;
        $this->adjustHargaGrosir = $produk->harga_grosir !== null ? (int) round((float) $produk->harga_grosir) : null;
        $this->adjustShowTierPrices = false;

        $this->adjustHppBaru = (float) $produk->harga_beli;
        $this->adjustHppLama = (float) $produk->harga_beli;
        $this->adjustHppDiff = 0.0;

        if (Auth::user()?->can('view_purchase_prices')) {
            $hppHistory = $riwayatId
                ? RiwayatHargaProduk::where('id', $riwayatId)->where('jenis_harga', 'harga_beli')->first()
                : RiwayatHargaProduk::where('produk_id', $produk->id)
                    ->where('jenis_harga', 'harga_beli')
                    ->latest('id')
                    ->first();

            if ($hppHistory) {
                $this->adjustHppLama = (float) ($hppHistory->harga_lama ?? $produk->harga_beli);
                $this->adjustHppBaru = (float) ($hppHistory->harga_baru ?? $produk->harga_beli);
                $this->adjustHppDiff = (float) $hppHistory->selisih_nominal;
            }
        }

        $this->isTimelineModalOpen = false;
        $this->resetValidation();
        $this->isAdjustModalOpen = true;
    }

    public function closeAdjustPriceModal(): void
    {
        $this->isAdjustModalOpen = false;
        $this->adjustProdukId = null;
        $this->adjustRiwayatId = null;
        $this->resetValidation();
    }

    public function applyFollowHppIncrease(): void
    {
        if ($this->adjustHppDiff <= 0) {
            return;
        }

        $this->adjustHargaJual = (int) round($this->adjustCurrentHargaJual + $this->adjustHppDiff);
    }

    public function applyKeepOldMargin(): void
    {
        if ($this->adjustHppLama <= 0 || $this->adjustHppBaru <= 0 || $this->adjustCurrentHargaJual <= $this->adjustHppLama) {
            return;
        }

        $oldMarginRatio = ($this->adjustCurrentHargaJual - $this->adjustHppLama) / $this->adjustHppLama;
        $suggested = $this->adjustHppBaru * (1 + $oldMarginRatio);
        // Bulatkan ke atas kelipatan Rp 500 agar harga rapi di kasir
        $this->adjustHargaJual = (int) (ceil($suggested / 500) * 500);
    }

    public function saveAdjustedPrice(UpdateProdukAction $action): void
    {
        if (! $this->adjustProdukId) {
            return;
        }

        $produk = Produk::find($this->adjustProdukId);
        if (! $produk) {
            $this->closeAdjustPriceModal();

            return;
        }

        Gate::authorize('update', $produk);

        $this->validate([
            'adjustHargaJual' => ['required', 'numeric', 'min:0'],
            'adjustHargaAplikator' => ['nullable', 'numeric', 'min:0'],
            'adjustHargaGrosir' => ['nullable', 'numeric', 'min:0'],
        ], [
            'adjustHargaJual.required' => 'Harga jual wajib diisi.',
            'adjustHargaJual.min' => 'Harga jual tidak boleh negatif.',
        ]);

        $action->execute($produk, [
            'kategori_id' => $produk->kategori_id,
            'merek_id' => $produk->merek_id,
            'kode_katalog' => $produk->kode_katalog,
            'nama' => $produk->nama,
            'ukuran' => $produk->ukuran,
            'satuan' => $produk->satuan?->value ?? 'pcs',
            'harga_beli' => (float) $produk->harga_beli,
            'harga_jual' => (float) $this->adjustHargaJual,
            'harga_aplikator' => filled($this->adjustHargaAplikator) ? (float) $this->adjustHargaAplikator : null,
            'harga_grosir' => filled($this->adjustHargaGrosir) ? (float) $this->adjustHargaGrosir : null,
            'stok_minimum' => (float) $produk->stok_minimum,
            'panjang_meter' => $produk->panjang_meter,
            'kemasan' => $produk->kemasan,
            'isi_per_kemasan' => $produk->isi_per_kemasan,
            'panjang_per_roll' => $produk->panjang_per_roll,
        ]);

        $namaProduk = $produk->nama;
        $hargaBaruFmt = number_format((float) $this->adjustHargaJual, 0, ',', '.');

        $this->closeAdjustPriceModal();
        unset($this->needReviewInfo, $this->timelineProduk, $this->timelineRecords);

        session()->flash('message', "Harga jual {$namaProduk} berhasil disesuaikan menjadi Rp {$hargaBaruFmt} dan tercatat di riwayat.");
    }

    #[Computed]
    public function adjustProduk(): ?Produk
    {
        if (! $this->adjustProdukId) {
            return null;
        }

        return Produk::with(['kategori', 'merek'])->find($this->adjustProdukId);
    }

    /**
     * Deteksi kenaikan Harga Beli (HPP) dari supplier/edit dalam 60 hari terakhir
     * yang Harga Jual-nya belum pernah disesuaikan sejak kenaikan HPP tersebut.
     *
     * @return array{count: int, product_count: int, ids: array<int, int>}
     */
    #[Computed]
    public function needReviewInfo(): array
    {
        if (! (Auth::user()?->can('view_purchase_prices') ?? false)) {
            return ['count' => 0, 'product_count' => 0, 'ids' => []];
        }

        $cutoff = now()->subDays(60)->startOfDay();

        // Ambil baris kenaikan harga_beli terbaru per produk yang belum diikuti perubahan harga_jual setelahnya
        $rows = RiwayatHargaProduk::query()
            ->from('riwayat_harga_produk as r')
            ->select(['r.id', 'r.produk_id'])
            ->where('r.jenis_harga', 'harga_beli')
            ->where('r.selisih_nominal', '>', 0)
            ->where('r.created_at', '>=', $cutoff)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('produk as p')
                    ->whereColumn('p.id', 'r.produk_id')
                    ->whereNull('p.deleted_at');
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('riwayat_harga_produk as newer_beli')
                    ->whereColumn('newer_beli.produk_id', 'r.produk_id')
                    ->where('newer_beli.jenis_harga', 'harga_beli')
                    ->whereColumn('newer_beli.id', '>', 'r.id');
            })
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('riwayat_harga_produk as newer_jual')
                    ->whereColumn('newer_jual.produk_id', 'r.produk_id')
                    ->where('newer_jual.jenis_harga', 'harga_jual')
                    ->whereColumn('newer_jual.id', '>', 'r.id');
            })
            ->get();

        $ids = $rows->pluck('id')->map(fn ($id) => (int) $id)->all();

        return [
            'count' => count($ids),
            'product_count' => $rows->pluck('produk_id')->unique()->count(),
            'ids' => $ids,
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless(
            Auth::user()?->can('view_price_history') || Auth::user()?->can('view_products'),
            403
        );

        $query = $this->buildFilteredQuery()
            ->with(['produk.kategori', 'produk.merek', 'supplier', 'user'])
            ->latest('created_at')
            ->latest('id');

        $filename = 'riwayat_harga_produk_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Waktu Perubahan',
                'Kode SKU',
                'Nama Produk',
                'Kategori',
                'Merek',
                'Jenis Harga',
                'Harga Lama (Rp)',
                'Harga Baru (Rp)',
                'Selisih (Rp)',
                'Selisih (%)',
                'Sumber Perubahan',
                'Referensi',
                'Supplier',
                'Diubah Oleh',
                'Keterangan',
            ]);

            foreach ($query->lazy(500) as $row) {
                fputcsv($handle, [
                    $row->created_at?->format('Y-m-d H:i:s'),
                    $row->produk?->kode_katalog ?? '-',
                    $row->produk?->nama ?? '-',
                    $row->produk?->kategori?->nama_kategori ?? '-',
                    $row->produk?->merek?->nama_merek ?? '-',
                    $row->jenisHargaLabel(),
                    (float) ($row->harga_lama ?? 0),
                    (float) ($row->harga_baru ?? 0),
                    (float) $row->selisih_nominal,
                    $row->selisih_persen !== null ? (float) $row->selisih_persen : '',
                    $row->sumberLabel(),
                    $row->referensi ?? '-',
                    $row->supplier?->nama_supplier ?? '-',
                    $row->user?->name ?? 'Sistem',
                    $row->keterangan ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    protected function buildBaseQuery(): Builder
    {
        $canViewPurchasePrices = Auth::user()?->can('view_purchase_prices') ?? false;

        return RiwayatHargaProduk::query()
            ->when(! $canViewPurchasePrices, function (Builder $q) {
                $q->where('jenis_harga', '!=', 'harga_beli');
            });
    }

    protected function buildFilteredQuery(): Builder
    {
        $canViewPurchasePrices = Auth::user()?->can('view_purchase_prices') ?? false;

        return $this->buildBaseQuery()
            ->when($this->onlyNeedReview && $canViewPurchasePrices, function (Builder $q) {
                $ids = $this->needReviewInfo['ids'];
                if (empty($ids)) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('id', $ids);
                }
            })
            ->when(filled($this->search), function (Builder $q) {
                $term = '%'.trim($this->search).'%';
                $q->where(function (Builder $sub) use ($term) {
                    $sub->where('referensi', 'like', $term)
                        ->orWhere('keterangan', 'like', $term)
                        ->orWhereHas('produk', function (Builder $pq) use ($term) {
                            $pq->where('nama', 'like', $term)
                                ->orWhere('kode_katalog', 'like', $term);
                        })
                        ->orWhereHas('supplier', function (Builder $sq) use ($term) {
                            $sq->where('nama_supplier', 'like', $term);
                        });
                });
            })
            ->when(filled($this->filterJenisHarga), function (Builder $q) use ($canViewPurchasePrices) {
                if ($this->filterJenisHarga === 'harga_beli' && ! $canViewPurchasePrices) {
                    return;
                }
                $q->where('jenis_harga', $this->filterJenisHarga);
            })
            ->when(filled($this->filterSumber), function (Builder $q) {
                $q->where('sumber', $this->filterSumber);
            })
            ->when($this->filterArah === 'naik', function (Builder $q) {
                $q->where('selisih_nominal', '>', 0);
            })
            ->when($this->filterArah === 'turun', function (Builder $q) {
                $q->where('selisih_nominal', '<', 0);
            })
            ->when(filled($this->filterKategori), function (Builder $q) {
                $katId = (int) $this->filterKategori;
                $childIds = Kategori::where('parent_id', $katId)->pluck('id')->push($katId)->all();
                $q->whereHas('produk', fn (Builder $pq) => $pq->whereIn('kategori_id', $childIds));
            })
            ->when(filled($this->filterMerek), function (Builder $q) {
                $q->whereHas('produk', fn (Builder $pq) => $pq->where('merek_id', (int) $this->filterMerek));
            })
            ->when(filled($this->startDate), function (Builder $q) {
                $q->where('created_at', '>=', $this->startDate.' 00:00:00');
            })
            ->when(filled($this->endDate), function (Builder $q) {
                $q->where('created_at', '<=', $this->endDate.' 23:59:59');
            });
    }

    public function render(): View
    {
        $monthStart = now()->startOfMonth()->toDateTimeString();
        $monthEnd = now()->endOfMonth()->toDateTimeString();

        // 1 query agregasi tunggal untuk seluruh KPI & pengecekan eksistensi tab Aplikator/Grosir
        $stats = $this->buildBaseQuery()
            ->selectRaw(
                'COUNT(*) as total_perubahan,
                SUM(CASE WHEN selisih_nominal > 0 THEN 1 ELSE 0 END) as total_naik,
                SUM(CASE WHEN selisih_nominal < 0 THEN 1 ELSE 0 END) as total_turun,
                SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END) as bulan_ini,
                SUM(CASE WHEN jenis_harga = ? THEN 1 ELSE 0 END) as total_aplikator,
                SUM(CASE WHEN jenis_harga = ? THEN 1 ELSE 0 END) as total_grosir',
                [$monthStart, $monthEnd, 'harga_aplikator', 'harga_grosir']
            )
            ->first();

        $kpis = [
            'totalPerubahan' => (int) ($stats->total_perubahan ?? 0),
            'totalNaik' => (int) ($stats->total_naik ?? 0),
            'totalTurun' => (int) ($stats->total_turun ?? 0),
            'bulanIni' => (int) ($stats->bulan_ini ?? 0),
        ];

        $hasAplikatorHistory = ((int) ($stats->total_aplikator ?? 0)) > 0 || $this->filterJenisHarga === 'harga_aplikator';
        $hasGrosirHistory = ((int) ($stats->total_grosir ?? 0)) > 0 || $this->filterJenisHarga === 'harga_grosir';

        $riwayats = $this->buildFilteredQuery()
            ->with(['produk.kategori', 'produk.merek', 'supplier', 'user'])
            ->latest('created_at')
            ->latest('id')
            ->paginate(20);

        return view('livewire.catalog.riwayat-harga-index', [
            'riwayats' => $riwayats,
            'kpis' => $kpis,
            'hasAplikatorHistory' => $hasAplikatorHistory,
            'hasGrosirHistory' => $hasGrosirHistory,
            'needReviewInfo' => $this->needReviewInfo,
            'needReviewIdSet' => array_flip($this->needReviewInfo['ids']),
            'rootKategoris' => Kategori::root()->with('children')->orderBy('nama_kategori')->get(),
            'mereks' => Merek::whereHas('produks')->orderBy('nama_merek')->get(),
        ]);
    }
}
