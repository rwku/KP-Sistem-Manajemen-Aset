<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetStatusLog extends Model
{
    protected $table = 'asset_status_logs';

    protected $fillable = [
        'asset_id',
        'status_lama',
        'status_baru',
        'lokasi_lama_id',
        'lokasi_baru_id',
        'catatan',
        'changed_by',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function lokasiLama(): BelongsTo
    {
        return $this->belongsTo(LokasiAset::class, 'lokasi_lama_id');
    }

    public function lokasiBaru(): BelongsTo
    {
        return $this->belongsTo(LokasiAset::class, 'lokasi_baru_id');
    }
}
