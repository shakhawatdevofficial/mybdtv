<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EndUserSessions
{
    /**
     * Sign the user out everywhere. Other session drivers cannot look sessions up by user, but stay safe:
     * the role is read on every request and AuthenticateSession rejects sessions with an old password.
     */
    public function handle(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->getKey())
                ->delete();
        }
    }
}
