<?php

namespace App\Http\Controllers\Auth;

use App\Actions\EndUserSessions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Notifications\SignInDetailsChanged;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token): Response
    {
        return Inertia::render('auth/reset-password', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function store(ResetPasswordRequest $request, EndUserSessions $endUserSessions): RedirectResponse
    {
        $credentials = $request->safe()->only(['token', 'email', 'password']);
        $credentials['email'] = Str::lower($credentials['email']);

        $status = Password::reset($credentials, function (User $user, string $password) use ($endUserSessions): void {
            $user->update(['password' => $password]);
            $endUserSessions->handle($user);

            event(new PasswordReset($user));
            $user->notify(new SignInDetailsChanged('Your password was reset with an email link.'));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => 'This reset link is invalid or has expired. Please request a new one.',
            ]);
        }

        return to_route('login')->with('success', 'Your password has been reset. You can sign in now.');
    }
}
