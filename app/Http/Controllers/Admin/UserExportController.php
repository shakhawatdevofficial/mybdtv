<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CsvFile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserExportController extends Controller
{
    private const array COLUMNS = ['name', 'email', 'phone', 'role', 'status', 'joined'];

    /**
     * An unknown filter is refused, because ignoring it would export more people than asked for.
     */
    public function __invoke(Request $request): StreamedResponse
    {
        $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'active' => ['nullable', 'boolean'],
        ]);

        $role = $request->enum('role', UserRole::class);
        $isActive = $request->filled('active') ? $request->boolean('active') : null;

        $users = User::query()
            ->select(['id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at'])
            ->when($role, fn ($query) => $query->where('role', $role))
            ->when($isActive !== null, fn ($query) => $query->where('is_active', $isActive))
            ->lazyByIdDesc(500);

        $name = collect(['users', $role?->value, match ($isActive) {
            true => 'active',
            false => 'inactive',
            null => null,
        }, now()->format('Y-m-d')])->filter()->implode('-');

        return response()->streamDownload(
            fn () => CsvFile::output(self::COLUMNS, $users->map($this->row(...))),
            "{$name}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * The phone gets a dash, or Excel would read it as a number and drop the first zero.
     *
     * @return list<string>
     */
    private function row(User $user): array
    {
        return [
            $user->name,
            $user->email,
            substr_replace($user->phone, '-', 5, 0),
            $user->role->label(),
            $user->is_active ? 'Active' : 'Inactive',
            $user->created_at->format('Y-m-d'),
        ];
    }
}
