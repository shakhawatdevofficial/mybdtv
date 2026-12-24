<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_user_per_role_is_created_even_when_run_twice(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(UserSeeder::class);

        $this->assertEquals(UserRole::cases(), User::query()->orderBy('id')->get()->pluck('role')->all());
    }

    public function test_demo_users_are_never_created_in_production(): void
    {
        $this->app['env'] = 'production';

        (new UserSeeder)->run();

        $this->assertDatabaseCount('users', 0);
    }
}
