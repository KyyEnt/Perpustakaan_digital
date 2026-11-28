<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'books';

    protected $fillable = [
        'judul',
        'isbn',
        'tahun_terbit',
        'sinopsis',
        'cover_image',
        'publisher_id',
        'edisi',
        'jumlah_halaman',
        'bahasa',
        'stok_tersedia',
        'total_stok',
    ];

    protected function casts(): array
    {
        return [
            'tahun_terbit' => 'integer',
            'jumlah_halaman' => 'integer',
            'stok_tersedia' => 'integer',
            'total_stok' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class, 'publisher_id');
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'buku_penulis', 'id_buku', 'id_penulis');
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'buku_kategori', 'id_buku', 'id_kategori');
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class, 'id_buku');
    }

    public function ebook(): HasOne
    {
        return $this->hasOne(Ebook::class, 'id_buku');
    }
}