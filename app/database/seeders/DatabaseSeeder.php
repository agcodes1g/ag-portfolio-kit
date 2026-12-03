<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan db:seed` runs only what a fresh site needs: the content slot definitions and the admin account(s)
 * from .env. It deliberately creates NO demo/test users. Starter content is opt-in:
 *   php artisan db:seed --class=StarterContentSeeder
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PlaceOptionSeeder::class, AdminUserSeeder::class]);
    }
}
