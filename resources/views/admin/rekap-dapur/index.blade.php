@extends('layouts.app')

@section('title', 'Rekapitulasi Pesanan & Dapur')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Rekapitulasi Pesanan & Dapur (FEAT-09)</h1>
        <p class="text-muted small mb-0">
            Akumulasi total porsi per menu yang harus dimasak pada tanggal Pre-Order / PO terpilih.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.rekap-dapur.csv', ['tanggal_po' => $tanggalPo, 'mode' => $mode]) }}"
           class="btn btn-success btn-sm fw-semibold">
            Ekspor CSV Dapur
        </a>
        <a href="{{ route('admin.rekap-dapur.print', ['tanggal_po' => $tanggalPo, 'mode' => $mode]) }}"
           target="_blank"
           rel="noopener"
           class="btn btn-sipom btn-sm fw-semibold">
            Cetak Lembar Masak Dapur
        </a>
    </div>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.rekap-dapur.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="tanggal_po" class="form-label small fw-semibold mb-1">Tanggal Pre-Order / PO</label>
                <input type="date" id="tanggal_po" name="tanggal_po" value="{{ $tanggalPo }}" class="form-control">
            </div>
            <div class="col-md-5">
                <label for="mode" class="form-label small fw-semibold mb-1">Filter Kelompok Status Pesanan</label>
                <select id="mode" name="mode" class="form-select">
                    @foreach ($modeMap as $key => $meta)
                        <option value="{{ $key }}" {{ $mode === $key ? 'selected' : '' }}>
                            {{ $meta['label'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sipom">Tampilkan Rekap</button>
                <a href="{{ route('admin.rekap-dapur.index') }}" class="btn btn-outline-secondary">Default Hari Ini</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-success h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Siap Dimasak (Dikonfirmasi + Diproses)</div>
                <div class="kpi-value text-success">{{ $jumlahOrderSiapMasak }} order</div>
                <div class="small text-muted">Acuan default produksi dapur</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Menunggu Konfirmasi (Terpisah)</div>
                <div class="kpi-value text-warning">{{ $jumlahOrderMenunggu }} order</div>
                <div class="small text-muted">{{ $totalPorsiMenunggu }} porsi belum dikonfirmasi</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Pesanan Selesai</div>
                <div class="kpi-value">{{ $jumlahOrderSelesai }} order</div>
                <div class="small text-muted">Sudah rampung pada tgl ini</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Dibatalkan (Dikecualikan)</div>
                <div class="kpi-value text-danger">{{ $jumlahOrderDibatalkan }} order</div>
                <div class="small text-muted">Tidak dihitung ke porsi dapur</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h2 class="h6 fw-bold mb-0">Total Porsi per Menu — {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}</h2>
                    <div class="small text-muted">Mode aktif: {{ $modeLabel }}</div>
                </div>
                <span class="badge text-bg-primary fs-6">Total: {{ $totalPorsiTampil }} Porsi</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Menu</th>
                            <th class="text-center">Jumlah Pesanan</th>
                            <th class="text-center">Kuota Harian</th>
                            <th class="text-end">Total Porsi Dimasak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapMenu as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->nama_menu }}</td>
                                <td class="text-center">{{ $row->jumlah_pesanan }}</td>
                                <td class="text-center">{{ $row->kuota_harian }} porsi</td>
                                <td class="text-end fw-bold fs-5 text-dark">{{ $row->total_porsi }} porsi</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Belum ada porsi pada tanggal PO {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }} untuk filter status terpilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($rekapMenu->isNotEmpty())
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="3" class="text-end">Total Seluruh Porsi</th>
                                <th class="text-end fs-5 text-success">{{ $totalPorsiTampil }} porsi</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Daftar Catatan Khusus Item ({{ $catatanKhusus->count() }})</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kode PO</th>
                            <th>Pelanggan</th>
                            <th>Menu & Qty</th>
                            <th>Catatan Khusus</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($catatanKhusus as $cat)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.pesanan.show', $cat->id_pesanan) }}" class="fw-semibold text-decoration-none">
                                        {{ $cat->kode_pesanan }}
                                    </a>
                                </td>
                                <td class="small">{{ $cat->nama_pelanggan }}</td>
                                <td class="small fw-semibold">{{ $cat->qty }}x {{ $cat->nama_menu }}</td>
                                <td class="small text-danger fw-semibold">{{ $cat->catatan_item }}</td>
                                <td><span class="badge text-bg-secondary">{{ $cat->status_pesanan }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">
                                    Tidak ada catatan khusus item pada kelompok status terpilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-sipom border-warning">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Info Terpisah: Menunggu Konfirmasi</h2>
                <span class="badge text-bg-warning text-dark">{{ $totalPorsiMenunggu }} porsi</span>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-3">
                    Daftar di bawah ini adalah pesanan tanggal <strong>{{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}</strong>
                    yang masih berstatus <em>Menunggu Konfirmasi</em> sehingga <strong>belum digabungkan</strong> ke total default siap dimasak.
                </p>

                @if ($rekapMenunggu->isNotEmpty())
                    <ul class="list-group list-group-flush small mb-3">
                        @foreach ($rekapMenunggu as $row)
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <span>{{ $row->nama_menu }}</span>
                                <span class="badge text-bg-light border text-dark">{{ $row->total_porsi }} porsi ({{ $row->jumlah_pesanan }} order)</span>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $tanggalPo, 'status_pesanan' => 'Menunggu Konfirmasi']) }}"
                       class="btn btn-sm btn-outline-warning text-dark w-100 fw-semibold">
                        Tinjau Pesanan Menunggu Konfirmasi
                    </a>
                @else
                    <div class="alert alert-light border small mb-0">
                        Tidak ada pesanan Menunggu Konfirmasi pada tanggal PO ini.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection