<?php

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Enums\PrintApprovalStatus;
use App\Domains\Audit\Models\DocumentPrintLog;
use App\Domains\Audit\Models\PrintApprovalRequest;
use App\Domains\Audit\Services\DocumentPrintGuardService;
use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Sales\Enums\StatusPembayaran;
use App\Domains\Sales\Models\DetailPenjualan;
use App\Domains\Sales\Models\Penjualan;
use App\Livewire\Admin\PrintApprovalIndex;
use App\Livewire\Sales\PenjualanDetail;
use App\Models\User;
use Database\Seeders\ProfilPerusahaanSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(ProfilPerusahaanSeeder::class);

    $this->owner = User::factory()->create(['name' => 'Owner Toko']);
    $this->owner->assignRole('Owner');

    $this->manager = User::factory()->create(['name' => 'Manager Toko']);
    $this->manager->assignRole('Manager');

    $this->kasir = User::factory()->create(['name' => 'Kasir Andi']);
    $this->kasir->assignRole('Staff Penjualan');

    $this->gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);
    $this->pelanggan = Pelanggan::factory()->create(['nama' => 'Pak Slamet Proyek']);
    $kategori = Kategori::factory()->create();
    $merek = Merek::factory()->create();
    $this->produk = Produk::factory()->create([
        'nama' => 'Gypsum Jaya Board 9mm',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Lembar,
    ]);
});

function createSampleSale(User $user, Gudang $gudang, Pelanggan $pelanggan, Produk $produk, string $noPenjualan = 'PJ-LOCK-001'): Penjualan
{
    $penjualan = Penjualan::factory()->create([
        'no_penjualan' => $noPenjualan,
        'pelanggan_id' => $pelanggan->id,
        'gudang_id' => $gudang->id,
        'user_id' => $user->id,
        'total_akhir' => 200000,
        'total_dibayar' => 200000,
        'sisa_piutang' => 0,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => StatusPembayaran::Lunas,
    ]);

    DetailPenjualan::create([
        'penjualan_id' => $penjualan->id,
        'produk_id' => $produk->id,
        'gudang_id' => $gudang->id,
        'jumlah' => 2,
        'harga_satuan' => 100000,
        'nilai_diskon' => 0,
        'subtotal' => 200000,
    ]);

    return $penjualan;
}

test('cetak ke-1 asli berhasil dan langsung mengunci lintas format antara struk thermal dan faktur A4', function () {
    $penjualan = createSampleSale($this->kasir, $this->gudang, $this->pelanggan, $this->produk, 'PJ-LOCK-001');

    // 1. Kasir cetak Struk Thermal pertama kali -> SUKSES (ASLI #1, tanpa stempel COPY)
    $res1 = $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.thermal.rawbt', $penjualan), ['width' => 80])
        ->assertOk()
        ->assertJson([
            'is_copy' => false,
            'print_number' => 1,
        ]);

    $decoded1 = base64_decode($res1->json('base64'), true);
    expect($decoded1)->toContain('PJ-LOCK-001')
        ->and($decoded1)->not->toContain('COPY / CETAK ULANG');

    // 2. Kasir coba cetak Struk Thermal ke-2 -> TERKUNCI (423)
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.thermal.rawbt', $penjualan), ['width' => 80])
        ->assertStatus(423)
        ->assertJson([
            'locked' => true,
            'document_group' => 'nota',
        ]);

    // 3. Kasir coba cetak Faktur A4 (beda format) -> TETAP TERKUNCI (tidak boleh cetak dobel beda format!)
    $this->actingAs($this->kasir)
        ->get(route('penjualan.print.faktur', $penjualan))
        ->assertOk()
        ->assertSee('Dokumen Terkunci (Batas Cetak 1x)')
        ->assertDontSee('GRAND TOTAL:');

    // 4. Surat Jalan masih 0x -> tetap bebas dicetak sebagai ASLI #1
    $this->actingAs($this->kasir)
        ->get(route('penjualan.print.surat-jalan', $penjualan))
        ->assertOk()
        ->assertSee('SURAT JALAN')
        ->assertSee('SJ-PJ-LOCK-001')
        ->assertDontSee('COPY #2');

    // 5. Surat Jalan ke-2 (lewat thermal RawBT) -> TERKUNCI (423)
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualan), ['width' => 80])
        ->assertStatus(423)
        ->assertJson([
            'locked' => true,
            'document_group' => 'surat_jalan',
        ]);

    expect(DocumentPrintLog::where('printable_id', $penjualan->id)->count())->toBe(2);
});

test('paket 1-klik menghabiskan kuota nota dan surat jalan sekaligus serta memblokir paket jika salah satu sudah tercetak', function () {
    $penjualanPaket = createSampleSale($this->kasir, $this->gudang, $this->pelanggan, $this->produk, 'PJ-PKT-001');

    // Cetak Paket #1 -> sukses dan langsung mencatat 2 log (nota #1 + surat_jalan #1)
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.thermal-paket.rawbt', $penjualanPaket), ['width' => 80])
        ->assertOk()
        ->assertJson(['is_copy' => false]);

    expect(DocumentPrintLog::where('printable_id', $penjualanPaket->id)->where('document_group', 'nota')->count())->toBe(1)
        ->and(DocumentPrintLog::where('printable_id', $penjualanPaket->id)->where('document_group', 'surat_jalan')->count())->toBe(1);

    // Semua cetak lanjutan terkunci
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.thermal-paket.rawbt', $penjualanPaket))->assertStatus(423);
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.thermal.rawbt', $penjualanPaket))->assertStatus(423);
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualanPaket))->assertStatus(423);

    // Kasus parsial: jika hanya Nota yang sudah dicetak, Paket terkunci tapi Surat Jalan sendiri tetap bebas
    $penjualanParsial = createSampleSale($this->kasir, $this->gudang, $this->pelanggan, $this->produk, 'PJ-PKT-002');
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.thermal.rawbt', $penjualanParsial))->assertOk();
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.thermal-paket.rawbt', $penjualanParsial))->assertStatus(423);
    $this->actingAs($this->kasir)->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualanParsial))->assertOk();
});

test('alur izin online owner menyetujui cetak ulang satu kali dengan stempel COPY lalu terkunci kembali', function () {
    $penjualan = createSampleSale($this->kasir, $this->gudang, $this->pelanggan, $this->produk, 'PJ-APP-001');

    // Cetak #1 oleh kasir
    $this->actingAs($this->kasir)
        ->get(route('penjualan.print.faktur', $penjualan))
        ->assertOk()
        ->assertSee('FAKTUR PENJUALAN')
        ->assertDontSee('COPY #2');

    // Kasir mengajukan izin online
    $reqRes = $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.request-reprint', $penjualan), [
            'document_group' => 'nota',
            'reason' => 'Kertas habis di tengah cetak',
        ])
        ->assertCreated()
        ->assertJsonStructure(['request_id', 'wa_url', 'approval_url', 'summary']);

    $requestId = $reqRes->json('request_id');
    expect(PrintApprovalRequest::find($requestId)->status)->toBe(PrintApprovalStatus::Pending);

    // Kasir tidak boleh buka halaman approval
    $this->actingAs($this->kasir)
        ->get(route('admin.izin-cetak.index'))
        ->assertForbidden();

    // Owner menyetujui via halaman PrintApprovalIndex
    $this->actingAs($this->owner);
    Livewire::test(PrintApprovalIndex::class)
        ->call('approve', $requestId)
        ->assertHasNoErrors();

    $approvedReq = PrintApprovalRequest::find($requestId);
    expect($approvedReq->status)->toBe(PrintApprovalStatus::Approved)
        ->and($approvedReq->approval_token)->toHaveLength(6);

    // Kasir cetak ulang Faktur A4 -> SUKSES dengan watermark COPY #2 + nama Owner
    $this->actingAs($this->kasir)
        ->get(route('penjualan.print.faktur', $penjualan))
        ->assertOk()
        ->assertSee('COPY #2')
        ->assertSee('Owner Toko');

    expect($approvedReq->fresh()->status)->toBe(PrintApprovalStatus::Used);

    // Kasir coba refresh / cetak #3 -> TERKUNCI LAGI!
    $this->actingAs($this->kasir)
        ->get(route('penjualan.print.faktur', $penjualan))
        ->assertOk()
        ->assertSee('Dokumen Terkunci (Batas Cetak 1x)');
});

test('alur kode token OTP 6 digit sekali pakai membuka cetak ulang thermal dengan stempel COPY dan langsung hangus', function () {
    $penjualan = createSampleSale($this->kasir, $this->gudang, $this->pelanggan, $this->produk, 'PJ-OTP-001');

    // Cetak #1 Asli
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualan), ['width' => 80])
        ->assertOk();

    // Owner menerbitkan token cepat 6 digit dari halaman Detail Penjualan
    $this->actingAs($this->owner);
    Livewire::test(PenjualanDetail::class, ['id' => $penjualan->id])
        ->call('openTokenModal', 'surat_jalan')
        ->set('tokenReason', 'Surat jalan basah kena hujan')
        ->call('generateQuickToken')
        ->assertHasNoErrors();

    $tokenReq = PrintApprovalRequest::where('printable_id', $penjualan->id)->latest()->first();
    expect($tokenReq)->not->toBeNull()
        ->and($tokenReq->status)->toBe(PrintApprovalStatus::Approved)
        ->and($tokenReq->approval_token)->toHaveLength(6);

    // Token salah ditolak 423
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualan), [
            'width' => 80,
            'approval_token' => '000000',
        ])
        ->assertStatus(423);

    // Token valid -> SUKSES cetak COPY #2 di ESC/POS
    $resCopy = $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualan), [
            'width' => 80,
            'approval_token' => $tokenReq->approval_token,
        ])
        ->assertOk()
        ->assertJson([
            'is_copy' => true,
            'print_number' => 2,
        ]);

    $decodedCopy = base64_decode($resCopy->json('base64'), true);
    expect($decodedCopy)->toContain('*** COPY / CETAK ULANG #2 ***')
        ->and($decodedCopy)->toContain('ACC: Owner Toko');

    // Token yang sama dicoba lagi -> HANGUS (423)!
    $this->actingAs($this->kasir)
        ->postJson(route('penjualan.print.surat-jalan.rawbt', $penjualan), [
            'width' => 80,
            'approval_token' => $tokenReq->approval_token,
        ])
        ->assertStatus(423);
});

test('owner dapat bypass cetak ulang langsung dengan alasan dan hak akses approval dapat didelegasikan lewat manajemen akses', function () {
    $penjualan = createSampleSale($this->owner, $this->gudang, $this->pelanggan, $this->produk, 'PJ-BYP-001');

    // Cetak #1 Asli
    $this->actingAs($this->owner)
        ->postJson(route('penjualan.print.thermal.rawbt', $penjualan), ['width' => 80])
        ->assertOk();

    // Tanpa bypass_reason -> tetap tertahan agar Owner konfirmasi alasan
    $this->actingAs($this->owner)
        ->postJson(route('penjualan.print.thermal.rawbt', $penjualan), ['width' => 80])
        ->assertStatus(423);

    // Dengan bypass_reason -> langsung cetak COPY #2
    $resBypass = $this->actingAs($this->owner)
        ->postJson(route('penjualan.print.thermal.rawbt', $penjualan), [
            'width' => 80,
            'bypass_reason' => 'Cetak ulang arsip pemilik',
        ])
        ->assertOk()
        ->assertJson([
            'is_copy' => true,
            'print_number' => 2,
        ]);

    $decodedBypass = base64_decode($resBypass->json('base64'), true);
    expect($decodedBypass)->toContain('*** COPY / CETAK ULANG #2 ***');

    // Manager default belum punya izin approve_reprint_requests
    $this->actingAs($this->manager)
        ->get(route('admin.izin-cetak.index'))
        ->assertForbidden();

    // Delegasikan lewat Manajemen Akses (Role Manager diberi approve_reprint_requests)
    $managerRole = Role::findByName('Manager', 'web');
    $managerRole->givePermissionTo('approve_reprint_requests');
    app()[PermissionRegistrar::class]->forgetCachedPermissions();

    $guard = app(DocumentPrintGuardService::class);
    $req = $guard->requestApproval($penjualan, DocumentPrintGroup::Nota, $this->kasir, 'Nota pelanggan hilang');

    // Sekarang Manager bisa membuka halaman Izin Cetak & menyetujui
    $this->actingAs($this->manager)
        ->get(route('admin.izin-cetak.index'))
        ->assertOk()
        ->assertSee('PJ-BYP-001');

    Livewire::actingAs($this->manager)
        ->test(PrintApprovalIndex::class)
        ->call('approve', $req->id)
        ->assertHasNoErrors();

    expect($req->fresh()->status)->toBe(PrintApprovalStatus::Approved)
        ->and($req->fresh()->reviewed_by)->toBe($this->manager->id);
});
