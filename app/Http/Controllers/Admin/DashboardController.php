<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // BR-03: Query Admin secara eksplisit memakai scopeTanpaHpp() — nol akses ke modal_hpp/total_hpp
        $pesananHariIni = Pesanan::tanpaHpp()
            ->whereDate('tanggal_po', $today)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->count();

        $menungguKonfirmasi = Pesanan::tanpaHpp()
            ->where('status_pesanan', Pesanan::STATUS_MENUNGGU_KONFIRMASI)
            ->count();

        $menungguVerifikasiBayar = Pembayaran::where('status_verifikasi', Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
            ->count();

        $biayaOperasionalHariIni = (string) BiayaOperasional::whereDate('tanggal_biaya', $today)
            ->sum('nominal_biaya');

        $pesananTerbaru = Pesanan::tanpaHpp()
            ->with('pelanggan:id_pelanggan,nama_pelanggan,no_wa')
            ->orderByDesc('tanggal_pesan')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'today' => $today,
            'pesananHariIni' => $pesananHariIni,
            'menungguKonfirmasi' => $menungguKonfirmasi,
            'menungguVerifikasiBayar' => $menungguVerifikasiBayar,
            'biayaOperasionalHariIni' => $biayaOperasionalHariIni,
            'pesananTerbaru' => $pesananTerbaru,
        ]);
    }
}