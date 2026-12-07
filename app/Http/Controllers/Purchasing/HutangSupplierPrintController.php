<?php

namespace App\Http\Controllers\Purchasing;

use App\Domains\Administration\Models\ProfilPerusahaan;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class HutangSupplierPrintController extends Controller
{
    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can('view_purchases') && $user->can('view_purchase_prices'), 403);
    }

    /**
     * Cetak Rekap Hutang Seluruh Supplier (A4 / Mobile-friendly).
     */
    public function rekapAll(): View
    {
        $this->authorizeAccess();

        $today = Carbon::today();
        $unpaid = Pembelian::with('supplier')
            ->whereIn('status', [StatusPembelian::Partial->value, StatusPembelian::Received->value])
            ->where('sisa_hutang', '>', 0)
            ->orderByRaw('CASE WHEN tanggal_jatuh_tempo IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->orderBy('tanggal', 'asc')
            ->get();

        $grouped = $unpaid->groupBy('supplier_id')->map(function ($invoices) use ($today): array {
            /** @var Supplier|null $supplier */
            $supplier = $invoices->first()?->supplier;
            $nearestDue = $invoices
                ->pluck('tanggal_jatuh_tempo')
                ->filter()
                ->sort()
                ->first();

            return [
                'supplier' => $supplier,
                'invoices' => $invoices,
                'count' => $invoices->count(),
                'total_tagihan' => (float) $invoices->sum(fn (Pembelian $pb): float => $pb->tagihanAktif()),
                'total_dibayar' => (float) $invoices->sum('nominal_bayar'),
                'total_sisa' => (float) $invoices->sum('sisa_hutang'),
                'nearest_due' => $nearestDue,
                'nearest_diff' => $nearestDue ? (int) $today->diffInDays($nearestDue->copy()->startOfDay(), false) : null,
            ];
        })->sortByDesc('total_sisa')->values();

        $grandTotalSisa = (float) $unpaid->sum('sisa_hutang');

        return view('print.hutang-supplier', [
            'mode' => 'all',
            'profil' => ProfilPerusahaan::getSettings(),
            'grouped' => $grouped,
            'supplier' => null,
            'invoices' => $unpaid,
            'grandTotalTagihan' => (float) $unpaid->sum(fn (Pembelian $pb): float => $pb->tagihanAktif()),
            'grandTotalDibayar' => (float) $unpaid->sum('nominal_bayar'),
            'grandTotalSisa' => $grandTotalSisa,
            'terbilang' => PembelianPrintController::terbilang($grandTotalSisa),
            'printedAt' => now(),
        ]);
    }

    /**
     * Cetak Rincian Rekap Hutang untuk 1 Supplier Tertentu.
     */
    public function rekapSupplier(Supplier $supplier): View
    {
        $this->authorizeAccess();

        $invoices = Pembelian::with(['pembayaran'])
            ->where('supplier_id', $supplier->id)
            ->whereIn('status', [StatusPembelian::Partial->value, StatusPembelian::Received->value])
            ->where('sisa_hutang', '>', 0)
            ->orderByRaw('CASE WHEN tanggal_jatuh_tempo IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->orderBy('tanggal', 'asc')
            ->get();

        $grandTotalSisa = (float) $invoices->sum('sisa_hutang');

        return view('print.hutang-supplier', [
            'mode' => 'supplier',
            'profil' => ProfilPerusahaan::getSettings(),
            'grouped' => collect(),
            'supplier' => $supplier,
            'invoices' => $invoices,
            'grandTotalTagihan' => (float) $invoices->sum(fn (Pembelian $pb): float => $pb->tagihanAktif()),
            'grandTotalDibayar' => (float) $invoices->sum('nominal_bayar'),
            'grandTotalSisa' => $grandTotalSisa,
            'terbilang' => PembelianPrintController::terbilang($grandTotalSisa),
            'printedAt' => now(),
        ]);
    }
}
