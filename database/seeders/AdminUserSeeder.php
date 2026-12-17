<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = trim((string) config('catalog.admin.name'));
        $email = trim((string) config('catalog.admin.email'));
        $password = (string) config('catalog.admin.password');

        if ($name === '' || $email === '' || $password === '') {
            throw new InvalidArgumentException(
                'Set ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD in the local environment before seeding the admin account.'
            );
        }

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'role' => 'admin',
            ],
        );

        if ($admin->role !== 'admin') {
            throw new RuntimeException(
                'The configured ADMIN_EMAIL already belongs to a non-admin account; no account values were changed.'
            );
        }
    }
}
