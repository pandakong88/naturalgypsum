<?php

namespace App\Livewire\Returns;

use App\Domains\Catalog\Models\Gudang;
use App\Domains\Returns\Actions\CancelReturPelangganAction;
use App\Domains\Returns\Enums\KondisiBarangRetur;
use App\Domains\Returns\Enums\MetodePenyelesaianRetur;
use App\Domains\Returns\Models\DetailReturPelanggan;
use App\Domains\Returns\Models\ReturPelanggan;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Retur dari Pelanggan')]
class ReturPelangganIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $gudangFilter = '';

    public string $metodeFilter = '';

    public string $statusFilter = 'aktif'; // 'aktif' | 'dibatalkan' | 'semua'

    public string $startDate = '';

    public string $endDate = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedGudangFilter(): void
    {
        $this->resetPage();
    }

    public function updatedMetodeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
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
            'potong_piutang', 'refund', 'tukar_barang', 'saldo_kredit' => [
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
        $this->reset(['search', 'gudangFilter', 'metodeFilter', 'startDate', 'endDate']);
        $this->statusFilter = 'aktif';
        $this->resetPage();
    }

    public function cancelRetur(int $id, CancelReturPelangganAction $action): void
    {
        $retur = ReturPelanggan::findOrFail($id);
        Gate::authorize('delete', $retur);

        try {
            $action->execute($retur);
            session()->flash('message', 'Retur '.$retur->no_retur.' berhasil dibatalkan dan stok/keuangan telah dikembalikan.');
        } catch (Exception $e) {
            session()->flash('error', 'Gagal membatalkan retur pelanggan: '.$e->getMessage());
        }
    }

    protected function applyCommonFilters(Builder $query): Builder
    {
        if (filled($this->search)) {
            $search = trim($this->search);
            $query->where(function (Builder $q) use ($search) {
                $q->where('no_retur', 'like', "%{$search}%")
                    ->orWhere('alasan', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', fn (Builder $sq) => $sq->search($search))
                    ->orWhereHas('produk', fn (Builder $pq) => $pq->where('nama', 'like', "%{$search}%")->orWhere('kode_katalog', 'like', "%{$search}%"))
                    ->orWhereHas('details.produk', fn (Builder $dq) => $dq->where('nama', 'like', "%{$search}%")->orWhere('kode_katalog', 'like', "%{$search}%"))
                    ->orWhereHas('penjualan', fn (Builder $sq) => $sq->where('no_penjualan', 'like', "%{$search}%"));
            });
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
        Gate::authorize('viewAny', ReturPelanggan::class);

        $query = match ($this->statusFilter) {
            'dibatalkan' => ReturPelanggan::onlyTrashed(),
            'semua' => ReturPelanggan::withTrashed(),
            default => ReturPelanggan::query(),
        };

        $query->with([
            'pelanggan',
            'produk',
            'gudang',
            'penjualan',
            'details.produk',
            'tukarDetails.produk',
            'user',
            'creator',
            'dibatalkanBy',
        ]);

        $this->applyCommonFilters($query);

        $returs = $query->latest('tanggal')->latest('id')->paginate(15);

        // KPI stats matching current active date/search/warehouse filters
        $activeStatsBase = $this->applyCommonFilters(ReturPelanggan::query());
        $activeIdsSubquery = (clone $activeStatsBase)->select('id');

        $totalReturAktif = (int) (clone $activeStatsBase)->count();
        $totalNilaiRetur = (float) (clone $activeStatsBase)->sum('total_nilai_retur');

        $totalLayakQty = (float) DetailReturPelanggan::whereIn('retur_pelanggan_id', $activeIdsSubquery)
            ->where('kondisi', KondisiBarangRetur::LayakJual->value)
            ->sum('jumlah');

        $totalRusakQty = (float) DetailReturPelanggan::whereIn('retur_pelanggan_id', $activeIdsSubquery)
            ->where('kondisi', KondisiBarangRetur::Rusak->value)
            ->sum('jumlah');

        $totalDibatalkan = (int) $this->applyCommonFilters(ReturPelanggan::onlyTrashed())->count();

        return view('livewire.returns.retur-pelanggan-index', [
            'returs' => $returs,
            'gudangs' => Gudang::orderBy('nama_gudang')->get(),
            'metodeOptions' => MetodePenyelesaianRetur::cases(),
            'totalReturAktif' => $totalReturAktif,
            'totalNilaiRetur' => $totalNilaiRetur,
            'totalLayakQty' => $totalLayakQty,
            'totalRusakQty' => $totalRusakQty,
            'totalDibatalkan' => $totalDibatalkan,
        ]);
    }
}
