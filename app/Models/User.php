<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'nip',
        'email',
        'jabatan',
        'role',
        'satuan_kerja_id',
        'wilayah_id',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    // ---------- Relasi ----------

    public function satuanKerja(): BelongsTo
    {
        return $this->belongsTo(SatuanKerja::class);
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function sampelKegiatans(): HasMany
    {
        return $this->hasMany(SampelKegiatan::class);
    }

    public function petaDiunggah(): HasMany
    {
        return $this->hasMany(PetaWilkerstat::class, 'uploaded_by');
    }

    // ---------- Helper Role ----------

    public function isAdministrator(): bool
    {
        return $this->role === 'administrator';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }
}
