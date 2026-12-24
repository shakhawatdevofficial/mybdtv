<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;

class DeleteUser
{
    public function __construct(private EndUserSessions $endUserSessions) {}

    /**
     * Delete the account with everything that belongs to it: sessions, reset links, notifications and the photo.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->endUserSessions->handle($user);
            Password::deleteToken($user);
            $user->notifications()->delete();
            $user->delete();
        });

        if ($user->photo !== null) {
            Storage::disk('public')->delete($user->photo);
        }
    }
}
