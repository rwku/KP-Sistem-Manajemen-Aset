<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('aset.view');
    }

    public function view(User $user, Asset $asset): bool
    {
        return $user->hasUnitPermission('aset.view', $asset->satker_id);
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('aset.create');
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->hasUnitPermission('aset.update', $asset->satker_id);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->hasUnitPermission('aset.delete', $asset->satker_id);
    }

    public function restore(User $user, Asset $asset): bool
    {
        return $user->hasUnitPermission('aset.delete', $asset->satker_id);
    }

    public function forceDelete(User $user, Asset $asset): bool
    {
        return $user->hasUnitPermission('aset.delete', $asset->satker_id);
    }
}
