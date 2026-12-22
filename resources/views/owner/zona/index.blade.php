@extends('layouts.app')

@section('title', 'Area & Tarif Ongkir')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Area & Tarif Ongkir Pengiriman</h1>
        <p class="text-muted small mb-0">
            Atur daftar daerah resmi dan tarif ongkir yang tampil bagi Pelanggan saat memesan Pre-Order (PO).
        </p>
    </div>
    <button type="button"
            class="btn btn-sipom-accent btn-sm d-inline-flex align-items-center gap-2"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahZona">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Tambah Area Baru
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Area Terdaftar</div>
                <div class="kpi-value">{{ $totalArea }}</div>
                <div class="small text-muted">Wilayah pengiriman dikelola Owner</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Area Aktif</div>
                <div class="kpi-value" style="color: var(--sipom-primary);">{{ $totalAktif }}</div>
                <div class="small text-muted">Tampil pada pilihan Pelanggan</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Area Nonaktif</div>
                <div class="kpi-value text-muted">{{ $totalNonaktif }}</div>
                <div class="small text-muted">Disembunyikan tanpa menghapus riwayat</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-sipom mb-4" style="background-color: var(--sipom-orange-soft); border-color: #FDBA9A;">
    <div class="card-body py-3 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 small">
        <div>
            <strong style="color: var(--sipom-secondary);">Aturan Gratis Ongkir Otomatis:</strong>
            Pilihan <strong>Ambil di Tempat</strong> selalu Rp 0. Untuk area diantar, ongkir otomatis menjadi
            <strong>Rp 0 (Gratis Ongkir)</strong> jika jumlah pesanan <strong>≥ {{ $minPorsiGratisOngkir }} porsi</strong>
            atau subtotal menu <strong>≥ Rp {{ number_format((float) $minSubtotalGratisOngkir, 0, ',', '.') }}</strong>.
        </div>
        <span class="text-muted flex-shrink-0">Perubahan tarif hanya berlaku untuk pesanan baru.</span>
    </div>
</div>

<div class="card card-sipom">
    <div class="card-header py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <h2 class="h6 fw-bold mb-0">Daftar Wilayah Pengiriman</h2>
        <div class="btn-group btn-group-sm" role="group" aria-label="Filter status area">
            <a href="{{ route('owner.zona.index', ['status' => 'semua']) }}"
               class="btn {{ $status === 'semua' ? 'btn-sipom' : 'btn-outline-secondary' }}">
                Semua ({{ $totalArea }})
            </a>
            <a href="{{ route('owner.zona.index', ['status' => 'aktif']) }}"
               class="btn {{ $status === 'aktif' ? 'btn-sipom' : 'btn-outline-secondary' }}">
                Aktif ({{ $totalAktif }})
            </a>
            <a href="{{ route('owner.zona.index', ['status' => 'nonaktif']) }}"
               class="btn {{ $status === 'nonaktif' ? 'btn-sipom' : 'btn-outline-secondary' }}">
                Nonaktif ({{ $totalNonaktif }})
            </a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 74px;">Urutan</th>
                    <th>Nama Daerah</th>
                    <th class="text-center" style="width: 130px;">Kategori Jarak</th>
                    <th>Cakupan Area</th>
                    <th class="text-end" style="width: 145px;">Tarif Ongkir</th>
                    <th class="text-center" style="width: 120px;">Dipakai Order</th>
                    <th class="text-center" style="width: 105px;">Status</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zonaList as $zona)
                    @php
                        $kategoriClass = match ($zona->kategori_jarak) {
                            'Dekat' => 'badge-kuota-aman',
                            'Sedang' => 'badge-status-dikonfirmasi',
                            default => 'badge-status-diproses',
                        };
                    @endphp
                    <tr class="{{ ! $zona->status_aktif ? 'table-light text-muted' : '' }}">
                        <td class="text-center fw-bold tabular-nums">{{ $zona->urutan }}</td>
                        <td>
                            <div class="fw-semibold {{ ! $zona->status_aktif ? 'text-muted' : 'text-dark' }}">
                                {{ $zona->nama_zona }}
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="sipom-pill {{ $kategoriClass }}">{{ $zona->kategori_jarak }}</span>
                        </td>
                        <td class="small text-muted">
                            {{ $zona->keterangan_area ?: '—' }}
                        </td>
                        <td class="text-end fw-bold tabular-nums" style="color: var(--sipom-primary);">
                            {{ $zona->tarif_formatted }}
                        </td>
                        <td class="text-center tabular-nums">
                            <span class="badge text-bg-light border text-dark">{{ $zona->pesanan_count }} order</span>
                        </td>
                        <td class="text-center">
                            @if ($zona->status_aktif)
                                <span class="sipom-pill badge-status-selesai">Aktif</span>
                            @else
                                <span class="sipom-pill badge-status-dibatalkan">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-edit-zona"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalUbahZona"
                                        data-action="{{ route('owner.zona.update', $zona) }}"
                                        data-id="{{ $zona->id_zona }}"
                                        data-nama="{{ $zona->nama_zona }}"
                                        data-kategori="{{ $zona->kategori_jarak }}"
                                        data-keterangan="{{ $zona->keterangan_area ?? '' }}"
                                        data-tarif="{{ (int) round((float) $zona->tarif_ongkir) }}"
                                        data-urutan="{{ $zona->urutan }}"
                                        data-status="{{ $zona->status_aktif ? '1' : '0' }}">
                                    Ubah
                                </button>

                                <form method="POST"
                                      action="{{ route('owner.zona.toggle-status', $zona) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('{{ $zona->status_aktif
                                          ? 'Nonaktifkan area ' . e($zona->nama_zona) . '? Area ini tidak akan tampil untuk pesanan baru, tetapi riwayat pesanan lama tetap aman.'
                                          : 'Aktifkan kembali area ' . e($zona->nama_zona) . ' agar tampil pada pilihan Pelanggan?' }}');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm {{ $zona->status_aktif ? 'btn-outline-warning text-dark' : 'btn-outline-success' }}">
                                        {{ $zona->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada data area pengiriman pada filter status terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Area Pengiriman --}}
<div class="modal fade" id="modalTambahZona" tabindex="-1" aria-labelledby="modalTambahZonaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('owner.zona.store') }}" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalTambahZonaLabel">Tambah Area Pengiriman Baru</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_nama_zona" class="form-label fw-semibold small">Nama Daerah / Area <span class="text-danger">*</span></label>
                        <input type="text"
                               id="create_nama_zona"
                               name="nama_zona"
                               value="{{ old('_modal') === 'create' ? old('nama_zona') : '' }}"
                               maxlength="120"
                               class="form-control"
                               placeholder="Contoh: Sekitar Kecamatan / Area Kota"
                               required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="create_kategori_jarak" class="form-label fw-semibold small">Kategori Jarak <span class="text-danger">*</span></label>
                            <select id="create_kategori_jarak" name="kategori_jarak" class="form-select" required>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" {{ (old('_modal') === 'create' ? old('kategori_jarak') : 'Dekat') === $kat ? 'selected' : '' }}>
                                        {{ $kat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="create_tarif_ongkir" class="form-label fw-semibold small">Tarif Ongkir (Rp) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="create_tarif_ongkir"
                                   name="tarif_ongkir"
                                   value="{{ old('_modal') === 'create' ? old('tarif_ongkir') : '5000' }}"
                                   min="0"
                                   step="500"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="create_keterangan_area" class="form-label fw-semibold small">Keterangan Cakupan Area (Opsional)</label>
                        <input type="text"
                               id="create_keterangan_area"
                               name="keterangan_area"
                               value="{{ old('_modal') === 'create' ? old('keterangan_area') : '' }}"
                               maxlength="255"
                               class="form-control"
                               placeholder="Contoh: Desa atau kelurahan di sekitar toko">
                    </div>

                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <label for="create_urutan" class="form-label fw-semibold small">Urutan Tampil <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="create_urutan"
                                   name="urutan"
                                   value="{{ old('_modal') === 'create' ? old('urutan') : ($totalArea + 1) }}"
                                   min="1"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                        <div class="col-md-7 pt-md-3">
                            <input type="hidden" name="status_aktif" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="create_status_aktif"
                                       name="status_aktif"
                                       value="1"
                                       {{ old('_modal') === 'create' ? (old('status_aktif', '1') == '1' ? 'checked' : '') : 'checked' }}>
                                <label class="form-check-label small fw-semibold" for="create_status_aktif">
                                    Aktifkan langsung di form Pelanggan
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sipom btn-sm">Simpan Area</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Ubah Area Pengiriman --}}
<div class="modal fade" id="modalUbahZona" tabindex="-1" aria-labelledby="modalUbahZonaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="formUbahZona" method="POST" action="{{ old('_modal') === 'edit' ? old('_edit_action', '#') : '#' }}" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" id="edit_action_backup" name="_edit_action" value="{{ old('_modal') === 'edit' ? old('_edit_action') : '' }}">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalUbahZonaLabel">Ubah Area & Tarif Ongkir</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_nama_zona" class="form-label fw-semibold small">Nama Daerah / Area <span class="text-danger">*</span></label>
                        <input type="text"
                               id="edit_nama_zona"
                               name="nama_zona"
                               value="{{ old('_modal') === 'edit' ? old('nama_zona') : '' }}"
                               maxlength="120"
                               class="form-control"
                               required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="edit_kategori_jarak" class="form-label fw-semibold small">Kategori Jarak <span class="text-danger">*</span></label>
                            <select id="edit_kategori_jarak" name="kategori_jarak" class="form-select" required>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" {{ old('_modal') === 'edit' && old('kategori_jarak') === $kat ? 'selected' : '' }}>
                                        {{ $kat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="edit_tarif_ongkir" class="form-label fw-semibold small">Tarif Ongkir (Rp) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="edit_tarif_ongkir"
                                   name="tarif_ongkir"
                                   value="{{ old('_modal') === 'edit' ? old('tarif_ongkir') : '' }}"
                                   min="0"
                                   step="500"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_keterangan_area" class="form-label fw-semibold small">Keterangan Cakupan Area (Opsional)</label>
                        <input type="text"
                               id="edit_keterangan_area"
                               name="keterangan_area"
                               value="{{ old('_modal') === 'edit' ? old('keterangan_area') : '' }}"
                               maxlength="255"
                               class="form-control"
                               placeholder="Contoh: Desa atau kelurahan di sekitar toko">
                    </div>

                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <label for="edit_urutan" class="form-label fw-semibold small">Urutan Tampil <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="edit_urutan"
                                   name="urutan"
                                   value="{{ old('_modal') === 'edit' ? old('urutan') : '1' }}"
                                   min="1"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                        <div class="col-md-7 pt-md-3">
                            <input type="hidden" name="status_aktif" value="0">
                            <div class="form-check form-switch">
                                <input class="form-check-input"
                                       type="checkbox"
                                       role="switch"
                                       id="edit_status_aktif"
                                       name="status_aktif"
                                       value="1"
                                       {{ old('_modal') === 'edit' ? (old('status_aktif') == '1' ? 'checked' : '') : 'checked' }}>
                                <label class="form-check-label small fw-semibold" for="edit_status_aktif">
                                    Status Area Aktif
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="small text-muted mt-3">
                        Perubahan nama atau tarif hanya berlaku untuk pesanan baru. Riwayat pesanan lama tetap aman.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sipom btn-sm">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formUbah = document.getElementById('formUbahZona');
    const actionBackup = document.getElementById('edit_action_backup');
    const inputNama = document.getElementById('edit_nama_zona');
    const inputKategori = document.getElementById('edit_kategori_jarak');
    const inputKeterangan = document.getElementById('edit_keterangan_area');
    const inputTarif = document.getElementById('edit_tarif_ongkir');
    const inputUrutan = document.getElementById('edit_urutan');
    const inputStatus = document.getElementById('edit_status_aktif');

    document.querySelectorAll('.btn-edit-zona').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const actionUrl = btn.getAttribute('data-action') || '#';
            formUbah.setAttribute('action', actionUrl);
            actionBackup.value = actionUrl;
            inputNama.value = btn.getAttribute('data-nama') || '';
            inputKategori.value = btn.getAttribute('data-kategori') || 'Dekat';
            inputKeterangan.value = btn.getAttribute('data-keterangan') || '';
            inputTarif.value = btn.getAttribute('data-tarif') || '0';
            inputUrutan.value = btn.getAttribute('data-urutan') || '1';
            inputStatus.checked = btn.getAttribute('data-status') === '1';
        });
    });

    @if ($errors->any())
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const failedModal = @json(old('_modal'));
            if (failedModal === 'create') {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahZona')).show();
            } else if (failedModal === 'edit') {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUbahZona')).show();
            }
        }
    @endif
});
</script>
@endsection