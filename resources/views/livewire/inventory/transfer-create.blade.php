<div>
    @php
        $gAsalSelected = $gudangs->firstWhere('id', $gudang_asal_id);
        $gTujuanSelected = $gudangs->firstWhere('id', $gudang_tujuan_id);
        $validItems = collect($items)->filter(fn ($r) => ! empty($r['produk_id']));
        $validItemCount = $validItems->count();
        $canSubmitTransfer = $validItemCount > 0 && ! $this->hasOverflowItems && ! empty($gudang_asal_id) && ! empty($gudang_tujuan_id);
    @endphp

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-start align-items-sm-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0 text-dark">Buat Transfer Antar Gudang</h4>
            <p class="text-muted small mb-0">Pindahkan stok produk antar lokasi gudang fisik secara real-time</p>
        </div>
        <a href="{{ route('transfer.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    @error('general')
        <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @enderror

    <form wire:submit="save">
        <!-- Kartu 1: Rute & Informasi Transfer (Ringkas 1 Kolom) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                    <!-- Gudang Asal -->
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold mb-1 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-box-arrow-right text-danger me-1"></i>Gudang Asal <span class="text-danger">*</span></span>
                            <span class="badge bg-danger-subtle text-danger fw-normal" style="font-size: 0.68rem;">Sumber Stok</span>
                        </label>
                        <select wire:model.live="gudang_asal_id" class="form-select form-select-sm @error('gudang_asal_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang Asal --</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @error('gudang_asal_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <!-- Tombol Swap Gudang -->
                    <div class="col-12 col-md-auto text-center">
                        <button
                            type="button"
                            wire:click="swapWarehouses"
                            class="btn btn-outline-primary btn-sm px-2"
                            title="Tukar Gudang Asal dan Tujuan"
                            @disabled(empty($gudang_asal_id) && empty($gudang_tujuan_id))
                        >
                            <i class="bi bi-arrow-left-right"></i>
                            <span class="d-md-none ms-1">Tukar Gudang</span>
                        </button>
                    </div>

                    <!-- Gudang Tujuan -->
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold mb-1 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-box-arrow-in-right text-success me-1"></i>Gudang Tujuan <span class="text-danger">*</span></span>
                            <span class="badge bg-success-subtle text-success fw-normal" style="font-size: 0.68rem;">Penerima</span>
                        </label>
                        <select wire:model.live="gudang_tujuan_id" class="form-select form-select-sm @error('gudang_tujuan_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang Tujuan --</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}" @disabled((int) $g->id === (int) $gudang_asal_id)>
                                    {{ $g->nama_gudang }} {{ (int) $g->id === (int) $gudang_asal_id ? '(Gudang Asal)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('gudang_tujuan_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <!-- Tanggal -->
                    <div class="col-12 col-md">
                        <label class="form-label small fw-semibold mb-1">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <!-- Catatan Ringkas 1 Baris -->
                    <div class="col-12 mt-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-chat-left-text"></i></span>
                            <input
                                type="text"
                                wire:model="keterangan"
                                class="form-control"
                                placeholder="Catatan pengiriman (opsional): No. Polisi armada, nama driver, kebutuhan proyek..."
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 2: Daftar Barang yang Ditransfer (Full-Width Lega) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-3 border-bottom">
                <!-- Baris Judul & Kontrol -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="bi bi-box-seam text-primary me-1"></i>Daftar Barang Ditransfer
                        </h6>
                        <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $validItemCount }} SKU</span>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        @if ($gudang_asal_id)
                            <div class="form-check form-switch mb-0 me-1">
                                <input class="form-check-input" type="checkbox" role="switch" id="onlyAvailableStockSwitch" wire:model.live="onlyAvailableStock" style="cursor: pointer;">
                                <label class="form-check-label small text-secondary" for="onlyAvailableStockSwitch" style="cursor: pointer;">
                                    Hanya stok tersedia
                                </label>
                            </div>
                        @endif
                        @if ($validItemCount > 0)
                            <button type="button" wire:click="clearAllItems" class="btn btn-sm btn-outline-danger py-1" title="Kosongkan semua daftar barang">
                                <i class="bi bi-trash me-1"></i>Kosongkan
                            </button>
                        @endif
                    </div>
                </div>

                <!-- 1 Quick Search Bar + 1 Tombol Katalog -->
                <div class="d-flex gap-2 flex-wrap flex-sm-nowrap">
                    <div class="position-relative flex-grow-1">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-primary border-end-0"><i class="bi bi-search"></i></span>
                            <input
                                type="text"
                                wire:model.live.debounce.250ms="quickSearchQuery"
                                class="form-control border-start-0"
                                placeholder="{{ $gudang_asal_id ? 'Cari nama produk, SKU, atau merek untuk langsung tambah...' : 'Pilih Gudang Asal terlebih dahulu...' }}"
                                @disabled(!$gudang_asal_id)
                            >
                            @if (filled($quickSearchQuery))
                                <button type="button" wire:click="$set('quickSearchQuery', '')" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            @endif
                        </div>

                        <!-- Floating Search Results Dropdown -->
                        @if (filled($quickSearchQuery) && count($quickSearchResults) > 0)
                            <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border border-primary rounded-3 overflow-hidden" style="max-height: 290px; overflow-y: auto;">
                                @foreach ($quickSearchResults as $res)
                                    <button
                                        type="button"
                                        wire:click="addQuickProduct({{ $res['id'] }})"
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2 py-2 px-3"
                                    >
                                        <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                                            @if (!empty($res['foto_url']))
                                                <img src="{{ $res['foto_url'] }}" alt="{{ $res['nama'] }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;" loading="lazy">
                                            @else
                                                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                    <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">{{ $res['nama'] }}</div>
                                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                                    <span class="font-monospace">{{ $res['kode_katalog'] }}</span> &bull; {{ $res['kategori'] }} &bull; {{ $res['satuan'] }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="text-end flex-shrink-0">
                                            <span class="badge {{ $res['stok'] <= 0 ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-success-subtle text-success border-success-subtle' }} border px-2 py-1 font-monospace" style="font-size: 0.72rem;">
                                                Stok: {{ number_format($res['stok'], 2, ',', '.') }}
                                            </span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        @elseif (filled($quickSearchQuery))
                            <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border rounded-3">
                                <div class="list-group-item text-muted small py-3 px-3 text-center">
                                    <i class="bi bi-question-circle me-1"></i>Produk '{{ $quickSearchQuery }}' tidak ditemukan.
                                </div>
                            </div>
                        @endif
                    </div>

                    <button
                        type="button"
                        wire:click="openCatalogModal"
                        class="btn btn-primary btn-sm px-3 fw-semibold flex-shrink-0 d-inline-flex align-items-center justify-content-center gap-1"
                        @disabled(!$gudang_asal_id)
                    >
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                        <span>Buka Katalog</span>
                    </button>
                </div>
            </div>

            <div class="card-body p-0">
                @error('items')
                    <div class="alert alert-danger m-3 py-2 small mb-0">{{ $message }}</div>
                @enderror

                <div class="table-responsive">
                    <table class="table table-hover table-mobile-cards align-middle mb-0">
                        <thead class="table-light text-secondary small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3 text-center" style="width: 44px;">#</th>
                                <th class="py-3" style="min-width: 260px;">Produk</th>
                                <th class="py-3" style="min-width: 210px;">Alur Stok (Asal &rarr; Tujuan)</th>
                                <th class="py-3" style="min-width: 240px;">Jumlah Transfer <span class="text-danger">*</span></th>
                                <th class="pe-3 py-3 text-center" style="width: 64px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @php $rowNo = 0; @endphp
                            @foreach ($items as $index => $item)
                                @continue(empty($item['produk_id']))
                                @php
                                    $rowNo++;
                                    $prodModel = $produks->firstWhere('id', (int) $item['produk_id']);
                                    $availStock = $gudang_asal_id ? $this->getAvailableStock($item['produk_id']) : null;
                                    $destStock = $gudang_tujuan_id ? $this->getDestinationStock($item['produk_id']) : null;
                                    $inputQty = (float) ($item['jumlah'] ?? 0);
                                    $isOverflow = ($availStock !== null && $inputQty > $availStock);
                                    $isDuplicate = in_array((int) ($item['produk_id'] ?? 0), $this->duplicateProductIds);
                                    $newSource = $availStock !== null ? max(0, $availStock - $inputQty) : null;
                                    $newDest = $destStock !== null ? ($destStock + $inputQty) : null;
                                    $konv = ($prodModel && $inputQty > 0) ? $prodModel->getKonversiFisik($inputQty) : null;
                                @endphp
                                <tr wire:key="transfer-row-{{ $index }}-{{ $item['produk_id'] }}" class="{{ $isOverflow ? 'table-danger bg-opacity-25' : '' }}">
                                    <td class="ps-3 text-center text-muted fw-semibold d-none d-md-table-cell">{{ $rowNo }}</td>

                                    <!-- Produk -->
                                    <td data-label="Produk">
                                        @if ($prodModel)
                                            <div class="d-flex align-items-center gap-2">
                                                @if ($prodModel->foto_url)
                                                    <img
                                                        src="{{ $prodModel->foto_url }}"
                                                        alt="{{ $prodModel->nama }}"
                                                        class="rounded-2 border object-fit-cover flex-shrink-0"
                                                        style="width: 40px; height: 40px; cursor: zoom-in;"
                                                        loading="lazy"
                                                        title="Klik untuk memperbesar foto"
                                                        @click.stop="$dispatch('open-image-lightbox', {
                                                            url: {{ \Illuminate\Support\Js::from($prodModel->foto_url) }},
                                                            nama: {{ \Illuminate\Support\Js::from($prodModel->nama) }},
                                                            kode: {{ \Illuminate\Support\Js::from($prodModel->kode_katalog) }},
                                                            kategori: {{ \Illuminate\Support\Js::from($prodModel->kategori?->nama_kategori) }},
                                                            ukuran: {{ \Illuminate\Support\Js::from($prodModel->ukuran) }},
                                                            satuan: {{ \Illuminate\Support\Js::from($prodModel->satuan?->label()) }},
                                                            detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prodModel->id)) }}
                                                        })"
                                                    >
                                                @else
                                                    <div class="bg-light rounded-2 border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 40px; height: 40px;">
                                                        <i class="bi bi-image"></i>
                                                    </div>
                                                @endif
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark lh-sm">{{ $prodModel->nama }}</div>
                                                    <div class="small text-muted mt-1 d-flex align-items-center gap-1 flex-wrap" style="font-size: 0.75rem;">
                                                        <span class="font-monospace text-dark">{{ $prodModel->kode_katalog ?? '-' }}</span>
                                                        @if ($prodModel->kategori)
                                                            <span>&bull;</span>
                                                            <span>{{ $prodModel->kategori->nama_kategori }}</span>
                                                        @endif
                                                        <span>&bull;</span>
                                                        <span class="text-primary fw-medium">{{ $prodModel->satuan?->label() ?? 'Unit' }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        @if ($isDuplicate)
                                            <div class="small text-warning mt-1">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Produk duplikat (jumlah akan terakumulasi).
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Alur Stok Asal -> Tujuan -->
                                    <td data-label="Alur Stok">
                                        <div class="d-flex flex-column gap-1 small font-monospace" style="font-size: 0.78rem;">
                                            @if ($availStock !== null)
                                                <div class="d-flex align-items-center gap-1 flex-wrap">
                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="width: 52px;">Asal</span>
                                                    <span class="text-muted">{{ number_format($availStock, 2, ',', '.') }}</span>
                                                    <i class="bi bi-arrow-right text-muted" style="font-size: 0.7rem;"></i>
                                                    @if ($isOverflow)
                                                        <strong class="text-danger">Kurang!</strong>
                                                    @else
                                                        <strong class="{{ $newSource <= 0 ? 'text-warning' : 'text-dark' }}">{{ number_format($newSource, 2, ',', '.') }}</strong>
                                                    @endif
                                                </div>
                                            @endif
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="width: 52px;">Tujuan</span>
                                                @if ($destStock !== null)
                                                    <span class="text-muted">{{ number_format($destStock, 2, ',', '.') }}</span>
                                                    <i class="bi bi-arrow-right text-muted" style="font-size: 0.7rem;"></i>
                                                    <strong class="text-success">{{ number_format($newDest, 2, ',', '.') }}</strong>
                                                @else
                                                    <span class="text-muted fst-italic" style="font-family: var(--bs-body-font-family);">Pilih gudang tujuan</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Jumlah Transfer -->
                                    <td data-label="Jumlah Transfer">
                                        <div class="input-group input-group-sm">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.001"
                                                wire:model.live.debounce.300ms="items.{{ $index }}.jumlah"
                                                class="form-control text-center fw-bold {{ $isOverflow ? 'is-invalid border-danger bg-danger bg-opacity-10 text-danger' : '' }} @error('items.' . $index . '.jumlah') is-invalid @enderror"
                                                placeholder="0"
                                            >
                                            <span class="input-group-text bg-light text-muted small">
                                                {{ $prodModel?->satuan?->label() ?? 'Unit' }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="openPackagingCalculator({{ $index }})"
                                                class="btn btn-outline-primary"
                                                title="Kalkulator Kemasan Fisik (Dus / Roll / Lembar)"
                                            >
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                        </div>
                                        @error('items.' . $index . '.jumlah')
                                            <div class="invalid-feedback d-block small">{{ $message }}</div>
                                        @enderror

                                        <div class="d-flex justify-content-between align-items-center gap-2 mt-1 flex-wrap">
                                            <div>
                                                @if ($isOverflow)
                                                    <span class="text-danger fw-semibold" style="font-size: 0.72rem;">
                                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Melebihi stok asal ({{ number_format($availStock, 2, ',', '.') }})
                                                    </span>
                                                @elseif ($konv && $konv['has_conversion'])
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-2 font-monospace" style="font-size: 0.68rem;">
                                                        <i class="bi bi-boxes me-1"></i>{{ $konv['badge_text'] }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if ($availStock !== null && $availStock > 0)
                                                <button
                                                    type="button"
                                                    wire:click="fillMaxQuantity({{ $index }})"
                                                    class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold ms-auto"
                                                    style="font-size: 0.72rem;"
                                                    title="Isi seluruh stok tersedia di gudang asal"
                                                >
                                                    Isi Maks ({{ number_format($availStock, 2, ',', '.') }})
                                                </button>
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="pe-3 text-center">
                                        <button
                                            type="button"
                                            wire:click="removeItem({{ $index }})"
                                            class="btn btn-sm btn-outline-danger py-1 px-2"
                                            title="Hapus baris ini"
                                        >
                                            <i class="bi bi-trash"></i> <span class="d-md-none ms-1">Hapus</span>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach

                            @if ($validItemCount === 0)
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-box-seam display-6 d-block mb-2 text-secondary opacity-50"></i>
                                        @if (! $gudang_asal_id)
                                            <div class="fw-semibold text-dark">Pilih Gudang Asal terlebih dahulu</div>
                                            <small class="text-muted d-block mt-1">Tentukan gudang asal &amp; tujuan di atas agar stok tersedia langsung tampil saat mencari produk.</small>
                                        @else
                                            <div class="fw-semibold text-dark">Belum ada barang yang dipilih</div>
                                            <small class="text-muted d-block mt-1">Ketik nama / SKU di kotak pencarian cepat di atas, atau klik <strong>Buka Katalog</strong> untuk memilih banyak barang sekaligus.</small>
                                        @endif
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Bottom Submit & Summary Bar -->
            <div id="transfer-submit-section" class="card-footer bg-light p-3 border-top">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3 gap-md-4 flex-wrap">
                        <div>
                            <span class="text-muted small d-block">Total Variasi</span>
                            <strong class="text-dark">{{ $validItemCount }} SKU Produk</strong>
                        </div>
                        <div class="vr d-none d-sm-block"></div>
                        <div>
                            <span class="text-muted small d-block">Total Kuantitas</span>
                            <strong class="text-primary font-monospace">{{ number_format($this->totalTransferredQuantity, 2, ',', '.') }} Unit</strong>
                        </div>
                        @if ($gAsalSelected || $gTujuanSelected)
                            <div class="vr d-none d-md-block"></div>
                            <div class="d-none d-md-block">
                                <span class="text-muted small d-block">Rute Transfer</span>
                                <span class="fw-semibold text-dark small">
                                    {{ $gAsalSelected->nama_gudang ?? '?' }}
                                    <i class="bi bi-arrow-right text-primary mx-1"></i>
                                    {{ $gTujuanSelected->nama_gudang ?? '?' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
                        @if ($this->hasOverflowItems)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-2">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Stok Asal Kurang
                            </span>
                        @endif
                        <a href="{{ route('transfer.index') }}" class="btn btn-outline-secondary btn-sm px-3">Batal</a>
                        <button
                            type="button"
                            wire:click="promptConfirmation"
                            class="btn btn-primary btn-sm px-4 py-2 fw-semibold shadow-sm"
                            @disabled(! $canSubmitTransfer)
                        >
                            <i class="bi bi-check-circle me-1"></i> Review &amp; Simpan Transfer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Floating Transfer Summary Dock (Auto-hides when scrolled into Bottom Submit Bar) -->
    @if ($validItemCount > 0)
        <div
            x-data="{
                atBottom: false,
                init() {
                    try {
                        const target = document.getElementById('transfer-submit-section');
                        if (!target || !('IntersectionObserver' in window)) return;
                        const obs = new IntersectionObserver((entries) => {
                            this.atBottom = entries[0].isIntersecting;
                        }, { threshold: 0.15 });
                        obs.observe(target);
                    } catch (e) {}
                }
            }"
            x-show="!atBottom"
            x-transition.opacity.duration.150ms
            class="position-sticky mt-3"
            style="bottom: 10px; z-index: 980;"
        >
            <div
                class="rounded-3 shadow-lg px-3 py-2 text-white border border-secondary border-opacity-25 d-flex align-items-center justify-content-between gap-3 flex-wrap flex-sm-nowrap"
                style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);"
            >
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div class="rounded-2 {{ $this->hasOverflowItems ? 'bg-danger text-white' : 'bg-primary text-white' }} d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                        <i class="bi {{ $this->hasOverflowItems ? 'bi-exclamation-triangle-fill' : 'bi-arrow-left-right' }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-bold small text-nowrap">{{ $validItemCount }} SKU &bull; {{ number_format($this->totalTransferredQuantity, 2, ',', '.') }} Unit</span>
                            @if ($this->hasOverflowItems)
                                <span class="badge bg-danger text-white" style="font-size: 0.68rem;">Stok Kurang</span>
                            @else
                                <span class="badge bg-success text-white" style="font-size: 0.68rem;">Siap Transfer</span>
                            @endif
                        </div>
                        <div class="text-white-50 text-truncate d-none d-md-block" style="max-width: 280px; font-size: 0.74rem;">
                            {{ $gAsalSelected->nama_gudang ?? 'Belum pilih asal' }} &rarr; {{ $gTujuanSelected->nama_gudang ?? 'Belum pilih tujuan' }}
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                    <button
                        type="button"
                        wire:click="openCatalogModal"
                        class="btn btn-outline-light btn-sm fw-semibold px-3 text-nowrap d-none d-sm-inline-flex align-items-center"
                        style="height: 38px; font-size: 0.84rem;"
                    >
                        <i class="bi bi-grid-3x3-gap-fill me-2"></i>Katalog
                    </button>
                    <button
                        type="button"
                        wire:click="promptConfirmation"
                        class="btn btn-primary btn-sm fw-bold px-3 shadow-sm text-nowrap d-inline-flex align-items-center"
                        style="height: 38px; font-size: 0.86rem;"
                        @disabled(! $canSubmitTransfer)
                    >
                        <i class="bi bi-check2-circle me-2"></i>Proses Transfer
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Katalog Produk & Multi-Add (List / Grid Foto Switcher + 0ms Global Lightbox) -->
    @if ($isCatalogModalOpen)
        <div
            class="modal fade show d-block"
            tabindex="-1"
            style="background-color: rgba(15, 23, 42, 0.55); z-index: 1055;"
            aria-modal="true"
            role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedProductIds'),
                viewMode: localStorage.getItem('transferCatalogViewMode') || 'list',
                setViewMode(mode) {
                    this.viewMode = mode;
                    try { localStorage.setItem('transferCatalogViewMode', mode); } catch (e) {}
                },
                isSelected(id) {
                    return Array.isArray(this.selected) && this.selected.includes(id);
                },
                toggle(id) {
                    if (!Array.isArray(this.selected)) {
                        this.selected = [];
                    }
                    const idx = this.selected.indexOf(id);
                    if (idx > -1) {
                        this.selected.splice(idx, 1);
                    } else {
                        this.selected.push(id);
                    }
                },
                clearAll() {
                    this.selected = [];
                }
            }"
        >
            <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-2 py-sm-3 px-3 px-sm-4 border-0 flex-shrink-0">
                        <div class="d-flex align-items-center gap-2 min-w-0 pe-2">
                            <i class="bi bi-grid-3x3-gap-fill fs-5 flex-shrink-0"></i>
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2">
                                    <h5 class="modal-title fw-bold mb-0 text-truncate">Katalog Produk &amp; Pilih Sekaligus</h5>
                                    <span wire:loading wire:target="catalogSearchQuery, catalogKategoriId, catalogMerekId, loadMoreCatalog, selectAllFoundCatalogProducts, addSelectedCatalogProducts" class="spinner-border spinner-border-sm text-white flex-shrink-0" role="status" aria-hidden="true"></span>
                                </div>
                                <small class="text-white-50 d-none d-sm-inline">Centang produk yang ingin dipindahkan dari Gudang Asal, lalu klik Tambahkan.</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white flex-shrink-0" wire:click="closeCatalogModal" aria-label="Tutup"></button>
                    </div>

                    <div class="p-2 p-sm-3 bg-light border-bottom flex-shrink-0" x-data="{ showFilters: false }">
                        <!-- Filter & Search Toolbar -->
                        <div class="d-flex gap-2 mb-2">
                            <div class="input-group input-group-sm flex-grow-1">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input
                                    type="text"
                                    wire:model.live.debounce.350ms="catalogSearchQuery"
                                    class="form-control border-start-0"
                                    placeholder="Ketik nama atau kode SKU barang..."
                                >
                                @if (filled($catalogSearchQuery))
                                    <button type="button" wire:click="$set('catalogSearchQuery', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x"></i>
                                    </button>
                                @endif
                            </div>

                            <!-- List / Grid View Switcher -->
                            <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Mode Tampilan Katalog">
                                <button
                                    type="button"
                                    @click="setViewMode('list')"
                                    class="btn"
                                    :class="viewMode === 'list' ? 'btn-primary text-white' : 'btn-outline-secondary bg-white'"
                                    title="Tampilan Daftar (List)"
                                >
                                    <i class="bi bi-list-ul"></i>
                                </button>
                                <button
                                    type="button"
                                    @click="setViewMode('grid')"
                                    class="btn"
                                    :class="viewMode === 'grid' ? 'btn-primary text-white' : 'btn-outline-secondary bg-white'"
                                    title="Tampilan Kartu Foto (Grid)"
                                >
                                    <i class="bi bi-grid-fill"></i>
                                </button>
                            </div>

                            @php
                                $hasActiveTransferFilter = filled($catalogKategoriId) || filled($catalogMerekId);
                            @endphp
                            <button
                                type="button"
                                @click="showFilters = !showFilters"
                                class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $hasActiveTransferFilter ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
                            >
                                <i class="bi bi-sliders"></i>
                                <span>Filter</span>
                            </button>
                        </div>

                        <div class="row g-2 mb-2 d-md-flex" :class="showFilters ? 'd-flex' : 'd-none'">
                            <div class="col-6">
                                <select wire:model.live="catalogKategoriId" class="form-select form-select-sm">
                                    <option value="">-- Semua Kategori --</option>
                                    @foreach ($rootKategoris as $root)
                                        @if ($root->children->isNotEmpty())
                                            <optgroup label="{{ $root->nama_kategori }}">
                                                <option value="{{ $root->id }}">&bull; Semua {{ $root->nama_kategori }}</option>
                                                @foreach ($root->children as $child)
                                                    <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;↳ {{ $child->nama_kategori }}</option>
                                                @endforeach
                                            </optgroup>
                                        @else
                                            <option value="{{ $root->id }}">{{ $root->nama_kategori }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <select wire:model.live="catalogMerekId" class="form-select form-select-sm">
                                    <option value="">-- Semua Merek --</option>
                                    @foreach ($mereks as $m)
                                        <option value="{{ $m->id }}">{{ $m->nama_merek }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <!-- Action Toolbar -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-1 border-top">
                            <span class="small text-muted" style="font-size: 0.75rem;">
                                Menampilkan {{ count($catalogProducts) }} dari {{ $catalogTotalCount }} barang &bull; Tercentang: <strong class="text-primary" x-text="selected.length"></strong> item
                            </span>
                            <div class="btn-group btn-group-sm">
                                <button type="button" wire:click="selectAllFoundCatalogProducts" class="btn btn-outline-primary bg-white py-1 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-check-all me-1"></i>Centang Semua
                                </button>
                                <button type="button" x-show="selected.length > 0" x-cloak @click="clearAll()" class="btn btn-outline-danger bg-white py-1 px-2" style="font-size: 0.75rem;">
                                    <i class="bi bi-x-circle me-1"></i>Reset (<span x-text="selected.length"></span>)
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body p-0 bg-white">
                        @if (empty($catalogProducts))
                            <div class="text-center py-5 px-3 text-muted small">
                                <i class="bi bi-inbox d-block fs-3 mb-1"></i>
                                Tidak ada produk yang cocok dengan pencarian / kategori / merek.
                            </div>
                        @else
                            <!-- MODE LIST -->
                            <div x-show="viewMode === 'list'" class="list-group list-group-flush">
                                @foreach ($catalogProducts as $cp)
                                    <div
                                        wire:key="transfer-cat-list-{{ $cp['id'] }}"
                                        @click="toggle({{ $cp['id'] }})"
                                        style="cursor: pointer;"
                                        class="list-group-item list-group-item-action py-2 px-3"
                                        :class="isSelected({{ $cp['id'] }}) ? 'bg-primary-subtle border-start border-4 border-primary' : ''"
                                    >
                                        <div class="d-flex align-items-start align-items-md-center gap-2">
                                            <div @click.stop class="pt-1 pt-md-0 flex-shrink-0">
                                                <input
                                                    type="checkbox"
                                                    class="form-check-input m-0"
                                                    style="width: 1.2rem; height: 1.2rem;"
                                                    :checked="isSelected({{ $cp['id'] }})"
                                                    @change="toggle({{ $cp['id'] }})"
                                                >
                                            </div>
                                            <div @click.stop class="flex-shrink-0">
                                                @if (!empty($cp['foto_url']))
                                                    <img
                                                        src="{{ $cp['foto_url'] }}"
                                                        alt="{{ $cp['nama'] }}"
                                                        class="rounded-3 border object-fit-cover"
                                                        style="width: 44px; height: 44px; cursor: zoom-in;"
                                                        loading="lazy"
                                                        decoding="async"
                                                        @click="$dispatch('open-image-lightbox', {
                                                            url: {{ \Illuminate\Support\Js::from($cp['foto_url']) }},
                                                            nama: {{ \Illuminate\Support\Js::from($cp['nama']) }},
                                                            kode: {{ \Illuminate\Support\Js::from($cp['kode_katalog']) }},
                                                            kategori: {{ \Illuminate\Support\Js::from($cp['kategori']) }},
                                                            satuan: {{ \Illuminate\Support\Js::from($cp['satuan']) }}
                                                        })"
                                                        title="Klik untuk perbesar foto"
                                                    >
                                                @else
                                                    <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                                        <i class="bi bi-image"></i>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="min-w-0 flex-grow-1 d-md-flex align-items-md-center justify-content-md-between gap-md-3">
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="fw-bold" :class="isSelected({{ $cp['id'] }}) ? 'text-primary' : 'text-dark'" style="font-size: 0.9rem; line-height: 1.3;">
                                                        {{ $cp['nama'] }}
                                                    </div>
                                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">{{ $cp['kode_katalog'] }}</span>
                                                        <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">{{ $cp['kategori'] }}</span>
                                                        @if(!empty($cp['merek']) && $cp['merek'] !== '-')
                                                            <span class="badge bg-white text-dark border" style="font-size: 0.7rem;">{{ $cp['merek'] }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center gap-2 mt-2 mt-md-0 pt-1 pt-md-0 border-top border-light-subtle flex-shrink-0">
                                                    <span class="badge bg-light text-primary border" style="font-size: 0.72rem;">{{ $cp['satuan'] }}</span>
                                                    <span class="badge {{ $cp['stok'] <= 0 ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-success-subtle text-success border-success-subtle' }} border font-monospace" style="font-size: 0.74rem;">
                                                        Stok Asal: {{ number_format($cp['stok'], 2, ',', '.') }} {{ $cp['satuan'] }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- MODE GRID FOTO -->
                            <div x-show="viewMode === 'grid'" x-cloak class="p-3">
                                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-2 g-md-3">
                                    @foreach ($catalogProducts as $cp)
                                        <div class="col" wire:key="transfer-cat-grid-{{ $cp['id'] }}">
                                            <div
                                                @click="toggle({{ $cp['id'] }})"
                                                style="cursor: pointer;"
                                                class="card h-100 shadow-xs overflow-hidden transition-all"
                                                :class="isSelected({{ $cp['id'] }}) ? 'border-primary border-2 bg-primary-subtle bg-opacity-25' : 'border'"
                                            >
                                                <div class="position-relative bg-light" style="height: 120px;">
                                                    @if (!empty($cp['foto_url']))
                                                        <img
                                                            src="{{ $cp['foto_url'] }}"
                                                            alt="{{ $cp['nama'] }}"
                                                            class="w-100 h-100 object-fit-cover"
                                                            loading="lazy"
                                                            decoding="async"
                                                        >
                                                        <button
                                                            type="button"
                                                            @click.stop="$dispatch('open-image-lightbox', {
                                                                url: {{ \Illuminate\Support\Js::from($cp['foto_url']) }},
                                                                nama: {{ \Illuminate\Support\Js::from($cp['nama']) }},
                                                                kode: {{ \Illuminate\Support\Js::from($cp['kode_katalog']) }},
                                                                kategori: {{ \Illuminate\Support\Js::from($cp['kategori']) }},
                                                                satuan: {{ \Illuminate\Support\Js::from($cp['satuan']) }}
                                                            })"
                                                            class="btn btn-sm btn-dark bg-opacity-75 text-white position-absolute bottom-0 end-0 m-1 py-0 px-1"
                                                            style="font-size: 0.7rem;"
                                                            title="Perbesar foto"
                                                        >
                                                            <i class="bi bi-zoom-in"></i>
                                                        </button>
                                                    @else
                                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                                            <i class="bi bi-box-seam fs-2"></i>
                                                        </div>
                                                    @endif
                                                    <div @click.stop class="position-absolute top-0 start-0 m-2">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input shadow-sm"
                                                            style="width: 1.2rem; height: 1.2rem;"
                                                            :checked="isSelected({{ $cp['id'] }})"
                                                            @change="toggle({{ $cp['id'] }})"
                                                        >
                                                    </div>
                                                    <span class="badge position-absolute top-0 end-0 m-1 font-monospace {{ $cp['stok'] <= 0 ? 'bg-danger text-white' : 'bg-success text-white' }}" style="font-size: 0.68rem;">
                                                        {{ number_format($cp['stok'], 0, ',', '.') }} {{ $cp['satuan'] }}
                                                    </span>
                                                </div>
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div>
                                                        <div class="fw-bold small lh-sm mb-1" :class="isSelected({{ $cp['id'] }}) ? 'text-primary' : 'text-dark'">
                                                            {{ $cp['nama'] }}
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.65rem;">{{ $cp['kode_katalog'] }}</span>
                                                            @if(!empty($cp['merek']) && $cp['merek'] !== '-')
                                                                <span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">{{ $cp['merek'] }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (count($catalogProducts) < $catalogTotalCount)
                            <div class="p-3 text-center bg-light border-top">
                                <button
                                    type="button"
                                    wire:click="loadMoreCatalog"
                                    wire:loading.attr="disabled"
                                    wire:target="loadMoreCatalog"
                                    class="btn btn-outline-primary btn-sm px-4 rounded-pill fw-semibold bg-white"
                                >
                                    <span wire:loading.remove wire:target="loadMoreCatalog">
                                        <i class="bi bi-arrow-down-circle me-1"></i> Muat 50 Produk Berikutnya (Sisa {{ $catalogTotalCount - count($catalogProducts) }})
                                    </span>
                                    <span wire:loading wire:target="loadMoreCatalog">
                                        <span class="spinner-border spinner-border-sm me-1" role="status"></span>Memuat...
                                    </span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer bg-light py-2 px-3 flex-shrink-0 d-flex justify-content-between align-items-center gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm flex-fill flex-sm-grow-0" wire:click="closeCatalogModal">Batal</button>
                        <button
                            type="button"
                            class="btn btn-primary btn-sm px-3 px-sm-4 fw-semibold flex-fill flex-sm-grow-0"
                            wire:click="addSelectedCatalogProducts"
                            wire:loading.attr="disabled"
                            wire:target="addSelectedCatalogProducts"
                            :disabled="selected.length === 0"
                        >
                            <span wire:loading.remove wire:target="addSelectedCatalogProducts">
                                <i class="bi bi-plus-circle me-1"></i>Tambahkan (<span x-text="selected.length"></span>) Produk
                            </span>
                            <span wire:loading wire:target="addSelectedCatalogProducts">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span>Menambahkan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modern Confirmation Modal Before Execution (No Heavy Blur) -->
    @if ($isConfirmModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-light">
                        <div>
                            <h5 class="modal-title fw-bold mb-0 text-dark">Konfirmasi Perpindahan Stok</h5>
                            <small class="text-muted">Periksa kembali rute dan daftar barang sebelum mutasi dicatat ke sistem.</small>
                        </div>
                        <button type="button" wire:click="closeConfirmationModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <!-- Route Banner -->
                        @php
                            $gAsal = $gudangs->firstWhere('id', $gudang_asal_id);
                            $gTujuan = $gudangs->firstWhere('id', $gudang_tujuan_id);
                        @endphp
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light">
                                    <small class="text-muted d-block mb-1">Gudang Asal (Sumber Pemotongan):</small>
                                    <h6 class="fw-bold mb-0 text-danger">
                                        <i class="bi bi-box-arrow-right me-1"></i>{{ $gAsal->nama_gudang ?? '-' }}
                                    </h6>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 border rounded-3 bg-light">
                                    <small class="text-muted d-block mb-1">Gudang Tujuan (Penerima Penambahan):</small>
                                    <h6 class="fw-bold mb-0 text-success">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>{{ $gTujuan->nama_gudang ?? '-' }}
                                    </h6>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <span class="small text-muted d-block">Tanggal Efektif Mutasi: <strong>{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y') }}</strong></span>
                            @if(filled($keterangan))
                                <span class="small text-muted d-block">Keterangan: <em>{{ $keterangan }}</em></span>
                            @endif
                        </div>

                        <!-- Items Table Preview -->
                        <h6 class="fw-bold text-primary mb-2"><i class="bi bi-boxes me-1"></i>Rincian Barang yang Akan Dipindahkan:</h6>
                        <div class="table-responsive border rounded-3 mb-3">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3" style="width: 40px;">#</th>
                                        <th>Nama Produk</th>
                                        <th class="text-end pe-3">Jumlah Transfer</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $idx => $it)
                                        @php
                                            $prod = $produks->firstWhere('id', $it['produk_id']);
                                        @endphp
                                        @if ($prod)
                                            <tr>
                                                <td class="ps-3 text-muted">{{ $idx + 1 }}</td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        @if ($prod->foto_url)
                                                            <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 32px; height: 32px;">
                                                        @else
                                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 32px; height: 32px;">
                                                                <i class="bi bi-image" style="font-size: 0.8rem;"></i>
                                                            </div>
                                                        @endif
                                                        <div>
                                                            <div class="fw-semibold text-dark">{{ $prod->nama }}</div>
                                                            <small class="text-muted font-monospace">{{ $prod->kode_katalog ?? '-' }}</small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="text-end pe-3 fw-bold text-primary font-monospace">
                                                    {{ number_format((float) $it['jumlah'], 2, ',', '.') }} {{ $prod->satuan->label() }}
                                                    @php
                                                        $konvConfirm = $prod->getKonversiFisik((float) $it['jumlah']);
                                                    @endphp
                                                    @if ($konvConfirm && $konvConfirm['has_conversion'])
                                                        <div class="small text-muted font-monospace fw-normal" style="font-size: 0.72rem;">
                                                            ({{ $konvConfirm['badge_text'] }})
                                                        </div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <td colspan="2" class="ps-3 fw-bold text-end">Total Volume Kuantitas:</td>
                                        <td class="text-end pe-3 fw-bold text-primary font-monospace fs-6">
                                            {{ number_format($this->totalTransferredQuantity, 2, ',', '.') }} Unit
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="alert alert-info py-2 px-3 small border-0 mb-0 rounded-3">
                            <i class="bi bi-info-circle me-1"></i>Stok akan langsung dipotong di gudang asal dan ditambahkan ke gudang tujuan secara otomatis dan aman (transaksional).
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" wire:click="closeConfirmationModal" class="btn btn-secondary">
                            Periksa Kembali
                        </button>
                        <button
                            type="button"
                            wire:click="save"
                            wire:loading.attr="disabled"
                            class="btn btn-primary px-4 fw-bold"
                        >
                            <span wire:loading.remove wire:target="save">
                                <i class="bi bi-check-circle me-1"></i> Ya, Eksekusi Transfer Sekarang
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                Memproses Mutasi...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Kalkulator Kemasan Cerdas Lapangan -->
    @if($isPackagingCalcOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-calculator me-1"></i> Kalkulator Kemasan Fisik Transfer Gudang
                        </h6>
                        <button type="button" wire:click="closePackagingCalculator" class="btn-close btn-close-white" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <div class="fw-bold text-dark fs-6">{{ $calcItemName }}</div>
                            @php
                                $isRollModal = strcasecmp($calcKemasanLabel ?? '', 'roll') === 0 || str_contains(strtolower($calcSatuan ?? ''), 'roll');
                                $isPvcModal = !$isRollModal && str_contains(strtolower($calcSatuan ?? ''), 'meter') && !empty($calcPanjangMeter) && !empty($calcIsiPerKemasan);
                                $firstWordSatuan = strtolower(strtok($calcSatuan ?? '', " (/"));
                                $firstWordKemasan = strtolower(strtok($calcKemasanLabel ?? '', " (/"));
                                $isUnitSameAsKemasan = !$isRollModal && ($firstWordKemasan !== '' && (
                                    $firstWordSatuan === $firstWordKemasan
                                    || (str_contains(strtolower($calcSatuan ?? ''), 'dus') && str_contains(strtolower($calcKemasanLabel ?? ''), 'dus'))
                                    || (str_contains(strtolower($calcSatuan ?? ''), 'box') && str_contains(strtolower($calcKemasanLabel ?? ''), 'box'))
                                    || (str_contains(strtolower($calcSatuan ?? ''), 'pack') && str_contains(strtolower($calcKemasanLabel ?? ''), 'pack'))
                                ));
                                $isiPck = (float)($calcIsiPerKemasan ?: 0);
                                $pjgMtr = (float)($calcPanjangMeter ?: 0);
                                $jmlKms = (float)($calcJmlKemasan ?: 0);
                                $jmlEcr = (float)(is_string($calcJmlEceran) ? str_replace(',', '.', $calcJmlEceran) : ($calcJmlEceran ?: 0));
                                $lembarKms = $jmlKms * $isiPck;
                                $totalLembar = $lembarKms + $jmlEcr;
                                $eceranPecahan = ($isUnitSameAsKemasan && $isiPck > 0) ? ($jmlEcr / $isiPck) : 0;
                            @endphp
                            <div class="d-flex gap-2 flex-wrap mt-1">
                                <span class="badge bg-light text-dark border">
                                    Kemasan: <strong>{{ $calcKemasanLabel ?: 'Dus' }}</strong>
                                </span>
                                @if($isRollModal)
                                    <span class="badge bg-light text-primary border">
                                        Panjang per Roll: <strong>{{ $isiPck }} Meter</strong>
                                    </span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        1 Roll = <strong>{{ $isiPck }} Meter</strong>
                                    </span>
                                @elseif($isPvcModal)
                                    <span class="badge bg-light text-primary border">
                                        Isi: <strong>{{ $isiPck }} Lembar</strong>
                                    </span>
                                    <span class="badge bg-light text-success border">
                                        Panjang: <strong>{{ $pjgMtr }} Meter/lembar</strong>
                                    </span>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        1 {{ $calcKemasanLabel ?: 'Dus' }} = <strong>{{ $isiPck * $pjgMtr }} Meter</strong>
                                    </span>
                                @elseif($isUnitSameAsKemasan && $isiPck > 0)
                                    <span class="badge bg-light text-primary border">
                                        Isi per Dus: <strong>{{ number_format($isiPck, 0, ',', '.') }} Pcs (biji)</strong>
                                    </span>
                                @else
                                    @if($calcIsiPerKemasan)
                                        <span class="badge bg-light text-primary border">
                                            Isi: <strong>{{ number_format($isiPck, 0, ',', '.') }}</strong>
                                        </span>
                                    @endif
                                    @if($calcPanjangMeter)
                                        <span class="badge bg-light text-success border">
                                            Panjang: <strong>{{ $pjgMtr }} Meter</strong>
                                        </span>
                                    @endif
                                @endif
                                <span class="badge bg-secondary-subtle text-secondary">
                                    Satuan Sistem: <strong>{{ $calcSatuan }}</strong>
                                </span>
                            </div>

                            <!-- Info Stok Gudang Asal & Tombol Pindahkan Dus Utuh -->
                            @if($calcStokAsal !== null)
                                @php
                                    $pIdCalc = (int) ($items[$calcItemIndex]['produk_id'] ?? 0);
                                    $pCalc = $produks->firstWhere('id', $pIdCalc);
                                    $konvAsal = $pCalc ? $pCalc->getKonversiFisik((float) $calcStokAsal) : null;
                                @endphp
                                <div class="alert alert-secondary py-2 px-3 mt-2 mb-0 d-flex justify-content-between align-items-center flex-wrap gap-2 rounded-3 border">
                                    <div class="small">
                                        <i class="bi bi-geo-alt-fill text-danger me-1"></i>Stok Gudang Asal:
                                        <strong class="text-dark">{{ number_format($calcStokAsal, 2, ',', '.') }} {{ $calcSatuan }}</strong>
                                        @if($konvAsal && $konvAsal['has_conversion'])
                                            <span class="text-muted ms-1">({{ $konvAsal['badge_text'] }})</span>
                                        @endif
                                    </div>
                                    @if($konvAsal && !empty($konvAsal['jumlah_kemasan_utuh']) && $konvAsal['jumlah_kemasan_utuh'] > 0)
                                        <button
                                            type="button"
                                            wire:click="fillAllFullBoxesFromSource"
                                            class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold"
                                            style="font-size: 0.75rem;"
                                            title="Pindahkan {{ $konvAsal['jumlah_kemasan_utuh'] }} {{ $calcKemasanLabel ?: 'Dus' }} utuh"
                                        >
                                            <i class="bi bi-box-arrow-up-right me-1"></i>Pindahkan {{ $konvAsal['jumlah_kemasan_utuh'] }} {{ $calcKemasanLabel ?: 'Dus' }} Utuh
                                        </button>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <div class="card bg-light border-0 p-3 mb-3 rounded-3">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-dark">
                                        @if($isRollModal)
                                            Jumlah Roll Utuh
                                        @elseif($isUnitSameAsKemasan)
                                            Jumlah {{ $calcKemasanLabel ?: 'Dus' }} Utuh
                                        @else
                                            Jumlah {{ $calcKemasanLabel ?: 'Kemasan Penuh' }}
                                        @endif
                                    </label>
                                    <input type="number"
                                           min="0"
                                           step="1"
                                           wire:model.live.debounce.150ms="calcJmlKemasan"
                                           class="form-control form-control-lg text-center fw-bold"
                                           placeholder="0">
                                    @if($isRollModal)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlKms }} Roll = <strong>{{ number_format($jmlKms * $isiPck, 2, ',', '.') }} m</strong>
                                        </div>
                                    @elseif($isPvcModal)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlKms }} {{ $calcKemasanLabel ?: 'Dus' }} = <strong>{{ $lembarKms }} Lembar</strong>
                                            <div class="text-primary fw-semibold fs-7">(= {{ number_format($lembarKms * $pjgMtr, 2, ',', '.') }} m)</div>
                                        </div>
                                    @elseif($isUnitSameAsKemasan)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlKms }} {{ $calcKemasanLabel ?: 'Dus' }} = <strong>{{ number_format($jmlKms, 2, ',', '.') }} {{ $calcSatuan }}</strong>
                                        </div>
                                    @elseif($calcIsiPerKemasan)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlKms }} {{ $calcKemasanLabel ?: 'Dus' }} = <strong>{{ $jmlKms * $isiPck }} {{ $calcSatuan }}</strong>
                                        </div>
                                    @else
                                        <small class="text-muted d-block text-center mt-1">Dus / Ikat / Sak</small>
                                    @endif
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-semibold text-dark">
                                        @if($isRollModal)
                                            Tambahan Eceran (Meter)
                                        @elseif($isUnitSameAsKemasan)
                                            Tambahan Biji / Pcs Eceran
                                        @else
                                            Tambahan Eceran / Lepasan
                                        @endif
                                    </label>
                                    <input type="text"
                                           inputmode="decimal"
                                           wire:model.live.debounce.400ms="calcJmlEceran"
                                           class="form-control form-control-lg text-center fw-bold"
                                           placeholder="0">
                                    @if($isRollModal)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlEcr }} Meter Lepasan
                                        </div>
                                    @elseif($isPvcModal)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlEcr }} Lembar Lepasan
                                            <div class="text-primary fw-semibold fs-7">(= {{ number_format($jmlEcr * $pjgMtr, 2, ',', '.') }} m)</div>
                                        </div>
                                    @elseif($isUnitSameAsKemasan && $isiPck > 0)
                                        <div class="small text-muted text-center mt-1">
                                            {{ $jmlEcr }} Biji Eceran = <strong>{{ number_format($eceranPecahan, 2, ',', '.') }} {{ $calcKemasanLabel ?: 'Dus' }}</strong>
                                        </div>
                                    @else
                                        <small class="text-muted d-block text-center mt-1">Lembar / Batang / Pcs</small>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Live Calculation Preview -->
                        <div class="card border {{ $this->isCalcQtyOverStock ? 'border-danger bg-danger bg-opacity-10' : 'border-primary-subtle bg-primary bg-opacity-10' }} p-3 rounded-3 mb-3">
                            @if($isRollModal)
                                <div class="small fw-semibold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }} mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Roll ke Satuan Meter Sistem:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border {{ $this->isCalcQtyOverStock ? 'border-danger' : 'border-primary-subtle' }} small font-monospace">
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlKms }} Roll × {{ $isiPck }}m:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlKms * $isiPck, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlEcr }} Meter Eceran Lepas:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlEcr, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-dark border-top pt-1">
                                        <span><strong>Total Masuk ke Transfer:</strong></span>
                                        <span class="fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">{{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} m</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: ({{ $jmlKms }} × {{ $isiPck }}m) + {{ $jmlEcr }}m =
                                    </div>
                                    <div class="fs-4 fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @elseif($isPvcModal)
                                <div class="small fw-semibold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }} mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Lapangan ke Satuan Sistem:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border {{ $this->isCalcQtyOverStock ? 'border-danger' : 'border-primary-subtle' }} small font-monospace">
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlKms }} {{ $calcKemasanLabel ?: 'Dus' }} ({{ $lembarKms }} Lbr) × {{ $pjgMtr }}m:</span>
                                        <span class="fw-bold text-dark">{{ number_format($lembarKms * $pjgMtr, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlEcr }} Lbr Lepasan × {{ $pjgMtr }}m:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlEcr * $pjgMtr, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-dark border-top pt-1">
                                        <span><strong>Total Lembar:</strong> {{ $totalLembar }} Lbr × {{ $pjgMtr }}m</span>
                                        <span class="fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">{{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} m</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: (({{ $jmlKms }} × {{ $isiPck }}) + {{ $jmlEcr }}) × {{ $pjgMtr }}m =
                                    </div>
                                    <div class="fs-4 fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @elseif($isUnitSameAsKemasan && $isiPck > 0)
                                <div class="small fw-semibold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }} mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Eceran Biji ke Satuan Dus:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border {{ $this->isCalcQtyOverStock ? 'border-danger' : 'border-primary-subtle' }} small font-monospace">
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• Kemasan Utuh: {{ $jmlKms }} {{ $calcKemasanLabel ?: 'Dus' }}:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlKms, 2, ',', '.') }} {{ $calcSatuan }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• Eceran Lepas: {{ $jmlEcr }} Pcs (@ {{ number_format($isiPck, 0, ',', '.') }} pcs/dus):</span>
                                        <span class="fw-bold text-dark">{{ number_format($eceranPecahan, 2, ',', '.') }} {{ $calcSatuan }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-dark border-top pt-1">
                                        <span><strong>Total Kuantitas:</strong></span>
                                        <span class="fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">{{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: {{ $jmlKms }} + ({{ $jmlEcr }} / {{ number_format($isiPck, 0, ',', '.') }}) =
                                    </div>
                                    <div class="fs-4 fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @else
                                <div class="small text-muted mb-1">Hasil Konversi ke Satuan Sistem:</div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="small text-dark font-monospace">
                                        @if($calcIsiPerKemasan)
                                            ({{ $jmlKms }} × {{ $isiPck }}) + {{ $jmlEcr }}
                                        @else
                                            {{ $jmlKms }} + {{ $jmlEcr }}
                                        @endif
                                    </div>
                                    <div class="fs-4 fw-bold {{ $this->isCalcQtyOverStock ? 'text-danger' : 'text-primary' }}">
                                        {{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @endif


                            @if($this->isCalcQtyOverStock)
                                <div class="small text-danger fw-semibold mt-2 pt-2 border-top border-danger border-opacity-25">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    Kuantitas transfer ({{ number_format($this->computedPhysicalTransferQty, 2, ',', '.') }} {{ $calcSatuan }}) melebihi stok tersedia di gudang asal ({{ number_format($calcStokAsal, 2, ',', '.') }} {{ $calcSatuan }})!
                                </div>
                            @endif
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="closePackagingCalculator" class="btn btn-outline-secondary">
                                Batal
                            </button>
                            <button
                                type="button"
                                wire:click="applyPackagingCalculation"
                                class="btn btn-primary px-4 fw-semibold"
                                @disabled($this->isCalcQtyOverStock || $this->computedPhysicalTransferQty <= 0)
                            >
                                <i class="bi bi-check-lg me-1"></i> Terapkan ke Kuantitas
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Lightbox Zoom Foto Produk -->
    @if ($isImageModalOpen && $this->imageModalProduk)
        @php $modalProd = $this->imageModalProduk; @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.75); z-index: 1080;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-dark text-white py-2 px-3 border-0 d-flex justify-content-between align-items-center">
                        <div class="d-flex align-items-center gap-2 text-truncate">
                            <i class="bi bi-image text-warning"></i>
                            <span class="fw-semibold small text-truncate">{{ $modalProd->nama }}</span>
                        </div>
                        <button type="button" wire:click="closeImageModal" class="btn-close btn-close-white btn-sm" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-0 bg-dark text-center position-relative d-flex align-items-center justify-content-center" style="min-height: 320px; max-height: 480px;">
                        @if ($modalProd->foto_url)
                            <img src="{{ $modalProd->foto_url }}" alt="{{ $modalProd->nama }}" class="img-fluid" style="max-height: 460px; width: auto; object-fit: contain;">
                        @else
                            <div class="py-5 text-white-50">
                                <i class="bi bi-image display-4 d-block mb-2"></i>
                                Tidak ada foto untuk produk ini.
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer bg-light py-2 px-3 border-0 d-flex justify-content-between align-items-center">
                        <div class="small text-muted font-monospace text-truncate">
                            {{ $modalProd->kode_katalog ?? '-' }} &bull; {{ $modalProd->kategori->nama_kategori ?? '-' }} &bull; {{ $modalProd->merek->nama_merek ?? '-' }}
                        </div>
                        <div class="d-flex gap-2">
                            @if ($modalProd->foto_url)
                                <a href="{{ $modalProd->foto_url }}" target="_blank" class="btn btn-outline-secondary btn-sm" title="Buka gambar ukuran penuh di tab baru">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> Ukuran Asli
                                </a>
                            @endif
                            <button type="button" wire:click="closeImageModal" class="btn btn-secondary btn-sm px-3">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

