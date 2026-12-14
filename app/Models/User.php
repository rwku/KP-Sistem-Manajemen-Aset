<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    public const STATUS_AKTIF = 'aktif';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const ACTIVE_ROLE_SESSION_KEY = 'active_role_satker_id';

    public const ROLE_SELECTION_PENDING_SESSION_KEY = 'role_selection_pending';

    public const STATUS_OPTIONS = [
        self::STATUS_AKTIF => 'Aktif',
        self::STATUS_NONAKTIF => 'Nonaktif',
    ];

    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAktif(): bool
    {
        return ($this->status ?? self::STATUS_AKTIF) === self::STATUS_AKTIF;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAktif();
    }

    public function karyawan(): HasOne
    {
        return $this->hasOne(Karyawan::class, 'user_id');
    }

    public function userRoleSatkers(): HasMany
    {
        return $this->hasMany(UserRoleSatker::class, 'user_id');
    }

    public function activeRoleSatkers(): HasMany
    {
        return $this->hasMany(UserRoleSatker::class, 'user_id')
            ->where('is_active', true)
            ->whereHas('satker', fn ($query) => $query->where('is_active', true));
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class, 'pengguna_id');
    }

    public function emailOtps(): HasMany
    {
        return $this->hasMany(EmailOtp::class, 'user_id');
    }

    public function syncSpatieRolesFromAssignments(): void
    {
        $roleNames = $this->activeRoleSatkers()
            ->with('role')
            ->get()
            ->pluck('role.name')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->syncRoles($roleNames);
        $this->unsetRelation('activeRoleSatkers');
        $this->unsetRelation('userRoleSatkers');
    }

    /**
     * Seluruh penugasan aktif milik pengguna (tidak terfilter sesi),
     * diurutkan berdasarkan jenjang jabatan tertinggi terlebih dahulu.
     *
     * @return EloquentCollection<int, UserRoleSatker>
     */
    public function availableRoleAssignments(): EloquentCollection
    {
        if (! $this->relationLoaded('activeRoleSatkers')) {
            $this->load(['activeRoleSatkers.role.permissions', 'activeRoleSatkers.satker']);
        }

        /** @var EloquentCollection<int, UserRoleSatker> $sorted */
        $sorted = $this->activeRoleSatkers
            ->sortBy(fn (UserRoleSatker $assignment): array => [
                (int) ($assignment->role?->jenjang ?? 99),
                (int) $assignment->id,
            ])
            ->values();

        return $sorted;
    }

    public function hasMultipleRoleAssignments(): bool
    {
        return $this->availableRoleAssignments()->count() > 1;
    }

    public function activeRoleAssignment(): ?UserRoleSatker
    {
        $assignments = $this->availableRoleAssignments();

        if ($assignments->isEmpty()) {
            return null;
        }

        if (Auth::id() === $this->id && session()->has(self::ACTIVE_ROLE_SESSION_KEY)) {
            $selectedId = (int) session(self::ACTIVE_ROLE_SESSION_KEY);
            $matched = $assignments->firstWhere('id', $selectedId);

            if ($matched instanceof UserRoleSatker) {
                return $matched;
            }
        }

        return $assignments->count() === 1 ? $assignments->first() : null;
    }

    public function setActiveRoleAssignment(UserRoleSatker $assignment): void
    {
        if ((int) $assignment->user_id !== (int) $this->id || ! $assignment->is_active) {
            return;
        }

        session([self::ACTIVE_ROLE_SESSION_KEY => (int) $assignment->id]);
        session()->forget(self::ROLE_SELECTION_PENDING_SESSION_KEY);
    }

    public function clearActiveRoleAssignment(): void
    {
        session()->forget([
            self::ACTIVE_ROLE_SESSION_KEY,
            self::ROLE_SELECTION_PENDING_SESSION_KEY,
        ]);
    }

    public function getActiveRoleLabelAttribute(): ?string
    {
        return $this->activeRoleAssignment()?->label_ringkas;
    }

    /**
     * @return EloquentCollection<int, UserRoleSatker>
     */
    protected function resolveActiveAssignments(): EloquentCollection
    {
        $assignments = $this->availableRoleAssignments();

        if (Auth::id() === $this->id && session()->has(self::ACTIVE_ROLE_SESSION_KEY)) {
            $selectedId = (int) session(self::ACTIVE_ROLE_SESSION_KEY);
            $matched = $assignments->firstWhere('id', $selectedId);

            if ($matched instanceof UserRoleSatker) {
                return new EloquentCollection([$matched]);
            }

            session()->forget(self::ACTIVE_ROLE_SESSION_KEY);
        }

        return $assignments;
    }

    public function isSuperAdmin(): bool
    {
        if (! $this->isAktif()) {
            return false;
        }

        $assignments = $this->resolveActiveAssignments();
        if ($assignments->contains(fn (UserRoleSatker $assignment): bool => in_array($assignment->role?->name, ['Super Admin', 'Admin'], true))) {
            return true;
        }

        if ($assignments->isEmpty()) {
            return $this->hasAnyRole(['Super Admin', 'Admin']);
        }

        return false;
    }

    public function hasUnitPermission(string $permission, ?int $satkerId = null): bool
    {
        if (! $this->isAktif()) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        $assignments = $this->resolveActiveAssignments();

        if ($assignments->isEmpty()) {
            // Fallback bila user hanya di-assign via Spatie role langsung tanpa baris user_role_satkers
            return $this->roles()
                ->with('permissions')
                ->get()
                ->contains(fn (Role $role): bool => $role->permissions->contains('name', $permission));
        }

        foreach ($assignments as $assignment) {
            if (! $assignment->grantsPermission($permission)) {
                continue;
            }

            if ($satkerId === null) {
                return true;
            }

            if ($assignment->role?->scope_data === Role::SCOPE_SEMUA_SATKER) {
                return true;
            }

            if ((int) $assignment->satker_id === $satkerId) {
                return true;
            }
        }

        return false;
    }

    /**
     * Daftar satker_id yang boleh diakses user untuk permission tertentu.
     * Mengembalikan null jika user berhak lintas semua satker.
     *
     * @return list<int>|null
     */
    public function accessibleSatkerIds(?string $permission = null): ?array
    {
        if (! $this->isAktif()) {
            return [];
        }

        if ($this->isSuperAdmin()) {
            return null;
        }

        $assignments = $this->resolveActiveAssignments();
        if ($assignments->isEmpty()) {
            return null;
        }

        $satkerIds = [];
        foreach ($assignments as $assignment) {
            if ($permission !== null && ! $assignment->grantsPermission($permission)) {
                continue;
            }

            if ($assignment->role?->scope_data === Role::SCOPE_SEMUA_SATKER) {
                return null;
            }

            $satkerIds[] = (int) $assignment->satker_id;
        }

        return array_values(array_unique($satkerIds));
    }

    /**
     * Ringkasan badge penugasan untuk tabel Pengguna.
     *
     * @return list<string>
     */
    public function getPenugasanRingkasAttribute(): array
    {
        return $this->activeRoleSatkers
            ->map(fn (UserRoleSatker $assignment): string => $assignment->label_ringkas)
            ->values()
            ->all();
    }
}
