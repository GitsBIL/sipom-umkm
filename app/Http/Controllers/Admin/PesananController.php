<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesananRequest;
use App\Models\LogStatusPesanan;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ZonaPengiriman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PesananController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalPo = trim((string) $request->query('tanggal_po', ''));
        $rute = (string) $request->query('rute', 'all');
        $statusPesanan = (string) $request->query('status_pesanan', 'all');
        $statusBayar = (string) $request->query('status_bayar', 'all');
        $search = trim((string) $request->query('q', ''));

        if ($tanggalPo !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPo)) {
            $tanggalPo = '';
        }

        if (! in_array($rute, array_merge(['all'], Pesanan::RUTE_LIST), true)) {
            $rute = 'all';
        }

        if (! in_array($statusPesanan, array_merge(['all'], Pesanan::STATUS_PESANAN_OPTIONS), true)) {
            $statusPesanan = 'all';
        }

        if (! in_array($statusBayar, array_merge(['all'], Pesanan::STATUS_BAYAR_OPTIONS), true)) {
            $statusBayar = 'all';
        }

        $query = Pesanan::tanpaHpp()
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa,alamat_lengkap',
                'user:id_user,nama',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
            ]);

        if ($tanggalPo !== '') {
            $query->whereDate('tanggal_po', $tanggalPo);
        }

        if ($rute !== 'all') {
            $query->where('rute_pengiriman', $rute);
        }

        if ($statusPesanan !== 'all') {
            $query->where('status_pesanan', $statusPesanan);
        }

        if ($statusBayar !== 'all') {
            $query->where('status_bayar', $statusBayar);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('kode_pesanan', 'like', '%' . $search . '%')
                    ->orWhere('nama_zona_snapshot', 'like', '%' . $search . '%')
                    ->orWhereHas('pelanggan', function ($pq) use ($search) {
                        $pq->where('nama_pelanggan', 'like', '%' . $search . '%')
                            ->orWhere('no_wa', 'like', '%' . $search . '%');
                    });
            });
        }

        $pesananList = $query
            ->orderByDesc('tanggal_po')
            ->orderByDesc('tanggal_pesan')
            ->paginate(12)
            ->withQueryString();

        // Ringkasan jumlah pesanan per tier rute (aktif non-Dibatalkan)
        $clusterQuery = Pesanan::query()
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN);

        if ($tanggalPo !== '') {
            $clusterQuery->whereDate('tanggal_po', $tanggalPo);
        }

        $ruteCountsRaw = $clusterQuery
            ->groupBy('rute_pengiriman')
            ->select('rute_pengiriman', DB::raw('COUNT(*) AS total'))
            ->pluck('total', 'rute_pengiriman')
            ->all();

        $ruteSummary = [];
        foreach (Pesanan::RUTE_LIST as $ruteOption) {
            $ruteSummary[$ruteOption] = (int) ($ruteCountsRaw[$ruteOption] ?? 0);
        }

        // Ringkasan 5 status pesanan baku
        $statusCountsQuery = Pesanan::query();
        if ($tanggalPo !== '') {
            $statusCountsQuery->whereDate('tanggal_po', $tanggalPo);
        }
        $statusCountsRaw = $statusCountsQuery
            ->groupBy('status_pesanan')
            ->select('status_pesanan', DB::raw('COUNT(*) AS total'))
            ->pluck('total', 'status_pesanan')
            ->all();

        $statusCounts = [];
        foreach (Pesanan::STATUS_PESANAN_OPTIONS as $st) {
            $statusCounts[$st] = (int) ($statusCountsRaw[$st] ?? 0);
        }

        $zonaAktifList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('admin.pesanan.index', [
            'pesananList' => $pesananList,
            'today' => $today,
            'tanggalPo' => $tanggalPo,
            'rute' => $rute,
            'statusPesanan' => $statusPesanan,
            'statusBayar' => $statusBayar,
            'search' => $search,
            'ruteOptions' => Pesanan::RUTE_LIST,
            'ruteLabels' => Pesanan::RUTE_LABELS,
            'statusPesananOptions' => Pesanan::STATUS_PESANAN_OPTIONS,
            'statusBayarOptions' => Pesanan::STATUS_BAYAR_OPTIONS,
            'ruteSummary' => $ruteSummary,
            'statusCounts' => $statusCounts,
            'zonaAktifList' => $zonaAktifList,
        ]);
    }

    public function create(Request $request): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalPo = (string) $request->query('tanggal_po', $today);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPo) || $tanggalPo < $today) {
            $tanggalPo = $today;
        }

        $menus = Menu::aktif()
            ->tanpaHpp()
            ->orderBy('nama_menu')
            ->get();

        $terpesanMap = Menu::terpesanPerTanggal($tanggalPo);

        $menus->each(function (Menu $menu) use ($terpesanMap): void {
            $terpesan = $terpesanMap[$menu->id_menu] ?? 0;
            $menu->setAttribute('terpesan_hari_ini', $terpesan);
            $menu->setAttribute('sisa_kuota', max(0, $menu->kuota_harian - $terpesan));
        });

        $zonaAktifList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('admin.pesanan.create', [
            'menus' => $menus,
            'tanggalPo' => $tanggalPo,
            'today' => $today,
            'zonaAktifList' => $zonaAktifList,
            'ruteOptions' => Pesanan::ruteLabelOptions(),
            'tarifOngkir' => Pesanan::TARIF_ONGKIR,
            'minPorsiGratisOngkir' => Pesanan::MIN_PORSI_GRATIS_ONGKIR,
            'minSubtotalGratisOngkir' => Pesanan::MIN_SUBTOTAL_GRATIS_ONGKIR,
            'metodeLabelOptions' => Pembayaran::metodeLabelOptions(),
        ]);
    }

    public function store(StorePesananRequest $request): RedirectResponse
    {
        $pesanan = Pesanan::buatPesananTransaksional(
            $request->validated(),
            (int) $request->user()->id_user
        );

        return redirect()->route('admin.pesanan.show', $pesanan->id_pesanan)
            ->with(
                'success',
                'Pesanan WA berhasil dicatat dengan kode ' . $pesanan->kode_pesanan
                . ' (Total Tagihan: Rp ' . number_format((float) $pesanan->total_harga, 0, ',', '.') . ').'
            );
    }

    public function show(int $pesanan): View
    {
        $order = Pesanan::tanpaHpp()
            ->with([
                'pelanggan',
                'user:id_user,nama',
                'zonaPengiriman',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
                'pembayaran' => fn ($q) => $q->with('verifikator:id_user,nama')->orderByDesc('tanggal_bayar'),
                'logStatusPesanan' => fn ($q) => $q->with('pengubah:id_user,nama')->orderByDesc('waktu_ubah')->orderByDesc('id_log'),
            ])
            ->findOrFail($pesanan);

        $zonaAktifList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('admin.pesanan.show', [
            'pesanan' => $order,
            'statusPesananOptions' => Pesanan::STATUS_PESANAN_OPTIONS,
            'ruteOptions' => Pesanan::RUTE_LIST,
            'ruteLabels' => Pesanan::RUTE_LABELS,
            'zonaAktifList' => $zonaAktifList,
        ]);
    }

    public function updateStatus(Request $request, int $pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'status_baru' => ['required', Rule::in(Pesanan::STATUS_PESANAN_OPTIONS)],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'redirect_to' => ['nullable', 'in:index,show'],
        ], [
            'status_baru.required' => 'Status pesanan baru wajib dipilih.',
            'status_baru.in' => 'Status pesanan yang dipilih tidak valid.',
            'keterangan.max' => 'Keterangan perubahan status maksimal 500 karakter.',
        ]);

        $adminId = (int) $request->user()->id_user;
        $statusBaru = (string) $validated['status_baru'];
        $keteranganInput = isset($validated['keterangan']) ? trim((string) $validated['keterangan']) : '';
        $redirectTo = (string) ($validated['redirect_to'] ?? 'show');

        $result = DB::transaction(function () use ($pesanan, $adminId, $statusBaru, $keteranganInput): array {
            $locked = Pesanan::where('id_pesanan', $pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isDibatalkan()) {
                return [
                    'type' => 'error',
                    'text' => 'Pesanan ' . $locked->kode_pesanan . ' sudah berstatus Dibatalkan (final) dan tidak dapat diubah kembali ke status lain.',
                ];
            }

            if ($locked->status_pesanan === $statusBaru) {
                return [
                    'type' => 'info',
                    'text' => 'Status pesanan ' . $locked->kode_pesanan . ' sudah berada pada "' . $statusBaru . '".',
                ];
            }

            $statusSebelumnya = $locked->status_pesanan;
            $locked->status_pesanan = $statusBaru;
            $locked->save();

            $keterangan = $keteranganInput !== ''
                ? $keteranganInput
                : ($statusBaru === Pesanan::STATUS_DIBATALKAN
                    ? 'Pesanan dibatalkan oleh Admin; kuota harian otomatis kembali tersedia.'
                    : 'Perubahan status pesanan dari ' . $statusSebelumnya . ' menjadi ' . $statusBaru . '.');

            LogStatusPesanan::create([
                'id_pesanan' => $locked->id_pesanan,
                'changed_by' => $adminId,
                'status_sebelumnya' => $statusSebelumnya,
                'status_baru' => $statusBaru,
                'waktu_ubah' => Carbon::now('Asia/Jakarta'),
                'keterangan' => $keterangan,
            ]);

            if ($statusBaru === Pesanan::STATUS_DIBATALKAN) {
                return [
                    'type' => 'warning',
                    'text' => 'Pesanan ' . $locked->kode_pesanan . ' berhasil diubah menjadi Dibatalkan (final). Kuota harian untuk tanggal PO '
                        . $locked->tanggal_po->format('d/m/Y') . ' telah otomatis tersedia kembali dan tercatat di log status.',
                ];
            }

            return [
                'type' => 'success',
                'text' => 'Status pesanan ' . $locked->kode_pesanan . ' berhasil diperbarui dari "' . $statusSebelumnya . '" menjadi "' . $statusBaru . '" dan tercatat di log status.',
            ];
        });

        if ($redirectTo === 'index') {
            return redirect()->route('admin.pesanan.index')
                ->with($result['type'], $result['text']);
        }

        return redirect()->route('admin.pesanan.show', $pesanan)
            ->with($result['type'], $result['text']);
    }

    /**
     * Koreksi data pelanggan & area pengiriman oleh Admin:
     * - Mendukung pemilihan id_zona aktif atau Ambil Sendiri (id_zona = null).
     * - Perubahan area/jarak DITOLAK bila status_bayar != 'Belum Bayar' atau pesanan Dibatalkan.
     * - Bila diizinkan, hitung ulang rute_pengiriman, nama_zona_snapshot, biaya_pengiriman, total_harga
     *   dan catat perubahannya ke log_status_pesanan (tanpa menyentuh snapshot HPP).
     */
    public function updatePelanggan(Request $request, int $pesanan): RedirectResponse
    {
        $caraTerima = is_string($request->input('cara_terima')) && trim($request->input('cara_terima')) !== ''
            ? strtolower(trim($request->input('cara_terima')))
            : null;
        $rawIdZona = $request->input('id_zona');
        $rawIdZona = ($rawIdZona === '' || $rawIdZona === null) ? null : $rawIdZona;
        $rawRute = is_string($request->input('rute_pengiriman')) && trim($request->input('rute_pengiriman')) !== ''
            ? trim($request->input('rute_pengiriman'))
            : null;

        $isAmbilSendiri = $caraTerima === 'ambil'
            || ($request->has('id_zona') && $rawIdZona === null && ($rawRute === null || $rawRute === 'Ambil Sendiri'))
            || ($caraTerima === null && ! $request->has('id_zona') && $rawRute === 'Ambil Sendiri');

        $alamatInput = trim((string) $request->input('alamat_lengkap', ''));
        if ($isAmbilSendiri && $alamatInput === '') {
            $alamatInput = 'Ambil di tempat';
        }

        $request->merge([
            'no_wa' => Pesanan::normalizeNoWa((string) $request->input('no_wa', '')),
            'cara_terima' => $caraTerima,
            'id_zona' => $isAmbilSendiri ? null : $rawIdZona,
            'rute_pengiriman' => $isAmbilSendiri ? 'Ambil Sendiri' : $rawRute,
            'alamat_lengkap' => $alamatInput,
        ]);

        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/', 'max:20'],
            'cara_terima' => ['nullable', 'in:ambil,kirim'],
            'id_zona' => ['nullable', 'integer', 'exists:zona_pengiriman,id_zona'],
            'rute_pengiriman' => ['nullable', Rule::in(Pesanan::RUTE_LIST)],
            'alamat_lengkap' => ['required', 'string', 'max:500'],
            'catatan_order' => ['nullable', 'string', 'max:500'],
        ], [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Format Nomor WhatsApp harus diawali 08 atau 628 (10–15 digit).',
            'id_zona.exists' => 'Area pengiriman yang dipilih tidak ditemukan.',
            'rute_pengiriman.in' => 'Jarak pengiriman tidak valid.',
            'alamat_lengkap.required' => 'Alamat lengkap wajib diisi.',
        ]);

        $adminId = (int) $request->user()->id_user;
        $hasZonaField = $request->has('id_zona') || $request->has('cara_terima');

        $result = DB::transaction(function () use ($pesanan, $validated, $adminId, $isAmbilSendiri, $hasZonaField): array {
            $locked = Pesanan::with(['pelanggan', 'detailPesanan'])
                ->where('id_pesanan', $pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isDibatalkan()) {
                return [
                    'type' => 'error',
                    'text' => 'Data pelanggan pada pesanan yang sudah Dibatalkan tidak dapat diubah.',
                ];
            }

            // Tentukan area/rute target
            $targetZona = null;
            $newIdZona = $locked->id_zona;
            $newNamaZonaSnapshot = $locked->nama_zona_snapshot;
            $newRutePengiriman = $locked->rute_pengiriman;

            if ($isAmbilSendiri) {
                $newIdZona = null;
                $newNamaZonaSnapshot = 'Ambil di Tempat';
                $newRutePengiriman = 'Ambil Sendiri';
            } elseif ($validated['id_zona'] !== null) {
                $candidateId = (int) $validated['id_zona'];
                if ($candidateId === (int) ($locked->id_zona ?? 0)) {
                    $targetZona = ZonaPengiriman::find($candidateId);
                } else {
                    $targetZona = ZonaPengiriman::aktif()->where('id_zona', $candidateId)->first();
                    if (! $targetZona) {
                        return [
                            'type' => 'error',
                            'text' => 'Area pengiriman baru yang dipilih tidak aktif atau tidak tersedia.',
                        ];
                    }
                }

                if ($targetZona) {
                    $newIdZona = $targetZona->id_zona;
                    $newNamaZonaSnapshot = $targetZona->nama_zona;
                    $newRutePengiriman = $targetZona->toRutePengiriman();
                }
            } elseif (! $hasZonaField && $validated['rute_pengiriman'] !== null) {
                // Kompatibilitas form lama yang hanya mengirim rute_pengiriman
                $newRutePengiriman = (string) $validated['rute_pengiriman'];
                $kategori = ZonaPengiriman::RUTE_TO_KATEGORI[$newRutePengiriman] ?? null;
                if ($kategori !== null) {
                    $targetZona = ZonaPengiriman::aktif()
                        ->where('kategori_jarak', $kategori)
                        ->orderBy('urutan')
                        ->orderBy('id_zona')
                        ->first();
                    $newIdZona = $targetZona?->id_zona;
                    $newNamaZonaSnapshot = $targetZona?->nama_zona ?? $newRutePengiriman;
                }
            }

            $areaBerubah = ($newRutePengiriman !== $locked->rute_pengiriman)
                || ((int) ($newIdZona ?? 0) !== (int) ($locked->id_zona ?? 0));

            if ($areaBerubah && $locked->status_bayar !== Pesanan::BAYAR_BELUM) {
                return [
                    'type' => 'error',
                    'text' => 'Area / jarak pengiriman tidak dapat diubah karena status pembayaran sudah "'
                        . $locked->status_bayar . '". Perubahan area dapat mengubah ongkir dan total tagihan yang sudah masuk.',
                ];
            }

            $locked->pelanggan->update([
                'nama_pelanggan' => trim($validated['nama_pelanggan']),
                'no_wa' => $validated['no_wa'],
                'alamat_lengkap' => trim($validated['alamat_lengkap']),
                'rute_default' => $newRutePengiriman,
            ]);

            $locked->catatan_order = isset($validated['catatan_order']) && trim((string) $validated['catatan_order']) !== ''
                ? trim((string) $validated['catatan_order'])
                : null;

            if ($areaBerubah) {
                $oldAreaLabel = $locked->cara_terima_label;
                $oldOngkir = bcadd((string) $locked->biaya_pengiriman, '0', 2);

                $subtotalMenu = '0.00';
                $totalPorsi = 0;
                foreach ($locked->detailPesanan as $detail) {
                    $subtotalMenu = bcadd($subtotalMenu, bcadd((string) $detail->subtotal_harga, '0', 2), 2);
                    $totalPorsi += (int) $detail->qty;
                }

                if ($newRutePengiriman === 'Ambil Sendiri') {
                    $newOngkir = '0.00';
                } elseif ($targetZona !== null) {
                    $newOngkir = Pesanan::hitungOngkirZona($targetZona, $totalPorsi, $subtotalMenu);
                } else {
                    $newOngkir = Pesanan::hitungOngkir($newRutePengiriman, $totalPorsi, $subtotalMenu);
                }

                $newTotalHarga = bcadd($subtotalMenu, $newOngkir, 2);

                $locked->rute_pengiriman = $newRutePengiriman;
                $locked->id_zona = $newIdZona;
                $locked->nama_zona_snapshot = $newNamaZonaSnapshot;
                $locked->biaya_pengiriman = $newOngkir;
                $locked->total_harga = $newTotalHarga;
                $locked->save();

                LogStatusPesanan::create([
                    'id_pesanan' => $locked->id_pesanan,
                    'changed_by' => $adminId,
                    'status_sebelumnya' => $locked->status_pesanan,
                    'status_baru' => $locked->status_pesanan,
                    'waktu_ubah' => Carbon::now('Asia/Jakarta'),
                    'keterangan' => 'Koreksi area pengiriman oleh Admin: '
                        . $oldAreaLabel . ' -> ' . $locked->cara_terima_label
                        . '; Ongkir Rp ' . number_format((float) $oldOngkir, 0, ',', '.')
                        . ' -> Rp ' . number_format((float) $newOngkir, 0, ',', '.')
                        . '; Total tagihan menjadi Rp ' . number_format((float) $newTotalHarga, 0, ',', '.') . '.',
                ]);

                return [
                    'type' => 'success',
                    'text' => 'Data pelanggan, area pengiriman, dan ongkir untuk ' . $locked->kode_pesanan
                        . ' berhasil diperbarui (Total Tagihan: Rp ' . number_format((float) $newTotalHarga, 0, ',', '.') . ').',
                ];
            }

            $locked->save();

            return [
                'type' => 'success',
                'text' => 'Data pelanggan dan catatan pengiriman untuk ' . $locked->kode_pesanan . ' berhasil diperbarui.',
            ];
        });

        return redirect()->route('admin.pesanan.show', $pesanan)
            ->with($result['type'], $result['text']);
    }

    public function printRute(Request $request): View
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalPo = trim((string) $request->query('tanggal_po', $today));
        $rute = (string) $request->query('rute', 'all');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPo)) {
            $tanggalPo = $today;
        }

        if (! in_array($rute, array_merge(['all'], Pesanan::RUTE_LIST), true)) {
            $rute = 'all';
        }

        $query = Pesanan::tanpaHpp()
            ->whereDate('tanggal_po', $tanggalPo)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa,alamat_lengkap',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
            ])
            ->orderBy('rute_pengiriman')
            ->orderBy('nama_zona_snapshot')
            ->orderBy('kode_pesanan');

        if ($rute !== 'all') {
            $query->where('rute_pengiriman', $rute);
        }

        $orders = $query->get();

        $groupedByRute = [];
        $targetRutes = $rute === 'all' ? Pesanan::RUTE_LIST : [$rute];
        foreach ($targetRutes as $ruteName) {
            $groupedByRute[$ruteName] = $orders->where('rute_pengiriman', $ruteName)->values();
        }

        return view('admin.pesanan.print-rute', [
            'tanggalPo' => $tanggalPo,
            'ruteFilter' => $rute,
            'ruteLabels' => Pesanan::RUTE_LABELS,
            'groupedByRute' => $groupedByRute,
            'totalOrders' => $orders->count(),
        ]);
    }

    public function exportRuteCsv(Request $request): StreamedResponse
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $tanggalPo = trim((string) $request->query('tanggal_po', $today));
        $rute = (string) $request->query('rute', 'all');

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalPo)) {
            $tanggalPo = $today;
        }

        if (! in_array($rute, array_merge(['all'], Pesanan::RUTE_LIST), true)) {
            $rute = 'all';
        }

        $query = Pesanan::tanpaHpp()
            ->whereDate('tanggal_po', $tanggalPo)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa,alamat_lengkap',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
            ])
            ->orderBy('rute_pengiriman')
            ->orderBy('nama_zona_snapshot')
            ->orderBy('kode_pesanan');

        if ($rute !== 'all') {
            $query->where('rute_pengiriman', $rute);
        }

        $orders = $query->get();
        $filename = 'pengiriman-area-' . str_replace('-', '', $tanggalPo) . '.csv';

        return response()->streamDownload(function () use ($orders, $tanggalPo, $rute): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            $putRow = function (array $row) use ($handle): void {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            };

            $putRow(['DAFTAR PENGIRIMAN PER AREA & JARAK — SIPOM-UMKM']);
            $putRow(['Tanggal PO', $tanggalPo, 'Filter Jarak', $rute === 'all' ? 'Semua Area' : (Pesanan::RUTE_LABELS[$rute] ?? $rute)]);
            $putRow([]);
            $putRow([
                'Area / Jarak',
                'Kode PO',
                'Nama Pelanggan',
                'No. WA',
                'Alamat Lengkap',
                'Rincian Menu',
                'Catatan Order',
                'Status Pesanan',
                'Status Bayar',
                'Subtotal Menu (Rp)',
                'Biaya Pengiriman (Rp)',
                'Total Tagihan (Rp)',
            ]);

            foreach ($orders as $order) {
                $ringkasanMenu = $order->detailPesanan
                    ->map(fn ($d) => $d->qty . 'x ' . ($d->menu?->nama_menu ?? '-') . ($d->catatan_item ? ' (' . $d->catatan_item . ')' : ''))
                    ->implode('; ');

                $putRow([
                    $order->cara_terima_label,
                    $order->kode_pesanan,
                    $order->pelanggan?->nama_pelanggan ?? '-',
                    $order->pelanggan?->no_wa ?? '-',
                    $order->pelanggan?->alamat_lengkap ?? '-',
                    $ringkasanMenu,
                    $order->catatan_order ?? '-',
                    $order->status_pesanan,
                    $order->status_bayar,
                    $order->subtotal_menu,
                    (string) $order->biaya_pengiriman,
                    (string) $order->total_harga,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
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