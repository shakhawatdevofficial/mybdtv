<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return iterable<string, array{UserRole}>
     */
    public static function roles(): iterable
    {
        foreach (UserRole::cases() as $role) {
            yield $role->value => [$role];
        }
    }

    #[DataProvider('roles')]
    public function test_inactive_user_cannot_sign_in(UserRole $role): void
    {
        $user = User::factory()->role($role)->inactive()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['login' => User::INACTIVE_MESSAGE]);

        $this->assertGuest();
    }

    public function test_wrong_password_does_not_reveal_that_the_account_is_inactive(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors(['login' => __('auth.failed')]);
    }

    public function test_user_who_is_deactivated_while_signed_in_is_signed_out(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['login' => $user->email, 'password' => 'password', 'remember' => '1']);
        $this->get('/user/dashboard')->assertOk();

        $user->forceFill(['is_active' => false])->save();
        Auth::forgetGuards();

        $this->get('/user/dashboard')->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_admin_can_deactivate_filter_and_activate_a_user(): void
    {
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());

        $this->patch("/admin/users/{$user->id}/status", ['is_active' => false])->assertSessionHas('success');
        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertNotSame($oldRememberToken, $user->remember_token);

        $this->get('/admin/users?active=0')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.is_active', false));

        $this->patch("/admin/users/{$user->id}/status", ['is_active' => true]);
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_status_change_is_refused_for_yourself_other_roles_and_invalid_values(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();
        $user = User::factory()->create();

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/status", ['is_active' => false])->assertForbidden();
        $this->patch("/admin/users/{$user->id}/status", ['is_active' => 'suspended'])->assertSessionHasErrors('is_active');
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create())
            ->patch("/admin/users/{$user->id}/status", ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($user->fresh()->is_active);
    }
}
