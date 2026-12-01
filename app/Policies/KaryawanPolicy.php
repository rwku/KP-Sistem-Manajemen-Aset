<?php

namespace App\Policies;

use App\Models\Karyawan;
use App\Models\User;

class KaryawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('akses.karyawan.manage');
    }

    public function view(User $user, Karyawan $karyawan): bool
    {
        return $user->hasUnitPermission('akses.karyawan.manage');
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('akses.karyawan.manage');
    }

    public function update(User $user, Karyawan $karyawan): bool
    {
        return $user->hasUnitPermission('akses.karyawan.manage');
    }

    public function delete(User $user, Karyawan $karyawan): bool
    {
        return $user->hasUnitPermission('akses.karyawan.manage');
    }
}
