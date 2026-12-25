<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\DetailPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $periode = (string) $request->query('periode', 'bulan_ini');

        if (! in_array($periode, ['hari_ini', 'bulan_ini'], true)) {
            $periode = 'bulan_ini';
        }

        $tanggalMulai = $periode === 'hari_ini'
            ? $today
            : $now->copy()->startOfMonth()->toDateString();
        $tanggalSelesai = $today;

        // total_harga sudah mencakup biaya_pengiriman.
        // Penjualan Makanan murni = total_harga - biaya_pengiriman.
        $ringkasanOrder = Pesanan::query()
            ->whereDate('tanggal_po', '>=', $tanggalMulai)
            ->whereDate('tanggal_po', '<=', $tanggalSelesai)
            ->where('status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->selectRaw('
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(total_harga), 0) AS total_tagihan_masuk,
                COALESCE(SUM(biaya_pengiriman), 0) AS total_ongkir,
                COALESCE(SUM(total_hpp), 0) AS total_hpp
            ')
            ->first();

        $jumlahTransaksiLunas = (int) ($ringkasanOrder->jumlah_transaksi ?? 0);
        $totalTagihanMasuk = bcadd((string) ($ringkasanOrder->total_tagihan_masuk ?? '0'), '0', 2);
        $totalOngkir = bcadd((string) ($ringkasanOrder->total_ongkir ?? '0'), '0', 2);
        $totalOmzet = bcsub($totalTagihanMasuk, $totalOngkir, 2);
        $totalHpp = bcadd((string) ($ringkasanOrder->total_hpp ?? '0'), '0', 2);
        $labaKotor = bcsub($totalOmzet, $totalHpp, 2);

        $totalBiaya = bcadd(
            (string) BiayaOperasional::query()
                ->whereDate('tanggal_biaya', '>=', $tanggalMulai)
                ->whereDate('tanggal_biaya', '<=', $tanggalSelesai)
                ->sum('nominal_biaya'),
            '0',
            2
        );

        // Untung Bersih = Penjualan Makanan - Modal Bahan - Biaya Harian
        $labaBersih = bcsub($labaKotor, $totalBiaya, 2);

        $persenHpp = bccomp($totalOmzet, '0', 2) > 0
            ? min(100.0, max(0.0, ((float) $totalHpp / (float) $totalOmzet) * 100))
            : 0.0;
        $persenBiaya = bccomp($totalOmzet, '0', 2) > 0
            ? min(100.0, max(0.0, ((float) $totalBiaya / (float) $totalOmzet) * 100))
            : 0.0;
        $persenLabaBersih = bccomp($totalOmzet, '0', 2) > 0
            ? ((float) $labaBersih / (float) $totalOmzet) * 100
            : 0.0;

        $topMenu = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('menu', 'menu.id_menu', '=', 'detail_pesanan.id_menu')
            ->whereDate('pesanan.tanggal_po', '>=', $tanggalMulai)
            ->whereDate('pesanan.tanggal_po', '<=', $tanggalSelesai)
            ->where('pesanan.status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('pesanan.status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->groupBy('detail_pesanan.id_menu', 'menu.nama_menu')
            ->select([
                'menu.nama_menu',
                DB::raw('SUM(detail_pesanan.qty) AS total_porsi'),
                DB::raw('SUM(detail_pesanan.subtotal_harga) AS total_omzet'),
                DB::raw('SUM(detail_pesanan.subtotal_hpp) AS total_hpp'),
            ])
            ->orderByDesc('total_omzet')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                $omzet = bcadd((string) $row->total_omzet, '0', 2);
                $hpp = bcadd((string) $row->total_hpp, '0', 2);
                $row->total_omzet = $omzet;
                $row->total_hpp = $hpp;
                $row->margin_kotor = bcsub($omzet, $hpp, 2);

                return $row;
            });

        $statusHariIni = Pesanan::query()
            ->whereDate('tanggal_po', $today)
            ->groupBy('status_pesanan')
            ->select('status_pesanan', DB::raw('COUNT(*) AS total'))
            ->pluck('total', 'status_pesanan')
            ->all();

        $poHariIniSiapMasak = (int) ($statusHariIni[Pesanan::STATUS_DIKONFIRMASI] ?? 0)
            + (int) ($statusHariIni[Pesanan::STATUS_DIPROSES] ?? 0);
        $poHariIniMenunggu = (int) ($statusHariIni[Pesanan::STATUS_MENUNGGU_KONFIRMASI] ?? 0);
        $poHariIniSelesai = (int) ($statusHariIni[Pesanan::STATUS_SELESAI] ?? 0);
        $poHariIniDibatalkan = (int) ($statusHariIni[Pesanan::STATUS_DIBATALKAN] ?? 0);

        $menuAktif = Menu::aktif()->count();
        $totalMenu = Menu::count();

        return view('owner.dashboard', [
            'today' => $today,
            'periode' => $periode,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'jumlahTransaksiLunas' => $jumlahTransaksiLunas,
            'totalOmzet' => $totalOmzet,
            'totalOngkir' => $totalOngkir,
            'totalTagihanMasuk' => $totalTagihanMasuk,
            'totalHpp' => $totalHpp,
            'labaKotor' => $labaKotor,
            'totalBiaya' => $totalBiaya,
            'labaBersih' => $labaBersih,
            'persenHpp' => $persenHpp,
            'persenBiaya' => $persenBiaya,
            'persenLabaBersih' => $persenLabaBersih,
            'topMenu' => $topMenu,
            'poHariIniSiapMasak' => $poHariIniSiapMasak,
            'poHariIniMenunggu' => $poHariIniMenunggu,
            'poHariIniSelesai' => $poHariIniSelesai,
            'poHariIniDibatalkan' => $poHariIniDibatalkan,
            'menuAktif' => $menuAktif,
            'totalMenu' => $totalMenu,
        ]);
    }
}