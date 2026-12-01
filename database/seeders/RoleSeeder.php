<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (PermissionCatalog::keys() as $permissionKey) {
            Permission::findOrCreate($permissionKey, 'web');
        }

        $roleDefinitions = [
            [
                'name' => 'Super Admin',
                'kode_role' => 'SUPER_ADMIN',
                'jenjang' => 0,
                'scope_data' => Role::SCOPE_SEMUA_SATKER,
                'deskripsi' => 'Akses penuh seluruh modul, satker, pengguna, dan pengaturan RBAC.',
                'permissions' => PermissionCatalog::keys(),
            ],
            [
                'name' => 'Warek',
                'kode_role' => 'WAREK',
                'jenjang' => 1,
                'scope_data' => Role::SCOPE_SEMUA_SATKER,
                'deskripsi' => 'Pimpinan universitas (Wakil Rektor) untuk pemantauan & ekspor laporan lintas seluruh satker.',
                'permissions' => [
                    'aset.view',
                    'aset.export',
                    'peminjaman.view',
                    'maintenance.view',
                ],
            ],
            [
                'name' => 'Kepala Satker',
                'kode_role' => 'KEPALA_SATKER',
                'jenjang' => 2,
                'scope_data' => Role::SCOPE_SATKER_SENDIRI,
                'deskripsi' => 'Kepala Biro / UPT / Fakultas dengan kontrol penuh atas aset, peminjaman, maintenance, dan penyesuaian depresiasi di satkernya.',
                'permissions' => [
                    'aset.view',
                    'aset.create',
                    'aset.update',
                    'aset.delete',
                    'aset.adjust_depreciation',
                    'aset.export',
                    'peminjaman.view',
                    'peminjaman.create',
                    'peminjaman.update',
                    'peminjaman.delete',
                    'maintenance.view',
                    'maintenance.create',
                    'maintenance.update',
                    'maintenance.delete',
                    'master.lokasi.manage',
                ],
            ],
            [
                'name' => 'Staff',
                'kode_role' => 'STAFF',
                'jenjang' => 3,
                'scope_data' => Role::SCOPE_SATKER_SENDIRI,
                'deskripsi' => 'Staff / Teknisi operasional untuk pencatatan aset, peminjaman, dan maintenance pada satkernya sendiri.',
                'permissions' => [
                    'aset.view',
                    'aset.create',
                    'aset.update',
                    'peminjaman.view',
                    'peminjaman.create',
                    'peminjaman.update',
                    'maintenance.view',
                    'maintenance.create',
                    'maintenance.update',
                ],
            ],
            [
                'name' => 'Staff Keuangan',
                'kode_role' => 'STAF_KEUANGAN',
                'jenjang' => 3,
                'scope_data' => Role::SCOPE_SEMUA_SATKER,
                'deskripsi' => 'Staff Biro Perencanaan & Keuangan untuk memantau nilai aset, menyesuaikan depresiasi, dan mengekspor laporan lintas satker.',
                'permissions' => [
                    'aset.view',
                    'aset.adjust_depreciation',
                    'aset.export',
                ],
            ],
            [
                'name' => 'Viewer',
                'kode_role' => 'VIEWER',
                'jenjang' => 4,
                'scope_data' => Role::SCOPE_SATKER_SENDIRI,
                'deskripsi' => 'Akses baca saja (read-only) untuk melihat aset, peminjaman, dan maintenance pada satkernya.',
                'permissions' => [
                    'aset.view',
                    'peminjaman.view',
                    'maintenance.view',
                ],
            ],
        ];

        foreach ($roleDefinitions as $definition) {
            $permissions = $definition['permissions'];
            unset($definition['permissions']);

            $role = Role::updateOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'web'],
                $definition
            );

            $role->syncPermissions($permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command?->info('Permissions & Roles UNSADA seeded.');
    }
}
