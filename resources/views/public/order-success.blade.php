@extends('layouts.public')

@section('title', 'Konfirmasi Pembayaran — ' . $pesanan->kode_pesanan)

@push('styles')
<style>
    .step-thin-bar {
        background-color: var(--sipom-primary);
        color: #FFFFFF;
        border-radius: 0.75rem;
        padding: 0.6rem 0.95rem;
    }

    .metode-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 0.6rem;
    }

    @media (max-width: 575.98px) {
        .metode-grid {
            grid-template-columns: 1fr;
        }
    }

    .metode-card-option {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        gap: 0.35rem;
        padding: 0.8rem 0.65rem;
        min-height: 82px;
        border-radius: 0.85rem;
        border: 2px solid #D1D5DB;
        background-color: #FFFFFF;
        color: var(--sipom-text);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }

    @media (max-width: 575.98px) {
        .metode-card-option {
            flex-direction: row;
            justify-content: flex-start;
            text-align: left;
            min-height: 56px;
            padding: 0.7rem 0.9rem;
            gap: 0.7rem;
        }
    }

    .metode-card-option:hover {
        border-color: var(--sipom-primary);
    }

    .metode-card-option.is-active {
        border-color: var(--sipom-primary);
        background-color: var(--sipom-leaf-soft);
        color: var(--sipom-primary);
        box-shadow: 0 0 0 3px rgba(0, 81, 35, 0.12);
    }

    .metode-card-icon {
        width: 34px;
        height: 34px;
        border-radius: 0.6rem;
        background-color: var(--sipom-surface-low);
        color: var(--sipom-primary);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .metode-card-option.is-active .metode-card-icon {
        background-color: var(--sipom-primary);
        color: #FFFFFF;
    }

    .upload-drop-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        width: 100%;
        min-height: 88px;
        padding: 0.9rem;
        border: 2px dashed var(--sipom-primary);
        border-radius: 0.85rem;
        background-color: var(--sipom-leaf-soft);
        color: var(--sipom-primary);
        font-weight: 700;
        text-align: center;
        cursor: pointer;
    }

    .upload-drop-btn:hover {
        background-color: #D7EEDF;
    }

    .upload-preview-thumb {
        max-height: 170px;
        max-width: 100%;
        border-radius: 0.5rem;
        border: 1px solid #E5E7EB;
        object-fit: contain;
    }
</style>
@endpush

@section('content')
@php
    $metodeOptionsMap = $metodeLabelOptions ?? \App\Models\Pembayaran::metodeLabelOptions();
    $selectedMetode = old('metode_bayar', \App\Models\Pembayaran::METODE_TRANSFER_BANK);
    if (! array_key_exists($selectedMetode, $metodeOptionsMap)) {
        $selectedMetode = array_key_first($metodeOptionsMap) ?? \App\Models\Pembayaran::METODE_TRANSFER_BANK;
    }

    $caraTerimaLabel = $pesanan->cara_terima_label ?? ($pesanan->rute_label ?? $pesanan->rute_pengiriman);
    $subtotalMenu = $pesanan->subtotal_menu ?? (string) $pesanan->total_harga;
    $ongkirNominal = bcadd((string) ($pesanan->biaya_pengiriman ?? '0'), '0', 2);
    $isOngkirGratis = bccomp($ongkirNominal, '0.00', 2) === 0;
    $totalFormatted = 'Rp ' . number_format((float) $pesanan->total_harga, 0, ',', '.');
    $nominalHidden = (int) round((float) $pesanan->total_harga);

    $statusPesananClass = match ($pesanan->status_pesanan) {
        'Dikonfirmasi' => 'badge-status-dikonfirmasi',
        'Diproses' => 'badge-status-diproses',
        'Selesai' => 'badge-status-selesai',
        'Dibatalkan' => 'badge-status-dibatalkan',
        default => 'badge-status-menunggu',
    };

    $statusBayarClass = match ($pesanan->status_bayar) {
        'Lunas' => 'badge-bayar-lunas',
        'Menunggu Verifikasi' => 'badge-bayar-verifikasi',
        default => 'badge-bayar-belum',
    };

    $waSimpanKode = rawurlencode(
        'Kode Pesanan SIPOM-UMKM: ' . $pesanan->kode_pesanan
        . "\nTanggal PO: " . ($pesanan->tanggal_po?->format('d/m/Y') ?? '-')
        . "\nTotal Tagihan: " . $totalFormatted
    );
    $waBantuan = rawurlencode(
        'Halo Admin SIPOM-UMKM, saya butuh bantuan untuk pesanan dengan kode ' . $pesanan->kode_pesanan . '.'
    );
@endphp

<div class="mx-auto" style="max-width: 740px;">
    {{-- Banner 1 Baris Tipis: Langkah 3 dari 3 --}}
    <div class="step-thin-bar d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-bg-light fw-bold" style="color: var(--sipom-primary);">3 / 3</span>
            <span class="fw-bold small">Langkah 3 dari 3: Bayar &amp; Selesai</span>
        </div>
        <div class="small d-flex flex-wrap gap-2" style="color: #E6F4EA;">
            <span>&#10003; Pilih Menu</span>
            <span>&middot;</span>
            <span>&#10003; Data &amp; Pengiriman</span>
        </div>
    </div>

    {{-- PRIORITAS 1 (PALING ATAS): KARTU PEMBAYARAN --}}
    <div class="card card-sipom mb-4">
        <div class="card-body p-3 p-sm-4">
            @if ($pesanan->status_bayar === \App\Models\Pesanan::BAYAR_BELUM && ! $pesanan->isDibatalkan())
                <div class="mb-3 pb-3 border-bottom">
                    <span class="sipom-pill badge-bayar-belum mb-2">Menunggu Pembayaran</span>
                    <h1 class="h3 fw-bold mb-1 tabular-nums" style="color: var(--sipom-primary);">
                        Tinggal Bayar {{ $totalFormatted }}
                    </h1>
                    <p class="small text-muted mb-0">
                        Pilih cara bayar di bawah ini agar pesanan segera kami siapkan.
                    </p>
                </div>

                <form method="POST"
                      action="{{ route('public.payment.upload') }}"
                      enctype="multipart/form-data"
                      id="formKonfirmasiBayar"
                      novalidate>
                    @csrf
                    <input type="hidden" name="kode_pesanan" value="{{ $pesanan->kode_pesanan }}">
                    <input type="hidden" name="no_wa" value="{{ $pesanan->pelanggan?->no_wa }}">
                    <input type="hidden" name="nominal_bayar" value="{{ $nominalHidden }}">

                    {{-- 3 Tombol Kartu Besar Metode Pembayaran --}}
                    <div class="mb-3">
                        <div class="form-label fw-semibold small mb-2">
                            1. Pilih Cara Bayar <span class="text-danger">*</span>
                        </div>
                        <div class="metode-grid" role="radiogroup" aria-label="Pilih metode pembayaran">
                            @foreach ($metodeOptionsMap as $nilaiMetode => $labelMetode)
                                @php
                                    $isChecked = $selectedMetode === $nilaiMetode;
                                    $judulKartu = $nilaiMetode === 'Tunai' ? 'Tunai (COD)' : $nilaiMetode;
                                    $subKartu = match ($nilaiMetode) {
                                        'Transfer Bank' => 'BCA · Upload bukti',
                                        'QRIS' => 'Scan / dari galeri',
                                        default => 'Bayar di tempat',
                                    };
                                @endphp
                                <label class="metode-card-option {{ $isChecked ? 'is-active' : '' }}"
                                       data-metode-card="{{ $nilaiMetode }}">
                                    <input type="radio"
                                           name="metode_bayar"
                                           value="{{ $nilaiMetode }}"
                                           class="visually-hidden metode-radio"
                                           {{ $isChecked ? 'checked' : '' }}
                                           required>
                                    <span class="metode-card-icon" aria-hidden="true">
                                        @if ($nilaiMetode === 'Transfer Bank')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M3 10h18M5 10v8M10 10v8M14 10v8M19 10v8M2 18h20M12 3l9 5H3l9-5z"/>
                                            </svg>
                                        @elseif ($nilaiMetode === 'QRIS')
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3zM19 19h2M14 21h3M21 14v3"/>
                                            </svg>
                                        @else
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>
                                            </svg>
                                        @endif
                                    </span>
                                    <span>
                                        <span class="d-block fw-bold small">{{ $judulKartu }}</span>
                                        <span class="d-block text-muted" style="font-size: 0.74rem;">{{ $subKartu }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('metode_bayar')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Panel Transfer Bank --}}
                    <div id="panelTransferBank" class="payment-channel-card mb-3 {{ $selectedMetode === 'Transfer Bank' ? '' : 'd-none' }}">
                        <div class="small fw-bold text-dark mb-1">Rekening Tujuan Transfer (Demo)</div>
                        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                            <div>
                                <div class="small text-muted">Bank BCA &middot; a.n. SIPOM-UMKM</div>
                                <div class="fw-bold font-mono fs-5 text-dark" id="noRekText">1234-5678-90</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-sipom-outline rounded-pill px-3" style="min-height: 40px;" id="btnCopyRek">
                                Salin No. Rek
                            </button>
                        </div>
                        <div class="small text-muted mt-2">
                            Transfer sebesar <strong class="text-dark tabular-nums">{{ $totalFormatted }}</strong>, lalu unggah foto bukti transfer di bawah ini.
                        </div>
                    </div>

                    {{-- Panel QRIS Offline --}}
                    <div id="panelQris" class="qris-demo-frame mb-3 {{ $selectedMetode === 'QRIS' ? '' : 'd-none' }}">
                        <img src="{{ asset('assets/img/qris-demo.svg') }}"
                             alt="QRIS Demo SIPOM-UMKM"
                             class="img-fluid mx-auto d-block mb-2"
                             style="max-width: 220px;">
                        <div class="mb-2">
                            <a href="{{ asset('assets/img/qris-demo.svg') }}"
                               download="QRIS-SIPOM-UMKM.svg"
                               class="btn btn-sm btn-sipom-outline rounded-pill px-3 d-inline-flex align-items-center gap-2"
                               style="min-height: 40px;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Simpan Gambar QRIS
                            </a>
                        </div>
                        <div class="small text-muted">
                            Buka aplikasi bank / dompet digital (GoPay, OVO, DANA, ShopeePay), lalu pilih gambar QRIS ini dari galeri.
                        </div>
                    </div>

                    {{-- Panel Tunai (COD) --}}
                    <div id="panelTunai" class="cod-info-box mb-3 {{ $selectedMetode === 'Tunai' ? '' : 'd-none' }}">
                        <div class="fw-bold small mb-1">Bayar Tunai di Tempat (COD)</div>
                        <div class="small">
                            Tidak perlu transfer sekarang. Siapkan uang pas sebesar
                            <strong class="tabular-nums">{{ $totalFormatted }}</strong>
                            saat pesanan diambil atau diantar.
                        </div>
                    </div>

                    {{-- Nominal Pembayaran Terkunci --}}
                    <div class="p-3 rounded mb-3 d-flex justify-content-between align-items-center"
                         style="background-color: var(--sipom-surface-low); border: 1px solid #E5E7EB;">
                        <div>
                            <div class="small fw-semibold text-muted">Nominal Pembayaran</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Terkunci sesuai total tagihan</div>
                        </div>
                        <div class="h5 fw-bold mb-0 tabular-nums" style="color: var(--sipom-primary);">
                            {{ $totalFormatted }}
                        </div>
                    </div>
                    @error('nominal_bayar')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    {{-- Upload Bukti Bahasa Indonesia + Preview Foto --}}
                    <div id="buktiUploadWrap" class="mb-4 {{ $selectedMetode === 'Tunai' ? 'd-none' : '' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="form-label fw-semibold small mb-0">2. Foto Bukti Transfer</span>
                            <span class="sipom-pill badge-wajib-upload">Wajib</span>
                        </div>

                        <input type="file"
                               id="bukti_transfer"
                               name="bukti_transfer"
                               accept="image/*,.pdf"
                               class="visually-hidden"
                               {{ $selectedMetode === 'Tunai' ? '' : 'required' }}>

                        <label for="bukti_transfer" class="upload-drop-btn">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span id="uploadBtnText">Pilih Foto Bukti Transfer</span>
                            <span class="small fw-normal text-muted">Format JPG, PNG, atau PDF &middot; Maksimal 2 MB</span>
                        </label>

                        @error('bukti_transfer')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror

                        <div id="buktiPreviewBox" class="border rounded bg-white p-3 mt-2 d-none">
                            <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <div class="small fw-semibold text-dark text-truncate" id="buktiFileName"></div>
                                <span class="badge text-bg-light border text-muted flex-shrink-0" id="buktiFileSize"></span>
                            </div>
                            <div id="buktiImageWrap" class="text-center d-none">
                                <img id="buktiPreviewImg" src="" alt="Pratinjau bukti transfer" class="upload-preview-thumb">
                            </div>
                            <div id="buktiPdfBadge" class="small text-muted d-none">
                                File PDF dipilih dan siap dikirim.
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            id="btnSubmitBayar"
                            class="btn btn-sipom-accent w-100 fw-bold"
                            style="min-height: 48px;">
                        {{ $selectedMetode === 'Tunai' ? 'Konfirmasi Bayar Tunai (COD)' : 'Kirim Bukti Pembayaran' }}
                    </button>
                </form>
            @elseif ($pesanan->status_bayar === \App\Models\Pesanan::BAYAR_MENUNGGU_VERIFIKASI)
                <span class="sipom-pill badge-bayar-verifikasi mb-2">Menunggu Verifikasi</span>
                <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">
                    Konfirmasi Pembayaran Sudah Diterima
                </h1>
                <p class="small text-muted mb-0">
                    Admin sedang memeriksa pembayaran Anda sebesar <strong class="tabular-nums">{{ $totalFormatted }}</strong>.
                </p>
            @elseif ($pesanan->status_bayar === \App\Models\Pesanan::BAYAR_LUNAS)
                <span class="sipom-pill badge-bayar-lunas mb-2">Lunas</span>
                <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">
                    Pembayaran Lunas &mdash; Pesanan Siap Diproses
                </h1>
                <p class="small text-muted mb-0">
                    Terima kasih! Pembayaran sebesar <strong class="tabular-nums">{{ $totalFormatted }}</strong> sudah terverifikasi.
                </p>
            @else
                <div class="cancelled-banner small">
                    <strong>Pesanan Dibatalkan.</strong><br>
                    Pesanan ini telah dibatalkan sehingga tidak memerlukan pembayaran.
                </div>
            @endif
        </div>
    </div>

    {{-- PRIORITAS 2: KARTU KODE & RINGKASAN PESANAN --}}
    <div class="card card-sipom mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h2 class="h6 fw-bold mb-0">Kode &amp; Ringkasan Pesanan</h2>
            <div class="d-flex gap-2 flex-wrap">
                <span class="sipom-pill {{ $statusPesananClass }}">{{ $pesanan->status_pesanan }}</span>
                <span class="sipom-pill {{ $statusBayarClass }}">{{ $pesanan->status_bayar }}</span>
            </div>
        </div>

        <div class="card-body p-3 p-sm-4">
            <div class="kode-po-box mb-4">
                <div class="small fw-semibold text-muted">Kode Pesanan Anda</div>
                <div class="kode-po-value mb-2" id="kodePesananText">{{ $pesanan->kode_pesanan }}</div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button"
                            class="btn btn-sipom btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2"
                            style="min-height: 40px;"
                            id="btnCopyKode">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                        </svg>
                        <span id="btnCopyKodeLabel">Salin Kode</span>
                    </button>

                    <a href="https://wa.me/?text={{ $waSimpanKode }}"
                       target="_blank"
                       rel="noopener"
                       class="btn btn-sipom-outline btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2"
                       style="min-height: 40px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                        </svg>
                        Simpan Kode ke WhatsApp
                    </a>
                </div>
            </div>

            @if ($pesanan->rute_pengiriman === 'Ambil Sendiri')
                <div class="p-3 rounded small mb-4"
                     style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <div>
                            <div class="fw-bold mb-1">Alamat Pengambilan</div>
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
            @endif

            <div class="row g-3 small mb-4">
                <div class="col-sm-6">
                    <span class="text-muted d-block">Nama Pelanggan</span>
                    <strong class="text-dark">{{ $pesanan->pelanggan?->nama_pelanggan ?? '-' }}</strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Nomor WhatsApp</span>
                    <strong class="text-dark tabular-nums">{{ $pesanan->pelanggan?->no_wa ?? '-' }}</strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Tanggal PO</span>
                    <strong class="text-dark">{{ $pesanan->tanggal_po?->translatedFormat('l, d F Y') }}</strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Cara Terima</span>
                    <strong class="text-dark">{{ $caraTerimaLabel }}</strong>
                </div>
            </div>

            <h3 class="h6 fw-bold mb-2">Rincian Menu</h3>
            <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th class="text-center" style="width: 64px;">Porsi</th>
                            <th class="text-end" style="width: 120px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detailPesanan as $detail)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $detail->menu?->nama_menu ?? '-' }}</div>
                                    @if ($detail->catatan_item)
                                        <div class="small text-muted">Catatan: {{ $detail->catatan_item }}</div>
                                    @endif
                                </td>
                                <td class="text-center tabular-nums">{{ $detail->qty }}</td>
                                <td class="text-end fw-semibold tabular-nums">
                                    Rp {{ number_format((float) $detail->subtotal_harga, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="p-3 rounded" style="background-color: var(--sipom-surface-low); border: 1px solid #E5E7EB;">
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>Subtotal Menu</span>
                    <span class="fw-semibold text-dark tabular-nums">Rp {{ number_format((float) $subtotalMenu, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                    <span>Ongkir</span>
                    <span>
                        @if ($isOngkirGratis)
                            <span class="badge-gratis-ongkir">Gratis</span>
                            <span class="fw-semibold text-dark tabular-nums ms-1">Rp 0</span>
                        @else
                            <span class="fw-semibold text-dark tabular-nums">Rp {{ number_format((float) $ongkirNominal, 0, ',', '.') }}</span>
                        @endif
                    </span>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Total Tagihan</span>
                    <span class="h5 fw-bold mb-0 tabular-nums" style="color: var(--sipom-primary);">
                        {{ $totalFormatted }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- PRIORITAS 3 (PALING BAWAH): TOMBOL NAVIGASI & BANTUAN WA --}}
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3 pb-3">
        <div class="d-flex flex-wrap gap-2 w-100 w-sm-auto">
            <a href="{{ route('public.tracking') }}" class="btn btn-sipom px-4 flex-grow-1 flex-sm-grow-0" style="min-height: 44px;">
                Lacak Pesanan
            </a>
            <a href="{{ route('public.home') }}" class="btn btn-sipom-outline px-4 flex-grow-1 flex-sm-grow-0" style="min-height: 44px;">
                Buat Pesanan Lain
            </a>
        </div>

        <a href="https://wa.me/6281200000000?text={{ $waBantuan }}"
           target="_blank"
           rel="noopener"
           class="small text-decoration-none fw-semibold d-inline-flex align-items-center gap-1"
           style="color: var(--sipom-muted);">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
            </svg>
            Butuh bantuan? Chat Admin (WhatsApp)
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function copyText(text, onDone) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(onDone).catch(fallback);
        } else {
            fallback();
        }
        function fallback() {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            try {
                document.execCommand('copy');
                onDone();
            } catch (e) {}
            document.body.removeChild(ta);
        }
    }

    const btnCopyKode = document.getElementById('btnCopyKode');
    const btnCopyKodeLabel = document.getElementById('btnCopyKodeLabel');
    const kodeText = document.getElementById('kodePesananText');
    if (btnCopyKode && kodeText) {
        btnCopyKode.addEventListener('click', function () {
            copyText(kodeText.textContent.trim(), function () {
                if (btnCopyKodeLabel) {
                    btnCopyKodeLabel.textContent = 'Tersalin!';
                    setTimeout(function () { btnCopyKodeLabel.textContent = 'Salin Kode'; }, 2000);
                }
            });
        });
    }

    const btnCopyRek = document.getElementById('btnCopyRek');
    const noRekText = document.getElementById('noRekText');
    if (btnCopyRek && noRekText) {
        btnCopyRek.addEventListener('click', function () {
            const nomor = noRekText.textContent.replace(/[^0-9]/g, '');
            copyText(nomor, function () {
                btnCopyRek.textContent = 'Tersalin!';
                setTimeout(function () { btnCopyRek.textContent = 'Salin No. Rek'; }, 2000);
            });
        });
    }

    // 3 Kartu Metode Pembayaran Dinamis
    const radios = Array.from(document.querySelectorAll('.metode-radio'));
    const cards = Array.from(document.querySelectorAll('[data-metode-card]'));
    const panelTransfer = document.getElementById('panelTransferBank');
    const panelQris = document.getElementById('panelQris');
    const panelTunai = document.getElementById('panelTunai');
    const buktiWrap = document.getElementById('buktiUploadWrap');
    const buktiInput = document.getElementById('bukti_transfer');
    const submitBtn = document.getElementById('btnSubmitBayar');

    function getSelectedMetode() {
        const checked = radios.find(function (r) { return r.checked; });
        return checked ? checked.value : 'Transfer Bank';
    }

    function syncMetodeUI() {
        const val = getSelectedMetode();
        const isTransfer = val === 'Transfer Bank';
        const isQris = val === 'QRIS';
        const isTunai = val === 'Tunai';

        cards.forEach(function (card) {
            card.classList.toggle('is-active', card.dataset.metodeCard === val);
        });

        if (panelTransfer) panelTransfer.classList.toggle('d-none', !isTransfer);
        if (panelQris) panelQris.classList.toggle('d-none', !isQris);
        if (panelTunai) panelTunai.classList.toggle('d-none', !isTunai);

        if (buktiWrap) buktiWrap.classList.toggle('d-none', isTunai);
        if (buktiInput) {
            buktiInput.required = !isTunai;
            if (isTunai) {
                buktiInput.value = '';
                clearPreview();
            }
        }
        if (submitBtn) {
            submitBtn.textContent = isTunai
                ? 'Konfirmasi Bayar Tunai (COD)'
                : 'Kirim Bukti Pembayaran';
        }
    }

    radios.forEach(function (radio) {
        radio.addEventListener('change', syncMetodeUI);
    });

    // Pratinjau Thumbnail Upload Bukti Transfer
    const previewBox = document.getElementById('buktiPreviewBox');
    const fileNameEl = document.getElementById('buktiFileName');
    const fileSizeEl = document.getElementById('buktiFileSize');
    const imgWrap = document.getElementById('buktiImageWrap');
    const imgEl = document.getElementById('buktiPreviewImg');
    const pdfBadge = document.getElementById('buktiPdfBadge');
    const uploadBtnText = document.getElementById('uploadBtnText');
    let previewObjectUrl = null;

    function clearPreview() {
        if (previewObjectUrl) {
            URL.revokeObjectURL(previewObjectUrl);
            previewObjectUrl = null;
        }
        if (previewBox) previewBox.classList.add('d-none');
        if (imgWrap) imgWrap.classList.add('d-none');
        if (pdfBadge) pdfBadge.classList.add('d-none');
        if (imgEl) imgEl.removeAttribute('src');
        if (uploadBtnText) uploadBtnText.textContent = 'Pilih Foto Bukti Transfer';
    }

    if (buktiInput) {
        buktiInput.addEventListener('change', function () {
            clearPreview();
            const file = buktiInput.files && buktiInput.files[0];
            if (!file) return;

            if (uploadBtnText) uploadBtnText.textContent = 'Ganti Foto Bukti Transfer';
            if (fileNameEl) fileNameEl.textContent = file.name;
            if (fileSizeEl) {
                const kb = Math.round(file.size / 1024);
                fileSizeEl.textContent = kb >= 1024 ? (kb / 1024).toFixed(1) + ' MB' : kb + ' KB';
            }
            if (previewBox) previewBox.classList.remove('d-none');

            if (file.type && file.type.startsWith('image/')) {
                previewObjectUrl = URL.createObjectURL(file);
                if (imgEl) imgEl.src = previewObjectUrl;
                if (imgWrap) imgWrap.classList.remove('d-none');
            } else {
                if (pdfBadge) pdfBadge.classList.remove('d-none');
            }
        });
    }

    syncMetodeUI();
})();
</script>
@endpush