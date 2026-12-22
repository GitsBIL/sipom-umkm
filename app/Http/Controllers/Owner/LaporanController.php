<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\BiayaOperasional;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function labaRugi(Request $request): View
    {
        return view('owner.laporan.laba-rugi', $this->buildLabaRugiData($request));
    }

    public function labaRugiPrint(Request $request): View
    {
        return view('owner.laporan.laba-rugi-print', $this->buildLabaRugiData($request));
    }

    public function labaRugiCsv(Request $request): StreamedResponse
    {
        $data = $this->buildLabaRugiData($request);
        $filename = 'laporan-laba-bersih-'
            . str_replace('-', '', $data['tanggalMulai'])
            . '-'
            . str_replace('-', '', $data['tanggalSelesai'])
            . '.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar Excel langsung menampilkan karakter & format rapi
            fwrite($handle, "\xEF\xBB\xBF");

            $putRow = function (array $row) use ($handle): void {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            };

            $putRow(['LAPORAN LABA RUGI BERSIH — SIPOM-UMKM']);
            $putRow(['Periode Tanggal PO / Biaya', $data['tanggalMulai'] . ' s.d. ' . $data['tanggalSelesai']]);
            $putRow(['Kriteria Transaksi', 'Status Bayar = Lunas DAN Status Pesanan != Dibatalkan (Snapshot Transaksi)']);
            $putRow(['Dicetak Pada (WIB)', Carbon::now('Asia/Jakarta')->format('d/m/Y H:i')]);
            $putRow([]);

            $putRow(['RINGKASAN LABA BERSIH', 'NOMINAL (RP)']);
            $putRow(['Total Omzet', $data['totalOmzet']]);
            $putRow(['Total Modal / HPP Produk Terjual (Snapshot)', $data['totalHpp']]);
            $putRow(['Laba Kotor (Omzet - Modal / HPP)', $data['labaKotor']]);
            $putRow(['Total Biaya Operasional', $data['totalBiaya']]);
            $putRow(['Laba Bersih (Omzet - HPP - Biaya Operasional)', $data['labaBersih']]);
            $putRow([]);

            $putRow(['RINGKASAN MARGIN PER MENU TERJUAL (SNAPSHOT)']);
            $putRow(['Nama Menu', 'Total Porsi', 'Total Omzet (Rp)', 'Total Modal / HPP (Rp)', 'Margin Kotor (Rp)']);
            foreach ($data['marginPerMenu'] as $row) {
                $putRow([
                    $row->nama_menu,
                    (string) $row->total_porsi,
                    $row->total_omzet,
                    $row->total_hpp,
                    $row->margin_kotor,
                ]);
            }
            $putRow([]);

            $putRow(['RINCIAN TRANSAKSI LUNAS PERIODE']);
            $putRow(['Kode PO', 'Tanggal PO', 'Pelanggan', 'Rute', 'Status Pesanan', 'Omzet (Rp)', 'Modal / HPP (Rp)', 'Margin Kotor (Rp)']);
            foreach ($data['transaksiLunas'] as $trx) {
                $putRow([
                    $trx->kode_pesanan,
                    $trx->tanggal_po?->format('Y-m-d') ?? '-',
                    $trx->pelanggan?->nama_pelanggan ?? '-',
                    $trx->rute_pengiriman,
                    $trx->status_pesanan,
                    (string) $trx->total_harga,
                    (string) $trx->total_hpp,
                    $trx->margin_kotor,
                ]);
            }
            $putRow([]);

            $putRow(['RINCIAN BIAYA OPERASIONAL PERIODE']);
            $putRow(['Tanggal Biaya', 'Kategori Biaya', 'Deskripsi Biaya', 'Dicatat Oleh', 'Nominal Biaya (Rp)']);
            foreach ($data['daftarBiaya'] as $biaya) {
                $putRow([
                    $biaya->tanggal_biaya?->format('Y-m-d') ?? '-',
                    $biaya->kategori_biaya,
                    $biaya->deskripsi_biaya,
                    $biaya->user?->nama ?? '-',
                    (string) $biaya->nominal_biaya,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function rekapDapur(Request $request): View
    {
        return view('owner.laporan.rekap-dapur', $this->buildRekapDapurData($request));
    }

    public function rekapDapurPrint(Request $request): View
    {
        return view('owner.laporan.rekap-dapur-print', $this->buildRekapDapurData($request));
    }

    /**
     * FEAT-10 & BR-04:
     * Menghitung Laporan Laba Bersih murni dari snapshot detail_pesanan/pesanan
     * (Lunas & non-Dibatalkan) pada tanggal_po terpilih dikurangi biaya_operasional pada tanggal_biaya sama.
     *
     * @return array<string, mixed>
     */
    private function buildLabaRugiData(Request $request): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();
        $defaultMulai = $now->copy()->startOfMonth()->toDateString();

        $tanggalMulai = trim((string) $request->query('tanggal_mulai', $defaultMulai));
        $tanggalSelesai = trim((string) $request->query('tanggal_selesai', $today));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
            $tanggalMulai = $defaultMulai;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            $tanggalSelesai = $today;
        }
        if ($tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        // 1. Transaksi Lunas & non-Dibatalkan berdasarkan tanggal_po (snapshot)
        $transaksiLunas = Pesanan::query()
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa',
                'pembayaran' => fn ($q) => $q->where('status_verifikasi', 'Lunas')->orderByDesc('tanggal_bayar'),
            ])
            ->whereDate('tanggal_po', '>=', $tanggalMulai)
            ->whereDate('tanggal_po', '<=', $tanggalSelesai)
            ->where('status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->orderBy('tanggal_po')
            ->orderBy('kode_pesanan')
            ->get();

        $totalOmzet = '0.00';
        $totalHpp = '0.00';

        foreach ($transaksiLunas as $trx) {
            $harga = bcadd((string) $trx->total_harga, '0', 2);
            $hpp = bcadd((string) $trx->total_hpp, '0', 2);
            $trx->setAttribute('margin_kotor', bcsub($harga, $hpp, 2));

            $totalOmzet = bcadd($totalOmzet, $harga, 2);
            $totalHpp = bcadd($totalHpp, $hpp, 2);
        }

        $labaKotor = bcsub($totalOmzet, $totalHpp, 2);

        // 2. Margin per menu terjual (WAJIB dari snapshot detail_pesanan.subtotal_harga & subtotal_hpp)
        $marginPerMenu = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('menu', 'menu.id_menu', '=', 'detail_pesanan.id_menu')
            ->whereDate('pesanan.tanggal_po', '>=', $tanggalMulai)
            ->whereDate('pesanan.tanggal_po', '<=', $tanggalSelesai)
            ->where('pesanan.status_bayar', Pesanan::BAYAR_LUNAS)
            ->where('pesanan.status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->groupBy('detail_pesanan.id_menu', 'menu.nama_menu')
            ->select([
                'detail_pesanan.id_menu',
                'menu.nama_menu',
                DB::raw('SUM(detail_pesanan.qty) AS total_porsi'),
                DB::raw('SUM(detail_pesanan.subtotal_harga) AS total_omzet'),
                DB::raw('SUM(detail_pesanan.subtotal_hpp) AS total_hpp'),
            ])
            ->orderByDesc('total_omzet')
            ->get()
            ->map(function ($row) {
                $omzet = bcadd((string) $row->total_omzet, '0', 2);
                $hpp = bcadd((string) $row->total_hpp, '0', 2);
                $row->total_omzet = $omzet;
                $row->total_hpp = $hpp;
                $row->margin_kotor = bcsub($omzet, $hpp, 2);

                return $row;
            });

        // 3. Biaya Operasional periode yang sama
        $daftarBiaya = BiayaOperasional::query()
            ->with('user:id_user,nama')
            ->whereDate('tanggal_biaya', '>=', $tanggalMulai)
            ->whereDate('tanggal_biaya', '<=', $tanggalSelesai)
            ->orderBy('tanggal_biaya')
            ->orderBy('id_biaya')
            ->get();

        $totalBiaya = '0.00';
        foreach ($daftarBiaya as $biaya) {
            $totalBiaya = bcadd($totalBiaya, bcadd((string) $biaya->nominal_biaya, '0', 2), 2);
        }

        $biayaPerKategori = BiayaOperasional::query()
            ->whereDate('tanggal_biaya', '>=', $tanggalMulai)
            ->whereDate('tanggal_biaya', '<=', $tanggalSelesai)
            ->groupBy('kategori_biaya')
            ->select('kategori_biaya', DB::raw('SUM(nominal_biaya) AS total_nominal'), DB::raw('COUNT(*) AS jumlah_transaksi'))
            ->orderByDesc('total_nominal')
            ->get()
            ->map(function ($row) {
                $row->total_nominal = bcadd((string) $row->total_nominal, '0', 2);

                return $row;
            });

        // Rumus Baku: Laba Bersih = Total Omzet - Total HPP Produk Terjual - Total Biaya Operasional
        $labaBersih = bcsub($labaKotor, $totalBiaya, 2);

        // 4. Info transparansi pesanan yang dikecualikan pada periode yang sama
        $jumlahDibatalkan = Pesanan::query()
            ->whereDate('tanggal_po', '>=', $tanggalMulai)
            ->whereDate('tanggal_po', '<=', $tanggalSelesai)
            ->where('status_pesanan', Pesanan::STATUS_DIBATALKAN)
            ->count();

        $jumlahBelumLunas = Pesanan::query()
            ->whereDate('tanggal_po', '>=', $tanggalMulai)
            ->whereDate('tanggal_po', '<=', $tanggalSelesai)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->where('status_bayar', '!=', Pesanan::BAYAR_LUNAS)
            ->count();

        return [
            'today' => $today,
            'startOfMonth' => $defaultMulai,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'totalOmzet' => $totalOmzet,
            'totalHpp' => $totalHpp,
            'labaKotor' => $labaKotor,
            'totalBiaya' => $totalBiaya,
            'labaBersih' => $labaBersih,
            'marginPerMenu' => $marginPerMenu,
            'transaksiLunas' => $transaksiLunas,
            'biayaPerKategori' => $biayaPerKategori,
            'daftarBiaya' => $daftarBiaya,
            'jumlahDibatalkan' => $jumlahDibatalkan,
            'jumlahBelumLunas' => $jumlahBelumLunas,
        ];
    }

    /**
     * FEAT-09 (Read-Only Owner, konsisten dengan Guardrail #2).
     *
     * @return array<string, mixed>
     */
    private function buildRekapDapurData(Request $request): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalPo = trim((string) $request->query('tanggal_po', $today));
        $mode = (string) $request->query('mode', 'siap_masak');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPo)) {
            $tanggalPo = $today;
        }

        $modeMap = [
            'siap_masak' => [
                'label' => 'Siap Dimasak (Dikonfirmasi + Diproses) — Default Dapur',
                'statuses' => Pesanan::STATUS_DAPUR_DEFAULT,
            ],
            'menunggu' => [
                'label' => 'Menunggu Konfirmasi (Belum Masuk Antrean Masak)',
                'statuses' => [Pesanan::STATUS_MENUNGGU_KONFIRMASI],
            ],
            'selesai' => [
                'label' => 'Selesai (Sudah Rampung)',
                'statuses' => [Pesanan::STATUS_SELESAI],
            ],
            'semua_aktif' => [
                'label' => 'Semua Status Aktif (Kecuali Dibatalkan)',
                'statuses' => [
                    Pesanan::STATUS_MENUNGGU_KONFIRMASI,
                    Pesanan::STATUS_DIKONFIRMASI,
                    Pesanan::STATUS_DIPROSES,
                    Pesanan::STATUS_SELESAI,
                ],
            ],
        ];

        if (! array_key_exists($mode, $modeMap)) {
            $mode = 'siap_masak';
        }

        $selectedStatuses = $modeMap[$mode]['statuses'];

        $rekapMenu = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('menu', 'menu.id_menu', '=', 'detail_pesanan.id_menu')
            ->whereDate('pesanan.tanggal_po', $tanggalPo)
            ->whereIn('pesanan.status_pesanan', $selectedStatuses)
            ->groupBy('detail_pesanan.id_menu', 'menu.nama_menu', 'menu.kuota_harian')
            ->orderBy('menu.nama_menu')
            ->select([
                'detail_pesanan.id_menu',
                'menu.nama_menu',
                'menu.kuota_harian',
                DB::raw('SUM(detail_pesanan.qty) AS total_porsi'),
                DB::raw('COUNT(DISTINCT pesanan.id_pesanan) AS jumlah_pesanan'),
            ])
            ->get();

        $rekapMenunggu = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('menu', 'menu.id_menu', '=', 'detail_pesanan.id_menu')
            ->whereDate('pesanan.tanggal_po', $tanggalPo)
            ->where('pesanan.status_pesanan', Pesanan::STATUS_MENUNGGU_KONFIRMASI)
            ->groupBy('detail_pesanan.id_menu', 'menu.nama_menu')
            ->orderBy('menu.nama_menu')
            ->select([
                'detail_pesanan.id_menu',
                'menu.nama_menu',
                DB::raw('SUM(detail_pesanan.qty) AS total_porsi'),
                DB::raw('COUNT(DISTINCT pesanan.id_pesanan) AS jumlah_pesanan'),
            ])
            ->get();

        $statusCounts = Pesanan::query()
            ->whereDate('tanggal_po', $tanggalPo)
            ->groupBy('status_pesanan')
            ->select('status_pesanan', DB::raw('COUNT(*) AS total'))
            ->pluck('total', 'status_pesanan')
            ->all();

        $catatanKhusus = DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->join('pelanggan', 'pelanggan.id_pelanggan', '=', 'pesanan.id_pelanggan')
            ->join('menu', 'menu.id_menu', '=', 'detail_pesanan.id_menu')
            ->whereDate('pesanan.tanggal_po', $tanggalPo)
            ->whereIn('pesanan.status_pesanan', $selectedStatuses)
            ->whereNotNull('detail_pesanan.catatan_item')
            ->where('detail_pesanan.catatan_item', '!=', '')
            ->orderBy('menu.nama_menu')
            ->orderBy('pesanan.kode_pesanan')
            ->select([
                'pesanan.kode_pesanan',
                'pesanan.status_pesanan',
                'pelanggan.nama_pelanggan',
                'menu.nama_menu',
                'detail_pesanan.qty',
                'detail_pesanan.catatan_item',
            ])
            ->get();

        return [
            'today' => $today,
            'tanggalPo' => $tanggalPo,
            'mode' => $mode,
            'modeLabel' => $modeMap[$mode]['label'],
            'modeMap' => $modeMap,
            'rekapMenu' => $rekapMenu,
            'totalPorsiTampil' => (int) $rekapMenu->sum('total_porsi'),
            'rekapMenunggu' => $rekapMenunggu,
            'totalPorsiMenunggu' => (int) $rekapMenunggu->sum('total_porsi'),
            'jumlahOrderSiapMasak' => (int) ($statusCounts[Pesanan::STATUS_DIKONFIRMASI] ?? 0)
                + (int) ($statusCounts[Pesanan::STATUS_DIPROSES] ?? 0),
            'jumlahOrderMenunggu' => (int) ($statusCounts[Pesanan::STATUS_MENUNGGU_KONFIRMASI] ?? 0),
            'jumlahOrderSelesai' => (int) ($statusCounts[Pesanan::STATUS_SELESAI] ?? 0),
            'jumlahOrderDibatalkan' => (int) ($statusCounts[Pesanan::STATUS_DIBATALKAN] ?? 0),
            'catatanKhusus' => $catatanKhusus,
        ];
    }

    /**
     * Proteksi CSV Formula Injection: awali dengan tanda petik tunggal jika sel dimulai =, +, -, @, tab, atau CR.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }
}