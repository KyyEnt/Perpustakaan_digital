<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberRegistration extends Model
{
    protected $table = 'member_registrations';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'jenis_kelamin',
        'alamat',
        'no_telp',
    ];

    protected $hidden = [
        'password',
    ];
}