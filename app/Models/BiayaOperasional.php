<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiayaOperasional extends Model
{
    public const KATEGORI_OPTIONS = [
        'Belanja Pasar',
        'Gas',
        'Kemasan',
        'Transport',
        'Lainnya',
    ];

    protected $table = 'biaya_operasional';

    protected $primaryKey = 'id_biaya';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'tanggal_biaya',
        'kategori_biaya',
        'deskripsi_biaya',
        'nominal_biaya',
    ];

    protected function casts(): array
    {
        return [
            'id_user' => 'integer',
            'tanggal_biaya' => 'date',
            'nominal_biaya' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}