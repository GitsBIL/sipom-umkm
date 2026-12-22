@extends('layouts.public')

@section('title', 'Pesan Pre-Order / PO')

@push('styles')
<style>
    .step-thin-bar {
        background-color: var(--sipom-primary);
        color: #FFFFFF;
        border-radius: 0.75rem;
        padding: 0.6rem 0.95rem;
    }

    .thumb-stepper-btn {
        min-width: 44px;
        min-height: 44px;
        width: 44px;
        height: 44px;
        font-size: 1.25rem;
    }

    .thumb-stepper-input {
        width: 48px;
        height: 44px;
        font-size: 1rem;
    }

    .thumb-add-btn {
        min-height: 44px;
        padding: 0.5rem 1.05rem;
    }

    .summary-qty-btn {
        min-width: 44px;
        min-height: 44px;
        width: 44px;
        height: 44px;
        border-radius: 0.6rem;
        border: 1px solid var(--sipom-border);
        background-color: #FFFFFF;
        color: var(--sipom-primary);
        font-weight: 800;
        font-size: 1.15rem;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
    }

    .summary-qty-btn:hover:not(:disabled) {
        background-color: var(--sipom-leaf-soft);
        border-color: var(--sipom-primary);
    }

    .summary-qty-btn:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .summary-remove-btn {
        min-height: 44px;
        padding: 0 0.85rem;
        border-radius: 0.6rem;
        border: 1px solid #FCA5A5;
        background-color: #FEF2F2;
        color: #991B1B;
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
    }

    .summary-remove-btn:hover {
        background-color: #FEE2E2;
    }

    .order-page-wrap {
        padding-bottom: 110px;
    }
</style>
@endpush

@section('content')
@php
    $zonaItems = $zonaList ?? collect();
    $minPorsiGratis = (int) ($minPorsiGratisOngkir ?? 5);
    $minSubtotalGratis = (float) ($minSubtotalGratisOngkir ?? 100000);

    $oldItemsMap = [];
    foreach ((array) old('items', []) as $oldItem) {
        if (is_array($oldItem) && isset($oldItem['id_menu'])) {
            $oldItemsMap[(int) $oldItem['id_menu']] = $oldItem;
        }
    }

    $initialCaraTerima = old('cara_terima');
    if (! in_array($initialCaraTerima, ['ambil', 'kirim'], true)) {
        $initialCaraTerima = old('rute_pengiriman') === 'Ambil Sendiri'
            ? 'ambil'
            : ($zonaItems->isNotEmpty() ? 'kirim' : 'ambil');
    }

    $initialIdZona = (string) old('id_zona', '');
    $initialRute = (string) old('rute_pengiriman', $initialCaraTerima === 'ambil' ? 'Ambil Sendiri' : '');
    $initialAlamat = (string) old('alamat_lengkap', '');
    $startOnStep2 = $errors->any();
@endphp

<div class="order-page-wrap">
    {{-- Banner Atas Super Ringkas (1 baris tipis) --}}
    <div class="step-thin-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-light fw-bold" style="color: var(--sipom-primary);" id="stepThinBadge">
                {{ $startOnStep2 ? '2 / 3' : '1 / 3' }}
            </span>
            <span class="fw-bold small" id="stepThinTitle">
                {{ $startOnStep2 ? 'Langkah 2 dari 3: Data & Pengiriman' : 'Langkah 1 dari 3: Pilih Menu' }}
            </span>
        </div>
        <span class="small" style="color: #E6F4EA;">
            Gratis ongkir minimal {{ $minPorsiGratis }} porsi atau Rp {{ number_format($minSubtotalGratis, 0, ',', '.') }}
        </span>
    </div>

    {{-- Pemilih Tanggal PO Otomatis (berada di luar form POST agar HTML valid) --}}
    <div id="step1FilterWrap" class="card card-sipom mb-3 {{ $startOnStep2 ? 'd-none' : '' }}">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('public.home') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1 flex-sm-grow-0">
                    <label for="cek_tanggal_po" class="form-label fw-semibold small mb-0 text-nowrap">
                        Tanggal PO:
                    </label>
                    <input type="date"
                           id="cek_tanggal_po"
                           name="tanggal_po"
                           value="{{ $tanggalPo }}"
                           min="{{ $today }}"
                           onchange="this.form.submit()"
                           class="form-control form-control-sm"
                           style="max-width: 175px;">
                    <noscript>
                        <button type="submit" class="btn btn-sipom btn-sm">Ubah</button>
                    </noscript>
                </div>
                <div class="small text-muted">
                    {{ \Illuminate\Support\Carbon::parse($tanggalPo)->translatedFormat('l, d F Y') }}
                    &middot; <strong class="text-dark">{{ $menus->count() }} menu tersedia</strong>
                </div>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('public.order.store') }}" id="publicOrderForm" novalidate>
        @csrf
        <input type="hidden" name="tanggal_po" value="{{ old('tanggal_po', $tanggalPo) }}">
        <input type="hidden" name="cara_terima" id="cara_terima" value="{{ $initialCaraTerima }}">
        <input type="hidden" name="rute_pengiriman" id="rute_pengiriman" value="{{ $initialRute }}">

        {{-- =================================================================
             LANGKAH 1: PILIH MENU & PORSI
             ================================================================= --}}
        <div id="step-1-menu" class="{{ $startOnStep2 ? 'd-none' : '' }}">
            <div class="row g-3">
                @forelse ($menus as $index => $menu)
                    @php
                        $sisaKuota = (int) $menu->sisa_kuota;
                        $habis = $sisaKuota <= 0;
                        $oldQtyRaw = $oldItemsMap[$menu->id_menu]['qty'] ?? 0;
                        $oldQty = max(0, min($sisaKuota, (int) $oldQtyRaw));
                        $oldCatatan = (string) ($oldItemsMap[$menu->id_menu]['catatan_item'] ?? '');
                        $kuotaBadgeClass = $habis
                            ? 'badge-kuota-habis'
                            : ($sisaKuota <= 5 ? 'badge-kuota-menipis' : 'badge-kuota-aman');
                    @endphp
                    <div class="col-sm-6 col-lg-4">
                        <article class="menu-card {{ $habis ? 'is-soldout' : '' }} {{ $oldQty > 0 ? 'is-selected' : '' }}"
                                 data-menu-card="{{ $menu->id_menu }}">
                            @if ($menu->gambar)
                                <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                                     alt="{{ $menu->nama_menu }}"
                                     class="menu-card-thumb">
                            @else
                                <div class="menu-card-placeholder px-3 text-center" aria-hidden="true">
                                    {{-- Ikon SVG Inline Piring & Sendok-Garpu --}}
                                    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 2v7c0 1.1.9 2 2 2h1v11"/>
                                        <path d="M5 2v7"/>
                                        <path d="M7 2v7c0 1.1-.9 2-2 2"/>
                                        <circle cx="14" cy="12" r="5"/>
                                        <circle cx="14" cy="12" r="2.2"/>
                                        <path d="M21 2v20"/>
                                        <path d="M21 2c-1.5 1.5-2 3.8-2 6h2"/>
                                    </svg>
                                    <span class="small fw-bold text-truncate" style="max-width: 100%;">{{ $menu->nama_menu }}</span>
                                </div>
                            @endif

                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <h2 class="h6 fw-bold mb-0">{{ $menu->nama_menu }}</h2>
                                    @if ($habis)
                                        <span class="sipom-pill {{ $kuotaBadgeClass }}">Kuota Habis</span>
                                    @else
                                        <span class="sipom-pill {{ $kuotaBadgeClass }}">Sisa {{ $sisaKuota }} porsi</span>
                                    @endif
                                </div>

                                <p class="small text-muted mb-3 flex-grow-1">
                                    {{ $menu->deskripsi ?: 'Disiapkan segar sesuai jadwal Pre-Order / PO harian.' }}
                                </p>

                                <input type="hidden" name="items[{{ $index }}][id_menu]" value="{{ $menu->id_menu }}">

                                <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                                    <div class="price-tag">
                                        Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}
                                    </div>

                                    <div>
                                        <button type="button"
                                                class="btn-add-menu thumb-add-btn {{ $oldQty > 0 ? 'd-none' : '' }}"
                                                data-action="add"
                                                data-menu-id="{{ $menu->id_menu }}"
                                                {{ $habis ? 'disabled' : '' }}>
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="12" y1="5" x2="12" y2="19"/>
                                                <line x1="5" y1="12" x2="19" y2="12"/>
                                            </svg>
                                            Tambah
                                        </button>

                                        <div class="qty-stepper {{ $oldQty > 0 ? '' : 'd-none' }}"
                                             data-stepper="{{ $menu->id_menu }}">
                                            <button type="button"
                                                    class="qty-stepper-btn thumb-stepper-btn"
                                                    data-action="dec"
                                                    data-menu-id="{{ $menu->id_menu }}"
                                                    aria-label="Kurangi porsi {{ $menu->nama_menu }}">
                                                &minus;
                                            </button>
                                            <input type="number"
                                                   id="qty_{{ $menu->id_menu }}"
                                                   name="items[{{ $index }}][qty]"
                                                   value="{{ $oldQty }}"
                                                   min="0"
                                                   max="{{ $sisaKuota }}"
                                                   step="1"
                                                   data-menu-id="{{ $menu->id_menu }}"
                                                   data-harga="{{ (float) $menu->harga_jual }}"
                                                   data-nama="{{ $menu->nama_menu }}"
                                                   data-max="{{ $sisaKuota }}"
                                                   class="qty-stepper-input thumb-stepper-input order-qty-input"
                                                   aria-label="Jumlah porsi {{ $menu->nama_menu }}"
                                                   {{ $habis ? 'disabled' : '' }}>
                                            <button type="button"
                                                    class="qty-stepper-btn thumb-stepper-btn"
                                                    data-action="inc"
                                                    data-menu-id="{{ $menu->id_menu }}"
                                                    aria-label="Tambah porsi {{ $menu->nama_menu }}">
                                                +
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                @if (! $habis)
                                    <div class="mt-2">
                                        <button type="button"
                                                class="btn-note-toggle py-1"
                                                data-note-toggle="{{ $menu->id_menu }}"
                                                aria-expanded="{{ $oldCatatan !== '' ? 'true' : 'false' }}">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M12 20h9"/>
                                                <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                            </svg>
                                            <span>{{ $oldCatatan !== '' ? 'Catatan dapur' : '+ Catatan' }}</span>
                                        </button>
                                        <div class="mt-1 {{ $oldCatatan !== '' ? '' : 'd-none' }}"
                                             data-note-wrap="{{ $menu->id_menu }}">
                                            <input type="text"
                                                   id="catatan_{{ $menu->id_menu }}"
                                                   name="items[{{ $index }}][catatan_item]"
                                                   value="{{ $oldCatatan }}"
                                                   maxlength="255"
                                                   class="form-control form-control-sm"
                                                   placeholder="Contoh: sambal dipisah, tidak pedas">
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </article>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="card card-sipom">
                            <div class="card-body text-center text-muted py-5">
                                Belum ada menu aktif yang tersedia untuk tanggal Pre-Order / PO ini.
                            </div>
                        </div>
                    </div>
                @endforelse
            </div>

            {{-- Bar Bawah Pintar Langkah 1 (Desktop & Mobile) --}}
            <div id="step1BottomBar"
                 class="position-fixed start-0 end-0 bottom-0 bg-white border-top shadow-lg py-2 py-sm-3"
                 style="z-index: 1035;">
                <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                    <div class="d-flex justify-content-between justify-content-sm-start align-items-center gap-3">
                        <div>
                            <div class="small text-muted" id="step1BarCount">0 Menu &middot; 0 Porsi</div>
                            <div class="fw-bold fs-5 tabular-nums" style="color: var(--sipom-primary);" id="step1BarSubtotal">
                                Rp 0
                            </div>
                        </div>
                        <span class="small text-muted d-none d-md-inline" id="step1BarHint">
                            Ketuk + Tambah pada menu yang diinginkan
                        </span>
                    </div>
                    <button type="button"
                            id="btnNextStep"
                            class="btn btn-secondary px-4 fw-bold"
                            style="min-height: 44px;"
                            disabled>
                        Pilih menu dulu
                    </button>
                </div>
            </div>
        </div>

        {{-- =================================================================
             LANGKAH 2: DATA PEMESAN, PENGIRIMAN & KONFIRMASI ORDER
             ================================================================= --}}
        <div id="step-2-data" class="{{ $startOnStep2 ? '' : 'd-none' }}">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                <button type="button"
                        id="btnBackStep"
                        class="btn btn-sipom-outline btn-sm d-inline-flex align-items-center gap-1"
                        style="min-height: 40px;">
                    &larr; Kembali Ubah Menu
                </button>
                <span class="badge rounded-pill text-bg-light border text-dark px-3 py-2">
                    Tanggal PO: {{ \Illuminate\Support\Carbon::parse($tanggalPo)->translatedFormat('d F Y') }}
                </span>
            </div>

            @error('items')
                <div class="alert alert-danger small mb-3">{{ $message }}</div>
            @enderror

            <div class="row g-4 align-items-start">
                <div class="col-lg-7">
                    <div class="card card-sipom">
                        <div class="card-header py-3">
                            <h2 class="h6 fw-bold mb-0">Data Pemesan &amp; Cara Terima</h2>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="nama_pelanggan" class="form-label fw-semibold small">
                                        Nama Pelanggan <span class="text-danger">*</span>
                                    </label>
                                    <input type="text"
                                           id="nama_pelanggan"
                                           name="nama_pelanggan"
                                           value="{{ old('nama_pelanggan') }}"
                                           maxlength="100"
                                           class="form-control @error('nama_pelanggan') is-invalid @enderror"
                                           placeholder="Contoh: Rina Oktaviani"
                                           required>
                                    @error('nama_pelanggan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="no_wa" class="form-label fw-semibold small">
                                        Nomor WhatsApp <span class="text-danger">*</span>
                                    </label>
                                    <input type="tel"
                                           id="no_wa"
                                           name="no_wa"
                                           value="{{ old('no_wa') }}"
                                           maxlength="20"
                                           class="form-control tabular-nums @error('no_wa') is-invalid @enderror"
                                           placeholder="Contoh: 081234567890"
                                           required>
                                    @error('no_wa')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">Dipakai bersama Kode PO untuk melacak pesanan.</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold small d-block mb-2">
                                    Cara Terima Pesanan <span class="text-danger">*</span>
                                </label>
                                <div class="delivery-segmented" role="group" aria-label="Pilih cara terima pesanan">
                                    <button type="button"
                                            class="delivery-seg-btn {{ $initialCaraTerima === 'ambil' ? 'is-active' : '' }}"
                                            style="min-height: 44px;"
                                            id="btnModeAmbil"
                                            data-cara="ambil"
                                            aria-pressed="{{ $initialCaraTerima === 'ambil' ? 'true' : 'false' }}">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                                            <polyline points="9 22 9 12 15 12 15 22"/>
                                        </svg>
                                        Ambil di Tempat
                                    </button>
                                    <button type="button"
                                            class="delivery-seg-btn {{ $initialCaraTerima === 'kirim' ? 'is-active' : '' }}"
                                            style="min-height: 44px;"
                                            id="btnModeKirim"
                                            data-cara="kirim"
                                            aria-pressed="{{ $initialCaraTerima === 'kirim' ? 'true' : 'false' }}">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="1" y="3" width="15" height="13"/>
                                            <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                                            <circle cx="5.5" cy="18.5" r="2.5"/>
                                            <circle cx="18.5" cy="18.5" r="2.5"/>
                                        </svg>
                                        Kirim ke Alamat
                                    </button>
                                </div>
                            </div>

                            {{-- Kotak Info Lokasi Pengambilan (saat Ambil di Tempat) --}}
                            <div id="boxInfoAmbil"
                                 class="p-3 rounded small mb-3 {{ $initialCaraTerima === 'ambil' ? '' : 'd-none' }}"
                                 style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
                                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                    <div>
                                        <div class="fw-bold mb-1">Alamat Pengambilan (Gratis Ongkir Rp 0)</div>
                                        <div>Dapur SIPOM-UMKM &mdash; Jl. Raya Utama No. 10 (Contoh Lokasi Toko)</div>
                                        <div class="mt-1"><strong>Jam Ambil:</strong> 10.00 &ndash; 17.00 WIB</div>
                                    </div>
                                    <a href="https://maps.google.com/?q=Dapur+SIPOM+UMKM"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-sm btn-sipom-outline rounded-pill px-3 align-self-start align-self-sm-center flex-shrink-0">
                                        Buka Peta
                                    </a>
                                </div>
                            </div>

                            {{-- Pilihan Daerah Pengiriman (saat Kirim ke Alamat) --}}
                            <div id="boxZonaKirim" class="mb-3 {{ $initialCaraTerima === 'kirim' ? '' : 'd-none' }}">
                                <label for="id_zona" class="form-label fw-semibold small">
                                    Pilih Daerah Pengiriman <span class="text-danger">*</span>
                                </label>
                                @if ($zonaItems->isNotEmpty())
                                    <select id="id_zona"
                                            name="id_zona"
                                            class="form-select @error('id_zona') is-invalid @enderror @error('rute_pengiriman') is-invalid @enderror">
                                        <option value="" data-tarif="0" data-rute="" data-keterangan="">-- Pilih Daerah Pengiriman --</option>
                                        @foreach ($zonaItems as $zona)
                                            <option value="{{ $zona->id_zona }}"
                                                    data-tarif="{{ (float) $zona->tarif_ongkir }}"
                                                    data-rute="{{ $zona->toRutePengiriman() }}"
                                                    data-keterangan="{{ $zona->keterangan_area ?? '' }}"
                                                    {{ $initialIdZona === (string) $zona->id_zona ? 'selected' : '' }}>
                                                {{ $zona->nama_zona }} ({{ $zona->kategori_jarak }}) — {{ $zona->tarif_formatted }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('id_zona')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    @error('rute_pengiriman')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                    <div id="zonaKeteranganText" class="form-text text-muted mt-1"></div>
                                @else
                                    <div class="alert alert-warning small mb-0">
                                        Daftar daerah pengiriman belum tersedia. Silakan pilih <strong>Ambil di Tempat</strong>.
                                    </div>
                                    <input type="hidden" id="id_zona" name="id_zona" value="">
                                @endif
                            </div>

                            <div id="boxAlamatLengkap" class="mb-3 {{ $initialCaraTerima === 'kirim' ? '' : 'd-none' }}">
                                <label for="alamat_lengkap" class="form-label fw-semibold small">
                                    Alamat Lengkap <span class="text-danger">*</span>
                                </label>
                                <textarea id="alamat_lengkap"
                                          name="alamat_lengkap"
                                          rows="2"
                                          maxlength="500"
                                          class="form-control @error('alamat_lengkap') is-invalid @enderror"
                                          placeholder="Contoh: Jl. Melati No. 12, RT 03/04, patokan dekat masjid / minimarket">{{ $initialCaraTerima === 'ambil' && $initialAlamat === '' ? 'Ambil di tempat' : $initialAlamat }}</textarea>
                                @error('alamat_lengkap')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-0">
                                <label for="catatan_order" class="form-label fw-semibold small">Catatan Pesanan (Opsional)</label>
                                <textarea id="catatan_order"
                                          name="catatan_order"
                                          rows="2"
                                          maxlength="500"
                                          class="form-control @error('catatan_order') is-invalid @enderror"
                                          placeholder="Contoh: kirim sebelum jam 12.00 WIB">{{ old('catatan_order') }}</textarea>
                                @error('catatan_order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card card-sipom sticky-summary-card">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h2 class="h6 fw-bold mb-0">Ringkasan Pesanan</h2>
                            <span class="small text-muted tabular-nums" id="headerCountBadge">0 Menu &middot; 0 Porsi</span>
                        </div>
                        <div class="card-body p-3 p-sm-4">
                            <div class="mb-3">
                                <div id="selectedItemsEmpty" class="p-3 rounded text-center small text-muted" style="background-color: var(--sipom-surface-low);">
                                    Belum ada menu dipilih.
                                    <div class="mt-2">
                                        <button type="button" id="btnEmptyBackStep" class="btn btn-sm btn-sipom-outline">
                                            Pilih Menu Sekarang
                                        </button>
                                    </div>
                                </div>
                                <div id="selectedItemsList" class="d-none"></div>
                            </div>

                            <div id="freeShippingBox" class="free-shipping-box mb-3 d-none">
                                <div class="d-flex justify-content-between align-items-center gap-2 small">
                                    <span id="freeShippingText" class="fw-semibold"></span>
                                    <span id="freeShippingPct" class="fw-bold tabular-nums"></span>
                                </div>
                                <div class="free-shipping-track">
                                    <div id="freeShippingFill" class="free-shipping-fill" style="width: 0%;"></div>
                                </div>
                            </div>

                            <div class="p-3 rounded mb-3" style="background-color: var(--sipom-surface-low); border: 1px solid #E5E7EB;">
                                <div class="d-flex justify-content-between small text-muted mb-1">
                                    <span>Subtotal Menu</span>
                                    <span class="fw-semibold text-dark tabular-nums" id="summarySubtotal">Rp 0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                                    <span>Ongkir</span>
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span id="badgeGratisOngkir" class="badge-gratis-ongkir d-none">Gratis Ongkir</span>
                                        <span class="fw-semibold text-dark tabular-nums" id="summaryOngkir">Pilih daerah dulu</span>
                                    </span>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fw-bold">Total Tagihan</span>
                                    <span class="h5 fw-bold mb-0 tabular-nums text-end" style="color: var(--sipom-primary);" id="summaryTotal">
                                        Pilih daerah dulu
                                    </span>
                                </div>
                            </div>

                            <button type="submit"
                                    id="btnSubmitOrder"
                                    class="btn btn-sipom w-100 fw-bold"
                                    style="min-height: 46px;">
                                Buat Pesanan PO
                            </button>
                            <p class="small text-muted text-center mt-2 mb-0" id="submitHelperText">
                                Setelah ini Anda langsung mendapat Kode PO dan pilihan pembayaran.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const MIN_PORSI_GRATIS = {{ $minPorsiGratis }};
    const MIN_SUBTOTAL_GRATIS = {{ (int) round($minSubtotalGratis) }};
    const START_ON_STEP_2 = {{ $startOnStep2 ? 'true' : 'false' }};

    const form = document.getElementById('publicOrderForm');
    const stepThinBadge = document.getElementById('stepThinBadge');
    const stepThinTitle = document.getElementById('stepThinTitle');
    const step1FilterWrap = document.getElementById('step1FilterWrap');
    const step1El = document.getElementById('step-1-menu');
    const step2El = document.getElementById('step-2-data');

    const btnNextStep = document.getElementById('btnNextStep');
    const btnBackStep = document.getElementById('btnBackStep');
    const btnEmptyBackStep = document.getElementById('btnEmptyBackStep');
    const btnSubmitOrder = document.getElementById('btnSubmitOrder');
    const submitHelperText = document.getElementById('submitHelperText');

    const step1BarCount = document.getElementById('step1BarCount');
    const step1BarSubtotal = document.getElementById('step1BarSubtotal');
    const step1BarHint = document.getElementById('step1BarHint');

    const qtyInputs = Array.from(document.querySelectorAll('.order-qty-input'));
    const caraTerimaInput = document.getElementById('cara_terima');
    const ruteInput = document.getElementById('rute_pengiriman');
    const btnModeAmbil = document.getElementById('btnModeAmbil');
    const btnModeKirim = document.getElementById('btnModeKirim');
    const boxInfoAmbil = document.getElementById('boxInfoAmbil');
    const boxZonaKirim = document.getElementById('boxZonaKirim');
    const boxAlamatLengkap = document.getElementById('boxAlamatLengkap');
    const zonaSelect = document.getElementById('id_zona');
    const zonaKeteranganText = document.getElementById('zonaKeteranganText');
    const alamatTextarea = document.getElementById('alamat_lengkap');

    const headerCountBadge = document.getElementById('headerCountBadge');
    const selectedItemsEmpty = document.getElementById('selectedItemsEmpty');
    const selectedItemsList = document.getElementById('selectedItemsList');
    const freeShippingBox = document.getElementById('freeShippingBox');
    const freeShippingText = document.getElementById('freeShippingText');
    const freeShippingPct = document.getElementById('freeShippingPct');
    const freeShippingFill = document.getElementById('freeShippingFill');
    const summarySubtotal = document.getElementById('summarySubtotal');
    const summaryOngkir = document.getElementById('summaryOngkir');
    const badgeGratisOngkir = document.getElementById('badgeGratisOngkir');
    const summaryTotal = document.getElementById('summaryTotal');

    let savedKirimAddress = (alamatTextarea && alamatTextarea.value.trim() !== 'Ambil di tempat')
        ? alamatTextarea.value
        : '';

    function formatRupiah(amount) {
        return 'Rp ' + Math.max(0, Math.round(amount)).toLocaleString('id-ID');
    }

    function goToStep(stepNumber, shouldScroll) {
        const isStep2 = stepNumber === 2;

        if (step1FilterWrap) step1FilterWrap.classList.toggle('d-none', isStep2);
        if (step1El) step1El.classList.toggle('d-none', isStep2);
        if (step2El) step2El.classList.toggle('d-none', !isStep2);

        if (stepThinBadge) {
            stepThinBadge.textContent = isStep2 ? '2 / 3' : '1 / 3';
        }
        if (stepThinTitle) {
            stepThinTitle.textContent = isStep2
                ? 'Langkah 2 dari 3: Data & Pengiriman'
                : 'Langkah 1 dari 3: Pilih Menu';
        }

        if (shouldScroll) {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    function getQtyInput(menuId) {
        return document.getElementById('qty_' + menuId);
    }

    function setMenuQty(menuId, nextQty) {
        const input = getQtyInput(menuId);
        if (!input || input.disabled) return;

        const max = parseInt(input.dataset.max, 10) || 0;
        let clamped = parseInt(nextQty, 10);
        if (isNaN(clamped) || clamped < 0) clamped = 0;
        if (clamped > max) clamped = max;

        input.value = String(clamped);
        syncMenuCardState(menuId, clamped, max);
        updateOrderSummary();
    }

    function syncMenuCardState(menuId, qty, max) {
        const card = document.querySelector('[data-menu-card="' + menuId + '"]');
        const addBtn = document.querySelector('[data-action="add"][data-menu-id="' + menuId + '"]');
        const stepper = document.querySelector('[data-stepper="' + menuId + '"]');
        const incBtn = document.querySelector('[data-action="inc"][data-menu-id="' + menuId + '"]');

        if (card) card.classList.toggle('is-selected', qty > 0);
        if (addBtn) addBtn.classList.toggle('d-none', qty > 0);
        if (stepper) stepper.classList.toggle('d-none', qty <= 0);
        if (incBtn) incBtn.disabled = qty >= max;
    }

    function getSelectedZonaMeta() {
        if (!zonaSelect || zonaSelect.tagName !== 'SELECT') {
            return { id: '', tarif: 0, rute: '', keterangan: '' };
        }
        const opt = zonaSelect.options[zonaSelect.selectedIndex];
        if (!opt || !opt.value) {
            return { id: '', tarif: 0, rute: '', keterangan: '' };
        }
        return {
            id: opt.value,
            tarif: parseFloat(opt.dataset.tarif) || 0,
            rute: opt.dataset.rute || '',
            keterangan: opt.dataset.keterangan || ''
        };
    }

    function syncDeliveryMode(mode) {
        const isAmbil = mode === 'ambil';
        caraTerimaInput.value = isAmbil ? 'ambil' : 'kirim';

        if (btnModeAmbil) {
            btnModeAmbil.classList.toggle('is-active', isAmbil);
            btnModeAmbil.setAttribute('aria-pressed', isAmbil ? 'true' : 'false');
        }
        if (btnModeKirim) {
            btnModeKirim.classList.toggle('is-active', !isAmbil);
            btnModeKirim.setAttribute('aria-pressed', !isAmbil ? 'true' : 'false');
        }
        if (boxInfoAmbil) boxInfoAmbil.classList.toggle('d-none', !isAmbil);
        if (boxZonaKirim) boxZonaKirim.classList.toggle('d-none', isAmbil);
        if (boxAlamatLengkap) boxAlamatLengkap.classList.toggle('d-none', isAmbil);

        if (isAmbil) {
            if (alamatTextarea && alamatTextarea.value.trim() !== '' && alamatTextarea.value.trim() !== 'Ambil di tempat') {
                savedKirimAddress = alamatTextarea.value;
            }
            if (alamatTextarea) {
                alamatTextarea.required = false;
                alamatTextarea.value = 'Ambil di tempat';
            }
            if (zonaSelect && zonaSelect.tagName === 'SELECT') {
                zonaSelect.required = false;
                zonaSelect.value = '';
            }
            ruteInput.value = 'Ambil Sendiri';
            if (zonaKeteranganText) zonaKeteranganText.textContent = '';
        } else {
            if (alamatTextarea) {
                alamatTextarea.required = true;
                if (alamatTextarea.value.trim() === 'Ambil di tempat') {
                    alamatTextarea.value = savedKirimAddress;
                }
            }
            if (zonaSelect && zonaSelect.tagName === 'SELECT') {
                zonaSelect.required = true;
            }
            syncZonaMetadata();
        }

        updateOrderSummary();
    }

    function syncZonaMetadata() {
        if (caraTerimaInput.value === 'ambil') {
            ruteInput.value = 'Ambil Sendiri';
            if (zonaKeteranganText) zonaKeteranganText.textContent = '';
            return;
        }
        const meta = getSelectedZonaMeta();
        ruteInput.value = meta.rute;
        if (zonaKeteranganText) {
            zonaKeteranganText.textContent = meta.keterangan
                ? 'Cakupan area: ' + meta.keterangan
                : 'Pilih daerah pengiriman untuk melihat ongkir dan cakupan area.';
        }
    }

    function renderSelectedList(selectedItems) {
        selectedItemsList.innerHTML = '';

        if (selectedItems.length === 0) {
            selectedItemsEmpty.classList.remove('d-none');
            selectedItemsList.classList.add('d-none');
            return;
        }

        selectedItemsEmpty.classList.add('d-none');
        selectedItemsList.classList.remove('d-none');

        selectedItems.forEach(function (item) {
            const row = document.createElement('div');
            row.className = 'py-2 border-bottom';

            const top = document.createElement('div');
            top.className = 'd-flex justify-content-between align-items-start gap-2 mb-2';

            const title = document.createElement('div');
            title.className = 'small fw-bold text-dark';
            title.textContent = item.nama;

            const sub = document.createElement('div');
            sub.className = 'small fw-semibold tabular-nums flex-shrink-0';
            sub.style.color = 'var(--sipom-primary)';
            sub.textContent = formatRupiah(item.subtotal);

            top.appendChild(title);
            top.appendChild(sub);

            const bottom = document.createElement('div');
            bottom.className = 'd-flex justify-content-between align-items-center gap-2';

            const qtyGroup = document.createElement('div');
            qtyGroup.className = 'd-inline-flex align-items-center gap-2';

            const decBtn = document.createElement('button');
            decBtn.type = 'button';
            decBtn.className = 'summary-qty-btn';
            decBtn.textContent = '\u2212';
            decBtn.setAttribute('aria-label', 'Kurangi ' + item.nama);
            decBtn.addEventListener('click', function () {
                if (item.qty === 1) {
                    if (!confirm('Hapus menu ini dari pesanan?')) return;
                }
                setMenuQty(item.menuId, item.qty - 1);
            });

            const qtyText = document.createElement('span');
            qtyText.className = 'fw-bold tabular-nums text-center';
            qtyText.style.minWidth = '28px';
            qtyText.textContent = String(item.qty);

            const incBtn = document.createElement('button');
            incBtn.type = 'button';
            incBtn.className = 'summary-qty-btn';
            incBtn.textContent = '+';
            incBtn.disabled = item.qty >= item.max;
            incBtn.setAttribute('aria-label', 'Tambah ' + item.nama);
            incBtn.addEventListener('click', function () {
                setMenuQty(item.menuId, item.qty + 1);
            });

            qtyGroup.appendChild(decBtn);
            qtyGroup.appendChild(qtyText);
            qtyGroup.appendChild(incBtn);

            const removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'summary-remove-btn ms-2';
            removeBtn.textContent = 'Hapus';
            removeBtn.setAttribute('aria-label', 'Hapus ' + item.nama);
            removeBtn.addEventListener('click', function () {
                if (confirm('Hapus menu ini dari pesanan?')) {
                    setMenuQty(item.menuId, 0);
                }
            });

            bottom.appendChild(qtyGroup);
            bottom.appendChild(removeBtn);

            row.appendChild(top);
            row.appendChild(bottom);
            selectedItemsList.appendChild(row);
        });
    }

    function updateOrderSummary() {
        const selectedItems = [];
        let totalPorsi = 0;
        let subtotal = 0;

        qtyInputs.forEach(function (input) {
            const qty = parseInt(input.value, 10) || 0;
            const harga = parseFloat(input.dataset.harga) || 0;
            const max = parseInt(input.dataset.max, 10) || 0;
            const menuId = input.dataset.menuId;

            if (qty > 0) {
                const itemSubtotal = qty * harga;
                totalPorsi += qty;
                subtotal += itemSubtotal;
                selectedItems.push({
                    menuId: menuId,
                    nama: input.dataset.nama || 'Menu',
                    qty: qty,
                    harga: harga,
                    max: max,
                    subtotal: itemSubtotal
                });
            }
        });

        const totalMenuCount = selectedItems.length;
        const countLabel = totalMenuCount + ' Menu \u00b7 ' + totalPorsi + ' Porsi';

        if (step1BarCount) step1BarCount.textContent = countLabel;
        if (step1BarSubtotal) step1BarSubtotal.textContent = formatRupiah(subtotal);

        if (btnNextStep) {
            if (totalPorsi <= 0) {
                btnNextStep.disabled = true;
                btnNextStep.classList.remove('btn-sipom');
                btnNextStep.classList.add('btn-secondary');
                btnNextStep.textContent = 'Pilih menu dulu';
                if (step1BarHint) step1BarHint.textContent = 'Ketuk + Tambah pada menu yang diinginkan';
            } else {
                btnNextStep.disabled = false;
                btnNextStep.classList.remove('btn-secondary');
                btnNextStep.classList.add('btn-sipom');
                btnNextStep.textContent = 'Lanjut: Isi Data & Pengiriman \u2192';
                if (step1BarHint) step1BarHint.textContent = 'Siap lanjut mengisi data & pengiriman';
            }
        }

        headerCountBadge.textContent = countLabel;
        renderSelectedList(selectedItems);

        const isAmbil = caraTerimaInput.value === 'ambil';
        const zonaMeta = getSelectedZonaMeta();
        const belumPilihDaerah = !isAmbil && !zonaMeta.id;
        const isGratisSyarat = totalPorsi > 0 && (totalPorsi >= MIN_PORSI_GRATIS || subtotal >= MIN_SUBTOTAL_GRATIS);

        // Progress Bar Gratis Ongkir saat mode Kirim ke Alamat & totalPorsi > 0
        if (!isAmbil && totalPorsi > 0) {
            freeShippingBox.classList.remove('d-none');
            if (isGratisSyarat) {
                freeShippingBox.classList.add('is-free');
                freeShippingText.textContent = 'Gratis Ongkir aktif!';
                freeShippingPct.textContent = '100%';
                freeShippingFill.style.width = '100%';
            } else {
                freeShippingBox.classList.remove('is-free');
                const sisaPorsi = Math.max(1, MIN_PORSI_GRATIS - totalPorsi);
                const sisaNominal = Math.max(0, MIN_SUBTOTAL_GRATIS - subtotal);
                const pctPorsi = (totalPorsi / MIN_PORSI_GRATIS) * 100;
                const pctNominal = (subtotal / MIN_SUBTOTAL_GRATIS) * 100;
                const pct = Math.min(99, Math.max(8, Math.round(Math.max(pctPorsi, pctNominal))));

                freeShippingText.textContent = 'Tambah ' + sisaPorsi + ' porsi atau ' + formatRupiah(sisaNominal) + ' lagi untuk Gratis Ongkir!';
                freeShippingPct.textContent = pct + '%';
                freeShippingFill.style.width = pct + '%';
            }
        } else {
            freeShippingBox.classList.add('d-none');
        }

        summarySubtotal.textContent = formatRupiah(subtotal);

        if (belumPilihDaerah) {
            badgeGratisOngkir.classList.add('d-none');
            summaryOngkir.textContent = 'Pilih daerah dulu';
            summaryOngkir.classList.remove('text-dark');
            summaryOngkir.classList.add('text-danger');
            summaryTotal.textContent = 'Pilih daerah dulu';
            summaryTotal.style.color = '#930009';
        } else {
            summaryOngkir.classList.remove('text-danger');
            summaryOngkir.classList.add('text-dark');
            summaryTotal.style.color = 'var(--sipom-primary)';

            let ongkir = 0;
            let showGratisBadge = false;

            if (isAmbil) {
                ongkir = 0;
                showGratisBadge = totalPorsi > 0;
            } else if (totalPorsi > 0) {
                if (isGratisSyarat) {
                    ongkir = 0;
                    showGratisBadge = true;
                } else {
                    ongkir = zonaMeta.tarif;
                }
            }

            summaryOngkir.textContent = showGratisBadge ? 'Rp 0' : formatRupiah(ongkir);
            badgeGratisOngkir.classList.toggle('d-none', !showGratisBadge);
            summaryTotal.textContent = formatRupiah(subtotal + ongkir);
        }

        if (btnSubmitOrder) {
            const disableSubmit = totalPorsi <= 0 || belumPilihDaerah;
            btnSubmitOrder.disabled = disableSubmit;
            btnSubmitOrder.classList.toggle('btn-secondary', disableSubmit);
            btnSubmitOrder.classList.toggle('btn-sipom', !disableSubmit);

            if (totalPorsi <= 0) {
                btnSubmitOrder.textContent = 'Pilih menu dulu';
                if (submitHelperText) submitHelperText.textContent = 'Tambahkan minimal 1 menu untuk membuat pesanan.';
            } else if (belumPilihDaerah) {
                btnSubmitOrder.textContent = 'Pilih daerah pengiriman dulu';
                if (submitHelperText) submitHelperText.textContent = 'Silakan pilih daerah pengiriman agar ongkir dan total tagihan tampil.';
            } else {
                btnSubmitOrder.textContent = 'Buat Pesanan PO';
                if (submitHelperText) submitHelperText.textContent = 'Setelah ini Anda langsung mendapat Kode PO dan pilihan pembayaran.';
            }
        }
    }

    document.addEventListener('click', function (event) {
        const actionBtn = event.target.closest('[data-action][data-menu-id]');
        if (actionBtn) {
            const menuId = actionBtn.dataset.menuId;
            const action = actionBtn.dataset.action;
            const input = getQtyInput(menuId);
            const current = input ? (parseInt(input.value, 10) || 0) : 0;

            if (action === 'add') setMenuQty(menuId, 1);
            if (action === 'inc') setMenuQty(menuId, current + 1);
            if (action === 'dec') setMenuQty(menuId, current - 1);
            return;
        }

        const noteBtn = event.target.closest('[data-note-toggle]');
        if (noteBtn) {
            const menuId = noteBtn.dataset.noteToggle;
            const wrap = document.querySelector('[data-note-wrap="' + menuId + '"]');
            if (wrap) {
                const isHidden = wrap.classList.toggle('d-none');
                noteBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                if (!isHidden) {
                    const noteInput = document.getElementById('catatan_' + menuId);
                    if (noteInput) noteInput.focus();
                }
            }
        }
    });

    qtyInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            setMenuQty(input.dataset.menuId, input.value);
        });
    });

    if (btnNextStep) {
        btnNextStep.addEventListener('click', function () {
            if (!btnNextStep.disabled) {
                goToStep(2, true);
            }
        });
    }

    if (btnBackStep) {
        btnBackStep.addEventListener('click', function () {
            goToStep(1, true);
        });
    }

    if (btnEmptyBackStep) {
        btnEmptyBackStep.addEventListener('click', function () {
            goToStep(1, true);
        });
    }

    if (btnModeAmbil) {
        btnModeAmbil.addEventListener('click', function () {
            syncDeliveryMode('ambil');
        });
    }

    if (btnModeKirim) {
        btnModeKirim.addEventListener('click', function () {
            syncDeliveryMode('kirim');
        });
    }

    if (zonaSelect && zonaSelect.tagName === 'SELECT') {
        zonaSelect.addEventListener('change', function () {
            syncZonaMetadata();
            updateOrderSummary();
        });
    }

    if (alamatTextarea) {
        alamatTextarea.addEventListener('input', function () {
            if (caraTerimaInput.value === 'kirim') {
                savedKirimAddress = alamatTextarea.value;
            }
        });
    }

    if (form) {
        form.addEventListener('submit', function () {
            if (caraTerimaInput.value === 'ambil') {
                ruteInput.value = 'Ambil Sendiri';
                if (zonaSelect && zonaSelect.tagName === 'SELECT') {
                    zonaSelect.value = '';
                }
                if (alamatTextarea && alamatTextarea.value.trim() === '') {
                    alamatTextarea.value = 'Ambil di tempat';
                }
            } else {
                syncZonaMetadata();
            }
        });
    }

    // Inisialisasi awal
    qtyInputs.forEach(function (input) {
        const qty = parseInt(input.value, 10) || 0;
        const max = parseInt(input.dataset.max, 10) || 0;
        syncMenuCardState(input.dataset.menuId, qty, max);
    });
    syncDeliveryMode(caraTerimaInput.value === 'ambil' ? 'ambil' : 'kirim');
    goToStep(START_ON_STEP_2 ? 2 : 1, false);
})();
</script>
@endpush