<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Publisher extends Model
{
    use HasFactory, SoftDeletes;

    public const UPDATED_AT = null;

    protected $table = 'publishers';

    protected $fillable = [
        'nama_penerbit',
        'alamat',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class, 'publisher_id');
    }
}