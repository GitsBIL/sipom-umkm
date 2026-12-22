@extends('layouts.app')

@section('title', 'Pesanan PO & Klasterisasi Rute')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Daftar Pesanan Pre-Order / PO & Klasterisasi Rute</h1>
        <p class="text-muted small mb-0">
            Kelola status pesanan volatil tanpa menghapus data, saring berdasarkan tanggal PO dan klaster rute pengiriman.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.pesanan.csv-rute', ['tanggal_po' => $tanggalPo ?: $today, 'rute' => $rute]) }}"
           class="btn btn-success btn-sm fw-semibold">
            Ekspor CSV Rute
        </a>
        <a href="{{ route('admin.pesanan.print-rute', ['tanggal_po' => $tanggalPo ?: $today, 'rute' => $rute]) }}"
           target="_blank"
           rel="noopener"
           class="btn btn-outline-primary btn-sm fw-semibold">
            Cetak Daftar Rute
        </a>
        <a href="{{ route('admin.pesanan.create') }}" class="btn btn-sipom btn-sm fw-semibold">
            + Input Order WA
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    @foreach ($ruteOptions as $ruteOption)
        <div class="col-md-4">
            <div class="card card-sipom kpi-card h-100">
                <div class="card-body py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Klaster: {{ $ruteOption }}</div>
                        <div class="kpi-value">{{ $ruteSummary[$ruteOption] ?? 0 }}</div>
                        <div class="small text-muted">
                            Pesanan aktif {{ $tanggalPo !== '' ? 'tgl ' . \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') : '(semua tanggal PO)' }}
                        </div>
                    </div>
                    <a href="{{ route('admin.pesanan.index', array_merge(request()->query(), ['rute' => $ruteOption])) }}"
                       class="btn btn-sm btn-outline-secondary">
                        Filter
                    </a>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.pesanan.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label for="tanggal_po" class="form-label small fw-semibold mb-1">Tanggal PO</label>
                <input type="date" id="tanggal_po" name="tanggal_po" value="{{ $tanggalPo }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="rute" class="form-label small fw-semibold mb-1">Rute Pengiriman</label>
                <select id="rute" name="rute" class="form-select form-select-sm">
                    <option value="all" {{ $rute === 'all' ? 'selected' : '' }}>Semua Rute</option>
                    @foreach ($ruteOptions as $opt)
                        <option value="{{ $opt }}" {{ $rute === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status_pesanan" class="form-label small fw-semibold mb-1">Status Pesanan</label>
                <select id="status_pesanan" name="status_pesanan" class="form-select form-select-sm">
                    <option value="all" {{ $statusPesanan === 'all' ? 'selected' : '' }}>Semua Status</option>
                    @foreach ($statusPesananOptions as $opt)
                        <option value="{{ $opt }}" {{ $statusPesanan === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="status_bayar" class="form-label small fw-semibold mb-1">Status Bayar</label>
                <select id="status_bayar" name="status_bayar" class="form-select form-select-sm">
                    <option value="all" {{ $statusBayar === 'all' ? 'selected' : '' }}>Semua Status</option>
                    @foreach ($statusBayarOptions as $opt)
                        <option value="{{ $opt }}" {{ $statusBayar === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Kode / Nama / WA</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="PO-... / nama">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Filter</button>
                <a href="{{ route('admin.pesanan.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
        <div class="mt-2">
            <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today]) }}" class="small text-decoration-none">
                Tampilkan khusus PO hari ini ({{ \Illuminate\Support\Carbon::parse($today)->format('d/m/Y') }})
            </a>
        </div>
    </div>
</div>

<div class="card card-sipom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode PO & Sumber</th>
                    <th>Pelanggan</th>
                    <th>Tanggal PO & Rute</th>
                    <th>Ringkasan Menu</th>
                    <th class="text-end">Total Harga</th>
                    <th class="text-center">Status Pesanan</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananList as $item)
                    @php
                        $statusBadge = match ($item->status_pesanan) {
                            'Selesai' => 'text-bg-success',
                            'Diproses' => 'text-bg-primary',
                            'Dikonfirmasi' => 'text-bg-info',
                            'Dibatalkan' => 'text-bg-danger',
                            default => 'text-bg-secondary',
                        };
                        $bayarBadge = match ($item->status_bayar) {
                            'Lunas' => 'text-bg-success',
                            'Menunggu Verifikasi' => 'text-bg-warning text-dark',
                            default => 'text-bg-danger',
                        };
                    @endphp
                    <tr class="{{ $item->isDibatalkan() ? 'table-light text-muted' : '' }}">
                        <td>
                            <div class="fw-semibold">{{ $item->kode_pesanan }}</div>
                            <div class="small text-muted">
                                {{ $item->id_user ? 'WA (' . ($item->user?->nama ?? 'Admin') . ')' : 'Form Publik' }}
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $item->pelanggan?->nama_pelanggan ?? '-' }}</div>
                            <div class="small text-muted">{{ $item->pelanggan?->no_wa ?? '-' }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $item->tanggal_po?->format('d/m/Y') }}</div>
                            <span class="badge text-bg-light border text-dark">{{ $item->rute_pengiriman }}</span>
                        </td>
                        <td class="small">
                            @foreach ($item->detailPesanan as $detail)
                                <div>{{ $detail->qty }}x {{ $detail->menu?->nama_menu ?? '-' }}</div>
                            @endforeach
                        </td>
                        <td class="text-end fw-semibold">
                            Rp {{ number_format((float) $item->total_harga, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $statusBadge }}">{{ $item->status_pesanan }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $bayarBadge }}">{{ $item->status_bayar }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.pesanan.show', $item->id_pesanan) }}" class="btn btn-sm btn-outline-primary">
                                Kelola
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada pesanan yang cocok dengan filter terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($pesananList->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                Menampilkan {{ $pesananList->firstItem() }}–{{ $pesananList->lastItem() }} dari {{ $pesananList->total() }} pesanan
            </small>
            <div>
                {{ $pesananList->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
@endsection