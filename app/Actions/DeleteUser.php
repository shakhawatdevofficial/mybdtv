<?php

namespace App\Actions;

use App\Models\SupportImage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;

class DeleteUser
{
    public function __construct(private EndUserSessions $endUserSessions) {}

    /**
     * Delete the account with everything that belongs to it: sessions, reset links, notifications, support tickets and pictures.
     */
    public function handle(User $user): void
    {
        $ticketImages = SupportImage::pathsOf(['user_id' => $user->id]);

        DB::transaction(function () use ($user): void {
            $this->endUserSessions->handle($user);
            Password::deleteToken($user);
            $user->notifications()->delete();
            $user->delete();
        });

        SupportImage::deleteFiles($ticketImages);

        if ($user->photo !== null) {
            Storage::disk('public')->delete($user->photo);
        }
    }
}
