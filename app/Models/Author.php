<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Author extends Model
{
    use HasFactory, SoftDeletes;

    public const UPDATED_AT = null;

    protected $table = 'authors';

    protected $fillable = [
        'nama_penulis',
        'email',
    ];

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'buku_penulis', 'id_penulis', 'id_buku');
    }
}