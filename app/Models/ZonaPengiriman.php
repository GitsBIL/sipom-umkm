<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ZonaPengiriman extends Model
{
    public const KATEGORI_DEKAT = 'Dekat';
    public const KATEGORI_SEDANG = 'Sedang';
    public const KATEGORI_JAUH = 'Jauh';

    public const KATEGORI_LIST = [
        self::KATEGORI_DEKAT,
        self::KATEGORI_SEDANG,
        self::KATEGORI_JAUH,
    ];

    public const KATEGORI_TO_RUTE = [
        self::KATEGORI_DEKAT => 'Jarak Dekat',
        self::KATEGORI_SEDANG => 'Jarak Menengah',
        self::KATEGORI_JAUH => 'Jarak Jauh',
    ];

    public const RUTE_TO_KATEGORI = [
        'Jarak Dekat' => self::KATEGORI_DEKAT,
        'Jarak Menengah' => self::KATEGORI_SEDANG,
        'Jarak Jauh' => self::KATEGORI_JAUH,
    ];

    protected $table = 'zona_pengiriman';

    protected $primaryKey = 'id_zona';

    public $timestamps = false;

    protected $fillable = [
        'nama_zona',
        'kategori_jarak',
        'keterangan_area',
        'tarif_ongkir',
        'urutan',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'tarif_ongkir' => 'decimal:2',
            'urutan' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function toRutePengiriman(): string
    {
        return self::KATEGORI_TO_RUTE[$this->kategori_jarak] ?? 'Jarak Menengah';
    }

    public function getTarifFormattedAttribute(): string
    {
        return 'Rp ' . number_format((float) $this->tarif_ongkir, 0, ',', '.');
    }

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class, 'id_zona', 'id_zona');
    }
}