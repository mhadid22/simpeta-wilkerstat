<?php

namespace App\Http\Requests;

use App\Models\MasterSubSls;
use Illuminate\Foundation\Http\FormRequest;

/** Hanya tujuh kolom jumlah yang boleh diubah; kolom lain di permintaan diabaikan. */
class UpdateSubSlsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return array_fill_keys(MasterSubSls::JUMLAH, ['required', 'integer', 'min:0', 'max:'.MasterSubSls::MAKS_JUMLAH]);
    }

    public function messages(): array
    {
        return [
            'required' => 'Wajib diisi.',
            'integer' => 'Harus bilangan bulat.',
            'min' => 'Tidak boleh kurang dari 0.',
            'max' => 'Maksimal '.number_format(MasterSubSls::MAKS_JUMLAH, 0, ',', '.').'.',
        ];
    }
}
