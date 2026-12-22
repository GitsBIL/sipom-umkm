<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePembayaranRequest;
use App\Http\Requests\StorePesananRequest;
use App\Models\Menu;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\ZonaPengiriman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicOrderController extends Controller
{
    private const BUKTI_MIME_EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public function home(Request $request): View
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

        $zonaList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('public.home', [
            'menus' => $menus,
            'tanggalPo' => $tanggalPo,
            'today' => $today,
            'zonaList' => $zonaList,
            'ruteOptions' => Pesanan::ruteLabelOptions(),
            'tarifOngkir' => Pesanan::TARIF_ONGKIR,
            'minPorsiGratisOngkir' => Pesanan::MIN_PORSI_GRATIS_ONGKIR,
            'minSubtotalGratisOngkir' => Pesanan::MIN_SUBTOTAL_GRATIS_ONGKIR,
        ]);
    }

    public function store(StorePesananRequest $request): RedirectResponse
    {
        $pesanan = Pesanan::buatPesananTransaksional($request->validated(), null);

        $request->session()->put('recent_order_kode', $pesanan->kode_pesanan);
        $request->session()->put('recent_order_wa', $pesanan->pelanggan->no_wa);

        return redirect()->route('public.order.success', ['kode_pesanan' => $pesanan->kode_pesanan])
            ->with('success', 'Pesanan Pre-Order / PO berhasil dibuat dengan kode ' . $pesanan->kode_pesanan . '.');
    }

    public function orderSuccess(Request $request, string $kode_pesanan): View|RedirectResponse
    {
        $kode = strtoupper(trim($kode_pesanan));

        if ($request->session()->get('recent_order_kode') !== $kode) {
            return redirect()->route('public.tracking')
                ->with('info', 'Masukkan Kode Pesanan dan Nomor WhatsApp untuk melihat detail pesanan Anda.');
        }

        $pesanan = Pesanan::tanpaHpp()
            ->where('kode_pesanan', $kode)
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa,rute_default',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
                'pembayaran' => fn ($q) => $q->orderByDesc('tanggal_bayar'),
            ])
            ->first();

        if (! $pesanan) {
            return redirect()->route('public.home')
                ->with('error', 'Data pesanan tidak ditemukan.');
        }

        $zonaList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('public.order-success', [
            'pesanan' => $pesanan,
            'zonaList' => $zonaList,
            'metodeOptions' => Pembayaran::METODE_BAYAR_OPTIONS,
            'metodeLabelOptions' => Pembayaran::metodeLabelOptions(),
        ]);
    }

    public function trackingForm(Request $request): View
    {
        $kode = (string) $request->session()->get('tracking_kode', '');
        $noWa = (string) $request->session()->get('tracking_wa', '');
        $pesanan = null;
        $searched = false;

        if ($kode !== '' && $noWa !== '') {
            $searched = true;
            $pesanan = $this->findPesananForTracking($kode, $noWa);
        }

        $zonaList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('public.tracking', [
            'kodeInput' => old('kode_pesanan', $kode),
            'noWaInput' => old('no_wa', $noWa),
            'pesanan' => $pesanan,
            'searched' => $searched,
            'zonaList' => $zonaList,
            'metodeOptions' => Pembayaran::METODE_BAYAR_OPTIONS,
            'metodeLabelOptions' => Pembayaran::metodeLabelOptions(),
        ]);
    }

    public function trackingSearch(Request $request): View|RedirectResponse
    {
        $validated = $request->validate([
            'kode_pesanan' => ['required', 'string', 'max:30'],
            'no_wa' => ['required', 'string', 'max:20'],
        ], [
            'kode_pesanan.required' => 'Kode pesanan wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $kode = strtoupper(trim($validated['kode_pesanan']));
        $noWa = Pesanan::normalizeNoWa($validated['no_wa']);

        $pesanan = $this->findPesananForTracking($kode, $noWa);

        if (! $pesanan) {
            return redirect()->route('public.tracking')
                ->withInput(['kode_pesanan' => $kode, 'no_wa' => $validated['no_wa']])
                ->with('error', 'Pesanan tidak ditemukan. Pastikan kombinasi Kode Pesanan dan Nomor WhatsApp sudah sesuai.');
        }

        $zonaList = ZonaPengiriman::aktif()
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        return view('public.tracking', [
            'kodeInput' => $kode,
            'noWaInput' => $noWa,
            'pesanan' => $pesanan,
            'searched' => true,
            'zonaList' => $zonaList,
            'metodeOptions' => Pembayaran::METODE_BAYAR_OPTIONS,
            'metodeLabelOptions' => Pembayaran::metodeLabelOptions(),
        ]);
    }

    public function uploadBukti(StorePembayaranRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $kode = $validated['kode_pesanan'];
        $noWa = $validated['no_wa'];

        $pesanan = Pesanan::tanpaHpp()
            ->where('kode_pesanan', $kode)
            ->whereHas('pelanggan', fn ($q) => $q->where('no_wa', $noWa))
            ->first();

        if (! $pesanan) {
            return redirect()->route('public.tracking')
                ->with('error', 'Kombinasi Kode Pesanan dan Nomor WhatsApp tidak ditemukan.');
        }

        if ($pesanan->isDibatalkan()) {
            return redirect()->route('public.tracking')
                ->with([
                    'tracking_kode' => $kode,
                    'tracking_wa' => $noWa,
                    'error' => 'Pesanan ini telah dibatalkan sehingga tidak dapat menerima pembayaran.',
                ]);
        }

        if ($pesanan->status_bayar === Pesanan::BAYAR_LUNAS) {
            return redirect()->route('public.tracking')
                ->with([
                    'tracking_kode' => $kode,
                    'tracking_wa' => $noWa,
                    'info' => 'Pembayaran untuk pesanan ini sudah terverifikasi Lunas.',
                ]);
        }

        if ($pesanan->status_bayar === Pesanan::BAYAR_MENUNGGU_VERIFIKASI) {
            return redirect()->route('public.tracking')
                ->with([
                    'tracking_kode' => $kode,
                    'tracking_wa' => $noWa,
                    'warning' => 'Bukti pembayaran sebelumnya masih menunggu verifikasi Admin.',
                ]);
        }

        $buktiFilename = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiFilename = $this->savePrivateBukti($request->file('bukti_transfer'));
        }

        DB::transaction(function () use ($pesanan, $validated, $buktiFilename): void {
            $lockedPesanan = Pesanan::where('id_pesanan', $pesanan->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            Pembayaran::create([
                'id_pesanan' => $lockedPesanan->id_pesanan,
                'verified_by' => null,
                'metode_bayar' => $validated['metode_bayar'],
                'nominal_bayar' => bcadd((string) $validated['nominal_bayar'], '0', 2),
                'bukti_transfer' => $buktiFilename,
                'tanggal_bayar' => Carbon::now('Asia/Jakarta'),
                'status_verifikasi' => Pembayaran::STATUS_MENUNGGU_VERIFIKASI,
            ]);

            $lockedPesanan->status_bayar = Pesanan::BAYAR_MENUNGGU_VERIFIKASI;
            $lockedPesanan->save();
        });

        return redirect()->route('public.tracking')
            ->with([
                'tracking_kode' => $kode,
                'tracking_wa' => $noWa,
                'success' => 'Konfirmasi pembayaran berhasil dikirim dan sedang Menunggu Verifikasi oleh Admin.',
            ]);
    }

    private function findPesananForTracking(string $kode, string $noWa): ?Pesanan
    {
        // Privasi publik: tanpa alamat_lengkap dan tanpa seluruh kolom HPP
        return Pesanan::tanpaHpp()
            ->where('kode_pesanan', $kode)
            ->whereHas('pelanggan', fn ($q) => $q->where('no_wa', $noWa))
            ->with([
                'pelanggan:id_pelanggan,nama_pelanggan,no_wa',
                'detailPesanan' => fn ($q) => $q->tanpaHpp()->with('menu:id_menu,nama_menu'),
                'pembayaran' => fn ($q) => $q->select([
                    'id_pembayaran',
                    'id_pesanan',
                    'metode_bayar',
                    'nominal_bayar',
                    'tanggal_bayar',
                    'status_verifikasi',
                ])->orderByDesc('tanggal_bayar'),
                'logStatusPesanan' => fn ($q) => $q->select([
                    'id_log',
                    'id_pesanan',
                    'status_sebelumnya',
                    'status_baru',
                    'waktu_ubah',
                    'keterangan',
                ])->orderBy('waktu_ubah'),
            ])
            ->first();
    }

    private function savePrivateBukti(UploadedFile $file): string
    {
        $mimeType = (string) $file->getMimeType();
        $extension = self::BUKTI_MIME_EXTENSION_MAP[$mimeType] ?? 'jpg';
        $filename = 'bukti-' . Str::uuid()->toString() . '.' . $extension;

        $destinationDir = storage_path('app/private/bukti_transfer');
        if (! File::isDirectory($destinationDir)) {
            File::makeDirectory($destinationDir, 0755, true);
        }

        $file->move($destinationDir, $filename);

        return $filename;
    }
}