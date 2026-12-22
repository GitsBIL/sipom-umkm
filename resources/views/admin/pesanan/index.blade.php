@extends('layouts.app')

@section('title', 'Pesanan PO')

@section('content')
@php
    $zonaItems = $zonaAktifList ?? collect();
    $counts = $statusCounts ?? [];
    $totalSemuaStatus = array_sum($counts);

    $zonaByRute = [];
    foreach ($zonaItems as $z) {
        $ruteKey = $z->toRutePengiriman();
        $zonaByRute[$ruteKey][] = $z->nama_zona;
    }
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Daftar Pesanan Pre-Order / PO</h1>
        <p class="text-muted small mb-0">
            Pantau antrean pesanan, saring berdasarkan tanggal PO dan pengiriman, lalu kelola progres dapur.
        </p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('admin.pesanan.csv-rute', ['tanggal_po' => $tanggalPo ?: $today, 'rute' => $rute]) }}"
           class="btn btn-sm btn-outline-success fw-semibold d-inline-flex align-items-center gap-1">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Unduh Excel
        </a>
        <a href="{{ route('admin.pesanan.print-rute', ['tanggal_po' => $tanggalPo ?: $today, 'rute' => $rute]) }}"
           target="_blank"
           rel="noopener"
           class="btn btn-sm btn-sipom-outline d-inline-flex align-items-center gap-1">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"/>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8"/>
            </svg>
            Cetak Rute
        </a>
        <a href="{{ route('admin.pesanan.create') }}" class="btn btn-sipom btn-sm d-inline-flex align-items-center gap-1">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"/>
                <line x1="5" y1="12" x2="19" y2="12"/>
            </svg>
            Catat Order WA
        </a>
    </div>
</div>

{{-- Tab 5 Status + Semua --}}
<div class="d-flex flex-wrap gap-2 mb-3" role="tablist" aria-label="Pilihan status pesanan">
    <a href="{{ route('admin.pesanan.index', array_merge(request()->except('page'), ['status_pesanan' => 'all'])) }}"
       class="btn btn-sm rounded-pill {{ $statusPesanan === 'all' ? 'btn-sipom' : 'bg-white border text-dark' }}">
        Semua <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ $totalSemuaStatus }}</span>
    </a>
    @foreach ($statusPesananOptions as $optStatus)
        <a href="{{ route('admin.pesanan.index', array_merge(request()->except('page'), ['status_pesanan' => $optStatus])) }}"
           class="btn btn-sm rounded-pill {{ $statusPesanan === $optStatus ? 'btn-sipom' : 'bg-white border text-dark' }}">
            {{ $optStatus }}
            <span class="badge text-bg-light text-dark ms-1 tabular-nums">{{ (int) ($counts[$optStatus] ?? 0) }}</span>
        </a>
    @endforeach
</div>

{{-- Toolbar Pencarian & Penyaringan --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.pesanan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="status_pesanan" value="{{ $statusPesanan }}">

            <div class="col-6 col-md-2">
                <label for="tanggal_po" class="form-label small fw-semibold mb-1">Tanggal PO</label>
                <input type="date" id="tanggal_po" name="tanggal_po" value="{{ $tanggalPo }}" class="form-control form-control-sm">
            </div>

            <div class="col-6 col-md-3">
                <label for="rute" class="form-label small fw-semibold mb-1">Pengiriman</label>
                <select id="rute" name="rute" class="form-select form-select-sm">
                    <option value="all" {{ $rute === 'all' ? 'selected' : '' }}>Semua Pengiriman</option>
                    <option value="Ambil Sendiri" {{ $rute === 'Ambil Sendiri' ? 'selected' : '' }}>Ambil di Tempat</option>
                    @foreach (['Jarak Dekat' => 'Dekat', 'Jarak Menengah' => 'Sedang', 'Jarak Jauh' => 'Jauh'] as $ruteVal => $katLabel)
                        @php
                            $daftarNama = $zonaByRute[$ruteVal] ?? [];
                            $labelOpsi = $daftarNama !== []
                                ? implode(', ', $daftarNama) . ' (' . $katLabel . ')'
                                : ($ruteLabels[$ruteVal] ?? $ruteVal);
                        @endphp
                        <option value="{{ $ruteVal }}" {{ $rute === $ruteVal ? 'selected' : '' }}>
                            {{ $labelOpsi }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label for="status_bayar" class="form-label small fw-semibold mb-1">Status Bayar</label>
                <select id="status_bayar" name="status_bayar" class="form-select form-select-sm">
                    <option value="all" {{ $statusBayar === 'all' ? 'selected' : '' }}>Semua</option>
                    @foreach ($statusBayarOptions as $optBayar)
                        <option value="{{ $optBayar }}" {{ $statusBayar === $optBayar ? 'selected' : '' }}>
                            {{ $optBayar }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Pesanan</label>
                <input type="text"
                       id="q"
                       name="q"
                       value="{{ $search }}"
                       class="form-control form-control-sm"
                       placeholder="Kode PO, nama, atau WA">
            </div>

            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Tampilkan</button>
                <a href="{{ route('admin.pesanan.index') }}" class="btn btn-outline-secondary btn-sm text-nowrap">Hapus Pilihan</a>
            </div>
        </form>

        <div class="mt-2 d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $today]) }}" class="text-decoration-none fw-semibold" style="color: var(--sipom-primary);">
                Lihat khusus PO hari ini ({{ \Illuminate\Support\Carbon::parse($today)->format('d/m/Y') }})
            </a>
            <span class="text-muted">
                Pembatalan pesanan bersifat final dan tidak dapat diurungkan.
            </span>
        </div>
    </div>
</div>

{{-- TAMPILAN HP (< 768px): DAFTAR KARTU RAPI --}}
<div class="d-md-none">
    @forelse ($pesananList as $item)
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
            $areaTampil = $item->rute_pengiriman === 'Ambil Sendiri'
                ? 'Ambil di Tempat'
                : ($item->nama_zona_snapshot ?: $item->cara_terima_label);
        @endphp
        <div class="card card-sipom mb-3 {{ $item->isDibatalkan() ? 'opacity-75' : '' }}">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="min-w-0">
                        <div class="fw-bold text-dark text-truncate">{{ $item->pelanggan?->nama_pelanggan ?? '-' }}</div>
                        <div class="font-mono small fw-bold" style="color: var(--sipom-primary);">{{ $item->kode_pesanan }}</div>
                        <div class="small text-muted tabular-nums">
                            PO {{ $item->tanggal_po?->format('d/m/Y') }} &middot; {{ $areaTampil }}
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold tabular-nums" style="color: var(--sipom-primary);">
                            Rp {{ number_format((float) $item->total_harga, 0, ',', '.') }}
                        </div>
                        @if ($item->isGratisOngkir())
                            <span class="badge-gratis-ongkir mt-1">Gratis Ongkir</span>
                        @endif
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-1 mb-2">
                    <span class="sipom-pill {{ $bayarClass }}">{{ $item->status_bayar }}</span>
                    <span class="sipom-pill {{ $statusClass }}">{{ $item->status_pesanan }}</span>
                </div>

                <div class="p-2 px-3 rounded small mb-3" style="background-color: var(--sipom-surface-low);">
                    @foreach ($item->detailPesanan as $detail)
                        <div><strong class="tabular-nums">{{ $detail->qty }}x</strong> {{ $detail->menu?->nama_menu ?? '-' }}</div>
                    @endforeach
                </div>

                <a href="{{ route('admin.pesanan.show', $item->id_pesanan) }}"
                   class="btn btn-sipom w-100 fw-bold"
                   style="min-height: 44px; display: inline-flex; align-items: center; justify-content: center;">
                    Lihat Pesanan
                </a>
            </div>
        </div>
    @empty
        <div class="card card-sipom mb-3">
            <div class="card-body text-center text-muted py-4">
                Tidak ada pesanan yang cocok dengan pilihan saat ini.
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
                    <th>Kode PO</th>
                    <th>Pelanggan &amp; WA</th>
                    <th>Menu</th>
                    <th>Pengiriman</th>
                    <th class="text-end">Total Tagihan</th>
                    <th class="text-center">Status Bayar</th>
                    <th class="text-center">Status Pesanan</th>
                    <th class="text-end" style="width: 145px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananList as $item)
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
                        $areaTampil = $item->rute_pengiriman === 'Ambil Sendiri'
                            ? 'Ambil di Tempat'
                            : ($item->nama_zona_snapshot ?: $item->cara_terima_label);
                    @endphp
                    <tr class="{{ $item->isDibatalkan() ? 'table-light text-muted' : '' }}">
                        <td>
                            <div class="font-mono fw-bold" style="color: var(--sipom-primary);">{{ $item->kode_pesanan }}</div>
                            <div class="small text-muted tabular-nums">PO: {{ $item->tanggal_po?->format('d/m/Y') }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $item->pelanggan?->nama_pelanggan ?? '-' }}</div>
                            <div class="small text-muted tabular-nums">{{ $item->pelanggan?->no_wa ?? '-' }}</div>
                        </td>
                        <td class="small">
                            @foreach ($item->detailPesanan as $detail)
                                <div><strong class="tabular-nums">{{ $detail->qty }}x</strong> {{ $detail->menu?->nama_menu ?? '-' }}</div>
                            @endforeach
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-dark">{{ $areaTampil }}</div>
                            @if ($item->isGratisOngkir())
                                <span class="badge-gratis-ongkir mt-1">Gratis Ongkir</span>
                            @elseif (bccomp((string) ($item->biaya_pengiriman ?? '0'), '0.00', 2) > 0)
                                <div class="text-muted tabular-nums">Ongkir Rp {{ number_format((float) $item->biaya_pengiriman, 0, ',', '.') }}</div>
                            @endif
                        </td>
                        <td class="text-end fw-bold tabular-nums">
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
                        <td colspan="8" class="text-center text-muted py-4">
                            Tidak ada pesanan yang cocok dengan pilihan saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($pesananList->hasPages())
    <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <small class="text-muted">
            Menampilkan {{ $pesananList->firstItem() }}–{{ $pesananList->lastItem() }} dari {{ $pesananList->total() }} pesanan
        </small>
        <div>
            {{ $pesananList->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
@endsection