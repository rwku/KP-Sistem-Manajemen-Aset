<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaintenanceLog extends Model
{
    protected $table = 'maintenance_logs';

    protected $fillable = [
        'asset_id',
        'tanggal_servis',
        'tanggal_selesai',
        'nama_teknisi',
        'vendor',
        'deskripsi_kerusakan',
        'tindakan',
        'biaya',
        'no_invoice',
        'jenis_maintenance',
        'status_hasil',
        'dokumen_servis',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_servis'  => 'date',
        'tanggal_selesai' => 'date',
        'biaya'           => 'decimal:2',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusBadgeColorAttribute(): string
    {
        return match($this->status_hasil) {
            'Selesai' => 'success',
            'Pending' => 'warning',
            'Gagal'   => 'danger',
            'Proses'  => 'info',
            default   => 'gray',
        };
    }

    public function getJenisBadgeColorAttribute(): string
    {
        return match($this->jenis_maintenance) {
            'Preventif'         => 'success',
            'Korektif'          => 'danger',
            'Penggantian Part'  => 'warning',
            default             => 'gray',
        };
    }
}
