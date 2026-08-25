<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    protected $fillable = [
        'kode_wilayah',
        'nama_wilayah',
        'level',
        'parent_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Wilayah::class, 'parent_id');
    }

    public function masterFileDesas(): HasMany
    {
        return $this->hasMany(MasterFileDesa::class);
    }

    public function petaWilkerstats(): HasMany
    {
        return $this->hasMany(PetaWilkerstat::class);
    }

    public function sampelKegiatans(): HasMany
    {
        return $this->hasMany(SampelKegiatan::class);
    }

    /**
     * Nama lengkap wilayah beserta induknya, misal:
     * "Desa Wayer > Kec. Wayer > Kab. Sorong Selatan"
     */
    public function getNamaLengkapAttribute(): string
    {
        $parts = [$this->nama_wilayah];
        $node = $this->parent;
        while ($node) {
            $parts[] = $node->nama_wilayah;
            $node = $node->parent;
        }
        return implode(' > ', $parts);
    }
}
