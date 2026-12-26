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
            'iddesa'     => [
                'required', 'string', 'max:15',
                Rule::unique('master_file_desas', 'iddesa')
                    ->where('tahun', $this->tahun)
                    ->where('semester', $this->semester)
                    ->ignore($mfdId),
            ],
            'kdkab'      => ['required', 'integer'],
            'nmkab'      => ['required', 'string', 'max:100'],
            'kdkec'      => ['required', 'integer'],
            'nmkec'      => ['required', 'string', 'max:100'],
            'kddesa'     => ['required', 'integer'],
            'nmdesa'     => ['required', 'string', 'max:150'],
            'klas'       => ['nullable', 'integer'],
            'jml_sls'    => ['required', 'integer', 'min:0'],
            'jml_subsls' => ['required', 'integer', 'min:0'],
            'jml_nonsls' => ['nullable', 'integer', 'min:0'],
            'jml_bs'     => ['nullable', 'integer', 'min:0'],
            'tahun'      => ['required', 'digits:4'],
            'semester'   => ['required', 'in:1,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'iddesa.unique' => 'Kode desa ini sudah ada pada tahun dan semester tersebut.',
        ];
    }
}
