@extends('layouts.print')

@section('title', 'Rekap Dapur (Owner) — ' . $tanggalPo)

@section('subtitle')
    Rekapitulasi Pesanan & Dapur — Tanggal PO: {{ \Illuminate\Support\Carbon::parse($tanggalPo)->format('d/m/Y') }}
    | Filter: {{ $modeLabel }}
@endsection

@section('content')
<div class="mb-3 small">
    Siap Dimasak: {{ $jumlahOrderSiapMasak }} order |
    Menunggu Konfirmasi (terpisah): {{ $jumlahOrderMenunggu }} order ({{ $totalPorsiMenunggu }} porsi) |
    Selesai: {{ $jumlahOrderSelesai }} order |
    Dibatalkan: {{ $jumlahOrderDibatalkan }} order
</div>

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
@endsection