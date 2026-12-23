@extends('layouts.app')

@section('title', 'Ubah Menu — ' . $menu->nama_menu)

@push('styles')
<style>
    .owner-upload-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
        width: 100%;
        min-height: 84px;
        padding: 0.85rem;
        border: 2px dashed var(--sipom-primary);
        border-radius: 0.8rem;
        background-color: var(--sipom-leaf-soft);
        color: var(--sipom-primary);
        font-weight: 700;
        text-align: center;
        cursor: pointer;
    }

    .owner-upload-btn:hover {
        background-color: #D7EEDF;
    }
</style>
@endpush

@section('content')
@php
    $defaultHarga = (string) ((int) round((float) $menu->harga_jual));
    $defaultModal = (string) ((int) round((float) $menu->modal_hpp));
    $oldHargaRaw = preg_replace('/[^0-9]/', '', (string) old('harga_jual', $defaultHarga)) ?? '';
    $oldModalRaw = preg_replace('/[^0-9]/', '', (string) old('modal_hpp', $defaultModal)) ?? '';
    $oldHargaFmt = $oldHargaRaw !== '' ? number_format((int) $oldHargaRaw, 0, ',', '.') : '';
    $oldModalFmt = $oldModalRaw !== '' ? number_format((int) $oldModalRaw, 0, ',', '.') : '';
    $selectedStatus = (string) old('status_aktif', $menu->status_aktif ? '1' : '0');
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Ubah Menu</h1>
        <p class="text-muted small mb-0">
            Perbarui harga jual, modal bahan, kuota harian, atau status untuk menu <strong>{{ $menu->nama_menu }}</strong>.
        </p>
    </div>
    <a href="{{ route('owner.menu.index') }}" class="btn btn-sm btn-outline-secondary btn-batal-guard">
        &larr; Kembali ke Daftar Menu
    </a>
</div>

<div class="p-3 rounded small mb-4" style="background-color: var(--sipom-leaf-soft); color: var(--sipom-primary); border: 1px solid #A7D7B7;">
    <strong>Harga Pesanan Lama Aman:</strong>
    Perubahan harga jual atau modal bahan hanya berlaku untuk pesanan Pre-Order / PO baru. Seluruh pesanan lama tetap memakai harga saat pembeli memesan.
</div>

<div class="row g-4 align-items-start">
    <div class="col-lg-8">
        <div class="card card-sipom">
            <div class="card-body p-3 p-sm-4">
                <form method="POST"
                      action="{{ route('owner.menu.update', $menu) }}"
                      enctype="multipart/form-data"
                      id="formMenuEdit"
                      novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="nama_menu" class="form-label fw-semibold small">
                            Nama Menu <span class="text-danger">*</span>
                        </label>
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
                        <label for="deskripsi" class="form-label fw-semibold small">Keterangan Menu (Opsional)</label>
                        <textarea id="deskripsi"
                                  name="deskripsi"
                                  rows="2"
                                  maxlength="1000"
                                  class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $menu->deskripsi) }}</textarea>
                        @error('deskripsi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="harga_jual_display" class="form-label fw-semibold small">
                                Harga Jual (Rp) <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="harga_jual_display"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   value="{{ $oldHargaFmt }}"
                                   class="form-control tabular-nums money-format-input @error('harga_jual') is-invalid @enderror"
                                   required>
                            <input type="hidden" id="harga_jual" name="harga_jual" value="{{ $oldHargaRaw }}">
                            @error('harga_jual')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="modal_hpp_display" class="form-label fw-semibold small">
                                Modal Bahan per Porsi (Rp) <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   id="modal_hpp_display"
                                   inputmode="numeric"
                                   autocomplete="off"
                                   value="{{ $oldModalFmt }}"
                                   class="form-control tabular-nums money-format-input @error('modal_hpp') is-invalid @enderror"
                                   required>
                            <input type="hidden" id="modal_hpp" name="modal_hpp" value="{{ $oldModalRaw }}">
                            @error('modal_hpp')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div id="warnModalLebihBesar"
                         class="p-3 rounded small mb-3 d-none"
                         style="background-color: #FFFBEB; border: 1.5px solid #F59E0B; color: #78350F;">
                        <strong>Perhatian:</strong> Modal Bahan lebih besar dari Harga Jual. Menu ini akan mengalami rugi pada setiap porsi yang terjual.
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="kuota_harian" class="form-label fw-semibold small">
                                Kuota Harian (Porsi) <span class="text-danger">*</span>
                            </label>
                            <input type="number"
                                   id="kuota_harian"
                                   name="kuota_harian"
                                   value="{{ old('kuota_harian', $menu->kuota_harian) }}"
                                   min="1"
                                   max="100000"
                                   step="1"
                                   class="form-control tabular-nums @error('kuota_harian') is-invalid @enderror"
                                   required>
                            @error('kuota_harian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="status_aktif" class="form-label fw-semibold small">
                                Status Ketersediaan <span class="text-danger">*</span>
                            </label>
                            <select id="status_aktif"
                                    name="status_aktif"
                                    class="form-select @error('status_aktif') is-invalid @enderror"
                                    required>
                                <option value="1" {{ $selectedStatus === '1' ? 'selected' : '' }}>Aktif — Tampil di Pembeli</option>
                                <option value="0" {{ $selectedStatus === '0' ? 'selected' : '' }}>Nonaktif — Disembunyikan</option>
                            </select>
                            @error('status_aktif')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <span class="form-label fw-semibold small d-block mb-2">Foto Menu (Opsional)</span>

                        @if ($menu->gambar)
                            <div class="d-flex align-items-center gap-3 mb-2 p-2 border rounded bg-light">
                                <img src="{{ asset('uploads/menu/' . basename($menu->gambar)) }}"
                                     alt="{{ $menu->nama_menu }}"
                                     class="rounded border object-fit-cover"
                                     style="width: 64px; height: 64px;">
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
                                            Hapus foto saat ini (jika tidak mengganti dengan foto baru)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <input type="file"
                               id="gambar"
                               name="gambar"
                               accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                               class="visually-hidden">
                        <label for="gambar" class="owner-upload-btn">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span id="fotoMenuBtnText">Pilih Foto</span>
                            <span class="small fw-normal text-muted">Format JPG, PNG, atau WEBP &middot; Maksimal 2 MB</span>
                        </label>
                        @error('gambar')
                            <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror

                        <div id="fotoPreviewWrap" class="mt-2 p-2 border rounded bg-light d-none text-center">
                            <img id="fotoPreviewImg" src="" alt="Pratinjau foto baru" class="rounded border mb-1" style="max-height: 150px; object-fit: cover;">
                            <div class="small text-muted" id="fotoPreviewName"></div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" id="btnSimpanMenu" class="btn btn-sipom px-4 fw-bold" style="min-height: 44px;">
                            Simpan Perubahan
                        </button>
                        <a href="{{ route('owner.menu.index') }}" class="btn btn-outline-secondary px-4 btn-batal-guard d-inline-flex align-items-center" style="min-height: 44px;">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-sipom mb-3">
            <div class="card-header py-3">
                <h2 class="h6 fw-bold mb-0">Perkiraan Untung per Porsi</h2>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Harga Jual</span>
                    <span class="fw-semibold tabular-nums" id="previewHarga">Rp 0</span>
                </div>
                <div class="d-flex justify-content-between small mb-2">
                    <span class="text-muted">Modal Bahan</span>
                    <span class="fw-semibold tabular-nums" id="previewModal">Rp 0</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-semibold" id="previewUntungLabel">Untung / Porsi</span>
                    <span class="h5 fw-bold mb-0 tabular-nums" style="color: var(--sipom-primary);" id="previewUntung">Rp 0</span>
                </div>
                <div class="small text-muted text-end mt-1" id="previewPersen">0,0% dari harga jual</div>
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-body small text-muted">
                <strong class="text-dark d-block mb-1">Menu Tidak Dihapus Permanen</strong>
                Untuk menyembunyikan menu ini dari pembeli tanpa menghilangkan riwayat penjualan lama,
                ubah <em>Status Ketersediaan</em> menjadi <strong>Nonaktif</strong>.
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('formMenuEdit');
    const submitBtn = document.getElementById('btnSimpanMenu');
    const hargaDisplay = document.getElementById('harga_jual_display');
    const modalDisplay = document.getElementById('modal_hpp_display');
    const hargaHidden = document.getElementById('harga_jual');
    const modalHidden = document.getElementById('modal_hpp');

    const previewHarga = document.getElementById('previewHarga');
    const previewModal = document.getElementById('previewModal');
    const previewUntungLabel = document.getElementById('previewUntungLabel');
    const previewUntung = document.getElementById('previewUntung');
    const previewPersen = document.getElementById('previewPersen');
    const warnBox = document.getElementById('warnModalLebihBesar');

    let isDirty = false;
    let isSubmitting = false;

    function onlyDigits(str) {
        return String(str || '').replace(/[^0-9]/g, '');
    }

    function formatRibuan(digits) {
        if (!digits) return '';
        return parseInt(digits, 10).toLocaleString('id-ID');
    }

    function formatRp(val) {
        return (val < 0 ? '−Rp ' : 'Rp ') + Math.abs(Math.round(val)).toLocaleString('id-ID');
    }

    function syncMoneyInput(displayEl, hiddenEl) {
        const digits = onlyDigits(displayEl.value);
        hiddenEl.value = digits;
        displayEl.value = formatRibuan(digits);
    }

    function updatePreview() {
        const harga = parseInt(hargaHidden.value, 10) || 0;
        const modal = parseInt(modalHidden.value, 10) || 0;
        const untung = harga - modal;
        const persen = harga > 0 ? (untung / harga) * 100 : 0;
        const rugi = modal > harga && (harga > 0 || modal > 0);

        previewHarga.textContent = formatRp(harga);
        previewModal.textContent = formatRp(modal);
        previewUntungLabel.textContent = rugi ? 'Rugi / Porsi' : 'Untung / Porsi';
        previewUntung.textContent = formatRp(untung);
        previewUntung.style.color = rugi ? '#930009' : '#005123';
        previewPersen.textContent = persen.toFixed(1).replace('.', ',') + '% dari harga jual';

        if (warnBox) warnBox.classList.toggle('d-none', !rugi);
    }

    if (hargaDisplay && hargaHidden) {
        hargaDisplay.addEventListener('input', function () {
            isDirty = true;
            syncMoneyInput(hargaDisplay, hargaHidden);
            updatePreview();
        });
    }

    if (modalDisplay && modalHidden) {
        modalDisplay.addEventListener('input', function () {
            isDirty = true;
            syncMoneyInput(modalDisplay, modalHidden);
            updatePreview();
        });
    }

    const fileInput = document.getElementById('gambar');
    const btnText = document.getElementById('fotoMenuBtnText');
    const previewWrap = document.getElementById('fotoPreviewWrap');
    const previewImg = document.getElementById('fotoPreviewImg');
    const previewName = document.getElementById('fotoPreviewName');
    let objUrl = null;

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            isDirty = true;
            if (objUrl) { URL.revokeObjectURL(objUrl); objUrl = null; }
            const f = fileInput.files && fileInput.files[0];
            if (!f) {
                if (previewWrap) previewWrap.classList.add('d-none');
                if (btnText) btnText.textContent = 'Pilih Foto';
                return;
            }
            if (btnText) btnText.textContent = 'Ganti Foto';
            if (previewName) previewName.textContent = f.name;
            if (f.type && f.type.startsWith('image/') && previewImg) {
                objUrl = URL.createObjectURL(f);
                previewImg.src = objUrl;
                if (previewWrap) previewWrap.classList.remove('d-none');
            }
        });
    }

    if (form) {
        form.addEventListener('input', function () { isDirty = true; });
        form.addEventListener('change', function () { isDirty = true; });
        form.addEventListener('submit', function () {
            syncMoneyInput(hargaDisplay, hargaHidden);
            syncMoneyInput(modalDisplay, modalHidden);
            if (isSubmitting) return;
            isSubmitting = true;
            isDirty = false;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Menyimpan...';
            }
        });
    }

    document.querySelectorAll('.btn-batal-guard').forEach(function (link) {
        link.addEventListener('click', function (e) {
            if (isDirty && !confirm('Buang isian yang belum disimpan?')) {
                e.preventDefault();
            }
        });
    });

    updatePreview();
})();
</script>
@endpush