<div>
    @php
        $fmtQty = fn (float $n): string => floor($n) == $n ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
        $canViewHpp = auth()->user()?->can('view_purchase_prices') ?? false;
        $nilaiOutput = $produksi->estimasi_nilai_output;
        $biayaBahan = $produksi->estimasi_biaya_bahan;
        $totalQtyOutput = (float) $produksi->details->sum('jumlah');
        $batchMeta = \App\Http\Controllers\Production\ProduksiPrintController::parseBatchMeta($produksi->catatan);
    @endphp

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-lg-center mb-3 mb-md-4 flex-column flex-lg-row gap-2">
        <div class="min-w-0">
            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                <h4 class="fw-bold mb-0 text-dark font-monospace">{{ $produksi->no_produksi }}</h4>
                @if ($produksi->trashed())
                    <span class="badge bg-danger text-white">
                        <i class="bi bi-x-circle me-1"></i>DIBATALKAN
                    </span>
                @else
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-check-circle me-1"></i>Selesai &bull; Stok Masuk
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0">
                Dicatat pada {{ $produksi->created_at->format('d/m/Y H:i') }} oleh {{ $produksi->user->name ?? ($produksi->creator->name ?? 'Sistem') }}
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap w-100 w-lg-auto flex-shrink-0 no-print">
            <a href="{{ route('produksi.index') }}" class="btn btn-outline-secondary px-2 px-sm-3 flex-fill flex-lg-grow-0 text-nowrap">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
            <a href="{{ route('produksi.print.bukti', $produksi->id) }}" target="_blank" class="btn btn-outline-dark px-2 px-sm-3 flex-fill flex-lg-grow-0 text-nowrap">
                <i class="bi bi-printer me-1"></i>Cetak Bukti A4
            </a>
            @can('create', \App\Domains\Production\Models\Produksi::class)
                <a href="{{ route('produksi.create', ['duplicate_id' => $produksi->id]) }}" class="btn btn-outline-primary px-2 px-sm-3 flex-fill flex-lg-grow-0 text-nowrap">
                    <i class="bi bi-copy me-1"></i>Duplikat Batch
                </a>
            @endcan
            @if (! $produksi->trashed())
                @can('delete', $produksi)
                    <button type="button" wire:click="openCancelModal" class="btn btn-outline-danger px-2 px-sm-3 flex-fill flex-lg-grow-0 text-nowrap">
                        <i class="bi bi-x-circle me-1"></i>Batalkan
                    </button>
                @endcan
            @endif
        </div>
    </div>

    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Summary Info Cards -->
    <div class="row g-3 mb-3 mb-md-4">
        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <div class="p-2 bg-primary-subtle text-primary rounded-3 me-3 flex-shrink-0">
                            <i class="bi bi-building fs-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small d-block" style="font-size: 0.74rem;">Gudang Penyimpanan Output</span>
                            <h6 class="fw-bold mb-0 text-truncate">{{ $produksi->gudang->nama_gudang ?? '-' }}</h6>
                        </div>
                    </div>
                    <p class="text-muted small mb-1">
                        <i class="bi bi-geo-alt me-1"></i>{{ $produksi->gudang->lokasi ?? 'Lokasi gudang belum diisi' }}
                    </p>
                    @if ($produksi->gudang?->kontak)
                        <p class="text-muted small mb-0">
                            <i class="bi bi-telephone me-1"></i>{{ $produksi->gudang->kontak }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <div class="p-2 bg-info-subtle text-info-emphasis rounded-3 me-3 flex-shrink-0">
                            <i class="bi bi-calendar-check fs-5"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="text-muted small d-block" style="font-size: 0.74rem;">Tanggal &amp; Keterangan Batch</span>
                            <h6 class="fw-bold mb-0">{{ $produksi->tanggal->format('d/m/Y') }}</h6>
                        </div>
                    </div>
                    @if (filled($batchMeta['shift']) || filled($batchMeta['penanggung_jawab']))
                        <div class="d-flex flex-wrap gap-1 mb-2">
                            @if (filled($batchMeta['shift']))
                                <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">
                                    <i class="bi bi-clock me-1 text-primary"></i>{{ $batchMeta['shift'] }}
                                </span>
                            @endif
                            @if (filled($batchMeta['penanggung_jawab']))
                                <span class="badge bg-light text-dark border" style="font-size: 0.72rem;">
                                    <i class="bi bi-people me-1 text-success"></i>{{ $batchMeta['penanggung_jawab'] }}
                                </span>
                            @endif
                        </div>
                    @endif
                    <p class="text-dark small mb-0">{{ filled($batchMeta['catatan']) ? $batchMeta['catatan'] : 'Tidak ada catatan khusus' }}</p>
                </div>
            </div>
        </div>

        <div class="col-md-12 col-lg-4">
            <div class="card border-0 shadow-sm h-100 {{ $produksi->trashed() ? 'bg-secondary' : 'bg-success' }} text-white">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    @if ($canViewHpp)
                        <div>
                            <span class="text-white-50 small text-uppercase fw-semibold" style="font-size: 0.72rem;">Estimasi Nilai Barang Jadi (HPP)</span>
                            <h3 class="fw-bold mb-0 mt-1 font-monospace">
                                Rp {{ number_format($nilaiOutput, 0, ',', '.') }}
                            </h3>
                        </div>
                        <div class="mt-3 pt-2 border-top border-white-50 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Total Output Barang Jadi:</span>
                                <span class="fw-bold">{{ $produksi->details->count() }} jenis ({{ $fmtQty($totalQtyOutput) }} unit)</span>
                            </div>
                            @if ($produksi->bahanMutations->isNotEmpty())
                                <div class="d-flex justify-content-between">
                                    <span>Biaya Bahan Baku Gudang:</span>
                                    <span class="fw-bold font-monospace">Rp {{ number_format($biayaBahan, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    @else
                        <div>
                            <span class="text-white-50 small text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Output Barang Jadi</span>
                            <h3 class="fw-bold mb-0 mt-1 font-monospace">
                                +{{ $fmtQty($totalQtyOutput) }} Unit
                            </h3>
                        </div>
                        <div class="mt-3 pt-2 border-top border-white-50 small">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Jumlah Varian Produk:</span>
                                <span class="fw-bold">{{ $produksi->details->count() }} jenis</span>
                            </div>
                            @if ($produksi->bahanMutations->isNotEmpty())
                                <div class="d-flex justify-content-between">
                                    <span>Bahan Baku Dipotong:</span>
                                    <span class="fw-bold">{{ $produksi->bahanMutations->count() }} jenis bahan</span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Output Finished Goods Table -->
    <div class="card border-0 shadow-sm mb-3 mb-md-4 overflow-hidden">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="card-title fw-bold mb-0 text-primary">
                <i class="bi bi-box-seam me-1"></i>Rincian Barang Jadi yang Masuk (Produksi Masuk)
            </h6>
            <span class="badge bg-success-subtle text-success border border-success-subtle">
                +{{ $produksi->details->count() }} Item Produk
            </span>
        </div>
        <div class="card-body p-0">
            <!-- Mobile Card List View (< 768px) -->
            <div class="d-md-none">
                @foreach ($produksi->details as $index => $detail)
                    @php
                        $p = $detail->produk;
                        $qty = (float) $detail->jumlah;
                        $hpp = (float) ($p?->harga_beli ?: $p?->harga_jual ?: 0);
                        $subtotal = $qty * $hpp;
                        $konv = ($p && $qty > 0) ? $p->getKonversiFisik($qty) : null;
                    @endphp
                    <div class="p-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div class="min-w-0">
                                <div class="fw-bold text-dark">{{ $p->nama ?? '-' }}</div>
                                <div class="d-flex align-items-center flex-wrap gap-1 mt-1" style="font-size: 0.72rem;">
                                    <span class="badge bg-light text-secondary border font-monospace">{{ $p->kode_katalog ?? 'Tanpa SKU' }}</span>
                                    <span class="badge bg-light text-dark border">{{ $p->kategori->nama_kategori ?? '-' }}</span>
                                    @if ($p?->merek)
                                        <span class="badge bg-secondary-subtle text-secondary">{{ $p->merek->nama_merek }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace flex-shrink-0 text-nowrap">
                                +{{ $fmtQty($qty) }} {{ $p?->satuan?->label() ?? '' }}
                            </span>
                        </div>
                        @if ($konv && ! empty($konv['has_conversion']))
                            <div class="mb-2">
                                <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.68rem;">
                                    {{ $konv['badge_text'] }}
                                </span>
                            </div>
                        @endif
                        @if ($canViewHpp)
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                <span class="text-muted">HPP: Rp {{ number_format($hpp, 0, ',', '.') }}</span>
                                <span class="fw-bold text-dark font-monospace">Subtotal: Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
                <div class="p-3 bg-success-subtle d-flex justify-content-between align-items-center">
                    <span class="fw-bold text-dark small">Total Output ({{ $fmtQty($totalQtyOutput) }} Unit)</span>
                    @if ($canViewHpp)
                        <span class="fw-bold text-success font-monospace fs-6">Rp {{ number_format($nilaiOutput, 0, ',', '.') }}</span>
                    @else
                        <span class="fw-bold text-success font-monospace">+{{ $fmtQty($totalQtyOutput) }} Unit</span>
                    @endif
                </div>
            </div>

            <!-- Desktop Table View (>= 768px) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                            <th class="ps-3 py-3" style="width: 40px;">#</th>
                            <th class="py-3">Produk &amp; SKU</th>
                            <th class="py-3 text-nowrap">Kategori &amp; Merek</th>
                            @if ($canViewHpp)
                                <th class="text-end py-3 text-nowrap">HPP Satuan</th>
                            @endif
                            <th class="text-end py-3 text-nowrap">Jumlah Output</th>
                            @if ($canViewHpp)
                                <th class="text-end pe-3 py-3 text-nowrap">Subtotal Nilai (HPP)</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($produksi->details as $index => $detail)
                            @php
                                $p = $detail->produk;
                                $qty = (float) $detail->jumlah;
                                $hpp = (float) ($p?->harga_beli ?: $p?->harga_jual ?: 0);
                                $subtotal = $qty * $hpp;
                                $konv = ($p && $qty > 0) ? $p->getKonversiFisik($qty) : null;
                            @endphp
                            <tr>
                                <td class="ps-3 text-muted small">{{ $index + 1 }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $p->nama ?? '-' }}</div>
                                    <small class="text-muted font-monospace">{{ $p->kode_katalog ?? 'Tanpa SKU' }}</small>
                                    @if ($p?->ukuran)
                                        <small class="text-muted ms-1">&bull; {{ $p->ukuran }}</small>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge bg-light text-dark border me-1">
                                        {{ $p->kategori->nama_kategori ?? '-' }}
                                    </span>
                                    <small class="text-muted">{{ $p->merek->nama_merek ?? '-' }}</small>
                                </td>
                                @if ($canViewHpp)
                                    <td class="text-end text-muted font-monospace text-nowrap">
                                        Rp {{ number_format($hpp, 0, ',', '.') }}
                                    </td>
                                @endif
                                <td class="text-end fw-bold text-success font-monospace text-nowrap {{ ! $canViewHpp ? 'pe-3' : '' }}">
                                    +{{ $fmtQty($qty) }}
                                    <span class="text-muted fw-normal small">{{ $p?->satuan?->label() ?? '' }}</span>
                                    @if ($konv && ! empty($konv['has_conversion']))
                                        <div class="small fw-normal mt-1">
                                            <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.68rem;">
                                                {{ $konv['badge_text'] }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                @if ($canViewHpp)
                                    <td class="text-end pe-3 fw-bold text-dark font-monospace text-nowrap">
                                        Rp {{ number_format($subtotal, 0, ',', '.') }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr class="table-success">
                            <td colspan="{{ $canViewHpp ? 4 : 3 }}" class="text-end fw-bold">Total Barang Jadi Dihasilkan:</td>
                            <td class="text-end fw-bold text-success font-monospace text-nowrap {{ ! $canViewHpp ? 'pe-3' : '' }}">+{{ $fmtQty($totalQtyOutput) }} Unit</td>
                            @if ($canViewHpp)
                                <td class="text-end pe-3 fw-bold text-success font-monospace text-nowrap">Rp {{ number_format($nilaiOutput, 0, ',', '.') }}</td>
                            @endif
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Raw Materials Consumed Table (if any) -->
    @if ($produksi->bahanMutations->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4 overflow-hidden">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="card-title fw-bold mb-0 text-warning-emphasis">
                    <i class="bi bi-layers-half me-1"></i>Rincian Bahan Baku Gudang yang Terpakai (Pemakaian Internal)
                </h6>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                    {{ $produksi->bahanMutations->count() }} Jenis Bahan Baku
                </span>
            </div>
            <div class="card-body p-0">
                <!-- Mobile Card List View (< 768px) -->
                <div class="d-md-none">
                    @foreach ($produksi->bahanMutations as $mIndex => $mutasi)
                        @php
                            $mp = $mutasi->produk;
                            $mQty = abs((float) $mutasi->jumlah);
                            $mHpp = (float) ($mp?->harga_beli ?: 0);
                            $mSub = $mQty * $mHpp;
                        @endphp
                        <div class="p-3 border-bottom">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark">{{ $mp->nama ?? '-' }}</div>
                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1" style="font-size: 0.72rem;">
                                        <span class="badge bg-light text-secondary border font-monospace">{{ $mp->kode_katalog ?? '-' }}</span>
                                        <span class="badge bg-light text-dark border">{{ $mp->kategori->nama_kategori ?? '-' }}</span>
                                    </div>
                                </div>
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace flex-shrink-0 text-nowrap">
                                    -{{ $fmtQty($mQty) }} {{ $mp?->satuan?->label() ?? '' }}
                                </span>
                            </div>
                            @if ($canViewHpp)
                                <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                    <span class="text-muted">HPP: Rp {{ number_format($mHpp, 0, ',', '.') }}</span>
                                    <span class="fw-bold text-danger font-monospace">Biaya: Rp {{ number_format($mSub, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                    @if ($canViewHpp)
                        <div class="p-3 bg-warning-subtle d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark small">Total Biaya Bahan Baku Terpakai:</span>
                            <span class="fw-bold text-danger font-monospace fs-6">Rp {{ number_format($biayaBahan, 0, ',', '.') }}</span>
                        </div>
                    @endif
                </div>

                <!-- Desktop Table View (>= 768px) -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                                <th class="ps-3 py-3" style="width: 40px;">#</th>
                                <th class="py-3">Bahan Baku &amp; SKU</th>
                                <th class="py-3 text-nowrap">Kategori</th>
                                @if ($canViewHpp)
                                    <th class="text-end py-3 text-nowrap">HPP Satuan</th>
                                @endif
                                <th class="text-end py-3 text-nowrap {{ ! $canViewHpp ? 'pe-3' : '' }}">Jumlah Dipakai</th>
                                @if ($canViewHpp)
                                    <th class="text-end pe-3 py-3 text-nowrap">Subtotal Biaya Bahan</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($produksi->bahanMutations as $mIndex => $mutasi)
                                @php
                                    $mp = $mutasi->produk;
                                    $mQty = abs((float) $mutasi->jumlah);
                                    $mHpp = (float) ($mp?->harga_beli ?: 0);
                                    $mSub = $mQty * $mHpp;
                                @endphp
                                <tr>
                                    <td class="ps-3 text-muted small">{{ $mIndex + 1 }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $mp->nama ?? '-' }}</div>
                                        <small class="text-muted font-monospace">{{ $mp->kode_katalog ?? '-' }}</small>
                                    </td>
                                    <td class="text-nowrap">
                                        <span class="badge bg-light text-dark border">
                                            {{ $mp->kategori->nama_kategori ?? '-' }}
                                        </span>
                                    </td>
                                    @if ($canViewHpp)
                                        <td class="text-end text-muted font-monospace text-nowrap">
                                            Rp {{ number_format($mHpp, 0, ',', '.') }}
                                        </td>
                                    @endif
                                    <td class="text-end fw-bold text-danger font-monospace text-nowrap {{ ! $canViewHpp ? 'pe-3' : '' }}">
                                        -{{ $fmtQty($mQty) }}
                                        <span class="text-muted fw-normal small">{{ $mp?->satuan?->label() ?? '' }}</span>
                                    </td>
                                    @if ($canViewHpp)
                                        <td class="text-end pe-3 fw-bold text-danger font-monospace text-nowrap">
                                            Rp {{ number_format($mSub, 0, ',', '.') }}
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        @if ($canViewHpp)
                            <tfoot class="table-light">
                                <tr class="table-warning">
                                    <td colspan="5" class="text-end fw-bold">Total Biaya Bahan Baku Terpakai:</td>
                                    <td class="text-end pe-3 fw-bold text-danger font-monospace text-nowrap">Rp {{ number_format($biayaBahan, 0, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Cancel Produksi -->
    @if ($isCancelModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-danger">
                    <div class="modal-header bg-danger-subtle text-danger">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Pembatalan Produksi
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeCancelModal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">
                            Apakah Anda yakin ingin membatalkan catatan produksi <strong>{{ $produksi->no_produksi }}</strong>?
                        </p>
                        <div class="alert alert-warning py-2 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Tindakan ini akan <strong>menarik kembali (mengurangi) stok barang jadi</strong> yang telah masuk ke <strong>{{ $produksi->gudang->nama_gudang ?? 'Gudang' }}</strong>
                            @if ($produksi->bahanMutations->isNotEmpty())
                                dan <strong>mengembalikan stok bahan baku</strong> yang telah dipotong.
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeCancelModal">Batal</button>
                        <button type="button" class="btn btn-danger fw-bold" wire:click="cancel" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="cancel">
                                <i class="bi bi-trash me-1"></i>Ya, Batalkan Produksi
                            </span>
                            <span wire:loading wire:target="cancel">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                Memproses...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
