@extends('layouts.app')

@section('title', 'Laporan Laba Rugi Bersih')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Laporan Laba Rugi Bersih (FEAT-10 & FEAT-11)</h1>
        <p class="text-muted small mb-0">
            Kalkulasi akurat 0% selisih berdasarkan snapshot transaksi <strong>Lunas</strong> & non-<strong>Dibatalkan</strong>
            pada rentang tanggal PO terpilih.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('owner.laporan.laba-rugi.csv', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
           class="btn btn-success btn-sm fw-semibold">
            Ekspor CSV (Excel)
        </a>
        <a href="{{ route('owner.laporan.laba-rugi.print', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
           target="_blank"
           rel="noopener"
           class="btn btn-sipom btn-sm fw-semibold">
            Cetak / Simpan PDF
        </a>
    </div>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('owner.laporan.laba-rugi') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Dari Tanggal PO / Biaya</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label for="tanggal_selesai" class="form-label small fw-semibold mb-1">Sampai Tanggal PO / Biaya</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-6 d-flex gap-2 flex-wrap">
                <button type="submit" class="btn btn-sipom btn-sm">Tampilkan Laporan</button>
                <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]) }}"
                   class="btn btn-outline-secondary btn-sm">
                    Hari Ini
                </a>
                <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $startOfMonth, 'tanggal_selesai' => $today]) }}"
                   class="btn btn-outline-secondary btn-sm">
                    Bulan Ini
                </a>
            </div>
        </form>
    </div>
</div>

@php $labaNegatif = bccomp($labaBersih, '0', 2) < 0; @endphp

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Omzet (Lunas)</div>
                <div class="kpi-value">Rp {{ number_format((float) $totalOmzet, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ $transaksiLunas->count() }} pesanan lunas</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-warning h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Modal / HPP Terjual</div>
                <div class="kpi-value">Rp {{ number_format((float) $totalHpp, 0, ',', '.') }}</div>
                <div class="small text-muted">Laba Kotor: Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Biaya Operasional</div>
                <div class="kpi-value">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</div>
                <div class="small text-muted">{{ $daftarBiaya->count() }} catatan pengeluaran</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card card-sipom kpi-card {{ $labaNegatif ? 'kpi-accent' : 'kpi-success' }} h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Laba Bersih Periode</div>
                <div class="kpi-value {{ $labaNegatif ? 'text-danger' : 'text-success' }}">
                    {{ $labaNegatif ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $labaBersih), 0, ',', '.') }}
                </div>
                <div class="small text-muted">Omzet - HPP - Biaya Operasional</div>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-light border small mb-4">
    <strong>Transparansi Cakupan Data Periode {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}:</strong>
    Pesanan dikecualikan dari perhitungan Laba Bersih:
    <strong>{{ $jumlahDibatalkan }}</strong> pesanan <em>Dibatalkan</em> dan
    <strong>{{ $jumlahBelumLunas }}</strong> pesanan aktif berstatus bayar <em>Belum Bayar / Menunggu Verifikasi</em>.
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card card-sipom h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Ringkasan Margin per Menu Terjual (Snapshot)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nama Menu</th>
                            <th class="text-center">Porsi</th>
                            <th class="text-end">Total Omzet</th>
                            <th class="text-end">Total Modal / HPP</th>
                            <th class="text-end">Margin Kotor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($marginPerMenu as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row->nama_menu }}</td>
                                <td class="text-center">{{ $row->total_porsi }}</td>
                                <td class="text-end">Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format((float) $row->total_hpp, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold text-success">
                                    Rp {{ number_format((float) $row->margin_kotor, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Tidak ada penjualan Lunas pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-sipom h-100">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Ringkasan Biaya Operasional per Kategori</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="text-center">Transaksi</th>
                            <th class="text-end">Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($biayaPerKategori as $kat)
                            <tr>
                                <td class="fw-semibold">{{ $kat->kategori_biaya }}</td>
                                <td class="text-center">{{ $kat->jumlah_transaksi }}x</td>
                                <td class="text-end fw-semibold">Rp {{ number_format((float) $kat->total_nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">Tidak ada Biaya Operasional pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($biayaPerKategori->isNotEmpty())
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="2" class="text-end">Total Biaya Operasional</th>
                                <th class="text-end text-danger">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card card-sipom mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Rincian Transaksi Pesanan Lunas ({{ $transaksiLunas->count() }})</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal PO</th>
                    <th>Kode PO</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                    <th class="text-end">Omzet</th>
                    <th class="text-end">Modal / HPP</th>
                    <th class="text-end">Margin Kotor</th>
                    <th class="text-center">Bukti</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksiLunas as $trx)
                    @php $buktiLunas = $trx->pembayaran->firstWhere('bukti_transfer', '!=', null); @endphp
                    <tr>
                        <td class="text-nowrap">{{ $trx->tanggal_po?->format('d/m/Y') }}</td>
                        <td class="fw-semibold">{{ $trx->kode_pesanan }}</td>
                        <td>{{ $trx->pelanggan?->nama_pelanggan ?? '-' }}</td>
                        <td><span class="badge text-bg-secondary">{{ $trx->status_pesanan }}</span></td>
                        <td class="text-end">Rp {{ number_format((float) $trx->total_harga, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format((float) $trx->total_hpp, 0, ',', '.') }}</td>
                        <td class="text-end fw-semibold text-success">Rp {{ number_format((float) $trx->margin_kotor, 0, ',', '.') }}</td>
                        <td class="text-center">
                            @if ($buktiLunas)
                                <a href="{{ route('pembayaran.bukti', $buktiLunas) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    Lihat
                                </a>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada transaksi Lunas pada periode terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card card-sipom">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0">Rincian Biaya Operasional ({{ $daftarBiaya->count() }})</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Deskripsi Biaya</th>
                    <th>Dicatat Oleh</th>
                    <th class="text-end">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarBiaya as $biaya)
                    <tr>
                        <td class="text-nowrap">{{ $biaya->tanggal_biaya?->format('d/m/Y') }}</td>
                        <td><span class="badge text-bg-light border text-dark">{{ $biaya->kategori_biaya }}</span></td>
                        <td>{{ $biaya->deskripsi_biaya }}</td>
                        <td class="small text-muted">{{ $biaya->user?->nama ?? '-' }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format((float) $biaya->nominal_biaya, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Tidak ada catatan Biaya Operasional pada periode terpilih.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection