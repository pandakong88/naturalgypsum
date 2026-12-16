<?php

namespace App\Livewire\Returns;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Returns\Actions\CancelReturSupplierAction;
use App\Domains\Returns\Actions\SettleReturSupplierAction;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Retur Supplier')]
class ReturSupplierDetail extends Component
{
    public ReturSupplier $retur;

    // Settlement Modal (Pending -> Selesai)
    public bool $isSettleModalOpen = false;

    public string $settleMetode = 'potong_hutang';

    public string $settleTanggal = '';

    public string $settleMetodeRefund = 'transfer';

    public string $settleBankRefund = '';

    public string $settleReferensiRefund = '';

    public string $settleKelebihanHutangKe = 'saldo_kredit';

    public string $settleMetodeSelisih = 'transfer';

    public string $settleNoRefSupplier = '';

    public string $settleCatatan = '';

    /**
     * @var array<int, array{
     *     produk_id: int,
     *     nama: string,
     *     kode_katalog: ?string,
     *     satuan: string,
     *     gudang_id: int,
     *     jumlah: float|int|string,
     *     harga_satuan: float|int|string
     * }>
     */
    public array $settleTukarItems = [];

    // Catalog Modal inside Settlement (for Tukar Pengganti)
    public bool $isCatalogModalOpen = false;

    public string $catalogSearchQuery = '';

    public ?int $catalogKategoriId = null;

    public ?int $catalogMerekId = null;

    public string $catalogViewTab = 'all';

    /** @var array<int, int> */
    public array $catalogSelectedProductIds = [];

    public int $catalogLimit = 50;

    // Void Modal
    public bool $isCancelModalOpen = false;

    public string $alasanBatal = '';

    public function canViewPrices(): bool
    {
        return (bool) auth()->user()?->can('view_purchase_prices');
    }

    public function mount(int $id): void
    {
        $this->loadReturRecord($id);
        Gate::authorize('view', $this->retur);
    }

    protected function loadReturRecord(int $id): void
    {
        $this->retur = ReturSupplier::withTrashed()
            ->with([
                'supplier',
                'produk.kategori',
                'produk.merek',
                'gudang',
                'pembelian',
                'details.produk.kategori',
                'details.produk.merek',
                'details.gudang',
                'tukarDetails.produk.kategori',
                'tukarDetails.gudang',
                'user',
                'creator',
                'updater',
                'diselesaikanBy',
                'dibatalkanBy',
            ])
            ->findOrFail($id);
    }

    public function openSettleModal(): void
    {
        Gate::authorize('create', ReturSupplier::class);

        if (! $this->retur->isPending()) {
            return;
        }

        $this->settleTanggal = Carbon::now()->toDateString();
        $hasDebt = $this->retur->pembelian && (float) $this->retur->pembelian->sisa_hutang > 0;
        $this->settleMetode = ($hasDebt && $this->canViewPrices())
            ? MetodePenyelesaianReturSupplier::PotongHutang->value
            : MetodePenyelesaianReturSupplier::TukarBarang->value;
        $this->settleMetodeRefund = 'transfer';
        $this->settleBankRefund = '';
        $this->settleReferensiRefund = '';
        $this->settleKelebihanHutangKe = 'saldo_kredit';
        $this->settleMetodeSelisih = 'transfer';
        $this->settleNoRefSupplier = (string) ($this->retur->no_referensi_supplier ?? '');
        $this->settleCatatan = '';

        // Pre-populate replacement items with exact same returned products for 1-click Tukar Sama!
        $this->settleTukarItems = $this->retur->details->map(fn ($det) => [
            'produk_id' => (int) $det->produk_id,
            'nama' => $det->produk?->nama ?? 'Produk',
            'kode_katalog' => $det->produk?->kode_katalog,
            'satuan' => $det->produk?->satuan?->label() ?? 'Unit',
            'gudang_id' => (int) ($det->gudang_id ?: $this->retur->gudang_id),
            'jumlah' => (float) $det->jumlah,
            'harga_satuan' => (float) $det->harga_beli,
        ])->values()->all();

        $this->resetErrorBag();
        $this->isSettleModalOpen = true;
    }

    public function closeSettleModal(): void
    {
        $this->isSettleModalOpen = false;
        $this->isCatalogModalOpen = false;
    }

    public function removeSettleTukarItem(int $index): void
    {
        unset($this->settleTukarItems[$index]);
        $this->settleTukarItems = array_values($this->settleTukarItems);
    }

    public function openCatalogModal(): void
    {
        $this->catalogSearchQuery = '';
        $this->catalogKategoriId = null;
        $this->catalogMerekId = null;
        $this->catalogViewTab = 'all';
        $this->catalogSelectedProductIds = [];
        $this->catalogLimit = 50;
        $this->isCatalogModalOpen = true;
    }

    public function closeCatalogModal(): void
    {
        $this->isCatalogModalOpen = false;
        $this->catalogSelectedProductIds = [];
    }

    public function setCatalogMerek(?int $merekId): void
    {
        $this->catalogMerekId = $merekId;
        $this->catalogLimit = 50;
    }

    public function setCatalogViewTab(string $tab): void
    {
        $this->catalogViewTab = in_array($tab, ['all', 'selected'], true) ? $tab : 'all';
    }

    public function loadMoreCatalog(): void
    {
        $this->catalogLimit += 50;
    }

    public function addSelectedCatalogProducts(): void
    {
        if (empty($this->catalogSelectedProductIds)) {
            return;
        }

        $gudangId = (int) ($this->retur->gudang_id ?: Gudang::first()?->id);
        $products = Produk::whereIn('id', $this->catalogSelectedProductIds)->get();

        foreach ($products as $prod) {
            $existingIdx = collect($this->settleTukarItems)->search(fn ($r) => (int) $r['produk_id'] === $prod->id);
            if ($existingIdx !== false) {
                $this->settleTukarItems[$existingIdx]['jumlah'] = (float) ($this->settleTukarItems[$existingIdx]['jumlah'] ?: 0) + 1;
            } else {
                $this->settleTukarItems[] = [
                    'produk_id' => $prod->id,
                    'nama' => $prod->nama,
                    'kode_katalog' => $prod->kode_katalog,
                    'satuan' => $prod->satuan->label(),
                    'gudang_id' => $gudangId,
                    'jumlah' => 1,
                    'harga_satuan' => round((float) $prod->harga_beli, 2),
                ];
            }
        }

        $this->closeCatalogModal();
    }

    public function getSettleTotalTukarProperty(): float
    {
        $sum = 0.0;
        foreach ($this->settleTukarItems as $item) {
            $sum += ((float) ($item['jumlah'] ?: 0)) * ((float) ($item['harga_satuan'] ?: 0));
        }

        return round($sum, 2);
    }

    public function getSettleSelisihTukarProperty(): float
    {
        return round($this->getSettleTotalTukarProperty() - (float) $this->retur->total_nilai_retur, 2);
    }

    public function confirmSettle(SettleReturSupplierAction $action): void
    {
        Gate::authorize('create', ReturSupplier::class);

        if (! $this->canViewPrices() && $this->settleMetode !== MetodePenyelesaianReturSupplier::TukarBarang->value) {
            $this->addError('settleError', 'Penyelesaian finansial (Potong Hutang / Refund / Deposit) memerlukan izin harga beli.');

            return;
        }

        $tukarPayload = collect($this->settleTukarItems)
            ->filter(fn ($row) => (int) ($row['produk_id'] ?? 0) > 0 && (float) ($row['jumlah'] ?: 0) > 0)
            ->map(fn ($row) => [
                'produk_id' => (int) $row['produk_id'],
                'gudang_id' => (int) ($row['gudang_id'] ?: $this->retur->gudang_id),
                'jumlah' => (float) $row['jumlah'],
                'harga_satuan' => (float) ($row['harga_satuan'] ?: 0),
            ])
            ->values()
            ->all();

        try {
            $action->execute($this->retur, [
                'metode_penyelesaian' => $this->settleMetode,
                'tanggal_selesai' => $this->settleTanggal ?: Carbon::now()->toDateString(),
                'metode_refund' => $this->settleMetodeRefund,
                'bank_refund' => $this->settleBankRefund,
                'referensi_refund' => $this->settleReferensiRefund,
                'kelebihan_hutang_ke' => $this->settleKelebihanHutangKe,
                'metode_selisih' => $this->settleMetodeSelisih,
                'no_referensi_supplier' => $this->settleNoRefSupplier,
                'catatan_penyelesaian' => $this->settleCatatan,
                'tukar_items' => $tukarPayload,
            ]);

            $this->closeSettleModal();
            $this->loadReturRecord($this->retur->id);
            session()->flash('message', 'Klaim retur '.$this->retur->no_retur.' berhasil diselesaikan!');
        } catch (Exception $e) {
            $this->addError('settleError', $e->getMessage());
        }
    }

    public function openCancelModal(): void
    {
        Gate::authorize('delete', $this->retur);
        $this->alasanBatal = '';
        $this->resetErrorBag('alasanBatal');
        $this->isCancelModalOpen = true;
    }

    public function closeCancelModal(): void
    {
        $this->isCancelModalOpen = false;
        $this->alasanBatal = '';
    }

    public function confirmCancel(CancelReturSupplierAction $action): mixed
    {
        Gate::authorize('delete', $this->retur);

        $this->validate([
            'alasanBatal' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasanBatal.required' => 'Alasan pembatalan retur wajib diisi.',
            'alasanBatal.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        try {
            $action->execute($this->retur, auth()->id(), $this->alasanBatal);
            session()->flash('message', 'Retur '.$this->retur->no_retur.' berhasil dibatalkan. Stok gudang dan saldo hutang/deposit telah dikembalikan.');

            return redirect()->route('retur-supplier.index');
        } catch (Exception $e) {
            $this->addError('alasanBatal', $e->getMessage());

            return null;
        }
    }

    public function cancel(CancelReturSupplierAction $action): mixed
    {
        Gate::authorize('delete', $this->retur);

        try {
            $action->execute($this->retur, auth()->id(), $this->alasanBatal ?: 'Dibatalkan oleh petugas');
            session()->flash('message', 'Retur '.$this->retur->no_retur.' berhasil dibatalkan dan stok dikembalikan.');

            return redirect()->route('retur-supplier.index');
        } catch (Exception $e) {
            session()->flash('error', 'Gagal membatalkan retur supplier: '.$e->getMessage());

            return null;
        }
    }

    protected function buildCatalogQuery(): Builder
    {
        $query = Produk::query()->with(['kategori', 'merek']);

        if ($this->catalogViewTab === 'selected') {
            $ids = ! empty($this->catalogSelectedProductIds) ? $this->catalogSelectedProductIds : [0];

            return $query->whereIn('id', $ids)->orderBy('nama');
        }

        if (filled(trim($this->catalogSearchQuery))) {
            $term = trim($this->catalogSearchQuery);
            $query->where(function (Builder $q) use ($term) {
                $q->where('nama', 'like', "%{$term}%")
                    ->orWhere('kode_katalog', 'like', "%{$term}%");
            });
        }

        if ($this->catalogKategoriId) {
            $selectedKat = Kategori::with('children')->find($this->catalogKategoriId);
            $catIds = ($selectedKat && $selectedKat->children->isNotEmpty())
                ? $selectedKat->children->pluck('id')->push($selectedKat->id)->all()
                : [$this->catalogKategoriId];
            $query->whereIn('kategori_id', $catIds);
        }

        if ($this->catalogMerekId) {
            $query->where('merek_id', $this->catalogMerekId);
        }

        return $query->orderBy('nama');
    }

    public function render(): View
    {
        $catalogProducts = collect();
        $catalogTotalCount = 0;
        $rootKategoris = collect();
        $mereks = collect();

        if ($this->isCatalogModalOpen) {
            $catQuery = $this->buildCatalogQuery();
            $catalogTotalCount = (clone $catQuery)->count();
            $catalogProducts = $catQuery->limit($this->catalogLimit)->get();
            $rootKategoris = Kategori::root()->with('children')->orderBy('nama_kategori')->get();
            $mereks = Merek::whereHas('produks')->orderBy('nama_merek')->get();
        }

        return view('livewire.returns.retur-supplier-detail', [
            'canViewPrices' => $this->canViewPrices(),
            'metodeOptions' => MetodePenyelesaianReturSupplier::cases(),
            'catalogProducts' => $catalogProducts,
            'catalogTotalCount' => $catalogTotalCount,
            'rootKategoris' => $rootKategoris,
            'mereks' => $mereks,
        ]);
    }
}
