<?php

namespace App\Policies;

use App\Models\KategoriAset;
use App\Models\User;

class KategoriAsetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasUnitPermission('master.kategori.manage') || $user->hasUnitPermission('aset.view');
    }

    public function view(User $user, KategoriAset $kategoriAset): bool
    {
        return $user->hasUnitPermission('master.kategori.manage') || $user->hasUnitPermission('aset.view');
    }

    public function create(User $user): bool
    {
        return $user->hasUnitPermission('master.kategori.manage');
    }

    public function update(User $user, KategoriAset $kategoriAset): bool
    {
        return $user->hasUnitPermission('master.kategori.manage');
    }

    public function delete(User $user, KategoriAset $kategoriAset): bool
    {
        return $user->hasUnitPermission('master.kategori.manage');
    }
}
