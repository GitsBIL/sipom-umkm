<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    public const METODE_TRANSFER_BANK = 'Transfer Bank';
    public const METODE_QRIS = 'QRIS';
    public const METODE_TUNAI = 'Tunai';

    public const METODE_BAYAR_OPTIONS = [
        self::METODE_TRANSFER_BANK,
        self::METODE_QRIS,
        self::METODE_TUNAI,
    ];

    public const STATUS_MENUNGGU_VERIFIKASI = 'Menunggu Verifikasi';
    public const STATUS_LUNAS = 'Lunas';
    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUS_VERIFIKASI_OPTIONS = [
        self::STATUS_MENUNGGU_VERIFIKASI,
        self::STATUS_LUNAS,
        self::STATUS_DITOLAK,
    ];

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'verified_by',
        'metode_bayar',
        'nominal_bayar',
        'bukti_transfer',
        'tanggal_bayar',
        'status_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'id_pesanan' => 'integer',
            'verified_by' => 'integer',
            'nominal_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    /**
     * Peta nilai ENUM metode_bayar -> label tampilan UI.
     *
     * @return array<string, string>
     */
    public static function metodeLabelOptions(): array
    {
        return [
            self::METODE_TRANSFER_BANK => 'Transfer Bank',
            self::METODE_QRIS => 'QRIS',
            self::METODE_TUNAI => 'Tunai (COD / Bayar di Tempat)',
        ];
    }

    public function getMetodeBayarLabelAttribute(): string
    {
        $labels = self::metodeLabelOptions();

        return $labels[$this->metode_bayar] ?? (string) $this->metode_bayar;
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by', 'id_user');
    }
}