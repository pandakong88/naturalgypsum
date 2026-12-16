<?php

namespace App\Livewire\Returns;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Returns\Actions\CreateReturPelangganAction;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Returns\Models\DetailReturPelanggan;
use App\Domains\Returns\Models\ReturPelanggan;
use App\Domains\Sales\Models\Penjualan;
use Carbon\Carbon;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Catat Retur Pelanggan')]
class ReturPelangganCreate extends Component
{
    public string $mode = 'faktur'; // 'faktur' | 'tanpa_faktur'

    public string $tanggal = '';

    public ?int $gudang_id = null;

    public ?int $pelanggan_id = null;

    public ?int $penjualan_id = null;

    // Search helpers
    public string $invoiceSearch = '';

    public string $pelangganSearch = '';

    // Legacy single-item compatibility properties
    public ?int $produk_id = null;

    public float|int|string $jumlah = '';

    public float|int|string $harga_retur = '';

    // Multi-item return lines
    /**
     * @var array<int, array{
     *     selected: bool,
     *     detail_penjualan_id: ?int,
     *     produk_id: int,
     *     nama: string,
     *     kode_katalog: ?string,
     *     satuan: string,
     *     foto_url: ?string,
     *     gudang_id: int,
     *     qty_beli: float,
     *     qty_sudah_retur: float,
     *     max_retur: ?float,
     *     jumlah: float|int|string,
     *     harga_asal: float,
     *     potongan_persen: float|int|string,
     *     harga_retur: float|int|string,
     *     kondisi: string,
     *     catatan: string
     * }>
     */
    public array $returnItems = [];

    public float|int|string $globalPotonganPersen = 0;

    // Settlement fields
    public string $metode_penyelesaian = 'potong_piutang';

    public string $metode_refund = 'tunai'; // tunai | transfer

    public string $bank_refund = '';

    public string $referensi_refund = '';

    public string $kelebihan_piutang_ke = 'refund'; // refund | saldo_kredit

    public string $metode_selisih = 'tunai'; // tunai | transfer | potong_piutang | saldo_kredit

    public string $alasan = '';

    // Replacement items for Tukar Barang
    /**
     * @var array<int, array{
     *     produk_id: int,
     *     nama: string,
     *     kode_katalog: ?string,
     *     satuan: string,
     *     foto_url: ?string,
     *     gudang_id: int,
     *     stok: float,
     *     jumlah: float|int|string,
     *     harga_satuan: float|int|string
     * }>
     */
    public array $tukarItems = [];

    // Catalog Modal state (shared for Retur Tanpa Faktur & Tukar Barang — List & Grid Foto Motif!)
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

    public function canReturnWithoutInvoice(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->hasAnyRole(['Owner', 'Manager']);
    }

    public function mount(): void
    {
        Gate::authorize('create', ReturPelanggan::class);
        $this->tanggal = Carbon::now()->toDateString();
        $this->gudang_id = Gudang::first()?->id;

        $penjualanId = request()->integer('penjualan_id');
        if ($penjualanId > 0) {
            $this->selectInvoice($penjualanId);
        }
    }

    public function setMode(string $newMode): void
    {
        if ($newMode === 'tanpa_faktur' && ! $this->canReturnWithoutInvoice()) {
            $this->addError('general', 'Retur tanpa faktur hanya diizinkan untuk Owner atau Manager.');

            return;
        }

        $this->mode = $newMode === 'tanpa_faktur' ? 'tanpa_faktur' : 'faktur';
        $this->penjualan_id = null;
        $this->returnItems = [];
        $this->resetErrorBag();

        if ($this->mode === 'tanpa_faktur' && $this->metode_penyelesaian === MetodePenyelesaianRetur::PotongPiutang->value) {
            $this->metode_penyelesaian = MetodePenyelesaianRetur::Refund->value;
        }
    }

    public function selectInvoice(int $penjualanId): void
    {
        $penjualan = Penjualan::whereNull('deleted_at')
            ->whereNull('dibatalkan_at')
            ->with(['pelanggan', 'gudang', 'details.produk', 'details.gudang'])
            ->find($penjualanId);

        if (! $penjualan) {
            return;
        }

        $this->mode = 'faktur';
        $this->penjualan_id = $penjualan->id;
        $this->pelanggan_id = $penjualan->pelanggan_id;
        $this->gudang_id = $penjualan->gudang_id ?: $this->gudang_id;
        $this->invoiceSearch = '';

        // Fetch already-returned qty per detail_penjualan_id in ONE query
        $returnedMap = DetailReturPelanggan::query()
            ->selectRaw('detail_penjualan_id, SUM(jumlah) as total_returned')
            ->whereIn('detail_penjualan_id', $penjualan->details->pluck('id'))
            ->whereHas('returPelanggan', fn ($q) => $q->whereNull('deleted_at'))
            ->groupBy('detail_penjualan_id')
            ->pluck('total_returned', 'detail_penjualan_id');

        $this->returnItems = [];
        foreach ($penjualan->details as $dp) {
            $qtyBeli = (float) $dp->jumlah;
            $qtySudahRetur = (float) ($returnedMap[$dp->id] ?? 0);
            $maxRetur = max(0.0, round($qtyBeli - $qtySudahRetur, 3));
            $hargaNett = $qtyBeli > 0 ? round((float) $dp->subtotal / $qtyBeli, 2) : (float) $dp->harga_satuan;

            $this->returnItems[] = [
                'selected' => false,
                'detail_penjualan_id' => $dp->id,
                'produk_id' => $dp->produk_id,
                'nama' => $dp->produk?->nama ?? 'Produk',
                'kode_katalog' => $dp->produk?->kode_katalog,
                'satuan' => $dp->produk?->satuan?->label() ?? 'Unit',
                'foto_url' => $dp->produk?->foto_url,
                'gudang_id' => (int) ($dp->gudang_id ?: $penjualan->gudang_id ?: $this->gudang_id),
                'qty_beli' => $qtyBeli,
                'qty_sudah_retur' => $qtySudahRetur,
                'max_retur' => $maxRetur,
                'jumlah' => $maxRetur > 0 ? min(1.0, $maxRetur) : 0,
                'harga_asal' => $hargaNett,
                'potongan_persen' => 0,
                'harga_retur' => $hargaNett,
                'kondisi' => KondisiBarangRetur::LayakJual->value,
                'catatan' => '',
            ];
        }

        // Smart default settlement method based on invoice receivable balance
        $this->metode_penyelesaian = (float) $penjualan->sisa_piutang > 0
            ? MetodePenyelesaianRetur::PotongPiutang->value
            : MetodePenyelesaianRetur::Refund->value;
    }

    public function clearInvoice(): void
    {
        $this->penjualan_id = null;
        $this->pelanggan_id = null;
        $this->returnItems = [];
        $this->invoiceSearch = '';
    }

    public function selectPelanggan(int $pelangganId): void
    {
        $this->pelanggan_id = $pelangganId;
        $this->pelangganSearch = '';
    }

    public function clearPelanggan(): void
    {
        $this->pelanggan_id = null;
        $this->pelangganSearch = '';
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

        if (! isset($this->returnItems[$idx])) {
            return;
        }

        if ($field === 'jumlah') {
            $qty = (float) ($this->returnItems[$idx]['jumlah'] ?: 0);
            if ($qty > 0) {
                $this->returnItems[$idx]['selected'] = true;
            }
        } elseif ($field === 'potongan_persen') {
            $pct = max(0.0, min(100.0, (float) ($this->returnItems[$idx]['potongan_persen'] ?: 0)));
            $asal = (float) ($this->returnItems[$idx]['harga_asal'] ?? 0);
            $this->returnItems[$idx]['harga_retur'] = round($asal * (1 - ($pct / 100)), 2);
        } elseif ($field === 'harga_retur') {
            $asal = (float) ($this->returnItems[$idx]['harga_asal'] ?? 0);
            $hrg = max(0.0, (float) ($this->returnItems[$idx]['harga_retur'] ?: 0));
            if ($asal > 0 && $hrg <= $asal) {
                $this->returnItems[$idx]['potongan_persen'] = round((($asal - $hrg) / $asal) * 100, 2);
            } else {
                $this->returnItems[$idx]['potongan_persen'] = 0;
            }
        }
    }

    public function applyGlobalDiscount(): void
    {
        $pct = max(0.0, min(100.0, (float) ($this->globalPotonganPersen ?: 0)));
        foreach ($this->returnItems as $idx => $item) {
            $asal = (float) ($item['harga_asal'] ?? 0);
            $this->returnItems[$idx]['potongan_persen'] = $pct;
            $this->returnItems[$idx]['harga_retur'] = round($asal * (1 - ($pct / 100)), 2);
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
    // Product Catalog Modal (List & Grid Foto Motif — Same UX as Sales/PO/Prod)
    // =========================================================================

    public function openCatalogModal(string $target = 'retur'): void
    {
        $this->catalogTarget = $target === 'tukar' ? 'tukar' : 'retur';
        $this->catalogSearchQuery = '';
        $this->catalogKategoriId = null;
        $this->catalogMerekId = null;
        $this->catalogStatusStok = $this->catalogTarget === 'tukar' ? 'ada_stok' : '';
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
        $pelanggan = $this->pelanggan_id ? Pelanggan::find($this->pelanggan_id) : null;

        $products = Produk::with(['kategori', 'merek'])
            ->withSum(['stok as stok_gudang_aktif' => function ($sq) use ($gudangId) {
                if ($gudangId > 0) {
                    $sq->where('gudang_id', $gudangId);
                }
            }], 'jumlah')
            ->whereIn('id', $this->catalogSelectedProductIds)
            ->get();

        foreach ($products as $prod) {
            $price = $pelanggan ? $prod->getHargaUntukPelanggan($pelanggan->tipe) : (float) $prod->harga_jual;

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
                        'stok' => (float) ($prod->stok_gudang_aktif ?? 0),
                        'jumlah' => 1,
                        'harga_satuan' => $price,
                    ];
                }
            } else {
                $existingIdx = collect($this->returnItems)->search(fn ($r) => (int) $r['produk_id'] === $prod->id);
                if ($existingIdx !== false) {
                    $this->returnItems[$existingIdx]['selected'] = true;
                    $this->returnItems[$existingIdx]['jumlah'] = (float) ($this->returnItems[$existingIdx]['jumlah'] ?: 0) + 1;
                } else {
                    $this->returnItems[] = [
                        'selected' => true,
                        'detail_penjualan_id' => null,
                        'produk_id' => $prod->id,
                        'nama' => $prod->nama,
                        'kode_katalog' => $prod->kode_katalog,
                        'satuan' => $prod->satuan->label(),
                        'foto_url' => $prod->foto_url,
                        'gudang_id' => $gudangId,
                        'qty_beli' => 0,
                        'qty_sudah_retur' => 0,
                        'max_retur' => null,
                        'jumlah' => 1,
                        'harga_asal' => $price,
                        'potongan_persen' => 0,
                        'harga_retur' => $price,
                        'kondisi' => KondisiBarangRetur::LayakJual->value,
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

    // Computed Summary Helpers
    public function getTotalNilaiReturProperty(): float
    {
        $total = 0.0;
        foreach ($this->returnItems as $item) {
            if (! empty($item['selected']) && (float) ($item['jumlah'] ?: 0) > 0) {
                $total += ((float) $item['jumlah']) * ((float) ($item['harga_retur'] ?: 0));
            }
        }

        return round($total, 2);
    }

    public function getTotalPotonganProperty(): float
    {
        $total = 0.0;
        foreach ($this->returnItems as $item) {
            if (! empty($item['selected']) && (float) ($item['jumlah'] ?: 0) > 0) {
                $diff = max(0.0, ((float) ($item['harga_asal'] ?? 0)) - ((float) ($item['harga_retur'] ?: 0)));
                $total += ((float) $item['jumlah']) * $diff;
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

    public function save(CreateReturPelangganAction $action): mixed
    {
        Gate::authorize('create', ReturPelanggan::class);

        // Legacy single-item fallback (supports existing automated tests calling ->set('produk_id', ...)->set('jumlah', ...))
        if (empty($this->returnItems) && $this->produk_id && (float) ($this->jumlah ?: 0) > 0) {
            $this->validate([
                'pelanggan_id' => ['required', 'integer', 'exists:pelanggan,id'],
                'produk_id' => ['required', 'integer', 'exists:produk,id'],
                'gudang_id' => ['required', 'integer', 'exists:gudang,id'],
                'tanggal' => ['required', 'date'],
                'jumlah' => ['required', 'numeric', 'gt:0'],
                'harga_retur' => ['nullable', 'numeric', 'min:0'],
            ]);

            try {
                $retur = $action->execute([
                    'pelanggan_id' => (int) $this->pelanggan_id,
                    'produk_id' => (int) $this->produk_id,
                    'gudang_id' => (int) $this->gudang_id,
                    'penjualan_id' => $this->penjualan_id ? (int) $this->penjualan_id : null,
                    'metode_penyelesaian' => MetodePenyelesaianRetur::Refund->value,
                    'tanggal' => $this->tanggal,
                    'jumlah' => (float) $this->jumlah,
                    'harga_retur' => ! empty($this->harga_retur) ? (float) $this->harga_retur : 0.0,
                    'alasan' => $this->alasan,
                ]);

                session()->flash('message', 'Retur '.$retur->no_retur.' berhasil dicatat.');

                return redirect()->route('retur-pelanggan.show', $retur->id);
            } catch (Exception $e) {
                $this->addError('general', $e->getMessage());

                return null;
            }
        }

        // Standard Overpower Multi-Item validation
        if ($this->mode === 'tanpa_faktur' && ! $this->canReturnWithoutInvoice()) {
            $this->addError('general', 'Retur tanpa faktur hanya diizinkan untuk Owner atau Manager.');

            return null;
        }

        $this->validate([
            'tanggal' => ['required', 'date'],
            'gudang_id' => ['required', 'integer', 'exists:gudang,id'],
            'pelanggan_id' => ['required', 'integer', 'exists:pelanggan,id'],
            'penjualan_id' => [$this->mode === 'faktur' ? 'required' : 'nullable', 'integer', 'exists:penjualan,id'],
            'metode_penyelesaian' => ['required', 'string'],
            'alasan' => ['required', 'string', 'min:3'],
        ], [
            'pelanggan_id.required' => 'Pelanggan wajib dipilih.',
            'penjualan_id.required' => 'Pilih faktur penjualan asal terlebih dahulu.',
            'gudang_id.required' => 'Gudang penerima retur wajib dipilih.',
            'alasan.required' => 'Alasan retur wajib diisi minimal 3 karakter.',
            'alasan.min' => 'Alasan retur minimal 3 karakter.',
        ]);

        $selectedItems = collect($this->returnItems)
            ->filter(fn ($row) => ! empty($row['selected']) && (float) ($row['jumlah'] ?: 0) > 0)
            ->map(fn ($row) => [
                'detail_penjualan_id' => $row['detail_penjualan_id'],
                'produk_id' => (int) $row['produk_id'],
                'gudang_id' => (int) ($row['gudang_id'] ?: $this->gudang_id),
                'jumlah' => (float) $row['jumlah'],
                'harga_asal' => (float) ($row['harga_asal'] ?? 0),
                'potongan_persen' => (float) ($row['potongan_persen'] ?: 0),
                'harga_retur' => (float) ($row['harga_retur'] ?: 0),
                'kondisi' => $row['kondisi'] ?: KondisiBarangRetur::LayakJual->value,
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
                'pelanggan_id' => (int) $this->pelanggan_id,
                'penjualan_id' => $this->penjualan_id ? (int) $this->penjualan_id : null,
                'gudang_id' => (int) $this->gudang_id,
                'tanggal' => $this->tanggal,
                'metode_penyelesaian' => $this->metode_penyelesaian,
                'metode_refund' => $this->metode_refund,
                'bank_refund' => $this->bank_refund,
                'referensi_refund' => $this->referensi_refund,
                'kelebihan_piutang_ke' => $this->kelebihan_piutang_ke,
                'metode_selisih' => $this->metode_selisih,
                'alasan' => $this->alasan,
                'items' => $selectedItems,
                'tukar_items' => $tukarPayload,
            ]);

            session()->flash('message', 'Retur '.$retur->no_retur.' berhasil diproses ('.$retur->metode_penyelesaian->shortLabel().').');

            return redirect()->route('retur-pelanggan.show', $retur->id);
        } catch (Exception $e) {
            $this->addError('general', $e->getMessage());

            return null;
        }
    }

    public function render(): View
    {
        Gate::authorize('create', ReturPelanggan::class);

        $selectedInvoice = $this->penjualan_id
            ? Penjualan::with(['pelanggan', 'gudang'])->find($this->penjualan_id)
            : null;

        $selectedPelanggan = $this->pelanggan_id
            ? Pelanggan::find($this->pelanggan_id)
            : null;

        // Recent/searched invoices when in Faktur mode & no invoice selected yet
        $invoiceResults = collect();
        if ($this->mode === 'faktur' && ! $this->penjualan_id) {
            $invQuery = Penjualan::query()
                ->whereNull('deleted_at')
                ->whereNull('dibatalkan_at')
                ->with(['pelanggan', 'gudang'])
                ->withCount('details');

            if (filled(trim($this->invoiceSearch))) {
                $term = trim($this->invoiceSearch);
                $invQuery->where(function (Builder $q) use ($term) {
                    $q->where('no_penjualan', 'like', "%{$term}%")
                        ->orWhereHas('pelanggan', fn (Builder $pq) => $pq->search($term));
                });
            }

            $invoiceResults = $invQuery->latest('tanggal')->latest('id')->limit(12)->get();
        }

        // Customer search when in Tanpa Faktur mode & no customer selected yet
        $pelangganResults = collect();
        if ($this->mode === 'tanpa_faktur' && ! $this->pelanggan_id) {
            $pQuery = Pelanggan::query();
            if (filled(trim($this->pelangganSearch))) {
                $pQuery->search($this->pelangganSearch);
            }
            $pelangganResults = $pQuery->orderBy('nama')->limit(12)->get();
        }

        // Lazy-loaded Catalog Modal data (only queried when modal is open!)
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

        return view('livewire.returns.retur-pelanggan-create', [
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'selectedInvoice' => $selectedInvoice,
            'selectedPelanggan' => $selectedPelanggan,
            'invoiceResults' => $invoiceResults,
            'pelangganResults' => $pelangganResults,
            'metodeOptions' => MetodePenyelesaianRetur::cases(),
            'kondisiOptions' => KondisiBarangRetur::cases(),
            'canWithoutInvoice' => $this->canReturnWithoutInvoice(),
            'catalogProducts' => $catalogProducts,
            'catalogTotalCount' => $catalogTotalCount,
            'rootKategoris' => $rootKategoris,
            'mereks' => $mereks,
            'existingModalProductIds' => $existingModalProductIds,
        ]);
    }
}
