<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookCopy extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'eksemplar_buku';

    protected $fillable = [
        'id_buku',
        'id_rak',
        'kode_barcode',
        'kondisi',
        'status',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'id_buku');
    }

    public function rack(): BelongsTo
    {
        return $this->belongsTo(Rack::class, 'id_rak');
    }
}