<div>
    @php
        $fmtQty = static function (float $val): string {
            return rtrim(rtrim(number_format($val, 3, ',', '.'), '0'), ',') ?: '0';
        };
        $totalNilaiRetur = $this->totalNilaiRetur;
        $totalPotongan = $this->totalPotongan;
        $totalNilaiTukar = $this->totalNilaiTukar;
        $selisihTukar = $this->selisihTukar;
        $selectedCount = collect($returnItems)->filter(fn ($r) => ! empty($r['selected']) && (float) ($r['jumlah'] ?: 0) > 0)->count();
        $sisaPiutangInvoice = $selectedInvoice ? (float) $selectedInvoice->sisa_piutang : 0.0;
        $estPotongPiutang = $selectedInvoice ? min($totalNilaiRetur, $sisaPiutangInvoice) : 0.0;
        $estKelebihanPiutang = max(0.0, round($totalNilaiRetur - $estPotongPiutang, 2));
    @endphp

    <!-- Page Header (Top-Right Action Standard) -->
    <div class="d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3 mb-4">
        <div class="min-w-0">
            <h4 class="fw-bold mb-1">Catat Retur Pelanggan</h4>
            <p class="text-muted small mb-0">Pilih faktur penjualan asal, inspeksi kondisi fisik barang (Layak Jual / Rusak BS), dan tentukan penyelesaian keuangan secara otomatis.</p>
        </div>
        <div class="d-flex gap-2 w-100 w-md-auto flex-shrink-0">
            <a href="{{ route('retur-pelanggan.index') }}" class="btn btn-outline-secondary bg-white w-100 w-md-auto text-nowrap">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <!-- Error Alert -->
    @error('general')
        <div class="alert alert-danger border-0 shadow-sm mb-3 d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-octagon-fill flex-shrink-0 mt-1"></i>
            <div>{{ $message }}</div>
        </div>
    @enderror

    <!-- Mode Switcher (Faktur Penjualan vs Tanpa Faktur Owner/Manager) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-start align-items-sm-center flex-column flex-sm-row gap-2">
            <div>
                <div class="fw-bold text-dark small"><i class="bi bi-sliders me-1 text-primary"></i>Mode Pencatatan Retur</div>
                <small class="text-muted">Disarankan menautkan faktur agar harga beli asli, sisa kuota retur, dan potong piutang terhitung otomatis.</small>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2 flex-shrink-0 w-100 w-sm-auto" role="group">
                <button type="button" wire:click="setMode('faktur')"
                    class="btn btn-sm px-3 py-2 text-nowrap {{ $mode === 'faktur' ? 'btn-primary fw-semibold' : 'btn-outline-primary bg-white' }}">
                    <i class="bi bi-receipt me-1"></i>Dari Faktur Penjualan
                </button>
                @if ($canWithoutInvoice)
                    <button type="button" wire:click="setMode('tanpa_faktur')"
                        class="btn btn-sm px-3 py-2 text-nowrap {{ $mode === 'tanpa_faktur' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary bg-white text-dark' }}">
                        <i class="bi bi-shield-lock me-1"></i>Tanpa Faktur <span class="d-none d-md-inline">(Owner/Manager)</span>
                    </button>
                @endif
            </div>
        </div>
    </div>

    <form wire:submit="save">
        <!-- ================================================================= -->
        <!-- STEP 1: FAKTUR / PELANGGAN + TANGGAL & GUDANG PENERIMA            -->
        <!-- ================================================================= -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-1-circle-fill me-1"></i>
                    {{ $mode === 'faktur' ? 'Pilih Faktur Penjualan & Gudang Penerima' : 'Pilih Pelanggan & Gudang Penerima (Tanpa Faktur)' }}
                </h6>
            </div>
            <div class="card-body p-3">
                <div class="row g-3 mb-3">
                    <div class="col-12 col-sm-6 col-md-4">
                        <label class="form-label small fw-semibold">Tanggal Retur <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="form-control @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-sm-6 col-md-8">
                        <label class="form-label small fw-semibold">Gudang Penerima Retur <span class="text-danger">*</span></label>
                        <select wire:model.live="gudang_id" class="form-select @error('gudang_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach ($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @error('gudang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                @if ($mode === 'faktur')
                    @if ($selectedInvoice)
                        <!-- Selected Invoice Summary Card -->
                        <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-3">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                    <span class="badge bg-primary font-monospace">{{ $selectedInvoice->no_penjualan }}</span>
                                    <span class="badge {{ $selectedInvoice->status_pembayaran->badgeClass() }}">{{ $selectedInvoice->status_pembayaran->label() }}</span>
                                    <span class="small text-muted"><i class="bi bi-calendar3 me-1"></i>{{ $selectedInvoice->tanggal?->format('d/m/Y') }}</span>
                                </div>
                                <div class="fw-bold text-dark">{{ $selectedInvoice->pelanggan?->nama ?? '-' }}</div>
                                <div class="d-flex flex-wrap gap-3 small mt-1">
                                    <span class="text-muted">Total Faktur: <strong class="text-dark font-monospace">Rp {{ number_format((float) $selectedInvoice->total_akhir, 0, ',', '.') }}</strong></span>
                                    <span class="text-muted">Sisa Piutang: <strong class="{{ $sisaPiutangInvoice > 0 ? 'text-danger' : 'text-success' }} font-monospace">Rp {{ number_format($sisaPiutangInvoice, 0, ',', '.') }}</strong></span>
                                    @if ((float) ($selectedInvoice->pelanggan?->saldo_kredit ?? 0) > 0)
                                        <span class="text-success">Saldo Kredit: <strong class="font-monospace">Rp {{ number_format((float) $selectedInvoice->pelanggan->saldo_kredit, 0, ',', '.') }}</strong></span>
                                    @endif
                                </div>
                            </div>
                            <button type="button" wire:click="clearInvoice" class="btn btn-sm btn-outline-danger bg-white flex-shrink-0 text-nowrap">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti Faktur
                            </button>
                        </div>
                    @else
                        <!-- Invoice Search & Picker List -->
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Cari Faktur Penjualan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" wire:model.live.debounce.300ms="invoiceSearch" class="form-control"
                                    placeholder="Ketik nomor faktur (PJ-...) atau nama pelanggan...">
                                @if (filled($invoiceSearch))
                                    <button type="button" wire:click="$set('invoiceSearch', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>
                            @error('penjualan_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>

                        <div class="list-group" style="max-height: 290px; overflow-y: auto;">
                            @forelse ($invoiceResults as $inv)
                                <button type="button" wire:click="selectInvoice({{ $inv->id }})"
                                    class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="fw-bold font-monospace text-primary small">{{ $inv->no_penjualan }}</span>
                                            <span class="badge {{ $inv->status_pembayaran->badgeClass() }}" style="font-size: 0.66rem;">{{ $inv->status_pembayaran->label() }}</span>
                                            <span class="text-muted small">{{ $inv->tanggal?->format('d/m/Y') }}</span>
                                        </div>
                                        <div class="small text-dark fw-semibold text-truncate">{{ $inv->pelanggan?->nama ?? '-' }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $inv->details_count }} jenis barang &bull; {{ $inv->gudang?->nama_gudang ?? '-' }}</div>
                                    </div>
                                    <div class="text-end flex-shrink-0">
                                        <div class="fw-bold font-monospace small text-dark">Rp {{ number_format((float) $inv->total_akhir, 0, ',', '.') }}</div>
                                        @if ((float) $inv->sisa_piutang > 0)
                                            <div class="text-danger font-monospace" style="font-size: 0.72rem;">Piutang: Rp {{ number_format((float) $inv->sisa_piutang, 0, ',', '.') }}</div>
                                        @endif
                                    </div>
                                </button>
                            @empty
                                <div class="list-group-item text-center text-muted small py-4">
                                    Tidak ditemukan faktur penjualan aktif yang cocok.
                                </div>
                            @endforelse
                        </div>
                    @endif
                @else
                    <!-- Tanpa Faktur: Customer Picker -->
                    @if ($selectedPelanggan)
                        <div class="p-3 rounded-3 bg-warning-subtle bg-opacity-50 border border-warning-subtle d-flex justify-content-between align-items-center gap-2">
                            <div class="min-w-0">
                                <span class="badge bg-warning text-dark mb-1">Mode Tanpa Faktur</span>
                                <div class="fw-bold text-dark">{{ $selectedPelanggan->nama }}</div>
                                <div class="small text-muted">
                                    {{ $selectedPelanggan->kontak ?: 'Tanpa kontak' }} &bull;
                                    Saldo Kredit: <strong class="text-success font-monospace">Rp {{ number_format((float) $selectedPelanggan->saldo_kredit, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                            <button type="button" wire:click="clearPelanggan" class="btn btn-sm btn-outline-danger bg-white text-nowrap">
                                <i class="bi bi-arrow-repeat me-1"></i>Ganti
                            </button>
                        </div>
                    @else
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Cari Pelanggan <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-person-search text-muted"></i></span>
                                <input type="text" wire:model.live.debounce.300ms="pelangganSearch" class="form-control"
                                    placeholder="Ketik nama atau nomor kontak pelanggan...">
                            </div>
                            @error('pelanggan_id') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="list-group" style="max-height: 240px; overflow-y: auto;">
                            @forelse ($pelangganResults as $plg)
                                <button type="button" wire:click="selectPelanggan({{ $plg->id }})"
                                    class="list-group-item list-group-item-action py-2 px-3 d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-dark small text-truncate">{{ $plg->nama }}</div>
                                        <div class="text-muted" style="font-size: 0.74rem;">{{ $plg->kontak ?: '-' }} &bull; {{ $plg->tipe?->label() ?? 'Umum' }}</div>
                                    </div>
                                    <span class="btn btn-sm btn-outline-primary py-0 px-2">Pilih</span>
                                </button>
                            @empty
                                <div class="list-group-item text-center text-muted small py-3">Pelanggan tidak ditemukan.</div>
                            @endforelse
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <!-- ================================================================= -->
        <!-- STEP 2: DAFTAR BARANG DIRETUR & INSPEKSI KONDISI                  -->
        <!-- ================================================================= -->
        @if ($selectedInvoice || ($mode === 'tanpa_faktur' && $selectedPelanggan))
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-start align-items-md-center flex-column flex-md-row gap-2">
                    <div class="min-w-0">
                        <h6 class="fw-bold mb-0 text-primary">
                            <i class="bi bi-2-circle-fill me-1"></i>Barang yang Diretur &amp; Inspeksi Kondisi
                        </h6>
                        <small class="text-muted">Centang barang yang dikembalikan, pilih kondisi <strong>Layak Jual</strong> (masuk stok) atau <strong>Rusak / BS</strong> (tidak masuk stok).</small>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap flex-shrink-0 w-100 w-md-auto justify-content-md-end">
                        @if (! empty($returnItems))
                            <div class="input-group input-group-sm" style="width: 220px;">
                                <span class="input-group-text bg-light text-muted">Potongan</span>
                                <input type="number" step="0.5" min="0" max="100" wire:model="globalPotonganPersen" class="form-control text-end font-monospace" style="min-width: 54px;" placeholder="0">
                                <span class="input-group-text bg-light">%</span>
                                <button type="button" wire:click="applyGlobalDiscount" class="btn btn-outline-secondary" title="Terapkan ke semua item">Set</button>
                            </div>
                        @endif
                        @if ($mode === 'faktur' && ! empty($returnItems))
                            <button type="button" wire:click="selectAllReturnItems" class="btn btn-sm btn-outline-primary text-nowrap">
                                <i class="bi bi-check-all me-1"></i>Pilih Semua
                            </button>
                        @endif
                        @if ($mode === 'tanpa_faktur')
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
                            <small class="d-block mb-3">Klik tombol di bawah untuk memilih produk yang diretur dari katalog.</small>
                            <button type="button" wire:click="openCatalogModal('retur')" class="btn btn-primary btn-sm">
                                <i class="bi bi-grid-3x3-gap me-1"></i>Buka Katalog Produk
                            </button>
                        </div>
                    @else
                        <!-- Desktop Table (>= 1200px, Spacious Inputs) -->
                        <div class="table-responsive d-none d-xl-block">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr class="text-secondary small fw-bold text-uppercase" style="font-size: 0.7rem;">
                                        <th class="ps-3 py-3 text-center" style="width: 42px;">Pilih</th>
                                        <th class="py-3">Produk</th>
                                        <th class="py-3" style="width: 155px;">Qty Retur</th>
                                        <th class="py-3" style="width: 155px;">Kondisi Fisik</th>
                                        <th class="py-3" style="width: 195px;">Harga Retur &amp; Pot. (%)</th>
                                        <th class="pe-3 py-3 text-end" style="width: 130px;">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($returnItems as $idx => $item)
                                        @php
                                            $isDisabled = $item['max_retur'] !== null && (float) $item['max_retur'] <= 0;
                                            $isSelected = ! empty($item['selected']);
                                            $qty = (float) ($item['jumlah'] ?: 0);
                                            $hrg = (float) ($item['harga_retur'] ?: 0);
                                            $sub = $isSelected ? round($qty * $hrg, 2) : 0;
                                        @endphp
                                        <tr wire:key="ret-item-row-{{ $idx }}-{{ $item['produk_id'] }}" class="{{ $isSelected ? 'table-primary bg-opacity-10' : ($isDisabled ? 'table-light opacity-50' : '') }}">
                                            <td class="ps-3 text-center">
                                                @if ($mode === 'faktur')
                                                    <input type="checkbox" class="form-check-input" style="width: 1.2rem; height: 1.2rem; cursor: pointer;"
                                                        wire:click="toggleReturnItem({{ $idx }})"
                                                        @checked($isSelected) @disabled($isDisabled)>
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
                                                        <div class="fw-bold text-dark small" style="line-height: 1.3;">{{ $item['nama'] }}</div>
                                                        <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                            @if (! empty($item['kode_katalog']))
                                                                <span class="badge bg-light text-secondary border font-monospace">{{ $item['kode_katalog'] }}</span>
                                                            @endif
                                                            @if ($mode === 'faktur')
                                                                <span class="badge bg-light text-dark border">Beli: {{ $fmtQty((float) $item['qty_beli']) }}</span>
                                                                @if ((float) $item['qty_sudah_retur'] > 0)
                                                                    <span class="badge bg-warning-subtle text-warning-emphasis border">Sudah retur: {{ $fmtQty((float) $item['qty_sudah_retur']) }}</span>
                                                                @endif
                                                                @if ($isDisabled)
                                                                    <span class="badge bg-secondary">Habis Diretur</span>
                                                                @else
                                                                    <span class="badge bg-info-subtle text-info-emphasis border">Sisa: {{ $fmtQty((float) $item['max_retur']) }}</span>
                                                                @endif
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
                                                        class="form-control text-end fw-bold font-monospace px-2"
                                                        @disabled($isDisabled)>
                                                    @if ($item['max_retur'] !== null && (float) $item['max_retur'] > 0)
                                                        <button type="button" wire:click="setMaxReturnQty({{ $idx }})" class="btn btn-outline-secondary px-2" title="Isi sisa maksimal">Max</button>
                                                    @else
                                                        <span class="input-group-text bg-light text-muted px-2">{{ $item['satuan'] }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <select wire:model.live="returnItems.{{ $idx }}.kondisi" class="form-select form-select-sm" @disabled($isDisabled)>
                                                    @foreach ($kondisiOptions as $opt)
                                                        <option value="{{ $opt->value }}">{{ $opt->label() }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="mt-1" style="font-size: 0.68rem;">
                                                    @if ($item['kondisi'] === 'layak_jual')
                                                        <span class="text-success"><i class="bi bi-plus-circle me-1"></i>Masuk stok gudang</span>
                                                    @else
                                                        <span class="text-danger"><i class="bi bi-slash-circle me-1"></i>Tidak masuk stok (BS)</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-1">
                                                    <input type="number" step="any" min="0" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.harga_retur"
                                                        class="form-control form-control-sm text-end font-monospace" placeholder="Harga" @disabled($isDisabled)>
                                                    <div class="input-group input-group-sm" style="width: 78px;">
                                                        <input type="number" step="0.5" min="0" max="100" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.potongan_persen"
                                                            class="form-control text-end font-monospace px-1" placeholder="0" @disabled($isDisabled)>
                                                        <span class="input-group-text px-1">%</span>
                                                    </div>
                                                </div>
                                                <div class="text-muted mt-1 font-monospace" style="font-size: 0.68rem;">
                                                    Harga asal: Rp {{ number_format((float) $item['harga_asal'], 0, ',', '.') }}
                                                </div>
                                            </td>
                                            <td class="pe-3 text-end text-nowrap">
                                                <div class="fw-bold font-monospace small {{ $isSelected ? 'text-primary' : 'text-muted' }}">
                                                    Rp {{ number_format($sub, 0, ',', '.') }}
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Tablet & Mobile Spacious Touch Cards (< 1200px — Readable Inputs with Sidebar Open!) -->
                        <div class="d-xl-none">
                            @foreach ($returnItems as $idx => $item)
                                @php
                                    $isDisabled = $item['max_retur'] !== null && (float) $item['max_retur'] <= 0;
                                    $isSelected = ! empty($item['selected']);
                                    $qty = (float) ($item['jumlah'] ?: 0);
                                    $hrg = (float) ($item['harga_retur'] ?: 0);
                                    $sub = $isSelected ? round($qty * $hrg, 2) : 0;
                                @endphp
                                <div wire:key="ret-item-mob-{{ $idx }}-{{ $item['produk_id'] }}" class="p-3 border-bottom {{ $isSelected ? 'bg-primary-subtle bg-opacity-25' : ($isDisabled ? 'bg-light opacity-50' : '') }}">
                                    <div class="d-flex align-items-start gap-2 mb-2">
                                        @if ($mode === 'faktur')
                                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" style="width: 1.25rem; height: 1.25rem;"
                                                wire:click="toggleReturnItem({{ $idx }})" @checked($isSelected) @disabled($isDisabled)>
                                        @endif
                                        <div class="min-w-0 flex-grow-1">
                                            <div class="fw-bold text-dark small">{{ $item['nama'] }}</div>
                                            <div class="d-flex flex-wrap gap-1 mt-1" style="font-size: 0.7rem;">
                                                @if ($mode === 'faktur')
                                                    <span class="badge bg-light text-dark border">Beli: {{ $fmtQty((float) $item['qty_beli']) }}</span>
                                                    <span class="badge bg-info-subtle text-info-emphasis border">Sisa: {{ $fmtQty((float) $item['max_retur']) }}</span>
                                                @endif
                                                <span class="text-muted">Asal: Rp {{ number_format((float) $item['harga_asal'], 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                        @if ($mode === 'tanpa_faktur')
                                            <button type="button" wire:click="removeReturnItem({{ $idx }})" class="btn btn-sm btn-outline-danger py-0 px-2">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="row g-2 mt-1">
                                        <div class="col-6">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Qty Retur</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="any" min="0.001" wire:model.live.debounce.300ms="returnItems.{{ $idx }}.jumlah"
                                                    class="form-control text-end fw-bold font-monospace" @disabled($isDisabled)>
                                                @if ($item['max_retur'] !== null && (float) $item['max_retur'] > 0)
                                                    <button type="button" wire:click="setMaxReturnQty({{ $idx }})" class="btn btn-outline-secondary">Max</button>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Kondisi</label>
                                            <select wire:model.live="returnItems.{{ $idx }}.kondisi" class="form-select form-select-sm" @disabled($isDisabled)>
                                                @foreach ($kondisiOptions as $opt)
                                                    <option value="{{ $opt->value }}">{{ $opt->shortLabel() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-7">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Harga Retur (Rp)</label>
                                            <input type="number" step="any" min="0" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.harga_retur"
                                                class="form-control form-control-sm text-end font-monospace" @disabled($isDisabled)>
                                        </div>
                                        <div class="col-5">
                                            <label class="form-label mb-1 text-muted" style="font-size: 0.72rem;">Potongan (%)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.5" min="0" max="100" wire:model.live.debounce.350ms="returnItems.{{ $idx }}.potongan_persen"
                                                    class="form-control text-end font-monospace" @disabled($isDisabled)>
                                                <span class="input-group-text">%</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top small">
                                        <span class="{{ $item['kondisi'] === 'layak_jual' ? 'text-success' : 'text-danger' }}" style="font-size: 0.72rem;">
                                            {{ $item['kondisi'] === 'layak_jual' ? 'Masuk stok gudang' : 'Rusak/BS (Tidak masuk stok)' }}
                                        </span>
                                        <span class="fw-bold font-monospace text-primary">Rp {{ number_format($sub, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- Step 2 Totals Bar -->
                        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div class="small text-muted">
                                Item dipilih: <strong class="text-dark">{{ $selectedCount }} jenis</strong>
                                @if ($totalPotongan > 0)
                                    &bull; Total Potongan Retur: <strong class="text-warning-emphasis font-monospace">Rp {{ number_format($totalPotongan, 0, ',', '.') }}</strong>
                                @endif
                            </div>
                            <div class="fw-bold text-primary font-monospace fs-6">
                                Total Nilai Retur: Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- ================================================================= -->
            <!-- STEP 3: PENYELESAIAN KEUANGAN & ALASAN RETUR                      -->
            <!-- ================================================================= -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0 text-primary">
                        <i class="bi bi-3-circle-fill me-1"></i>Metode Penyelesaian Keuangan &amp; Alasan
                    </h6>
                </div>
                <div class="card-body p-3">
                    <!-- 4 Visual Settlement Cards -->
                    <div class="row g-2 mb-4">
                        @foreach ($metodeOptions as $mOpt)
                            @php
                                $isBlockedPiutang = $mOpt->value === 'potong_piutang' && (! $selectedInvoice || $sisaPiutangInvoice <= 0);
                                $isActiveMetode = $metode_penyelesaian === $mOpt->value;
                            @endphp
                            <div class="col-6 col-md-3">
                                <button type="button"
                                    wire:click="$set('metode_penyelesaian', '{{ $mOpt->value }}')"
                                    @disabled($isBlockedPiutang)
                                    class="btn w-100 h-100 text-start p-3 rounded-3 border {{ $isActiveMetode ? 'btn-primary bg-primary-subtle text-primary-emphasis border-primary border-2 shadow-sm' : 'btn-light bg-white text-dark' }} {{ $isBlockedPiutang ? 'opacity-50' : '' }}">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <i class="bi {{ $mOpt->icon() }} fs-5 {{ $isActiveMetode ? 'text-primary' : 'text-secondary' }}"></i>
                                        @if ($isActiveMetode)
                                            <i class="bi bi-check-circle-fill text-primary"></i>
                                        @endif
                                    </div>
                                    <div class="fw-bold small">{{ $mOpt->shortLabel() }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem; line-height: 1.25;">
                                        @if ($isBlockedPiutang)
                                            Faktur lunas / tanpa piutang
                                        @else
                                            {{ $mOpt->description() }}
                                        @endif
                                    </div>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <!-- Conditional Detail Panel per Settlement Method -->
                    @if ($metode_penyelesaian === 'potong_piutang')
                        <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-25 border border-primary-subtle mb-3">
                            <div class="row g-2 align-items-center">
                                <div class="col-12 col-md-6">
                                    <div class="small text-muted">Sisa Piutang Faktur Saat Ini</div>
                                    <div class="fw-bold font-monospace text-danger fs-6">Rp {{ number_format($sisaPiutangInvoice, 0, ',', '.') }}</div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <div class="small text-muted">Akan Memotong Piutang Sebesar</div>
                                    <div class="fw-bold font-monospace text-primary fs-6">Rp {{ number_format($estPotongPiutang, 0, ',', '.') }}</div>
                                </div>
                            </div>

                            @if ($estKelebihanPiutang > 0)
                                <div class="mt-3 pt-3 border-top border-primary-subtle">
                                    <div class="small fw-semibold text-dark mb-2">
                                        <i class="bi bi-info-circle text-primary me-1"></i>
                                        Nilai retur melebihi sisa piutang sebesar <span class="font-monospace text-danger">Rp {{ number_format($estKelebihanPiutang, 0, ',', '.') }}</span>. Alihkan selisih kelebihan ke:
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-12 col-md-4">
                                            <select wire:model.live="kelebihan_piutang_ke" class="form-select form-select-sm">
                                                <option value="refund">Kembalikan Uang (Refund)</option>
                                                <option value="saldo_kredit">Simpan ke Saldo Kredit Pelanggan</option>
                                            </select>
                                        </div>
                                        @if ($kelebihan_piutang_ke === 'refund')
                                            <div class="col-12 col-md-4">
                                                <select wire:model.live="metode_refund" class="form-select form-select-sm">
                                                    <option value="tunai">Refund Tunai</option>
                                                    <option value="transfer">Refund Transfer Bank</option>
                                                </select>
                                            </div>
                                            @if ($metode_refund === 'transfer')
                                                <div class="col-12 col-md-4">
                                                    <input type="text" wire:model="bank_refund" class="form-control form-control-sm" placeholder="Nama Bank / No. Ref">
                                                </div>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @elseif ($metode_penyelesaian === 'refund')
                        <div class="p-3 rounded-3 bg-danger-subtle bg-opacity-25 border border-danger-subtle mb-3">
                            <div class="row g-2">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold mb-1">Metode Refund</label>
                                    <select wire:model.live="metode_refund" class="form-select form-select-sm">
                                        <option value="tunai">Tunai (Kasir)</option>
                                        <option value="transfer">Transfer Bank</option>
                                    </select>
                                </div>
                                @if ($metode_refund === 'transfer')
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">Nama Bank Tujuan</label>
                                        <input type="text" wire:model="bank_refund" class="form-control form-control-sm" placeholder="BCA / BRI / Mandiri...">
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">No. Referensi / Rekening</label>
                                        <input type="text" wire:model="referensi_refund" class="form-control form-control-sm" placeholder="Opsional">
                                    </div>
                                @endif
                            </div>
                        </div>
                    @elseif ($metode_penyelesaian === 'saldo_kredit')
                        @php
                            $currentSaldo = (float) ($selectedPelanggan?->saldo_kredit ?? $selectedInvoice?->pelanggan?->saldo_kredit ?? 0);
                        @endphp
                        <div class="p-3 rounded-3 bg-success-subtle bg-opacity-25 border border-success-subtle mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="fw-semibold text-success-emphasis small"><i class="bi bi-wallet2 me-1"></i>Deposit / Saldo Kredit Pelanggan</div>
                                <div class="text-muted small">Dana retur disimpan sebagai saldo deposit yang bisa langsung dipakai 1 klik saat bayar piutang berikutnya.</div>
                            </div>
                            <div class="text-end font-monospace">
                                <div class="small text-muted">Saldo saat ini: Rp {{ number_format($currentSaldo, 0, ',', '.') }}</div>
                                <div class="fw-bold text-success">Menjadi: Rp {{ number_format($currentSaldo + $totalNilaiRetur, 0, ',', '.') }}</div>
                            </div>
                        </div>
                    @elseif ($metode_penyelesaian === 'tukar_barang')
                        <!-- Tukar Barang Replacement Panel -->
                        <div class="border border-info-subtle rounded-3 overflow-hidden mb-3">
                            <div class="bg-info-subtle bg-opacity-50 px-3 py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="fw-bold text-info-emphasis small">
                                    <i class="bi bi-arrow-left-right me-1"></i>Daftar Barang Pengganti (Keluar dari Stok Gudang)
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
                                                <th class="py-2" style="width: 120px;">Qty</th>
                                                <th class="py-2" style="width: 150px;">Harga Satuan</th>
                                                <th class="py-2 text-end" style="width: 130px;">Subtotal</th>
                                                <th class="pe-3 py-2 text-center" style="width: 48px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($tukarItems as $tIdx => $tItem)
                                                @php
                                                    $tSub = round(((float) ($tItem['jumlah'] ?: 0)) * ((float) ($tItem['harga_satuan'] ?: 0)), 2);
                                                @endphp
                                                <tr wire:key="tukar-item-{{ $tIdx }}-{{ $tItem['produk_id'] }}">
                                                    <td class="ps-3">
                                                        <div class="fw-semibold text-dark small">{{ $tItem['nama'] }}</div>
                                                        <div class="text-muted" style="font-size: 0.7rem;">
                                                            {{ $tItem['kode_katalog'] ?? '-' }} &bull; Stok gudang: <strong class="{{ (float) $tItem['stok'] < (float) ($tItem['jumlah'] ?: 0) ? 'text-danger' : 'text-success' }}">{{ $fmtQty((float) $tItem['stok']) }}</strong>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" min="0.001" wire:model.live.debounce.300ms="tukarItems.{{ $tIdx }}.jumlah"
                                                            class="form-control form-control-sm text-end fw-bold font-monospace">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" min="0" wire:model.live.debounce.300ms="tukarItems.{{ $tIdx }}.harga_satuan"
                                                            class="form-control form-control-sm text-end font-monospace">
                                                    </td>
                                                    <td class="text-end font-monospace fw-bold small text-dark text-nowrap">
                                                        Rp {{ number_format($tSub, 0, ',', '.') }}
                                                    </td>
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

                                <!-- Live Selisih Tukar Bar -->
                                <div class="p-3 bg-light border-top">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                                        <div class="small">
                                            Nilai Retur: <strong class="font-monospace">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</strong>
                                            &nbsp;|&nbsp;
                                            Barang Pengganti: <strong class="font-monospace">Rp {{ number_format($totalNilaiTukar, 0, ',', '.') }}</strong>
                                        </div>
                                        <div>
                                            @if ($selisihTukar > 0)
                                                <span class="badge bg-warning text-dark font-monospace fs-6">
                                                    Pelanggan Bayar Tambahan: Rp {{ number_format($selisihTukar, 0, ',', '.') }}
                                                </span>
                                            @elseif ($selisihTukar < 0)
                                                <span class="badge bg-danger font-monospace fs-6">
                                                    Toko Kembalikan Selisih: Rp {{ number_format(abs($selisihTukar), 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="badge bg-success font-monospace fs-6">Impas (Rp 0)</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if (abs($selisihTukar) > 0)
                                        <div class="row g-2 align-items-center pt-2 border-top">
                                            <div class="col-12 col-md-5">
                                                <label class="form-label small fw-semibold mb-1">
                                                    {{ $selisihTukar > 0 ? 'Metode Pembayaran Tambahan Pelanggan' : 'Alokasi Pengembalian Selisih Toko' }}
                                                </label>
                                                <select wire:model.live="metode_selisih" class="form-select form-select-sm">
                                                    <option value="tunai">Tunai</option>
                                                    <option value="transfer">Transfer Bank</option>
                                                    @if ($selisihTukar < 0)
                                                        @if ($selectedInvoice && $sisaPiutangInvoice > 0)
                                                            <option value="potong_piutang">Potong Piutang Faktur</option>
                                                        @endif
                                                        <option value="saldo_kredit">Simpan ke Saldo Kredit Pelanggan</option>
                                                    @endif
                                                </select>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endif

                    <!-- Alasan Retur -->
                    <div>
                        <label class="form-label small fw-semibold">Alasan Retur &amp; Catatan Inspeksi <span class="text-danger">*</span></label>
                        <textarea wire:model="alasan" rows="2" class="form-control @error('alasan') is-invalid @enderror"
                            placeholder="Contoh: 2 dus PVC motif salah kirim, 1 lembar pecah saat pengiriman..."></textarea>
                        @error('alasan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <!-- Sticky Submit Footer -->
                <div class="card-footer bg-light py-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="small">
                        <span class="text-muted">Ringkasan:</span>
                        <strong class="text-dark ms-1">{{ $selectedCount }} item retur</strong>
                        &bull;
                        <strong class="text-primary font-monospace">Rp {{ number_format($totalNilaiRetur, 0, ',', '.') }}</strong>
                    </div>
                    <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                        <a href="{{ route('retur-pelanggan.index') }}" class="btn btn-outline-secondary bg-white">Batal</a>
                        <button type="submit" class="btn btn-primary fw-bold px-4 text-nowrap" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="save">
                                <i class="bi bi-check-circle me-1"></i>Simpan &amp; Proses Retur
                            </span>
                            <span wire:loading wire:target="save">
                                <span class="spinner-border spinner-border-sm me-1"></span>Memproses...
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
                viewMode: (function () { try { return localStorage.getItem('returCatalogViewMode') || 'list'; } catch (e) { return 'list'; } })(),
                setViewMode(m) {
                    this.viewMode = m;
                    try { localStorage.setItem('returCatalogViewMode', m); } catch (e) {}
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
                                {{ $isTukarMode ? 'Pilih Barang Pengganti (Tukar Barang)' : 'Pilih Barang Diretur dari Katalog' }}
                            </h6>
                            <span wire:loading wire:target="catalogSearchQuery,catalogKategoriId,catalogMerekId,catalogStatusStok,catalogViewTab,setCatalogMerek,setCatalogViewTab,loadMoreCatalog" class="spinner-border spinner-border-sm text-white" role="status"></span>
                        </div>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeCatalogModal" aria-label="Close"></button>
                    </div>

                    <!-- Sticky Filter Bar -->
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

                        <!-- Brand Pills (Horizontal Swipe — No Duplicate Select) -->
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

                        <!-- View Tabs + List/Grid Switcher + Bulk Controls -->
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

                    <!-- Scrollable Product Body -->
                    <div class="modal-body p-0 overflow-x-hidden">
                        @if ($catalogProducts->isEmpty())
                            <div class="text-center py-5 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                <div class="fw-semibold">Tidak ada produk yang cocok</div>
                                <small>Ubah kata kunci pencarian atau reset filter kategori/merek.</small>
                            </div>
                        @else
                            <!-- List Mode -->
                            <div x-show="viewMode === 'list'">
                                <div class="list-group list-group-flush">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, (float) $prod->stok_minimum);
                                            $alreadyAdded = in_array((int) $prod->id, $existingModalProductIds, true);
                                        @endphp
                                        <div wire:key="ret-cat-list-{{ $prod->id }}" @click="toggle({{ $prod->id }})"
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
                                                            @click.stop="$dispatch('open-image-lightbox', {
                                                                url: {{ \Illuminate\Support\Js::from($prod->foto_url) }},
                                                                nama: {{ \Illuminate\Support\Js::from($prod->nama) }},
                                                                kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }},
                                                                kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }},
                                                                harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $prod->harga_jual, 0, ',', '.')) }},
                                                                satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }}
                                                            })">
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
                                                        <div class="fw-bold text-primary font-monospace small mt-1">Rp {{ number_format((float) $prod->harga_jual, 0, ',', '.') }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Grid Foto Motif Mode -->
                            <div x-show="viewMode === 'grid'" x-cloak class="p-2 p-sm-3 bg-light">
                                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-2 g-sm-3">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_gudang_aktif ?? 0);
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, (float) $prod->stok_minimum);
                                            $alreadyAdded = in_array((int) $prod->id, $existingModalProductIds, true);
                                        @endphp
                                        <div class="col" wire:key="ret-cat-grid-{{ $prod->id }}">
                                            <div @click="toggle({{ $prod->id }})"
                                                :class="isSelected({{ $prod->id }}) ? '{{ $isTukarMode ? 'border-info border-2 shadow-sm bg-info-subtle bg-opacity-25' : 'border-primary border-2 shadow-sm bg-primary-subtle bg-opacity-10' }}' : 'border bg-white'"
                                                class="card h-100 rounded-3 overflow-hidden" style="cursor: pointer;">
                                                <div class="position-relative bg-light border-bottom" style="aspect-ratio: 4 / 3; overflow: hidden;">
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}" class="w-100 h-100 object-fit-cover" loading="lazy">
                                                        <button type="button" class="btn btn-dark btn-sm position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center opacity-75"
                                                            style="width: 28px; height: 28px;"
                                                            @click.stop="$dispatch('open-image-lightbox', {
                                                                url: {{ \Illuminate\Support\Js::from($prod->foto_url) }},
                                                                nama: {{ \Illuminate\Support\Js::from($prod->nama) }},
                                                                kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }},
                                                                harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $prod->harga_jual, 0, ',', '.')) }}
                                                            })">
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
                                                        <span class="fw-bold text-primary font-monospace text-nowrap" style="font-size: 0.78rem;">
                                                            Rp {{ number_format((float) $prod->harga_jual, 0, ',', '.') }}
                                                        </span>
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
                            {{ $isTukarMode ? 'Produk terpilih akan dimasukkan ke daftar barang pengganti.' : 'Produk terpilih akan dimasukkan ke daftar barang retur.' }}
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
