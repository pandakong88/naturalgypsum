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
        Schema::table('aturan_diskon', function (Blueprint $table) {
            $table->string('satuan_min_qty', 20)->default('satuan_dasar')->after('min_kuantiti');
            $table->boolean('hanya_kelipatan_kemasan')->default(false)->after('satuan_min_qty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturan_diskon', function (Blueprint $table) {
            $table->dropColumn(['satuan_min_qty', 'hanya_kelipatan_kemasan']);
        });
    }
};
