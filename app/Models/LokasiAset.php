<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LokasiAset extends Model
{
    protected $table = 'lokasi_aset';

    protected $fillable = [
        'nama_lokasi',
        'kode_lokasi',
        'gedung',
        'lantai',
        'ruangan',
        'alamat',
        'is_aktif',
    ];

    protected $casts = [
        'is_aktif' => 'boolean',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'lokasi_id');
    }

    public function getNamaLengkapAttribute(): string
    {
        $parts = array_filter([$this->gedung, $this->lantai, $this->ruangan, $this->nama_lokasi]);

        return implode(' - ', $parts);
    }
}
