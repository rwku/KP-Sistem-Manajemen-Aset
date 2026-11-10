<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Asset extends Model
{
    use SoftDeletes;

    protected $table = 'assets';

    protected $fillable = [
        'kode_aset',
        'nama_aset',
        'kategori_id',
        'lokasi_id',
        'merk',
        'model',
        'nomor_seri',
        'tanggal_beli',
        'harga_beli',
        'supplier',
        'nilai_sisa',
        'umur_ekonomis',
        'status',
        'deskripsi',
        'foto',
        'qr_code_path',
        'dokumen_pembelian',
        'pengguna_id',
    ];

    protected $casts = [
        'tanggal_beli' => 'date',
        'harga_beli' => 'decimal:2',
        'nilai_sisa' => 'decimal:2',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriAset::class, 'kategori_id');
    }

    public function lokasi(): BelongsTo
    {
        return $this->belongsTo(LokasiAset::class, 'lokasi_id');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(AssetStatusLog::class, 'asset_id')->orderByDesc('changed_at');
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class, 'asset_id')->orderByDesc('tanggal_servis');
    }

    public function peminjaman(): HasMany
    {
        return $this->hasMany(PeminjamanAset::class, 'asset_id')->orderByDesc('created_at');
    }

    public function peminjamanAktif(): HasOne
    {
        return $this->hasOne(PeminjamanAset::class, 'asset_id')
            ->where('status', 'Sedang Digunakan')
            ->latestOfMany();
    }

    public function getStatusPenggunaanAttribute(): string
    {
        return $this->peminjamanAktif ? 'Sedang Digunakan' : 'Tersedia';
    }

    public function getKeteranganPenggunaanAttribute(): ?string
    {
        $aktif = $this->peminjamanAktif;
        if (! $aktif) {
            return null;
        }

        $mulai = $aktif->tanggal_mulai ? $aktif->tanggal_mulai->format('d/m/Y') : '-';
        $selesai = $aktif->tanggal_selesai ? $aktif->tanggal_selesai->format('d/m/Y') : '-';

        return "Oleh: {$aktif->nama_peminjam_tampil} ({$mulai} s/d {$selesai})";
    }

    public function getUmurAsetAttribute(): int
    {
        return (int) $this->tanggal_beli->diffInYears(now());
    }

    public function getTotalBiayaMaintenanceAttribute(): float
    {
        return $this->maintenanceLogs()->sum('biaya');
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match ($this->status) {
            'Baik' => 'success',
            'Rusak' => 'danger',
            'Hilang' => 'warning',
            'Diperbaiki' => 'info',
            'Dihapuskan' => 'gray',
            default => 'gray',
        };
    }
}
