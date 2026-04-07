<?php

namespace Database\Seeders;

use Database\Seeders\testing\PermissionSeeder;
use Database\Seeders\testing\RoleSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = match (app()->environment()) {
            'testing' => [
//                            testing\CategorySeeder::class,
//                            testing\CompanySeeder::class,
//                            testing\CourseCategorySeeder::class,
//                            testing\NewsCategorySeeder::class,
//                            testing\PostsCategorySeeder::class,
//                            testing\ReactionTypeSeeder::class,
                             testing\PermissionSeeder::class,
                             testing\RoleSeeder::class,
                             testing\UserSeeder::class,
                             testing\FilamentResourceSeeder::class,
            ],
            'local' => [
                PermissionSeeder::class,
                RoleSeeder::class,
                testing\FilamentResourceSeeder::class,
            ],
            default => [
                PermissionSeeder::class,
                RoleSeeder::class,
            ],
        };

        $this->call($seeders);
    }
}
