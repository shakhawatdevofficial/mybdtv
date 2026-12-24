<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Notifications\SignInDetailsChanged;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('account/profile', [
            'account' => UserResource::make($request->user())->resolve($request),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user()->fill($request->safe()->only(['name', 'email', 'phone']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $changesSignIn = $user->isDirty(['email', 'phone']);
        $user->save();

        if ($changesSignIn) {
            $user->notify(new SignInDetailsChanged('Your email or phone number was changed.'));
        }

        return back()->with('success', 'Your profile has been updated.');
    }
}
