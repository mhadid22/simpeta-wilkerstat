<?php

namespace App\Http\Requests;

use App\Models\MasterSubSls;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StorePetaWilkerstatRequest extends FormRequest
{
    private ?MasterSubSls $subSls = null;

    public function authorize(): bool
    {
        return $this->user()?->isAdministrator() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama_kegiatan' => ['nullable', 'string', 'max:100'],
            'file_peta'     => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:20480', $this->kodeDikenal(...)], // maks 20MB
            'tahun'         => ['required', 'digits:4', 'integer', 'min:2000', 'max:2100'],
            'semester'      => ['required', 'in:1,2'],
        ];
    }

    public function messages(): array
    {
        return [
            'file_peta.required'  => 'File peta wajib diunggah.',
            'file_peta.uploaded'  => 'File peta gagal diunggah. Ukurannya mungkin melebihi batas server.',
            'file_peta.mimes'     => 'File peta harus berformat JPG, PNG, atau PDF.',
            'file_peta.max'       => 'Ukuran file peta maksimal 20MB.',
        ];
    }

    /** SubSLS dari kode di nama file; periode yang diisi diutamakan, lalu yang terbaru. */
    public function subSls(): MasterSubSls
    {
        return $this->subSls;
    }

    private function kodeDikenal(string $atribut, mixed $file, Closure $gagal): void
    {
        if (! preg_match('/^(\d{16})_/', $file->getClientOriginalName(), $m)) {
            $gagal('Nama file harus diawali kode SubSLS 16 digit, contoh: 9203140001000100_WSS.jpg.');

            return;
        }

        $this->subSls = MasterSubSls::with('masterFileDesa')->where('idsubsls', $m[1])->get()
            ->sortByDesc(fn ($s) => [
                $s->masterFileDesa->tahun == $this->input('tahun') && $s->masterFileDesa->semester == $this->input('semester'),
                $s->masterFileDesa->tahun,
                $s->masterFileDesa->semester,
            ])
            ->first();

        if (! $this->subSls) {
            $gagal("Kode {$m[1]} pada nama file tidak ada di Master SubSLS.");
        }
    }
}
