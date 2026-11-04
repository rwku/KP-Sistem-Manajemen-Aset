<?php

namespace App\Policies;

use App\Models\LokasiAset;
use App\Models\User;

class LokasiAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function view(User $user, LokasiAset $model): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Admin');
    }

    public function update(User $user, LokasiAset $model): bool
    {
        return $user->hasRole('Admin');
    }

    public function delete(User $user, LokasiAset $model): bool
    {
        return $user->hasRole('Admin');
    }
}
