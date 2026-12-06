<?php

use App\Domains\Catalog\Enums\SatuanProduk;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Kategori;
use App\Domains\Catalog\Models\Merek;
use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Receivables\Enums\MetodePembayaran;
use App\Domains\Receivables\Models\AlokasiPembayaran;
use App\Domains\Receivables\Models\Pembayaran;
use App\Domains\Sales\Enums\StatusPembayaran;
use App\Domains\Sales\Models\DetailPenjualan;
use App\Domains\Sales\Models\Penjualan;
use App\Livewire\Admin\ProfilPerusahaanIndex;
use App\Models\User;
use Database\Seeders\ProfilPerusahaanSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(ProfilPerusahaanSeeder::class);

    $this->owner = User::factory()->create(['name' => 'Owner Kasir']);
    $this->owner->assignRole('Owner');

    $this->unprivileged = User::factory()->create(['name' => 'Tanpa Akses']);
});

test('endpoint tes cetak thermal RawBT menghasilkan payload ESC/POS 80mm dan 58mm beserta auto-cut', function () {
    $this->actingAs($this->owner);

    $res80 = $this->getJson(route('printer.thermal.test-rawbt', ['width' => 80]))
        ->assertOk()
        ->assertJsonStructure(['base64', 'intent_url', 'direct_url', 'width_mm', 'columns'])
        ->assertJson([
            'width_mm' => 80,
            'columns' => 48,
        ]);

    $intentUrl = $res80->json('intent_url');
    expect($intentUrl)->toStartWith('intent:base64,')
        ->and($intentUrl)->toEndWith('#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;');

    $decoded80 = base64_decode($res80->json('base64'), true);
    expect($decoded80)->toContain("\x1B@")
        ->and($decoded80)->toContain("\x1Dv\x30\x00")
        ->and($decoded80)->toContain('TES PRINTER THERMAL')
        ->and($decoded80)->toContain('80mm (48 kol)')
        ->and($decoded80)->toContain("\x1DV\x42\x00");

    $res58 = $this->getJson(route('printer.thermal.test-rawbt', ['width' => 58]))
        ->assertOk()
        ->assertJson([
            'width_mm' => 58,
            'columns' => 32,
        ]);

    $decoded58 = base64_decode($res58->json('base64'), true);
    expect($decoded58)->toContain('58mm (32 kol)')
        ->and($decoded58)->toContain("\x1DV\x42\x00");
});

test('tamu tidak dapat mengakses endpoint thermal RawBT', function () {
    $this->get(route('printer.thermal.test-rawbt'))
        ->assertRedirect(route('login'));
});

test('endpoint thermal RawBT penjualan menghasilkan struk ESC/POS lengkap dan memeriksa otorisasi', function () {
    $gudang = Gudang::factory()->create(['nama_gudang' => 'Gudang Utama']);
    $pelanggan = Pelanggan::factory()->create(['nama' => 'Pak Budi Proyek']);
    $kategori = Kategori::factory()->create();
    $merek = Merek::factory()->create();
    $produk = Produk::factory()->create([
        'nama' => 'Boardpanel Vifon 30cm CA-303',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Lembar,
        'kemasan' => 'Dus',
        'isi_per_kemasan' => 10,
    ]);

    $penjualan = Penjualan::factory()->create([
        'no_penjualan' => 'INV-RAWBT-001',
        'pelanggan_id' => $pelanggan->id,
        'gudang_id' => $gudang->id,
        'user_id' => $this->owner->id,
        'biaya_ongkir' => 15000,
        'total_akhir' => 235000,
        'total_dibayar' => 250000,
        'sisa_piutang' => 0,
        'metode_pembayaran' => 'tunai',
        'status_pembayaran' => StatusPembayaran::Lunas,
    ]);

    DetailPenjualan::create([
        'penjualan_id' => $penjualan->id,
        'produk_id' => $produk->id,
        'gudang_id' => $gudang->id,
        'jumlah' => 2,
        'harga_satuan' => 112000,
        'nilai_diskon' => 4000,
        'subtotal' => 220000,
    ]);

    // Unauthorized user ditolak 403
    $this->actingAs($this->unprivileged)
        ->getJson(route('penjualan.print.thermal.rawbt', $penjualan))
        ->assertForbidden();

    // Authorized user dapat halaman thermal + tombol RawBT & endpoint JSON
    $this->actingAs($this->owner)
        ->get(route('penjualan.print.thermal', $penjualan))
        ->assertOk()
        ->assertSee('Cetak Langsung Thermal (RawBT + Auto-Cut)')
        ->assertSee('INV-RAWBT-001')
        ->assertSee('Total Diskon (Hemat):');

    $res = $this->actingAs($this->owner)
        ->getJson(route('penjualan.print.thermal.rawbt', ['penjualan' => $penjualan, 'width' => 80]))
        ->assertOk()
        ->assertJson([
            'width_mm' => 80,
            'columns' => 48,
        ]);

    $decoded = base64_decode($res->json('base64'), true);
    expect($decoded)->toContain('INV-RAWBT-001')
        ->and($decoded)->toContain('Pak Budi Proyek')
        ->and($decoded)->toContain('1. Boardpanel Vifon 30cm CA-303')
        ->and($decoded)->toContain('   2 lbr x 112.000')
        ->and($decoded)->toContain('Rp 224.000')
        ->and($decoded)->toContain('-Rp 4.000')
        ->and($decoded)->toContain('Total Diskon (Hemat):')
        ->and($decoded)->toContain('Rp 235.000')
        ->and($decoded)->toContain('Rp 15.000')
        ->and($decoded)->not->toContain('lbr eceran')
        ->and($decoded)->toContain('[LUNAS]')
        ->and($decoded)->toContain("\x1DV\x42\x00");
});

test('endpoint thermal RawBT pembayaran menghasilkan kuitansi ESC/POS lengkap', function () {
    $gudang = Gudang::factory()->create();
    $pelanggan = Pelanggan::factory()->create(['nama' => 'CV Mandor Jaya']);

    $penjualan = Penjualan::factory()->create([
        'no_penjualan' => 'INV-PAY-RAWBT-01',
        'pelanggan_id' => $pelanggan->id,
        'gudang_id' => $gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 500000,
        'total_dibayar' => 200000,
        'sisa_piutang' => 300000,
        'status_pembayaran' => StatusPembayaran::Sebagian,
    ]);

    $pembayaran = Pembayaran::create([
        'no_pembayaran' => 'PAY-RAWBT-001',
        'pelanggan_id' => $pelanggan->id,
        'tanggal' => now()->toDateString(),
        'jumlah_bayar' => 200000,
        'metode' => MetodePembayaran::Tunai,
        'user_id' => $this->owner->id,
        'created_by' => $this->owner->id,
        'catatan' => 'Cicilan tahap 1',
    ]);

    AlokasiPembayaran::create([
        'pembayaran_id' => $pembayaran->id,
        'penjualan_id' => $penjualan->id,
        'jumlah_dialokasikan' => 200000,
    ]);

    $this->actingAs($this->unprivileged)
        ->getJson(route('pembayaran.print.thermal.rawbt', $pembayaran))
        ->assertForbidden();

    $this->actingAs($this->owner)
        ->get(route('pembayaran.print.thermal', $pembayaran))
        ->assertOk()
        ->assertSee('Cetak Langsung Thermal (RawBT + Auto-Cut)')
        ->assertSee('PAY-RAWBT-001');

    $res = $this->actingAs($this->owner)
        ->getJson(route('pembayaran.print.thermal.rawbt', ['pembayaran' => $pembayaran, 'width' => 80]))
        ->assertOk()
        ->assertJson([
            'width_mm' => 80,
            'columns' => 48,
        ]);

    $decoded = base64_decode($res->json('base64'), true);
    expect($decoded)->toContain('PAY-RAWBT-001')
        ->and($decoded)->toContain('CV Mandor Jaya')
        ->and($decoded)->toContain('INV-PAY-RAWBT-01')
        ->and($decoded)->toContain('Rp 200.000')
        ->and($decoded)->toContain('Cicilan tahap 1')
        ->and($decoded)->toContain("\x1DV\x42\x00");
});

test('halaman profil perusahaan menampilkan panel pengaturan dan tes printer thermal RawBT', function () {
    $this->actingAs($this->owner);

    Livewire::test(ProfilPerusahaanIndex::class)
        ->assertOk()
        ->assertSee('Pengaturan & Tes Printer Thermal (RawBT Android)')
        ->assertSee('Tes Cetak Printer (RawBT)')
        ->assertSee('80mm (48 Kolom');
});
