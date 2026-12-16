<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
        $totalNilaiRetur = $this->totalNilaiRetur;
        $totalNilaiTukar = $this->totalNilaiTukar;
        $selisihTukar = $this->selisihTukar;
        $selectedCount = collect($returnItems)->filter(fn ($r) => ! empty($r['selected']) && (float) ($r['jumlah'] ?: 0) > 0)->count();
        $sisaHutangPo = $selectedPembelian ? (float) $selectedPembelian->sisa_hutang : 0.0;
        $estPotongHutang = $selectedPembelian ? min($totalNilaiRetur, $sisaHutangPo) : 0.0;
        $estKelebihanHutang = max(0.0, round($totalNilaiRetur - $estPotongHutang, 2));
    @endphp

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1">Catat Retur ke Supplier</h4>
            <p class="text-muted small mb-0">Kirim barang cacat/salah kirim ke pabrik/supplier, pilih sumber stok (Gudang / BS), lalu simpan sebagai <strong>Menunggu Supplier</strong> atau <strong>Langsung Selesai</strong>.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
            <a href="{{ route('retur-supplier.index') }}" class="btn btn-outline-secondary bg-white w-100 w-md-auto text-nowrap">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    @error('general')
        <div class="alert alert-danger border-0 shadow-sm mb-3 d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-octagon-fill flex-shrink-0 mt-1"></i>
            <div>{{ $message }}</div>
        </div>
    @enderror

    <!-- Mode Switcher (0px overflow on Mobile 390px) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-start align-items-sm-center flex-column flex-sm-row gap-2">
            <div class="min-w-0">
                <div class="fw-bold text-dark small"><i class="bi bi-sliders me-1 text-primary"></i>Sumber Referensi Retur</div>
                <small class="text-muted">Tautkan ke Faktur Pembelian agar kuota qty &amp; potong hutang otomatis, atau pilih Tanpa PO untuk klaim bebas.</small>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2 flex-shrink-0 w-100 w-sm-auto" role="group">
                <button type="button" wire:click="setMode('pembelian')"
                    class="btn btn-sm px-3 py-2 text-nowrap {{ $mode === 'pembelian' ? 'btn-primary fw-semibold' : 'btn-outline-primary bg-white' }}">
                    <i class="bi bi-file-earmark-text me-1"></i>Dari Pembelian (PO)
                </button>
                <button type="button" wire:click="setMode('tanpa_po')"
                    class="btn btn-sm px-3 py-2 text-nowrap {{ $mode === 'tanpa_po' ? 'btn-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                    <i class="bi bi-box-seam me-1"></i>Retur Tanpa PO
                </button>
            </div>
        </div>
    </div>

    <form wire:submit="save">
        <!-- ================================================================= -->
        <!-- STEP 1: PEMBELIAN / SUPPLIER + GUDANG + LOGISTIK SERAH TERIMA     -->
        <!-- ================================================================= -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-1-circle-fill me-1"></i>
                    {{ $mode === 'pembelian' ? 'Pilih Faktur Pembelian, Gudang & Info Pengiriman' : 'Pilih Supplier, Gudang & Info Pengiriman' }}
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6 col-md-3">
                        <label class="form-label small fw-semibold">Tanggal Retur <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="form-control @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label small fw-semibold">Gudang Asal Barang <span class="text-danger">*</span></label>
                        <select wire:model.live="gudang_id" class="form-select @error('gudang_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @error('gudang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Sopir / Ekspedisi <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input type="text" wire:model="nama_sopir" class="form-control" placeholder="Nama sopir pabrik">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small fw-semibold">No. Polisi</label>
                        <input type="text" wire:model="no_polisi" class="form-control text-uppercase" placeholder="B 1234 XX">
                    </div>
                </div>

                @if ($mode === 'pembelian')
                    @if ($selectedPembelian)
                        <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="badge bg-primary font-monospace">{{ $selectedPembelian->no_pembelian }}</span>
                                    @if ($selectedPembelian->no_faktur_supplier)
                                        <span class="badge bg-white text-dark border font-monospace">Faktur: {{ $selectedPembelian->no_faktur_supplier }}</span>
                                    @endif
                                    <span class="badge {{ $selectedPembelian->status_pembayaran?->badgeClass() ?? 'bg-secondary' }}">{{ $selectedPembelian->status_pembayaran?->label() }}</span>
                                </div>
                                <div class="fw-bold text-dark">{{ $selectedPembelian->supplier?->nama_supplier ?? '-' }}</div>
                                @if ($canViewPrices)
                                    <div class="d-flex flex-wrap gap-3 small mt-1">
                                        <span class="text-muted">Tagihan Aktif: <strong class="text-dark font-monospace">Rp {{ number_format($selectedPembelian->tagihanAktif(), 0, ',', '.') }}</strong></span>
                                        <span class="text-muted">Sisa Hutang: <strong class="{{ $sisaHutangPo > 0 ? 'text-danger' : 'text-success' }} font-monospace">Rp {{ number_format($sisaHutangPo, 0, ',', '.') }}</strong></span>
                                        @if ((float) ($selectedPembelian->supplier?->saldo_kredit ?? 0) > 0)
                                            <span class="text-success">Saldo Deposit: <strong class="font-monospace">Rp {{ number_format((float) $selectedPembelian->supplier->saldo_kredit, 0, ',', '.') }}</strong></span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <button type="button" wire:click="clearPembelian" class="btn btn-sm btn-outline-danger bg-white flex-shrink-0 text-nowrap">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti PO
                            </button>
                        </div>
                    @else
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Cari Faktur Pembelian (Barang Sudah Diterima) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" wire:model.live.debounce.300ms="purchaseSearch" class="form-control"
                                    placeholder="Ketik no. PO (PB-...), no. faktur supplier, atau nama supplier...">
                                @if (filled($purchaseSearch))
                                    <button type="button" wire:click="$set('purchaseSearch', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>
                            @error('pembelian_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="list-group" style="max-height: 290px; overflow-y: auto;">
                            @forelse ($purchaseResults as $pb)
                                <button type="button" wire:click="selectPembelian({{ $pb->id }})"
                                    class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-bold font-monospace text-primary small">{{ $pb->no_pembelian }}</span>
                                            <span class="badge {{ $pb->status?->badgeClass() ?? 'bg-secondary' }}" style="font-size: 0.66rem;">{{ $pb->status?->label() }}</span>
                                            <span class="text-muted small">{{ $pb->tanggal?->format('d/m/Y') }}</span>
                                        </div>
                                        <div class="small text-dark fw-semibold text-truncate">{{ $pb->supplier?->nama_supplier ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $pb->details_count }} jenis barang
                                            @if ($pb->no_faktur_supplier)
                                                &bull; Faktur: {{ $pb->no_faktur_supplier }}
                                            @endif
                                        </div>
                                    </div>
                                    @if ($canViewPrices)
                                        <div class="text-end flex-shrink-0">
                                            <div class="fw-bold font-monospace small text-dark">Rp {{ number_format($pb->tagihanAktif(), 0, ',', '.') }}</div>
                                            @if ((float) $pb->sisa_hutang > 0)
                                                <div class="text-danger font-monospace" style="font-size: 0.72rem;">Hutang: Rp {{ number_format((float) $pb->sisa_hutang, 0, ',', '.') }}</div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="btn btn-sm btn-outline-primary py-0 px-2 flex-shrink-0">Pilih</span>
                                    @endif
                                </button>
                            @empty
                                <div class="list-group-item text-center text-muted small py-4">
                                    Tidak ditemukan pembelian yang sudah diterima barangnya.
                                </div>
                            @endforelse
                        </div>
                    @endif
                @else
                    @if ($selectedSupplier)
                        <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center gap-2">
                            <div class="min-w-0">
                                <span class="badge bg-dark mb-1">Mode Tanpa PO</span>
                                <div class="fw-bold text-dark">{{ $selectedSupplier->nama_supplier }}</div>
                                <div class="small text-muted">
                                    {{ $selectedSupplier->kontak ?: 'Tanpa kontak' }}
                                    @if ($canViewPrices)
                                        &bull; Saldo Deposit: <strong class="text-success font-monospace">Rp {{ number_format((float) $selectedSupplier->saldo_kredit, 0, ',', '.') }}</strong>
                                    @endif
                                </div>
                            </div>
                            <button type="button" wire:click="clearSupplier" class="btn btn-sm btn-outline-danger bg-white text-nowrap">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti
                            </button>
                        </div>
                    @else
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Cari Supplier <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-building text-muted"></i></span>
                                <input type="text" wire:model.live.debounce.300ms="supplierSearch" class="form-control"
                                    placeholder="Ketik nama atau nomor kontak supplier...">
                            </div>
                            @error('supplier_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="list-group" style="max-height: 240px; overflow-y: auto;">
                            @forelse ($supplierResults as $sup)
                                <button type="button" wire:click="selectSupplier({{ $sup->id }})"
                                    class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark small text-truncate">{{ $sup->nama_supplier }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $sup->kontak ?: '-' }}</div>
                                    </div>
                                    <span class="btn btn-sm btn-outline-primary py-0 px-2">Pilih</span>
                                </button>
                            @empty
                                <div class="list-group-item text-center text-muted small py-3">Supplier tidak ditemukan.</div>
                            @endforelse
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <!-- ================================================================= -->
        <!-- STEP 2: DAFTAR BARANG DIRETUR & SUMBER STOK (GUDANG vs BS)        -->
        <!-- ================================================================= -->
        @if ($selectedPembelian || ($mode === 'tanpa_po' && $selectedSupplier))
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-2">
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-0 text-primary">
                            <i class="bi bi-2-circle-fill me-1"></i>Daftar Barang Diretur ke Supplier
                        </h6>
                        <small class="text-muted">Pilih sumber <strong>Stok Gudang</strong> (potong stok aktif) atau <strong>Barang BS / Non-Stok</strong> (klaim barang pecah tanpa potong stok jual).</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0 w-100 w-md-auto justify-content-md-end">
                        @if ($mode === 'pembelian' && ! empty($returnItems))
                            <button type="button" wire:click="selectAllReturnItems" class="btn btn-sm btn-outline-primary text-nowrap">
                                <i class="bi bi-check-all me-1"></i>Pilih Semua
                            </button>
                        @endif
                        @if ($mode === 'tanpa_po')
                            <button type="button" wire:click="openCatalogModal('retur')" class="btn btn-sm btn-primary text-nowrap">
                                <i class="bi bi-grid-3x3-gap me-1"></i>+ Pilih dari Katalog
                            </button>
                        @endif
                    </div>
                </div>

                <div class="card-body p-0">
                    @if (empty($returnItems))
                        <div class="text-center py-5 px-3 text-muted">
                            <i class="bi bi-box-seam display-6 d-block mb-2 opacity-50"></i>
                            <div class="fw-semibold text-dark mb-1">Belum ada barang yang ditambahkan</div>
                            <small class="d-block mb-3">Klik tombol di bawah untuk memilih produk yang akan diklaim ke supplier.</small>
                            <button type="button" wire:click="openCatalogModal('retur')" class="btn btn-primary btn-sm">
                                <i class="bi bi-grid-3x3-gap me-1"></i>Buka Katalog Produk
                            </button>
                        </div>
                    @else
                        <!-- Desktop Wide Table (>= 1200px) -->
                        <div class="table-responsive d-none d-xl-block">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.7rem;">
                                        <th class="ps-3 py-3 text-center" style="width: 42px;">Pilih</th>
                                        <th class="py-3">Produk</th>
                                        <th class="py-3" style="width: 155px;">Qty Retur</th>
                                        <th class="py-3" style="width: 195px;">Sumber Barang</th>
                                        @if ($canViewPrices)
                                            <th class="py-3" style="width: 145px;">Harga Beli (Rp)</th>
                                            <th class="pe-3 py-3 text-end" style="width: 135px;">Subtotal</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($returnItems as $idx => $item)
                                        @php
                                            $isDisabled = $item['max_retur'] !== null && (float) $item['max_retur'] <= 0;
                                            $isSelected = ! empty($item['selected']);
                                            $qty = (float) ($item['jumlah'] ?: 0);
                                            $hrg = (float) ($item['harga_beli'] ?: 0);
                                            $sub = $isSelected ? round($qty * $hrg, 2) : 0;
                                        @endphp
                                        <tr wire:key="rs-item-row-{{ $idx }}-{{ $item['produk_id'] }}" class="{{ $isSelected ? 'table-primary bg-opacity-10' : ($isDisabled ? 'table-light opacity-50' : '') }}">
                                            <td class="ps-3 text-center">
                                                @if ($mode === 'pembelian')
                                                    <input type="checkbox" class="form-check-input" style="width: 1.2rem; height: 1.2rem; cursor: pointer;"
                                                        wire:click="toggleReturnItem({{ $idx }})" @checked($isSelected) @disabled($isDisabled)>
                                                @else
                                                    <button type="button" wire:click="removeReturnItem({{ $idx }})" class="btn btn-sm btn-outline-danger py-0 px-1" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-start gap-2">
                                                    @if (! empty($item['foto_url']))
                                                        <img src="{{ $item['foto_url'] }}" alt="{{ $item['nama'] }}" class="rounded border object-fit-cover flex-shrink-0"
                                                            style="width: 36px; height: 36px; cursor: pointer;"
                                                            @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($item['foto_url']) }}, nama: {{ \Illuminate\Support\Js::from($item['nama']) }}, kode: {{ \Illuminate\Support\Js::from($item['kode_katalog']) }} })">
                                                    @endif
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-dark small">{{ $item['nama'] }}</div>
                                                        <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                            @if (! empty($item['kode_katalog']))
                                                                <span class="badge bg-light text-secondary border font-monospace">{{ $item['kode_katalog'] }}</span>
                                                            @endif
                                                            @if ($mode === 'pembelian')
                                                                <span class="badge bg-light text-dark border">Diterima: {{ $fmtQty((float) $item['qty_diterima']) }}</span>
                                                                @if ((float) $item['qty_sudah_retur'] > 0)
                                                                    <span class="badge bg-warning-subtle text-warning-emphasis border">Sudah retur: {{ $fmtQty((float) $item['qty_sudah_retur']) }}</span>
                                                                @endif
                                                                @if ($isDisabled)
                                                                    <span class="badge bg-secondary">Habis Diretur</span>
                                                                @else
                                                                    <span class="badge bg-info-subtle text-info-emphasis border">Sisa: {{ $fmtQty((float) $item['max_retur']) }}</span>
                                                                @endif
                                                            @else
                                                                <span class="badge bg-light text-dark border">Stok Gudang: {{ $fmtQty((float) $item['stok_gudang']) }}</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="any" min="0.001"
                                                        @if ($item['max_retur'] !== null) max="{{ $item['max_retur'] }}" @endif
                                                        wire:model.live.debounce.300ms="returnItems.{{ $idx }}.jumlah"
                                                        class="form-control text-end fw-bold font-monospace px-2" @disabled($isDisabled)>
                                                    @if ($item['max_retur'] !== null && (float) $item['max_retur'] > 0)
                                                        <button type="button" wire:click="setMaxReturnQty({{ $idx }})" class="btn btn-outline-secondary px-2">Max</button>
                                                    @else
                                                        <span class="input-group-text bg-light text-muted px-2">{{ $item['satuan'] }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <select wire:model.live="returnItems.{{ $idx }}.sumber_stok" class="form-select form-select-sm" @disabled($isDisabled)>
                                                    @foreach ($sumberOptions as $opt)
                                                        <option value="{{ $opt->value }}">{{ $opt->shortLabel() }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="mt-1" style="font-size: 0.68rem;">
                                                    @if ($item['sumber_stok'] === 'stok_gudang')
                                                        <span class="text-primary"><i class="bi bi-dash-circle me-1"></i>Memotong stok gudang</span>
                                                    @else
                                                        <span class="text-danger"><i class="bi bi-shield-check me-1"></i>Stok aktif tidak berubah</span>
                                                    @endif
                                                </div>
                                            </td>
                                            @if ($canViewPrices)
                                                <td>
                                                    <input type="number" step="any" min="0" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.harga_beli"
                                                        class="form-control form-control-sm text-end font-monospace" @disabled($isDisabled)>
                                                </td>
                                                <td class="pe-3 text-end text-nowrap">
                                                    <div class="fw-bold font-monospace small {{ $isSelected ? 'text-primary' : 'text-muted' }}">
                                                        Rp {{ number_format($sub, 0, ',', '.') }}
                                                    </div>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tablet & Mobile Spacious Touch Cards (< 1200px) -->
                        <div class="d-xl-none">
                            @foreach ($returnItems as $idx => $item)
                                @php
                                    $isDisabled = $item['max_retur'] !== null && (float) $item['max_retur'] <= 0;
                                    $isSelected = ! empty($item['selected']);
                                    $qty = (float) ($item['jumlah'] ?: 0);
                                    $hrg = (float) ($item['harga_beli'] ?: 0);
                                    $sub = $isSelected ? round($qty * $hrg, 2) : 0;
                                @endphp
                                <div wire:key="rs-item-mob-{{ $idx }}-{{ $item['produk_id'] }}" class="p-3 border-bottom {{ $isSelected ? 'bg-primary-subtle bg-opacity-25' : ($isDisabled ? 'bg-light opacity-50' : '') }}">
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        @if ($mode === 'pembelian')
                                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" style="width: 1.25rem; height: 1.25rem;"
                                                wire:click="toggleReturnItem({{ $idx }})" @checked($isSelected) @disabled($isDisabled)>
                                        @endif
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-bold text-dark small">{{ $item['nama'] }}</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                @if ($mode === 'pembelian')
                                                    <span class="badge bg-light text-dark border">Diterima: {{ $fmtQty((float) $item['qty_diterima']) }}</span>
                                                    <span class="badge bg-info-subtle text-info-emphasis border">Sisa: {{ $fmtQty((float) $item['max_retur']) }}</span>
                                                @else
                                                    <span class="badge bg-light text-dark border">Stok Gudang: {{ $fmtQty((float) $item['stok_gudang']) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($mode === 'tanpa_po')
                                            <button type="button" wire:click="removeReturnItem({{ $idx }})" class="btn btn-sm btn-outline-danger py-0 px-2">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="row g-2 mt-1">
                                        <div class="col-6 col-md-4">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Qty Retur</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0.001" wire:model.live.debounce.300ms="returnItems.{{ $idx }}.jumlah"
                                                    class="form-control text-end fw-bold font-monospace" @disabled($isDisabled)>
                                                @if ($item['max_retur'] !== null && (float) $item['max_retur'] > 0)
                                                    <button type="button" wire:click="setMaxReturnQty({{ $idx }})" class="btn btn-outline-secondary">Max</button>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Sumber Barang</label>
                                            <select wire:model.live="returnItems.{{ $idx }}.sumber_stok" class="form-select form-select-sm" @disabled($isDisabled)>
                                                @foreach ($sumberOptions as $opt)
                                                    <option value="{{ $opt->value }}">{{ $opt->shortLabel() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @if ($canViewPrices)
                                            <div class="col-12 col-md-4">
                                                <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Harga Beli (Rp)</label>
                                                <input type="number" step="any" min="0" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.harga_beli"
                                                    class="form-control form-control-sm text-end font-monospace" @disabled($isDisabled)>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                                        <span class="{{ $item['sumber_stok'] === 'stok_gudang' ? 'text-primary' : 'text-danger' }}" style="font-size: 0.72rem;">
                                            {{ $item['sumber_stok'] === 'stok_gudang' ? 'Potong stok gudang' : 'Barang BS (Non-Stok)' }}
                                        </span>
                                        @if ($canViewPrices)
                                            <span class="fw-bold font-monospace text-primary">Rp {{ number_format($sub, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Step 2 Totals Bar -->
                        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small text-muted">
                                Item dipilih: <strong class="text-dark">{{ $selectedCount }} jenis</strong>
                            </div>
                            @if ($canViewPrices)
                                <div class="fw-bold text-primary font-monospace fs-6">
                                    Estimasi Nilai Retur: Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- STEP 3: STATUS PENYELESAIAN (PENDING vs LANGSUNG SELESAI)         -->
            <!-- ================================================================= -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-3-circle-fill me-1"></i>Status Penyelesaian &amp; Alasan Retur
                    </h6>
                </div>
                <div class="card-body p-3">
                    <!-- 2-Mode Workflow Cards -->
                    <div class="row g-2 mb-4">
                        <div class="col-12 col-md-6">
                            <button type="button" wire:click="$set('workflowMode', 'menunggu_supplier')"
                                class="btn w-100 h-100 text-start p-3 rounded-3 border {{ $workflowMode === 'menunggu_supplier' ? 'btn-warning bg-warning-subtle text-dark border-warning border-2 shadow-sm' : 'btn-light bg-white text-dark' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small"><i class="bi bi-hourglass-split me-1 text-warning-emphasis"></i>Kirim &amp; Tunggu Respons Supplier (Pending)</span>
                                    @if ($workflowMode === 'menunggu_supplier')
                                        <i class="bi bi-check-circle-fill text-warning-emphasis"></i>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    Barang diserahkan ke sopir/ekspedisi hari ini, cetak <strong>Surat Jalan Retur</strong>, lalu selesaikan klaim nanti saat pengganti/potong nota tiba.
                                </div>
                            </button>
                        </div>
                        <div class="col-12 col-md-6">
                            <button type="button" wire:click="$set('workflowMode', 'selesai')"
                                class="btn w-100 h-100 text-start p-3 rounded-3 border {{ $workflowMode === 'selesai' ? 'btn-success bg-success-subtle text-success-emphasis border-success border-2 shadow-sm' : 'btn-light bg-white text-dark' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold small"><i class="bi bi-check2-all me-1 text-success"></i>Langsung Selesai di Tempat</span>
                                    @if ($workflowMode === 'selesai')
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.74rem;">
                                    Supplier langsung menyetujui hari ini (langsung potong hutang, terima barang pengganti, refund, atau tambah saldo deposit).
                                </div>
                            </button>
                        </div>
                    </div>

                    @if ($workflowMode === 'selesai')
                        <!-- 4 Visual Settlement Cards -->
                        <div class="row g-2 mb-3">
                            @foreach ($metodeOptions as $mOpt)
                                @php
                                    $isBlockedFinance = ! $canViewPrices && $mOpt->value !== 'tukar_barang';
                                    $isBlockedHutang = $mOpt->value === 'potong_hutang' && (! $selectedPembelian || $sisaHutangPo <= 0);
                                    $isDisabledOpt = $isBlockedFinance || $isBlockedHutang;
                                    $isActiveOpt = $metode_penyelesaian === $mOpt->value;
                                @endphp
                                <div class="col-6 col-md-3">
                                    <button type="button"
                                        wire:click="$set('metode_penyelesaian', '{{ $mOpt->value }}')"
                                        @disabled($isDisabledOpt)
                                        class="btn w-100 h-100 text-start p-3 rounded-3 border {{ $isActiveOpt ? 'btn-primary bg-primary-subtle text-primary-emphasis border-primary border-2 shadow-sm' : 'btn-light bg-white text-dark' }} {{ $isDisabledOpt ? 'opacity-50' : '' }}">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <i class="bi {{ $mOpt->icon() }} fs-5 {{ $isActiveOpt ? 'text-primary' : 'text-secondary' }}"></i>
                                            @if ($isActiveOpt)
                                                <i class="bi bi-check-circle-fill text-primary"></i>
                                            @endif
                                        </div>
                                        <div class="fw-bold small">{{ $mOpt->shortLabel() }}</div>
                                        <div class="text-muted mt-1" style="font-size: 0.7rem; line-height: 1.25;">
                                            @if ($isBlockedFinance)
                                                Khusus izin harga beli
                                            @elseif ($isBlockedHutang)
                                                PO lunas / tanpa hutang
                                            @else
                                                {{ $mOpt->description() }}
                                            @endif
                                        </div>
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        <!-- Conditional Settlement Detail Panel -->
                        @if ($metode_penyelesaian === 'potong_hutang' && $canViewPrices)
                            <div class="p-3 rounded-3 bg-warning-subtle bg-opacity-25 border border-warning-subtle mb-3">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <div class="small text-muted">Sisa Hutang PO Saat Ini</div>
                                        <div class="fw-bold font-monospace text-danger">Rp {{ number_format($sisaHutangPo, 0, ',', '.') }}</div>
                                    </div>
                                    <div class="col-6">
                                        <div class="small text-muted">Akan Memotong Hutang</div>
                                        <div class="fw-bold font-monospace text-primary">Rp {{ number_format($estPotongHutang, 0, ',', '.') }}</div>
                                    </div>
                                </div>
                                @if ($estKelebihanHutang > 0)
                                    <div class="mt-2 pt-2 border-top row g-2 align-items-center">
                                        <div class="col-12 col-md-7 small">
                                            Kelebihan nilai retur <strong class="font-monospace text-success">Rp {{ number_format($estKelebihanHutang, 0, ',', '.') }}</strong> dialihkan ke:
                                        </div>
                                        <div class="col-12 col-md-5">
                                            <select wire:model.live="kelebihan_hutang_ke" class="form-select form-select-sm">
                                                <option value="saldo_kredit">Simpan ke Saldo Deposit Supplier</option>
                                                <option value="refund">Refund Dana dari Supplier</option>
                                            </select>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @elseif ($metode_penyelesaian === 'refund' && $canViewPrices)
                            <div class="p-3 rounded-3 bg-danger-subtle bg-opacity-25 border border-danger-subtle mb-3">
                                <div class="row g-2">
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Metode Refund</label>
                                        <select wire:model.live="metode_refund" class="form-select form-select-sm">
                                            <option value="transfer">Transfer Bank</option>
                                            <option value="tunai">Tunai</option>
                                        </select>
                                    </div>
                                    @if ($metode_refund === 'transfer')
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">Bank Pengirim / Tujuan</label>
                                            <input type="text" wire:model="bank_refund" class="form-control form-control-sm" placeholder="BCA / Mandiri...">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label small fw-semibold mb-1">No. Referensi Transfer</label>
                                            <input type="text" wire:model="referensi_refund" class="form-control form-control-sm" placeholder="Opsional">
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @elseif ($metode_penyelesaian === 'saldo_kredit' && $canViewPrices)
                            @php $curSaldoSup = (float) ($selectedSupplier?->saldo_kredit ?? $selectedPembelian?->supplier?->saldo_kredit ?? 0); @endphp
                            <div class="p-3 rounded-3 bg-success-subtle bg-opacity-25 border border-success-subtle mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="small">
                                    <strong class="text-success-emphasis"><i class="bi bi-wallet2 me-1"></i>Saldo Deposit Supplier</strong><br>
                                    <span class="text-muted">Bisa langsung dipakai 1 klik saat bayar di halaman Hutang Supplier.</span>
                                </div>
                                <div class="text-end font-monospace small">
                                    <div class="text-muted">Saat ini: Rp {{ number_format($curSaldoSup, 0, ',', '.') }}</div>
                                    <div class="fw-bold text-success">Menjadi: Rp {{ number_format($curSaldoSup + $totalNilaiRetur, 0, ',', '.') }}</div>
                                </div>
                            </div>
                        @elseif ($metode_penyelesaian === 'tukar_barang')
                            <div class="border border-info-subtle rounded-3 overflow-hidden mb-3">
                                <div class="bg-info-subtle bg-opacity-50 px-3 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="fw-bold text-info-emphasis small">
                                        <i class="bi bi-arrow-left-right me-1"></i>Barang Pengganti yang Diterima (Masuk Stok Gudang)
                                    </div>
                                    <button type="button" wire:click="openCatalogModal('tukar')" class="btn btn-sm btn-info text-white fw-semibold text-nowrap">
                                        <i class="bi bi-grid-3x3-gap me-1"></i>+ Pilih Barang Pengganti
                                    </button>
                                </div>

                                @if (empty($tukarItems))
                                    <div class="p-4 text-center text-muted small bg-white">
                                        Belum ada barang pengganti dipilih. Klik <strong>+ Pilih Barang Pengganti</strong> di atas.
                                    </div>
                                @else
                                    <div class="table-responsive bg-white">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead class="table-light">
                                                <tr class="small text-secondary text-uppercase" style="font-size: 0.7rem;">
                                                    <th class="ps-3 py-2">Produk Pengganti</th>
                                                    <th class="py-2" style="width: 115px;">Qty</th>
                                                    @if ($canViewPrices)
                                                        <th class="py-2" style="width: 145px;">Harga Beli</th>
                                                        <th class="py-2 text-end" style="width: 125px;">Subtotal</th>
                                                    @endif
                                                    <th class="pe-3 py-2 text-center" style="width: 44px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($tukarItems as $tIdx => $tItem)
                                                    @php $tSub = round(((float) ($tItem['jumlah'] ?: 0)) * ((float) ($tItem['harga_satuan'] ?: 0)), 2); @endphp
                                                    <tr wire:key="rs-tukar-{{ $tIdx }}-{{ $tItem['produk_id'] }}">
                                                        <td class="ps-3">
                                                            <div class="fw-semibold text-dark small">{{ $tItem['nama'] }}</div>
                                                            <div class="text-muted font-monospace" style="font-size: 0.7rem;">{{ $tItem['kode_katalog'] ?? '-' }}</div>
                                                        </td>
                                                        <td>
                                                            <input type="number" step="any" min="0.001" wire:model.live.debounce.300ms="tukarItems.{{ $tIdx }}.jumlah"
                                                                class="form-control form-control-sm text-end fw-bold font-monospace">
                                                        </td>
                                                        @if ($canViewPrices)
                                                            <td>
                                                                <input type="number" step="any" min="0" wire:model.live.debounce.300ms="tukarItems.{{ $tIdx }}.harga_satuan"
                                                                    class="form-control form-control-sm text-end font-monospace">
                                                            </td>
                                                            <td class="text-end font-monospace fw-bold small text-nowrap">Rp {{ number_format($tSub, 0, ',', '.') }}</td>
                                                        @endif
                                                        <td class="pe-3 text-center">
                                                            <button type="button" wire:click="removeTukarItem({{ $tIdx }})" class="btn btn-sm btn-outline-danger py-0 px-1">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($canViewPrices)
                                        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <div class="small">
                                                Retur: <strong class="font-monospace">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</strong>
                                                &nbsp;|&nbsp; Pengganti: <strong class="font-monospace">Rp {{ number_format($totalNilaiTukar, 0, ',', '.') }}</strong>
                                            </div>
                                            <div>
                                                @if ($selisihTukar > 0)
                                                    <span class="badge bg-warning text-dark font-monospace">Toko Tambah Bayar: Rp {{ number_format($selisihTukar, 0, ',', '.') }}</span>
                                                @elseif ($selisihTukar < 0)
                                                    <span class="badge bg-success font-monospace">Supplier Kembalikan: Rp {{ number_format(abs($selisihTukar), 0, ',', '.') }}</span>
                                                @else
                                                    <span class="badge bg-primary font-monospace">Impas (Rp 0)</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                @endif
                            </div>
                        @endif
                    @endif

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">No. Referensi / Nota Debet Supplier</label>
                            <input type="text" wire:model="no_referensi_supplier" class="form-control form-control-sm" placeholder="Opsional (misal DN-2026-01)">
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label small fw-semibold">Alasan Retur &amp; Catatan Kerusakan <span class="text-danger">*</span></label>
                            <textarea wire:model="alasan" rows="2" class="form-control @error('alasan') is-invalid @enderror"
                                placeholder="Contoh: 5 dus PVC pecah sudut bawaan kontainer, 2 dus motif tidak sesuai PO..."></textarea>
                            @error('alasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="small">
                        <span class="text-muted">Ringkasan:</span>
                        <strong class="text-dark ms-1">{{ $selectedCount }} item</strong>
                        @if ($canViewPrices)
                            &bull; <strong class="text-primary font-monospace">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</strong>
                        @endif
                        &bull;
                        <span class="badge {{ $workflowMode === 'selesai' ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ $workflowMode === 'selesai' ? 'Langsung Selesai' : 'Menunggu Supplier' }}
                        </span>
                    </div>
                    <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                        <a href="{{ route('retur-supplier.index') }}" class="btn btn-outline-secondary bg-white">Batal</a>
                        <button type="submit" class="btn btn-primary fw-bold px-4 text-nowrap" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">
                                <i class="bi bi-check-circle me-1"></i>Simpan Retur Supplier
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </form>

    <!-- ===================================================================== -->
    <!-- MODAL MULTI-PILIH KATALOG (Mode List & Grid Foto Motif + 0ms Zoom)    -->
    <!-- ===================================================================== -->
    @if ($isCatalogModalOpen)
        @php
            $isTukarMode = $catalogTarget === 'tukar';
            $hasActiveCatalogFilter = filled($catalogKategoriId) || filled($catalogMerekId) || filled($catalogStatusStok);
        @endphp
        <div
            class="modal fade show d-block"
            tabindex="-1"
            style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;"
            aria-modal="true"
            role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedProductIds'),
                viewMode: (function () { try { return localStorage.getItem('returSupCatalogViewMode') || 'list'; } catch (e) { return 'list'; } })(),
                setViewMode(m) {
                    this.viewMode = m;
                    try { localStorage.setItem('returSupCatalogViewMode', m); } catch (e) {}
                },
                isSelected(id) { return this.selected.includes(Number(id)); },
                toggle(id) {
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
                    <div class="modal-header {{ $isTukarMode ? 'bg-info text-white' : 'bg-primary text-white' }} py-2 py-sm-3 px-3">
                        <div class="min-w-0 d-flex align-items-center gap-2">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="bi {{ $isTukarMode ? 'bi-arrow-left-right' : 'bi-grid-3x3-gap' }} me-2"></i>
                                {{ $isTukarMode ? 'Pilih Barang Pengganti dari Supplier' : 'Pilih Barang Diretur dari Katalog' }}
                            </h6>
                            <span wire:loading wire:target="catalogSearchQuery,catalogKategoriId,catalogMerekId,catalogStatusStok,catalogViewTab,setCatalogMerek,setCatalogViewTab,loadMoreCatalog" class="spinner-border spinner-border-sm text-white" role="status"></span>
                        </div>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeCatalogModal" aria-label="Close"></button>
                    </div>

                    <div class="p-2 p-sm-3 bg-light border-bottom flex-shrink-0" x-data="{ showFilters: false }">
                        <div class="row g-2 mb-2 align-items-center">
                            <div class="col-12 col-md-5">
                                <div class="d-flex gap-2">
                                    <div class="input-group input-group-sm flex-grow-1">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" wire:model.live.debounce.350ms="catalogSearchQuery" class="form-control border-start-0"
                                            placeholder="Cari nama produk, ukuran, atau SKU...">
                                        @if (filled($catalogSearchQuery))
                                            <button type="button" wire:click="$set('catalogSearchQuery', '')" class="btn btn-outline-secondary">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        @endif
                                    </div>
                                    <button type="button" @click="showFilters = !showFilters"
                                        class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 text-nowrap"
                                        :class="showFilters ? 'btn-dark text-white' : '{{ $hasActiveCatalogFilter ? 'btn-primary text-white' : 'btn-outline-secondary bg-white text-dark' }}'">
                                        <i class="bi bi-sliders"></i><span>Filter</span>
                                    </button>
                                </div>
                            </div>
                            <div class="col-6 col-md-4 d-md-block" :class="showFilters ? 'd-block' : 'd-none'">
                                <select wire:model.live="catalogKategoriId" class="form-select form-select-sm">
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
                                <select wire:model.live="catalogStatusStok" class="form-select form-select-sm">
                                    <option value="">Semua Stok</option>
                                    <option value="ada_stok">Ada Stok (&gt; 0)</option>
                                    <option value="kritis">Di Bawah Min</option>
                                    <option value="menipis">Menipis</option>
                                    <option value="habis">Stok Habis (0)</option>
                                    <option value="aman">Stok Aman</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap mb-2 pb-1">
                            <button type="button" wire:click="setCatalogMerek(null)"
                                class="btn btn-sm py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === null ? ($isTukarMode ? 'btn-info text-white fw-semibold' : 'btn-primary fw-semibold') : 'btn-outline-secondary bg-white text-dark' }}"
                                style="font-size: 0.74rem;">
                                Semua Merek
                            </button>
                            @foreach ($mereks as $mrk)
                                <button type="button" wire:click="setCatalogMerek({{ $mrk->id }})"
                                    class="btn btn-sm py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === $mrk->id ? ($isTukarMode ? 'btn-info text-white fw-semibold' : 'btn-primary fw-semibold') : 'btn-outline-secondary bg-white text-dark' }}"
                                    style="font-size: 0.74rem;">
                                    {{ $mrk->nama_merek }}
                                </button>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" wire:click="setCatalogViewTab('all')"
                                    class="btn py-1 px-2 px-sm-3 text-nowrap {{ $catalogViewTab === 'all' ? 'btn-primary fw-semibold' : 'btn-outline-primary bg-white' }}"
                                    style="font-size: 0.76rem;">
                                    Semua ({{ $catalogTotalCount }})
                                </button>
                                <button type="button" wire:click="setCatalogViewTab('selected')"
                                    class="btn py-1 px-2 px-sm-3 text-nowrap {{ $catalogViewTab === 'selected' ? 'btn-success fw-semibold' : 'btn-outline-success bg-white' }}"
                                    style="font-size: 0.76rem;">
                                    <i class="bi bi-check2-circle me-1"></i>Terpilih (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>)
                                </button>
                            </div>
                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" @click="setViewMode('list')" class="btn py-1 px-2"
                                        :class="viewMode === 'list' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark'" title="Tampilan Daftar">
                                        <i class="bi bi-list-ul"></i>
                                    </button>
                                    <button type="button" @click="setViewMode('grid')" class="btn py-1 px-2"
                                        :class="viewMode === 'grid' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark'" title="Tampilan Grid Foto Motif">
                                        <i class="bi bi-grid-fill"></i>
                                    </button>
                                </div>
                                <button type="button" wire:click="selectAllFoundCatalogProducts" class="btn btn-sm btn-outline-secondary bg-white text-dark py-1 px-2 text-nowrap" style="font-size: 0.74rem;">
                                    <i class="bi bi-check-all me-1"></i><span class="d-none d-sm-inline">Pilih Semua</span><span class="d-sm-none">Semua</span>
                                </button>
                                <button type="button" x-show="selected.length > 0" @click="clearAll()" class="btn btn-sm btn-outline-danger bg-white py-1 px-2 text-nowrap" style="font-size: 0.74rem;" x-cloak>
                                    <i class="bi bi-x-circle me-1"></i>Reset
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body p-0 overflow-x-hidden">
                        @if ($catalogProducts->isEmpty())
                            <div class="text-center py-5 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                <div class="fw-semibold">Tidak ada produk yang cocok</div>
                            </div>
                        @else
                            <div x-show="viewMode === 'list'">
                                <div class="list-group list-group-flush">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, (float) $prod->stok_minimum);
                                            $alreadyAdded = in_array((int) $prod->id, $existingModalProductIds, true);
                                        @endphp
                                        <div wire:key="rs-cat-list-{{ $prod->id }}" @click="toggle({{ $prod->id }})"
                                            :class="isSelected({{ $prod->id }}) ? '{{ $isTukarMode ? 'bg-info-subtle border-start border-4 border-info' : 'bg-primary-subtle border-start border-4 border-primary' }}' : ''"
                                            class="list-group-item list-group-item-action py-2 px-3" style="cursor: pointer;">
                                            <div class="d-flex align-items-start gap-2">
                                                <div class="pt-1 flex-shrink-0" @click.stop>
                                                    <input type="checkbox" class="form-check-input m-0" style="width: 1.2rem; height: 1.2rem; cursor: pointer;"
                                                        :checked="isSelected({{ $prod->id }})" @change="toggle({{ $prod->id }})">
                                                </div>
                                                <div class="flex-shrink-0" @click.stop>
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}" class="rounded-3 border object-fit-cover"
                                                            style="width: 42px; height: 42px; cursor: pointer;" loading="lazy"
                                                            @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($prod->foto_url) }}, nama: {{ \Illuminate\Support\Js::from($prod->nama) }}, kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }} })">
                                                    @else
                                                        <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center text-muted" style="width: 42px; height: 42px;">
                                                            <i class="bi bi-image"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                                <div class="min-w-0 flex-grow-1 d-flex justify-content-between align-items-start gap-2">
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-dark small text-break">{{ $prod->nama }}</div>
                                                        <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.72rem;">
                                                            <span class="badge bg-light text-secondary border font-monospace">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                            <span class="badge bg-light text-dark border">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                            @if ($alreadyAdded)
                                                                <span class="badge bg-info-subtle text-info-emphasis border">Sudah di daftar</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="text-end flex-shrink-0 text-nowrap">
                                                        <span class="badge {{ $statusStok->badgeClass() }}" style="font-size: 0.7rem;">Stok: {{ $fmtQty($currentStok) }}</span>
                                                        @if ($canViewPrices)
                                                            <div class="fw-bold text-primary font-monospace small mt-1">HPP Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}</div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <div x-show="viewMode === 'grid'" x-cloak class="p-2 p-sm-3 bg-light">
                                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-2 g-sm-3">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, (float) $prod->stok_minimum);
                                            $alreadyAdded = in_array((int) $prod->id, $existingModalProductIds, true);
                                        @endphp
                                        <div class="col" wire:key="rs-cat-grid-{{ $prod->id }}">
                                            <div @click="toggle({{ $prod->id }})"
                                                :class="isSelected({{ $prod->id }}) ? '{{ $isTukarMode ? 'border-info border-2 shadow-sm bg-info-subtle bg-opacity-25' : 'border-primary border-2 shadow-sm bg-primary-subtle bg-opacity-10' }}' : 'border bg-white'"
                                                class="card h-100 rounded-3 overflow-hidden" style="cursor: pointer;">
                                                <div class="position-relative bg-light border-bottom" style="aspect-ratio: 4 / 3; overflow: hidden;">
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                                                        <button type="button" class="btn btn-dark btn-sm position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center opacity-75"
                                                            style="width: 28px; height: 28px;"
                                                            @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($prod->foto_url) }}, nama: {{ \Illuminate\Support\Js::from($prod->nama) }}, kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }} })">
                                                            <i class="bi bi-zoom-in" style="font-size: 0.78rem;"></i>
                                                        </button>
                                                    @else
                                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                                            <i class="bi bi-image fs-3 opacity-50"></i>
                                                        </div>
                                                    @endif
                                                    <div class="position-absolute top-0 start-0 m-1" @click.stop>
                                                        <input type="checkbox" class="form-check-input m-0 shadow-sm" style="width: 1.25rem; height: 1.25rem; cursor: pointer;"
                                                            :checked="isSelected({{ $prod->id }})" @change="toggle({{ $prod->id }})">
                                                    </div>
                                                    <span class="badge {{ $statusStok->badgeClass() }} position-absolute bottom-0 start-0 m-1 shadow-sm" style="font-size: 0.66rem;">
                                                        Stok: {{ $fmtQty($currentStok) }}
                                                    </span>
                                                </div>
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div>
                                                        <div class="fw-bold text-dark mb-1" style="font-size: 0.82rem; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                            {{ $prod->nama }}
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.64rem;">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                            @if ($alreadyAdded)
                                                                <span class="badge bg-info-subtle text-info-emphasis border" style="font-size: 0.63rem;">Di daftar</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="pt-1 mt-1 border-top d-flex justify-content-between align-items-baseline gap-1">
                                                        @if ($canViewPrices)
                                                            <span class="fw-bold text-primary font-monospace text-nowrap" style="font-size: 0.78rem;">
                                                                HPP Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted text-truncate" style="font-size: 0.7rem;">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                        @endif
                                                        <span class="text-muted text-truncate" style="font-size: 0.66rem;">/ {{ $prod->satuan->value }}</span>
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

                    <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2 flex-shrink-0">
                        <span class="text-muted small d-none d-sm-inline">
                            {{ $isTukarMode ? 'Produk terpilih masuk sebagai barang pengganti dari supplier.' : 'Produk terpilih masuk ke daftar barang retur.' }}
                        </span>
                        <div class="d-flex gap-2 w-100 w-sm-auto ms-sm-auto">
                            <button type="button" class="btn btn-outline-secondary bg-white flex-fill flex-sm-grow-0" wire:click="closeCatalogModal">Tutup</button>
                            <button type="button" class="btn {{ $isTukarMode ? 'btn-info text-white' : 'btn-primary' }} fw-bold flex-fill flex-sm-grow-0 text-nowrap"
                                wire:click="addSelectedCatalogProducts" :disabled="selected.length === 0">
                                <i class="bi bi-check2-circle me-1"></i>Tambahkan (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>) Produk
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
