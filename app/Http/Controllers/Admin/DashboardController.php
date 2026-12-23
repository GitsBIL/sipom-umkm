<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        // Seluruh 5 kartu status diseragamkan ke tanggal PO Hari Ini
        $statusRaw = Pesanan::query()
            ->whereDate('tanggal_po', $today)
            ->groupBy('status_pesanan')
            ->select('status_pesanan', DB::raw('COUNT(*) AS total'))
            ->pluck('total', 'status_pesanan')
            ->all();

        $statusCounts = [];
        foreach (Pesanan::STATUS_PESANAN_OPTIONS as $statusOpt) {
            $statusCounts[$statusOpt] = (int) ($statusRaw[$statusOpt] ?? 0);
        }

        $pesananHariIni = $statusCounts[Pesanan::STATUS_MENUNGGU_KONFIRMASI]
            + $statusCounts[Pesanan::STATUS_DIKONFIRMASI]
            + $statusCounts[Pesanan::STATUS_DIPROSES]
            + $statusCounts[Pesanan::STATUS_SELESAI];

        // Pesanan belum diurus dari tanggal PO selain hari ini (ditampilkan terpisah agar tidak membingungkan)
        $pesananBelumDiurusTanggalLain = Pesanan::query()
            ->whereDate('tanggal_po', '!=', $today)
            ->where('status_pesanan', Pesanan::STATUS_MENUNGGU_KONFIRMASI)
            ->count();

        $countMenungguVerifikasi = Pembayaran::where('status_verifikasi', Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
            ->count();

        $biayaOperasionalHariIni = (string) BiayaOperasional::whereDate('tanggal_biaya', $today)
            ->sum('nominal_biaya');

        // Query Admin tetap mengecualikan seluruh kolom HPP
        $pesananTerbaru = Pesanan::tanpaHpp()
            ->with('pelanggan:id_pelanggan,nama_pelanggan,no_wa')
            ->orderByDesc('tanggal_pesan')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'today' => $today,
            'statusCounts' => $statusCounts,
            'pesananHariIni' => $pesananHariIni,
            'menungguKonfirmasi' => $statusCounts[Pesanan::STATUS_MENUNGGU_KONFIRMASI],
            'pesananBelumDiurusTanggalLain' => $pesananBelumDiurusTanggalLain,
            'countMenungguVerifikasi' => $countMenungguVerifikasi,
            'menungguVerifikasiBayar' => $countMenungguVerifikasi,
            'biayaOperasionalHariIni' => $biayaOperasionalHariIni,
            'pesananTerbaru' => $pesananTerbaru,
        ]);
    }
}