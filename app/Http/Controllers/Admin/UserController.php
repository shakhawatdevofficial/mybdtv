<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeUserStatus;
use App\Actions\DeleteUser;
use App\Actions\EndUserSessions;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\RoleChanged;
use App\Notifications\SignInDetailsChanged;
use App\Notifications\WelcomeUser;
use App\Support\UserCounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $role = $request->enum('role', UserRole::class);
        $isActive = $request->filled('active') ? $request->boolean('active') : null;

        $users = User::query()
            ->select(UserResource::COLUMNS)
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($isActive !== null, fn ($query) => $query->where('is_active', $isActive))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        if ($users->isEmpty() && $users->currentPage() > 1) {
            return redirect($users->url($users->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('admin/users/index', [
            'users' => UserResource::collection($users),
            'filters' => ['search' => $search, 'role' => $role->value ?? '', 'active' => $isActive === null ? '' : (string) (int) $isActive],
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
        $user->is_active = $request->boolean('is_active');
        $user->save();

        $user->notify(new WelcomeUser);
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
        ChangeUserStatus $changeUserStatus,
    ): RedirectResponse {
        $user->fill($request->safe()->only(['name', 'email', 'phone']));
        $user->role = $request->enum('role', UserRole::class);

        if ($request->filled('password')) {
            $user->password = $request->validated('password');
        }

        $hasNewRole = $user->isDirty('role');
        $hasNewSignIn = $user->isDirty(['email', 'phone', 'password']);
        $mustSignInAgain = $user->isDirty(['role', 'password']);
        $user->save();

        if ($hasNewRole) {
            $user->notify(new RoleChanged($user->role));
        }

        if ($hasNewSignIn) {
            $user->notify(new SignInDetailsChanged('An administrator changed your email, phone number or password.'));
        }

        $changeUserStatus->handle($user, $request->boolean('is_active'));

        if ($mustSignInAgain) {
            $endUserSessions->handle($user);
            $userCounts->forget();
        }

        return to_route('admin.users.index')->with('success', "{$user->name}'s account has been updated.");
    }

    /**
     * Admins cannot delete themselves, which also means at least one admin always remains.
     */
    public function destroy(Request $request, User $user, DeleteUser $deleteUser, UserCounts $userCounts): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $deleteUser->handle($user);
        $userCounts->forget();

        return back()->with('success', "{$user->name}'s account has been deleted.");
    }
}
