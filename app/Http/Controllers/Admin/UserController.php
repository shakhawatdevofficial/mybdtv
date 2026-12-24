<?php

namespace App\Http\Controllers\Admin;

use App\Actions\EndUserSessions;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\UserCounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $role = $request->enum('role', UserRole::class);

        $users = User::query()
            ->select(UserResource::COLUMNS)
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => UserResource::collection($users),
            'filters' => ['search' => $search, 'role' => $role?->value ?? ''],
            'roles' => UserRole::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/create', ['roles' => UserRole::options()]);
    }

    public function store(StoreUserRequest $request, UserCounts $userCounts): RedirectResponse
    {
        $user = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $user->role = $request->enum('role', UserRole::class);
        $user->save();

        $userCounts->forget();

        return to_route('admin.users.index')->with('success', "{$user->name}'s account has been created.");
    }

    public function edit(Request $request, User $user): Response|RedirectResponse
    {
        if ($user->is($request->user())) {
            return to_route('account.profile.edit');
        }

        return Inertia::render('admin/users/edit', [
            'user' => UserResource::make($user)->resolve($request),
            'roles' => UserRole::options(),
        ]);
    }

    public function update(
        UpdateUserRequest $request,
        User $user,
        UserCounts $userCounts,
        EndUserSessions $endUserSessions,
    ): RedirectResponse {
        $user->fill($request->safe()->only(['name', 'email', 'phone']));
        $user->role = $request->enum('role', UserRole::class);

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $mustSignInAgain = $user->isDirty(['role', 'password']);
        $user->save();

        if ($mustSignInAgain) {
            $endUserSessions->handle($user);
            $userCounts->forget();
        }

        return to_route('admin.users.index')->with('success', "{$user->name}'s account has been updated.");
    }
}
