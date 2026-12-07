<?php

namespace App\Domains\Purchasing\Actions;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\PembayaranPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordBatchPembayaranPembelianAction
{
    public function __construct(
        protected RecordPembayaranPembelianAction $recordSinglePayment,
        protected ActivityLogService $activityLog
    ) {}

    /**
     * Record a combined supplier payment allocated across one or multiple unpaid purchase invoices atomically.
     *
     * @param  array<int, array{pembelian_id: int, nominal: float|int|string}>  $allocations
     * @return Collection<int, PembayaranPembelian>
     */
    public function execute(
        Supplier $supplier,
        array $allocations,
        string|Carbon $tanggalBayar,
        string $metodePembayaran = 'transfer',
        ?string $keterangan = null,
        ?int $userId = null
    ): Collection {
        $validAllocations = collect($allocations)
            ->map(fn (array $row): array => [
                'pembelian_id' => (int) ($row['pembelian_id'] ?? 0),
                'nominal' => round((float) ($row['nominal'] ?? 0), 2),
            ])
            ->filter(fn (array $row): bool => $row['pembelian_id'] > 0 && $row['nominal'] > 0)
            ->groupBy('pembelian_id')
            ->map(fn (Collection $group, int $pembelianId): array => [
                'pembelian_id' => $pembelianId,
                'nominal' => round((float) $group->sum('nominal'), 2),
            ])
            ->values();

        if ($validAllocations->isEmpty()) {
            throw new InvalidArgumentException('Minimal satu faktur harus memiliki nominal alokasi lebih dari Rp 0.');
        }

        $userId = $userId ?? Auth::id();
        $tanggal = $tanggalBayar instanceof Carbon ? $tanggalBayar : Carbon::parse($tanggalBayar);
        $metodeNormalized = $metodePembayaran === 'cash' ? 'tunai' : $metodePembayaran;
        $isMultiInvoice = $validAllocations->count() > 1;

        return DB::transaction(function () use (
            $supplier,
            $validAllocations,
            $tanggal,
            $metodeNormalized,
            $keterangan,
            $userId,
            $isMultiInvoice
        ): Collection {
            $createdPayments = collect();
            $pembelianMap = Pembelian::where('supplier_id', $supplier->id)
                ->whereIn('id', $validAllocations->pluck('pembelian_id')->all())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalBatch = 0.0;
            $invoiceNumbers = [];

            foreach ($validAllocations as $row) {
                /** @var Pembelian|null $pembelian */
                $pembelian = $pembelianMap->get($row['pembelian_id']);

                if (! $pembelian) {
                    throw new InvalidArgumentException("Faktur pembelian #{$row['pembelian_id']} tidak ditemukan untuk supplier {$supplier->nama_supplier}.");
                }

                if ($pembelian->isCancelled()) {
                    throw new InvalidArgumentException("Faktur {$pembelian->no_pembelian} sudah dibatalkan dan tidak dapat dibayar.");
                }

                if ($pembelian->isOrdered()) {
                    throw new InvalidArgumentException("PO {$pembelian->no_pembelian} belum memiliki barang diterima di gudang sehingga belum menjadi hutang aktif.");
                }

                $sisa = (float) $pembelian->sisa_hutang;
                if ($row['nominal'] > $sisa + 0.01) {
                    throw new InvalidArgumentException(
                        "Nominal alokasi untuk {$pembelian->no_pembelian} (Rp ".number_format($row['nominal'], 0, ',', '.').') melebihi sisa hutang (Rp '.number_format($sisa, 0, ',', '.').').'
                    );
                }

                $notePrefix = $isMultiInvoice ? '[Transfer Gabungan] ' : '';
                $fullNote = filled($keterangan)
                    ? trim($notePrefix.$keterangan)
                    : ($isMultiInvoice ? 'Pembayaran gabungan multi-faktur ke '.$supplier->nama_supplier : null);

                $payment = $this->recordSinglePayment->execute(
                    pembelian: $pembelian,
                    nominal: $row['nominal'],
                    tanggalBayar: $tanggal,
                    metodePembayaran: $metodeNormalized,
                    keterangan: $fullNote,
                    userId: $userId
                );

                $createdPayments->push($payment);
                $totalBatch += $row['nominal'];
                $invoiceNumbers[] = $pembelian->no_pembelian;
            }

            if ($isMultiInvoice) {
                $this->activityLog->log(
                    action: 'batch_payment',
                    description: 'Mencatat pembayaran gabungan ke supplier '.$supplier->nama_supplier.' sebesar Rp '.number_format($totalBatch, 0, ',', '.').' untuk '.count($invoiceNumbers).' faktur ('.implode(', ', $invoiceNumbers).')',
                    subject: $supplier,
                    newValues: [
                        'supplier_id' => $supplier->id,
                        'total_nominal' => $totalBatch,
                        'metode_pembayaran' => $metodeNormalized,
                        'invoices' => $invoiceNumbers,
                        'keterangan' => $keterangan,
                    ],
                    userId: $userId
                );
            }

            return $createdPayments;
        });
    }
}
