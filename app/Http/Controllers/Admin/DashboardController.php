<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\MailSetting;
use App\Models\User;
use App\Support\UserCounts;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, UserCounts $userCounts): Response
    {
        $recentUsers = User::query()->select(UserResource::COLUMNS)->latest('id')->limit(6)->get();

        return Inertia::render('admin/dashboard', [
            'userCounts' => $userCounts->byRole(),
            'newUsers' => $userCounts->newPerDay(),
            'isMailConfigured' => MailSetting::query()->exists(),
            'roles' => UserRole::options(),
            'recentUsers' => UserResource::collection($recentUsers)->resolve($request),
        ]);
    }
}
