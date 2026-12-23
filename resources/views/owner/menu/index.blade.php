@extends('layouts.app')

@section('title', 'Daftar Menu & Modal Bahan')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Daftar Menu &amp; Modal Bahan</h1>
        <p class="text-muted small mb-0">
            Atur daftar menu Pre-Order / PO, harga jual, modal bahan per porsi, dan kuota harian dapur.
        </p>
    </div>
    <a href="{{ route('owner.menu.create') }}"
       class="btn btn-sipom-accent btn-sm px-3 d-inline-flex align-items-center gap-2 align-self-start align-self-md-center"
       style="min-height: 40px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Tambah Menu Baru
    </a>
</div>

<div class="p-3 rounded small mb-4" style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
    <strong>Harga Pesanan Lama Aman:</strong>
    Perubahan harga jual atau modal bahan hanya berlaku untuk pesanan baru. Pesanan lama tetap memakai harga saat pembeli memesan.
    Menu tidak dihapus agar catatan keuangan lama tidak hilang; gunakan <strong>Nonaktifkan</strong> untuk menyembunyikan menu dari pembeli.
</div>

{{-- 3 Kartu Ringkas --}}
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Total Menu</div>
                <div class="kpi-value tabular-nums">{{ $totalMenu }}</div>
            </div>
        </div>
    </div>
    <div class="col-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3 px-2 px-sm-3">
                <div class="kpi-label">Menu Aktif</div>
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

{{-- Pencarian & Pilihan Status --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('owner.menu.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Nama / Keterangan Menu</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control form-control-sm"
                       placeholder="Ketik nama menu...">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold mb-1">Pilih Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif (Tampil di Pembeli)</option>
                    <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif (Disembunyikan)</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom btn-sm">Tampilkan</button>
                <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary btn-sm">Tampilkan Semua</a>
            </div>
        </form>
    </div>
</div>

{{-- TAMPILAN HP (< 768px): DAFTAR KARTU DENGAN TOMBOL PENUH DI BAWAH --}}
<div class="d-md-none">
    @forelse ($menus as $menu)
        @php
            $untung = bcsub((string) $menu->harga_jual, (string) $menu->modal_hpp, 2);
            $rugi = bccomp($untung, '0.00', 2) < 0;
        @endphp
        <div class="card card-sipom mb-3 {{ ! $menu->status_aktif ? 'opacity-75' : '' }}">
            <div class="card-body p-3">
                <div class="d-flex gap-3 align-items-start mb-3">
                    @if ($menu->gambar)
                        <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                             alt="{{ $menu->nama_menu }}"
                             class="rounded border object-fit-cover flex-shrink-0"
                             style="width: 68px; height: 68px;">
                    @else
                        <div class="rounded border d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width: 68px; height: 68px; background-color: var(--sipom-leaf-soft); color: var(--sipom-primary);"
                             aria-hidden="true">
                            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 2v7c0 1.1.9 2 2 2h1v11M5 2v7M7 2v7c0 1.1-.9 2-2 2"/>
                                <circle cx="14" cy="12" r="5"/>
                                <path d="M21 2v20"/>
                            </svg>
                        </div>
                    @endif

                    <div class="min-w-0 flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div class="fw-bold text-dark">{{ $menu->nama_menu }}</div>
                            @if ($menu->status_aktif)
                                <span class="sipom-pill badge-status-selesai flex-shrink-0">Aktif</span>
                            @else
                                <span class="sipom-pill badge-status-dibatalkan flex-shrink-0">Nonaktif</span>
                            @endif
                        </div>
                        <div class="small text-muted">Kuota: <strong class="text-dark tabular-nums">{{ $menu->kuota_harian }} porsi/hari</strong></div>
                    </div>
                </div>

                <div class="row g-2 mb-3 text-center">
                    <div class="col-4">
                        <div class="p-2 rounded bg-light border">
                            <div class="text-muted" style="font-size: 0.7rem;">Harga Jual</div>
                            <div class="fw-bold small tabular-nums text-dark">
                                Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded bg-light border">
                            <div class="text-muted" style="font-size: 0.7rem;">Modal Bahan</div>
                            <div class="fw-bold small tabular-nums text-dark">
                                Rp {{ number_format((float) $menu->modal_hpp, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded border" style="background-color: {{ $rugi ? '#FFDAD5' : '#E6F4EA' }};">
                            <div style="font-size: 0.7rem; color: {{ $rugi ? '#930009' : '#005123' }};">
                                {{ $rugi ? 'Rugi/porsi' : 'Untung/porsi' }}
                            </div>
                            <div class="fw-bold small tabular-nums" style="color: {{ $rugi ? '#930009' : '#005123' }};">
                                {{ $rugi ? '−' : '' }}Rp {{ number_format(abs((float) $untung), 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <a href="{{ route('owner.menu.edit', $menu) }}"
                           class="btn btn-sipom-outline w-100 fw-bold"
                           style="min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                            Ubah
                        </a>
                    </div>
                    <div class="col-6">
                        @if ($menu->status_aktif)
                            <form method="POST"
                                  action="{{ route('owner.menu.toggle-status', $menu) }}"
                                  class="form-lock-submit"
                                  onsubmit="return confirm('Sembunyikan {{ e($menu->nama_menu) }} dari pembeli? Pesanan lama tetap ada.');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn btn-outline-warning text-dark w-100 fw-bold"
                                        style="min-height: 44px;">
                                    Nonaktifkan
                                </button>
                            </form>
                        @else
                            <form method="POST"
                                  action="{{ route('owner.menu.toggle-status', $menu) }}"
                                  class="form-lock-submit">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="btn btn-sipom w-100 fw-bold"
                                        style="min-height: 44px;">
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
                Belum ada menu yang cocok dengan pilihan saat ini.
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
                    <th style="width: 72px;">Foto</th>
                    <th>Nama Menu</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-end">Modal Bahan</th>
                    <th class="text-end">Untung / Porsi</th>
                    <th class="text-center">Kuota Harian</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 195px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    @php
                        $untung = bcsub((string) $menu->harga_jual, (string) $menu->modal_hpp, 2);
                        $rugi = bccomp($untung, '0.00', 2) < 0;
                        $persen = bccomp((string) $menu->harga_jual, '0.00', 2) > 0
                            ? ((float) $untung / (float) $menu->harga_jual) * 100
                            : 0;
                    @endphp
                    <tr class="{{ ! $menu->status_aktif ? 'table-light text-muted' : '' }}">
                        <td>
                            @if ($menu->gambar)
                                <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                                     alt="{{ $menu->nama_menu }}"
                                     class="rounded border object-fit-cover"
                                     style="width: 54px; height: 54px;">
                            @else
                                <div class="rounded border d-flex align-items-center justify-content-center"
                                     style="width: 54px; height: 54px; background-color: var(--sipom-leaf-soft); color: var(--sipom-primary);"
                                     aria-hidden="true">
                                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M3 2v7c0 1.1.9 2 2 2h1v11M5 2v7M7 2v7c0 1.1-.9 2-2 2"/>
                                        <circle cx="14" cy="12" r="5"/>
                                        <path d="M21 2v20"/>
                                    </svg>
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-bold {{ ! $menu->status_aktif ? 'text-muted' : 'text-dark' }}">
                                {{ $menu->nama_menu }}
                            </div>
                            <div class="small text-muted">
                                {{ $menu->deskripsi ? \Illuminate\Support\Str::limit($menu->deskripsi, 85) : 'Tidak ada keterangan.' }}
                            </div>
                        </td>
                        <td class="text-end fw-semibold tabular-nums">
                            Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}
                        </td>
                        <td class="text-end tabular-nums">
                            Rp {{ number_format((float) $menu->modal_hpp, 0, ',', '.') }}
                        </td>
                        <td class="text-end tabular-nums">
                            <span class="fw-bold {{ $rugi ? 'text-danger' : '' }}" style="{{ $rugi ? '' : 'color: var(--sipom-primary);' }}">
                                {{ $rugi ? '−' : '' }}Rp {{ number_format(abs((float) $untung), 0, ',', '.') }}
                            </span>
                            <div class="small {{ $rugi ? 'text-danger fw-semibold' : 'text-muted' }}">
                                ({{ number_format($persen, 1, ',', '.') }}%){{ $rugi ? ' — Rugi' : '' }}
                            </div>
                        </td>
                        <td class="text-center tabular-nums">
                            <span class="badge text-bg-light border text-dark">{{ $menu->kuota_harian }} porsi/hari</span>
                        </td>
                        <td class="text-center">
                            @if ($menu->status_aktif)
                                <span class="sipom-pill badge-status-selesai">Aktif</span>
                            @else
                                <span class="sipom-pill badge-status-dibatalkan">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('owner.menu.edit', $menu) }}" class="btn btn-sm btn-sipom-outline">
                                    Ubah
                                </a>
                                @if ($menu->status_aktif)
                                    <form method="POST"
                                          action="{{ route('owner.menu.toggle-status', $menu) }}"
                                          class="d-inline form-lock-submit"
                                          onsubmit="return confirm('Sembunyikan {{ e($menu->nama_menu) }} dari pembeli? Pesanan lama tetap ada.');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning text-dark">
                                            Nonaktifkan
                                        </button>
                                    </form>
                                @else
                                    <form method="POST"
                                          action="{{ route('owner.menu.toggle-status', $menu) }}"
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
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada menu yang cocok dengan pilihan saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($menus->hasPages())
    <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <small class="text-muted">
            Menampilkan {{ $menus->firstItem() }}–{{ $menus->lastItem() }} dari {{ $menus->total() }} menu
        </small>
        <div>
            {{ $menus->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.form-lock-submit').forEach(function (f) {
        f.addEventListener('submit', function () {
            const btn = f.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.disabled = true;
                btn.textContent = 'Menyimpan...';
            }
        });
    });
})();
</script>
@endpush