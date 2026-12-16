<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
        $isVoid = $retur->isDibatalkan();
        $metode = $retur->metode_penyelesaian ?? \App\Domains\Returns\Enums\MetodePenyelesaianRetur::Refund;
        $nilaiRetur = (float) ($retur->total_nilai_retur ?: $retur->subtotal);
    @endphp

    <!-- Header (Top-Right Action Standard) -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h4 class="fw-bold mb-0 font-monospace">{{ $retur->no_retur }}</h4>
                <span class="badge {{ $metode->badgeClass() }}">
                    <i class="bi {{ $metode->icon() }} me-1"></i>{{ $metode->label() }}
                </span>
                @if ($isVoid)
                    <span class="badge bg-danger">DIBATALKAN (VOID)</span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Selesai</span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Dicatat pada {{ $retur->tanggal?->format('d M Y') ?? '-' }} oleh {{ $retur->creator?->name ?? $retur->user?->name ?? '-' }}
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap w-100 w-md-auto justify-content-md-end flex-shrink-0">
            <a href="{{ route('retur-pelanggan.index') }}" class="btn btn-outline-secondary bg-white text-nowrap">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            <a href="{{ route('retur-pelanggan.print.bukti', $retur->id) }}" target="_blank" class="btn btn-outline-primary bg-white text-nowrap">
                <i class="bi bi-printer me-1"></i>Bukti A4
            </a>
            <a href="{{ route('retur-pelanggan.print.thermal', $retur->id) }}" target="_blank" class="btn btn-dark text-nowrap">
                <i class="bi bi-receipt me-1"></i>Struk Thermal
            </a>
            @if (! $isVoid)
                @can('delete', $retur)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger bg-white text-nowrap">
                        <i class="bi bi-x-octagon me-1"></i>Batalkan Retur
                    </button>
                @endcan
            @endif
        </div>
    </div>

    <!-- Flash Alerts -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Void Banner -->
    @if ($isVoid)
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="bi bi-x-octagon-fill me-2"></i>Retur Ini Telah Dibatalkan (Void)</div>
            <div class="small">
                Dibatalkan oleh <strong>{{ $retur->dibatalkanBy?->name ?? '-' }}</strong>
                pada {{ $retur->dibatalkan_at?->format('d/m/Y H:i') ?? $retur->deleted_at?->format('d/m/Y H:i') }}.
                @if (filled($retur->alasan_batal))
                    <br>Alasan pembatalan: <em>"{{ $retur->alasan_batal }}"</em>
                @endif
            </div>
        </div>
    @endif

    <!-- 3 Summary Info Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Informasi Pelanggan</div>
                    <div class="fw-bold text-dark">{{ $retur->pelanggan?->nama ?? '-' }}</div>
                    <div class="small text-muted mb-2">{{ $retur->pelanggan?->kontak ?: 'Tanpa kontak' }}</div>
                    <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Saldo Kredit Saat Ini</span>
                        <span class="fw-bold font-monospace text-success">Rp {{ number_format((float) ($retur->pelanggan?->saldo_kredit ?? 0), 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Referensi &amp; Gudang</div>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted">Faktur Asal</span>
                        @if ($retur->penjualan)
                            <a href="{{ route('penjualan.show', $retur->penjualan_id) }}" class="fw-bold font-monospace text-decoration-none">
                                {{ $retur->penjualan->no_penjualan }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                            </a>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis border">Tanpa Faktur</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted">Gudang Penerima</span>
                        <span class="fw-semibold text-dark">{{ $retur->gudang?->nama_gudang ?? '-' }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center small">
                        <span class="text-muted">Fisik Masuk</span>
                        <span>
                            @if ($retur->layak_jual_qty > 0)
                                <span class="badge bg-success-subtle text-success border">Layak: {{ $fmtQty($retur->layak_jual_qty) }}</span>
                            @endif
                            @if ($retur->rusak_qty > 0)
                                <span class="badge bg-danger-subtle text-danger border">BS: {{ $fmtQty($retur->rusak_qty) }}</span>
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Ringkasan Keuangan</div>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted">Total Nilai Retur</span>
                        <span class="fw-bold font-monospace text-dark">Rp {{ number_format($nilaiRetur, 0, ',', '.') }}</span>
                    </div>
                    @if ((float) $retur->total_potongan > 0)
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Potongan Retur</span>
                            <span class="font-monospace text-warning-emphasis">Rp {{ number_format((float) $retur->total_potongan, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((float) $retur->nilai_potong_piutang > 0)
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Potong Piutang</span>
                            <span class="fw-bold font-monospace text-primary">Rp {{ number_format((float) $retur->nilai_potong_piutang, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((float) $retur->nilai_refund > 0)
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Refund ({{ ucfirst($retur->metode_refund ?? 'tunai') }})</span>
                            <span class="fw-bold font-monospace text-danger">Rp {{ number_format((float) $retur->nilai_refund, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ((float) $retur->nilai_saldo_kredit > 0)
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Masuk Saldo Kredit</span>
                            <span class="fw-bold font-monospace text-success">Rp {{ number_format((float) $retur->nilai_saldo_kredit, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if ($retur->metode_penyelesaian === \App\Domains\Returns\Enums\MetodePenyelesaianRetur::TukarBarang)
                        <div class="d-flex justify-content-between align-items-center small pt-1 border-top">
                            <span class="text-muted">Selisih Tukar</span>
                            <span class="fw-bold font-monospace {{ (float) $retur->selisih_tukar > 0 ? 'text-warning-emphasis' : ((float) $retur->selisih_tukar < 0 ? 'text-danger' : 'text-success') }}">
                                @if ((float) $retur->selisih_tukar > 0)
                                    +Rp {{ number_format((float) $retur->selisih_tukar, 0, ',', '.') }} (Pelanggan Bayar)
                                @elseif ((float) $retur->selisih_tukar < 0)
                                    -Rp {{ number_format(abs((float) $retur->selisih_tukar), 0, ',', '.') }} (Toko Kembali)
                                @else
                                    Impas (Rp 0)
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Returned Items Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-box-arrow-in-down-left text-primary me-2"></i>Rincian Barang Diretur</h6>
            <span class="badge bg-light text-dark border">{{ max(1, $retur->details->count()) }} item</span>
        </div>

        @if ($retur->details->isNotEmpty())
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-secondary text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">Produk</th>
                            <th class="py-3">Kondisi Fisik</th>
                            <th class="py-3 text-end">Qty</th>
                            <th class="py-3 text-end">Harga Asal</th>
                            <th class="py-3 text-end">Pot. (%)</th>
                            <th class="py-3 text-end">Harga Retur</th>
                            <th class="pe-3 py-3 text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($retur->details as $i => $det)
                            @php
                                $kondisi = $det->kondisi ?? \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual;
                            @endphp
                            <tr>
                                <td class="ps-3 text-center text-muted small">{{ $i + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($det->produk?->foto_url)
                                            <img src="{{ $det->produk->foto_url }}" alt="{{ $det->produk->nama }}" class="rounded border object-fit-cover flex-shrink-0"
                                                style="width: 36px; height: 36px; cursor: pointer;"
                                                @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($det->produk->foto_url) }}, nama: {{ \Illuminate\Support\Js::from($det->produk->nama) }}, kode: {{ \Illuminate\Support\Js::from($det->produk->kode_katalog) }} })">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark small">{{ $det->produk?->nama ?? '-' }}</div>
                                            <div class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $det->produk?->kode_katalog ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge {{ $kondisi->badgeClass() }}">
                                        <i class="bi {{ $kondisi->icon() }} me-1"></i>{{ $kondisi->label() }}
                                    </span>
                                </td>
                                <td class="text-end font-monospace fw-bold small text-nowrap">
                                    {{ $fmtQty((float) $det->jumlah) }} <span class="text-muted fw-normal">{{ $det->produk?->satuan?->value ?? '' }}</span>
                                </td>
                                <td class="text-end font-monospace small text-muted text-nowrap">Rp {{ number_format((float) $det->harga_asal, 0, ',', '.') }}</td>
                                <td class="text-end font-monospace small text-nowrap">{{ rtrim(rtrim(number_format((float) $det->potongan_persen, 2, ',', '.'), '0'), ',') ?: '0' }}%</td>
                                <td class="text-end font-monospace small text-nowrap">Rp {{ number_format((float) $det->harga_retur, 0, ',', '.') }}</td>
                                <td class="pe-3 text-end font-monospace fw-bold small text-dark text-nowrap">Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Mobile Returned Items -->
            <div class="d-md-none">
                @foreach ($retur->details as $det)
                    @php $kondisi = $det->kondisi ?? \App\Domains\Returns\Enums\KondisiBarangRetur::LayakJual; @endphp
                    <div class="p-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark small">{{ $det->produk?->nama ?? '-' }}</div>
                            <span class="badge {{ $kondisi->badgeClass() }} flex-shrink-0">{{ $kondisi->shortLabel() }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mt-1">
                            <span>{{ $fmtQty((float) $det->jumlah) }} {{ $det->produk?->satuan?->value ?? '' }} &times; Rp {{ number_format((float) $det->harga_retur, 0, ',', '.') }}</span>
                            <span class="fw-bold font-monospace text-dark">Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-3 small">
                <strong>{{ $retur->produk?->nama ?? '-' }}</strong> &mdash; {{ $fmtQty((float) $retur->jumlah) }} &times; Rp {{ number_format((float) $retur->harga_retur, 0, ',', '.') }}
            </div>
        @endif

        <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
            <span class="small text-muted fw-semibold">Total Nilai Retur</span>
            <span class="fw-bold font-monospace text-primary fs-6">Rp {{ number_format($nilaiRetur, 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- Replacement Items Table (Tukar Barang) -->
    @if ($retur->tukarDetails->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-info-emphasis"><i class="bi bi-arrow-left-right me-2"></i>Barang Pengganti (Keluar Stok)</h6>
                <span class="badge bg-info-subtle text-info-emphasis border">{{ $retur->tukarDetails->count() }} item</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-secondary text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">Produk Pengganti</th>
                            <th class="py-3 text-end">Qty</th>
                            <th class="py-3 text-end">Harga Satuan</th>
                            <th class="pe-3 py-3 text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($retur->tukarDetails as $i => $td)
                            <tr>
                                <td class="ps-3 text-center text-muted small">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold text-dark small">{{ $td->produk?->nama ?? '-' }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $td->produk?->kode_katalog ?? '-' }}</div>
                                </td>
                                <td class="text-end font-monospace fw-bold small text-nowrap">{{ $fmtQty((float) $td->jumlah) }}</td>
                                <td class="text-end font-monospace small text-nowrap">Rp {{ number_format((float) $td->harga_satuan, 0, ',', '.') }}</td>
                                <td class="pe-3 text-end font-monospace fw-bold small text-dark text-nowrap">Rp {{ number_format((float) $td->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-semibold">Total Barang Pengganti</span>
                <span class="fw-bold font-monospace text-info-emphasis fs-6">Rp {{ number_format((float) $retur->total_nilai_tukar, 0, ',', '.') }}</span>
            </div>
        </div>
    @endif

    <!-- Alasan & Catatan -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-3">
            <div class="small text-muted fw-semibold text-uppercase mb-1" style="font-size: 0.72rem;">Alasan Retur &amp; Catatan</div>
            <p class="mb-0 text-dark small">{{ $retur->alasan ?: '-' }}</p>
            @if (filled($retur->bank_refund) || filled($retur->referensi_refund))
                <div class="mt-2 pt-2 border-top small text-muted">
                    Info Transfer Refund: <strong>{{ $retur->bank_refund ?: '-' }}</strong>
                    @if (filled($retur->referensi_refund))
                        &bull; Ref: <span class="font-monospace">{{ $retur->referensi_refund }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    <!-- Void Confirmation Modal -->
    @if ($isCancelModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg overflow-hidden">
                    <div class="modal-header bg-danger text-white py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Pembatalan Retur</h6>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeCancelModal" aria-label="Close"></button>
                    </div>
                    <form wire:submit="confirmCancel">
                        <div class="modal-body p-3">
                            <p class="small text-dark mb-2">
                                Membatalkan retur <strong class="font-monospace">{{ $retur->no_retur }}</strong> akan membalik seluruh mutasi secara otomatis:
                            </p>
                            <ul class="small text-muted ps-3 mb-3">
                                <li>Barang <strong>Layak Jual</strong> akan ditarik kembali dari stok gudang.</li>
                                <li>Barang pengganti (<strong>Tukar Barang</strong>) akan dikembalikan ke stok gudang.</li>
                                <li>Potongan <strong>Piutang Faktur</strong> dan/atau <strong>Saldo Kredit</strong> pelanggan akan dikembalikan.</li>
                            </ul>
                            <div>
                                <label class="form-label small fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                                <textarea wire:model="alasanBatal" rows="3" class="form-control @error('alasanBatal') is-invalid @enderror"
                                    placeholder="Jelaskan alasan pembatalan retur ini..."></textarea>
                                @error('alasanBatal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2 px-3">
                            <button type="button" class="btn btn-outline-secondary bg-white btn-sm" wire:click="closeCancelModal">Batal</button>
                            <button type="submit" class="btn btn-danger btn-sm fw-bold" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="confirmCancel">Ya, Batalkan Retur</span>
                                <span wire:loading wire:target="confirmCancel">Memproses...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
