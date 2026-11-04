<?php

namespace App\Policies;

use App\Models\KategoriAset;
use App\Models\User;

class KategoriAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function view(User $user, KategoriAset $model): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Admin');
    }

    public function update(User $user, KategoriAset $model): bool
    {
        return $user->hasRole('Admin');
    }

    public function delete(User $user, KategoriAset $model): bool
    {
        return $user->hasRole('Admin');
    }
}
