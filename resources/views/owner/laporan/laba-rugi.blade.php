@extends('layouts.app')

@section('title', 'Laporan Laba Bersih')

@push('styles')
<style>
    .profit-hero-card {
        border-radius: 1rem;
        border: 2px solid #A7D7B7;
        background-color: #FFFFFF;
        overflow: hidden;
    }

    .profit-hero-card.is-loss {
        border-color: #F5ABA2;
    }

    .profit-hero-top {
        background-color: #E6F4EA;
        color: #005123;
        padding: 1.35rem 1.25rem;
    }

    .profit-hero-card.is-loss .profit-hero-top {
        background-color: #FFDAD5;
        color: #930009;
    }

    .profit-hero-amount {
        font-size: clamp(1.75rem, 5vw, 2.5rem);
        font-weight: 800;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .profit-breakdown-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding: 0.65rem 0;
        border-bottom: 1px dashed #E5E7EB;
        font-size: 0.95rem;
    }

    .profit-breakdown-row:last-child {
        border-bottom: 0;
    }
</style>
@endpush

@section('content')
@php
    $sevenDaysAgo = \Illuminate\Support\Carbon::parse($today, 'Asia/Jakarta')->subDays(6)->toDateString();
    $isTodayRange = $tanggalMulai === $today && $tanggalSelesai === $today;
    $is7DaysRange = $tanggalMulai === $sevenDaysAgo && $tanggalSelesai === $today;
    $isMonthRange = $tanggalMulai === $startOfMonth && $tanggalSelesai === $today;

    $ongkirTerpisah = isset($totalOngkir)
        ? bcadd((string) $totalOngkir, '0', 2)
        : bcadd((string) $transaksiLunas->sum('biaya_pengiriman'), '0', 2);

    $omzetMakanan = bcadd((string) $totalOmzet, '0', 2);
    $totalUangMasuk = isset($totalTagihanMasuk)
        ? bcadd((string) $totalTagihanMasuk, '0', 2)
        : bcadd($omzetMakanan, $ongkirTerpisah, 2);

    $modalBahan = bcadd((string) $totalHpp, '0', 2);
    $biayaHarian = bcadd((string) $totalBiaya, '0', 2);
    $untungBersih = bcadd((string) $labaBersih, '0', 2);
    $isRugi = bccomp($untungBersih, '0.00', 2) < 0;

    $biayaMap = $biayaPerKategori->keyBy('kategori_biaya');
    $semuaKategoriBiaya = \App\Models\BiayaOperasional::KATEGORI_OPTIONS;

    $kategoriStyle = function (string $kat): string {
        return match ($kat) {
            'Belanja Pasar' => 'background-color: #E6F4EA; color: #005123;',
            'Gas' => 'background-color: #FFF1EB; color: #A83900;',
            'Kemasan' => 'background-color: #CDE5FF; color: #001D32;',
            'Transport' => 'background-color: #FFDCC3; color: #2F1500;',
            default => 'background-color: #F3F4F6; color: #374151;',
        };
    };
@endphp

<div class="mb-3">
    <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Laporan Laba Bersih</h1>
    <p class="text-muted small mb-0">
        Periode <strong>{{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }}</strong>
        s.d. <strong>{{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}</strong>
        &middot; Basis: Transaksi Lunas &amp; Non-Dibatalkan.
    </p>
</div>

{{-- Pilihan Periode Cepat + Rentang Tanggal --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $today, 'tanggal_selesai' => $today]) }}"
               class="btn btn-sm rounded-pill px-3 {{ $isTodayRange ? 'btn-sipom' : 'bg-white border text-dark' }}">
                Hari Ini
            </a>
            <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $sevenDaysAgo, 'tanggal_selesai' => $today]) }}"
               class="btn btn-sm rounded-pill px-3 {{ $is7DaysRange ? 'btn-sipom' : 'bg-white border text-dark' }}">
                7 Hari
            </a>
            <a href="{{ route('owner.laporan.laba-rugi', ['tanggal_mulai' => $startOfMonth, 'tanggal_selesai' => $today]) }}"
               class="btn btn-sm rounded-pill px-3 {{ $isMonthRange ? 'btn-sipom' : 'bg-white border text-dark' }}">
                Bulan Ini
            </a>
        </div>

        <form method="GET" action="{{ route('owner.laporan.laba-rugi') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3">
                <label for="tanggal_selesai" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-sipom btn-sm px-3">Tampilkan</button>
                <a href="{{ route('owner.laporan.laba-rugi') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Bulan Ini</a>
            </div>
        </form>
    </div>
</div>

{{-- KARTU UTAMA PALING ATAS: UNTUNG BERSIH / RUGI + TOTAL UANG MASUK (SATU KALI SAJA) --}}
<div class="profit-hero-card shadow-sm mb-4 {{ $isRugi ? 'is-loss' : '' }}">
    <div class="profit-hero-top">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <div class="fw-bold text-uppercase small" style="letter-spacing: 0.08em;">
                    {{ $isRugi ? 'RUGI' : 'UNTUNG BERSIH' }}
                </div>
                <div class="profit-hero-amount mt-1">
                    {{ $isRugi ? '−Rp ' : 'Rp ' }}{{ number_format(abs((float) $untungBersih), 0, ',', '.') }}
                </div>
                <div class="small mt-1 opacity-75">
                    Dari {{ $transaksiLunas->count() }} pesanan lunas &amp; {{ $daftarBiaya->count() }} catatan biaya harian
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('owner.laporan.laba-rugi.csv', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
                   class="btn btn-sm btn-light border fw-bold d-inline-flex align-items-center gap-1"
                   style="min-height: 40px; color: #005123;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <polyline points="7 10 12 15 17 10"/>
                        <line x1="12" y1="15" x2="12" y2="3"/>
                    </svg>
                    Unduh Excel
                </a>
                <a href="{{ route('owner.laporan.laba-rugi.print', ['tanggal_mulai' => $tanggalMulai, 'tanggal_selesai' => $tanggalSelesai]) }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-sm btn-sipom d-inline-flex align-items-center gap-1"
                   style="min-height: 40px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                        <rect x="6" y="14" width="12" height="8"/>
                    </svg>
                    Cetak PDF
                </a>
            </div>
        </div>
    </div>

    <div class="p-3 p-sm-4">
        <div class="profit-breakdown-row">
            <span class="text-muted fw-semibold">Penjualan makanan</span>
            <span class="fw-bold text-dark tabular-nums">Rp {{ number_format((float) $omzetMakanan, 0, ',', '.') }}</span>
        </div>
        <div class="profit-breakdown-row">
            <span class="text-muted fw-semibold">Modal bahan</span>
            <span class="fw-bold tabular-nums" style="color: var(--sipom-secondary);">&minus; Rp {{ number_format((float) $modalBahan, 0, ',', '.') }}</span>
        </div>
        <div class="profit-breakdown-row">
            <span class="text-muted fw-semibold">Biaya harian</span>
            <span class="fw-bold tabular-nums text-danger">&minus; Rp {{ number_format((float) $biayaHarian, 0, ',', '.') }}</span>
        </div>

        <div class="mt-3 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <div>
                <span class="fw-bold text-dark">Total Uang Masuk:</span>
                <strong class="tabular-nums" style="color: var(--sipom-primary);">Rp {{ number_format((float) $totalUangMasuk, 0, ',', '.') }}</strong>
                <span class="text-muted tabular-nums">(termasuk ongkir Rp {{ number_format((float) $ongkirTerpisah, 0, ',', '.') }})</span>
            </div>
            <span class="text-muted">
                Tidak dihitung: {{ $jumlahDibatalkan }} batal &middot; {{ $jumlahBelumLunas }} belum lunas
            </span>
        </div>
    </div>
</div>

{{-- RINCIAN HP (< 768px): CIUT DI BALIK TOMBOL "LIHAT RINCIAN" --}}
<div class="d-md-none mb-4">
    <button type="button"
            class="btn btn-sipom-outline w-100 fw-bold mb-3"
            style="min-height: 46px;"
            id="btnToggleRincianMobile"
            data-bs-toggle="collapse"
            data-bs-target="#rincianLaporanMobile"
            aria-expanded="false"
            aria-controls="rincianLaporanMobile">
        Lihat Rincian
    </button>

    <div class="collapse" id="rincianLaporanMobile">
        <div class="card card-sipom mb-3">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Biaya Harian (5 Kategori)</h2>
            </div>
            <div class="card-body p-3">
                @foreach ($semuaKategoriBiaya as $katNama)
                    @php
                        $rowKat = $biayaMap->get($katNama);
                        $nomKat = $rowKat ? (float) $rowKat->total_nominal : 0;
                        $jmlKat = $rowKat ? (int) $rowKat->jumlah_transaksi : 0;
                    @endphp
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom small">
                        <div>
                            <span class="sipom-pill" style="{{ $kategoriStyle($katNama) }}">{{ $katNama }}</span>
                            <span class="text-muted ms-1">({{ $jmlKat }}x)</span>
                        </div>
                        <strong class="tabular-nums">Rp {{ number_format($nomKat, 0, ',', '.') }}</strong>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card card-sipom mb-3">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Penjualan &amp; Modal Bahan per Menu</h2>
            </div>
            <div class="card-body p-3">
                @forelse ($marginPerMenu as $row)
                    <div class="border rounded p-2 px-3 mb-2 small">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <strong class="text-dark">{{ $row->nama_menu }}</strong>
                            <span class="badge text-bg-light border text-dark tabular-nums">{{ $row->total_porsi }} porsi</span>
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
                    <div class="text-center text-muted small py-3">Belum ada penjualan lunas pada periode ini.</div>
                @endforelse
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Transaksi Lunas ({{ $transaksiLunas->count() }})</h2>
            </div>
            <div class="card-body p-3">
                @forelse ($transaksiLunas as $trx)
                    @php
                        $buktiLunas = $trx->pembayaran->firstWhere('bukti_transfer', '!=', null);
                        $subMakanan = $trx->subtotal_menu ?? (string) $trx->total_harga;
                        $untungTrx = bcsub($subMakanan, bcadd((string) $trx->total_hpp, '0', 2), 2);
                    @endphp
                    <div class="border rounded p-2 px-3 mb-2 small">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="font-mono fw-bold" style="color: var(--sipom-primary);">{{ $trx->kode_pesanan }}</div>
                                <div class="text-dark fw-semibold">{{ $trx->pelanggan?->nama_pelanggan ?? '-' }}</div>
                                <div class="text-muted tabular-nums">{{ $trx->tanggal_po?->format('d/m/Y') }} &middot; {{ $trx->status_pesanan }}</div>
                            </div>
                            @if ($buktiLunas)
                                <a href="{{ route('pembayaran.bukti', $buktiLunas) }}" target="_blank" rel="noopener" class="btn btn-sm btn-sipom-outline">
                                    Bukti
                                </a>
                            @endif
                        </div>
                        <div class="mt-2 pt-2 border-top d-flex flex-wrap justify-content-between gap-1 tabular-nums">
                            <span>Makanan: <strong>Rp {{ number_format((float) $subMakanan, 0, ',', '.') }}</strong></span>
                            <span>Modal: Rp {{ number_format((float) $trx->total_hpp, 0, ',', '.') }}</span>
                            <span style="color: var(--sipom-primary);">Untung: <strong>Rp {{ number_format((float) $untungTrx, 0, ',', '.') }}</strong></span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted small py-3">Belum ada transaksi lunas pada periode ini.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- RINCIAN DESKTOP (>= 768px): TERBUKA RAPI DALAM TABEL --}}
<div class="d-none d-md-block">
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card card-sipom h-100">
                <div class="card-header py-3">
                    <h2 class="h6 fw-bold mb-0">Rincian Penjualan &amp; Modal Bahan per Menu</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Nama Menu</th>
                                <th class="text-center">Porsi</th>
                                <th class="text-end">Penjualan</th>
                                <th class="text-end">Modal Bahan</th>
                                <th class="text-end">Untung Kotor</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($marginPerMenu as $row)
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
                                    <td colspan="5" class="text-center text-muted py-4">Tidak ada penjualan lunas pada periode ini.</td>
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
                    <h2 class="h6 fw-bold mb-0">Biaya Harian (5 Kategori Operasional)</h2>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Kategori</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Total Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($semuaKategoriBiaya as $katNama)
                                @php
                                    $rowKat = $biayaMap->get($katNama);
                                    $nomKat = $rowKat ? (float) $rowKat->total_nominal : 0;
                                    $jmlKat = $rowKat ? (int) $rowKat->jumlah_transaksi : 0;
                                @endphp
                                <tr>
                                    <td><span class="sipom-pill" style="{{ $kategoriStyle($katNama) }}">{{ $katNama }}</span></td>
                                    <td class="text-center tabular-nums">{{ $jmlKat }}x</td>
                                    <td class="text-end fw-semibold tabular-nums">Rp {{ number_format($nomKat, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="table-light">
                                <th colspan="2" class="text-end">Total Biaya Harian</th>
                                <th class="text-end text-danger tabular-nums">Rp {{ number_format((float) $biayaHarian, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-sipom mb-4">
        <div class="card-header py-3">
            <h2 class="h6 fw-bold mb-0">Daftar Transaksi Lunas &amp; Non-Dibatalkan ({{ $transaksiLunas->count() }})</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal PO</th>
                        <th>Kode PO</th>
                        <th>Pelanggan</th>
                        <th>Status</th>
                        <th class="text-end">Penjualan Makanan</th>
                        <th class="text-end">Modal Bahan</th>
                        <th class="text-end">Untung Kotor</th>
                        <th class="text-center">Bukti</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transaksiLunas as $trx)
                        @php
                            $buktiLunas = $trx->pembayaran->firstWhere('bukti_transfer', '!=', null);
                            $subMakanan = $trx->subtotal_menu ?? (string) $trx->total_harga;
                            $untungTrx = bcsub($subMakanan, bcadd((string) $trx->total_hpp, '0', 2), 2);
                        @endphp
                        <tr>
                            <td class="text-nowrap tabular-nums">{{ $trx->tanggal_po?->format('d/m/Y') }}</td>
                            <td class="font-mono fw-bold" style="color: var(--sipom-primary);">{{ $trx->kode_pesanan }}</td>
                            <td>{{ $trx->pelanggan?->nama_pelanggan ?? '-' }}</td>
                            <td><span class="sipom-pill badge-status-dikonfirmasi">{{ $trx->status_pesanan }}</span></td>
                            <td class="text-end tabular-nums">Rp {{ number_format((float) $subMakanan, 0, ',', '.') }}</td>
                            <td class="text-end tabular-nums">Rp {{ number_format((float) $trx->total_hpp, 0, ',', '.') }}</td>
                            <td class="text-end fw-bold tabular-nums" style="color: var(--sipom-primary);">
                                Rp {{ number_format((float) $untungTrx, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                @if ($buktiLunas)
                                    <a href="{{ route('pembayaran.bukti', $buktiLunas) }}" target="_blank" rel="noopener" class="btn btn-sm btn-sipom-outline">
                                        Lihat
                                    </a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">Belum ada transaksi lunas pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-sipom">
        <div class="card-header py-3">
            <h2 class="h6 fw-bold mb-0">Rincian Biaya Harian ({{ $daftarBiaya->count() }})</h2>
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
                            <td class="text-nowrap tabular-nums">{{ $biaya->tanggal_biaya?->format('d/m/Y') }}</td>
                            <td><span class="sipom-pill" style="{{ $kategoriStyle($biaya->kategori_biaya) }}">{{ $biaya->kategori_biaya }}</span></td>
                            <td>{{ $biaya->deskripsi_biaya }}</td>
                            <td class="small text-muted">{{ $biaya->user?->nama ?? '-' }}</td>
                            <td class="text-end fw-bold tabular-nums">Rp {{ number_format((float) $biaya->nominal_biaya, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Tidak ada catatan biaya harian pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const toggleBtn = document.getElementById('btnToggleRincianMobile');
    const panel = document.getElementById('rincianLaporanMobile');
    if (toggleBtn && panel) {
        panel.addEventListener('shown.bs.collapse', function () {
            toggleBtn.textContent = 'Sembunyikan Rincian';
        });
        panel.addEventListener('hidden.bs.collapse', function () {
            toggleBtn.textContent = 'Lihat Rincian';
        });
    }
})();
</script>
@endpush