<?php

namespace App\Livewire\Purchasing;

use App\Domains\Audit\Services\ActivityLogService;
use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Purchasing\Models\Pembelian;
use App\Domains\Sales\Enums\StatusBeliLewat;
use App\Domains\Sales\Models\PemenuhanBeliLewat;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Daftar Pembelian')]
class PembelianIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    #[Url]
    public string $supplierFilter = '';

    #[Url]
    public string $gudangFilter = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $statusPembayaranFilter = '';

    public string $startDate = '';

    public string $endDate = '';

    public string $sortField = 'tanggal';

    public string $sortDirection = 'desc';

    public int $perPage = 15;

    /** @var array<int, int|string> */
    public array $selectedBeliLewatIds = [];

    public function createPurchaseFromSelectedBeliLewat(): mixed
    {
        Gate::authorize('create', Pembelian::class);

        $ids = collect($this->selectedBeliLewatIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if (empty($ids)) {
            return null;
        }

        return redirect()->route('pembelian.create', ['beli_lewat' => implode(',', $ids)]);
    }

    public function dismissBeliLewat(int $id, ActivityLogService $activityLog): void
    {
        Gate::authorize('create', Pembelian::class);

        $item = PemenuhanBeliLewat::with(['penjualan', 'produk'])->find($id);
        if (! $item || ! $item->isMenunggu()) {
            return;
        }

        $existingNote = trim((string) ($item->catatan ?? ''));
        $item->update([
            'status' => StatusBeliLewat::Dibatalkan,
            'catatan' => $existingNote !== ''
                ? "{$existingNote} | [Ditutup manual oleh admin]"
                : '[Ditutup manual oleh admin]',
        ]);

        $this->selectedBeliLewatIds = array_values(array_filter(
            $this->selectedBeliLewatIds,
            fn ($selectedId): bool => (int) $selectedId !== $id
        ));

        $activityLog->log(
            action: 'update',
            description: "Menutup manual antrean Beli Lewat produk {$item->produk?->nama} untuk nota {$item->penjualan?->no_penjualan}",
            subject: $item,
            newValues: ['status' => StatusBeliLewat::Dibatalkan->value]
        );

        session()->flash('message', "Antrean Beli Lewat untuk {$item->produk?->nama} ({$item->penjualan?->no_penjualan}) telah ditutup.");
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSupplierFilter(): void
    {
        $this->resetPage();
    }

    public function updatedGudangFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusPembayaranFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'supplierFilter', 'gudangFilter', 'statusFilter', 'statusPembayaranFilter', 'startDate', 'endDate']);
        $this->sortField = 'tanggal';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function setDateFilter(string $period): void
    {
        $now = Carbon::now();
        match ($period) {
            'today' => [
                $this->startDate = $now->toDateString(),
                $this->endDate = $now->toDateString(),
            ],
            'week' => [
                $this->startDate = $now->copy()->subDays(6)->toDateString(),
                $this->endDate = $now->toDateString(),
            ],
            'month' => [
                $this->startDate = $now->copy()->startOfMonth()->toDateString(),
                $this->endDate = $now->copy()->endOfMonth()->toDateString(),
            ],
            default => null,
        };
        $this->resetPage();
    }

    public function clearDateFilter(): void
    {
        $this->startDate = '';
        $this->endDate = '';
        $this->resetPage();
    }

    public function setQuickFilter(string $filter): void
    {
        match ($filter) {
            'pending_receive' => [
                $this->statusFilter = 'pending_receive',
                $this->statusPembayaranFilter = '',
            ],
            'ordered' => [
                $this->statusFilter = 'ordered',
                $this->statusPembayaranFilter = '',
            ],
            'partial' => [
                $this->statusFilter = 'partial',
                $this->statusPembayaranFilter = '',
            ],
            'received' => [
                $this->statusFilter = 'received',
                $this->statusPembayaranFilter = '',
            ],
            'belum_lunas' => [
                $this->statusFilter = '',
                $this->statusPembayaranFilter = 'belum_lunas',
            ],
            'sebagian' => [
                $this->statusFilter = '',
                $this->statusPembayaranFilter = 'sebagian',
            ],
            'tempo' => [
                $this->statusFilter = '',
                $this->statusPembayaranFilter = 'tempo',
            ],
            'cancelled' => [
                $this->statusFilter = 'cancelled',
                $this->statusPembayaranFilter = '',
            ],
            default => [
                $this->statusFilter = '',
                $this->statusPembayaranFilter = '',
            ],
        };
        $this->resetPage();
    }

    public function activeAdvancedFilterCount(): int
    {
        $count = 0;
        if (filled($this->supplierFilter)) {
            $count++;
        }
        if (filled($this->gudangFilter)) {
            $count++;
        }
        if (filled($this->statusFilter)) {
            $count++;
        }
        if (filled($this->statusPembayaranFilter)) {
            $count++;
        }
        if (filled($this->startDate) || filled($this->endDate)) {
            $count++;
        }

        return $count;
    }

    public function hasActiveFilters(): bool
    {
        return filled($this->search)
            || filled($this->supplierFilter)
            || filled($this->gudangFilter)
            || filled($this->statusFilter)
            || filled($this->statusPembayaranFilter)
            || filled($this->startDate)
            || filled($this->endDate);
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Pembelian::class);

        $query = Pembelian::query()
            ->with(['supplier', 'user', 'penerima', 'details.produk', 'details.gudang']);

        if (filled($this->search)) {
            $search = trim($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('no_pembelian', 'like', "%{$search}%")
                    ->orWhere('no_faktur_supplier', 'like', "%{$search}%")
                    ->orWhere('no_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('no_kontainer', 'like', "%{$search}%")
                    ->orWhere('no_polisi', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($sq) use ($search) {
                        $sq->where('nama_supplier', 'like', "%{$search}%");
                    })
                    ->orWhereHas('details.produk', function ($pq) use ($search) {
                        $pq->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode_katalog', 'like', "%{$search}%");
                    });
            });
        }

        if (filled($this->supplierFilter)) {
            $query->where('supplier_id', $this->supplierFilter);
        }

        if (filled($this->gudangFilter)) {
            $query->whereHas('details', function ($dq) {
                $dq->where('gudang_id', $this->gudangFilter);
            });
        }

        if (filled($this->statusFilter)) {
            if ($this->statusFilter === 'pending_receive') {
                $query->whereIn('status', ['ordered', 'partial']);
            } else {
                $statusVal = match ($this->statusFilter) {
                    'dipesan', 'ordered' => 'ordered',
                    'parsial', 'partial' => 'partial',
                    'diterima', 'received' => 'received',
                    'dibatalkan', 'cancelled' => 'cancelled',
                    default => $this->statusFilter,
                };
                $query->where('status', $statusVal);
            }
        }

        if (filled($this->statusPembayaranFilter)) {
            if ($this->statusPembayaranFilter === 'belum_lunas') {
                $query->whereIn('status_pembayaran', ['tempo', 'sebagian'])
                    ->whereIn('status', ['partial', 'received'])
                    ->where('sisa_hutang', '>', 0);
            } else {
                $query->where('status_pembayaran', $this->statusPembayaranFilter);
            }
        }

        if (filled($this->startDate)) {
            $query->whereDate('tanggal', '>=', $this->startDate);
        }

        if (filled($this->endDate)) {
            $query->whereDate('tanggal', '<=', $this->endDate);
        }

        // Calculate KPIs from filtered query (before pagination)
        $kpiQuery = (clone $query);
        $totalNilai = (float) (clone $kpiQuery)->sum('total');
        $totalTransaksi = (clone $kpiQuery)->count();
        $totalHutang = (float) (clone $kpiQuery)->whereIn('status', ['partial', 'received'])->where('status_pembayaran', '!=', 'lunas')->sum('sisa_hutang');
        $totalOrdered = (clone $kpiQuery)->whereIn('status', ['ordered', 'partial'])->count();

        // Apply Sorting
        if ($this->sortField === 'supplier') {
            $query->join('supplier', 'pembelian.supplier_id', '=', 'supplier.id')
                ->orderBy('supplier.nama_supplier', $this->sortDirection)
                ->select('pembelian.*');
        } elseif ($this->sortField === 'total') {
            $query->orderBy('total', $this->sortDirection);
        } elseif ($this->sortField === 'sisa_hutang') {
            $query->orderBy('sisa_hutang', $this->sortDirection);
        } else {
            $query->orderBy('tanggal', $this->sortDirection)->orderBy('id', $this->sortDirection);
        }

        $pembelians = $query->paginate($this->perPage);

        $pendingBeliLewats = PemenuhanBeliLewat::menunggu()
            ->with(['penjualan.pelanggan', 'produk', 'gudang', 'supplier'])
            ->latest('id')
            ->get();

        return view('livewire.purchasing.pembelian-index', [
            'pembelians' => $pembelians,
            'pendingBeliLewats' => $pendingBeliLewats,
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'kpi' => [
                'totalNilai' => $totalNilai,
                'totalTransaksi' => $totalTransaksi,
                'totalHutang' => $totalHutang,
                'totalOrdered' => $totalOrdered,
            ],
        ]);
    }
}
