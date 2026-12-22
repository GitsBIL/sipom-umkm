@extends('layouts.print')

@section('title', 'Daftar Pengantaran per Rute — ' . $tanggalPo)

@section('subtitle')
    Daftar Klasterisasi Rute Pengiriman Pre-Order / PO — Tanggal PO: {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}
    ({{ $ruteFilter === 'all' ? 'Semua Rute' : $ruteFilter }})
@endsection

@section('content')
<div class="mb-3 small">
    <strong>Total Pesanan Aktif (Non-Dibatalkan):</strong> {{ $totalOrders }} pesanan
</div>

@foreach ($groupedByRute as $ruteName => $orders)
    <h6 class="fw-bold mt-3 mb-2">Klaster Rute: {{ $ruteName }} ({{ $orders->count() }} pesanan)</h6>
    <table class="print-table">
        <thead>
            <tr>
                <th style="width: 14%;">Kode PO</th>
                <th style="width: 18%;">Pelanggan &amp; WA</th>
                <th style="width: 24%;">Alamat Lengkap</th>
                <th style="width: 24%;">Rincian Menu</th>
                <th style="width: 10%;" class="text-center">Status</th>
                <th style="width: 10%;" class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><strong>{{ $order->kode_pesanan }}</strong></td>
                    <td>
                        {{ $order->pelanggan?->nama_pelanggan ?? '-' }}<br>
                        {{ $order->pelanggan?->no_wa ?? '-' }}
                    </td>
                    <td>
                        {{ $order->pelanggan?->alamat_lengkap ?? '-' }}
                        @if ($order->catatan_order)
                            <br><em>Catatan: {{ $order->catatan_order }}</em>
                        @endif
                    </td>
                    <td>
                        @foreach ($order->detailPesanan as $detail)
                            <div>
                                {{ $detail->qty }}x {{ $detail->menu?->nama_menu ?? '-' }}
                                @if ($detail->catatan_item)
                                    ({{ $detail->catatan_item }})
                                @endif
                            </div>
                        @endforeach
                    </td>
                    <td class="text-center">
                        {{ $order->status_pesanan }}<br>
                        <small>{{ $order->status_bayar }}</small>
                    </td>
                    <td class="text-end">
                        Rp {{ number_format((float) $order->total_harga, 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada pesanan aktif untuk klaster rute {{ $ruteName }}.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endforeach
@endsection