<?php

namespace App\Livewire\Returns;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Actions\CreateReturSupplierAction;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Domains\Returns\Models\DetailReturSupplier;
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
#[Title('Catat Retur ke Supplier')]
class ReturSupplierCreate extends Component
{
    public string $mode = 'pembelian'; // 'pembelian' | 'tanpa_po'

    public string $tanggal = '';

    public ?int $gudang_id = null;

    public ?int $supplier_id = null;

    public ?int $pembelian_id = null;

    // Search helpers
    public string $purchaseSearch = '';

    public string $supplierSearch = '';

    // Legacy single-item compatibility properties
    public ?int $produk_id = null;

    public float|int|string $jumlah = '';

    // Shipping / Handover metadata
    public string $nama_sopir = '';

    public string $no_polisi = '';

    public string $no_referensi_supplier = '';

    public string $alasan = '';

    // Workflow mode: 'menunggu_supplier' | 'selesai'
    public string $workflowMode = 'menunggu_supplier';

    // Settlement fields (when workflowMode === 'selesai')
    public string $metode_penyelesaian = 'potong_hutang';

    public string $metode_refund = 'transfer';

    public string $bank_refund = '';

    public string $referensi_refund = '';

    public string $kelebihan_hutang_ke = 'saldo_kredit'; // saldo_kredit | refund

    public string $metode_selisih = 'transfer'; // transfer | tunai | potong_hutang | saldo_kredit

    public string $catatan_penyelesaian = '';

    /**
     * @var array<int, array{
     *     selected: bool,
     *     detail_pembelian_id: ?int,
     *     produk_id: int,
     *     nama: string,
     *     kode_katalog: ?string,
     *     satuan: string,
     *     foto_url: ?string,
     *     gudang_id: int,
     *     qty_diterima: float,
     *     qty_sudah_retur: float,
     *     max_retur: ?float,
     *     stok_gudang: float,
     *     jumlah: float|int|string,
     *     harga_beli: float|int|string,
     *     sumber_stok: string,
     *     catatan: string
     * }>
     */
    public array $returnItems = [];

    /**
     * @var array<int, array{
     *     produk_id: int,
     *     nama: string,
     *     kode_katalog: ?string,
     *     satuan: string,
     *     foto_url: ?string,
     *     gudang_id: int,
     *     jumlah: float|int|string,
     *     harga_satuan: float|int|string
     * }>
     */
    public array $tukarItems = [];

    // Shared Catalog Modal state (List & Grid Foto Motif)
    public bool $isCatalogModalOpen = false;

    public string $catalogTarget = 'retur'; // 'retur' | 'tukar'

    public string $catalogSearchQuery = '';

    public ?int $catalogKategoriId = null;

    public ?int $catalogMerekId = null;

    public string $catalogStatusStok = '';

    public string $catalogViewTab = 'all';

    /** @var array<int, int> */
    public array $catalogSelectedProductIds = [];

    public int $catalogLimit = 50;

    public function canViewPrices(): bool
    {
        return (bool) auth()->user()?->can('view_purchase_prices');
    }

    public function mount(): void
    {
        Gate::authorize('create', ReturSupplier::class);
        $this->tanggal = Carbon::now()->toDateString();
        $this->gudang_id = Gudang::first()?->id;

        $pembelianId = request()->integer('pembelian_id');
        if ($pembelianId > 0) {
            $this->selectPembelian($pembelianId);
        }
    }

    public function setMode(string $newMode): void
    {
        $this->mode = $newMode === 'tanpa_po' ? 'tanpa_po' : 'pembelian';
        $this->pembelian_id = null;
        $this->returnItems = [];
        $this->resetErrorBag();

        if ($this->mode === 'tanpa_po' && $this->metode_penyelesaian === MetodePenyelesaianReturSupplier::PotongHutang->value) {
            $this->metode_penyelesaian = MetodePenyelesaianReturSupplier::TukarBarang->value;
        }
    }

    public function selectPembelian(int $pembelianId): void
    {
        $pembelian = Pembelian::whereNull('deleted_at')
            ->whereIn('status', [StatusPembelian::Received->value, StatusPembelian::Partial->value])
            ->with(['supplier', 'details.produk', 'details.gudang'])
            ->find($pembelianId);

        if (! $pembelian) {
            return;
        }

        $this->mode = 'pembelian';
        $this->pembelian_id = $pembelian->id;
        $this->supplier_id = $pembelian->supplier_id;
        $this->purchaseSearch = '';

        $firstGudangId = $pembelian->details->first()?->gudang_id;
        if ($firstGudangId) {
            $this->gudang_id = (int) $firstGudangId;
        }

        $returnedMap = DetailReturSupplier::query()
            ->selectRaw('detail_pembelian_id, SUM(jumlah) as total_returned')
            ->whereIn('detail_pembelian_id', $pembelian->details->pluck('id'))
            ->whereHas('returSupplier', fn ($q) => $q->whereNull('deleted_at'))
            ->groupBy('detail_pembelian_id')
            ->pluck('total_returned', 'detail_pembelian_id');

        $this->returnItems = [];
        foreach ($pembelian->details as $dp) {
            $qtyDiterima = (float) ($dp->jumlah_diterima > 0 ? $dp->jumlah_diterima : ($pembelian->isReceived() ? $dp->jumlah : 0));
            if ($qtyDiterima <= 0) {
                continue;
            }

            $qtySudahRetur = (float) ($returnedMap[$dp->id] ?? 0);
            $maxRetur = max(0.0, round($qtyDiterima - $qtySudahRetur, 3));
            $hargaBeli = round((float) $dp->harga_beli_satuan, 2);

            $this->returnItems[] = [
                'selected' => false,
                'detail_pembelian_id' => $dp->id,
                'produk_id' => $dp->produk_id,
                'nama' => $dp->produk?->nama ?? 'Produk',
                'kode_katalog' => $dp->produk?->kode_katalog,
                'satuan' => $dp->produk?->satuan?->label() ?? 'Unit',
                'foto_url' => $dp->produk?->foto_url,
                'gudang_id' => (int) ($dp->gudang_id ?: $this->gudang_id),
                'qty_diterima' => $qtyDiterima,
                'qty_sudah_retur' => $qtySudahRetur,
                'max_retur' => $maxRetur,
                'stok_gudang' => 0.0,
                'jumlah' => $maxRetur > 0 ? min(1.0, $maxRetur) : 0,
                'harga_beli' => $hargaBeli,
                'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
                'catatan' => '',
            ];
        }

        $this->metode_penyelesaian = (float) $pembelian->sisa_hutang > 0
            ? MetodePenyelesaianReturSupplier::PotongHutang->value
            : MetodePenyelesaianReturSupplier::TukarBarang->value;
    }

    public function clearPembelian(): void
    {
        $this->pembelian_id = null;
        $this->supplier_id = null;
        $this->returnItems = [];
        $this->purchaseSearch = '';
    }

    public function selectSupplier(int $supplierId): void
    {
        $this->supplier_id = $supplierId;
        $this->supplierSearch = '';
    }

    public function clearSupplier(): void
    {
        $this->supplier_id = null;
        $this->supplierSearch = '';
        $this->returnItems = [];
    }

    public function toggleReturnItem(int $index): void
    {
        if (! isset($this->returnItems[$index])) {
            return;
        }
        $max = $this->returnItems[$index]['max_retur'];
        if ($max !== null && $max <= 0) {
            return;
        }
        $this->returnItems[$index]['selected'] = ! $this->returnItems[$index]['selected'];
    }

    public function selectAllReturnItems(): void
    {
        foreach ($this->returnItems as $idx => $item) {
            if ($item['max_retur'] === null || $item['max_retur'] > 0) {
                $this->returnItems[$idx]['selected'] = true;
            }
        }
    }

    public function setMaxReturnQty(int $index): void
    {
        if (! isset($this->returnItems[$index])) {
            return;
        }
        $max = $this->returnItems[$index]['max_retur'];
        if ($max !== null && $max > 0) {
            $this->returnItems[$index]['selected'] = true;
            $this->returnItems[$index]['jumlah'] = $max;
        }
    }

    public function updatedReturnItems(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) < 2) {
            return;
        }
        $idx = (int) $parts[0];
        $field = $parts[1];

        if ($field === 'jumlah' && isset($this->returnItems[$idx])) {
            if ((float) ($this->returnItems[$idx]['jumlah'] ?: 0) > 0) {
                $this->returnItems[$idx]['selected'] = true;
            }
        }
    }

    public function removeReturnItem(int $index): void
    {
        unset($this->returnItems[$index]);
        $this->returnItems = array_values($this->returnItems);
    }

    public function removeTukarItem(int $index): void
    {
        unset($this->tukarItems[$index]);
        $this->tukarItems = array_values($this->tukarItems);
    }

    // =========================================================================
    // Product Catalog Modal (List & Grid Foto Motif)
    // =========================================================================

    public function openCatalogModal(string $target = 'retur'): void
    {
        $this->catalogTarget = $target === 'tukar' ? 'tukar' : 'retur';
        $this->catalogSearchQuery = '';
        $this->catalogKategoriId = null;
        $this->catalogMerekId = null;
        $this->catalogStatusStok = '';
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

    public function selectAllFoundCatalogProducts(): void
    {
        $foundIds = $this->buildCatalogQuery()
            ->limit($this->catalogLimit)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $this->catalogSelectedProductIds = array_values(array_unique(array_merge($this->catalogSelectedProductIds, $foundIds)));
    }

    public function addSelectedCatalogProducts(): void
    {
        if (empty($this->catalogSelectedProductIds)) {
            return;
        }

        $gudangId = (int) ($this->gudang_id ?: Gudang::first()?->id);

        $products = Produk::with(['kategori', 'merek'])
            ->withSum(['stok as stok_gudang_aktif' => function ($sq) use ($gudangId) {
                if ($gudangId > 0) {
                    $sq->where('gudang_id', $gudangId);
                }
            }], 'jumlah')
            ->whereIn('id', $this->catalogSelectedProductIds)
            ->get();

        foreach ($products as $prod) {
            $hpp = round((float) $prod->harga_beli, 2);

            if ($this->catalogTarget === 'tukar') {
                $existingIdx = collect($this->tukarItems)->search(fn ($r) => (int) $r['produk_id'] === $prod->id);
                if ($existingIdx !== false) {
                    $this->tukarItems[$existingIdx]['jumlah'] = (float) ($this->tukarItems[$existingIdx]['jumlah'] ?: 0) + 1;
                } else {
                    $this->tukarItems[] = [
                        'produk_id' => $prod->id,
                        'nama' => $prod->nama,
                        'kode_katalog' => $prod->kode_katalog,
                        'satuan' => $prod->satuan->label(),
                        'foto_url' => $prod->foto_url,
                        'gudang_id' => $gudangId,
                        'jumlah' => 1,
                        'harga_satuan' => $hpp,
                    ];
                }
            } else {
                $existingIdx = collect($this->returnItems)->search(fn ($r) => (int) $r['produk_id'] === $prod->id);
                if ($existingIdx !== false) {
                    $this->returnItems[$existingIdx]['selected'] = true;
                    $this->returnItems[$existingIdx]['jumlah'] = (float) ($this->returnItems[$existingIdx]['jumlah'] ?: 0) + 1;
                } else {
                    $stokAktif = (float) ($prod->stok_gudang_aktif ?? 0);
                    $this->returnItems[] = [
                        'selected' => true,
                        'detail_pembelian_id' => null,
                        'produk_id' => $prod->id,
                        'nama' => $prod->nama,
                        'kode_katalog' => $prod->kode_katalog,
                        'satuan' => $prod->satuan->label(),
                        'foto_url' => $prod->foto_url,
                        'gudang_id' => $gudangId,
                        'qty_diterima' => 0,
                        'qty_sudah_retur' => 0,
                        'max_retur' => null,
                        'stok_gudang' => $stokAktif,
                        'jumlah' => 1,
                        'harga_beli' => $hpp,
                        'sumber_stok' => $stokAktif > 0 ? SumberStokReturSupplier::StokGudang->value : SumberStokReturSupplier::BarangBs->value,
                        'catatan' => '',
                    ];
                }
            }
        }

        $this->closeCatalogModal();
    }

    protected function buildCatalogQuery(): Builder
    {
        $gudangId = (int) $this->gudang_id;

        $query = Produk::query()
            ->with(['kategori', 'merek'])
            ->withSum(['stok as stok_gudang_aktif' => function ($sq) use ($gudangId) {
                if ($gudangId > 0) {
                    $sq->where('gudang_id', $gudangId);
                }
            }], 'jumlah');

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

        if (filled($this->catalogStatusStok)) {
            $stokSub = $gudangId > 0
                ? "(SELECT COALESCE(SUM(jumlah), 0) FROM stok WHERE stok.produk_id = produk.id AND stok.gudang_id = {$gudangId})"
                : '(SELECT COALESCE(SUM(jumlah), 0) FROM stok WHERE stok.produk_id = produk.id)';

            match ($this->catalogStatusStok) {
                'ada_stok' => $query->whereRaw("{$stokSub} > 0"),
                'habis' => $query->whereRaw("{$stokSub} <= 0"),
                'kritis' => $query->whereRaw("{$stokSub} > 0 AND {$stokSub} <= produk.stok_minimum"),
                'menipis' => $query->whereRaw("{$stokSub} > produk.stok_minimum AND {$stokSub} <= (produk.stok_minimum * 1.5)"),
                'aman' => $query->whereRaw("{$stokSub} > (produk.stok_minimum * 1.5)"),
                default => null,
            };
        }

        return $query->orderBy('nama');
    }

    public function getTotalNilaiReturProperty(): float
    {
        $total = 0.0;
        foreach ($this->returnItems as $item) {
            if (! empty($item['selected']) && (float) ($item['jumlah'] ?: 0) > 0) {
                $total += ((float) $item['jumlah']) * ((float) ($item['harga_beli'] ?: 0));
            }
        }

        return round($total, 2);
    }

    public function getTotalNilaiTukarProperty(): float
    {
        $total = 0.0;
        foreach ($this->tukarItems as $item) {
            $qty = (float) ($item['jumlah'] ?: 0);
            $hrg = (float) ($item['harga_satuan'] ?: 0);
            if ($qty > 0 && $hrg >= 0) {
                $total += ($qty * $hrg);
            }
        }

        return round($total, 2);
    }

    public function getSelisihTukarProperty(): float
    {
        return round($this->getTotalNilaiTukarProperty() - $this->getTotalNilaiReturProperty(), 2);
    }

    public function save(CreateReturSupplierAction $action): mixed
    {
        Gate::authorize('create', ReturSupplier::class);

        // Legacy single-item fallback (supports existing automated tests calling ->set('produk_id', ...)->set('jumlah', ...))
        if (empty($this->returnItems) && $this->produk_id && (float) ($this->jumlah ?: 0) > 0) {
            $this->validate([
                'supplier_id' => ['required', 'integer', 'exists:supplier,id'],
                'produk_id' => ['required', 'integer', 'exists:produk,id'],
                'gudang_id' => ['required', 'integer', 'exists:gudang,id'],
                'pembelian_id' => ['nullable', 'integer', 'exists:pembelian,id'],
                'tanggal' => ['required', 'date'],
                'jumlah' => ['required', 'numeric', 'gt:0'],
                'alasan' => ['nullable', 'string'],
            ]);

            try {
                $retur = $action->execute([
                    'supplier_id' => (int) $this->supplier_id,
                    'produk_id' => (int) $this->produk_id,
                    'gudang_id' => (int) $this->gudang_id,
                    'pembelian_id' => $this->pembelian_id ? (int) $this->pembelian_id : null,
                    'tanggal' => $this->tanggal,
                    'jumlah' => (float) $this->jumlah,
                    'alasan' => $this->alasan,
                ]);

                session()->flash('message', 'Retur '.$retur->no_retur.' berhasil dicatat.');

                return redirect()->route('retur-supplier.show', $retur->id);
            } catch (Exception $e) {
                $this->addError('general', $e->getMessage());

                return null;
            }
        }

        // Standard Overpower Multi-Item validation
        $this->validate([
            'tanggal' => ['required', 'date'],
            'gudang_id' => ['required', 'integer', 'exists:gudang,id'],
            'supplier_id' => ['required', 'integer', 'exists:supplier,id'],
            'pembelian_id' => [$this->mode === 'pembelian' ? 'required' : 'nullable', 'integer', 'exists:pembelian,id'],
            'alasan' => ['required', 'string', 'min:3'],
        ], [
            'supplier_id.required' => 'Supplier tujuan retur wajib dipilih.',
            'pembelian_id.required' => 'Pilih faktur pembelian asal terlebih dahulu.',
            'gudang_id.required' => 'Gudang asal retur wajib dipilih.',
            'alasan.required' => 'Alasan retur wajib diisi minimal 3 karakter.',
            'alasan.min' => 'Alasan retur minimal 3 karakter.',
        ]);

        // Warehouse staff without view_purchase_prices cannot finalize financial settlements directly
        $targetStatus = $this->workflowMode === 'selesai'
            ? StatusReturSupplier::Selesai
            : StatusReturSupplier::MenungguSupplier;

        if ($targetStatus === StatusReturSupplier::Selesai
            && ! $this->canViewPrices()
            && $this->metode_penyelesaian !== MetodePenyelesaianReturSupplier::TukarBarang->value
        ) {
            $targetStatus = StatusReturSupplier::MenungguSupplier;
        }

        $selectedItems = collect($this->returnItems)
            ->filter(fn ($row) => ! empty($row['selected']) && (float) ($row['jumlah'] ?: 0) > 0)
            ->map(fn ($row) => [
                'detail_pembelian_id' => $row['detail_pembelian_id'],
                'produk_id' => (int) $row['produk_id'],
                'gudang_id' => (int) ($row['gudang_id'] ?: $this->gudang_id),
                'jumlah' => (float) $row['jumlah'],
                'harga_beli' => (float) ($row['harga_beli'] ?: 0),
                'sumber_stok' => $row['sumber_stok'] ?: SumberStokReturSupplier::StokGudang->value,
                'catatan' => $row['catatan'] ?? null,
            ])
            ->values()
            ->all();

        if (empty($selectedItems)) {
            $this->addError('general', 'Centang minimal 1 produk dan isi jumlah retur lebih dari 0.');

            return null;
        }

        $tukarPayload = collect($this->tukarItems)
            ->filter(fn ($row) => (int) ($row['produk_id'] ?? 0) > 0 && (float) ($row['jumlah'] ?: 0) > 0)
            ->map(fn ($row) => [
                'produk_id' => (int) $row['produk_id'],
                'gudang_id' => (int) ($row['gudang_id'] ?: $this->gudang_id),
                'jumlah' => (float) $row['jumlah'],
                'harga_satuan' => (float) ($row['harga_satuan'] ?: 0),
            ])
            ->values()
            ->all();

        try {
            $retur = $action->execute([
                'supplier_id' => (int) $this->supplier_id,
                'pembelian_id' => $this->pembelian_id ? (int) $this->pembelian_id : null,
                'gudang_id' => (int) $this->gudang_id,
                'tanggal' => $this->tanggal,
                'status' => $targetStatus->value,
                'metode_penyelesaian' => $targetStatus === StatusReturSupplier::Selesai ? $this->metode_penyelesaian : null,
                'metode_refund' => $this->metode_refund,
                'bank_refund' => $this->bank_refund,
                'referensi_refund' => $this->referensi_refund,
                'kelebihan_hutang_ke' => $this->kelebihan_hutang_ke,
                'metode_selisih' => $this->metode_selisih,
                'nama_sopir' => $this->nama_sopir,
                'no_polisi' => $this->no_polisi,
                'no_referensi_supplier' => $this->no_referensi_supplier,
                'catatan_penyelesaian' => $this->catatan_penyelesaian,
                'alasan' => $this->alasan,
                'items' => $selectedItems,
                'tukar_items' => $tukarPayload,
            ]);

            $statusMsg = $retur->isPending()
                ? 'Menunggu penyelesaian supplier — siap cetak Surat Jalan Retur.'
                : 'Selesai ('.$retur->metode_penyelesaian?->shortLabel().').';

            session()->flash('message', 'Retur '.$retur->no_retur.' berhasil dicatat. '.$statusMsg);

            return redirect()->route('retur-supplier.show', $retur->id);
        } catch (Exception $e) {
            $this->addError('general', $e->getMessage());

            return null;
        }
    }

    public function render(): View
    {
        Gate::authorize('create', ReturSupplier::class);

        $canViewPrices = $this->canViewPrices();

        $selectedPembelian = $this->pembelian_id
            ? Pembelian::with(['supplier'])->find($this->pembelian_id)
            : null;

        $selectedSupplier = $this->supplier_id
            ? Supplier::find($this->supplier_id)
            : null;

        $purchaseResults = collect();
        if ($this->mode === 'pembelian' && ! $this->pembelian_id) {
            $pbQuery = Pembelian::query()
                ->whereNull('deleted_at')
                ->whereIn('status', [StatusPembelian::Received->value, StatusPembelian::Partial->value])
                ->with(['supplier'])
                ->withCount('details');

            if (filled(trim($this->purchaseSearch))) {
                $term = trim($this->purchaseSearch);
                $pbQuery->where(function (Builder $q) use ($term) {
                    $q->where('no_pembelian', 'like', "%{$term}%")
                        ->orWhere('no_faktur_supplier', 'like', "%{$term}%")
                        ->orWhereHas('supplier', fn (Builder $sq) => $sq->search($term));
                });
            }

            $purchaseResults = $pbQuery->latest('tanggal')->latest('id')->limit(12)->get();
        }

        $supplierResults = collect();
        if ($this->mode === 'tanpa_po' && ! $this->supplier_id) {
            $sQuery = Supplier::query();
            if (filled(trim($this->supplierSearch))) {
                $sQuery->search($this->supplierSearch);
            }
            $supplierResults = $sQuery->orderBy('nama_supplier')->limit(12)->get();
        }

        $catalogProducts = collect();
        $catalogTotalCount = 0;
        $rootKategoris = collect();
        $mereks = collect();
        $existingModalProductIds = [];

        if ($this->isCatalogModalOpen) {
            $catQuery = $this->buildCatalogQuery();
            $catalogTotalCount = (clone $catQuery)->count();
            $catalogProducts = $catQuery->limit($this->catalogLimit)->get();
            $rootKategoris = Kategori::root()->with('children')->orderBy('nama_kategori')->get();
            $mereks = Merek::whereHas('produks')->orderBy('nama_merek')->get();

            $existingModalProductIds = collect($this->catalogTarget === 'tukar' ? $this->tukarItems : $this->returnItems)
                ->pluck('produk_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        }

        return view('livewire.returns.retur-supplier-create', [
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'selectedPembelian' => $selectedPembelian,
            'selectedSupplier' => $selectedSupplier,
            'purchaseResults' => $purchaseResults,
            'supplierResults' => $supplierResults,
            'metodeOptions' => MetodePenyelesaianReturSupplier::cases(),
            'sumberOptions' => SumberStokReturSupplier::cases(),
            'canViewPrices' => $canViewPrices,
            'catalogProducts' => $catalogProducts,
            'catalogTotalCount' => $catalogTotalCount,
            'rootKategoris' => $rootKategoris,
            'mereks' => $mereks,
            'existingModalProductIds' => $existingModalProductIds,
        ]);
    }
}
