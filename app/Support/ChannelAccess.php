<?php

namespace App\Support;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Which channels a viewer may watch: the free ones, and the paid ones of the package that runs right now.
 */
final readonly class ChannelAccess
{
    /**
     * @param  list<int>  $packageIds
     */
    private function __construct(private array $packageIds) {}

    public static function of(User $viewer): self
    {
        return new self($viewer->subscriptions()->active()->whereNotNull('package_id')->distinct()->pluck('package_id')->all());
    }

    public function allows(Channel $channel): bool
    {
        return $channel->pricing === ChannelPricing::Free
            || ($this->packageIds !== [] && $channel->packages()->whereKey($this->packageIds)->exists());
    }

    /**
     * Get the channels that the package opens.
     *
     * @return list<int>
     */
    public function packageChannelIds(): array
    {
        return $this->packageIds === []
            ? []
            : DB::table('channel_package')->whereIn('package_id', $this->packageIds)->distinct()->pluck('channel_id')->all();
    }

    /**
     * Get the channel to start with.
     */
    public function firstChannel(): ?Channel
    {
        return Channel::query()
            ->visible()
            ->where(fn (Builder $query) => $query
                ->where('pricing', ChannelPricing::Free)
                ->orWhereHas('packages', fn (Builder $query) => $query->whereKey($this->packageIds)))
            ->orderByDesc('is_featured')
            ->ordered()
            ->first() ?? Channel::query()->visible()->ordered()->first();
    }
}
