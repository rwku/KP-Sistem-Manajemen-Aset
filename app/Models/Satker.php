<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Satker extends Model
{
    public const JENIS_OPTIONS = [
        'Pimpinan' => 'Pimpinan Universitas',
        'Biro' => 'Biro Administrasi',
        'UPT' => 'Unit Pelaksana Teknis (UPT)',
        'Lembaga' => 'Lembaga / Pusat',
        'Fakultas' => 'Fakultas / Akademik',
    ];

    protected $table = 'satkers';

    protected $fillable = [
        'kode_satker',
        'nama_satker',
        'jenis_satker',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function userRoleSatkers(): HasMany
    {
        return $this->hasMany(UserRoleSatker::class, 'satker_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'satker_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function getLabelLengkapAttribute(): string
    {
        return "[{$this->kode_satker}] {$this->nama_satker}";
    }
}
