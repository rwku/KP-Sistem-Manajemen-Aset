<?php

namespace App\Policies;

use App\Models\LokasiAset;
use App\Models\User;

class LokasiAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('master.lokasi.manage') || $user->hasUnitPermission('aset.view');
    }

    public function view(User $user, LokasiAset $lokasiAset): bool
    {
        return $user->hasUnitPermission('master.lokasi.manage') || $user->hasUnitPermission('aset.view');
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('master.lokasi.manage');
    }

    public function update(User $user, LokasiAset $lokasiAset): bool
    {
        return $user->hasUnitPermission('master.lokasi.manage');
    }

    public function delete(User $user, LokasiAset $lokasiAset): bool
    {
        return $user->hasUnitPermission('master.lokasi.manage');
    }
}
