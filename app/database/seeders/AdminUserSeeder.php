<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminAuth;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates up to two starter admins from .env (config/portfolio.php):
 *   INITIAL_ADMIN_EMAIL / INITIAL_ADMIN_PASSWORD     first admin
 *   INITIAL_ADMIN2_EMAIL / INITIAL_ADMIN2_PASSWORD   optional second admin
 * Safe to re-run: an email that already exists is skipped, and the admin limit (3) is respected.
 * No default passwords exist: a blank password means that account is not created. Change passwords after first login.
 *   php artisan db:seed --class=AdminUserSeeder
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->make(config('portfolio.admin_name'), config('portfolio.admin_email'), config('portfolio.admin_password'), 'INITIAL_ADMIN');
        $this->make('Admin 2', config('portfolio.admin2_email'), config('portfolio.admin2_password'), 'INITIAL_ADMIN2');
    }

    private function make(?string $name, ?string $email, ?string $password, string $prefix): void
    {
        if (blank($email) || blank($password)) {
            $this->command?->warn("{$prefix}_EMAIL / {$prefix}_PASSWORD not both set: skipped.");
            return;
        }
        if (User::where('email', $email)->exists()) {
            $this->command?->info("{$email} already exists: nothing changed.");
            return;
        }
        if (User::where('is_admin', true)->count() >= AdminAuth::maxAdmins()) {
            $this->command?->warn('Admin limit reached: '.$email.' not created.');
            return;
        }

        $user = new User(['name' => $name ?: 'Admin', 'email' => $email, 'password' => Hash::make($password)]);
        $user->is_admin = true; // not mass-assignable on purpose
        $user->save();
        $this->command?->info("Admin created: {$email}");
    }
}
