<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PetaWilkerstat extends Model
{
    protected $fillable = [
        'wilayah_id',
        'nama_kegiatan',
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

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->path_file);
    }
}
