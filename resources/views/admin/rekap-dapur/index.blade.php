@extends('layouts.app')

@section('title', 'Masak Hari Ini — Rekap Dapur')

@push('styles')
<meta http-equiv="refresh" content="60">
<style>
    .kitchen-hero {
        background-color: #005123;
        color: #FFFFFF;
        border-radius: 0.9rem;
        padding: 1.15rem 1.25rem;
    }

    .kitchen-menu-item {
        background-color: #FFFFFF;
        border: 1.5px solid #D1D5DB;
        border-radius: 0.85rem;
        padding: 1rem 1.15rem;
    }

    .kitchen-porsi-count {
        font-size: 1.75rem;
        font-weight: 800;
        line-height: 1.1;
        color: #005123;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .kitchen-note-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.3rem 0.65rem;
        border-radius: 0.55rem;
        background-color: #FFF1EB;
        border: 1px solid #FDBA9A;
        color: #A83900;
        font-size: 0.84rem;
        font-weight: 600;
    }

    .kitchen-pending-box {
        background-color: #FFFBEB;
        border: 1.5px solid #F59E0B;
        color: #78350F;
        border-radius: 0.85rem;
        padding: 1rem 1.15rem;
    }
</style>
@endpush

@section('content')
@php
    $isToday = $tanggalPo === $today;
    $waktuUpdate = \Illuminate\Support\Carbon::now('Asia/Jakarta')->format('H.i');
    $catatanByMenu = $catatanKhusus->groupBy('nama_menu');

    $shortModes = [
        'siap_masak' => 'Siap Dimasak',
        'menunggu' => 'Belum Dikonfirmasi',
        'selesai' => 'Sudah Selesai',
        'semua_aktif' => 'Semua Aktif',
    ];
@endphp

{{-- Header Fokus Dapur --}}
<div class="kitchen-hero mb-3">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1" style="letter-spacing: 0.02em;">
                {{ $isToday ? 'MASAK HARI INI' : 'JADWAL MASAK DAPUR' }}
            </h1>
            <div class="fw-semibold" style="color: #E6F4EA;">
                {{ \Illuminate\Support\Carbon::parse($tanggalPo)->translatedFormat('l, d F Y') }}
            </div>
            <div class="small mt-1" style="color: rgba(255, 255, 255, 0.84);">
                Diperbarui pukul {{ $waktuUpdate }} WIB &middot; Muat ulang otomatis setiap 60 detik
            </div>
        </div>

        <div class="d-flex flex-column align-items-start align-items-md-end gap-2">
            <div class="px-3 py-2 rounded-3 bg-white text-dark fw-bold tabular-nums">
                Total: <span style="color: #005123; font-size: 1.25rem;">{{ $totalPorsiTampil }} porsi</span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.rekap-dapur.csv', ['tanggal_po' => $tanggalPo, 'mode' => $mode]) }}"
                   class="btn btn-sm btn-light fw-semibold">
                    Unduh Excel
                </a>
                <a href="{{ route('admin.rekap-dapur.print', ['tanggal_po' => $tanggalPo, 'mode' => $mode]) }}"
                   target="_blank"
                   rel="noopener"
                   class="btn btn-sm btn-outline-light fw-semibold">
                    Cetak Dapur
                </a>
            </div>
        </div>
    </div>
</div>

{{-- Pemilih Tanggal & Status Ringkas --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.rekap-dapur.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label for="tanggal_po" class="form-label small fw-semibold mb-1">Tanggal Masak</label>
                <input type="date"
                       id="tanggal_po"
                       name="tanggal_po"
                       value="{{ $tanggalPo }}"
                       onchange="this.form.submit()"
                       class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-4">
                <label for="mode" class="form-label small fw-semibold mb-1">Status Pesanan</label>
                <select id="mode" name="mode" onchange="this.form.submit()" class="form-select form-select-sm">
                    @foreach ($shortModes as $key => $label)
                        <option value="{{ $key }}" {{ $mode === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-5 d-flex gap-2">
                <button type="submit" class="btn btn-sipom btn-sm">Tampilkan</button>
                <a href="{{ route('admin.rekap-dapur.index') }}" class="btn btn-outline-secondary btn-sm">Hapus Pilihan</a>
            </div>
        </form>
    </div>
</div>

{{-- DAFTAR MENU BESAR & BERSIH (CATATAN PELANGGAN LANGSUNG DI BAWAH MENU) --}}
<div class="d-flex flex-column gap-3 mb-4">
    @forelse ($rekapMenu as $row)
        @php
            $notesForMenu = $catatanByMenu->get($row->nama_menu, collect());
        @endphp
        <div class="kitchen-menu-item">
            <div class="d-flex justify-content-between align-items-center gap-3">
                <div class="min-w-0">
                    <h2 class="h5 fw-bold text-dark mb-0">{{ $row->nama_menu }}</h2>
                </div>
                <div class="kitchen-porsi-count flex-shrink-0">
                    {{ $row->total_porsi }} porsi
                </div>
            </div>

            @if ($notesForMenu->isNotEmpty())
                <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-2">
                    @foreach ($notesForMenu as $cat)
                        <span class="kitchen-note-chip">
                            catatan: {{ $cat->catatan_item }}
                            <span class="fw-bold tabular-nums">({{ $cat->qty }} porsi)</span>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="card card-sipom">
            <div class="card-body text-center text-muted py-5">
                <div class="fw-bold text-dark mb-1">Belum ada menu untuk dimasak</div>
                <div class="small">
                    Tidak ada porsi dengan status <strong>{{ $shortModes[$mode] ?? 'Siap Dimasak' }}</strong>
                    pada tanggal {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}.
                </div>
            </div>
        </div>
    @endforelse
</div>

{{-- KOTAK KUNING LEMBUT: ESTIMASI PORSI BELUM DIKONFIRMASI --}}
@if ($totalPorsiMenunggu > 0)
    <div class="kitchen-pending-box mb-3">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
            <div>
                <div class="fw-bold fs-6">
                    [!] {{ $totalPorsiMenunggu }} porsi belum dikonfirmasi
                </div>
                <div class="small mt-1">
                    Masih menunggu konfirmasi Admin (belum masuk hitungan Siap Dimasak):
                    @foreach ($rekapMenunggu as $m)
                        <span class="fw-semibold">{{ $m->nama_menu }} ({{ $m->total_porsi }} porsi)</span>{{ ! $loop->last ? ',' : '' }}
                    @endforeach
                </div>
            </div>
            <a href="{{ route('admin.pesanan.index', ['tanggal_po' => $tanggalPo, 'status_pesanan' => 'Menunggu Konfirmasi']) }}"
               class="btn btn-warning btn-sm fw-bold text-dark px-3 flex-shrink-0"
               style="min-height: 40px; display: inline-flex; align-items: center; justify-content: center;">
                Cek Pesanan
            </a>
        </div>
    </div>
@else
    <div class="p-3 rounded small mb-3" style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
        <strong>Semua pesanan pada tanggal ini sudah dikonfirmasi.</strong> Tidak ada antrean porsi yang tertunda.
    </div>
@endif
@endsection