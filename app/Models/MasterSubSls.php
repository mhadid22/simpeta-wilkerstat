<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MasterSubSls extends Model
{
    protected $table = 'master_sub_sls';

    protected $fillable = [
        'master_file_desa_id',
        'kode_sls',
        'nama_sls',
        'jumlah_kk',
        'keterangan',
    ];

    public function masterFileDesa(): BelongsTo
    {
        return $this->belongsTo(MasterFileDesa::class);
    }
}
