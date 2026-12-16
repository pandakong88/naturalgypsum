<?php

use App\Domains\Audit\Models\ActivityLog;
use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Enums\TipePelanggan;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Sales\Models\AturanDiskon;
use App\Domains\Sales\Services\DiscountCalculationService;
use App\Livewire\Sales\AturanDiskonIndex;
use App\Livewire\Sales\PenjualanCreate;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->kategoriPvc = Kategori::factory()->create(['nama_kategori' => 'Plafon PVC']);
    $this->kategoriGypsum = Kategori::factory()->create(['nama_kategori' => 'Papan Gypsum']);

    $this->produkPvc = Produk::factory()->create([
        'kategori_id' => $this->kategoriPvc->id,
        'nama' => 'Plafon PVC Vifon 4m',
        'satuan' => SatuanProduk::Meter,
        'harga_beli' => 20000,
        'harga_jual' => 30000,
        'harga_aplikator' => 28000,
        'harga_grosir' => 26000,
    ]);

    $this->pelangganPemborong = Pelanggan::factory()->create([
        'nama' => 'Pak Joko Tukang',
        'tipe' => TipePelanggan::Pemborong,
    ]);

    $this->pelangganUmum = Pelanggan::factory()->create([
        'nama' => 'Ibu Siti',
        'tipe' => TipePelanggan::Umum,
    ]);

    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);
});

test('user can view, create, edit, toggle, and delete discount rules via Livewire', function () {
    $this->actingAs($this->owner);

    // Create rule
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Diskon Pemborong Kategori PVC 5%')
        ->set('target_pelanggan', 'pemborong')
        ->set('target_produk', 'kategori')
        ->set('kategori_id', (string) $this->kategoriPvc->id)
        ->set('jenis_diskon', 'persentase')
        ->set('nilai_diskon', 5.0)
        ->set('min_kuantiti', 10)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('aturan_diskon', [
        'nama' => 'Diskon Pemborong Kategori PVC 5%',
        'target_pelanggan' => 'pemborong',
        'kategori_id' => $this->kategoriPvc->id,
        'jenis_diskon' => 'persentase',
        'nilai_diskon' => 5.00,
        'min_kuantiti' => 10.00,
        'is_active' => true,
    ]);

    $rule = AturanDiskon::first();

    // Toggle active
    Livewire::test(AturanDiskonIndex::class)
        ->call('toggleActive', $rule->id);

    expect($rule->fresh()->is_active)->toBeFalse();

    // Delete
    Livewire::test(AturanDiskonIndex::class)
        ->call('confirmDelete', $rule->id)
        ->call('delete');

    expect($rule->fresh()->trashed())->toBeTrue();
});

test('DiscountCalculationService calculates correct discount for target customer and category', function () {
    $service = new DiscountCalculationService;

    // Create active rule: 5% discount for Pemborong on PVC category with min qty 10
    AturanDiskon::create([
        'nama' => 'Promo Aplikator PVC 5%',
        'target_pelanggan' => 'pemborong',
        'target_produk' => 'kategori',
        'kategori_id' => $this->kategoriPvc->id,
        'jenis_diskon' => 'persentase',
        'nilai_diskon' => 5.0,
        'min_kuantiti' => 10,
        'is_active' => true,
    ]);

    // Scenario 1: Pemborong buying 15 meters PVC -> eligible!
    // Base price for Pemborong is harga_aplikator = 28.000. 5% of 28.000 = 1.400 discount per unit.
    $res1 = $service->calculate($this->produkPvc, $this->pelangganPemborong, 15);
    expect($res1['has_discount'])->toBeTrue()
        ->and($res1['diskon_per_unit'])->toBe(1400.0)
        ->and($res1['harga_setelah_diskon'])->toBe(26600.0);

    // Scenario 2: Pemborong buying 5 meters (less than min qty 10) -> not eligible
    $res2 = $service->calculate($this->produkPvc, $this->pelangganPemborong, 5);
    expect($res2['has_discount'])->toBeFalse()
        ->and($res2['diskon_per_unit'])->toBe(0.0);

    // Scenario 3: Umum customer buying 20 meters -> not eligible (rule is for pemborong)
    $res3 = $service->calculate($this->produkPvc, $this->pelangganUmum, 20);
    expect($res3['has_discount'])->toBeFalse();
});

test('PenjualanCreate automatically applies tier price and discount rule on item selection', function () {
    $this->actingAs($this->owner);

    // Create 10% discount rule for Pemborong on all PVC
    AturanDiskon::create([
        'nama' => 'Diskon Akbar Aplikator 10%',
        'target_pelanggan' => 'pemborong',
        'target_produk' => 'kategori',
        'kategori_id' => $this->kategoriPvc->id,
        'jenis_diskon' => 'persentase',
        'nilai_diskon' => 10.0,
        'min_kuantiti' => 0,
        'is_active' => true,
    ]);

    $component = Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelangganPemborong->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('items.0.produk_id', (string) $this->produkPvc->id)
        ->set('items.0.jumlah', 10);

    // Verify auto price and auto discount:
    // Base price for Pemborong: 28.000
    // Discount 10% of 28.000 = 2.800 per unit -> Subtotal per unit: 25.200 -> Total 10 unit = 252.000
    $component->assertSet('items.0.harga_satuan', 28000.0)
        ->assertSet('items.0.jenis_diskon', 'persentase')
        ->assertSet('items.0.nilai_diskon', 10.0)
        ->assertSet('items.0.subtotal', 252000.0);
});

test('nominal round discount and multi-product discount work via Livewire and calculation service', function () {
    $this->actingAs($this->owner);

    $produkGypsum = Produk::factory()->create([
        'kategori_id' => $this->kategoriGypsum->id,
        'nama' => 'Papan Gypsum Jayaboard 9mm',
        'satuan' => SatuanProduk::Lembar,
        'harga_jual' => 85000,
        'harga_aplikator' => 80000,
    ]);

    // Create rule with nominal Rp 10.000 and multiple specific products
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Promo Potongan Rp 10.000 Produk Tertentu')
        ->set('target_pelanggan', 'semua')
        ->set('target_produk', 'spesifik')
        ->call('addSelectedProduk', $this->produkPvc->id)
        ->call('addSelectedProduk', $produkGypsum->id)
        ->set('jenis_diskon', 'nominal')
        ->set('nilai_diskon', 10000)
        ->set('min_kuantiti', 1)
        ->call('save')
        ->assertHasNoErrors();

    $rule = AturanDiskon::where('nama', 'Promo Potongan Rp 10.000 Produk Tertentu')->first();
    expect($rule)->not->toBeNull()
        ->and($rule->produks->pluck('id')->all())->toContain($this->produkPvc->id, $produkGypsum->id);

    // Test service applies nominal discount to both products
    $service = new DiscountCalculationService;

    $res1 = $service->calculate($this->produkPvc, $this->pelangganUmum, 2);
    expect($res1['has_discount'])->toBeTrue()
        ->and($res1['diskon_per_unit'])->toBe(10000.0)
        ->and($res1['harga_setelah_diskon'])->toBe(20000.0); // 30.000 - 10.000 = 20.000

    $res2 = $service->calculate($produkGypsum, $this->pelangganUmum, 1);
    expect($res2['has_discount'])->toBeTrue()
        ->and($res2['diskon_per_unit'])->toBe(10000.0)
        ->and($res2['harga_setelah_diskon'])->toBe(75000.0); // 85.000 - 10.000 = 75.000
});

test('rule with target_pelanggan umum applies only to retail customers', function () {
    $this->actingAs($this->owner);

    // Create rule targeted specifically to Umum (retail)
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Promo Khusus Retail Umum 2rb')
        ->set('target_pelanggan', 'umum')
        ->set('target_produk', 'semua')
        ->set('jenis_diskon', 'nominal')
        ->set('nilai_diskon', 2000)
        ->set('min_kuantiti', 1)
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('aturan_diskon', [
        'nama' => 'Promo Khusus Retail Umum 2rb',
        'target_pelanggan' => 'umum',
    ]);

    $service = new DiscountCalculationService;

    // Pelanggan Umum -> Eligible!
    $resUmum = $service->calculate($this->produkPvc, $this->pelangganUmum, 1);
    expect($resUmum['has_discount'])->toBeTrue()
        ->and($resUmum['diskon_per_unit'])->toBe(2000.0);

    // Pelanggan Pemborong -> Not Eligible!
    $resPemborong = $service->calculate($this->produkPvc, $this->pelangganPemborong, 1);
    expect($resPemborong['has_discount'])->toBeFalse();
});

test('validation prevents percentage discount greater than 100', function () {
    $this->actingAs($this->owner);

    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Diskon Halu 150%')
        ->set('target_pelanggan', 'semua')
        ->set('target_produk', 'semua')
        ->set('jenis_diskon', 'persentase')
        ->set('nilai_diskon', 150)
        ->set('min_kuantiti', 0)
        ->call('save')
        ->assertHasErrors(['nilai_diskon']);
});

test('all discount rule actions log to ActivityLog (create, update, toggle, delete, restore, forceDelete)', function () {
    $this->actingAs($this->owner);

    // 1. Create
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Promo Audit Test 10%')
        ->set('target_pelanggan', 'semua')
        ->set('target_produk', 'semua')
        ->set('jenis_diskon', 'persentase')
        ->set('nilai_diskon', 10)
        ->set('priority', 5)
        ->call('save')
        ->assertHasNoErrors();

    $rule = AturanDiskon::where('nama', 'Promo Audit Test 10%')->first();
    expect($rule)->not->toBeNull();

    $createLog = ActivityLog::where('action', 'create')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->first();
    expect($createLog)->not->toBeNull()
        ->and($createLog->description)->toContain('Promo Audit Test 10%');

    // 2. Update
    Livewire::test(AturanDiskonIndex::class)
        ->call('openEditModal', $rule->id)
        ->set('nama', 'Promo Audit Test Updated 15%')
        ->set('nilai_diskon', 15)
        ->call('save')
        ->assertHasNoErrors();

    $updateLog = ActivityLog::where('action', 'update')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->latest('id')
        ->first();
    expect($updateLog)->not->toBeNull()
        ->and($updateLog->description)->toContain('Promo Audit Test Updated 15%');

    // 3. Toggle Active
    Livewire::test(AturanDiskonIndex::class)
        ->call('toggleActive', $rule->id);

    $toggleLog = ActivityLog::where('action', 'update')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->latest('id')
        ->first();
    expect($toggleLog)->not->toBeNull()
        ->and($toggleLog->description)->toContain('menonaktifkan');

    // 4. Soft Delete
    Livewire::test(AturanDiskonIndex::class)
        ->call('confirmDelete', $rule->id)
        ->call('delete');

    expect($rule->fresh()->trashed())->toBeTrue();

    $deleteLog = ActivityLog::where('action', 'delete')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->first();
    expect($deleteLog)->not->toBeNull()
        ->and($deleteLog->description)->toContain('Promo Audit Test Updated 15%');

    // 5. Restore
    Livewire::test(AturanDiskonIndex::class)
        ->set('showTrashed', true)
        ->call('confirmRestore', $rule->id)
        ->call('restore');

    expect($rule->fresh()->trashed())->toBeFalse();

    $restoreLog = ActivityLog::where('action', 'restore')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->first();
    expect($restoreLog)->not->toBeNull()
        ->and($restoreLog->description)->toContain('Memulihkan');

    // 6. Force Delete
    // Soft delete again first
    $rule->delete();
    expect($rule->fresh()->trashed())->toBeTrue();

    Livewire::test(AturanDiskonIndex::class)
        ->set('showTrashed', true)
        ->call('confirmForceDelete', $rule->id)
        ->call('forceDelete');

    expect(AturanDiskon::withTrashed()->find($rule->id))->toBeNull();

    $forceDeleteLog = ActivityLog::where('action', 'force_delete')
        ->where('subject_type', AturanDiskon::class)
        ->where('subject_id', $rule->id)
        ->first();
    expect($forceDeleteLog)->not->toBeNull()
        ->and($forceDeleteLog->description)->toContain('Menghapus permanen');
});

test('switch on/off discount rule displays confirmation modal alert before toggling', function () {
    $this->actingAs($this->owner);

    $rule = AturanDiskon::create([
        'nama' => 'Promo Konfirmasi Alert Switch',
        'target_pelanggan' => 'semua',
        'target_produk' => 'semua',
        'jenis_diskon' => 'persentase',
        'nilai_diskon' => 5,
        'is_active' => true,
    ]);

    $test = Livewire::test(AturanDiskonIndex::class)
        // Click switch triggers confirmation alert modal
        ->call('confirmToggleActive', $rule->id)
        ->assertSet('isToggleModalOpen', true)
        ->assertSet('aturanToToggleId', $rule->id)
        ->assertSet('aturanToToggleName', 'Promo Konfirmasi Alert Switch')
        ->assertSet('aturanToToggleTargetActive', false)
        ->assertSee('Nonaktifkan Aturan Diskon')
        ->assertSee('Apakah Anda yakin ingin');

    // Rule is still active because user hasn't confirmed yet
    expect($rule->fresh()->is_active)->toBeTrue();

    // User confirms toggle in modal
    $test->call('toggleActive')
        ->assertSet('isToggleModalOpen', false);

    expect($rule->fresh()->is_active)->toBeFalse();

    // Now test turning it back on via modal
    $test->call('confirmToggleActive', $rule->id)
        ->assertSet('isToggleModalOpen', true)
        ->assertSet('aturanToToggleTargetActive', true)
        ->assertSee('Aktifkan Aturan Diskon')
        ->call('toggleActive')
        ->assertSet('isToggleModalOpen', false);

    expect($rule->fresh()->is_active)->toBeTrue();
});

test('packaging rule with harga_khusus applies unit box price to all qty when hanya_kelipatan_kemasan is false', function () {
    $produkList = Produk::factory()->create([
        'kategori_id' => $this->kategoriPvc->id,
        'nama' => 'List PVC 4m',
        'satuan' => SatuanProduk::Batang,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 10,
        'harga_jual' => 25000,
    ]);

    AturanDiskon::create([
        'nama' => 'Harga Dus List PVC Rp 22rb/btg',
        'target_pelanggan' => 'semua',
        'target_produk' => 'spesifik',
        'produk_id' => $produkList->id,
        'jenis_diskon' => 'harga_khusus',
        'nilai_diskon' => 22000,
        'min_kuantiti' => 1,
        'satuan_min_qty' => 'kemasan',
        'hanya_kelipatan_kemasan' => false,
        'is_active' => true,
    ]);

    $service = new DiscountCalculationService;

    // 5 batang (< 1 dus) -> normal retail price
    $res5 = $service->calculate($produkList, $this->pelangganUmum, 5);
    expect($res5['has_discount'])->toBeFalse()
        ->and($res5['subtotal'])->toBe(125000.0);

    // 10 batang (1 dus pas) -> 10 * 22.000 = 220.000 (discount 30.000)
    $res10 = $service->calculate($produkList, $this->pelangganUmum, 10);
    expect($res10['has_discount'])->toBeTrue()
        ->and($res10['total_diskon'])->toBe(30000.0)
        ->and($res10['subtotal'])->toBe(220000.0);

    // 13 batang (1 dus + 3 ecer) -> all 13 get 22.000/btg = 286.000 (discount 39.000)
    $res13 = $service->calculate($produkList, $this->pelangganUmum, 13);
    expect($res13['has_discount'])->toBeTrue()
        ->and($res13['total_diskon'])->toBe(39000.0)
        ->and($res13['subtotal'])->toBe(286000.0)
        ->and($res13['is_partial_packaging'])->toBeFalse();
});

test('packaging rule with harga_kemasan and hanya_kelipatan_kemasan only discounts whole boxes while keeping loose items at retail price', function () {
    $produkBoardpanel = Produk::factory()->create([
        'kategori_id' => $this->kategoriPvc->id,
        'nama' => 'Boardpanel Vifon 30cm',
        'satuan' => SatuanProduk::Lembar,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 8,
        'harga_jual' => 130000, // 1 dus ecer = 1.040.000
    ]);

    AturanDiskon::create([
        'nama' => 'Harga Per Dus Boardpanel Rp 960rb',
        'target_pelanggan' => 'umum',
        'target_produk' => 'spesifik',
        'produk_id' => $produkBoardpanel->id,
        'jenis_diskon' => 'harga_kemasan',
        'nilai_diskon' => 960000, // hemat 80.000 / dus
        'min_kuantiti' => 1,
        'satuan_min_qty' => 'kemasan',
        'hanya_kelipatan_kemasan' => true,
        'is_active' => true,
    ]);

    $service = new DiscountCalculationService;

    // 7 lembar (< 1 dus) -> retail
    $res7 = $service->calculate($produkBoardpanel, $this->pelangganUmum, 7);
    expect($res7['has_discount'])->toBeFalse()
        ->and($res7['subtotal'])->toBe(910000.0);

    // 8 lembar (1 dus pas) -> 960.000
    $res8 = $service->calculate($produkBoardpanel, $this->pelangganUmum, 8);
    expect($res8['has_discount'])->toBeTrue()
        ->and($res8['total_diskon'])->toBe(80000.0)
        ->and($res8['subtotal'])->toBe(960000.0)
        ->and($res8['is_partial_packaging'])->toBeFalse();

    // 11 lembar (1 dus utuh + 3 ecer) -> 960.000 + (3 * 130.000) = 1.350.000 (discount 80.000)
    $res11 = $service->calculate($produkBoardpanel, $this->pelangganUmum, 11);
    expect($res11['has_discount'])->toBeTrue()
        ->and($res11['total_diskon'])->toBe(80000.0)
        ->and($res11['subtotal'])->toBe(1350000.0)
        ->and($res11['is_partial_packaging'])->toBeTrue()
        ->and($res11['eligible_qty'])->toBe(8.0)
        ->and($res11['sisa_eceran_qty'])->toBe(3.0);

    // 16 lembar (2 dus utuh) -> 1.920.000 (discount 160.000)
    $res16 = $service->calculate($produkBoardpanel, $this->pelangganUmum, 16);
    expect($res16['has_discount'])->toBeTrue()
        ->and($res16['total_diskon'])->toBe(160000.0)
        ->and($res16['subtotal'])->toBe(1920000.0);
});

test('PenjualanCreate automatically applies and removes PVC per-dus packaging price based on meter quantity', function () {
    $this->actingAs($this->owner);

    $this->produkPvc->update([
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 15,
        'panjang_meter' => 4.0, // 1 dus = 60 meter
        'harga_jual' => 15000,  // 60m ecer = 900.000
    ]);

    AturanDiskon::create([
        'nama' => 'Harga Dus PVC 4m Rp 810rb',
        'target_pelanggan' => 'umum',
        'target_produk' => 'spesifik',
        'produk_id' => $this->produkPvc->id,
        'jenis_diskon' => 'harga_kemasan',
        'nilai_diskon' => 810000, // hemat 90.000 per dus
        'min_kuantiti' => 1,
        'satuan_min_qty' => 'kemasan',
        'hanya_kelipatan_kemasan' => true,
        'is_active' => true,
    ]);

    $component = Livewire::test(PenjualanCreate::class)
        ->set('pelanggan_id', $this->pelangganUmum->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('items.0.produk_id', (string) $this->produkPvc->id)
        ->set('items.0.jumlah', 60); // 1 dus pas

    $component->assertSet('items.0.harga_satuan', 15000.0)
        ->assertSet('items.0.jenis_diskon', 'nominal')
        ->assertSet('items.0.nilai_diskon', 90000.0)
        ->assertSet('items.0.subtotal', 810000.0);

    // Kurangi jadi 30 meter (< 1 dus) -> diskon otomatis dicabut
    $component->set('items.0.jumlah', 30)
        ->assertSet('items.0.nilai_diskon', 0)
        ->assertSet('items.0.subtotal', 450000.0);
});

test('AturanDiskonIndex can create and edit packaging-based box pricing rules with validation', function () {
    $this->actingAs($this->owner);

    // Validation: min_kuantiti must be >= 1 when satuan_min_qty is kemasan
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Aturan Dus Invalid')
        ->set('target_pelanggan', 'semua')
        ->set('target_produk', 'spesifik')
        ->call('addSelectedProduk', $this->produkPvc->id)
        ->set('jenis_diskon', 'harga_kemasan')
        ->set('nilai_diskon', 800000)
        ->set('satuan_min_qty', 'kemasan')
        ->set('min_kuantiti', 0)
        ->call('save')
        ->assertHasErrors(['min_kuantiti']);

    // Valid creation
    Livewire::test(AturanDiskonIndex::class)
        ->set('nama', 'Harga Dus PVC Khusus Toko')
        ->set('target_pelanggan', 'langganan')
        ->set('target_produk', 'spesifik')
        ->call('addSelectedProduk', $this->produkPvc->id)
        ->set('jenis_diskon', 'harga_kemasan')
        ->set('nilai_diskon', 810000)
        ->set('satuan_min_qty', 'kemasan')
        ->set('min_kuantiti', 2)
        ->set('hanya_kelipatan_kemasan', true)
        ->call('save')
        ->assertHasNoErrors();

    $rule = AturanDiskon::where('nama', 'Harga Dus PVC Khusus Toko')->first();
    expect($rule)->not->toBeNull()
        ->and($rule->jenis_diskon)->toBe('harga_kemasan')
        ->and($rule->satuan_min_qty)->toBe('kemasan')
        ->and($rule->hanya_kelipatan_kemasan)->toBeTrue()
        ->and((float) $rule->min_kuantiti)->toBe(2.0);

    // Open edit modal loads packaging fields accurately
    Livewire::test(AturanDiskonIndex::class)
        ->call('openEditModal', $rule->id)
        ->assertSet('jenis_diskon', 'harga_kemasan')
        ->assertSet('satuan_min_qty', 'kemasan')
        ->assertSet('hanya_kelipatan_kemasan', true)
        ->assertSet('min_kuantiti', 2.0);
});

test('AturanDiskonIndex quick presets configure modal defaults accurately', function () {
    $this->actingAs($this->owner);

    Livewire::test(AturanDiskonIndex::class)
        ->call('openCreateModal')
        ->call('applyPreset', 'harga_dus')
        ->assertSet('activePreset', 'harga_dus')
        ->assertSet('target_produk', 'spesifik')
        ->assertSet('jenis_diskon', 'harga_kemasan')
        ->assertSet('satuan_min_qty', 'kemasan')
        ->assertSet('min_kuantiti', 1)
        ->assertSet('hanya_kelipatan_kemasan', true)
        ->call('applyPreset', 'harga_satuan_dus')
        ->assertSet('activePreset', 'harga_satuan_dus')
        ->assertSet('target_produk', 'spesifik')
        ->assertSet('jenis_diskon', 'harga_khusus')
        ->assertSet('satuan_min_qty', 'kemasan')
        ->assertSet('min_kuantiti', 1)
        ->assertSet('hanya_kelipatan_kemasan', false)
        ->call('applyPreset', 'diskon_persen')
        ->assertSet('activePreset', 'diskon_persen')
        ->assertSet('jenis_diskon', 'persentase')
        ->assertSet('satuan_min_qty', 'satuan_dasar')
        ->assertSet('min_kuantiti', 0)
        ->assertSet('hanya_kelipatan_kemasan', false)
        ->call('applyPreset', 'potongan_nominal')
        ->assertSet('activePreset', 'potongan_nominal')
        ->assertSet('jenis_diskon', 'nominal')
        ->assertSet('satuan_min_qty', 'satuan_dasar')
        ->assertSet('min_kuantiti', 0)
        ->assertSet('hanya_kelipatan_kemasan', false);
});

test('AturanDiskonIndex generateAutoName builds readable rule names from form selections', function () {
    $this->actingAs($this->owner);

    Livewire::test(AturanDiskonIndex::class)
        ->call('openCreateModal')
        ->call('applyPreset', 'harga_dus')
        ->set('target_pelanggan', 'umum')
        ->call('addSelectedProduk', $this->produkPvc->id)
        ->set('nilai_diskon', 810000)
        ->call('generateAutoName')
        ->assertSet('nama', 'Harga Dus Plafon PVC Vifon 4m Rp 810.000/dus (Umum)');
});

test('AturanDiskonIndex product picker filters by category and brand before selectAllFoundProduks', function () {
    $this->actingAs($this->owner);

    $merekVifon = Merek::factory()->create(['nama_merek' => 'Vifon']);
    $merekShunda = Merek::factory()->create(['nama_merek' => 'Shunda']);

    $this->produkPvc->update(['merek_id' => $merekVifon->id]);

    $produkPvcShunda = Produk::factory()->create([
        'kategori_id' => $this->kategoriPvc->id,
        'merek_id' => $merekShunda->id,
        'nama' => 'Plafon PVC Shunda 4m',
        'satuan' => SatuanProduk::Meter,
        'harga_jual' => 35000,
    ]);

    $produkGypsumVifon = Produk::factory()->create([
        'kategori_id' => $this->kategoriGypsum->id,
        'merek_id' => $merekVifon->id,
        'nama' => 'Gypsum Vifon 9mm',
        'satuan' => SatuanProduk::Lembar,
        'harga_jual' => 75000,
    ]);

    Livewire::test(AturanDiskonIndex::class)
        ->call('openCreateModal')
        ->set('target_produk', 'spesifik')
        ->set('pickerKategoriId', (string) $this->kategoriPvc->id)
        ->set('pickerMerekId', (string) $merekVifon->id)
        ->call('selectAllFoundProduks')
        ->assertSet('selected_produk_ids', [$this->produkPvc->id]);

    expect($produkPvcShunda->id)->not->toBe($this->produkPvc->id)
        ->and($produkGypsumVifon->id)->not->toBe($this->produkPvc->id);
});

test('AturanDiskonIndex searchable customer picker selects, clears, and saves specific customer discount rule', function () {
    $this->actingAs($this->owner);

    Livewire::test(AturanDiskonIndex::class)
        ->call('openCreateModal')
        ->set('target_pelanggan', 'spesifik')
        ->set('searchPelangganQuery', 'Joko')
        ->call('selectPelanggan', $this->pelangganPemborong->id)
        ->assertSet('pelanggan_id', (string) $this->pelangganPemborong->id)
        ->assertSet('searchPelangganQuery', '')
        ->call('clearSelectedPelanggan')
        ->assertSet('pelanggan_id', '')
        ->call('selectPelanggan', $this->pelangganUmum->id)
        ->set('target_produk', 'semua')
        ->set('jenis_diskon', 'persentase')
        ->set('nilai_diskon', 7.5)
        ->call('generateAutoName')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('aturan_diskon', [
        'nama' => 'Diskon Semua Produk 7,5% (Ibu Siti)',
        'target_pelanggan' => 'spesifik',
        'pelanggan_id' => $this->pelangganUmum->id,
        'nilai_diskon' => 7.50,
    ]);
});
