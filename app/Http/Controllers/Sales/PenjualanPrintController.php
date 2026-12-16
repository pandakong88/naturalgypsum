<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Services\DocumentPrintGuardService;
use App\Domains\Sales\Models\Penjualan;
use App\Http\Controllers\Controller;
use App\Services\ThermalEscPosService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class PenjualanPrintController extends Controller
{
    /**
     * Cek status kunci & kuota cetak semua dokumen pada transaksi penjualan ini.
     */
    public function printStatus(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        return response()->json($guard->getStatusSummary($penjualan, $request->user()));
    }

    /**
     * Staff mengajukan permintaan izin cetak ulang online ke Owner / Approver.
     */
    public function requestReprint(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        $validated = $request->validate([
            'document_group' => ['required', 'in:nota,surat_jalan,paket'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'document_group.required' => 'Jenis dokumen cetak ulang wajib dipilih.',
            'reason.required' => 'Alasan cetak ulang wajib diisi.',
            'reason.min' => 'Alasan cetak ulang minimal 3 karakter.',
        ]);

        $group = DocumentPrintGroup::from($validated['document_group']);

        try {
            $approvalReq = $guard->requestApproval($penjualan, $group, $request->user(), $validated['reason']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $approvalUrl = route('admin.izin-cetak.index');
        $waText = implode("\n", [
            '*PERMINTAAN IZIN CETAK ULANG*',
            'No. Nota: '.$penjualan->no_penjualan,
            'Dokumen: '.$group->label(),
            'Pemohon: '.$request->user()->name,
            'Alasan: '.$approvalReq->reason,
            'Link ACC: '.$approvalUrl,
        ]);

        return response()->json([
            'message' => 'Permintaan izin cetak ulang berhasil dikirim ke Owner.',
            'request_id' => $approvalReq->id,
            'wa_text' => $waText,
            'wa_url' => 'https://wa.me/?text='.rawurlencode($waText),
            'approval_url' => $approvalUrl,
            'summary' => $guard->getStatusSummary($penjualan, $request->user()),
        ], 201);
    }

    /**
     * Konsumsi kuota cetak untuk Cetak via Browser (PC / Fallback) pada halaman Preview Thermal.
     */
    public function consumeBrowserPrint(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): JsonResponse
    {
        Gate::authorize('view', $penjualan);

        $validated = $request->validate([
            'document_group' => ['required', 'in:nota,surat_jalan'],
            'document_format' => ['required', 'in:struk_thermal,surat_jalan_thermal'],
            'approval_token' => ['nullable', 'string', 'max:20'],
            'bypass_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $group = DocumentPrintGroup::from($validated['document_group']);
        $result = $guard->consumePrintQuota(
            $penjualan,
            $group,
            $validated['document_format'],
            $request->user(),
            $validated['approval_token'] ?? null,
            $validated['bypass_reason'] ?? null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return response()->json([
                'locked' => true,
                'document_group' => $group->value,
                'document_label' => $group->label(),
                'message' => $result['error'] ?? 'Dokumen terkunci dan memerlukan izin cetak ulang.',
                'status_info' => $result['status_info'] ?? null,
                'summary' => $result['summary'] ?? $guard->getStatusSummary($penjualan, $request->user()),
            ], 423);
        }

        return response()->json([
            'allowed' => true,
            'is_copy' => $result['is_copy'],
            'print_number' => $result['print_number'],
            'copy_meta' => $result['copy_meta'],
            'summary' => $guard->getStatusSummary($penjualan, $request->user()),
        ]);
    }

    /**
     * Cetak Faktur Penjualan resmi (A4 / A5).
     */
    public function faktur(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): View
    {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->isMethod('post') ? $request->input('bypass_reason') : null;

        $result = $guard->consumePrintQuota(
            $penjualan,
            DocumentPrintGroup::Nota,
            'faktur_a4',
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return $this->lockedView($penjualan, DocumentPrintGroup::Nota, 'Faktur Penjualan A4/A5', route('penjualan.print.faktur', $penjualan), $result, $guard, $request);
        }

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
            'copyMeta' => $result['copy_meta'],
        ]);
    }

    /**
     * Cetak Surat Jalan / Bukti Muat Barang Gudang & Sopir (A4 / A5, Tanpa Nominal Uang).
     */
    public function suratJalan(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): View
    {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->isMethod('post') ? $request->input('bypass_reason') : null;

        $result = $guard->consumePrintQuota(
            $penjualan,
            DocumentPrintGroup::SuratJalan,
            'surat_jalan_a4',
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return $this->lockedView($penjualan, DocumentPrintGroup::SuratJalan, 'Surat Jalan A4/A5', route('penjualan.print.surat-jalan', $penjualan), $result, $guard, $request);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk.kategori',
            'details.produk.merek',
            'details.gudang',
            'details.pemenuhanBeliLewat.supplier',
        ]);

        return view('print.surat-jalan', [
            'penjualan' => $penjualan,
            'copyMeta' => $result['copy_meta'],
        ]);
    }

    /**
     * Cetak Struk Kasir Thermal (80mm / 58mm POS).
     * Non-destruktif saat dibuka agar tombol RawBT / Browser Print pada halaman ini mengonsumsi tepat 1 kuota.
     */
    public function thermal(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): View
    {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->isMethod('post') ? $request->input('bypass_reason') : null;

        $access = $guard->inspectAccess(
            $penjualan,
            DocumentPrintGroup::Nota,
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null
        );

        if (! $access['allowed']) {
            return $this->lockedView($penjualan, DocumentPrintGroup::Nota, 'Struk Kasir Thermal', route('penjualan.print.thermal', $penjualan), $access, $guard, $request);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
        ]);

        return view('print.thermal', [
            'penjualan' => $penjualan,
            'copyMeta' => $access['copy_meta'],
            'approvalToken' => is_string($token) ? $token : null,
            'bypassReason' => is_string($bypassReason) ? $bypassReason : null,
            'printSummary' => $access['summary'],
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT untuk cetak 1-klik langsung dari Tablet/Android (USB/Bluetooth/LAN).
     */
    public function thermalRawBt(
        Request $request,
        Penjualan $penjualan,
        ThermalEscPosService $escPos,
        DocumentPrintGuardService $guard
    ): JsonResponse {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->input('bypass_reason');

        $result = $guard->consumePrintQuota(
            $penjualan,
            DocumentPrintGroup::Nota,
            'struk_thermal',
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return response()->json([
                'locked' => true,
                'document_group' => DocumentPrintGroup::Nota->value,
                'document_label' => DocumentPrintGroup::Nota->label(),
                'message' => $result['error'] ?? 'Struk Kasir sudah pernah dicetak. Butuh izin cetak ulang Owner.',
                'status_info' => $result['status_info'] ?? null,
                'summary' => $result['summary'] ?? $guard->getStatusSummary($penjualan, $request->user()),
            ], 423);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $openDrawer = $request->boolean('drawer', false);
        $binary = $escPos->buildPenjualanReceipt($penjualan, $width, $openDrawer, $result['copy_meta']);

        return response()->json(array_merge(
            $escPos->toRawBtPayload($binary, $width),
            [
                'is_copy' => $result['is_copy'],
                'print_number' => $result['print_number'],
                'copy_meta' => $result['copy_meta'],
                'summary' => $guard->getStatusSummary($penjualan, $request->user()),
            ]
        ));
    }

    /**
     * Preview & Cetak Surat Jalan / Slip Muat Thermal (80mm / 58mm, Tanpa Harga).
     */
    public function suratJalanThermal(Request $request, Penjualan $penjualan, DocumentPrintGuardService $guard): View
    {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->isMethod('post') ? $request->input('bypass_reason') : null;

        $access = $guard->inspectAccess(
            $penjualan,
            DocumentPrintGroup::SuratJalan,
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null
        );

        if (! $access['allowed']) {
            return $this->lockedView($penjualan, DocumentPrintGroup::SuratJalan, 'Surat Jalan Thermal', route('penjualan.print.surat-jalan-thermal', $penjualan), $access, $guard, $request);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
            'details.pemenuhanBeliLewat.supplier',
        ]);

        return view('print.surat-jalan-thermal', [
            'penjualan' => $penjualan,
            'copyMeta' => $access['copy_meta'],
            'approvalToken' => is_string($token) ? $token : null,
            'bypassReason' => is_string($bypassReason) ? $bypassReason : null,
            'printSummary' => $access['summary'],
        ]);
    }

    /**
     * Endpoint JSON ESC/POS RawBT khusus Surat Jalan / Slip Muat Gudang (Tanpa Harga).
     */
    public function suratJalanRawBt(
        Request $request,
        Penjualan $penjualan,
        ThermalEscPosService $escPos,
        DocumentPrintGuardService $guard
    ): JsonResponse {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->input('bypass_reason');

        $result = $guard->consumePrintQuota(
            $penjualan,
            DocumentPrintGroup::SuratJalan,
            'surat_jalan_thermal',
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return response()->json([
                'locked' => true,
                'document_group' => DocumentPrintGroup::SuratJalan->value,
                'document_label' => DocumentPrintGroup::SuratJalan->label(),
                'message' => $result['error'] ?? 'Surat Jalan sudah pernah dicetak. Butuh izin cetak ulang Owner.',
                'status_info' => $result['status_info'] ?? null,
                'summary' => $result['summary'] ?? $guard->getStatusSummary($penjualan, $request->user()),
            ], 423);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
            'details.pemenuhanBeliLewat.supplier',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $binary = $escPos->buildSuratJalanReceipt($penjualan, $width, null, $result['copy_meta']);

        return response()->json(array_merge(
            $escPos->toRawBtPayload($binary, $width),
            [
                'is_copy' => $result['is_copy'],
                'print_number' => $result['print_number'],
                'copy_meta' => $result['copy_meta'],
                'summary' => $guard->getStatusSummary($penjualan, $request->user()),
            ]
        ));
    }

    /**
     * Endpoint JSON ESC/POS RawBT Paket 1-Klik 3 Lembar Auto-Cut (1 Struk Kasir + 2 Surat Jalan Tanpa Harga).
     */
    public function thermalPaketRawBt(
        Request $request,
        Penjualan $penjualan,
        ThermalEscPosService $escPos,
        DocumentPrintGuardService $guard
    ): JsonResponse {
        Gate::authorize('view', $penjualan);

        $token = $request->input('approval_token');
        $bypassReason = $request->input('bypass_reason');

        $result = $guard->consumePrintQuota(
            $penjualan,
            DocumentPrintGroup::Paket,
            'thermal_paket',
            $request->user(),
            is_string($token) ? $token : null,
            is_string($bypassReason) ? $bypassReason : null,
            $request->ip()
        );

        if (! $result['allowed']) {
            return response()->json([
                'locked' => true,
                'document_group' => DocumentPrintGroup::Paket->value,
                'document_label' => DocumentPrintGroup::Paket->label(),
                'message' => $result['error'] ?? 'Paket cetak terkunci karena dokumen sudah pernah dicetak.',
                'status_info' => $result['status_info'] ?? null,
                'summary' => $result['summary'] ?? $guard->getStatusSummary($penjualan, $request->user()),
            ], 423);
        }

        $penjualan->load([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'details.produk',
            'details.gudang',
            'details.pemenuhanBeliLewat.supplier',
        ]);

        $width = (int) $request->integer('width', 80) <= 58 ? 58 : 80;
        $openDrawer = $request->boolean('drawer', false);
        $sjCopies = max(1, min(5, $request->integer('sj_copies', 2)));
        $binary = $escPos->buildPenjualanWithSuratJalanReceipt(
            $penjualan,
            $width,
            $openDrawer,
            $sjCopies,
            $result['nota_copy_meta'] ?? null,
            $result['sj_copy_meta'] ?? null
        );

        return response()->json(array_merge(
            $escPos->toRawBtPayload($binary, $width),
            [
                'is_copy' => $result['is_copy'],
                'nota_copy_meta' => $result['nota_copy_meta'] ?? null,
                'sj_copy_meta' => $result['sj_copy_meta'] ?? null,
                'summary' => $guard->getStatusSummary($penjualan, $request->user()),
            ]
        ));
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

    /**
     * @param  array<string, mixed>  $guardResult
     */
    private function lockedView(
        Penjualan $penjualan,
        DocumentPrintGroup $group,
        string $formatTitle,
        string $targetUrl,
        array $guardResult,
        DocumentPrintGuardService $guard,
        Request $request
    ): View {
        $summary = $guardResult['summary'] ?? $guard->getStatusSummary($penjualan, $request->user());

        return view('print.locked', [
            'penjualan' => $penjualan,
            'documentGroup' => $group,
            'formatTitle' => $formatTitle,
            'targetUrl' => $targetUrl,
            'errorMessage' => $guardResult['error'] ?? null,
            'groupInfo' => $summary[$group->value],
            'summary' => $summary,
            'canBypass' => $request->user()->can('bypass_print_limit'),
            'canApprove' => $request->user()->can('approve_reprint_requests'),
            'recentLogs' => $penjualan->printLogs()
                ->with(['printer:id,name', 'approver:id,name'])
                ->where('document_group', $group->value)
                ->limit(5)
                ->get(),
        ]);
    }
}
