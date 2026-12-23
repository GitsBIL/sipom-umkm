@extends('layouts.app')

@section('title', 'Kelola Staf Admin')

@section('content')
@php
    $oldModalMode = old('_modal', '');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Kelola Staf Admin</h1>
        <p class="text-muted small mb-0">
            Tambah akun Admin baru, ubah data atau kata sandi, dan nonaktifkan akun yang sudah tidak bertugas tanpa menghapus riwayat kerja.
        </p>
    </div>
    <button type="button"
            class="btn btn-sipom-accent btn-sm px-3 d-inline-flex align-items-center gap-2 align-self-start align-self-md-center"
            style="min-height: 40px;"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahStaf">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Tambah Staf Admin
    </button>
</div>

{{-- 3 Kartu Ringkas --}}
<div class="row g-3 mb-3">
    <div class="col-4">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Total Admin</div>
                <div class="kpi-value tabular-nums">{{ $totalAdmin }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Aktif</div>
                <div class="kpi-value tabular-nums" style="color: var(--sipom-primary);">{{ $totalAktif }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Nonaktif</div>
                <div class="kpi-value tabular-nums text-muted">{{ $totalNonaktif }}</div>
            </div>
        </div>
    </div>
</div>

{{-- Pilihan Status & Pencarian --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('owner.staf.index', ['status' => 'semua', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'semua' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Semua ({{ $totalAdmin }})
    </a>
    <a href="{{ route('owner.staf.index', ['status' => 'aktif', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'aktif' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Aktif ({{ $totalAktif }})
    </a>
    <a href="{{ route('owner.staf.index', ['status' => 'nonaktif', 'q' => $search]) }}"
       class="btn btn-sm rounded-pill px-3 {{ $status === 'nonaktif' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Nonaktif ({{ $totalNonaktif }})
    </a>
</div>

<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('owner.staf.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status" value="{{ $status }}">
            <div class="col-md-8">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Nama atau Username</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control form-control-sm"
                       placeholder="Ketik nama staf atau username...">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Tampilkan</button>
                <a href="{{ route('owner.staf.index') }}" class="btn btn-outline-secondary btn-sm text-nowrap">Tampilkan Semua</a>
            </div>
        </form>
    </div>
</div>

{{-- TAMPILAN HP (< 768px): DAFTAR KARTU --}}
<div class="d-md-none">
    @forelse ($stafList as $staf)
        @php $aktif = $staf->isAktif(); @endphp
        <div class="card card-sipom mb-3 {{ ! $aktif ? 'opacity-75' : '' }}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="fw-bold text-dark text-truncate">{{ $staf->nama }}</div>
                        <div class="font-mono small text-muted">{{ '@' . $staf->username }}</div>
                        <div class="small text-muted mt-1 tabular-nums">
                            Riwayat kerja: {{ $staf->log_status_pesanan_count }} perubahan pesanan
                        </div>
                    </div>
                    <div class="flex-shrink-0">
                        @if ($aktif)
                            <span class="sipom-pill badge-status-selesai">Aktif</span>
                        @else
                            <span class="sipom-pill badge-status-dibatalkan">Nonaktif</span>
                        @endif
                    </div>
                </div>

                @if ($staf->isLocked())
                    <div class="small text-danger mb-2">
                        Sedang terkunci sementara (salah sandi 5x).
                    </div>
                @endif

                <div class="row g-2 mt-2">
                    <div class="col-6">
                        <button type="button"
                                class="btn btn-sipom-outline w-100 fw-bold btn-edit-staf"
                                style="min-height: 44px;"
                                data-bs-toggle="modal"
                                data-bs-target="#modalUbahStaf"
                                data-action="{{ route('owner.staf.update', $staf) }}"
                                data-nama="{{ $staf->nama }}"
                                data-username="{{ $staf->username }}">
                            Ubah
                        </button>
                    </div>
                    <div class="col-6">
                        @if ($aktif)
                            <form method="POST"
                                  action="{{ route('owner.staf.toggle', $staf) }}"
                                  class="form-lock-submit"
                                  onsubmit="return confirm('Nonaktifkan akun {{ e($staf->nama) }}? Ia tidak akan bisa login lagi, tetapi riwayat kerjanya tetap tersimpan.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-warning text-dark w-100 fw-bold" style="min-height: 44px;">
                                    Nonaktifkan
                                </button>
                            </form>
                        @else
                            <form method="POST"
                                  action="{{ route('owner.staf.toggle', $staf) }}"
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
                Belum ada akun staf Admin pada pilihan saat ini.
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
                    <th>Nama Staf</th>
                    <th>Username</th>
                    <th class="text-center">Riwayat Kerja</th>
                    <th class="text-center">Status Akun</th>
                    <th class="text-end" style="width: 210px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($stafList as $staf)
                    @php $aktif = $staf->isAktif(); @endphp
                    <tr class="{{ ! $aktif ? 'table-light text-muted' : '' }}">
                        <td class="fw-bold {{ ! $aktif ? 'text-muted' : 'text-dark' }}">
                            {{ $staf->nama }}
                            @if ($staf->isLocked())
                                <div class="small text-danger fw-normal">Terkunci sementara (salah sandi 5x)</div>
                            @endif
                        </td>
                        <td class="font-mono small">{{ '@' . $staf->username }}</td>
                        <td class="text-center tabular-nums">
                            <span class="badge text-bg-light border text-dark">
                                {{ $staf->log_status_pesanan_count }} aktivitas
                            </span>
                        </td>
                        <td class="text-center">
                            @if ($aktif)
                                <span class="sipom-pill badge-status-selesai">Aktif</span>
                            @else
                                <span class="sipom-pill badge-status-dibatalkan">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <button type="button"
                                        class="btn btn-sm btn-sipom-outline btn-edit-staf"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalUbahStaf"
                                        data-action="{{ route('owner.staf.update', $staf) }}"
                                        data-nama="{{ $staf->nama }}"
                                        data-username="{{ $staf->username }}">
                                    Ubah
                                </button>
                                @if ($aktif)
                                    <form method="POST"
                                          action="{{ route('owner.staf.toggle', $staf) }}"
                                          class="d-inline form-lock-submit"
                                          onsubmit="return confirm('Nonaktifkan akun {{ e($staf->nama) }}? Ia tidak akan bisa login lagi, tetapi riwayat kerjanya tetap tersimpan.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark">
                                            Nonaktifkan
                                        </button>
                                    </form>
                                @else
                                    <form method="POST"
                                          action="{{ route('owner.staf.toggle', $staf) }}"
                                          class="d-inline form-lock-submit">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-sipom">
                                            Aktifkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            Belum ada akun staf Admin pada pilihan saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Staf Admin --}}
<div class="modal fade" id="modalTambahStaf" tabindex="-1" aria-labelledby="modalTambahStafLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ route('owner.staf.store') }}" id="formTambahStaf" novalidate>
                @csrf
                <input type="hidden" name="_modal" value="create">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalTambahStafLabel">Tambah Staf Admin Baru</h2>
                    <button type="button" class="btn-close btn-modal-cancel" data-modal-form="formTambahStaf" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_nama" class="form-label fw-semibold small">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="create_nama"
                               name="nama"
                               value="{{ $oldModalMode === 'create' ? old('nama') : '' }}"
                               maxlength="100"
                               class="form-control @if ($oldModalMode === 'create') @error('nama') is-invalid @enderror @endif"
                               placeholder="Contoh: Andi Pratama"
                               required>
                        @if ($oldModalMode === 'create')
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="create_username" class="form-label fw-semibold small">
                            Username Login <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="create_username"
                               name="username"
                               value="{{ $oldModalMode === 'create' ? old('username') : '' }}"
                               maxlength="50"
                               autocomplete="off"
                               class="form-control font-mono @if ($oldModalMode === 'create') @error('username') is-invalid @enderror @endif"
                               placeholder="Contoh: admin.andi"
                               required>
                        @if ($oldModalMode === 'create')
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                        <div class="form-text">Huruf kecil dan angka tanpa spasi (minimal 3 karakter).</div>
                    </div>

                    <div class="mb-1">
                        <label for="create_password" class="form-label fw-semibold small">
                            Kata Sandi <span class="text-danger">*</span>
                        </label>
                        <div class="input-group">
                            <input type="password"
                                   id="create_password"
                                   name="password"
                                   minlength="8"
                                   maxlength="100"
                                   autocomplete="new-password"
                                   class="form-control @if ($oldModalMode === 'create') @error('password') is-invalid @enderror @endif"
                                   placeholder="Minimal 8 karakter"
                                   required>
                            <button type="button"
                                    class="btn btn-outline-secondary btn-toggle-pw"
                                    data-target="create_password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        @if ($oldModalMode === 'create')
                            @error('password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        @endif
                        <div class="form-text">Akun baru otomatis aktif dengan peran Admin Operasional.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-modal-cancel" data-modal-form="formTambahStaf">Batal</button>
                    <button type="submit" class="btn btn-sipom fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Ubah Staf Admin --}}
<div class="modal fade" id="modalUbahStaf" tabindex="-1" aria-labelledby="modalUbahStafLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="{{ $oldModalMode === 'edit' ? old('_edit_action', '#') : '#' }}" id="formUbahStaf" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit">
                <input type="hidden" name="_edit_action" id="edit_staf_action" value="{{ $oldModalMode === 'edit' ? old('_edit_action', '') : '' }}">

                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold" id="modalUbahStafLabel">Ubah Data Staf Admin</h2>
                    <button type="button" class="btn-close btn-modal-cancel" data-modal-form="formUbahStaf" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="edit_nama" class="form-label fw-semibold small">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="edit_nama"
                               name="nama"
                               value="{{ $oldModalMode === 'edit' ? old('nama') : '' }}"
                               maxlength="100"
                               class="form-control @if ($oldModalMode === 'edit') @error('nama') is-invalid @enderror @endif"
                               required>
                        @if ($oldModalMode === 'edit')
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="edit_username" class="form-label fw-semibold small">
                            Username Login <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="edit_username"
                               name="username"
                               value="{{ $oldModalMode === 'edit' ? old('username') : '' }}"
                               maxlength="50"
                               autocomplete="off"
                               class="form-control font-mono @if ($oldModalMode === 'edit') @error('username') is-invalid @enderror @endif"
                               required>
                        @if ($oldModalMode === 'edit')
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="mb-1">
                        <label for="edit_password" class="form-label fw-semibold small">
                            Kata Sandi Baru (Opsional)
                        </label>
                        <div class="input-group">
                            <input type="password"
                                   id="edit_password"
                                   name="password"
                                   minlength="8"
                                   maxlength="100"
                                   autocomplete="new-password"
                                   class="form-control @if ($oldModalMode === 'edit') @error('password') is-invalid @enderror @endif"
                                   placeholder="Kosongkan jika tidak ingin ganti kata sandi">
                            <button type="button"
                                    class="btn btn-outline-secondary btn-toggle-pw"
                                    data-target="edit_password"
                                    aria-label="Tampilkan atau sembunyikan kata sandi">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>
                        @if ($oldModalMode === 'edit')
                            @error('password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        @endif
                        <div class="form-text">Kosongkan bila tidak ingin mengubah kata sandi staf.</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-modal-cancel" data-modal-form="formUbahStaf">Batal</button>
                    <button type="submit" class="btn btn-sipom fw-bold">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const dirtyState = { formTambahStaf: false, formUbahStaf: false };

    ['formTambahStaf', 'formUbahStaf'].forEach(function (formId) {
        const f = document.getElementById(formId);
        if (!f) return;
        f.addEventListener('input', function () { dirtyState[formId] = true; });
        f.addEventListener('change', function () { dirtyState[formId] = true; });
        f.addEventListener('submit', function () {
            dirtyState[formId] = false;
            const btn = f.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
        });
    });

    document.querySelectorAll('.btn-modal-cancel').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const formId = btn.dataset.modalForm;
            if (dirtyState[formId] && !confirm('Buang isian yang belum disimpan?')) {
                return;
            }
            dirtyState[formId] = false;
            const modalEl = btn.closest('.modal');
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            }
        });
    });

    const formUbah = document.getElementById('formUbahStaf');
    const actionHidden = document.getElementById('edit_staf_action');
    document.querySelectorAll('.btn-edit-staf').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (formUbah) formUbah.action = btn.dataset.action;
            if (actionHidden) actionHidden.value = btn.dataset.action;
            document.getElementById('edit_nama').value = btn.dataset.nama || '';
            document.getElementById('edit_username').value = btn.dataset.username || '';
            document.getElementById('edit_password').value = '';
            dirtyState.formUbahStaf = false;
        });
    });

    document.querySelectorAll('.btn-toggle-pw').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById(btn.dataset.target);
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    document.querySelectorAll('.form-lock-submit').forEach(function (f) {
        f.addEventListener('submit', function () {
            const btn = f.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
        });
    });

    @if ($errors->any() && $oldModalMode === 'create')
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTambahStaf')).show();
        }
    @elseif ($errors->any() && $oldModalMode === 'edit')
        if (window.bootstrap) {
            window.bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUbahStaf')).show();
        }
    @endif
})();
</script>
@endpush