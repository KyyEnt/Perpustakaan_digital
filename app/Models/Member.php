<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    public const UPDATED_AT = null;

    protected $table = 'members';

    protected $fillable = [
        'user_id',
        'no_kartu_member',
        'limit_pinjam_buku',
        'jenis_kelamin',
        'alamat',
        'no_telp',
        'deleted_at',
    ];

    protected function casts(): array
    {
        return [
            'limit_pinjam_buku' => 'integer',
            'created_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'id_member');
    }
}