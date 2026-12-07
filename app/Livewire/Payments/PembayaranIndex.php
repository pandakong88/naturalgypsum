<?php

namespace App\Livewire\Payments;

use App\Domains\Receivables\Enums\MetodePembayaran;
use App\Domains\Receivables\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Daftar Pembayaran')]
class PembayaranIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public string $metodeFilter = '';

    public string $sumberFilter = ''; // '' | 'piutang' | 'kasir'

    public string $statusFilter = 'aktif'; // 'aktif' | 'dibatalkan' | 'semua'

    public string $startDate = '';

    public string $endDate = '';

    public string $datePreset = '';

    public string $sortField = 'tanggal'; // 'tanggal' | 'pelanggan' | 'jumlah_bayar'

    public string $sortDirection = 'desc';

    public int $perPage = 15;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedMetodeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSumberFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStartDate(): void
    {
        $this->datePreset = '';
        $this->resetPage();
    }

    public function updatedEndDate(): void
    {
        $this->datePreset = '';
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
            $this->sortDirection = $field === 'pelanggan' ? 'asc' : 'desc';
        }

        $this->resetPage();
    }

    public function setQuickFilter(string $filter): void
    {
        match ($filter) {
            'piutang' => [
                $this->sumberFilter = 'piutang',
                $this->metodeFilter = '',
                $this->statusFilter = 'aktif',
            ],
            'kasir' => [
                $this->sumberFilter = 'kasir',
                $this->metodeFilter = '',
                $this->statusFilter = 'aktif',
            ],
            'tunai' => [
                $this->metodeFilter = MetodePembayaran::Tunai->value,
                $this->sumberFilter = '',
                $this->statusFilter = 'aktif',
            ],
            'transfer' => [
                $this->metodeFilter = MetodePembayaran::Transfer->value,
                $this->sumberFilter = '',
                $this->statusFilter = 'aktif',
            ],
            'dibatalkan' => [
                $this->metodeFilter = '',
                $this->sumberFilter = '',
                $this->statusFilter = 'dibatalkan',
            ],
            default => [
                $this->metodeFilter = '',
                $this->sumberFilter = '',
                $this->statusFilter = 'aktif',
            ],
        };

        $this->resetPage();
    }

    public function toggleMetodeFilter(string $metode): void
    {
        $this->metodeFilter = $this->metodeFilter === $metode ? '' : $metode;
        if ($this->statusFilter === 'dibatalkan') {
            $this->statusFilter = 'aktif';
        }
        $this->resetPage();
    }

    public function toggleSumberFilter(string $sumber): void
    {
        $this->sumberFilter = $this->sumberFilter === $sumber ? '' : $sumber;
        if ($this->statusFilter === 'dibatalkan') {
            $this->statusFilter = 'aktif';
        }
        $this->resetPage();
    }

    public function setDatePreset(string $preset): void
    {
        $today = Carbon::today();
        $this->datePreset = $preset;

        switch ($preset) {
            case 'today':
                $this->startDate = $today->toDateString();
                $this->endDate = $today->toDateString();
                break;
            case 'yesterday':
                $yesterday = $today->copy()->subDay();
                $this->startDate = $yesterday->toDateString();
                $this->endDate = $yesterday->toDateString();
                break;
            case '7days':
                $this->startDate = $today->copy()->subDays(6)->toDateString();
                $this->endDate = $today->toDateString();
                break;
            case 'month':
                $this->startDate = $today->copy()->startOfMonth()->toDateString();
                $this->endDate = $today->copy()->endOfMonth()->toDateString();
                break;
            default:
                $this->datePreset = '';
                $this->startDate = '';
                $this->endDate = '';
                break;
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search',
            'metodeFilter',
            'sumberFilter',
            'statusFilter',
            'startDate',
            'endDate',
            'datePreset',
        ]);
        $this->sortField = 'tanggal';
        $this->sortDirection = 'desc';
        $this->resetPage();
    }

    public function activeAdvancedFilterCount(): int
    {
        $count = 0;
        if (filled($this->metodeFilter)) {
            $count++;
        }
        if (filled($this->sumberFilter)) {
            $count++;
        }
        if ($this->statusFilter !== 'aktif') {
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
            || filled($this->metodeFilter)
            || filled($this->sumberFilter)
            || $this->statusFilter !== 'aktif'
            || filled($this->startDate)
            || filled($this->endDate);
    }

    protected function applyCommonFilters(Builder $query): Builder
    {
        if (filled($this->search)) {
            $search = trim($this->search);
            $query->where(function (Builder $q) use ($search) {
                $q->where('pembayaran.no_pembayaran', 'like', "%{$search}%")
                    ->orWhere('pembayaran.catatan', 'like', "%{$search}%")
                    ->orWhereHas('pelanggan', function (Builder $pq) use ($search) {
                        $pq->where('nama', 'like', "%{$search}%");
                    })
                    ->orWhereHas('alokasi.penjualan', function (Builder $iq) use ($search) {
                        $iq->where('no_penjualan', 'like', "%{$search}%");
                    });
            });
        }

        if (filled($this->metodeFilter)) {
            $query->where('pembayaran.metode', $this->metodeFilter);
        }

        if ($this->sumberFilter === 'kasir') {
            $query->where('pembayaran.catatan', 'like', 'Pembayaran kasir langsung untuk faktur%');
        } elseif ($this->sumberFilter === 'piutang') {
            $query->where(function (Builder $q) {
                $q->whereNull('pembayaran.catatan')
                    ->orWhere('pembayaran.catatan', 'not like', 'Pembayaran kasir langsung untuk faktur%');
            });
        }

        if (filled($this->startDate)) {
            $query->whereDate('pembayaran.tanggal', '>=', $this->startDate);
        }

        if (filled($this->endDate)) {
            $query->whereDate('pembayaran.tanggal', '<=', $this->endDate);
        }

        return $query;
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Pembayaran::class);

        // Main table query (respecting statusFilter)
        $query = Pembayaran::query()
            ->with(['pelanggan', 'user', 'creator', 'alokasi.penjualan'])
            ->withSum('alokasi', 'jumlah_dialokasikan');

        if ($this->statusFilter === 'dibatalkan') {
            $query->onlyTrashed();
        } elseif ($this->statusFilter === 'semua') {
            $query->withTrashed();
        }

        $this->applyCommonFilters($query);

        // Apply sorting
        if ($this->sortField === 'pelanggan') {
            $query->leftJoin('pelanggan', 'pembayaran.pelanggan_id', '=', 'pelanggan.id')
                ->orderBy('pelanggan.nama', $this->sortDirection)
                ->orderBy('pembayaran.id', 'desc')
                ->select('pembayaran.*');
        } elseif ($this->sortField === 'jumlah_bayar') {
            $query->orderBy('pembayaran.jumlah_bayar', $this->sortDirection)
                ->orderBy('pembayaran.id', 'desc');
        } else {
            $query->orderBy('pembayaran.tanggal', $this->sortDirection)
                ->orderBy('pembayaran.id', $this->sortDirection);
        }

        $pembayarans = $query->paginate($this->perPage);

        // KPI Summary calculation (active payments matching current search/date/source/method filters)
        $statsBase = $this->applyCommonFilters(Pembayaran::query());

        $totalNominal = (float) (clone $statsBase)->sum('jumlah_bayar');
        $totalTransaksi = (int) (clone $statsBase)->count();
        $totalTunai = (float) (clone $statsBase)->where('metode', MetodePembayaran::Tunai->value)->sum('jumlah_bayar');
        $totalTransfer = (float) (clone $statsBase)->where('metode', MetodePembayaran::Transfer->value)->sum('jumlah_bayar');
        $totalPelunasanPiutang = (float) (clone $statsBase)->where(function (Builder $q) {
            $q->whereNull('catatan')
                ->orWhere('catatan', 'not like', 'Pembayaran kasir langsung untuk faktur%');
        })->sum('jumlah_bayar');
        $totalKasirLangsung = max(0.00, round($totalNominal - $totalPelunasanPiutang, 2));
        $totalDibatalkan = (int) $this->applyCommonFilters(Pembayaran::onlyTrashed())->count();

        return view('livewire.payments.pembayaran-index', [
            'pembayarans' => $pembayarans,
            'metodeOptions' => MetodePembayaran::cases(),
            'totalNominal' => $totalNominal,
            'totalTransaksi' => $totalTransaksi,
            'totalTunai' => $totalTunai,
            'totalTransfer' => $totalTransfer,
            'totalPelunasanPiutang' => $totalPelunasanPiutang,
            'totalKasirLangsung' => $totalKasirLangsung,
            'totalDibatalkan' => $totalDibatalkan,
        ]);
    }
}
