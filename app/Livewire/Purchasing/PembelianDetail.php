<?php

namespace App\Livewire\Purchasing;

use App\Domains\Catalog\Models\RiwayatHargaProduk;
use App\Domains\Purchasing\Actions\CancelPembelianAction;
use App\Domains\Purchasing\Actions\CloseRemainingPOAction;
use App\Domains\Purchasing\Actions\DeletePembayaranPembelianAction;
use App\Domains\Purchasing\Actions\DeletePembelianPOAction;
use App\Domains\Purchasing\Actions\ReceivePembelianAction;
use App\Domains\Purchasing\Actions\RecordPembayaranPembelianAction;
use App\Domains\Purchasing\Actions\UpdateShippingDocsAction;
use App\Domains\Purchasing\Enums\StatusPembelian;
use App\Domains\Purchasing\Models\PembayaranPembelian;
use App\Domains\Purchasing\Models\Pembelian;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Detail Pembelian')]
class PembelianDetail extends Component
{
    public Pembelian $pembelian;

    // Receive Goods Modal State (Supports Partial Receiving & Cross-PO Backorders)
    public bool $showReceiveModal = false;

    public string $receive_no_surat_jalan = '';

    public string $receive_no_faktur_supplier = '';

    public string $receive_no_polisi = '';

    public string $receive_tanggal_diterima = '';

    public string $receive_catatan = '';

    /**
     * Undelivered items belonging to this PO.
     *
     * @var array<int, array{
     *     detail_id: int,
     *     produk_nama: string,
     *     kode_katalog: string,
     *     gudang_nama: string,
     *     satuan: string,
     *     jumlah: float,
     *     jumlah_diterima: float,
     *     sisa: float,
     *     qty_now: float|int|string
     * }>
     */
    public array $receiveItems = [];

    /**
     * Other pending (Ordered/Partial) POs from the SAME supplier that still have undelivered items.
     *
     * @var array<int, array{
     *     pembelian_id: int,
     *     no_pembelian: string,
     *     tanggal: string,
     *     status_label: string,
     *     items: array<int, array{
     *         detail_id: int,
     *         produk_nama: string,
     *         kode_katalog: string,
     *         gudang_nama: string,
     *         satuan: string,
     *         jumlah: float,
     *         jumlah_diterima: float,
     *         sisa: float,
     *         qty_now: float|int|string
     *     }>
     * }>
     */
    public array $backorderPos = [];

    // Close Remaining PO Modal State (For Partial POs where factory won't ship remainder)
    public bool $showCloseRemainingModal = false;

    public string $close_alasan = '';

    // Record Payment Modal State
    public bool $showPaymentModal = false;

    public float $pay_nominal = 0;

    public string $pay_tanggal_bayar = '';

    public string $pay_metode_pembayaran = 'transfer';

    public string $pay_keterangan = '';

    // Delete Payment Modal State (Correction for Owner/Admin)
    public bool $showDeletePaymentModal = false;

    public ?int $deletePaymentId = null;

    public string $deletePaymentNo = '';

    public float $deletePaymentNominal = 0.0;

    // Cancel Modal State
    public bool $showCancelModal = false;

    public string $cancel_alasan = '';

    // Delete PO Modal State
    public bool $showDeleteModal = false;

    // Edit Shipping & Logistics Modal State
    public bool $showEditShippingModal = false;

    public string $edit_no_surat_jalan = '';

    public string $edit_no_faktur_supplier = '';

    public string $edit_no_kontainer = '';

    public string $edit_no_polisi = '';

    public string $edit_tanggal_jatuh_tempo = '';

    public string $edit_keterangan = '';

    public function mount(int $id): void
    {
        $this->loadPembelian($id);
        Gate::authorize('view', $this->pembelian);
    }

    protected function loadPembelian(int $id): void
    {
        $this->pembelian = Pembelian::with([
            'supplier',
            'user',
            'creator',
            'updater',
            'penerima',
            'details.produk.kategori',
            'details.produk.merek',
            'details.gudang',
            'pembayaran.user',
            'penerimaan.penerima',
            'penerimaan.details.produk',
            'penerimaan.details.gudang',
            'pemenuhanBeliLewat.penjualan.pelanggan',
            'pemenuhanBeliLewat.produk',
            'pemenuhanBeliLewat.gudang',
        ])->findOrFail($id);
    }

    public function openReceiveModal(): void
    {
        Gate::authorize('update', $this->pembelian);

        if (! $this->pembelian->canReceive()) {
            return;
        }

        $this->receive_no_surat_jalan = $this->pembelian->isOrdered() ? (string) ($this->pembelian->no_surat_jalan ?? '') : '';
        $this->receive_no_faktur_supplier = $this->pembelian->isOrdered() ? (string) ($this->pembelian->no_faktur_supplier ?? '') : '';
        $this->receive_no_polisi = $this->pembelian->isOrdered() ? (string) ($this->pembelian->no_polisi ?? '') : '';
        $this->receive_tanggal_diterima = now()->toDateString();
        $this->receive_catatan = '';

        // Populate remaining undelivered items for THIS PO (default prefilled to full remaining qty)
        $this->receiveItems = [];
        foreach ($this->pembelian->details as $detail) {
            $sisa = $detail->sisaBelumDiterima();
            if ($sisa <= 0.0001) {
                continue;
            }

            $this->receiveItems[(int) $detail->id] = [
                'detail_id' => (int) $detail->id,
                'produk_nama' => (string) ($detail->produk?->nama ?? "Produk #{$detail->produk_id}"),
                'kode_katalog' => (string) ($detail->produk?->kode_katalog ?? ''),
                'gudang_nama' => (string) ($detail->gudang?->nama_gudang ?? '-'),
                'satuan' => (string) ($detail->produk?->satuan?->label() ?? ''),
                'jumlah' => (float) $detail->jumlah,
                'jumlah_diterima' => (float) $detail->jumlah_diterima,
                'sisa' => $sisa,
                'qty_now' => $sisa,
            ];
        }

        // Auto-detect OTHER pending POs from the same supplier with undelivered items (backorder alert!)
        $this->backorderPos = [];
        $otherPending = Pembelian::with(['details.produk', 'details.gudang'])
            ->where('supplier_id', $this->pembelian->supplier_id)
            ->where('id', '!=', $this->pembelian->id)
            ->whereIn('status', [StatusPembelian::Ordered->value, StatusPembelian::Partial->value])
            ->orderBy('tanggal', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($otherPending as $po) {
            $poItems = [];
            foreach ($po->details as $detail) {
                $sisa = $detail->sisaBelumDiterima();
                if ($sisa <= 0.0001) {
                    continue;
                }

                $poItems[(int) $detail->id] = [
                    'detail_id' => (int) $detail->id,
                    'produk_nama' => (string) ($detail->produk?->nama ?? "Produk #{$detail->produk_id}"),
                    'kode_katalog' => (string) ($detail->produk?->kode_katalog ?? ''),
                    'gudang_nama' => (string) ($detail->gudang?->nama_gudang ?? '-'),
                    'satuan' => (string) ($detail->produk?->satuan?->label() ?? ''),
                    'jumlah' => (float) $detail->jumlah,
                    'jumlah_diterima' => (float) $detail->jumlah_diterima,
                    'sisa' => $sisa,
                    'qty_now' => 0,
                ];
            }

            if (! empty($poItems)) {
                $this->backorderPos[(int) $po->id] = [
                    'pembelian_id' => (int) $po->id,
                    'no_pembelian' => (string) $po->no_pembelian,
                    'tanggal' => $po->tanggal->format('d/m/Y'),
                    'status_label' => $po->status->label(),
                    'items' => $poItems,
                ];
            }
        }

        $this->resetValidation();
        $this->showReceiveModal = true;
    }

    public function closeReceiveModal(): void
    {
        $this->showReceiveModal = false;
        $this->receiveItems = [];
        $this->backorderPos = [];
        $this->receive_catatan = '';
        $this->resetValidation();
    }

    public function fillAllReceiveItems(): void
    {
        foreach ($this->receiveItems as $detailId => $item) {
            $this->receiveItems[$detailId]['qty_now'] = $item['sisa'];
        }
    }

    public function clearAllReceiveItems(): void
    {
        foreach ($this->receiveItems as $detailId => $item) {
            $this->receiveItems[$detailId]['qty_now'] = 0;
        }
    }

    public function setReceiveItemQty(int $detailId, float $qty): void
    {
        if (! isset($this->receiveItems[$detailId])) {
            return;
        }

        $max = (float) $this->receiveItems[$detailId]['sisa'];
        $this->receiveItems[$detailId]['qty_now'] = min(max(0.0, round($qty, 3)), $max);
    }

    public function fillBackorderPo(int $poId): void
    {
        if (! isset($this->backorderPos[$poId])) {
            return;
        }

        foreach ($this->backorderPos[$poId]['items'] as $detailId => $item) {
            $this->backorderPos[$poId]['items'][$detailId]['qty_now'] = $item['sisa'];
        }
    }

    public function clearBackorderPo(int $poId): void
    {
        if (! isset($this->backorderPos[$poId])) {
            return;
        }

        foreach ($this->backorderPos[$poId]['items'] as $detailId => $item) {
            $this->backorderPos[$poId]['items'][$detailId]['qty_now'] = 0;
        }
    }

    public function toggleBackorderItem(int $poId, int $detailId): void
    {
        if (! isset($this->backorderPos[$poId]['items'][$detailId])) {
            return;
        }

        $current = (float) ($this->backorderPos[$poId]['items'][$detailId]['qty_now'] ?: 0);
        $sisa = (float) $this->backorderPos[$poId]['items'][$detailId]['sisa'];

        $this->backorderPos[$poId]['items'][$detailId]['qty_now'] = $current > 0 ? 0 : $sisa;
    }

    public function processReceive(ReceivePembelianAction $action): void
    {
        Gate::authorize('update', $this->pembelian);

        $this->validate([
            'receive_tanggal_diterima' => 'required|date',
            'receive_no_surat_jalan' => 'nullable|string|max:100',
            'receive_no_faktur_supplier' => 'nullable|string|max:100',
            'receive_no_polisi' => 'nullable|string|max:50',
            'receive_catatan' => 'nullable|string|max:500',
        ]);

        $primaryPayload = [];
        foreach ($this->receiveItems as $detailId => $item) {
            $primaryPayload[(int) $detailId] = (float) ($item['qty_now'] ?: 0);
        }

        $backorderPayload = [];
        $receivedBackorderPoNumbers = [];
        foreach ($this->backorderPos as $poId => $poData) {
            $poItemMap = [];
            foreach ($poData['items'] as $detailId => $item) {
                $qty = (float) ($item['qty_now'] ?: 0);
                if ($qty > 0) {
                    $poItemMap[(int) $detailId] = $qty;
                }
            }
            if (! empty($poItemMap)) {
                $backorderPayload[(int) $poId] = $poItemMap;
                $receivedBackorderPoNumbers[] = $poData['no_pembelian'];
            }
        }

        try {
            $updated = $action->execute(
                pembelian: $this->pembelian,
                userId: (int) auth()->id(),
                tanggalDiterima: $this->receive_tanggal_diterima,
                noSuratJalan: filled($this->receive_no_surat_jalan) ? $this->receive_no_surat_jalan : null,
                noFakturSupplier: filled($this->receive_no_faktur_supplier) ? $this->receive_no_faktur_supplier : null,
                noPolisi: filled($this->receive_no_polisi) ? $this->receive_no_polisi : null,
                receivedItems: $primaryPayload,
                backorderItems: $backorderPayload,
                catatan: filled($this->receive_catatan) ? $this->receive_catatan : null
            );

            $this->loadPembelian($this->pembelian->id);
            $this->closeReceiveModal();

            $msg = $updated->isPartial()
                ? 'Penerimaan sebagian berhasil dicatat! Stok & hutang aktif diperbarui sesuai barang yang benar-benar masuk.'
                : 'Barang berhasil diverifikasi & diterima penuh! Stok otomatis masuk ke kartu stok gudang.';

            if (! empty($receivedBackorderPoNumbers)) {
                $msg .= ' Sisa barang susulan dari '.implode(', ', $receivedBackorderPoNumbers).' juga ikut diterima dalam armada ini.';
            }

            session()->flash('message', $msg);
        } catch (InvalidArgumentException $e) {
            $this->addError('receive_items_error', $e->getMessage());
        }
    }

    public function openCloseRemainingModal(): void
    {
        Gate::authorize('update', $this->pembelian);

        if (! $this->pembelian->isPartial()) {
            return;
        }

        $this->close_alasan = '';
        $this->resetValidation();
        $this->showCloseRemainingModal = true;
    }

    public function closeCloseRemainingModal(): void
    {
        $this->showCloseRemainingModal = false;
        $this->close_alasan = '';
        $this->resetValidation();
    }

    public function processCloseRemaining(CloseRemainingPOAction $action): void
    {
        Gate::authorize('update', $this->pembelian);

        $this->validate([
            'close_alasan' => 'required|string|min:3|max:255',
        ], [
            'close_alasan.required' => 'Alasan penutupan sisa PO wajib diisi.',
            'close_alasan.min' => 'Alasan minimal 3 karakter.',
        ]);

        try {
            $action->execute($this->pembelian, $this->close_alasan, (int) auth()->id());
            $this->loadPembelian($this->pembelian->id);
            $this->closeCloseRemainingModal();
            session()->flash('message', "Sisa barang pada PO {$this->pembelian->no_pembelian} berhasil ditutup! Total PO disesuaikan dengan barang yang diterima dan status menjadi Diterima Penuh.");
        } catch (InvalidArgumentException $e) {
            $this->addError('close_alasan', $e->getMessage());
        }
    }

    public function openPaymentModal(): void
    {
        Gate::authorize('update', $this->pembelian);
        abort_unless(auth()->user()?->can('view_purchase_prices'), 403);

        if ($this->pembelian->isCancelled() || $this->pembelian->isOrdered() || (float) $this->pembelian->sisa_hutang <= 0) {
            return;
        }

        $this->pay_nominal = (float) $this->pembelian->sisa_hutang;
        $this->pay_tanggal_bayar = now()->toDateString();
        $this->pay_metode_pembayaran = 'transfer';
        $this->pay_keterangan = '';
        $this->showPaymentModal = true;
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal = false;
        $this->resetValidation();
    }

    public function setPayFull(): void
    {
        $this->pay_nominal = (float) $this->pembelian->sisa_hutang;
    }

    public function setPayHalf(): void
    {
        $sisa = (float) $this->pembelian->sisa_hutang;
        if ($sisa > 0) {
            $this->pay_nominal = (float) round($sisa * 0.5);
        }
    }

    public function processPayment(RecordPembayaranPembelianAction $action): void
    {
        Gate::authorize('update', $this->pembelian);
        abort_unless(auth()->user()?->can('view_purchase_prices'), 403);

        if ($this->pembelian->isCancelled()) {
            $this->showPaymentModal = false;
            session()->flash('error', 'Tidak dapat mencatat pembayaran pada transaksi yang sudah dibatalkan.');

            return;
        }

        $maxNominal = (float) $this->pembelian->sisa_hutang;

        $this->validate([
            'pay_nominal' => ['required', 'numeric', 'min:1', "max:{$maxNominal}"],
            'pay_tanggal_bayar' => 'required|date',
            'pay_metode_pembayaran' => 'required|string|in:transfer,tunai,cash,giro,lainnya',
            'pay_keterangan' => 'nullable|string|max:255',
        ], [
            'pay_nominal.max' => 'Nominal pembayaran tidak boleh melebihi sisa hutang (Rp '.number_format($maxNominal, 0, ',', '.').').',
        ]);

        $metodeNormalized = $this->pay_metode_pembayaran === 'cash' ? 'tunai' : $this->pay_metode_pembayaran;

        $action->execute(
            pembelian: $this->pembelian,
            userId: (int) auth()->id(),
            nominal: (float) $this->pay_nominal,
            tanggalBayar: $this->pay_tanggal_bayar,
            metodePembayaran: $metodeNormalized,
            keterangan: filled($this->pay_keterangan) ? $this->pay_keterangan : null
        );

        $this->loadPembelian($this->pembelian->id);
        $this->showPaymentModal = false;
        session()->flash('message', 'Pembayaran hutang supplier berhasil dicatat!');
    }

    public function openDeletePaymentModal(int $paymentId): void
    {
        Gate::authorize('cancel', $this->pembelian);
        abort_unless(auth()->user()?->can('view_purchase_prices'), 403);

        $payment = $this->pembelian->pembayaran->firstWhere('id', $paymentId);
        if (! $payment || $this->pembelian->isCancelled()) {
            return;
        }

        $this->deletePaymentId = (int) $payment->id;
        $this->deletePaymentNo = (string) $payment->no_pembayaran;
        $this->deletePaymentNominal = (float) $payment->nominal;
        $this->showDeletePaymentModal = true;
    }

    public function closeDeletePaymentModal(): void
    {
        $this->showDeletePaymentModal = false;
        $this->deletePaymentId = null;
        $this->deletePaymentNo = '';
        $this->deletePaymentNominal = 0.0;
    }

    public function processDeletePayment(DeletePembayaranPembelianAction $action): void
    {
        Gate::authorize('cancel', $this->pembelian);
        abort_unless(auth()->user()?->can('view_purchase_prices'), 403);

        if (! $this->deletePaymentId) {
            $this->closeDeletePaymentModal();

            return;
        }

        $payment = PembayaranPembelian::where('pembelian_id', $this->pembelian->id)
            ->find($this->deletePaymentId);

        if (! $payment) {
            $this->closeDeletePaymentModal();

            return;
        }

        try {
            $deletedNo = $payment->no_pembayaran;
            $action->execute($this->pembelian, $payment, (int) auth()->id());
            $this->loadPembelian($this->pembelian->id);
            $this->closeDeletePaymentModal();
            session()->flash('message', "Riwayat pembayaran {$deletedNo} berhasil dihapus dan sisa hutang telah dihitung ulang.");
        } catch (InvalidArgumentException $e) {
            $this->closeDeletePaymentModal();
            session()->flash('error', $e->getMessage());
        }
    }

    public function openEditShippingModal(): void
    {
        Gate::authorize('update', $this->pembelian);

        $this->edit_no_surat_jalan = (string) ($this->pembelian->no_surat_jalan ?? '');
        $this->edit_no_faktur_supplier = (string) ($this->pembelian->no_faktur_supplier ?? '');
        $this->edit_no_kontainer = (string) ($this->pembelian->no_kontainer ?? '');
        $this->edit_no_polisi = (string) ($this->pembelian->no_polisi ?? '');
        $this->edit_tanggal_jatuh_tempo = $this->pembelian->tanggal_jatuh_tempo?->format('Y-m-d') ?? '';
        $this->edit_keterangan = (string) ($this->pembelian->keterangan ?? '');
        $this->showEditShippingModal = true;
    }

    public function closeEditShippingModal(): void
    {
        $this->showEditShippingModal = false;
        $this->resetValidation();
    }

    public function processEditShipping(UpdateShippingDocsAction $action): void
    {
        Gate::authorize('update', $this->pembelian);

        $this->validate([
            'edit_no_surat_jalan' => 'nullable|string|max:100',
            'edit_no_faktur_supplier' => 'nullable|string|max:100',
            'edit_no_kontainer' => 'nullable|string|max:100',
            'edit_no_polisi' => 'nullable|string|max:50',
            'edit_tanggal_jatuh_tempo' => 'nullable|date',
            'edit_keterangan' => 'nullable|string|max:500',
        ]);

        $action->execute($this->pembelian, [
            'no_surat_jalan' => $this->edit_no_surat_jalan,
            'no_faktur_supplier' => $this->edit_no_faktur_supplier,
            'no_kontainer' => $this->edit_no_kontainer,
            'no_polisi' => $this->edit_no_polisi,
            'tanggal_jatuh_tempo' => $this->edit_tanggal_jatuh_tempo,
            'keterangan' => $this->edit_keterangan,
        ], (int) auth()->id());

        $this->loadPembelian($this->pembelian->id);
        $this->showEditShippingModal = false;
        session()->flash('message', 'Dokumen logistik & jatuh tempo berhasil diperbarui!');
    }

    public function openCancelModal(): void
    {
        Gate::authorize('cancel', $this->pembelian);

        $this->cancel_alasan = '';
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->resetValidation();
    }

    public function processCancel(CancelPembelianAction $action): void
    {
        Gate::authorize('cancel', $this->pembelian);

        $this->validate([
            'cancel_alasan' => 'required|string|min:3|max:255',
        ], [
            'cancel_alasan.required' => 'Alasan pembatalan wajib diisi.',
            'cancel_alasan.min' => 'Alasan pembatalan minimal 3 karakter.',
        ]);

        try {
            $hadReceivedGoods = $this->pembelian->hasReceivedGoods();
            $action->execute($this->pembelian, $this->cancel_alasan, (int) auth()->id());

            $this->loadPembelian($this->pembelian->id);
            $this->showCancelModal = false;

            $successMsg = $hadReceivedGoods
                ? "Transaksi {$this->pembelian->no_pembelian} berhasil dibatalkan dan stok fisik yang sudah masuk telah ditarik kembali dari gudang."
                : "Pesanan PO {$this->pembelian->no_pembelian} berhasil dibatalkan.";

            session()->flash('message', $successMsg);
        } catch (InvalidArgumentException $e) {
            $this->addError('cancel_alasan', $e->getMessage());
        }
    }

    public function openDeleteModal(): void
    {
        Gate::authorize('delete', $this->pembelian);

        $this->showDeleteModal = true;
    }

    public function closeDeleteModal(): void
    {
        $this->showDeleteModal = false;
    }

    public function processDelete(DeletePembelianPOAction $action): mixed
    {
        Gate::authorize('delete', $this->pembelian);

        try {
            $noPembelian = $this->pembelian->no_pembelian;
            $action->execute($this->pembelian, (int) auth()->id());

            session()->flash('message', "Pesanan pembelian (PO) #{$noPembelian} berhasil dihapus permanen.");

            return redirect()->route('pembelian.index');
        } catch (InvalidArgumentException $e) {
            $this->showDeleteModal = false;
            session()->flash('error', $e->getMessage());

            return null;
        }
    }

    public function render(): View
    {
        $hppIncreaseCount = 0;

        if (! $this->pembelian->isCancelled()
            && (auth()->user()?->can('view_purchase_prices') ?? false)
            && (auth()->user()?->can('update_products') ?? false)
        ) {
            $hppIncreaseCount = RiwayatHargaProduk::query()
                ->from('riwayat_harga_produk as r')
                ->where('r.referensi_type', 'pembelian')
                ->where('r.referensi_id', $this->pembelian->id)
                ->where('r.jenis_harga', 'harga_beli')
                ->where('r.selisih_nominal', '>', 0)
                ->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('riwayat_harga_produk as newer_jual')
                        ->whereColumn('newer_jual.produk_id', 'r.produk_id')
                        ->where('newer_jual.jenis_harga', 'harga_jual')
                        ->whereColumn('newer_jual.id', '>', 'r.id');
                })
                ->distinct()
                ->count('r.produk_id');
        }

        return view('livewire.purchasing.pembelian-detail', [
            'hppIncreaseCount' => $hppIncreaseCount,
        ]);
    }
}
