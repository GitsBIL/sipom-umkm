@extends('layouts.print')

@section('title', 'Rekap Dapur — ' . $tanggalPo)

@section('subtitle')
    Lembar Rekapitulasi Masak Dapur — Tanggal PO: {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}
    | Filter: {{ $modeLabel }}
@endsection

@section('content')
<div class="mb-3 small">
    <strong>Ringkasan Tanggal PO {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}:</strong>
    Siap Dimasak: {{ $jumlahOrderSiapMasak }} order |
    Menunggu Konfirmasi (terpisah): {{ $jumlahOrderMenunggu }} order ({{ $totalPorsiMenunggu }} porsi) |
    Selesai: {{ $jumlahOrderSelesai }} order |
    Dibatalkan: {{ $jumlahOrderDibatalkan }} order
</div>

<h6 class="fw-bold mb-2">1. Akumulasi Total Porsi per Menu</h6>
<table class="print-table">
    <thead>
        <tr>
            <th style="width: 8%;" class="text-center">No</th>
            <th>Nama Menu</th>
            <th style="width: 18%;" class="text-center">Jumlah Pesanan</th>
            <th style="width: 22%;" class="text-end">Total Porsi</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rekapMenu as $idx => $row)
            <tr>
                <td class="text-center">{{ $idx + 1 }}</td>
                <td><strong>{{ $row->nama_menu }}</strong></td>
                <td class="text-center">{{ $row->jumlah_pesanan }}</td>
                <td class="text-end"><strong>{{ $row->total_porsi }} porsi</strong></td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="text-center">Tidak ada data porsi untuk filter terpilih.</td>
            </tr>
        @endforelse
    </tbody>
    @if ($rekapMenu->isNotEmpty())
        <tfoot>
            <tr>
                <th colspan="3" class="text-end">TOTAL SELURUH PORSI</th>
                <th class="text-end">{{ $totalPorsiTampil }} porsi</th>
            </tr>
        </tfoot>
    @endif
</table>

<h6 class="fw-bold mt-4 mb-2">2. Daftar Catatan Khusus Item</h6>
<table class="print-table">
    <thead>
        <tr>
            <th style="width: 18%;">Kode PO</th>
            <th style="width: 20%;">Pelanggan</th>
            <th style="width: 26%;">Menu &amp; Qty</th>
            <th>Catatan Khusus</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($catatanKhusus as $cat)
            <tr>
                <td>{{ $cat->kode_pesanan }}</td>
                <td>{{ $cat->nama_pelanggan }}</td>
                <td>{{ $cat->qty }}x {{ $cat->nama_menu }}</td>
                <td><strong>{{ $cat->catatan_item }}</strong></td>
            </tr>
        @empty
            <tr>
                <td colspan="4" class="text-center">Tidak ada catatan khusus item.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection