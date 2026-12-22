@extends('layouts.app')

@section('title', 'Input Order Manual WA')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold mb-1">Input Pesanan Pre-Order / PO dari WhatsApp</h1>
        <p class="text-muted small mb-0">
            Catat pesanan pelanggan yang masuk via WhatsApp dengan cek sisa kuota otomatis (target <= 45 detik).
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        ← Kembali ke Dashboard
    </a>
</div>

<div class="card card-sipom mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('admin.pesanan.create') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="admin_cek_tanggal_po" class="form-label small fw-semibold mb-1">Tanggal Pre-Order / PO</label>
                <input type="date"
                       id="admin_cek_tanggal_po"
                       name="tanggal_po"
                       value="{{ $tanggalPo }}"
                       min="{{ $today }}"
                       class="form-control">
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-sipom">Muat Kuota Tanggal</button>
            </div>
            <div class="col-md text-md-end small text-muted">
                Kuota aktif untuk tanggal PO:
                <strong class="text-dark">{{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}</strong>
            </div>
        </form>
    </div>
</div>

@php
    $oldItemsMap = [];
    foreach ((array) old('items', []) as $oldItem) {
        if (is_array($oldItem) && isset($oldItem['id_menu'])) {
            $oldItemsMap[(int) $oldItem['id_menu']] = $oldItem;
        }
    }
@endphp

<form method="POST" action="{{ route('admin.pesanan.store') }}" novalidate>
    @csrf
    <input type="hidden" name="tanggal_po" value="{{ old('tanggal_po', $tanggalPo) }}">

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card card-sipom">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h6 fw-bold mb-0">Daftar Menu Aktif & Sisa Kuota</h2>
                    <span class="small text-muted">Harga jual tanpa tampilan Modal / HPP</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Menu</th>
                                <th class="text-end">Harga Jual</th>
                                <th class="text-center">Sisa Kuota</th>
                                <th style="width: 100px;">Qty</th>
                                <th>Catatan Item</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($menus as $index => $menu)
                                @php
                                    $sisaKuota = (int) $menu->sisa_kuota;
                                    $habis = $sisaKuota <= 0;
                                    $oldQty = $oldItemsMap[$menu->id_menu]['qty'] ?? '';
                                    $oldCatatan = $oldItemsMap[$menu->id_menu]['catatan_item'] ?? '';
                                @endphp
                                <tr class="{{ $habis ? 'table-light text-muted' : '' }}">
                                    <td class="fw-semibold">
                                        {{ $menu->nama_menu }}
                                        <input type="hidden" name="items[{{ $index }}][id_menu]" value="{{ $menu->id_menu }}">
                                    </td>
                                    <td class="text-end">Rp {{ number_format((float) $menu->harga_jual, 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        @if ($habis)
                                            <span class="badge text-bg-danger">Habis</span>
                                        @else
                                            <span class="badge text-bg-success">{{ $sisaKuota }} / {{ $menu->kuota_harian }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <input type="number"
                                               name="items[{{ $index }}][qty]"
                                               value="{{ $oldQty }}"
                                               min="0"
                                               max="{{ $sisaKuota }}"
                                               step="1"
                                               data-harga="{{ (float) $menu->harga_jual }}"
                                               class="form-control form-control-sm admin-qty-input"
                                               placeholder="0"
                                               {{ $habis ? 'disabled' : '' }}>
                                    </td>
                                    <td>
                                        <input type="text"
                                               name="items[{{ $index }}][catatan_item]"
                                               value="{{ $oldCatatan }}"
                                               maxlength="255"
                                               class="form-control form-control-sm"
                                               placeholder="Opsional"
                                               {{ $habis ? 'disabled' : '' }}>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Tidak ada menu aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-sipom">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Data Pelanggan (Dari Chat WA)</h2>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="nama_pelanggan" class="form-label fw-semibold">Nama Pelanggan <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nama_pelanggan"
                               name="nama_pelanggan"
                               value="{{ old('nama_pelanggan') }}"
                               maxlength="100"
                               class="form-control @error('nama_pelanggan') is-invalid @enderror"
                               required>
                        @error('nama_pelanggan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="no_wa" class="form-label fw-semibold">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <input type="text"
                               id="no_wa"
                               name="no_wa"
                               value="{{ old('no_wa') }}"
                               maxlength="20"
                               class="form-control @error('no_wa') is-invalid @enderror"
                               placeholder="08xxxxxxxxxx"
                               required>
                        @error('no_wa')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="rute_pengiriman" class="form-label fw-semibold">Rute Pengiriman <span class="text-danger">*</span></label>
                        <select id="rute_pengiriman"
                                name="rute_pengiriman"
                                class="form-select @error('rute_pengiriman') is-invalid @enderror"
                                required>
                            <option value="">-- Pilih Rute --</option>
                            @foreach ($ruteOptions as $rute)
                                <option value="{{ $rute }}" {{ old('rute_pengiriman') === $rute ? 'selected' : '' }}>
                                    {{ $rute }}
                                </option>
                            @endforeach
                        </select>
                        @error('rute_pengiriman')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="alamat_lengkap" class="form-label fw-semibold">Alamat Lengkap <span class="text-danger">*</span></label>
                        <textarea id="alamat_lengkap"
                                  name="alamat_lengkap"
                                  rows="2"
                                  maxlength="500"
                                  class="form-control @error('alamat_lengkap') is-invalid @enderror"
                                  required>{{ old('alamat_lengkap') }}</textarea>
                        @error('alamat_lengkap')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="catatan_order" class="form-label fw-semibold">Catatan Order (Opsional)</label>
                        <textarea id="catatan_order"
                                  name="catatan_order"
                                  rows="2"
                                  maxlength="500"
                                  class="form-control @error('catatan_order') is-invalid @enderror">{{ old('catatan_order') }}</textarea>
                        @error('catatan_order')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="p-3 border rounded bg-light mb-3 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted">Estimasi Total Harga</div>
                            <div class="small fw-semibold" id="adminSummaryQty">0 porsi</div>
                        </div>
                        <div class="h5 fw-bold mb-0 text-success" id="adminSummaryTotal">Rp 0</div>
                    </div>

                    <button type="submit" class="btn btn-sipom w-100 fw-semibold">
                        Simpan Pesanan WA
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const qtyInputs = document.querySelectorAll('.admin-qty-input');
    const summaryQty = document.getElementById('adminSummaryQty');
    const summaryTotal = document.getElementById('adminSummaryTotal');

    function updateSummary() {
        let totalQty = 0;
        let totalHarga = 0;

        qtyInputs.forEach(function (input) {
            const qty = parseInt(input.value, 10) || 0;
            const harga = parseFloat(input.dataset.harga) || 0;
            if (qty > 0) {
                totalQty += qty;
                totalHarga += qty * harga;
            }
        });

        summaryQty.textContent = totalQty + ' porsi';
        summaryTotal.textContent = 'Rp ' + Math.round(totalHarga).toLocaleString('id-ID');
    }

    qtyInputs.forEach(function (input) {
        input.addEventListener('input', updateSummary);
    });
    updateSummary();
})();
</script>
@endpush