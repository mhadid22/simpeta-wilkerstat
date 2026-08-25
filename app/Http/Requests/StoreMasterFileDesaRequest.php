<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMasterFileDesaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        $mfdId = $this->route('mfd')?->id;

        return [
            'wilayah_id' => ['required', 'exists:wilayahs,id'],
            'kode_desa'  => [
                'required', 'string', 'max:20',
                Rule::unique('master_file_desas', 'kode_desa')
                    ->where('tahun', $this->tahun)
                    ->where('semester', $this->semester)
                    ->ignore($mfdId),
            ],
            'nama_desa'  => ['required', 'string', 'max:150'],
            'jumlah_sls' => ['required', 'integer', 'min:0'],
            'jumlah_kk'  => ['required', 'integer', 'min:0'],
            'tahun'      => ['required', 'digits:4'],
            'semester'   => ['required', 'in:1,2'],
        ];
    }
}
