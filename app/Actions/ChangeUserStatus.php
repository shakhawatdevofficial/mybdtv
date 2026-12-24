<?php

namespace App\Actions;

use App\Models\User;

class ChangeUserStatus
{
    public function __construct(private EndUserSessions $endUserSessions) {}

    /**
     * Deactivating a user also signs them out everywhere.
     */
    public function handle(User $user, bool $isActive): void
    {
        if ($user->is_active === $isActive) {
            return;
        }

        $user->is_active = $isActive;
        $user->save();

        if (! $isActive) {
            $this->endUserSessions->handle($user);
        }
    }
}
