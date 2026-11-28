<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Category extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $table = 'categories';

    protected $fillable = [
        'nama_kategori',
    ];

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'buku_kategori', 'id_kategori', 'id_buku');
    }
}