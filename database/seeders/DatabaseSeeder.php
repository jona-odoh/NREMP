<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            StateSeeder::class,
            LgaSeeder::class,
            WardSeeder::class,
            TenantSeeder::class,
            CommunitySeeder::class,
            DemoPilotSeeder::class,
            BlogSeeder::class,
        ]);
    }
}
