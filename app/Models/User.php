<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    public $timestamps = false;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'role_id',
        'status',
        'last_login',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class, 'user_id')->whereNull('deleted_at');
    }

    public function hasRole(string $roleName): bool
    {
        $currentRole = $this->relationLoaded('role')
            ? $this->role?->role
            : $this->role()->value('role');

        return strtolower((string) $currentRole) === strtolower($roleName);
    }
}