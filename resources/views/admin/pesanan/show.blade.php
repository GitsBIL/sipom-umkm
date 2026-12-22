@extends('layouts.app')

@section('title', 'Detail Pesanan — ' . $pesanan->kode_pesanan)

@section('content')
@php
    $zonaItems = $zonaAktifList ?? collect();

    $statusClass = match ($pesanan->status_pesanan) {
        'Dikonfirmasi' => 'badge-status-dikonfirmasi',
        'Diproses' => 'badge-status-diproses',
        'Selesai' => 'badge-status-selesai',
        'Dibatalkan' => 'badge-status-dibatalkan',
        default => 'badge-status-menunggu',
    };

    $bayarClass = match ($pesanan->status_bayar) {
        'Lunas' => 'badge-bayar-lunas',
        'Menunggu Verifikasi' => 'badge-bayar-verifikasi',
        default => 'badge-bayar-belum',
    };

    $nextStep = match ($pesanan->status_pesanan) {
        'Menunggu Konfirmasi' => [
            'status' => \App\Models\Pesanan::STATUS_DIKONFIRMASI,
            'label' => 'Terima Pesanan',
            'hint' => 'Pesanan akan masuk ke daftar siap dimasak dapur.',
        ],
        'Dikonfirmasi' => [
            'status' => \App\Models\Pesanan::STATUS_DIPROSES,
            'label' => 'Mulai Masak',
            'hint' => 'Tandai pesanan sedang dimasak dan disiapkan di dapur.',
        ],
        'Diproses' => [
            'status' => \App\Models\Pesanan::STATUS_SELESAI,
            'label' => 'Pesanan Selesai',
            'hint' => 'Tandai pesanan sudah selesai diantar atau diambil pelanggan.',
        ],
        default => null,
    };

    $canCancel = ! in_array($pesanan->status_pesanan, [
        \App\Models\Pesanan::STATUS_SELESAI,
        \App\Models\Pesanan::STATUS_DIBATALKAN,
    ], true);

    $subtotalMenu = $pesanan->subtotal_menu ?? (string) $pesanan->total_harga;
    $ongkirNominal = bcadd((string) ($pesanan->biaya_pengiriman ?? '0'), '0', 2);
    $isOngkirGratis = bccomp($ongkirNominal, '0.00', 2) === 0;
    $areaTerkunci = $pesanan->status_bayar !== \App\Models\Pesanan::BAYAR_BELUM;

    $waDigits = preg_replace('/[^0-9]/', '', (string) ($pesanan->pelanggan?->no_wa ?? '')) ?? '';
    $waIntl = str_starts_with($waDigits, '0') ? '62' . substr($waDigits, 1) : $waDigits;

    $initialCaraTerima = old('cara_terima', $pesanan->rute_pengiriman === 'Ambil Sendiri' ? 'ambil' : 'kirim');
    $initialIdZona = (string) old('id_zona', $pesanan->id_zona ?? '');
@endphp

{{-- Header Kode PO & Navigasi Kembali --}}
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 fw-bold font-mono mb-0" style="color: var(--sipom-primary);">{{ $pesanan->kode_pesanan }}</h1>
            <span class="sipom-pill {{ $statusClass }}">{{ $pesanan->status_pesanan }}</span>
            <span class="sipom-pill {{ $bayarClass }}">Bayar: {{ $pesanan->status_bayar }}</span>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Dipesan {{ $pesanan->tanggal_pesan?->format('d/m/Y H:i') }} WIB &middot;
            Tanggal PO: <strong class="text-dark">{{ $pesanan->tanggal_po?->translatedFormat('l, d F Y') }}</strong> &middot;
            {{ $pesanan->id_user ? 'Order WA (' . ($pesanan->user?->nama ?? 'Admin') . ')' : 'Formulir Pelanggan' }}
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.pembayaran.index', ['q' => $pesanan->kode_pesanan]) }}" class="btn btn-sm btn-sipom-outline">
            Cek Pembayaran
        </a>
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn-sm btn-outline-secondary">
            &larr; Daftar Pesanan
        </a>
    </div>
</div>

{{-- =====================================================================
     PRIORITAS 1 (PALING ATAS): UBAH STATUS BERTAHAP (ANTI SALAH KLIK)
     ===================================================================== --}}
<div class="card card-sipom mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="h6 fw-bold mb-0">Ubah Status</h2>
        <span class="small text-muted">Status saat ini: <strong class="text-dark">{{ $pesanan->status_pesanan }}</strong></span>
    </div>
    <div class="card-body p-3 p-sm-4">
        @if ($pesanan->isDibatalkan())
            <div class="cancelled-banner small mb-0">
                <strong>Pesanan Dibatalkan (Final).</strong><br>
                Pesanan ini sudah dibatalkan sehingga tidak dapat diaktifkan kembali. Kuota harian untuk tanggal PO terkait sudah otomatis dikembalikan.
            </div>
        @elseif ($pesanan->status_pesanan === \App\Models\Pesanan::STATUS_SELESAI)
            <div class="p-3 rounded small mb-0" style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
                <strong>Pesanan Selesai.</strong> Seluruh tahapan pesanan ini telah rampung.
            </div>
        @else
            @if ($nextStep)
                <form method="POST"
                      action="{{ route('admin.pesanan.update-status', $pesanan->id_pesanan) }}"
                      class="mb-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_baru" value="{{ $nextStep['status'] }}">

                    <div class="mb-3">
                        <label for="keterangan_status" class="form-label small fw-semibold mb-1">
                            Catatan Tambahan (Opsional)
                        </label>
                        <input type="text"
                               id="keterangan_status"
                               name="keterangan"
                               value="{{ old('keterangan') }}"
                               maxlength="500"
                               class="form-control"
                               placeholder="Misal: pembayaran sudah masuk / mulai dimasak jam 09.00">
                    </div>

                    <button type="submit"
                            class="btn btn-sipom w-100 fw-bold fs-6"
                            style="min-height: 50px;">
                        {{ $nextStep['label'] }}
                    </button>
                    <div class="small text-muted text-center mt-2">
                        {{ $nextStep['hint'] }}
                    </div>
                </form>
            @endif

            @if ($canCancel)
                <div class="pt-3 mt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <div class="small text-muted">
                        Perlu membatalkan pesanan ini? Pembatalan bersifat final dan kuota harian otomatis kembali tersedia.
                    </div>
                    <form method="POST"
                          action="{{ route('admin.pesanan.update-status', $pesanan->id_pesanan) }}"
                          class="flex-shrink-0">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status_baru" value="{{ \App\Models\Pesanan::STATUS_DIBATALKAN }}">
                        <input type="hidden" name="keterangan" value="Pesanan dibatalkan oleh Admin; kuota harian kembali tersedia.">
                        <button type="submit"
                                class="btn btn-sm btn-outline-danger fw-semibold px-3"
                                style="min-height: 40px;"
                                onclick="return confirm('Yakin batalkan pesanan ini? Pembatalan bersifat final dan kuota akan dikembalikan.');">
                            Batalkan Pesanan
                        </button>
                    </form>
                </div>
            @endif
        @endif
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        {{-- RINCIAN PESANAN + ONGKIR JELAS --}}
        <div class="card card-sipom mb-4">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Rincian Pesanan</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th class="text-center" style="width: 68px;">Porsi</th>
                            <th class="text-end" style="width: 115px;">Harga</th>
                            <th class="text-end" style="width: 125px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detailPesanan as $detail)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $detail->menu?->nama_menu ?? '-' }}</div>
                                    @if ($detail->catatan_item)
                                        <div class="small text-muted">Catatan dapur: {{ $detail->catatan_item }}</div>
                                    @endif
                                </td>
                                <td class="text-center tabular-nums fw-semibold">{{ $detail->qty }}</td>
                                <td class="text-end tabular-nums">Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold tabular-nums">Rp {{ number_format((float) $detail->subtotal_harga, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top" style="background-color: var(--sipom-surface-low);">
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>Subtotal Menu</span>
                    <span class="fw-semibold text-dark tabular-nums">Rp {{ number_format((float) $subtotalMenu, 0, ',', '.') }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                    <span>Ongkir ({{ $pesanan->cara_terima_label }})</span>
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

        {{-- RIWAYAT PEMBAYARAN --}}
        <div class="card card-sipom mb-4">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Riwayat Pembayaran</h2>
                <a href="{{ route('admin.pembayaran.index', ['q' => $pesanan->kode_pesanan]) }}" class="small fw-semibold text-decoration-none" style="color: var(--sipom-primary);">
                    Kelola Pembayaran &rarr;
                </a>
            </div>
            <div class="card-body">
                @forelse ($pesanan->pembayaran as $bayar)
                    @php
                        $verifClass = match ($bayar->status_verifikasi) {
                            'Lunas' => 'badge-bayar-lunas',
                            'Ditolak' => 'badge-status-dibatalkan',
                            default => 'badge-bayar-verifikasi',
                        };
                    @endphp
                    <div class="border rounded p-2 px-3 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                        <div>
                            <div class="fw-bold text-dark">
                                {{ $bayar->metode_bayar_label }} &mdash;
                                <span class="tabular-nums">Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}</span>
                            </div>
                            <div class="text-muted tabular-nums">
                                {{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB
                                @if ($bayar->verifikator)
                                    &middot; dicek {{ $bayar->verifikator->nama }}
                                @endif
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if ($bayar->bukti_transfer)
                                <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="btn btn-sm btn-sipom-outline">
                                    Lihat Bukti
                                </a>
                            @endif
                            <span class="sipom-pill {{ $verifClass }}">{{ $bayar->status_verifikasi }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Belum ada pembayaran yang tercatat untuk pesanan ini.</p>
                @endforelse
            </div>
        </div>

        {{-- RIWAYAT PESANAN --}}
        <div class="card card-sipom">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Pesanan</h2>
            </div>
            <div class="card-body">
                @if ($pesanan->logStatusPesanan->isNotEmpty())
                    <ul class="tracking-timeline">
                        @foreach ($pesanan->logStatusPesanan as $log)
                            <li class="tracking-timeline-item">
                                <span class="tracking-timeline-dot" aria-hidden="true"></span>
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-1 small">
                                    <div>
                                        <strong class="text-dark">{{ $log->status_baru }}</strong>
                                        @if ($log->status_sebelumnya && $log->status_sebelumnya !== $log->status_baru)
                                            <span class="text-muted">(dari {{ $log->status_sebelumnya }})</span>
                                        @endif
                                        @if ($log->pengubah)
                                            <span class="text-muted">&middot; oleh {{ $log->pengubah->nama }}</span>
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
                    <p class="text-muted small mb-0">Belum ada riwayat perubahan status.</p>
                @endif
            </div>
        </div>
    </div>

    {{-- KOLOM KANAN: DATA PELANGGAN & PENGIRIMAN --}}
    <div class="col-lg-5">
        <div class="card card-sipom">
            <div class="card-header py-3 d-flex justify-content-between align-items-center gap-2">
                <h2 class="h6 fw-bold mb-0">Data Pelanggan &amp; Pengiriman</h2>
                @if ($waIntl !== '')
                    <a href="https://wa.me/{{ $waIntl }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
                        Chat WA
                    </a>
                @endif
            </div>
            <div class="card-body p-3 p-sm-4">
                @if ($pesanan->isDibatalkan())
                    <dl class="row small mb-0">
                        <dt class="col-4 text-muted">Nama</dt>
                        <dd class="col-8 fw-semibold">{{ $pesanan->pelanggan?->nama_pelanggan ?? '-' }}</dd>
                        <dt class="col-4 text-muted">No. WA</dt>
                        <dd class="col-8 tabular-nums">{{ $pesanan->pelanggan?->no_wa ?? '-' }}</dd>
                        <dt class="col-4 text-muted">Pengiriman</dt>
                        <dd class="col-8">{{ $pesanan->cara_terima_label }}</dd>
                        <dt class="col-4 text-muted">Alamat</dt>
                        <dd class="col-8">{{ $pesanan->pelanggan?->alamat_lengkap ?? '-' }}</dd>
                        <dt class="col-4 text-muted">Catatan</dt>
                        <dd class="col-8 mb-0">{{ $pesanan->catatan_order ?? '-' }}</dd>
                    </dl>
                @else
                    <form method="POST" action="{{ route('admin.pesanan.update-pelanggan', $pesanan->id_pesanan) }}" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="edit_nama_pelanggan" class="form-label small fw-semibold mb-1">Nama Pelanggan</label>
                            <input type="text"
                                   id="edit_nama_pelanggan"
                                   name="nama_pelanggan"
                                   value="{{ old('nama_pelanggan', $pesanan->pelanggan?->nama_pelanggan) }}"
                                   maxlength="100"
                                   class="form-control form-control-sm"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_no_wa" class="form-label small fw-semibold mb-1">Nomor WhatsApp</label>
                            <input type="tel"
                                   id="edit_no_wa"
                                   name="no_wa"
                                   value="{{ old('no_wa', $pesanan->pelanggan?->no_wa) }}"
                                   maxlength="20"
                                   class="form-control form-control-sm tabular-nums"
                                   required>
                        </div>

                        @if ($areaTerkunci)
                            <div class="mb-3">
                                <label class="form-label small fw-semibold mb-1">Area Pengiriman</label>
                                <input type="text" class="form-control form-control-sm bg-light" value="{{ $pesanan->cara_terima_label }}" readonly>
                                <input type="hidden" name="cara_terima" value="{{ $pesanan->rute_pengiriman === 'Ambil Sendiri' ? 'ambil' : 'kirim' }}">
                                <input type="hidden" name="id_zona" value="{{ $pesanan->id_zona ?? '' }}">
                                <input type="hidden" name="rute_pengiriman" value="{{ $pesanan->rute_pengiriman }}">
                                <div class="form-text">
                                    Area pengiriman terkunci karena pembayaran sudah {{ $pesanan->status_bayar }}.
                                </div>
                            </div>
                        @else
                            <div class="mb-3">
                                <label for="edit_cara_terima" class="form-label small fw-semibold mb-1">Cara Terima</label>
                                <select id="edit_cara_terima" name="cara_terima" class="form-select form-select-sm">
                                    <option value="ambil" {{ $initialCaraTerima === 'ambil' ? 'selected' : '' }}>Ambil di Tempat (Rp 0)</option>
                                    <option value="kirim" {{ $initialCaraTerima === 'kirim' ? 'selected' : '' }}>Kirim ke Alamat</option>
                                </select>
                            </div>

                            <div id="editZonaWrap" class="mb-3 {{ $initialCaraTerima === 'kirim' ? '' : 'd-none' }}">
                                <label for="edit_id_zona" class="form-label small fw-semibold mb-1">Daerah Pengiriman</label>
                                <select id="edit_id_zona" name="id_zona" class="form-select form-select-sm">
                                    <option value="">-- Pilih Daerah --</option>
                                    @foreach ($zonaItems as $zona)
                                        <option value="{{ $zona->id_zona }}" {{ $initialIdZona === (string) $zona->id_zona ? 'selected' : '' }}>
                                            {{ $zona->nama_zona }} ({{ $zona->kategori_jarak }}) — {{ $zona->tarif_formatted }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">Mengubah daerah akan menghitung ulang ongkir dan total tagihan otomatis.</div>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="edit_alamat_lengkap" class="form-label small fw-semibold mb-1">Alamat Lengkap</label>
                            <textarea id="edit_alamat_lengkap"
                                      name="alamat_lengkap"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control form-control-sm"
                                      required>{{ old('alamat_lengkap', $pesanan->pelanggan?->alamat_lengkap) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="edit_catatan_order" class="form-label small fw-semibold mb-1">Catatan Pesanan</label>
                            <textarea id="edit_catatan_order"
                                      name="catatan_order"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control form-control-sm">{{ old('catatan_order', $pesanan->catatan_order) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-sipom-outline btn-sm w-100 fw-semibold" style="min-height: 40px;">
                            Simpan Perubahan Data Pengiriman
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const caraSelect = document.getElementById('edit_cara_terima');
    const zonaWrap = document.getElementById('editZonaWrap');
    const zonaSelect = document.getElementById('edit_id_zona');

    function syncEditCara() {
        if (!caraSelect || !zonaWrap) return;
        const isKirim = caraSelect.value === 'kirim';
        zonaWrap.classList.toggle('d-none', !isKirim);
        if (zonaSelect) {
            zonaSelect.required = isKirim;
            if (!isKirim) zonaSelect.value = '';
        }
    }

    if (caraSelect) {
        caraSelect.addEventListener('change', syncEditCara);
        syncEditCara();
    }
})();
</script>
@endpush