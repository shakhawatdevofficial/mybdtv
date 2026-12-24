<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Create one sign-in per role. The shared password makes these accounts unsafe outside development.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Demo users are only created in local environments.');

            return;
        }

        foreach (UserRole::cases() as $index => $role) {
            $user = User::query()->firstOrNew(['email' => $role->value.'@mybdtv.test']);

            $user->forceFill([
                'name' => 'Demo '.$role->label(),
                'phone' => '0170000000'.($index + 1),
                'password' => 'password',
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
