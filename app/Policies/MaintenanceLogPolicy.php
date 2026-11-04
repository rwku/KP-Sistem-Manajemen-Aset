<?php

namespace App\Policies;

use App\Models\MaintenanceLog;
use App\Models\User;

class MaintenanceLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function view(User $user, MaintenanceLog $log): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi', 'Viewer']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi']);
    }

    public function update(User $user, MaintenanceLog $log): bool
    {
        return $user->hasAnyRole(['Admin', 'Teknisi']);
    }

    public function delete(User $user, MaintenanceLog $log): bool
    {
        return $user->hasRole('Admin');
    }

    public function restore(User $user, MaintenanceLog $log): bool
    {
        return $user->hasRole('Admin');
    }

    public function forceDelete(User $user, MaintenanceLog $log): bool
    {
        return $user->hasRole('Admin');
    }
}
