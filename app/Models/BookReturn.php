<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookReturn extends Model
{
    use HasFactory;

    protected $table = 'pengembalian';

    protected $fillable = [
        'kode_pengembalian',
        'id_peminjaman',
        'id_petugas',
        'waktu_pengembalian',
    ];

    protected function casts(): array
    {
        return [
            'waktu_pengembalian' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'id_peminjaman');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReturnDetail::class, 'id_pengembalian');
    }
}