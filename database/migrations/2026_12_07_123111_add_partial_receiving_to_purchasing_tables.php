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
        Schema::table('pembelian', function (Blueprint $table) {
            $table->decimal('nilai_diterima', 15, 2)->default(0.00)->after('total');
        });

        Schema::table('detail_pembelian', function (Blueprint $table) {
            $table->decimal('jumlah_diterima', 15, 3)->default(0.000)->after('jumlah');
        });

        Schema::create('penerimaan_pembelian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembelian_id')->constrained('pembelian')->cascadeOnDelete();
            $table->string('no_penerimaan', 50)->unique();
            $table->date('tanggal_diterima');
            $table->string('no_surat_jalan', 100)->nullable();
            $table->string('no_faktur_supplier', 100)->nullable();
            $table->string('no_polisi', 50)->nullable();
            $table->decimal('nilai_diterima', 15, 2)->default(0.00);
            $table->text('catatan')->nullable();
            $table->foreignId('diterima_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('pembelian_id');
            $table->index('tanggal_diterima');
            $table->index('no_surat_jalan');
        });

        Schema::create('detail_penerimaan_pembelian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_pembelian_id')->constrained('penerimaan_pembelian')->cascadeOnDelete();
            $table->foreignId('detail_pembelian_id')->constrained('detail_pembelian')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
            $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
            $table->decimal('jumlah_diterima', 15, 3);
            $table->decimal('harga_beli_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->index('penerimaan_pembelian_id');
            $table->index('detail_pembelian_id');
            $table->index('produk_id');
        });

        // Backfill existing received purchases so nilai_diterima and jumlah_diterima match historical records
        DB::table('pembelian')
            ->where('status', 'received')
            ->update(['nilai_diterima' => DB::raw('total')]);

        DB::table('detail_pembelian')
            ->whereIn('pembelian_id', DB::table('pembelian')->where('status', 'received')->select('id'))
            ->update(['jumlah_diterima' => DB::raw('jumlah')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_penerimaan_pembelian');
        Schema::dropIfExists('penerimaan_pembelian');

        Schema::table('detail_pembelian', function (Blueprint $table) {
            $table->dropColumn('jumlah_diterima');
        });

        Schema::table('pembelian', function (Blueprint $table) {
            $table->dropColumn('nilai_diterima');
        });
    }
};
