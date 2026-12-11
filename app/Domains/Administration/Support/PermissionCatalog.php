<?php

namespace App\Domains\Administration\Support;

class PermissionCatalog
{
    /**
     * Urutan kategori tampilan yang ramah pengguna (non-teknis).
     *
     * @var array<string, array{icon: string, description: string}>
     */
    public const GROUP_META = [
        'Dashboard Utama' => [
            'icon' => 'bi-speedometer2',
            'description' => 'Halaman ringkasan utama saat baru masuk ke aplikasi.',
        ],
        'Penjualan & Kasir' => [
            'icon' => 'bi-cart-check',
            'description' => 'Pembuatan nota penjualan, cetak faktur, diskon, dan pengaturan harga saat jual.',
        ],
        'Pembayaran & Piutang' => [
            'icon' => 'bi-cash-coin',
            'description' => 'Pencatatan uang masuk dari pelanggan, alokasi cicilan, dan penagihan piutang.',
        ],
        'Pembelian & Pengadaan' => [
            'icon' => 'bi-bag-plus',
            'description' => 'Pemesanan stok ke pabrik/supplier (PO) dan pencatatan barang masuk.',
        ],
        'Inventory & Transfer' => [
            'icon' => 'bi-boxes',
            'description' => 'Cek jumlah stok gudang, mutasi keluar-masuk, pindah gudang, dan stok opname.',
        ],
        'Master Data' => [
            'icon' => 'bi-database',
            'description' => 'Pengelolaan katalog produk, harga modal/jual, kategori, merek, gudang, supplier, dan pelanggan.',
        ],
        'Produksi' => [
            'icon' => 'bi-gear-wide-connected',
            'description' => 'Pencatatan hasil produksi barang jadi ke dalam stok gudang.',
        ],
        'Retur Barang' => [
            'icon' => 'bi-arrow-return-left',
            'description' => 'Pengembalian barang rusak/salah kirim dari pelanggan maupun ke supplier.',
        ],
        'Laporan & Analisis' => [
            'icon' => 'bi-file-earmark-bar-graph',
            'description' => 'Akses melihat laporan omset, stok, pembelian, piutang, dan kas masuk.',
        ],
        'Administrasi & Audit' => [
            'icon' => 'bi-shield-lock',
            'description' => 'Pengelolaan akun karyawan, pengaturan hak akses, profil toko, dan riwayat aktivitas.',
        ],
    ];

    /**
     * Deskripsi ramah pengguna untuk setiap Role standar toko.
     *
     * @var array<string, array{title: string, description: string, icon: string}>
     */
    public const ROLE_META = [
        'Owner' => [
            'title' => 'Pemilik Toko',
            'description' => 'Kontrol penuh atas seluruh menu, rahasia harga modal, laba, serta pengaturan keamanan hak akses.',
            'icon' => 'bi-award-fill',
        ],
        'Manager' => [
            'title' => 'Kepala Toko / Manajer',
            'description' => 'Mengawasi operasional harian, pembelian, penjualan, dan laporan tanpa bisa mengubah hak akses sistem.',
            'icon' => 'bi-briefcase-fill',
        ],
        'Staff Penjualan' => [
            'title' => 'Kasir & Admin Penjualan',
            'description' => 'Melayani transaksi penjualan, pencatatan pembayaran pelanggan, dan penagihan piutang.',
            'icon' => 'bi-cart-fill',
        ],
        'Staff Gudang' => [
            'title' => 'Petugas Gudang & Logistik',
            'description' => 'Mengelola stok fisik, transfer antar gudang, dan stok opname tanpa melihat harga beli/modal.',
            'icon' => 'bi-box-seam-fill',
        ],
        'Staff Produksi' => [
            'title' => 'Petugas Produksi',
            'description' => 'Mencatat hasil produksi barang jadi dan memantau ketersediaan stok bahan.',
            'icon' => 'bi-tools',
        ],
    ];

    /**
     * Kamus lengkap seluruh izin dalam Bahasa Indonesia yang mudah dipahami pengguna umum.
     *
     * @return array<string, array{label: string, description: string, group: string, sensitive?: bool, badge?: string}>
     */
    public static function definitions(): array
    {
        return [
            // Dashboard Utama
            'view_dashboard' => [
                'label' => 'Buka Halaman Dashboard',
                'description' => 'Melihat ringkasan kondisi toko di halaman utama setelah login.',
                'group' => 'Dashboard Utama',
            ],

            // Penjualan & Kasir
            'view_sales' => [
                'label' => 'Lihat Daftar Penjualan',
                'description' => 'Melihat riwayat transaksi penjualan, detail faktur, dan cetak nota.',
                'group' => 'Penjualan & Kasir',
            ],
            'create_sales' => [
                'label' => 'Buat Transaksi Penjualan Baru',
                'description' => 'Membuat nota penjualan baru untuk pelanggan/pemborong.',
                'group' => 'Penjualan & Kasir',
            ],
            'update_sales' => [
                'label' => 'Ubah Data Penjualan',
                'description' => 'Memperbarui informasi pengiriman atau keterangan pada transaksi penjualan.',
                'group' => 'Penjualan & Kasir',
            ],
            'cancel_sales' => [
                'label' => 'Batalkan Nota Penjualan',
                'description' => 'Membatalkan (void) faktur penjualan dan otomatis mengembalikan stok ke gudang.',
                'group' => 'Penjualan & Kasir',
                'sensitive' => true,
                'badge' => 'Batal Nota',
            ],
            'apply_sales_discount' => [
                'label' => 'Berikan Diskon Penjualan',
                'description' => 'Memberikan potongan harga atau diskon khusus saat membuat nota.',
                'group' => 'Penjualan & Kasir',
                'sensitive' => true,
                'badge' => 'Diskon',
            ],
            'override_sales_price' => [
                'label' => 'Ubah Harga Jual Secara Manual',
                'description' => 'Mengganti harga jual barang di luar harga standar katalog saat transaksi.',
                'group' => 'Penjualan & Kasir',
                'sensitive' => true,
                'badge' => 'Ubah Harga',
            ],
            'approve_reprint_requests' => [
                'label' => 'Setujui & Buat Token Izin Cetak Ulang',
                'description' => 'Menyetujui atau menolak pengajuan cetak ulang Faktur/Struk dan Surat Jalan, serta membuat kode token 6 digit sekali pakai.',
                'group' => 'Penjualan & Kasir',
                'sensitive' => true,
                'badge' => 'Izin Cetak',
            ],
            'bypass_print_limit' => [
                'label' => 'Cetak Ulang Langsung Tanpa Antre Izin',
                'description' => 'Mencetak ulang Faktur/Struk dan Surat Jalan secara langsung menggunakan akun sendiri (tetap tercatat di log dan berstempel COPY).',
                'group' => 'Penjualan & Kasir',
                'sensitive' => true,
                'badge' => 'Bypass Cetak',
            ],

            // Pembayaran & Piutang
            'view_payments' => [
                'label' => 'Lihat Riwayat Pembayaran',
                'description' => 'Melihat daftar uang masuk (tunai/transfer) dan cetak kuitansi.',
                'group' => 'Pembayaran & Piutang',
            ],
            'record_payments' => [
                'label' => 'Catat Pembayaran Masuk',
                'description' => 'Mencatat pelunasan atau cicilan piutang dari pelanggan.',
                'group' => 'Pembayaran & Piutang',
            ],
            'update_payments' => [
                'label' => 'Ubah Data Pembayaran',
                'description' => 'Memperbarui catatan atau rincian transaksi pembayaran.',
                'group' => 'Pembayaran & Piutang',
            ],
            'cancel_payments' => [
                'label' => 'Batalkan Pembayaran Masuk',
                'description' => 'Membatalkan bukti pembayaran yang sudah dicatat dan mengembalikan saldo piutang.',
                'group' => 'Pembayaran & Piutang',
                'sensitive' => true,
                'badge' => 'Batal Bayar',
            ],
            'allocate_payments' => [
                'label' => 'Alokasikan Pembayaran ke Faktur',
                'description' => 'Menentukan faktur mana saja yang dilunasi dari uang masuk pelanggan.',
                'group' => 'Pembayaran & Piutang',
            ],
            'view_receivables' => [
                'label' => 'Lihat Daftar Piutang Pelanggan',
                'description' => 'Memantau daftar tagihan pelanggan, umur jatuh tempo, dan kirim tagihan WA/SOA.',
                'group' => 'Pembayaran & Piutang',
            ],
            'view_customer_debt' => [
                'label' => 'Lihat Saldo Hutang per Pelanggan',
                'description' => 'Melihat total sisa piutang dan batas plafon kredit masing-masing pelanggan.',
                'group' => 'Pembayaran & Piutang',
            ],

            // Pembelian & Pengadaan
            'view_purchases' => [
                'label' => 'Lihat Daftar Pembelian (PO)',
                'description' => 'Melihat daftar pemesanan barang ke pabrik/supplier dan status pengiriman.',
                'group' => 'Pembelian & Pengadaan',
            ],
            'create_purchases' => [
                'label' => 'Buat Pembelian / PO Baru',
                'description' => 'Mencatat pemesanan atau penerimaan stok baru dari supplier.',
                'group' => 'Pembelian & Pengadaan',
            ],
            'update_purchases' => [
                'label' => 'Ubah Data & Terima Barang PO',
                'description' => 'Mengedit data pembelian, konfirmasi barang tiba, dan catat pembayaran ke supplier.',
                'group' => 'Pembelian & Pengadaan',
            ],
            'cancel_purchases' => [
                'label' => 'Batalkan Transaksi Pembelian',
                'description' => 'Membatalkan dokumen pembelian/PO dari supplier.',
                'group' => 'Pembelian & Pengadaan',
                'sensitive' => true,
                'badge' => 'Batal PO',
            ],
            'import_purchases' => [
                'label' => 'Import Pembelian dari Excel',
                'description' => 'Mengunggah data pembelian stok secara massal menggunakan file Excel.',
                'group' => 'Pembelian & Pengadaan',
            ],

            // Inventory & Transfer
            'view_stock' => [
                'label' => 'Lihat Stok Barang Saat Ini',
                'description' => 'Melihat sisa jumlah stok fisik barang di setiap gudang.',
                'group' => 'Inventory & Transfer',
            ],
            'view_stock_mutations' => [
                'label' => 'Lihat Kartu / Mutasi Stok',
                'description' => 'Melacak riwayat setiap barang masuk dan keluar secara rinci.',
                'group' => 'Inventory & Transfer',
            ],
            'transfer_stock' => [
                'label' => 'Pindahkan Stok Antar Gudang',
                'description' => 'Melakukan pemindahan barang antar lokasi gudang.',
                'group' => 'Inventory & Transfer',
            ],
            'perform_stock_opname' => [
                'label' => 'Lakukan Pengecekan Stok Opname',
                'description' => 'Menghitung ulang kesesuaian stok fisik gudang dengan catatan sistem.',
                'group' => 'Inventory & Transfer',
            ],
            'adjust_stock' => [
                'label' => 'Sesuaikan / Koreksi Jumlah Stok',
                'description' => 'Mengubah jumlah stok secara langsung saat ada selisih fisik opname.',
                'group' => 'Inventory & Transfer',
                'sensitive' => true,
                'badge' => 'Koreksi Stok',
            ],
            'view_stock_opnames' => [
                'label' => 'Lihat Daftar Stok Opname',
                'description' => 'Melihat riwayat dokumen pengecekan stok opname.',
                'group' => 'Inventory & Transfer',
            ],
            'create_stock_opnames' => [
                'label' => 'Buat Dokumen Stok Opname',
                'description' => 'Membuat sesi pencatatan stok opname baru.',
                'group' => 'Inventory & Transfer',
            ],
            'update_stock_opnames' => [
                'label' => 'Ubah Dokumen Stok Opname',
                'description' => 'Memperbarui hasil hitungan pada dokumen stok opname.',
                'group' => 'Inventory & Transfer',
            ],
            'cancel_stock_opnames' => [
                'label' => 'Batalkan Stok Opname',
                'description' => 'Membatalkan dokumen stok opname yang sudah dibuat.',
                'group' => 'Inventory & Transfer',
                'sensitive' => true,
                'badge' => 'Batal Opname',
            ],
            'view_transfers' => [
                'label' => 'Lihat Daftar Transfer Gudang',
                'description' => 'Melihat riwayat perpindahan barang antar gudang.',
                'group' => 'Inventory & Transfer',
            ],
            'create_transfers' => [
                'label' => 'Buat Transfer Antar Gudang',
                'description' => 'Membuat surat pemindahan barang dari satu gudang ke gudang lain.',
                'group' => 'Inventory & Transfer',
            ],
            'update_transfers' => [
                'label' => 'Ubah Data Transfer Gudang',
                'description' => 'Memperbarui rincian pemindahan stok antar gudang.',
                'group' => 'Inventory & Transfer',
            ],
            'cancel_transfers' => [
                'label' => 'Batalkan Transfer Gudang',
                'description' => 'Membatalkan proses pindah gudang dan mengembalikan stok ke gudang asal.',
                'group' => 'Inventory & Transfer',
                'sensitive' => true,
                'badge' => 'Batal Transfer',
            ],

            // Master Data: Produk & Harga
            'view_products' => [
                'label' => 'Lihat Katalog Produk',
                'description' => 'Melihat daftar barang, ukuran, foto produk, dan harga jual.',
                'group' => 'Master Data',
            ],
            'create_products' => [
                'label' => 'Tambah Produk Baru',
                'description' => 'Menambahkan item barang baru ke katalog atau import katalog Excel.',
                'group' => 'Master Data',
            ],
            'update_products' => [
                'label' => 'Ubah Informasi Produk',
                'description' => 'Mengedit nama produk, ukuran, foto, kemasan, atau batas stok minimum.',
                'group' => 'Master Data',
            ],
            'delete_products' => [
                'label' => 'Hapus Produk',
                'description' => 'Menonaktifkan/menghapus produk dari katalog aktif.',
                'group' => 'Master Data',
                'sensitive' => true,
            ],
            'restore_products' => [
                'label' => 'Pulihkan Produk Terhapus',
                'description' => 'Mengaktifkan kembali produk yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],
            'view_purchase_prices' => [
                'label' => 'Lihat Harga Beli / Modal & Laba',
                'description' => 'Akses rahasia untuk melihat harga beli pabrik, valuasi modal stok, dan estimasi laba kotor.',
                'group' => 'Master Data',
                'sensitive' => true,
                'badge' => 'Rahasia Modal',
            ],
            'update_product_prices' => [
                'label' => 'Ubah Harga Beli & Harga Jual',
                'description' => 'Mengubah daftar harga jual standar atau harga beli/modal di master produk.',
                'group' => 'Master Data',
                'sensitive' => true,
                'badge' => 'Master Harga',
            ],
            'view_price_history' => [
                'label' => 'Lihat Riwayat Perubahan Harga',
                'description' => 'Melihat catatan kenaikan atau penurunan harga produk dari waktu ke waktu.',
                'group' => 'Master Data',
            ],

            // Master Data: Kategori
            'view_categories' => [
                'label' => 'Lihat Daftar Kategori',
                'description' => 'Melihat pengelompokan kategori produk (Gypsum, PVC, Hollow, dll).',
                'group' => 'Master Data',
            ],
            'create_categories' => [
                'label' => 'Tambah Kategori Baru',
                'description' => 'Membuat kategori atau sub-kategori produk baru.',
                'group' => 'Master Data',
            ],
            'update_categories' => [
                'label' => 'Ubah Nama Kategori',
                'description' => 'Mengedit nama atau susunan kategori produk.',
                'group' => 'Master Data',
            ],
            'delete_categories' => [
                'label' => 'Hapus Kategori',
                'description' => 'Menghapus kategori yang tidak lagi digunakan.',
                'group' => 'Master Data',
            ],
            'restore_categories' => [
                'label' => 'Pulihkan Kategori Terhapus',
                'description' => 'Mengembalikan kategori yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],

            // Master Data: Merek
            'view_brands' => [
                'label' => 'Lihat Daftar Merek',
                'description' => 'Melihat daftar merek/brand material yang dijual.',
                'group' => 'Master Data',
            ],
            'create_brands' => [
                'label' => 'Tambah Merek Baru',
                'description' => 'Menambahkan merek material baru.',
                'group' => 'Master Data',
            ],
            'update_brands' => [
                'label' => 'Ubah Nama Merek',
                'description' => 'Mengedit informasi merek material.',
                'group' => 'Master Data',
            ],
            'delete_brands' => [
                'label' => 'Hapus Merek',
                'description' => 'Menghapus merek yang sudah tidak dipakai.',
                'group' => 'Master Data',
            ],
            'restore_brands' => [
                'label' => 'Pulihkan Merek Terhapus',
                'description' => 'Mengembalikan merek yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],

            // Master Data: Gudang
            'view_warehouses' => [
                'label' => 'Lihat Daftar Gudang',
                'description' => 'Melihat daftar lokasi penyimpanan / gudang toko.',
                'group' => 'Master Data',
            ],
            'create_warehouses' => [
                'label' => 'Tambah Gudang Baru',
                'description' => 'Menambahkan lokasi gudang penyimpanan baru.',
                'group' => 'Master Data',
            ],
            'update_warehouses' => [
                'label' => 'Ubah Informasi Gudang',
                'description' => 'Mengedit nama atau alamat lokasi gudang.',
                'group' => 'Master Data',
            ],
            'delete_warehouses' => [
                'label' => 'Hapus Gudang',
                'description' => 'Menonaktifkan lokasi gudang yang tidak dipakai.',
                'group' => 'Master Data',
                'sensitive' => true,
            ],
            'restore_warehouses' => [
                'label' => 'Pulihkan Gudang Terhapus',
                'description' => 'Mengaktifkan kembali gudang yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],

            // Master Data: Supplier
            'view_suppliers' => [
                'label' => 'Lihat Daftar Supplier / Pabrik',
                'description' => 'Melihat daftar pemasok barang beserta kontaknya.',
                'group' => 'Master Data',
            ],
            'create_suppliers' => [
                'label' => 'Tambah Supplier Baru',
                'description' => 'Mendaftarkan supplier atau distributor pabrik baru.',
                'group' => 'Master Data',
            ],
            'update_suppliers' => [
                'label' => 'Ubah Data Supplier',
                'description' => 'Mengedit nama, kontak, atau alamat supplier.',
                'group' => 'Master Data',
            ],
            'delete_suppliers' => [
                'label' => 'Hapus Supplier',
                'description' => 'Menghapus data supplier dari daftar aktif.',
                'group' => 'Master Data',
            ],
            'restore_suppliers' => [
                'label' => 'Pulihkan Supplier Terhapus',
                'description' => 'Mengembalikan data supplier yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],

            // Master Data: Pelanggan
            'view_customers' => [
                'label' => 'Lihat Daftar Pelanggan',
                'description' => 'Melihat daftar pelanggan, pemborong, kontak WA, dan tipe pelanggan.',
                'group' => 'Master Data',
            ],
            'create_customers' => [
                'label' => 'Tambah Pelanggan Baru',
                'description' => 'Mendaftarkan pelanggan atau pemborong baru.',
                'group' => 'Master Data',
            ],
            'update_customers' => [
                'label' => 'Ubah Data & Limit Pelanggan',
                'description' => 'Mengedit data kontak pelanggan, tipe harga, atau batas kredit piutang.',
                'group' => 'Master Data',
            ],
            'delete_customers' => [
                'label' => 'Hapus Pelanggan',
                'description' => 'Menghapus pelanggan dari daftar aktif.',
                'group' => 'Master Data',
            ],
            'restore_customers' => [
                'label' => 'Pulihkan Pelanggan Terhapus',
                'description' => 'Mengembalikan data pelanggan yang sebelumnya dihapus.',
                'group' => 'Master Data',
            ],

            // Produksi
            'view_production' => [
                'label' => 'Lihat Daftar Produksi',
                'description' => 'Melihat riwayat batch produksi barang jadi.',
                'group' => 'Produksi',
            ],
            'create_production' => [
                'label' => 'Catat Produksi Baru',
                'description' => 'Mencatat hasil produksi barang jadi dan menambahkannya ke stok gudang.',
                'group' => 'Produksi',
            ],
            'update_production' => [
                'label' => 'Ubah Catatan Produksi',
                'description' => 'Memperbarui keterangan pada catatan produksi.',
                'group' => 'Produksi',
            ],
            'cancel_production' => [
                'label' => 'Batalkan Catatan Produksi',
                'description' => 'Membatalkan batch produksi dan mengurangi kembali stok hasil produksinya.',
                'group' => 'Produksi',
                'sensitive' => true,
                'badge' => 'Batal Produksi',
            ],

            // Retur Barang
            'view_supplier_returns' => [
                'label' => 'Lihat Retur ke Supplier',
                'description' => 'Melihat riwayat pengembalian barang ke supplier/pabrik.',
                'group' => 'Retur Barang',
            ],
            'create_supplier_returns' => [
                'label' => 'Buat Retur ke Supplier',
                'description' => 'Mencatat pengembalian barang rusak/salah ke supplier.',
                'group' => 'Retur Barang',
            ],
            'cancel_supplier_returns' => [
                'label' => 'Batalkan Retur ke Supplier',
                'description' => 'Membatalkan dokumen retur ke supplier.',
                'group' => 'Retur Barang',
                'sensitive' => true,
            ],
            'view_customer_returns' => [
                'label' => 'Lihat Retur dari Pelanggan',
                'description' => 'Melihat riwayat pengembalian barang dari pelanggan.',
                'group' => 'Retur Barang',
            ],
            'create_customer_returns' => [
                'label' => 'Buat Retur dari Pelanggan',
                'description' => 'Mencatat penerimaan barang retur dari pelanggan.',
                'group' => 'Retur Barang',
            ],
            'cancel_customer_returns' => [
                'label' => 'Batalkan Retur Pelanggan',
                'description' => 'Membatalkan dokumen retur pelanggan.',
                'group' => 'Retur Barang',
                'sensitive' => true,
            ],

            // Laporan & Analisis
            'view_reports' => [
                'label' => 'Buka Menu Hub Laporan',
                'description' => 'Mengakses halaman utama Hub Laporan & Analisis Bisnis.',
                'group' => 'Laporan & Analisis',
            ],
            'view_stock_reports' => [
                'label' => 'Lihat Laporan Stok & Dead-Stock',
                'description' => 'Melihat laporan posisi stok per gudang dan barang mengendap 30 hari.',
                'group' => 'Laporan & Analisis',
            ],
            'view_sales_reports' => [
                'label' => 'Lihat Laporan Penjualan & Omset',
                'description' => 'Melihat rekap omset, produk terlaris, dan pelanggan terbaik.',
                'group' => 'Laporan & Analisis',
            ],
            'view_purchase_reports' => [
                'label' => 'Lihat Laporan Pembelian & Hutang',
                'description' => 'Melihat rekap belanja supplier dan sisa hutang pembelian.',
                'group' => 'Laporan & Analisis',
            ],
            'view_receivable_reports' => [
                'label' => 'Lihat Laporan Piutang & Aging',
                'description' => 'Melihat laporan piutang jatuh tempo 14 hari dan daftar debitur terbesar.',
                'group' => 'Laporan & Analisis',
            ],
            'view_payment_reports' => [
                'label' => 'Lihat Laporan Kas Masuk / Pembayaran',
                'description' => 'Melihat rekap penerimaan pembayaran tunai vs transfer dan alokasi faktur.',
                'group' => 'Laporan & Analisis',
            ],
            'view_production_reports' => [
                'label' => 'Lihat Laporan Hasil Produksi',
                'description' => 'Melihat rekapitulasi jumlah barang jadi yang diproduksi.',
                'group' => 'Laporan & Analisis',
            ],
            'view_return_reports' => [
                'label' => 'Lihat Laporan Retur Barang',
                'description' => 'Melihat rekap pengembalian barang pelanggan dan supplier.',
                'group' => 'Laporan & Analisis',
            ],

            // Administrasi & Audit
            'view_users' => [
                'label' => 'Lihat Daftar Karyawan & Profil Toko',
                'description' => 'Melihat daftar akun pengguna aplikasi dan pengaturan profil/logo toko.',
                'group' => 'Administrasi & Audit',
            ],
            'create_users' => [
                'label' => 'Tambah Akun Karyawan Baru',
                'description' => 'Membuat akun login baru untuk kasir, admin, atau petugas gudang.',
                'group' => 'Administrasi & Audit',
                'sensitive' => true,
            ],
            'update_users' => [
                'label' => 'Ubah Akun & Jabatan Karyawan',
                'description' => 'Mengganti nama, email, password, atau jabatan (role) karyawan.',
                'group' => 'Administrasi & Audit',
                'sensitive' => true,
            ],
            'delete_users' => [
                'label' => 'Nonaktifkan / Hapus Akun Karyawan',
                'description' => 'Menonaktifkan akun karyawan agar tidak bisa login lagi.',
                'group' => 'Administrasi & Audit',
                'sensitive' => true,
            ],
            'restore_users' => [
                'label' => 'Aktifkan Kembali Akun Karyawan',
                'description' => 'Memulihkan akun karyawan yang sebelumnya dinonaktifkan.',
                'group' => 'Administrasi & Audit',
            ],
            'view_roles' => [
                'label' => 'Lihat Halaman Role & Hak Akses',
                'description' => 'Melihat susunan jabatan dan daftar izin masing-masing jabatan.',
                'group' => 'Administrasi & Audit',
            ],
            'manage_roles' => [
                'label' => 'Ubah / Atur Hak Akses Jabatan',
                'description' => 'Menyalakan atau mematikan hak akses untuk setiap jabatan karyawan.',
                'group' => 'Administrasi & Audit',
                'sensitive' => true,
                'badge' => 'Keamanan Sistem',
            ],
            'view_activity_logs' => [
                'label' => 'Lihat Riwayat Aktivitas (Audit Log)',
                'description' => 'Memantau rekaman siapa saja yang membuat, mengubah, atau menghapus data.',
                'group' => 'Administrasi & Audit',
            ],
        ];
    }

    /**
     * Ambil metadata ramah pengguna untuk satu nama izin.
     *
     * @return array{name: string, label: string, description: string, group: string, sensitive: bool, badge: ?string}
     */
    public static function describe(string $permissionName): array
    {
        $defs = self::definitions();

        if (isset($defs[$permissionName])) {
            $item = $defs[$permissionName];

            return [
                'name' => $permissionName,
                'label' => $item['label'],
                'description' => $item['description'],
                'group' => $item['group'],
                'sensitive' => (bool) ($item['sensitive'] ?? false),
                'badge' => $item['badge'] ?? null,
            ];
        }

        // Fallback rapi jika suatu saat ada permission baru yang belum terdaftar di kamus
        $readable = ucwords(str_replace('_', ' ', $permissionName));

        return [
            'name' => $permissionName,
            'label' => $readable,
            'description' => 'Hak akses sistem untuk fitur '.$readable.'.',
            'group' => 'Lainnya',
            'sensitive' => false,
            'badge' => null,
        ];
    }

    /**
     * Ambil label Bahasa Indonesia saja untuk pesan notifikasi.
     */
    public static function label(string $permissionName): string
    {
        return self::describe($permissionName)['label'];
    }

    /**
     * Ambil deskripsi ramah pengguna untuk nama Role.
     *
     * @return array{title: string, description: string, icon: string}
     */
    public static function describeRole(string $roleName): array
    {
        return self::ROLE_META[$roleName] ?? [
            'title' => $roleName,
            'description' => 'Peran khusus dengan pengaturan hak akses sesuai kebutuhan toko.',
            'icon' => 'bi-person-badge-fill',
        ];
    }

    /**
     * Ambil metadata ikon dan deskripsi kategori grup.
     *
     * @return array{icon: string, description: string}
     */
    public static function describeGroup(string $groupName): array
    {
        return self::GROUP_META[$groupName] ?? [
            'icon' => 'bi-folder2-open',
            'description' => 'Pengaturan hak akses tambahan.',
        ];
    }
}
