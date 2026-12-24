<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Notifications\SignInDetailsChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class PasswordController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('account/password');
    }

    /**
     * Changing the password signs out every other device through the AuthenticateSession middleware.
     */
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $password = $request->validated('password');

        $request->user()->update(['password' => $password]);
        Auth::logoutOtherDevices($password);
        $request->session()->regenerate();
        $request->user()->notify(new SignInDetailsChanged('Your password was changed.'));

        return back()->with('success', 'Your password has been changed. Other devices have been signed out.');
    }
}
