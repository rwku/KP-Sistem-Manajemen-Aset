<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRoleSatker extends Model
{
    protected $table = 'user_role_satkers';

    protected $fillable = [
        'user_id',
        'role_id',
        'satker_id',
        'custom_permissions',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'custom_permissions' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (self $assignment): void {
            $assignment->user?->syncSpatieRolesFromAssignments();
        });

        static::deleted(function (self $assignment): void {
            $assignment->user?->syncSpatieRolesFromAssignments();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function satker(): BelongsTo
    {
        return $this->belongsTo(Satker::class, 'satker_id');
    }

    public function grantsPermission(string $permission): bool
    {
        if (! $this->is_active || ! $this->role || ! $this->satker || ! $this->satker->is_active) {
            return false;
        }

        $custom = $this->custom_permissions ?? [];
        $denied = is_array($custom['deny'] ?? null) ? $custom['deny'] : [];
        if (in_array($permission, $denied, true)) {
            return false;
        }

        $allowed = is_array($custom['allow'] ?? null) ? $custom['allow'] : [];
        if (in_array($permission, $allowed, true)) {
            return true;
        }

        if ($this->role->relationLoaded('permissions')) {
            return $this->role->permissions->contains('name', $permission);
        }

        return $this->role->permissions()->where('name', $permission)->exists();
    }

    public function getLabelRingkasAttribute(): string
    {
        $roleName = $this->role?->name ?? '-';
        $satkerCode = $this->satker?->kode_satker ?? '-';

        return "{$roleName} @ {$satkerCode}";
    }
}
