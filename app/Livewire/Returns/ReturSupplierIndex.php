<?php

namespace App\Livewire\Returns;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Catalog\Models\Supplier;
use App\Domains\Returns\Actions\CancelReturSupplierAction;
use App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier;
use App\Domains\Returns\Enums\StatusReturSupplier;
use App\Domains\Returns\Models\ReturSupplier;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Retur ke Supplier')]
class ReturSupplierIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $supplierFilter = '';

    public string $gudangFilter = '';

    public string $statusFilter = 'aktif'; // 'aktif' | 'menunggu_supplier' | 'dibatalkan' | 'semua'

    public string $metodeFilter = '';

    public string $startDate = '';

    public string $endDate = '';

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

    public function updatedMetodeFilter(): void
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

    public function setQuickFilter(string $filter): void
    {
        match ($filter) {
            'menunggu_supplier' => [
                $this->statusFilter = 'menunggu_supplier',
                $this->metodeFilter = '',
            ],
            'potong_hutang', 'tukar_barang', 'refund', 'saldo_kredit' => [
                $this->statusFilter = 'aktif',
                $this->metodeFilter = $filter,
            ],
            'dibatalkan' => [
                $this->statusFilter = 'dibatalkan',
                $this->metodeFilter = '',
            ],
            default => [
                $this->statusFilter = 'aktif',
                $this->metodeFilter = '',
            ],
        };

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'supplierFilter', 'gudangFilter', 'metodeFilter', 'startDate', 'endDate']);
        $this->statusFilter = 'aktif';
        $this->resetPage();
    }

    public function cancelRetur(int $id, CancelReturSupplierAction $action): void
    {
        $retur = ReturSupplier::findOrFail($id);
        Gate::authorize('delete', $retur);

        try {
            $action->execute($retur);
            session()->flash('message', 'Retur '.$retur->no_retur.' berhasil dibatalkan dan stok/hutang telah dikembalikan.');
        } catch (Exception $e) {
            session()->flash('error', 'Gagal membatalkan retur supplier: '.$e->getMessage());
        }
    }

    protected function applyCommonFilters(Builder $query): Builder
    {
        if (filled($this->search)) {
            $search = trim($this->search);
            $query->where(function (Builder $q) use ($search) {
                $q->where('no_retur', 'like', "%{$search}%")
                    ->orWhere('alasan', 'like', "%{$search}%")
                    ->orWhere('no_referensi_supplier', 'like', "%{$search}%")
                    ->orWhere('nama_sopir', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn (Builder $sq) => $sq->search($search))
                    ->orWhereHas('produk', fn (Builder $pq) => $pq->where('nama', 'like', "%{$search}%")->orWhere('kode_katalog', 'like', "%{$search}%"))
                    ->orWhereHas('details.produk', fn (Builder $dq) => $dq->where('nama', 'like', "%{$search}%")->orWhere('kode_katalog', 'like', "%{$search}%"))
                    ->orWhereHas('pembelian', fn (Builder $bq) => $bq->where('no_pembelian', 'like', "%{$search}%")->orWhere('no_faktur_supplier', 'like', "%{$search}%"));
            });
        }

        if (filled($this->supplierFilter)) {
            $query->where('supplier_id', $this->supplierFilter);
        }

        if (filled($this->gudangFilter)) {
            $query->where('gudang_id', $this->gudangFilter);
        }

        if (filled($this->metodeFilter)) {
            $query->where('metode_penyelesaian', $this->metodeFilter);
        }

        if (filled($this->startDate)) {
            $query->whereDate('tanggal', '>=', $this->startDate);
        }

        if (filled($this->endDate)) {
            $query->whereDate('tanggal', '<=', $this->endDate);
        }

        return $query;
    }

    public function render(): View
    {
        Gate::authorize('viewAny', ReturSupplier::class);

        $canViewPrices = (bool) auth()->user()?->can('view_purchase_prices');

        $query = match ($this->statusFilter) {
            'dibatalkan' => ReturSupplier::onlyTrashed(),
            'menunggu_supplier' => ReturSupplier::query()->where('status', StatusReturSupplier::MenungguSupplier->value),
            'semua' => ReturSupplier::withTrashed(),
            default => ReturSupplier::query(),
        };

        $query->with([
            'supplier',
            'produk',
            'gudang',
            'pembelian',
            'details.produk',
            'tukarDetails.produk',
            'user',
            'creator',
            'diselesaikanBy',
            'dibatalkanBy',
        ]);

        $this->applyCommonFilters($query);

        $returs = $query->latest('tanggal')->latest('id')->paginate(15);

        $activeBase = $this->applyCommonFilters(ReturSupplier::query());
        $totalReturAktif = (int) (clone $activeBase)->count();
        $totalPending = (int) (clone $activeBase)->where('status', StatusReturSupplier::MenungguSupplier->value)->count();
        $totalNilaiRetur = (float) (clone $activeBase)->sum('total_nilai_retur');
        $totalQtyRetur = (float) (clone $activeBase)->sum('jumlah');
        $totalDibatalkan = (int) $this->applyCommonFilters(ReturSupplier::onlyTrashed())->count();

        return view('livewire.returns.retur-supplier-index', [
            'returs' => $returs,
            'suppliers' => Supplier::orderBy('nama_supplier')->get(),
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'metodeOptions' => MetodePenyelesaianReturSupplier::cases(),
            'canViewPrices' => $canViewPrices,
            'totalReturAktif' => $totalReturAktif,
            'totalPending' => $totalPending,
            'totalNilaiRetur' => $totalNilaiRetur,
            'totalQtyRetur' => $totalQtyRetur,
            'totalDibatalkan' => $totalDibatalkan,
        ]);
    }
}
