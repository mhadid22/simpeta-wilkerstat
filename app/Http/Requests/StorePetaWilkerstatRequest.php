<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePetaWilkerstatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'wilayah_id'    => ['required', 'exists:wilayahs,id'],
            'nama_kegiatan' => ['nullable', 'string', 'max:100'],
            'file_peta'     => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480'], // maks 20MB
            'tahun'         => ['required', 'digits:4', 'integer', 'min:2000', 'max:2100'],
            'semester'      => ['required', 'in:1,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'wilayah_id.required' => 'Wilayah wajib dipilih.',
            'file_peta.required'  => 'File peta wajib diunggah.',
            'file_peta.mimes'     => 'File peta harus berformat JPG, PNG, atau PDF.',
            'file_peta.max'       => 'Ukuran file peta maksimal 20MB.',
        ];
    }
}
