<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RekapDapurController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.rekap-dapur.index', $this->buildRekapData($request));
    }

    public function print(Request $request): View
    {
        return view('admin.rekap-dapur.print', $this->buildRekapData($request));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->buildRekapData($request);
        $filename = 'rekap-dapur-' . str_replace('-', '', $data['tanggalPo']) . '-' . $data['mode'] . '.csv';

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            $putRow = function (array $row) use ($handle): void {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            };

            $putRow(['REKAPITULASI PESANAN & DAPUR — SIPOM-UMKM']);
            $putRow(['Tanggal PO', $data['tanggalPo']]);
            $putRow(['Filter Status', $data['modeLabel']]);
            $putRow(['Dicetak Pada (WIB)', Carbon::now('Asia/Jakarta')->format('d/m/Y H:i')]);
            $putRow([]);

            $putRow(['Nama Menu', 'Jumlah Pesanan', 'Kuota Harian', 'Total Porsi']);
            foreach ($data['rekapMenu'] as $row) {
                $putRow([
                    $row->nama_menu,
                    (string) $row->jumlah_pesanan,
                    (string) $row->kuota_harian,
                    (string) $row->total_porsi,
                ]);
            }
            $putRow(['TOTAL PORSI', '', '', (string) $data['totalPorsiTampil']]);
            $putRow([]);

            $putRow(['INFO TERPISAH: MENUNGGU KONFIRMASI']);
            $putRow(['Nama Menu', 'Jumlah Pesanan', 'Total Porsi']);
            foreach ($data['rekapMenunggu'] as $row) {
                $putRow([
                    $row->nama_menu,
                    (string) $row->jumlah_pesanan,
                    (string) $row->total_porsi,
                ]);
            }
            $putRow([]);

            $putRow(['DAFTAR CATATAN KHUSUS ITEM']);
            $putRow(['Kode PO', 'Pelanggan', 'Menu', 'Qty', 'Catatan Khusus', 'Status']);
            foreach ($data['catatanKhusus'] as $cat) {
                $putRow([
                    $cat->kode_pesanan,
                    $cat->nama_pelanggan,
                    $cat->nama_menu,
                    (string) $cat->qty,
                    $cat->catatan_item,
                    $cat->status_pesanan,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Guardrail #2 (FEAT-09):
     * - Default mode ('siap_masak') HANYA menghitung 'Dikonfirmasi' dan 'Diproses'.
     * - Info & filter terpisah disediakan untuk 'Menunggu Konfirmasi' dan 'Selesai'.
     * - Pesanan 'Dibatalkan' tidak pernah masuk hitungan masak dapur.
     * - BR-03: Tanpa kolom HPP apa pun.
     *
     * @return array<string, mixed>
     */
    private function buildRekapData(Request $request): array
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

        $jumlahOrderSiapMasak = (int) ($statusCounts[Pesanan::STATUS_DIKONFIRMASI] ?? 0)
            + (int) ($statusCounts[Pesanan::STATUS_DIPROSES] ?? 0);
        $jumlahOrderMenunggu = (int) ($statusCounts[Pesanan::STATUS_MENUNGGU_KONFIRMASI] ?? 0);
        $jumlahOrderSelesai = (int) ($statusCounts[Pesanan::STATUS_SELESAI] ?? 0);
        $jumlahOrderDibatalkan = (int) ($statusCounts[Pesanan::STATUS_DIBATALKAN] ?? 0);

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
                'pesanan.id_pesanan',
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
            'jumlahOrderSiapMasak' => $jumlahOrderSiapMasak,
            'jumlahOrderMenunggu' => $jumlahOrderMenunggu,
            'jumlahOrderSelesai' => $jumlahOrderSelesai,
            'jumlahOrderDibatalkan' => $jumlahOrderDibatalkan,
            'catatanKhusus' => $catatanKhusus,
        ];
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && preg_match('/^[=+\-@\t\r]/', $text) === 1) {
            return "'" . $text;
        }

        return $text;
    }
}