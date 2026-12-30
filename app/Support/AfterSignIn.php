<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AfterSignIn
{
    /**
     * Go to the dashboard, unless the visitor was sent to sign in while buying a package or opening a channel.
     */
    public static function redirect(Request $request, User $user): RedirectResponse
    {
        $intended = parse_url((string) $request->session()->pull('url.intended'));
        $path = $intended['path'] ?? '';

        if ($user->role === UserRole::User && Str::startsWith($path, ['/checkout/', '/user/live/'])) {
            return redirect($path.(isset($intended['query']) ? "?{$intended['query']}" : ''));
        }

        return to_route($user->role->dashboardRoute());
    }
}
