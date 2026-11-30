<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            ServiceCategorySeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                DummyUserSeeder::class,
                ClientSeeder::class,
                InfraSourceSeeder::class,
                InfraServerSeeder::class,
                ServiceCatalogSeeder::class,
            ]);
        }
    }
}
