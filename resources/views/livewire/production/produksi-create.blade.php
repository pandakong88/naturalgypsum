<div>
    @php
        $fmtQty = fn (float $n): string => floor($n) == $n ? number_format($n, 0, ',', '.') : number_format($n, 2, ',', '.');
        $canViewHpp = auth()->user()?->can('view_purchase_prices') ?? false;

        $totalOutputUnits = 0.0;
        $totalEstimasiOutputRp = 0.0;
        foreach ($items as $it) {
            $pId = (int) ($it['produk_id'] ?? 0);
            $qty = (float) ($it['jumlah'] ?? 0);
            if ($pId > 0 && $qty > 0) {
                $totalOutputUnits += $qty;
                $hpp = $selectedProductsMap[$pId]['hpp'] ?? 0;
                $totalEstimasiOutputRp += ($qty * $hpp);
            }
        }

        $totalMaterialUnits = 0.0;
        $totalEstimasiMaterialRp = 0.0;
        if ($useMaterials) {
            foreach ($materials as $mat) {
                $mId = (int) ($mat['produk_id'] ?? 0);
                $mQty = (float) ($mat['jumlah'] ?? 0);
                if ($mId > 0 && $mQty > 0) {
                    $totalMaterialUnits += $mQty;
                    $mHpp = $selectedProductsMap[$mId]['hpp'] ?? 0;
                    $totalEstimasiMaterialRp += ($mQty * $mHpp);
                }
            }
        }
    @endphp

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center mb-3 mb-md-4 flex-column flex-md-row gap-2">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1 text-dark">Catat Hasil Produksi</h4>
            <p class="text-muted small mb-0">Tambahkan stok barang jadi hasil workshop ke gudang (beserta pemotongan bahan baku opsional).</p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
            <a href="{{ route('produksi.index') }}" class="btn btn-outline-secondary px-3 d-inline-flex align-items-center justify-content-center gap-1 flex-fill flex-md-grow-0 text-nowrap">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>
        </div>
    </div>

    @if ($duplicatedFromNo)
        <div class="alert alert-info border-0 border-start border-4 border-info shadow-sm py-2 px-3 mb-3 d-flex align-items-center gap-2 small">
            <i class="bi bi-copy text-info fs-5 flex-shrink-0"></i>
            <div>
                Menyalin susunan barang &amp; bahan baku dari batch <strong class="font-monospace">{{ $duplicatedFromNo }}</strong>. Silakan sesuaikan jumlah hasil produksi hari ini lalu simpan.
            </div>
        </div>
    @endif

    @error('general')
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @enderror

    @if ($errors->any() && ! $errors->has('general'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <h6 class="alert-heading fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Terdapat kesalahan pengisian:</h6>
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form wire:submit="save">
        <!-- Header Information Card (Balanced 2x2 on Tablet, 4-Col on XL) -->
        <div class="card border-0 shadow-sm mb-3 mb-md-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-info-circle me-1"></i>Informasi Batch &amp; Gudang Produksi
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-3">
                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label fw-semibold mb-1 small">Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="form-control @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label fw-semibold mb-1 small">Gudang Produksi / Tujuan <span class="text-danger">*</span></label>
                        <select wire:model.live="gudang_id" class="form-select @error('gudang_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @error('gudang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label fw-semibold mb-1 small">Shift / Sesi Produksi</label>
                        <select wire:model="shift" class="form-select">
                            <option value="">-- Pilih Shift (Opsional) --</option>
                            <option value="Shift Pagi">Shift Pagi</option>
                            <option value="Shift Siang">Shift Siang</option>
                            <option value="Shift Malam / Lembur">Shift Malam / Lembur</option>
                            <option value="Borongan Harian">Borongan Harian</option>
                        </select>
                    </div>

                    <div class="col-sm-6 col-xl-3">
                        <label class="form-label fw-semibold mb-1 small">Kepala Tukang / Pelaksana</label>
                        <input type="text" wire:model="penanggung_jawab" class="form-control" placeholder="Contoh: Tim Cetak Pak Budi">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold mb-1 small">Catatan / Keterangan Batch</label>
                        <input type="text" wire:model="catatan" class="form-control" placeholder="Catatan kualitas cetakan / nomor batch / keterangan tambahan...">
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 1: Output Barang Jadi -->
        <div class="card border-0 shadow-sm mb-3 mb-md-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-start align-items-sm-center flex-column flex-sm-row gap-2 mb-3">
                    <div class="min-w-0">
                        <h6 class="card-title fw-bold mb-0 text-primary">
                            <i class="bi bi-box-seam me-1"></i>1. Rincian Barang Jadi yang Dihasilkan (Stok Masuk)
                        </h6>
                        <small class="text-muted">Ketik nama produk di bawah atau pilih banyak sekaligus dari katalog.</small>
                    </div>
                    <div class="d-flex gap-2 w-100 w-sm-auto flex-shrink-0">
                        @if (count($items) > 0)
                            <button type="button" wire:click="clearAllItems" wire:confirm="Yakin ingin mengosongkan semua baris barang?" class="btn btn-sm btn-outline-danger flex-fill flex-sm-grow-0 text-nowrap">
                                <i class="bi bi-trash3 me-1"></i>Kosongkan
                            </button>
                        @endif
                        <button type="button" wire:click="openCatalogModal('output')" class="btn btn-sm btn-primary flex-fill flex-sm-grow-0 text-nowrap">
                            <i class="bi bi-grid-3x3-gap me-1"></i>+ Pilih dari Katalog
                        </button>
                    </div>
                </div>

                <!-- Quick Product Search Bar -->
                <div class="position-relative">
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="quickSearchOutput"
                            class="form-control"
                            placeholder="Cari cepat produk atau SKU (contoh: 'Vifon', 'Lis', 'Ornamen')..."
                        >
                        @if (filled($quickSearchOutput))
                            <button type="button" wire:click="$set('quickSearchOutput', '')" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        @endif
                    </div>

                    <!-- Quick Search Results Dropdown -->
                    @if (filled($quickSearchOutput) && count($outputSearchResults) > 0)
                        <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border border-primary" style="max-height: 280px; overflow-y: auto;">
                            @foreach ($outputSearchResults as $sp)
                                <button
                                    type="button"
                                    wire:click="quickAddOutputProduct({{ $sp->id }})"
                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 small"
                                >
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        @if ($sp->foto_url)
                                            <img src="{{ $sp->foto_url }}" alt="{{ $sp->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;" loading="lazy">
                                        @else
                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <strong class="text-dark text-truncate d-block">{{ $sp->nama }}</strong>
                                            <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                                <span class="badge bg-light text-secondary border font-monospace me-1">{{ $sp->kode_katalog ?? 'No SKU' }}</span>
                                                {{ $sp->kategori?->nama_kategori ?? '-' }} &bull; {{ $sp->merek?->nama_merek ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0 ms-2 text-nowrap">
                                        <span class="badge bg-light text-dark border">{{ $sp->satuan->label() }}</span>
                                        @if ($canViewHpp)
                                            <span class="fw-bold text-primary font-monospace ms-1">Rp {{ number_format((float) $sp->harga_beli, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @elseif (filled($quickSearchOutput))
                        <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3">
                            <div class="list-group-item py-3 px-3 text-center text-muted small">
                                Produk dengan kata kunci '<strong>{{ $quickSearchOutput }}</strong>' tidak ditemukan.
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card-body p-0">
                @if (empty($items))
                    <div class="text-center py-5 px-3 text-muted">
                        <div class="mb-2">
                            <i class="bi bi-box-seam display-6 text-secondary opacity-50"></i>
                        </div>
                        <h6 class="fw-semibold text-dark">Belum ada barang jadi dalam daftar hasil produksi</h6>
                        <p class="small text-muted mb-3">
                            Ketik nama produk di kolom pencarian di atas atau klik tombol katalog untuk memilih beberapa produk sekaligus.
                        </p>
                        <button type="button" wire:click="openCatalogModal('output')" class="btn btn-sm btn-primary">
                            <i class="bi bi-grid-3x3-gap me-1"></i>Buka Katalog Produk
                        </button>
                    </div>
                @else
                    <!-- Dedicated Mobile Output Item Cards (< 768px) -->
                    <div class="d-md-none">
                        @foreach ($items as $index => $item)
                            @php
                                $pId = (int) ($item['produk_id'] ?? 0);
                                $pInfo = $selectedProductsMap[$pId] ?? null;
                                $pModel = $pInfo['model'] ?? null;
                                $qty = (float) ($item['jumlah'] ?? 0);
                                $konv = ($pModel && $qty > 0) ? $pModel->getKonversiFisik($qty) : null;
                                $rowHpp = $pInfo['hpp'] ?? 0;
                                $rowSubtotal = $qty * $rowHpp;
                            @endphp
                            <div class="p-3 border-bottom" wire:key="prod-output-mob-{{ $index }}-{{ $pId }}">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    @if ($pModel?->foto_url)
                                        <img src="{{ $pModel->foto_url }}" alt="{{ $pModel->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 40px; height: 40px; cursor: pointer;" wire:click.stop="openImageModal({{ $pModel->id }})">
                                    @else
                                        <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 40px; height: 40px;">
                                            <i class="bi bi-image"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-grow-1">
                                        @if ($pModel)
                                            <div class="fw-bold text-dark small" style="line-height: 1.3;">{{ $pModel->nama }}</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                @if (! empty($pModel->kode_katalog))
                                                    <span class="badge bg-light text-secondary border font-monospace">{{ $pModel->kode_katalog }}</span>
                                                @endif
                                                <span class="text-muted">Stok: <strong>{{ $fmtQty((float) ($pInfo['stok'] ?? 0)) }}</strong></span>
                                            </div>
                                        @else
                                            <button type="button" wire:click="openCatalogModal('output', {{ $index }})" class="btn btn-outline-primary btn-sm">
                                                Pilih Produk...
                                            </button>
                                        @endif
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        <button type="button" wire:click="openCatalogModal('output', {{ $index }})" class="btn btn-sm btn-light border" title="Ganti produk">
                                            <i class="bi bi-arrow-repeat"></i>
                                        </button>
                                        <button type="button" wire:click="removeItem({{ $index }})" class="btn btn-sm btn-outline-danger" title="Hapus baris">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group flex-grow-1">
                                        <input
                                            type="number"
                                            step="any"
                                            min="0.001"
                                            wire:model.live.debounce.300ms="items.{{ $index }}.jumlah"
                                            class="form-control text-end fw-bold font-monospace @error('items.' . $index . '.jumlah') is-invalid @enderror"
                                            placeholder="0"
                                        >
                                        <span class="input-group-text bg-light text-muted small">
                                            {{ $pModel?->satuan?->label() ?? 'Unit' }}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="openRollConverter({{ $index }})"
                                        class="btn btn-outline-secondary flex-shrink-0"
                                        title="Kalkulator Kemasan"
                                    >
                                        <i class="bi bi-calculator"></i>
                                    </button>
                                </div>

                                @if (($konv && ! empty($konv['has_conversion'])) || $canViewHpp)
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-1 mt-2 pt-2 border-top small">
                                        <div>
                                            @if ($konv && ! empty($konv['has_conversion']))
                                                <span class="badge bg-secondary-subtle text-secondary border font-monospace" style="font-size: 0.7rem;">{{ $konv['badge_text'] }}</span>
                                            @elseif ($canViewHpp)
                                                <span class="text-muted" style="font-size: 0.72rem;">HPP: Rp {{ number_format($rowHpp, 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                        @if ($canViewHpp)
                                            <span class="fw-bold text-dark font-monospace">Rp {{ number_format($rowSubtotal, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                @endif
                                @error('items.' . $index . '.jumlah')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <!-- Desktop & Tablet Output Table (>= 768px, Zero Overflow at 1024px) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                                    <th class="ps-3 py-3 text-center" style="width: 36px;">#</th>
                                    <th class="py-3">Produk / Motif Barang Jadi</th>
                                    <th class="py-3 text-nowrap" style="width: 195px;">Kuantitas Output <span class="text-danger">*</span></th>
                                    @if ($canViewHpp)
                                        <th class="text-end py-3 text-nowrap" style="width: 135px;">Nilai Output (HPP)</th>
                                    @endif
                                    <th class="text-center pe-3 py-3" style="width: 56px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $index => $item)
                                    @php
                                        $pId = (int) ($item['produk_id'] ?? 0);
                                        $pInfo = $selectedProductsMap[$pId] ?? null;
                                        $pModel = $pInfo['model'] ?? null;
                                        $qty = (float) ($item['jumlah'] ?? 0);
                                        $konv = ($pModel && $qty > 0) ? $pModel->getKonversiFisik($qty) : null;
                                        $rowHpp = $pInfo['hpp'] ?? 0;
                                        $rowSubtotal = $qty * $rowHpp;
                                    @endphp
                                    <tr wire:key="prod-output-row-{{ $index }}-{{ $pId }}">
                                        <td class="ps-3 text-center text-muted small">{{ $index + 1 }}</td>

                                        <td style="min-width: 210px;">
                                            @if ($pModel)
                                                <div class="d-flex align-items-start gap-2">
                                                    <div class="flex-shrink-0">
                                                        @if ($pModel->foto_url)
                                                            <img
                                                                src="{{ $pModel->foto_url }}"
                                                                alt="{{ $pModel->nama }}"
                                                                class="rounded border object-fit-cover"
                                                                style="width: 38px; height: 38px; cursor: pointer;"
                                                                loading="lazy"
                                                                wire:click.stop="openImageModal({{ $pModel->id }})"
                                                                title="Klik untuk perbesar foto"
                                                            >
                                                        @else
                                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width: 38px; height: 38px;">
                                                                <i class="bi bi-image"></i>
                                                            </div>
                                                        @endif
                                                    </div>

                                                    <div class="min-w-0 flex-grow-1">
                                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                                            <div class="fw-bold text-dark small" style="line-height: 1.3;">{{ $pModel->nama }}</div>
                                                            <button
                                                                type="button"
                                                                wire:click="openCatalogModal('output', {{ $index }})"
                                                                class="btn btn-link btn-sm p-0 text-secondary text-decoration-none flex-shrink-0 text-nowrap"
                                                                style="font-size: 0.72rem;"
                                                                title="Ganti produk pada baris ini"
                                                            >
                                                                <i class="bi bi-arrow-repeat me-1"></i>Ganti
                                                            </button>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-1 mt-1 flex-wrap" style="font-size: 0.72rem;">
                                                            @if (! empty($pModel->kode_katalog))
                                                                <span class="badge bg-light text-secondary border font-monospace">{{ $pModel->kode_katalog }}</span>
                                                            @endif
                                                            @if ($pModel->kategori)
                                                                <span class="badge bg-light text-dark border">{{ $pModel->kategori->nama_kategori }}</span>
                                                            @endif
                                                            <span class="text-muted text-nowrap">
                                                                <i class="bi bi-box me-1"></i>Stok: <strong>{{ $fmtQty((float) ($pInfo['stok'] ?? 0)) }}</strong>
                                                            </span>
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <button type="button" wire:click="openCatalogModal('output', {{ $index }})" class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-grid-3x3-gap me-1"></i>Pilih Produk dari Katalog...
                                                </button>
                                            @endif
                                            @error('items.' . $index . '.produk_id')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </td>

                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <div class="input-group input-group-sm">
                                                    <input
                                                        type="number"
                                                        step="any"
                                                        min="0.001"
                                                        wire:model.live.debounce.300ms="items.{{ $index }}.jumlah"
                                                        class="form-control text-end fw-bold font-monospace px-2 @error('items.' . $index . '.jumlah') is-invalid @enderror"
                                                        placeholder="0"
                                                        style="min-width: 72px;"
                                                    >
                                                    <span class="input-group-text bg-light text-muted px-2 text-nowrap" style="font-size: 0.72rem;">
                                                        {{ $pModel?->satuan?->value ?? 'unit' }}
                                                    </span>
                                                </div>
                                                <button
                                                    type="button"
                                                    wire:click="openRollConverter({{ $index }})"
                                                    class="btn btn-outline-secondary btn-sm flex-shrink-0"
                                                    title="Kalkulator Konversi Kemasan ({{ $pModel?->kemasan ?: 'Dus/Roll' }})"
                                                >
                                                    <i class="bi bi-calculator"></i>
                                                </button>
                                            </div>
                                            @if ($konv && ! empty($konv['has_conversion']))
                                                <div class="mt-1">
                                                    <span class="badge bg-secondary-subtle text-secondary border font-monospace" style="font-size: 0.68rem;">
                                                        {{ $konv['badge_text'] }}
                                                    </span>
                                                </div>
                                            @endif
                                            @error('items.' . $index . '.jumlah')
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </td>

                                        @if ($canViewHpp)
                                            <td class="text-end text-nowrap">
                                                <div class="fw-bold text-dark font-monospace small">
                                                    Rp {{ number_format($rowSubtotal, 0, ',', '.') }}
                                                </div>
                                                <div class="text-muted font-monospace" style="font-size: 0.7rem;">
                                                    @ Rp {{ number_format($rowHpp, 0, ',', '.') }}
                                                </div>
                                            </td>
                                        @endif

                                        <td class="text-center pe-3">
                                            <button type="button" wire:click="removeItem({{ $index }})" class="btn btn-sm btn-outline-danger" title="Hapus baris">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Clean Responsive Summary Bar (Replaces broken mobile tfoot!) -->
                    <div class="p-3 bg-success-subtle bg-opacity-50 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="small fw-semibold text-dark">
                            Total Barang Jadi Masuk: <span class="badge bg-success text-white font-monospace ms-1">{{ count($items) }} jenis &bull; +{{ $fmtQty($totalOutputUnits) }} Unit</span>
                        </div>
                        @if ($canViewHpp)
                            <div class="fw-bold text-success font-monospace fs-6">
                                Estimasi Nilai (HPP): Rp {{ number_format($totalEstimasiOutputRp, 0, ',', '.') }}
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- Section 2: Optional Raw Materials Consumed (Pemakaian Internal) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-start align-items-sm-center flex-column flex-sm-row gap-2">
                <div class="min-w-0">
                    <h6 class="fw-bold mb-0 text-warning-emphasis">
                        <i class="bi bi-layers-half me-1"></i>2. Pemakaian Bahan Baku dari Gudang (Opsional)
                    </h6>
                    <small class="text-muted">Aktifkan jika produksi mengambil bahan baku dari gudang yang sama untuk dipotong stoknya (Pemakaian Internal).</small>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 w-100 w-sm-auto justify-content-between justify-content-sm-end">
                    @if ($useMaterials)
                        <button type="button" wire:click="openCatalogModal('material')" class="btn btn-sm btn-warning text-dark fw-semibold text-nowrap">
                            <i class="bi bi-grid-3x3-gap me-1"></i>+ Pilih Bahan
                        </button>
                    @endif
                    <div class="form-check form-switch mb-0 text-nowrap">
                        <input class="form-check-input" type="checkbox" role="switch" id="useMaterialsSwitch" wire:click="toggleUseMaterials" @checked($useMaterials)>
                        <label class="form-check-label fw-semibold small" for="useMaterialsSwitch">
                            {{ $useMaterials ? 'Aktif' : 'Catat Bahan Baku' }}
                        </label>
                    </div>
                </div>
            </div>

            @if ($useMaterials)
                <div class="card-body p-0 border-top">
                    <!-- Quick Search for Raw Materials -->
                    <div class="p-3 bg-light border-bottom">
                        <div class="position-relative">
                            <div class="input-group">
                                <span class="input-group-text bg-warning text-dark"><i class="bi bi-search"></i></span>
                                <input
                                    type="text"
                                    wire:model.live.debounce.250ms="quickSearchMaterial"
                                    class="form-control"
                                    placeholder="Ketik nama bahan baku atau SKU untuk tambah cepat..."
                                >
                                @if (filled($quickSearchMaterial))
                                    <button type="button" wire:click="$set('quickSearchMaterial', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>

                            @if (filled($quickSearchMaterial) && count($materialSearchResults) > 0)
                                <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border border-warning" style="max-height: 260px; overflow-y: auto;">
                                    @foreach ($materialSearchResults as $mp)
                                        <button
                                            type="button"
                                            wire:click="quickAddMaterialProduct({{ $mp->id }})"
                                            class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 small"
                                        >
                                            <div class="d-flex align-items-center gap-2 min-w-0">
                                                @if ($mp->foto_url)
                                                    <img src="{{ $mp->foto_url }}" alt="{{ $mp->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;">
                                                @else
                                                    <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                        <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <strong class="text-dark text-truncate d-block">{{ $mp->nama }}</strong>
                                                    <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                                        <span class="badge bg-light text-secondary border font-monospace me-1">{{ $mp->kode_katalog ?? 'No SKU' }}</span>
                                                        {{ $mp->kategori?->nama_kategori ?? '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="btn btn-sm btn-warning py-0 px-2 text-nowrap flex-shrink-0 ms-2">
                                                <i class="bi bi-plus-lg me-1"></i>Pakai
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    @if (empty($materials))
                        <div class="text-center py-4 px-3 text-muted">
                            <p class="small mb-2">Belum ada bahan baku yang dipilih.</p>
                            <button type="button" wire:click="openCatalogModal('material')" class="btn btn-sm btn-outline-warning text-dark">
                                <i class="bi bi-grid-3x3-gap me-1"></i>Pilih Bahan Baku dari Katalog
                            </button>
                        </div>
                    @else
                        <!-- Dedicated Mobile Material Cards (< 768px) -->
                        <div class="d-md-none">
                            @foreach ($materials as $mIdx => $mat)
                                @php
                                    $mId = (int) ($mat['produk_id'] ?? 0);
                                    $mInfo = $selectedProductsMap[$mId] ?? null;
                                    $mModel = $mInfo['model'] ?? null;
                                    $mStok = (float) ($mInfo['stok'] ?? 0);
                                    $mQty = (float) ($mat['jumlah'] ?? 0);
                                    $mHpp = (float) ($mInfo['hpp'] ?? 0);
                                    $mCost = $mQty * $mHpp;
                                    $isInsufficient = $mId > 0 && $mQty > $mStok;
                                @endphp
                                <div class="p-3 border-bottom" wire:key="prod-mat-mob-{{ $mIdx }}-{{ $mId }}">
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        @if ($mModel?->foto_url)
                                            <img src="{{ $mModel->foto_url }}" alt="{{ $mModel->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 40px; height: 40px;" wire:click.stop="openImageModal({{ $mModel->id }})">
                                        @else
                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 40px; height: 40px;">
                                                <i class="bi bi-image"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0 flex-grow-1">
                                            @if ($mModel)
                                                <div class="fw-bold text-dark small" style="line-height: 1.3;">{{ $mModel->nama }}</div>
                                                <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                    <span class="badge bg-light text-secondary border font-monospace">{{ $mModel->kode_katalog ?? 'No SKU' }}</span>
                                                    <span class="{{ $isInsufficient ? 'text-danger fw-bold' : 'text-muted' }}">
                                                        Stok: <strong>{{ $fmtQty($mStok) }}</strong>
                                                    </span>
                                                </div>
                                            @else
                                                <button type="button" wire:click="openCatalogModal('material', {{ $mIdx }})" class="btn btn-outline-warning text-dark btn-sm">
                                                    Pilih Bahan...
                                                </button>
                                            @endif
                                        </div>
                                        <div class="d-flex gap-1 flex-shrink-0">
                                            <button type="button" wire:click="openCatalogModal('material', {{ $mIdx }})" class="btn btn-sm btn-light border" title="Ganti bahan">
                                                <i class="bi bi-arrow-repeat"></i>
                                            </button>
                                            <button type="button" wire:click="removeMaterial({{ $mIdx }})" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="input-group">
                                        <input
                                            type="number"
                                            step="any"
                                            min="0"
                                            wire:model.live.debounce.250ms="materials.{{ $mIdx }}.jumlah"
                                            class="form-control text-end fw-bold font-monospace text-danger"
                                            placeholder="0"
                                        >
                                        <span class="input-group-text bg-light text-muted small">
                                            {{ $mModel?->satuan?->label() ?? 'Unit' }}
                                        </span>
                                    </div>
                                    @if ($isInsufficient)
                                        <small class="text-danger d-block mt-1" style="font-size: 0.72rem;">
                                            <i class="bi bi-exclamation-circle me-1"></i>Melebihi stok gudang saat ini ({{ $fmtQty($mStok) }})
                                        </small>
                                    @endif
                                    @if ($canViewHpp)
                                        <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                                            <span class="text-muted" style="font-size: 0.72rem;">HPP: Rp {{ number_format($mHpp, 0, ',', '.') }}</span>
                                            <span class="fw-bold text-danger font-monospace">Rp {{ number_format($mCost, 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- Desktop & Tablet Material Table (>= 768px, Zero Overflow & Clear Qty Input at 1024px) -->
                        <div class="table-responsive d-none d-md-block">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.72rem;">
                                        <th class="ps-3 py-3 text-center" style="width: 36px;">#</th>
                                        <th class="py-3">Bahan Baku yang Dipakai</th>
                                        <th class="py-3 text-nowrap" style="width: 175px;">Jumlah Terpakai</th>
                                        @if ($canViewHpp)
                                            <th class="text-end py-3 text-nowrap" style="width: 135px;">Biaya Bahan (HPP)</th>
                                        @endif
                                        <th class="text-center pe-3 py-3" style="width: 56px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($materials as $mIdx => $mat)
                                        @php
                                            $mId = (int) ($mat['produk_id'] ?? 0);
                                            $mInfo = $selectedProductsMap[$mId] ?? null;
                                            $mModel = $mInfo['model'] ?? null;
                                            $mStok = (float) ($mInfo['stok'] ?? 0);
                                            $mQty = (float) ($mat['jumlah'] ?? 0);
                                            $mHpp = (float) ($mInfo['hpp'] ?? 0);
                                            $mCost = $mQty * $mHpp;
                                            $isInsufficient = $mId > 0 && $mQty > $mStok;
                                        @endphp
                                        <tr wire:key="prod-mat-row-{{ $mIdx }}-{{ $mId }}">
                                            <td class="ps-3 text-center text-muted small">{{ $mIdx + 1 }}</td>
                                            <td style="min-width: 210px;">
                                                @if ($mModel)
                                                    <div class="d-flex align-items-start gap-2">
                                                        <div class="flex-shrink-0">
                                                            @if ($mModel->foto_url)
                                                                <img
                                                                    src="{{ $mModel->foto_url }}"
                                                                    alt="{{ $mModel->nama }}"
                                                                    class="rounded border object-fit-cover"
                                                                    style="width: 38px; height: 38px; cursor: pointer;"
                                                                    wire:click.stop="openImageModal({{ $mModel->id }})"
                                                                >
                                                            @else
                                                                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width: 38px; height: 38px;">
                                                                    <i class="bi bi-image"></i>
                                                                </div>
                                                            @endif
                                                        </div>
                                                        <div class="min-w-0 flex-grow-1">
                                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                                <div class="fw-bold text-dark small" style="line-height: 1.3;">{{ $mModel->nama }}</div>
                                                                <button
                                                                    type="button"
                                                                    wire:click="openCatalogModal('material', {{ $mIdx }})"
                                                                    class="btn btn-link btn-sm p-0 text-secondary text-decoration-none flex-shrink-0 text-nowrap"
                                                                    style="font-size: 0.72rem;"
                                                                >
                                                                    <i class="bi bi-arrow-repeat me-1"></i>Ganti
                                                                </button>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-1 mt-1 flex-wrap" style="font-size: 0.72rem;">
                                                                <span class="badge bg-light text-secondary border font-monospace">{{ $mModel->kode_katalog ?? 'No SKU' }}</span>
                                                                <span class="{{ $isInsufficient ? 'text-danger fw-bold' : 'text-muted' }} text-nowrap">
                                                                    <i class="bi bi-box me-1"></i>Stok: <strong>{{ $fmtQty($mStok) }}</strong>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @else
                                                    <button type="button" wire:click="openCatalogModal('material', {{ $mIdx }})" class="btn btn-outline-warning text-dark btn-sm">
                                                        <i class="bi bi-grid-3x3-gap me-1"></i>Pilih Bahan Baku dari Katalog...
                                                    </button>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm">
                                                    <input
                                                        type="number"
                                                        step="any"
                                                        min="0"
                                                        wire:model.live.debounce.250ms="materials.{{ $mIdx }}.jumlah"
                                                        class="form-control text-end fw-bold font-monospace text-danger px-2"
                                                        placeholder="0"
                                                        style="min-width: 72px;"
                                                    >
                                                    <span class="input-group-text bg-light text-muted px-2 text-nowrap" style="font-size: 0.72rem;">
                                                        {{ $mModel?->satuan?->value ?? 'unit' }}
                                                    </span>
                                                </div>
                                                @if ($isInsufficient)
                                                    <small class="text-danger d-block mt-1" style="font-size: 0.7rem;">
                                                        <i class="bi bi-exclamation-circle me-1"></i>Melebihi stok ({{ $fmtQty($mStok) }})
                                                    </small>
                                                @endif
                                            </td>
                                            @if ($canViewHpp)
                                                <td class="text-end text-nowrap">
                                                    <div class="fw-bold text-danger font-monospace small">
                                                        Rp {{ number_format($mCost, 0, ',', '.') }}
                                                    </div>
                                                    <div class="text-muted font-monospace" style="font-size: 0.7rem;">
                                                        @ Rp {{ number_format($mHpp, 0, ',', '.') }}
                                                    </div>
                                                </td>
                                            @endif
                                            <td class="text-center pe-3">
                                                <button type="button" wire:click="removeMaterial({{ $mIdx }})" class="btn btn-sm btn-outline-danger" title="Hapus baris">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Clean Responsive Material Summary Bar -->
                        <div class="p-3 bg-warning-subtle bg-opacity-50 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small fw-semibold text-dark">
                                Total Bahan Baku Dipotong (Pemakaian Internal): <span class="badge bg-danger text-white font-monospace ms-1">{{ count($materials) }} jenis &bull; -{{ $fmtQty($totalMaterialUnits) }} Unit</span>
                            </div>
                            @if ($canViewHpp)
                                <div class="fw-bold text-danger font-monospace fs-6">
                                    Estimasi Biaya Bahan: Rp {{ number_format($totalEstimasiMaterialRp, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Submit Footer -->
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('produksi.index') }}" class="btn btn-light border px-3">Batal</a>
            <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="save">
                    <i class="bi bi-check-circle me-1"></i>Simpan Output Produksi
                </span>
                <span wire:loading wire:target="save">
                    <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menyimpan...
                </span>
            </button>
        </div>
    </form>

    <!-- ===================================================================== -->
    <!-- MODAL MULTI-PILIH KATALOG (Mode List & Grid Foto Motif + Instan)      -->
    <!-- ===================================================================== -->
    @if ($isCatalogModalOpen)
        @php
            $isMaterialMode = $catalogTarget === 'material';
            $hasActiveCatalogFilter = filled($catalogKategoriId) || filled($catalogMerekId) || filled($catalogStatusStok);
        @endphp
        <div
            class="modal fade show d-block"
            tabindex="-1"
            style="background-color: rgba(15, 23, 42, 0.55);"
            aria-modal="true"
            role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedProductIds'),
                isReplace: {{ $replaceRowIndex !== null ? 'true' : 'false' }},
                viewMode: (function () { try { return localStorage.getItem('prodCatalogViewMode') || 'list'; } catch (e) { return 'list'; } })(),
                setViewMode(m) {
                    this.viewMode = m;
                    try { localStorage.setItem('prodCatalogViewMode', m); } catch (e) {}
                },
                isSelected(id) { return this.selected.includes(Number(id)); },
                toggle(id) {
                    if (this.isReplace) {
                        $wire.toggleCatalogProduct(Number(id));
                        return;
                    }
                    const num = Number(id);
                    const idx = this.selected.indexOf(num);
                    if (idx > -1) { this.selected.splice(idx, 1); }
                    else { this.selected.push(num); }
                },
                clearAll() {
                    this.selected = [];
                    if ($wire.catalogViewTab === 'selected') {
                        $wire.setCatalogViewTab('all');
                    }
                }
            }"
        >
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content border-0 shadow-lg overflow-hidden">
                    <!-- Mode-Aware Modal Header -->
                    <div class="modal-header {{ $isMaterialMode ? 'bg-warning text-dark' : 'bg-primary text-white' }} py-2 py-sm-3 px-3">
                        <div class="min-w-0 d-flex align-items-center gap-2">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="bi {{ $isMaterialMode ? 'bi-layers-half' : 'bi-grid-3x3-gap' }} me-2"></i>
                                @if ($replaceRowIndex !== null)
                                    Ganti {{ $isMaterialMode ? 'Bahan Baku' : 'Produk' }} pada Baris #{{ $replaceRowIndex + 1 }}
                                @elseif ($isMaterialMode)
                                    Pilih Bahan Baku Produksi dari Katalog
                                @else
                                    Pilih Barang Jadi dari Katalog
                                @endif
                            </h6>
                            <span wire:loading wire:target="catalogSearchQuery,catalogKategoriId,catalogMerekId,catalogStatusStok,catalogViewTab,setCatalogMerek,setCatalogViewTab,loadMoreCatalog" class="spinner-border spinner-border-sm {{ $isMaterialMode ? 'text-dark' : 'text-white' }}" role="status"></span>
                        </div>
                        <button type="button" class="btn-close {{ $isMaterialMode ? '' : 'btn-close-white' }}" wire:click="closeCatalogModal" aria-label="Close"></button>
                    </div>

                    <!-- Compact Sticky Search, Filters & Brand Pills (No Duplicate Brand Select!) -->
                    <div class="p-2 p-sm-3 bg-light border-bottom flex-shrink-0" x-data="{ showFilters: false }">
                        <!-- Row 1: Search + Desktop Kategori & Status Stok (Collapsible on Mobile) -->
                        <div class="row g-2 mb-2 align-items-center">
                            <div class="col-12 col-md-5">
                                <div class="d-flex gap-2">
                                    <div class="input-group input-group-sm flex-grow-1">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.350ms="catalogSearchQuery"
                                            class="form-control border-start-0"
                                            placeholder="Cari nama produk, ukuran, atau SKU..."
                                        >
                                        @if (filled($catalogSearchQuery))
                                            <button type="button" wire:click="$set('catalogSearchQuery', '')" class="btn btn-outline-secondary">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        @endif
                                    </div>
                                    <button
                                        type="button"
                                        @click="showFilters = !showFilters"
                                        class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 text-nowrap"
                                        :class="showFilters ? 'btn-dark text-white' : '{{ $hasActiveCatalogFilter ? 'btn-primary text-white' : 'btn-outline-secondary bg-white text-dark' }}'"
                                    >
                                        <i class="bi bi-sliders"></i>
                                        <span>Filter</span>
                                        @if ($hasActiveCatalogFilter)
                                            <span class="badge bg-white text-primary rounded-pill" style="font-size: 0.65rem;">!</span>
                                        @endif
                                    </button>
                                </div>
                            </div>

                            <div class="col-6 col-md-4 d-md-block" :class="showFilters ? 'd-block' : 'd-none'">
                                <select wire:model.live="catalogKategoriId" class="form-select form-select-sm" aria-label="Filter Kategori">
                                    <option value="">Semua Kategori</option>
                                    @foreach ($rootKategoris as $root)
                                        @if ($root->children->isNotEmpty())
                                            <optgroup label="{{ $root->nama_kategori }}">
                                                <option value="{{ $root->id }}">Semua {{ $root->nama_kategori }}</option>
                                                @foreach ($root->children as $child)
                                                    <option value="{{ $child->id }}">&nbsp;&nbsp;↳ {{ $child->nama_kategori }}</option>
                                                @endforeach
                                            </optgroup>
                                        @else
                                            <option value="{{ $root->id }}">{{ $root->nama_kategori }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-6 col-md-3 d-md-block" :class="showFilters ? 'd-block' : 'd-none'">
                                <select wire:model.live="catalogStatusStok" class="form-select form-select-sm" aria-label="Filter Status Stok">
                                    <option value="">Semua Stok</option>
                                    <option value="ada_stok">Ada Stok (&gt; 0)</option>
                                    <option value="kritis">Di Bawah Min</option>
                                    <option value="menipis">Menipis</option>
                                    <option value="habis">Stok Habis (0)</option>
                                    <option value="aman">Stok Aman</option>
                                </select>
                            </div>
                        </div>

                        <!-- Row 2: Quick Brand Pills (Horizontal Swipe) -->
                        <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap mb-2 pb-1">
                            <button
                                type="button"
                                wire:click="setCatalogMerek(null)"
                                class="btn btn-sm py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === null ? ($isMaterialMode ? 'btn-warning text-dark fw-semibold' : 'btn-primary fw-semibold') : 'btn-outline-secondary bg-white text-dark' }}"
                                style="font-size: 0.74rem;"
                            >
                                Semua Merek
                            </button>
                            @foreach ($mereks as $mrk)
                                <button
                                    type="button"
                                    wire:click="setCatalogMerek({{ $mrk->id }})"
                                    class="btn btn-sm py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === $mrk->id ? ($isMaterialMode ? 'btn-warning text-dark fw-semibold' : 'btn-primary fw-semibold') : 'btn-outline-secondary bg-white text-dark' }}"
                                    style="font-size: 0.74rem;"
                                >
                                    {{ $mrk->nama_merek }}
                                </button>
                            @endforeach
                        </div>

                        <!-- Row 3: View Tabs (Semua vs Terpilih), List/Grid Switcher & Bulk Selection -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            @if ($replaceRowIndex === null)
                                <div class="btn-group btn-group-sm" role="group">
                                    <button
                                        type="button"
                                        wire:click="setCatalogViewTab('all')"
                                        class="btn py-1 px-2 px-sm-3 text-nowrap {{ $catalogViewTab === 'all' ? 'btn-primary fw-semibold' : 'btn-outline-primary bg-white' }}"
                                        style="font-size: 0.76rem;"
                                    >
                                        Semua ({{ $catalogTotalCount }})
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="setCatalogViewTab('selected')"
                                        class="btn py-1 px-2 px-sm-3 text-nowrap {{ $catalogViewTab === 'selected' ? 'btn-success fw-semibold' : 'btn-outline-success bg-white' }}"
                                        style="font-size: 0.76rem;"
                                    >
                                        <i class="bi bi-check2-circle me-1"></i>Terpilih (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>)
                                    </button>
                                </div>
                            @else
                                <span class="small text-muted">Menampilkan {{ count($catalogProducts) }} dari {{ $catalogTotalCount }} produk</span>
                            @endif

                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <!-- Switcher List / Grid Foto Motif (Identik dengan Penjualan & Pembelian) -->
                                <div class="btn-group btn-group-sm" role="group" aria-label="Mode Tampilan Katalog">
                                    <button
                                        type="button"
                                        @click="setViewMode('list')"
                                        class="btn py-1 px-2"
                                        :class="viewMode === 'list' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark'"
                                        title="Tampilan Daftar"
                                    >
                                        <i class="bi bi-list-ul"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="setViewMode('grid')"
                                        class="btn py-1 px-2"
                                        :class="viewMode === 'grid' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark'"
                                        title="Tampilan Grid Foto Motif"
                                    >
                                        <i class="bi bi-grid-fill"></i>
                                    </button>
                                </div>

                                @if ($replaceRowIndex === null)
                                    <div class="d-flex gap-1">
                                        <button type="button" wire:click="selectAllFoundCatalogProducts" class="btn btn-sm btn-outline-secondary bg-white text-dark py-1 px-2 text-nowrap" style="font-size: 0.74rem;" title="Centang semua produk yang sedang tampil">
                                            <i class="bi bi-check-all me-1"></i><span class="d-none d-sm-inline">Pilih Semua</span><span class="d-sm-none">Semua</span>
                                        </button>
                                        <button type="button" x-show="selected.length > 0" @click="clearAll()" class="btn btn-sm btn-outline-danger bg-white py-1 px-2 text-nowrap" style="font-size: 0.74rem;" title="Hapus semua centang" x-cloak>
                                            <i class="bi bi-x-circle me-1"></i>Reset
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Scrollable Product List / Grid Body (Zero Horizontal Scrollbar on Tablet/Mobile) -->
                    <div class="modal-body p-0 overflow-x-hidden">
                        @if ($catalogProducts->isEmpty())
                            <div class="text-center py-5 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                @if ($catalogViewTab === 'selected')
                                    <div class="fw-semibold">Belum ada produk yang dicentang</div>
                                    <small>Silakan pilih produk di tab "Semua ({{ $catalogTotalCount }})".</small>
                                @else
                                    <div class="fw-semibold">Tidak ada produk yang cocok</div>
                                    <small>Coba ubah kata kunci pencarian atau reset filter kategori/merek.</small>
                                @endif
                            </div>
                        @else
                            <!-- Mode 1: List View -->
                            <div x-show="viewMode === 'list'">
                                <div class="list-group list-group-flush">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $minStok = (float) $prod->stok_minimum;
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, $minStok);
                                            $alreadyInBatch = in_array((int) $prod->id, $existingBatchProductIds, true);
                                        @endphp
                                        <div
                                            wire:key="prod-create-cat-{{ $prod->id }}"
                                            @click="toggle({{ $prod->id }})"
                                            :class="isSelected({{ $prod->id }}) ? '{{ $isMaterialMode ? 'bg-warning-subtle border-start border-4 border-warning' : 'bg-primary-subtle border-start border-4 border-primary' }}' : ''"
                                            class="list-group-item list-group-item-action py-2 px-3"
                                            style="cursor: pointer;"
                                        >
                                            <div class="d-flex align-items-start gap-2">
                                                @if ($replaceRowIndex === null)
                                                    <div class="pt-1 flex-shrink-0" @click.stop>
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input m-0"
                                                            style="width: 1.2rem; height: 1.2rem; cursor: pointer;"
                                                            :checked="isSelected({{ $prod->id }})"
                                                            @change="toggle({{ $prod->id }})"
                                                        >
                                                    </div>
                                                @endif

                                                <!-- Product Photo Thumbnail (0ms Global Lightbox) -->
                                                <div class="flex-shrink-0" @click.stop>
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}"
                                                             class="rounded-3 border object-fit-cover"
                                                             style="width: 42px; height: 42px; cursor: pointer;"
                                                             loading="lazy"
                                                             decoding="async"
                                                             title="Klik untuk memperbesar foto"
                                                             @click.stop="$dispatch('open-image-lightbox', {
                                                                 url: {{ \Illuminate\Support\Js::from($prod->foto_url) }},
                                                                 nama: {{ \Illuminate\Support\Js::from($prod->nama) }},
                                                                 kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }},
                                                                 kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }},
                                                                 ukuran: {{ \Illuminate\Support\Js::from($prod->ukuran) }},
                                                                 harga: {{ \Illuminate\Support\Js::from($canViewHpp ? 'HPP Rp ' . number_format((float) $prod->harga_beli, 0, ',', '.') : '') }},
                                                                 satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }},
                                                                 detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prod->id)) }}
                                                             })">
                                                    @else
                                                        <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center text-muted" style="width: 42px; height: 42px;">
                                                            <i class="bi bi-image" style="font-size: 1rem;"></i>
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Product Details + Right-Aligned Stock/HPP -->
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                                        <div class="min-w-0 flex-grow-1">
                                                            <div class="fw-bold text-break" :class="isSelected({{ $prod->id }}) ? '{{ $isMaterialMode ? 'text-dark' : 'text-primary' }}' : 'text-dark'" style="font-size: 0.88rem; line-height: 1.3;">
                                                                {{ $prod->nama }}
                                                            </div>
                                                            <div class="d-flex align-items-center flex-wrap gap-1 mt-1" style="font-size: 0.72rem;">
                                                                <span class="badge bg-light text-secondary border font-monospace">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                                <span class="badge bg-light text-dark border">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                                @if ($prod->merek)
                                                                    <span class="badge bg-secondary-subtle text-secondary">{{ $prod->merek->nama_merek }}</span>
                                                                @endif
                                                                @if ($alreadyInBatch)
                                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                                                        <i class="bi bi-check2 me-1"></i>Sudah di daftar
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>

                                                        <div class="d-none d-md-flex flex-column align-items-end flex-shrink-0 text-nowrap gap-1">
                                                            <div class="d-flex align-items-center gap-1">
                                                                <span class="badge {{ $statusStok->badgeClass() }}" style="font-size: 0.7rem;">
                                                                    Stok: {{ $fmtQty($currentStok) }} / Min: {{ $fmtQty($minStok) }}
                                                                </span>
                                                                @if ($isMaterialMode && $currentStok <= 0)
                                                                    <span class="badge bg-danger text-white" style="font-size: 0.66rem;">Kosong</span>
                                                                @endif
                                                            </div>
                                                            <div class="small" style="font-size: 0.76rem;">
                                                                <span class="text-muted">{{ $prod->satuan->label() }}</span>
                                                                @if ($canViewHpp)
                                                                    <span class="fw-bold text-primary font-monospace ms-1">HPP Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="d-flex d-md-none justify-content-between align-items-center flex-wrap gap-1 mt-2 pt-1 border-top border-light-subtle">
                                                        <div class="small">
                                                            @if ($canViewHpp)
                                                                <span class="fw-bold text-primary font-monospace" style="font-size: 0.8rem;">
                                                                    HPP Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}
                                                                </span>
                                                                <span class="text-muted" style="font-size: 0.72rem;">/ {{ $prod->satuan->value }}</span>
                                                            @else
                                                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">{{ $prod->satuan->label() }}</span>
                                                            @endif
                                                        </div>
                                                        <span class="badge {{ $statusStok->badgeClass() }}" style="font-size: 0.7rem;">
                                                            Stok: {{ $fmtQty($currentStok) }} (Min: {{ $fmtQty($minStok) }})
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Mode 2: Grid Foto Motif (Identik dengan Penjualan & Pembelian — Ramah Tablet!) -->
                            <div x-show="viewMode === 'grid'" x-cloak class="p-2 p-sm-3 bg-light">
                                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-2 g-sm-3">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $minStok = (float) $prod->stok_minimum;
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, $minStok);
                                            $alreadyInBatch = in_array((int) $prod->id, $existingBatchProductIds, true);
                                        @endphp
                                        <div class="col" wire:key="prod-create-cat-grid-{{ $prod->id }}">
                                            <div
                                                @click="toggle({{ $prod->id }})"
                                                :class="isSelected({{ $prod->id }}) ? '{{ $isMaterialMode ? 'border-warning border-2 shadow-sm bg-warning-subtle bg-opacity-25' : 'border-primary border-2 shadow-sm bg-primary-subtle bg-opacity-10' }}' : 'border bg-white'"
                                                class="card h-100 rounded-3 overflow-hidden"
                                                style="cursor: pointer; transition: border-color 0.12s ease;"
                                            >
                                                <!-- 4:3 Photo Header -->
                                                <div class="position-relative bg-light border-bottom" style="aspect-ratio: 4 / 3; overflow: hidden;">
                                                    @if ($prod->foto_url)
                                                        <img
                                                            src="{{ $prod->foto_url }}"
                                                            alt="{{ $prod->nama }}"
                                                            class="w-100 h-100 object-fit-cover"
                                                            loading="lazy"
                                                            decoding="async"
                                                        >
                                                        <button
                                                            type="button"
                                                            class="btn btn-dark btn-sm position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center opacity-75"
                                                            style="width: 28px; height: 28px;"
                                                            title="Perbesar Foto Motif"
                                                            @click.stop="$dispatch('open-image-lightbox', {
                                                                url: {{ \Illuminate\Support\Js::from($prod->foto_url) }},
                                                                nama: {{ \Illuminate\Support\Js::from($prod->nama) }},
                                                                kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }},
                                                                kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }},
                                                                ukuran: {{ \Illuminate\Support\Js::from($prod->ukuran) }},
                                                                harga: {{ \Illuminate\Support\Js::from($canViewHpp ? 'HPP Rp ' . number_format((float) $prod->harga_beli, 0, ',', '.') : '') }},
                                                                satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }},
                                                                detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prod->id)) }}
                                                            })"
                                                        >
                                                            <i class="bi bi-zoom-in" style="font-size: 0.78rem;"></i>
                                                        </button>
                                                    @else
                                                        <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted">
                                                            <i class="bi bi-image fs-3 opacity-50"></i>
                                                        </div>
                                                    @endif

                                                    @if ($replaceRowIndex === null)
                                                        <!-- Top-Left Touch Checkbox -->
                                                        <div class="position-absolute top-0 start-0 m-1" @click.stop>
                                                            <input
                                                                type="checkbox"
                                                                class="form-check-input m-0 shadow-sm"
                                                                style="width: 1.25rem; height: 1.25rem; cursor: pointer;"
                                                                :checked="isSelected({{ $prod->id }})"
                                                                @change="toggle({{ $prod->id }})"
                                                            >
                                                        </div>
                                                    @endif

                                                    <!-- Bottom-Left Stock Pill -->
                                                    <span class="badge {{ $statusStok->badgeClass() }} position-absolute bottom-0 start-0 m-1 shadow-sm" style="font-size: 0.66rem;">
                                                        Stok: {{ $fmtQty($currentStok) }} / {{ $fmtQty($minStok) }}
                                                    </span>

                                                    @if ($isMaterialMode && $currentStok <= 0)
                                                        <span class="badge bg-danger text-white position-absolute bottom-0 end-0 m-1 shadow-sm" style="font-size: 0.64rem;">
                                                            Kosong
                                                        </span>
                                                    @endif
                                                </div>

                                                <!-- Card Info -->
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div>
                                                        <div
                                                            class="fw-bold mb-1"
                                                            :class="isSelected({{ $prod->id }}) ? '{{ $isMaterialMode ? 'text-dark' : 'text-primary' }}' : 'text-dark'"
                                                            style="font-size: 0.82rem; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                                        >
                                                            {{ $prod->nama }}
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.64rem;">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                            @if ($prod->merek)
                                                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.64rem;">{{ $prod->merek->nama_merek }}</span>
                                                            @endif
                                                            @if ($alreadyInBatch)
                                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.63rem;">
                                                                    <i class="bi bi-check2 me-1"></i>Sudah di daftar
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="pt-1 mt-1 border-top d-flex justify-content-between align-items-baseline gap-1">
                                                        @if ($canViewHpp)
                                                            <span class="fw-bold text-primary font-monospace text-nowrap" style="font-size: 0.78rem;">
                                                                HPP Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}
                                                            </span>
                                                            <span class="text-muted text-truncate" style="font-size: 0.66rem;">/ {{ $prod->satuan->value }}</span>
                                                        @else
                                                            <span class="text-muted text-truncate" style="font-size: 0.7rem;">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                            <span class="badge bg-light text-dark border flex-shrink-0" style="font-size: 0.65rem;">{{ $prod->satuan->value }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($catalogViewTab === 'all' && count($catalogProducts) < $catalogTotalCount)
                            <div class="p-3 text-center bg-light border-top">
                                <button type="button" wire:click="loadMoreCatalog" class="btn btn-sm btn-outline-primary px-4 rounded-pill">
                                    <i class="bi bi-arrow-down-circle me-1"></i>Muat 50 Produk Berikutnya (Tersisa: {{ $catalogTotalCount - count($catalogProducts) }})
                                </button>
                            </div>
                        @endif
                    </div>

                    <!-- Mode-Aware Modal Footer -->
                    <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 flex-shrink-0">
                        <span class="text-muted small d-none d-sm-inline">
                            @if ($replaceRowIndex !== null)
                                Klik salah satu item di atas untuk mengganti baris #{{ $replaceRowIndex + 1 }}.
                            @elseif ($isMaterialMode)
                                Bahan baku terpilih akan dimasukkan ke daftar pemakaian internal gudang.
                            @else
                                Produk terpilih akan dimasukkan ke daftar hasil produksi (stok masuk).
                            @endif
                        </span>
                        <div class="d-flex gap-2 w-100 w-sm-auto ms-sm-auto">
                            <button type="button" class="btn btn-outline-secondary bg-white flex-fill flex-sm-grow-0" wire:click="closeCatalogModal">Tutup</button>
                            @if ($replaceRowIndex === null)
                                <button
                                    type="button"
                                    class="btn {{ $isMaterialMode ? 'btn-warning text-dark' : 'btn-primary' }} fw-bold flex-fill flex-sm-grow-0 text-nowrap"
                                    wire:click="addSelectedCatalogProducts"
                                    wire:loading.attr="disabled"
                                    :disabled="selected.length === 0"
                                >
                                    <span wire:loading.remove wire:target="addSelectedCatalogProducts">
                                        <i class="bi bi-check2-circle me-1"></i>Tambahkan (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>) {{ $isMaterialMode ? 'Bahan' : 'Produk' }}
                                    </span>
                                    <span wire:loading wire:target="addSelectedCatalogProducts">
                                        <span class="spinner-border spinner-border-sm me-1"></span>Menambahkan...
                                    </span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ===================================================================== -->
    <!-- MODAL LIGHTBOX PRATINJAU FOTO PRODUK                                  -->
    <!-- ===================================================================== -->
    @if ($isImageModalOpen && $imageModalProduk)
        @php $modalProd = $imageModalProduk; @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.75); backdrop-filter: blur(5px); z-index: 1080;" aria-modal="true" role="dialog" wire:click.self="closeImageModal">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-dark text-white py-2 px-3 border-0 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2 text-truncate min-w-0">
                            <i class="bi bi-image text-warning flex-shrink-0"></i>
                            <span class="fw-semibold small text-truncate">{{ $modalProd->nama }}</span>
                        </div>
                        <button type="button" wire:click="closeImageModal" class="btn-close btn-close-white btn-sm flex-shrink-0" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-0 bg-dark text-center position-relative d-flex align-items-center justify-content-center" style="min-height: 300px; max-height: 460px;">
                        @if ($modalProd->foto_url)
                            <img src="{{ $modalProd->foto_url }}" alt="{{ $modalProd->nama }}" class="img-fluid" style="max-height: 440px; width: auto; object-fit: contain;">
                        @else
                            <div class="py-5 text-white-50">
                                <i class="bi bi-image display-4 d-block mb-2"></i>
                                Tidak ada foto untuk produk ini.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer bg-light py-2 px-3 border-0 d-flex justify-content-between align-items-center gap-2">
                        <div class="small text-muted font-monospace text-truncate min-w-0">
                            {{ $modalProd->kode_katalog ?? '-' }} &bull; {{ $modalProd->kategori->nama_kategori ?? '-' }} &bull; {{ $modalProd->merek->nama_merek ?? '-' }}
                        </div>
                        <div class="d-flex gap-2 flex-shrink-0">
                            @if ($modalProd->foto_url)
                                <a href="{{ $modalProd->foto_url }}" target="_blank" class="btn btn-outline-secondary btn-sm text-nowrap">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>Asli
                                </a>
                            @endif
                            <button type="button" wire:click="closeImageModal" class="btn btn-secondary btn-sm px-3">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- ===================================================================== -->
    <!-- MODAL KALKULATOR KEMASAN CERDAS                                       -->
    <!-- ===================================================================== -->
    @if ($isRollModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); backdrop-filter: blur(4px); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-calculator me-1"></i>Kalkulator Kemasan Fisik Produksi ({{ $converterUnitLabel }})
                        </h6>
                        <button type="button" wire:click="closeRollConverter" class="btn-close btn-close-white" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="card bg-light border-0 p-3 mb-3 rounded-3">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-dark">
                                        Jumlah {{ $converterUnitLabel }} Utuh
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        step="1"
                                        wire:model.live.debounce.150ms="rollCount"
                                        class="form-control form-control-lg text-center fw-bold"
                                        placeholder="0"
                                        autofocus
                                    >
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-dark">
                                        Isi / Panjang per {{ $converterUnitLabel }}
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        wire:model.live.debounce.150ms="rollLength"
                                        class="form-control form-control-lg text-center fw-bold"
                                        placeholder="0"
                                    >
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold text-dark">
                                        Tambahan Eceran / Lepasan (Opsional)
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        wire:model.live.debounce.150ms="eceranCount"
                                        class="form-control text-center fw-bold"
                                        placeholder="0"
                                    >
                                </div>
                            </div>
                        </div>

                        <div class="card border border-primary-subtle bg-primary bg-opacity-10 p-3 rounded-3 mb-3">
                            <div class="small text-muted mb-1">Hasil Konversi ke Satuan Sistem:</div>
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="small text-dark font-monospace">
                                    ({{ (float) $rollCount }} &times; {{ (float) $rollLength }}) + {{ (float) ($eceranCount ?: 0) }} =
                                </div>
                                <div class="fs-4 fw-bold text-primary font-monospace">
                                    {{ $fmtQty(((float) $rollCount * (float) $rollLength) + (float) ($eceranCount ?: 0)) }}
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="closeRollConverter" class="btn btn-outline-secondary">
                                Batal
                            </button>
                            <button type="button" wire:click="applyRollConversion" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check-lg me-1"></i>Terapkan ke Baris
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
