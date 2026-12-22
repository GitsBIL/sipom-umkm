@extends('layouts.app')

@section('title', 'Dashboard Owner')

@section('content')
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-4 gap-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Dashboard Eksekutif Keuangan Owner</h1>
        <p class="text-muted small mb-0">
            Periode aktif:
            <strong>{{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }}</strong>
            s.d.
            <strong>{{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}</strong>
            ({{ $jumlahTransaksiLunas }} transaksi Lunas non-Dibatalkan dari snapshot transaksi).
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <div class="btn-group btn-group-sm" role="group" aria-label="Pilih periode">
            <a href="{{ route('owner.dashboard', ['periode' => 'hari_ini']) }}"
               class="btn {{ $periode === 'hari_ini' ? 'btn-sipom' : 'btn-outline-secondary' }}">
                Hari Ini
            </a>
            <a href="{{ route('owner.dashboard', ['periode' => 'bulan_ini']) }}"
               class="btn {{ $periode === 'bulan_ini' ? 'btn-sipom' : 'btn-outline-secondary' }}">
                Bulan Ini
            </a>
        </div>
        <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
           class="btn btn-sm btn-sipom-accent fw-semibold">
            Buka Laporan Laba Bersih
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Total Omzet</div>
                <div class="kpi-value mt-1">Rp {{ number_format((float) $totalOmzet, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ $jumlahTransaksiLunas }} pesanan Lunas</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body">
                <div class="kpi-label">Total Modal / HPP</div>
                <div class="kpi-value mt-1">Rp {{ number_format((float) $totalHpp, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ number_format($persenHpp, 1, ',', '.') }}% dari omzet (snapshot)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body">
                <div class="kpi-label">Total Biaya Operasional</div>
                <div class="kpi-value mt-1">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ number_format($persenBiaya, 1, ',', '.') }}% dari omzet</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        @php $labaNegatif = bccomp($labaBersih, '0', 2) < 0; @endphp
        <div class="card card-sipom kpi-card {{ $labaNegatif ? 'kpi-accent' : 'kpi-success' }} h-100">
            <div class="card-body">
                <div class="kpi-label">Laba Bersih</div>
                <div class="kpi-value mt-1 {{ $labaNegatif ? 'text-danger' : 'text-success' }}">
                    {{ $labaNegatif ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $labaBersih), 0, ',', '.') }}
                </div>
                <div class="small {{ $labaNegatif ? 'text-danger' : 'text-muted' }}">
                    Margin bersih: {{ number_format($persenLabaBersih, 1, ',', '.') }}%
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Struktur Margin Keuangan (Anti-Chartjunk)</h2>
                <span class="small text-muted">Laba Kotor: Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}</span>
            </div>
            <div class="card-body">
                @php
                    $barHpp = round($persenHpp, 1);
                    $barBiaya = round($persenBiaya, 1);
                    $barLaba = $persenLabaBersih > 0 ? round($persenLabaBersih, 1) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Modal / HPP Produk Terjual</span>
                        <strong>{{ number_format($persenHpp, 1, ',', '.') }}% (Rp {{ number_format((float) $totalHpp, 0, ',', '.') }})</strong>
                    </div>
                    <div class="progress" style="height: 12px;">
                        <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $barHpp }}%"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Biaya Operasional</span>
                        <strong>{{ number_format($persenBiaya, 1, ',', '.') }}% (Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }})</strong>
                    </div>
                    <div class="progress" style="height: 12px;">
                        <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $barBiaya }}%"></div>
                    </div>
                </div>
                <div class="mb-2">
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Laba Bersih</span>
                        <strong class="{{ $labaNegatif ? 'text-danger' : 'text-success' }}">
                            {{ number_format($persenLabaBersih, 1, ',', '.') }}%
                            ({{ $labaNegatif ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $labaBersih), 0, ',', '.') }})
                        </strong>
                    </div>
                    <div class="progress" style="height: 12px;">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ min(100, $barLaba) }}%"></div>
                    </div>
                </div>
                <div class="small text-muted mt-3 pt-2 border-top">
                    Rumus baku: <code>Laba Bersih = Total Omzet - Total Modal / HPP Terjual - Total Biaya Operasional</code>.
                </div>
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Top 5 Menu Terjual (Berdasarkan Snapshot Periode)</h2>
                <a href="{{ route('owner.laporan.laba-rugi') }}" class="small text-decoration-none">Detail Lengkap →</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th class="text-center">Porsi</th>
                            <th class="text-end">Omzet</th>
                            <th class="text-end">Modal / HPP</th>
                            <th class="text-end">Margin Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topMenu as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->nama_menu }}</td>
                                <td class="text-center">{{ $row->total_porsi }}</td>
                                <td class="text-end">Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $row->total_hpp, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">Rp {{ number_format((float) $row->margin_kotor, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">Belum ada transaksi Lunas pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Pantauan Operasional PO Hari Ini ({{ \Illuminate\Support\Carbon::parse($today)->format('d/m/Y') }})</h2>
            </div>
            <div class="card-body">
                <div class="row g-2 text-center mb-3">
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="small text-muted">Siap Dimasak</div>
                            <div class="h4 fw-bold text-primary mb-0">{{ $poHariIniSiapMasak }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="small text-muted">Menunggu Konfirmasi</div>
                            <div class="h4 fw-bold text-warning mb-0">{{ $poHariIniMenunggu }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="small text-muted">Selesai</div>
                            <div class="h4 fw-bold text-success mb-0">{{ $poHariIniSelesai }}</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded bg-light">
                            <div class="small text-muted">Dibatalkan</div>
                            <div class="h4 fw-bold text-danger mb-0">{{ $poHariIniDibatalkan }}</div>
                        </div>
                    </div>
                </div>
                <a href="{{ route('owner.laporan.rekap-dapur', ['tanggal_po' => $today]) }}"
                   class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                    Lihat Rekap Dapur Hari Ini
                </a>
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Katalog Master Menu & Akses Cepat</h2>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Menu aktif saat ini: <strong class="text-dark">{{ $menuAktif }}</strong> dari
                    <strong class="text-dark">{{ $totalMenu }}</strong> total menu terdaftar.
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('owner.menu.index') }}" class="btn btn-sipom btn-sm fw-semibold">
                        Kelola Master Menu & Modal / HPP
                    </a>
                    <a href="{{ route('owner.laporan.laba-rugi') }}" class="btn btn-outline-secondary btn-sm">
                        Filter & Ekspor Laporan Laba Bersih (CSV / PDF)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection