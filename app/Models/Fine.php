<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    use HasFactory;

    protected $table = 'denda';

    protected $fillable = [
        'id_detail_pengembalian',
        'jenis_denda',
        'jumlah_denda',
        'jumlah_dibayar',
        'status_pembayaran',
        'tgl_pembayaran',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_denda' => 'integer',
            'jumlah_dibayar' => 'decimal:2',
            'tgl_pembayaran' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function returnDetail(): BelongsTo
    {
        return $this->belongsTo(ReturnDetail::class, 'id_detail_pengembalian');
    }
}