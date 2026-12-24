<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class UserCounts
{
    /** How many days, including today, the sign-up history covers. */
    public const int HISTORY_DAYS = 14;

    private const string TOTALS_KEY = 'users.counts-by-role';

    private const string HISTORY_KEY = 'users.new-per-day';

    /**
     * Get the number of users per role, including roles without users.
     *
     * @return array<string, int>
     */
    public function byRole(): array
    {
        return Cache::flexible(self::TOTALS_KEY, [60, 300], fn (): array => $this->fillRoles(
            User::query()->toBase()
                ->selectRaw('role, count(*) as total')
                ->groupBy('role')
                ->pluck('total', 'role'),
        ));
    }

    /**
     * Get the new users per day and role, oldest day first, including days without any.
     *
     * @return list<array{date: string, roles: array<string, int>}>
     */
    public function newPerDay(): array
    {
        return Cache::flexible(self::HISTORY_KEY, [60, 300], function (): array {
            $firstDay = Carbon::today()->subDays(self::HISTORY_DAYS - 1);

            $days = User::query()->toBase()
                ->selectRaw('date(created_at) as day, role, count(*) as total')
                ->where('created_at', '>=', $firstDay)
                ->groupByRaw('date(created_at), role')
                ->get()
                ->groupBy('day');

            return collect(range(0, self::HISTORY_DAYS - 1))
                ->map(function (int $offset) use ($firstDay, $days): array {
                    $date = $firstDay->copy()->addDays($offset)->toDateString();

                    return [
                        'date' => $date,
                        'roles' => $this->fillRoles($days->get($date, collect())->pluck('total', 'role')),
                    ];
                })
                ->all();
        });
    }

    public function forget(): void
    {
        Cache::forget(self::TOTALS_KEY);
        Cache::forget(self::HISTORY_KEY);
    }

    /**
     * @param  Collection<string, int|string>  $counts
     * @return array<string, int>
     */
    private function fillRoles(Collection $counts): array
    {
        return collect(UserRole::cases())
            ->mapWithKeys(fn (UserRole $role): array => [$role->value => (int) $counts->get($role->value, 0)])
            ->all();
    }
}
