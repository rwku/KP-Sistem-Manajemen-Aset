<?php

namespace App\Policies;

use App\Models\PeminjamanAset;
use App\Models\User;

class PeminjamanAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('peminjaman.view');
    }

    public function view(User $user, PeminjamanAset $peminjaman): bool
    {
        return $user->hasUnitPermission('peminjaman.view', $peminjaman->asset?->satker_id);
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('peminjaman.create');
    }

    public function update(User $user, PeminjamanAset $peminjaman): bool
    {
        return $user->hasUnitPermission('peminjaman.update', $peminjaman->asset?->satker_id);
    }

    public function delete(User $user, PeminjamanAset $peminjaman): bool
    {
        return $user->hasUnitPermission('peminjaman.delete', $peminjaman->asset?->satker_id);
    }
}
