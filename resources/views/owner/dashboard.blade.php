@extends('layouts.app')

@section('title', 'Dashboard Keuangan Owner')

@section('content')
@php
    $untungBersih = bcadd((string) $labaBersih, '0', 2);
    $isRugi = bccomp($untungBersih, '0.00', 2) < 0;
    $ongkirPeriode = isset($totalOngkir) ? bcadd((string) $totalOngkir, '0', 2) : '0.00';

    $barModal = min(100, max(0, round((float) $persenHpp, 1)));
    $barBiaya = min(100, max(0, round((float) $persenBiaya, 1)));
    $barUntung = (float) $persenLabaBersih > 0 ? min(100, round((float) $persenLabaBersih, 1)) : 0;
@endphp

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Halo, Owner</h1>
        <p class="text-muted small mb-0">
            Ringkasan keuangan periode
            <strong>{{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }}</strong>
            s.d.
            <strong>{{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}</strong>
            &middot; Transaksi Lunas &amp; Non-Dibatalkan.
        </p>
    </div>

    <div class="d-flex gap-2 flex-wrap">
        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih periode ringkasan">
            <a href="{{ route('owner.dashboard', ['periode' => 'hari_ini']) }}"
               class="btn {{ $periode === 'hari_ini' ? 'btn-sipom' : 'bg-white border text-dark' }}">
                Hari Ini
            </a>
            <a href="{{ route('owner.dashboard', ['periode' => 'bulan_ini']) }}"
               class="btn {{ $periode === 'bulan_ini' ? 'btn-sipom' : 'bg-white border text-dark' }}">
                Bulan Ini
            </a>
        </div>
        <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
           class="btn btn-sm btn-sipom-accent">
            Laporan Laba Bersih
        </a>
    </div>
</div>

{{-- 3 Pintasan Cepat Owner --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="{{ route('owner.menu.index') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--sipom-orange-soft); color: var(--sipom-secondary);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h16M4 12h16M4 18h10"/><circle cx="18" cy="18" r="2"/>
                    </svg>
                </span>
                <span class="small fw-bold" style="color: var(--sipom-secondary);">{{ $menuAktif }}/{{ $totalMenu }} aktif</span>
            </div>
            <div>
                <div class="fw-bold">Daftar Menu &amp; Modal Bahan</div>
                <div class="small text-muted">Atur harga jual, modal bahan &amp; kuota harian</div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="{{ route('owner.zona.index') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--sipom-leaf-soft); color: var(--sipom-primary);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>
                    </svg>
                </span>
                <span class="small fw-bold" style="color: var(--sipom-primary);">Atur &rarr;</span>
            </div>
            <div>
                <div class="fw-bold">Area &amp; Ongkir</div>
                <div class="small text-muted">Kelola daftar daerah &amp; tarif pengiriman</div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="{{ route('owner.laporan.laba-rugi') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--st-dikonfirmasi-bg); color: var(--st-dikonfirmasi-fg);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>
                    </svg>
                </span>
                <span class="small fw-bold" style="color: var(--sipom-primary);">Excel / PDF &rarr;</span>
            </div>
            <div>
                <div class="fw-bold">Laporan Laba Bersih</div>
                <div class="small text-muted">Cek untung rugi lengkap per rentang tanggal</div>
            </div>
        </a>
    </div>
</div>

{{-- 4 Kartu Ringkasan Keuangan --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom h-100"
             style="border: 2px solid {{ $isRugi ? '#F5ABA2' : '#005123' }}; background-color: {{ $isRugi ? '#FFF5F5' : '#F4FBF6' }};">
            <div class="card-body">
                <div class="kpi-label" style="color: {{ $isRugi ? '#930009' : '#005123' }};">
                    {{ $isRugi ? 'Rugi Periode Ini' : 'Untung Bersih' }}
                </div>
                <div class="kpi-value mt-1 tabular-nums" style="color: {{ $isRugi ? '#930009' : '#005123' }};">
                    {{ $isRugi ? '−Rp ' : 'Rp ' }}{{ number_format(abs((float) $untungBersih), 0, ',', '.') }}
                </div>
                <div class="small {{ $isRugi ? 'text-danger' : 'text-muted' }}">
                    Margin bersih: {{ number_format((float) $persenLabaBersih, 1, ',', '.') }}%
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Penjualan (Lunas)</div>
                <div class="kpi-value mt-1 tabular-nums">Rp {{ number_format((float) $totalOmzet, 0, ',', '.') }}</div>
                <div class="small text-muted">
                    {{ $jumlahTransaksiLunas }} transaksi lunas
                    @if (bccomp($ongkirPeriode, '0.00', 2) > 0)
                        &middot; Ongkir Rp {{ number_format((float) $ongkirPeriode, 0, ',', '.') }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body">
                <div class="kpi-label">Modal Bahan</div>
                <div class="kpi-value mt-1 tabular-nums">Rp {{ number_format((float) $totalHpp, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ number_format((float) $persenHpp, 1, ',', '.') }}% dari penjualan</div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body">
                <div class="kpi-label">Biaya Harian</div>
                <div class="kpi-value mt-1 tabular-nums">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ number_format((float) $persenBiaya, 1, ',', '.') }}% dari penjualan</div>
            </div>
        </div>
    </div>
</div>

{{-- Komposisi Keuangan --}}
<div class="card card-sipom mb-4">
    <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="h6 fw-bold mb-0">Komposisi Keuangan Periode Ini</h2>
        <span class="small text-muted tabular-nums">
            Untung Kotor: <strong class="text-dark">Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}</strong>
        </span>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
                <span>Modal Bahan</span>
                <strong class="tabular-nums">{{ number_format((float) $persenHpp, 1, ',', '.') }}% (Rp {{ number_format((float) $totalHpp, 0, ',', '.') }})</strong>
            </div>
            <div class="progress" style="height: 11px;">
                <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $barModal }}%"></div>
            </div>
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between small mb-1">
                <span>Biaya Harian</span>
                <strong class="tabular-nums">{{ number_format((float) $persenBiaya, 1, ',', '.') }}% (Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }})</strong>
            </div>
            <div class="progress" style="height: 11px;">
                <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $barBiaya }}%"></div>
            </div>
        </div>
        <div>
            <div class="d-flex justify-content-between small mb-1">
                <span>{{ $isRugi ? 'Rugi' : 'Untung Bersih' }}</span>
                <strong class="tabular-nums" style="color: {{ $isRugi ? '#930009' : '#005123' }};">
                    {{ number_format((float) $persenLabaBersih, 1, ',', '.') }}%
                    ({{ $isRugi ? '−Rp ' : 'Rp ' }}{{ number_format(abs((float) $untungBersih), 0, ',', '.') }})
                </strong>
            </div>
            <div class="progress" style="height: 11px;">
                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $barUntung }}%"></div>
            </div>
        </div>
    </div>
</div>

{{-- Menu Terlaris & Pantauan Dapur (Hanya Lihat) --}}
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-sipom h-100">
            <div class="card-header py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Menu Terlaris (Top 5)</h2>
                <a href="{{ route('owner.laporan.laba-rugi') }}" class="small fw-semibold text-decoration-none" style="color: var(--sipom-primary);">
                    Detail &rarr;
                </a>
            </div>

            <div class="card-body p-3 d-md-none">
                @forelse ($topMenu as $row)
                    <div class="border rounded p-2 px-3 mb-2 small">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <strong class="text-dark">{{ $row->nama_menu }}</strong>
                            <span class="sipom-pill badge-kuota-aman tabular-nums">{{ $row->total_porsi }} porsi</span>
                        </div>
                        <div class="d-flex justify-content-between text-muted tabular-nums">
                            <span>Penjualan: Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</span>
                            <span>Modal: Rp {{ number_format((float) $row->total_hpp, 0, ',', '.') }}</span>
                        </div>
                        <div class="fw-bold mt-1 tabular-nums" style="color: var(--sipom-primary);">
                            Untung Kotor: Rp {{ number_format((float) $row->margin_kotor, 0, ',', '.') }}
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted small py-3">Belum ada transaksi lunas pada periode ini.</div>
                @endforelse
            </div>

            <div class="table-responsive d-none d-md-block">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th class="text-center">Porsi</th>
                            <th class="text-end">Penjualan</th>
                            <th class="text-end">Modal Bahan</th>
                            <th class="text-end">Untung Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topMenu as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->nama_menu }}</td>
                                <td class="text-center tabular-nums">{{ $row->total_porsi }}</td>
                                <td class="text-end tabular-nums">Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</td>
                                <td class="text-end tabular-nums">Rp {{ number_format((float) $row->total_hpp, 0, ',', '.') }}</td>
                                <td class="text-end fw-bold tabular-nums" style="color: var(--sipom-primary);">
                                    Rp {{ number_format((float) $row->margin_kotor, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Belum ada transaksi lunas pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-sipom h-100">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Pantauan Dapur (Hanya Lihat)</h2>
                <div class="small text-muted">Status PO hari ini ({{ \Illuminate\Support\Carbon::parse($today)->format('d/m/Y') }})</div>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <div class="row g-2 text-center mb-3">
                    <div class="col-6">
                        <div class="p-3 border rounded bg-light">
                            <div class="small text-muted">Siap Dimasak</div>
                            <div class="h4 fw-bold tabular-nums mb-0" style="color: var(--sipom-primary);">{{ $poHariIniSiapMasak }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded bg-light">
                            <div class="small text-muted">Menunggu Konfirmasi</div>
                            <div class="h4 fw-bold tabular-nums mb-0" style="color: var(--sipom-secondary);">{{ $poHariIniMenunggu }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded bg-light">
                            <div class="small text-muted">Selesai</div>
                            <div class="h4 fw-bold tabular-nums text-success mb-0">{{ $poHariIniSelesai }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded bg-light">
                            <div class="small text-muted">Dibatalkan</div>
                            <div class="h4 fw-bold tabular-nums text-danger mb-0">{{ $poHariIniDibatalkan }}</div>
                        </div>
                    </div>
                </div>

                <a href="{{ route('owner.laporan.rekap-dapur', ['tanggal_po' => $today]) }}"
                   class="btn btn-sipom-outline btn-sm w-100 fw-semibold"
                   style="min-height: 40px; display: inline-flex; align-items: center; justify-content: center;">
                    Buka Rekap Dapur Hari Ini &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection