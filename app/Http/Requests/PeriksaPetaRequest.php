<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class PeriksaPetaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return StorePetaWilkerstatRequest::aturanPeriode() + [
            'berkas' => ['bail', 'required', 'list', 'max:'.config('atlas.unggah_peta.maks_berkas')],
            'berkas.*.nama' => ['required', 'string', 'max:255'],
            'berkas.*.ukuran' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return StorePetaWilkerstatRequest::pesanPeriode() + [
            'berkas.required' => 'Pilih berkas peta terlebih dulu.',
            'berkas.max' => 'Maksimal :max berkas sekali unggah. Kurangi berkasnya, lalu unggah sisanya di gelombang berikutnya.',
            'berkas.*.nama.max' => 'Ada nama file yang lebih dari :max karakter.',
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $maks = config('atlas.unggah_peta.maks_total_mb');

            if ($validator->errors()->isEmpty() && array_sum(array_column($this->input('berkas'), 'ukuran')) > $maks * 1024 * 1024) {
                $validator->errors()->add('berkas', "Total ukuran berkas maksimal {$maks} MB sekali unggah. Kurangi berkasnya, lalu unggah sisanya di gelombang berikutnya.");
            }
        }];
    }
}
