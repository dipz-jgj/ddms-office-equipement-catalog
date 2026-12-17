<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class ViewerUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $viewer = User::firstOrCreate(
            ['email' => 'viewer@test.com'],
            [
                'name' => 'Demo Viewer',
                'password' => 'ViewerDemo!2026-Local',
                'role' => 'viewer',
            ],
        );

        if ($viewer->role !== 'viewer') {
            throw new RuntimeException(
                'The demo VIEWER email already belongs to a non-viewer account; no account values were changed.'
            );
        }
    }
}