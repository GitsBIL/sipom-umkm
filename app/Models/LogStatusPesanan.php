<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogStatusPesanan extends Model
{
    protected $table = 'log_status_pesanan';

    protected $primaryKey = 'id_log';

    public $timestamps = false;

    protected $fillable = [
        'id_pesanan',
        'changed_by',
        'status_sebelumnya',
        'status_baru',
        'waktu_ubah',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'id_pesanan' => 'integer',
            'changed_by' => 'integer',
            'waktu_ubah' => 'datetime',
        ];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan', 'id_pesanan');
    }

    public function pengubah(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by', 'id_user');
    }
}