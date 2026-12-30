<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Notifications\NewUserRegistered;
use App\Notifications\WelcomeUser;
use App\Support\AfterSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->validated());

        $user->notify(new WelcomeUser);
        Notification::send(User::query()->where('role', UserRole::Admin)->get(), new NewUserRegistered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return AfterSignIn::redirect($request, $user);
    }
}
