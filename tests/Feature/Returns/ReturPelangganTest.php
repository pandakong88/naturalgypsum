<?php

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Models\MutasiStok;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Receivables\Actions\CancelPembayaranAction;
use App\Domains\Receivables\Actions\CreatePembayaranAction;
use App\Domains\Receivables\Enums\MetodePembayaran;
use App\Domains\Returns\Actions\CancelReturPelangganAction;
use App\Domains\Returns\Actions\CreateReturPelangganAction;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Returns\Models\ReturPelanggan;
use App\Domains\Sales\Enums\StatusPembayaran;
use App\Domains\Sales\Models\DetailPenjualan;
use App\Domains\Sales\Models\Penjualan;
use App\Livewire\Returns\ReturPelangganCreate;
use App\Livewire\Returns\ReturPelangganDetail;
use App\Livewire\Returns\ReturPelangganIndex;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->staffPenjualan = User::factory()->create();
    $this->staffPenjualan->assignRole('Staff Penjualan');

    $this->pelanggan = Pelanggan::factory()->create(['nama' => 'Toko Bangunan Abadi']);
    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'PVC']);
    $this->merek = Merek::factory()->create(['nama_merek' => 'Natural']);
    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);

    $this->produk = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Plafon PVC Wood Brown 4m',
        'harga_jual' => 32000.00,
    ]);

    $this->createAction = app(CreateReturPelangganAction::class);
    $this->cancelAction = app(CancelReturPelangganAction::class);
});

test('TEST 1: successful customer return increases warehouse stock and stores snapshot price', function () {
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 12,
        'harga_retur' => 32000.00,
        'alasan' => 'Kelebihan beli saat renovasi',
        'user_id' => $this->owner->id,
    ]);

    expect($retur)->toBeInstanceOf(ReturPelanggan::class)
        ->and($retur->no_retur)->toMatch('/^RP-2026-\d{6}$/')
        ->and((float) $retur->jumlah)->toBe(12.0)
        ->and((float) $retur->harga_retur)->toBe(32000.00);

    // Verify stock increased
    $stock = Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah');
    expect((float) $stock)->toBe(12.0);

    // Verify mutation
    $mutasi = MutasiStok::where('referensi_type', 'retur_pelanggan')->where('referensi_id', $retur->id)->first();
    expect($mutasi)->not->toBeNull()
        ->and($mutasi->jenis)->toBe(JenisMutasiStok::ReturDariPelanggan)
        ->and((float) $mutasi->jumlah)->toBe(12.0);
});

test('TEST 2: customer return with optional penjualan_id linkage does NOT alter financial invoice balances', function () {
    $penjualan = Penjualan::factory()->create([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 100000.00,
        'sisa_piutang' => 100000.00,
    ]);

    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'penjualan_id' => $penjualan->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 5,
        'harga_retur' => 20000.00,
        'user_id' => $this->owner->id,
    ]);

    expect($retur->penjualan_id)->toBe($penjualan->id);

    // Invariant: invoice financial balance and sisa_piutang MUST remain untouched in Phase 6
    $freshSale = $penjualan->fresh();
    expect((float) $freshSale->total_akhir)->toBe(100000.00)
        ->and((float) $freshSale->sisa_piutang)->toBe(100000.00);
});

test('TEST 3: customer return cancellation decreases warehouse stock back', function () {
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 10,
        'user_id' => $this->owner->id,
    ]);

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0);

    $cancelled = $this->cancelAction->execute($retur, $this->owner->id);
    expect($cancelled->trashed())->toBeTrue();

    // Stock decreased back to 0.0
    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(0.0);
});

test('TEST 4: Livewire ReturPelanggan components work smoothly', function () {
    $this->actingAs($this->staffPenjualan);

    Livewire::test(ReturPelangganIndex::class)->assertOk();

    Livewire::test(ReturPelangganCreate::class)
        ->set('pelanggan_id', $this->pelanggan->id)
        ->set('produk_id', $this->produk->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', '2026-09-17')
        ->set('jumlah', 8)
        ->set('harga_retur', 32000.00)
        ->set('alasan', 'Salah ukuran')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();
});

test('TEST 5: multi-item return separates Layak Jual (adds stock) from Rusak BS (does not add stock) with restocking fee', function () {
    $produk2 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'List PVC Gold 4m',
        'harga_jual' => 20000.00,
    ]);

    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::Refund->value,
        'metode_refund' => 'transfer',
        'bank_refund' => 'BCA',
        'referensi_refund' => 'TRF-9988',
        'alasan' => 'Sebagian salah motif dan sebagian pecah saat bongkar',
        'user_id' => $this->owner->id,
        'items' => [
            [
                'produk_id' => $this->produk->id,
                'gudang_id' => $this->gudang->id,
                'jumlah' => 5,
                'harga_asal' => 30000.00,
                'potongan_persen' => 10,
                'harga_retur' => 27000.00,
                'kondisi' => KondisiBarangRetur::LayakJual->value,
            ],
            [
                'produk_id' => $produk2->id,
                'gudang_id' => $this->gudang->id,
                'jumlah' => 3,
                'harga_asal' => 20000.00,
                'potongan_persen' => 0,
                'harga_retur' => 20000.00,
                'kondisi' => KondisiBarangRetur::Rusak->value,
            ],
        ],
    ]);

    expect($retur->details)->toHaveCount(2)
        ->and((float) $retur->total_nilai_retur)->toBe(195000.0)
        ->and((float) $retur->total_potongan)->toBe(15000.0)
        ->and((float) $retur->nilai_refund)->toBe(195000.0);

    // Layak Jual adds +5 stock; Rusak/BS adds 0 stock
    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(5.0)
        ->and(Stok::where('produk_id', $produk2->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBeNull();
});

test('TEST 6: anti-double-return blocks returning more than remaining invoice detail qty', function () {
    $penjualan = Penjualan::factory()->create([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 320000.00,
        'sisa_piutang' => 320000.00,
        'status_pembayaran' => StatusPembayaran::BelumBayar,
    ]);

    $detail = DetailPenjualan::create([
        'penjualan_id' => $penjualan->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'jumlah' => 10,
        'harga_satuan' => 32000.00,
        'subtotal' => 320000.00,
    ]);

    // First return: 6 pcs OK
    $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'penjualan_id' => $penjualan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::PotongPiutang->value,
        'alasan' => 'Kelebihan proyek',
        'user_id' => $this->owner->id,
        'items' => [[
            'detail_penjualan_id' => $detail->id,
            'produk_id' => $this->produk->id,
            'jumlah' => 6,
            'harga_asal' => 32000.00,
            'harga_retur' => 32000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
    ]);

    // Second return: 5 pcs exceeds remaining 4 pcs -> MUST throw Exception
    expect(fn () => $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'penjualan_id' => $penjualan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::PotongPiutang->value,
        'alasan' => 'Retur susulan berlebihan',
        'user_id' => $this->owner->id,
        'items' => [[
            'detail_penjualan_id' => $detail->id,
            'produk_id' => $this->produk->id,
            'jumlah' => 5,
            'harga_asal' => 32000.00,
            'harga_retur' => 32000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
    ]))->toThrow(Exception::class);
});

test('TEST 7: Potong Piutang settles invoice, routes excess to Saldo Kredit, and Void reverses everything', function () {
    $penjualan = Penjualan::factory()->create([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 200000.00,
        'sisa_piutang' => 100000.00,
        'status_pembayaran' => StatusPembayaran::Sebagian,
    ]);

    $detail = DetailPenjualan::create([
        'penjualan_id' => $penjualan->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'jumlah' => 5,
        'harga_satuan' => 40000.00,
        'subtotal' => 200000.00,
    ]);

    // Return 4 pcs = Rp 160.000 against sisa_piutang Rp 100.000 -> Rp 100.000 cuts piutang, Rp 60.000 goes to Saldo Kredit
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'penjualan_id' => $penjualan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::PotongPiutang->value,
        'kelebihan_piutang_ke' => 'saldo_kredit',
        'alasan' => 'Potong sisa tagihan',
        'user_id' => $this->owner->id,
        'items' => [[
            'detail_penjualan_id' => $detail->id,
            'produk_id' => $this->produk->id,
            'jumlah' => 4,
            'harga_asal' => 40000.00,
            'harga_retur' => 40000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
    ]);

    expect((float) $retur->nilai_potong_piutang)->toBe(100000.0)
        ->and((float) $retur->nilai_saldo_kredit)->toBe(60000.0)
        ->and((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(60000.0);

    // Because PenjualanFactory had total_akhir=200k and no AlokasiPembayaran, recalculateInvoice calculates total_akhir(200k) - potong(100k) = 100k
    expect((float) $penjualan->fresh()->sisa_piutang)->toBe(100000.0);

    // Void the return -> reverses stock, saldo_kredit, and recalculates invoice back to 200k
    $this->cancelAction->execute($retur, $this->owner->id, 'Salah input pelanggan');

    expect($retur->fresh()->trashed())->toBeTrue()
        ->and($retur->fresh()->alasan_batal)->toBe('Salah input pelanggan')
        ->and((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(0.0)
        ->and((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(0.0)
        ->and((float) $penjualan->fresh()->sisa_piutang)->toBe(200000.0);
});

test('TEST 8: Tukar Barang deducts replacement stock, calculates diff, and Void restores both stocks', function () {
    $pengganti = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Plafon PVC White Marble 4m',
        'harga_jual' => 40000.00,
    ]);

    Stok::create([
        'produk_id' => $pengganti->id,
        'gudang_id' => $this->gudang->id,
        'jumlah' => 20,
    ]);

    // Return 2 pcs @ 32.000 = 64.000, replace with 2 pcs @ 40.000 = 80.000 -> selisih +16.000 (customer pays extra)
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::TukarBarang->value,
        'metode_selisih' => 'tunai',
        'alasan' => 'Tukar motif lebih terang',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 2,
            'harga_asal' => 32000.00,
            'harga_retur' => 32000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
        'tukar_items' => [[
            'produk_id' => $pengganti->id,
            'jumlah' => 2,
            'harga_satuan' => 40000.00,
        ]],
    ]);

    expect((float) $retur->total_nilai_retur)->toBe(64000.0)
        ->and((float) $retur->total_nilai_tukar)->toBe(80000.0)
        ->and((float) $retur->selisih_tukar)->toBe(16000.0)
        ->and((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(2.0)
        ->and((float) Stok::where('produk_id', $pengganti->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(18.0);

    // Void reverses both items
    $this->cancelAction->execute($retur, $this->owner->id, 'Batal tukar');

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(0.0)
        ->and((float) Stok::where('produk_id', $pengganti->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(20.0);
});

test('TEST 9: Saldo Kredit from return can pay invoice via Pembayaran and blocks return void until payment is cancelled', function () {
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::SaldoKredit->value,
        'alasan' => 'Simpan deposit untuk belanja berikutnya',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 5,
            'harga_asal' => 30000.00,
            'harga_retur' => 30000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
    ]);

    expect((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(150000.0);

    $invoice = Penjualan::factory()->create([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 150000.00,
        'sisa_piutang' => 150000.00,
        'status_pembayaran' => StatusPembayaran::BelumBayar,
    ]);

    // Pay invoice using Saldo Kredit
    $pembayaran = app(CreatePembayaranAction::class)->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'tanggal' => '2026-12-16',
        'metode' => MetodePembayaran::SaldoKredit->value,
        'jumlah_bayar' => 150000.00,
        'user_id' => $this->owner->id,
        'alokasi' => [
            ['penjualan_id' => $invoice->id, 'jumlah_dialokasikan' => 150000.00],
        ],
    ]);

    expect((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(0.0)
        ->and((float) $invoice->fresh()->sisa_piutang)->toBe(0.0)
        ->and($invoice->fresh()->status_pembayaran)->toBe(StatusPembayaran::Lunas);

    // Attempting to void the return MUST fail because credit balance is already spent!
    expect(fn () => $this->cancelAction->execute($retur->fresh(), $this->owner->id, 'Coba void'))
        ->toThrow(Exception::class);

    // Cancel payment -> restores Saldo Kredit -> now voiding return succeeds
    app(CancelPembayaranAction::class)->execute($pembayaran, $this->owner->id);
    expect((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(150000.0);

    $this->cancelAction->execute($retur->fresh(), $this->owner->id, 'Void setelah bayar dibatalkan');
    expect((float) $this->pelanggan->fresh()->saldo_kredit)->toBe(0.0);
});

test('TEST 10: Retur Tanpa Faktur is restricted to Owner/Manager and blocked for Staff Penjualan', function () {
    $this->actingAs($this->staffPenjualan);

    Livewire::test(ReturPelangganCreate::class)
        ->call('setMode', 'tanpa_faktur')
        ->assertSet('mode', 'faktur')
        ->assertHasErrors('general');

    $this->actingAs($this->owner);

    Livewire::test(ReturPelangganCreate::class)
        ->call('setMode', 'tanpa_faktur')
        ->assertSet('mode', 'tanpa_faktur')
        ->call('selectPelanggan', $this->pelanggan->id)
        ->assertSee('Metode Penyelesaian Keuangan')
        ->call('openCatalogModal', 'retur')
        ->assertSet('isCatalogModalOpen', true)
        ->assertSee('Pilih Barang Diretur dari Katalog')
        ->assertHasNoErrors();
});

test('TEST 11: A4 Bukti Retur, Thermal Preview, and Thermal RawBT endpoints work with proper authorization', function () {
    $retur = $this->createAction->execute([
        'pelanggan_id' => $this->pelanggan->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'metode_penyelesaian' => MetodePenyelesaianRetur::Refund->value,
        'alasan' => 'Uji cetak bukti retur',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 2,
            'harga_asal' => 32000.00,
            'harga_retur' => 32000.00,
            'kondisi' => KondisiBarangRetur::LayakJual->value,
        ]],
    ]);

    // Authorized user (Owner)
    $this->actingAs($this->owner);

    Livewire::test(ReturPelangganDetail::class, ['id' => $retur->id])
        ->assertOk()
        ->assertSee($retur->no_retur);

    $this->get(route('retur-pelanggan.print.bukti', $retur->id))
        ->assertOk()
        ->assertSee('BUKTI RETUR / NOTA KREDIT')
        ->assertSee($retur->no_retur);

    $this->get(route('retur-pelanggan.print.thermal', $retur->id))
        ->assertOk()
        ->assertSee('BUKTI RETUR / NOTA KREDIT')
        ->assertSee($retur->no_retur);

    $rawBtRes = $this->getJson(route('retur-pelanggan.print.thermal.rawbt', ['id' => $retur->id, 'width' => 80]))
        ->assertOk()
        ->assertJsonStructure(['base64', 'intent_url', 'direct_url', 'width_mm', 'columns']);

    $binary = base64_decode((string) $rawBtRes->json('base64'), true);
    expect($binary)->toContain('BUKTI RETUR / NOTA KREDIT')
        ->and($binary)->toContain($retur->no_retur)
        ->and($binary)->toContain("\x1D\x56\x42\x00"); // ESC/POS Auto-Cut command

    // Unauthorized user without view_customer_returns
    $unauthUser = User::factory()->create();
    $this->actingAs($unauthUser);

    $this->get(route('retur-pelanggan.print.bukti', $retur->id))->assertForbidden();
    $this->get(route('retur-pelanggan.print.thermal', $retur->id))->assertForbidden();
    $this->getJson(route('retur-pelanggan.print.thermal.rawbt', $retur->id))->assertForbidden();
});
