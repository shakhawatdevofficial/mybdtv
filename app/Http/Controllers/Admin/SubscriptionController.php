<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Http\Resources\UserResource;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = $request->string('status')->toString();
        $status = in_array($status, ['active', 'upcoming', 'ended'], true) ? $status : '';

        $subscriptions = Subscription::query()
            ->with(['user:'.implode(',', UserResource::COLUMNS), 'order:id,number'])
            ->when($search !== '', fn ($query) => $query->whereHas('user', fn ($query) => $query->search($search)))
            ->when($status === 'active', fn ($query) => $query->active()->oldest('ends_at'))
            ->when($status === 'upcoming', fn ($query) => $query->remaining()->where('starts_at', '>', now()))
            ->when($status === 'ended', fn ($query) => $query->where(
                fn ($query) => $query->whereNotNull('replaced_at')->orWhere('ends_at', '<=', now()),
            ))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/subscriptions/index', [
            'subscriptions' => SubscriptionResource::collection($subscriptions),
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }
}
