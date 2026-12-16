<?php

namespace App\Livewire\Sales;

use App\Domains\Audit\Enums\DocumentPrintGroup;
use App\Domains\Audit\Services\DocumentPrintGuardService;
use App\Domains\Sales\Actions\CancelPenjualanAction;
use App\Domains\Sales\Models\Penjualan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('Detail Penjualan')]
class PenjualanDetail extends Component
{
    public Penjualan $penjualan;

    public bool $isCancelModalOpen = false;

    public string $alasanBatal = '';

    // Modal Buat Token Cepat Cetak Ulang (khusus Owner / Approver)
    public bool $isTokenModalOpen = false;

    public string $tokenDocumentGroup = 'nota';

    public string $tokenReason = '';

    public int $tokenValidHours = 24;

    public ?string $generatedTokenCode = null;

    public ?string $generatedTokenDocLabel = null;

    public function mount(int $id): void
    {
        $this->penjualan = Penjualan::withTrashed()->with([
            'pelanggan',
            'gudang',
            'user',
            'creator',
            'updater',
            'dibatalkanBy',
            'details.gudang',
            'details.produk.kategori',
            'details.produk.merek',
            'details.pemenuhanBeliLewat.supplier',
            'details.pemenuhanBeliLewat.pembelian',
            'pemenuhanBeliLewat.produk',
            'pemenuhanBeliLewat.gudang',
            'pemenuhanBeliLewat.supplier',
            'pemenuhanBeliLewat.pembelian',
        ])->findOrFail($id);

        Gate::authorize('view', $this->penjualan);
    }

    public function openCancelModal(): void
    {
        Gate::authorize('cancel', $this->penjualan);
        $this->alasanBatal = '';
        $this->resetErrorBag('alasanBatal');
        $this->isCancelModalOpen = true;
    }

    public function closeCancelModal(): void
    {
        $this->isCancelModalOpen = false;
        $this->alasanBatal = '';
    }

    public function confirmCancelPenjualan(CancelPenjualanAction $action): void
    {
        Gate::authorize('cancel', $this->penjualan);

        $this->validate([
            'alasanBatal' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasanBatal.required' => 'Alasan pembatalan nota wajib diisi.',
            'alasanBatal.min' => 'Alasan pembatalan minimal 3 karakter.',
            'alasanBatal.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        try {
            $this->penjualan = $action->execute($this->penjualan, $this->alasanBatal);
            session()->flash('message', "Nota penjualan {$this->penjualan->no_penjualan} berhasil dibatalkan. Stok barang telah dikembalikan ke gudang.");
            $this->closeCancelModal();
        } catch (Throwable $e) {
            $this->addError('alasanBatal', $e->getMessage());
        }
    }

    public function openTokenModal(string $group = 'nota'): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat kode token cetak ulang.');
        }

        $this->tokenDocumentGroup = in_array($group, ['nota', 'surat_jalan', 'paket'], true) ? $group : 'nota';
        $this->tokenReason = '';
        $this->tokenValidHours = 24;
        $this->generatedTokenCode = null;
        $this->generatedTokenDocLabel = null;
        $this->resetErrorBag();
        $this->isTokenModalOpen = true;
    }

    public function closeTokenModal(): void
    {
        $this->isTokenModalOpen = false;
    }

    public function generateQuickToken(DocumentPrintGuardService $guard): void
    {
        if (! auth()->user()?->can('approve_reprint_requests')) {
            abort(403);
        }

        $this->validate([
            'tokenDocumentGroup' => ['required', 'in:nota,surat_jalan,paket'],
            'tokenReason' => ['required', 'string', 'min:3', 'max:500'],
            'tokenValidHours' => ['required', 'integer', 'min:1', 'max:72'],
        ], [
            'tokenReason.required' => 'Alasan cetak ulang wajib diisi.',
            'tokenReason.min' => 'Alasan minimal 3 karakter.',
        ]);

        try {
            $group = DocumentPrintGroup::from($this->tokenDocumentGroup);
            $req = $guard->createQuickToken($this->penjualan, $group, auth()->user(), $this->tokenReason, $this->tokenValidHours);
            $this->generatedTokenCode = $req->formattedToken();
            $this->generatedTokenDocLabel = $group->label();
            session()->flash('message', "Kode token cetak ulang {$group->label()} diterbitkan: {$this->generatedTokenCode}");
        } catch (Throwable $e) {
            $this->addError('tokenReason', $e->getMessage());
        }
    }

    public function render(DocumentPrintGuardService $guard): View
    {
        $printSummary = $guard->getStatusSummary($this->penjualan, auth()->user());
        $printLogs = $this->penjualan->printLogs()
            ->with(['printer:id,name', 'approver:id,name'])
            ->get();
        $activeTokens = auth()->user()?->can('approve_reprint_requests')
            ? $this->penjualan->printApprovalRequests()
                ->with(['requester:id,name', 'reviewer:id,name'])
                ->activeApproved()
                ->get()
            : collect();

        return view('livewire.sales.penjualan-detail', [
            'printSummary' => $printSummary,
            'printLogs' => $printLogs,
            'activeTokens' => $activeTokens,
        ]);
    }
}
