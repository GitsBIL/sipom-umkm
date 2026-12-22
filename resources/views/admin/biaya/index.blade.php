@extends('layouts.app')

@section('title', 'Biaya Operasional')

@section('content')
@php
    $todayWib = \Illuminate\Support\Carbon::now('Asia/Jakarta')->toDateString();

    $kategoriBadgeStyle = function (string $kat): string {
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
    <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Biaya Operasional Harian</h1>
    <p class="text-muted small mb-0">
        Catat pengeluaran operasional dapur dan pengantaran sesuai 5 kategori baku.
    </p>
</div>

{{-- Form Tambah Catatan Biaya Harian --}}
<div class="card card-sipom mb-4">
    <div class="card-header py-3">
        <h2 class="h6 fw-bold mb-0">Tambah Catatan Biaya</h2>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.biaya.store') }}" class="row g-3 align-items-end" novalidate>
            @csrf
            <div class="col-6 col-lg-2">
                <label for="tanggal_biaya" class="form-label fw-semibold small mb-1">
                    Tanggal Biaya <span class="text-danger">*</span>
                </label>
                <input type="date"
                       id="tanggal_biaya"
                       name="tanggal_biaya"
                       value="{{ old('tanggal_biaya', $todayWib) }}"
                       class="form-control form-control-sm @error('tanggal_biaya') is-invalid @enderror"
                       required>
                @error('tanggal_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-lg-2">
                <label for="kategori_biaya" class="form-label fw-semibold small mb-1">
                    Kategori <span class="text-danger">*</span>
                </label>
                <select id="kategori_biaya"
                        name="kategori_biaya"
                        class="form-select form-select-sm @error('kategori_biaya') is-invalid @enderror"
                        required>
                    <option value="">-- Pilih Kategori --</option>
                    @foreach ($kategoriOptions as $opt)
                        <option value="{{ $opt }}" {{ old('kategori_biaya') === $opt ? 'selected' : '' }}>
                            {{ $opt }}
                        </option>
                    @endforeach
                </select>
                @error('kategori_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-lg-4">
                <label for="deskripsi_biaya" class="form-label fw-semibold small mb-1">
                    Deskripsi Biaya <span class="text-danger">*</span>
                </label>
                <input type="text"
                       id="deskripsi_biaya"
                       name="deskripsi_biaya"
                       value="{{ old('deskripsi_biaya') }}"
                       maxlength="255"
                       class="form-control form-control-sm @error('deskripsi_biaya') is-invalid @enderror"
                       placeholder="Contoh: Isi ulang gas LPG 3kg / beli kemasan bento"
                       required>
                @error('deskripsi_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-lg-2">
                <label for="nominal_biaya" class="form-label fw-semibold small mb-1">
                    Nominal (Rp) <span class="text-danger">*</span>
                </label>
                <input type="number"
                       id="nominal_biaya"
                       name="nominal_biaya"
                       value="{{ old('nominal_biaya') }}"
                       min="1"
                       step="100"
                       class="form-control form-control-sm tabular-nums @error('nominal_biaya') is-invalid @enderror"
                       placeholder="25000"
                       required>
                @error('nominal_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-6 col-lg-2">
                <button type="submit" class="btn btn-sipom btn-sm w-100 fw-bold" style="min-height: 36px;">
                    Simpan Biaya
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Penyaring Rentang Tanggal & Pencarian --}}
<div class="card card-sipom mb-3">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.biaya.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-2">
                <label for="tanggal_selesai" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3">
                <label for="filter_kategori" class="form-label small fw-semibold mb-1">Kategori</label>
                <select id="filter_kategori" name="kategori" class="form-select form-select-sm">
                    <option value="all" {{ $kategori === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach ($kategoriOptions as $opt)
                        <option value="{{ $opt }}" {{ $kategori === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Deskripsi</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Contoh: gas, kemasan...">
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Tampilkan</button>
                <a href="{{ route('admin.biaya.index') }}" class="btn btn-outline-secondary btn-sm text-nowrap">Hapus Pilihan</a>
            </div>
        </form>
    </div>
</div>

{{-- Ringkasan Total Periode & Per Kategori --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Pengeluaran Periode</div>
                <div class="kpi-value tabular-nums" style="color: var(--sipom-secondary);">
                    Rp {{ number_format((float) $totalPeriode, 0, ',', '.') }}
                </div>
                <div class="small text-muted">
                    {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }} &ndash; {{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-sipom h-100">
            <div class="card-body py-3">
                <div class="kpi-label mb-2">Ringkasan per Kategori</div>
                @if ($ringkasanKategori->isNotEmpty())
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($ringkasanKategori as $kat)
                            <span class="sipom-pill tabular-nums" style="{{ $kategoriBadgeStyle($kat->kategori_biaya) }}">
                                {{ $kat->kategori_biaya }}: Rp {{ number_format((float) $kat->total_nominal, 0, ',', '.') }}
                                ({{ $kat->jumlah_transaksi }}x)
                            </span>
                        @endforeach
                    </div>
                @else
                    <div class="small text-muted">Belum ada catatan biaya pada rentang tanggal terpilih.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- TAMPILAN HP (< 768px): KARTU RINGKAS (NOMINAL TIDAK TERPOTONG) --}}
<div class="d-md-none">
    @forelse ($biayaList as $item)
        <div class="card card-sipom mb-3">
            <div class="card-body p-3">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="sipom-pill" style="{{ $kategoriBadgeStyle($item->kategori_biaya) }}">
                        {{ $item->kategori_biaya }}
                    </span>
                    <span class="small text-muted tabular-nums">{{ $item->tanggal_biaya?->format('d/m/Y') }}</span>
                </div>

                <div class="fw-bold text-dark mb-2">{{ $item->deskripsi_biaya }}</div>

                <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                    <div>
                        <div class="fw-bold fs-5 tabular-nums" style="color: var(--sipom-secondary);">
                            Rp {{ number_format((float) $item->nominal_biaya, 0, ',', '.') }}
                        </div>
                        <div class="small text-muted">Dicatat: {{ $item->user?->nama ?? '-' }}</div>
                    </div>
                    <a href="{{ route('admin.biaya.edit', $item) }}" class="btn btn-sm btn-sipom-outline px-3">
                        Ubah
                    </a>
                </div>
            </div>
        </div>
    @empty
        <div class="card card-sipom mb-3">
            <div class="card-body text-center text-muted py-4">
                Belum ada catatan Biaya Operasional pada periode terpilih.
            </div>
        </div>
    @endforelse
</div>

{{-- TAMPILAN DESKTOP (>= 768px): TABEL RAPI --}}
<div class="card card-sipom d-none d-md-block">
    <div class="card-header py-3">
        <h2 class="h6 fw-bold mb-0">Riwayat Biaya Operasional</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 115px;">Tanggal</th>
                    <th style="width: 150px;">Kategori</th>
                    <th>Deskripsi Biaya</th>
                    <th style="width: 150px;">Dicatat Oleh</th>
                    <th class="text-end" style="width: 150px;">Nominal</th>
                    <th class="text-end" style="width: 95px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($biayaList as $item)
                    <tr>
                        <td class="text-nowrap tabular-nums">{{ $item->tanggal_biaya?->format('d/m/Y') }}</td>
                        <td>
                            <span class="sipom-pill" style="{{ $kategoriBadgeStyle($item->kategori_biaya) }}">
                                {{ $item->kategori_biaya }}
                            </span>
                        </td>
                        <td class="fw-semibold text-dark">{{ $item->deskripsi_biaya }}</td>
                        <td class="small text-muted">{{ $item->user?->nama ?? '-' }}</td>
                        <td class="text-end fw-bold tabular-nums">
                            Rp {{ number_format((float) $item->nominal_biaya, 0, ',', '.') }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.biaya.edit', $item) }}" class="btn btn-sm btn-sipom-outline">
                                Ubah
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data Biaya Operasional pada periode terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($biayaList->hasPages())
    <div class="mt-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
        <small class="text-muted">
            Menampilkan {{ $biayaList->firstItem() }}–{{ $biayaList->lastItem() }} dari {{ $biayaList->total() }} catatan
        </small>
        <div>
            {{ $biayaList->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endif
@endsection