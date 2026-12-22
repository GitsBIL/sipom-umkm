@extends('layouts.app')

@section('title', 'Master Menu & Modal / HPP')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Master Menu, Modal / HPP &amp; Kuota Harian</h1>
        <p class="text-muted small mb-0">
            Kelola katalog Pre-Order / PO, penetapan harga jual, Modal / HPP, dan batas kuota produksi harian.
        </p>
    </div>
    <a href="{{ route('owner.menu.create') }}" class="btn btn-sipom fw-semibold">
        + Tambah Menu Baru
    </a>
</div>

<div class="alert alert-info border-0 shadow-sm small mb-4" role="note">
    <strong>Catatan Integritas Data (BR-02 &amp; BR-04):</strong>
    Perubahan <strong>Harga Jual</strong> dan <strong>Modal / HPP</strong> hanya berlaku untuk pesanan Pre-Order / PO baru
    (pesanan lama tetap memakai <em>snapshot</em> saat transaksi dibuat). Menu tidak dihapus permanen agar riwayat keuangan tetap akurat;
    gunakan tombol <strong>Nonaktifkan</strong> untuk menyembunyikan menu dari formulir Pre-Order / PO.
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Menu Terdaftar</div>
                <div class="kpi-value">{{ $totalMenu }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Menu Aktif (Tampil di PO)</div>
                <div class="kpi-value text-success">{{ $totalAktif }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Menu Nonaktif (Arsip)</div>
                <div class="kpi-value text-secondary">{{ $totalNonaktif }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('owner.menu.index') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Nama / Deskripsi Menu</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control"
                       placeholder="Ketik kata kunci menu...">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label small fw-semibold mb-1">Filter Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="aktif" {{ $status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="nonaktif" {{ $status === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom">Terapkan Filter</button>
                <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-sipom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 72px;">Foto</th>
                    <th>Menu &amp; Deskripsi</th>
                    <th class="text-end">Harga Jual</th>
                    <th class="text-end">Modal / HPP</th>
                    <th class="text-end">Estimasi Margin / Porsi</th>
                    <th class="text-center">Kuota Harian</th>
                    <th class="text-center">Status</th>
                    <th class="text-end" style="width: 195px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    @php
                        $margin = bcsub((string) $menu->harga_jual, (string) $menu->modal_hpp, 2);
                        $marginNegatif = bccomp($margin, '0', 2) < 0;
                        $marginPersen = bccomp((string) $menu->harga_jual, '0', 2) > 0
                            ? ((float) $margin / (float) $menu->harga_jual) * 100
                            : 0;
                    @endphp
                    <tr class="{{ ! $menu->status_aktif ? 'table-light text-muted' : '' }}">
                        <td>
                            @if ($menu->gambar)
                                <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                                     alt="{{ $menu->nama_menu }}"
                                     class="rounded border object-fit-cover"
                                     style="width: 56px; height: 56px;">
                            @else
                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted small"
                                     style="width: 56px; height: 56px; font-size: 0.7rem;">
                                    Tanpa Foto
                                </div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold {{ ! $menu->status_aktif ? 'text-muted' : 'text-dark' }}">
                                {{ $menu->nama_menu }}
                            </div>
                            <div class="small text-muted">
                                {{ $menu->deskripsi ? \Illuminate\Support\Str::limit($menu->deskripsi, 90) : 'Tidak ada deskripsi.' }}
                            </div>
                        </td>
                        <td class="text-end fw-semibold">
                            Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}
                        </td>
                        <td class="text-end">
                            Rp {{ number_format((float) $menu->modal_hpp, 0, ',', '.') }}
                        </td>
                        <td class="text-end">
                            <span class="fw-semibold {{ $marginNegatif ? 'text-danger' : 'text-success' }}">
                                Rp {{ number_format((float) $margin, 0, ',', '.') }}
                            </span>
                            <div class="small {{ $marginNegatif ? 'text-danger' : 'text-muted' }}">
                                ({{ number_format($marginPersen, 1, ',', '.') }}%)
                                @if ($marginNegatif)
                                    — Rugi
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <span class="badge text-bg-light border text-dark">
                                {{ $menu->kuota_harian }} porsi/hari
                            </span>
                        </td>
                        <td class="text-center">
                            @if ($menu->status_aktif)
                                <span class="badge text-bg-success">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('owner.menu.edit', $menu) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    Ubah
                                </a>

                                <form method="POST"
                                      action="{{ route('owner.menu.toggle-status', $menu) }}"
                                      class="d-inline"
                                      onsubmit="return confirm('{{ $menu->status_aktif
                                          ? 'Nonaktifkan menu ' . e($menu->nama_menu) . '? Menu tidak akan muncul pada formulir Pre-Order / PO baru, tetapi data historis tetap aman.'
                                          : 'Aktifkan kembali menu ' . e($menu->nama_menu) . ' agar muncul pada formulir Pre-Order / PO?' }}');">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm {{ $menu->status_aktif ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                        {{ $menu->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Belum ada data menu yang sesuai dengan kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($menus->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                Menampilkan {{ $menus->firstItem() }}–{{ $menus->lastItem() }} dari {{ $menus->total() }} menu
            </small>
            <div>
                {{ $menus->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
@endsection