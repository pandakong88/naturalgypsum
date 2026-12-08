<?php

namespace App\Http\Controllers\Production;

use App\Domains\Administration\Models\ProfilPerusahaan;
use App\Domains\Production\Models\Produksi;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class ProduksiPrintController extends Controller
{
    /**
     * Cetak Bukti Produksi & Serah Terima Workshop ke Gudang (A4).
     */
    public function bukti(int $id): View
    {
        $produksi = Produksi::withTrashed()
            ->with([
                'gudang',
                'user',
                'creator',
                'details.produk.kategori',
                'details.produk.merek',
                'bahanMutations.produk.kategori',
                'bahanMutations.produk.merek',
            ])
            ->findOrFail($id);

        Gate::authorize('view', $produksi);

        $meta = self::parseBatchMeta($produksi->catatan);

        return view('print.bukti-produksi', [
            'produksi' => $produksi,
            'profil' => ProfilPerusahaan::getSettings(),
            'batchShift' => $meta['shift'],
            'batchPenanggungJawab' => $meta['penanggung_jawab'],
            'batchCatatanBersih' => $meta['catatan'],
            'canViewHpp' => auth()->user()?->can('view_purchase_prices') ?? false,
        ]);
    }

    /**
     * Parse structured `[Shift: ... | Tim/Tukang: ...]` metadata from catatan field.
     *
     * @return array{shift: string, penanggung_jawab: string, catatan: string}
     */
    public static function parseBatchMeta(?string $rawCatatan): array
    {
        $raw = trim((string) $rawCatatan);
        $shift = '';
        $penanggungJawab = '';
        $cleanCatatan = $raw;

        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/s', $raw, $matches) === 1) {
            $metaParts = explode('|', $matches[1]);
            foreach ($metaParts as $part) {
                $part = trim($part);
                if (str_starts_with($part, 'Shift:')) {
                    $shift = trim(substr($part, strlen('Shift:')));
                } elseif (str_starts_with($part, 'Tim/Tukang:')) {
                    $penanggungJawab = trim(substr($part, strlen('Tim/Tukang:')));
                }
            }
            $cleanCatatan = trim($matches[2]);
        }

        return [
            'shift' => $shift,
            'penanggung_jawab' => $penanggungJawab,
            'catatan' => $cleanCatatan,
        ];
    }
}
