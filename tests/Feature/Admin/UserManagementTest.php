<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(UserRole::Admin)->create([
            'name' => 'Site Admin',
            'email' => 'admin@example.com',
            'phone' => '01511111111',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [
            'name' => 'Dhaka Net',
            'email' => 'dhaka@example.com',
            'phone' => '01812345678',
            'role' => 'isp',
            'is_active' => '1',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            ...$overrides,
        ];
    }

    public function test_admin_can_create_an_account_with_a_role(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->details())->assertRedirect('/admin/users');

        $user = User::query()->firstWhere('email', 'dhaka@example.com');
        $this->assertSame(UserRole::Isp, $user->role);
        $this->assertSame(1, $user->unreadNotifications()->count());
    }

    public function test_unknown_role_is_refused(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->details(['role' => 'owner']))->assertSessionHasErrors('role');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_other_roles_cannot_manage_users(): void
    {
        $user = User::factory()->create();
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/users', $this->details())->assertForbidden();
        $this->put("/admin/users/{$user->id}", $this->details())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'dhaka@example.com']);
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function searches(): array
    {
        return [
            'start of name' => ['search=Rah', ['Rahim Uddin']],
            'start of email' => ['search=karim@', ['Karim_Net']],
            'phone with country code' => ['search=%2B8801712', ['Rahim Uddin']],
            'role' => ['role=isp', ['Karim_Net']],
            'role and name together' => ['role=isp&search=Rah', []],
            'percent sign is not a wildcard' => ['search=%25', []],
            'underscore is matched literally' => ['search=Karim_', ['Karim_Net']],
            'unknown role is ignored' => ['role=owner&search=Rah', ['Rahim Uddin']],
        ];
    }

    /**
     * @param  list<string>  $names
     */
    #[DataProvider('searches')]
    public function test_users_can_be_searched_and_filtered(string $query, array $names): void
    {
        User::factory()->create(['name' => 'Rahim Uddin', 'email' => 'viewer@example.com', 'phone' => '01712345678']);
        User::factory()->role(UserRole::Isp)->create(['name' => 'Karim_Net', 'email' => 'karim@example.com', 'phone' => '01812345678']);

        $this->actingAs($this->admin)->get("/admin/users?{$query}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/users/index')
            ->where('users.data', fn ($users) => $users->pluck('name')->all() === $names));
    }

    public function test_list_is_paginated_with_a_fixed_number_of_queries(): void
    {
        User::factory()->count(20)->create();
        $this->actingAs($this->admin);
        DB::enableQueryLog();

        $this->get('/admin/users')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('users.data', 15)
            ->missing('users.data.0.password')
            ->where('users.meta.total', 21));

        $this->assertCount(3, DB::getQueryLog());
    }

    public function test_changing_the_role_signs_the_user_out(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $oldRememberToken = $user->remember_token;

        $this->actingAs($this->admin)
            ->put("/admin/users/{$user->id}", $this->details(['role' => 'reseller', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(UserRole::Reseller, $user->role);
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
    }

    public function test_admin_can_delete_a_user_with_everything_that_belongs_to_them(): void
    {
        config(['session.driver' => 'database']);
        Storage::fake('public')->put('profile-photos/me.webp', 'photo');
        $user = User::factory()->role(UserRole::Admin)->create(['photo' => 'profile-photos/me.webp']);
        Password::createToken($user);
        DB::table('sessions')->insert(['id' => 'old', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);

        $this->actingAs($this->admin)->from('/admin/users?role=admin')->delete("/admin/users/{$user->id}")
            ->assertRedirect('/admin/users?role=admin')
            ->assertSessionHas('success');

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('sessions', ['id' => 'old']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        Storage::disk('public')->assertMissing('profile-photos/me.webp');
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")->assertForbidden();

        $this->assertModelExists($this->admin);
    }

    public function test_other_roles_cannot_delete_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs(User::factory()->role(UserRole::Reseller)->create())->delete("/admin/users/{$user->id}")->assertForbidden();

        $this->assertModelExists($user);
    }

    public function test_page_past_the_end_goes_to_the_last_page(): void
    {
        $this->actingAs($this->admin)->get('/admin/users?role=admin&page=2')->assertRedirect('/admin/users?role=admin&page=1');
    }

    public function test_admin_cannot_change_their_own_role(): void
    {
        $this->actingAs($this->admin);

        $this->get("/admin/users/{$this->admin->id}/edit")->assertRedirect('/account/profile');
        $this->put("/admin/users/{$this->admin->id}", $this->details(['role' => 'user']))->assertForbidden();

        $this->assertSame(UserRole::Admin, $this->admin->fresh()->role);
    }

    public function test_dashboard_counts_every_role(): void
    {
        User::factory()->count(2)->role(UserRole::Isp)->create();

        $this->actingAs($this->admin)->get('/admin/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('userCounts', ['admin' => 1, 'reseller' => 0, 'isp' => 2, 'user' => 0])
            ->has('recentUsers', 3));
    }

    public function test_dashboard_shows_new_accounts_for_each_of_the_last_days(): void
    {
        User::factory()->create(['created_at' => now()->subDays(13)]);
        User::factory()->create(['created_at' => now()->subDays(14)]);

        $this->actingAs($this->admin)->get('/admin/dashboard')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('newUsers', 14)
            ->where('newUsers.0', ['date' => now()->subDays(13)->toDateString(), 'roles' => ['admin' => 0, 'reseller' => 0, 'isp' => 0, 'user' => 1]])
            ->where('newUsers.13.roles.admin', 1)
            ->where('isMailConfigured', false));
    }
}
