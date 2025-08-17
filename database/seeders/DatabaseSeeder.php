<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TaxiRegion;
use App\Models\License;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        License::create([
            'name' => 'Laravel',
        ]);

        $this->call([
            RoleSeeder::class,
            PermissionSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
        ]);
    }
}
