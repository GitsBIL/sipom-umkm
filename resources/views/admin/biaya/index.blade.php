@extends('layouts.app')

@section('title', 'Biaya Operasional')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Pencatatan Biaya Operasional (FEAT-07)</h1>
        <p class="text-muted small mb-0">
            Catat pengeluaran harian dapur dan pengantaran agar perhitungan Laba Bersih Owner akurat.
        </p>
    </div>
    <a href="{{ route('admin.biaya.create') }}" class="btn btn-sipom btn-sm fw-semibold">
        + Catat Biaya Operasional
    </a>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.biaya.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label for="tanggal_mulai" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $tanggalMulai }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label for="tanggal_selesai" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label for="kategori" class="form-label small fw-semibold mb-1">Kategori Biaya</label>
                <select id="kategori" name="kategori" class="form-select form-select-sm">
                    <option value="all" {{ $kategori === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach ($kategoriOptions as $opt)
                        <option value="{{ $opt }}" {{ $kategori === $opt ? 'selected' : '' }}>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="q" class="form-label small fw-semibold mb-1">Cari Deskripsi</label>
                <input type="text" id="q" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Contoh: gas, kemasan...">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sipom btn-sm w-100">Filter</button>
                <a href="{{ route('admin.biaya.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-sipom kpi-card kpi-accent h-100">
            <div class="card-body py-3">
                <div class="kpi-label">Total Biaya Operasional Periode</div>
                <div class="kpi-value text-danger">Rp {{ number_format((float) $totalPeriode, 0, ',', '.') }}</div>
                <div class="small text-muted">
                    {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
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
                            <div class="border rounded px-3 py-2 bg-light small">
                                <span class="fw-semibold">{{ $kat->kategori_biaya }}:</span>
                                Rp {{ number_format((float) $kat->total_nominal, 0, ',', '.') }}
                                <span class="text-muted">({{ $kat->jumlah_transaksi }}x)</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="small text-muted">Belum ada catatan biaya pada periode ini.</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="card card-sipom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Deskripsi Biaya</th>
                    <th>Dicatat Oleh</th>
                    <th class="text-end">Nominal Biaya</th>
                    <th class="text-end" style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($biayaList as $item)
                    <tr>
                        <td class="text-nowrap">{{ $item->tanggal_biaya?->format('d/m/Y') }}</td>
                        <td><span class="badge text-bg-light border text-dark">{{ $item->kategori_biaya }}</span></td>
                        <td>{{ $item->deskripsi_biaya }}</td>
                        <td class="small text-muted">{{ $item->user?->nama ?? '-' }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format((float) $item->nominal_biaya, 0, ',', '.') }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.biaya.edit', $item) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data Biaya Operasional pada periode dan filter terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($biayaList->hasPages())
        <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
            <small class="text-muted">
                Menampilkan {{ $biayaList->firstItem() }}–{{ $biayaList->lastItem() }} dari {{ $biayaList->total() }} catatan
            </small>
            <div>
                {{ $biayaList->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
@endsection