<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function identifiers(): array
    {
        return [
            'email' => ['viewer@example.com'],
            'email in capitals' => ['Viewer@Example.com'],
            'phone' => ['01712345678'],
            'phone with country code' => ['+880 1712-345678'],
        ];
    }

    #[DataProvider('identifiers')]
    public function test_user_can_sign_in_with_email_or_phone(string $login): void
    {
        $user = User::factory()->create(['email' => 'viewer@example.com', 'phone' => '01712345678']);

        $this->post('/login', ['login' => $login, 'password' => 'password'])->assertRedirect('/user/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_signing_in_changes_the_session_id(): void
    {
        $user = User::factory()->create();
        $this->get('/login');
        $sessionId = session()->getId();

        $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertNotSame($sessionId, session()->getId());
    }

    public function test_wrong_password_and_unknown_account_give_the_same_message(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors(['login' => __('auth.failed')]);
        $this->post('/login', ['login' => 'nobody@example.com', 'password' => 'wrong'])
            ->assertSessionHasErrors(['login' => __('auth.failed')]);

        $this->assertGuest();
    }

    public function test_correct_password_is_refused_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['login' => $user->email, 'password' => 'wrong']);
        }

        $this->post('/login', ['login' => $user->email, 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_one_address_cannot_try_many_accounts(): void
    {
        foreach (range(1, 30) as $attempt) {
            $this->post('/login', ['login' => "nobody{$attempt}@example.com", 'password' => 'wrong'])
                ->assertSessionHasErrors('login');
        }

        $this->from('/login')->post('/login', ['login' => 'nobody31@example.com', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHas('error');
    }

    public function test_signed_in_user_is_sent_from_the_login_page_to_their_dashboard(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create())
            ->get('/login')
            ->assertRedirect('/reseller/dashboard');
    }

    public function test_user_can_sign_out(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_pages_receive_only_the_needed_user_details(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('auth.user', fn (AssertableInertia $user) => $user
                ->hasAll(['name', 'email', 'role', 'role_label', 'photo_url', 'dashboard_url'])));
    }
}
