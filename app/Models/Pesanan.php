<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Pesanan extends Model
{
    public const STATUS_MENUNGGU_KONFIRMASI = 'Menunggu Konfirmasi';
    public const STATUS_DIKONFIRMASI = 'Dikonfirmasi';
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_DIBATALKAN = 'Dibatalkan';

    public const STATUS_PESANAN_OPTIONS = [
        self::STATUS_MENUNGGU_KONFIRMASI,
        self::STATUS_DIKONFIRMASI,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
        self::STATUS_DIBATALKAN,
    ];

    public const STATUS_DAPUR_DEFAULT = [
        self::STATUS_DIKONFIRMASI,
        self::STATUS_DIPROSES,
    ];

    public const BAYAR_BELUM = 'Belum Bayar';
    public const BAYAR_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';
    public const BAYAR_LUNAS = 'Lunas';

    public const STATUS_BAYAR_OPTIONS = [
        self::BAYAR_BELUM,
        self::BAYAR_MENUNGGU_VERIFIKASI,
        self::BAYAR_LUNAS,
    ];

    public const RUTE_LIST = [
        'Ambil Sendiri',
        'Jarak Dekat',
        'Jarak Menengah',
        'Jarak Jauh',
    ];

    public const RUTE_OPTIONS = self::RUTE_LIST;

    public const RUTE_LABELS = [
        'Ambil Sendiri' => 'Ambil Sendiri (0 km)',
        'Jarak Dekat' => 'Jarak Dekat (<= 3 km)',
        'Jarak Menengah' => 'Jarak Menengah (3-6 km)',
        'Jarak Jauh' => 'Jarak Jauh (6-10 km)',
    ];

    public const TARIF_ONGKIR = [
        'Ambil Sendiri' => '0.00',
        'Jarak Dekat' => '5000.00',
        'Jarak Menengah' => '10000.00',
        'Jarak Jauh' => '15000.00',
    ];

    public const MIN_PORSI_GRATIS_ONGKIR = 5;
    public const MIN_SUBTOTAL_GRATIS_ONGKIR = '100000.00';

    protected $table = 'pesanan';

    protected $primaryKey = 'id_pesanan';

    public $timestamps = false;

    protected $fillable = [
        'id_pelanggan',
        'id_user',
        'kode_pesanan',
        'tanggal_pesan',
        'tanggal_po',
        'rute_pengiriman',
        'id_zona',
        'nama_zona_snapshot',
        'catatan_order',
        'biaya_pengiriman',
        'total_harga',
        'total_hpp',
        'status_pesanan',
        'status_bayar',
    ];

    protected function casts(): array
    {
        return [
            'id_pelanggan' => 'integer',
            'id_user' => 'integer',
            'id_zona' => 'integer',
            'tanggal_pesan' => 'datetime',
            'tanggal_po' => 'date',
            'biaya_pengiriman' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'total_hpp' => 'decimal:2',
        ];
    }

    /**
     * Memasukkan id_zona, nama_zona_snapshot, dan biaya_pengiriman untuk operasional Admin/Publik,
     * namun tetap mengecualikan total_hpp dan seluruh kolom HPP lainnya.
     */
    public function scopeTanpaHpp(Builder $query): Builder
    {
        return $query->select([
            'id_pesanan',
            'id_pelanggan',
            'id_user',
            'kode_pesanan',
            'tanggal_pesan',
            'tanggal_po',
            'rute_pengiriman',
            'id_zona',
            'nama_zona_snapshot',
            'catatan_order',
            'biaya_pengiriman',
            'total_harga',
            'status_pesanan',
            'status_bayar',
        ]);
    }

    /**
     * Menghitung ongkir dari Master Zona Pengiriman Owner + aturan Gratis Ongkir (bcmath):
     * - Ambil Sendiri ($zona === null): Rp 0
     * - Gratis Ongkir jika totalPorsi >= 5 ATAU subtotalMenu >= Rp 100.000,00
     * - Selain itu: $zona->tarif_ongkir
     */
    public static function hitungOngkirZona(?ZonaPengiriman $zona, int $totalPorsi, string $subtotalMenu): string
    {
        if ($zona === null) {
            return '0.00';
        }

        $normalizedSubtotal = bcadd($subtotalMenu, '0', 2);

        if (
            $totalPorsi >= self::MIN_PORSI_GRATIS_ONGKIR
            || bccomp($normalizedSubtotal, self::MIN_SUBTOTAL_GRATIS_ONGKIR, 2) >= 0
        ) {
            return '0.00';
        }

        return bcadd((string) $zona->tarif_ongkir, '0', 2);
    }

    /**
     * Fallback kalkulasi ongkir berbasis tier jarak (kompatibilitas pengujian & data lama).
     */
    public static function hitungOngkir(string $rutePengiriman, int $totalPorsi, string $subtotalMenu): string
    {
        if ($rutePengiriman === 'Ambil Sendiri') {
            return '0.00';
        }

        $normalizedSubtotal = bcadd($subtotalMenu, '0', 2);

        if (
            $totalPorsi >= self::MIN_PORSI_GRATIS_ONGKIR
            || bccomp($normalizedSubtotal, self::MIN_SUBTOTAL_GRATIS_ONGKIR, 2) >= 0
        ) {
            return '0.00';
        }

        return self::TARIF_ONGKIR[$rutePengiriman] ?? '0.00';
    }

    /**
     * Opsi dropdown jarak lengkap dengan tarif default (kompatibilitas view eksisting).
     *
     * @return array<string, string>
     */
    public static function ruteLabelOptions(): array
    {
        $options = [];

        foreach (self::RUTE_LIST as $rute) {
            $label = self::RUTE_LABELS[$rute] ?? $rute;
            $tarif = (float) (self::TARIF_ONGKIR[$rute] ?? '0.00');
            $options[$rute] = $label . ' — Rp ' . number_format($tarif, 0, ',', '.');
        }

        return $options;
    }

    public function getRuteLabelAttribute(): string
    {
        return self::RUTE_LABELS[$this->rute_pengiriman] ?? (string) $this->rute_pengiriman;
    }

    public function getCaraTerimaLabelAttribute(): string
    {
        if ($this->rute_pengiriman === 'Ambil Sendiri') {
            return 'Ambil di Tempat';
        }

        $namaArea = trim((string) ($this->nama_zona_snapshot ?? ''));
        $kategoriJarak = match ($this->rute_pengiriman) {
            'Jarak Dekat' => 'Dekat',
            'Jarak Menengah' => 'Sedang',
            'Jarak Jauh' => 'Jauh',
            default => (string) $this->rute_pengiriman,
        };

        if ($namaArea !== '') {
            return $namaArea . ' (' . $kategoriJarak . ')';
        }

        return $this->rute_pengiriman . ' (' . $kategoriJarak . ')';
    }

    public function getSubtotalMenuAttribute(): string
    {
        $totalHarga = bcadd((string) ($this->total_harga ?? '0'), '0', 2);
        $ongkir = bcadd((string) ($this->biaya_pengiriman ?? '0'), '0', 2);

        return bcsub($totalHarga, $ongkir, 2);
    }

    public function isGratisOngkir(): bool
    {
        if ($this->rute_pengiriman === 'Ambil Sendiri') {
            return false;
        }

        $ongkir = bcadd((string) ($this->biaya_pengiriman ?? '0'), '0', 2);

        return bccomp($ongkir, '0.00', 2) === 0;
    }

    public function isDibatalkan(): bool
    {
        return $this->status_pesanan === self::STATUS_DIBATALKAN;
    }

    public static function normalizeNoWa(string $noWa): string
    {
        $digits = preg_replace('/[^0-9]/', '', $noWa) ?? '';

        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }

        return $digits;
    }

    public static function generateKodePesanan(string $tanggalPo): string
    {
        $dateSegment = Carbon::parse($tanggalPo, 'Asia/Jakarta')->format('Ymd');
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 4; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }

            $kode = "PO-{$dateSegment}-{$suffix}";
            if (! self::where('kode_pesanan', $kode)->exists()) {
                return $kode;
            }
        }

        return "PO-{$dateSegment}-" . strtoupper(bin2hex(random_bytes(3)));
    }

    /**
     * Membuat pesanan secara transaksional dengan:
     * - DB::transaction() + lockForUpdate() pada baris menu terurut (anti race-condition kuota)
     * - Snapshot harga_satuan & hpp_satuan memakai bcmath
     * - Resolusi area pengiriman dari Master ZonaPengiriman di server (anti manipulasi tarif)
     * - Fallback aman jika request lama masih hanya mengirim rute_pengiriman tanpa id_zona
     * - Pencatatan log awal ke log_status_pesanan
     *
     * @param  array<string, mixed>  $data
     */
    public static function buatPesananTransaksional(array $data, ?int $adminUserId = null): self
    {
        return DB::transaction(function () use ($data, $adminUserId): self {
            $now = Carbon::now('Asia/Jakarta');
            $tanggalPo = (string) $data['tanggal_po'];
            $items = array_values($data['items']);

            // 1. Resolusi cara terima & zona pengiriman di sisi server
            $caraTerima = isset($data['cara_terima']) && trim((string) $data['cara_terima']) !== ''
                ? strtolower(trim((string) $data['cara_terima']))
                : null;
            $rawIdZona = $data['id_zona'] ?? null;
            $rawRute = isset($data['rute_pengiriman']) && trim((string) $data['rute_pengiriman']) !== ''
                ? trim((string) $data['rute_pengiriman'])
                : null;

            $zona = null;
            $idZona = null;
            $namaZonaSnapshot = 'Ambil di Tempat';
            $rutePengiriman = 'Ambil Sendiri';

            $isAmbilSendiri = $caraTerima === 'ambil'
                || ($caraTerima === null && ($rawIdZona === null || $rawIdZona === '') && $rawRute === 'Ambil Sendiri');

            if (! $isAmbilSendiri) {
                if ($rawIdZona !== null && $rawIdZona !== '') {
                    $zona = ZonaPengiriman::aktif()
                        ->where('id_zona', (int) $rawIdZona)
                        ->first();

                    if (! $zona) {
                        throw ValidationException::withMessages([
                            'id_zona' => 'Area pengiriman yang dipilih tidak ditemukan atau sudah dinonaktifkan.',
                        ]);
                    }

                    $idZona = $zona->id_zona;
                    $namaZonaSnapshot = $zona->nama_zona;
                    $rutePengiriman = $zona->toRutePengiriman();
                } elseif ($rawRute !== null && isset(ZonaPengiriman::RUTE_TO_KATEGORI[$rawRute])) {
                    // Fallback kompatibilitas untuk request lama tanpa id_zona
                    $kategori = ZonaPengiriman::RUTE_TO_KATEGORI[$rawRute];
                    $zona = ZonaPengiriman::aktif()
                        ->where('kategori_jarak', $kategori)
                        ->orderBy('urutan')
                        ->orderBy('id_zona')
                        ->first();

                    if ($zona) {
                        $idZona = $zona->id_zona;
                        $namaZonaSnapshot = $zona->nama_zona;
                        $rutePengiriman = $zona->toRutePengiriman();
                    } else {
                        $idZona = null;
                        $namaZonaSnapshot = $rawRute;
                        $rutePengiriman = $rawRute;
                    }
                } else {
                    throw ValidationException::withMessages([
                        'id_zona' => 'Area pengiriman wajib dipilih untuk pesanan yang diantar.',
                    ]);
                }
            }

            // 2. Kunci baris menu secara terurut untuk mencegah race condition kuota & deadlock
            $menuIds = array_values(array_unique(array_map(
                fn (array $item) => (int) $item['id_menu'],
                $items
            )));
            sort($menuIds);

            $lockedMenus = Menu::whereIn('id_menu', $menuIds)
                ->orderBy('id_menu')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_menu');

            $subtotalMenu = '0.00';
            $totalHpp = '0.00';
            $totalPorsi = 0;
            $detailPayloads = [];
            $quotaErrors = [];

            foreach ($items as $item) {
                $menuId = (int) $item['id_menu'];
                $qty = (int) $item['qty'];
                $menu = $lockedMenus->get($menuId);

                if (! $menu || ! $menu->status_aktif) {
                    $quotaErrors[] = 'Salah satu menu yang dipilih sudah tidak aktif atau tidak tersedia.';
                    continue;
                }

                $terpesan = (int) DetailPesanan::query()
                    ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
                    ->where('detail_pesanan.id_menu', $menuId)
                    ->whereDate('pesanan.tanggal_po', $tanggalPo)
                    ->where('pesanan.status_pesanan', '!=', self::STATUS_DIBATALKAN)
                    ->sum('detail_pesanan.qty');

                $sisaKuota = max(0, $menu->kuota_harian - $terpesan);

                if ($qty > $sisaKuota) {
                    $tanggalLabel = Carbon::parse($tanggalPo, 'Asia/Jakarta')->format('d/m/Y');
                    $quotaErrors[] = "Kuota menu \"{$menu->nama_menu}\" untuk tanggal PO {$tanggalLabel} tidak mencukupi (tersisa {$sisaKuota} porsi, diminta {$qty} porsi).";
                    continue;
                }

                $hargaSatuan = bcadd((string) $menu->harga_jual, '0', 2);
                $hppSatuan = bcadd((string) $menu->modal_hpp, '0', 2);
                $subtotalHarga = bcmul($hargaSatuan, (string) $qty, 2);
                $subtotalHpp = bcmul($hppSatuan, (string) $qty, 2);

                $subtotalMenu = bcadd($subtotalMenu, $subtotalHarga, 2);
                $totalHpp = bcadd($totalHpp, $subtotalHpp, 2);
                $totalPorsi += $qty;

                $catatanItem = isset($item['catatan_item']) && trim((string) $item['catatan_item']) !== ''
                    ? trim((string) $item['catatan_item'])
                    : null;

                $detailPayloads[] = [
                    'id_menu' => $menuId,
                    'qty' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'hpp_satuan' => $hppSatuan,
                    'subtotal_harga' => $subtotalHarga,
                    'subtotal_hpp' => $subtotalHpp,
                    'catatan_item' => $catatanItem,
                ];
            }

            if ($quotaErrors !== []) {
                throw ValidationException::withMessages([
                    'items' => $quotaErrors,
                ]);
            }

            // 3. Hitung ongkir resmi di server (anti manipulasi klien)
            if ($rutePengiriman === 'Ambil Sendiri') {
                $biayaPengiriman = '0.00';
            } elseif ($zona !== null) {
                $biayaPengiriman = self::hitungOngkirZona($zona, $totalPorsi, $subtotalMenu);
            } else {
                $biayaPengiriman = self::hitungOngkir($rutePengiriman, $totalPorsi, $subtotalMenu);
            }

            $totalHarga = bcadd($subtotalMenu, $biayaPengiriman, 2);

            $alamatLengkap = trim((string) ($data['alamat_lengkap'] ?? ''));
            if ($alamatLengkap === '' && $rutePengiriman === 'Ambil Sendiri') {
                $alamatLengkap = 'Ambil di tempat';
            }

            // 4. Buat baris pelanggan baru (tidak menimpa data pelanggan lama)
            $pelanggan = Pelanggan::create([
                'nama_pelanggan' => trim((string) $data['nama_pelanggan']),
                'no_wa' => self::normalizeNoWa((string) $data['no_wa']),
                'alamat_lengkap' => $alamatLengkap,
                'rute_default' => $rutePengiriman,
            ]);

            $pesanan = self::create([
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'id_user' => $adminUserId,
                'kode_pesanan' => self::generateKodePesanan($tanggalPo),
                'tanggal_pesan' => $now,
                'tanggal_po' => $tanggalPo,
                'rute_pengiriman' => $rutePengiriman,
                'id_zona' => $idZona,
                'nama_zona_snapshot' => $namaZonaSnapshot,
                'catatan_order' => isset($data['catatan_order']) && trim((string) $data['catatan_order']) !== ''
                    ? trim((string) $data['catatan_order'])
                    : null,
                'biaya_pengiriman' => $biayaPengiriman,
                'total_harga' => $totalHarga,
                'total_hpp' => $totalHpp,
                'status_pesanan' => self::STATUS_MENUNGGU_KONFIRMASI,
                'status_bayar' => self::BAYAR_BELUM,
            ]);

            foreach ($detailPayloads as $detail) {
                $detail['id_pesanan'] = $pesanan->id_pesanan;
                DetailPesanan::create($detail);
            }

            LogStatusPesanan::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'changed_by' => $adminUserId,
                'status_sebelumnya' => null,
                'status_baru' => self::STATUS_MENUNGGU_KONFIRMASI,
                'waktu_ubah' => $now,
                'keterangan' => $adminUserId !== null
                    ? 'Pesanan Pre-Order dicatat manual dari WhatsApp oleh Admin.'
                    : 'Pesanan Pre-Order dibuat melalui formulir publik.',
            ]);

            return $pesanan;
        });
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function zonaPengiriman(): BelongsTo
    {
        return $this->belongsTo(ZonaPengiriman::class, 'id_zona', 'id_zona');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pesanan', 'id_pesanan');
    }

    public function logStatusPesanan(): HasMany
    {
        return $this->hasMany(LogStatusPesanan::class, 'id_pesanan', 'id_pesanan');
    }
}