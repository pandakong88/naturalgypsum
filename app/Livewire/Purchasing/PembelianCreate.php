<?php

namespace App\Livewire\Purchasing;

use App\Domains\Catalog\Actions\CreateSupplierAction;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Purchasing\Actions\CreatePembelianAction;
use App\Domains\Purchasing\Actions\ReceivePembelianAction;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\DetailPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Tambah Pembelian')]
class PembelianCreate extends Component
{
    public ?int $supplier_id = null;

    public ?int $default_gudang_id = null;

    public string $tanggal = '';

    public string $no_faktur_supplier = '';

    public string $no_surat_jalan = '';

    public string $no_kontainer = '';

    public string $no_polisi = '';

    public string $status = 'received'; // 'received' (Diterima di Gudang) or 'ordered' (PO Dipesan)

    public string $status_pembayaran = 'lunas'; // 'lunas', 'tempo', 'sebagian'

    public string $tanggal_jatuh_tempo = '';

    public float|int|string $nominal_bayar_awal = '';

    public string $metode_pembayaran_awal = 'transfer';

    public string $keterangan = '';

    public bool $update_master_harga_beli = true;

    /**
     * Pending (Ordered/Partial) POs from the currently selected supplier with undelivered items.
     *
     * @var array<int, array{
     *     pembelian_id: int,
     *     no_pembelian: string,
     *     tanggal: string,
     *     status_label: string,
     *     items: array<int, array{
     *         detail_id: int,
     *         produk_nama: string,
     *         kode_katalog: string,
     *         gudang_nama: string,
     *         satuan: string,
     *         jumlah: float,
     *         jumlah_diterima: float,
     *         sisa: float,
     *         qty_now: float|int|string
     *     }>
     * }>
     */
    public array $supplierBackorderPos = [];

    /**
     * Pending Beli Lewat (direct-from-supplier fulfillment) queue IDs linked to this purchase.
     *
     * @var array<int, int>
     */
    public array $beliLewatIds = [];

    /**
     * Display summary of linked Beli Lewat items for banner rendering.
     *
     * @var array<int, array{id: int, no_penjualan: string, pelanggan_nama: string, produk_nama: string, qty_label: string}>
     */
    public array $beliLewatSummaries = [];

    /**
     * @var array<int, array{
     *     produk_id: int|string|null,
     *     nama_produk?: string,
     *     kode_katalog?: string|null,
     *     gudang_id: int|string|null,
     *     jumlah: float|int|string|null,
     *     harga_beli_satuan: float|int|string|null,
     *     master_harga_beli?: float,
     *     subtotal: float|int|string,
     *     current_stock?: float,
     *     satuan?: string,
     *     satuan_value?: string,
     *     panjang_per_roll?: float|null
     * }>
     */
    public array $items = [];

    // Quick Product Search
    public string $quickSearchQuery = '';

    // Multi-Select Catalog Modal
    public bool $isCatalogModalOpen = false;

    public string $catalogSearchQuery = '';

    public ?int $catalogKategoriId = null;

    public ?int $catalogMerekId = null;

    public bool $catalogOnlySupplierProducts = false;

    public string $catalogStatusStok = '';

    public string $catalogViewTab = 'all'; // 'all' or 'selected'

    public int $catalogLimit = 50;

    /** @var array<int, int> */
    public array $catalogSelectedProductIds = [];

    // Lightbox Image Preview Modal
    public bool $isImageModalOpen = false;

    public ?int $imageModalProdukId = null;

    // Quick Add Supplier Modal
    public bool $isQuickSupplierModalOpen = false;

    public string $new_nama_supplier = '';

    public string $new_kontak_supplier = '';

    // Multifunctional Packaging / Unit Calculator Modal
    public bool $isCalculatorModalOpen = false;

    public ?int $activeItemIndex = null;

    public string $calcMode = 'kemasan'; // 'kemasan', 'dus_pvc', or 'roll'

    public float|int|string $packCount = 1;

    public float|int|string $packSize = 20;

    public string $packLabel = 'Kemasan';

    public float|int|string $pvcPanjang = 4.0;

    public float|int|string $rollCount = 1;

    public float|int|string $rollLength = 25;

    public string $calcTargetUnit = '';

    public string $calcProductName = '';

    // Backwards-compatible property for roll modal
    public bool $isRollModalOpen = false;

    // Smart Packaging Calculator Properties
    public ?string $calcItemName = null;

    public ?string $calcKemasanLabel = null;

    public ?float $calcIsiPerKemasan = null;

    public ?float $calcPanjangMeter = null;

    public ?string $calcSatuan = null;

    public ?float $calcJmlKemasan = null;

    public float|int|string|null $calcJmlEceran = null;

    /**
     * @return array<string, array<int, string>>
     */
    /**
     * Request-scoped cache of Produk models used by getItemPhysicalBadge() to prevent N+1 queries.
     *
     * @var array<int, Produk|null>
     */
    protected array $loadedItemProduks = [];

    protected function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer', 'exists:supplier,id'],
            'tanggal' => ['required', 'date'],
            'no_faktur_supplier' => ['nullable', 'string', 'max:100'],
            'no_surat_jalan' => ['nullable', 'string', 'max:100'],
            'no_kontainer' => ['nullable', 'string', 'max:100'],
            'no_polisi' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:received,ordered'],
            'status_pembayaran' => ['required', 'string', 'in:lunas,tempo,sebagian'],
            'tanggal_jatuh_tempo' => $this->status_pembayaran !== 'lunas' ? ['required', 'date'] : ['nullable', 'date'],
            'nominal_bayar_awal' => $this->status_pembayaran === 'sebagian' ? ['required', 'numeric', 'gt:0'] : ['nullable', 'numeric', 'min:0'],
            'metode_pembayaran_awal' => ['nullable', 'string', 'in:tunai,transfer,giro'],
            'keterangan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'integer', 'exists:produk,id'],
            'items.*.gudang_id' => ['required', 'integer', 'exists:gudang,id'],
            'items.*.jumlah' => ['required', 'numeric', 'gt:0'],
            'items.*.harga_beli_satuan' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'supplier_id.required' => 'Pilih supplier terlebih dahulu.',
            'supplier_id.exists' => 'Supplier tidak valid.',
            'tanggal.required' => 'Tanggal pembelian wajib diisi.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo (TOP) wajib diisi untuk pembayaran Tempo / DP.',
            'nominal_bayar_awal.required' => 'Nominal DP wajib diisi untuk status Bayar Sebagian.',
            'nominal_bayar_awal.gt' => 'Nominal DP harus lebih besar dari Rp 0. Pilih "Tempo" jika belum ada pembayaran awal.',
            'items.required' => 'Minimal harus ada satu baris barang.',
            'items.min' => 'Minimal harus ada satu baris barang.',
            'items.*.produk_id.required' => 'Pilih produk.',
            'items.*.gudang_id.required' => 'Pilih gudang tujuan.',
            'items.*.jumlah.required' => 'Jumlah barang wajib diisi.',
            'items.*.jumlah.gt' => 'Jumlah harus lebih besar dari 0.',
            'items.*.harga_beli_satuan.required' => 'Harga beli satuan wajib diisi.',
            'items.*.harga_beli_satuan.min' => 'Harga beli tidak boleh negatif.',
        ];
    }

    public function mount(): void
    {
        Gate::authorize('create', Pembelian::class);

        $this->tanggal = Carbon::now()->toDateString();
        $this->default_gudang_id = Gudang::first()?->id;

        $beliLewatParam = request()->query('beli_lewat');
        if (filled($beliLewatParam)) {
            $ids = collect(explode(',', (string) $beliLewatParam))
                ->map(fn (string $v): int => (int) trim($v))
                ->filter(fn (int $id): bool => $id > 0)
                ->unique()
                ->values()
                ->all();

            if (! empty($ids)) {
                $this->loadFromBeliLewat($ids);
            }
        }
    }

    /**
     * Pre-fill purchase form from pending Beli Lewat (direct-from-supplier) fulfillment queue items.
     *
     * @param  array<int, int>  $ids
     */
    protected function loadFromBeliLewat(array $ids): void
    {
        $records = PemenuhanBeliLewat::menunggu()
            ->with(['penjualan.pelanggan', 'produk', 'gudang', 'supplier'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $this->status = 'received';
        $this->items = [];
        $this->beliLewatIds = [];
        $this->beliLewatSummaries = [];

        $supplierIds = $records->pluck('supplier_id')->filter()->unique()->values();
        if ($supplierIds->isNotEmpty()) {
            $this->supplier_id = (int) $supplierIds->first();
            $this->updatedSupplierId();
        }

        $notaRefs = [];

        foreach ($records as $bl) {
            $produk = $bl->produk;
            if (! $produk) {
                continue;
            }

            $gudangId = (int) ($bl->gudang_id ?: $this->default_gudang_id);
            $qty = (float) $bl->qty_beli_lewat;
            $isPvcSheet = $this->isPvcSheetProduct($produk);
            $detectedLength = $isPvcSheet ? ($this->parseLengthFromProduct($produk) ?? 4.0) : null;
            $qtyLembar = ($isPvcSheet && $detectedLength > 0) ? round($qty / $detectedLength, 3) : null;
            $hargaBeli = (float) $produk->harga_beli;

            $this->items[] = [
                'produk_id' => $produk->id,
                'nama_produk' => $produk->nama,
                'kode_katalog' => $produk->kode_katalog,
                'gudang_id' => $gudangId,
                'qty_lembar' => $qtyLembar,
                'panjang_meter' => $detectedLength,
                'kemasan' => $produk->kemasan,
                'isi_per_kemasan' => $produk->isi_per_kemasan ? (float) $produk->isi_per_kemasan : null,
                'jumlah' => $qty,
                'harga_bruto' => $hargaBeli,
                'diskon_satuan' => 0.0,
                'harga_beli_satuan' => $hargaBeli,
                'master_harga_beli' => $hargaBeli,
                'subtotal' => round($qty * $hargaBeli, 2),
                'current_stock' => $this->getStockFor($produk->id, $gudangId),
                'satuan' => $produk->satuan?->label() ?? 'Unit',
                'satuan_value' => $produk->satuan?->value ?? '',
                'panjang_per_roll' => $produk->panjang_per_roll ? (float) $produk->panjang_per_roll : null,
            ];

            $this->beliLewatIds[] = $bl->id;
            $noPj = $bl->penjualan?->no_penjualan ?? '-';
            $pelangganNama = $bl->penjualan?->pelanggan?->nama ?? 'Umum';
            $notaRefs[$noPj] = "{$noPj} ({$pelangganNama})";

            $this->beliLewatSummaries[] = [
                'id' => $bl->id,
                'no_penjualan' => $noPj,
                'pelanggan_nama' => $pelangganNama,
                'produk_nama' => $produk->nama,
                'qty_label' => $bl->getSupplierBreakdownText(),
            ];
        }

        if (! empty($notaRefs)) {
            $this->keterangan = 'Pemenuhan Beli Lewat untuk Nota '.implode(', ', array_values($notaRefs));
        }

        $this->recalculateSubtotals();
    }

    public function detachBeliLewat(): void
    {
        $this->beliLewatIds = [];
        $this->beliLewatSummaries = [];
    }

    public function addItem(?int $produkId = null): void
    {
        $defaultGudang = $this->default_gudang_id ?? Gudang::first()?->id;

        $newItem = [
            'produk_id' => $produkId,
            'nama_produk' => '',
            'kode_katalog' => '',
            'gudang_id' => $defaultGudang,
            'qty_lembar' => null,
            'panjang_meter' => null,
            'kemasan' => null,
            'isi_per_kemasan' => null,
            'jumlah' => 1,
            'harga_bruto' => 0.0,
            'diskon_satuan' => 0.0,
            'harga_beli_satuan' => 0.0,
            'master_harga_beli' => 0.0,
            'subtotal' => 0.00,
            'current_stock' => 0.00,
            'satuan' => '',
            'satuan_value' => '',
            'panjang_per_roll' => null,
        ];

        if ($produkId) {
            $p = Produk::find($produkId);
            if ($p) {
                $isPvcSheet = $this->isPvcSheetProduct($p);
                $detectedLength = $isPvcSheet ? ($this->parseLengthFromProduct($p) ?? 4.0) : null;
                $initialLembar = $isPvcSheet ? 1.0 : null;
                $initialJumlah = $isPvcSheet ? round(1.0 * $detectedLength, 3) : 1.0;

                $newItem['nama_produk'] = $p->nama;
                $newItem['kode_katalog'] = $p->kode_katalog;
                $newItem['qty_lembar'] = $initialLembar;
                $newItem['panjang_meter'] = $detectedLength;
                $newItem['kemasan'] = $p->kemasan;
                $newItem['isi_per_kemasan'] = $p->isi_per_kemasan ? (float) $p->isi_per_kemasan : null;
                $newItem['jumlah'] = $initialJumlah;
                $newItem['harga_bruto'] = (float) $p->harga_beli;
                $newItem['harga_beli_satuan'] = (float) $p->harga_beli;
                $newItem['master_harga_beli'] = (float) $p->harga_beli;
                $newItem['subtotal'] = round($initialJumlah * (float) $p->harga_beli, 2);
                $newItem['satuan'] = $p->satuan?->label() ?? 'Unit';
                $newItem['satuan_value'] = $p->satuan?->value ?? '';
                $newItem['panjang_per_roll'] = $p->panjang_per_roll ? (float) $p->panjang_per_roll : null;
                $newItem['current_stock'] = $this->getStockFor($p->id, $defaultGudang);
            }
        }

        $this->items[] = $newItem;
    }

    public function duplicateItem(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $source = $this->items[$index];
        $cloned = $source;
        $this->items[] = $cloned;
        $this->recalculateSubtotals();

        $nama = $source['nama_produk'] ?? 'Barang';
        session()->flash('info_item', "Baris '{$nama}' berhasil diduplikasi.");
    }

    public function clearAllItems(): void
    {
        $this->items = [];
        $this->recalculateSubtotals();
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
        $this->recalculateSubtotals();
    }

    public function incrementQty(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $item = $this->items[$index];
        $satVal = $item['satuan_value'] ?? '';
        $kemVal = strtolower((string) ($item['kemasan'] ?? ''));
        $isRollRow = ($satVal === 'roll') || ($kemVal === 'roll') || (! empty($item['panjang_per_roll']) && (float) $item['panjang_per_roll'] > 0);
        $isPvcRow = ! $isRollRow && $satVal === 'meter' && ! empty($item['panjang_meter']) && (float) $item['panjang_meter'] > 0;

        if ($isPvcRow) {
            $newLembar = max(1.0, (float) ($item['qty_lembar'] ?? 0) + 1.0);
            $panjang = (float) $item['panjang_meter'];
            $this->items[$index]['qty_lembar'] = $newLembar;
            $this->items[$index]['jumlah'] = round($newLembar * $panjang, 3);
        } else {
            $this->items[$index]['jumlah'] = max(1.0, (float) ($item['jumlah'] ?? 0) + 1.0);
        }

        $this->recalculateSubtotals();
    }

    public function decrementQty(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $item = $this->items[$index];
        $satVal = $item['satuan_value'] ?? '';
        $kemVal = strtolower((string) ($item['kemasan'] ?? ''));
        $isRollRow = ($satVal === 'roll') || ($kemVal === 'roll') || (! empty($item['panjang_per_roll']) && (float) $item['panjang_per_roll'] > 0);
        $isPvcRow = ! $isRollRow && $satVal === 'meter' && ! empty($item['panjang_meter']) && (float) $item['panjang_meter'] > 0;

        if ($isPvcRow) {
            $currentLembar = (float) ($item['qty_lembar'] ?? 1);
            if ($currentLembar <= 1.0) {
                return;
            }
            $newLembar = max(1.0, $currentLembar - 1.0);
            $panjang = (float) $item['panjang_meter'];
            $this->items[$index]['qty_lembar'] = $newLembar;
            $this->items[$index]['jumlah'] = round($newLembar * $panjang, 3);
        } else {
            $currentQty = (float) ($item['jumlah'] ?? 1);
            if ($currentQty <= 1.0) {
                return;
            }
            $this->items[$index]['jumlah'] = max(1.0, $currentQty - 1.0);
        }

        $this->recalculateSubtotals();
    }

    public function getStockFor(int $produkId, ?int $gudangId): float
    {
        if ($produkId <= 0 || ! $gudangId) {
            return 0.0;
        }

        return (float) (Stok::where('produk_id', $produkId)->where('gudang_id', $gudangId)->value('jumlah') ?? 0.0);
    }

    public function setTempoDays(int $days): void
    {
        $baseDate = filled($this->tanggal) ? Carbon::parse($this->tanggal) : Carbon::now();
        $this->tanggal_jatuh_tempo = $baseDate->copy()->addDays($days)->toDateString();
    }

    public function setStatusPembayaran(string $value): void
    {
        if (! in_array($value, ['lunas', 'sebagian', 'tempo'], true)) {
            return;
        }

        $this->status_pembayaran = $value;
        $this->updatedStatusPembayaran($value);
    }

    public function updatedStatusPembayaran(string $value): void
    {
        if ($value === 'lunas') {
            $this->nominal_bayar_awal = '';
            $this->tanggal_jatuh_tempo = '';
            $this->resetErrorBag(['nominal_bayar_awal', 'tanggal_jatuh_tempo']);

            return;
        }

        if ($value === 'tempo') {
            $this->nominal_bayar_awal = '';
            $this->resetErrorBag('nominal_bayar_awal');
        }

        if (blank($this->tanggal_jatuh_tempo)) {
            $this->setTempoDays(14);
        }
    }

    public function setDpPercentage(int $percent): void
    {
        if ($percent <= 0 || $percent >= 100) {
            return;
        }

        $total = $this->total;
        if ($total <= 0) {
            return;
        }

        $this->nominal_bayar_awal = (string) round($total * ($percent / 100));
        $this->resetErrorBag('nominal_bayar_awal');
    }

    protected function isPvcSheetProduct(Produk $produk): bool
    {
        $nama = strtolower($produk->nama);
        if (str_contains($nama, 'gypsum') || str_contains($nama, 'papan') || str_contains($nama, 'semen') || str_contains($nama, 'hollow') || str_contains($nama, 'sekrup')) {
            return false;
        }

        if ($produk->satuan?->value === 'meter' && $produk->panjang_meter && (float) $produk->panjang_meter > 0) {
            return true;
        }

        $isPvc = str_contains($nama, 'pvc') || str_contains(strtolower($produk->kategori?->nama_kategori ?? ''), 'pvc');
        $isMeter = ($produk->satuan?->value === 'meter');

        return $isPvc && $isMeter;
    }

    protected function parseLengthFromProduct(Produk $produk): ?float
    {
        if ($produk->panjang_meter && (float) $produk->panjang_meter > 0) {
            return (float) $produk->panjang_meter;
        }

        $text = ($produk->ukuran ?? '').' '.$produk->nama.' '.($produk->kode_katalog ?? '');
        if (preg_match('/(\d+(?:\.\d+)?)\s*m\b/i', $text, $matches)) {
            $val = (float) $matches[1];
            if ($val >= 1 && $val <= 12) {
                return $val;
            }
        }

        return null;
    }

    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key && str_ends_with($key, '.produk_id')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $produkId = (int) $value;

            if ($produkId > 0) {
                $produk = Produk::find($produkId);
                if ($produk) {
                    $isPvcSheet = $this->isPvcSheetProduct($produk);
                    $detectedLength = $isPvcSheet ? ($this->parseLengthFromProduct($produk) ?? 4.0) : null;
                    $initialLembar = $isPvcSheet ? 1.0 : null;
                    $initialJumlah = $isPvcSheet ? round(1.0 * $detectedLength, 3) : 1.0;

                    $this->items[$index]['nama_produk'] = $produk->nama;
                    $this->items[$index]['kode_katalog'] = $produk->kode_katalog;
                    $this->items[$index]['panjang_meter'] = $detectedLength;
                    $this->items[$index]['kemasan'] = $produk->kemasan;
                    $this->items[$index]['isi_per_kemasan'] = $produk->isi_per_kemasan ? (float) $produk->isi_per_kemasan : null;
                    $this->items[$index]['qty_lembar'] = $initialLembar;
                    $this->items[$index]['jumlah'] = $initialJumlah;
                    $this->items[$index]['harga_bruto'] = (float) $produk->harga_beli;
                    $this->items[$index]['master_harga_beli'] = (float) $produk->harga_beli;
                    if (empty($this->items[$index]['harga_beli_satuan']) || (float) $this->items[$index]['harga_beli_satuan'] === 0.0) {
                        $this->items[$index]['harga_beli_satuan'] = (float) $produk->harga_beli;
                    }
                    $this->items[$index]['satuan'] = $produk->satuan?->label() ?? 'Unit';
                    $this->items[$index]['satuan_value'] = $produk->satuan?->value ?? '';
                    $this->items[$index]['panjang_per_roll'] = $produk->panjang_per_roll ? (float) $produk->panjang_per_roll : null;
                    $this->items[$index]['foto_url'] = $produk->foto_url;
                    $gudangId = (int) ($this->items[$index]['gudang_id'] ?? $this->default_gudang_id);
                    $this->items[$index]['current_stock'] = $this->getStockFor($produkId, $gudangId);
                }
            }
        } elseif ($key && str_ends_with($key, '.gudang_id')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $gudangId = (int) $value;
            $produkId = (int) ($this->items[$index]['produk_id'] ?? 0);

            if ($produkId > 0 && $gudangId > 0) {
                $this->items[$index]['current_stock'] = $this->getStockFor($produkId, $gudangId);
            }
        } elseif ($key && (str_ends_with($key, '.qty_lembar') || str_ends_with($key, '.panjang_meter'))) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $qtyLembar = filled($this->items[$index]['qty_lembar'] ?? null) ? (float) $this->items[$index]['qty_lembar'] : 0.0;
            $panjang = filled($this->items[$index]['panjang_meter'] ?? null) ? (float) $this->items[$index]['panjang_meter'] : 0.0;
            if ($qtyLembar > 0 && $panjang > 0) {
                $this->items[$index]['jumlah'] = round($qtyLembar * $panjang, 3);
            }
        } elseif ($key && str_ends_with($key, '.jumlah')) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $panjang = filled($this->items[$index]['panjang_meter'] ?? null) ? (float) $this->items[$index]['panjang_meter'] : 0.0;
            $jumlah = filled($this->items[$index]['jumlah'] ?? null) ? (float) $this->items[$index]['jumlah'] : 0.0;
            if ($panjang > 0 && $jumlah > 0) {
                $this->items[$index]['qty_lembar'] = round($jumlah / $panjang, 2);
            }
        } elseif ($key && (str_ends_with($key, '.harga_bruto') || str_ends_with($key, '.diskon_satuan'))) {
            $parts = explode('.', $key);
            $index = (int) $parts[0];
            $bruto = filled($this->items[$index]['harga_bruto'] ?? null) ? (float) $this->items[$index]['harga_bruto'] : 0.0;
            $diskon = filled($this->items[$index]['diskon_satuan'] ?? null) ? (float) $this->items[$index]['diskon_satuan'] : 0.0;
            if ($bruto > 0) {
                $this->items[$index]['harga_beli_satuan'] = max(0.0, round($bruto - $diskon, 2));
            }
        }

        $this->recalculateSubtotals();
    }

    public function applyDefaultGudangToAll(): void
    {
        if (! $this->default_gudang_id) {
            return;
        }

        foreach ($this->items as $index => $item) {
            $this->items[$index]['gudang_id'] = $this->default_gudang_id;
            $produkId = (int) ($item['produk_id'] ?? 0);
            if ($produkId > 0) {
                $this->items[$index]['current_stock'] = $this->getStockFor($produkId, $this->default_gudang_id);
            }
        }

        session()->flash('info_gudang', 'Gudang tujuan berhasil diterapkan ke seluruh baris barang.');
    }

    public function addQuickProduct(int $produkId): void
    {
        $produk = Produk::find($produkId);
        if ($produk) {
            $this->addProductToItems($produk, 1.0);
        }
        $this->quickSearchQuery = '';
    }

    public function addProductToItems(Produk $produk, float $qty = 1.0): void
    {
        $targetGudangId = (int) ($this->default_gudang_id ?: Gudang::first()?->id);

        // Check if item with same product and warehouse already exists in items
        foreach ($this->items as $idx => $item) {
            if ((int) ($item['produk_id'] ?? 0) === $produk->id && (int) ($item['gudang_id'] ?? 0) === $targetGudangId) {
                $existingQty = (float) ($item['jumlah'] ?? 0);
                $this->items[$idx]['jumlah'] = $existingQty + $qty;
                $this->recalculateSubtotals();
                session()->flash('info_item', "Kuantitas '{$produk->nama}' ditambahkan menjadi ".($existingQty + $qty));

                return;
            }
        }

        // If the first row is empty, fill it
        $targetIndex = null;
        foreach ($this->items as $idx => $item) {
            if (empty($item['produk_id'])) {
                $targetIndex = $idx;
                break;
            }
        }

        $isPvcSheet = $this->isPvcSheetProduct($produk);
        $detectedLength = $isPvcSheet ? ($this->parseLengthFromProduct($produk) ?? 4.0) : null;
        $initialLembar = $isPvcSheet ? 1.0 : null;
        $initialJumlah = $isPvcSheet ? round(1.0 * $detectedLength, 3) : $qty;

        $newItem = [
            'produk_id' => $produk->id,
            'nama_produk' => $produk->nama,
            'kode_katalog' => $produk->kode_katalog,
            'gudang_id' => $targetGudangId,
            'qty_lembar' => $initialLembar,
            'panjang_meter' => $detectedLength,
            'kemasan' => $produk->kemasan,
            'isi_per_kemasan' => $produk->isi_per_kemasan ? (float) $produk->isi_per_kemasan : null,
            'jumlah' => $initialJumlah,
            'harga_bruto' => (float) $produk->harga_beli,
            'diskon_satuan' => 0.0,
            'harga_beli_satuan' => (float) $produk->harga_beli,
            'master_harga_beli' => (float) $produk->harga_beli,
            'subtotal' => round($initialJumlah * (float) $produk->harga_beli, 2),
            'current_stock' => $this->getStockFor($produk->id, $targetGudangId),
            'satuan' => $produk->satuan?->label() ?? 'Unit',
            'satuan_value' => $produk->satuan?->value ?? '',
            'panjang_per_roll' => $produk->panjang_per_roll ? (float) $produk->panjang_per_roll : null,
            'foto_url' => $produk->foto_url,
        ];

        if ($targetIndex !== null) {
            $this->items[$targetIndex] = $newItem;
        } else {
            $this->items[] = $newItem;
        }

        $this->recalculateSubtotals();
    }

    public function updatedStatus(string $value): void
    {
        if ($value === 'ordered') {
            $this->status_pembayaran = 'tempo';
            if (empty($this->tanggal_jatuh_tempo)) {
                $this->tanggal_jatuh_tempo = Carbon::now()->addDays(14)->toDateString();
            }
            $this->nominal_bayar_awal = '';
            $this->no_surat_jalan = '';
            $this->no_faktur_supplier = '';
            $this->no_polisi = '';
            $this->no_kontainer = '';
        } else {
            $this->status_pembayaran = 'lunas';
        }
    }

    public function updatedCatalogSearchQuery(): void
    {
        $this->catalogLimit = 50;
    }

    public function updatedCatalogKategoriId(): void
    {
        $this->catalogLimit = 50;
    }

    public function updatedSupplierId(): void
    {
        $this->catalogOnlySupplierProducts = false;
        $this->loadSupplierBackorderPos();
    }

    public function loadSupplierBackorderPos(): void
    {
        $this->supplierBackorderPos = [];

        if (! $this->supplier_id) {
            return;
        }

        $pendingPos = Pembelian::with(['details.produk', 'details.gudang'])
            ->where('supplier_id', (int) $this->supplier_id)
            ->whereIn('status', [StatusPembelian::Ordered->value, StatusPembelian::Partial->value])
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($pendingPos as $po) {
            $poItems = [];
            foreach ($po->details as $detail) {
                $sisa = $detail->sisaBelumDiterima();
                if ($sisa <= 0.0001) {
                    continue;
                }

                $poItems[(int) $detail->id] = [
                    'detail_id' => (int) $detail->id,
                    'produk_nama' => (string) ($detail->produk?->nama ?? "Produk #{$detail->produk_id}"),
                    'kode_katalog' => (string) ($detail->produk?->kode_katalog ?? ''),
                    'gudang_nama' => (string) ($detail->gudang?->nama_gudang ?? '-'),
                    'satuan' => (string) ($detail->produk?->satuan?->label() ?? ''),
                    'jumlah' => (float) $detail->jumlah,
                    'jumlah_diterima' => (float) $detail->jumlah_diterima,
                    'sisa' => $sisa,
                    'qty_now' => 0,
                ];
            }

            if (! empty($poItems)) {
                $this->supplierBackorderPos[(int) $po->id] = [
                    'pembelian_id' => (int) $po->id,
                    'no_pembelian' => (string) $po->no_pembelian,
                    'tanggal' => $po->tanggal->format('d/m/Y'),
                    'status_label' => $po->status->label(),
                    'items' => $poItems,
                ];
            }
        }
    }

    public function fillCreateBackorderPo(int $poId): void
    {
        if (! isset($this->supplierBackorderPos[$poId])) {
            return;
        }

        foreach ($this->supplierBackorderPos[$poId]['items'] as $detailId => $item) {
            $this->supplierBackorderPos[$poId]['items'][$detailId]['qty_now'] = $item['sisa'];
        }
    }

    public function clearCreateBackorderPo(int $poId): void
    {
        if (! isset($this->supplierBackorderPos[$poId])) {
            return;
        }

        foreach ($this->supplierBackorderPos[$poId]['items'] as $detailId => $item) {
            $this->supplierBackorderPos[$poId]['items'][$detailId]['qty_now'] = 0;
        }
    }

    public function toggleCreateBackorderItem(int $poId, int $detailId): void
    {
        if (! isset($this->supplierBackorderPos[$poId]['items'][$detailId])) {
            return;
        }

        $current = (float) ($this->supplierBackorderPos[$poId]['items'][$detailId]['qty_now'] ?: 0);
        $sisa = (float) $this->supplierBackorderPos[$poId]['items'][$detailId]['sisa'];

        $this->supplierBackorderPos[$poId]['items'][$detailId]['qty_now'] = $current > 0 ? 0 : $sisa;
    }

    public function updatedCatalogMerekId(): void
    {
        $this->catalogOnlySupplierProducts = false;
        $this->catalogLimit = 50;
    }

    public function setCatalogMerek(?int $merekId): void
    {
        $this->catalogOnlySupplierProducts = false;
        $this->catalogMerekId = $merekId;
        $this->catalogLimit = 50;
    }

    public function setCatalogKategori(?int $kategoriId): void
    {
        $this->catalogKategoriId = $kategoriId;
        $this->catalogLimit = 50;
    }

    public function setCatalogViewTab(string $tab): void
    {
        $this->catalogViewTab = $tab;
    }

    public function loadMoreCatalog(): void
    {
        $this->catalogLimit += 50;
    }

    /**
     * Resolve product IDs from real purchase history AND brand IDs matching supplier name.
     *
     * @return array{purchased_ids: array<int, int>, merek_ids: array<int, int>, has_matches: bool}
     */
    protected function resolveSupplierCatalogMatches(): array
    {
        if (! $this->supplier_id) {
            return ['purchased_ids' => [], 'merek_ids' => [], 'has_matches' => false];
        }

        $supplier = Supplier::find($this->supplier_id);
        if (! $supplier) {
            return ['purchased_ids' => [], 'merek_ids' => [], 'has_matches' => false];
        }

        $purchasedIds = DetailPembelian::query()
            ->join('pembelian', 'pembelian.id', '=', 'detail_pembelian.pembelian_id')
            ->where('pembelian.supplier_id', $supplier->id)
            ->whereNull('pembelian.deleted_at')
            ->where('pembelian.status', '!=', StatusPembelian::Cancelled->value)
            ->distinct()
            ->pluck('detail_pembelian.produk_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $normalizedSupplier = strtolower(preg_replace('/[^a-z0-9\s]+/i', ' ', $supplier->nama_supplier) ?? '');
        $noiseWords = [
            'pt', 'cv', 'ud', 'pd', 'tb', 'fa', 'toko', 'pabrik', 'distributor', 'supplier',
            'abadi', 'jaya', 'makmur', 'prima', 'sejahtera', 'sentosa', 'utama', 'indo',
            'indonesia', 'group', 'mandiri', 'persada', 'perkasa', 'nusantara', 'karya',
            'sumber', 'mitra', 'berkah', 'sukses', 'global', 'trading', 'building',
            'material', 'gypsum', 'plafon', 'pvc', 'interior', 'bangunan', 'store', 'shop',
        ];

        $supplierTokens = array_values(array_filter(
            preg_split('/\s+/', trim($normalizedSupplier)) ?: [],
            fn (string $tok): bool => strlen($tok) >= 3 && ! in_array($tok, $noiseWords, true)
        ));

        $matchedMerekIds = Merek::query()
            ->select(['id', 'nama_merek'])
            ->get()
            ->filter(function (Merek $merek) use ($normalizedSupplier, $supplierTokens): bool {
                $brandLower = strtolower(trim($merek->nama_merek));
                if (strlen($brandLower) < 3) {
                    return false;
                }

                if (str_contains($normalizedSupplier, $brandLower)) {
                    return true;
                }

                foreach ($supplierTokens as $token) {
                    if ($token === $brandLower || (strlen($token) >= 4 && str_contains($brandLower, $token))) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();

        return [
            'purchased_ids' => $purchasedIds,
            'merek_ids' => $matchedMerekIds,
            'has_matches' => ! empty($purchasedIds) || ! empty($matchedMerekIds),
        ];
    }

    /**
     * @param  array{purchased_ids: array<int, int>, merek_ids: array<int, int>, has_matches: bool}  $matches
     */
    protected function applyCatalogSupplierFilter($query, array $matches): void
    {
        $purchasedIds = $matches['purchased_ids'];
        $merekIds = $matches['merek_ids'];

        if (empty($purchasedIds) && empty($merekIds)) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function ($sub) use ($purchasedIds, $merekIds) {
            if (! empty($purchasedIds)) {
                $sub->orWhereIn('produk.id', $purchasedIds);
            }
            if (! empty($merekIds)) {
                $sub->orWhereIn('produk.merek_id', $merekIds);
            }
        });
    }

    public function filterByCurrentSupplierBrands(): void
    {
        if (! $this->supplier_id) {
            return;
        }

        $this->catalogOnlySupplierProducts = ! $this->catalogOnlySupplierProducts;
        if ($this->catalogOnlySupplierProducts) {
            $this->catalogMerekId = null;
            $this->catalogViewTab = 'all';
        }
        $this->catalogLimit = 50;
    }

    public function openCatalogModal(): void
    {
        $this->catalogSearchQuery = '';
        $this->catalogKategoriId = null;
        $this->catalogMerekId = null;
        $this->catalogStatusStok = '';
        $this->catalogViewTab = 'all';
        $this->catalogLimit = 50;

        $matches = $this->resolveSupplierCatalogMatches();
        // Auto-activate only when supplier name matches a factory brand; for general distributors with partial history,
        // keep all products visible and let the user tap "Produk Supplier Ini (N)" anytime.
        $this->catalogOnlySupplierProducts = ! empty($matches['merek_ids']);

        $this->isCatalogModalOpen = true;
    }

    public function closeCatalogModal(): void
    {
        $this->isCatalogModalOpen = false;
        $this->catalogSelectedProductIds = [];
        $this->catalogViewTab = 'all';
    }

    // --- Lightbox Image Preview Modal Controls ---
    public function openImageModal(int $produkId): void
    {
        $this->imageModalProdukId = $produkId;
        $this->isImageModalOpen = true;
    }

    public function closeImageModal(): void
    {
        $this->isImageModalOpen = false;
        $this->imageModalProdukId = null;
    }

    #[Computed]
    public function imageModalProduk(): ?Produk
    {
        if (! $this->imageModalProdukId) {
            return null;
        }

        return Produk::with(['kategori', 'merek'])->find($this->imageModalProdukId);
    }

    public function toggleCatalogProduct(int $produkId): void
    {
        if (in_array($produkId, $this->catalogSelectedProductIds, true)) {
            $this->catalogSelectedProductIds = array_values(array_filter($this->catalogSelectedProductIds, fn ($id) => $id !== $produkId));
        } else {
            $this->catalogSelectedProductIds[] = $produkId;
        }
    }

    public function selectAllFoundCatalogProducts(): void
    {
        $query = Produk::query();
        if (filled(trim($this->catalogSearchQuery))) {
            $term = trim($this->catalogSearchQuery);
            $query->where(function ($q) use ($term) {
                $q->where('nama', 'like', "%{$term}%")
                    ->orWhere('kode_katalog', 'like', "%{$term}%");
            });
        }
        if ($this->catalogKategoriId) {
            $selectedKat = Kategori::with('children')->find($this->catalogKategoriId);
            $catIds = ($selectedKat && $selectedKat->children->isNotEmpty())
                ? $selectedKat->children->pluck('id')->push($selectedKat->id)
                : [$this->catalogKategoriId];
            $query->whereIn('kategori_id', $catIds);
        }
        if ($this->catalogOnlySupplierProducts && $this->supplier_id) {
            $this->applyCatalogSupplierFilter($query, $this->resolveSupplierCatalogMatches());
        } elseif ($this->catalogMerekId) {
            $query->where('merek_id', $this->catalogMerekId);
        }

        $this->applyCatalogStatusStokFilter($query);

        $foundIds = $query->limit(500)->pluck('id')->all();
        $this->catalogSelectedProductIds = array_values(array_unique(array_merge($this->catalogSelectedProductIds, $foundIds)));
    }

    protected function applyCatalogStatusStokFilter($query): void
    {
        if ($this->catalogStatusStok === 'kritis') {
            $query->whereRaw('COALESCE((SELECT SUM(jumlah) FROM stok WHERE stok.produk_id = produk.id), 0) <= produk.stok_minimum');
        } elseif ($this->catalogStatusStok === 'menipis') {
            $query->whereRaw('COALESCE((SELECT SUM(jumlah) FROM stok WHERE stok.produk_id = produk.id), 0) > 0 AND COALESCE((SELECT SUM(jumlah) FROM stok WHERE stok.produk_id = produk.id), 0) <= produk.stok_minimum');
        } elseif ($this->catalogStatusStok === 'habis') {
            $query->whereRaw('COALESCE((SELECT SUM(jumlah) FROM stok WHERE stok.produk_id = produk.id), 0) <= 0');
        } elseif ($this->catalogStatusStok === 'aman') {
            $query->whereRaw('COALESCE((SELECT SUM(jumlah) FROM stok WHERE stok.produk_id = produk.id), 0) > produk.stok_minimum');
        }
    }

    public function clearSelectedCatalogProducts(): void
    {
        $this->catalogSelectedProductIds = [];
    }

    public function addSelectedCatalogProducts(): void
    {
        if (empty($this->catalogSelectedProductIds)) {
            $this->closeCatalogModal();

            return;
        }

        $produks = Produk::whereIn('id', $this->catalogSelectedProductIds)->get();
        foreach ($produks as $produk) {
            $this->addProductToItems($produk, 1.0);
        }

        $this->closeCatalogModal();
    }

    public function openQuickSupplierModal(): void
    {
        $this->new_nama_supplier = '';
        $this->new_kontak_supplier = '';
        $this->isQuickSupplierModalOpen = true;
    }

    public function closeQuickSupplierModal(): void
    {
        $this->isQuickSupplierModalOpen = false;
        $this->new_nama_supplier = '';
        $this->new_kontak_supplier = '';
    }

    public function saveQuickSupplier(CreateSupplierAction $action): void
    {
        $this->validate([
            'new_nama_supplier' => ['required', 'string', 'max:255', 'unique:supplier,nama_supplier'],
            'new_kontak_supplier' => ['nullable', 'string', 'max:100'],
        ], [
            'new_nama_supplier.required' => 'Nama supplier wajib diisi.',
            'new_nama_supplier.unique' => 'Nama supplier sudah terdaftar.',
        ]);

        $supplier = $action->execute([
            'nama_supplier' => $this->new_nama_supplier,
            'kontak' => $this->new_kontak_supplier,
        ]);

        $this->supplier_id = $supplier->id;
        $this->closeQuickSupplierModal();
        session()->flash('message_supplier', "Supplier '{$supplier->nama_supplier}' berhasil ditambahkan dan dipilih.");
    }

    public function recalculateSubtotals(): void
    {
        foreach ($this->items as $index => $item) {
            $qty = (float) ($item['jumlah'] ?? 0);
            $price = (float) ($item['harga_beli_satuan'] ?? 0);
            $this->items[$index]['subtotal'] = round($qty * $price, 2);
        }
    }

    public function getTotalProperty(): float
    {
        $total = 0.0;
        foreach ($this->items as $item) {
            $qty = (float) ($item['jumlah'] ?? 0);
            $price = (float) ($item['harga_beli_satuan'] ?? 0);
            $total += round($qty * $price, 2);
        }

        return $total;
    }

    /**
     * @return array<string, float>
     */
    public function getPhysicalSummaryProperty(): array
    {
        $summary = [];
        foreach ($this->items as $item) {
            $qty = (float) ($item['jumlah'] ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $unit = ! empty($item['satuan']) ? $item['satuan'] : 'Unit';
            $summary[$unit] = ($summary[$unit] ?? 0.0) + $qty;
        }

        return $summary;
    }

    public function hasDuplicateRow(int $index): bool
    {
        if (! isset($this->items[$index])) {
            return false;
        }

        $currentProduk = $this->items[$index]['produk_id'] ?? null;
        $currentGudang = $this->items[$index]['gudang_id'] ?? null;

        if (! $currentProduk || ! $currentGudang) {
            return false;
        }

        foreach ($this->items as $idx => $item) {
            if ($idx !== $index && ($item['produk_id'] ?? null) == $currentProduk && ($item['gudang_id'] ?? null) == $currentGudang) {
                return true;
            }
        }

        return false;
    }

    public function openCalculator(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $this->activeItemIndex = $index;
        $item = $this->items[$index];
        $produkId = (int) ($item['produk_id'] ?? 0);
        $produk = $produkId > 0 ? Produk::find($produkId) : null;

        $this->calcProductName = $produk?->nama ?? ($item['nama_produk'] ?? 'Produk');
        $this->calcItemName = $this->calcProductName;
        $this->calcTargetUnit = $item['satuan'] ?? ($produk?->satuan->label() ?? 'Unit');
        $this->calcSatuan = $this->calcTargetUnit;
        $satuanVal = $item['satuan_value'] ?? ($produk?->satuan->value ?? '');

        $panjangMeter = filled($item['panjang_meter'] ?? null) ? (float) $item['panjang_meter'] : ($produk?->panjang_meter ? (float) $produk->panjang_meter : null);
        $isiPerKemasan = filled($item['isi_per_kemasan'] ?? null) ? (float) $item['isi_per_kemasan'] : ($produk?->isi_per_kemasan ? (float) $produk->isi_per_kemasan : null);
        $kemasanLabel = $item['kemasan'] ?? ($produk?->kemasan ?: 'Kemasan');

        $this->calcPanjangMeter = $panjangMeter;
        $this->calcIsiPerKemasan = $isiPerKemasan;
        $this->calcKemasanLabel = $kemasanLabel;

        $isRollProduct = ($satuanVal === 'roll') ||
            ($satuanVal === 'meter' && (
                ($produk?->panjang_per_roll && (float) $produk->panjang_per_roll > 0) ||
                (! empty($item['panjang_per_roll']) && (float) $item['panjang_per_roll'] > 0) ||
                strcasecmp((string) $kemasanLabel, 'roll') === 0 ||
                str_contains(strtolower($this->calcProductName), 'foil') ||
                str_contains(strtolower($this->calcProductName), 'lakban') ||
                str_contains(strtolower($this->calcProductName), 'kasa')
            ));

        $isDusPackProduct = ($satuanVal === 'dus' || $satuanVal === 'pack' || $satuanVal === 'box' || strcasecmp($satuanVal, (string) $kemasanLabel) === 0);

        if ($satuanVal === 'meter' && $panjangMeter && $panjangMeter > 0 && ! $isRollProduct) {
            $this->calcMode = 'dus_pvc';
            $this->packLabel = $kemasanLabel ?: 'Dus';
            $this->packSize = $isiPerKemasan ?: 15;
            $this->pvcPanjang = $panjangMeter;

            $currentLembar = filled($item['qty_lembar'] ?? null) ? (float) $item['qty_lembar'] : 0.0;
            if ($currentLembar > 0 && (float) $this->packSize > 0) {
                $this->calcJmlKemasan = (float) floor($currentLembar / (float) $this->packSize);
                $this->calcJmlEceran = (float) ($currentLembar - ($this->calcJmlKemasan * (float) $this->packSize));
                $this->packCount = max(1, (int) $this->calcJmlKemasan);
            } else {
                $this->calcJmlKemasan = 1.0;
                $this->calcJmlEceran = 0.0;
                $this->packCount = 1;
            }
        } elseif ($isRollProduct) {
            $this->calcMode = 'roll';
            $panjangRoll = (float) ($item['panjang_per_roll'] ?? ($produk?->panjang_per_roll ?: ($isiPerKemasan ?: 25)));
            $this->rollLength = $panjangRoll;
            $this->rollCount = 1;
            $this->calcPanjangMeter = null;
            $this->calcIsiPerKemasan = $panjangRoll;
            $this->calcKemasanLabel = 'Roll';

            $currentJumlah = (float) ($item['jumlah'] ?? 0);
            if ($currentJumlah > 0 && $panjangRoll > 0) {
                $this->calcJmlKemasan = (float) floor($currentJumlah / $panjangRoll);
                $this->calcJmlEceran = (float) fmod($currentJumlah, $panjangRoll);
                $this->rollCount = max(1, (int) $this->calcJmlKemasan);
            } else {
                $this->calcJmlKemasan = 1.0;
                $this->calcJmlEceran = 0.0;
                $this->rollCount = 1;
            }
        } elseif ($isDusPackProduct) {
            $this->calcMode = 'kemasan_dus';
            $this->packLabel = $kemasanLabel ?: 'Dus';
            $this->packSize = $isiPerKemasan ?: 100;
            $currentJumlah = (float) ($item['jumlah'] ?? 0);
            $this->calcJmlKemasan = $currentJumlah > 0 ? $currentJumlah : 1.0;
            $this->calcJmlEceran = 0.0;
            $this->packCount = $this->calcJmlKemasan;
        } else {
            $this->calcMode = 'kemasan';
            $this->packLabel = $kemasanLabel ?: 'Kemasan';
            $this->packSize = $isiPerKemasan ?: match ($satuanVal) {
                'batang' => 20,
                'lembar' => 10,
                'pcs' => 1000,
                default => 10,
            };
            $currentJumlah = (float) ($item['jumlah'] ?? 0);
            if ($currentJumlah > 0 && (float) $this->packSize > 0) {
                $this->calcJmlKemasan = (float) floor($currentJumlah / (float) $this->packSize);
                $this->calcJmlEceran = (float) fmod($currentJumlah, (float) $this->packSize);
                $this->packCount = max(1, (int) $this->calcJmlKemasan);
            } else {
                $this->calcJmlKemasan = 1.0;
                $this->calcJmlEceran = 0.0;
                $this->packCount = 1;
            }
        }

        $this->isCalculatorModalOpen = true;
        $this->isRollModalOpen = true;
    }

    public function updatedPackCount(mixed $value): void
    {
        $this->calcJmlKemasan = (float) $value;
        $this->calcJmlEceran = 0.0;
    }

    public function updatedPackSize(mixed $value): void
    {
        $this->calcIsiPerKemasan = (float) $value;
    }

    public function updatedRollCount(mixed $value): void
    {
        $this->calcJmlKemasan = (float) $value;
        $this->calcJmlEceran = 0.0;
    }

    public function updatedRollLength(mixed $value): void
    {
        $this->calcIsiPerKemasan = (float) $value;
    }

    public function updatedCalcJmlKemasan(mixed $value): void
    {
        $this->packCount = (float) $value;
        $this->rollCount = (float) $value;
    }

    public function updatedCalcJmlEceran(mixed $value): void
    {
        if (is_string($value)) {
            $this->calcJmlEceran = str_replace(',', '.', trim($value));
        }
    }

    #[Computed]
    public function computedPhysicalStock(): float
    {
        if ($this->activeItemIndex === null || ! isset($this->items[$this->activeItemIndex])) {
            return 0.0;
        }

        $jmlKemasan = (float) ($this->calcJmlKemasan ?: ($this->calcMode === 'roll' ? $this->rollCount : 0));
        $rawEceran = is_string($this->calcJmlEceran) ? str_replace(',', '.', $this->calcJmlEceran) : $this->calcJmlEceran;
        $jmlEceran = is_numeric($rawEceran) ? (float) $rawEceran : 0.0;
        $isiPerKemasan = (float) ($this->calcIsiPerKemasan ?: 0);
        $panjangMeter = (float) ($this->calcPanjangMeter ?: 0);
        $satuan = strtolower((string) ($this->calcSatuan ?? ''));
        $kemasan = strtolower((string) ($this->calcKemasanLabel ?? ''));

        // Case 0: Roll items with length in meters (e.g. Kasa Gypsum 90m, Bubble Foil 25m)
        if ($this->calcMode === 'roll' || strcasecmp($kemasan, 'roll') === 0 || str_contains($satuan, 'roll')) {
            $rollLen = (float) ($this->rollLength ?: ($isiPerKemasan ?: 25.0));

            return (float) (($jmlKemasan * $rollLen) + $jmlEceran);
        }

        // Case 1: Plafon PVC sold in meters (dus of sheets with length)
        if ($this->calcMode === 'dus_pvc' && str_contains($satuan, 'meter') && $panjangMeter > 0 && $isiPerKemasan > 0) {
            $fromKemasan = $jmlKemasan * $isiPerKemasan * $panjangMeter;
            $fromEceran = $jmlEceran * $panjangMeter; // loose sheets * length

            return (float) ($fromKemasan + $fromEceran);
        }

        // Case 2: Roll items with length in meters (fallback)
        if (str_contains($satuan, 'meter') && $panjangMeter > 0 && $isiPerKemasan <= 0) {
            return (float) (($jmlKemasan * $panjangMeter) + $jmlEceran);
        }

        // Case 3: Items whose system unit IS the packaging itself (e.g. Satuan = 'Dus', Kemasan = 'Dus', Isi = 100 pcs)
        $firstWordSatuan = strtolower(strtok($satuan, ' (/'));
        $firstWordKemasan = strtolower(strtok($kemasan, ' (/'));
        $isUnitSameAsKemasan = ($firstWordKemasan !== '' && (
            $firstWordSatuan === $firstWordKemasan
            || (str_contains($satuan, 'dus') && str_contains($kemasan, 'dus'))
            || (str_contains($satuan, 'box') && str_contains($kemasan, 'box'))
            || (str_contains($satuan, 'pack') && str_contains($kemasan, 'pack'))
        ));

        if ($isUnitSameAsKemasan && $isiPerKemasan > 0) {
            $fromKemasan = $jmlKemasan;
            $fromEceran = $jmlEceran / $isiPerKemasan;

            return round((float) ($fromKemasan + $fromEceran), 4);
        }

        // Case 4: Items with packaging capacity converting to smaller unit (Hollow: 5 ikat * 20 = 100 btg; Gypsum: 2 pallet * 80 = 160 lbr)
        if ($isiPerKemasan > 0) {
            return (float) (($jmlKemasan * $isiPerKemasan) + $jmlEceran);
        }

        // Case 5: Default arithmetic sum
        return (float) ($jmlKemasan + $jmlEceran);
    }

    public function applyCalculation(): void
    {
        if ($this->activeItemIndex === null || ! isset($this->items[$this->activeItemIndex])) {
            $this->closeCalculator();

            return;
        }

        $index = $this->activeItemIndex;

        $jmlKemasan = (float) ($this->calcJmlKemasan ?: 0);
        $rawEceran = is_string($this->calcJmlEceran) ? str_replace(',', '.', $this->calcJmlEceran) : $this->calcJmlEceran;
        $jmlEceran = is_numeric($rawEceran) ? (float) $rawEceran : 0.0;
        $isiPerKemasan = (float) ($this->calcIsiPerKemasan ?: 0);
        $panjangMeter = (float) ($this->calcPanjangMeter ?: 0);
        $satuan = strtolower((string) ($this->calcSatuan ?? ''));
        $kemasan = strtolower((string) ($this->calcKemasanLabel ?? ''));

        $totalQty = $this->computedPhysicalStock;

        // If Roll item:
        if ($this->calcMode === 'roll' || strcasecmp($kemasan, 'roll') === 0) {
            $this->items[$index]['jumlah'] = $totalQty;
            $this->items[$index]['qty_lembar'] = null;
            $this->items[$index]['panjang_meter'] = null;
        } elseif ($this->calcMode === 'dus_pvc' && str_contains($satuan, 'meter') && $panjangMeter > 0 && $isiPerKemasan > 0) {
            $totalLembar = (float) (($jmlKemasan * $isiPerKemasan) + $jmlEceran);
            $this->items[$index]['qty_lembar'] = $totalLembar;
            $this->items[$index]['panjang_meter'] = $panjangMeter;
            $this->items[$index]['jumlah'] = $totalQty;
        } else {
            $this->items[$index]['jumlah'] = $totalQty;
        }

        $this->recalculateSubtotals();
        $this->closeCalculator();
    }

    public function getItemPhysicalBadge(array $item): ?string
    {
        $produkId = (int) ($item['produk_id'] ?? 0);
        $jumlah = (float) ($item['jumlah'] ?? 0);
        if ($jumlah <= 0) {
            return null;
        }

        $panjangMeter = filled($item['panjang_meter'] ?? null) ? (float) $item['panjang_meter'] : null;
        $qtyLembar = filled($item['qty_lembar'] ?? null) ? (float) $item['qty_lembar'] : null;
        $kemasan = ! empty($item['kemasan']) ? (string) $item['kemasan'] : null;
        $isiPerKemasan = filled($item['isi_per_kemasan'] ?? null) ? (float) $item['isi_per_kemasan'] : null;
        $satuan = $item['satuan'] ?? '';
        $satuanVal = strtolower($item['satuan_value'] ?? $satuan);

        $resolveProduk = function (int $id): ?Produk {
            if (! array_key_exists($id, $this->loadedItemProduks)) {
                $this->loadedItemProduks[$id] = Produk::find($id);
            }

            return $this->loadedItemProduks[$id];
        };

        if ($produkId > 0 && ($panjangMeter === null && $isiPerKemasan === null)) {
            $p = $resolveProduk($produkId);
            if ($p) {
                $konv = $p->getKonversiFisik($jumlah);

                return $konv['has_conversion'] ? $konv['badge_text'] : null;
            }
        }

        $panjangRoll = filled($item['panjang_per_roll'] ?? null) ? (float) $item['panjang_per_roll'] : null;
        $isRollItem = (strcasecmp($kemasan ?? '', 'roll') === 0) || ($panjangRoll && $panjangRoll > 0);
        if ($isRollItem) {
            if ($produkId > 0) {
                $p = $resolveProduk($produkId);
                if ($p) {
                    $konv = $p->getKonversiFisik($jumlah);
                    if ($konv['has_conversion']) {
                        return $konv['badge_text'];
                    }
                }
            }
            $len = $panjangRoll ?: ($isiPerKemasan ?: 1.0);
            if ($len > 0) {
                $rollUtuh = (int) floor($jumlah / $len);
                $sisaMeter = (int) round($jumlah - ($rollUtuh * $len));
                if ($rollUtuh > 0) {
                    $detail = "{$rollUtuh} roll".($sisaMeter > 0 ? " {$sisaMeter}m" : ' pas');

                    return "± {$rollUtuh} roll ({$detail})";
                }

                return "± 0 roll ({$sisaMeter}m)";
            }
        }

        if ($panjangMeter && $panjangMeter > 0) {
            $lembar = $qtyLembar ?: round($jumlah / $panjangMeter, 2);
            if ($isiPerKemasan && $isiPerKemasan > 0) {
                $kemasanName = strtolower($kemasan ?: 'dus');
                $kemasanUtuh = (int) floor($lembar / $isiPerKemasan);
                $sisa = (int) ($lembar - ($kemasanUtuh * $isiPerKemasan));
                if ($kemasanUtuh > 0) {
                    $detail = "{$kemasanUtuh} {$kemasanName}".($sisa > 0 ? " {$sisa} lbr" : ' pas');

                    return "± {$lembar} lbr ({$detail})";
                }

                return "± {$lembar} lbr ({$sisa} lbr)";
            }

            return "± {$lembar} lbr ({$panjangMeter}m)";
        }

        if ($isiPerKemasan && $isiPerKemasan > 0) {
            $kemasanName = $kemasan ?: 'Kemasan';

            // Jika satuan pembelian adalah Dus / Pack / Box (kemasan dasar)
            if ($satuanVal === 'dus' || $satuanVal === 'pack' || $satuanVal === 'box' || strcasecmp($satuanVal, $kemasanName) === 0) {
                $totalPcs = round($jumlah * $isiPerKemasan, 0);

                return '± '.number_format($totalPcs, 0, ',', '.').' pcs (@ '.number_format($isiPerKemasan, 0, ',', '.').' pcs/'.strtolower($kemasanName).')';
            }

            // Jika satuan pembelian adalah eceran (Batang, Pcs, Lembar) yang dikemas per Dus / Ikat
            $jmlKemasan = round($jumlah / $isiPerKemasan, 1);

            return "± {$jmlKemasan} {$kemasanName} (@ ".number_format($isiPerKemasan, 0, ',', '.')." {$satuan})";
        }

        $panjangRoll = filled($item['panjang_per_roll'] ?? null) ? (float) $item['panjang_per_roll'] : null;
        if ($panjangRoll && $panjangRoll > 0) {
            $rolls = round($jumlah / $panjangRoll, 1);

            return "± {$rolls} roll (@ ".number_format($panjangRoll, 0, ',', '.').'m)';
        }

        return null;
    }

    public function closeCalculator(): void
    {
        $this->isCalculatorModalOpen = false;
        $this->isRollModalOpen = false;
        $this->activeItemIndex = null;
        $this->calcItemName = null;
        $this->calcKemasanLabel = null;
        $this->calcIsiPerKemasan = null;
        $this->calcPanjangMeter = null;
        $this->calcSatuan = null;
        $this->calcJmlKemasan = null;
        $this->calcJmlEceran = null;
    }

    public function openRollConverter(int $index): void
    {
        $this->openCalculator($index);
        $this->calcMode = 'roll';
    }

    public function applyRollConversion(): void
    {
        $this->applyCalculation();
    }

    public function closeRollConverter(): void
    {
        $this->closeCalculator();
    }

    public function save(CreatePembelianAction $action, ReceivePembelianAction $receiveAction): mixed
    {
        Gate::authorize('create', Pembelian::class);

        $this->validate();

        $totalNilai = $this->total;
        if ($this->status_pembayaran === 'sebagian' && $totalNilai > 0 && (float) $this->nominal_bayar_awal >= $totalNilai) {
            $this->addError('nominal_bayar_awal', 'Nominal DP sama dengan atau melebihi total faktur (Rp '.number_format($totalNilai, 0, ',', '.').'). Pilih status "Lunas" jika dibayar penuh.');

            return null;
        }

        $nominalBayarAwal = $this->status_pembayaran === 'sebagian' && filled($this->nominal_bayar_awal)
            ? (float) $this->nominal_bayar_awal
            : null;

        // Collect any checked backorder items from older POs of the same supplier (only when Langsung Terima)
        $backorderToReceive = [];
        $receivedBackorderNumbers = [];
        if ($this->status === 'received' && ! empty($this->supplierBackorderPos)) {
            foreach ($this->supplierBackorderPos as $poId => $poData) {
                $qtyMap = [];
                foreach ($poData['items'] as $detailId => $boItem) {
                    $qty = round((float) ($boItem['qty_now'] ?: 0), 3);
                    if ($qty > 0.0) {
                        $qtyMap[(int) $detailId] = $qty;
                    }
                }
                if (! empty($qtyMap)) {
                    $backorderToReceive[(int) $poId] = $qtyMap;
                    $receivedBackorderNumbers[] = $poData['no_pembelian'];
                }
            }
        }

        try {
            $pembelian = DB::transaction(function () use (
                $action,
                $receiveAction,
                $nominalBayarAwal,
                $backorderToReceive
            ): Pembelian {
                $created = $action->execute([
                    'supplier_id' => (int) $this->supplier_id,
                    'tanggal' => $this->tanggal,
                    'no_faktur_supplier' => $this->no_faktur_supplier,
                    'no_surat_jalan' => $this->no_surat_jalan,
                    'no_kontainer' => $this->no_kontainer,
                    'no_polisi' => $this->no_polisi,
                    'status' => $this->status,
                    'status_pembayaran' => $this->status_pembayaran,
                    'tanggal_jatuh_tempo' => $this->status_pembayaran === 'lunas' ? null : $this->tanggal_jatuh_tempo,
                    'nominal_bayar_awal' => $nominalBayarAwal,
                    'metode_pembayaran_awal' => $this->status_pembayaran === 'tempo' ? null : $this->metode_pembayaran_awal,
                    'keterangan' => $this->keterangan,
                    'items' => $this->items,
                    'update_master_harga_beli' => $this->update_master_harga_beli,
                ]);

                if (! empty($backorderToReceive)) {
                    $userId = (int) auth()->id();
                    foreach ($backorderToReceive as $oldPoId => $qtyMap) {
                        $oldPo = Pembelian::where('supplier_id', (int) $this->supplier_id)
                            ->findOrFail($oldPoId);

                        $receiveAction->execute(
                            pembelian: $oldPo,
                            userId: $userId,
                            tanggalDiterima: $this->tanggal,
                            noSuratJalan: filled($this->no_surat_jalan) ? $this->no_surat_jalan : null,
                            noFakturSupplier: filled($this->no_faktur_supplier) ? $this->no_faktur_supplier : null,
                            noPolisi: filled($this->no_polisi) ? $this->no_polisi : null,
                            updateMasterHargaBeli: $this->update_master_harga_beli,
                            receivedItems: $qtyMap,
                            catatan: "Diterima bersamaan (susulan) saat penerimaan langsung {$created->no_pembelian}"
                        );
                    }
                }

                if (! empty($this->beliLewatIds)) {
                    $pendingLinked = PemenuhanBeliLewat::whereIn('id', $this->beliLewatIds)
                        ->where('status', StatusBeliLewat::Menunggu->value)
                        ->lockForUpdate()
                        ->get();

                    foreach ($pendingLinked as $bl) {
                        if ($created->status === StatusPembelian::Received) {
                            $bl->update([
                                'status' => StatusBeliLewat::Terpenuhi,
                                'pembelian_id' => $created->id,
                                'supplier_id' => $created->supplier_id,
                                'fulfilled_by' => auth()->id(),
                                'fulfilled_at' => Carbon::now(),
                            ]);
                        } else {
                            $bl->update([
                                'pembelian_id' => $created->id,
                                'supplier_id' => $created->supplier_id,
                            ]);
                        }
                    }
                }

                return $created;
            });
        } catch (InvalidArgumentException $e) {
            $this->addError('supplier_id', $e->getMessage());

            return null;
        }

        $statusMsg = $pembelian->status === StatusPembelian::Received
            ? "Pembelian {$pembelian->no_pembelian} berhasil dicatat dan stok telah ditambahkan ke gudang."
            : "Surat Pesanan Pembelian (PO) {$pembelian->no_pembelian} berhasil dibuat. Stok akan bertambah saat barang diterima.";

        if (! empty($this->beliLewatIds)) {
            $countBl = count($this->beliLewatIds);
            $statusMsg .= $pembelian->status === StatusPembelian::Received
                ? " {$countBl} item antrean Beli Lewat otomatis ditandai Terpenuhi!"
                : " {$countBl} item antrean Beli Lewat telah ditautkan ke PO ini (otomatis terpenuhi saat barang diterima).";
        }

        if (! empty($receivedBackorderNumbers)) {
            $statusMsg .= ' Sisa barang susulan dari '.implode(', ', $receivedBackorderNumbers).' juga ikut masuk stok!';
        }

        session()->flash('message', $statusMsg);

        return redirect()->route('pembelian.show', $pembelian->id);
    }

    public function render(): View
    {
        Gate::authorize('create', Pembelian::class);

        $badgeProductIds = collect($this->items)
            ->filter(function (array $item): bool {
                $pid = (int) ($item['produk_id'] ?? 0);
                if ($pid <= 0 || (float) ($item['jumlah'] ?? 0) <= 0) {
                    return false;
                }
                $hasLen = filled($item['panjang_meter'] ?? null);
                $hasIsi = filled($item['isi_per_kemasan'] ?? null);
                $isRoll = strcasecmp((string) ($item['kemasan'] ?? ''), 'roll') === 0
                    || (filled($item['panjang_per_roll'] ?? null) && (float) $item['panjang_per_roll'] > 0);

                return (! $hasLen && ! $hasIsi) || $isRoll;
            })
            ->pluck('produk_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $this->loadedItemProduks = ! empty($badgeProductIds)
            ? Produk::whereIn('id', $badgeProductIds)->get()->keyBy('id')->all()
            : [];

        $quickSearchResults = filled($this->quickSearchQuery)
            ? Produk::with(['kategori', 'merek'])
                ->where(function ($q) {
                    $term = trim($this->quickSearchQuery);
                    $q->where('nama', 'like', "%{$term}%")
                        ->orWhere('kode_katalog', 'like', "%{$term}%");
                })
                ->take(8)
                ->get()
            : collect();

        $catalogTotalCount = 0;
        $catalogProducts = collect();
        $kategoris = collect();
        $rootKategoris = collect();
        $mereks = collect();
        $supplierCatalogCount = 0;
        $supplierPurchasedProductIds = [];

        if ($this->isCatalogModalOpen) {
            $supplierMatches = $this->resolveSupplierCatalogMatches();
            $supplierPurchasedProductIds = $supplierMatches['purchased_ids'];

            if ($this->supplier_id && $supplierMatches['has_matches']) {
                $supplierCountQuery = Produk::query();
                $this->applyCatalogSupplierFilter($supplierCountQuery, $supplierMatches);
                $supplierCatalogCount = $supplierCountQuery->count();
            }

            $catalogBaseQuery = Produk::with(['kategori', 'merek'])
                ->withSum('stok', 'jumlah')
                ->when(filled($this->catalogSearchQuery), function ($q) {
                    $term = trim($this->catalogSearchQuery);
                    $q->where(function ($sub) use ($term) {
                        $sub->where('nama', 'like', "%{$term}%")
                            ->orWhere('kode_katalog', 'like', "%{$term}%");
                    });
                })
                ->when($this->catalogKategoriId, function ($q) {
                    $selectedKat = Kategori::with('children')->find($this->catalogKategoriId);
                    $catIds = ($selectedKat && $selectedKat->children->isNotEmpty())
                        ? $selectedKat->children->pluck('id')->push($selectedKat->id)
                        : [$this->catalogKategoriId];
                    $q->whereIn('kategori_id', $catIds);
                });

            if ($this->catalogViewTab !== 'selected') {
                if ($this->catalogOnlySupplierProducts && $this->supplier_id) {
                    $this->applyCatalogSupplierFilter($catalogBaseQuery, $supplierMatches);
                } elseif ($this->catalogMerekId) {
                    $catalogBaseQuery->where('merek_id', $this->catalogMerekId);
                }
            }

            $this->applyCatalogStatusStokFilter($catalogBaseQuery);

            if ($this->catalogViewTab === 'selected') {
                $catalogBaseQuery->whereIn('id', $this->catalogSelectedProductIds);
            }

            $catalogTotalCount = (clone $catalogBaseQuery)->count();

            if ($this->catalogOnlySupplierProducts && ! empty($supplierPurchasedProductIds)) {
                $placeholders = implode(',', array_fill(0, count($supplierPurchasedProductIds), '?'));
                $catalogBaseQuery->orderByRaw("CASE WHEN produk.id IN ({$placeholders}) THEN 0 ELSE 1 END", $supplierPurchasedProductIds);
            }

            $catalogProducts = $catalogBaseQuery->orderBy('nama')->take($this->catalogLimit)->get();
            $kategoris = Kategori::orderBy('nama_kategori')->get();
            $rootKategoris = Kategori::root()->with('children')->orderBy('nama_kategori')->get();
            $mereks = Merek::whereHas('produks')->orderBy('nama_merek')->get();
        }

        return view('livewire.purchasing.pembelian-create', [
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'kategoris' => $kategoris,
            'rootKategoris' => $rootKategoris,
            'mereks' => $mereks,
            'quickSearchResults' => $quickSearchResults,
            'catalogProducts' => $catalogProducts,
            'catalogTotalCount' => $catalogTotalCount,
            'supplierCatalogCount' => $supplierCatalogCount,
            'supplierPurchasedProductIds' => $supplierPurchasedProductIds,
        ]);
    }
}
