<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Menu extends Model
{
    protected $table = 'menu';

    protected $primaryKey = 'id_menu';

    public $timestamps = false;

    protected $fillable = [
        'nama_menu',
        'deskripsi',
        'harga_jual',
        'modal_hpp',
        'kuota_harian',
        'status_aktif',
        'gambar',
    ];

    protected function casts(): array
    {
        return [
            'harga_jual' => 'decimal:2',
            'modal_hpp' => 'decimal:2',
            'kuota_harian' => 'integer',
            'status_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function scopeTanpaHpp(Builder $query): Builder
    {
        return $query->select([
            'id_menu',
            'nama_menu',
            'deskripsi',
            'harga_jual',
            'kuota_harian',
            'status_aktif',
            'gambar',
        ]);
    }

    /**
     * Menghitung jumlah terpesan per id_menu pada tanggal_po tertentu (kecuali Dibatalkan).
     * Satu query agregasi tanpa N+1.
     *
     * @return array<int, int>
     */
    public static function terpesanPerTanggal(string $tanggalPo): array
    {
        return DetailPesanan::query()
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'detail_pesanan.id_pesanan')
            ->whereDate('pesanan.tanggal_po', $tanggalPo)
            ->where('pesanan.status_pesanan', '!=', Pesanan::STATUS_DIBATALKAN)
            ->groupBy('detail_pesanan.id_menu')
            ->select('detail_pesanan.id_menu', DB::raw('SUM(detail_pesanan.qty) AS total_qty'))
            ->pluck('total_qty', 'id_menu')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'id_menu', 'id_menu');
    }
}