<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    public const SCOPE_SEMUA_SATKER = 'semua_satker';

    public const SCOPE_SATKER_SENDIRI = 'satker_sendiri';

    public const SCOPE_OPTIONS = [
        self::SCOPE_SEMUA_SATKER => 'Semua Satker (Lintas Unit)',
        self::SCOPE_SATKER_SENDIRI => 'Hanya Satker Sendiri',
    ];

    public const JENJANG_OPTIONS = [
        0 => 'Level 0 — Super Admin',
        1 => 'Level 1 — Pimpinan / Warek',
        2 => 'Level 2 — Kepala Satker / Biro / UPT',
        3 => 'Level 3 — Staff / Anggota / Teknisi',
        4 => 'Level 4 — Viewer / Auditor',
    ];

    protected $fillable = [
        'name',
        'guard_name',
        'kode_role',
        'jenjang',
        'scope_data',
        'deskripsi',
    ];

    protected function casts(): array
    {
        return [
            'jenjang' => 'integer',
        ];
    }

    public function userRoleSatkers(): HasMany
    {
        return $this->hasMany(UserRoleSatker::class, 'role_id');
    }

    public function getJenjangLabelAttribute(): string
    {
        return self::JENJANG_OPTIONS[$this->jenjang] ?? "Level {$this->jenjang}";
    }

    public function getScopeLabelAttribute(): string
    {
        return self::SCOPE_OPTIONS[$this->scope_data] ?? $this->scope_data;
    }
}
