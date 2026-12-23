@extends('layouts.app')

@section('title', 'Area & Tarif Ongkir')

@section('content')
@php
    $oldModalMode = old('_modal', '');
    $oldCreateTarifRaw = $oldModalMode === 'create'
        ? (preg_replace('/[^0-9]/', '', (string) old('tarif_ongkir', '')) ?? '')
        : '';
    $oldCreateTarifFmt = $oldCreateTarifRaw !== '' ? number_format((int) $oldCreateTarifRaw, 0, ',', '.') : '';

    $oldEditTarifRaw = $oldModalMode === 'edit'
        ? (preg_replace('/[^0-9]/', '', (string) old('tarif_ongkir', '')) ?? '')
        : '';
    $oldEditTarifFmt = $oldEditTarifRaw !== '' ? number_format((int) $oldEditTarifRaw, 0, ',', '.') : '';
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Area &amp; Tarif Ongkir</h1>
        <p class="text-muted small mb-0">
            Atur daftar daerah resmi dan tarif ongkir yang tampil untuk pembeli saat memesan Pre-Order / PO.
        </p>
    </div>
    <button type="button"
            class="btn btn-sipom-accent btn-sm px-3 d-inline-flex align-items-center gap-2 align-self-start align-self-md-center"
            style="min-height: 40px;"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahZona">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Tambah Area Baru
    </button>
</div>

{{-- 3 Kartu Ringkas --}}
<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Total Area</div>
                <div class="kpi-value tabular-nums">{{ $totalArea }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Area Aktif</div>
                <div class="kpi-value tabular-nums" style="color: var(--sipom-primary);">{{ $totalAktif }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Nonaktif</div>
                <div class="kpi-value tabular-nums text-muted">{{ $totalNonaktif }}</div>
            </div>
        </div>
    </div>
</div>

<div class="p-3 rounded small mb-4" style="background-color: var(--sipom-orange-soft); border: 1px solid #FDBA9A;">
    <strong style="color: var(--sipom-secondary);">Gratis Ongkir Otomatis:</strong>
    Pilihan <strong>Ambil di Tempat</strong> selalu Rp 0. Untuk area diantar, ongkir otomatis Rp 0 jika pesanan
    minimal <strong>{{ $minPorsiGratisOngkir }} porsi</strong> atau subtotal menu minimal
    <strong>Rp {{ number_format((float) $minSubtotalGratisOngkir, 0, ',', '.') }}</strong>.
    Harga pesanan lama tetap aman saat tarif diubah.
</div>

{{-- Pilihan Status --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('owner.zona.index', ['status' => 'semua']) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'semua' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Semua ({{ $totalArea }})
    </a>
    <a href="{{ route('owner.zona.index', ['status' => 'aktif']) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'aktif' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Aktif ({{ $totalAktif }})
    </a>
    <a href="{{ route('owner.zona.index', ['status' => 'nonaktif']) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'nonaktif' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Nonaktif ({{ $totalNonaktif }})
    </a>
</div>

{{-- TAMPILAN HP (< 768px): DAFTAR KARTU DENGAN TOMBOL PENUH DI BAWAH --}}
<div class="d-md-none">
    @forelse ($zonaList as $zona)
        @php
            $katClass = match ($zona->kategori_jarak) {
                'Dekat' => 'badge-kuota-aman',
                'Sedang' => 'badge-status-dikonfirmasi',
                default => 'badge-status-diproses',
            };
        @endphp
        <div class="card card-sipom mb-3 {{ ! $zona->status_aktif ? 'opacity-75' : '' }}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="fw-bold text-dark">{{ $zona->nama_zona }}</div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <span class="sipom-pill {{ $katClass }}">{{ $zona->kategori_jarak }}</span>
                            @if ($zona->status_aktif)
                                <span class="sipom-pill badge-status-selesai">Aktif</span>
                            @else
                                <span class="sipom-pill badge-status-dibatalkan">Nonaktif</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold fs-5 tabular-nums" style="color: var(--sipom-primary);">
                            {{ $zona->tarif_formatted }}
                        </div>
                        <div class="small text-muted tabular-nums">Urutan #{{ $zona->urutan }} &middot; {{ $zona->pesanan_count }} order</div>
                    </div>
                </div>

                @if ($zona->keterangan_area)
                    <div class="small text-muted mb-3">{{ $zona->keterangan_area }}</div>
                @endif

                <div class="row g-2">
                    <div class="col-6">
                        <button type="button"
                                class="btn btn-sipom-outline w-100 fw-bold btn-edit-zona"
                                style="min-height: 44px;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalUbahZona"
                                data-action="{{ route('owner.zona.update', $zona) }}"
                                data-nama="{{ $zona->nama_zona }}"
                                data-kategori="{{ $zona->kategori_jarak }}"
                                data-keterangan="{{ $zona->keterangan_area ?? '' }}"
                                data-tarif="{{ (int) round((float) $zona->tarif_ongkir) }}"
                                data-urutan="{{ $zona->urutan }}"
                                data-status="{{ $zona->status_aktif ? '1' : '0' }}">
                            Ubah
                        </button>
                    </div>
                    <div class="col-6">
                        @if ($zona->status_aktif)
                            <form method="POST"
                                  action="{{ route('owner.zona.toggle-status', $zona) }}"
                                  class="form-lock-submit"
                                  onsubmit="return confirm('Sembunyikan {{ e($zona->nama_zona) }} dari pembeli? Pesanan lama tetap ada.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-warning text-dark w-100 fw-bold" style="min-height: 44px;">
                                    Nonaktifkan
                                </button>
                            </form>
                        @else
                            <form method="POST"
                                  action="{{ route('owner.zona.toggle-status', $zona) }}"
                                  class="form-lock-submit">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-sipom w-100 fw-bold" style="min-height: 44px;">
                                    Aktifkan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="card card-sipom mb-3">
            <div class="card-body text-center text-muted py-4">
                Belum ada area pengiriman pada pilihan status ini.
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
                    <th class="text-center" style="width: 72px;">Urutan</th>
                    <th>Nama Daerah</th>
                    <th class="text-center" style="width: 125px;">Jarak</th>
                    <th>Cakupan Area</th>
                    <th class="text-end" style="width: 135px;">Tarif Ongkir</th>
                    <th class="text-center" style="width: 115px;">Dipakai</th>
                    <th class="text-center" style="width: 100px;">Status</th>
                    <th class="text-end" style="width: 190px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zonaList as $zona)
                    @php
                        $katClass = match ($zona->kategori_jarak) {
                            'Dekat' => 'badge-kuota-aman',
                            'Sedang' => 'badge-status-dikonfirmasi',
                            default => 'badge-status-diproses',
                        };
                    @endphp
                    <tr class="{{ ! $zona->status_aktif ? 'table-light text-muted' : '' }}">
                        <td class="text-center fw-bold tabular-nums">{{ $zona->urutan }}</td>
                        <td class="fw-bold {{ ! $zona->status_aktif ? 'text-muted' : 'text-dark' }}">{{ $zona->nama_zona }}</td>
                        <td class="text-center"><span class="sipom-pill {{ $katClass }}">{{ $zona->kategori_jarak }}</span></td>
                        <td class="small text-muted">{{ $zona->keterangan_area ?: '—' }}</td>
                        <td class="text-end fw-bold tabular-nums" style="color: var(--sipom-primary);">{{ $zona->tarif_formatted }}</td>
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
                                        class="btn btn-sm btn-sipom-outline btn-edit-zona"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalUbahZona"
                                        data-action="{{ route('owner.zona.update', $zona) }}"
                                        data-nama="{{ $zona->nama_zona }}"
                                        data-kategori="{{ $zona->kategori_jarak }}"
                                        data-keterangan="{{ $zona->keterangan_area ?? '' }}"
                                        data-tarif="{{ (int) round((float) $zona->tarif_ongkir) }}"
                                        data-urutan="{{ $zona->urutan }}"
                                        data-status="{{ $zona->status_aktif ? '1' : '0' }}">
                                    Ubah
                                </button>
                                @if ($zona->status_aktif)
                                    <form method="POST"
                                          action="{{ route('owner.zona.toggle-status', $zona) }}"
                                          class="d-inline form-lock-submit"
                                          onsubmit="return confirm('Sembunyikan {{ e($zona->nama_zona) }} dari pembeli? Pesanan lama tetap ada.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark">Nonaktifkan</button>
                                    </form>
                                @else
                                    <form method="POST"
                                          action="{{ route('owner.zona.toggle-status', $zona) }}"
                                          class="d-inline form-lock-submit">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-sipom">Aktifkan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada area pengiriman pada pilihan status ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Area Baru --}}
<div class="modal fade" id="modalTambahZona" tabindex="-1" aria-labelledby="modalTambahZonaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('owner.zona.store') }}" id="formTambahZona" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalTambahZonaLabel">Tambah Area Pengiriman</h2>
                    <button type="button" class="btn-close btn-modal-cancel" data-modal-form="formTambahZona" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_nama_zona" class="form-label fw-semibold small">
                            Nama Daerah / Area <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="create_nama_zona"
                               name="nama_zona"
                               value="{{ $oldModalMode === 'create' ? old('nama_zona') : '' }}"
                               maxlength="120"
                               class="form-control @if ($oldModalMode === 'create') @error('nama_zona') is-invalid @enderror @endif"
                               placeholder="Contoh: Kecamatan Utara / Sekitar Pasar"
                               required>
                        @if ($oldModalMode === 'create')
                            @error('nama_zona')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="create_kategori_jarak" class="form-label fw-semibold small">
                                Kategori Jarak <span class="text-danger">*</span>
                            </label>
                            <select id="create_kategori_jarak" name="kategori_jarak" class="form-select" required>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" {{ ($oldModalMode === 'create' ? old('kategori_jarak') : 'Dekat') === $kat ? 'selected' : '' }}>
                                        {{ $kat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="create_tarif_display" class="form-label fw-semibold small">
                                Tarif Ongkir (Rp) <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="create_tarif_display"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   value="{{ $oldCreateTarifFmt }}"
                                   class="form-control tabular-nums @if ($oldModalMode === 'create') @error('tarif_ongkir') is-invalid @enderror @endif"
                                   placeholder="Contoh: 5000"
                                   required>
                            <input type="hidden" id="create_tarif_ongkir" name="tarif_ongkir" value="{{ $oldCreateTarifRaw }}">
                            @if ($oldModalMode === 'create')
                                @error('tarif_ongkir')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="create_keterangan_area" class="form-label fw-semibold small">Keterangan Cakupan Area (Opsional)</label>
                        <input type="text"
                               id="create_keterangan_area"
                               name="keterangan_area"
                               value="{{ $oldModalMode === 'create' ? old('keterangan_area') : '' }}"
                               maxlength="255"
                               class="form-control"
                               placeholder="Contoh: Desa A, Desa B, sekitar jalan utama">
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label for="create_urutan" class="form-label fw-semibold small">Urutan Tampil <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="create_urutan"
                                   name="urutan"
                                   value="{{ $oldModalMode === 'create' ? old('urutan', $nextUrutan) : $nextUrutan }}"
                                   min="1"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                        <div class="col-6">
                            <label for="create_status_aktif" class="form-label fw-semibold small">Status <span class="text-danger">*</span></label>
                            <select id="create_status_aktif" name="status_aktif" class="form-select" required>
                                <option value="1" {{ ($oldModalMode === 'create' ? old('status_aktif', '1') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ ($oldModalMode === 'create' ? old('status_aktif') : '') === '0' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-modal-cancel" data-modal-form="formTambahZona">Batal</button>
                    <button type="submit" class="btn btn-sipom fw-bold" id="btnSubmitTambahZona">Simpan Area</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Ubah Area --}}
<div class="modal fade" id="modalUbahZona" tabindex="-1" aria-labelledby="modalUbahZonaLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ $oldModalMode === 'edit' ? old('_edit_action', '#') : '#' }}" id="formUbahZona" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="_edit_action" id="edit_action_hidden" value="{{ $oldModalMode === 'edit' ? old('_edit_action', '') : '' }}">

                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalUbahZonaLabel">Ubah Area Pengiriman</h2>
                    <button type="button" class="btn-close btn-modal-cancel" data-modal-form="formUbahZona" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_nama_zona" class="form-label fw-semibold small">
                            Nama Daerah / Area <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="edit_nama_zona"
                               name="nama_zona"
                               value="{{ $oldModalMode === 'edit' ? old('nama_zona') : '' }}"
                               maxlength="120"
                               class="form-control @if ($oldModalMode === 'edit') @error('nama_zona') is-invalid @enderror @endif"
                               required>
                        @if ($oldModalMode === 'edit')
                            @error('nama_zona')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="edit_kategori_jarak" class="form-label fw-semibold small">Kategori Jarak <span class="text-danger">*</span></label>
                            <select id="edit_kategori_jarak" name="kategori_jarak" class="form-select" required>
                                @foreach ($kategoriList as $kat)
                                    <option value="{{ $kat }}" {{ ($oldModalMode === 'edit' ? old('kategori_jarak') : '') === $kat ? 'selected' : '' }}>
                                        {{ $kat }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="edit_tarif_display" class="form-label fw-semibold small">Tarif Ongkir (Rp) <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="edit_tarif_display"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   value="{{ $oldEditTarifFmt }}"
                                   class="form-control tabular-nums @if ($oldModalMode === 'edit') @error('tarif_ongkir') is-invalid @enderror @endif"
                                   placeholder="Contoh: 5000"
                                   required>
                            <input type="hidden" id="edit_tarif_ongkir" name="tarif_ongkir" value="{{ $oldEditTarifRaw }}">
                            @if ($oldModalMode === 'edit')
                                @error('tarif_ongkir')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="edit_keterangan_area" class="form-label fw-semibold small">Keterangan Cakupan Area (Opsional)</label>
                        <input type="text"
                               id="edit_keterangan_area"
                               name="keterangan_area"
                               value="{{ $oldModalMode === 'edit' ? old('keterangan_area') : '' }}"
                               maxlength="255"
                               class="form-control">
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <label for="edit_urutan" class="form-label fw-semibold small">Urutan Tampil <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="edit_urutan"
                                   name="urutan"
                                   value="{{ $oldModalMode === 'edit' ? old('urutan') : '1' }}"
                                   min="1"
                                   class="form-control tabular-nums"
                                   required>
                        </div>
                        <div class="col-6">
                            <label for="edit_status_aktif" class="form-label fw-semibold small">Status <span class="text-danger">*</span></label>
                            <select id="edit_status_aktif" name="status_aktif" class="form-select" required>
                                <option value="1" {{ ($oldModalMode === 'edit' ? old('status_aktif', '1') : '1') === '1' ? 'selected' : '' }}>Aktif</option>
                                <option value="0" {{ ($oldModalMode === 'edit' ? old('status_aktif') : '') === '0' ? 'selected' : '' }}>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-modal-cancel" data-modal-form="formUbahZona">Batal</button>
                    <button type="submit" class="btn btn-sipom fw-bold" id="btnSubmitUbahZona">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    function onlyDigits(str) {
        return String(str || '').replace(/[^0-9]/g, '');
    }

    function formatRibuan(digits) {
        if (!digits) return '';
        return parseInt(digits, 10).toLocaleString('id-ID');
    }

    function bindMoney(displayId, hiddenId) {
        const display = document.getElementById(displayId);
        const hidden = document.getElementById(hiddenId);
        if (!display || !hidden) return function () {};
        function sync() {
            const d = onlyDigits(display.value);
            hidden.value = d;
            display.value = formatRibuan(d);
        }
        display.addEventListener('input', sync);
        return sync;
    }

    const syncCreateTarif = bindMoney('create_tarif_display', 'create_tarif_ongkir');
    const syncEditTarif = bindMoney('edit_tarif_display', 'edit_tarif_ongkir');

    const dirtyState = { formTambahZona: false, formUbahZona: false };

    ['formTambahZona', 'formUbahZona'].forEach(function (formId) {
        const f = document.getElementById(formId);
        if (!f) return;
        f.addEventListener('input', function () { dirtyState[formId] = true; });
        f.addEventListener('change', function () { dirtyState[formId] = true; });
        f.addEventListener('submit', function () {
            if (formId === 'formTambahZona') syncCreateTarif();
            if (formId === 'formUbahZona') syncEditTarif();
            dirtyState[formId] = false;
            const btn = f.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
        });
    });

    // Tombol Batal modal dengan konfirmasi bila sudah diubah
    document.querySelectorAll('.btn-modal-cancel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formId = btn.dataset.modalForm;
            if (dirtyState[formId] && !confirm('Buang isian yang belum disimpan?')) {
                return;
            }
            dirtyState[formId] = false;
            const modalEl = btn.closest('.modal');
            if (modalEl && window.bootstrap) {
                const instance = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                instance.hide();
            }
        });
    });

    // Isi data ke Modal Ubah saat klik Ubah
    const formUbah = document.getElementById('formUbahZona');
    const editActionHidden = document.getElementById('edit_action_hidden');
    document.querySelectorAll('.btn-edit-zona').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (formUbah) formUbah.action = btn.dataset.action;
            if (editActionHidden) editActionHidden.value = btn.dataset.action;
            document.getElementById('edit_nama_zona').value = btn.dataset.nama || '';
            document.getElementById('edit_kategori_jarak').value = btn.dataset.kategori || 'Dekat';
            document.getElementById('edit_keterangan_area').value = btn.dataset.keterangan || '';
            document.getElementById('edit_tarif_display').value = formatRibuan(onlyDigits(btn.dataset.tarif || '0'));
            document.getElementById('edit_tarif_ongkir').value = onlyDigits(btn.dataset.tarif || '0');
            document.getElementById('edit_urutan').value = btn.dataset.urutan || '1';
            document.getElementById('edit_status_aktif').value = btn.dataset.status || '1';
            dirtyState.formUbahZona = false;
        });
    });

    // Anti double-submit pada form Nonaktifkan / Aktifkan
    document.querySelectorAll('.form-lock-submit').forEach(function (f) {
        f.addEventListener('submit', function () {
            const btn = f.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
        });
    });

    // Buka kembali modal secara otomatis bila validasi server gagal
    @if ($errors->any() && $oldModalMode === 'create')
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahZona')).show();
        }
    @elseif ($errors->any() && $oldModalMode === 'edit')
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUbahZona')).show();
        }
    @endif
})();
</script>
@endpush