<?php

namespace App\Livewire\Purchasing;

use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Actions\RecordBatchPembayaranPembelianAction;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Hutang Supplier')]
class HutangSupplierIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $statusFilter = 'berhutang'; // 'berhutang' | 'semua'

    public string $dueBucket = ''; // '' | 'overdue' | 'due_soon' | 'safe'

    public string $sortBy = 'total_sisa_hutang'; // 'total_sisa_hutang' | 'nearest_due_date' | 'nama_supplier' | 'unpaid_count'

    public string $sortDirection = 'desc';

    // Detail Invoices Modal
    public bool $isDetailModalOpen = false;

    public ?int $selectedSupplierId = null;

    /** @var array<int, int> */
    public array $expandedInvoiceIds = [];

    // Batch Multi-Invoice Payment Modal
    public bool $isBatchModalOpen = false;

    public ?int $batchSupplierId = null;

    public float|int|string $batchTotalNominal = '';

    public string $batchTanggalBayar = '';

    public string $batchMetodePembayaran = 'transfer';

    public string $batchKeterangan = '';

    /**
     * @var array<int, array{
     *     pembelian_id: int,
     *     no_pembelian: string,
     *     no_faktur_supplier: string|null,
     *     tanggal: string,
     *     jatuh_tempo: string|null,
     *     due_diff_days: int|null,
     *     sisa_hutang: float,
     *     nominal: float|int|string
     * }>
     */
    public array $batchAllocations = [];

    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->can('view_purchases') && $user->can('view_purchase_prices'), 403);
    }

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function setDueBucket(string $bucket): void
    {
        $this->dueBucket = $this->dueBucket === $bucket ? '' : $bucket;
        if (filled($this->dueBucket) && $this->statusFilter === 'semua') {
            $this->statusFilter = 'berhutang';
        }
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'berhutang';
        $this->dueBucket = '';
        $this->sortBy = 'total_sisa_hutang';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function sortByColumn(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = in_array($column, ['nama_supplier', 'nearest_due_date'], true) ? 'asc' : 'desc';
        }
        $this->resetPage();
    }

    // --- Supplier Detail Invoices Modal ---

    public function showSupplierInvoices(int $supplierId): void
    {
        $this->authorizeAccess();
        $this->selectedSupplierId = $supplierId;
        $this->expandedInvoiceIds = [];
        $this->isDetailModalOpen = true;
    }

    public function closeDetailModal(): void
    {
        $this->isDetailModalOpen = false;
        $this->selectedSupplierId = null;
        $this->expandedInvoiceIds = [];
    }

    public function toggleInvoiceDetail(int $pembelianId): void
    {
        if (in_array($pembelianId, $this->expandedInvoiceIds, true)) {
            $this->expandedInvoiceIds = array_values(array_diff($this->expandedInvoiceIds, [$pembelianId]));
        } else {
            $this->expandedInvoiceIds[] = $pembelianId;
        }
    }

    // --- Batch Multi-Invoice Payment Modal ---

    public function openBatchPaymentModal(int $supplierId, ?int $focusPembelianId = null): void
    {
        $this->authorizeAccess();
        abort_unless(auth()->user()?->can('update_purchases'), 403);

        $unpaidInvoices = Pembelian::where('supplier_id', $supplierId)
            ->whereIn('status', [StatusPembelian::Partial->value, StatusPembelian::Received->value])
            ->where('sisa_hutang', '>', 0)
            ->orderByRaw('CASE WHEN tanggal_jatuh_tempo IS NULL THEN 1 ELSE 0 END')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        if ($unpaidInvoices->isEmpty()) {
            session()->flash('error', 'Supplier ini tidak memiliki faktur hutang yang perlu dibayar.');

            return;
        }

        $today = Carbon::today();
        $this->batchSupplierId = $supplierId;
        $this->batchTanggalBayar = now()->toDateString();
        $this->batchMetodePembayaran = 'transfer';
        $this->batchKeterangan = '';
        $this->batchAllocations = [];
        $this->resetValidation();

        $initialTotal = 0.0;

        foreach ($unpaidInvoices as $inv) {
            $sisa = round((float) $inv->sisa_hutang, 2);
            $dueDiff = $inv->tanggal_jatuh_tempo
                ? (int) $today->diffInDays($inv->tanggal_jatuh_tempo->copy()->startOfDay(), false)
                : null;

            $initialAlloc = ($focusPembelianId !== null && (int) $inv->id === $focusPembelianId) ? $sisa : 0.0;
            $initialTotal += $initialAlloc;

            $this->batchAllocations[(int) $inv->id] = [
                'pembelian_id' => (int) $inv->id,
                'no_pembelian' => (string) $inv->no_pembelian,
                'no_faktur_supplier' => $inv->no_faktur_supplier,
                'tanggal' => $inv->tanggal->format('d/m/Y'),
                'jatuh_tempo' => $inv->tanggal_jatuh_tempo?->format('d/m/Y'),
                'due_diff_days' => $dueDiff,
                'is_partial' => $inv->isPartial(),
                'sisa_hutang' => $sisa,
                'nominal' => $initialAlloc > 0 ? $initialAlloc : '',
            ];
        }

        $this->batchTotalNominal = $initialTotal > 0 ? $initialTotal : '';
        $this->isBatchModalOpen = true;
    }

    public function closeBatchPaymentModal(): void
    {
        $this->isBatchModalOpen = false;
        $this->batchSupplierId = null;
        $this->batchTotalNominal = '';
        $this->batchAllocations = [];
        $this->batchKeterangan = '';
        $this->resetValidation();
    }

    public function updatedBatchTotalNominal(): void
    {
        $this->autoAllocateFifo();
    }

    public function autoAllocateFifo(): void
    {
        $maxDebt = $this->batchMaxDebtTotal;
        $requested = max(0.0, (float) ($this->batchTotalNominal ?: 0));
        $remaining = min($requested, $maxDebt);

        if ($requested > $maxDebt && $maxDebt > 0) {
            $this->batchTotalNominal = round($maxDebt, 2);
        }

        foreach ($this->batchAllocations as $id => $row) {
            $sisa = (float) $row['sisa_hutang'];
            if ($remaining <= 0) {
                $this->batchAllocations[$id]['nominal'] = '';
            } else {
                $alloc = min($remaining, $sisa);
                $this->batchAllocations[$id]['nominal'] = $alloc > 0 ? round($alloc, 2) : '';
                $remaining = round($remaining - $alloc, 2);
            }
        }
    }

    public function setBatchFull(): void
    {
        $sum = 0.0;
        foreach ($this->batchAllocations as $id => $row) {
            $sisa = round((float) $row['sisa_hutang'], 2);
            $this->batchAllocations[$id]['nominal'] = $sisa;
            $sum += $sisa;
        }
        $this->batchTotalNominal = round($sum, 2);
    }

    public function setBatchOverdueOnly(): void
    {
        $sum = 0.0;
        foreach ($this->batchAllocations as $id => $row) {
            $isDue = $row['due_diff_days'] !== null && $row['due_diff_days'] <= 0;
            if ($isDue) {
                $sisa = round((float) $row['sisa_hutang'], 2);
                $this->batchAllocations[$id]['nominal'] = $sisa;
                $sum += $sisa;
            } else {
                $this->batchAllocations[$id]['nominal'] = '';
            }
        }
        $this->batchTotalNominal = $sum > 0 ? round($sum, 2) : '';
    }

    public function clearBatchAllocations(): void
    {
        foreach ($this->batchAllocations as $id => $row) {
            $this->batchAllocations[$id]['nominal'] = '';
        }
        $this->batchTotalNominal = '';
    }

    public function useBatchSaldoKredit(): void
    {
        if (! $this->batchSupplierId) {
            return;
        }

        $supplier = Supplier::find($this->batchSupplierId);
        $saldo = (float) ($supplier?->saldo_kredit ?? 0);
        if ($saldo <= 0) {
            return;
        }

        $maxDebt = $this->batchMaxDebtTotal;
        $usable = round(min($saldo, $maxDebt), 2);
        $this->batchMetodePembayaran = 'saldo_kredit';
        $this->batchTotalNominal = $usable > 0 ? $usable : '';
        $this->autoAllocateFifo();
    }

    public function setInvoiceFull(int $pembelianId): void
    {
        if (! isset($this->batchAllocations[$pembelianId])) {
            return;
        }

        $this->batchAllocations[$pembelianId]['nominal'] = round((float) $this->batchAllocations[$pembelianId]['sisa_hutang'], 2);
        $this->syncBatchTotalFromAllocations();
    }

    public function clearInvoiceAllocation(int $pembelianId): void
    {
        if (! isset($this->batchAllocations[$pembelianId])) {
            return;
        }

        $this->batchAllocations[$pembelianId]['nominal'] = '';
        $this->syncBatchTotalFromAllocations();
    }

    public function updatedBatchAllocations(mixed $value, ?string $key = null): void
    {
        if ($key && str_ends_with($key, '.nominal')) {
            $parts = explode('.', $key);
            $id = (int) $parts[0];
            if (isset($this->batchAllocations[$id])) {
                $max = (float) $this->batchAllocations[$id]['sisa_hutang'];
                $num = max(0.0, (float) ($value ?: 0));
                if ($num > $max) {
                    $this->batchAllocations[$id]['nominal'] = round($max, 2);
                }
            }
            $this->syncBatchTotalFromAllocations();
        }
    }

    protected function syncBatchTotalFromAllocations(): void
    {
        $sum = $this->batchAllocatedTotal;
        $this->batchTotalNominal = $sum > 0 ? round($sum, 2) : '';
    }

    #[Computed]
    public function batchAllocatedTotal(): float
    {
        $sum = 0.0;
        foreach ($this->batchAllocations as $row) {
            $sum += max(0.0, (float) ($row['nominal'] ?: 0));
        }

        return round($sum, 2);
    }

    #[Computed]
    public function batchAllocatedCount(): int
    {
        $count = 0;
        foreach ($this->batchAllocations as $row) {
            if ((float) ($row['nominal'] ?: 0) > 0) {
                $count++;
            }
        }

        return $count;
    }

    #[Computed]
    public function batchMaxDebtTotal(): float
    {
        $sum = 0.0;
        foreach ($this->batchAllocations as $row) {
            $sum += (float) $row['sisa_hutang'];
        }

        return round($sum, 2);
    }

    #[Computed]
    public function batchHasOverdueInvoices(): bool
    {
        foreach ($this->batchAllocations as $row) {
            if ($row['due_diff_days'] !== null && $row['due_diff_days'] <= 0) {
                return true;
            }
        }

        return false;
    }

    public function processBatchPayment(RecordBatchPembayaranPembelianAction $action): void
    {
        $this->authorizeAccess();
        abort_unless(auth()->user()?->can('update_purchases'), 403);

        $this->validate([
            'batchTanggalBayar' => ['required', 'date'],
            'batchMetodePembayaran' => ['required', 'string', 'in:transfer,tunai,giro,saldo_kredit,lainnya'],
            'batchKeterangan' => ['nullable', 'string', 'max:255'],
        ]);

        if (! $this->batchSupplierId) {
            return;
        }

        // Fast-tap guard: if user typed batchTotalNominal and immediately tapped Submit before debounce ran FIFO
        if ($this->batchAllocatedTotal <= 0 && (float) ($this->batchTotalNominal ?: 0) > 0) {
            $this->autoAllocateFifo();
        }

        $supplier = Supplier::findOrFail($this->batchSupplierId);

        $allocationsPayload = [];
        foreach ($this->batchAllocations as $row) {
            $nom = round((float) ($row['nominal'] ?: 0), 2);
            if ($nom > 0) {
                if ($nom > (float) $row['sisa_hutang'] + 0.01) {
                    $this->addError('batchTotalNominal', "Alokasi untuk {$row['no_pembelian']} melebihi sisa hutangnya.");

                    return;
                }
                $allocationsPayload[] = [
                    'pembelian_id' => (int) $row['pembelian_id'],
                    'nominal' => $nom,
                ];
            }
        }

        if (empty($allocationsPayload)) {
            $this->addError('batchTotalNominal', 'Masukkan nominal transfer atau alokasikan minimal 1 faktur terlebih dahulu.');

            return;
        }

        try {
            $created = $action->execute(
                supplier: $supplier,
                allocations: $allocationsPayload,
                tanggalBayar: $this->batchTanggalBayar,
                metodePembayaran: $this->batchMetodePembayaran,
                keterangan: filled($this->batchKeterangan) ? $this->batchKeterangan : null,
                userId: (int) auth()->id()
            );

            $totalPaid = (float) $created->sum('nominal');
            $invoiceCount = $created->count();

            $this->closeBatchPaymentModal();
            $this->closeDetailModal();

            session()->flash(
                'message',
                'Berhasil mencatat pembayaran Rp '.number_format($totalPaid, 0, ',', '.')." ke {$supplier->nama_supplier} untuk {$invoiceCount} faktur."
            );
        } catch (InvalidArgumentException $e) {
            $this->addError('batchTotalNominal', $e->getMessage());
        }
    }

    public function render(): View
    {
        $this->authorizeAccess();

        $today = Carbon::today();
        $soonThreshold = $today->copy()->addDays(7);

        // Load all active unpaid purchases once for fast, SQLite/MySQL-consistent aging & KPIs
        // Active debt strictly follows goods physically received (Partial or Received)
        $allUnpaid = Pembelian::query()
            ->whereIn('status', [StatusPembelian::Partial->value, StatusPembelian::Received->value])
            ->where('sisa_hutang', '>', 0)
            ->select([
                'id',
                'supplier_id',
                'no_pembelian',
                'no_faktur_supplier',
                'tanggal',
                'tanggal_jatuh_tempo',
                'total',
                'nilai_diterima',
                'nominal_bayar',
                'sisa_hutang',
                'status',
                'status_pembayaran',
            ])
            ->get();

        $kpi = [
            'totalHutang' => 0.0,
            'totalSuppliers' => 0,
            'totalUnpaidInvoices' => $allUnpaid->count(),
            'overdueAmount' => 0.0,
            'overdueCount' => 0,
            'dueSoonAmount' => 0.0,
            'dueSoonCount' => 0,
            'safeAmount' => 0.0,
            'safeCount' => 0,
        ];

        $bySupplier = [];
        foreach ($allUnpaid as $pb) {
            $sid = (int) $pb->supplier_id;
            $sisa = (float) $pb->sisa_hutang;
            $kpi['totalHutang'] += $sisa;

            $dueDate = $pb->tanggal_jatuh_tempo ? $pb->tanggal_jatuh_tempo->copy()->startOfDay() : null;
            $isOverdue = $dueDate !== null && $dueDate->lt($today);
            $isDueSoon = $dueDate !== null && $dueDate->gte($today) && $dueDate->lte($soonThreshold);

            if ($isOverdue) {
                $kpi['overdueAmount'] += $sisa;
                $kpi['overdueCount']++;
            } elseif ($isDueSoon) {
                $kpi['dueSoonAmount'] += $sisa;
                $kpi['dueSoonCount']++;
            } else {
                $kpi['safeAmount'] += $sisa;
                $kpi['safeCount']++;
            }

            if (! isset($bySupplier[$sid])) {
                $bySupplier[$sid] = [
                    'unpaid_count' => 0,
                    'total_tagihan' => 0.0,
                    'total_dibayar' => 0.0,
                    'total_sisa_hutang' => 0.0,
                    'overdue_count' => 0,
                    'overdue_amount' => 0.0,
                    'due_soon_count' => 0,
                    'due_soon_amount' => 0.0,
                    'safe_count' => 0,
                    'nearest_due_date' => null,
                    'invoice_refs' => [],
                ];
            }

            $bySupplier[$sid]['unpaid_count']++;
            $bySupplier[$sid]['total_tagihan'] += $pb->tagihanAktif();
            $bySupplier[$sid]['total_dibayar'] += (float) $pb->nominal_bayar;
            $bySupplier[$sid]['total_sisa_hutang'] += $sisa;
            $bySupplier[$sid]['invoice_refs'][] = strtolower((string) $pb->no_pembelian.' '.(string) ($pb->no_faktur_supplier ?? ''));

            if ($isOverdue) {
                $bySupplier[$sid]['overdue_count']++;
                $bySupplier[$sid]['overdue_amount'] += $sisa;
            } elseif ($isDueSoon) {
                $bySupplier[$sid]['due_soon_count']++;
                $bySupplier[$sid]['due_soon_amount'] += $sisa;
            } else {
                $bySupplier[$sid]['safe_count']++;
            }

            if ($dueDate !== null) {
                $existingNearest = $bySupplier[$sid]['nearest_due_date'];
                if ($existingNearest === null || $dueDate->lt($existingNearest)) {
                    $bySupplier[$sid]['nearest_due_date'] = $dueDate;
                }
            }
        }

        $kpi['totalSuppliers'] = count($bySupplier);

        // Fetch suppliers and merge debt summary
        $suppliers = Supplier::query()
            ->when($this->statusFilter === 'berhutang', fn ($q) => $q->whereIn('id', array_keys($bySupplier) ?: [0]))
            ->orderBy('nama_supplier')
            ->get();

        $searchTerm = strtolower(trim($this->search));

        /** @var Collection<int, array<string, mixed>> $rows */
        $rows = $suppliers->map(function (Supplier $sup) use ($bySupplier, $today): array {
            $stats = $bySupplier[$sup->id] ?? [
                'unpaid_count' => 0,
                'total_tagihan' => 0.0,
                'total_dibayar' => 0.0,
                'total_sisa_hutang' => 0.0,
                'overdue_count' => 0,
                'overdue_amount' => 0.0,
                'due_soon_count' => 0,
                'due_soon_amount' => 0.0,
                'safe_count' => 0,
                'nearest_due_date' => null,
                'invoice_refs' => [],
            ];

            /** @var Carbon|null $nearest */
            $nearest = $stats['nearest_due_date'];
            $nearestDiff = $nearest ? (int) $today->diffInDays($nearest, false) : null;

            return [
                'supplier' => $sup,
                'id' => $sup->id,
                'nama_supplier' => $sup->nama_supplier,
                'unpaid_count' => $stats['unpaid_count'],
                'total_tagihan' => $stats['total_tagihan'],
                'total_dibayar' => $stats['total_dibayar'],
                'total_sisa_hutang' => $stats['total_sisa_hutang'],
                'overdue_count' => $stats['overdue_count'],
                'overdue_amount' => $stats['overdue_amount'],
                'due_soon_count' => $stats['due_soon_count'],
                'due_soon_amount' => $stats['due_soon_amount'],
                'safe_count' => $stats['safe_count'],
                'nearest_due_date' => $nearest,
                'nearest_due_diff_days' => $nearestDiff,
                'invoice_refs' => $stats['invoice_refs'],
            ];
        })->filter(function (array $row) use ($searchTerm): bool {
            if ($this->dueBucket === 'overdue' && $row['overdue_count'] <= 0) {
                return false;
            }
            if ($this->dueBucket === 'due_soon' && $row['due_soon_count'] <= 0) {
                return false;
            }
            if ($this->dueBucket === 'safe' && $row['safe_count'] <= 0) {
                return false;
            }

            if ($searchTerm !== '') {
                /** @var Supplier $sup */
                $sup = $row['supplier'];
                $haystack = strtolower(
                    $sup->nama_supplier.' '.($sup->kontak ?? '').' '.($sup->nama_bank ?? '').' '.($sup->no_rekening ?? '').' '.implode(' ', $row['invoice_refs'])
                );

                return str_contains($haystack, $searchTerm);
            }

            return true;
        });

        // Sort
        $rows = $rows->sortBy(function (array $row): mixed {
            return match ($this->sortBy) {
                'nama_supplier' => strtolower($row['nama_supplier']),
                'unpaid_count' => $row['unpaid_count'],
                'nearest_due_date' => $row['nearest_due_date']?->timestamp ?? PHP_INT_MAX,
                default => $row['total_sisa_hutang'],
            };
        }, SORT_REGULAR, $this->sortDirection === 'desc')->values();

        // Paginate
        $perPage = 15;
        $currentPage = $this->getPage();
        $paginatedRows = new LengthAwarePaginator(
            $rows->forPage($currentPage, $perPage)->values(),
            $rows->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // Detail modal data (lazy-loaded)
        $selectedSupplier = null;
        $selectedInvoices = collect();
        if ($this->isDetailModalOpen && $this->selectedSupplierId) {
            $selectedSupplier = Supplier::find($this->selectedSupplierId);
            if ($selectedSupplier) {
                $selectedInvoices = Pembelian::with(['details.produk', 'details.gudang', 'pembayaran.user'])
                    ->where('supplier_id', $selectedSupplier->id)
                    ->whereIn('status', [StatusPembelian::Partial->value, StatusPembelian::Received->value])
                    ->where('sisa_hutang', '>', 0)
                    ->orderByRaw('CASE WHEN tanggal_jatuh_tempo IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('tanggal_jatuh_tempo', 'asc')
                    ->orderBy('tanggal', 'asc')
                    ->get();
            }
        }

        // Batch payment modal supplier
        $batchSupplier = ($this->isBatchModalOpen && $this->batchSupplierId)
            ? Supplier::find($this->batchSupplierId)
            : null;

        return view('livewire.purchasing.hutang-supplier-index', [
            'rows' => $paginatedRows,
            'kpi' => $kpi,
            'selectedSupplier' => $selectedSupplier,
            'selectedInvoices' => $selectedInvoices,
            'batchSupplier' => $batchSupplier,
        ]);
    }
}
