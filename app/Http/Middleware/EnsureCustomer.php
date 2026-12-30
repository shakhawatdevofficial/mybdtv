<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only viewers buy packages. The others are told why, instead of seeing an error page.
 */
class EnsureCustomer
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $role = $request->user()->role;

        return $role === UserRole::User
            ? $next($request)
            : to_route($role->dashboardRoute())->with('error', "Packages are for user accounts. You are signed in as {$role->label()}.");
    }
}
