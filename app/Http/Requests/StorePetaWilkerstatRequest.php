<?php

namespace App\Http\Requests;

use App\Models\MasterSubSls;
use App\Support\UnggahPeta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePetaWilkerstatRequest extends FormRequest
{
    private ?MasterSubSls $subSls = null;

    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return self::aturanPeriode() + [
            'file_peta' => ['bail', 'required', 'file', 'mimes:'.implode(',', UnggahPeta::EKSTENSI), 'max:'.UnggahPeta::maksKb()],
        ];
    }

    public function messages(): array
    {
        return self::pesanPeriode() + [
            'file_peta.required' => 'File peta wajib diunggah.',
            'file_peta.uploaded' => 'File peta gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'file_peta.mimes' => 'File peta harus berformat JPG, PNG, atau PDF.',
            'file_peta.max' => 'Ukuran file peta maksimal '.UnggahPeta::maksTeks().'.',
        ];
    }

    /** @return array<string, list<string>> */
    public static function aturanPeriode(): array
    {
        return [
            'tahun' => ['bail', 'required', 'digits:4', 'integer', 'between:'.config('atlas.tahun_min').','.config('atlas.tahun_maks')],
            'semester' => ['bail', 'required', 'in:1,2'],
        ];
    }

    /** @return array<string, string> */
    public static function pesanPeriode(): array
    {
        return [
            'tahun.*' => 'Pilih tahun '.config('atlas.tahun_min').' sampai '.config('atlas.tahun_maks').'.',
            'semester.*' => 'Pilih semester 1 atau 2.',
        ];
    }

    /** SubSLS dari kode di nama file, hanya pada periode yang dipilih. */
    public function subSls(): MasterSubSls
    {
        return $this->subSls;
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $kode = UnggahPeta::kode($this->file('file_peta')->getClientOriginalName());

            if ($kode === null) {
                $validator->errors()->add('file_peta', UnggahPeta::pesanTanpaKode());

                return;
            }

            $this->subSls = MasterSubSls::with('masterFileDesa')->where('idsubsls', $kode)
                ->whereRelation('masterFileDesa', fn ($m) => $m->where('tahun', $this->input('tahun'))->where('semester', $this->input('semester')))
                ->first();

            if (! $this->subSls) {
                $validator->errors()->add('file_peta', UnggahPeta::pesanDiabaikan($kode, $this->input('tahun'), $this->input('semester')));
            }
        }];
    }
}
