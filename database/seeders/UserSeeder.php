<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $satkers = Satker::pluck('id', 'kode_satker');
        $roles = Role::pluck('id', 'name');

        $accounts = [
            [
                'email' => 'admin@kp.ac.id',
                'username' => 'admin',
                'name' => 'Administrator Sistem',
                'nip' => 'UNS-0001',
                'jabatan_fungsional' => 'Administrator IT',
                'role' => 'Super Admin',
                'satker' => 'UPT-IJK',
            ],
            [
                'email' => 'warek@kp.ac.id',
                'username' => 'warek2',
                'name' => 'Wakil Rektor II',
                'nip' => 'UNS-0002',
                'jabatan_fungsional' => 'Wakil Rektor Bidang Administrasi Umum & Keuangan',
                'role' => 'Warek',
                'satker' => 'REK',
            ],
            [
                'email' => 'kepala.ijk@kp.ac.id',
                'username' => 'kepala_ijk',
                'name' => 'Kepala UPT-IJK',
                'nip' => 'UNS-0003',
                'jabatan_fungsional' => 'Kepala UPT Infrastruktur & Jaringan Komputer',
                'role' => 'Kepala Satker',
                'satker' => 'UPT-IJK',
            ],
            [
                'email' => 'teknisi@kp.ac.id',
                'username' => 'teknisi_ijk',
                'name' => 'Budi Teknisi',
                'nip' => 'UNS-0004',
                'jabatan_fungsional' => 'Staf Teknisi Jaringan & Perangkat',
                'role' => 'Staff',
                'satker' => 'UPT-IJK',
            ],
            [
                'email' => 'keuangan@kp.ac.id',
                'username' => 'staf_keuangan',
                'name' => 'Siti Staf Keuangan',
                'nip' => 'UNS-0005',
                'jabatan_fungsional' => 'Staf Biro Perencanaan & Keuangan',
                'role' => 'Staff Keuangan',
                'satker' => 'BPK',
            ],
            [
                'email' => 'viewer@kp.ac.id',
                'username' => 'viewer',
                'name' => 'Staff Viewer',
                'nip' => 'UNS-0006',
                'jabatan_fungsional' => 'Staf Administrasi Umum',
                'role' => 'Viewer',
                'satker' => 'UPT-IJK',
            ],
        ];

        foreach ($accounts as $item) {
            $user = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'username' => $item['username'],
                    'password' => Hash::make('password'),
                    'status' => User::STATUS_AKTIF,
                ]
            );

            $updates = [];
            if (blank($user->username)) {
                $updates['username'] = $item['username'];
            }
            if (blank($user->status)) {
                $updates['status'] = User::STATUS_AKTIF;
            }
            if (! empty($updates)) {
                $user->update($updates);
            }

            Karyawan::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip' => $item['nip'],
                    'nama' => $item['name'],
                    'jabatan_fungsional' => $item['jabatan_fungsional'],
                    'is_active' => true,
                ]
            );

            $roleId = $roles[$item['role']] ?? null;
            $satkerId = $satkers[$item['satker']] ?? null;

            if ($roleId && $satkerId) {
                UserRoleSatker::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'role_id' => $roleId,
                        'satker_id' => $satkerId,
                    ],
                    [
                        'is_active' => true,
                    ]
                );
            }
        }

        $this->command?->info('Demo users, karyawans, and role-satker assignments seeded (password: password).');
    }
}
