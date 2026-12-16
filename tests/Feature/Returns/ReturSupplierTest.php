<?php

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Models\MutasiStok;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Actions\DeletePembayaranPembelianAction;
use App\Domains\Purchasing\Actions\RecordPembayaranPembelianAction;
use App\Domains\Purchasing\Enums\StatusPembayaranPembelian;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\DetailPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Returns\Actions\CancelReturSupplierAction;
use App\Domains\Returns\Actions\CreateReturSupplierAction;
use App\Domains\Returns\Actions\SettleReturSupplierAction;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Enums\SumberStokReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use App\Livewire\Returns\ReturSupplierCreate;
use App\Livewire\Returns\ReturSupplierDetail;
use App\Livewire\Returns\ReturSupplierIndex;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->staffGudang = User::factory()->create();
    $this->staffGudang->assignRole('Staff Gudang');

    $this->supplier = Supplier::factory()->create(['nama_supplier' => 'PT Mitra Supplier']);
    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'PVC']);
    $this->merek = Merek::factory()->create(['nama_merek' => 'Natural']);
    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);

    $this->produk = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Papan PVC Cacat Motif',
    ]);

    $this->stockService = app(StockService::class);
    $this->createAction = app(CreateReturSupplierAction::class);
    $this->cancelAction = app(CancelReturSupplierAction::class);

    // Initial stock in warehouse: 50
    $this->stockService->increase($this->produk, $this->gudang, 50, JenisMutasiStok::PenyesuaianOpname, 'Initial Stock', userId: $this->owner->id);
});

test('TEST 1: successful return to supplier deducts warehouse stock and generates RS-YYYY-000001', function () {
    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 15,
        'alasan' => 'Motif cacat dan tergores',
        'user_id' => $this->owner->id,
    ]);

    expect($retur)->toBeInstanceOf(ReturSupplier::class)
        ->and($retur->no_retur)->toMatch('/^RS-2026-\d{6}$/')
        ->and((float) $retur->jumlah)->toBe(15.0);

    // Verify stock deducted
    $stock = Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah');
    expect((float) $stock)->toBe(35.0); // 50 - 15

    // Verify mutation
    $mutasi = MutasiStok::where('referensi_type', 'retur_supplier')->where('referensi_id', $retur->id)->first();
    expect($mutasi)->not->toBeNull()
        ->and($mutasi->jenis)->toBe(JenisMutasiStok::ReturKeSupplier)
        ->and((float) $mutasi->jumlah)->toBe(-15.0);
});

test('TEST 2: return to supplier with optional pembelian_id linkage', function () {
    $pembelian = Pembelian::factory()->create([
        'supplier_id' => $this->supplier->id,
        'user_id' => $this->owner->id,
        'no_pembelian' => 'PB-2026-000001',
    ]);

    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'pembelian_id' => $pembelian->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 10,
        'user_id' => $this->owner->id,
    ]);

    expect($retur->pembelian_id)->toBe($pembelian->id)
        ->and($retur->pembelian->no_pembelian)->toBe('PB-2026-000001');
});

test('TEST 3: return to supplier fails when quantity is zero or negative', function () {
    $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 0,
    ]);
})->throws(InvalidArgumentException::class);

test('TEST 4: return to supplier cancellation restores warehouse stock', function () {
    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-09-17',
        'jumlah' => 20,
        'user_id' => $this->owner->id,
    ]);

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(30.0);

    $cancelled = $this->cancelAction->execute($retur, $this->owner->id);
    expect($cancelled->trashed())->toBeTrue();

    // Stock restored to 50
    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(50.0);
});

test('TEST 5: Livewire ReturSupplier components work smoothly', function () {
    $this->actingAs($this->staffGudang);

    Livewire::test(ReturSupplierIndex::class)->assertOk();

    Livewire::test(ReturSupplierCreate::class)
        ->set('supplier_id', $this->supplier->id)
        ->set('produk_id', $this->produk->id)
        ->set('gudang_id', $this->gudang->id)
        ->set('tanggal', '2026-09-17')
        ->set('jumlah', 5)
        ->set('alasan', 'Rusak fisik')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect();
});

test('TEST 6: multi-item pending return deducts StokGudang but leaves BarangBs active stock untouched', function () {
    $produkBs = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Gypsum Pecah Retur BS',
    ]);
    $this->stockService->increase($produkBs, $this->gudang, 10, JenisMutasiStok::PenyesuaianOpname, 'Init BS', userId: $this->owner->id);

    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'nama_sopir' => 'Pak Budi',
        'no_polisi' => 'B 9123 KLM',
        'alasan' => 'Pecah bawaan kontainer & klaim barang BS',
        'user_id' => $this->owner->id,
        'items' => [
            [
                'produk_id' => $this->produk->id,
                'jumlah' => 10,
                'harga_beli' => 25000.00,
                'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
            ],
            [
                'produk_id' => $produkBs->id,
                'jumlah' => 4,
                'harga_beli' => 15000.00,
                'sumber_stok' => SumberStokReturSupplier::BarangBs->value,
            ],
        ],
    ]);

    expect($retur->status)->toBe(StatusReturSupplier::MenungguSupplier)
        ->and($retur->isPending())->toBeTrue()
        ->and($retur->details)->toHaveCount(2)
        ->and((float) $retur->total_nilai_retur)->toBe(310000.0)
        ->and($retur->nama_sopir)->toBe('Pak Budi');

    // StokGudang deducted (50 - 10 = 40), BarangBs NOT deducted (remains 10)
    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(40.0)
        ->and((float) Stok::where('produk_id', $produkBs->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0);
});

test('TEST 7: anti-double-return blocks returning more than received purchase detail quantity', function () {
    $pembelian = Pembelian::factory()->create([
        'supplier_id' => $this->supplier->id,
        'user_id' => $this->owner->id,
        'status' => StatusPembelian::Received,
        'total' => 250000.00,
        'nilai_diterima' => 250000.00,
        'sisa_hutang' => 250000.00,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
    ]);

    $detail = DetailPembelian::create([
        'pembelian_id' => $pembelian->id,
        'produk_id' => $this->produk->id,
        'gudang_id' => $this->gudang->id,
        'jumlah' => 10,
        'jumlah_diterima' => 10,
        'harga_beli_satuan' => 25000.00,
        'subtotal' => 250000.00,
    ]);

    $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'pembelian_id' => $pembelian->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'alasan' => 'Retur tahap 1',
        'user_id' => $this->owner->id,
        'items' => [[
            'detail_pembelian_id' => $detail->id,
            'produk_id' => $this->produk->id,
            'jumlah' => 7,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]);

    // Attempting to return 4 more (total 11 > 10) must fail
    expect(fn () => $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'pembelian_id' => $pembelian->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'alasan' => 'Retur kelebihan',
        'user_id' => $this->owner->id,
        'items' => [[
            'detail_pembelian_id' => $detail->id,
            'produk_id' => $this->produk->id,
            'jumlah' => 4,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]))->toThrow(InvalidArgumentException::class);
});

test('TEST 8: Pending to Settle with PotongHutang cuts purchase debt, routes excess to Saldo Deposit, and Void reverses all', function () {
    $pembelian = Pembelian::factory()->create([
        'supplier_id' => $this->supplier->id,
        'user_id' => $this->owner->id,
        'status' => StatusPembelian::Received,
        'total' => 200000.00,
        'nilai_diterima' => 200000.00,
        'nominal_bayar' => 100000.00,
        'sisa_hutang' => 100000.00,
        'status_pembayaran' => StatusPembayaranPembelian::Sebagian,
    ]);

    // Step 1: Ship return as Pending (worth Rp 150.000) -> debt untouched yet
    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'pembelian_id' => $pembelian->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'alasan' => 'Rusak saat pengiriman',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 6,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]);

    expect((float) $pembelian->fresh()->sisa_hutang)->toBe(100000.0)
        ->and((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(44.0);

    // Step 2: Settle claim -> cuts Rp 100.000 debt (PO becomes Lunas!) & puts Rp 50.000 excess into Supplier Saldo Kredit
    $settled = app(SettleReturSupplierAction::class)->execute($retur, [
        'metode_penyelesaian' => MetodePenyelesaianReturSupplier::PotongHutang->value,
        'kelebihan_hutang_ke' => 'saldo_kredit',
        'no_referensi_supplier' => 'DN-SUP-2026-01',
        'user_id' => $this->owner->id,
    ]);

    expect($settled->status)->toBe(StatusReturSupplier::Selesai)
        ->and((float) $settled->nilai_potong_hutang)->toBe(100000.0)
        ->and((float) $settled->nilai_saldo_kredit)->toBe(50000.0)
        ->and((float) $pembelian->fresh()->sisa_hutang)->toBe(0.0)
        ->and($pembelian->fresh()->status_pembayaran)->toBe(StatusPembayaranPembelian::Lunas)
        ->and((float) $this->supplier->fresh()->saldo_kredit)->toBe(50000.0);

    // Step 3: Void reverses stock (44 -> 50), saldo_kredit (50k -> 0), and PO debt (0 -> 100k, Sebagian)
    $this->cancelAction->execute($settled, $this->owner->id, 'Nota debet dibatalkan pabrik');

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(50.0)
        ->and((float) $this->supplier->fresh()->saldo_kredit)->toBe(0.0)
        ->and((float) $pembelian->fresh()->sisa_hutang)->toBe(100000.0)
        ->and($pembelian->fresh()->status_pembayaran)->toBe(StatusPembayaranPembelian::Sebagian);
});

test('TEST 9: Pending to Settle with TukarBarang adds replacement stock and Void reverses both stocks', function () {
    $pengganti = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Papan PVC Pengganti Baru',
        'harga_beli' => 30000.00,
    ]);

    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'alasan' => 'Klaim tukar motif baru',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 5,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]);

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(45.0);

    // Settle with replacement goods (5 pcs @ 30k = 150k vs 125k returned -> selisih +25k)
    $settled = app(SettleReturSupplierAction::class)->execute($retur, [
        'metode_penyelesaian' => MetodePenyelesaianReturSupplier::TukarBarang->value,
        'tukar_items' => [[
            'produk_id' => $pengganti->id,
            'jumlah' => 5,
            'harga_satuan' => 30000.00,
        ]],
        'user_id' => $this->owner->id,
    ]);

    expect((float) $settled->total_nilai_tukar)->toBe(150000.0)
        ->and((float) $settled->selisih_tukar)->toBe(25000.0)
        ->and((float) Stok::where('produk_id', $pengganti->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(5.0);

    // Void restores original product (45 -> 50) AND deducts replacement product (5 -> 0)
    $this->cancelAction->execute($settled, $this->owner->id, 'Batal terima pengganti');

    expect((float) Stok::where('produk_id', $this->produk->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(50.0)
        ->and((float) Stok::where('produk_id', $pengganti->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(0.0);
});

test('TEST 10: Supplier Saldo Deposit pays purchase debt, blocks return void until payment deleted, then restores credit', function () {
    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::Selesai->value,
        'metode_penyelesaian' => MetodePenyelesaianReturSupplier::SaldoKredit->value,
        'alasan' => 'Simpan deposit di pabrik',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 4,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]);

    expect((float) $this->supplier->fresh()->saldo_kredit)->toBe(100000.0);

    $po = Pembelian::factory()->create([
        'supplier_id' => $this->supplier->id,
        'user_id' => $this->owner->id,
        'status' => StatusPembelian::Received,
        'total' => 100000.00,
        'nilai_diterima' => 100000.00,
        'nominal_bayar' => 0.00,
        'sisa_hutang' => 100000.00,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
    ]);

    // Pay purchase debt using Supplier Saldo Deposit
    $payment = app(RecordPembayaranPembelianAction::class)->execute(
        pembelian: $po,
        nominal: 100000.00,
        tanggalBayar: '2026-12-16',
        metodePembayaran: 'saldo_kredit',
        keterangan: 'Pakai deposit retur',
        userId: $this->owner->id
    );

    expect((float) $this->supplier->fresh()->saldo_kredit)->toBe(0.0)
        ->and((float) $po->fresh()->sisa_hutang)->toBe(0.0)
        ->and($po->fresh()->status_pembayaran)->toBe(StatusPembayaranPembelian::Lunas);

    // Voiding return MUST fail because supplier deposit is already spent
    expect(fn () => $this->cancelAction->execute($retur->fresh(), $this->owner->id, 'Coba void'))
        ->toThrow(InvalidArgumentException::class);

    // Delete payment -> restores supplier deposit -> now voiding return succeeds
    app(DeletePembayaranPembelianAction::class)->execute($po->fresh(), $payment, $this->owner->id);
    expect((float) $this->supplier->fresh()->saldo_kredit)->toBe(100000.0);

    $this->cancelAction->execute($retur->fresh(), $this->owner->id, 'Void setelah pembayaran dihapus');
    expect((float) $this->supplier->fresh()->saldo_kredit)->toBe(0.0);
});

test('TEST 11: A4 Surat Jalan / Nota Debet, Thermal RawBT, and view_purchase_prices protection work properly', function () {
    $retur = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'gudang_id' => $this->gudang->id,
        'tanggal' => '2026-12-16',
        'status' => StatusReturSupplier::MenungguSupplier->value,
        'nama_sopir' => 'Pak Hendra',
        'alasan' => 'Uji cetak surat jalan retur',
        'user_id' => $this->owner->id,
        'items' => [[
            'produk_id' => $this->produk->id,
            'jumlah' => 2,
            'harga_beli' => 25000.00,
            'sumber_stok' => SumberStokReturSupplier::StokGudang->value,
        ]],
    ]);

    // Owner sees prices & Nota Debet
    $this->actingAs($this->owner);

    Livewire::test(ReturSupplierDetail::class, ['id' => $retur->id])
        ->assertOk()
        ->assertSee($retur->no_retur)
        ->assertSee('50.000');

    $this->get(route('retur-supplier.print.bukti', $retur->id))
        ->assertOk()
        ->assertSee('SURAT JALAN RETUR / NOTA DEBET')
        ->assertSee('50.000');

    $this->get(route('retur-supplier.print.thermal', $retur->id))
        ->assertOk()
        ->assertSee($retur->no_retur);

    $rawBtRes = $this->getJson(route('retur-supplier.print.thermal.rawbt', ['id' => $retur->id, 'width' => 80]))
        ->assertOk()
        ->assertJsonStructure(['base64', 'intent_url', 'direct_url', 'width_mm', 'columns']);

    $binary = base64_decode((string) $rawBtRes->json('base64'), true);
    expect($binary)->toContain($retur->no_retur)
        ->and($binary)->toContain("\x1D\x56\x42\x00");

    // Staff Gudang (no view_purchase_prices) sees Surat Jalan WITHOUT purchase prices!
    $this->actingAs($this->staffGudang);

    $this->get(route('retur-supplier.print.bukti', $retur->id))
        ->assertOk()
        ->assertSee('SURAT JALAN RETUR SUPPLIER')
        ->assertDontSee('50.000');

    // Unauthorized user gets 403
    $unauth = User::factory()->create();
    $this->actingAs($unauth);
    $this->get(route('retur-supplier.print.bukti', $retur->id))->assertForbidden();
    $this->getJson(route('retur-supplier.print.thermal.rawbt', $retur->id))->assertForbidden();
});
