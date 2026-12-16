<?php

namespace App\Domains\Sales\Services;

use App\Domains\Catalog\Models\Pelanggan;
use App\Domains\Catalog\Models\Produk;
use App\Domains\Sales\Models\AturanDiskon;

class DiscountCalculationService
{
    /**
     * Calculate optimal discount for a product, customer, and purchase quantity.
     *
     * @return array{
     *     has_discount: bool,
     *     aturan_id: ?int,
     *     aturan_nama: ?string,
     *     jenis_diskon: string,
     *     nilai_diskon: float,
     *     effective_jenis_diskon: string,
     *     effective_nilai_diskon: float,
     *     diskon_per_unit: float,
     *     harga_dasar: float,
     *     harga_setelah_diskon: float,
     *     total_diskon: float,
     *     subtotal: float,
     *     is_partial_packaging: bool,
     *     eligible_qty: float,
     *     sisa_eceran_qty: float,
     *     promo_detail: ?string
     * }
     */
    public function calculate(Produk $produk, ?Pelanggan $pelanggan, float $qty, ?float $customBasePrice = null): array
    {
        $hargaDasar = $customBasePrice !== null ? (float) $customBasePrice : $produk->getHargaUntukPelanggan($pelanggan?->tipe);

        $rules = AturanDiskon::active()
            ->validToday()
            ->with(['kategoris', 'mereks', 'produks'])
            ->orderByDesc('priority')
            ->get();

        $bestRule = null;
        $bestCalc = null;
        $maxTotalDiscount = 0.0;

        foreach ($rules as $rule) {
            if ($rule->appliesTo($produk, $pelanggan, $qty)) {
                $calc = $rule->calculateForOrder($produk, $hargaDasar, $qty);
                if ($calc['total_diskon'] > $maxTotalDiscount) {
                    $maxTotalDiscount = $calc['total_diskon'];
                    $bestRule = $rule;
                    $bestCalc = $calc;
                }
            }
        }

        if ($bestRule && $bestCalc && $maxTotalDiscount > 0) {
            $gross = round($hargaDasar * $qty, 2);
            $totalDiskon = min($gross, round($bestCalc['total_diskon'], 2));
            $subtotal = max(0.0, round($gross - $totalDiskon, 2));
            $diskonPerUnit = $qty > 0 ? round($totalDiskon / $qty, 2) : 0.0;
            $hargaSetelahDiskon = max(0.0, round($hargaDasar - $diskonPerUnit, 2));

            $ruleJenis = strtolower((string) $bestRule->jenis_diskon);
            $isPurePercent = $ruleJenis === 'persentase' && ! $bestCalc['is_partial_packaging'];
            $effectiveJenis = $isPurePercent ? 'persentase' : 'nominal';
            $effectiveNilai = $isPurePercent ? (float) $bestRule->nilai_diskon : $totalDiskon;

            return [
                'has_discount' => true,
                'aturan_id' => $bestRule->id,
                'aturan_nama' => $bestRule->nama,
                'jenis_diskon' => $ruleJenis,
                'nilai_diskon' => (float) $bestRule->nilai_diskon,
                'effective_jenis_diskon' => $effectiveJenis,
                'effective_nilai_diskon' => $effectiveNilai,
                'diskon_per_unit' => $diskonPerUnit,
                'harga_dasar' => $hargaDasar,
                'harga_setelah_diskon' => $hargaSetelahDiskon,
                'total_diskon' => $totalDiskon,
                'subtotal' => $subtotal,
                'is_partial_packaging' => $bestCalc['is_partial_packaging'],
                'eligible_qty' => $bestCalc['eligible_qty'],
                'sisa_eceran_qty' => $bestCalc['sisa_eceran_qty'],
                'promo_detail' => $bestCalc['promo_detail'],
            ];
        }

        return [
            'has_discount' => false,
            'aturan_id' => null,
            'aturan_nama' => null,
            'jenis_diskon' => 'nominal',
            'nilai_diskon' => 0.0,
            'effective_jenis_diskon' => 'nominal',
            'effective_nilai_diskon' => 0.0,
            'diskon_per_unit' => 0.0,
            'harga_dasar' => $hargaDasar,
            'harga_setelah_diskon' => $hargaDasar,
            'total_diskon' => 0.0,
            'subtotal' => round($hargaDasar * $qty, 2),
            'is_partial_packaging' => false,
            'eligible_qty' => 0.0,
            'sisa_eceran_qty' => $qty,
            'promo_detail' => null,
        ];
    }
}
