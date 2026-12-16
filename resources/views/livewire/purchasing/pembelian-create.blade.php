<div>
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-1">Catat Pembelian Baru</h4>
            <p class="text-muted small mb-0">Input faktur penerimaan barang masuk dari supplier ke gudang.</p>
        </div>
        <div>
            <a href="{{ route('pembelian.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <!-- Feedback Alerts -->
    @if (session()->has('message_supplier'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ session('message_supplier') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('info_gudang'))
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle me-1"></i> {{ session('info_gudang') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session()->has('info_item'))
        <div class="alert alert-primary alert-dismissible fade show" role="alert">
            <i class="bi bi-cart-plus me-1"></i> {{ session('info_item') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (! empty($beliLewatSummaries))
        <div class="alert alert-warning border-warning shadow-sm mb-4">
            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-truck fs-4 text-warning-emphasis flex-shrink-0"></i>
                    <div class="small">
                        <div class="fw-bold text-warning-emphasis mb-1">
                            Mode Pemenuhan Beli Lewat ({{ count($beliLewatSummaries) }} item dari nota penjualan)
                        </div>
                        <div class="text-dark mb-2">
                            Barang &amp; jumlah kekurangan sudah diisi otomatis. Lengkapi <strong>Supplier</strong> &amp; <strong>Harga Beli</strong> sesuai nota supplier, lalu simpan dengan status <strong>Langsung Terima</strong> agar stok minus otomatis kembali normal (0).
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach ($beliLewatSummaries as $summary)
                                <span class="badge bg-white text-dark border border-warning-subtle py-1 px-2">
                                    <span class="font-monospace fw-bold text-primary">{{ $summary['no_penjualan'] }}</span>
                                    ({{ $summary['pelanggan_nama'] }}) — {{ $summary['produk_nama'] }}:
                                    <strong>{{ $summary['qty_label'] }}</strong>
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <button
                    type="button"
                    wire:click="detachBeliLewat"
                    class="btn btn-outline-secondary btn-sm bg-white"
                    style="font-size: 0.74rem;"
                    title="Lepas kaitan dengan antrean Beli Lewat"
                >
                    <i class="bi bi-x-lg me-1"></i>Lepas Kaitan
                </button>
            </div>
        </div>
    @endif

    <!-- Error Summary if any -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h6 class="alert-heading fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terdapat kesalahan pengisian:</h6>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form wire:submit="save">
        <!-- Purchase Header Card (Compact 2-Column Layout — Selaras dengan Penjualan) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-2 px-3 px-md-4 border-bottom">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="card-title fw-bold mb-0 text-primary">
                        <i class="bi bi-receipt-cutoff me-2"></i>Informasi Transaksi &amp; Dokumen Pabrik
                    </h6>
                    <!-- Compact Segmented Workflow Status Toggle -->
                    <div class="bg-light p-1 rounded-3 border d-inline-flex gap-1" role="group" aria-label="Status Transaksi">
                        <input type="radio" class="btn-check" name="statusOption" id="statusReceived" value="received" wire:model.live="status" autocomplete="off">
                        <label class="btn btn-sm border-0 rounded-2 fw-semibold px-3 py-1 {{ $status === 'received' ? 'btn-success text-white shadow-sm' : 'text-secondary' }}" for="statusReceived" style="font-size: 0.8rem;">
                            <i class="bi bi-box-seam me-1"></i>Langsung Terima <span class="d-none d-sm-inline">(Stok Masuk)</span>
                        </label>

                        <input type="radio" class="btn-check" name="statusOption" id="statusOrdered" value="ordered" wire:model.live="status" autocomplete="off">
                        <label class="btn btn-sm border-0 rounded-2 fw-semibold px-3 py-1 {{ $status === 'ordered' ? 'btn-warning text-dark shadow-sm' : 'text-secondary' }}" for="statusOrdered" style="font-size: 0.8rem;">
                            <i class="bi bi-file-earmark-text me-1"></i>Pesanan / PO <span class="d-none d-sm-inline">(Tunggu Truk)</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="card-body p-3 p-md-4">
                @if ($status === 'ordered')
                    <div class="alert alert-warning-subtle text-warning-emphasis border border-warning-subtle py-2 px-3 mb-3 small d-flex align-items-center gap-2">
                        <i class="bi bi-info-circle-fill flex-shrink-0"></i>
                        <div>
                            <strong>Mode Purchase Order (PO):</strong> Stok gudang <u>belum bertambah</u> dan dokumen logistik (SJ/Faktur/Plat) akan diminta nanti saat klik <em>"Terima Barang"</em>.
                        </div>
                    </div>
                @endif

                <div class="row g-3 g-lg-4">
                    <!-- KOLOM KIRI: Supplier, Tanggal, Gudang, Catatan, & Dokumen Logistik -->
                    <div class="col-lg-6 border-end-lg">
                        <div class="row g-2 g-sm-3">
                            <!-- Supplier -->
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0 text-dark small">
                                        <i class="bi bi-truck me-1 text-primary"></i>Supplier / Pabrik <span class="text-danger">*</span>
                                    </label>
                                    <button type="button" wire:click="openQuickSupplierModal" class="btn btn-sm btn-outline-success py-0 px-2 fw-semibold" style="font-size: 0.74rem;">
                                        <i class="bi bi-plus-circle me-1"></i>Supplier Baru
                                    </button>
                                </div>
                                <select wire:model.live="supplier_id" class="form-select form-select-sm @error('supplier_id') is-invalid @enderror">
                                    <option value="">-- Pilih Supplier --</option>
                                    @foreach ($suppliers as $supplier)
                                        <option value="{{ $supplier->id }}">{{ $supplier->nama_supplier }}</option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @if ($selectedSup = $suppliers->firstWhere('id', $supplier_id))
                                    <div class="small text-muted mt-1" style="font-size: 0.74rem;">
                                        <i class="bi bi-telephone me-1 text-primary"></i>{{ $selectedSup->kontak ?? 'Tidak ada kontak' }}
                                    </div>
                                @endif
                            </div>

                            <!-- Tanggal Transaksi -->
                            <div class="col-5">
                                <label class="form-label fw-bold mb-1 text-dark small">
                                    <i class="bi bi-calendar-event me-1 text-primary"></i>Tanggal <span class="text-danger">*</span>
                                </label>
                                <input type="date" wire:model="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror">
                                @error('tanggal')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Gudang Penerima Default -->
                            <div class="col-7">
                                <label class="form-label fw-bold mb-1 text-dark small">
                                    <i class="bi bi-buildings me-1 text-primary"></i>Gudang Penerima
                                </label>
                                <div class="input-group input-group-sm">
                                    <select wire:model.live="default_gudang_id" class="form-select form-select-sm">
                                        @foreach ($gudangs as $g)
                                            <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                                        @endforeach
                                    </select>
                                    <button type="button" wire:click="applyDefaultGudangToAll" class="btn btn-outline-primary text-nowrap" title="Terapkan gudang ini ke semua baris barang di bawah">
                                        <i class="bi bi-arrow-down-square me-1"></i>Set Semua
                                    </button>
                                </div>
                            </div>

                            <!-- Catatan / Keterangan (1 baris compact seperti Penjualan) -->
                            <div class="col-12">
                                <label class="form-label fw-bold mb-1 text-dark small">
                                    <i class="bi bi-journal-text me-1 text-primary"></i>Catatan / Keterangan
                                </label>
                                <input
                                    type="text"
                                    wire:model="keterangan"
                                    class="form-control form-control-sm @error('keterangan') is-invalid @enderror"
                                    placeholder="Catatan opsional untuk faktur / PO pembelian ini..."
                                >
                                @error('keterangan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Dokumen Logistik & Ekspedisi (Collapsible saat Langsung Terima) -->
                            @if ($status === 'received')
                                @php
                                    $filledLogisticsCount = collect([
                                        $no_faktur_supplier,
                                        $no_surat_jalan,
                                        $no_kontainer,
                                        $no_polisi,
                                    ])->filter(fn ($v) => filled($v))->count();
                                    $hasLogisticsError = $errors->hasAny(['no_faktur_supplier', 'no_surat_jalan', 'no_kontainer', 'no_polisi']);
                                @endphp
                                <div
                                    class="col-12"
                                    x-data="{ openLogistics: {{ ($filledLogisticsCount > 0 || $hasLogisticsError) ? 'true' : 'false' }} }"
                                >
                                    <div class="border rounded bg-light-subtle overflow-hidden">
                                        <button
                                            type="button"
                                            @click="openLogistics = !openLogistics"
                                            class="btn btn-sm w-100 d-flex justify-content-between align-items-center py-2 px-3 text-start border-0 bg-transparent gap-2"
                                        >
                                            <span class="fw-semibold small text-dark d-flex align-items-center gap-1 flex-wrap" style="font-size: 0.78rem;">
                                                <i class="bi bi-file-earmark-medical text-primary"></i>
                                                <span>Dokumen Pabrik &amp; Ekspedisi</span>
                                                @if ($filledLogisticsCount > 0)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold" style="font-size: 0.68rem;">
                                                        <i class="bi bi-check-circle-fill me-1"></i>{{ $filledLogisticsCount }}/4 terisi
                                                    </span>
                                                @else
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle fw-normal" style="font-size: 0.68rem;">
                                                        4 kolom opsional (Faktur, SJ, Kontainer, Plat)
                                                    </span>
                                                @endif
                                            </span>
                                            <i class="bi text-muted flex-shrink-0" :class="openLogistics ? 'bi-chevron-up' : 'bi-chevron-down'"></i>
                                        </button>

                                        <div x-show="openLogistics" x-cloak class="px-3 pb-3 pt-2 border-top bg-white">
                                            <div class="row g-2">
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">No. Faktur Supplier</label>
                                                    <input type="text" wire:model="no_faktur_supplier" class="form-control form-control-sm @error('no_faktur_supplier') is-invalid @enderror" placeholder="IT124280-...">
                                                    @error('no_faktur_supplier') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">No. Surat Jalan</label>
                                                    <input type="text" wire:model="no_surat_jalan" class="form-control form-control-sm @error('no_surat_jalan') is-invalid @enderror" placeholder="SJ128402-...">
                                                    @error('no_surat_jalan') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">No. Kontainer</label>
                                                    <input type="text" wire:model="no_kontainer" class="form-control form-control-sm @error('no_kontainer') is-invalid @enderror" placeholder="CONT-884912">
                                                    @error('no_kontainer') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.72rem;">No. Plat Truk</label>
                                                    <input type="text" wire:model="no_polisi" class="form-control form-control-sm @error('no_polisi') is-invalid @enderror" placeholder="AD 8123 CD">
                                                    @error('no_polisi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- KOLOM KANAN: Skema Pembayaran Supplier & Opsi Update HPP -->
                    <div class="col-lg-6 d-flex flex-column justify-content-between gap-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="fw-bold small text-dark mb-2 d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-wallet2 me-1 text-primary"></i>Skema Pembayaran Supplier</span>
                                <span class="badge {{ $status_pembayaran === 'lunas' ? 'bg-success-subtle text-success' : ($status_pembayaran === 'sebagian' ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning-emphasis') }} border" style="font-size: 0.68rem;">
                                    {{ $status_pembayaran === 'lunas' ? 'Lunas (100%)' : ($status_pembayaran === 'sebagian' ? 'DP / Sebagian' : 'Tempo (Hutang)') }}
                                </span>
                            </div>

                            <!-- 3 Tombol Pill Sejajar (Ramah Tap di Tablet — Tanpa Tumpang Tindih) -->
                            <div class="row g-1 mb-3" role="group" aria-label="Pilih Status Pembayaran">
                                <div class="col-4">
                                    <button
                                        type="button"
                                        wire:click="setStatusPembayaran('lunas')"
                                        class="btn btn-sm w-100 fw-semibold text-nowrap py-1 {{ $status_pembayaran === 'lunas' ? 'btn-success text-white shadow-sm' : 'btn-outline-secondary bg-white text-dark' }}"
                                        style="min-height: 36px; font-size: 0.78rem;"
                                    >
                                        <i class="bi bi-check-circle-fill me-1"></i>Lunas
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button
                                        type="button"
                                        wire:click="setStatusPembayaran('sebagian')"
                                        class="btn btn-sm w-100 fw-semibold text-nowrap py-1 {{ $status_pembayaran === 'sebagian' ? 'btn-primary text-white shadow-sm' : 'btn-outline-secondary bg-white text-dark' }}"
                                        style="min-height: 36px; font-size: 0.78rem;"
                                    >
                                        <i class="bi bi-pie-chart-fill me-1"></i>DP / Sebagian
                                    </button>
                                </div>
                                <div class="col-4">
                                    <button
                                        type="button"
                                        wire:click="setStatusPembayaran('tempo')"
                                        class="btn btn-sm w-100 fw-semibold text-nowrap py-1 {{ $status_pembayaran === 'tempo' ? 'btn-warning text-dark shadow-sm' : 'btn-outline-secondary bg-white text-dark' }}"
                                        style="min-height: 36px; font-size: 0.78rem;"
                                    >
                                        <i class="bi bi-clock-history me-1"></i>Tempo
                                    </button>
                                </div>
                            </div>

                            <!-- Input Kontekstual Sesuai Pilihan Status -->
                            @if ($status_pembayaran === 'lunas')
                                <div class="row g-2 align-items-center">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.75rem;">Metode Bayar</label>
                                        <select wire:model="metode_pembayaran_awal" class="form-select form-select-sm">
                                            <option value="transfer">Transfer Bank</option>
                                            <option value="tunai">Tunai (Cash / COD)</option>
                                            <option value="giro">Giro / Cek</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="small text-success d-flex align-items-start gap-1 mt-sm-3" style="font-size: 0.74rem; line-height: 1.3;">
                                            <i class="bi bi-check-circle-fill mt-1 flex-shrink-0"></i>
                                            <span>Dibayar penuh 100%, <strong>tidak menimbulkan hutang</strong> supplier.</span>
                                        </div>
                                    </div>
                                </div>
                            @elseif ($status_pembayaran === 'tempo')
                                <div class="row g-2 align-items-center">
                                    <div class="col-sm-7">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-semibold text-muted mb-0" style="font-size: 0.75rem;">
                                                Jatuh Tempo (TOP) <span class="text-danger">*</span>
                                            </label>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" wire:click="setTempoDays(7)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+7</button>
                                                <button type="button" wire:click="setTempoDays(14)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+14</button>
                                                <button type="button" wire:click="setTempoDays(30)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+30</button>
                                            </div>
                                        </div>
                                        <input type="date" wire:model="tanggal_jatuh_tempo" class="form-control form-control-sm @error('tanggal_jatuh_tempo') is-invalid @enderror">
                                        @error('tanggal_jatuh_tempo')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-sm-5">
                                        <div class="small text-warning-emphasis d-flex align-items-start gap-1 mt-sm-3" style="font-size: 0.74rem; line-height: 1.3;">
                                            <i class="bi bi-info-circle-fill mt-1 flex-shrink-0"></i>
                                            <span>100% masuk <strong>hutang supplier</strong>, dibayar nanti di halaman Detail.</span>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <!-- Mode DP / Sebagian -->
                                <div class="row g-2">
                                    <!-- Nominal DP + Tombol Cepat 30% & 50% -->
                                    <div class="col-sm-7">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-semibold text-muted mb-0" style="font-size: 0.75rem;">
                                                Nominal DP <span class="text-danger">*</span>
                                            </label>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button
                                                    type="button"
                                                    wire:click="setDpPercentage(30)"
                                                    class="btn btn-outline-primary py-0 px-2 fw-semibold"
                                                    style="font-size: 0.68rem;"
                                                    title="Isi DP 30% dari total faktur"
                                                    {{ $this->total <= 0 ? 'disabled' : '' }}
                                                >30%</button>
                                                <button
                                                    type="button"
                                                    wire:click="setDpPercentage(50)"
                                                    class="btn btn-outline-primary py-0 px-2 fw-semibold"
                                                    style="font-size: 0.68rem;"
                                                    title="Isi DP 50% dari total faktur"
                                                    {{ $this->total <= 0 ? 'disabled' : '' }}
                                                >50%</button>
                                            </div>
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white text-muted">Rp</span>
                                            <input type="text"
                                                   inputmode="numeric"
                                                   autocomplete="off"
                                                   wire:ignore
                                                   wire:key="dp-input-sebagian"
                                                   x-data="moneyInput($wire, 'nominal_bayar_awal')"
                                                   @focus="onFocus($el)"
                                                   @input="onInput($el)"
                                                   @blur="onBlur()"
                                                   class="form-control form-control-sm text-end fw-bold font-monospace @error('nominal_bayar_awal') is-invalid @enderror"
                                                   placeholder="0">
                                        </div>
                                        @error('nominal_bayar_awal')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Metode Bayar DP -->
                                    <div class="col-sm-5">
                                        <label class="form-label small fw-semibold text-muted mb-1" style="font-size: 0.75rem;">Metode Bayar DP</label>
                                        <select wire:model="metode_pembayaran_awal" class="form-select form-select-sm">
                                            <option value="transfer">Transfer Bank</option>
                                            <option value="tunai">Tunai (Cash / COD)</option>
                                            <option value="giro">Giro / Cek</option>
                                        </select>
                                    </div>

                                    <!-- Jatuh Tempo Sisa Hutang -->
                                    <div class="col-12 mt-1">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label small fw-semibold text-muted mb-0" style="font-size: 0.75rem;">
                                                Jatuh Tempo Sisa Hutang (TOP) <span class="text-danger">*</span>
                                            </label>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <button type="button" wire:click="setTempoDays(7)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+7 hr</button>
                                                <button type="button" wire:click="setTempoDays(14)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+14 hr</button>
                                                <button type="button" wire:click="setTempoDays(30)" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.68rem;">+30 hr</button>
                                            </div>
                                        </div>
                                        <input type="date" wire:model="tanggal_jatuh_tempo" class="form-control form-control-sm @error('tanggal_jatuh_tempo') is-invalid @enderror">
                                        @error('tanggal_jatuh_tempo')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                        @if ($this->total > 0 && filled($nominal_bayar_awal) && (float) $nominal_bayar_awal > 0)
                                            @php
                                                $sisaDpPreview = max(0.0, $this->total - (float) $nominal_bayar_awal);
                                            @endphp
                                            <div class="mt-1 d-flex justify-content-between align-items-center small" style="font-size: 0.74rem;">
                                                <span class="text-muted">Sisa masuk hutang supplier:</span>
                                                <strong class="text-danger font-monospace">Rp {{ number_format($sisaDpPreview, 0, ',', '.') }}</strong>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>

                        <!-- Opsi Update Master HPP (1-baris bersih) -->
                        <div class="border rounded-3 px-3 py-2 bg-white d-flex align-items-center justify-content-between gap-2">
                            <label class="form-check-label small mb-0" for="updateMasterHargaBeli" style="cursor: pointer;">
                                <span class="fw-semibold text-dark d-block" style="font-size: 0.8rem;">Perbarui Harga Beli Master Produk (HPP)</span>
                                <span class="text-muted" style="font-size: 0.72rem;">Otomatis update HPP di katalog sesuai harga faktur ini</span>
                            </label>
                            <div class="form-check form-switch m-0 flex-shrink-0">
                                <input class="form-check-input" type="checkbox" id="updateMasterHargaBeli" wire:model="update_master_harga_beli" style="cursor: pointer;">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Auto-Detected Pending Backorders from Selected Supplier -->
        @if (!empty($supplierBackorderPos))
            @php
                $selectedBackorderSup = $suppliers->firstWhere('id', $supplier_id);
            @endphp
            <div class="card border-warning shadow-sm mb-4 overflow-hidden">
                <div class="card-header bg-warning-subtle border-bottom border-warning py-2 px-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill text-warning-emphasis fs-5 flex-shrink-0"></i>
                        <div>
                            <div class="fw-bold small text-dark">
                                Masih Ada Sisa Barang Belum Datang dari PO Lama ({{ $selectedBackorderSup?->nama_supplier ?? 'Supplier Ini' }})
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                @if ($status === 'received')
                                    Jika armada hari ini juga membawa barang susulan dari PO lama di bawah ini, centang atau isi jumlahnya agar otomatis masuk stok bersamaan saat simpan!
                                @else
                                    Informasi agar tidak terjadi pemesanan ganda. Nanti saat barang PO ini datang, sisa barang PO lama bisa diterima bersamaan di modal <strong>Terima Barang</strong>.
                                @endif
                            </div>
                        </div>
                    </div>
                    <span class="badge bg-warning text-dark fw-bold">
                        {{ count($supplierBackorderPos) }} PO Belum Lengkap
                    </span>
                </div>
                <div class="card-body p-2 p-md-3 bg-warning-subtle bg-opacity-10 d-flex flex-column gap-2">
                    @foreach ($supplierBackorderPos as $boPoId => $boPo)
                        <div class="bg-white border rounded-2 overflow-hidden" wire:key="create-bo-po-{{ $boPoId }}">
                            <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="small d-flex align-items-center gap-2 flex-wrap">
                                    <a href="{{ route('pembelian.show', $boPoId) }}" target="_blank" class="fw-bold font-monospace text-primary text-decoration-none">
                                        {{ $boPo['no_pembelian'] }} <i class="bi bi-box-arrow-up-right" style="font-size: 0.68rem;"></i>
                                    </a>
                                    <span class="text-muted">&bull; Tgl {{ $boPo['tanggal'] }}</span>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.66rem;">
                                        {{ $boPo['status_label'] }}
                                    </span>
                                </div>
                                @if ($status === 'received')
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" wire:click="fillCreateBackorderPo({{ $boPoId }})" class="btn btn-outline-success py-0 px-2" style="font-size: 0.72rem;">
                                            <i class="bi bi-plus-circle me-1"></i>Ikut Terima Semua
                                        </button>
                                        <button type="button" wire:click="clearCreateBackorderPo({{ $boPoId }})" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;">
                                            Batal
                                        </button>
                                    </div>
                                @endif
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0 small">
                                    <tbody>
                                        @foreach ($boPo['items'] as $boDetailId => $boItem)
                                            @php
                                                $boActive = $status === 'received' && (float) ($boItem['qty_now'] ?: 0) > 0;
                                            @endphp
                                            <tr class="{{ $boActive ? 'table-success' : '' }}" wire:key="create-bo-item-{{ $boPoId }}-{{ $boDetailId }}">
                                                @if ($status === 'received')
                                                    <td class="ps-3" style="width: 34px;">
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input"
                                                            {{ $boActive ? 'checked' : '' }}
                                                            wire:click="toggleCreateBackorderItem({{ $boPoId }}, {{ $boDetailId }})"
                                                        >
                                                    </td>
                                                @endif
                                                <td class="{{ $status === 'received' ? '' : 'ps-3' }}">
                                                    <div class="fw-semibold text-dark">{{ $boItem['produk_nama'] }}</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        <i class="bi bi-building me-1"></i>{{ $boItem['gudang_nama'] }} &bull;
                                                        Sisa belum datang:
                                                        <strong class="text-warning-emphasis">{{ number_format((float) $boItem['sisa'], 2, ',', '.') }} {{ $boItem['satuan'] }}</strong>
                                                    </div>
                                                </td>
                                                @if ($status === 'received')
                                                    <td class="pe-3" style="width: 155px;">
                                                        <div class="input-group input-group-sm">
                                                            <input
                                                                type="number"
                                                                step="any"
                                                                min="0"
                                                                max="{{ $boItem['sisa'] }}"
                                                                wire:model="supplierBackorderPos.{{ $boPoId }}.items.{{ $boDetailId }}.qty_now"
                                                                class="form-control form-control-sm text-end fw-bold font-monospace no-spinner"
                                                                placeholder="0"
                                                            >
                                                            <span class="input-group-text bg-light text-muted" style="font-size: 0.7rem;">{{ $boItem['satuan'] ?: 'Qty' }}</span>
                                                        </div>
                                                    </td>
                                                @else
                                                    <td class="text-end pe-3 text-nowrap">
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle font-monospace">
                                                            Sisa {{ number_format((float) $boItem['sisa'], 2, ',', '.') }} {{ $boItem['satuan'] }}
                                                        </span>
                                                    </td>
                                                @endif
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

        <!-- Line Items Card (Quick Search Bar + Multi-Add Catalog) -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h6 class="card-title fw-bold mb-0 text-primary">
                            <i class="bi bi-box-seam me-1"></i> Rincian Barang Masuk
                        </h6>
                        <small class="text-muted">Ketik nama barang di bawah atau gunakan tombol Pilih Banyak dari Katalog.</small>
                    </div>
                    <div class="d-flex gap-2 w-100 w-sm-auto">
                        @if (count($items) > 0)
                            <button type="button" wire:click="clearAllItems" wire:confirm="Yakin ingin mengosongkan semua baris barang?" class="btn btn-sm btn-outline-danger flex-fill flex-sm-grow-0">
                                <i class="bi bi-trash3 me-1"></i>Kosongkan Semua
                            </button>
                        @endif
                        <button type="button" wire:click="openCatalogModal" class="btn btn-sm btn-primary flex-fill flex-sm-grow-0">
                            <i class="bi bi-grid-3x3-gap me-1"></i>+ Pilih Banyak dari Katalog
                        </button>
                    </div>
                </div>

                <!-- Quick Product Search Bar -->
                <div class="position-relative">
                    <div class="input-group">
                        <span class="input-group-text bg-primary text-white"><i class="bi bi-search"></i></span>
                        <input
                            type="text"
                            wire:model.live.debounce.250ms="quickSearchQuery"
                            class="form-control form-control-lg fs-6"
                            placeholder="Ketik nama produk atau kode katalog (contoh: 'hollow', 'gypsum', 'aplus')... tekan untuk tambah!"
                        >
                        @if (filled($quickSearchQuery))
                            <button type="button" wire:click="$set('quickSearchQuery', '')" class="btn btn-outline-secondary">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        @endif
                    </div>

                    <!-- Quick Search Results Dropdown -->
                    @if (filled($quickSearchQuery) && count($quickSearchResults) > 0)
                        <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3 border border-primary" style="max-height: 280px; overflow-y: auto;">
                            @foreach ($quickSearchResults as $res)
                                <button
                                    type="button"
                                    wire:click="addQuickProduct({{ $res->id }})"
                                    class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 small"
                                >
                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                        @if ($res->foto_url)
                                            <img src="{{ $res->foto_url }}" alt="{{ $res->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;" loading="lazy">
                                        @else
                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <strong class="text-dark fs-6 text-truncate d-block">{{ $res->nama }}</strong>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                <span class="badge bg-light text-secondary border font-monospace me-1">{{ $res->kode_katalog ?? 'Tanpa SKU' }}</span>
                                                {{ $res->kategori->nama_kategori ?? '-' }} &bull; {{ $res->merek->nama_merek ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-end flex-shrink-0 ms-2">
                                        <span class="badge bg-light text-dark border me-2">{{ $res->satuan->label() }}</span>
                                        <span class="fw-bold text-primary">Rp {{ number_format((float) $res->harga_beli, 0, ',', '.') }}</span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @elseif (filled($quickSearchQuery))
                        <div class="list-group position-absolute w-100 shadow-lg mt-1 z-3">
                            <div class="list-group-item py-3 px-3 text-center text-muted small">
                                Produk dengan kata kunci '<strong>{{ $quickSearchQuery }}</strong>' tidak ditemukan.
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Table of Line Items -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0 table-mobile-cards">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 38px;" class="text-center">#</th>
                                <th style="min-width: 240px;">Produk &amp; Gudang Tujuan <span class="text-danger">*</span></th>
                                <th style="min-width: 140px;" class="text-end text-nowrap">Harga Beli Satuan <span class="text-danger">*</span></th>
                                <th style="min-width: 175px;" class="text-center text-nowrap">Jumlah <span class="text-danger">*</span></th>
                                <th style="min-width: 130px;" class="text-end text-nowrap">Subtotal</th>
                                <th style="width: 72px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if (empty($items))
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <div class="mb-2">
                                            <i class="bi bi-box-seam display-6 text-secondary opacity-50"></i>
                                        </div>
                                        <h6 class="fw-semibold text-dark">Belum ada barang masuk dalam daftar</h6>
                                        <p class="small text-muted mb-3">
                                            Ketik nama produk di kolom pencarian di atas atau klik tombol katalog untuk memilih produk sekaligus.
                                        </p>
                                        <button type="button" wire:click="openCatalogModal" class="btn btn-sm btn-primary">
                                            <i class="bi bi-grid-3x3-gap me-1"></i>Buka Katalog Produk
                                        </button>
                                    </td>
                                </tr>
                            @else
                                @foreach ($items as $index => $item)
                                    @php
                                        $curStok = (float) ($item['current_stock'] ?? 0);
                                        $satVal = $item['satuan_value'] ?? '';
                                        $kemVal = strtolower($item['kemasan'] ?? '');
                                        $isRollRow = ($satVal === 'roll') || ($kemVal === 'roll') || (!empty($item['panjang_per_roll']) && (float) $item['panjang_per_roll'] > 0);
                                        $isPvcRow = !$isRollRow && $satVal === 'meter' && !empty($item['panjang_meter']) && (float) $item['panjang_meter'] > 0;
                                    @endphp
                                    <tr wire:key="item-row-{{ $index }}">
                                        <!-- Col 1: # -->
                                        <td class="text-center text-muted fw-semibold small d-none d-md-table-cell">{{ $index + 1 }}</td>

                                        <!-- Col 2: Produk & Gudang Tujuan -->
                                        <td data-label="Baris #{{ $index + 1 }} — Produk & Gudang">
                                            @if (!empty($item['produk_id']))
                                                <div class="d-flex align-items-start gap-2">
                                                    <!-- Image Thumbnail (0ms Global Lightbox) -->
                                                    <div class="flex-shrink-0">
                                                        @if (!empty($item['foto_url']))
                                                            <img src="{{ $item['foto_url'] }}" alt="{{ $item['nama_produk'] ?? '' }}"
                                                                 class="rounded border object-fit-cover"
                                                                 style="width: 40px; height: 40px; cursor: pointer;"
                                                                 loading="lazy"
                                                                 title="Klik untuk memperbesar foto"
                                                                 @click.stop="$dispatch('open-image-lightbox', {
                                                                     url: {{ \Illuminate\Support\Js::from($item['foto_url']) }},
                                                                     nama: {{ \Illuminate\Support\Js::from($item['nama_produk'] ?? '') }},
                                                                     kode: {{ \Illuminate\Support\Js::from($item['kode_katalog'] ?? null) }},
                                                                     harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) ($item['harga_beli_satuan'] ?? 0), 0, ',', '.')) }},
                                                                     satuan: {{ \Illuminate\Support\Js::from($item['satuan'] ?? null) }},
                                                                     detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', (int) $item['produk_id'])) }}
                                                                 })">
                                                        @else
                                                            <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="width: 40px; height: 40px;" title="Belum ada foto">
                                                                <i class="bi bi-image" style="font-size: 1rem;"></i>
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="min-w-0 flex-grow-1">
                                                        <div class="fw-bold text-dark" style="font-size: 0.9rem; line-height: 1.3;">{{ $item['nama_produk'] ?? ('Produk #'.($item['produk_id'] ?? '')) }}</div>
                                                        <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                                            @if (!empty($item['kode_katalog']))
                                                                <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.68rem;">{{ $item['kode_katalog'] }}</span>
                                                            @endif
                                                            <!-- Gudang Tujuan Pill Select -->
                                                            <span class="d-inline-flex align-items-center bg-secondary-subtle text-secondary border rounded-1 px-1" style="font-size: 0.68rem;">
                                                                <i class="bi bi-building me-1"></i>
                                                                <select wire:model.live="items.{{ $index }}.gudang_id"
                                                                        class="form-select form-select-sm border-0 bg-transparent py-0 ps-0 pe-3 text-secondary fw-semibold shadow-none"
                                                                        style="width: auto; font-size: 0.68rem; height: auto; line-height: 1.3;">
                                                                    @foreach ($gudangs as $g)
                                                                        <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </span>
                                                            <!-- Badge Stok -->
                                                            <span class="badge {{ $curStok <= 0 ? 'bg-danger text-white' : 'bg-info-subtle text-info' }} border" style="font-size: 0.68rem;">
                                                                Stok: {{ number_format($curStok, 2, ',', '.') }} {{ $satVal ?: ($item['satuan'] ?? '') }}
                                                            </span>
                                                            @if ($this->hasDuplicateRow($index))
                                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle" style="font-size: 0.66rem;" title="Produk dan gudang tujuan ini sama dengan baris lain">
                                                                    <i class="bi bi-exclamation-triangle me-1"></i>Dobel
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @else
                                                <div class="fw-semibold text-muted">Pilih produk...</div>
                                            @endif
                                            @error("items.{$index}.produk_id")
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                            @error("items.{$index}.gudang_id")
                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                            @enderror
                                        </td>

                                        <!-- Col 3: Harga Beli Satuan (Sejajar dengan alur Penjualan) -->
                                        <td data-label="Harga Beli Satuan (Rp)">
                                            @php
                                                $currentPrice = (float) ($item['harga_beli_satuan'] ?? 0);
                                                $masterPrice = (float) ($item['master_harga_beli'] ?? 0);
                                                $diff = $currentPrice - $masterPrice;
                                                $pct = $masterPrice > 0 ? round(($diff / $masterPrice) * 100, 1) : 0;
                                                $isPriceChanged = $masterPrice > 0 && $currentPrice > 0 && abs($diff) > 0.01;
                                            @endphp
                                            <div class="input-group input-group-sm ms-md-auto" style="max-width: 155px;">
                                                <span class="input-group-text text-muted bg-light px-1.5" style="font-size: 0.72rem;">Rp</span>
                                                <input type="text"
                                                       inputmode="numeric"
                                                       autocomplete="off"
                                                       wire:ignore
                                                       x-data="moneyInput($wire, 'items.{{ $index }}.harga_beli_satuan')"
                                                       @focus="onFocus($el)"
                                                       @input="onInput($el)"
                                                       @blur="onBlur()"
                                                       placeholder="0"
                                                       class="form-control form-control-sm text-end font-monospace px-1.5 {{ $isPriceChanged ? 'border-warning bg-warning-subtle' : '' }} @error("items.{$index}.harga_beli_satuan") is-invalid @enderror">
                                            </div>
                                            <div class="text-md-end mt-1">
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.64rem;">
                                                    per {{ $item['satuan'] ?? 'unit' }}
                                                </span>
                                            </div>
                                            @if ($isPriceChanged)
                                                <div class="text-md-end mt-1">
                                                    @if ($diff > 0)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 0.64rem;" title="Harga beli faktur ini lebih tinggi dari master HPP">
                                                            <i class="bi bi-arrow-up-right"></i> +Rp {{ number_format($diff, 0, ',', '.') }} (+{{ $pct }}%)
                                                        </span>
                                                    @else
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.64rem;" title="Harga beli faktur ini lebih murah dari master HPP">
                                                            <i class="bi bi-arrow-down-right"></i> -Rp {{ number_format(abs($diff), 0, ',', '.') }} ({{ $pct }}%)
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif
                                            @error("items.{$index}.harga_beli_satuan")
                                                <div class="invalid-feedback d-block text-md-end">{{ $message }}</div>
                                            @enderror
                                        </td>

                                        <!-- Col 4: Jumlah Masuk -->
                                        <td data-label="Jumlah">
                                            @php
                                                $badge = $this->getItemPhysicalBadge($item);
                                            @endphp
                                            @if ($isPvcRow)
                                                <!-- Format Khusus Plafon PVC: [-][Lembar][+] x [Panjang m] [Kalkulator] -->
                                                <div class="d-flex align-items-center justify-content-start justify-content-md-center gap-1 flex-nowrap">
                                                    <button
                                                        type="button"
                                                        wire:click="decrementQty({{ $index }})"
                                                        class="btn btn-outline-secondary btn-sm px-2 py-1 shadow-none"
                                                        title="Kurangi 1 lembar"
                                                        {{ (float) ($item['qty_lembar'] ?? 0) <= 1 ? 'disabled' : '' }}
                                                    >
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                    <div style="width: 58px;">
                                                        <input type="number" step="1" min="1"
                                                               wire:model.live.debounce.300ms="items.{{ $index }}.qty_lembar"
                                                               class="form-control form-control-sm text-center fw-bolder font-monospace no-spinner px-1 border-secondary-subtle"
                                                               placeholder="1"
                                                               title="Jumlah lembar fisik"
                                                               onwheel="this.blur()">
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="incrementQty({{ $index }})"
                                                        class="btn btn-outline-secondary btn-sm px-2 py-1 shadow-none"
                                                        title="Tambah 1 lembar"
                                                    >
                                                        <i class="bi bi-plus"></i>
                                                    </button>
                                                    <span class="text-muted fw-semibold small">&times;</span>
                                                    <div class="input-group input-group-sm" style="width: 62px;">
                                                        <input type="number" step="0.1" min="0.5"
                                                               wire:model.live.debounce.300ms="items.{{ $index }}.panjang_meter"
                                                               class="form-control form-control-sm text-center font-monospace no-spinner px-1 border-secondary-subtle"
                                                               placeholder="4"
                                                               title="Panjang per lembar (meter)"
                                                               onwheel="this.blur()">
                                                        <span class="input-group-text bg-light text-muted px-1" style="font-size: 0.7rem;">m</span>
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="openCalculator({{ $index }})"
                                                        class="btn btn-outline-primary btn-sm px-2 py-1 shadow-none"
                                                        title="Buka Kalkulator Kemasan (Dus / Lembar)"
                                                    >
                                                        <i class="bi bi-calculator"></i>
                                                    </button>
                                                </div>
                                                <div class="text-md-center mt-1 d-flex align-items-center justify-content-start justify-content-md-center gap-1 flex-wrap">
                                                    <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.67rem;">
                                                        <i class="bi bi-rulers me-1"></i>{{ number_format((float) ($item['jumlah'] ?? 0), 1, ',', '.') }} m
                                                    </span>
                                                    @if ($badge)
                                                        <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.67rem;">
                                                            <i class="bi bi-box-seam me-1"></i>{{ $badge }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <!-- Format Standar Non-PVC (Identik dengan Penjualan) -->
                                                <div class="d-flex align-items-center justify-content-start justify-content-md-center gap-1">
                                                    <button
                                                        type="button"
                                                        wire:click="decrementQty({{ $index }})"
                                                        class="btn btn-outline-secondary btn-sm px-2 py-1 shadow-none"
                                                        title="Kurangi 1"
                                                        {{ (float) ($item['jumlah'] ?? 0) <= 1 ? 'disabled' : '' }}
                                                    >
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                    <div style="width: 72px;">
                                                        <input type="number" step="any" min="0.001"
                                                               wire:model.live.debounce.300ms="items.{{ $index }}.jumlah"
                                                               class="form-control form-control-sm text-center fw-bolder font-monospace no-spinner px-1 border-secondary-subtle @error('items.'.$index.'.jumlah') is-invalid @enderror"
                                                               placeholder="1"
                                                               onwheel="this.blur()">
                                                    </div>
                                                    <button
                                                        type="button"
                                                        wire:click="incrementQty({{ $index }})"
                                                        class="btn btn-outline-secondary btn-sm px-2 py-1 shadow-none"
                                                        title="Tambah 1"
                                                    >
                                                        <i class="bi bi-plus"></i>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        wire:click="openCalculator({{ $index }})"
                                                        class="btn btn-outline-primary btn-sm px-2 py-1 shadow-none"
                                                        title="Buka Kalkulator Kemasan ({{ $item['kemasan'] ?? 'Dus' }})"
                                                    >
                                                        <i class="bi bi-calculator"></i>
                                                    </button>
                                                </div>
                                                @if ($badge)
                                                    <div class="text-md-center mt-1">
                                                        <span class="badge bg-primary-subtle text-primary border" style="font-size: 0.67rem;" title="Rincian Fisik Kemasan">
                                                            <i class="bi bi-box-seam me-1"></i>{{ $badge }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <div class="text-md-center text-muted mt-1 small" style="font-size: 0.7rem;">
                                                        {{ $item['satuan'] ?? 'Unit' }}
                                                    </div>
                                                @endif
                                            @endif
                                            @error("items.{$index}.jumlah")
                                                <div class="invalid-feedback d-block text-md-center">{{ $message }}</div>
                                            @enderror
                                        </td>

                                        <!-- Col 5: Subtotal -->
                                        <td class="text-md-end text-nowrap" data-label="Subtotal">
                                            <div class="fw-bold font-monospace text-dark">
                                                Rp {{ number_format((float) ($item['subtotal'] ?? 0), 0, ',', '.') }}
                                            </div>
                                        </td>

                                        <!-- Col 6: Aksi (Duplikasi & Hapus) -->
                                        <td class="text-end text-md-center">
                                            <div class="d-flex align-items-center justify-content-end justify-content-md-center gap-1">
                                                <button type="button" wire:click="duplicateItem({{ $index }})"
                                                        class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center justify-content-center px-2"
                                                        title="Duplikasi baris ini (alokasi ke gudang lain)">
                                                    <i class="bi bi-copy"></i>
                                                    <span class="d-md-none ms-1 small">Duplikat</span>
                                                </button>
                                                <button type="button" wire:click="removeItem({{ $index }})"
                                                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center justify-content-center px-2"
                                                        title="Hapus baris barang">
                                                    <i class="bi bi-trash"></i>
                                                    <span class="d-md-none ms-1 small">Hapus</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>

                <!-- Summary Footer Block (Responsive on Desktop & Mobile) -->
                <div class="bg-light border-top p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="fw-semibold text-secondary small">
                                <i class="bi bi-boxes me-1 text-primary"></i>Ringkasan Fisik:
                            </span>
                            @forelse ($this->physicalSummary as $unit => $totalQty)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <strong>{{ number_format($totalQty, 2, ',', '.') }}</strong> {{ $unit }}
                                </span>
                            @empty
                                <span class="text-muted small">0 item</span>
                            @endforelse
                        </div>
                        <div class="text-end ms-auto">
                            <span class="fw-bold fs-6 me-2">Grand Total Nilai PO:</span>
                            <span class="fw-bold fs-5 text-primary font-monospace">Rp {{ number_format($this->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    @if ($status_pembayaran === 'tempo' || $status_pembayaran === 'sebagian')
                        @php
                            $dp = filled($nominal_bayar_awal) ? min((float) $nominal_bayar_awal, $this->total) : 0.0;
                            $sisa = max(0.0, $this->total - $dp);
                        @endphp
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2 pt-2 border-top">
                            <div class="text-muted small">
                                <i class="bi bi-calendar-event me-1"></i>Jatuh Tempo: <strong>{{ filled($tanggal_jatuh_tempo) ? Carbon\Carbon::parse($tanggal_jatuh_tempo)->format('d/m/Y') : '-' }}</strong>
                            </div>
                            <div class="text-end ms-auto small">
                                <div>Uang Muka / Bayar Awal: <strong class="text-success font-monospace">Rp {{ number_format($dp, 0, ',', '.') }}</strong></div>
                                <div class="mt-1">
                                    <span class="fw-bold text-danger me-2">Sisa Hutang Toko:</span>
                                    <span class="fw-bold text-danger font-monospace">Rp {{ number_format($sisa, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
            <div id="po-submit-section" class="card-footer bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="text-muted small">
                    @if ($status === 'ordered')
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle me-1">
                            <i class="bi bi-file-earmark-text me-1"></i>Surat Pesanan (PO)
                        </span>
                        Stok gudang belum bertambah sampai barang fisik tiba & diterima.
                    @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle me-1">
                            <i class="bi bi-box-seam me-1"></i>Penerimaan Barang Masuk
                        </span>
                        Stok gudang otomatis bertambah saat faktur ini disimpan.
                    @endif
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="{{ route('pembelian.index') }}" class="btn btn-light border flex-fill flex-sm-grow-0">Batal</a>
                    <button type="submit" id="po-submit-btn" class="btn {{ $status === 'ordered' ? 'btn-warning text-dark fw-semibold' : 'btn-primary' }} flex-fill flex-sm-grow-0" wire:loading.attr="disabled" {{ count($items) === 0 ? 'disabled' : '' }}>
                        <span wire:loading.remove wire:target="save">
                            @if ($status === 'ordered')
                                <i class="bi bi-file-earmark-plus me-1"></i>Simpan Surat Pesanan (PO)
                            @else
                                <i class="bi bi-check2-circle me-1"></i>Simpan & Terima Masuk Gudang
                            @endif
                        </span>
                        <span wire:loading wire:target="save">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Memproses...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Floating PO Summary Dock (Auto-hides when scrolled into Bottom Submit Bar) -->
    @php
        $filledPoItemsCount = collect($items)->filter(fn ($r) => ! empty($r['produk_id']))->count();
        $dockSupplier = $suppliers->firstWhere('id', $supplier_id);
    @endphp
    @if ($filledPoItemsCount > 0)
        <div
            x-data="{
                atBottom: false,
                init() {
                    try {
                        const target = document.getElementById('po-submit-section');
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
                    <div class="rounded-2 {{ $status === 'ordered' ? 'bg-warning text-dark' : 'bg-primary text-white' }} d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                        <i class="bi {{ $status === 'ordered' ? 'bi-file-earmark-text-fill' : 'bi-box-seam-fill' }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2">
                            <span class="fw-bold small text-nowrap">{{ $filledPoItemsCount }} Barang</span>
                            <span class="badge {{ $status === 'ordered' ? 'bg-warning text-dark' : 'bg-success' }}" style="font-size: 0.68rem;">
                                {{ $status === 'ordered' ? 'Mode PO' : 'Stok Masuk' }}
                            </span>
                        </div>
                        <div class="text-white-50 text-truncate d-none d-md-block" style="max-width: 240px; font-size: 0.74rem;">
                            {{ $dockSupplier?->nama_supplier ?? 'Belum pilih supplier' }}
                        </div>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 ms-auto flex-shrink-0">
                    <div class="text-end">
                        <span class="text-uppercase text-white-50 fw-semibold d-block" style="font-size: 0.65rem; letter-spacing: 0.05em; line-height: 1;">
                            Total Nilai {{ $status === 'ordered' ? 'PO' : 'Pembelian' }}
                        </span>
                        <div class="fw-bolder font-monospace text-white fs-4 text-nowrap" style="line-height: 1.2;">
                            Rp {{ number_format($this->total, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="vr bg-white opacity-25 d-none d-sm-block" style="height: 32px;"></div>

                    <div class="d-flex align-items-center gap-2">
                        <button
                            type="button"
                            wire:click="openCatalogModal"
                            class="btn btn-outline-light fw-semibold px-3 py-2 text-nowrap d-none d-sm-inline-flex align-items-center"
                            style="height: 40px; font-size: 0.85rem;"
                        >
                            <i class="bi bi-grid-3x3-gap-fill me-2"></i>Katalog
                        </button>
                        <button
                            type="button"
                            onclick="document.getElementById('po-submit-section')?.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                            class="btn {{ $status === 'ordered' ? 'btn-warning text-dark' : 'btn-success' }} fw-bold px-3 py-2 shadow-sm text-nowrap d-inline-flex align-items-center"
                            style="height: 40px; font-size: 0.88rem;"
                        >
                            <i class="bi bi-check2-circle me-2"></i>Lanjut Simpan<i class="bi bi-arrow-down-short ms-1 fs-5 lh-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Multi-Pilih Katalog (Instan di Tablet via Alpine.js) -->
    @if ($isCatalogModalOpen)
        <div
            class="modal fade show d-block"
            tabindex="-1"
            style="background-color: rgba(15, 23, 42, 0.55);"
            aria-modal="true"
            role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedProductIds'),
                viewMode: (function () { try { return localStorage.getItem('poCatalogViewMode') || 'list'; } catch (e) { return 'list'; } })(),
                setViewMode(m) {
                    this.viewMode = m;
                    try { localStorage.setItem('poCatalogViewMode', m); } catch (e) {}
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
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-primary text-white py-2 py-sm-3 px-3">
                        <div class="min-w-0 d-flex align-items-center gap-2">
                            <h6 class="modal-title fw-bold mb-0 text-truncate">
                                <i class="bi bi-grid-3x3-gap me-2"></i>Pilih Produk dari Katalog
                            </h6>
                            <span wire:loading wire:target="catalogSearchQuery,catalogKategoriId,catalogMerekId,catalogStatusStok,setCatalogMerek,setCatalogViewTab,loadMoreCatalog,filterByCurrentSupplierBrands" class="spinner-border spinner-border-sm text-white" role="status"></span>
                        </div>
                        <button type="button" class="btn-close btn-close-white" wire:click="closeCatalogModal"></button>
                    </div>

                    <!-- Sticky Top Search & Collapsible Filters -->
                    <div class="p-2 p-sm-3 bg-light border-bottom flex-shrink-0" x-data="{ showFilters: false }">
                        <!-- Search Bar + Mobile Filter Toggle Button -->
                        <div class="d-flex gap-2 mb-2">
                            <div class="input-group input-group-sm flex-grow-1">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input
                                    type="text"
                                    wire:model.live.debounce.350ms="catalogSearchQuery"
                                    class="form-control border-start-0"
                                    placeholder="Cari nama motif, ketebalan, panjang, atau SKU..."
                                >
                                @if (filled($catalogSearchQuery))
                                    <button type="button" wire:click="$set('catalogSearchQuery', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                @endif
                            </div>
                            @php
                                $hasActiveCatalogFilter = filled($catalogKategoriId) || filled($catalogMerekId) || filled($catalogStatusStok);
                            @endphp
                            <button
                                type="button"
                                @click="showFilters = !showFilters"
                                class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $hasActiveCatalogFilter ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
                            >
                                <i class="bi bi-sliders"></i>
                                <span>Filter</span>
                                @if ($hasActiveCatalogFilter)
                                    <span class="badge bg-white text-primary rounded-pill" style="font-size: 0.65rem;">!</span>
                                @endif
                            </button>
                        </div>

                        <!-- Collapsible Dropdown Filters on Mobile, Always Visible on Desktop -->
                        <div class="row g-2 mb-2 d-md-flex" :class="showFilters ? 'd-flex' : 'd-none'">
                            <div class="col-6 col-md-4">
                                <select wire:model.live="catalogKategoriId" class="form-select form-select-sm">
                                    <option value="">Semua Kategori</option>
                                    @foreach ($rootKategoris as $root)
                                        @if ($root->children->isNotEmpty())
                                            <optgroup label="📁 {{ $root->nama_kategori }}">
                                                <option value="{{ $root->id }}">&bull; Semua {{ $root->nama_kategori }}</option>
                                                @foreach ($root->children as $child)
                                                    <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;↳ {{ $child->nama_kategori }}</option>
                                                @endforeach
                                            </optgroup>
                                        @else
                                            <option value="{{ $root->id }}">📁 {{ $root->nama_kategori }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-4">
                                <select wire:model.live="catalogMerekId" class="form-select form-select-sm">
                                    <option value="">Semua Merek / Pabrik</option>
                                    @foreach ($mereks as $mrk)
                                        <option value="{{ $mrk->id }}">{{ $mrk->nama_merek }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <select wire:model.live="catalogStatusStok" class="form-select form-select-sm">
                                    <option value="">Semua Status Stok</option>
                                    <option value="kritis">⚠️ Di Bawah Min</option>
                                    <option value="menipis">🟡 Menipis (&gt; 0 s/d Min)</option>
                                    <option value="habis">❌ Stok Habis (0)</option>
                                    <option value="aman">✅ Stok Aman</option>
                                </select>
                            </div>
                        </div>

                        <!-- Quick Brand Pills (Horizontal Swipe) -->
                        <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap mb-2 pb-1">
                            @if ($supplier_id)
                                <button
                                    type="button"
                                    wire:click="filterByCurrentSupplierBrands"
                                    class="btn btn-xs py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogOnlySupplierProducts ? 'btn-warning text-dark fw-bold shadow-sm' : 'btn-outline-warning text-dark bg-white fw-semibold' }}"
                                    style="font-size: 0.74rem;"
                                    title="Filter produk dari riwayat pembelian &amp; merek supplier ini (klik lagi untuk mematikan)"
                                >
                                    <i class="bi {{ $catalogOnlySupplierProducts ? 'bi-star-fill' : 'bi-star' }} me-1"></i>Produk Supplier Ini ({{ $supplierCatalogCount }})
                                    @if ($catalogOnlySupplierProducts)
                                        <i class="bi bi-x-circle-fill ms-1 opacity-75"></i>
                                    @endif
                                </button>
                            @endif
                            <button
                                type="button"
                                wire:click="setCatalogMerek(null)"
                                class="btn btn-xs py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ (! $catalogOnlySupplierProducts && $catalogMerekId === null) ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}"
                                style="font-size: 0.74rem;"
                            >
                                Semua Merek
                            </button>
                            @foreach ($mereks as $mrk)
                                <button
                                    type="button"
                                    wire:click="setCatalogMerek({{ $mrk->id }})"
                                    class="btn btn-xs py-1 px-2 rounded-pill text-nowrap flex-shrink-0 {{ (! $catalogOnlySupplierProducts && $catalogMerekId === $mrk->id) ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}"
                                    style="font-size: 0.74rem;"
                                >
                                    {{ $mrk->nama_merek }}
                                </button>
                            @endforeach
                        </div>

                        <!-- View Tab (Semua vs Terpilih) & Bulk Action -->
                        <div class="d-flex justify-content-between align-items-center gap-2 pt-1 border-top">
                            <div class="btn-group btn-group-sm" role="group">
                                <button
                                    type="button"
                                    wire:click="setCatalogViewTab('all')"
                                    class="btn py-1 px-2 px-sm-3 {{ $catalogViewTab === 'all' ? 'btn-primary fw-semibold' : 'btn-outline-primary bg-white' }}"
                                    style="font-size: 0.78rem;"
                                >
                                    Semua ({{ $catalogTotalCount }})
                                </button>
                                <button
                                    type="button"
                                    wire:click="setCatalogViewTab('selected')"
                                    class="btn py-1 px-2 px-sm-3 {{ $catalogViewTab === 'selected' ? 'btn-success fw-semibold' : 'btn-outline-success bg-white' }}"
                                    style="font-size: 0.78rem;"
                                >
                                    <i class="bi bi-check2-circle me-1"></i>Terpilih (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>)
                                </button>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <!-- Switcher List / Grid Foto Motif -->
                                <div class="btn-group btn-group-sm" role="group" aria-label="Mode Tampilan Katalog">
                                    <button
                                        type="button"
                                        @click="setViewMode('list')"
                                        class="btn py-1 px-2"
                                        :class="viewMode === 'list' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white'"
                                        title="Tampilan Daftar"
                                    >
                                        <i class="bi bi-list-ul"></i>
                                    </button>
                                    <button
                                        type="button"
                                        @click="setViewMode('grid')"
                                        class="btn py-1 px-2"
                                        :class="viewMode === 'grid' ? 'btn-dark text-white' : 'btn-outline-secondary bg-white'"
                                        title="Tampilan Grid Foto Motif"
                                    >
                                        <i class="bi bi-grid-fill"></i>
                                    </button>
                                </div>

                                <div class="btn-group btn-group-sm">
                                    <button type="button" wire:click="selectAllFoundCatalogProducts" class="btn btn-outline-secondary bg-white py-1 px-2" style="font-size: 0.76rem;" title="Centang semua produk hasil filter yang sedang tampil">
                                        <i class="bi bi-check-all me-1"></i>Pilih Semua
                                    </button>
                                    <button type="button" x-show="selected.length > 0" @click="clearAll()" class="btn btn-outline-danger bg-white py-1 px-2" style="font-size: 0.76rem;" title="Hapus semua centang" x-cloak>
                                        <i class="bi bi-x-circle me-1"></i>Reset
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Scrollable Product List / Grid Body (Single Native Touch Scroll) -->
                    <div class="modal-body p-0">
                        @if ($catalogProducts->isEmpty())
                            <div class="text-center py-5 px-3 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                @if ($catalogViewTab === 'selected')
                                    <div class="fw-semibold">Belum ada produk yang dicentang</div>
                                    <small>Silakan pilih produk di tab "Semua ({{ $catalogTotalCount }})".</small>
                                @elseif ($catalogOnlySupplierProducts)
                                    <div class="fw-semibold text-dark">Belum ada produk yang tercatat untuk supplier ini</div>
                                    <small class="d-block mb-3">Riwayat pembelian dari supplier ini masih kosong dan namanya belum cocok dengan merek pabrik tertentu. Setelah transaksi pertama disimpan, daftar produk supplier ini otomatis dikenali.</small>
                                    <button type="button" wire:click="setCatalogMerek(null)" class="btn btn-sm btn-primary px-3">
                                        <i class="bi bi-grid me-1"></i>Tampilkan Semua Produk
                                    </button>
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
                                            $currentStok = (float) ($prod->stok_sum_jumlah ?? 0);
                                            $minStok = (float) $prod->stok_minimum;
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, $minStok);
                                        @endphp
                                        <div
                                            wire:key="po-create-cat-{{ $prod->id }}"
                                            @click="toggle({{ $prod->id }})"
                                            :class="isSelected({{ $prod->id }}) ? 'bg-primary-subtle border-start border-4 border-primary' : ''"
                                            class="list-group-item list-group-item-action py-2.5 px-3"
                                            style="cursor: pointer;"
                                        >
                                            <div class="d-flex align-items-start gap-2.5">
                                                <!-- Touch-friendly Checkbox (0ms Client-Side) -->
                                                <div class="pt-1 flex-shrink-0" @click.stop>
                                                    <input
                                                        type="checkbox"
                                                        class="form-check-input m-0"
                                                        style="width: 1.25rem; height: 1.25rem; cursor: pointer;"
                                                        :checked="isSelected({{ $prod->id }})"
                                                        @change="toggle({{ $prod->id }})"
                                                    >
                                                </div>

                                                <!-- Product Photo Thumbnail (0ms Global Lightbox) -->
                                                <div class="flex-shrink-0" @click.stop>
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}"
                                                             class="rounded-3 border object-fit-cover"
                                                             style="width: 44px; height: 44px; cursor: pointer;"
                                                             loading="lazy"
                                                             decoding="async"
                                                             title="Klik untuk memperbesar foto"
                                                             @click.stop="$dispatch('open-image-lightbox', {
                                                                 url: {{ \Illuminate\Support\Js::from($prod->foto_url) }},
                                                                 nama: {{ \Illuminate\Support\Js::from($prod->nama) }},
                                                                 kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }},
                                                                 kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }},
                                                                 ukuran: {{ \Illuminate\Support\Js::from($prod->ukuran) }},
                                                                 harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $prod->harga_beli, 0, ',', '.')) }},
                                                                 satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }},
                                                                 detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prod->id)) }}
                                                             })">
                                                    @else
                                                        <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                                            <i class="bi bi-image" style="font-size: 1.1rem;"></i>
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Full-Width Product Details (No Truncation on Name!) -->
                                                <div class="min-w-0 flex-grow-1">
                                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                                        <div class="fw-bold" :class="isSelected({{ $prod->id }}) ? 'text-primary' : 'text-dark'" style="font-size: 0.9rem; line-height: 1.3;">
                                                            {{ $prod->nama }}
                                                        </div>
                                                        <!-- Desktop Price & Stock Inline -->
                                                        <div class="d-none d-md-flex align-items-center gap-2 flex-shrink-0">
                                                            <span class="badge {{ $statusStok->badgeClass() }}">
                                                                Stok: {{ number_format($currentStok, 0, ',', '.') }} / Min: {{ number_format($minStok, 0, ',', '.') }}
                                                            </span>
                                                            <span class="badge bg-light text-dark border">{{ $prod->satuan->label() }}</span>
                                                            <span class="fw-bold text-primary font-monospace">Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}</span>
                                                        </div>
                                                    </div>

                                                    <!-- Badges Row: SKU, Kategori, Merek, Pernah Dibeli -->
                                                    <div class="d-flex align-items-center flex-wrap gap-1 mt-1" style="font-size: 0.74rem;">
                                                        <span class="badge bg-light text-secondary border font-monospace">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                        <span class="badge bg-light text-dark border">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                        @if ($prod->merek)
                                                            <span class="badge bg-secondary-subtle text-secondary">{{ $prod->merek->nama_merek }}</span>
                                                        @endif
                                                        @if (in_array((int) $prod->id, $supplierPurchasedProductIds, true))
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle" title="Produk ini pernah dibeli dari supplier yang dipilih">
                                                                <i class="bi bi-clock-history me-1"></i>Pernah Dibeli
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <!-- Mobile Price & Stock Footer Row -->
                                                    <div class="d-flex d-md-none justify-content-between align-items-center flex-wrap gap-1 mt-2 pt-1 border-top border-light-subtle">
                                                        <div>
                                                            <span class="fw-bold text-primary font-monospace" style="font-size: 0.85rem;">
                                                                Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}
                                                            </span>
                                                            <span class="text-muted" style="font-size: 0.75rem;">/ {{ $prod->satuan->label() }}</span>
                                                        </div>
                                                        <span class="badge {{ $statusStok->badgeClass() }}" style="font-size: 0.72rem;">
                                                            Stok: {{ number_format($currentStok, 0, ',', '.') }} (Min: {{ number_format($minStok, 0, ',', '.') }})
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Mode 2: Grid Foto Motif (Ramah Tablet untuk PO Pabrik) -->
                            <div x-show="viewMode === 'grid'" x-cloak class="p-2 p-sm-3 bg-light">
                                <div class="row row-cols-2 row-cols-sm-3 row-cols-lg-4 g-2 g-sm-3">
                                    @foreach ($catalogProducts as $prod)
                                        @php
                                            $currentStok = (float) ($prod->stok_sum_jumlah ?? 0);
                                            $minStok = (float) $prod->stok_minimum;
                                            $statusStok = \App\Domains\Inventory\Enums\StatusStok::determine($currentStok, $minStok);
                                        @endphp
                                        <div class="col" wire:key="po-create-cat-grid-{{ $prod->id }}">
                                            <div
                                                @click="toggle({{ $prod->id }})"
                                                :class="isSelected({{ $prod->id }}) ? 'border-primary border-2 shadow-sm bg-primary-subtle bg-opacity-10' : 'border bg-white'"
                                                class="card h-100 rounded-3 overflow-hidden"
                                                style="cursor: pointer; transition: border-color 0.12s ease;"
                                            >
                                                <!-- 4:3 Image Header -->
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
                                                                harga: {{ \Illuminate\Support\Js::from('Rp ' . number_format((float) $prod->harga_beli, 0, ',', '.')) }},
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

                                                    <!-- Selection Check Badge Top-Left -->
                                                    <div class="position-absolute top-0 start-0 m-1" @click.stop>
                                                        <input
                                                            type="checkbox"
                                                            class="form-check-input m-0 shadow-sm"
                                                            style="width: 1.25rem; height: 1.25rem; cursor: pointer;"
                                                            :checked="isSelected({{ $prod->id }})"
                                                            @change="toggle({{ $prod->id }})"
                                                        >
                                                    </div>

                                                    <!-- Status Stok Pill Bottom-Left -->
                                                    <span class="badge {{ $statusStok->badgeClass() }} position-absolute bottom-0 start-0 m-1 shadow-sm" style="font-size: 0.66rem;">
                                                        Stok: {{ number_format($currentStok, 0, ',', '.') }} / {{ number_format($minStok, 0, ',', '.') }}
                                                    </span>
                                                </div>

                                                <!-- Card Info -->
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div>
                                                        <div
                                                            class="fw-bold mb-1"
                                                            :class="isSelected({{ $prod->id }}) ? 'text-primary' : 'text-dark'"
                                                            style="font-size: 0.82rem; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;"
                                                        >
                                                            {{ $prod->nama }}
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                                            <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.65rem;">{{ $prod->kode_katalog ?? 'No SKU' }}</span>
                                                            @if ($prod->merek)
                                                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">{{ $prod->merek->nama_merek }}</span>
                                                            @endif
                                                            @if (in_array((int) $prod->id, $supplierPurchasedProductIds, true))
                                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.63rem;">
                                                                    <i class="bi bi-clock-history me-1"></i>Pernah Dibeli
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    <div class="pt-1 mt-1 border-top d-flex justify-content-between align-items-baseline gap-1">
                                                        <span class="fw-bold text-primary font-monospace" style="font-size: 0.82rem;">
                                                            Rp {{ number_format((float) $prod->harga_beli, 0, ',', '.') }}
                                                        </span>
                                                        <span class="text-muted text-truncate" style="font-size: 0.68rem;">/ {{ $prod->satuan->label() }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Load More Button for performance -->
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
                            Produk terpilih akan dimasukkan ke tabel dengan gudang default.
                        </span>
                        <div class="d-flex gap-2 w-100 w-sm-auto ms-sm-auto">
                            <button type="button" class="btn btn-outline-secondary bg-white flex-fill flex-sm-grow-0" wire:click="closeCatalogModal">Tutup</button>
                            <button
                                type="button"
                                class="btn btn-primary fw-bold flex-fill flex-sm-grow-0"
                                wire:click="addSelectedCatalogProducts"
                                wire:loading.attr="disabled"
                                :disabled="selected.length === 0"
                            >
                                <span wire:loading.remove wire:target="addSelectedCatalogProducts">
                                    <i class="bi bi-check2-circle me-1"></i>Tambahkan (<span x-text="selected.length">{{ count($catalogSelectedProductIds) }}</span>) Produk
                                </span>
                                <span wire:loading wire:target="addSelectedCatalogProducts">
                                    <span class="spinner-border spinner-border-sm me-1"></span>Menambahkan...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Cepat Tambah Supplier Baru -->
    @if ($isQuickSupplierModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">
                            <i class="bi bi-building-add me-2 text-success"></i>Tambah Supplier Baru
                        </h5>
                        <button type="button" class="btn-close" wire:click="closeQuickSupplierModal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Supplier / Pabrik <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model="new_nama_supplier"
                                class="form-control @error('new_nama_supplier') is-invalid @enderror"
                                placeholder="Contoh: PT Semen Gypsum Utama"
                            >
                            @error('new_nama_supplier')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Kontak / No. Telepon / Sales</label>
                            <input
                                type="text"
                                wire:model="new_kontak_supplier"
                                class="form-control @error('new_kontak_supplier') is-invalid @enderror"
                                placeholder="Contoh: 0812-3456-7890 (Bpk. Joko)"
                            >
                            @error('new_kontak_supplier')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" wire:click="closeQuickSupplierModal">Batal</button>
                        <button type="button" class="btn btn-success" wire:click="saveQuickSupplier">
                            <i class="bi bi-check2-circle me-1"></i>Simpan & Pilih Supplier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Kalkulator Kemasan Cerdas Lapangan -->
    @if ($isCalculatorModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.65); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-calculator me-1"></i> Kalkulator Kemasan Fisik Pembelian (PO)
                        </h6>
                        <button type="button" wire:click="closeCalculator" class="btn-close btn-close-white" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <div class="fw-bold text-dark fs-6">{{ $calcItemName ?: $calcProductName }}</div>
                            @php
                                $isRollModal = ($calcMode === 'roll') || strcasecmp($calcKemasanLabel ?? '', 'roll') === 0 || str_contains(strtolower($calcSatuan ?? ''), 'roll');
                                $isPvcModal = !$isRollModal && ($calcMode === 'dus_pvc' || (str_contains(strtolower($calcSatuan ?? ''), 'meter') && !empty($calcPanjangMeter) && !empty($calcIsiPerKemasan)));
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
                                    Satuan Sistem: <strong>{{ $calcSatuan ?: $calcTargetUnit }}</strong>
                                </span>
                            </div>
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
                        <div class="card border border-primary-subtle bg-primary bg-opacity-10 p-3 rounded-3 mb-3">
                            @if($isRollModal)
                                <div class="small fw-semibold text-primary mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Roll ke Satuan Meter Sistem:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border border-primary-subtle small font-monospace">
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlKms }} Roll × {{ $isiPck }}m:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlKms * $isiPck, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted mb-1">
                                        <span>• {{ $jmlEcr }} Meter Eceran Lepas:</span>
                                        <span class="fw-bold text-dark">{{ number_format($jmlEcr, 2, ',', '.') }} m</span>
                                    </div>
                                    <div class="d-flex justify-content-between text-dark border-top pt-1">
                                        <span><strong>Total Masuk ke PO:</strong></span>
                                        <span class="fw-bold text-primary">{{ number_format($this->computedPhysicalStock, 2, ',', '.') }} m</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: ({{ $jmlKms }} × {{ $isiPck }}m) + {{ $jmlEcr }}m =
                                    </div>
                                    <div class="fs-4 fw-bold text-primary">
                                        {{ number_format($this->computedPhysicalStock, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @elseif($isPvcModal)
                                <div class="small fw-semibold text-primary mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Masuk ke Pesanan Pembelian:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border border-primary-subtle small font-monospace">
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
                                        <span class="fw-bold text-primary">{{ number_format($this->computedPhysicalStock, 2, ',', '.') }} m</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: (({{ $jmlKms }} × {{ $isiPck }}) + {{ $jmlEcr }}) × {{ $pjgMtr }}m =
                                    </div>
                                    <div class="fs-4 fw-bold text-primary">
                                        {{ number_format($this->computedPhysicalStock, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @elseif($isUnitSameAsKemasan && $isiPck > 0)
                                <div class="small fw-semibold text-primary mb-2">
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Eceran Biji ke Satuan Dus:
                                </div>
                                <div class="bg-white rounded p-2 mb-2 border border-primary-subtle small font-monospace">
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
                                        <span class="fw-bold text-primary">{{ number_format($this->computedPhysicalStock, 2, ',', '.') }} {{ $calcSatuan }}</span>
                                    </div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div class="small text-muted font-monospace">
                                        Rumus: {{ $jmlKms }} + ({{ $jmlEcr }} / {{ number_format($isiPck, 0, ',', '.') }}) =
                                    </div>
                                    <div class="fs-4 fw-bold text-primary">
                                        {{ number_format($this->computedPhysicalStock, 2, ',', '.') }} {{ $calcSatuan }}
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
                                    <div class="fs-4 fw-bold text-primary">
                                        {{ number_format($this->computedPhysicalStock, 2, ',', '.') }} {{ $calcSatuan }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="closeCalculator" class="btn btn-outline-secondary">
                                Batal
                            </button>
                            <button
                                type="button"
                                wire:click="applyCalculation"
                                class="btn btn-primary px-4 fw-semibold"
                                @disabled($this->computedPhysicalStock <= 0)
                            >
                                <i class="bi bi-check-lg me-1"></i> Terapkan ke Baris
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Lightbox Pratinjau Foto Produk -->
    @if ($isImageModalOpen && $this->imageModalProduk)
        @php $modalProd = $this->imageModalProduk; @endphp
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.75); z-index: 1080;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered" style="max-width: 520px;">
                <div class="modal-content border-0 shadow-2xl rounded-4 overflow-hidden">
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
