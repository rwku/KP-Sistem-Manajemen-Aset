<?php

namespace App\Policies;

use App\Models\MaintenanceLog;
use App\Models\User;

class MaintenanceLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('maintenance.view');
    }

    public function view(User $user, MaintenanceLog $maintenanceLog): bool
    {
        return $user->hasUnitPermission('maintenance.view', $maintenanceLog->asset?->satker_id);
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('maintenance.create');
    }

    public function update(User $user, MaintenanceLog $maintenanceLog): bool
    {
        return $user->hasUnitPermission('maintenance.update', $maintenanceLog->asset?->satker_id);
    }

    public function delete(User $user, MaintenanceLog $maintenanceLog): bool
    {
        return $user->hasUnitPermission('maintenance.delete', $maintenanceLog->asset?->satker_id);
    }

    public function restore(User $user, MaintenanceLog $maintenanceLog): bool
    {
        return $user->hasUnitPermission('maintenance.delete', $maintenanceLog->asset?->satker_id);
    }

    public function forceDelete(User $user, MaintenanceLog $maintenanceLog): bool
    {
        return $user->hasUnitPermission('maintenance.delete', $maintenanceLog->asset?->satker_id);
    }
}
