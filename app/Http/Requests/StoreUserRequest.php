<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'name'             => ['required', 'string', 'max:150'],
            'nip'              => ['nullable', 'string', 'max:20', 'unique:users,nip'],
            'email'            => [
                'required', 'email', 'max:150', 'unique:users,email',
                'regex:/^[^\s@]+@(bps\.go\.id|gmail\.com)$/i',
            ],
            'jabatan'          => ['nullable', 'string', 'max:100'],
            'role'             => ['required', 'in:administrator,viewer,operator'],
            'satuan_kerja_id'  => ['nullable', 'exists:satuan_kerjas,id'],
            'wilayah_id'       => ['nullable', 'exists:wilayahs,id'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.regex' => 'Email hanya boleh menggunakan domain @bps.go.id atau @gmail.com.',
        ];
    }
}
