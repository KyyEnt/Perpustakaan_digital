<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnDetail extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'detail_pengembalian';

    protected $fillable = [
        'id_pengembalian',
        'id_detail_peminjaman',
        'status_penyelesaian',
        'catatan_kondisi',
    ];

    public function bookReturn(): BelongsTo
    {
        return $this->belongsTo(BookReturn::class, 'id_pengembalian');
    }

    public function loanDetail(): BelongsTo
    {
        return $this->belongsTo(LoanDetail::class, 'id_detail_peminjaman');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class, 'id_detail_pengembalian');
    }
}