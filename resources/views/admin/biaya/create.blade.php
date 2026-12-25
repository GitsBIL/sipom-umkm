@extends('layouts.app')

@section('title', 'Catat Biaya Operasional')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Catat Biaya Operasional Baru</h1>
        <p class="text-muted small mb-0">
            Masukkan pengeluaran operasional harian sesuai 5 kategori baku.
        </p>
    </div>
    <a href="{{ route('admin.biaya.index') }}" class="btn btn-outline-secondary btn-sm">
        ← Kembali ke Daftar Biaya
    </a>
</div>

<div class="card card-sipom" style="max-width: 680px;">
    <div class="card-body p-4">
        <div class="alert alert-info border-0 shadow-sm small mb-4" role="alert">
            <strong>Catatan Penting:</strong> Catat pengeluaran <strong>di luar bahan baku menu</strong>
            (contoh: Gas LPG, Listrik, Kemasan/Box, Bensin Kurir), karena Modal Bahan per menu sudah dihitung otomatis.
        </div>

        <form method="POST" action="{{ route('admin.biaya.store') }}" novalidate>
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="tanggal_biaya" class="form-label fw-semibold">Tanggal Biaya <span class="text-danger">*</span></label>
                    <input type="date"
                           id="tanggal_biaya"
                           name="tanggal_biaya"
                           value="{{ old('tanggal_biaya', $today) }}"
                           class="form-control @error('tanggal_biaya') is-invalid @enderror"
                           required>
                    @error('tanggal_biaya')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label for="kategori_biaya" class="form-label fw-semibold">Kategori Biaya <span class="text-danger">*</span></label>
                    <select id="kategori_biaya"
                            name="kategori_biaya"
                            class="form-select @error('kategori_biaya') is-invalid @enderror"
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
            </div>

            <div class="mb-3">
                <label for="deskripsi_biaya" class="form-label fw-semibold">Deskripsi Biaya <span class="text-danger">*</span></label>
                <input type="text"
                       id="deskripsi_biaya"
                       name="deskripsi_biaya"
                       value="{{ old('deskripsi_biaya') }}"
                       maxlength="255"
                       class="form-control @error('deskripsi_biaya') is-invalid @enderror"
                       placeholder="Contoh: Isi ulang gas LPG 3kg / pembelian box bento"
                       required>
                @error('deskripsi_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="nominal_biaya" class="form-label fw-semibold">Nominal Biaya (Rp) <span class="text-danger">*</span></label>
                <input type="number"
                       id="nominal_biaya"
                       name="nominal_biaya"
                       value="{{ old('nominal_biaya') }}"
                       min="1"
                       step="100"
                       class="form-control @error('nominal_biaya') is-invalid @enderror"
                       placeholder="Contoh: 25000"
                       required>
                @error('nominal_biaya')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-sipom fw-semibold">Simpan Biaya Operasional</button>
                <a href="{{ route('admin.biaya.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection