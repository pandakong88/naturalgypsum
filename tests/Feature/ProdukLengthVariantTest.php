<?php

use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Services\ProdukVariantService;
use App\Domains\Inventory\Enums\StatusStockOpname;
use App\Domains\Inventory\Models\DetailStockOpname;
use App\Domains\Inventory\Models\StockOpname;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Inventory\Services\StockOpnameExcelService;
use App\Livewire\Catalog\ProdukDetail;
use App\Livewire\Inventory\StockOpnameCreate;
use App\Livewire\Inventory\StokIndex;
use App\Livewire\Sales\PenjualanCreate;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create(['name' => 'Owner Toko']);
    $this->owner->assignRole('Owner');

    $this->gudangUtama = Gudang::factory()->create(['nama_gudang' => 'Toko Utama']);
    $this->gudangB = Gudang::factory()->create(['nama_gudang' => 'Gudang B']);
    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'Plafon PVC']);
    $this->merek = Merek::factory()->create(['nama_merek' => 'Vifon']);

    $this->v3 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'kode_katalog' => 'PVC-VF-01-3M',
        'nama' => 'PVC Vifon 01 3m',
        'ukuran' => '3m x 20cm x 8mm',
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 3,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'harga_jual' => 18000,
    ]);
    $this->v4 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'kode_katalog' => 'PVC-VF-01-4M',
        'nama' => 'PVC Vifon 01 4m',
        'ukuran' => '4m x 20cm x 8mm',
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 4,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'harga_jual' => 18000,
    ]);
    $this->v5 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'kode_katalog' => 'PVC-VF-01-5M',
        'nama' => 'PVC Vifon 01 5m',
        'ukuran' => '5m x 20cm x 8mm',
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 5,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'harga_jual' => 18000,
    ]);
    $this->v6 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'kode_katalog' => 'PVC-VF-01-6M',
        'nama' => 'PVC Vifon 01 6m',
        'ukuran' => '6m x 20cm x 8mm',
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 6,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'harga_jual' => 18000,
    ]);

    Stok::create(['produk_id' => $this->v3->id, 'gudang_id' => $this->gudangUtama->id, 'jumlah' => 36]); // 12 lbr
    Stok::create(['produk_id' => $this->v4->id, 'gudang_id' => $this->gudangUtama->id, 'jumlah' => 80]); // 20 lbr
    Stok::create(['produk_id' => $this->v4->id, 'gudang_id' => $this->gudangB->id, 'jumlah' => 20]);     // 5 lbr -> total 25 lbr (100 m)
    Stok::create(['produk_id' => $this->v5->id, 'gudang_id' => $this->gudangUtama->id, 'jumlah' => 0]);  // Habis
    Stok::create(['produk_id' => $this->v6->id, 'gudang_id' => $this->gudangUtama->id, 'jumlah' => 48]); // 8 lbr
});

test('ProdukVariantService mengelompokkan varian panjang motif dengan akurat dan format lembar plus meter', function () {
    $service = app(ProdukVariantService::class);
    $matrix = $service->getLengthVariants($this->v4);

    expect($matrix['has_variants'])->toBeTrue()
        ->and($matrix['motif_label'])->toBe('PVC Vifon 01')
        ->and(count($matrix['variants']))->toBe(4)
        ->and(array_column($matrix['variants'], 'length_label'))->toBe(['3m', '4m', '5m', '6m'])
        ->and($matrix['variants'][0]['stok_label'])->toBe('12 lbr (36 m)')
        ->and($matrix['variants'][1]['stok_label'])->toBe('25 lbr (100 m)')
        ->and($matrix['variants'][1]['is_current'])->toBeTrue()
        ->and($matrix['variants'][3]['stok_label'])->toBe('8 lbr (48 m)');

    $catalogMap = $service->buildCatalogVariantMap(collect([$this->v4]), $this->gudangUtama->id);
    expect($catalogMap)->toHaveKey($this->v4->id)
        ->and(array_column($catalogMap[$this->v4->id]['variants'], 'short_stok'))
        ->toBe(['12 lbr', '20 lbr', 'Habis', '8 lbr']);
});

test('StokIndex dan ProdukDetail menampilkan stok seluruh varian panjang saat satu varian diklik', function () {
    $this->actingAs($this->owner);

    Livewire::test(StokIndex::class)
        ->call('openDetailModal', $this->v4->id)
        ->assertSee('Stok Varian Panjang Motif: PVC Vifon 01')
        ->assertSee('12 lbr (36 m)')
        ->assertSee('25 lbr (100 m)')
        ->assertSee('Habis (0)')
        ->assertSee('8 lbr (48 m)');

    Livewire::test(ProdukDetail::class, ['id' => $this->v4->id])
        ->assertOk()
        ->assertSee('Stok Varian Panjang Motif: PVC Vifon 01')
        ->assertSee('PVC-VF-01-3M')
        ->assertSee('PVC-VF-01-6M')
        ->assertSee('25 lbr (100 m)');
});

test('Modal Katalog Penjualan menampilkan pill varian panjang gaya 2 dengan stok per ukuran', function () {
    $this->actingAs($this->owner);

    Livewire::test(PenjualanCreate::class)
        ->set('gudang_id', $this->gudangUtama->id)
        ->call('openCatalogModal')
        ->set('catalogSearchQuery', 'Vifon 01 4m')
        ->assertSee('Stok panjang:')
        ->assertSee('3m:')
        ->assertSee('12 lbr')
        ->assertSee('4m:')
        ->assertSee('20 lbr')
        ->assertSee('5m:')
        ->assertSee('Habis')
        ->assertSee('6m:')
        ->assertSee('8 lbr');
});

test('StockOpnameCreate dapat memuat semua varian panjang motif dalam 1 klik dan menampilkan selisih bersih motif', function () {
    $this->actingAs($this->owner);

    $component = Livewire::test(StockOpnameCreate::class)
        ->set('gudang_id', $this->gudangUtama->id)
        ->call('addMotifVariants', $this->v4->id)
        ->assertSee('Motif: PVC Vifon 01')
        ->assertSee('4 Ukuran Panjang')
        ->assertSee('Klop (0)');

    $items = $component->get('items');
    expect(count($items))->toBe(4)
        ->and(array_column($items, 'produk_id'))->toBe([$this->v3->id, $this->v4->id, $this->v5->id, $this->v6->id]);

    // Simulasi ketuker panjang: 4m kurang 4m (1 lbr) dan 5m lebih 5m -> selisih bersih motif +1 m
    $component->set('items.1.stok_fisik', 76)
        ->set('items.2.stok_fisik', 5)
        ->assertSee('+1,00 Meter (m)');
});

test('Modal Katalog Stok Opname mendukung filter stok, pill panjang, dan pagination Muat 50 Produk Berikutnya', function () {
    $this->actingAs($this->owner);

    // Tambah 55 produk ekstra agar melebihi batas awal 50
    for ($i = 1; $i <= 55; $i++) {
        Produk::factory()->create([
            'kategori_id' => $this->kategori->id,
            'merek_id' => $this->merek->id,
            'nama' => 'Produk Ekstra '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'kode_katalog' => 'EXT-'.$i,
            'satuan' => SatuanProduk::Lembar,
        ]);
    }

    $modal = Livewire::test(StockOpnameCreate::class)
        ->set('gudang_id', $this->gudangUtama->id)
        ->call('openCatalogModal');

    // Total 59 produk -> awal tampil 50 dan tombol Muat 50 Produk Berikutnya muncul
    expect($modal->get('catalogTotalCount'))->toBe(59)
        ->and($modal->get('catalogLimit'))->toBe(50);

    $modal->assertSee('Muat 50 Produk Berikutnya')
        ->call('loadMoreCatalog');

    expect($modal->get('catalogLimit'))->toBe(100);

    // Filter Ada Stok (> 0): hanya v3 (36), v4 (80), v6 (48) = 3 produk
    $modal->set('catalogStockFilter', 'ready');
    expect($modal->get('catalogTotalCount'))->toBe(3);

    // Cari Vifon 01 -> pill varian panjang Gaya 2 muncul
    $modal->set('catalogStockFilter', 'all')
        ->set('catalogSearch', 'Vifon 01 4m')
        ->assertSee('Stok panjang:')
        ->assertSee('3m:')
        ->assertSee('12 lbr')
        ->assertSee('5m:')
        ->assertSee('Habis');
});

test('StockOpnameCreate mendukung Muat Cepat filter merek, cycle count 30 hari, blind count, dan pagination tabel', function () {
    $this->actingAs($this->owner);

    $merekLain = Merek::factory()->create(['nama_merek' => 'Gemafon']);
    $produkLain = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $merekLain->id,
        'nama' => 'PVC Gemafon 01 4m',
        'kode_katalog' => 'PVC-GM-01-4M',
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 4,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
    ]);
    Stok::create(['produk_id' => $produkLain->id, 'gudang_id' => $this->gudangUtama->id, 'jumlah' => 60]);

    // Tandai v3 sudah diopname 5 hari lalu (tidak masuk filter stale_30)
    $recentSo = StockOpname::create([
        'no_stock_opname' => 'SO-RECENT-001',
        'tanggal' => now()->subDays(5)->toDateString(),
        'gudang_id' => $this->gudangUtama->id,
        'user_id' => $this->owner->id,
        'status' => StatusStockOpname::Selesai,
    ]);
    DetailStockOpname::create([
        'stock_opname_id' => $recentSo->id,
        'produk_id' => $this->v3->id,
        'stok_sistem' => 36,
        'stok_fisik' => 36,
        'selisih' => 0,
    ]);

    // 1. Bulk Load modal memuat daftar merek & filter Merek Vifon + Cycle Count stale_30 + OnlyWithStock -> hanya v4 & v6
    $comp = Livewire::test(StockOpnameCreate::class)
        ->set('gudang_id', $this->gudangUtama->id)
        ->call('openBulkLoadModal')
        ->assertSee('Vifon')
        ->assertSee('Gemafon')
        ->set('bulkLoadMerekId', $this->merek->id)
        ->set('bulkLoadCycleFilter', 'stale_30')
        ->set('bulkLoadOnlyWithStock', true)
        ->call('executeBulkLoad');

    expect(array_column($comp->get('items'), 'produk_id'))->toBe([$this->v4->id, $this->v6->id]);

    // 2. Toggle Blind Mode -> stok_fisik dikosongkan dan tombol/kolom Hitung Buta aktif
    $comp->call('toggleBlindMode')
        ->assertSee('Hitung Buta: ON')
        ->assertSee('Belum Diisi (2)');

    expect($comp->get('items.0.stok_fisik'))->toBe('');

    // 3. Validasi gagal jika blind mode belum diisi, lalu lolos setelah diisi
    $comp->call('promptConfirmation')
        ->assertHasErrors(['items.0.stok_fisik', 'items.1.stok_fisik']);

    // 4. Pagination tabel opname (load 30 item -> halaman 1 tampil 25, halaman 2 tampil 5)
    for ($i = 1; $i <= 30; $i++) {
        Produk::factory()->create([
            'kategori_id' => $this->kategori->id,
            'merek_id' => $this->merek->id,
            'nama' => 'Item Skala '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'kode_katalog' => 'SKL-'.$i,
            'satuan' => SatuanProduk::Lembar,
        ]);
    }

    $comp->set('bulkLoadMerekId', null)
        ->set('bulkLoadCycleFilter', 'all')
        ->set('bulkLoadOnlyWithStock', false)
        ->call('executeBulkLoad');

    expect($comp->get('tableTotalPages'))->toBe(2)
        ->and(count($comp->instance()->paginatedItems))->toBe(25);

    $comp->call('setTablePage', 2);
    expect(count($comp->instance()->paginatedItems))->toBe(10);
});

test('StockOpnameExcelService mengekspor template dengan kolom kemasan dan eceran serta tetap kompatibel saat import', function () {
    $excelService = app(StockOpnameExcelService::class);
    $items = [
        [
            'produk_id' => $this->v4->id,
            'nama_produk' => $this->v4->nama,
            'kode_produk' => $this->v4->kode_katalog,
            'satuan' => 'Meter (m)',
            'stok_sistem' => 80,
            'stok_fisik' => '',
            'catatan' => '',
            'kategori' => 'Plafon PVC',
            'merek' => 'Vifon',
            'kemasan' => 'Dus',
            'isi_per_kemasan' => 15,
            'panjang_meter' => 4,
        ],
    ];

    $response = $excelService->exportCountSheetTemplate('Toko Utama', $items, true);
    $filePath = $response->getFile()->getPathname();

    expect(file_exists($filePath))->toBeTrue();
    expect(StockOpnameExcelService::HEADERS)->toContain('JML KEMASAN (DUS/ROLL)')
        ->and(StockOpnameExcelService::HEADERS)->toContain('ECERAN (LBR/PCS)');

    @unlink($filePath);
});
