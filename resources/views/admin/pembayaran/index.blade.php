@extends('layouts.app')

@section('title', 'Validasi Pembayaran')

@push('styles')
<style>
    .admin-upload-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        width: 100%;
        min-height: 40px;
        padding: 0.45rem 0.75rem;
        border: 1.5px dashed var(--sipom-primary);
        border-radius: 0.55rem;
        background-color: var(--sipom-leaf-soft);
        color: var(--sipom-primary);
        font-size: 0.84rem;
        font-weight: 700;
        cursor: pointer;
    }

    .admin-upload-btn:hover {
        background-color: #D7EEDF;
    }

    .mobile-bukti-frame {
        background-color: #F3F4F6;
        border: 1px solid #E5E7EB;
        border-radius: 0.75rem;
        padding: 0.5rem;
        text-align: center;
    }

    .mobile-bukti-img {
        width: 100%;
        max-height: 250px;
        object-fit: contain;
        border-radius: 0.5rem;
        background-color: #FFFFFF;
    }
</style>
@endpush

@section('content')
@php
    $metodeLabels = \App\Models\Pembayaran::metodeLabelOptions();
    $totalSemua = (int) $countMenunggu + (int) $countLunas + (int) $countDitolak;
    $showManualForm = $errors->has('id_pesanan')
        || $errors->has('metode_bayar')
        || $errors->has('nominal_bayar')
        || $errors->has('bukti_transfer');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Validasi Pembayaran</h1>
        <p class="text-muted small mb-0">
            Cek bukti transfer atau konfirmasi Tunai (COD), lalu klik Terima (Lunas) atau Tolak.
        </p>
    </div>
    <button type="button"
            class="btn btn-sipom btn-sm d-inline-flex align-items-center gap-2 align-self-start align-self-md-center"
            data-bs-toggle="collapse"
            data-bs-target="#formBayarManual">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Catat Bayar WA / COD
    </button>
</div>

{{-- Form Catat Pembayaran Langsung (Order WA / Tunai COD) --}}
<div class="collapse mb-3 {{ $showManualForm ? 'show' : '' }}" id="formBayarManual">
    <div class="card card-sipom" style="border-color: var(--sipom-primary);">
        <div class="card-header py-3">
            <h2 class="h6 fw-bold mb-0">Catat &amp; Tandai Lunas Pembayaran Langsung (WA / COD)</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.pembayaran.store-manual') }}" enctype="multipart/form-data" class="row g-3 align-items-end" novalidate>
                @csrf
                <div class="col-md-4">
                    <label for="id_pesanan_manual" class="form-label fw-semibold small mb-1">
                        Pilih Pesanan Belum Bayar <span class="text-danger">*</span>
                    </label>
                    <select id="id_pesanan_manual" name="id_pesanan" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Kode PO --</option>
                        @foreach ($pesananBelumBayar as $ord)
                            <option value="{{ $ord->id_pesanan }}"
                                    data-total="{{ (int) round((float) $ord->total_harga) }}"
                                    {{ (string) old('id_pesanan') === (string) $ord->id_pesanan ? 'selected' : '' }}>
                                {{ $ord->kode_pesanan }} — {{ $ord->pelanggan?->nama_pelanggan }} (Rp {{ number_format((float) $ord->total_harga, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="metode_bayar_manual" class="form-label fw-semibold small mb-1">
                        Metode Bayar <span class="text-danger">*</span>
                    </label>
                    <select id="metode_bayar_manual" name="metode_bayar" class="form-select form-select-sm" required>
                        @foreach ($metodeLabels as $nilai => $label)
                            <option value="{{ $nilai }}" {{ old('metode_bayar', 'Tunai') === $nilai ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="nominal_bayar_manual" class="form-label fw-semibold small mb-1">
                        Nominal (Rp) <span class="text-danger">*</span>
                    </label>
                    <input type="number"
                           id="nominal_bayar_manual"
                           name="nominal_bayar"
                           value="{{ old('nominal_bayar') }}"
                           min="1"
                           step="100"
                           class="form-control form-control-sm tabular-nums"
                           required>
                </div>

                <div class="col-md-3" id="manualBuktiCol">
                    <label class="form-label fw-semibold small mb-1 d-block">
                        Foto Bukti <span class="text-danger">*</span>
                    </label>
                    <input type="file"
                           id="bukti_transfer_manual"
                           name="bukti_transfer"
                           accept="image/*,.pdf"
                           class="visually-hidden">
                    <label for="bukti_transfer_manual" class="admin-upload-btn" id="manualUploadLabel">
                        Pilih Foto Bukti
                    </label>
                </div>

                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="small text-muted" id="manualUploadInfo">
                        Untuk pembayaran Tunai (COD), foto bukti tidak diperlukan.
                    </span>
                    <button type="submit" class="btn btn-sipom btn-sm px-3">Simpan &amp; Tandai Lunas</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Tab Status --}}
<div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Pilihan status pembayaran">
    <a href="{{ route('admin.pembayaran.index', ['status' => 'Menunggu Verifikasi', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill {{ $status === 'Menunggu Verifikasi' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Menunggu Verifikasi
        <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ $countMenunggu }}</span>
    </a>
    <a href="{{ route('admin.pembayaran.index', ['status' => 'Lunas', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill {{ $status === 'Lunas' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Lunas
        <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ $countLunas }}</span>
    </a>
    <a href="{{ route('admin.pembayaran.index', ['status' => 'Ditolak', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill {{ $status === 'Ditolak' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Ditolak
        <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ $countDitolak }}</span>
    </a>
    <a href="{{ route('admin.pembayaran.index', ['status' => 'all', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill {{ $status === 'all' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Semua
        <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ $totalSemua }}</span>
    </a>
</div>

{{-- Pencarian --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-8">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Kode PO, Nama Pelanggan, atau No. WA</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control form-control-sm"
                       placeholder="Ketik Kode PO, nama, atau nomor WA...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Tampilkan</button>
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-outline-secondary btn-sm text-nowrap">Hapus Pilihan</a>
            </div>
        </form>
    </div>
</div>

{{-- TAMPILAN HP (< 768px): KARTU VALIDASI SATU LAYAR (FOTO LANGSUNG TERLIHAT) --}}
<div class="d-md-none">
    @forelse ($pembayaranList as $bayar)
        @php
            $verifClass = match ($bayar->status_verifikasi) {
                'Lunas' => 'badge-bayar-lunas',
                'Ditolak' => 'badge-status-dibatalkan',
                default => 'badge-bayar-verifikasi',
            };
            $isPdf = $bayar->bukti_transfer && str_ends_with(strtolower($bayar->bukti_transfer), '.pdf');
            $tagihanOrder = (string) ($bayar->pesanan?->total_harga ?? '0.00');
            $nominalSama = bccomp(bcadd((string) $bayar->nominal_bayar, '0', 2), bcadd($tagihanOrder, '0', 2), 2) === 0;
        @endphp
        <div class="card card-sipom mb-3">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="fw-bold text-dark text-truncate">{{ $bayar->pesanan?->pelanggan?->nama_pelanggan ?? '-' }}</div>
                        @if ($bayar->pesanan)
                            <a href="{{ route('admin.pesanan.show', $bayar->pesanan->id_pesanan) }}"
                               class="font-mono small fw-bold text-decoration-none"
                               style="color: var(--sipom-primary);">
                                {{ $bayar->pesanan->kode_pesanan }}
                            </a>
                        @endif
                        <div class="small text-muted tabular-nums">
                            {{ $bayar->metode_bayar_label }} &middot; {{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB
                        </div>
                    </div>
                    <span class="sipom-pill {{ $verifClass }} flex-shrink-0">{{ $bayar->status_verifikasi }}</span>
                </div>

                {{-- Foto Bukti Langsung Terlihat --}}
                <div class="mobile-bukti-frame mb-3">
                    @if ($bayar->bukti_transfer && ! $isPdf)
                        <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="d-block">
                            <img src="{{ route('pembayaran.bukti', $bayar) }}"
                                 alt="Bukti bayar {{ $bayar->pesanan?->kode_pesanan }}"
                                 class="mobile-bukti-img">
                        </a>
                        <div class="small text-muted mt-1">Ketuk foto untuk memperbesar</div>
                    @elseif ($bayar->bukti_transfer && $isPdf)
                        <div class="py-3">
                            <div class="small text-muted mb-2">Bukti berupa file PDF</div>
                            <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="btn btn-sm btn-sipom-outline">
                                Buka File PDF
                            </a>
                        </div>
                    @elseif ($bayar->metode_bayar === \App\Models\Pembayaran::METODE_TUNAI)
                        <div class="py-2">
                            <span class="sipom-pill badge-kuota-aman">Tunai / COD</span>
                            <div class="small text-muted mt-1">Pembayaran langsung saat diambil / diantar</div>
                        </div>
                    @else
                        <div class="py-2 small text-muted">Tidak ada foto bukti terlampir</div>
                    @endif
                </div>

                {{-- Perbandingan Nominal Bayar vs Total Tagihan --}}
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 rounded border bg-light text-center">
                            <div class="text-muted" style="font-size: 0.72rem;">Nominal Bayar</div>
                            <div class="fw-bold tabular-nums text-dark">
                                Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 rounded border text-center" style="background-color: {{ $nominalSama ? '#E6F4EA' : '#FFDAD5' }};">
                            <div style="font-size: 0.72rem; color: {{ $nominalSama ? '#005123' : '#930009' }};">
                                Total Tagihan ({{ $nominalSama ? 'Sesuai' : 'Beda' }})
                            </div>
                            <div class="fw-bold tabular-nums" style="color: {{ $nominalSama ? '#005123' : '#930009' }};">
                                Rp {{ number_format((float) $tagihanOrder, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 2 Tombol Besar Terima & Tolak --}}
                @if ($bayar->status_verifikasi === \App\Models\Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
                    <div class="row g-2">
                        <div class="col-7">
                            <form method="POST"
                                  action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                  onsubmit="return confirm('Terima pembayaran {{ e($bayar->pesanan?->kode_pesanan) }} dan tandai LUNAS?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="aksi" value="lunas">
                                <button type="submit" class="btn btn-sipom w-100 fw-bold" style="min-height: 46px;">
                                    Terima (Lunas)
                                </button>
                            </form>
                        </div>
                        <div class="col-5">
                            <button type="button"
                                    class="btn btn-outline-danger w-100 fw-bold btn-open-tolak"
                                    style="min-height: 46px;"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalTolakBayar"
                                    data-action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                    data-kode="{{ $bayar->pesanan?->kode_pesanan ?? '-' }}">
                                Tolak
                            </button>
                        </div>
                    </div>
                @elseif ($bayar->verifikator)
                    <div class="small text-muted text-center">
                        Dicek oleh {{ $bayar->verifikator->nama }}
                    </div>
                @endif
            </div>
        </div>
    @empty
        <div class="card card-sipom mb-3">
            <div class="card-body text-center text-muted py-4">
                Belum ada data pembayaran pada pilihan saat ini.
            </div>
        </div>
    @endforelse
</div>

{{-- TAMPILAN DESKTOP (>= 768px): TABEL RAPI --}}
<div class="card card-sipom d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode PO</th>
                    <th>Pelanggan &amp; WA</th>
                    <th>Metode Bayar</th>
                    <th class="text-end">Bayar / Tagihan</th>
                    <th>Tanggal Bayar</th>
                    <th class="text-center">Bukti Transfer</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 215px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pembayaranList as $bayar)
                    @php
                        $verifClass = match ($bayar->status_verifikasi) {
                            'Lunas' => 'badge-bayar-lunas',
                            'Ditolak' => 'badge-status-dibatalkan',
                            default => 'badge-bayar-verifikasi',
                        };
                        $isPdf = $bayar->bukti_transfer && str_ends_with(strtolower($bayar->bukti_transfer), '.pdf');
                    @endphp
                    <tr>
                        <td>
                            @if ($bayar->pesanan)
                                <a href="{{ route('admin.pesanan.show', $bayar->pesanan->id_pesanan) }}"
                                   class="font-mono fw-bold text-decoration-none"
                                   style="color: var(--sipom-primary);">
                                    {{ $bayar->pesanan->kode_pesanan }}
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $bayar->pesanan?->pelanggan?->nama_pelanggan ?? '-' }}</div>
                            <div class="small text-muted tabular-nums">{{ $bayar->pesanan?->pelanggan?->no_wa ?? '-' }}</div>
                        </td>
                        <td class="small fw-semibold">{{ $bayar->metode_bayar_label }}</td>
                        <td class="text-end tabular-nums">
                            <div class="fw-bold">Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}</div>
                            <div class="small text-muted">
                                Tagihan: Rp {{ number_format((float) ($bayar->pesanan?->total_harga ?? 0), 0, ',', '.') }}
                            </div>
                        </td>
                        <td class="small text-nowrap tabular-nums">
                            {{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB
                        </td>
                        <td class="text-center">
                            @if ($bayar->bukti_transfer)
                                <button type="button"
                                        class="btn btn-sm btn-sipom-outline btn-lihat-bukti"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPreviewBukti"
                                        data-url="{{ route('pembayaran.bukti', $bayar) }}"
                                        data-kode="{{ $bayar->pesanan?->kode_pesanan ?? '-' }}"
                                        data-pdf="{{ $isPdf ? '1' : '0' }}">
                                    Lihat Bukti
                                </button>
                            @elseif ($bayar->metode_bayar === \App\Models\Pembayaran::METODE_TUNAI)
                                <span class="sipom-pill badge-kuota-aman">Tunai / COD</span>
                            @else
                                <span class="small text-muted">Tanpa File</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="sipom-pill {{ $verifClass }}">{{ $bayar->status_verifikasi }}</span>
                            @if ($bayar->verifikator)
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">oleh {{ $bayar->verifikator->nama }}</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($bayar->status_verifikasi === \App\Models\Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
                                <div class="d-inline-flex gap-1">
                                    <form method="POST"
                                          action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Terima pembayaran {{ e($bayar->pesanan?->kode_pesanan) }} dan tandai LUNAS?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aksi" value="lunas">
                                        <button type="submit" class="btn btn-sm btn-sipom">Terima (Lunas)</button>
                                    </form>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-open-tolak"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalTolakBayar"
                                            data-action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                            data-kode="{{ $bayar->pesanan?->kode_pesanan ?? '-' }}">
                                        Tolak
                                    </button>
                                </div>
                            @else
                                <span class="small text-muted">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada data pembayaran pada pilihan saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($pembayaranList->hasPages())
    <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <small class="text-muted">
            Menampilkan {{ $pembayaranList->firstItem() }}–{{ $pembayaranList->lastItem() }} dari {{ $pembayaranList->total() }} pembayaran
        </small>
        <div>
            {{ $pembayaranList->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif

{{-- Modal Pratinjau Bukti Transfer (Desktop) --}}
<div class="modal fade" id="modalPreviewBukti" tabindex="-1" aria-labelledby="modalPreviewBuktiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold" id="modalPreviewBuktiLabel">Bukti Pembayaran</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img id="previewBuktiImg" src="" alt="Bukti transfer pelanggan" class="img-fluid rounded border d-none" style="max-height: 70vh;">
                <div id="previewBuktiPdfWrap" class="py-4 d-none">
                    <p class="small text-muted mb-3">File bukti berbentuk dokumen PDF.</p>
                    <a id="previewBuktiPdfLink" href="#" target="_blank" rel="noopener" class="btn btn-sipom btn-sm">
                        Buka PDF di Tab Baru
                    </a>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <a id="previewBuktiOpenTab" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-sipom-outline">
                    Buka Ukuran Penuh
                </a>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- Modal Tolak Pembayaran dengan Alasan Singkat --}}
<div class="modal fade" id="modalTolakBayar" tabindex="-1" aria-labelledby="modalTolakBayarLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="#" id="formTolakBayar">
                @csrf
                @method('PATCH')
                <input type="hidden" name="aksi" value="tolak">

                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold text-danger" id="modalTolakBayarLabel">Tolak Bukti Pembayaran</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Anda akan menolak bukti pembayaran untuk pesanan <strong class="font-mono text-dark" id="tolakKodeText">-</strong>.
                        Status pembayaran pesanan akan kembali ke <strong>Belum Bayar</strong> agar pelanggan dapat mengirim ulang bukti yang sesuai.
                    </p>
                    <div>
                        <label for="alasan_tolak" class="form-label fw-semibold small">Alasan Penolakan Singkat</label>
                        <input type="text"
                               id="alasan_tolak"
                               name="alasan_tolak"
                               maxlength="255"
                               class="form-control"
                               placeholder="Contoh: foto buram / nominal transfer belum sesuai"
                               required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-danger fw-semibold">Ya, Tolak Bukti</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const orderSelect = document.getElementById('id_pesanan_manual');
    const nominalInput = document.getElementById('nominal_bayar_manual');
    const metodeSelect = document.getElementById('metode_bayar_manual');
    const buktiCol = document.getElementById('manualBuktiCol');
    const buktiInput = document.getElementById('bukti_transfer_manual');
    const uploadLabel = document.getElementById('manualUploadLabel');
    const uploadInfo = document.getElementById('manualUploadInfo');

    if (orderSelect && nominalInput) {
        orderSelect.addEventListener('change', function () {
            const opt = orderSelect.options[orderSelect.selectedIndex];
            if (opt && opt.dataset.total) nominalInput.value = opt.dataset.total;
        });
    }

    function syncManualMetode() {
        if (!metodeSelect || !buktiCol) return;
        const isTunai = metodeSelect.value === 'Tunai';
        buktiCol.classList.toggle('d-none', isTunai);
        if (buktiInput) {
            buktiInput.required = !isTunai;
            if (isTunai) {
                buktiInput.value = '';
                if (uploadLabel) uploadLabel.textContent = 'Pilih Foto Bukti';
            }
        }
        if (uploadInfo) {
            uploadInfo.textContent = isTunai
                ? 'Untuk pembayaran Tunai (COD), foto bukti tidak diperlukan.'
                : 'Wajib unggah foto bukti transfer (JPG, PNG, atau PDF maks. 2 MB).';
        }
    }

    if (metodeSelect) {
        metodeSelect.addEventListener('change', syncManualMetode);
        syncManualMetode();
    }

    if (buktiInput) {
        buktiInput.addEventListener('change', function () {
            const file = buktiInput.files && buktiInput.files[0];
            if (uploadLabel) uploadLabel.textContent = file ? 'File: ' + file.name : 'Pilih Foto Bukti';
        });
    }

    const previewTitle = document.getElementById('modalPreviewBuktiLabel');
    const previewImg = document.getElementById('previewBuktiImg');
    const previewPdfWrap = document.getElementById('previewBuktiPdfWrap');
    const previewPdfLink = document.getElementById('previewBuktiPdfLink');
    const previewOpenTab = document.getElementById('previewBuktiOpenTab');

    document.querySelectorAll('.btn-lihat-bukti').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url = btn.dataset.url;
            const kode = btn.dataset.kode || '-';
            const isPdf = btn.dataset.pdf === '1';

            if (previewTitle) previewTitle.textContent = 'Bukti Pembayaran — ' + kode;
            if (previewOpenTab) previewOpenTab.href = url;

            if (isPdf) {
                if (previewImg) {
                    previewImg.classList.add('d-none');
                    previewImg.removeAttribute('src');
                }
                if (previewPdfWrap) previewPdfWrap.classList.remove('d-none');
                if (previewPdfLink) previewPdfLink.href = url;
            } else {
                if (previewPdfWrap) previewPdfWrap.classList.add('d-none');
                if (previewImg) {
                    previewImg.src = url;
                    previewImg.classList.remove('d-none');
                }
            }
        });
    });

    const formTolak = document.getElementById('formTolakBayar');
    const tolakKodeText = document.getElementById('tolakKodeText');
    const alasanInput = document.getElementById('alasan_tolak');

    document.querySelectorAll('.btn-open-tolak').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (formTolak) formTolak.action = btn.dataset.action;
            if (tolakKodeText) tolakKodeText.textContent = btn.dataset.kode || '-';
            if (alasanInput) alasanInput.value = '';
        });
    });
})();
</script>
@endpush