@extends('layouts.app')

@section('title', 'Catat Order WA')

@push('styles')
<style>
    .admin-upload-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        width: 100%;
        min-height: 44px;
        padding: 0.55rem 0.9rem;
        border: 1.5px dashed var(--sipom-primary);
        border-radius: 0.65rem;
        background-color: var(--sipom-leaf-soft);
        color: var(--sipom-primary);
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
    }

    .admin-upload-btn:hover {
        background-color: #D7EEDF;
    }
</style>
@endpush

@section('content')
@php
    $zonaItems = $zonaList ?? $zonaAktifList ?? collect();
    $metodeOptionsMap = $metodeLabelOptions ?? \App\Models\Pembayaran::metodeLabelOptions();
    $minPorsiGratis = (int) ($minPorsiGratisOngkir ?? 5);
    $minSubtotalGratis = (float) ($minSubtotalGratisOngkir ?? 100000);

    $oldItemsMap = [];
    foreach ((array) old('items', []) as $oldItem) {
        if (is_array($oldItem) && isset($oldItem['id_menu'])) {
            $oldItemsMap[(int) $oldItem['id_menu']] = $oldItem;
        }
    }

    $initialCaraTerima = old('cara_terima');
    if (! in_array($initialCaraTerima, ['ambil', 'kirim'], true)) {
        $initialCaraTerima = old('rute_pengiriman') === 'Ambil Sendiri'
            ? 'ambil'
            : ($zonaItems->isNotEmpty() ? 'kirim' : 'ambil');
    }

    $initialIdZona = (string) old('id_zona', '');
    $initialRute = (string) old('rute_pengiriman', $initialCaraTerima === 'ambil' ? 'Ambil Sendiri' : '');
    $initialAlamat = (string) old('alamat_lengkap', '');
    $selectedMetode = old('metode_bayar', \App\Models\Pembayaran::METODE_TRANSFER_BANK);
    if (! array_key_exists($selectedMetode, $metodeOptionsMap)) {
        $selectedMetode = array_key_first($metodeOptionsMap) ?? \App\Models\Pembayaran::METODE_TRANSFER_BANK;
    }
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-3 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--sipom-primary);">Catat Order Manual (WhatsApp)</h1>
        <p class="text-muted small mb-0">
            Input pesanan yang masuk dari chat WhatsApp dengan cek sisa kuota harian dan hitung ongkir otomatis.
        </p>
    </div>
    <a href="{{ route('admin.pesanan.index') }}" class="btn btn-sm btn-outline-secondary">
        &larr; Kembali ke Daftar Pesanan
    </a>
</div>

{{-- Pemilih Tanggal PO (Form GET terpisah agar HTML valid) --}}
<div class="card card-sipom mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.pesanan.create') }}" class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <label for="admin_tanggal_po" class="form-label small fw-semibold mb-0 text-nowrap">Tanggal PO:</label>
                <input type="date"
                       id="admin_tanggal_po"
                       name="tanggal_po"
                       value="{{ $tanggalPo }}"
                       min="{{ $today }}"
                       onchange="this.form.submit()"
                       class="form-control form-control-sm"
                       style="max-width: 175px;">
                <noscript>
                    <button type="submit" class="btn btn-sipom btn-sm">Muat Kuota</button>
                </noscript>
            </div>
            <div class="small text-muted">
                Sisa kuota ditampilkan untuk:
                <strong class="text-dark">{{ \Illuminate\Support\Carbon::parse($tanggalPo)->translatedFormat('l, d F Y') }}</strong>
            </div>
        </form>
    </div>
</div>

<form method="POST"
      action="{{ route('admin.pesanan.store') }}"
      enctype="multipart/form-data"
      id="adminOrderForm"
      novalidate>
    @csrf
    <input type="hidden" name="tanggal_po" value="{{ old('tanggal_po', $tanggalPo) }}">
    <input type="hidden" name="cara_terima" id="admin_cara_terima" value="{{ $initialCaraTerima }}">
    <input type="hidden" name="rute_pengiriman" id="admin_rute_pengiriman" value="{{ $initialRute }}">

    <div class="row g-4 align-items-start">
        {{-- KOLOM KIRI: PILIH MENU (MULTI-MENU) --}}
        <div class="col-lg-7">
            <div class="card card-sipom">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="h6 fw-bold mb-0">1. Pilih Menu (Multi-Menu)</h2>
                        <div class="small text-muted">Atur porsi per menu sesuai sisa kuota harian</div>
                    </div>
                    <span class="sipom-pill badge-kuota-aman">{{ $menus->count() }} Menu Aktif</span>
                </div>

                <div class="card-body p-3">
                    @error('items')
                        <div class="alert alert-danger small">{{ $message }}</div>
                    @enderror

                    @forelse ($menus as $index => $menu)
                        @php
                            $sisaKuota = (int) $menu->sisa_kuota;
                            $habis = $sisaKuota <= 0;
                            $oldQty = max(0, min($sisaKuota, (int) ($oldItemsMap[$menu->id_menu]['qty'] ?? 0)));
                            $oldCatatan = (string) ($oldItemsMap[$menu->id_menu]['catatan_item'] ?? '');
                            $kuotaClass = $habis
                                ? 'badge-kuota-habis'
                                : ($sisaKuota <= 5 ? 'badge-kuota-menipis' : 'badge-kuota-aman');
                        @endphp
                        <div class="border rounded-3 p-3 mb-2 {{ $habis ? 'bg-light opacity-75' : 'bg-white' }}"
                             data-admin-menu-row="{{ $menu->id_menu }}">
                            <input type="hidden" name="items[{{ $index }}][id_menu]" value="{{ $menu->id_menu }}">

                            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                                <div class="min-w-0">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="fw-bold text-dark">{{ $menu->nama_menu }}</span>
                                        @if ($habis)
                                            <span class="sipom-pill {{ $kuotaClass }}">Kuota Habis</span>
                                        @else
                                            <span class="sipom-pill {{ $kuotaClass }}">Sisa {{ $sisaKuota }} porsi</span>
                                        @endif
                                    </div>
                                    <div class="price-tag mt-1">
                                        Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}
                                    </div>
                                </div>

                                <div class="qty-stepper flex-shrink-0">
                                    <button type="button"
                                            class="qty-stepper-btn"
                                            style="min-width: 38px; min-height: 36px;"
                                            data-admin-action="dec"
                                            data-menu-id="{{ $menu->id_menu }}"
                                            {{ $habis ? 'disabled' : '' }}
                                            aria-label="Kurangi {{ $menu->nama_menu }}">
                                        &minus;
                                    </button>
                                    <input type="number"
                                           id="admin_qty_{{ $menu->id_menu }}"
                                           name="items[{{ $index }}][qty]"
                                           value="{{ $oldQty }}"
                                           min="0"
                                           max="{{ $sisaKuota }}"
                                           step="1"
                                           data-menu-id="{{ $menu->id_menu }}"
                                           data-harga="{{ (float) $menu->harga_jual }}"
                                           data-max="{{ $sisaKuota }}"
                                           class="qty-stepper-input admin-qty-input"
                                           style="height: 36px;"
                                           {{ $habis ? 'disabled' : '' }}>
                                    <button type="button"
                                            class="qty-stepper-btn"
                                            style="min-width: 38px; min-height: 36px;"
                                            data-admin-action="inc"
                                            data-menu-id="{{ $menu->id_menu }}"
                                            {{ $habis ? 'disabled' : '' }}
                                            aria-label="Tambah {{ $menu->nama_menu }}">
                                        +
                                    </button>
                                </div>
                            </div>

                            @if (! $habis)
                                <div class="mt-2">
                                    <input type="text"
                                           name="items[{{ $index }}][catatan_item]"
                                           value="{{ $oldCatatan }}"
                                           maxlength="255"
                                           class="form-control form-control-sm"
                                           placeholder="Catatan dapur (opsional), mis. sambal dipisah">
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center text-muted py-4">Tidak ada menu aktif tersedia.</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: DETAIL PELANGGAN, PENGIRIMAN & RINGKASAN --}}
        <div class="col-lg-5">
            <div class="card card-sipom sticky-summary-card">
                <div class="card-header py-3">
                    <h2 class="h6 fw-bold mb-0">2. Detail Pelanggan &amp; Pengiriman</h2>
                </div>
                <div class="card-body p-3 p-sm-4">
                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label fw-semibold small">
                            Nama Pelanggan <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="nama_pelanggan"
                               name="nama_pelanggan"
                               value="{{ old('nama_pelanggan') }}"
                               maxlength="100"
                               class="form-control @error('nama_pelanggan') is-invalid @enderror"
                               placeholder="Nama pemesan dari WA"
                               required>
                        @error('nama_pelanggan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="no_wa" class="form-label fw-semibold small">
                            Nomor WhatsApp <span class="text-danger">*</span>
                        </label>
                        <input type="tel"
                               id="no_wa"
                               name="no_wa"
                               value="{{ old('no_wa') }}"
                               maxlength="20"
                               class="form-control tabular-nums @error('no_wa') is-invalid @enderror"
                               placeholder="08xxxxxxxxxx"
                               required>
                        @error('no_wa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small d-block mb-2">
                            Cara Terima Pesanan <span class="text-danger">*</span>
                        </label>
                        <div class="delivery-segmented" role="group" aria-label="Pilih cara terima pesanan">
                            <button type="button"
                                    id="adminBtnAmbil"
                                    class="delivery-seg-btn {{ $initialCaraTerima === 'ambil' ? 'is-active' : '' }}"
                                    aria-pressed="{{ $initialCaraTerima === 'ambil' ? 'true' : 'false' }}">
                                Ambil di Tempat
                            </button>
                            <button type="button"
                                    id="adminBtnKirim"
                                    class="delivery-seg-btn {{ $initialCaraTerima === 'kirim' ? 'is-active' : '' }}"
                                    aria-pressed="{{ $initialCaraTerima === 'kirim' ? 'true' : 'false' }}">
                                Kirim ke Daerah
                            </button>
                        </div>
                    </div>

                    <div id="adminBoxZona" class="mb-3 {{ $initialCaraTerima === 'kirim' ? '' : 'd-none' }}">
                        <label for="admin_id_zona" class="form-label fw-semibold small">
                            Pilih Daerah Pengiriman <span class="text-danger">*</span>
                        </label>
                        @if ($zonaItems->isNotEmpty())
                            <select id="admin_id_zona"
                                    name="id_zona"
                                    class="form-select @error('id_zona') is-invalid @enderror @error('rute_pengiriman') is-invalid @enderror">
                                <option value="" data-tarif="0" data-rute="" data-keterangan="">-- Pilih Daerah --</option>
                                @foreach ($zonaItems as $zona)
                                    <option value="{{ $zona->id_zona }}"
                                            data-tarif="{{ (float) $zona->tarif_ongkir }}"
                                            data-rute="{{ $zona->toRutePengiriman() }}"
                                            data-keterangan="{{ $zona->keterangan_area ?? '' }}"
                                            {{ $initialIdZona === (string) $zona->id_zona ? 'selected' : '' }}>
                                        {{ $zona->nama_zona }} ({{ $zona->kategori_jarak }}) — {{ $zona->tarif_formatted }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_zona')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @error('rute_pengiriman')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                            <div id="adminZonaKet" class="form-text text-muted"></div>
                        @else
                            <div class="alert alert-warning small mb-0">
                                Belum ada daerah aktif. Gunakan opsi <strong>Ambil di Tempat</strong>.
                            </div>
                            <input type="hidden" id="admin_id_zona" name="id_zona" value="">
                        @endif
                    </div>

                    <div id="adminBoxAlamat" class="mb-3 {{ $initialCaraTerima === 'kirim' ? '' : 'd-none' }}">
                        <label for="admin_alamat_lengkap" class="form-label fw-semibold small">
                            Alamat Lengkap <span class="text-danger">*</span>
                        </label>
                        <textarea id="admin_alamat_lengkap"
                                  name="alamat_lengkap"
                                  rows="2"
                                  maxlength="500"
                                  class="form-control @error('alamat_lengkap') is-invalid @enderror"
                                  placeholder="Contoh: Jl. Melati No. 12, RT 03/04, patokan dekat masjid">{{ $initialCaraTerima === 'ambil' && $initialAlamat === '' ? 'Ambil di tempat' : $initialAlamat }}</textarea>
                        @error('alamat_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="catatan_order" class="form-label fw-semibold small">Catatan Pesanan (Opsional)</label>
                        <textarea id="catatan_order"
                                  name="catatan_order"
                                  rows="2"
                                  maxlength="500"
                                  class="form-control @error('catatan_order') is-invalid @enderror"
                                  placeholder="Misal: antar sebelum jam 12.00 WIB">{{ old('catatan_order') }}</textarea>
                    </div>

                    <hr class="my-3">

                    <div class="mb-3">
                        <label for="admin_metode_bayar" class="form-label fw-semibold small">Metode Pembayaran</label>
                        <select id="admin_metode_bayar" name="metode_bayar" class="form-select">
                            @foreach ($metodeOptionsMap as $nilai => $label)
                                <option value="{{ $nilai }}" {{ $selectedMetode === $nilai ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="adminBuktiWrap" class="mb-3 {{ $selectedMetode === 'Tunai' ? 'd-none' : '' }}">
                        <label class="form-label fw-semibold small d-block mb-1">Bukti Pembayaran (Opsional saat catat)</label>
                        <input type="file"
                               id="admin_bukti_transfer"
                               name="bukti_transfer"
                               accept="image/*,.pdf"
                               class="visually-hidden">
                        <label for="admin_bukti_transfer" class="admin-upload-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="17 8 12 3 7 8"/>
                                <line x1="12" y1="3" x2="12" y2="15"/>
                            </svg>
                            <span id="adminUploadLabel">Pilih Foto Bukti</span>
                        </label>
                        <div id="adminFileInfo" class="small text-muted mt-1 d-none"></div>
                    </div>

                    {{-- Ringkasan Biaya Live --}}
                    <div class="p-3 rounded mb-3" style="background-color: var(--sipom-surface-low); border: 1px solid #E5E7EB;">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Total Porsi</span>
                            <span class="fw-semibold text-dark tabular-nums" id="adminSummaryQty">0 porsi</span>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Subtotal Menu</span>
                            <span class="fw-semibold text-dark tabular-nums" id="adminSummarySubtotal">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                            <span>Ongkir</span>
                            <span class="d-inline-flex align-items-center gap-1">
                                <span id="adminGratisBadge" class="badge-gratis-ongkir d-none">Gratis Ongkir</span>
                                <span class="fw-semibold text-dark tabular-nums" id="adminSummaryOngkir">Rp 0</span>
                            </span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">Total Tagihan</span>
                            <span class="h5 fw-bold mb-0 tabular-nums" style="color: var(--sipom-primary);" id="adminSummaryTotal">Rp 0</span>
                        </div>
                    </div>

                    <button type="submit" id="adminSubmitBtn" class="btn btn-sipom w-100 fw-bold" style="min-height: 44px;">
                        Simpan Order WA
                    </button>
                    <p class="small text-muted text-center mt-2 mb-0">
                        Harga dikunci saat order dibuat. Gratis ongkir otomatis untuk minimal {{ $minPorsiGratis }} porsi atau Rp {{ number_format($minSubtotalGratis, 0, ',', '.') }}.
                    </p>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const MIN_PORSI_GRATIS = {{ $minPorsiGratis }};
    const MIN_SUBTOTAL_GRATIS = {{ (int) round($minSubtotalGratis) }};

    const form = document.getElementById('adminOrderForm');
    const qtyInputs = Array.from(document.querySelectorAll('.admin-qty-input'));
    const caraInput = document.getElementById('admin_cara_terima');
    const ruteInput = document.getElementById('admin_rute_pengiriman');
    const btnAmbil = document.getElementById('adminBtnAmbil');
    const btnKirim = document.getElementById('adminBtnKirim');
    const boxZona = document.getElementById('adminBoxZona');
    const boxAlamat = document.getElementById('adminBoxAlamat');
    const zonaSelect = document.getElementById('admin_id_zona');
    const zonaKet = document.getElementById('adminZonaKet');
    const alamatTextarea = document.getElementById('admin_alamat_lengkap');

    const metodeSelect = document.getElementById('admin_metode_bayar');
    const buktiWrap = document.getElementById('adminBuktiWrap');
    const buktiInput = document.getElementById('admin_bukti_transfer');
    const uploadLabel = document.getElementById('adminUploadLabel');
    const fileInfo = document.getElementById('adminFileInfo');

    const summaryQty = document.getElementById('adminSummaryQty');
    const summarySubtotal = document.getElementById('adminSummarySubtotal');
    const summaryOngkir = document.getElementById('adminSummaryOngkir');
    const gratisBadge = document.getElementById('adminGratisBadge');
    const summaryTotal = document.getElementById('adminSummaryTotal');
    const submitBtn = document.getElementById('adminSubmitBtn');

    let savedAlamat = (alamatTextarea && alamatTextarea.value.trim() !== 'Ambil di tempat')
        ? alamatTextarea.value
        : '';

    function formatRp(val) {
        return 'Rp ' + Math.max(0, Math.round(val)).toLocaleString('id-ID');
    }

    function getZonaMeta() {
        if (!zonaSelect || zonaSelect.tagName !== 'SELECT') {
            return { id: '', tarif: 0, rute: '', keterangan: '' };
        }
        const opt = zonaSelect.options[zonaSelect.selectedIndex];
        if (!opt || !opt.value) {
            return { id: '', tarif: 0, rute: '', keterangan: '' };
        }
        return {
            id: opt.value,
            tarif: parseFloat(opt.dataset.tarif) || 0,
            rute: opt.dataset.rute || '',
            keterangan: opt.dataset.keterangan || ''
        };
    }

    function setQty(menuId, next) {
        const input = document.getElementById('admin_qty_' + menuId);
        if (!input || input.disabled) return;
        const max = parseInt(input.dataset.max, 10) || 0;
        let val = parseInt(next, 10);
        if (isNaN(val) || val < 0) val = 0;
        if (val > max) val = max;
        input.value = String(val);

        const row = document.querySelector('[data-admin-menu-row="' + menuId + '"]');
        if (row) {
            row.style.borderColor = val > 0 ? '#005123' : '';
            row.style.backgroundColor = val > 0 ? '#F6FBF7' : '';
        }
        updateSummary();
    }

    function syncDelivery(mode) {
        const isAmbil = mode === 'ambil';
        caraInput.value = isAmbil ? 'ambil' : 'kirim';

        if (btnAmbil) {
            btnAmbil.classList.toggle('is-active', isAmbil);
            btnAmbil.setAttribute('aria-pressed', isAmbil ? 'true' : 'false');
        }
        if (btnKirim) {
            btnKirim.classList.toggle('is-active', !isAmbil);
            btnKirim.setAttribute('aria-pressed', !isAmbil ? 'true' : 'false');
        }
        if (boxZona) boxZona.classList.toggle('d-none', isAmbil);
        if (boxAlamat) boxAlamat.classList.toggle('d-none', isAmbil);

        if (isAmbil) {
            if (alamatTextarea && alamatTextarea.value.trim() !== '' && alamatTextarea.value.trim() !== 'Ambil di tempat') {
                savedAlamat = alamatTextarea.value;
            }
            if (alamatTextarea) {
                alamatTextarea.required = false;
                alamatTextarea.value = 'Ambil di tempat';
            }
            if (zonaSelect && zonaSelect.tagName === 'SELECT') {
                zonaSelect.required = false;
                zonaSelect.value = '';
            }
            ruteInput.value = 'Ambil Sendiri';
            if (zonaKet) zonaKet.textContent = '';
        } else {
            if (alamatTextarea) {
                alamatTextarea.required = true;
                if (alamatTextarea.value.trim() === 'Ambil di tempat') {
                    alamatTextarea.value = savedAlamat;
                }
            }
            if (zonaSelect && zonaSelect.tagName === 'SELECT') {
                zonaSelect.required = true;
            }
            syncZona();
        }
        updateSummary();
    }

    function syncZona() {
        if (caraInput.value === 'ambil') {
            ruteInput.value = 'Ambil Sendiri';
            if (zonaKet) zonaKet.textContent = '';
            return;
        }
        const meta = getZonaMeta();
        ruteInput.value = meta.rute;
        if (zonaKet) {
            zonaKet.textContent = meta.keterangan ? 'Cakupan: ' + meta.keterangan : '';
        }
    }

    function updateSummary() {
        let totalPorsi = 0;
        let subtotal = 0;

        qtyInputs.forEach(function (input) {
            const qty = parseInt(input.value, 10) || 0;
            const harga = parseFloat(input.dataset.harga) || 0;
            if (qty > 0) {
                totalPorsi += qty;
                subtotal += qty * harga;
            }
        });

        summaryQty.textContent = totalPorsi + ' porsi';
        summarySubtotal.textContent = formatRp(subtotal);

        const isAmbil = caraInput.value === 'ambil';
        const meta = getZonaMeta();
        const belumPilihDaerah = !isAmbil && !meta.id;
        const gratisSyarat = totalPorsi > 0 && (totalPorsi >= MIN_PORSI_GRATIS || subtotal >= MIN_SUBTOTAL_GRATIS);

        if (belumPilihDaerah) {
            gratisBadge.classList.add('d-none');
            summaryOngkir.textContent = 'Pilih daerah dulu';
            summaryTotal.textContent = 'Pilih daerah dulu';
        } else {
            let ongkir = 0;
            let showGratis = false;
            if (isAmbil) {
                ongkir = 0;
                showGratis = totalPorsi > 0;
            } else if (totalPorsi > 0) {
                if (gratisSyarat) {
                    ongkir = 0;
                    showGratis = true;
                } else {
                    ongkir = meta.tarif;
                }
            }
            gratisBadge.classList.toggle('d-none', !showGratis);
            summaryOngkir.textContent = showGratis ? 'Rp 0' : formatRp(ongkir);
            summaryTotal.textContent = formatRp(subtotal + ongkir);
        }

        if (submitBtn) {
            submitBtn.disabled = totalPorsi <= 0 || belumPilihDaerah;
        }
    }

    document.addEventListener('click', function (event) {
        const btn = event.target.closest('[data-admin-action][data-menu-id]');
        if (!btn) return;
        const id = btn.dataset.menuId;
        const input = document.getElementById('admin_qty_' + id);
        const curr = input ? (parseInt(input.value, 10) || 0) : 0;
        if (btn.dataset.adminAction === 'inc') setQty(id, curr + 1);
        if (btn.dataset.adminAction === 'dec') setQty(id, curr - 1);
    });

    qtyInputs.forEach(function (input) {
        input.addEventListener('input', function () {
            setQty(input.dataset.menuId, input.value);
        });
    });

    if (btnAmbil) btnAmbil.addEventListener('click', function () { syncDelivery('ambil'); });
    if (btnKirim) btnKirim.addEventListener('click', function () { syncDelivery('kirim'); });

    if (zonaSelect && zonaSelect.tagName === 'SELECT') {
        zonaSelect.addEventListener('change', function () {
            syncZona();
            updateSummary();
        });
    }

    if (alamatTextarea) {
        alamatTextarea.addEventListener('input', function () {
            if (caraInput.value === 'kirim') savedAlamat = alamatTextarea.value;
        });
    }

    function syncMetode() {
        if (!metodeSelect || !buktiWrap) return;
        const isTunai = metodeSelect.value === 'Tunai';
        buktiWrap.classList.toggle('d-none', isTunai);
        if (isTunai && buktiInput) {
            buktiInput.value = '';
            if (fileInfo) fileInfo.classList.add('d-none');
            if (uploadLabel) uploadLabel.textContent = 'Pilih Foto Bukti';
        }
    }

    if (metodeSelect) {
        metodeSelect.addEventListener('change', syncMetode);
        syncMetode();
    }

    if (buktiInput) {
        buktiInput.addEventListener('change', function () {
            const file = buktiInput.files && buktiInput.files[0];
            if (!file) {
                if (fileInfo) fileInfo.classList.add('d-none');
                if (uploadLabel) uploadLabel.textContent = 'Pilih Foto Bukti';
                return;
            }
            if (uploadLabel) uploadLabel.textContent = 'Ganti Foto Bukti';
            if (fileInfo) {
                fileInfo.textContent = 'File dipilih: ' + file.name;
                fileInfo.classList.remove('d-none');
            }
        });
    }

    if (form) {
        form.addEventListener('submit', function () {
            if (caraInput.value === 'ambil') {
                ruteInput.value = 'Ambil Sendiri';
                if (zonaSelect && zonaSelect.tagName === 'SELECT') zonaSelect.value = '';
                if (alamatTextarea && alamatTextarea.value.trim() === '') alamatTextarea.value = 'Ambil di tempat';
            } else {
                syncZona();
            }
        });
    }

    qtyInputs.forEach(function (input) {
        setQty(input.dataset.menuId, input.value);
    });
    syncDelivery(caraInput.value === 'ambil' ? 'ambil' : 'kirim');
})();
</script>
@endpush