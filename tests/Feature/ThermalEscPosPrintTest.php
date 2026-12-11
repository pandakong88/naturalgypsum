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
        ->assertSee('Anda Hemat Diskon:');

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
        ->and($decoded)->toContain('   2 lbr x 112.000 (Disc -4.000)')
        ->and($decoded)->toContain('Rp 220.000')
        ->and($decoded)->toContain('Anda Hemat Diskon:')
        ->and($decoded)->toContain('Rp 235.000')
        ->and($decoded)->toContain('Rp 15.000')
        ->and($decoded)->not->toContain('lbr eceran')
        ->and($decoded)->toContain('[LUNAS]')
        ->and($decoded)->toContain("\x1DV\x42\x00");

    // Halaman Preview Browser Surat Jalan Thermal (bisa dilihat & dicetak di PC lokal maupun tablet)
    $this->actingAs($this->owner)
        ->get(route('penjualan.print.surat-jalan-thermal', $penjualan))
        ->assertOk()
        ->assertSee('SURAT JALAN / SLIP MUAT')
        ->assertSee('SJ-INV-RAWBT-001')
        ->assertSee('[GUDANG: Gudang Utama]')
        ->assertSee('QTY: 2 lbr')
        ->assertDontSee('Rp 220.000')
        ->assertDontSee('Rp 235.000');

    // Surat Jalan Thermal RawBT: harus tanpa harga & memiliki auto-cut
    $resSj = $this->actingAs($this->owner)
        ->getJson(route('penjualan.print.surat-jalan.rawbt', ['penjualan' => $penjualan, 'width' => 80]))
        ->assertOk();

    $decodedSj = base64_decode($resSj->json('base64'), true);
    expect($decodedSj)->toContain('SURAT JALAN / SLIP MUAT')
        ->and($decodedSj)->toContain('SJ-INV-RAWBT-001')
        ->and($decodedSj)->toContain('[GUDANG: Gudang Utama]')
        ->and($decodedSj)->toContain('QTY: 2 lbr')
        ->and($decodedSj)->toContain('TOTAL MUATAN FISIK:')
        ->and($decodedSj)->not->toContain('Rp 220.000')
        ->and($decodedSj)->not->toContain('Rp 235.000')
        ->and($decodedSj)->toContain("\x1DV\x42\x00");

    // Paket 1-Klik 3 Lembar Auto-Cut (default): 1 Struk Kasir + 2 Surat Jalan + 3x perintah potong (pakai bypass Owner karena sudah dicetak sebelumnya)
    $resPaket = $this->actingAs($this->owner)
        ->postJson(route('penjualan.print.thermal-paket.rawbt', $penjualan), [
            'width' => 80,
            'bypass_reason' => 'Verifikasi cetak paket 3 lembar',
        ])
        ->assertOk();

    $decodedPaket = base64_decode($resPaket->json('base64'), true);
    expect($decodedPaket)->toContain('INV-RAWBT-001')
        ->and(substr_count($decodedPaket, 'SURAT JALAN / SLIP MUAT'))->toBe(2)
        ->and($decodedPaket)->toContain('RANGKAP 1 - ARSIP GUDANG')
        ->and($decodedPaket)->toContain('RANGKAP 2 - PENERIMA')
        ->and(substr_count($decodedPaket, "\x1DV\x42\x00"))->toBe(3);

    // Opsi sj_copies=1 tetap didukung jika dibutuhkan (1 Struk + 1 SJ = 2x potong)
    $resPaket1Sj = $this->actingAs($this->owner)
        ->postJson(route('penjualan.print.thermal-paket.rawbt', $penjualan), [
            'width' => 80,
            'sj_copies' => 1,
            'bypass_reason' => 'Verifikasi cetak paket 1 SJ',
        ])
        ->assertOk();

    $decodedPaket1Sj = base64_decode($resPaket1Sj->json('base64'), true);
    expect(substr_count($decodedPaket1Sj, 'SURAT JALAN / SLIP MUAT'))->toBe(1)
        ->and(substr_count($decodedPaket1Sj, "\x1DV\x42\x00"))->toBe(2);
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

test('surat jalan menghitung total muatan fisik per satuan dengan akurat untuk plafon PVC meter lari dan satuan campuran', function () {
    $gudang = Gudang::factory()->create(['nama_gudang' => 'Toko Utama']);
    $pelanggan = Pelanggan::factory()->create(['nama' => 'Pelanggan Umum / Tunai', 'kontak' => '-']);
    $kategori = Kategori::factory()->create();
    $merek = Merek::factory()->create();

    $pvc6m = Produk::factory()->create([
        'nama' => 'Plafon PVC Vifon 17 (6m)',
        'kode_katalog' => 'PVC-VF-17-6M',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 6,
        'isi_per_kemasan' => 15,
    ]);
    $pvc4m = Produk::factory()->create([
        'nama' => 'Plafon PVC Vifon 18 (4m)',
        'kode_katalog' => 'PVC-VF-18-4M',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 4,
        'isi_per_kemasan' => 15,
    ]);
    $pvc5m = Produk::factory()->create([
        'nama' => 'Plafon PVC Vifon 18 (5m)',
        'kode_katalog' => 'PVC-VF-18-5M',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Meter,
        'panjang_meter' => 5,
        'isi_per_kemasan' => 15,
    ]);
    $hollow = Produk::factory()->create([
        'nama' => 'Hollow PVC H10',
        'kode_katalog' => 'HLW-H10',
        'kategori_id' => $kategori->id,
        'merek_id' => $merek->id,
        'satuan' => SatuanProduk::Batang,
    ]);

    $penjualan = Penjualan::factory()->create([
        'no_penjualan' => 'PJ-SJ-FISIK-01',
        'pelanggan_id' => $pelanggan->id,
        'gudang_id' => $gudang->id,
        'user_id' => $this->owner->id,
        'total_akhir' => 300000,
    ]);

    DetailPenjualan::create(['penjualan_id' => $penjualan->id, 'produk_id' => $pvc6m->id, 'gudang_id' => $gudang->id, 'jumlah' => 6, 'harga_satuan' => 10000, 'nilai_diskon' => 0, 'subtotal' => 60000]);
    DetailPenjualan::create(['penjualan_id' => $penjualan->id, 'produk_id' => $pvc4m->id, 'gudang_id' => $gudang->id, 'jumlah' => 4, 'harga_satuan' => 10000, 'nilai_diskon' => 0, 'subtotal' => 40000]);
    DetailPenjualan::create(['penjualan_id' => $penjualan->id, 'produk_id' => $pvc5m->id, 'gudang_id' => $gudang->id, 'jumlah' => 5, 'harga_satuan' => 10000, 'nilai_diskon' => 0, 'subtotal' => 50000]);

    // 3 lembar PVC (6m + 4m + 5m = 15m) harus dibaca "3 lbr (15 m)", bukan "15 unit"
    $ringkasanPvc = $penjualan->fresh('details.produk')->getRingkasanMuatanFisik();
    expect($ringkasanPvc['total_jenis'])->toBe(3)
        ->and($ringkasanPvc['summary_text'])->toBe('3 lbr (15 m)');

    // Cek output ESC/POS & preview HTML Surat Jalan Thermal
    $resSj = $this->actingAs($this->owner)
        ->getJson(route('penjualan.print.surat-jalan.rawbt', ['penjualan' => $penjualan, 'width' => 80]))
        ->assertOk();

    $decoded = base64_decode($resSj->json('base64'), true);
    expect($decoded)->toContain('QTY: 1 lbr (6 m)')
        ->and($decoded)->toContain('QTY: 1 lbr (4 m)')
        ->and($decoded)->toContain('QTY: 1 lbr (5 m)')
        ->and($decoded)->toContain('3 macam')
        ->and($decoded)->toContain('3 lbr (15 m)')
        ->and($decoded)->not->toContain('15 unit')
        ->and($decoded)->not->toContain('Kontak:')
        ->and($decoded)->not->toContain('lbr eceran');

    $this->actingAs($this->owner)
        ->post(route('penjualan.print.surat-jalan-thermal', $penjualan), ['bypass_reason' => 'Preview kalibrasi SJ'])
        ->assertOk()
        ->assertSee('QTY: 1 lbr (6 m)')
        ->assertSee('3 lbr (15 m)')
        ->assertDontSee('Kontak:');

    // Tambah 5 batang Hollow -> campuran satuan tampil terpisah rapi: "3 lbr (15 m), 5 btg"
    DetailPenjualan::create(['penjualan_id' => $penjualan->id, 'produk_id' => $hollow->id, 'gudang_id' => $gudang->id, 'jumlah' => 5, 'harga_satuan' => 30000, 'nilai_diskon' => 0, 'subtotal' => 150000]);

    $ringkasanCampur = $penjualan->fresh('details.produk')->getRingkasanMuatanFisik();
    expect($ringkasanCampur['total_jenis'])->toBe(4)
        ->and($ringkasanCampur['summary_text'])->toBe('3 lbr (15 m), 5 btg');

    $this->actingAs($this->owner)
        ->post(route('penjualan.print.surat-jalan', $penjualan), ['bypass_reason' => 'Verifikasi cetak SJ A4'])
        ->assertOk()
        ->assertSee('3 lbr (15 m), 5 btg');
});
