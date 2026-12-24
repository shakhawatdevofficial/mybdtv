<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const int MAX_ATTEMPTS = 5;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['login' => 'email or phone'];
    }

    /**
     * Sign the user in, or fail with a message that does not reveal whether the account exists.
     * Only someone who knows the password learns that the account is inactive.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        [$field, $value] = $this->identifier();

        $isInactive = false;
        $mayEnter = function (User $user) use (&$isInactive): bool {
            $isInactive = ! $user->is_active;

            return $user->is_active;
        };
        $credentials = [$field => $value, 'password' => $this->validated('password')];

        if (! Auth::attemptWhen($credentials, $mayEnter, $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages(['login' => $isInactive ? User::INACTIVE_MESSAGE : __('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    /**
     * @return array{'email'|'phone', string}
     */
    private function identifier(): array
    {
        $login = trim($this->validated('login'));

        return str_contains($login, '@')
            ? ['email', Str::lower($login)]
            : ['phone', PhoneNumber::normalize($login)];
    }

    private function throttleKey(): string
    {
        return 'login:'.hash('sha256', $this->identifier()[1].'|'.$this->ip());
    }
}
