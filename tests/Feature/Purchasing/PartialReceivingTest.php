<?php

use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Purchasing\Actions\CancelPembelianAction;
use App\Domains\Purchasing\Actions\CloseRemainingPOAction;
use App\Domains\Purchasing\Actions\CreatePembelianAction;
use App\Domains\Purchasing\Actions\ReceivePembelianAction;
use App\Domains\Purchasing\Actions\RecordPembayaranPembelianAction;
use App\Domains\Purchasing\Enums\StatusPembayaranPembelian;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Livewire\Purchasing\HutangSupplierIndex;
use App\Livewire\Purchasing\PembelianCreate;
use App\Livewire\Purchasing\PembelianDetail;
use App\Livewire\Purchasing\PembelianIndex;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->manager = User::factory()->create();
    $this->manager->assignRole('Manager');

    $this->staffGudang = User::factory()->create();
    $this->staffGudang->assignRole('Staff Gudang');

    $this->supplier = Supplier::factory()->create(['nama_supplier' => 'PT Vifon Gemafon Indonesia']);
    $this->otherSupplier = Supplier::factory()->create(['nama_supplier' => 'CV Jayaboard Nusantara']);

    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'Plafon PVC']);
    $this->merek = Merek::factory()->create(['nama_merek' => 'Vifon']);
    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);

    $this->barang1 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Barang 1 - Vifon Motif Kayu',
        'satuan' => SatuanProduk::Dus,
        'harga_beli' => 100000.00,
    ]);

    $this->barang2 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Barang 2 - Vifon Putih Polos',
        'satuan' => SatuanProduk::Dus,
        'harga_beli' => 200000.00,
    ]);

    $this->barang3 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Barang 3 - List Pigura PVC',
        'satuan' => SatuanProduk::Dus,
        'harga_beli' => 150000.00,
    ]);

    $this->barang4 = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'nama' => 'Barang 4 - Hollow Galvanis',
        'satuan' => SatuanProduk::Batang,
        'harga_beli' => 50000.00,
    ]);

    $this->createAction = app(CreatePembelianAction::class);
    $this->receiveAction = app(ReceivePembelianAction::class);
    $this->paymentAction = app(RecordPembayaranPembelianAction::class);
    $this->closeAction = app(CloseRemainingPOAction::class);
    $this->cancelAction = app(CancelPembelianAction::class);
});

test('PARTIAL 1: Ordered PO creates zero active debt and is excluded from HutangSupplierIndex until goods arrive', function () {
    $this->actingAs($this->owner);

    $po = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000], // 1.000.000
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 200000], // 2.000.000
        ],
    ]);

    expect($po->status)->toBe(StatusPembelian::Ordered)
        ->and((float) $po->total)->toBe(3000000.0)
        ->and((float) $po->nilai_diterima)->toBe(0.0)
        ->and((float) $po->sisa_hutang)->toBe(0.0);

    // Must NOT show as active supplier debt in HutangSupplierIndex
    $component = Livewire::test(HutangSupplierIndex::class);
    $kpi = $component->viewData('kpi');
    expect($kpi['totalHutang'])->toBe(0.0)
        ->and($kpi['totalUnpaidInvoices'])->toBe(0);

    // Direct payment on 0%-received Ordered PO must be rejected
    expect(fn () => $this->paymentAction->execute($po, 500000, now()->toDateString(), 'transfer', null, $this->owner->id))
        ->toThrow(InvalidArgumentException::class);
});

test('PARTIAL 2: Receiving only items 2 & 3 on PO #1 marks Partial, increases only received stock, and activates debt only for received items', function () {
    $this->actingAs($this->owner);

    // PO #1: Barang 1 (1 jt), Barang 2 (2 jt), Barang 3 (1.5 jt) => Total PO 4.5 jt
    $po1 = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->subDays(5)->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000],
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 200000],
            ['produk_id' => $this->barang3->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 150000],
        ],
    ]);

    $d1 = $po1->details->firstWhere('produk_id', $this->barang1->id);
    $d2 = $po1->details->firstWhere('produk_id', $this->barang2->id);
    $d3 = $po1->details->firstWhere('produk_id', $this->barang3->id);

    // Truck 1 arrives with ONLY Barang 2 (10) & Barang 3 (10); Barang 1 = 0
    $updated = $this->receiveAction->execute(
        pembelian: $po1,
        userId: $this->owner->id,
        tanggalDiterima: now()->subDays(3)->toDateString(),
        noSuratJalan: 'SJ-TRUK-01',
        noPolisi: 'BK 1111 AA',
        receivedItems: [
            $d1->id => 0,
            $d2->id => 10,
            $d3->id => 10,
        ]
    );

    expect($updated->status)->toBe(StatusPembelian::Partial)
        ->and($updated->isPartial())->toBeTrue()
        ->and((float) $updated->total)->toBe(4500000.0)
        ->and((float) $updated->nilai_diterima)->toBe(3500000.0)
        ->and((float) $updated->sisa_hutang)->toBe(3500000.0)
        ->and($updated->estimasiSisaBelumDatang())->toBe(1000000.0)
        ->and($updated->penerimaan)->toHaveCount(1)
        ->and($updated->penerimaan->first()->no_surat_jalan)->toBe('SJ-TRUK-01');

    // Verify stocks: Barang 1 = none, Barang 2 = 10, Barang 3 = 10
    expect(Stok::where('produk_id', $this->barang1->id)->where('gudang_id', $this->gudang->id)->first())->toBeNull();
    expect((float) Stok::where('produk_id', $this->barang2->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0);
    expect((float) Stok::where('produk_id', $this->barang3->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0);

    // HutangSupplierIndex shows ONLY Rp 3.500.000 (not 4.500.000!)
    $hutangComp = Livewire::test(HutangSupplierIndex::class);
    expect($hutangComp->viewData('kpi')['totalHutang'])->toBe(3500000.0);

    // PembelianIndex quick filter 'partial' lists PO #1
    Livewire::test(PembelianIndex::class)
        ->call('setQuickFilter', 'partial')
        ->assertSee($po1->no_pembelian);
});

test('PARTIAL 3: Cross-PO backorder alert & 1-click combined receiving when PO #1 item 1 arrives with PO #3 truck', function () {
    $this->actingAs($this->owner);

    // PO #1: Barang 1 (10 @ 100k = 1 jt) + Barang 2 (10 @ 200k = 2 jt) -> Receive Barang 2 first
    $po1 = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->subDays(10)->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000],
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 200000],
        ],
    ]);

    $po1d1 = $po1->details->firstWhere('produk_id', $this->barang1->id);
    $po1d2 = $po1->details->firstWhere('produk_id', $this->barang2->id);

    $this->receiveAction->execute(
        pembelian: $po1,
        userId: $this->owner->id,
        tanggalDiterima: now()->subDays(8)->toDateString(),
        noSuratJalan: 'SJ-PO1-TAHAP1',
        receivedItems: [$po1d1->id => 0, $po1d2->id => 10]
    );

    // Pay off the Rp 2.000.000 already received on PO #1
    $this->paymentAction->execute($po1->fresh(), 2000000.0, now()->subDays(7)->toDateString(), 'transfer', 'Bayar barang masuk tahap 1', $this->owner->id);
    expect((float) $po1->fresh()->sisa_hutang)->toBe(0.0);

    // Later, create PO #3 from the SAME supplier for Barang 4 (20 @ 50k = 1 jt)
    $po3 = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang4->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 20, 'harga_beli_satuan' => 50000],
        ],
    ]);

    // Open Receive Modal on PO #3 -> MUST auto-detect PO #1's undelivered Barang 1!
    $component = Livewire::test(PembelianDetail::class, ['id' => $po3->id])
        ->call('openReceiveModal')
        ->assertSet('showReceiveModal', true)
        ->assertSee('Masih Ada Sisa Barang Belum Datang dari PO Lama')
        ->assertSee($po1->no_pembelian)
        ->assertSee('Barang 1 - Vifon Motif Kayu');

    // Toggle/fill PO #1 backorder item to receive together on Truck #3 (shared SJ-TRUK-03)
    $component->call('fillBackorderPo', $po1->id)
        ->set('receive_no_surat_jalan', 'SJ-TRUK-03')
        ->set('receive_no_polisi', 'BK 3333 CC')
        ->set('receive_tanggal_diterima', now()->toDateString())
        ->call('processReceive')
        ->assertSet('showReceiveModal', false);

    $po1->refresh();
    $po3->refresh();

    // Both PO #1 and PO #3 are now Received!
    expect($po3->status)->toBe(StatusPembelian::Received)
        ->and((float) $po3->nilai_diterima)->toBe(1000000.0)
        ->and((float) $po3->sisa_hutang)->toBe(1000000.0)
        ->and($po1->status)->toBe(StatusPembelian::Received)
        ->and((float) $po1->nilai_diterima)->toBe(3000000.0)
        ->and((float) $po1->sisa_hutang)->toBe(1000000.0) // Only the newly arrived Rp 1 jt!
        ->and($po1->status_pembayaran)->toBe(StatusPembayaranPembelian::Sebagian)
        ->and($po1->penerimaan()->count())->toBe(2);

    // Stock of Barang 1 & Barang 4 both updated atomically
    expect((float) Stok::where('produk_id', $this->barang1->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0)
        ->and((float) Stok::where('produk_id', $this->barang4->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(20.0);

    // Combined debt for supplier in HutangSupplierIndex = Rp 1 jt (PO #1 sisa) + Rp 1 jt (PO #3) = Rp 2 jt
    $hutang = Livewire::test(HutangSupplierIndex::class);
    expect($hutang->viewData('kpi')['totalHutang'])->toBe(2000000.0)
        ->and($hutang->viewData('kpi')['totalUnpaidInvoices'])->toBe(2);
});

test('PARTIAL 4: Partial quantity on single line item (order 100, receive 60 then 40) tracks exact progress and blocks over-receiving', function () {
    $po = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 100, 'harga_beli_satuan' => 100000], // 10 jt
        ],
    ]);

    $detail = $po->details->first();

    // Receive 60 first
    $this->receiveAction->execute(
        pembelian: $po,
        userId: $this->owner->id,
        noSuratJalan: 'SJ-60',
        receivedItems: [$detail->id => 60]
    );

    $po->refresh();
    expect($po->status)->toBe(StatusPembelian::Partial)
        ->and((float) $po->nilai_diterima)->toBe(6000000.0)
        ->and((float) $po->sisa_hutang)->toBe(6000000.0)
        ->and($po->persentaseDiterima())->toBe(60);

    // Trying to receive 50 (> remaining 40) MUST fail
    expect(fn () => $this->receiveAction->execute(
        pembelian: $po,
        userId: $this->owner->id,
        receivedItems: [$detail->id => 50]
    ))->toThrow(InvalidArgumentException::class);

    // Receive remaining 40 -> becomes Received 100%
    $this->receiveAction->execute(
        pembelian: $po,
        userId: $this->owner->id,
        noSuratJalan: 'SJ-40',
        receivedItems: [$detail->id => 40]
    );

    $po->refresh();
    expect($po->status)->toBe(StatusPembelian::Received)
        ->and((float) $po->nilai_diterima)->toBe(10000000.0)
        ->and((float) $po->sisa_hutang)->toBe(10000000.0)
        ->and((float) Stok::where('produk_id', $this->barang1->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(100.0);
});

test('PARTIAL 5: CloseRemainingPOAction adjusts Partial PO to received goods only and marks Received', function () {
    $this->actingAs($this->manager);

    $po = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->manager->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000], // 1 jt (never arrives)
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 200000], // 2 jt (arrives 6 pcs = 1.2 jt)
        ],
    ]);

    $d1 = $po->details->firstWhere('produk_id', $this->barang1->id);
    $d2 = $po->details->firstWhere('produk_id', $this->barang2->id);

    $this->receiveAction->execute(
        pembelian: $po,
        userId: $this->manager->id,
        receivedItems: [$d1->id => 0, $d2->id => 6]
    );

    // Manager closes remaining PO via Livewire modal
    Livewire::test(PembelianDetail::class, ['id' => $po->id])
        ->call('openCloseRemainingModal')
        ->assertSet('showCloseRemainingModal', true)
        ->set('close_alasan', 'Pabrik konfirmasi motif discontinue')
        ->call('processCloseRemaining')
        ->assertSet('showCloseRemainingModal', false);

    $po->refresh();
    expect($po->status)->toBe(StatusPembelian::Received)
        ->and((float) $po->total)->toBe(1200000.0)
        ->and((float) $po->nilai_diterima)->toBe(1200000.0)
        ->and((float) $po->sisa_hutang)->toBe(1200000.0)
        ->and($po->details()->count())->toBe(1)
        ->and((float) $po->details()->first()->jumlah)->toBe(6.0)
        ->and($po->keterangan)->toContain('Pabrik konfirmasi motif discontinue');

    // Staff Gudang is blocked from closing remaining PO (no update_purchases)
    $this->actingAs($this->staffGudang);
    $po2 = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000],
        ],
    ]);
    $this->receiveAction->execute($po2, $this->owner->id, receivedItems: [$po2->details->first()->id => 4]);

    Livewire::test(PembelianDetail::class, ['id' => $po2->id])
        ->call('openCloseRemainingModal')
        ->assertForbidden();
});

test('PARTIAL 6: Cancelling a Partial PO reverts ONLY physically received stock and zeroes debt', function () {
    $po = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000],
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 200000],
        ],
    ]);

    $d1 = $po->details->firstWhere('produk_id', $this->barang1->id);
    $d2 = $po->details->firstWhere('produk_id', $this->barang2->id);

    // Receive only 4 of Barang 2
    $this->receiveAction->execute($po, $this->owner->id, receivedItems: [$d1->id => 0, $d2->id => 4]);
    expect((float) Stok::where('produk_id', $this->barang2->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(4.0);

    // Cancel the Partial PO -> must revert 4 (not 10!) and succeed cleanly
    $cancelled = $this->cancelAction->execute($po->fresh(), 'Retur batal semua', $this->owner->id);

    expect($cancelled->status)->toBe(StatusPembelian::Cancelled)
        ->and((float) $cancelled->sisa_hutang)->toBe(0.0)
        ->and((float) Stok::where('produk_id', $this->barang2->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(0.0);
});

test('PARTIAL 7: Cross-supplier backorder injection is strictly blocked', function () {
    $poOther = $this->createAction->execute([
        'supplier_id' => $this->otherSupplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 5, 'harga_beli_satuan' => 100000],
        ],
    ]);

    $poMain = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Ordered,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 5, 'harga_beli_satuan' => 200000],
        ],
    ]);

    expect(fn () => $this->receiveAction->execute(
        pembelian: $poMain,
        userId: $this->owner->id,
        receivedItems: [$poMain->details->first()->id => 5],
        backorderItems: [$poOther->id => [$poOther->details->first()->id => 5]]
    ))->toThrow(InvalidArgumentException::class, 'bukan milik supplier yang sama');
});

test('PARTIAL 8: PembelianCreate auto-detects pending PO backorders on supplier selection and receives them together in Langsung Terima mode', function () {
    $this->actingAs($this->owner);

    // PO #1 (Partial): Barang 1 undelivered (10 dus @ 100k), Barang 2 already received
    $po1 = $this->createAction->execute([
        'supplier_id' => $this->supplier->id,
        'tanggal' => now()->subDays(6)->toDateString(),
        'status' => StatusPembelian::Ordered,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'user_id' => $this->owner->id,
        'items' => [
            ['produk_id' => $this->barang1->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000],
            ['produk_id' => $this->barang2->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 5, 'harga_beli_satuan' => 200000],
        ],
    ]);

    $d1 = $po1->details->firstWhere('produk_id', $this->barang1->id);
    $d2 = $po1->details->firstWhere('produk_id', $this->barang2->id);
    $this->receiveAction->execute($po1, $this->owner->id, receivedItems: [$d1->id => 0, $d2->id => 5]);

    // Now staff creates a new "Langsung Terima" purchase from the same supplier and checks the PO #1 backorder
    Livewire::test(PembelianCreate::class)
        ->set('supplier_id', $this->supplier->id)
        ->assertSee('Masih Ada Sisa Barang Belum Datang dari PO Lama')
        ->assertSee($po1->no_pembelian)
        ->assertSee('Barang 1 - Vifon Motif Kayu')
        ->call('fillCreateBackorderPo', $po1->id)
        ->set('status', 'received')
        ->set('status_pembayaran', 'tempo')
        ->set('tanggal_jatuh_tempo', now()->addDays(14)->toDateString())
        ->set('no_surat_jalan', 'SJ-GABUNG-CREATE')
        ->set('items', [
            [
                'produk_id' => $this->barang4->id,
                'gudang_id' => $this->gudang->id,
                'jumlah' => 15,
                'harga_beli_satuan' => 50000,
                'subtotal' => 750000,
            ],
        ])
        ->call('save')
        ->assertHasNoErrors();

    $po1->refresh();
    expect($po1->status)->toBe(StatusPembelian::Received)
        ->and((float) $po1->nilai_diterima)->toBe(2000000.0)
        ->and((float) $po1->sisa_hutang)->toBe(2000000.0)
        ->and($po1->penerimaan()->count())->toBe(2)
        ->and((float) Stok::where('produk_id', $this->barang1->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(10.0)
        ->and((float) Stok::where('produk_id', $this->barang4->id)->where('gudang_id', $this->gudang->id)->value('jumlah'))->toBe(15.0);
});
