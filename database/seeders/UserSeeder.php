<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@kp.ac.id'],
            ['name' => 'Administrator', 'password' => Hash::make('password')]
        );
        $admin->assignRole('Admin');

        $teknisi = User::firstOrCreate(
            ['email' => 'teknisi@kp.ac.id'],
            ['name' => 'Budi Teknisi', 'password' => Hash::make('password')]
        );
        $teknisi->assignRole('Teknisi');

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@kp.ac.id'],
            ['name' => 'Staff Viewer', 'password' => Hash::make('password')]
        );
        $viewer->assignRole('Viewer');

        $this->command->info('Users created:');
        $this->command->info('  Admin   : admin@kp.ac.id / password');
        $this->command->info('  Teknisi : teknisi@kp.ac.id / password');
        $this->command->info('  Viewer  : viewer@kp.ac.id / password');
    }
}
