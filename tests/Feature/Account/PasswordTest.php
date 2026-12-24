<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_change_their_password_and_stays_signed_in(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->put('/account/password', [
            'current_password' => 'password',
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('changed123', $user->fresh()->password));
        $this->get('/account/password')->assertOk();
    }

    public function test_session_opened_with_the_old_password_is_ended(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->get('/user/dashboard')->assertOk();

        User::query()->sole()->update(['password' => 'changed123']);
        Auth::forgetGuards();

        $this->get('/user/dashboard')->assertRedirect('/login');
    }

    public function test_wrong_current_password_is_refused(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/account/password', [
            'current_password' => 'wrong',
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
