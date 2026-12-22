@extends('layouts.app')

@section('title', 'Ubah Menu — ' . $menu->nama_menu)

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Ubah Master Menu</h1>
        <p class="text-muted small mb-0">
            Perbarui detail, Harga Jual, Modal / HPP, kuota harian, atau status aktif menu <strong>{{ $menu->nama_menu }}</strong>.
        </p>
    </div>
    <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary">
        &larr; Kembali ke Daftar Menu
    </a>
</div>

<div class="alert alert-warning border-0 shadow-sm small mb-4" role="note">
    <strong>Pengingat Snapshot Transaksi (BR-04):</strong>
    Perubahan <strong>Harga Jual</strong> dan <strong>Modal / HPP</strong> pada menu ini hanya berlaku untuk pesanan Pre-Order / PO yang dibuat setelah disimpan.
    Seluruh pesanan lama tetap mempertahankan nilai <em>snapshot</em> harga &amp; HPP saat transaksi terjadi.
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-sipom">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('owner.menu.update', $menu) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nama_menu" class="form-label fw-semibold">Nama Menu <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nama_menu"
                               name="nama_menu"
                               value="{{ old('nama_menu', $menu->nama_menu) }}"
                               maxlength="120"
                               class="form-control @error('nama_menu') is-invalid @enderror"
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
                                  class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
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
                                   value="{{ old('harga_jual', (string) (float) $menu->harga_jual) }}"
                                   min="1"
                                   step="100"
                                   class="form-control @error('harga_jual') is-invalid @enderror"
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
                                   value="{{ old('modal_hpp', (string) (float) $menu->modal_hpp) }}"
                                   min="0"
                                   step="100"
                                   class="form-control @error('modal_hpp') is-invalid @enderror"
                                   required>
                            @error('modal_hpp')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="kuota_harian" class="form-label fw-semibold">Kuota Harian (Porsi) <span class="text-danger">*</span></label>
                            <input type="number"
                                   id="kuota_harian"
                                   name="kuota_harian"
                                   value="{{ old('kuota_harian', $menu->kuota_harian) }}"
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
                            @php
                                $selectedStatus = (string) old('status_aktif', $menu->status_aktif ? '1' : '0');
                            @endphp
                            <select id="status_aktif"
                                    name="status_aktif"
                                    class="form-select @error('status_aktif') is-invalid @enderror"
                                    required>
                                <option value="1" {{ $selectedStatus === '1' ? 'selected' : '' }}>Aktif (Tampil di Form Pre-Order / PO)</option>
                                <option value="0" {{ $selectedStatus === '0' ? 'selected' : '' }}>Nonaktif (Disembunyikan)</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="gambar" class="form-label fw-semibold">Ganti Foto Menu (Opsional)</label>

                        @if ($menu->gambar)
                            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                                     alt="{{ $menu->nama_menu }}"
                                     class="rounded border object-fit-cover"
                                     style="width: 68px; height: 68px;">
                                <div>
                                    <div class="small fw-semibold">Foto saat ini tersimpan</div>
                                    <div class="form-check mt-1">
                                        <input type="checkbox"
                                               id="hapus_gambar"
                                               name="hapus_gambar"
                                               value="1"
                                               class="form-check-input"
                                               {{ old('hapus_gambar') ? 'checked' : '' }}>
                                        <label for="hapus_gambar" class="form-check-label small text-danger">
                                            Hapus foto saat ini (jika tidak mengunggah foto baru)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endif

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
                        <button type="submit" class="btn btn-sipom fw-semibold">Simpan Perubahan</button>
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

        <div class="card card-sipom">
            <div class="card-body small text-muted">
                <strong class="text-dark d-block mb-1">Aksi Non-Destruktif (BR-02)</strong>
                Menu tidak dapat dihapus permanen. Untuk menghentikan penjualan menu ini tanpa mengganggu riwayat pesanan lama,
                ubah <em>Status Ketersediaan</em> menjadi <strong>Nonaktif</strong>.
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