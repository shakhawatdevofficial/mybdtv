<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AfterSignIn
{
    /**
     * Go to the dashboard, unless the visitor was sent to sign in while buying a package.
     */
    public static function redirect(Request $request, User $user): RedirectResponse
    {
        $intended = parse_url((string) $request->session()->pull('url.intended'));
        $path = $intended['path'] ?? '';

        if ($user->role === UserRole::User && str_starts_with($path, '/checkout/')) {
            return redirect($path.(isset($intended['query']) ? "?{$intended['query']}" : ''));
        }

        return to_route($user->role->dashboardRoute());
    }
}
