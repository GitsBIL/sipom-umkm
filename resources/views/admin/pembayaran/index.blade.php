@extends('layouts.app')

@section('title', 'Validasi Pembayaran')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Validasi Pembayaran & Bukti Transfer</h1>
        <p class="text-muted small mb-0">
            Periksa mutasi masuk dan bukti transfer pelanggan, lalu validasi menjadi Lunas atau Ditolak.
        </p>
    </div>
    <button class="btn btn-sipom btn-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#formBayarManual">
        + Catat Pembayaran WA / Tunai
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Menunggu Verifikasi</div>
                <div class="kpi-value text-warning">{{ $countMenunggu }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Terverifikasi Lunas</div>
                <div class="kpi-value text-success">{{ $countLunas }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Ditolak</div>
                <div class="kpi-value text-danger">{{ $countDitolak }}</div>
            </div>
        </div>
    </div>
</div>

<div class="collapse mb-4 {{ $errors->has('id_pesanan') || $errors->has('metode_bayar') || $errors->has('nominal_bayar') || $errors->has('bukti_transfer') ? 'show' : '' }}"
     id="formBayarManual">
    <div class="card card-sipom border-primary">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Catat & Validasi Pembayaran Langsung (Order WA / Tunai)</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.pembayaran.store-manual') }}" enctype="multipart/form-data" class="row g-3" novalidate>
                @csrf
                <div class="col-md-4">
                    <label for="id_pesanan_manual" class="form-label fw-semibold small">Pilih Pesanan Belum Bayar <span class="text-danger">*</span></label>
                    <select id="id_pesanan_manual" name="id_pesanan" class="form-select" required>
                        <option value="">-- Pilih Kode Pesanan --</option>
                        @foreach ($pesananBelumBayar as $ord)
                            <option value="{{ $ord->id_pesanan }}"
                                    data-total="{{ (float) $ord->total_harga }}"
                                    {{ (string) old('id_pesanan') === (string) $ord->id_pesanan ? 'selected' : '' }}>
                                {{ $ord->kode_pesanan }} — {{ $ord->pelanggan?->nama_pelanggan }} (Rp {{ number_format((float) $ord->total_harga, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="metode_bayar_manual" class="form-label fw-semibold small">Metode <span class="text-danger">*</span></label>
                    <select id="metode_bayar_manual" name="metode_bayar" class="form-select" required>
                        @foreach ($metodeOptions as $metode)
                            <option value="{{ $metode }}" {{ old('metode_bayar', 'Tunai') === $metode ? 'selected' : '' }}>
                                {{ $metode }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="nominal_bayar_manual" class="form-label fw-semibold small">Nominal (Rp) <span class="text-danger">*</span></label>
                    <input type="number"
                           id="nominal_bayar_manual"
                           name="nominal_bayar"
                           value="{{ old('nominal_bayar') }}"
                           min="1"
                           step="100"
                           class="form-control"
                           required>
                </div>
                <div class="col-md-4">
                    <label for="bukti_transfer_manual" class="form-label fw-semibold small">
                        Bukti Transfer <span id="manualBuktiStar" class="text-danger">*</span>
                    </label>
                    <input type="file"
                           id="bukti_transfer_manual"
                           name="bukti_transfer"
                           accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf"
                           class="form-control">
                    <div class="form-text">Opsional jika Tunai. JPG/PNG/PDF maks. 2 MB.</div>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sipom btn-sm fw-semibold">Simpan & Tandai Lunas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Kode Pesanan / Pelanggan / No. WA</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control"
                       placeholder="Ketik kode PO, nama, atau nomor WA...">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold mb-1">Status Verifikasi</label>
                <select id="status" name="status" class="form-select">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                    @foreach (\App\Models\Pembayaran::STATUS_VERIFIKASI_OPTIONS as $opt)
                        <option value="{{ $opt }}" {{ $status === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom">Filter</button>
                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-sipom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal Bayar</th>
                    <th>Kode PO & Pelanggan</th>
                    <th>Metode</th>
                    <th class="text-end">Nominal Bayar</th>
                    <th class="text-center">Bukti Privat</th>
                    <th class="text-center">Status Verifikasi</th>
                    <th>Diverifikasi Oleh</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pembayaranList as $bayar)
                    @php
                        $verifBadge = match ($bayar->status_verifikasi) {
                            'Lunas' => 'text-bg-success',
                            'Ditolak' => 'text-bg-danger',
                            default => 'text-bg-warning text-dark',
                        };
                    @endphp
                    <tr>
                        <td class="small">{{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB</td>
                        <td>
                            <div class="fw-semibold">{{ $bayar->pesanan?->kode_pesanan ?? '-' }}</div>
                            <div class="small text-muted">
                                {{ $bayar->pesanan?->pelanggan?->nama_pelanggan ?? '-' }}
                                ({{ $bayar->pesanan?->pelanggan?->no_wa ?? '-' }})
                            </div>
                            <div class="small text-muted">
                                Tagihan: Rp {{ number_format((float) ($bayar->pesanan?->total_harga ?? 0), 0, ',', '.') }}
                            </div>
                        </td>
                        <td>{{ $bayar->metode_bayar }}</td>
                        <td class="text-end fw-semibold">
                            Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if ($bayar->bukti_transfer)
                                <a href="{{ route('pembayaran.bukti', $bayar) }}"
                                   target="_blank"
                                   rel="noopener"
                                   class="btn btn-sm btn-outline-primary">
                                    Lihat Bukti
                                </a>
                            @else
                                <span class="text-muted small">Tanpa File</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $verifBadge }}">{{ $bayar->status_verifikasi }}</span>
                        </td>
                        <td class="small">
                            {{ $bayar->verifikator?->nama ?? '-' }}
                        </td>
                        <td class="text-end">
                            @if ($bayar->status_verifikasi === \App\Models\Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
                                <div class="d-inline-flex gap-1">
                                    <form method="POST"
                                          action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                          onsubmit="return confirm('Validasi pembayaran {{ e($bayar->pesanan?->kode_pesanan) }} menjadi LUNAS?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aksi" value="lunas">
                                        <button type="submit" class="btn btn-sm btn-success">Lunas</button>
                                    </form>
                                    <form method="POST"
                                          action="{{ route('admin.pembayaran.verify', $bayar) }}"
                                          onsubmit="return confirm('Tolak bukti pembayaran {{ e($bayar->pesanan?->kode_pesanan) }}? Status bayar pesanan akan dikembalikan ke Belum Bayar.');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="aksi" value="tolak">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Tolak</button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted small">Selesai</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data pembayaran.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($pembayaranList->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                Menampilkan {{ $pembayaranList->firstItem() }}–{{ $pembayaranList->lastItem() }} dari {{ $pembayaranList->total() }} pembayaran
            </small>
            <div>
                {{ $pembayaranList->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
(function () {
    const orderSelect = document.getElementById('id_pesanan_manual');
    const nominalInput = document.getElementById('nominal_bayar_manual');
    const metodeSelect = document.getElementById('metode_bayar_manual');
    const star = document.getElementById('manualBuktiStar');

    if (orderSelect && nominalInput) {
        orderSelect.addEventListener('change', function () {
            const selectedOption = orderSelect.options[orderSelect.selectedIndex];
            if (selectedOption && selectedOption.dataset.total) {
                nominalInput.value = selectedOption.dataset.total;
            }
        });
    }

    if (metodeSelect && star) {
        function syncStar() {
            star.style.display = metodeSelect.value === 'Tunai' ? 'none' : 'inline';
        }
        metodeSelect.addEventListener('change', syncStar);
        syncStar();
    }
})();
</script>
@endpush