<?php

namespace App\Domains\Catalog\Services;

use App\Domains\Catalog\Models\Produk;
use Illuminate\Support\Collection;

class ProdukVariantService
{
    /**
     * Ekstrak nama motif dasar & kunci pengelompokan dari sebuah produk.
     * Contoh: "PVC Vifon 01 4m" / "PVC-VF-01-4M" -> motif_label: "PVC Vifon 01".
     *
     * @return array{motif_key: string, motif_label: string, length_label: ?string}
     */
    public function extractMotifInfo(Produk $produk): array
    {
        $nama = trim((string) $produk->nama);
        $baseName = trim((string) preg_replace(
            '/\s*(?:\(\s*\d+(?:[.,]\d+)?\s*(?:m|meter|cm)\s*\)|\b\d+(?:[.,]\d+)?\s*(?:m|meter|cm)\b)\s*$/iu',
            '',
            $nama
        ));

        if ($baseName === '') {
            $baseName = $nama;
        }

        $kode = trim((string) ($produk->kode_katalog ?? ''));
        $kodeBase = $kode !== ''
            ? trim((string) preg_replace('/[-_]\d+(?:[.,]\d+)?(?:M|CM)\s*$/iu', '', $kode))
            : '';

        $hasLengthPattern = ($baseName !== $nama) || ($kode !== '' && $kodeBase !== $kode);

        $katId = (string) ($produk->kategori_id ?? 0);
        $merekId = (string) ($produk->merek_id ?? 0);

        $motifKey = $hasLengthPattern
            ? 'motif:'.$katId.':'.$merekId.':'.mb_strtolower($baseName)
            : 'single:'.$produk->id;

        $lengthLabel = $this->formatLengthLabel($produk);

        return [
            'motif_key' => $motifKey,
            'motif_label' => $baseName,
            'length_label' => $lengthLabel,
        ];
    }

    /**
     * Format label panjang ringkas (misal "3m", "4m", "5m", "6m").
     */
    public function formatLengthLabel(Produk $produk): ?string
    {
        $pjg = $produk->panjang_meter !== null ? (float) $produk->panjang_meter : 0.0;
        if ($pjg > 0) {
            return $this->formatNumber($pjg).'m';
        }

        $nama = trim((string) $produk->nama);
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(m|meter|cm)\s*\)?\s*$/iu', $nama, $m)) {
            $unit = strtolower($m[2]) === 'cm' ? 'cm' : 'm';

            return str_replace(',', '.', $m[1]).$unit;
        }

        return filled($produk->ukuran) ? (string) $produk->ukuran : null;
    }

    /**
     * Format stok fisik yang ramah gudang/kasir (untuk PVC meter -> "12 lbr (36 m)").
     */
    public function formatPhysicalStock(Produk $produk, float $qty): string
    {
        $konv = $produk->getKonversiFisik($qty);

        if (($konv['qty_lembar'] ?? null) !== null) {
            $lbr = (float) $konv['qty_lembar'];
            $lbrStr = $this->formatNumber($lbr);
            $mStr = $this->formatNumber($qty);

            return "{$lbrStr} lbr ({$mStr} m)";
        }

        $shortUnit = $this->shortUnit($produk);
        $qtyStr = $this->formatNumber($qty);

        return $shortUnit !== '' ? "{$qtyStr} {$shortUnit}" : $qtyStr;
    }

    /**
     * Format stok ringkas untuk pill di Modal Katalog (misal "12 lbr" atau "Habis").
     */
    public function formatShortPillStock(Produk $produk, float $qty): string
    {
        if ($qty <= 0) {
            return 'Habis';
        }

        $konv = $produk->getKonversiFisik($qty);
        if (($konv['qty_lembar'] ?? null) !== null) {
            $lbr = (float) $konv['qty_lembar'];

            return $this->formatNumber($lbr).' lbr';
        }

        $shortUnit = $this->shortUnit($produk);
        $qtyStr = $this->formatNumber($qty);

        return $shortUnit !== '' ? "{$qtyStr} {$shortUnit}" : $qtyStr;
    }

    /**
     * Ambil seluruh varian panjang untuk satu produk (untuk StokIndex, ProdukDetail, StockOpname).
     *
     * @return array{
     *     has_variants: bool,
     *     motif_key: string,
     *     motif_label: string,
     *     variants: array<int, array<string, mixed>>
     * }
     */
    public function getLengthVariants(Produk $produk, ?int $gudangId = null): array
    {
        $info = $this->extractMotifInfo($produk);

        if (str_starts_with($info['motif_key'], 'single:')) {
            return [
                'has_variants' => false,
                'motif_key' => $info['motif_key'],
                'motif_label' => $info['motif_label'],
                'variants' => [],
            ];
        }

        $candidates = Produk::query()
            ->with(['stok.gudang', 'kategori', 'merek'])
            ->whereNull('deleted_at')
            ->where('kategori_id', $produk->kategori_id)
            ->when(
                $produk->merek_id !== null,
                fn ($q) => $q->where('merek_id', $produk->merek_id),
                fn ($q) => $q->whereNull('merek_id')
            )
            ->where('nama', 'like', $this->escapeLike($info['motif_label']).'%')
            ->get();

        $siblings = $candidates->filter(
            fn (Produk $item): bool => $this->extractMotifInfo($item)['motif_key'] === $info['motif_key']
        );

        if ($siblings->count() <= 1) {
            return [
                'has_variants' => false,
                'motif_key' => $info['motif_key'],
                'motif_label' => $info['motif_label'],
                'variants' => [],
            ];
        }

        $sorted = $siblings->sort(function (Produk $a, Produk $b): int {
            $pa = (float) ($a->panjang_meter ?? 9999);
            $pb = (float) ($b->panjang_meter ?? 9999);

            return $pa === $pb
                ? strcmp((string) $a->nama, (string) $b->nama)
                : ($pa <=> $pb);
        })->values();

        $variants = $sorted->map(function (Produk $item) use ($produk, $gudangId): array {
            $stokList = $item->stok;
            $totalStok = (float) $stokList->sum('jumlah');
            $gudangAktifStok = $gudangId !== null
                ? (float) ($stokList->firstWhere('gudang_id', $gudangId)?->jumlah ?? 0)
                : $totalStok;

            $gudangBreakdown = $stokList
                ->filter(fn ($s): bool => (float) $s->jumlah != 0.0)
                ->map(fn ($s): array => [
                    'gudang_id' => $s->gudang_id,
                    'nama_gudang' => $s->gudang?->nama_gudang ?? 'Gudang',
                    'jumlah' => (float) $s->jumlah,
                    'stok_label' => $this->formatPhysicalStock($item, (float) $s->jumlah),
                ])
                ->values()
                ->all();

            return [
                'id' => $item->id,
                'nama' => $item->nama,
                'kode_katalog' => $item->kode_katalog,
                'ukuran' => $item->ukuran,
                'panjang_meter' => $item->panjang_meter !== null ? (float) $item->panjang_meter : null,
                'length_label' => $this->formatLengthLabel($item) ?? '-',
                'satuan' => $item->satuan?->label() ?? '',
                'harga_jual' => (float) $item->harga_jual,
                'total_stok' => $totalStok,
                'stok_gudang_aktif' => $gudangAktifStok,
                'stok_label' => $this->formatPhysicalStock($item, $totalStok),
                'stok_gudang_aktif_label' => $this->formatPhysicalStock($item, $gudangAktifStok),
                'gudangs' => $gudangBreakdown,
                'is_current' => $item->id === $produk->id,
            ];
        })->all();

        return [
            'has_variants' => count($variants) > 1,
            'motif_key' => $info['motif_key'],
            'motif_label' => $info['motif_label'],
            'variants' => $variants,
        ];
    }

    /**
     * Ambil seluruh Model Produk satu motif (diurutkan berdasarkan panjang_meter).
     *
     * @return Collection<int, Produk>
     */
    public function getSiblingModels(Produk $produk): Collection
    {
        $info = $this->extractMotifInfo($produk);
        if (str_starts_with($info['motif_key'], 'single:')) {
            return collect([$produk]);
        }

        $candidates = Produk::query()
            ->with(['kategori', 'merek'])
            ->whereNull('deleted_at')
            ->where('kategori_id', $produk->kategori_id)
            ->when(
                $produk->merek_id !== null,
                fn ($q) => $q->where('merek_id', $produk->merek_id),
                fn ($q) => $q->whereNull('merek_id')
            )
            ->where('nama', 'like', $this->escapeLike($info['motif_label']).'%')
            ->get()
            ->filter(fn (Produk $item): bool => $this->extractMotifInfo($item)['motif_key'] === $info['motif_key']);

        if ($candidates->isEmpty()) {
            return collect([$produk]);
        }

        return $candidates->sort(function (Produk $a, Produk $b): int {
            $pa = (float) ($a->panjang_meter ?? 9999);
            $pb = (float) ($b->panjang_meter ?? 9999);

            return $pa === $pb
                ? strcmp((string) $a->nama, (string) $b->nama)
                : ($pa <=> $pb);
        })->values();
    }

    /**
     * Batch-attach varian panjang ke seluruh koleksi produk Katalog dalam 1 query tunggal (Zero N+1).
     *
     * @param  Collection<int, Produk>  $products
     * @return array<int, array{motif_label: string, variants: array<int, array<string, mixed>>}>
     */
    public function buildCatalogVariantMap(Collection $products, ?int $gudangId = null): array
    {
        if ($products->isEmpty()) {
            return [];
        }

        $productMotifs = [];
        $kategoriIds = [];
        $hasMultiLengthCandidate = false;

        foreach ($products as $p) {
            $info = $this->extractMotifInfo($p);
            $productMotifs[$p->id] = $info;
            if (! str_starts_with($info['motif_key'], 'single:')) {
                $hasMultiLengthCandidate = true;
                if ($p->kategori_id !== null) {
                    $kategoriIds[$p->kategori_id] = true;
                }
            }
        }

        if (! $hasMultiLengthCandidate || empty($kategoriIds)) {
            return [];
        }

        // 1 query tunggal untuk mengambil seluruh kandidat varian dalam kategori terkait + total stok gudang aktif
        $allCandidates = Produk::query()
            ->whereNull('deleted_at')
            ->whereIn('kategori_id', array_keys($kategoriIds))
            ->withSum(['stok as stok_gudang_aktif' => function ($sq) use ($gudangId): void {
                if ($gudangId !== null) {
                    $sq->where('gudang_id', $gudangId);
                }
            }], 'jumlah')
            ->get();

        $grouped = [];
        foreach ($allCandidates as $cand) {
            $info = $this->extractMotifInfo($cand);
            if (str_starts_with($info['motif_key'], 'single:')) {
                continue;
            }
            $grouped[$info['motif_key']][] = [
                'model' => $cand,
                'info' => $info,
            ];
        }

        $motifSummaries = [];
        foreach ($grouped as $motifKey => $entries) {
            if (count($entries) <= 1) {
                continue;
            }

            usort($entries, function (array $a, array $b): int {
                $pa = (float) ($a['model']->panjang_meter ?? 9999);
                $pb = (float) ($b['model']->panjang_meter ?? 9999);

                return $pa === $pb
                    ? strcmp((string) $a['model']->nama, (string) $b['model']->nama)
                    : ($pa <=> $pb);
            });

            $motifLabel = $entries[0]['info']['motif_label'];
            $variants = [];
            foreach ($entries as $entry) {
                /** @var Produk $m */
                $m = $entry['model'];
                $stok = (float) ($m->stok_gudang_aktif ?? 0);
                $variants[] = [
                    'id' => $m->id,
                    'nama' => $m->nama,
                    'length_label' => $entry['info']['length_label'] ?? '-',
                    'stok' => $stok,
                    'short_stok' => $this->formatShortPillStock($m, $stok),
                    'physical_stok' => $this->formatPhysicalStock($m, $stok),
                ];
            }

            $motifSummaries[$motifKey] = [
                'motif_label' => $motifLabel,
                'variants' => $variants,
            ];
        }

        $map = [];
        foreach ($products as $p) {
            $key = $productMotifs[$p->id]['motif_key'];
            if (isset($motifSummaries[$key])) {
                $map[$p->id] = $motifSummaries[$key];
            }
        }

        return $map;
    }

    private function shortUnit(Produk $produk): string
    {
        $val = strtolower((string) ($produk->satuan?->value ?? ''));

        return match ($val) {
            'meter' => 'm',
            'lembar' => 'lbr',
            'batang' => 'btg',
            'zak' => 'zak',
            'dus' => 'dus',
            'pcs' => 'pcs',
            'roll' => 'roll',
            'kg' => 'kg',
            'kaleng' => 'klg',
            'set' => 'set',
            default => $val,
        };
    }

    private function formatNumber(float $val): string
    {
        $decimals = abs($val - round($val)) < 0.005 ? 0 : 2;

        return number_format($val, $decimals, ',', '.');
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
