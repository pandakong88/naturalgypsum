<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add saldo_kredit column to pelanggan for Return Credit / Deposit balance
        if (! Schema::hasColumn('pelanggan', 'saldo_kredit')) {
            Schema::table('pelanggan', function (Blueprint $table) {
                $table->decimal('saldo_kredit', 15, 2)->default(0.00)->after('limit_piutang');
            });
        }

        // 2. Upgrade retur_pelanggan header table with settlement, exchange, and void audit columns
        Schema::table('retur_pelanggan', function (Blueprint $table) {
            $table->string('metode_penyelesaian', 30)->default('potong_piutang')->after('penjualan_id');
            $table->string('metode_refund', 30)->nullable()->after('metode_penyelesaian'); // tunai | transfer
            $table->string('bank_refund', 100)->nullable()->after('metode_refund');
            $table->string('referensi_refund', 100)->nullable()->after('bank_refund');

            $table->decimal('total_nilai_retur', 15, 2)->default(0.00)->after('harga_retur');
            $table->decimal('total_potongan', 15, 2)->default(0.00)->after('total_nilai_retur');
            $table->decimal('nilai_potong_piutang', 15, 2)->default(0.00)->after('total_potongan');
            $table->decimal('nilai_refund', 15, 2)->default(0.00)->after('nilai_potong_piutang');
            $table->decimal('nilai_saldo_kredit', 15, 2)->default(0.00)->after('nilai_refund');

            $table->decimal('total_nilai_tukar', 15, 2)->default(0.00)->after('nilai_saldo_kredit');
            $table->decimal('selisih_tukar', 15, 2)->default(0.00)->after('total_nilai_tukar'); // + pelanggan bayar, - toko kembalikan
            $table->string('metode_selisih', 30)->nullable()->after('selisih_tukar'); // tunai | transfer | potong_piutang | saldo_kredit

            $table->text('alasan_batal')->nullable()->after('alasan');
            $table->foreignId('dibatalkan_by')->nullable()->after('alasan_batal')->constrained('users')->nullOnDelete();
            $table->timestamp('dibatalkan_at')->nullable()->after('dibatalkan_by');

            $table->index('metode_penyelesaian');
        });

        // 3. Multi-item returned products table (with per-item condition: layak_jual | rusak)
        Schema::create('detail_retur_pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retur_pelanggan_id')->constrained('retur_pelanggan')->cascadeOnDelete();
            $table->foreignId('detail_penjualan_id')->nullable()->constrained('detail_penjualan')->nullOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
            $table->decimal('jumlah', 15, 3);
            $table->decimal('harga_asal', 15, 2)->default(0.00);
            $table->decimal('potongan_persen', 5, 2)->default(0.00);
            $table->decimal('harga_retur', 15, 2)->default(0.00);
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->string('kondisi', 20)->default('layak_jual'); // layak_jual | rusak
            $table->string('catatan', 255)->nullable();
            $table->timestamps();

            $table->index('retur_pelanggan_id');
            $table->index('detail_penjualan_id');
            $table->index('produk_id');
            $table->index('kondisi');
        });

        // 4. Multi-item replacement products table for Tukar Barang (Exchange)
        Schema::create('detail_tukar_retur_pelanggan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retur_pelanggan_id')->constrained('retur_pelanggan')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
            $table->decimal('jumlah', 15, 3);
            $table->decimal('harga_satuan', 15, 2)->default(0.00);
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->timestamps();

            $table->index('retur_pelanggan_id');
            $table->index('produk_id');
        });

        // 5. Backfill any existing legacy single-item retur_pelanggan rows into detail_retur_pelanggan
        $existingReturs = DB::table('retur_pelanggan')->get();
        foreach ($existingReturs as $row) {
            $subtotal = round((float) $row->jumlah * (float) $row->harga_retur, 2);

            DB::table('retur_pelanggan')
                ->where('id', $row->id)
                ->update([
                    'total_nilai_retur' => $subtotal,
                    'metode_penyelesaian' => 'refund',
                    'nilai_refund' => $subtotal,
                ]);

            DB::table('detail_retur_pelanggan')->insert([
                'retur_pelanggan_id' => $row->id,
                'detail_penjualan_id' => null,
                'produk_id' => $row->produk_id,
                'gudang_id' => $row->gudang_id,
                'jumlah' => $row->jumlah,
                'harga_asal' => $row->harga_retur,
                'potongan_persen' => 0.00,
                'harga_retur' => $row->harga_retur,
                'subtotal' => $subtotal,
                'kondisi' => 'layak_jual',
                'catatan' => null,
                'created_at' => $row->created_at ?? now(),
                'updated_at' => $row->updated_at ?? now(),
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_tukar_retur_pelanggan');
        Schema::dropIfExists('detail_retur_pelanggan');

        Schema::table('retur_pelanggan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibatalkan_by');
            $table->dropColumn([
                'metode_penyelesaian',
                'metode_refund',
                'bank_refund',
                'referensi_refund',
                'total_nilai_retur',
                'total_potongan',
                'nilai_potong_piutang',
                'nilai_refund',
                'nilai_saldo_kredit',
                'total_nilai_tukar',
                'selisih_tukar',
                'metode_selisih',
                'alasan_batal',
                'dibatalkan_at',
            ]);
        });

        if (Schema::hasColumn('pelanggan', 'saldo_kredit')) {
            Schema::table('pelanggan', function (Blueprint $table) {
                $table->dropColumn('saldo_kredit');
            });
        }
    }
};
