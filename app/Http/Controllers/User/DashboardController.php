<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\UserResource;
use App\Support\SubscriptionPlan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('user/dashboard', [
            'account' => UserResource::make($request->user())->resolve($request),
            'subscription' => SubscriptionPlan::current($request->user()),
            'orders' => OrderResource::collection($request->user()->orders()->latest('id')->limit(5)->get())->resolve($request),
        ]);
    }
}
