@extends('layouts.print')

@section('title', 'Laporan Laba Bersih — ' . $tanggalMulai . ' s.d. ' . $tanggalSelesai)

@section('subtitle')
    Laporan Laba Rugi Bersih (Owner) — Periode:
    {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
@endsection

@section('content')
@php
    $isRugi = bccomp((string) $labaBersih, '0.00', 2) < 0;
@endphp

<h6 class="fw-bold mb-2">1. Ringkasan Keuangan (Transaksi Lunas, Tidak Termasuk Pesanan Batal)</h6>
<table class="print-table">
    <tbody>
        <tr>
            <th style="width: 65%;">Penjualan Makanan ({{ $transaksiLunas->count() }} pesanan lunas, tanpa ongkir)</th>
            <td class="text-end"><strong>Rp {{ number_format((float) $totalOmzet, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <th>(-) Modal Bahan Produk Terjual</th>
            <td class="text-end">Rp {{ number_format((float) $totalHpp, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Untung Kotor</th>
            <td class="text-end"><strong>Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <th>(-) Biaya Harian ({{ $daftarBiaya->count() }} catatan)</th>
            <td class="text-end">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>{{ $isRugi ? 'RUGI PERIODE INI' : 'UNTUNG BERSIH PERIODE INI' }}</th>
            <td class="text-end">
                <strong>{{ $isRugi ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $labaBersih), 0, ',', '.') }}</strong>
            </td>
        </tr>
        <tr>
            <th>Total Uang Masuk (termasuk ongkir Rp {{ number_format((float) $totalOngkir, 0, ',', '.') }})</th>
            <td class="text-end"><strong>Rp {{ number_format((float) $totalTagihanMasuk, 0, ',', '.') }}</strong></td>
        </tr>
    </tbody>
</table>

<h6 class="fw-bold mt-4 mb-2">2. Rincian Penjualan &amp; Modal Bahan per Menu</h6>
<table class="print-table">
    <thead>
        <tr>
            <th>Nama Menu</th>
            <th class="text-center" style="width: 12%;">Porsi</th>
            <th class="text-end" style="width: 18%;">Penjualan</th>
            <th class="text-end" style="width: 18%;">Modal Bahan</th>
            <th class="text-end" style="width: 18%;">Untung Kotor</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($marginPerMenu as $row)
            <tr>
                <td>{{ $row->nama_menu }}</td>
                <td class="text-center">{{ $row->total_porsi }}</td>
                <td class="text-end">Rp {{ number_format((float) $row->total_omzet, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format((float) $row->total_hpp, 0, ',', '.') }}</td>
                <td class="text-end">Rp {{ number_format((float) $row->margin_kotor, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center">Tidak ada penjualan lunas pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<h6 class="fw-bold mt-4 mb-2">3. Rincian Biaya Harian per Kategori</h6>
<table class="print-table">
    <thead>
        <tr>
            <th>Kategori Biaya</th>
            <th class="text-center" style="width: 20%;">Jumlah Catatan</th>
            <th class="text-end" style="width: 25%;">Total Biaya</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($biayaPerKategori as $kat)
            <tr>
                <td>{{ $kat->kategori_biaya }}</td>
                <td class="text-center">{{ $kat->jumlah_transaksi }}x</td>
                <td class="text-end">Rp {{ number_format((float) $kat->total_nominal, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="3" class="text-center">Tidak ada catatan biaya harian pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection