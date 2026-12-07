<?php

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Actions\CreatePembelianAction;
use App\Domains\Purchasing\Actions\RecordBatchPembayaranPembelianAction;
use App\Domains\Purchasing\Actions\RecordPembayaranPembelianAction;
use App\Domains\Purchasing\Enums\StatusPembayaranPembelian;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Livewire\Purchasing\HutangSupplierIndex;
use App\Livewire\Purchasing\PembelianDetail;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);

    $this->owner = User::factory()->create();
    $this->owner->assignRole('Owner');

    $this->staffGudang = User::factory()->create();
    $this->staffGudang->assignRole('Staff Gudang');

    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);
    $this->kategori = Kategori::factory()->create(['nama_kategori' => 'Plafon PVC']);
    $this->merek = Merek::factory()->create(['nama_merek' => 'Vifon']);
    $this->produk = Produk::factory()->create([
        'kategori_id' => $this->kategori->id,
        'merek_id' => $this->merek->id,
        'harga_beli' => 100000,
    ]);

    $this->supplierA = Supplier::factory()->create([
        'nama_supplier' => 'PT Vifon Indo Prima',
        'nama_bank' => 'BCA',
        'no_rekening' => '8881234567',
        'atas_nama_rekening' => 'PT Vifon Indo Prima',
    ]);

    $this->supplierB = Supplier::factory()->create([
        'nama_supplier' => 'CV Jayaboard Nusantara',
    ]);

    $this->action = app(CreatePembelianAction::class);
});

test('HutangSupplier routes enforce view_purchases and view_purchase_prices permissions', function () {
    $this->actingAs($this->staffGudang);

    $this->get(route('hutang-supplier.index'))->assertForbidden();
    $this->get(route('hutang-supplier.print.all'))->assertForbidden();
    $this->get(route('hutang-supplier.print.supplier', $this->supplierA))->assertForbidden();

    $this->actingAs($this->owner);

    $this->get(route('hutang-supplier.index'))->assertOk()->assertSee('Hutang Supplier');
    $this->get(route('hutang-supplier.print.all'))->assertOk()->assertSee('Rekap Hutang Seluruh Supplier');
    $this->get(route('hutang-supplier.print.supplier', $this->supplierA))->assertOk()->assertSee('PT Vifon Indo Prima');
});

test('HutangSupplierIndex accurately computes due-date buckets and filters suppliers', function () {
    $this->actingAs($this->owner);

    // Supplier A: Overdue Rp 2.000.000
    $this->action->execute([
        'supplier_id' => $this->supplierA->id,
        'tanggal' => now()->subDays(20)->toDateString(),
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 20, 'harga_beli_satuan' => 100000]],
    ]);

    // Supplier B: Due in 4 days (due_soon) Rp 1.500.000
    $this->action->execute([
        'supplier_id' => $this->supplierB->id,
        'tanggal' => now()->subDays(5)->toDateString(),
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->addDays(4)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 15, 'harga_beli_satuan' => 100000]],
    ]);

    $component = Livewire::test(HutangSupplierIndex::class)
        ->assertSee('PT Vifon Indo Prima')
        ->assertSee('CV Jayaboard Nusantara')
        ->assertSee('8881234567');

    $kpi = $component->viewData('kpi');
    expect($kpi['totalHutang'])->toBe(3500000.0)
        ->and($kpi['overdueAmount'])->toBe(2000000.0)
        ->and($kpi['overdueCount'])->toBe(1)
        ->and($kpi['dueSoonAmount'])->toBe(1500000.0)
        ->and($kpi['dueSoonCount'])->toBe(1);

    // Filter overdue bucket -> shows only Supplier A
    $component->call('setDueBucket', 'overdue')
        ->assertSee('PT Vifon Indo Prima')
        ->assertDontSee('CV Jayaboard Nusantara');

    // Filter due_soon bucket -> shows only Supplier B
    $component->call('setDueBucket', 'due_soon')
        ->assertSee('CV Jayaboard Nusantara')
        ->assertDontSee('PT Vifon Indo Prima');
});

test('HutangSupplierIndex batch multi-invoice payment allocates FIFO and settles multiple invoices atomically', function () {
    $this->actingAs($this->owner);

    // Invoice 1 (older due date): Rp 2.000.000 (overdue)
    $inv1 = $this->action->execute([
        'supplier_id' => $this->supplierA->id,
        'tanggal' => now()->subDays(20)->toDateString(),
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->subDays(4)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 20, 'harga_beli_satuan' => 100000]],
    ]);

    // Invoice 2 (newer due date): Rp 2.500.000 (due in 10 days)
    $inv2 = $this->action->execute([
        'supplier_id' => $this->supplierA->id,
        'tanggal' => now()->subDays(2)->toDateString(),
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->addDays(10)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 25, 'harga_beli_satuan' => 100000]],
    ]);

    $component = Livewire::test(HutangSupplierIndex::class)
        ->call('openBatchPaymentModal', $this->supplierA->id)
        ->assertSet('isBatchModalOpen', true);

    // Test "Jatuh Tempo" quick button -> allocates only Invoice 1 (Rp 2.000.000)
    $component->call('setBatchOverdueOnly');
    expect((float) $component->get("batchAllocations.{$inv1->id}.nominal"))->toBe(2000000.0)
        ->and($component->get("batchAllocations.{$inv2->id}.nominal"))->toBe('');

    // Now type Rp 3.000.000 transfer -> Auto FIFO allocates Rp 2.000.000 to Invoice 1 + Rp 1.000.000 to Invoice 2
    $component->set('batchTotalNominal', 3000000)
        ->set('batchMetodePembayaran', 'transfer')
        ->set('batchKeterangan', 'Transfer BCA Ref #9911')
        ->call('processBatchPayment')
        ->assertHasNoErrors()
        ->assertSet('isBatchModalOpen', false);

    $inv1->refresh();
    $inv2->refresh();

    expect($inv1->status_pembayaran)->toBe(StatusPembayaranPembelian::Lunas)
        ->and((float) $inv1->sisa_hutang)->toBe(0.0)
        ->and($inv2->status_pembayaran)->toBe(StatusPembayaranPembelian::Sebagian)
        ->and((float) $inv2->nominal_bayar)->toBe(1000000.0)
        ->and((float) $inv2->sisa_hutang)->toBe(1500000.0)
        ->and($inv1->pembayaran()->first()->keterangan)->toContain('[Transfer Gabungan]');
});

test('HutangSupplier print views render accurate debt summary and bank details', function () {
    $this->actingAs($this->owner);

    $inv = $this->action->execute([
        'supplier_id' => $this->supplierA->id,
        'tanggal' => now()->subDays(10)->toDateString(),
        'no_faktur_supplier' => 'INV-VIFON-7788',
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->subDays(1)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 12, 'harga_beli_satuan' => 100000]],
    ]);

    $this->get(route('hutang-supplier.print.supplier', $this->supplierA))
        ->assertOk()
        ->assertSee($inv->no_pembelian)
        ->assertSee('INV-VIFON-7788')
        ->assertSee('8881234567')
        ->assertSee('1.200.000')
        ->assertSee('Satu Juta Dua Ratus Ribu Rupiah');

    $this->get(route('hutang-supplier.print.all'))
        ->assertOk()
        ->assertSee('PT Vifon Indo Prima')
        ->assertSee('1.200.000');
});

test('All 5 roles and payment security guards enforce exact RBAC and prevent overpay or cancelled invoice payment', function () {
    $manager = User::factory()->create();
    $manager->assignRole('Manager');

    $staffPenjualan = User::factory()->create();
    $staffPenjualan->assignRole('Staff Penjualan');

    $staffProduksi = User::factory()->create();
    $staffProduksi->assignRole('Staff Produksi');

    // 1. Staff Penjualan, Staff Gudang, Staff Produksi are strictly blocked (403)
    foreach ([$this->staffGudang, $staffPenjualan, $staffProduksi] as $blockedUser) {
        $this->actingAs($blockedUser);
        $this->get(route('hutang-supplier.index'))->assertForbidden();
        $this->get(route('hutang-supplier.print.all'))->assertForbidden();
        $this->get(route('hutang-supplier.print.supplier', $this->supplierA))->assertForbidden();
    }

    // 2. Manager CAN view Hutang Supplier & record payments, but CANNOT void/delete a recorded payment (Owner only)
    $this->actingAs($manager);
    $this->get(route('hutang-supplier.index'))->assertOk();

    $inv = $this->action->execute([
        'supplier_id' => $this->supplierA->id,
        'tanggal' => now()->toDateString(),
        'status' => StatusPembelian::Received,
        'status_pembayaran' => StatusPembayaranPembelian::Tempo,
        'tanggal_jatuh_tempo' => now()->addDays(14)->toDateString(),
        'user_id' => $this->owner->id,
        'items' => [['produk_id' => $this->produk->id, 'gudang_id' => $this->gudang->id, 'jumlah' => 10, 'harga_beli_satuan' => 100000]],
    ]);

    // Manager records Rp 400.000 via batch modal (also tests excess cap: typing 5.000.000 caps cleanly to 1.000.000)
    $mgrComponent = Livewire::test(HutangSupplierIndex::class)
        ->call('openBatchPaymentModal', $this->supplierA->id)
        ->set('batchTotalNominal', 5000000);

    expect((float) $mgrComponent->get('batchTotalNominal'))->toBe(1000000.0);

    $mgrComponent->set('batchTotalNominal', 400000)
        ->call('processBatchPayment')
        ->assertHasNoErrors();

    $payment = $inv->fresh()->pembayaran()->first();
    expect($payment)->not->toBeNull();

    // Manager trying to delete that payment in PembelianDetail gets 403 Forbidden
    Livewire::test(PembelianDetail::class, ['id' => $inv->id])
        ->call('openDeletePaymentModal', $payment->id)
        ->assertForbidden();

    // 3. Direct batch action rejects duplicate invoice overpay and cancelled invoice payment
    $batchAction = app(RecordBatchPembayaranPembelianAction::class);

    // Remaining debt is Rp 600.000; duplicate invoice entries summing to Rp 800.000 must throw!
    expect(fn () => $batchAction->execute(
        supplier: $this->supplierA,
        allocations: [
            ['pembelian_id' => $inv->id, 'nominal' => 400000],
            ['pembelian_id' => $inv->id, 'nominal' => 400000],
        ],
        tanggalBayar: now()->toDateString(),
        userId: $this->owner->id
    ))->toThrow(InvalidArgumentException::class);

    // Cancelled invoice cannot be paid even directly via RecordPembayaranPembelianAction
    $inv->update(['status' => StatusPembelian::Cancelled]);
    $singleAction = app(RecordPembayaranPembelianAction::class);

    expect(fn () => $singleAction->execute(
        pembelian: $inv->fresh(),
        nominal: 100000,
        tanggalBayar: now()->toDateString(),
        userId: $this->owner->id
    ))->toThrow(InvalidArgumentException::class);
});
