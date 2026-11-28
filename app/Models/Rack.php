<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rack extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'rak_buku';

    protected $fillable = [
        'kode_rak',
        'nama_rak',
        'deskripsi_lokasi',
    ];

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'id_rak');
    }
}