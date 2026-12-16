<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Inventory\Enums\JenisMutasiStok;
use App\Domains\Inventory\Models\Stok;
use App\Domains\Inventory\Services\StockService;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelPembelianAction
{
    public function __construct(
        protected StockService $stockService,
        protected ActivityLogService $activityLog
    ) {}

    /**
     * Cancel a purchase transaction.
     * If the purchase was already received in the warehouse, checks stock sufficiency and reverts inventory.
     */
    public function execute(Pembelian $pembelian, ?string $alasan = null, ?int $userId = null): Pembelian
    {
        if ($pembelian->status === StatusPembelian::Cancelled) {
            throw new InvalidArgumentException("Transaksi pembelian {$pembelian->no_pembelian} sudah dibatalkan sebelumnya.");
        }

        $userId = $userId ?? Auth::id();

        return DB::transaction(function () use ($pembelian, $alasan, $userId) {
            /** @var Pembelian $lockedPembelian */
            $lockedPembelian = Pembelian::lockForUpdate()
                ->with(['details.produk', 'details.gudang', 'supplier'])
                ->findOrFail($pembelian->id);

            if ($lockedPembelian->status === StatusPembelian::Cancelled) {
                throw new InvalidArgumentException("Transaksi pembelian {$lockedPembelian->no_pembelian} sudah dibatalkan sebelumnya.");
            }

            $oldStatus = $lockedPembelian->status;
            $hasReceivedGoods = $lockedPembelian->hasReceivedGoods();

            $linkedBeliLewats = PemenuhanBeliLewat::with('penjualan')
                ->where('pembelian_id', $lockedPembelian->id)
                ->lockForUpdate()
                ->get();

            $beliLewatPairs = $linkedBeliLewats
                ->map(fn (PemenuhanBeliLewat $bl): string => "{$bl->produk_id}:{$bl->gudang_id}")
                ->unique()
                ->all();

            // Determine exact received quantity per line to revert (supports both Received and Partial POs)
            $revertItems = [];
            if ($hasReceivedGoods) {
                foreach ($lockedPembelian->details as $item) {
                    $qtyToRevert = $lockedPembelian->isPartial()
                        ? (float) $item->jumlah_diterima
                        : ((float) $item->jumlah_diterima > 0.0 ? (float) $item->jumlah_diterima : (float) $item->jumlah);

                    if ($qtyToRevert <= 0.0) {
                        continue;
                    }

                    $stokTersedia = (float) (Stok::where('produk_id', $item->produk_id)
                        ->where('gudang_id', $item->gudang_id)
                        ->lockForUpdate()
                        ->value('jumlah') ?? 0);

                    $isBeliLewatFulfillmentLine = in_array("{$item->produk_id}:{$item->gudang_id}", $beliLewatPairs, true);

                    if (! $isBeliLewatFulfillmentLine && $stokTersedia < $qtyToRevert) {
                        $namaProduk = $item->produk?->nama ?? "Produk #{$item->produk_id}";
                        $namaGudang = $item->gudang?->nama ?? "Gudang #{$item->gudang_id}";

                        throw new InvalidArgumentException(
                            "Tidak dapat membatalkan transaksi: Stok {$namaProduk} di {$namaGudang} tersisa {$stokTersedia}, tidak mencukupi untuk menarik kembali {$qtyToRevert} unit (kemungkinan barang sudah terjual atau terpakai)."
                        );
                    }

                    $revertItems[] = ['item' => $item, 'qty' => $qtyToRevert];
                }
            }

            $catatanBatal = filled($alasan) ? trim($alasan) : 'Dibatalkan oleh pengguna';

            // Revert warehouse stocks only for quantities physically received
            foreach ($revertItems as $entry) {
                $item = $entry['item'];
                $this->stockService->decrease(
                    produk: $item->produk,
                    gudang: $item->gudang,
                    qty: $entry['qty'],
                    jenis: JenisMutasiStok::ReturKeSupplier,
                    referensi: "BATAL-{$lockedPembelian->no_pembelian}",
                    referensiType: 'pembelian',
                    referensiId: $lockedPembelian->id,
                    userId: $userId,
                    tanggal: Carbon::now()
                );
            }

            $oldKeterangan = $lockedPembelian->keterangan;
            $newKeterangan = trim(($oldKeterangan ? $oldKeterangan.' | ' : '')."[Dibatalkan: {$catatanBatal}]");

            $lockedPembelian->update([
                'status' => StatusPembelian::Cancelled,
                'sisa_hutang' => 0.00,
                'keterangan' => $newKeterangan,
                'updated_by' => $userId,
            ]);

            // Re-open linked Beli Lewat items back into pending queue if their sales invoice is still active
            foreach ($linkedBeliLewats as $bl) {
                if ($bl->penjualan && ! $bl->penjualan->isDibatalkan()) {
                    $bl->update([
                        'status' => StatusBeliLewat::Menunggu,
                        'pembelian_id' => null,
                        'fulfilled_by' => null,
                        'fulfilled_at' => null,
                    ]);
                } else {
                    $bl->update([
                        'pembelian_id' => null,
                    ]);
                }
            }

            $this->activityLog->log(
                action: 'cancel',
                description: "Membatalkan transaksi pembelian {$lockedPembelian->no_pembelian} (".($hasReceivedGoods ? 'Stok yang sudah masuk ditarik kembali dari gudang' : 'Status PO Dibatalkan')."). Alasan: {$catatanBatal}",
                subject: $lockedPembelian,
                oldValues: [
                    'status' => $oldStatus->value,
                    'sisa_hutang' => (float) $lockedPembelian->getOriginal('sisa_hutang'),
                ],
                newValues: [
                    'status' => StatusPembelian::Cancelled->value,
                    'sisa_hutang' => 0.00,
                    'alasan_batal' => $catatanBatal,
                ],
                userId: $userId
            );

            return $lockedPembelian->fresh(['details.produk', 'details.gudang', 'supplier', 'pembayaran', 'penerimaan.details']);
        });
    }
}
