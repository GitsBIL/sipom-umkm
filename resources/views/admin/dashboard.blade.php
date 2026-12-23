@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
@php
    $counts = $statusCounts ?? [];
    $statMenunggu = (int) ($counts['Menunggu Konfirmasi'] ?? ($menungguKonfirmasi ?? 0));
    $statDikonfirmasi = (int) ($counts['Dikonfirmasi'] ?? 0);
    $statDiproses = (int) ($counts['Diproses'] ?? 0);
    $statSelesai = (int) ($counts['Selesai'] ?? 0);
    $statDibatalkan = (int) ($counts['Dibatalkan'] ?? 0);
    $verifBayar = (int) ($countMenungguVerifikasi ?? ($menungguVerifikasiBayar ?? 0));
    $belumDiurusLain = (int) ($pesananBelumDiurusTanggalLain ?? 0);
    $biayaHariIni = (float) ($biayaOperasionalHariIni ?? 0);
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Halo, Admin</h1>
        <p class="text-muted small mb-0">
            Ringkasan operasional Pre-Order / PO hari ini,
            {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y') }}.
        </p>
    </div>
    <a href="{{ route('admin.pesanan.create') }}"
       class="btn btn-sipom btn-sm px-3 d-inline-flex align-items-center gap-2 align-self-start align-self-md-center"
       style="min-height: 40px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Catat Order WA Baru
    </a>
</div>

{{-- 3 Kartu Pintasan Cepat --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <a href="{{ route('admin.pembayaran.index') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--sipom-orange-soft); color: var(--sipom-secondary);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                        <path d="M7 15h4"/>
                    </svg>
                </span>
                @if ($verifBayar > 0)
                    <span class="sipom-nav-badge tabular-nums">{{ $verifBayar }}</span>
                @else
                    <span class="small fw-bold" style="color: var(--sipom-primary);">Buka &rarr;</span>
                @endif
            </div>
            <div>
                <div class="fw-bold">Validasi Pembayaran</div>
                <div class="small text-muted">{{ $verifBayar }} bukti menunggu dicek</div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="{{ route('admin.rekap-dapur.index') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--st-dikonfirmasi-bg); color: var(--st-dikonfirmasi-fg);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 11h16"/>
                        <path d="M6 11v6a3 3 0 0 0 3 3h6a3 3 0 0 0 3-3v-6"/>
                        <path d="M9 7V5M12 7V4M15 7V5"/>
                    </svg>
                </span>
                <span class="small fw-bold" style="color: var(--sipom-primary);">Buka &rarr;</span>
            </div>
            <div>
                <div class="fw-bold">Rekap Masak Dapur</div>
                <div class="small text-muted">Total porsi siap dimasak hari ini</div>
            </div>
        </a>
    </div>

    <div class="col-md-4">
        <a href="{{ route('admin.biaya.index') }}" class="quick-action-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                      style="width: 40px; height: 40px; background-color: var(--sipom-surface-low); color: var(--sipom-text);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 3h16v18l-3-2-2 2-3-2-3 2-2-2-3 2V3z"/>
                        <path d="M8 8h8M8 12h6"/>
                    </svg>
                </span>
                <span class="small fw-bold tabular-nums text-muted">Rp {{ number_format($biayaHariIni, 0, ',', '.') }}</span>
            </div>
            <div>
                <div class="fw-bold">Biaya Operasional</div>
                <div class="small text-muted">Catat pengeluaran dapur &amp; pengantaran</div>
            </div>
        </a>
    </div>
</div>

{{-- 5 Kartu Statistik Status Pesanan HARI INI (Periode Seragam) --}}
<div class="mb-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h2 class="h6 fw-bold mb-0 text-muted text-uppercase" style="letter-spacing: 0.04em; font-size: 0.78rem;">
        Status Pesanan Hari Ini ({{ \Illuminate\Support\Carbon::parse($today)->format('d/m/Y') }})
    </h2>
    <span class="small text-muted">
        Total aktif hari ini: <strong class="tabular-nums text-dark">{{ $pesananHariIni ?? 0 }}</strong>
    </span>
</div>

<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <div class="col">
        <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today, 'status_pesanan' => 'Menunggu Konfirmasi']) }}" class="text-decoration-none">
            <div class="card card-sipom h-100" style="border-top: 3px solid #FC6018;">
                <div class="card-body py-3">
                    <span class="sipom-pill badge-status-menunggu mb-2">Menunggu Konfirmasi</span>
                    <div class="kpi-value tabular-nums">{{ $statMenunggu }}</div>
                    <div class="small text-muted">Hari ini</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today, 'status_pesanan' => 'Dikonfirmasi']) }}" class="text-decoration-none">
            <div class="card card-sipom h-100" style="border-top: 3px solid #2563EB;">
                <div class="card-body py-3">
                    <span class="sipom-pill badge-status-dikonfirmasi mb-2">Dikonfirmasi</span>
                    <div class="kpi-value tabular-nums">{{ $statDikonfirmasi }}</div>
                    <div class="small text-muted">Hari ini</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today, 'status_pesanan' => 'Diproses']) }}" class="text-decoration-none">
            <div class="card card-sipom h-100" style="border-top: 3px solid #A83900;">
                <div class="card-body py-3">
                    <span class="sipom-pill badge-status-diproses mb-2">Diproses</span>
                    <div class="kpi-value tabular-nums">{{ $statDiproses }}</div>
                    <div class="small text-muted">Hari ini</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today, 'status_pesanan' => 'Selesai']) }}" class="text-decoration-none">
            <div class="card card-sipom h-100" style="border-top: 3px solid #005123;">
                <div class="card-body py-3">
                    <span class="sipom-pill badge-status-selesai mb-2">Selesai</span>
                    <div class="kpi-value tabular-nums">{{ $statSelesai }}</div>
                    <div class="small text-muted">Hari ini</div>
                </div>
            </div>
        </a>
    </div>

    <div class="col col-12 col-md-4 col-xl">
        <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today, 'status_pesanan' => 'Dibatalkan']) }}" class="text-decoration-none">
            <div class="card card-sipom h-100" style="border-top: 3px solid #930009;">
                <div class="card-body py-3">
                    <span class="sipom-pill badge-status-dibatalkan mb-2">Dibatalkan</span>
                    <div class="kpi-value tabular-nums">{{ $statDibatalkan }}</div>
                    <div class="small text-muted">Hari ini</div>
                </div>
            </div>
        </a>
    </div>
</div>

@if ($belumDiurusLain > 0)
    <div class="p-2 px-3 rounded small mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2"
         style="background-color: #FFFBEB; border: 1px solid #F59E0B; color: #78350F;">
        <span>
            <strong class="tabular-nums">{{ $belumDiurusLain }} pesanan</strong> belum diurus dari tanggal lain.
        </span>
        <a href="{{ route('admin.pesanan.index', ['status_pesanan' => 'Menunggu Konfirmasi']) }}"
           class="fw-bold text-decoration-none"
           style="color: #78350F;">
            Lihat Antrean &rarr;
        </a>
    </div>
@else
    <div class="mb-4"></div>
@endif

{{-- Antrean Pesanan Terbaru --}}
<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h6 fw-bold mb-0">Antrean Pesanan Terbaru</h2>
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn-sm btn-sipom-outline">
        Lihat Semua Pesanan &rarr;
    </a>
</div>

<div class="d-md-none">
    @forelse ($pesananTerbaru as $item)
        @php
            $statusClass = match ($item->status_pesanan) {
                'Dikonfirmasi' => 'badge-status-dikonfirmasi',
                'Diproses' => 'badge-status-diproses',
                'Selesai' => 'badge-status-selesai',
                'Dibatalkan' => 'badge-status-dibatalkan',
                default => 'badge-status-menunggu',
            };
            $bayarClass = match ($item->status_bayar) {
                'Lunas' => 'badge-bayar-lunas',
                'Menunggu Verifikasi' => 'badge-bayar-verifikasi',
                default => 'badge-bayar-belum',
            };
        @endphp
        <div class="card card-sipom mb-2">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="fw-bold text-dark text-truncate">{{ $item->pelanggan?->nama_pelanggan ?? '-' }}</div>
                        <div class="font-mono small fw-bold" style="color: var(--sipom-primary);">{{ $item->kode_pesanan }}</div>
                    </div>
                    <div class="fw-bold tabular-nums flex-shrink-0" style="color: var(--sipom-primary);">
                        Rp {{ number_format((float) $item->total_harga, 0, ',', '.') }}
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <span class="sipom-pill {{ $bayarClass }}">{{ $item->status_bayar }}</span>
                    <span class="sipom-pill {{ $statusClass }}">{{ $item->status_pesanan }}</span>
                </div>
                <a href="{{ route('admin.pesanan.show', $item->id_pesanan) }}" class="btn btn-sm btn-sipom w-100 fw-bold">
                    Lihat Pesanan
                </a>
            </div>
        </div>
    @empty
        <div class="card card-sipom">
            <div class="card-body text-center text-muted py-4">Belum ada pesanan masuk.</div>
        </div>
    @endforelse
</div>

<div class="card card-sipom d-none d-md-block">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode PO</th>
                    <th>Pelanggan &amp; WA</th>
                    <th>Tanggal PO</th>
                    <th>Pengiriman</th>
                    <th class="text-end">Total Tagihan</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-center">Status Pesanan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananTerbaru as $item)
                    @php
                        $statusClass = match ($item->status_pesanan) {
                            'Dikonfirmasi' => 'badge-status-dikonfirmasi',
                            'Diproses' => 'badge-status-diproses',
                            'Selesai' => 'badge-status-selesai',
                            'Dibatalkan' => 'badge-status-dibatalkan',
                            default => 'badge-status-menunggu',
                        };
                        $bayarClass = match ($item->status_bayar) {
                            'Lunas' => 'badge-bayar-lunas',
                            'Menunggu Verifikasi' => 'badge-bayar-verifikasi',
                            default => 'badge-bayar-belum',
                        };
                    @endphp
                    <tr>
                        <td class="font-mono fw-bold" style="color: var(--sipom-primary);">{{ $item->kode_pesanan }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->pelanggan?->nama_pelanggan ?? '-' }}</div>
                            <div class="small text-muted tabular-nums">{{ $item->pelanggan?->no_wa ?? '-' }}</div>
                        </td>
                        <td class="text-nowrap tabular-nums">{{ $item->tanggal_po?->format('d/m/Y') }}</td>
                        <td class="small">{{ $item->cara_terima_label }}</td>
                        <td class="text-end fw-semibold tabular-nums">
                            Rp {{ number_format((float) $item->total_harga, 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <span class="sipom-pill {{ $bayarClass }}">{{ $item->status_bayar }}</span>
                        </td>
                        <td class="text-center">
                            <span class="sipom-pill {{ $statusClass }}">{{ $item->status_pesanan }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.pesanan.show', $item->id_pesanan) }}" class="btn btn-sm btn-sipom-outline">
                                Lihat Pesanan
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Belum ada pesanan masuk.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection