@extends('layouts.print')

@section('title', 'Laporan Laba Bersih — ' . $tanggalMulai . ' s.d. ' . $tanggalSelesai)

@section('subtitle')
    Laporan Laba Rugi Bersih (Owner) — Periode:
    {{ \Illuminate\Support\Carbon::parse($tanggalMulai)->format('d/m/Y') }} s.d. {{ \Illuminate\Support\Carbon::parse($tanggalSelesai)->format('d/m/Y') }}
@endsection

@section('content')
@php $labaNegatif = bccomp($labaBersih, '0', 2) < 0; @endphp

<h6 class="fw-bold mb-2">1. Ringkasan Laba Rugi Bersih (Snapshot Transaksi Lunas & Non-Dibatalkan)</h6>
<table class="print-table">
    <tbody>
        <tr>
            <th style="width: 65%;">Total Omzet ({{ $transaksiLunas->count() }} pesanan Lunas)</th>
            <td class="text-end"><strong>Rp {{ number_format((float) $totalOmzet, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <th>(-) Total Modal / HPP Produk Terjual (Snapshot)</th>
            <td class="text-end">Rp {{ number_format((float) $totalHpp, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Laba Kotor</th>
            <td class="text-end"><strong>Rp {{ number_format((float) $labaKotor, 0, ',', '.') }}</strong></td>
        </tr>
        <tr>
            <th>(-) Total Biaya Operasional ({{ $daftarBiaya->count() }} catatan)</th>
            <td class="text-end">Rp {{ number_format((float) $totalBiaya, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <th>LABA BERSIH PERIODE</th>
            <td class="text-end">
                <strong>{{ $labaNegatif ? '-Rp ' : 'Rp ' }}{{ number_format(abs((float) $labaBersih), 0, ',', '.') }}</strong>
            </td>
        </tr>
    </tbody>
</table>

<h6 class="fw-bold mt-4 mb-2">2. Ringkasan Margin per Menu Terjual</h6>
<table class="print-table">
    <thead>
        <tr>
            <th>Nama Menu</th>
            <th class="text-center" style="width: 12%;">Porsi</th>
            <th class="text-end" style="width: 18%;">Omzet</th>
            <th class="text-end" style="width: 18%;">Modal / HPP</th>
            <th class="text-end" style="width: 18%;">Margin Kotor</th>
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
                <td colspan="5" class="text-center">Tidak ada penjualan Lunas pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<h6 class="fw-bold mt-4 mb-2">3. Rincian Biaya Operasional per Kategori</h6>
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
                <td colspan="3" class="text-center">Tidak ada catatan Biaya Operasional pada periode ini.</td>
            </tr>
        @endforelse
    </tbody>
</table>
@endsection