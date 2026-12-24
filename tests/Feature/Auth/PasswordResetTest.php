<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_without_revealing_whether_the_account_exists(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        $knownMessage = session('success');
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();

        $this->assertNotNull($knownMessage);
        $this->assertSame($knownMessage, session('success'));
        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_one_email_can_only_be_requested_three_times_a_minute(): void
    {
        foreach (range(1, 3) as $attempt) {
            $this->post('/forgot-password', ['email' => 'viewer@example.com'])->assertSessionHas('success');
        }

        $this->post('/forgot-password', ['email' => 'viewer@example.com'])->assertSessionHas('error');
    }

    public function test_password_can_be_reset_once_with_a_valid_link(): void
    {
        $user = User::factory()->create();
        $oldRememberToken = $user->remember_token;
        $details = [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ];

        $this->post('/reset-password', $details)->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('changed123', $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->post('/reset-password', $details)->assertSessionHasErrors('email');
    }

    public function test_wrong_token_is_refused(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => 'wrong',
            'email' => $user->email,
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
