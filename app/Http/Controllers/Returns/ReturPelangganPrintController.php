<?php

namespace App\Http\Controllers\Returns;

use App\Domains\Returns\Models\ReturPelanggan;
use App\Http\Controllers\Controller;
use App\Services\ThermalEscPosService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReturPelangganPrintController extends Controller
{
    protected function loadRetur(int $id): ReturPelanggan
    {
        return ReturPelanggan::withTrashed()
            ->with([
                'pelanggan',
                'produk.kategori',
                'gudang',
                'penjualan',
                'details.produk.kategori',
                'details.produk.merek',
                'details.gudang',
                'tukarDetails.produk.kategori',
                'tukarDetails.gudang',
                'user',
                'creator',
                'dibatalkanBy',
            ])
            ->findOrFail($id);
    }

    /**
     * Cetak Bukti Retur / Nota Kredit formal ukuran A4.
     */
    public function buktiA4(int $id): View
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        return view('print.bukti-retur-pelanggan', [
            'retur' => $retur,
        ]);
    }

    /**
     * Pratinjau & Cetak Struk Retur Thermal (80mm / 58mm + RawBT Auto-Cut).
     */
    public function thermal(int $id, ThermalEscPosService $escPos): View
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        return view('print.retur-pelanggan-thermal', [
            'retur' => $retur,
            'rawBt80' => $escPos->toRawBtPayload($escPos->buildReturPelangganReceipt($retur, 80), 80),
            'rawBt58' => $escPos->toRawBtPayload($escPos->buildReturPelangganReceipt($retur, 58), 58),
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT untuk cetak 1-klik struk retur dari Android/Tablet.
     */
    public function thermalRawBt(Request $request, int $id, ThermalEscPosService $escPos): JsonResponse
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $binary = $escPos->buildReturPelangganReceipt($retur, $width);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }
}
