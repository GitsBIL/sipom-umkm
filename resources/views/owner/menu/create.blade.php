@extends('layouts.app')

@section('title', 'Tambah Menu Baru')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Tambah Master Menu Baru</h1>
        <p class="text-muted small mb-0">
            Tambahkan menu baru beserta Harga Jual, Modal / HPP, dan kuota harian Pre-Order / PO.
        </p>
    </div>
    <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary">
        &larr; Kembali ke Daftar Menu
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-sipom">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('owner.menu.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="nama_menu" class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nama_menu"
                               name="nama_menu"
                               value="{{ old('nama_menu') }}"
                               maxlength="120"
                               class="form-control @error('nama_menu') is-invalid @enderror"
                               placeholder="Contoh: Nasi Bento Ayam Teriyaki"
                               required>
                        @error('nama_menu')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="deskripsi" class="form-label fw-semibold">Deskripsi Menu</label>
                        <textarea id="deskripsi"
                                  name="deskripsi"
                                  rows="3"
                                  maxlength="1000"
                                  class="form-control @error('deskripsi') is-invalid @enderror"
                                  placeholder="Komposisi atau keterangan singkat menu (opsional)">{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="harga_jual" class="form-label fw-semibold">Harga Jual (Rp) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="harga_jual"
                                   name="harga_jual"
                                   value="{{ old('harga_jual') }}"
                                   min="1"
                                   step="100"
                                   class="form-control @error('harga_jual') is-invalid @enderror"
                                   placeholder="Contoh: 25000"
                                   required>
                            @error('harga_jual')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="modal_hpp" class="form-label fw-semibold">Modal / HPP per Porsi (Rp) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="modal_hpp"
                                   name="modal_hpp"
                                   value="{{ old('modal_hpp') }}"
                                   min="0"
                                   step="100"
                                   class="form-control @error('modal_hpp') is-invalid @enderror"
                                   placeholder="Contoh: 14500"
                                   required>
                            @error('modal_hpp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Nilai Modal / HPP hanya dapat dilihat dan diubah oleh Owner.</div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="kuota_harian" class="form-label fw-semibold">Kuota Harian (Porsi) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="kuota_harian"
                                   name="kuota_harian"
                                   value="{{ old('kuota_harian', 20) }}"
                                   min="1"
                                   max="100000"
                                   step="1"
                                   class="form-control @error('kuota_harian') is-invalid @enderror"
                                   required>
                            @error('kuota_harian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="status_aktif" class="form-label fw-semibold">Status Ketersediaan <span class="text-danger">*</span></label>
                            <select id="status_aktif"
                                    name="status_aktif"
                                    class="form-select @error('status_aktif') is-invalid @enderror"
                                    required>
                                <option value="1" {{ old('status_aktif', '1') === '1' ? 'selected' : '' }}>Aktif (Tampil di Form Pre-Order / PO)</option>
                                <option value="0" {{ old('status_aktif') === '0' ? 'selected' : '' }}>Nonaktif (Disembunyikan)</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="gambar" class="form-label fw-semibold">Foto Menu (Opsional)</label>
                        <input type="file"
                               id="gambar"
                               name="gambar"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               class="form-control @error('gambar') is-invalid @enderror">
                        @error('gambar')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 2 MB.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-sipom fw-semibold">Simpan Menu</button>
                        <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-sipom mb-3">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Simulasi Estimasi Margin per Porsi</h2>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Harga Jual</span>
                    <span class="fw-semibold" id="previewHarga">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Modal / HPP</span>
                    <span class="fw-semibold" id="previewHpp">Rp 0</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold">Estimasi Margin</span>
                    <span class="h5 fw-bold mb-0 text-success" id="previewMargin">Rp 0</span>
                </div>
                <div class="small text-muted text-end mt-1" id="previewPersen">0,0% dari harga jual</div>
            </div>
        </div>

        <div class="card card-sipom border-info">
            <div class="card-body small text-muted">
                <strong class="text-dark d-block mb-1">Perlindungan Snapshot Harga &amp; HPP</strong>
                Setiap pesanan Pre-Order / PO akan menyalin nilai <em>Harga Jual</em> dan <em>Modal / HPP</em> pada saat transaksi dibuat.
                Jika suatu hari harga bahan naik dan menu ini diubah, laporan keuangan transaksi lama tidak akan berubah.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const hargaInput = document.getElementById('harga_jual');
    const hppInput = document.getElementById('modal_hpp');
    const previewHarga = document.getElementById('previewHarga');
    const previewHpp = document.getElementById('previewHpp');
    const previewMargin = document.getElementById('previewMargin');
    const previewPersen = document.getElementById('previewPersen');

    function formatRupiah(value) {
        const prefix = value < 0 ? '-Rp ' : 'Rp ';
        return prefix + Math.abs(Math.round(value)).toLocaleString('id-ID');
    }

    function updatePreview() {
        const harga = parseFloat(hargaInput.value) || 0;
        const hpp = parseFloat(hppInput.value) || 0;
        const margin = harga - hpp;
        const persen = harga > 0 ? (margin / harga) * 100 : 0;

        previewHarga.textContent = formatRupiah(harga);
        previewHpp.textContent = formatRupiah(hpp);
        previewMargin.textContent = formatRupiah(margin);
        previewMargin.classList.toggle('text-danger', margin < 0);
        previewMargin.classList.toggle('text-success', margin >= 0);
        previewPersen.textContent = persen.toFixed(1).replace('.', ',') + '% dari harga jual';
    }

    hargaInput.addEventListener('input', updatePreview);
    hppInput.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>
@endpush