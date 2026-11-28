<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique(User::class, 'email')->ignore($this->user()->id),
            ],
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'no_telp' => ['nullable', 'string', 'max:13'],
            'alamat' => ['nullable', 'string'],
        ];
    }
}