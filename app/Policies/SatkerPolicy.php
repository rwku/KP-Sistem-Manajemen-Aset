<?php

namespace App\Policies;

use App\Models\Satker;
use App\Models\User;

class SatkerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('akses.satker.manage');
    }

    public function view(User $user, Satker $satker): bool
    {
        return $user->hasUnitPermission('akses.satker.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('akses.satker.manage');
    }

    public function update(User $user, Satker $satker): bool
    {
        return $user->hasUnitPermission('akses.satker.manage');
    }

    public function delete(User $user, Satker $satker): bool
    {
        return $user->hasUnitPermission('akses.satker.manage');
    }
}
