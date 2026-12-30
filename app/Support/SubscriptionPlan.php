<?php

namespace App\Support;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Works out when a package would run for a customer. The checkout shows it, and a paid order uses the same rules.
 */
final readonly class SubscriptionPlan
{
    /**
     * @param  Collection<int, Subscription>  $replaced  the subscriptions of another package that end at once
     */
    private function __construct(public Carbon $startsAt, public Carbon $endsAt, public Collection $replaced) {}

    public static function for(User $customer, ?int $packageId, int $months): self
    {
        [$same, $others] = $customer->subscriptions()->remaining()->get()
            ->partition(fn (Subscription $subscription): bool => $packageId !== null && $subscription->package_id === $packageId);

        $startsAt = ($same->max('ends_at') ?? now())->copy();

        return new self($startsAt, $startsAt->copy()->addMonthsNoOverflow($months), $others->values());
    }

    /**
     * Get what the customer has right now, with the time of renewals added up.
     *
     * @return array{package_name: string, package_slug: string|null, starts_at: string, ends_at: string, days_left: int, percent_left: int}|null
     */
    public static function current(User $customer): ?array
    {
        $remaining = $customer->subscriptions()->remaining()->with('order.package')->oldest('starts_at')->get();
        $first = $remaining->first();

        if ($first === null) {
            return null;
        }

        $endsAt = $remaining->max('ends_at');
        $package = $first->order->package;

        return [
            'package_name' => $first->package_name,
            'package_slug' => $package?->is_active ? $package->slug : null,
            'starts_at' => $first->starts_at->format('d M Y'),
            'ends_at' => $endsAt->format('d M Y, h:i A'),
            'days_left' => (int) ceil(now()->diffInDays($endsAt)),
            'percent_left' => (int) round(now()->diffInSeconds($endsAt) / max(1, $first->starts_at->diffInSeconds($endsAt)) * 100),
        ];
    }

    /**
     * How many days of another package the customer gives up.
     */
    public function lostDays(): int
    {
        return $this->replaced->isEmpty() ? 0 : (int) ceil(now()->diffInDays($this->replaced->max('ends_at')));
    }
}
