<?php

namespace App\Livewire\Admin;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Enums\PrintApprovalStatus;
use App\Domains\Audit\Models\PrintApprovalRequest;
use App\Domains\Audit\Services\DocumentPrintGuardService;
use App\Domains\Sales\Models\Penjualan;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.app')]
#[Title('Izin Cetak Ulang Dokumen')]
class PrintApprovalIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $statusFilter = 'pending';

    public string $search = '';

    // Modal Tolak
    public bool $isRejectModalOpen = false;

    public ?int $rejectingRequestId = null;

    public string $rejectNote = '';

    // Modal Buat Token Cepat (OTP)
    public bool $isQuickTokenModalOpen = false;

    public string $quickSearchPenjualan = '';

    public ?int $selectedPenjualanId = null;

    public string $quickDocumentGroup = 'nota';

    public string $quickReason = '';

    public int $quickValidHours = 24;

    public ?string $lastGeneratedToken = null;

    public ?string $lastGeneratedDocCode = null;

    public ?string $lastGeneratedDocLabel = null;

    public function mount(): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola izin cetak ulang.');
        }
    }

    public function setStatusFilter(string $status): void
    {
        $this->statusFilter = in_array($status, ['all', 'pending', 'approved', 'used', 'rejected'], true) ? $status : 'pending';
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function approve(int $requestId, DocumentPrintGuardService $guard): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403);
        }

        try {
            $req = PrintApprovalRequest::with('printable')->findOrFail($requestId);
            $approved = $guard->approveRequest($req, auth()->user());

            $this->lastGeneratedToken = $approved->formattedToken();
            $this->lastGeneratedDocCode = $approved->printable?->no_penjualan ?? ('#'.$approved->printable_id);
            $this->lastGeneratedDocLabel = $approved->document_group->label();

            session()->flash('message', "Izin cetak ulang {$this->lastGeneratedDocLabel} untuk {$this->lastGeneratedDocCode} disetujui. Kode Token 6 Digit: {$this->lastGeneratedToken} (berlaku 24 jam).");
        } catch (Throwable $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function openRejectModal(int $requestId): void
    {
        $this->rejectingRequestId = $requestId;
        $this->rejectNote = '';
        $this->resetErrorBag('rejectNote');
        $this->isRejectModalOpen = true;
    }

    public function closeRejectModal(): void
    {
        $this->isRejectModalOpen = false;
        $this->rejectingRequestId = null;
        $this->rejectNote = '';
    }

    public function confirmReject(DocumentPrintGuardService $guard): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403);
        }

        $this->validate([
            'rejectNote' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'rejectNote.required' => 'Alasan penolakan wajib diisi.',
            'rejectNote.min' => 'Alasan penolakan minimal 3 karakter.',
        ]);

        try {
            $req = PrintApprovalRequest::findOrFail($this->rejectingRequestId);
            $guard->rejectRequest($req, auth()->user(), $this->rejectNote);
            session()->flash('message', 'Permintaan izin cetak ulang telah ditolak.');
            $this->closeRejectModal();
        } catch (Throwable $e) {
            $this->addError('rejectNote', $e->getMessage());
        }
    }

    public function openQuickTokenModal(): void
    {
        $this->quickSearchPenjualan = '';
        $this->selectedPenjualanId = null;
        $this->quickDocumentGroup = 'nota';
        $this->quickReason = '';
        $this->quickValidHours = 24;
        $this->resetErrorBag();
        $this->isQuickTokenModalOpen = true;
    }

    public function closeQuickTokenModal(): void
    {
        $this->isQuickTokenModalOpen = false;
    }

    public function selectPenjualanForToken(int $penjualanId): void
    {
        $this->selectedPenjualanId = $penjualanId;
    }

    public function generateQuickToken(DocumentPrintGuardService $guard): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403);
        }

        $this->validate([
            'selectedPenjualanId' => ['required', 'integer', 'exists:penjualan,id'],
            'quickDocumentGroup' => ['required', 'in:nota,surat_jalan,paket'],
            'quickReason' => ['required', 'string', 'min:3', 'max:500'],
            'quickValidHours' => ['required', 'integer', 'min:1', 'max:72'],
        ], [
            'selectedPenjualanId.required' => 'Pilih transaksi penjualan terlebih dahulu.',
            'quickReason.required' => 'Alasan pembuatan token wajib diisi.',
            'quickReason.min' => 'Alasan minimal 3 karakter.',
        ]);

        try {
            $penjualan = Penjualan::findOrFail($this->selectedPenjualanId);
            $group = DocumentPrintGroup::from($this->quickDocumentGroup);
            $req = $guard->createQuickToken($penjualan, $group, auth()->user(), $this->quickReason, $this->quickValidHours);

            $this->lastGeneratedToken = $req->formattedToken();
            $this->lastGeneratedDocCode = $penjualan->no_penjualan;
            $this->lastGeneratedDocLabel = $group->label();

            session()->flash('message', "Kode Token 6 Digit berhasil diterbitkan untuk {$penjualan->no_penjualan} ({$group->label()}): {$this->lastGeneratedToken}");
            $this->closeQuickTokenModal();
            $this->statusFilter = 'approved';
            $this->resetPage();
        } catch (Throwable $e) {
            $this->addError('quickReason', $e->getMessage());
        }
    }

    public function render(DocumentPrintGuardService $guard): View
    {
        $guard->expireStaleApprovals();

        $counts = PrintApprovalRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $query = PrintApprovalRequest::query()
            ->with(['printable.pelanggan', 'requester:id,name', 'reviewer:id,name', 'usedBy:id,name'])
            ->latest();

        if ($this->statusFilter === 'pending') {
            $query->where('status', PrintApprovalStatus::Pending->value);
        } elseif ($this->statusFilter === 'approved') {
            $query->where('status', PrintApprovalStatus::Approved->value);
        } elseif ($this->statusFilter === 'used') {
            $query->where('status', PrintApprovalStatus::Used->value);
        } elseif ($this->statusFilter === 'rejected') {
            $query->whereIn('status', [PrintApprovalStatus::Rejected->value, PrintApprovalStatus::Expired->value]);
        }

        $searchTerm = trim($this->search);
        if ($searchTerm !== '') {
            $query->where(function (Builder $q) use ($searchTerm): void {
                $q->where('reason', 'like', "%{$searchTerm}%")
                    ->orWhere('approval_token', 'like', '%'.preg_replace('/\D+/', '', $searchTerm).'%')
                    ->orWhereHas('requester', fn (Builder $u) => $u->where('name', 'like', "%{$searchTerm}%"))
                    ->orWhereHasMorph('printable', [Penjualan::class], function (Builder $p) use ($searchTerm): void {
                        $p->where('no_penjualan', 'like', "%{$searchTerm}%")
                            ->orWhereHas('pelanggan', fn (Builder $c) => $c->where('nama', 'like', "%{$searchTerm}%"));
                    });
            });
        }

        $quickPenjualanResults = collect();
        if ($this->isQuickTokenModalOpen) {
            $quickQuery = Penjualan::query()
                ->with('pelanggan:id,nama')
                ->latest('id')
                ->limit(8);

            if (trim($this->quickSearchPenjualan) !== '') {
                $term = trim($this->quickSearchPenjualan);
                $quickQuery->where(function (Builder $q) use ($term): void {
                    $q->where('no_penjualan', 'like', "%{$term}%")
                        ->orWhereHas('pelanggan', fn (Builder $c) => $c->where('nama', 'like', "%{$term}%"));
                });
            }

            $quickPenjualanResults = $quickQuery->get();
        }

        return view('livewire.admin.print-approval-index', [
            'requests' => $query->paginate(15),
            'pendingCount' => (int) ($counts[PrintApprovalStatus::Pending->value] ?? 0),
            'approvedCount' => (int) ($counts[PrintApprovalStatus::Approved->value] ?? 0),
            'usedCount' => (int) ($counts[PrintApprovalStatus::Used->value] ?? 0),
            'rejectedExpiredCount' => (int) ($counts[PrintApprovalStatus::Rejected->value] ?? 0) + (int) ($counts[PrintApprovalStatus::Expired->value] ?? 0),
            'quickPenjualanResults' => $quickPenjualanResults,
        ]);
    }
}
