<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterSubSls extends Model
{
    /** Kolom yang boleh diubah administrator lewat halaman Master SubSLS. */
    public const JUMLAH = [
        'jumlah_kk', 'jumlah_bstt', 'jumlah_bsbtt', 'jumlah_bsttk', 'jumlah_bku', 'jumlah_usaha', 'jumlah_muatan',
    ];

    public const MAKS_JUMLAH = 1_000_000;

    protected $table = 'master_sub_sls';

    protected $fillable = [
        'master_file_desa_id',
        'idsubsls',
        'nmsls',
        'nama_ketua',
        'jenis',
        'kdsls',
        'kdsubsls',
        'klas',
        'jumlah_kk',
        'jumlah_bstt',
        'jumlah_bsbtt',
        'jumlah_bsttk',
        'jumlah_bku',
        'jumlah_usaha',
        'jumlah_muatan',
        'dominan',
    ];

    public function masterFileDesa(): BelongsTo
    {
        return $this->belongsTo(MasterFileDesa::class);
    }

    public function petaWilkerstats(): HasMany
    {
        return $this->hasMany(PetaWilkerstat::class);
    }
}
