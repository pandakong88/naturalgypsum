<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
        $isVoid = $retur->isDibatalkan();
        $isPending = $retur->isPending();
        $metode = $retur->metode_penyelesaian;
        $sisaHutangPo = $retur->pembelian ? (float) $retur->pembelian->sisa_hutang : 0.0;
    @endphp

    <!-- Header (Top-Right Action Standard) -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                <h4 class="fw-bold mb-0 font-monospace">{{ $retur->no_retur }}</h4>
                @if ($isVoid)
                    <span class="badge bg-danger">DIBATALKAN (VOID)</span>
                @elseif ($isPending)
                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu Supplier</span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Selesai</span>
                @endif
                @if ($metode)
                    <span class="badge {{ $metode->badgeClass() }}">
                        <i class="bi {{ $metode->icon() }} me-1"></i>{{ $metode->shortLabel() }}
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Dicatat pada {{ $retur->tanggal?->format('d M Y') ?? '-' }} oleh {{ $retur->creator?->name ?? $retur->user?->name ?? '-' }}
                @if ($retur->diselesaikan_at)
                    &bull; Diselesaikan {{ $retur->diselesaikan_at->format('d/m/Y H:i') }} oleh {{ $retur->diselesaikanBy?->name ?? '-' }}
                @endif
            </p>
        </div>

        <div class="d-flex gap-2 flex-wrap w-100 w-md-auto justify-content-md-end flex-shrink-0">
            <a href="{{ route('retur-supplier.index') }}" class="btn btn-outline-secondary bg-white text-nowrap">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            @if ($isPending)
                @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
                    <button type="button" wire:click="openSettleModal" class="btn btn-warning text-dark fw-bold text-nowrap shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i>Selesaikan Klaim
                    </button>
                @endcan
            @endif
            <a href="{{ route('retur-supplier.print.bukti', $retur->id) }}" target="_blank" class="btn btn-outline-primary bg-white text-nowrap">
                <i class="bi bi-printer me-1"></i>Surat Jalan / Nota A4
            </a>
            <a href="{{ route('retur-supplier.print.thermal', $retur->id) }}" target="_blank" class="btn btn-dark text-nowrap">
                <i class="bi bi-receipt me-1"></i>Thermal
            </a>
            @if (! $isVoid)
                @can('delete', $retur)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger bg-white text-nowrap">
                        <i class="bi bi-x-octagon me-1"></i>Batalkan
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

    @if ($isVoid)
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <div class="fw-bold mb-1"><i class="bi bi-x-octagon-fill me-2"></i>Retur Supplier Ini Telah Dibatalkan (Void)</div>
            <div class="small">
                Dibatalkan oleh <strong>{{ $retur->dibatalkanBy?->name ?? '-' }}</strong>
                pada {{ $retur->dibatalkan_at?->format('d/m/Y H:i') ?? $retur->deleted_at?->format('d/m/Y H:i') }}.
                @if (filled($retur->alasan_batal))
                    <br>Alasan: <em>"{{ $retur->alasan_batal }}"</em>
                @endif
            </div>
        </div>
    @elseif ($isPending)
        <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="small text-dark">
                <strong><i class="bi bi-hourglass-split me-1"></i>Status Klaim: Menunggu Penyelesaian Supplier.</strong>
                Barang sudah keluar dari gudang. Klik <strong>Selesaikan Klaim</strong> setelah supplier mengirim barang pengganti, memotong nota hutang, atau mentransfer refund.
            </div>
            @can('create', \App\Domains\Returns\Models\ReturSupplier::class)
                <button type="button" wire:click="openSettleModal" class="btn btn-sm btn-dark fw-semibold text-nowrap">
                    <i class="bi bi-check2-circle me-1"></i>Selesaikan Sekarang
                </button>
            @endcan
        </div>
    @endif

    <!-- 3 Summary Info Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Data Supplier</div>
                    <div class="fw-bold text-dark">{{ $retur->supplier?->nama_supplier ?? '-' }}</div>
                    <div class="small text-muted mb-2">{{ $retur->supplier?->kontak ?: 'Tanpa kontak' }}</div>
                    @if ($canViewPrices)
                        <div class="pt-2 border-top d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Saldo Deposit Saat Ini</span>
                            <span class="fw-bold font-monospace text-success">Rp {{ number_format((float) ($retur->supplier?->saldo_kredit ?? 0), 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Referensi &amp; Logistik</div>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted">Ref. Pembelian</span>
                        @if ($retur->pembelian)
                            <a href="{{ route('pembelian.show', $retur->pembelian_id) }}" class="fw-bold font-monospace text-decoration-none">
                                {{ $retur->pembelian->no_pembelian }} <i class="bi bi-box-arrow-up-right ms-1"></i>
                            </a>
                        @else
                            <span class="badge bg-light text-secondary border">Tanpa PO</span>
                        @endif
                    </div>
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="text-muted">Gudang Asal</span>
                        <span class="fw-semibold text-dark">{{ $retur->gudang?->nama_gudang ?? '-' }}</span>
                    </div>
                    @if (filled($retur->nama_sopir) || filled($retur->no_polisi))
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Sopir / Armada</span>
                            <span class="text-dark">{{ $retur->nama_sopir ?: '-' }} {{ $retur->no_polisi ? '('.$retur->no_polisi.')' : '' }}</span>
                        </div>
                    @endif
                    @if (filled($retur->no_referensi_supplier))
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">No. Ref Supplier</span>
                            <span class="font-monospace fw-semibold">{{ $retur->no_referensi_supplier }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="small text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.7rem;">Ringkasan Klaim</div>
                    @if ($canViewPrices)
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Total Nilai Retur</span>
                            <span class="fw-bold font-monospace text-dark">Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}</span>
                        </div>
                        @if ((float) $retur->nilai_potong_hutang > 0)
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="text-muted">Potong Hutang PO</span>
                                <span class="fw-bold font-monospace text-primary">Rp {{ number_format((float) $retur->nilai_potong_hutang, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ((float) $retur->nilai_refund > 0)
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="text-muted">Refund ({{ ucfirst($retur->metode_refund ?? 'transfer') }})</span>
                                <span class="fw-bold font-monospace text-danger">Rp {{ number_format((float) $retur->nilai_refund, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ((float) $retur->nilai_saldo_kredit > 0)
                            <div class="d-flex justify-content-between align-items-center small mb-1">
                                <span class="text-muted">Masuk Saldo Deposit</span>
                                <span class="fw-bold font-monospace text-success">Rp {{ number_format((float) $retur->nilai_saldo_kredit, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if ($metode === \App\Domains\Returns\Enums\MetodePenyelesaianReturSupplier::TukarBarang)
                            <div class="d-flex justify-content-between align-items-center small pt-1 border-top">
                                <span class="text-muted">Selisih Tukar</span>
                                <span class="fw-bold font-monospace">
                                    @if ((float) $retur->selisih_tukar > 0)
                                        +Rp {{ number_format((float) $retur->selisih_tukar, 0, ',', '.') }} (Toko Tambah)
                                    @elseif ((float) $retur->selisih_tukar < 0)
                                        -Rp {{ number_format(abs((float) $retur->selisih_tukar), 0, ',', '.') }} (Supplier Kembali)
                                    @else
                                        Impas (Rp 0)
                                    @endif
                                </span>
                            </div>
                        @endif
                    @else
                        <div class="d-flex justify-content-between align-items-center small mb-1">
                            <span class="text-muted">Total Qty Diretur</span>
                            <span class="fw-bold font-monospace text-dark">{{ $fmtQty((float) $retur->jumlah) }} unit</span>
                        </div>
                        <div class="small text-muted mt-2">Nominal harga beli disembunyikan sesuai hak akses.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Returned Items Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-box-arrow-up-right text-primary me-2"></i>Rincian Barang Dikembalikan ke Supplier</h6>
            <span class="badge bg-light text-dark border">{{ max(1, $retur->details->count()) }} item</span>
        </div>

        @if ($retur->details->isNotEmpty())
            <div class="table-responsive d-none d-md-block">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-secondary text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">Produk</th>
                            <th class="py-3">Sumber Stok</th>
                            <th class="py-3 text-end">Qty</th>
                            @if ($canViewPrices)
                                <th class="py-3 text-end">Harga Beli</th>
                                <th class="pe-3 py-3 text-end">Subtotal</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($retur->details as $i => $det)
                            @php $sumber = $det->sumber_stok ?? \App\Domains\Returns\Enums\SumberStokReturSupplier::StokGudang; @endphp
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
                                    <span class="badge {{ $sumber->badgeClass() }}">
                                        <i class="bi {{ $sumber->icon() }} me-1"></i>{{ $sumber->shortLabel() }}
                                    </span>
                                </td>
                                <td class="text-end font-monospace fw-bold small text-nowrap">
                                    {{ $fmtQty((float) $det->jumlah) }} <span class="text-muted fw-normal">{{ $det->produk?->satuan?->value ?? '' }}</span>
                                </td>
                                @if ($canViewPrices)
                                    <td class="text-end font-monospace small text-nowrap">Rp {{ number_format((float) $det->harga_beli, 0, ',', '.') }}</td>
                                    <td class="pe-3 text-end font-monospace fw-bold small text-dark text-nowrap">Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-md-none">
                @foreach ($retur->details as $det)
                    @php $sumber = $det->sumber_stok ?? \App\Domains\Returns\Enums\SumberStokReturSupplier::StokGudang; @endphp
                    <div class="p-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark small">{{ $det->produk?->nama ?? '-' }}</div>
                            <span class="badge {{ $sumber->badgeClass() }} flex-shrink-0">{{ $sumber->shortLabel() }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mt-1">
                            <span>{{ $fmtQty((float) $det->jumlah) }} {{ $det->produk?->satuan?->value ?? '' }}</span>
                            @if ($canViewPrices)
                                <span class="fw-bold font-monospace text-dark">Rp {{ number_format((float) $det->subtotal, 0, ',', '.') }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="p-3 small">
                <strong>{{ $retur->produk?->nama ?? '-' }}</strong> &mdash; {{ $fmtQty((float) $retur->jumlah) }}
            </div>
        @endif

        @if ($canViewPrices)
            <div class="card-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <span class="small text-muted fw-semibold">Total Nilai Retur</span>
                <span class="fw-bold font-monospace text-primary fs-6">Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}</span>
            </div>
        @endif
    </div>

    <!-- Replacement Items Received from Supplier -->
    @if ($retur->tukarDetails->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-info-emphasis"><i class="bi bi-arrow-left-right me-2"></i>Barang Pengganti Diterima (Masuk Stok)</h6>
                <span class="badge bg-info-subtle text-info-emphasis border">{{ $retur->tukarDetails->count() }} item</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr class="small text-secondary text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3 text-center" style="width: 44px;">No</th>
                            <th class="py-3">Produk Pengganti</th>
                            <th class="py-3 text-end">Qty</th>
                            @if ($canViewPrices)
                                <th class="py-3 text-end">Harga Satuan</th>
                                <th class="pe-3 py-3 text-end">Subtotal</th>
                            @endif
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
                                @if ($canViewPrices)
                                    <td class="text-end font-monospace small text-nowrap">Rp {{ number_format((float) $td->harga_satuan, 0, ',', '.') }}</td>
                                    <td class="pe-3 text-end font-monospace fw-bold small text-dark text-nowrap">Rp {{ number_format((float) $td->subtotal, 0, ',', '.') }}</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Alasan & Catatan Penyelesaian -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-3">
            <div class="small text-muted fw-semibold text-uppercase mb-1" style="font-size: 0.72rem;">Alasan Retur &amp; Catatan</div>
            <p class="mb-0 text-dark small">{{ $retur->alasan ?: '-' }}</p>
            @if (filled($retur->catatan_penyelesaian))
                <div class="mt-2 pt-2 border-top small">
                    <span class="text-muted fw-semibold">Catatan Penyelesaian:</span> {{ $retur->catatan_penyelesaian }}
                </div>
            @endif
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL SELESAIKAN KLAIM (Pending -> Selesai)                           -->
    <!-- ===================================================================== -->
    @if ($isSettleModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg overflow-hidden">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h6 class="modal-title fw-bold"><i class="bi bi-check2-circle me-2"></i>Selesaikan Klaim Retur {{ $retur->no_retur }}</h6>
                        <button type="button" class="btn-close" wire:click="closeSettleModal" aria-label="Close"></button>
                    </div>
                    <form wire:submit="confirmSettle">
                        <div class="modal-body p-3">
                            @error('settleError')
                                <div class="alert alert-danger small py-2 mb-3">{{ $message }}</div>
                            @enderror

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">Tanggal Penyelesaian</label>
                                    <input type="date" wire:model="settleTanggal" class="form-control form-control-sm">
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold mb-1">No. Referensi / Nota Supplier</label>
                                    <input type="text" wire:model="settleNoRefSupplier" class="form-control form-control-sm" placeholder="No. Nota Debet / SJ Pengganti">
                                </div>
                            </div>

                            <label class="form-label small fw-semibold mb-2">Pilih Metode Penyelesaian dari Supplier</label>
                            <div class="row g-2 mb-3">
                                @foreach ($metodeOptions as $mOpt)
                                    @php
                                        $blkFin = ! $canViewPrices && $mOpt->value !== 'tukar_barang';
                                        $blkHut = $mOpt->value === 'potong_hutang' && (! $retur->pembelian || $sisaHutangPo <= 0);
                                        $dis = $blkFin || $blkHut;
                                        $act = $settleMetode === $mOpt->value;
                                    @endphp
                                    <div class="col-6">
                                        <button type="button" wire:click="$set('settleMetode', '{{ $mOpt->value }}')" @disabled($dis)
                                            class="btn w-100 h-100 text-start p-2 rounded-3 border {{ $act ? 'btn-primary bg-primary-subtle text-primary-emphasis border-primary border-2' : 'btn-light bg-white text-dark' }} {{ $dis ? 'opacity-50' : '' }}">
                                            <div class="fw-bold small"><i class="bi {{ $mOpt->icon() }} me-1"></i>{{ $mOpt->shortLabel() }}</div>
                                            <div class="text-muted" style="font-size: 0.68rem;">
                                                {{ $blkFin ? 'Perlu izin harga beli' : ($blkHut ? 'PO lunas / tanpa PO' : $mOpt->description()) }}
                                            </div>
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            @if ($settleMetode === 'potong_hutang' && $canViewPrices)
                                <div class="p-3 rounded-3 bg-light border mb-3 small">
                                    <div>Sisa Hutang PO <strong>{{ $retur->pembelian?->no_pembelian }}</strong>: <strong class="text-danger font-monospace">Rp {{ number_format($sisaHutangPo, 0, ',', '.') }}</strong></div>
                                    <div>Nilai Retur: <strong class="text-primary font-monospace">Rp {{ number_format((float) $retur->total_nilai_retur, 0, ',', '.') }}</strong></div>
                                    @if ((float) $retur->total_nilai_retur > $sisaHutangPo)
                                        <div class="mt-2 pt-2 border-top">
                                            <label class="form-label small fw-semibold mb-1">Kelebihan dialihkan ke:</label>
                                            <select wire:model="settleKelebihanHutangKe" class="form-select form-select-sm">
                                                <option value="saldo_kredit">Saldo Deposit Supplier</option>
                                                <option value="refund">Refund Dana</option>
                                            </select>
                                        </div>
                                    @endif
                                </div>
                            @elseif ($settleMetode === 'refund' && $canViewPrices)
                                <div class="row g-2 mb-3">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Metode Refund</label>
                                        <select wire:model.live="settleMetodeRefund" class="form-select form-select-sm">
                                            <option value="transfer">Transfer Bank</option>
                                            <option value="tunai">Tunai</option>
                                        </select>
                                    </div>
                                    @if ($settleMetodeRefund === 'transfer')
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Bank</label>
                                            <input type="text" wire:model="settleBankRefund" class="form-control form-control-sm" placeholder="BCA / BRI...">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">No. Referensi</label>
                                            <input type="text" wire:model="settleReferensiRefund" class="form-control form-control-sm">
                                        </div>
                                    @endif
                                </div>
                            @elseif ($settleMetode === 'tukar_barang')
                                <div class="border rounded-3 overflow-hidden mb-3">
                                    <div class="bg-info-subtle px-3 py-2 d-flex justify-content-between align-items-center">
                                        <span class="fw-bold small text-info-emphasis">Barang Pengganti Diterima (Masuk Stok)</span>
                                        <button type="button" wire:click="openCatalogModal" class="btn btn-sm btn-info text-white py-0 px-2">+ Tambah Produk</button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light small">
                                                <tr>
                                                    <th class="ps-2">Produk</th>
                                                    <th style="width: 95px;">Qty</th>
                                                    @if ($canViewPrices)
                                                        <th style="width: 120px;">Harga</th>
                                                    @endif
                                                    <th style="width: 36px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($settleTukarItems as $idx => $t)
                                                    <tr wire:key="settle-tukar-{{ $idx }}">
                                                        <td class="ps-2 small fw-semibold">{{ $t['nama'] }}</td>
                                                        <td><input type="number" step="any" min="0.001" wire:model.live.debounce.300ms="settleTukarItems.{{ $idx }}.jumlah" class="form-control form-control-sm text-end font-monospace"></td>
                                                        @if ($canViewPrices)
                                                            <td><input type="number" step="any" min="0" wire:model.live.debounce.300ms="settleTukarItems.{{ $idx }}.harga_satuan" class="form-control form-control-sm text-end font-monospace"></td>
                                                        @endif
                                                        <td><button type="button" wire:click="removeSettleTukarItem({{ $idx }})" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="form-label small fw-semibold mb-1">Catatan Penyelesaian (Opsional)</label>
                                <textarea wire:model="settleCatatan" rows="2" class="form-control form-control-sm" placeholder="Contoh: Barang pengganti datang bersama truk pengiriman tgl ..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2 px-3">
                            <button type="button" class="btn btn-outline-secondary bg-white btn-sm" wire:click="closeSettleModal">Batal</button>
                            <button type="submit" class="btn btn-success btn-sm fw-bold" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="confirmSettle"><i class="bi bi-check-circle me-1"></i>Konfirmasi Selesai</span>
                                <span wire:loading wire:target="confirmSettle">Memproses...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Catalog Modal for Settlement Tukar Barang -->
    @if ($isCatalogModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1070;" aria-modal="true" role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedProductIds'),
                isSelected(id) { return this.selected.includes(Number(id)); },
                toggle(id) {
                    const num = Number(id);
                    const idx = this.selected.indexOf(num);
                    if (idx > -1) { this.selected.splice(idx, 1); }
                    else { this.selected.push(num); }
                }
            }">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg overflow-hidden">
                    <div class="modal-header bg-info text-white py-2 px-3">
                        <h6 class="modal-title fw-bold mb-0"><i class="bi bi-grid-3x3-gap me-2"></i>Tambah Barang Pengganti</h6>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeCatalogModal"></button>
                    </div>
                    <div class="p-2 bg-light border-bottom">
                        <input type="text" wire:model.live.debounce.300ms="catalogSearchQuery" class="form-control form-control-sm" placeholder="Cari produk pengganti atau SKU...">
                    </div>
                    <div class="modal-body p-0">
                        <div class="list-group list-group-flush">
                            @foreach ($catalogProducts as $prod)
                                <div wire:key="settle-cat-{{ $prod->id }}" @click="toggle({{ $prod->id }})"
                                    :class="isSelected({{ $prod->id }}) ? 'bg-info-subtle' : ''"
                                    class="list-group-item list-group-item-action py-2 px-3 d-flex align-items-center gap-2" style="cursor: pointer;">
                                    <input type="checkbox" class="form-check-input m-0" :checked="isSelected({{ $prod->id }})" @click.stop @change="toggle({{ $prod->id }})">
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="fw-semibold small text-dark">{{ $prod->nama }}</div>
                                        <div class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $prod->kode_katalog ?? '-' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer bg-light py-2 px-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm bg-white" wire:click="closeCatalogModal">Tutup</button>
                        <button type="button" class="btn btn-info text-white btn-sm fw-bold" wire:click="addSelectedCatalogProducts" :disabled="selected.length === 0">
                            Tambahkan (<span x-text="selected.length">0</span>)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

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
                                <li>Barang dari <strong>Stok Gudang</strong> akan dikembalikan ke stok gudang.</li>
                                <li>Barang pengganti (<strong>Tukar Pengganti</strong>) yang sudah masuk akan ditarik kembali.</li>
                                <li>Potongan <strong>Hutang PO</strong> dan/atau <strong>Saldo Deposit Supplier</strong> akan dikembalikan.</li>
                            </ul>
                            <div>
                                <label class="form-label small fw-semibold">Alasan Pembatalan <span class="text-danger">*</span></label>
                                <textarea wire:model="alasanBatal" rows="3" class="form-control @error('alasanBatal') is-invalid @enderror"
                                    placeholder="Jelaskan alasan pembatalan retur supplier ini..."></textarea>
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
