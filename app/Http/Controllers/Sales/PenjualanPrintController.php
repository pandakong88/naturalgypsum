<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Models\Penjualan;
use App\Http\Controllers\Controller;
use App\Services\ThermalEscPosService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PenjualanPrintController extends Controller
{
    /**
     * Cetak Faktur Penjualan resmi (A4 / A5).
     */
    public function faktur(Penjualan $penjualan): View
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk.kategori',
            'details.produk.merek',
            'details.gudang',
        ]);

        return view('print.faktur', [
            'penjualan' => $penjualan,
        ]);
    }

    /**
     * Cetak Surat Jalan / Bukti Muat Barang Gudang & Sopir (A4 / A5, Tanpa Nominal Uang).
     */
    public function suratJalan(Penjualan $penjualan): View
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk.kategori',
            'details.produk.merek',
            'details.gudang',
        ]);

        return view('print.surat-jalan', [
            'penjualan' => $penjualan,
        ]);
    }

    /**
     * Cetak Struk Kasir Thermal (80mm / 58mm POS).
     */
    public function thermal(Penjualan $penjualan, ThermalEscPosService $escPos): View
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
        ]);

        return view('print.thermal', [
            'penjualan' => $penjualan,
            'rawBt80' => $escPos->toRawBtPayload($escPos->buildPenjualanReceipt($penjualan, 80), 80),
            'rawBt58' => $escPos->toRawBtPayload($escPos->buildPenjualanReceipt($penjualan, 58), 58),
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT untuk cetak 1-klik langsung dari Tablet/Android (USB/Bluetooth/LAN).
     */
    public function thermalRawBt(Request $request, Penjualan $penjualan, ThermalEscPosService $escPos): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $openDrawer = $request->boolean('drawer', false);
        $binary = $escPos->buildPenjualanReceipt($penjualan, $width, $openDrawer);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }

    /**
     * Preview & Cetak Surat Jalan / Slip Muat Thermal (80mm / 58mm, Tanpa Harga).
     */
    public function suratJalanThermal(Penjualan $penjualan, ThermalEscPosService $escPos): View
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
        ]);

        return view('print.surat-jalan-thermal', [
            'penjualan' => $penjualan,
            'rawBt80' => $escPos->toRawBtPayload($escPos->buildSuratJalanReceipt($penjualan, 80), 80),
            'rawBt58' => $escPos->toRawBtPayload($escPos->buildSuratJalanReceipt($penjualan, 58), 58),
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT khusus Surat Jalan / Slip Muat Gudang (Tanpa Harga).
     */
    public function suratJalanRawBt(Request $request, Penjualan $penjualan, ThermalEscPosService $escPos): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $binary = $escPos->buildSuratJalanReceipt($penjualan, $width);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }

    /**
     * Endpoint JSON ESC/POS RawBT Paket 1-Klik 3 Lembar Auto-Cut (1 Struk Kasir + 2 Surat Jalan Tanpa Harga).
     */
    public function thermalPaketRawBt(Request $request, Penjualan $penjualan, ThermalEscPosService $escPos): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $openDrawer = $request->boolean('drawer', false);
        $sjCopies = max(1, min(5, $request->integer('sj_copies', 2)));
        $binary = $escPos->buildPenjualanWithSuratJalanReceipt($penjualan, $width, $openDrawer, $sjCopies);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }

    /**
     * Endpoint JSON ESC/POS RawBT untuk Tes Cetak & Kalibrasi Printer Thermal.
     */
    public function testThermalRawBt(Request $request, ThermalEscPosService $escPos): JsonResponse
    {
        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $binary = $escPos->buildTestPrintReceipt($width);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }
}
