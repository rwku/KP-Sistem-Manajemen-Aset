<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SatkerSeeder::class,
            RoleSeeder::class,
            UserSeeder::class,
            AssetSeeder::class,
        ]);
    }
}
