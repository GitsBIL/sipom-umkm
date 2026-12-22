<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPesanan extends Model
{
    protected $table = 'detail_pesanan';

    protected $primaryKey = 'id_detail';

    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'id_menu',
        'qty',
        'harga_satuan',
        'hpp_satuan',
        'subtotal_harga',
        'subtotal_hpp',
        'catatan_item',
    ];

    protected function casts(): array
    {
        return [
            'id_pesanan' => 'integer',
            'id_menu' => 'integer',
            'qty' => 'integer',
            'harga_satuan' => 'decimal:2',
            'hpp_satuan' => 'decimal:2',
            'subtotal_harga' => 'decimal:2',
            'subtotal_hpp' => 'decimal:2',
        ];
    }

    public function scopeTanpaHpp(Builder $query): Builder
    {
        return $query->select([
            'id_detail',
            'id_pesanan',
            'id_menu',
            'qty',
            'harga_satuan',
            'subtotal_harga',
            'catatan_item',
        ]);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu', 'id_menu');
    }
}