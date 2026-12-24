<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [
            'name' => 'New Viewer',
            'email' => 'new@example.com',
            'phone' => '01812345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            ...$overrides,
        ];
    }

    public function test_visitor_can_register_and_is_signed_in(): void
    {
        $this->post('/register', $this->details(['email' => 'New@Example.com', 'phone' => '+8801812345678']))
            ->assertRedirect('/user/dashboard');

        $user = User::query()->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->is_active);
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('01812345678', $user->phone);
        $this->assertNotSame('secret123', $user->password);
    }

    public function test_visitor_cannot_choose_their_own_role(): void
    {
        $this->post('/register', $this->details(['role' => 'admin']));

        $this->assertSame(UserRole::User, User::query()->sole()->role);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidDetails(): array
    {
        return [
            'email already used' => [['email' => 'TAKEN@example.com'], 'email'],
            'phone already used in another format' => [['phone' => '+880 1912-345678'], 'phone'],
            'landline number' => [['phone' => '0212345678'], 'phone'],
            'foreign number' => [['phone' => '+14155552671'], 'phone'],
            'Indian number' => [['phone' => '+919812345678'], 'phone'],
            'ten digits' => [['phone' => '0181234567'], 'phone'],
            'twelve digits' => [['phone' => '018123456789'], 'phone'],
            'operator code that does not exist' => [['phone' => '01212345678'], 'phone'],
            'phone as a list' => [['phone' => ['01812345678']], 'phone'],
            'short password' => [['password' => 'abc123', 'password_confirmation' => 'abc123'], 'password'],
            'password without a number' => [['password' => 'onlyletters', 'password_confirmation' => 'onlyletters'], 'password'],
            'password not confirmed' => [['password_confirmation' => 'different1'], 'password'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidDetails')]
    public function test_invalid_details_are_refused(array $overrides, string $field): void
    {
        User::factory()->create(['email' => 'taken@example.com', 'phone' => '01912345678']);

        $this->post('/register', $this->details($overrides))->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }
}
