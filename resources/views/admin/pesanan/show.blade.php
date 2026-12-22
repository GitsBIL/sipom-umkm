@extends('layouts.app')

@section('title', 'Detail Pesanan — ' . $pesanan->kode_pesanan)

@section('content')
@php
    $statusBadge = match ($pesanan->status_pesanan) {
        'Selesai' => 'text-bg-success',
        'Diproses' => 'text-bg-primary',
        'Dikonfirmasi' => 'text-bg-info',
        'Dibatalkan' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
    $bayarBadge = match ($pesanan->status_bayar) {
        'Lunas' => 'text-bg-success',
        'Menunggu Verifikasi' => 'text-bg-warning text-dark',
        default => 'text-bg-danger',
    };
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h4 fw-bold mb-0">{{ $pesanan->kode_pesanan }}</h1>
            <span class="badge {{ $statusBadge }}">{{ $pesanan->status_pesanan }}</span>
            <span class="badge {{ $bayarBadge }}">Bayar: {{ $pesanan->status_bayar }}</span>
        </div>
        <p class="text-muted small mb-0 mt-1">
            Dipesan: {{ $pesanan->tanggal_pesan?->format('d/m/Y H:i') }} WIB |
            Tanggal PO: <strong>{{ $pesanan->tanggal_po?->format('d/m/Y') }}</strong> |
            Sumber: {{ $pesanan->id_user ? 'Manual WA (' . ($pesanan->user?->nama ?? 'Admin') . ')' : 'Formulir Publik Pelanggan' }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.pembayaran.index', ['q' => $pesanan->kode_pesanan]) }}" class="btn btn-outline-primary btn-sm">
            Cek Pembayaran
        </a>
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn-outline-secondary btn-sm">
            &larr; Kembali ke Daftar Pesanan
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0">Rincian Item Pesanan</h2>
                <span class="small text-muted">Harga snapshot transaksi (tanpa Modal / HPP)</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detailPesanan as $detail)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $detail->menu?->nama_menu ?? '-' }}</div>
                                    @if ($detail->catatan_item)
                                        <div class="small text-muted">Catatan: {{ $detail->catatan_item }}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ $detail->qty }}</td>
                                <td class="text-end">Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format((float) $detail->subtotal_harga, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="table-light">
                            <th colspan="3" class="text-end">Total Harga Pesanan</th>
                            <th class="text-end text-success fs-6">
                                Rp {{ number_format((float) $pesanan->total_harga, 0, ',', '.') }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Audit Log Status Pesanan (FEAT-04)</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Waktu (WIB)</th>
                            <th>Perubahan Status</th>
                            <th>Diubah Oleh</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pesanan->logStatusPesanan as $log)
                            <tr>
                                <td class="small text-nowrap">{{ $log->waktu_ubah?->format('d/m/Y H:i') }}</td>
                                <td class="small">
                                    <span class="text-muted">{{ $log->status_sebelumnya ?? '(Awal)' }}</span>
                                    &rarr;
                                    <strong>{{ $log->status_baru }}</strong>
                                </td>
                                <td class="small">{{ $log->pengubah?->nama ?? 'Sistem / Publik' }}</td>
                                <td class="small text-muted">{{ $log->keterangan ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-3">Belum ada log perubahan status.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Riwayat Pembayaran</h2>
            </div>
            <div class="card-body">
                @forelse ($pesanan->pembayaran as $bayar)
                    <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                        <div>
                            <strong>{{ $bayar->metode_bayar }}</strong> — Rp {{ number_format((float) $bayar->nominal_bayar, 0, ',', '.') }}
                            <div class="text-muted">
                                {{ $bayar->tanggal_bayar?->format('d/m/Y H:i') }} WIB
                                @if ($bayar->verifikator)
                                    | Verifikator: {{ $bayar->verifikator->nama }}
                                @endif
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if ($bayar->bukti_transfer)
                                <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                    Lihat Bukti
                                </a>
                            @endif
                            <span class="badge text-bg-secondary">{{ $bayar->status_verifikasi }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Belum ada pembayaran tercatat untuk pesanan ini.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-sipom mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Kendali Status Order Volatil (BR-02)</h2>
            </div>
            <div class="card-body">
                @if ($pesanan->isDibatalkan())
                    <div class="alert alert-danger small mb-0">
                        <strong>Status Final: Dibatalkan.</strong><br>
                        Pesanan ini telah dibatalkan secara non-destruktif. Data tetap disimpan untuk audit, kuota harian sudah kembali tersedia,
                        dan status tidak dapat diubah kembali.
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('admin.pesanan.update-status', $pesanan->id_pesanan) }}"
                          onsubmit="return document.getElementById('status_baru').value === 'Dibatalkan'
                              ? confirm('Yakin membatalkan pesanan {{ e($pesanan->kode_pesanan) }}? Status Dibatalkan bersifat FINAL (tidak dapat diaktifkan kembali) dan kuota harian akan dikembalikan.')
                              : true;">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="status_baru" class="form-label fw-semibold small">Ubah Status Pesanan <span class="text-danger">*</span></label>
                            <select id="status_baru" name="status_baru" class="form-select" required>
                                @foreach ($statusPesananOptions as $opt)
                                    <option value="{{ $opt }}" {{ old('status_baru', $pesanan->status_pesanan) === $opt ? 'selected' : '' }}>
                                        {{ $opt }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text">
                                Setiap perubahan status wajib tercatat ke <code>log_status_pesanan</code>. Status <strong>Dibatalkan</strong> bersifat final.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="keterangan" class="form-label fw-semibold small">Keterangan Log (Opsional)</label>
                            <textarea id="keterangan"
                                      name="keterangan"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control"
                                      placeholder="Contoh: Masuk antrean dapur / dibatalkan atas permintaan pelanggan">{{ old('keterangan') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-sipom w-100 fw-semibold">
                            Simpan Perubahan Status
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <div class="card card-sipom">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Data Pelanggan &amp; Rute Pengiriman</h2>
            </div>
            <div class="card-body">
                @if ($pesanan->isDibatalkan())
                    <dl class="row small mb-0">
                        <dt class="col-4 text-muted">Nama</dt>
                        <dd class="col-8">{{ $pesanan->pelanggan?->nama_pelanggan }}</dd>
                        <dt class="col-4 text-muted">No. WA</dt>
                        <dd class="col-8">{{ $pesanan->pelanggan?->no_wa }}</dd>
                        <dt class="col-4 text-muted">Rute</dt>
                        <dd class="col-8">{{ $pesanan->rute_pengiriman }}</dd>
                        <dt class="col-4 text-muted">Alamat</dt>
                        <dd class="col-8">{{ $pesanan->pelanggan?->alamat_lengkap }}</dd>
                        <dt class="col-4 text-muted">Catatan</dt>
                        <dd class="col-8 mb-0">{{ $pesanan->catatan_order ?? '-' }}</dd>
                    </dl>
                @else
                    <form method="POST" action="{{ route('admin.pesanan.update-pelanggan', $pesanan->id_pesanan) }}" novalidate>
                        @csrf
                        @method('PATCH')

                        <div class="mb-2">
                            <label for="edit_nama_pelanggan" class="form-label small fw-semibold mb-1">Nama Pelanggan</label>
                            <input type="text"
                                   id="edit_nama_pelanggan"
                                   name="nama_pelanggan"
                                   value="{{ old('nama_pelanggan', $pesanan->pelanggan?->nama_pelanggan) }}"
                                   maxlength="100"
                                   class="form-control form-control-sm"
                                   required>
                        </div>

                        <div class="mb-2">
                            <label for="edit_no_wa" class="form-label small fw-semibold mb-1">Nomor WhatsApp</label>
                            <input type="text"
                                   id="edit_no_wa"
                                   name="no_wa"
                                   value="{{ old('no_wa', $pesanan->pelanggan?->no_wa) }}"
                                   maxlength="20"
                                   class="form-control form-control-sm"
                                   required>
                        </div>

                        <div class="mb-2">
                            <label for="edit_rute_pengiriman" class="form-label small fw-semibold mb-1">Rute Pengiriman</label>
                            <select id="edit_rute_pengiriman" name="rute_pengiriman" class="form-select form-select-sm" required>
                                @foreach ($ruteOptions as $ruteOpt)
                                    <option value="{{ $ruteOpt }}" {{ old('rute_pengiriman', $pesanan->rute_pengiriman) === $ruteOpt ? 'selected' : '' }}>
                                        {{ $ruteOpt }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-2">
                            <label for="edit_alamat_lengkap" class="form-label small fw-semibold mb-1">Alamat Lengkap</label>
                            <textarea id="edit_alamat_lengkap"
                                      name="alamat_lengkap"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control form-control-sm"
                                      required>{{ old('alamat_lengkap', $pesanan->pelanggan?->alamat_lengkap) }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="edit_catatan_order" class="form-label small fw-semibold mb-1">Catatan Order</label>
                            <textarea id="edit_catatan_order"
                                      name="catatan_order"
                                      rows="2"
                                      maxlength="500"
                                      class="form-control form-control-sm">{{ old('catatan_order', $pesanan->catatan_order) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                            Perbarui Data Pengiriman
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection