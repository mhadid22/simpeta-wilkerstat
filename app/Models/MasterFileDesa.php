<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterFileDesa extends Model
{
    protected $fillable = [
        'wilayah_id',
        'iddesa',
        'kdkab',
        'nmkab',
        'kdkec',
        'nmkec',
        'kddesa',
        'nmdesa',
        'klas',
        'status_desa',
        'status_pem',
        'latitude',
        'longitude',
        'jml_subsls',
        'jml_sls',
        'jml_nonsls',
        'jml_bs',
        'tahun',
        'semester',
        'updated_by',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function subSls(): HasMany
    {
        return $this->hasMany(MasterSubSls::class);
    }
}
