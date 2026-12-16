<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('supplier', 'saldo_kredit')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->decimal('saldo_kredit', 15, 2)->default(0)->after('atas_nama_rekening');
            });
        }

        Schema::table('retur_supplier', function (Blueprint $table) {
            if (! Schema::hasColumn('retur_supplier', 'status')) {
                $table->string('status', 30)->default('selesai')->after('alasan');
            }
            if (! Schema::hasColumn('retur_supplier', 'metode_penyelesaian')) {
                $table->string('metode_penyelesaian', 30)->nullable()->after('status');
            }
            if (! Schema::hasColumn('retur_supplier', 'metode_refund')) {
                $table->string('metode_refund', 30)->nullable()->after('metode_penyelesaian');
            }
            if (! Schema::hasColumn('retur_supplier', 'bank_refund')) {
                $table->string('bank_refund', 100)->nullable()->after('metode_refund');
            }
            if (! Schema::hasColumn('retur_supplier', 'referensi_refund')) {
                $table->string('referensi_refund', 100)->nullable()->after('bank_refund');
            }
            if (! Schema::hasColumn('retur_supplier', 'total_nilai_retur')) {
                $table->decimal('total_nilai_retur', 15, 2)->default(0)->after('referensi_refund');
            }
            if (! Schema::hasColumn('retur_supplier', 'nilai_potong_hutang')) {
                $table->decimal('nilai_potong_hutang', 15, 2)->default(0)->after('total_nilai_retur');
            }
            if (! Schema::hasColumn('retur_supplier', 'nilai_refund')) {
                $table->decimal('nilai_refund', 15, 2)->default(0)->after('nilai_potong_hutang');
            }
            if (! Schema::hasColumn('retur_supplier', 'nilai_saldo_kredit')) {
                $table->decimal('nilai_saldo_kredit', 15, 2)->default(0)->after('nilai_refund');
            }
            if (! Schema::hasColumn('retur_supplier', 'total_nilai_tukar')) {
                $table->decimal('total_nilai_tukar', 15, 2)->default(0)->after('nilai_saldo_kredit');
            }
            if (! Schema::hasColumn('retur_supplier', 'selisih_tukar')) {
                $table->decimal('selisih_tukar', 15, 2)->default(0)->after('total_nilai_tukar');
            }
            if (! Schema::hasColumn('retur_supplier', 'metode_selisih')) {
                $table->string('metode_selisih', 30)->nullable()->after('selisih_tukar');
            }
            if (! Schema::hasColumn('retur_supplier', 'nama_sopir')) {
                $table->string('nama_sopir', 100)->nullable()->after('metode_selisih');
            }
            if (! Schema::hasColumn('retur_supplier', 'no_polisi')) {
                $table->string('no_polisi', 30)->nullable()->after('nama_sopir');
            }
            if (! Schema::hasColumn('retur_supplier', 'no_referensi_supplier')) {
                $table->string('no_referensi_supplier', 100)->nullable()->after('no_polisi');
            }
            if (! Schema::hasColumn('retur_supplier', 'catatan_penyelesaian')) {
                $table->text('catatan_penyelesaian')->nullable()->after('no_referensi_supplier');
            }
            if (! Schema::hasColumn('retur_supplier', 'diselesaikan_by')) {
                $table->foreignId('diselesaikan_by')->nullable()->after('catatan_penyelesaian')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('retur_supplier', 'diselesaikan_at')) {
                $table->timestamp('diselesaikan_at')->nullable()->after('diselesaikan_by');
            }
            if (! Schema::hasColumn('retur_supplier', 'alasan_batal')) {
                $table->text('alasan_batal')->nullable()->after('diselesaikan_at');
            }
            if (! Schema::hasColumn('retur_supplier', 'dibatalkan_by')) {
                $table->foreignId('dibatalkan_by')->nullable()->after('alasan_batal')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('retur_supplier', 'dibatalkan_at')) {
                $table->timestamp('dibatalkan_at')->nullable()->after('dibatalkan_by');
            }
        });

        if (! Schema::hasTable('detail_retur_supplier')) {
            Schema::create('detail_retur_supplier', function (Blueprint $table) {
                $table->id();
                $table->foreignId('retur_supplier_id')->constrained('retur_supplier')->cascadeOnDelete();
                $table->foreignId('detail_pembelian_id')->nullable()->constrained('detail_pembelian')->nullOnDelete();
                $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
                $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
                $table->decimal('jumlah', 12, 3);
                $table->decimal('harga_beli', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->string('sumber_stok', 30)->default('stok_gudang');
                $table->string('catatan', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('detail_tukar_retur_supplier')) {
            Schema::create('detail_tukar_retur_supplier', function (Blueprint $table) {
                $table->id();
                $table->foreignId('retur_supplier_id')->constrained('retur_supplier')->cascadeOnDelete();
                $table->foreignId('produk_id')->constrained('produk')->restrictOnDelete();
                $table->foreignId('gudang_id')->constrained('gudang')->restrictOnDelete();
                $table->decimal('jumlah', 12, 3);
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('subtotal', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        // Backfill legacy single-item retur_supplier rows into detail_retur_supplier
        $legacyRows = DB::table('retur_supplier')->get();
        foreach ($legacyRows as $row) {
            $exists = DB::table('detail_retur_supplier')->where('retur_supplier_id', $row->id)->exists();
            if (! $exists && $row->produk_id && $row->gudang_id) {
                DB::table('detail_retur_supplier')->insert([
                    'retur_supplier_id' => $row->id,
                    'detail_pembelian_id' => null,
                    'produk_id' => $row->produk_id,
                    'gudang_id' => $row->gudang_id,
                    'jumlah' => $row->jumlah,
                    'harga_beli' => 0,
                    'subtotal' => 0,
                    'sumber_stok' => 'stok_gudang',
                    'catatan' => null,
                    'created_at' => $row->created_at ?? now(),
                    'updated_at' => $row->updated_at ?? now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_tukar_retur_supplier');
        Schema::dropIfExists('detail_retur_supplier');

        Schema::table('retur_supplier', function (Blueprint $table) {
            foreach (['diselesaikan_by', 'dibatalkan_by'] as $fkCol) {
                if (Schema::hasColumn('retur_supplier', $fkCol)) {
                    $table->dropConstrainedForeignId($fkCol);
                }
            }

            $cols = [
                'status', 'metode_penyelesaian', 'metode_refund', 'bank_refund', 'referensi_refund',
                'total_nilai_retur', 'nilai_potong_hutang', 'nilai_refund', 'nilai_saldo_kredit',
                'total_nilai_tukar', 'selisih_tukar', 'metode_selisih',
                'nama_sopir', 'no_polisi', 'no_referensi_supplier', 'catatan_penyelesaian',
                'diselesaikan_at', 'alasan_batal', 'dibatalkan_at',
            ];
            $existing = array_filter($cols, fn (string $c) => Schema::hasColumn('retur_supplier', $c));
            if (! empty($existing)) {
                $table->dropColumn($existing);
            }
        });

        if (Schema::hasColumn('supplier', 'saldo_kredit')) {
            Schema::table('supplier', function (Blueprint $table) {
                $table->dropColumn('saldo_kredit');
            });
        }
    }
};
