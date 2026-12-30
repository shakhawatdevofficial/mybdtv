<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The time a paid order gives. Buying the same package again adds a subscription that starts when the last one ends,
 * and buying another package replaces the ones that are left. Request data is never passed to it.
 */
#[Unguarded]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'replaced_at' => null,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'replaced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function status(): string
    {
        return match (true) {
            $this->replaced_at !== null => 'replaced',
            $this->ends_at->isPast() => 'ended',
            $this->starts_at->isFuture() => 'upcoming',
            default => 'active',
        };
    }

    /**
     * Subscriptions with time left, including those that have not started yet.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function remaining(Builder $query): void
    {
        $query->whereNull('replaced_at')->where('ends_at', '>', now());
    }

    /**
     * Subscriptions that a viewer can use at this moment.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->remaining()->where('starts_at', '<=', now());
    }
}
