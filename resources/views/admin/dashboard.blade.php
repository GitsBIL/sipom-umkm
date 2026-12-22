@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Dashboard Operasional Admin</h1>
        <p class="text-muted small mb-0">
            Ringkasan aktivitas Pre-Order / PO tanggal {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('d F Y') }}.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.pesanan.create') }}" class="btn btn-sipom btn-sm fw-semibold">+ Input Order WA</a>
        <a href="{{ route('admin.rekap-dapur.index') }}" class="btn btn-outline-primary btn-sm">Rekap Dapur</a>
        <a href="{{ route('admin.biaya.create') }}" class="btn btn-outline-secondary btn-sm">+ Catat Biaya Operasional</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body">
                <div class="kpi-label">Pesanan Aktif Hari Ini</div>
                <div class="kpi-value mt-1">{{ $pesananHariIni }}</div>
                <div class="small text-muted">Tidak termasuk status Dibatalkan</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body">
                <div class="kpi-label">Menunggu Konfirmasi</div>
                <div class="kpi-value mt-1">{{ $menungguKonfirmasi }}</div>
                <div class="small text-muted">Perlu tindak lanjut Admin</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body">
                <div class="kpi-label">Verifikasi Pembayaran</div>
                <div class="kpi-value mt-1">{{ $menungguVerifikasiBayar }}</div>
                <div class="small text-muted">Status Menunggu Verifikasi</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body">
                <div class="kpi-label">Biaya Operasional Hari Ini</div>
                <div class="kpi-value mt-1">Rp {{ number_format((float) $biayaOperasionalHariIni, 0, ',', '.') }}</div>
                <div class="small text-muted">Total pengeluaran tercatat</div>
            </div>
        </div>
    </div>
</div>

<div class="card card-sipom">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-bold mb-0">5 Pesanan Terbaru</h2>
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn-sm btn-outline-secondary">Lihat Semua Pesanan</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode PO</th>
                    <th>Pelanggan</th>
                    <th>Tanggal PO</th>
                    <th>Rute</th>
                    <th class="text-end">Total Harga</th>
                    <th>Status Pesanan</th>
                    <th>Status Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananTerbaru as $item)
                    <tr>
                        <td class="fw-semibold">{{ $item->kode_pesanan }}</td>
                        <td>
                            {{ $item->pelanggan?->nama_pelanggan ?? '-' }}<br>
                            <small class="text-muted">{{ $item->pelanggan?->no_wa ?? '-' }}</small>
                        </td>
                        <td>{{ $item->tanggal_po?->format('d/m/Y') }}</td>
                        <td>{{ $item->rute_pengiriman }}</td>
                        <td class="text-end">Rp {{ number_format((float) $item->total_harga, 0, ',', '.') }}</td>
                        <td><span class="badge text-bg-secondary">{{ $item->status_pesanan }}</span></td>
                        <td><span class="badge text-bg-info">{{ $item->status_bayar }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.pesanan.show', $item->id_pesanan) }}" class="btn btn-sm btn-outline-primary">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada data pesanan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection