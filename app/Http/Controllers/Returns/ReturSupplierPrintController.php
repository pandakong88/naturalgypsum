<?php

namespace App\Http\Controllers\Returns;

use App\Domains\Returns\Models\ReturSupplier;
use App\Http\Controllers\Controller;
use App\Services\ThermalEscPosService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ReturSupplierPrintController extends Controller
{
    protected function loadRetur(int $id): ReturSupplier
    {
        return ReturSupplier::withTrashed()
            ->with([
                'supplier',
                'produk.kategori',
                'gudang',
                'pembelian',
                'details.produk.kategori',
                'details.produk.merek',
                'details.gudang',
                'tukarDetails.produk.kategori',
                'tukarDetails.gudang',
                'user',
                'creator',
                'diselesaikanBy',
                'dibatalkanBy',
            ])
            ->findOrFail($id);
    }

    /**
     * Cetak Surat Jalan Retur / Nota Debet Supplier (A4).
     */
    public function buktiA4(Request $request, int $id): View
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        $canViewPrices = (bool) auth()->user()?->can('view_purchase_prices');
        $showPrices = $canViewPrices && ! $request->boolean('tanpa_harga');

        return view('print.bukti-retur-supplier', [
            'retur' => $retur,
            'canViewPrices' => $canViewPrices,
            'showPrices' => $showPrices,
        ]);
    }

    /**
     * Pratinjau & Cetak Struk Retur Supplier Thermal (80mm / 58mm + RawBT Auto-Cut).
     */
    public function thermal(int $id, ThermalEscPosService $escPos): View
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        $showPrices = (bool) auth()->user()?->can('view_purchase_prices');

        return view('print.retur-supplier-thermal', [
            'retur' => $retur,
            'showPrices' => $showPrices,
            'rawBt80' => $escPos->toRawBtPayload($escPos->buildReturSupplierReceipt($retur, 80, $showPrices), 80),
            'rawBt58' => $escPos->toRawBtPayload($escPos->buildReturSupplierReceipt($retur, 58, $showPrices), 58),
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT untuk cetak 1-klik struk retur supplier dari Android/Tablet.
     */
    public function thermalRawBt(Request $request, int $id, ThermalEscPosService $escPos): JsonResponse
    {
        $retur = $this->loadRetur($id);
        Gate::authorize('view', $retur);

        $showPrices = (bool) auth()->user()?->can('view_purchase_prices');
        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $binary = $escPos->buildReturSupplierReceipt($retur, $width, $showPrices);

        return response()->json($escPos->toRawBtPayload($binary, $width));
    }
}
