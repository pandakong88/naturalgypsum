<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pemenuhan_beli_lewat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penjualan_id')->constrained('penjualan')->cascadeOnDelete();
            $table->foreignId('detail_penjualan_id')->constrained('detail_penjualan')->cascadeOnDelete();
            $table->foreignId('produk_id')->constrained('produk');
            $table->foreignId('gudang_id')->constrained('gudang');
            $table->foreignId('supplier_id')->nullable()->constrained('supplier')->nullOnDelete();
            $table->decimal('qty_total_jual', 15, 3);
            $table->decimal('qty_dari_gudang', 15, 3)->default(0);
            $table->decimal('qty_beli_lewat', 15, 3);
            $table->string('status', 20)->default('menunggu')->index();
            $table->foreignId('pembelian_id')->nullable()->constrained('pembelian')->nullOnDelete();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('fulfilled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['penjualan_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemenuhan_beli_lewat');
    }
};
