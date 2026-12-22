@extends('layouts.public')

@section('title', 'Lacak Pesanan')

@section('content')
@php
    $metodeOptionsMap = $metodeLabelOptions ?? \App\Models\Pembayaran::metodeLabelOptions();
    $selectedMetode = old('metode_bayar', \App\Models\Pembayaran::METODE_TRANSFER_BANK);
    if (! array_key_exists($selectedMetode, $metodeOptionsMap)) {
        $selectedMetode = array_key_first($metodeOptionsMap) ?? \App\Models\Pembayaran::METODE_TRANSFER_BANK;
    }
@endphp

@if (! $pesanan)
    <section class="public-hero-banner mb-4">
        <h1 class="h4 fw-bold mb-1">Lacak Status Pesanan Pre-Order / PO</h1>
        <p class="small mb-0" style="color: rgba(255, 255, 255, 0.9);">
            Masukkan <strong>Kode Pesanan</strong> dan <strong>Nomor WhatsApp</strong> Anda untuk melihat progres dapur dan status pembayaran.
        </p>
    </section>

    <div class="card card-sipom mx-auto" style="max-width: 760px;">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('public.tracking.search') }}" class="row g-3 align-items-end" novalidate>
                @csrf
                <div class="col-md-5">
                    <label for="kode_pesanan" class="form-label fw-semibold small">
                        Kode Pesanan <span class="text-danger">*</span>
                    </label>
                    <input type="text"
                           id="kode_pesanan"
                           name="kode_pesanan"
                           value="{{ $kodeInput }}"
                           maxlength="30"
                           class="form-control font-mono text-uppercase @error('kode_pesanan') is-invalid @enderror"
                           placeholder="Contoh: PO-20261221-A1B2"
                           required
                           autofocus>
                    @error('kode_pesanan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="no_wa" class="form-label fw-semibold small">
                        Nomor WhatsApp <span class="text-danger">*</span>
                    </label>
                    <input type="tel"
                           id="no_wa"
                           name="no_wa"
                           value="{{ $noWaInput }}"
                           maxlength="20"
                           class="form-control tabular-nums @error('no_wa') is-invalid @enderror"
                           placeholder="Contoh: 081234567890"
                           required>
                    @error('no_wa')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sipom w-100 fw-bold">
                        Lacak Pesanan
                    </button>
                </div>
            </form>

            <div class="small text-muted mt-3 pt-3 border-top">
                Demi privasi Anda, detail alamat lengkap tidak ditampilkan di halaman pelacakan publik.
            </div>
        </div>
    </div>
@else
    @php
        $caraTerimaLabel = $pesanan->cara_terima_label ?? ($pesanan->rute_label ?? $pesanan->rute_pengiriman);
        $subtotalMenu = $pesanan->subtotal_menu ?? (string) $pesanan->total_harga;
        $ongkirNominal = bcadd((string) ($pesanan->biaya_pengiriman ?? '0'), '0', 2);
        $isOngkirGratis = bccomp($ongkirNominal, '0.00', 2) === 0;

        $statusKalimat = match ($pesanan->status_pesanan) {
            'Dikonfirmasi' => 'Pesanan sudah dikonfirmasi Admin dan masuk jadwal produksi dapur.',
            'Diproses' => 'Pesanan sedang dimasak dan disiapkan di dapur.',
            'Selesai' => 'Pesanan telah selesai diproses dan diterima pelanggan.',
            'Dibatalkan' => 'Pesanan ini telah dibatalkan.',
            default => 'Pesanan sedang menunggu konfirmasi Admin.',
        };

        $bayarClass = match ($pesanan->status_bayar) {
            'Lunas' => 'badge-bayar-lunas',
            'Menunggu Verifikasi' => 'badge-bayar-verifikasi',
            default => 'badge-bayar-belum',
        };

        $steps = [
            ['status' => 'Menunggu Konfirmasi', 'label' => 'Dipesan'],
            ['status' => 'Dikonfirmasi', 'label' => 'Konfirmasi'],
            ['status' => 'Diproses', 'label' => 'Dimasak'],
            ['status' => 'Selesai', 'label' => 'Selesai'],
        ];
        $statusOrder = ['Menunggu Konfirmasi', 'Dikonfirmasi', 'Diproses', 'Selesai'];
        $currentIndex = array_search($pesanan->status_pesanan, $statusOrder, true);
        $lastRejected = $pesanan->pembayaran->firstWhere('status_verifikasi', 'Ditolak');
        $needPaymentAction = $pesanan->status_bayar === \App\Models\Pesanan::BAYAR_BELUM && ! $pesanan->isDibatalkan();
    @endphp

    <details class="sipom-details mb-3" {{ $errors->has('kode_pesanan') || $errors->has('no_wa') ? 'open' : '' }}>
        <summary>
            <span>Cari pesanan lain &#9662;</span>
            <span class="small fw-normal text-muted font-mono">{{ $pesanan->kode_pesanan }}</span>
        </summary>
        <div class="sipom-details-body">
            <form method="POST" action="{{ route('public.tracking.search') }}" class="row g-2 align-items-end" novalidate>
                @csrf
                <div class="col-md-5">
                    <label for="kode_pesanan" class="form-label fw-semibold small mb-1">Kode Pesanan</label>
                    <input type="text"
                           id="kode_pesanan"
                           name="kode_pesanan"
                           value="{{ $kodeInput }}"
                           maxlength="30"
                           class="form-control form-control-sm font-mono text-uppercase @error('kode_pesanan') is-invalid @enderror"
                           placeholder="Contoh: PO-20261221-A1B2"
                           required>
                    @error('kode_pesanan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label for="no_wa" class="form-label fw-semibold small mb-1">Nomor WhatsApp</label>
                    <input type="tel"
                           id="no_wa"
                           name="no_wa"
                           value="{{ $noWaInput }}"
                           maxlength="20"
                           class="form-control form-control-sm tabular-nums @error('no_wa') is-invalid @enderror"
                           placeholder="08xxxxxxxxxx"
                           required>
                    @error('no_wa')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-sipom btn-sm w-100 fw-semibold">
                        Lacak Pesanan
                    </button>
                </div>
            </form>
        </div>
    </details>

    <div class="row g-4 align-items-start">
        <div class="{{ $needPaymentAction ? 'col-lg-7' : 'col-lg-8 mx-auto' }}">
            {{-- Kartu Status Utama --}}
            <div class="card card-sipom mb-3">
                <div class="card-body p-4">
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-start gap-2 mb-3">
                        <div>
                            <div class="small text-muted">Kode Pesanan</div>
                            <h1 class="h4 fw-bold font-mono mb-1" style="color: var(--sipom-primary);">{{ $pesanan->kode_pesanan }}</h1>
                            <p class="fw-semibold text-dark mb-0">{{ $statusKalimat }}</p>
                        </div>
                        <span class="sipom-pill {{ $bayarClass }} align-self-start">
                            Bayar: {{ $pesanan->status_bayar }}
                        </span>
                    </div>

                    @if ($pesanan->isDibatalkan())
                        <div class="cancelled-banner small mt-3">
                            <strong>Pesanan Dibatalkan</strong><br>
                            Pesanan ini telah dibatalkan dan tidak dilanjutkan ke proses dapur. Jika ingin memesan kembali, silakan buat pesanan baru.
                        </div>
                    @else
                        <div class="tracking-rail-4 mt-3" aria-label="Progres pesanan">
                            @foreach ($steps as $idx => $step)
                                @php
                                    $isDone = $currentIndex !== false && $idx < $currentIndex;
                                    $isCurrent = $currentIndex !== false && $idx === $currentIndex;
                                @endphp
                                <div class="tracking-rail-step {{ $isDone ? 'is-done' : '' }} {{ $isCurrent ? 'is-current' : '' }}">
                                    <span class="tracking-rail-dot">
                                        @if ($isDone || ($isCurrent && $idx === 3))
                                            &#10003;
                                        @else
                                            {{ $idx + 1 }}
                                        @endif
                                    </span>
                                    <span class="tracking-rail-label">{{ $step['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($pesanan->status_bayar === \App\Models\Pesanan::BAYAR_MENUNGGU_VERIFIKASI && ! $pesanan->isDibatalkan())
                        <div class="p-3 rounded small mt-3" style="background-color: var(--st-menunggu-bg); color: var(--st-menunggu-fg);">
                            Konfirmasi pembayaran Anda sudah kami terima dan sedang diperiksa oleh Admin.
                        </div>
                    @elseif ($pesanan->status_bayar === \App\Models\Pesanan::BAYAR_LUNAS && ! $pesanan->isDibatalkan())
                        <div class="p-3 rounded small mt-3" style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary);">
                            Pembayaran telah terverifikasi <strong>Lunas</strong>. Terima kasih telah memesan di SIPOM-UMKM!
                        </div>
                    @endif
                </div>
            </div>

            {{-- Kartu Ringkasan Pesanan Simpel (tanpa alamat_lengkap) --}}
            <div class="card card-sipom mb-3">
                <div class="card-header py-3">
                    <h2 class="h6 fw-bold mb-0">Ringkasan Pesanan</h2>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3 small mb-3">
                        <div class="col-sm-4">
                            <span class="text-muted d-block">Nama Pelanggan</span>
                            <strong class="text-dark">{{ $pesanan->pelanggan?->nama_pelanggan ?? '-' }}</strong>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block">Tanggal PO</span>
                            <strong class="text-dark">{{ $pesanan->tanggal_po?->translatedFormat('d F Y') }}</strong>
                        </div>
                        <div class="col-sm-4">
                            <span class="text-muted d-block">Cara Terima</span>
                            <strong class="text-dark">{{ $caraTerimaLabel }}</strong>
                        </div>
                    </div>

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
                                                <div class="small text-muted">Catatan dapur: {{ $detail->catatan_item }}</div>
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
                                Rp {{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Riwayat Status & Detail Pembayaran dalam Dropdown <details> --}}
            <details class="sipom-details">
                <summary>
                    <span>Lihat riwayat &amp; detail pembayaran &#9662;</span>
                    <span class="small fw-normal text-muted">{{ $pesanan->logStatusPesanan->count() }} catatan</span>
                </summary>
                <div class="sipom-details-body">
                    <h3 class="h6 fw-bold mb-3">Riwayat Perubahan Status</h3>
                    @if ($pesanan->logStatusPesanan->isNotEmpty())
                        <ul class="tracking-timeline mb-4">
                            @foreach ($pesanan->logStatusPesanan as $log)
                                <li class="tracking-timeline-item">
                                    <span class="tracking-timeline-dot" aria-hidden="true"></span>
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-1 small">
                                        <div>
                                            <strong class="text-dark">{{ $log->status_baru }}</strong>
                                            @if ($log->status_sebelumnya)
                                                <span class="text-muted">(dari {{ $log->status_sebelumnya }})</span>
                                            @endif
                                            @if ($log->keterangan)
                                                <div class="text-muted">{{ $log->keterangan }}</div>
                                            @endif
                                        </div>
                                        <span class="text-muted tabular-nums flex-shrink-0">
                                            {{ $log->waktu_ubah?->format('d/m/Y H:i') }} WIB
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="small text-muted mb-4">Belum ada riwayat perubahan status.</p>
                    @endif

                    <h3 class="h6 fw-bold mb-2">Riwayat Pembayaran</h3>
                    @if ($pesanan->pembayaran->isNotEmpty())
                        <div class="d-flex flex-column gap-2">
                            @foreach ($pesanan->pembayaran as $bayar)
                                @php
                                    $verifClass = match ($bayar->status_verifikasi) {
                                        'Lunas' => 'badge-bayar-lunas',
                                        'Ditolak' => 'badge-status-dibatalkan',
                                        default => 'badge-bayar-verifikasi',
                                    };
                                @endphp
                                <div class="border rounded p-2 px-3 small d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <div class="fw-semibold text-dark">
                                            {{ $bayar->metode_bayar_label }} &mdash;
                                            <span class="tabular-nums">Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="text-muted tabular-nums">{{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB</div>
                                    </div>
                                    <span class="sipom-pill {{ $verifClass }}">{{ $bayar->status_verifikasi }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="small text-muted mb-0">Belum ada catatan pembayaran yang masuk.</p>
                    @endif
                </div>
            </details>
        </div>

        @if ($needPaymentAction)
            <div class="col-lg-5">
                <div class="card card-sipom sticky-summary-card">
                    <div class="card-header py-3">
                        <h2 class="h6 fw-bold mb-0">Konfirmasi Pembayaran</h2>
                    </div>
                    <div class="card-body p-4">
                        @if ($lastRejected)
                            <div class="p-3 rounded small mb-3" style="background-color: var(--st-menunggu-bg); color: var(--st-menunggu-fg);">
                                <strong>Bukti Sebelumnya Ditolak.</strong><br>
                                Silakan unggah ulang bukti pembayaran yang jelas atau pilih metode pembayaran yang sesuai.
                            </div>
                        @endif

                        <form method="POST"
                              action="{{ route('public.payment.upload') }}"
                              enctype="multipart/form-data"
                              id="formTrackBayar"
                              novalidate>
                            @csrf
                            <input type="hidden" name="kode_pesanan" value="{{ $pesanan->kode_pesanan }}">
                            <input type="hidden" name="no_wa" value="{{ $pesanan->pelanggan?->no_wa }}">

                            <div class="mb-3">
                                <label for="metode_bayar_track" class="form-label fw-semibold small">
                                    Pilih Metode Pembayaran <span class="text-danger">*</span>
                                </label>
                                <select id="metode_bayar_track"
                                        name="metode_bayar"
                                        class="form-select @error('metode_bayar') is-invalid @enderror"
                                        required>
                                    @foreach ($metodeOptionsMap as $nilaiMetode => $labelMetode)
                                        <option value="{{ $nilaiMetode }}" {{ $selectedMetode === $nilaiMetode ? 'selected' : '' }}>
                                            {{ $labelMetode }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('metode_bayar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="trackPanelTransfer" class="payment-channel-card mb-3 {{ $selectedMetode === 'Transfer Bank' ? '' : 'd-none' }}">
                                <div class="small fw-bold text-dark mb-1">Rekening Tujuan Transfer (Demo)</div>
                                <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
                                    <div>
                                        <div class="small text-muted">Bank BCA &middot; a.n. SIPOM-UMKM</div>
                                        <div class="fw-bold font-mono fs-6 text-dark" id="trackNoRekText">1234-5678-90</div>
                                    </div>
                                    <button type="button"
                                            class="btn btn-sm btn-sipom-outline rounded-pill px-3"
                                            id="btnTrackCopyRek">
                                        Salin No. Rek
                                    </button>
                                </div>
                            </div>

                            <div id="trackPanelQris" class="qris-demo-frame mb-3 {{ $selectedMetode === 'QRIS' ? '' : 'd-none' }}">
                                <img src="{{ asset('assets/img/qris-demo.svg') }}"
                                     alt="QRIS Demo SIPOM-UMKM"
                                     class="img-fluid mx-auto d-block mb-2"
                                     style="max-width: 230px;">
                                <div class="small text-muted">
                                    Scan menggunakan GoPay, OVO, DANA, ShopeePay, atau semua aplikasi m-Banking.
                                </div>
                            </div>

                            <div id="trackPanelTunai" class="cod-info-box mb-3 {{ $selectedMetode === 'Tunai' ? '' : 'd-none' }}">
                                <div class="fw-bold small mb-1">Bayar di Tempat (COD)</div>
                                <div class="small">
                                    Tidak perlu transfer sekarang. Siapkan uang pas sebesar
                                    <strong class="tabular-nums">Rp {{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}</strong>
                                    saat pesanan diambil atau diantar.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="nominal_bayar_track" class="form-label fw-semibold small">
                                    Nominal Pembayaran (Rp) <span class="text-danger">*</span>
                                </label>
                                <input type="number"
                                       id="nominal_bayar_track"
                                       name="nominal_bayar"
                                       value="{{ old('nominal_bayar', (string) (float) $pesanan->total_harga) }}"
                                       min="1"
                                       step="100"
                                       class="form-control tabular-nums @error('nominal_bayar') is-invalid @enderror"
                                       required>
                                @error('nominal_bayar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div id="trackBuktiWrap" class="mb-4 {{ $selectedMetode === 'Tunai' ? 'd-none' : '' }}">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="bukti_transfer_track" class="form-label fw-semibold small mb-0">
                                        Unggah Bukti Pembayaran
                                    </label>
                                    <span class="sipom-pill badge-wajib-upload">Wajib</span>
                                </div>
                                <input type="file"
                                       id="bukti_transfer_track"
                                       name="bukti_transfer"
                                       accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                                       class="form-control @error('bukti_transfer') is-invalid @enderror"
                                       {{ $selectedMetode === 'Tunai' ? '' : 'required' }}>
                                @error('bukti_transfer')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Format JPG, JPEG, PNG, atau PDF. Maksimal 2 MB.</div>
                            </div>

                            <button type="submit" id="btnTrackSubmitBayar" class="btn btn-sipom-accent w-100 py-2 fw-bold">
                                {{ $selectedMetode === 'Tunai' ? 'Konfirmasi Bayar Tunai (COD)' : 'Kirim Bukti Pembayaran' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    const btnCopyRek = document.getElementById('btnTrackCopyRek');
    const noRekText = document.getElementById('trackNoRekText');
    if (btnCopyRek && noRekText) {
        btnCopyRek.addEventListener('click', function () {
            const cleanNum = noRekText.textContent.replace(/[^0-9]/g, '');
            function done() {
                btnCopyRek.textContent = 'Tersalin!';
                setTimeout(function () {
                    btnCopyRek.textContent = 'Salin No. Rek';
                }, 2000);
            }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(cleanNum).then(done).catch(fallbackCopy);
            } else {
                fallbackCopy();
            }
            function fallbackCopy() {
                const temp = document.createElement('textarea');
                temp.value = cleanNum;
                temp.style.position = 'fixed';
                temp.style.opacity = '0';
                document.body.appendChild(temp);
                temp.focus();
                temp.select();
                try {
                    document.execCommand('copy');
                    done();
                } catch (err) {
                    // Abaikan jika browser membatasi clipboard
                }
                document.body.removeChild(temp);
            }
        });
    }

    const metodeSelect = document.getElementById('metode_bayar_track');
    const panelTransfer = document.getElementById('trackPanelTransfer');
    const panelQris = document.getElementById('trackPanelQris');
    const panelTunai = document.getElementById('trackPanelTunai');
    const buktiWrap = document.getElementById('trackBuktiWrap');
    const buktiInput = document.getElementById('bukti_transfer_track');
    const submitBtn = document.getElementById('btnTrackSubmitBayar');

    function syncTrackMetode() {
        if (!metodeSelect) return;
        const val = metodeSelect.value;
        const isTransfer = val === 'Transfer Bank';
        const isQris = val === 'QRIS';
        const isTunai = val === 'Tunai';

        if (panelTransfer) panelTransfer.classList.toggle('d-none', !isTransfer);
        if (panelQris) panelQris.classList.toggle('d-none', !isQris);
        if (panelTunai) panelTunai.classList.toggle('d-none', !isTunai);

        if (buktiWrap) buktiWrap.classList.toggle('d-none', isTunai);
        if (buktiInput) {
            buktiInput.required = !isTunai;
            if (isTunai) {
                buktiInput.value = '';
            }
        }
        if (submitBtn) {
            submitBtn.textContent = isTunai
                ? 'Konfirmasi Bayar Tunai (COD)'
                : 'Kirim Bukti Pembayaran';
        }
    }

    if (metodeSelect) {
        metodeSelect.addEventListener('change', syncTrackMetode);
        syncTrackMetode();
    }
})();
</script>
@endpush