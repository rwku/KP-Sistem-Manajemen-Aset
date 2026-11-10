<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanAset extends Model
{
    protected $table = 'peminjaman_aset';

    protected $fillable = [
        'asset_id',
        'peminjam_id',
        'nama_peminjam',
        'tanggal_mulai',
        'tanggal_selesai',
        'tanggal_kembali',
        'status',
        'keperluan',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_kembali' => 'date',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peminjam_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSedangDigunakan(Builder $query): Builder
    {
        return $query->where('status', 'Sedang Digunakan');
    }

    public function scopeSudahDikembalikan(Builder $query): Builder
    {
        return $query->where('status', 'Sudah Dikembalikan');
    }

    public function getNamaPeminjamTampilAttribute(): string
    {
        return $this->peminjam?->name ?? $this->nama_peminjam ?? '—';
    }

    public function kembalikan(?string $catatan = null, ?string $tanggalKembali = null): bool
    {
        $payload = [
            'status' => 'Sudah Dikembalikan',
            'tanggal_kembali' => $tanggalKembali ?? now()->toDateString(),
        ];

        if ($catatan) {
            $existingCatatan = $this->catatan ? trim($this->catatan).PHP_EOL : '';
            $payload['catatan'] = $existingCatatan.$catatan;
        }

        return $this->update($payload);
    }
}
