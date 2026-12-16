<div>
    <style>
        @media print {
            @page {
                size: A4 portrait;
                margin: 8mm 8mm 10mm 8mm;
            }
            #sidebar,
            aside,
            #topbar,
            .sidebar-overlay,
            .no-print,
            .btn,
            .pagination,
            .alert,
            .modal,
            .modal-backdrop,
            header,
            footer {
                display: none !important;
                width: 0 !important;
                height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #app-wrapper,
            #main-content,
            .content-body {
                display: block !important;
                position: static !important;
                width: 100% !important;
                min-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
            }
            body {
                background: #fff !important;
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif !important;
                font-size: 8.5pt !important;
                color: #000 !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .print-count-sheet-only {
                display: block !important;
                width: 100% !important;
            }
            .count-sheet-table {
                width: 100% !important;
                border-collapse: collapse !important;
                margin-top: 6px !important;
            }
            .count-sheet-table thead {
                display: table-header-group !important;
            }
            .count-sheet-table tr {
                page-break-inside: avoid !important;
            }
            .count-sheet-table th {
                background-color: #f1f5f9 !important;
                color: #0f172a !important;
                font-weight: 700 !important;
                font-size: 7.5pt !important;
                text-transform: uppercase !important;
                border: 1px solid #334155 !important;
                padding: 4px 3px !important;
                text-align: center !important;
                vertical-align: middle !important;
            }
            .count-sheet-table td {
                border: 1px solid #475569 !important;
                padding: 3px 4px !important;
                vertical-align: middle !important;
                font-size: 8pt !important;
                line-height: 1.15 !important;
            }
            .count-sheet-write-box {
                height: 22px !important;
                min-height: 22px !important;
                background-color: #fbfbfb !important;
            }
            .count-sheet-signature {
                page-break-inside: avoid !important;
                margin-top: 15px !important;
                padding-top: 8px !important;
                border-top: 1px solid #64748b !important;
            }
        }
        .print-count-sheet-only {
            display: none;
        }
    </style>

    <!-- Printable Official Count Sheet (Visible ONLY on print) -->
    <div class="print-count-sheet-only">
        <div style="border-bottom: 2px solid #0f172a; padding-bottom: 6px; margin-bottom: 8px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                <div>
                    <h3 style="font-weight: 800; margin: 0; font-size: 13pt; letter-spacing: 0.5px; text-transform: uppercase; color: #0f172a;">
                        LEMBAR KERJA HITUNG FISIK GUDANG (COUNT SHEET)
                    </h3>
                    <div style="font-size: 8.5pt; font-weight: 600; color: #475569;">
                        NATURAL GYPSUM & PLAFON PVC BY PANDAKONG
                    </div>
                </div>
                <div style="text-align: right;">
                    <span style="display: inline-block; padding: 2px 7px; border: 1.5px solid #0f172a; font-weight: 800; font-size: 8pt; text-transform: uppercase; border-radius: 4px; background-color: {{ $countSheetMode === 'blind' ? '#f8fafc' : '#e0f2fe' }};">
                        {{ $countSheetMode === 'blind' ? 'BLIND COUNT (HITUNG BUTA)' : 'GUIDED COUNT (DENGAN STOK SISTEM)' }}
                    </span>
                    <div style="font-size: 8pt; color: #334155; margin-top: 2px;">
                        Tanggal: <strong>{{ Carbon\Carbon::parse($tanggal)->format('d F Y') }}</strong>
                    </div>
                </div>
            </div>
            <div style="display: flex; justify-content: space-between; font-size: 8pt; margin-top: 6px; padding-top: 4px; border-top: 1px dashed #cbd5e1;">
                <div><strong>Lokasi Gudang:</strong> {{ $gudangs->firstWhere('id', $gudang_id)?->nama_gudang ?? '-' }}</div>
                <div><strong>Petugas Lapangan:</strong> .....................................................................</div>
                <div><strong>Total Item:</strong> {{ count($items) }} Produk</div>
            </div>
        </div>

        <table class="count-sheet-table">
            <thead>
                <tr>
                    <th style="width: 3%; text-align: center;">NO</th>
                    <th style="width: 12%;">KODE BARANG</th>
                    <th style="width: 33%;">NAMA PRODUK & SPESIFIKASI</th>
                    <th style="width: 14%;">KEMASAN PABRIK</th>
                    <th style="width: 7%; text-align: center;">SATUAN</th>
                    @if($countSheetMode === 'guided')
                        <th style="width: 9%; text-align: center;">STOK SISTEM</th>
                    @endif
                    <th style="width: 10%; text-align: center;">JML DUS / IKAT</th>
                    <th style="width: 9%; text-align: center;">ECERAN</th>
                    <th style="width: 11%; text-align: center;">TOTAL FISIK</th>
                    <th style="width: 11%;">CATATAN KONDISI</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $prevPrintMotif = null;
                @endphp
                @forelse($items as $idx => $it)
                    @php
                        $isPvc = str_contains(strtolower($it['satuan'] ?? ''), 'meter') && !empty($it['panjang_meter']) && !empty($it['isi_per_kemasan']);
                        $firstWordS = strtolower(strtok($it['satuan'] ?? '', " (/"));
                        $firstWordK = strtolower(strtok($it['kemasan'] ?? '', " (/"));
                        $isSameUnitK = ($firstWordK !== '' && (
                            $firstWordS === $firstWordK
                            || (str_contains(strtolower($it['satuan'] ?? ''), 'dus') && str_contains(strtolower($it['kemasan'] ?? ''), 'dus'))
                        ));
                        $isiVal = (float)($it['isi_per_kemasan'] ?? 0);
                        $pjgVal = (float)($it['panjang_meter'] ?? 0);
                        $curMotifKey = $it['motif_key'] ?? null;
                        $showPrintMotifHeader = !empty($it['has_motif_pattern']) && $curMotifKey !== $prevPrintMotif;
                        $prevPrintMotif = $curMotifKey;
                    @endphp
                    @if($showPrintMotifHeader)
                        <tr style="background-color: #e2e8f0;">
                            <td colspan="{{ $countSheetMode === 'guided' ? 10 : 9 }}" style="font-weight: 800; font-size: 8.5pt; color: #0f172a; padding: 4px 8px;">
                                SERI MOTIF: {{ strtoupper($it['motif_label'] ?? $it['nama_produk']) }}
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                        <td style="font-family: monospace; font-weight: 700;">{{ $it['kode_produk'] ?? '-' }}</td>
                        <td>
                            <div style="font-weight: 600;">{{ $it['nama_produk'] }}</div>
                            <div style="font-size: 7pt; color: #475569;">{{ $it['kategori'] ?? '' }} &bull; {{ $it['merek'] ?? '' }}</div>
                        </td>
                        <td>
                            @if(!empty($it['kemasan']) || !empty($it['isi_per_kemasan']))
                                <strong>{{ $it['kemasan'] ?? 'Kemasan' }}</strong>
                                @if($isPvc)
                                    <span style="font-size: 7.5pt; color: #1e3a8a;">({{ $isiVal }} Lbr @ {{ $pjgVal }}m = {{ $isiVal * $pjgVal }}m)</span>
                                @elseif($isSameUnitK)
                                    <span style="font-size: 7.5pt; color: #1e3a8a;">(isi {{ number_format($isiVal, 0, ',', '.') }} pcs)</span>
                                @elseif(!empty($it['isi_per_kemasan']))
                                    <span style="font-size: 7.5pt; color: #1e3a8a;">(isi {{ number_format($isiVal, 0, ',', '.') }})</span>
                                @endif
                                @if(!$isPvc && !empty($it['panjang_meter']))
                                    <span style="font-size: 7.5pt;">@ {{ $pjgVal }}m</span>
                                @endif
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td style="text-align: center;">{{ $it['satuan'] }}</td>
                        @if($countSheetMode === 'guided')
                            <td style="text-align: center; font-weight: bold; background-color: #f8fafc;">
                                {{ number_format((float)($it['stok_sistem'] ?? 0), 0, ',', '.') }}
                            </td>
                        @endif
                        <td class="count-sheet-write-box">&nbsp;</td>
                        <td class="count-sheet-write-box">&nbsp;</td>
                        <td class="count-sheet-write-box">&nbsp;</td>
                        <td class="count-sheet-write-box">&nbsp;</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $countSheetMode === 'guided' ? 10 : 9 }}" style="text-align: center; padding: 15px; color: #64748b;">
                            Belum ada produk yang dimuat ke dalam lembar hitung.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Signature Block -->
        <div class="count-sheet-signature">
            <div style="display: flex; justify-content: space-between; text-align: center; font-size: 8pt;">
                <div style="width: 30%;">
                    <div>Staf Pemeriksa Lapangan,</div>
                    <div style="height: 38px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">................................................</div>
                    <div style="font-size: 7pt; color: #64748b;">Tgl: .......................................</div>
                </div>
                <div style="width: 30%;">
                    <div>Petugas Input Sistem (Operator),</div>
                    <div style="height: 38px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">{{ auth()->user()->name ?? 'Operator' }}</div>
                    <div style="font-size: 7pt; color: #64748b;">Tgl: {{ Carbon\Carbon::parse($tanggal)->format('d/m/Y') }}</div>
                </div>
                <div style="width: 30%;">
                    <div>Kepala Gudang / Owner,</div>
                    <div style="height: 38px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;">................................................</div>
                    <div style="font-size: 7pt; color: #64748b;">Tgl: .......................................</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Screen-Only Application UI -->
    <div class="no-print">
        @php
            $dockGudang = $gudangs->firstWhere('id', $gudang_id);
        @endphp

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-start align-items-sm-center mb-3 flex-wrap gap-2">
            <div>
                <div class="d-flex align-items-center gap-2 mb-0">
                    <a href="{{ route('inventory.stock-opname.index') }}" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Kembali ke Daftar Stok Opname">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <h4 class="mb-0 fw-bold text-dark">Mulai Stok Opname</h4>
                </div>
                <p class="text-muted mb-0 small mt-1">Hitung fisik inventaris gudang dan lakukan penyesuaian otomatis ke mutasi sistem.</p>
            </div>

            <div class="d-flex gap-2 align-items-center flex-wrap">
                @if(count($items) > 0)
                    <button type="button" wire:click="openPrintCountSheetModal" class="btn btn-outline-secondary btn-sm shadow-sm">
                        <i class="bi bi-printer me-1"></i> Cetak Lembar Hitung
                    </button>
                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-success btn-sm shadow-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-file-earmark-excel me-1"></i> Excel
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li>
                                <button type="button" wire:click="exportTemplate" class="dropdown-item small">
                                    <i class="bi bi-download text-success me-2"></i>Download Template Excel
                                </button>
                            </li>
                            <li>
                                <button type="button" wire:click="openImportExcelModal" class="dropdown-item small">
                                    <i class="bi bi-cloud-arrow-up text-primary me-2"></i>Import Hasil Excel (.xlsx)
                                </button>
                            </li>
                        </ul>
                    </div>
                @endif
            </div>
        </div>

        @if(session()->has('info'))
            <div class="alert alert-info alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-info-circle me-2"></i>{{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session()->has('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session()->has('warning'))
            <div class="alert alert-warning alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session()->has('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 small" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Kartu 1: Informasi Dokumen & Strip Ringkasan Mini (1 Kolom Ringkas) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold mb-1">
                            <i class="bi bi-building text-primary me-1"></i>Lokasi Gudang <span class="text-danger">*</span>
                        </label>
                        <select wire:model.live="gudang_id" class="form-select form-select-sm @error('gudang_id') is-invalid @enderror">
                            <option value="">-- Pilih Gudang --</option>
                            @foreach($gudangs as $g)
                                <option value="{{ $g->id }}">{{ $g->nama_gudang }}</option>
                            @endforeach
                        </select>
                        @error('gudang_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-3">
                        <label class="form-label small fw-semibold mb-1">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                        <input type="date" wire:model="tanggal" class="form-control form-control-sm @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-semibold mb-1">Catatan / Keterangan Opname</label>
                        <input type="text" wire:model="catatan" class="form-control form-control-sm" placeholder="Contoh: Audit fisik berkala bulanan / kuartal (opsional)...">
                    </div>
                </div>

                <!-- Compact Live Summary Strip -->
                <div class="row g-2 mt-2 pt-2 border-top">
                    <div class="col-6 col-sm-3">
                        <div class="bg-light rounded-2 px-3 py-2 border d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Total Item</span>
                            <strong class="text-dark font-monospace">{{ count($items) }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="bg-light rounded-2 px-3 py-2 border d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Cocok</span>
                            <strong class="text-success font-monospace">{{ $this->countMatchedItems }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="bg-light rounded-2 px-3 py-2 border d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Lebih (+)</span>
                            <strong class="text-primary font-monospace">+{{ number_format($this->totalSelisihPlus, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="bg-light rounded-2 px-3 py-2 border d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Kurang (-)</span>
                            <strong class="text-danger font-monospace">{{ number_format($this->totalSelisihMinus, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu 2: Rincian Hitung Fisik (Full-Width 100% Lega) -->
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-3 border-bottom">
                <!-- Baris 1: Judul & Muat Semua -->
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="mb-0 fw-bold text-dark">
                            <i class="bi bi-boxes text-primary me-1"></i>Rincian Hitung Fisik
                        </h6>
                        <span class="badge bg-primary-subtle text-primary rounded-pill">{{ count($items) }} Produk</span>
                    </div>

                    @if($gudang_id)
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button
                                type="button"
                                wire:click="loadAllProductsFromWarehouse"
                                wire:loading.attr="disabled"
                                class="btn btn-outline-secondary btn-sm py-1"
                                title="Muat seluruh produk aktif dari katalog ke tabel opname"
                            >
                                <i class="bi bi-box-arrow-in-down me-1"></i>Muat Semua ({{ number_format($totalCatalogCount, 0, ',', '.') }})
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Baris 2: 1 Quick Search Bar + Tombol Muat Cepat & Buka Katalog -->
                <div class="d-flex gap-2 flex-wrap flex-md-nowrap">
                    <div class="position-relative flex-grow-1">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light text-primary border-end-0">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text"
                                   wire:model.live.debounce.250ms="quickSearchQuery"
                                   class="form-control border-start-0"
                                   placeholder="{{ $gudang_id ? 'Cari nama atau kode SKU produk untuk tambah cepat ke opname...' : 'Pilih Lokasi Gudang terlebih dahulu...' }}"
                                   @disabled(!$gudang_id)>
                            @if(filled($quickSearchQuery))
                                <button type="button" wire:click="$set('quickSearchQuery', '')" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            @endif
                        </div>

                        @if(filled($quickSearchQuery))
                            <div class="position-absolute w-100 bg-white border border-primary rounded-3 shadow-lg mt-1 p-1" style="z-index: 1040; max-height: 290px; overflow-y: auto;">
                                @forelse($this->quickSearchResults as $p)
                                    <div wire:click="addQuickProduct({{ $p->id }})"
                                         class="d-flex justify-content-between align-items-center p-2 rounded-2"
                                         style="cursor: pointer;"
                                         onmouseover="this.style.backgroundColor='#f1f5f9'"
                                         onmouseout="this.style.backgroundColor='transparent'">
                                        <div class="d-flex align-items-center gap-2 min-w-0">
                                            @if ($p->foto_url)
                                                <img src="{{ $p->foto_url }}" alt="{{ $p->nama }}" class="rounded border object-fit-cover flex-shrink-0" style="width: 34px; height: 34px;" loading="lazy">
                                            @else
                                                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 34px; height: 34px;">
                                                    <i class="bi bi-image" style="font-size: 0.85rem;"></i>
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-semibold text-dark text-truncate" style="font-size: 0.88rem;">{{ $p->nama }}</div>
                                                <small class="text-muted font-monospace">{{ $p->kode_katalog ?? '-' }} &bull; {{ $p->kategori->nama_kategori ?? '-' }}@if($p->kemasan) &bull; {{ $p->kemasan }}@endif</small>
                                            </div>
                                        </div>
                                        <div class="flex-shrink-0 ms-2 d-flex align-items-center gap-1">
                                            @if ($p->panjang_meter)
                                                <button
                                                    type="button"
                                                    wire:click.stop="addMotifVariants({{ $p->id }})"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2"
                                                    style="font-size: 0.72rem;"
                                                    title="Muat semua ukuran panjang motif ini sekaligus"
                                                >
                                                    <i class="bi bi-rulers me-1"></i>+ Semua Panjang
                                                </button>
                                            @endif
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <i class="bi bi-plus-lg me-1"></i>Tambah
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="p-3 text-center text-muted small">
                                        Tidak ada produk yang cocok dengan "<strong>{{ $quickSearchQuery }}</strong>".
                                    </div>
                                @endforelse
                            </div>
                        @endif
                    </div>

                    <div class="d-flex gap-2 flex-shrink-0">
                        <button type="button" wire:click="openBulkLoadModal" class="btn btn-outline-primary btn-sm px-3 fw-semibold" @disabled(!$gudang_id)>
                            <i class="bi bi-funnel-fill me-1"></i>Muat Cepat
                        </button>
                        <button type="button" wire:click="openCatalogModal" class="btn btn-primary btn-sm px-3 fw-semibold" @disabled(!$gudang_id)>
                            <i class="bi bi-grid-3x3-gap-fill me-1"></i>Buka Katalog
                        </button>
                    </div>
                </div>

                <!-- Baris 3: Filter Tabs + Cari Dalam Tabel + Dropdown Aksi Massal -->
                @if(count($items) > 0)
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 border-top mt-3">
                        <div class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
                            <!-- Filter Tabs -->
                            <div class="btn-group btn-group-sm flex-shrink-0" role="group">
                                <button type="button"
                                        wire:click="$set('tableFilter', 'all')"
                                        class="btn {{ $tableFilter === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    Semua ({{ count($items) }})
                                </button>
                                @if ($this->countUnfilledItems > 0)
                                    <button type="button"
                                            wire:click="$set('tableFilter', 'unfilled')"
                                            class="btn {{ $tableFilter === 'unfilled' ? 'btn-warning' : 'btn-outline-warning' }}">
                                        Belum Diisi ({{ $this->countUnfilledItems }})
                                    </button>
                                @endif
                                @if (! $isBlindMode)
                                    <button type="button"
                                            wire:click="$set('tableFilter', 'diff')"
                                            class="btn {{ $tableFilter === 'diff' ? 'btn-danger' : 'btn-outline-danger' }}">
                                        Selisih ({{ $this->countDiffItems }})
                                    </button>
                                    <button type="button"
                                            wire:click="$set('tableFilter', 'match')"
                                            class="btn {{ $tableFilter === 'match' ? 'btn-success' : 'btn-outline-success' }}">
                                        Cocok ({{ $this->countMatchedItems }})
                                    </button>
                                @endif
                            </div>

                            <!-- Cari di Dalam Tabel Opname -->
                            <div class="input-group input-group-sm flex-grow-1" style="max-width: 260px;">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-funnel"></i></span>
                                <input type="text"
                                       wire:model.live.debounce.200ms="tableSearch"
                                       class="form-control border-start-0"
                                       placeholder="Filter barang di daftar ini...">
                                @if(filled($tableSearch))
                                    <button type="button" wire:click="$set('tableSearch', '')" class="btn btn-outline-secondary" title="Bersihkan filter">
                                        <i class="bi bi-x"></i>
                                    </button>
                                @endif
                            </div>

                            <select wire:model.live="tablePerPage" class="form-select form-select-sm flex-shrink-0" style="width: auto;" title="Jumlah baris per halaman">
                                <option value="25">25 / hal</option>
                                <option value="50">50 / hal</option>
                                <option value="100">100 / hal</option>
                                <option value="0">Semua</option>
                            </select>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-shrink-0">
                            <button
                                type="button"
                                wire:click="toggleBlindMode"
                                class="btn btn-sm {{ $isBlindMode ? 'btn-dark' : 'btn-outline-dark' }}"
                                title="Sembunyikan stok sistem agar petugas menghitung fisik secara nyata"
                            >
                                <i class="bi {{ $isBlindMode ? 'bi-eye-slash-fill text-warning' : 'bi-eye-slash' }} me-1"></i>
                                {{ $isBlindMode ? 'Hitung Buta: ON' : 'Hitung Buta' }}
                            </button>

                            <!-- Safe Dropdown Aksi Massal -->
                            <div class="dropdown">
                                <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-lightning-charge me-1"></i>Aksi Massal
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    @if (! $isBlindMode)
                                        <li>
                                            <button type="button" wire:click="setAllMatched" class="dropdown-item small">
                                                <i class="bi bi-check2-all text-success me-2"></i>Samakan Semua Fisik = Sistem
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                    @endif
                                    <li>
                                        <button type="button" wire:click="clearAllPhysicalStock" class="dropdown-item small text-warning-emphasis">
                                            <i class="bi bi-eraser text-warning me-2"></i>Nolkan Semua Stok Fisik
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" wire:click="clearAllItems" class="dropdown-item small text-danger" onclick="return confirm('Kosongkan semua produk dari daftar opname?') || event.stopImmediatePropagation()">
                                            <i class="bi bi-trash me-2"></i>Kosongkan Daftar Opname
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="card-body p-0">
                @error('items') <div class="alert alert-danger m-3 py-2 small">{{ $message }}</div> @enderror

                <div class="table-responsive">
                    <table class="table table-hover table-mobile-cards align-middle mb-0">
                        <thead class="table-light text-secondary small text-uppercase">
                            <tr>
                                <th class="ps-3 py-3 text-center" style="width: 44px;">#</th>
                                <th class="py-3" style="min-width: 260px;">Produk &amp; Kemasan</th>
                                @if (! $isBlindMode)
                                    <th class="py-3 text-center" style="width: 135px;">Stok Sistem</th>
                                @endif
                                <th class="py-3 text-center" style="min-width: 240px;">Stok Fisik</th>
                                @if (! $isBlindMode)
                                    <th class="py-3 text-center" style="width: 120px;">Selisih</th>
                                @endif
                                <th class="py-3" style="min-width: 185px;">Catatan Item</th>
                                <th class="pe-3 py-3 text-center" style="width: 60px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @forelse($this->paginatedItems as $entryNo => $entry)
                                @php
                                    $index = $entry['index'];
                                    $item = $entry['item'];
                                    $isFilled = ! empty($entry['is_filled']);
                                    $selisih = $isFilled ? ((float) $item['stok_fisik'] - (float) $item['stok_sistem']) : 0.0;
                                    $showMotifHeader = ! empty($entry['show_motif_header']);
                                    $motifNetDiff = (float) ($entry['motif_net_diff'] ?? 0);
                                    $colSpanCount = $isBlindMode ? 5 : 7;
                                    $displayRowNum = (($tablePerPage > 0 ? ($tablePage - 1) * $tablePerPage : 0) + $entryNo + 1);
                                @endphp
                                @if ($showMotifHeader)
                                    <tr wire:key="so-motif-{{ md5((string) ($item['motif_key'] ?? $index)) }}" class="table-light border-top border-2">
                                        <td colspan="{{ $colSpanCount }}" class="py-2 px-3">
                                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-rulers text-primary"></i>
                                                    <span class="fw-bold text-dark small">Motif: {{ $item['motif_label'] ?? $item['nama_produk'] }}</span>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                                        {{ $entry['motif_group_count'] ?? 1 }} Ukuran Panjang
                                                    </span>
                                                </div>
                                                @if (! $isBlindMode)
                                                    <div class="small">
                                                        <span class="text-muted me-1">Selisih Bersih Motif:</span>
                                                        @if ($motifNetDiff == 0.0)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle font-monospace">Klop (0)</span>
                                                        @elseif ($motifNetDiff > 0)
                                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle font-monospace">+{{ number_format($motifNetDiff, 2, ',', '.') }} {{ $item['satuan'] }}</span>
                                                        @else
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle font-monospace">{{ number_format($motifNetDiff, 2, ',', '.') }} {{ $item['satuan'] }}</span>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                                <tr wire:key="so-item-{{ $item['produk_id'] }}" class="{{ ! $isBlindMode && $isFilled && $selisih != 0 ? 'table-warning bg-opacity-10' : '' }}">
                                    <td class="ps-3 text-center text-muted fw-semibold d-none d-md-table-cell">{{ $displayRowNum }}</td>

                                    <!-- Produk & Kemasan -->
                                    <td data-label="Produk & Kemasan">
                                        <div class="d-flex align-items-center gap-2">
                                            @if (!empty($item['foto_url']))
                                                <img src="{{ $item['foto_url'] }}" alt="{{ $item['nama_produk'] }}"
                                                     class="rounded-2 border object-fit-cover flex-shrink-0"
                                                     style="width: 40px; height: 40px; cursor: zoom-in;"
                                                     loading="lazy"
                                                     @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($item['foto_url']) }}, nama: {{ \Illuminate\Support\Js::from($item['nama_produk']) }}, kode: {{ \Illuminate\Support\Js::from($item['kode_produk'] ?? '-') }}, kategori: {{ \Illuminate\Support\Js::from($item['kategori'] ?? '-') }}, satuan: {{ \Illuminate\Support\Js::from($item['satuan'] ?? '') }} })"
                                                     title="Klik untuk perbesar foto">
                                            @else
                                                <div class="bg-light rounded-2 border d-flex align-items-center justify-content-center text-muted flex-shrink-0" style="width: 40px; height: 40px;">
                                                    <i class="bi bi-image"></i>
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark lh-sm">{{ $item['nama_produk'] }}</div>
                                                <div class="small text-muted mt-1" style="font-size: 0.74rem;">
                                                    <span class="font-monospace text-dark">{{ $item['kode_produk'] }}</span>
                                                    &bull; <span class="text-primary fw-medium">{{ $item['satuan'] }}</span>
                                                </div>
                                                @if(!empty($item['kemasan']) || !empty($item['isi_per_kemasan']))
                                                    @php
                                                        $isPvcBadge = str_contains(strtolower($item['satuan'] ?? ''), 'meter') && !empty($item['panjang_meter']) && !empty($item['isi_per_kemasan']);
                                                        $firstWordSat = strtolower(strtok($item['satuan'] ?? '', " (/"));
                                                        $firstWordKem = strtolower(strtok($item['kemasan'] ?? '', " (/"));
                                                        $isSameUnitKem = ($firstWordKem !== '' && (
                                                            $firstWordSat === $firstWordKem
                                                            || (str_contains(strtolower($item['satuan'] ?? ''), 'dus') && str_contains(strtolower($item['kemasan'] ?? ''), 'dus'))
                                                        ));
                                                        $isiVal = (float) ($item['isi_per_kemasan'] ?? 0);
                                                        $pjgVal = (float) ($item['panjang_meter'] ?? 0);
                                                    @endphp
                                                    <div class="badge bg-light text-primary border border-primary-subtle mt-1" style="font-size: 0.69rem;">
                                                        <i class="bi bi-box-seam me-1"></i>{{ $item['kemasan'] ?? 'Kemasan' }}
                                                        @if($isPvcBadge)
                                                            ({{ $isiVal }} Lbr @ {{ $pjgVal }}m = {{ $isiVal * $pjgVal }}m)
                                                        @elseif($isSameUnitKem)
                                                            (isi {{ number_format($isiVal, 0, ',', '.') }} pcs)
                                                        @elseif(!empty($item['isi_per_kemasan']))
                                                            (isi {{ number_format($isiVal, 0, ',', '.') }} {{ $item['satuan'] }})
                                                        @endif
                                                        @if(!$isPvcBadge && !empty($item['panjang_meter']))
                                                            @ {{ $pjgVal }}m
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    @if (! $isBlindMode)
                                        <!-- Stok Sistem -->
                                        <td class="text-center" data-label="Stok Sistem">
                                            <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                                {{ number_format((float) $item['stok_sistem'], 0, ',', '.') }} {{ $item['satuan'] }}
                                            </span>
                                        </td>
                                    @endif

                                    <!-- Stok Fisik + Input Cepat Inline Dus/Lembar -->
                                    <td class="text-center" data-label="Stok Fisik">
                                        @php
                                            $inlineIsPvc = str_contains(strtolower($item['satuan'] ?? ''), 'meter') && !empty($item['panjang_meter']) && !empty($item['isi_per_kemasan']);
                                            $inlineIsi = (float) ($item['isi_per_kemasan'] ?? 0);
                                            $inlinePjg = (float) ($item['panjang_meter'] ?? 1);
                                            $inlineKemasan = $item['kemasan'] ?: 'Dus';
                                        @endphp
                                        <div class="input-group input-group-sm">
                                            <input type="number"
                                                   min="0"
                                                   step="0.01"
                                                   wire:model.live.debounce.300ms="items.{{ $index }}.stok_fisik"
                                                   placeholder="{{ $isBlindMode ? 'Isi hitungan...' : '' }}"
                                                   class="form-control text-center fw-bold @error('items.'.$index.'.stok_fisik') is-invalid @enderror">
                                            <button type="button"
                                                    wire:click="openPackagingCalculator({{ $index }})"
                                                    class="btn btn-outline-primary"
                                                    title="Kalkulator Kemasan (Dus / Roll / Lembar)">
                                                <i class="bi bi-calculator"></i>
                                            </button>
                                            @if (! $isBlindMode)
                                                <button type="button"
                                                        wire:click="$set('items.{{ $index }}.stok_fisik', {{ (float) $item['stok_sistem'] }})"
                                                        class="btn btn-outline-secondary"
                                                        title="Samakan dengan stok sistem">
                                                    =
                                                </button>
                                            @endif
                                        </div>
                                        @if ($inlineIsPvc && $inlineIsi > 0 && $inlinePjg > 0)
                                            <div
                                                class="d-flex align-items-center justify-content-center gap-1 mt-1"
                                                x-data="{
                                                    dus: '',
                                                    lbr: '',
                                                    isi: {{ $inlineIsi }},
                                                    pjg: {{ $inlinePjg }},
                                                    recalc() {
                                                        const d = parseFloat(this.dus || 0);
                                                        const l = parseFloat(this.lbr || 0);
                                                        if (this.dus === '' && this.lbr === '') return;
                                                        const total = Math.round((((isNaN(d) ? 0 : d) * this.isi) + (isNaN(l) ? 0 : l)) * this.pjg * 100) / 100;
                                                        $wire.set('items.{{ $index }}.stok_fisik', total);
                                                    }
                                                }"
                                            >
                                                <input type="number" min="0" step="1" x-model="dus" @input.debounce.250ms="recalc()" class="form-control form-control-sm text-center px-1" style="width: 56px; font-size: 0.72rem;" placeholder="0" title="Jumlah {{ $inlineKemasan }} utuh">
                                                <span class="text-muted" style="font-size: 0.7rem;">{{ $inlineKemasan }} +</span>
                                                <input type="number" min="0" step="1" x-model="lbr" @input.debounce.250ms="recalc()" class="form-control form-control-sm text-center px-1" style="width: 56px; font-size: 0.72rem;" placeholder="0" title="Jumlah lembar eceran">
                                                <span class="text-muted" style="font-size: 0.7rem;">Lbr</span>
                                            </div>
                                        @endif
                                        @error('items.'.$index.'.stok_fisik') <div class="invalid-feedback d-block small">{{ $message }}</div> @enderror
                                    </td>

                                    @if (! $isBlindMode)
                                        <!-- Selisih -->
                                        <td class="text-center" data-label="Selisih">
                                            @if (! $isFilled)
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Belum Diisi</span>
                                            @elseif($selisih > 0)
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 font-monospace">
                                                    +{{ number_format($selisih, 0, ',', '.') }}
                                                </span>
                                            @elseif($selisih < 0)
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 font-monospace">
                                                    {{ number_format($selisih, 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="badge bg-light text-muted border px-2 py-1">
                                                    0 (Cocok)
                                                </span>
                                            @endif
                                        </td>
                                    @endif

                                    <!-- Catatan Item (Kolom Tersendiri) -->
                                    <td data-label="Catatan Item">
                                        <input type="text"
                                               wire:model="items.{{ $index }}.catatan"
                                               class="form-control form-control-sm"
                                               placeholder="Catatan (opsional)...">
                                    </td>

                                    <!-- Aksi -->
                                    <td class="pe-3 text-center">
                                        <button type="button"
                                                wire:click="removeProduct({{ $index }})"
                                                class="btn btn-outline-danger btn-sm py-1 px-2"
                                                title="Hapus dari daftar">
                                            <i class="bi bi-trash"></i> <span class="d-md-none ms-1">Hapus</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="bi bi-clipboard-check display-6 d-block mb-2 text-secondary opacity-50"></i>
                                        @if(!$gudang_id)
                                            <div class="fw-semibold text-dark">Pilih Lokasi Gudang terlebih dahulu</div>
                                            <small class="d-block mt-1">Tentukan gudang audit di atas untuk mulai memasukkan produk.</small>
                                        @elseif(count($items) === 0)
                                            <div class="fw-semibold text-dark">Belum ada produk yang ditambahkan</div>
                                            <small class="d-block mt-1">Gunakan pencarian cepat di atas, klik <strong>Muat Cepat</strong>, atau pilih dari <strong>Buka Katalog</strong>.</small>
                                        @else
                                            <div class="fw-semibold text-dark">Tidak ada produk yang cocok dengan filter</div>
                                            <small class="d-block mt-1">Coba ubah tab status atau bersihkan kata kunci pencarian tabel.</small>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($this->tableTotalPages > 1)
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-2 bg-light border-top">
                        <div class="small text-muted">
                            Halaman <strong>{{ $tablePage }}</strong> dari <strong>{{ $this->tableTotalPages }}</strong>
                            ({{ number_format(count($this->filteredItems), 0, ',', '.') }} item tampil)
                        </div>
                        <div class="btn-group btn-group-sm">
                            <button type="button" wire:click="setTablePage({{ $tablePage - 1 }})" class="btn btn-outline-secondary bg-white" @disabled($tablePage <= 1)>
                                <i class="bi bi-chevron-left me-1"></i>Sebelumnya
                            </button>
                            <button type="button" wire:click="setTablePage({{ $tablePage + 1 }})" class="btn btn-outline-secondary bg-white" @disabled($tablePage >= $this->tableTotalPages)>
                                Berikutnya<i class="bi bi-chevron-right ms-1"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Bottom Submit & Summary Bar -->
            <div id="so-submit-section" class="card-footer bg-light p-3 border-top">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3 gap-md-4 flex-wrap">
                        <div>
                            <span class="text-muted small d-block">Total Diaudit</span>
                            <strong class="text-dark">{{ count($items) }} Produk</strong>
                        </div>
                        @if (! $isBlindMode)
                            <div class="vr d-none d-sm-block"></div>
                            <div>
                                <span class="text-muted small d-block">Item Berselisih</span>
                                <strong class="{{ $this->countDiffItems > 0 ? 'text-danger' : 'text-success' }}">{{ $this->countDiffItems }} Produk</strong>
                            </div>
                            <div class="vr d-none d-sm-block"></div>
                            <div>
                                <span class="text-muted small d-block">Net Selisih</span>
                                <strong class="font-monospace {{ $this->totalSelisihNet > 0 ? 'text-primary' : ($this->totalSelisihNet < 0 ? 'text-danger' : 'text-dark') }}">
                                    {{ ($this->totalSelisihNet > 0 ? '+' : '') . number_format($this->totalSelisihNet, 0, ',', '.') }}
                                </strong>
                            </div>
                        @else
                            <div class="vr d-none d-sm-block"></div>
                            <div>
                                <span class="text-muted small d-block">Mode Audit</span>
                                <strong class="text-dark">Hitung Buta (Blind Count)</strong>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex gap-2 flex-wrap ms-auto">
                        <a href="{{ route('inventory.stock-opname.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                            Batal
                        </a>
                        <button type="button"
                                wire:click="saveDraft"
                                class="btn btn-outline-primary btn-sm px-3 fw-semibold"
                                wire:loading.attr="disabled"
                                @if(empty($items)) disabled @endif>
                            <i class="bi bi-save me-1"></i> Simpan Draft
                        </button>
                        <button type="button"
                                wire:click="promptConfirmation"
                                class="btn btn-success btn-sm px-4 py-2 fw-semibold shadow-sm"
                                wire:loading.attr="disabled"
                                @if(empty($items)) disabled @endif>
                            <i class="bi bi-check2-circle me-1"></i> Selesaikan Stok Opname
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Stock Opname Summary Dock (Auto-hides when scrolled into Bottom Submit Bar) -->
        @if (count($items) > 0)
            <div
                x-data="{
                    atBottom: false,
                    init() {
                        try {
                            const target = document.getElementById('so-submit-section');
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
                        <div class="rounded-2 bg-primary text-white d-none d-sm-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                            <i class="bi bi-clipboard-check-fill"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="fw-bold small text-nowrap">{{ count($items) }} Produk</span>
                                @if ($this->countDiffItems > 0)
                                    <span class="badge bg-warning text-dark" style="font-size: 0.68rem;">
                                        {{ $this->countDiffItems }} Selisih (Net: {{ ($this->totalSelisihNet > 0 ? '+' : '') . number_format($this->totalSelisihNet, 0, ',', '.') }})
                                    </span>
                                @else
                                    <span class="badge bg-success text-white" style="font-size: 0.68rem;">Semua Cocok</span>
                                @endif
                            </div>
                            <div class="text-white-50 text-truncate d-none d-md-block" style="max-width: 240px; font-size: 0.74rem;">
                                {{ $dockGudang?->nama_gudang ?? 'Belum pilih gudang' }}
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                        <button
                            type="button"
                            wire:click="openCatalogModal"
                            class="btn btn-outline-light btn-sm fw-semibold px-3 text-nowrap d-none d-md-inline-flex align-items-center"
                            style="height: 38px; font-size: 0.84rem;"
                        >
                            <i class="bi bi-grid-3x3-gap-fill me-2"></i>Katalog
                        </button>
                        <button
                            type="button"
                            wire:click="saveDraft"
                            wire:loading.attr="disabled"
                            class="btn btn-outline-info btn-sm fw-semibold px-3 text-nowrap d-none d-sm-inline-flex align-items-center"
                            style="height: 38px; font-size: 0.84rem;"
                        >
                            <i class="bi bi-save me-1"></i>Draft
                        </button>
                        <button
                            type="button"
                            wire:click="promptConfirmation"
                            wire:loading.attr="disabled"
                            class="btn btn-success btn-sm fw-bold px-3 shadow-sm text-nowrap d-inline-flex align-items-center"
                            style="height: 38px; font-size: 0.86rem;"
                        >
                            <i class="bi bi-check2-circle me-2"></i>Selesaikan Opname
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Poin 1: Modal Kalkulator Kemasan Cerdas (Smart Packaging Helper) -->
    @if($isPackagingCalcOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1070;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-calculator me-1"></i> Kalkulator Kemasan Fisik Lapangan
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
                                        <span><strong>Total Stok Fisik:</strong></span>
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
                                    <i class="bi bi-info-circle me-1"></i> Rincian Konversi Lapangan ke Satuan Sistem:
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
                                        <span><strong>Total Stok Fisik:</strong></span>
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
                            <button type="button" wire:click="closePackagingCalculator" class="btn btn-outline-secondary">
                                Batal
                            </button>
                            <button type="button" wire:click="applyPackagingCalculation" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Terapkan ke Stok Fisik
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Poin 2: Modal Smart Bulk Load (Filter Kategori & Stok Aktif) -->
    @if($isBulkLoadModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-white py-3 border-0">
                        <h6 class="modal-title fw-bold text-dark">
                            <i class="bi bi-funnel-fill text-primary me-1"></i> Muat Cepat Barang Opname
                        </h6>
                        <button type="button" wire:click="closeBulkLoadModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 pt-0">
                        <p class="text-muted small mb-3">
                            Pilih kriteria produk yang ingin dimuat ke dalam tabel opname gudang <strong>{{ $gudangs->firstWhere('id', $gudang_id)?->nama_gudang }}</strong>.
                        </p>

                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Berdasarkan Kategori</label>
                                <select wire:model="bulkLoadKategoriId" class="form-select form-select-sm">
                                    <option value="">Semua Kategori</option>
                                    @foreach($rootKategoris as $root)
                                        @if ($root->children->isNotEmpty())
                                            <optgroup label="📁 {{ $root->nama_kategori }}">
                                                <option value="{{ $root->id }}">&bull; Semua {{ $root->nama_kategori }}</option>
                                                @foreach($root->children as $child)
                                                    <option value="{{ $child->id }}">&nbsp;&nbsp;&nbsp;↳ {{ $child->nama_kategori }}</option>
                                                @endforeach
                                            </optgroup>
                                        @else
                                            <option value="{{ $root->id }}">📁 {{ $root->nama_kategori }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Berdasarkan Merek</label>
                                <select wire:model="bulkLoadMerekId" class="form-select form-select-sm">
                                    <option value="">Semua Merek</option>
                                    @foreach($mereks as $m)
                                        <option value="{{ $m->id }}">{{ $m->nama_merek }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Filter Cycle Count (Audit Berkala)</label>
                            <select wire:model="bulkLoadCycleFilter" class="form-select form-select-sm">
                                <option value="all">Semua Produk (Tanpa Batas Waktu)</option>
                                <option value="stale_30">Belum Pernah Diopname / &gt; 30 Hari Tidak Diopname</option>
                            </select>
                        </div>

                        <div class="mb-3 form-check">
                            <input type="checkbox" wire:model="bulkLoadOnlyWithStock" class="form-check-input" id="onlyWithStockCheck">
                            <label class="form-check-label small fw-semibold text-dark" for="onlyWithStockCheck">
                                Hanya muat produk yang memiliki saldo stok di gudang ini (Stok > 0)
                            </label>
                            <div class="form-text text-muted small">Membantu mempercepat audit berkala dengan menyembunyikan barang bersaldo 0.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold d-block">Metode Pemuatan ke Tabel</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" wire:model="bulkLoadMode" id="modeReplace" value="replace">
                                <label class="form-check-label small" for="modeReplace">Gantikan daftar saat ini (Kosongkan lalu isi baru)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" wire:model="bulkLoadMode" id="modeAppend" value="append">
                                <label class="form-check-label small" for="modeAppend">Tambahkan ke daftar yang sudah ada</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="closeBulkLoadModal" class="btn btn-outline-secondary">Batal</button>
                            <button type="button" wire:click="executeBulkLoad" class="btn btn-primary px-4" wire:loading.attr="disabled">
                                <i class="bi bi-box-arrow-in-down me-1"></i> Muat Barang Sekarang
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Poin 3: Modal Opsi Cetak Lembar Hitung Lapangan -->
    @if($isPrintCountSheetModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-white py-3 border-0">
                        <h6 class="modal-title fw-bold text-dark">
                            <i class="bi bi-printer text-primary me-1"></i> Cetak Lembar Hitung Lapangan
                        </h6>
                        <button type="button" wire:click="closePrintCountSheetModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 pt-0">
                        <p class="text-muted small mb-3">
                            Pilih mode lembar kerja fisik yang akan dibawa oleh petugas gudang menggunakan papan jalan (clipboard):
                        </p>

                        <div class="list-group mb-4">
                            <label class="list-group-item list-group-item-action d-flex gap-3 align-items-center cursor-pointer p-3 rounded-3 mb-2 border">
                                <input class="form-check-input flex-shrink-0" type="radio" wire:model.live="countSheetMode" value="blind">
                                <div>
                                    <div class="fw-bold text-dark">
                                        <i class="bi bi-shield-check text-success me-1"></i> Mode Blind Count (Hitung Buta) — Direkomendasikan
                                    </div>
                                    <small class="text-muted">Kolom stok sistem disembunyikan. Staf gudang wajib menghitung fisik asli tanpa bias atau contek angka sistem.</small>
                                </div>
                            </label>
                            <label class="list-group-item list-group-item-action d-flex gap-3 align-items-center cursor-pointer p-3 rounded-3 border">
                                <input class="form-check-input flex-shrink-0" type="radio" wire:model.live="countSheetMode" value="guided">
                                <div>
                                    <div class="fw-bold text-dark">
                                        <i class="bi bi-eye text-primary me-1"></i> Mode Guided Count (Dengan Angka Sistem)
                                    </div>
                                    <small class="text-muted">Menampilkan kolom stok sistem sebagai referensi pembanding saat pemeriksaan.</small>
                                </div>
                            </label>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" wire:click="closePrintCountSheetModal" class="btn btn-outline-secondary">Batal</button>
                            <button type="button" onclick="window.print()" class="btn btn-primary px-4">
                                <i class="bi bi-printer-fill me-1"></i> Cetak Sekarang (Print A4)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Poin 5: Modal Import Excel Hasil Opname -->
    @if($isImportExcelModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1060;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-white py-3 border-0">
                        <h6 class="modal-title fw-bold text-dark">
                            <i class="bi bi-cloud-arrow-up-fill text-success me-1"></i> Import Hasil Hitung Fisik dari Excel
                        </h6>
                        <button type="button" wire:click="closeImportExcelModal" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 pt-0">
                        <p class="text-muted small mb-3">
                            Unggah file spreadsheet Excel (.xlsx) yang telah diisi kolom <code>STOK FISIK</code> oleh staf pemeriksa. Sistem akan otomatis mencocokkan kode barang dan memperbarui baris opname.
                        </p>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Pilih File Excel (.xlsx) <span class="text-danger">*</span></label>
                            <input type="file" wire:model="excelCountFile" class="form-control form-control-sm @error('excelCountFile') is-invalid @enderror" accept=".xlsx">
                            @error('excelCountFile') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div wire:loading wire:target="excelCountFile" class="text-primary small mt-1">
                                <span class="spinner-border spinner-border-sm me-1" role="status"></span> Mengunggah file...
                            </div>
                        </div>

                        @if($importSummary)
                            <div class="alert alert-info py-2 small mb-3">
                                <div><strong>Hasil Import:</strong> {{ $importSummary['updated'] }} item berhasil diperbarui.</div>
                                @if(!empty($importSummary['unmatched']))
                                    <div class="text-warning mt-1">
                                        {{ count($importSummary['unmatched']) }} kode barang tidak cocok dengan tabel.
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div class="d-flex justify-content-between align-items-center pt-2">
                            <button type="button" wire:click="exportTemplate" class="btn btn-link text-decoration-none p-0 small">
                                <i class="bi bi-download me-1"></i> Unduh Template Excel Lagi
                            </button>
                            <div class="d-flex gap-2">
                                <button type="button" wire:click="closeImportExcelModal" class="btn btn-outline-secondary btn-sm">Batal</button>
                                <button type="button" wire:click="importExcelCountSheet" class="btn btn-success btn-sm px-3" wire:loading.attr="disabled" @if(!$excelCountFile) disabled @endif>
                                    <i class="bi bi-check2-circle me-1"></i> Terapkan ke Tabel Opname
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Katalog Buka & Pilih Manual -->
    @if ($isCatalogModalOpen)
        <div
            class="modal fade show d-block"
            tabindex="-1"
            style="background-color: rgba(15, 23, 42, 0.55); z-index: 1055;"
            aria-modal="true"
            role="dialog"
            x-data="{
                selected: $wire.entangle('catalogSelectedIds'),
                viewMode: localStorage.getItem('soCatalogViewMode') || 'list',
                setViewMode(mode) {
                    this.viewMode = mode;
                    localStorage.setItem('soCatalogViewMode', mode);
                },
                isSelected(id) {
                    const numId = Number(id);
                    return Array.isArray(this.selected) && this.selected.some((item) => Number(item) === numId);
                },
                toggle(id) {
                    const numId = Number(id);
                    if (!Array.isArray(this.selected)) {
                        this.selected = [];
                    }
                    const idx = this.selected.findIndex((item) => Number(item) === numId);
                    if (idx > -1) {
                        this.selected.splice(idx, 1);
                    } else {
                        this.selected.push(numId);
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
                                    <h5 class="modal-title fw-bold mb-0 text-truncate">Pilih Produk dari Katalog</h5>
                                    <span wire:loading wire:target="catalogSearch, catalogKategoriId, catalogMerekId, catalogStockFilter, loadMoreCatalog, setCatalogMerek, selectAllFoundCatalogProducts, addSelectedCatalogProducts" class="spinner-border spinner-border-sm text-white flex-shrink-0" role="status" aria-hidden="true"></span>
                                </div>
                                <small class="text-white-50 d-none d-sm-inline">Centang produk yang ingin dimasukkan ke dalam daftar pemeriksaan fisik gudang.</small>
                            </div>
                        </div>
                        <button type="button" wire:click="closeCatalogModal" class="btn-close btn-close-white flex-shrink-0" aria-label="Tutup"></button>
                    </div>

                    <div class="p-2 p-sm-3 bg-light border-bottom flex-shrink-0" x-data="{ showFilters: false }">
                        <!-- Filter & Search Toolbar -->
                        <div class="d-flex gap-2 mb-2">
                            <div class="input-group input-group-sm flex-grow-1">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text"
                                       wire:model.live.debounce.350ms="catalogSearch"
                                       class="form-control border-start-0"
                                       placeholder="Cari nama barang atau kode SKU...">
                                @if (filled($catalogSearch))
                                    <button type="button" wire:click="$set('catalogSearch', '')" class="btn btn-outline-secondary">
                                        <i class="bi bi-x"></i>
                                    </button>
                                @endif
                            </div>
                            @php
                                $hasActiveOpnameFilter = filled($catalogKategoriId) || filled($catalogMerekId) || $catalogStockFilter !== 'all';
                            @endphp
                            <button
                                type="button"
                                @click="showFilters = !showFilters"
                                class="btn btn-sm d-md-none flex-shrink-0 d-inline-flex align-items-center gap-1 {{ $hasActiveOpnameFilter ? 'btn-primary' : 'btn-outline-secondary bg-white' }}"
                            >
                                <i class="bi bi-sliders"></i>
                                <span>Filter</span>
                            </button>
                        </div>

                        <div class="row g-2 mb-2 d-md-flex" :class="showFilters ? 'd-flex' : 'd-none'">
                            <div class="col-6 col-md-4">
                                <select wire:model.live="catalogKategoriId" class="form-select form-select-sm">
                                    <option value="">Semua Kategori</option>
                                    @foreach($rootKategoris as $root)
                                        @if ($root->children->isNotEmpty())
                                            <optgroup label="📁 {{ $root->nama_kategori }}">
                                                <option value="{{ $root->id }}">&bull; Semua {{ $root->nama_kategori }}</option>
                                                @foreach($root->children as $child)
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
                                    <option value="">Semua Merek</option>
                                    @foreach($mereks as $m)
                                        <option value="{{ $m->id }}">{{ $m->nama_merek }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <select wire:model.live="catalogStockFilter" class="form-select form-select-sm">
                                    <option value="all">Semua Status Stok</option>
                                    <option value="ready">Ada Stok (&gt; 0)</option>
                                    <option value="empty">Stok Kosong (&le; 0)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Quick Brand Pills (Horizontal Scrollable on Mobile) -->
                        @if($mereks->isNotEmpty())
                            <div class="d-flex align-items-center gap-1 nav-pills-scrollable flex-nowrap mb-2 pb-1">
                                <button
                                    type="button"
                                    wire:click="setCatalogMerek(null)"
                                    class="btn btn-sm py-0 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === null ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}"
                                    style="font-size: 0.74rem;"
                                >
                                    Semua Merek
                                </button>
                                @foreach($mereks as $mrk)
                                    <button
                                        type="button"
                                        wire:click="setCatalogMerek({{ $mrk->id }})"
                                        class="btn btn-sm py-0 px-2 rounded-pill text-nowrap flex-shrink-0 {{ $catalogMerekId === $mrk->id ? 'btn-primary fw-semibold' : 'btn-outline-secondary bg-white' }}"
                                        style="font-size: 0.74rem;"
                                    >
                                        {{ $mrk->nama_merek }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <!-- Action Toolbar + View Switcher -->
                        @php
                            $catalogProductsList = $this->catalogProducts;
                            $catalogVariants = $this->catalogVariantMap;
                            $variantSvc = app(\App\Domains\Catalog\Services\ProdukVariantService::class);
                        @endphp
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-1 border-top">
                            <span class="small text-muted" style="font-size: 0.75rem;">
                                Menampilkan <strong>{{ count($catalogProductsList) }}</strong> / {{ number_format($this->catalogTotalCount, 0, ',', '.') }} produk &bull; Tercentang: <strong class="text-primary" x-text="selected.length"></strong> item
                            </span>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <div class="btn-group btn-group-sm" role="group" aria-label="Mode tampilan katalog">
                                    <button
                                        type="button"
                                        @click="setViewMode('list')"
                                        class="btn py-0 px-2"
                                        :class="viewMode === 'list' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                                        style="font-size: 0.75rem;"
                                        title="Tampilan Daftar"
                                    >
                                        <i class="bi bi-list-ul me-1"></i>List
                                    </button>
                                    <button
                                        type="button"
                                        @click="setViewMode('grid')"
                                        class="btn py-0 px-2"
                                        :class="viewMode === 'grid' ? 'btn-primary' : 'btn-outline-secondary bg-white'"
                                        style="font-size: 0.75rem;"
                                        title="Tampilan Grid Foto"
                                    >
                                        <i class="bi bi-grid-fill me-1"></i>Grid Foto
                                    </button>
                                </div>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" wire:click="selectAllFoundCatalogProducts" class="btn btn-outline-primary bg-white py-0 px-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-check-all me-1"></i>Pilih Semua
                                    </button>
                                    <button type="button" x-show="selected.length > 0" x-cloak @click="clearAll()" class="btn btn-outline-danger bg-white py-0 px-2" style="font-size: 0.75rem;">
                                        <i class="bi bi-x-circle me-1"></i>Reset (<span x-text="selected.length"></span>)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body p-0 bg-white">
                        <!-- Mode 1: List View -->
                        <div x-show="viewMode === 'list'" class="list-group list-group-flush">
                            @forelse($catalogProductsList as $prod)
                                @php
                                    $stokSistem = $gudang_id ? (float) ($prod->stok_gudang_aktif ?? 0) : 0.0;
                                    $stokPhysicalLabel = $variantSvc->formatPhysicalStock($prod, $stokSistem);
                                    $prodLengthVariants = $catalogVariants[$prod->id]['variants'] ?? [];
                                @endphp
                                <div
                                    wire:key="so-cat-list-{{ $prod->id }}"
                                    @click="toggle({{ $prod->id }})"
                                    style="cursor: pointer;"
                                    class="list-group-item list-group-item-action py-2 px-3"
                                    :class="isSelected({{ $prod->id }}) ? 'bg-primary-subtle border-start border-4 border-primary' : ''"
                                >
                                    <div class="d-flex align-items-start align-items-md-center gap-2">
                                        <div @click.stop class="pt-1 pt-md-0 flex-shrink-0">
                                            <input type="checkbox"
                                                   class="form-check-input m-0"
                                                   style="width: 1.2rem; height: 1.2rem;"
                                                   value="{{ $prod->id }}"
                                                   :checked="isSelected({{ $prod->id }})"
                                                   @change="toggle({{ $prod->id }})">
                                        </div>
                                        <div @click.stop class="flex-shrink-0">
                                            @if ($prod->foto_url)
                                                <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}"
                                                     class="rounded-3 border object-fit-cover"
                                                     style="width: 44px; height: 44px; cursor: zoom-in;"
                                                     loading="lazy"
                                                     decoding="async"
                                                     @click="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($prod->foto_url) }}, nama: {{ \Illuminate\Support\Js::from($prod->nama) }}, kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }}, kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }}, satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }}, detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prod->id)) }} })"
                                                     title="Klik untuk perbesar foto">
                                            @else
                                                <div class="bg-light rounded-3 border d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                                    <i class="bi bi-image"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="min-w-0 flex-grow-1 d-md-flex align-items-md-center justify-content-md-between gap-md-3">
                                            <div class="min-w-0 flex-grow-1">
                                                <div class="fw-bold" :class="isSelected({{ $prod->id }}) ? 'text-primary' : 'text-dark'" style="font-size: 0.9rem; line-height: 1.3;">
                                                    {{ $prod->nama }}
                                                </div>
                                                <div class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                    <span class="badge bg-light text-dark border font-monospace" style="font-size: 0.7rem;">{{ $prod->kode_katalog ?? '-' }}</span>
                                                    <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">{{ $prod->kategori->nama_kategori ?? '-' }}</span>
                                                    @if($prod->merek)
                                                        <span class="badge bg-white text-dark border" style="font-size: 0.7rem;">{{ $prod->merek->nama_merek }}</span>
                                                    @endif
                                                    @if($prod->kemasan)
                                                        <span class="text-muted d-none d-md-inline" style="font-size: 0.72rem;">&bull; Kemasan: {{ $prod->kemasan }}</span>
                                                    @endif
                                                </div>
                                                @if (!empty($prodLengthVariants))
                                                    <div @click.stop class="d-flex align-items-center flex-wrap gap-1 mt-1">
                                                        <span class="text-muted fw-semibold me-1" style="font-size: 0.68rem;">
                                                            <i class="bi bi-rulers me-1"></i>Stok panjang:
                                                        </span>
                                                        @foreach ($prodLengthVariants as $lv)
                                                            <button
                                                                type="button"
                                                                @click.stop="toggle({{ $lv['id'] }})"
                                                                class="btn btn-sm py-0 px-2 rounded-pill font-monospace d-inline-flex align-items-center gap-1"
                                                                :class="isSelected({{ $lv['id'] }})
                                                                    ? 'btn-primary text-white fw-bold'
                                                                    : '{{ $lv['stok'] <= 0 ? 'btn-outline-danger opacity-75' : ($lv['id'] === $prod->id ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark') }}'"
                                                                style="font-size: 0.68rem; line-height: 1.5;"
                                                                title="{{ $lv['nama'] }} — {{ $lv['physical_stok'] }}"
                                                            >
                                                                <span>{{ $lv['length_label'] }}:</span>
                                                                <strong>{{ $lv['short_stok'] }}</strong>
                                                            </button>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center gap-2 mt-2 mt-md-0 pt-1 pt-md-0 flex-shrink-0">
                                                <span class="badge bg-light text-secondary border" style="font-size: 0.72rem;">{{ $prod->satuan?->label() ?? 'Pcs' }}</span>
                                                <span class="badge {{ $stokSistem <= 0 ? 'bg-secondary-subtle text-secondary' : 'bg-info-subtle text-info' }} border font-monospace" style="font-size: 0.74rem;">
                                                    Stok: {{ $stokPhysicalLabel }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 px-3 text-muted small">
                                    <i class="bi bi-inbox d-block fs-2 text-muted mb-2"></i>
                                    Tidak ada produk katalog yang sesuai atau semua sudah ada di tabel opname.
                                </div>
                            @endforelse
                        </div>

                        <!-- Mode 2: Grid Foto View -->
                        <div x-show="viewMode === 'grid'" x-cloak class="p-3">
                            @if($catalogProductsList->isEmpty())
                                <div class="text-center py-5 px-3 text-muted small">
                                    <i class="bi bi-inbox d-block fs-2 text-muted mb-2"></i>
                                    Tidak ada produk katalog yang sesuai atau semua sudah ada di tabel opname.
                                </div>
                            @else
                                <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-2 g-sm-3">
                                    @foreach($catalogProductsList as $prod)
                                        @php
                                            $stokSistem = $gudang_id ? (float) ($prod->stok_gudang_aktif ?? 0) : 0.0;
                                            $stokPhysicalLabel = $variantSvc->formatPhysicalStock($prod, $stokSistem);
                                            $prodLengthVariants = $catalogVariants[$prod->id]['variants'] ?? [];
                                        @endphp
                                        <div class="col" wire:key="so-cat-grid-{{ $prod->id }}">
                                            <div
                                                @click="toggle({{ $prod->id }})"
                                                class="card h-100 rounded-3 overflow-hidden shadow-sm position-relative"
                                                :class="isSelected({{ $prod->id }}) ? 'border-primary border-2 bg-primary-subtle' : 'border'"
                                                style="cursor: pointer;"
                                            >
                                                <!-- Top-Left Selection Checkbox -->
                                                <div @click.stop class="position-absolute top-0 start-0 p-2" style="z-index: 2;">
                                                    <input type="checkbox"
                                                           class="form-check-input m-0 shadow-sm"
                                                           style="width: 1.15rem; height: 1.15rem;"
                                                           value="{{ $prod->id }}"
                                                           :checked="isSelected({{ $prod->id }})"
                                                           @change="toggle({{ $prod->id }})">
                                                </div>

                                                <!-- Photo Area -->
                                                <div class="bg-light d-flex align-items-center justify-content-center position-relative overflow-hidden" style="aspect-ratio: 4/3;">
                                                    @if ($prod->foto_url)
                                                        <img src="{{ $prod->foto_url }}" alt="{{ $prod->nama }}"
                                                             class="w-100 h-100 object-fit-cover"
                                                             loading="lazy"
                                                             decoding="async">
                                                        <button
                                                            type="button"
                                                            @click.stop="$dispatch('open-image-lightbox', { url: {{ \Illuminate\Support\Js::from($prod->foto_url) }}, nama: {{ \Illuminate\Support\Js::from($prod->nama) }}, kode: {{ \Illuminate\Support\Js::from($prod->kode_katalog) }}, kategori: {{ \Illuminate\Support\Js::from($prod->kategori?->nama_kategori) }}, satuan: {{ \Illuminate\Support\Js::from($prod->satuan?->label()) }}, detailUrl: {{ \Illuminate\Support\Js::from(route('master.produk.show', $prod->id)) }} })"
                                                            class="btn btn-dark btn-sm bg-opacity-75 border-0 position-absolute bottom-0 end-0 m-1 py-0 px-2 rounded-2"
                                                            style="font-size: 0.72rem;"
                                                            title="Perbesar foto"
                                                        >
                                                            <i class="bi bi-zoom-in"></i>
                                                        </button>
                                                    @else
                                                        <div class="text-muted text-center p-2">
                                                            <i class="bi bi-image fs-3 d-block opacity-50"></i>
                                                            <span style="font-size: 0.68rem;">Tanpa Foto</span>
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Card Info -->
                                                <div class="card-body p-2 d-flex flex-column justify-content-between">
                                                    <div>
                                                        <div class="fw-bold text-truncate" :class="isSelected({{ $prod->id }}) ? 'text-primary' : 'text-dark'" style="font-size: 0.8rem;" title="{{ $prod->nama }}">
                                                            {{ $prod->nama }}
                                                        </div>
                                                        <div class="text-muted font-monospace text-truncate mb-1" style="font-size: 0.68rem;">
                                                            {{ $prod->kode_katalog ?? '-' }}
                                                        </div>
                                                        @if (!empty($prodLengthVariants))
                                                            <div @click.stop class="d-flex flex-wrap gap-1 mb-1">
                                                                @foreach ($prodLengthVariants as $lv)
                                                                    <button
                                                                        type="button"
                                                                        @click.stop="toggle({{ $lv['id'] }})"
                                                                        class="btn btn-sm py-0 px-1 rounded font-monospace"
                                                                        :class="isSelected({{ $lv['id'] }})
                                                                            ? 'btn-primary text-white fw-bold'
                                                                            : '{{ $lv['stok'] <= 0 ? 'btn-outline-danger opacity-75' : ($lv['id'] === $prod->id ? 'btn-dark text-white' : 'btn-outline-secondary bg-white text-dark') }}'"
                                                                        style="font-size: 0.62rem; line-height: 1.45;"
                                                                        title="{{ $lv['nama'] }} — {{ $lv['physical_stok'] }}"
                                                                    >
                                                                        {{ $lv['length_label'] }}:{{ $lv['short_stok'] }}
                                                                    </button>
                                                                @endforeach
                                                            </div>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center gap-1 mt-2 pt-1 border-top">
                                                        <span class="badge bg-light text-secondary border text-truncate" style="font-size: 0.65rem;">{{ $prod->satuan?->label() ?? 'Pcs' }}</span>
                                                        <span class="badge {{ $stokSistem <= 0 ? 'bg-secondary-subtle text-secondary' : 'bg-info-subtle text-info' }} border font-monospace" style="font-size: 0.68rem;">
                                                            {{ $stokPhysicalLabel }}
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Load More Pagination -->
                        @if (count($catalogProductsList) < $this->catalogTotalCount)
                            <div class="p-3 text-center bg-light border-top">
                                <button type="button" wire:click="loadMoreCatalog" class="btn btn-sm btn-outline-primary px-4 rounded-pill" wire:loading.attr="disabled" wire:target="loadMoreCatalog">
                                    <span wire:loading.remove wire:target="loadMoreCatalog">
                                        <i class="bi bi-arrow-down-circle me-1"></i>Muat 50 Produk Berikutnya ({{ number_format($this->catalogTotalCount - count($catalogProductsList), 0, ',', '.') }} lagi)
                                    </span>
                                    <span wire:loading wire:target="loadMoreCatalog">
                                        <span class="spinner-border spinner-border-sm me-1"></span>Memuat...
                                    </span>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="modal-footer bg-light py-2 px-3 flex-shrink-0 d-flex justify-content-between align-items-center gap-2">
                        <button type="button" wire:click="closeCatalogModal" class="btn btn-outline-secondary btn-sm flex-fill flex-sm-grow-0">Batal</button>
                        <button type="button"
                                wire:click="addSelectedCatalogProducts"
                                wire:loading.attr="disabled"
                                wire:target="addSelectedCatalogProducts"
                                class="btn btn-primary btn-sm px-3 px-sm-4 fw-semibold shadow-sm flex-fill flex-sm-grow-0"
                                :disabled="selected.length === 0">
                            <span wire:loading.remove wire:target="addSelectedCatalogProducts">
                                <i class="bi bi-plus-lg me-1"></i> Tambahkan (<span x-text="selected.length"></span>) Produk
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

    <!-- Modern Finalize Confirmation Modal -->
    @if ($isConfirmModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(15, 23, 42, 0.55); z-index: 1065;" aria-modal="true" role="dialog">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-body p-4 text-center">
                        <div class="d-inline-flex p-3 rounded-circle bg-success bg-opacity-10 text-success mb-3 shadow-sm">
                            <i class="bi bi-clipboard-check-fill display-5"></i>
                        </div>

                        <h4 class="fw-bold text-dark mb-1">Selesaikan Stok Opname?</h4>
                        <p class="text-muted small mb-3">
                            Sistem akan secara permanen menyesuaikan saldo stok gudang sesuai hasil hitung fisik yang Anda masukkan.
                        </p>

                        <div class="card bg-light border-0 rounded-3 text-start mb-3 p-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small">Gudang Audit:</span>
                                <span class="fw-bold text-dark">{{ $gudangs->firstWhere('id', $gudang_id)?->nama_gudang ?? '-' }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small">Total Produk Diaudit:</span>
                                <span class="fw-bold text-dark">{{ count($items) }} Produk</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                <span class="text-muted small">Item Ada Selisih Fisik:</span>
                                <span class="fw-bold text-danger">{{ $this->countDiffItems }} Produk</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Net Selisih Kuantitas:</span>
                                <span class="fw-bold {{ $this->totalSelisihNet >= 0 ? 'text-primary' : 'text-danger' }}">
                                    {{ ($this->totalSelisihNet > 0 ? '+' : '') . number_format($this->totalSelisihNet, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="alert alert-info text-start py-2 px-3 small border-0 mb-4 rounded-3 d-flex align-items-start gap-2">
                            <i class="bi bi-info-circle-fill text-primary fs-5 flex-shrink-0 mt-1"></i>
                            <div>
                                Mutasi penyesuaian opname akan dibuat secara otomatis untuk item yang berselisih.
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-center">
                            <button type="button" wire:click="closeConfirmationModal" class="btn btn-outline-secondary px-4 py-2">
                                Periksa Kembali
                            </button>
                            <button type="button" wire:click="saveComplete" class="btn btn-success px-4 py-2" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveComplete"><i class="bi bi-check2-circle me-1"></i> Ya, Selesaikan Sekarang</span>
                                <span wire:loading wire:target="saveComplete">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                    Menyesuaikan Stok...
                                </span>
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
