<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class UserCounts
{
    private const string CACHE_KEY = 'users.counts-by-role';

    /**
     * Get the number of users per role, including roles without users.
     *
     * @return array<string, int>
     */
    public function byRole(): array
    {
        return Cache::flexible(self::CACHE_KEY, [60, 300], function (): array {
            $counts = User::query()->toBase()
                ->selectRaw('role, count(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role');

            return collect(UserRole::cases())
                ->mapWithKeys(fn (UserRole $role): array => [$role->value => (int) $counts->get($role->value, 0)])
                ->all();
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
