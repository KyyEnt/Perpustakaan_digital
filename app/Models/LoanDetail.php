<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LoanDetail extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'detail_peminjaman';

    protected $fillable = [
        'id_peminjaman',
        'id_eksemplar',
        'status',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'id_peminjaman');
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'id_eksemplar');
    }

    public function returnDetail(): HasOne
    {
        return $this->hasOne(ReturnDetail::class, 'id_detail_peminjaman');
    }
}