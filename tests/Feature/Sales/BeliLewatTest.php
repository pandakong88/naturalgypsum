<?php

use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Enums\TipePelanggan;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Actions\CancelPembelianAction;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Sales\Actions\CancelPenjualanAction;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use App\Domains\Sales\Models\Penjualan;
use App\Livewire\Purchasing\PembelianCreate;
use App\Livewire\Purchasing\PembelianIndex;
use App\Livewire\Sales\PenjualanCreate;
use App\Livewire\Sales\PenjualanDetail;
use App\Models\User;
use App\Services\ThermalEscPosService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->kasir = User::factory()->create();
    $this->kasir->assignRole('Staff Penjualan');

    $this->gudangStaff = User::factory()->create();
    $this->gudangStaff->assignRole('Staff Gudang');

    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);
    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'Plafon PVC']);
    $this->supplier = Supplier::factory()->create(['nama_supplier' => 'PT Vifon Jaya']);
    $this->pelanggan = Pelanggan::factory()->create([
        'nama' => 'Pak Hendra Proyek',
        'tipe' => TipePelanggan::Pemborong,
        'limit_piutang' => 50000000,
    ]);

    $this->produk = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'nama' => 'Plafon PVC Vifon 01',
        'satuan' => SatuanProduk::Dus,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'harga_beli' => 700000,
        'harga_jual' => 850000,
        'harga_aplikator' => 820000,
    ]);

    // Stok awal di gudang hanya 3 dus
    app(StockService::class)->increase(
        produk: $this->produk,
        gudang: $this->gudang,
        qty: 3,
        jenis: JenisMutasiStok::PembelianMasuk,
        referensi: 'INIT-STOK',
        userId: $this->owner->id
    );
});

test('cashier can sell with Beli Lewat when stock is short, creating pending queue and printing breakdown on delivery note', function () {
    $this->actingAs($this->owner);

    // Pelanggan beli 5 dus (stok 3 dus -> kurang 2 dus Beli Lewat)
    $component = Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelanggan->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', now()->toDateString())
        ->set('tipe_pembayaran', 'tunai')
        ->set('pasca_simpan', 'lihat')
        ->set('items.0.produk_id', $this->produk->id)
        ->set('items.0.gudang_id', $this->gudang->id)
        ->set('items.0.jumlah', 5)
        ->call('save')
        ->assertSet('isShortageModalOpen', true)
        ->assertSet('shortageAlasan', 'ambil_langsung_supplier');

    expect($component->get('shortageWarnings.0.qty_dari_gudang'))->toBe(3.0)
        ->and($component->get('shortageWarnings.0.qty_beli_lewat'))->toBe(2.0);

    $component
        ->set('shortageSuppliers.0', (string) $this->supplier->id)
        ->set('shortageCatatanBeliLewat', 'Sopir mampir Vifon arah proyek')
        ->call('confirmShortageAndSave')
        ->assertHasNoErrors();

    $penjualan = Penjualan::with(['details.pemenuhanBeliLewat.supplier', 'pemenuhanBeliLewat'])->first();
    expect($penjualan)->not->toBeNull()
        ->and((float) $penjualan->details->first()->jumlah)->toBe(5.0);

    // Stok sementara menjadi -2 dus
    $currentStock = app(StockService::class)->getStock($this->produk, $this->gudang);
    expect($currentStock)->toBe(-2.0);

    // Record antrean Beli Lewat terbuat lengkap
    $beliLewat = PemenuhanBeliLewat::first();
    expect($beliLewat)->not->toBeNull()
        ->and($beliLewat->status)->toBe(StatusBeliLewat::Menunggu)
        ->and((float) $beliLewat->qty_total_jual)->toBe(5.0)
        ->and((float) $beliLewat->qty_dari_gudang)->toBe(3.0)
        ->and((float) $beliLewat->qty_beli_lewat)->toBe(2.0)
        ->and($beliLewat->supplier_id)->toBe($this->supplier->id)
        ->and($beliLewat->catatan)->toBe('Sopir mampir Vifon arah proyek');

    // Detail Penjualan menampilkan status Beli Lewat & tombol Catat Pembelian
    Livewire::test(PenjualanDetail::class, ['id' => $penjualan->id])
        ->assertSee('Beli Lewat')
        ->assertSee('PT Vifon Jaya')
        ->assertSee('Catat Pembelian');

    // Surat Jalan A4 & ESC/POS Thermal memuat rincian Muat Gudang vs Ambil Supplier
    $this->get(route('penjualan.print.surat-jalan', $penjualan))
        ->assertOk()
        ->assertSee('BELI LEWAT')
        ->assertSee('PT Vifon Jaya');

    $escPos = app(ThermalEscPosService::class)->buildSuratJalanReceipt($penjualan);
    expect($escPos)->toContain('[BELI LEWAT]')
        ->and($escPos)->toContain('PT Vifon Jaya');
});

test('admin can fulfill pending Beli Lewat from purchase queue via 1-click pre-fill and stock returns to zero', function () {
    $this->actingAs($this->owner);

    // Buat penjualan Beli Lewat 5 dus (stok 3 -> -2)
    Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelanggan->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', now()->toDateString())
        ->set('tipe_pembayaran', 'tunai')
        ->set('pasca_simpan', 'lihat')
        ->set('items.0.produk_id', $this->produk->id)
        ->set('items.0.gudang_id', $this->gudang->id)
        ->set('items.0.jumlah', 5)
        ->call('save')
        ->set('shortageSuppliers.0', (string) $this->supplier->id)
        ->call('confirmShortageAndSave');

    $beliLewat = PemenuhanBeliLewat::firstOrFail();

    // Muncul di antrean Daftar Pembelian
    Livewire::test(PembelianIndex::class)
        ->assertSee('Antrean Beli Lewat')
        ->assertSee('Plafon PVC Vifon 01')
        ->assertSee('PT Vifon Jaya');

    // Buka Form Tambah Pembelian dengan parameter ?beli_lewat={id}
    $purchaseForm = Livewire::withQueryParams(['beli_lewat' => (string) $beliLewat->id])
        ->test(PembelianCreate::class)
        ->assertSet('status', 'received')
        ->assertSet('supplier_id', $this->supplier->id)
        ->assertSet('beliLewatIds', [$beliLewat->id])
        ->assertSet('items.0.produk_id', $this->produk->id)
        ->assertSet('items.0.gudang_id', $this->gudang->id)
        ->assertSet('items.0.jumlah', 2.0)
        ->set('status_pembayaran', 'lunas')
        ->set('items.0.harga_beli_satuan', 710000)
        ->call('save')
        ->assertHasNoErrors();

    $pembelian = Pembelian::first();
    expect($pembelian)->not->toBeNull();

    // Stok gudang yang tadinya -2 otomatis kembali 0
    $currentStock = app(StockService::class)->getStock($this->produk, $this->gudang);
    expect($currentStock)->toBe(0.0);

    // Status Beli Lewat otomatis berubah jadi Terpenuhi & tertaut ke Pembelian
    $beliLewat->refresh();
    expect($beliLewat->status)->toBe(StatusBeliLewat::Terpenuhi)
        ->and($beliLewat->pembelian_id)->toBe($pembelian->id)
        ->and($beliLewat->fulfilled_by)->toBe($this->owner->id)
        ->and($beliLewat->fulfilled_at)->not->toBeNull();

    // Jika Pembelian tersebut dibatalkan, stok kembali -2 & antrean Beli Lewat otomatis dibuka lagi
    app(CancelPembelianAction::class)->execute($pembelian, 'Salah input supplier', $this->owner->id);

    expect(app(StockService::class)->getStock($this->produk, $this->gudang))->toBe(-2.0);
    $beliLewat->refresh();
    expect($beliLewat->status)->toBe(StatusBeliLewat::Menunggu)
        ->and($beliLewat->pembelian_id)->toBeNull();
});

test('cancelling a sale automatically cancels its pending Beli Lewat queue items', function () {
    $this->actingAs($this->owner);

    Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelanggan->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', now()->toDateString())
        ->set('tipe_pembayaran', 'tunai')
        ->set('pasca_simpan', 'lihat')
        ->set('items.0.produk_id', $this->produk->id)
        ->set('items.0.gudang_id', $this->gudang->id)
        ->set('items.0.jumlah', 5)
        ->call('save')
        ->call('confirmShortageAndSave');

    $penjualan = Penjualan::firstOrFail();
    $beliLewat = PemenuhanBeliLewat::firstOrFail();
    expect($beliLewat->status)->toBe(StatusBeliLewat::Menunggu);

    app(CancelPenjualanAction::class)->execute($penjualan, 'Pelanggan batal pesan', $this->owner->id);

    $beliLewat->refresh();
    expect($beliLewat->status)->toBe(StatusBeliLewat::Dibatalkan)
        ->and(app(StockService::class)->getStock($this->produk, $this->gudang))->toBe(3.0);
});

test('admin can manually dismiss pending Beli Lewat queue item while cashier without purchase permission is forbidden', function () {
    $this->actingAs($this->owner);

    Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelanggan->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', now()->toDateString())
        ->set('tipe_pembayaran', 'tunai')
        ->set('pasca_simpan', 'lihat')
        ->set('items.0.produk_id', $this->produk->id)
        ->set('items.0.gudang_id', $this->gudang->id)
        ->set('items.0.jumlah', 5)
        ->call('save')
        ->call('confirmShortageAndSave');

    $beliLewat = PemenuhanBeliLewat::firstOrFail();

    // Staff Penjualan tidak boleh akses daftar pembelian
    $this->actingAs($this->kasir);
    Livewire::test(PembelianIndex::class)
        ->assertForbidden();

    // Staff Gudang boleh lihat antrean Beli Lewat tapi tidak boleh menutup / membuat pembelian
    $this->actingAs($this->gudangStaff);
    Livewire::test(PembelianIndex::class)
        ->assertSee('Antrean Beli Lewat')
        ->call('dismissBeliLewat', $beliLewat->id)
        ->assertForbidden();

    // Owner/Admin boleh dismiss manual
    $this->actingAs($this->owner);
    Livewire::test(PembelianIndex::class)
        ->call('dismissBeliLewat', $beliLewat->id);

    expect($beliLewat->fresh()->status)->toBe(StatusBeliLewat::Dibatalkan);
});
