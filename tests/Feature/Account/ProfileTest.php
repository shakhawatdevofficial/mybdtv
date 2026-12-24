<?php

namespace Tests\Feature\Account;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_can_be_changed_without_the_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch('/account/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => $user->phone, 'role' => 'admin'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame(UserRole::User, $user->role);
    }

    public function test_changing_the_email_or_phone_needs_the_current_password(): void
    {
        $user = User::factory()->create(['email' => 'old@example.com', 'phone' => '01712345678']);
        $this->actingAs($user);

        $this->patch('/account/profile', ['name' => 'A', 'email' => 'new@example.com', 'phone' => '01712345678'])
            ->assertSessionHasErrors('current_password');
        $this->patch('/account/profile', ['name' => 'A', 'email' => 'old@example.com', 'phone' => '01812345678', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame('old@example.com', $user->fresh()->email);

        $this->patch('/account/profile', ['name' => 'A', 'email' => 'new@example.com', 'phone' => '01812345678', 'current_password' => 'password'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertSame('01812345678', $user->phone);
        $this->assertNull($user->email_verified_at);
    }
}
