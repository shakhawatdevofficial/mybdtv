<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeUserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserStatusController extends Controller
{
    public function __invoke(UpdateUserStatusRequest $request, User $user, ChangeUserStatus $changeUserStatus): RedirectResponse
    {
        $changeUserStatus->handle($user, $request->boolean('is_active'));

        return back()->with('success', "{$user->name}'s account is now ".($user->is_active ? 'active.' : 'inactive.'));
    }
}
