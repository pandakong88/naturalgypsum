<?php

namespace App\Livewire\Returns;

use App\Domains\Returns\Actions\CancelReturPelangganAction;
use App\Domains\Returns\Models\ReturPelanggan;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Retur Pelanggan')]
class ReturPelangganDetail extends Component
{
    public ReturPelanggan $retur;

    public bool $isCancelModalOpen = false;

    public string $alasanBatal = '';

    public function mount(int $id): void
    {
        $this->retur = ReturPelanggan::withTrashed()
            ->with([
                'pelanggan',
                'produk.kategori',
                'gudang',
                'penjualan',
                'details.produk.kategori',
                'details.produk.merek',
                'details.gudang',
                'tukarDetails.produk.kategori',
                'tukarDetails.produk.merek',
                'tukarDetails.gudang',
                'user',
                'creator',
                'dibatalkanBy',
            ])
            ->findOrFail($id);

        Gate::authorize('view', $this->retur);
    }

    public function openCancelModal(): void
    {
        Gate::authorize('delete', $this->retur);
        $this->alasanBatal = '';
        $this->resetErrorBag('alasanBatal');
        $this->isCancelModalOpen = true;
    }

    public function closeCancelModal(): void
    {
        $this->isCancelModalOpen = false;
        $this->alasanBatal = '';
    }

    public function confirmCancel(CancelReturPelangganAction $action): mixed
    {
        Gate::authorize('delete', $this->retur);

        $this->validate([
            'alasanBatal' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasanBatal.required' => 'Alasan pembatalan retur wajib diisi.',
            'alasanBatal.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        try {
            $action->execute($this->retur, auth()->id(), $this->alasanBatal);
            session()->flash('message', 'Retur '.$this->retur->no_retur.' berhasil dibatalkan. Stok gudang dan saldo piutang/kredit telah dikembalikan.');

            return redirect()->route('retur-pelanggan.index');
        } catch (Exception $e) {
            $this->addError('alasanBatal', $e->getMessage());

            return null;
        }
    }

    public function cancel(CancelReturPelangganAction $action): mixed
    {
        Gate::authorize('delete', $this->retur);

        try {
            $action->execute($this->retur, auth()->id(), $this->alasanBatal ?: 'Dibatalkan oleh petugas');
            session()->flash('message', 'Retur '.$this->retur->no_retur.' berhasil dibatalkan dan stok dikurangi kembali.');

            return redirect()->route('retur-pelanggan.index');
        } catch (Exception $e) {
            session()->flash('error', 'Gagal membatalkan retur: '.$e->getMessage());

            return null;
        }
    }

    public function render(): View
    {
        return view('livewire.returns.retur-pelanggan-detail');
    }
}
