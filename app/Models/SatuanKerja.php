<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SatuanKerja extends Model
{
    protected $fillable = [
        'kode_satker',
        'nama_satker',
        'alamat',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
