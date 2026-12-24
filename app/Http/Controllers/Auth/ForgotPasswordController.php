<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ForgotPasswordController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('auth/forgot-password');
    }

    /**
     * Send the link after responding, so neither the message nor the timing reveals whether the account exists.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = Str::lower($request->validated('email'));

        defer(fn () => Password::sendResetLink(['email' => $email]));

        return back()->with('success', 'If an account uses this email, a password reset link is on its way.');
    }
}
