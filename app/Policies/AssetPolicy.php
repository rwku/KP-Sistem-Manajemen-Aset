<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function view(User $user, Asset $asset): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi']);
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi']);
    }

    public function delete(User $user, Asset $asset): bool
    {
        return $user->hasRole('Admin');
    }

    public function restore(User $user, Asset $asset): bool
    {
        return $user->hasRole('Admin');
    }

    public function forceDelete(User $user, Asset $asset): bool
    {
        return $user->hasRole('Admin');
    }
}
