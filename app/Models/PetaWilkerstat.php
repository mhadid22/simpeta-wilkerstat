<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetaWilkerstat extends Model
{
    /** Disk privat (storage/app/private): file hanya keluar lewat route yang memeriksa akses. */
    public const DISK = 'local';

    protected $fillable = [
        'wilayah_id',
        'master_sub_sls_id',
        'idsubsls',
        'nama_file',
        'path_file',
        'jenis_file',
        'tahun',
        'semester',
        'uploaded_by',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function masterSubSls(): BelongsTo
    {
        return $this->belongsTo(MasterSubSls::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** Contoh: 2026 · Semester 1 */
    public function getPeriodeAttribute(): string
    {
        return "{$this->tahun} · Semester {$this->semester}";
    }

    /** Parameter v berubah saat peta diganti, supaya browser tidak memakai gambar lama dari cache. */
    public function getUrlAttribute(): string
    {
        return route('peta.lihat', [$this, 'v' => $this->updated_at?->timestamp]);
    }

    public function getThumbUrlAttribute(): string
    {
        return route('peta.thumbnail', [$this, 'v' => $this->updated_at?->timestamp]);
    }
}
