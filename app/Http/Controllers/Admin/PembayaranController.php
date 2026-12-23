<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PembayaranController extends Controller
{
    private const BUKTI_MIME_EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ];

    public function index(Request $request): View
    {
        // Default saat dibuka langsung menampilkan yang Menunggu Verifikasi saja
        $status = (string) $request->query('status', Pembayaran::STATUS_MENUNGGU_VERIFIKASI);
        $search = trim((string) $request->query('q', ''));

        $allowedStatus = array_merge(['all'], Pembayaran::STATUS_VERIFIKASI_OPTIONS);
        if (! in_array($status, $allowedStatus, true)) {
            $status = Pembayaran::STATUS_MENUNGGU_VERIFIKASI;
        }

        $query = Pembayaran::query()
            ->with([
                'pesanan' => fn ($q) => $q->tanpaHpp()->with('pelanggan:id_pelanggan,nama_pelanggan,no_wa'),
                'verifikator:id_user,nama',
            ]);

        if ($status !== 'all') {
            $query->where('status_verifikasi', $status);
        }

        if ($search !== '') {
            $query->whereHas('pesanan', function ($q) use ($search) {
                $q->where('kode_pesanan', 'like', '%' . $search . '%')
                    ->orWhereHas('pelanggan', function ($pq) use ($search) {
                        $pq->where('nama_pelanggan', 'like', '%' . $search . '%')
                            ->orWhere('no_wa', 'like', '%' . $search . '%');
                    });
            });
        }

        $pembayaranList = $query
            ->orderByRaw("CASE WHEN status_verifikasi = 'Menunggu Verifikasi' THEN 0 ELSE 1 END")
            ->orderByDesc('tanggal_bayar')
            ->paginate(12)
            ->withQueryString();

        $pesananBelumBayar = Pesanan::tanpaHpp()
            ->where('status_bayar', Pesanan::BAYAR_BELUM)
            ->where('status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->with('pelanggan:id_pelanggan,nama_pelanggan,no_wa')
            ->orderByDesc('tanggal_pesan')
            ->limit(30)
            ->get();

        $countMenunggu = Pembayaran::where('status_verifikasi', Pembayaran::STATUS_MENUNGGU_VERIFIKASI)->count();
        $countLunas = Pembayaran::where('status_verifikasi', Pembayaran::STATUS_LUNAS)->count();
        $countDitolak = Pembayaran::where('status_verifikasi', Pembayaran::STATUS_DITOLAK)->count();

        return view('admin.pembayaran.index', [
            'pembayaranList' => $pembayaranList,
            'pesananBelumBayar' => $pesananBelumBayar,
            'status' => $status,
            'search' => $search,
            'countMenunggu' => $countMenunggu,
            'countLunas' => $countLunas,
            'countDitolak' => $countDitolak,
            'metodeOptions' => Pembayaran::METODE_BAYAR_OPTIONS,
        ]);
    }

    public function verify(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $validated = $request->validate([
            'aksi' => ['required', 'in:lunas,tolak'],
            'alasan_tolak' => ['nullable', 'string', 'max:255'],
        ], [
            'aksi.required' => 'Tindakan verifikasi wajib dipilih.',
            'aksi.in' => 'Tindakan verifikasi tidak valid.',
        ]);

        if ($pembayaran->status_verifikasi !== Pembayaran::STATUS_MENUNGGU_VERIFIKASI) {
            return redirect()->route('admin.pembayaran.index')
                ->with('warning', 'Pembayaran ini sudah diperiksa sebelumnya.');
        }

        $adminId = (int) $request->user()->id_user;
        $aksi = $validated['aksi'];
        $alasanTolak = isset($validated['alasan_tolak']) ? trim((string) $validated['alasan_tolak']) : '';

        $resultMessage = DB::transaction(function () use ($pembayaran, $adminId, $aksi, $alasanTolak): array {
            $lockedPembayaran = Pembayaran::where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedPesanan = Pesanan::where('id_pesanan', $lockedPembayaran->id_pesanan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPesanan->isDibatalkan()) {
                return [
                    'type' => 'error',
                    'text' => 'Pesanan ' . $lockedPesanan->kode_pesanan . ' berstatus Dibatalkan sehingga tidak dapat ditandai Lunas.',
                ];
            }

            if ($aksi === 'lunas') {
                $lockedPembayaran->status_verifikasi = Pembayaran::STATUS_LUNAS;
                $lockedPembayaran->verified_by = $adminId;
                $lockedPembayaran->save();

                $lockedPesanan->status_bayar = Pesanan::BAYAR_LUNAS;
                $lockedPesanan->save();

                return [
                    'type' => 'success',
                    'text' => 'Pembayaran untuk pesanan ' . $lockedPesanan->kode_pesanan . ' berhasil diterima (Lunas).',
                ];
            }

            $lockedPembayaran->status_verifikasi = Pembayaran::STATUS_DITOLAK;
            $lockedPembayaran->verified_by = $adminId;
            $lockedPembayaran->save();

            $hasOtherLunas = Pembayaran::where('id_pesanan', $lockedPesanan->id_pesanan)
                ->where('status_verifikasi', Pembayaran::STATUS_LUNAS)
                ->exists();

            if (! $hasOtherLunas) {
                $lockedPesanan->status_bayar = Pesanan::BAYAR_BELUM;
                $lockedPesanan->save();
            }

            $catatanAlasan = $alasanTolak !== '' ? ' Alasan: ' . $alasanTolak . '.' : '';

            return [
                'type' => 'warning',
                'text' => 'Bukti pembayaran untuk pesanan ' . $lockedPesanan->kode_pesanan . ' ditolak.' . $catatanAlasan
                    . ' Status bayar kembali ke Belum Bayar agar pelanggan bisa mengirim ulang.',
            ];
        });

        return redirect()->route('admin.pembayaran.index')
            ->with($resultMessage['type'], $resultMessage['text']);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $isTunai = $request->input('metode_bayar') === Pembayaran::METODE_TUNAI;

        $validated = $request->validate([
            'id_pesanan' => ['required', 'integer', 'exists:pesanan,id_pesanan'],
            'metode_bayar' => ['required', Rule::in(Pembayaran::METODE_BAYAR_OPTIONS)],
            'nominal_bayar' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'bukti_transfer' => [
                $isTunai ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:2048',
            ],
        ], [
            'id_pesanan.required' => 'Pesanan wajib dipilih.',
            'id_pesanan.exists' => 'Pesanan tidak ditemukan.',
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            'metode_bayar.in' => 'Metode pembayaran tidak valid.',
            'nominal_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pembayaran harus berupa angka.',
            'nominal_bayar.gt' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
            'bukti_transfer.required' => 'Foto bukti transfer wajib diunggah untuk metode non-Tunai.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau PDF.',
            'bukti_transfer.mimetypes' => 'Tipe konten file bukti transfer tidak diizinkan.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 2 MB.',
        ]);

        $buktiFilename = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiFilename = $this->savePrivateBukti($request->file('bukti_transfer'));
        }

        $adminId = (int) $request->user()->id_user;

        $result = DB::transaction(function () use ($validated, $buktiFilename, $adminId): array {
            $pesanan = Pesanan::where('id_pesanan', (int) $validated['id_pesanan'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($pesanan->isDibatalkan()) {
                return ['type' => 'error', 'text' => 'Pesanan yang sudah Dibatalkan tidak dapat dicatat pembayarannya.'];
            }

            if ($pesanan->status_bayar === Pesanan::BAYAR_LUNAS) {
                return ['type' => 'info', 'text' => 'Pesanan ' . $pesanan->kode_pesanan . ' sudah berstatus Lunas.'];
            }

            Pembayaran::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'verified_by' => $adminId,
                'metode_bayar' => $validated['metode_bayar'],
                'nominal_bayar' => bcadd((string) $validated['nominal_bayar'], '0', 2),
                'bukti_transfer' => $buktiFilename,
                'tanggal_bayar' => Carbon::now('Asia/Jakarta'),
                'status_verifikasi' => Pembayaran::STATUS_LUNAS,
            ]);

            $pesanan->status_bayar = Pesanan::BAYAR_LUNAS;
            $pesanan->save();

            return [
                'type' => 'success',
                'text' => 'Pembayaran langsung untuk pesanan ' . $pesanan->kode_pesanan . ' berhasil dicatat dan ditandai Lunas.',
            ];
        });

        return redirect()->route('admin.pembayaran.index', ['status' => Pembayaran::STATUS_LUNAS])
            ->with($result['type'], $result['text']);
    }

    public function showBukti(Pembayaran $pembayaran): BinaryFileResponse
    {
        if ($pembayaran->bukti_transfer === null || trim($pembayaran->bukti_transfer) === '') {
            abort(404, 'Bukti transfer tidak tersedia untuk pembayaran ini.');
        }

        $safeFilename = basename($pembayaran->bukti_transfer);
        $fullPath = storage_path('app/private/bukti_transfer/' . $safeFilename);

        if (! File::isFile($fullPath)) {
            abort(404, 'File bukti transfer tidak ditemukan di server.');
        }

        return response()->file($fullPath, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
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