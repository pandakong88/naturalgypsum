<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                <h4 class="fw-bold mb-0">Pembelian #{{ $pembelian->no_pembelian }}</h4>
                <span class="badge {{ $pembelian->status?->badgeClass() ?? 'bg-secondary' }}">
                    {{ $pembelian->status?->label() ?? ucfirst($pembelian->status?->value ?? 'Diterima') }}
                </span>
                <span class="badge {{ $pembelian->status_pembayaran?->badgeClass() ?? 'bg-secondary' }}">
                    {{ $pembelian->status_pembayaran?->label() ?? ucfirst($pembelian->status_pembayaran?->value ?? 'Lunas') }}
                </span>
            </div>
            <p class="text-muted small mb-0">
                Dibuat pada {{ $pembelian->created_at->format('d/m/Y H:i') }} oleh {{ $pembelian->user->name ?? ($pembelian->creator->name ?? 'Sistem') }}
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('pembelian.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>

            @if ($pembelian->isCancelled())
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-6 align-self-center px-3 py-2">
                    <i class="bi bi-x-circle me-1"></i>Transaksi Dibatalkan
                </span>
                <a href="{{ route('pembelian.print.po', $pembelian->id) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Arsip PO">
                    <i class="bi bi-printer me-1"></i>Cetak PO
                </a>
            @elseif ($pembelian->isOrdered())
                @can('update', $pembelian)
                    <button wire:click="openReceiveModal" class="btn btn-success shadow-sm">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Terima Barang
                    </button>
                    <a href="{{ route('pembelian.edit', $pembelian->id) }}" class="btn btn-warning shadow-sm">
                        <i class="bi bi-pencil me-1"></i>Edit PO
                    </a>
                @endcan

                @can('cancel', $pembelian)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger">
                        <i class="bi bi-x-circle me-1"></i>Batalkan PO
                    </button>
                @endcan

                @can('delete', $pembelian)
                    @if ((float) $pembelian->nominal_bayar == 0 && $pembelian->pembayaran->isEmpty())
                        <button type="button" wire:click="openDeleteModal" class="btn btn-outline-danger" title="Hapus PO yang belum ada pembayaran">
                            <i class="bi bi-trash me-1"></i>Hapus PO
                        </button>
                    @endif
                @endcan

                <a href="{{ route('pembelian.print.po', $pembelian->id) }}" target="_blank" class="btn btn-outline-primary" title="Cetak Surat Pesanan PO">
                    <i class="bi bi-printer me-1"></i>Cetak PO
                </a>
            @elseif ($pembelian->isPartial())
                @can('update', $pembelian)
                    <button wire:click="openReceiveModal" class="btn btn-success shadow-sm">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Terima Sisa Barang
                    </button>
                    <button type="button" wire:click="openCloseRemainingModal" class="btn btn-outline-warning text-dark" title="Tutup sisa barang yang tidak akan dikirim pabrik">
                        <i class="bi bi-check2-square me-1"></i>Tutup Sisa PO
                    </button>
                    <button type="button" wire:click="openEditShippingModal" class="btn btn-outline-info">
                        <i class="bi bi-pencil-square me-1"></i>Edit Logistik
                    </button>
                @endcan

                @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
                    <a href="{{ route('retur-supplier.create', ['pembelian_id' => $pembelian->id]) }}" class="btn btn-outline-warning text-dark">
                        <i class="bi bi-arrow-return-left me-1"></i>Retur ke Supplier
                    </a>
                @endcan

                @can('cancel', $pembelian)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger">
                        <i class="bi bi-x-circle me-1"></i>Batalkan
                    </button>
                @endcan

                <a href="{{ route('pembelian.print.faktur', $pembelian->id) }}" target="_blank" class="btn btn-primary" title="Cetak Bukti Penerimaan Barang">
                    <i class="bi bi-printer me-1"></i>Cetak Bukti
                </a>
                <a href="{{ route('pembelian.print.po', $pembelian->id) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Surat Pesanan PO">
                    <i class="bi bi-file-earmark-text me-1"></i>Cetak PO
                </a>
            @else
                @can('update', $pembelian)
                    <button type="button" wire:click="openEditShippingModal" class="btn btn-outline-info">
                        <i class="bi bi-pencil-square me-1"></i>Edit Logistik
                    </button>
                @endcan

                @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
                    <a href="{{ route('retur-supplier.create', ['pembelian_id' => $pembelian->id]) }}" class="btn btn-outline-warning text-dark">
                        <i class="bi bi-arrow-return-left me-1"></i>Retur ke Supplier
                    </a>
                @endcan

                @can('cancel', $pembelian)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger">
                        <i class="bi bi-x-circle me-1"></i>Batalkan
                    </button>
                @endcan

                <a href="{{ route('pembelian.print.faktur', $pembelian->id) }}" target="_blank" class="btn btn-primary" title="Cetak Bukti Penerimaan Barang">
                    <i class="bi bi-printer me-1"></i>Cetak Bukti
                </a>
                <a href="{{ route('pembelian.print.po', $pembelian->id) }}" target="_blank" class="btn btn-outline-secondary" title="Cetak Surat Pesanan PO">
                    <i class="bi bi-file-earmark-text me-1"></i>Cetak PO
                </a>
            @endif
        </div>
    </div>

    <!-- Flash message -->
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-2 fs-5 align-middle"></i>
            <span>{{ session('message') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5 align-middle"></i>
            <span>{{ session('error') }}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Cancellation Banner if Cancelled -->
    @if ($pembelian->isCancelled())
        <div class="alert alert-danger border-danger-subtle shadow-sm mb-4 d-flex align-items-center">
            <i class="bi bi-x-octagon-fill fs-3 text-danger me-3"></i>
            <div>
                <h6 class="fw-bold mb-0 text-danger">Transaksi Pembelian Ini Telah Dibatalkan</h6>
                <small class="text-muted">{{ $pembelian->keterangan ?: 'Transaksi ini telah dibatalkan. Seluruh stok gudang dan kewajiban hutang telah disesuaikan.' }}</small>
            </div>
        </div>
    @endif

    <!-- Beli Lewat Fulfillment Link Banner -->
    @if ($pembelian->pemenuhanBeliLewat->isNotEmpty())
        <div class="alert alert-primary border-primary-subtle shadow-sm mb-4">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-truck fs-4 text-primary flex-shrink-0"></i>
                <div class="flex-grow-1 small">
                    <div class="fw-bold text-primary mb-1">
                        Pemenuhan Beli Lewat / Ambil Langsung Supplier ({{ $pembelian->pemenuhanBeliLewat->count() }} item)
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($pembelian->pemenuhanBeliLewat as $bl)
                            <div class="bg-white border rounded-2 px-2 py-1 d-inline-flex align-items-center gap-2">
                                @if ($bl->penjualan)
                                    <a href="{{ route('penjualan.show', $bl->penjualan->id) }}" class="fw-bold font-monospace text-decoration-none">
                                        {{ $bl->penjualan->no_penjualan }}
                                    </a>
                                    <span class="text-muted">({{ $bl->penjualan->pelanggan?->nama ?? 'Umum' }})</span>
                                @endif
                                <span>&bull;</span>
                                <span class="fw-semibold text-dark">{{ $bl->produk?->nama ?? '-' }}</span>
                                <span class="badge bg-primary-subtle text-primary">{{ $bl->getSupplierBreakdownText() }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Workflow Banner if Ordered -->
    @if ($pembelian->isOrdered())
        <div class="alert alert-warning border-warning-subtle shadow-sm mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center">
                <i class="bi bi-info-circle-fill fs-3 text-warning me-3"></i>
                <div>
                    <h6 class="fw-bold mb-0 text-dark">Status: Pesanan Pembelian (PO) - Menunggu Kedatangan Armada / Surat Jalan</h6>
                    <small class="text-muted">Stok gudang &amp; hutang supplier aktif baru akan tercatat sesuai barang yang benar-benar datang. Klik "Terima Barang" saat truk ekspedisi tiba (bisa diterima sebagian maupun penuh).</small>
                </div>
            </div>
            @can('update', $pembelian)
                <button wire:click="openReceiveModal" class="btn btn-sm btn-success fw-bold px-3">
                    <i class="bi bi-check-lg me-1"></i>Proses Penerimaan Fisik
                </button>
            @endcan
        </div>
    @elseif ($pembelian->isPartial())
        @php
            $receivedPct = $pembelian->persentaseDiterima();
        @endphp
        <div class="alert alert-info border-info-subtle shadow-sm mb-4">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div class="d-flex align-items-center">
                    <i class="bi bi-truck-flatbed fs-3 text-info me-3"></i>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark">
                            Status: Diterima Sebagian ({{ $receivedPct }}% Masuk Gudang)
                        </h6>
                        <small class="text-muted">
                            Masih ada sisa barang yang belum datang dari supplier. Tagihan hutang aktif saat ini hanya dihitung berdasarkan barang yang sudah diterima di gudang.
                        </small>
                    </div>
                </div>
                @can('update', $pembelian)
                    <div class="d-flex gap-2 flex-wrap">
                        <button wire:click="openReceiveModal" class="btn btn-sm btn-success fw-bold px-3">
                            <i class="bi bi-box-arrow-in-down me-1"></i>Terima Sisa Barang
                        </button>
                        <button type="button" wire:click="openCloseRemainingModal" class="btn btn-sm btn-outline-warning text-dark fw-semibold px-3">
                            <i class="bi bi-check2-square me-1"></i>Tutup Sisa PO
                        </button>
                    </div>
                @endcan
            </div>
            <div class="progress" style="height: 8px;">
                <div class="progress-bar bg-info fw-bold" role="progressbar" style="width: {{ $receivedPct }}%;" aria-valuenow="{{ $receivedPct }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    @endif

    <!-- Supplier HPP Increase Notification Banner -->
    @if (($hppIncreaseCount ?? 0) > 0)
        <div class="alert border-0 shadow-sm mb-4 d-flex flex-column flex-md-row align-items-start align-items-md-center justify-content-between gap-3 rounded-3"
             style="background-color: #fffbeb; border-left: 4px solid #d97706 !important;">
            <div class="d-flex align-items-start gap-3">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 mt-1"
                     style="width: 38px; height: 38px; background-color: #fef3c7; color: #b45309;">
                    <i class="bi bi-graph-up-arrow fs-5"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-1 text-dark">
                        Kenaikan Harga Beli (HPP) dari Supplier Terdeteksi ({{ $hppIncreaseCount }} Produk)
                    </h6>
                    <small class="text-muted">
                        Harga modal beli pada {{ $hppIncreaseCount }} produk di faktur ini naik dibandingkan HPP sebelumnya. Apakah Anda ingin menyesuaikan harga jualnya sekarang?
                    </small>
                </div>
            </div>
            <a
                href="{{ route('master.riwayat-harga.index', ['search' => $pembelian->no_pembelian, 'onlyNeedReview' => 1]) }}"
                class="btn btn-sm btn-warning text-dark fw-bold px-3 flex-shrink-0 d-inline-flex align-items-center gap-2"
            >
                <i class="bi bi-sliders"></i>
                <span>Sesuaikan Harga Jual</span>
            </a>
        </div>
    @endif

    <!-- Summary Info Cards -->
    <div class="row g-4 mb-4">
        <!-- Supplier Information -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex align-items-center mb-3">
                            <div class="p-2 bg-primary-subtle text-primary rounded me-3">
                                <i class="bi bi-buildings fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Informasi Supplier</span>
                                <h6 class="fw-bold mb-0">{{ $pembelian->supplier->nama_supplier ?? '-' }}</h6>
                            </div>
                        </div>
                        <ul class="list-unstyled mb-0 small text-muted">
                            <li class="mb-1"><i class="bi bi-telephone me-2"></i>{{ $pembelian->supplier->kontak ?? 'Tidak ada kontak' }}</li>
                            @if ($pembelian->supplier?->alamat)
                                <li class="mb-1"><i class="bi bi-geo-alt me-2"></i>{{ $pembelian->supplier->alamat }}</li>
                            @endif
                        </ul>
                    </div>

                    @if ($pembelian->supplier?->no_rekening)
                        <div
                            class="mt-3 pt-2 border-top"
                            x-data="{
                                copied: false,
                                copyRek(rek) {
                                    if (!rek) return;
                                    navigator.clipboard?.writeText(rek).then(() => {
                                        this.copied = true;
                                        setTimeout(() => { this.copied = false; }, 1800);
                                    }).catch(() => {});
                                }
                            }"
                        >
                            <div class="bg-light rounded-2 border px-2 py-2 d-flex align-items-center justify-content-between gap-2">
                                <div class="min-w-0 small">
                                    <div class="text-muted" style="font-size: 0.7rem;">
                                        <i class="bi bi-bank me-1 text-primary"></i>{{ $pembelian->supplier->nama_bank ?: 'Rekening Bank' }}
                                    </div>
                                    <div class="fw-bold font-monospace text-dark text-truncate">
                                        {{ $pembelian->supplier->no_rekening }}
                                    </div>
                                    @if ($pembelian->supplier->atas_nama_rekening)
                                        <div class="text-muted text-truncate" style="font-size: 0.7rem;">
                                            a.n. {{ $pembelian->supplier->atas_nama_rekening }}
                                        </div>
                                    @endif
                                </div>
                                <button
                                    type="button"
                                    @click="copyRek({{ \Illuminate\Support\Js::from($pembelian->supplier->no_rekening) }})"
                                    class="btn btn-sm flex-shrink-0"
                                    :class="copied ? 'btn-success' : 'btn-outline-primary'"
                                    style="font-size: 0.72rem;"
                                    title="Salin nomor rekening supplier"
                                >
                                    <i class="bi" :class="copied ? 'bi-check2' : 'bi-clipboard'"></i>
                                    <span class="ms-1" x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Logistics & Documents Information -->
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="d-flex align-items-center">
                            <div class="p-2 bg-info-subtle text-info rounded me-3">
                                <i class="bi bi-truck fs-4"></i>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Dokumen & Logistik</span>
                                <h6 class="fw-bold mb-0">Tanggal PO: {{ $pembelian->tanggal->format('d/m/Y') }}</h6>
                            </div>
                        </div>
                        @can('update', $pembelian)
                            @if (!$pembelian->isCancelled())
                                <button type="button" wire:click="openEditShippingModal" class="btn btn-outline-info btn-sm py-1 px-2" title="Edit Dokumen Logistik">
                                    <i class="bi bi-pencil-square me-1"></i>Edit
                                </button>
                            @endif
                        @endcan
                    </div>
                    <ul class="list-unstyled mb-0 small">
                        <li class="mb-1 d-flex justify-content-between">
                            <span class="text-muted">No. Faktur Supplier:</span>
                            <span class="fw-bold font-monospace">{{ $pembelian->no_faktur_supplier ?: '-' }}</span>
                        </li>
                        <li class="mb-1 d-flex justify-content-between">
                            <span class="text-muted">No. Surat Jalan:</span>
                            <span class="fw-bold font-monospace">{{ $pembelian->no_surat_jalan ?: '-' }}</span>
                        </li>
                        <li class="mb-1 d-flex justify-content-between">
                            <span class="text-muted">No. Polisi / Plat Truk:</span>
                            <span class="fw-bold font-monospace">{{ $pembelian->no_polisi ?: '-' }}</span>
                        </li>
                        <li class="mb-1 d-flex justify-content-between">
                            <span class="text-muted">No. Kontainer:</span>
                            <span class="font-monospace">{{ $pembelian->no_kontainer ?: '-' }}</span>
                        </li>
                        @if ($pembelian->tanggal_diterima)
                            <li class="mb-1 d-flex justify-content-between">
                                <span class="text-muted">Diterima Pada:</span>
                                <span class="fw-semibold text-success">{{ $pembelian->tanggal_diterima->format('d/m/Y') }} ({{ $pembelian->penerima->name ?? 'Gudang' }})</span>
                            </li>
                        @endif
                        @if ($pembelian->keterangan)
                            <li class="mt-2 pt-1 border-top small text-muted fst-italic">
                                Catatan: {{ $pembelian->keterangan }}
                            </li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>

        <!-- Financial & Debt Summary -->
        @php
            $totalVal = (float) $pembelian->total;
            $tagihanAktif = $pembelian->tagihanAktif();
            $estimasiBelumDatang = $pembelian->estimasiSisaBelumDatang();
            $paidVal = (float) $pembelian->nominal_bayar;
            $progressBase = $pembelian->isPartial() ? $tagihanAktif : $totalVal;
            $paidPct = $progressBase > 0 ? min(100, max(0, (int) round(($paidVal / $progressBase) * 100))) : 0;
            $dueDiffDays = ($pembelian->tanggal_jatuh_tempo && !$pembelian->isLunas() && !$pembelian->isCancelled() && (float) $pembelian->sisa_hutang > 0)
                ? (int) now()->startOfDay()->diffInDays($pembelian->tanggal_jatuh_tempo->copy()->startOfDay(), false)
                : null;
            $cardBgClass = match (true) {
                $pembelian->isCancelled() => 'bg-secondary text-white',
                (float) $pembelian->sisa_hutang > 0 => 'bg-danger text-white',
                $pembelian->isOrdered() => 'bg-warning text-dark',
                $pembelian->isLunas() => 'bg-primary text-white',
                default => 'bg-info text-dark',
            };
        @endphp
        <div class="col-md-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100 {{ $cardBgClass }}">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="text-uppercase small fw-semibold opacity-75">
                                {{ $pembelian->isOrdered() ? 'Estimasi Nilai PO' : 'Ringkasan Pembayaran' }}
                            </span>
                            <span class="badge {{ $pembelian->status_pembayaran?->badgeClass() ?? 'bg-light text-dark' }}">
                                {{ $pembelian->status_pembayaran?->label() }}
                            </span>
                        </div>
                        <h4 class="fw-bold mb-1 font-monospace">
                            @can('view_purchase_prices')
                                Rp {{ number_format($totalVal, 2, ',', '.') }}
                            @else
                                Rp ***
                            @endcan
                        </h4>
                        @can('view_purchase_prices')
                            @if ($pembelian->isPartial())
                                <div class="small mt-2 pt-2 border-top border-white border-opacity-25">
                                    <div class="d-flex justify-content-between">
                                        <span class="opacity-75">Barang Masuk (Tagihan Aktif):</span>
                                        <strong class="font-monospace">Rp {{ number_format($tagihanAktif, 2, ',', '.') }}</strong>
                                    </div>
                                    <div class="d-flex justify-content-between opacity-75">
                                        <span>Estimasi Belum Datang:</span>
                                        <span class="font-monospace">Rp {{ number_format($estimasiBelumDatang, 2, ',', '.') }}</span>
                                    </div>
                                </div>
                            @elseif ($pembelian->isOrdered())
                                <div class="small mt-2 pt-2 border-top border-dark border-opacity-25">
                                    <i class="bi bi-hourglass-split me-1"></i>Barang belum diterima di gudang. Hutang aktif baru tercatat saat barang masuk.
                                </div>
                            @endif

                            @if ($progressBase > 0 && !$pembelian->isCancelled() && !$pembelian->isOrdered())
                                <div class="mt-2 mb-2">
                                    <div class="d-flex justify-content-between small opacity-75 mb-1" style="font-size: 0.72rem;">
                                        <span>{{ $pembelian->isPartial() ? 'Pelunasan Barang Masuk' : 'Progress Pelunasan' }}</span>
                                        <span class="fw-bold">{{ $paidPct }}%</span>
                                    </div>
                                    <div class="progress" style="height: 6px; background-color: rgba(255,255,255,0.28);">
                                        <div
                                            class="progress-bar {{ (float) $pembelian->sisa_hutang > 0 ? 'bg-light' : ($pembelian->isLunas() ? 'bg-white' : 'bg-dark') }}"
                                            role="progressbar"
                                            style="width: {{ $paidPct }}%;"
                                            aria-valuenow="{{ $paidPct }}"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                        ></div>
                                    </div>
                                </div>
                            @endif

                            <div class="small mt-2">
                                <div class="d-flex justify-content-between opacity-75">
                                    <span>{{ $pembelian->isOrdered() ? 'DP / Dibayar Awal:' : 'Dibayar:' }}</span>
                                    <strong class="font-monospace">Rp {{ number_format($paidVal, 2, ',', '.') }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mt-1">
                                    <span class="opacity-75">Sisa Hutang Aktif:</span>
                                    <strong class="fs-6 font-monospace">Rp {{ number_format((float) $pembelian->sisa_hutang, 2, ',', '.') }}</strong>
                                </div>
                                @if ($pembelian->tanggal_jatuh_tempo && !$pembelian->isLunas() && !$pembelian->isCancelled())
                                    <div class="mt-2 pt-2 border-top border-white border-opacity-25 d-flex justify-content-between align-items-center flex-wrap gap-1">
                                        <span class="opacity-75">
                                            <i class="bi bi-clock me-1"></i>Jatuh Tempo: <strong>{{ $pembelian->tanggal_jatuh_tempo->format('d/m/Y') }}</strong>
                                        </span>
                                        @if ($dueDiffDays !== null && $dueDiffDays < 0)
                                            <span class="badge bg-dark text-warning border border-warning fw-bold" style="font-size: 0.7rem;">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Telat {{ abs($dueDiffDays) }} Hari!
                                            </span>
                                        @elseif ($dueDiffDays === 0)
                                            <span class="badge bg-dark text-warning fw-bold" style="font-size: 0.7rem;">
                                                Jatuh Tempo Hari Ini!
                                            </span>
                                        @elseif ($dueDiffDays !== null && $dueDiffDays <= 3)
                                            <span class="badge bg-light text-danger fw-bold" style="font-size: 0.7rem;">
                                                H-{{ $dueDiffDays }} Jatuh Tempo
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endcan
                    </div>
                    @can('view_purchase_prices')
                        @if ((float) $pembelian->sisa_hutang > 0 && !$pembelian->isCancelled() && !$pembelian->isOrdered())
                            <div class="mt-3 pt-2 border-top border-white border-opacity-25">
                                @can('update', $pembelian)
                                    <button wire:click="openPaymentModal" class="btn btn-sm btn-light w-100 fw-bold shadow-sm">
                                        <i class="bi bi-cash-coin me-1"></i>Catat Pembayaran Hutang
                                    </button>
                                @endcan
                            </div>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items Table -->
    @php
        $showReceiveProgress = $pembelian->isPartial() || $pembelian->isOrdered() || $pembelian->penerimaan->count() > 1;
    @endphp
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="card-title fw-bold mb-0 text-primary">
                <i class="bi bi-list-check me-1"></i> Rincian Barang & Distribusi Gudang ({{ $pembelian->details->count() }} Line Item)
            </h6>
            @if ($pembelian->isOrdered())
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                    <i class="bi bi-hourglass-split me-1"></i>Status Item: Dipesan (Belum Masuk)
                </span>
            @elseif ($pembelian->isPartial())
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                    <i class="bi bi-truck-flatbed me-1"></i>Status Item: Diterima Sebagian ({{ $pembelian->persentaseDiterima() }}%)
                </span>
            @elseif ($pembelian->isCancelled())
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                    <i class="bi bi-x-circle me-1"></i>Status Item: Dibatalkan
                </span>
            @else
                <span class="badge bg-success-subtle text-success border border-success-subtle">
                    <i class="bi bi-check2-circle me-1"></i>Status Item: Masuk Gudang Penuh
                </span>
            @endif
        </div>
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                <div class="list-group list-group-flush">
                    @foreach ($pembelian->details as $index => $detail)
                        @php
                            $konv = $detail->produk?->getKonversiFisik((float) $detail->jumlah);
                            $sisaItem = $detail->sisaBelumDiterima();
                        @endphp
                        <div class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <div class="d-flex align-items-start gap-2 min-w-0">
                                    @if ($detail->produk?->foto_url)
                                        <img src="{{ $detail->produk->foto_url }}" alt="{{ $detail->produk->nama }}"
                                             class="rounded border object-fit-cover flex-shrink-0 mt-1"
                                             style="width: 38px; height: 38px; cursor: pointer;"
                                             loading="lazy"
                                             title="Klik untuk memperbesar foto"
                                             @click.stop="$dispatch('open-image-lightbox', {
                                                 url: {{ \Illuminate\Support\Js::from($detail->produk->foto_url) }},
                                                 nama: {{ \Illuminate\Support\Js::from($detail->produk->nama) }},
                                                 kode: {{ \Illuminate\Support\Js::from($detail->produk->kode_katalog) }},
                                                 kategori: {{ \Illuminate\Support\Js::from($detail->produk->kategori?->nama_kategori) }},
                                                 ukuran: {{ \Illuminate\Support\Js::from($detail->produk->ukuran) }},
                                                 harga: {{ \Illuminate\Support\Js::from(auth()->user()->can('view_purchase_prices') ? 'Rp ' . number_format((float) $detail->harga_beli_satuan, 0, ',', '.') : null) }},
                                                 satuan: {{ \Illuminate\Support\Js::from($detail->produk->satuan?->label()) }},
                                                 detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $detail->produk->id)) }}
                                             })">
                                    @endif
                                    <div class="min-w-0">
                                        <span class="text-muted small">#{{ $index + 1 }}</span>
                                        <div class="fw-bold text-dark">{{ $detail->produk->nama ?? '-' }}</div>
                                        <small class="text-muted font-monospace">{{ $detail->produk->kode_katalog ?? 'Tanpa SKU' }}</small>
                                    </div>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle flex-shrink-0">
                                    <i class="bi bi-building me-1"></i>{{ $detail->gudang->nama_gudang ?? '-' }}
                                </span>
                            </div>

                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span class="badge bg-light text-dark border">
                                    {{ $detail->produk->kategori->nama_kategori ?? '-' }}
                                </span>
                                @if ($detail->produk?->merek)
                                    <span class="badge bg-secondary-subtle text-secondary border">
                                        {{ $detail->produk->merek->nama_merek }}
                                    </span>
                                @endif
                                @if ($detail->qty_lembar && $detail->panjang_meter)
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">
                                        {{ (int) $detail->qty_lembar }} lbr &times; {{ (float) $detail->panjang_meter }} m
                                    </span>
                                @endif
                                @if ($konv && $konv['has_conversion'])
                                    <span class="badge bg-secondary-subtle text-secondary border font-monospace">
                                        {{ $konv['badge_text'] }}
                                    </span>
                                @endif
                            </div>

                            <div class="bg-light rounded-2 p-2 border d-flex justify-content-between align-items-center">
                                <div>
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Kuantitas & Harga Satuan</span>
                                    <span class="fw-bold text-dark">
                                        {{ number_format((float) $detail->jumlah, 2, ',', '.') }} {{ $detail->produk->satuan->label() ?? '' }}
                                    </span>
                                    @if ($showReceiveProgress)
                                        <div class="mt-1">
                                            @if ($detail->isFullyReceived())
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                                    <i class="bi bi-check-circle me-1"></i>Masuk Penuh
                                                </span>
                                            @elseif ((float) $detail->jumlah_diterima > 0)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">
                                                    Masuk {{ number_format((float) $detail->jumlah_diterima, 2, ',', '.') }} &bull; Sisa {{ number_format($sisaItem, 2, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                                    Belum Datang (Sisa {{ number_format($sisaItem, 2, ',', '.') }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                    @can('view_purchase_prices')
                                        <small class="text-muted d-block font-monospace mt-1" style="font-size: 0.72rem;">
                                            @ Rp {{ number_format((float) $detail->harga_beli_satuan, 0, ',', '.') }}
                                        </small>
                                    @endcan
                                </div>
                                <div class="text-end">
                                    <span class="text-muted d-block" style="font-size: 0.7rem;">Subtotal</span>
                                    @can('view_purchase_prices')
                                        <span class="fw-bold text-primary font-monospace">
                                            Rp {{ number_format((float) $detail->subtotal, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark">Grand Total Pembelian:</span>
                    <span class="fw-bold fs-6 text-primary font-monospace">
                        @can('view_purchase_prices')
                            Rp {{ number_format((float) $pembelian->total, 2, ',', '.') }}
                        @else
                            Rp ***
                        @endcan
                    </span>
                </div>
            </div>

            <!-- Desktop & Tablet Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4" style="width: 45px;">#</th>
                            <th>Produk & SKU</th>
                            <th>Kategori & Merek</th>
                            <th>Gudang Tujuan</th>
                            <th class="text-end">Rincian Fisik / Kemasan</th>
                            <th class="text-end">{{ $showReceiveProgress ? 'Dipesan / Masuk' : 'Total Kuantitas' }}</th>
                            <th class="text-end">Harga Beli Satuan</th>
                            <th class="text-end pe-4">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pembelian->details as $index => $detail)
                            @php
                                $sisaItem = $detail->sisaBelumDiterima();
                            @endphp
                            <tr>
                                <td class="ps-4 text-muted">{{ $index + 1 }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($detail->produk?->foto_url)
                                            <img src="{{ $detail->produk->foto_url }}" alt="{{ $detail->produk->nama }}"
                                                 class="rounded border object-fit-cover flex-shrink-0"
                                                 style="width: 36px; height: 36px; cursor: pointer;"
                                                 loading="lazy"
                                                 title="Klik untuk memperbesar foto"
                                                 @click.stop="$dispatch('open-image-lightbox', {
                                                     url: {{ \Illuminate\Support\Js::from($detail->produk->foto_url) }},
                                                     nama: {{ \Illuminate\Support\Js::from($detail->produk->nama) }},
                                                     kode: {{ \Illuminate\Support\Js::from($detail->produk->kode_katalog) }},
                                                     kategori: {{ \Illuminate\Support\Js::from($detail->produk->kategori?->nama_kategori) }},
                                                     ukuran: {{ \Illuminate\Support\Js::from($detail->produk->ukuran) }},
                                                     harga: {{ \Illuminate\Support\Js::from(auth()->user()->can('view_purchase_prices') ? 'Rp ' . number_format((float) $detail->harga_beli_satuan, 0, ',', '.') : null) }},
                                                     satuan: {{ \Illuminate\Support\Js::from($detail->produk->satuan?->label()) }},
                                                     detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $detail->produk->id)) }}
                                                 })">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark">{{ $detail->produk->nama ?? '-' }}</div>
                                            <small class="text-muted font-monospace">{{ $detail->produk->kode_katalog ?? 'Tanpa SKU' }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border me-1">
                                        {{ $detail->produk->kategori->nama_kategori ?? '-' }}
                                    </span>
                                    <small class="text-muted">{{ $detail->produk->merek->nama_merek ?? '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi bi-building me-1"></i>{{ $detail->gudang->nama_gudang ?? '-' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    @php
                                        $konv = $detail->produk?->getKonversiFisik((float) $detail->jumlah);
                                    @endphp
                                    @if ($detail->qty_lembar && $detail->panjang_meter)
                                        <div>
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">
                                                {{ (int) $detail->qty_lembar }} lbr &times; {{ (float) $detail->panjang_meter }} m
                                            </span>
                                        </div>
                                        @if ($konv && !empty($konv['jumlah_kemasan_utuh']))
                                            <small class="text-muted d-block mt-1 font-monospace" style="font-size: 0.72rem;">
                                                {{ $konv['badge_text'] }}
                                            </small>
                                        @endif
                                    @elseif ($konv && $konv['has_conversion'])
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle font-monospace">
                                            {{ $konv['badge_text'] }}
                                        </span>
                                    @else
                                        <span class="text-muted small">-</span>
                                    @endif
                                </td>
                                <td class="text-end fw-bold">
                                    <div>
                                        {{ number_format((float) $detail->jumlah, 2, ',', '.') }}
                                        <span class="text-muted fw-normal small">{{ $detail->produk->satuan->label() ?? '' }}</span>
                                    </div>
                                    @if ($showReceiveProgress)
                                        <div class="mt-1">
                                            @if ($detail->isFullyReceived())
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">
                                                    <i class="bi bi-check-circle me-1"></i>Masuk Penuh
                                                </span>
                                            @elseif ((float) $detail->jumlah_diterima > 0)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">
                                                    Masuk {{ number_format((float) $detail->jumlah_diterima, 2, ',', '.') }} &bull; Sisa {{ number_format($sisaItem, 2, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;">
                                                    Belum Datang (Sisa {{ number_format($sisaItem, 2, ',', '.') }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @can('view_purchase_prices')
                                        <span class="fw-semibold">Rp {{ number_format((float) $detail->harga_beli_satuan, 2, ',', '.') }}</span>
                                        @if ($detail->diskon_satuan > 0)
                                            <div class="small text-danger" style="font-size: 0.72rem;">
                                                Bruto: Rp {{ number_format((float) $detail->harga_bruto, 0, ',', '.') }} (Disc: -{{ number_format((float) $detail->diskon_satuan, 0, ',', '.') }})
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </td>
                                <td class="text-end pe-4 fw-bold">
                                    @can('view_purchase_prices')
                                        <span>Rp {{ number_format((float) $detail->subtotal, 2, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted fst-italic">Rp ***</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="7" class="text-end fw-bold fs-6">Grand Total Pembelian:</td>
                            <td class="text-end pe-4 fw-bold fs-6 text-primary">
                                @can('view_purchase_prices')
                                    Rp {{ number_format((float) $pembelian->total, 2, ',', '.') }}
                                @else
                                    Rp ***
                                @endcan
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Riwayat Penerimaan Barang / Kedatangan Truk -->
    @if ($pembelian->penerimaan->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="card-title fw-bold mb-0 text-info-emphasis">
                    <i class="bi bi-truck me-1"></i> Riwayat Penerimaan Barang / Kedatangan Armada ({{ $pembelian->penerimaan->count() }} Kali Kirim)
                </h6>
                @can('view_purchase_prices')
                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">
                        Total Nilai Masuk: Rp {{ number_format($pembelian->tagihanAktif(), 2, ',', '.') }}
                    </span>
                @endcan
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    @foreach ($pembelian->penerimaan as $rIdx => $trm)
                        <div class="list-group-item p-3">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                            Kedatangan #{{ $rIdx + 1 }}
                                        </span>
                                        <span class="fw-bold font-monospace text-dark">{{ $trm->no_penerimaan }}</span>
                                        <span class="small text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>{{ $trm->tanggal_diterima->format('d/m/Y') }}
                                            &bull; {{ $trm->penerima->name ?? 'Gudang' }}
                                        </span>
                                    </div>
                                    @if ($trm->no_surat_jalan || $trm->no_faktur_supplier || $trm->no_polisi)
                                        <div class="d-flex flex-wrap gap-1 mt-1">
                                            @if ($trm->no_surat_jalan)
                                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.72rem;">
                                                    <i class="bi bi-file-earmark-check text-primary me-1"></i>SJ: {{ $trm->no_surat_jalan }}
                                                </span>
                                            @endif
                                            @if ($trm->no_faktur_supplier)
                                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.72rem;">
                                                    <i class="bi bi-receipt text-secondary me-1"></i>Faktur: {{ $trm->no_faktur_supplier }}
                                                </span>
                                            @endif
                                            @if ($trm->no_polisi)
                                                <span class="badge bg-secondary-subtle text-secondary font-monospace" style="font-size: 0.72rem;">
                                                    <i class="bi bi-truck me-1"></i>{{ $trm->no_polisi }}
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                @can('view_purchase_prices')
                                    <div class="text-end">
                                        <span class="text-muted d-block" style="font-size: 0.7rem;">Nilai Barang Masuk</span>
                                        <span class="fw-bold text-success font-monospace">
                                            Rp {{ number_format((float) $trm->nilai_diterima, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endcan
                            </div>

                            <div class="bg-light rounded-2 border p-2 small">
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($trm->details as $trmDetail)
                                        <span class="badge bg-white text-dark border fw-normal py-1 px-2">
                                            <strong>{{ $trmDetail->produk->nama ?? 'Produk #' . $trmDetail->produk_id }}</strong>:
                                            <span class="text-success fw-bold font-monospace">+{{ number_format((float) $trmDetail->jumlah_diterima, 2, ',', '.') }}</span>
                                            {{ $trmDetail->produk?->satuan?->label() ?? '' }}
                                            <span class="text-muted">({{ $trmDetail->gudang->nama_gudang ?? '-' }})</span>
                                        </span>
                                    @endforeach
                                </div>
                                @if ($trm->catatan)
                                    <div class="text-muted fst-italic mt-1 pt-1 border-top" style="font-size: 0.76rem;">
                                        <i class="bi bi-chat-left-text me-1"></i>{{ $trm->catatan }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Payment History Table -->
    @can('view_purchase_prices')
        @if ($pembelian->pembayaran->count() > 0)
            @php
                $canDeletePayment = auth()->user()->can('cancel', $pembelian) && !$pembelian->isCancelled();
                $formatMetode = function (?string $metode): string {
                    return match (strtolower((string) $metode)) {
                        'cash', 'tunai' => 'TUNAI',
                        'transfer' => 'TRANSFER',
                        'giro' => 'GIRO / CEK',
                        default => strtoupper((string) ($metode ?: 'LAINNYA')),
                    };
                };
            @endphp
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="card-title fw-bold mb-0 text-success">
                        <i class="bi bi-wallet2 me-1"></i> Riwayat Pembayaran / Angsuran ke Supplier ({{ $pembelian->pembayaran->count() }})
                    </h6>
                    <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">
                        Total Dicatat: Rp {{ number_format((float) $pembelian->nominal_bayar, 2, ',', '.') }}
                    </span>
                </div>
                <div class="card-body p-0">
                    <!-- Mobile Card View (< 768px) -->
                    <div class="d-md-none">
                        <div class="list-group list-group-flush">
                            @foreach ($pembelian->pembayaran as $pIndex => $bayar)
                                <div class="list-group-item p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <div class="min-w-0">
                                            <span class="fw-bold font-monospace text-primary small">{{ $bayar->no_pembayaran ?: '#' . ($pIndex + 1) }}</span>
                                            <div class="small text-muted">
                                                <i class="bi bi-calendar3 me-1"></i>{{ $bayar->tanggal_bayar->format('d/m/Y') }}
                                                &bull; {{ $bayar->user->name ?? 'Sistem' }}
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <div class="fw-bold text-success font-monospace">
                                                Rp {{ number_format((float) $bayar->nominal, 0, ',', '.') }}
                                            </div>
                                            <span class="badge bg-light text-dark border" style="font-size: 0.68rem;">
                                                {{ $formatMetode($bayar->metode_pembayaran) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
                                        <small class="text-muted text-truncate">{{ $bayar->keterangan ?: '-' }}</small>
                                        @if ($canDeletePayment)
                                            <button
                                                type="button"
                                                wire:click="openDeletePaymentModal({{ $bayar->id }})"
                                                class="btn btn-outline-danger btn-sm py-0 px-2 flex-shrink-0"
                                                style="font-size: 0.72rem;"
                                                title="Hapus baris pembayaran ini"
                                            >
                                                <i class="bi bi-trash me-1"></i>Hapus
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Desktop & Tablet Table View (>= 768px) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="width: 42px;">#</th>
                                    <th>No. Bukti &amp; Tanggal</th>
                                    <th>Metode</th>
                                    <th>Keterangan / Catatan</th>
                                    <th>Dicatat Oleh</th>
                                    <th class="text-end {{ $canDeletePayment ? '' : 'pe-4' }}">Nominal</th>
                                    @if ($canDeletePayment)
                                        <th class="text-end pe-4" style="width: 72px;">Aksi</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pembelian->pembayaran as $pIndex => $bayar)
                                    <tr>
                                        <td class="ps-4 text-muted small">{{ $pIndex + 1 }}</td>
                                        <td>
                                            <div class="fw-semibold font-monospace text-primary small">{{ $bayar->no_pembayaran ?: '-' }}</div>
                                            <div class="small text-muted">{{ $bayar->tanggal_bayar->format('d/m/Y') }}</div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border text-uppercase">
                                                {{ $formatMetode($bayar->metode_pembayaran) }}
                                            </span>
                                        </td>
                                        <td>{{ $bayar->keterangan ?: '-' }}</td>
                                        <td class="small text-muted">{{ $bayar->user->name ?? 'Sistem' }}</td>
                                        <td class="text-end {{ $canDeletePayment ? '' : 'pe-4' }} fw-bold text-success font-monospace text-nowrap">
                                            Rp {{ number_format((float) $bayar->nominal, 2, ',', '.') }}
                                        </td>
                                        @if ($canDeletePayment)
                                            <td class="text-end pe-4">
                                                <button
                                                    type="button"
                                                    wire:click="openDeletePaymentModal({{ $bayar->id }})"
                                                    class="btn btn-sm btn-outline-danger py-0 px-2"
                                                    title="Hapus / batalkan pembayaran ini (koreksi salah input)"
                                                >
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    @endcan

    <!-- Receive Goods Modal (Supports Partial Receiving & Cross-PO Backorders) -->
    @if ($showReceiveModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <form wire:submit.prevent="processReceive" class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-success text-white py-3">
                        <div>
                            <h5 class="modal-title fw-bold mb-0">
                                <i class="bi bi-box-arrow-in-down me-2"></i>Verifikasi &amp; Penerimaan Barang Masuk
                            </h5>
                            <small class="text-white-50">
                                PO {{ $pembelian->no_pembelian }} &bull; {{ $pembelian->supplier->nama_supplier ?? '-' }}
                            </small>
                        </div>
                        <button type="button" wire:click="closeReceiveModal" class="btn-close btn-close-white"></button>
                    </div>
                    <div class="modal-body p-3 p-md-4">
                        @error('receive_items_error')
                            <div class="alert alert-danger py-2 small mb-3">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $message }}
                            </div>
                        @enderror

                        <!-- Auto-Detected Cross-PO Backorders from the SAME Supplier (Shown Prominent at Top!) -->
                        @if (!empty($backorderPos))
                            <div class="border border-warning rounded-3 overflow-hidden bg-warning-subtle bg-opacity-25 mb-3">
                                <div class="bg-warning-subtle px-3 py-2 border-bottom border-warning d-flex align-items-center gap-2">
                                    <i class="bi bi-exclamation-triangle-fill text-warning-emphasis fs-5 flex-shrink-0"></i>
                                    <div>
                                        <div class="fw-bold small text-dark">
                                            Masih Ada Sisa Barang Belum Datang dari PO Lama ({{ $pembelian->supplier->nama_supplier }})
                                        </div>
                                        <div class="text-muted" style="font-size: 0.73rem;">
                                            Jika armada hari ini juga membawa barang susulan dari PO lama di bawah ini, centang atau isi jumlahnya agar langsung masuk stok dengan Surat Jalan yang sama.
                                        </div>
                                    </div>
                                </div>

                                <div class="p-2 d-flex flex-column gap-2">
                                    @foreach ($backorderPos as $boPoId => $boPo)
                                        <div class="bg-white border rounded-2 overflow-hidden" wire:key="backorder-po-{{ $boPoId }}">
                                            <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div class="small">
                                                    <span class="fw-bold font-monospace text-primary">{{ $boPo['no_pembelian'] }}</span>
                                                    <span class="text-muted ms-1">&bull; Tgl {{ $boPo['tanggal'] }}</span>
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1" style="font-size: 0.66rem;">
                                                        {{ $boPo['status_label'] }}
                                                    </span>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" wire:click="fillBackorderPo({{ $boPoId }})" class="btn btn-outline-success py-0 px-2" style="font-size: 0.7rem;">
                                                        <i class="bi bi-plus-circle me-1"></i>Ikut Terima Semua
                                                    </button>
                                                    <button type="button" wire:click="clearBackorderPo({{ $boPoId }})" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.7rem;">
                                                        Batal
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="table-responsive">
                                                <table class="table table-sm align-middle mb-0 small">
                                                    <tbody>
                                                        @foreach ($boPo['items'] as $boDetailId => $boItem)
                                                            @php
                                                                $boActive = (float) ($boItem['qty_now'] ?: 0) > 0;
                                                            @endphp
                                                            <tr class="{{ $boActive ? 'table-success' : '' }}" wire:key="backorder-item-{{ $boPoId }}-{{ $boDetailId }}">
                                                                <td class="ps-3" style="width: 34px;">
                                                                    <input
                                                                        type="checkbox"
                                                                        class="form-check-input"
                                                                        {{ $boActive ? 'checked' : '' }}
                                                                        wire:click="toggleBackorderItem({{ $boPoId }}, {{ $boDetailId }})"
                                                                    >
                                                                </td>
                                                                <td>
                                                                    <div class="fw-semibold text-dark">{{ $boItem['produk_nama'] }}</div>
                                                                    <div class="text-muted" style="font-size: 0.7rem;">
                                                                        {{ $boItem['gudang_nama'] }} &bull; Sisa belum datang:
                                                                        <strong class="text-warning-emphasis">{{ number_format((float) $boItem['sisa'], 2, ',', '.') }} {{ $boItem['satuan'] }}</strong>
                                                                    </div>
                                                                </td>
                                                                <td class="pe-3" style="width: 140px;">
                                                                    <input
                                                                        type="number"
                                                                        step="any"
                                                                        min="0"
                                                                        max="{{ $boItem['sisa'] }}"
                                                                        wire:model="backorderPos.{{ $boPoId }}.items.{{ $boDetailId }}.qty_now"
                                                                        class="form-control form-control-sm text-end fw-bold font-monospace no-spinner"
                                                                        placeholder="0"
                                                                    >
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Logistics Inputs -->
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">Tgl Diterima <span class="text-danger">*</span></label>
                                <input type="date" wire:model="receive_tanggal_diterima" class="form-control form-control-sm @error('receive_tanggal_diterima') is-invalid @enderror" required>
                                @error('receive_tanggal_diterima') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">No. Surat Jalan (SJ)</label>
                                <input type="text" wire:model="receive_no_surat_jalan" class="form-control form-control-sm font-monospace @error('receive_no_surat_jalan') is-invalid @enderror" placeholder="SJ-...">
                                @error('receive_no_surat_jalan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">No. Faktur Supplier</label>
                                <input type="text" wire:model="receive_no_faktur_supplier" class="form-control form-control-sm font-monospace @error('receive_no_faktur_supplier') is-invalid @enderror" placeholder="INV-...">
                                @error('receive_no_faktur_supplier') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold mb-1">No. Plat Truk</label>
                                <input type="text" wire:model="receive_no_polisi" class="form-control form-control-sm font-monospace text-uppercase @error('receive_no_polisi') is-invalid @enderror" placeholder="B 9812 UIK">
                                @error('receive_no_polisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <input type="text" wire:model="receive_catatan" class="form-control form-control-sm" placeholder="Catatan kedatangan armada (opsional, misal: Kiriman tahap 1, kurang 1 item menyusul)">
                            </div>
                        </div>

                        <!-- Section 1: Items from THIS PO -->
                        <div class="border rounded-3 overflow-hidden">
                            <div class="bg-light px-3 py-2 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fw-bold small text-dark">
                                    <i class="bi bi-box-seam text-success me-1"></i>Barang dari PO {{ $pembelian->no_pembelian }}
                                    <span class="text-muted fw-normal">({{ count($receiveItems) }} item belum masuk)</span>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" wire:click="fillAllReceiveItems" class="btn btn-outline-success py-0 px-2" style="font-size: 0.72rem;">
                                        <i class="bi bi-check-all me-1"></i>Datang Semua
                                    </button>
                                    <button type="button" wire:click="clearAllReceiveItems" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;">
                                        Reset 0
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="ps-3">Produk &amp; Gudang</th>
                                            <th class="text-end text-nowrap">Dipesan</th>
                                            <th class="text-end text-nowrap">Sudah Masuk</th>
                                            <th class="text-end text-nowrap">Sisa</th>
                                            <th class="text-end pe-3 text-nowrap" style="width: 155px;">Datang Sekarang</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($receiveItems as $detailId => $rItem)
                                            <tr wire:key="recv-item-{{ $detailId }}">
                                                <td class="ps-3">
                                                    <div class="fw-semibold text-dark">{{ $rItem['produk_nama'] }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        <i class="bi bi-building me-1"></i>{{ $rItem['gudang_nama'] }}
                                                        @if ($rItem['kode_katalog'])
                                                            &bull; <span class="font-monospace">{{ $rItem['kode_katalog'] }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace text-nowrap">
                                                    {{ number_format((float) $rItem['jumlah'], 2, ',', '.') }}
                                                </td>
                                                <td class="text-end font-monospace text-success text-nowrap">
                                                    {{ number_format((float) $rItem['jumlah_diterima'], 2, ',', '.') }}
                                                </td>
                                                <td class="text-end font-monospace fw-bold text-warning-emphasis text-nowrap">
                                                    {{ number_format((float) $rItem['sisa'], 2, ',', '.') }}
                                                    <span class="fw-normal text-muted" style="font-size: 0.7rem;">{{ $rItem['satuan'] }}</span>
                                                </td>
                                                <td class="pe-3">
                                                    <div class="input-group input-group-sm">
                                                        <input
                                                            type="number"
                                                            step="any"
                                                            min="0"
                                                            max="{{ $rItem['sisa'] }}"
                                                            wire:model="receiveItems.{{ $detailId }}.qty_now"
                                                            class="form-control form-control-sm text-end fw-bold font-monospace no-spinner"
                                                        >
                                                        <button
                                                            type="button"
                                                            wire:click="setReceiveItemQty({{ $detailId }}, {{ (float) ($rItem['qty_now'] ?: 0) > 0 ? 0 : (float) $rItem['sisa'] }})"
                                                            class="btn btn-outline-secondary px-2"
                                                            title="{{ (float) ($rItem['qty_now'] ?: 0) > 0 ? 'Set 0 (Belum Datang)' : 'Isi Sisa Penuh' }}"
                                                        >
                                                            <i class="bi {{ (float) ($rItem['qty_now'] ?: 0) > 0 ? 'bi-x' : 'bi-check2' }}"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="bg-light px-3 py-2 border-top text-muted" style="font-size: 0.74rem;">
                                <i class="bi bi-lightbulb text-warning me-1"></i>
                                Ubah angka <strong>Datang Sekarang</strong> menjadi <code>0</code> (atau sebagian) jika barang tidak ikut turun di truk ini. Sisa barang otomatis tetap tersimpan dan status PO menjadi <strong>Diterima Sebagian</strong>.
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span class="small text-muted">
                            <i class="bi bi-shield-check text-success me-1"></i>Stok &amp; hutang supplier otomatis dihitung sesuai barang masuk.
                        </span>
                        <div class="d-flex gap-2">
                            <button type="button" wire:click="closeReceiveModal" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-success fw-bold">
                                <span wire:loading.remove wire:target="processReceive">
                                    <i class="bi bi-check-circle me-1"></i>Simpan &amp; Masukkan ke Stok
                                </span>
                                <span wire:loading wire:target="processReceive">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses Stok...
                                </span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Close Remaining PO Modal (For Partial POs where factory won't ship remainder) -->
    @if ($showCloseRemainingModal && $pembelian->isPartial())
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1065;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-check2-square me-2"></i>Tutup Sisa Pesanan PO
                        </h5>
                        <button type="button" wire:click="closeCloseRemainingModal" class="btn-close"></button>
                    </div>
                    <form wire:submit.prevent="processCloseRemaining">
                        <div class="modal-body p-4">
                            <div class="alert alert-warning border-warning-subtle small mb-3">
                                <i class="bi bi-info-circle-fill me-1"></i>
                                Gunakan fitur ini jika pabrik/supplier memastikan <strong>sisa barang yang belum datang tidak akan dikirim</strong>. PO akan ditandai <strong>Diterima Penuh</strong> dan total nilai PO akan disesuaikan menjadi nilai barang yang benar-benar sudah masuk gudang.
                            </div>

                            <div class="bg-light border rounded-2 p-3 small mb-3">
                                <div class="fw-bold text-dark mb-2">Sisa Barang yang Akan Ditutup / Dibatalkan:</div>
                                <ul class="list-unstyled mb-2">
                                    @foreach ($pembelian->details as $d)
                                        @if ($d->sisaBelumDiterima() > 0.0001)
                                            <li class="d-flex justify-content-between py-1 border-bottom">
                                                <span>{{ $d->produk->nama ?? '-' }}</span>
                                                <span class="fw-bold text-danger font-monospace">
                                                    -{{ number_format($d->sisaBelumDiterima(), 2, ',', '.') }} {{ $d->produk->satuan->label() ?? '' }}
                                                </span>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                                @can('view_purchase_prices')
                                    <div class="d-flex justify-content-between text-muted">
                                        <span>Total PO Awal:</span>
                                        <span class="font-monospace text-decoration-line-through">Rp {{ number_format((float) $pembelian->total, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between fw-bold text-primary">
                                        <span>Total PO Baru (Final):</span>
                                        <span class="font-monospace">Rp {{ number_format($pembelian->tagihanAktif(), 0, ',', '.') }}</span>
                                    </div>
                                @endcan
                            </div>

                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Alasan Penutupan Sisa PO <span class="text-danger">*</span></label>
                                <textarea wire:model="close_alasan" class="form-control @error('close_alasan') is-invalid @enderror" rows="2" placeholder="Contoh: Stok pabrik kosong / discontinue, tidak jadi dikirim"></textarea>
                                @error('close_alasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" wire:click="closeCloseRemainingModal" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-warning text-dark fw-bold">
                                <span wire:loading.remove wire:target="processCloseRemaining">
                                    <i class="bi bi-check2-square me-1"></i>Ya, Tutup Sisa PO
                                </span>
                                <span wire:loading wire:target="processCloseRemaining">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Record Payment Modal -->
    @if ($showPaymentModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-cash-coin me-2"></i>Catat Pembayaran / Angsuran Hutang
                        </h5>
                        <button type="button" wire:click="closePaymentModal" class="btn-close btn-close-white"></button>
                    </div>
                    <form wire:submit.prevent="processPayment">
                        <div class="modal-body p-4">
                            <div class="alert alert-light border small mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>{{ $pembelian->isPartial() ? 'Tagihan Aktif (Barang Masuk):' : 'Total Nilai Faktur:' }}</span>
                                    <span class="fw-bold font-monospace">Rp {{ number_format($pembelian->tagihanAktif(), 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-1 text-success">
                                    <span>Sudah Dibayar:</span>
                                    <span class="font-monospace">Rp {{ number_format((float) $pembelian->nominal_bayar, 0, ',', '.') }}</span>
                                </div>
                                <div class="d-flex justify-content-between text-danger fw-bold border-top pt-1">
                                    <span>Sisa Hutang Saat Ini:</span>
                                    <span class="font-monospace">Rp {{ number_format((float) $pembelian->sisa_hutang, 0, ',', '.') }}</span>
                                </div>
                            </div>

                            @if ($pembelian->supplier?->no_rekening)
                                <div
                                    class="mb-3 p-2 bg-primary-subtle bg-opacity-25 border border-primary-subtle rounded-2 d-flex align-items-center justify-content-between gap-2"
                                    x-data="{
                                        copied: false,
                                        copyRek(rek) {
                                            if (!rek) return;
                                            navigator.clipboard?.writeText(rek).then(() => {
                                                this.copied = true;
                                                setTimeout(() => { this.copied = false; }, 1800);
                                            }).catch(() => {});
                                        }
                                    }"
                                >
                                    <div class="min-w-0 small">
                                        <div class="text-primary fw-semibold" style="font-size: 0.72rem;">
                                            <i class="bi bi-bank me-1"></i>Rekening {{ $pembelian->supplier->nama_bank ?: 'Supplier' }}
                                        </div>
                                        <div class="fw-bold font-monospace text-dark text-truncate">
                                            {{ $pembelian->supplier->no_rekening }}
                                        </div>
                                        @if ($pembelian->supplier->atas_nama_rekening)
                                            <div class="text-muted text-truncate" style="font-size: 0.72rem;">
                                                a.n. {{ $pembelian->supplier->atas_nama_rekening }}
                                            </div>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        @click="copyRek({{ \Illuminate\Support\Js::from($pembelian->supplier->no_rekening) }})"
                                        class="btn btn-sm flex-shrink-0"
                                        :class="copied ? 'btn-success' : 'btn-primary'"
                                        style="font-size: 0.72rem;"
                                    >
                                        <i class="bi" :class="copied ? 'bi-check2' : 'bi-clipboard'"></i>
                                        <span class="ms-1" x-text="copied ? 'Tersalin' : 'Salin Rek'">Salin Rek</span>
                                    </button>
                                </div>
                            @endif

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mb-1">
                                    <label class="form-label small fw-semibold mb-0">Nominal Pembayaran (Rp) <span class="text-danger">*</span></label>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" wire:click="setPayHalf" class="btn btn-outline-primary py-0 px-2 fw-semibold" style="font-size: 0.72rem;" title="Isi 50% dari sisa hutang">
                                            50%
                                        </button>
                                        <button type="button" wire:click="setPayFull" class="btn btn-outline-success py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                            <i class="bi bi-check2-all me-1"></i>Penuh / Lunas
                                        </button>
                                    </div>
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold">Rp</span>
                                    <input type="text"
                                           inputmode="numeric"
                                           autocomplete="off"
                                           wire:ignore
                                           x-data="moneyInput($wire, 'pay_nominal', {{ (float) $pay_nominal }}, 500)"
                                           @focus="onFocus($el)"
                                           @input="onInput($el)"
                                           @blur="onBlur()"
                                           placeholder="0"
                                           class="form-control fw-bold text-end font-monospace @error('pay_nominal') is-invalid @enderror"
                                           required>
                                </div>
                                @error('pay_nominal') <div class="small text-danger mt-1">{{ $message }}</div> @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Tanggal Bayar <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="pay_tanggal_bayar" class="form-control @error('pay_tanggal_bayar') is-invalid @enderror" required>
                                    @error('pay_tanggal_bayar') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">Metode Bayar <span class="text-danger">*</span></label>
                                    <select wire:model="pay_metode_pembayaran" class="form-select @error('pay_metode_pembayaran') is-invalid @enderror">
                                        <option value="transfer">Transfer Bank</option>
                                        <option value="tunai">Tunai (Cash)</option>
                                        <option value="giro">Bilyet Giro / Cek</option>
                                        <option value="lainnya">Lainnya</option>
                                    </select>
                                    @error('pay_metode_pembayaran') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Keterangan / Catatan Bukti Transfer</label>
                                <input type="text" wire:model="pay_keterangan" class="form-control" placeholder="Contoh: Transfer BCA Rekening Vifon / Setoran Tunai Kasir">
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" wire:click="closePaymentModal" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-primary fw-bold">
                                <span wire:loading.remove wire:target="processPayment">
                                    <i class="bi bi-check-circle me-1"></i>Konfirmasi Pembayaran
                                </span>
                                <span wire:loading wire:target="processPayment">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Delete Single Payment Confirmation Modal (Owner/Admin Correction) -->
    @if ($showDeletePaymentModal && $deletePaymentId)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-trash me-2"></i>Hapus Riwayat Pembayaran
                        </h5>
                        <button type="button" wire:click="closeDeletePaymentModal" class="btn-close btn-close-white"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <i class="bi bi-exclamation-triangle-fill text-danger fs-1 d-block mb-2"></i>
                        <h6 class="fw-bold mb-2">Hapus bukti bayar <span class="font-monospace text-danger">{{ $deletePaymentNo }}</span>?</h6>
                        <div class="bg-light border rounded-2 py-2 px-3 mb-3 d-inline-block">
                            <span class="text-muted small me-1">Nominal:</span>
                            <strong class="font-monospace text-dark">Rp {{ number_format($deletePaymentNominal, 0, ',', '.') }}</strong>
                        </div>
                        <p class="text-muted small mb-0">
                            Sisa hutang faktur dan status pembayaran akan <strong>otomatis dihitung ulang</strong> setelah baris pembayaran ini dihapus. Aktivitas akan tercatat di log audit.
                        </p>
                    </div>
                    <div class="modal-footer bg-light justify-content-center">
                        <button type="button" wire:click="closeDeletePaymentModal" class="btn btn-secondary px-3">Batal</button>
                        <button type="button" wire:click="processDeletePayment" class="btn btn-danger fw-bold px-3">
                            <span wire:loading.remove wire:target="processDeletePayment">
                                <i class="bi bi-trash me-1"></i>Ya, Hapus &amp; Hitung Ulang
                            </span>
                            <span wire:loading wire:target="processDeletePayment">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Edit Shipping & Logistics Documents Modal -->
    @if ($showEditShippingModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-pencil-square me-2"></i>Perbarui Dokumen Logistik & Pengiriman
                        </h5>
                        <button type="button" wire:click="closeEditShippingModal" class="btn-close btn-close-white"></button>
                    </div>
                    <form wire:submit.prevent="processEditShipping">
                        <div class="modal-body p-4">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. Surat Jalan (SJ) Pabrik</label>
                                <input type="text" wire:model="edit_no_surat_jalan" class="form-control font-monospace @error('edit_no_surat_jalan') is-invalid @enderror" placeholder="Contoh: SJ-2024-0891">
                                @error('edit_no_surat_jalan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">No. Faktur / Invoice Supplier</label>
                                <input type="text" wire:model="edit_no_faktur_supplier" class="form-control font-monospace @error('edit_no_faktur_supplier') is-invalid @enderror" placeholder="Contoh: INV-VIFON-2024-11">
                                @error('edit_no_faktur_supplier') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">No. Plat Polisi Truk</label>
                                    <input type="text" wire:model="edit_no_polisi" class="form-control font-monospace text-uppercase @error('edit_no_polisi') is-invalid @enderror" placeholder="Contoh: B 9123 UZX">
                                    @error('edit_no_polisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold">No. Kontainer</label>
                                    <input type="text" wire:model="edit_no_kontainer" class="form-control font-monospace text-uppercase @error('edit_no_kontainer') is-invalid @enderror" placeholder="Contoh: TGHU 918231">
                                    @error('edit_no_kontainer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Tanggal Jatuh Tempo Pembayaran</label>
                                <input type="date" wire:model="edit_tanggal_jatuh_tempo" class="form-control @error('edit_tanggal_jatuh_tempo') is-invalid @enderror">
                                @error('edit_tanggal_jatuh_tempo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Catatan / Keterangan</label>
                                <textarea wire:model="edit_keterangan" class="form-control @error('edit_keterangan') is-invalid @enderror" rows="2" placeholder="Catatan sopir, kondisi barang, dll"></textarea>
                                @error('edit_keterangan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" wire:click="closeEditShippingModal" class="btn btn-secondary">Batal</button>
                            <button type="submit" class="btn btn-info text-white fw-bold">
                                <span wire:loading.remove wire:target="processEditShipping">
                                    <i class="bi bi-check-circle me-1"></i>Simpan Perubahan Dokumen
                                </span>
                                <span wire:loading wire:target="processEditShipping">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Cancel Purchase / PO Modal -->
    @if ($showCancelModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-exclamation-octagon me-2"></i>Batalkan {{ $pembelian->isOrdered() ? 'Pesanan Pembelian (PO)' : 'Transaksi Pembelian Masuk' }}
                        </h5>
                        <button type="button" wire:click="closeCancelModal" class="btn-close btn-close-white"></button>
                    </div>
                    <form wire:submit.prevent="processCancel">
                        <div class="modal-body p-4">
                            @if ($pembelian->hasReceivedGoods())
                                <div class="alert alert-warning border-warning-subtle small mb-3">
                                    <i class="bi bi-exclamation-triangle-fill me-1 text-warning"></i>
                                    <strong>Perhatian Penting:</strong> Pembelian ini sudah memiliki barang yang diterima di gudang ({{ $pembelian->status->label() }}). Membatalkan transaksi ini akan <strong>menarik kembali (mengurangi) stok fisik dari gudang</strong> sebesar jumlah barang yang sudah masuk. Sistem akan menolak pembatalan jika stok gudang saat ini sudah terpakai/terjual.
                                </div>
                            @else
                                <div class="alert alert-info border-info-subtle small mb-3">
                                    <i class="bi bi-info-circle-fill me-1 text-info"></i>
                                    Pesanan PO ini belum diterima di gudang, sehingga pembatalan <strong>tidak mempengaruhi stok fisik</strong>. Status akan diubah menjadi <em>Dibatalkan</em> dan kewajiban hutang dinolkan.
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                                <textarea wire:model="cancel_alasan" class="form-control @error('cancel_alasan') is-invalid @enderror" rows="3" placeholder="Contoh: Kesalahan input motif, pabrik kehabisan stok, atau pesanan dibatalkan supplier"></textarea>
                                @error('cancel_alasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="modal-footer bg-light">
                            <button type="button" wire:click="closeCancelModal" class="btn btn-secondary">Kembali</button>
                            <button type="submit" class="btn btn-danger fw-bold">
                                <span wire:loading.remove wire:target="processCancel">
                                    <i class="bi bi-x-circle me-1"></i>Ya, Batalkan Transaksi
                                </span>
                                <span wire:loading wire:target="processCancel">
                                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memproses Pembatalan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Delete PO Confirmation Modal -->
    @if ($showDeleteModal)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-trash me-2"></i>Hapus Permanen Pesanan PO
                        </h5>
                        <button type="button" wire:click="closeDeleteModal" class="btn-close btn-close-white"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <i class="bi bi-trash3 text-danger fs-1 d-block mb-3"></i>
                        <h6 class="fw-bold mb-2">Hapus Surat Pesanan #{{ $pembelian->no_pembelian }}?</h6>
                        <p class="text-muted small mb-0">
                            Data draft PO ini akan dihapus dari sistem. Karena belum ada barang yang diterima maupun pembayaran yang disetor, tidak ada kartu stok atau jurnal kas yang terpengaruh.
                        </p>
                    </div>
                    <div class="modal-footer bg-light justify-content-center">
                        <button type="button" wire:click="closeDeleteModal" class="btn btn-secondary px-3">Batal</button>
                        <button type="button" wire:click="processDelete" class="btn btn-danger fw-bold px-3">
                            <span wire:loading.remove wire:target="processDelete">
                                <i class="bi bi-trash me-1"></i>Ya, Hapus PO
                            </span>
                            <span wire:loading wire:target="processDelete">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menghapus...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

