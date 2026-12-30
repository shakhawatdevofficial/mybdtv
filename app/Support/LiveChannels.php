<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\ChannelCategory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Every channel a viewer can choose from. All viewers share one cached list, so opening the player costs few queries.
 * It never decides who may watch: ChannelAccess does that with fresh data.
 */
class LiveChannels
{
    private const string CACHE_KEY = 'live-channels-1';

    private const int CACHE_SECONDS = 600;

    /**
     * @return array{channels: list<array{id: int, name: string, logo_url: string|null, category_id: int, is_paid: bool}>, categories: list<array{id: int, name: string}>}
     */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => [
            'channels' => Channel::query()
                ->visible()
                ->ordered()
                ->get([...Channel::PUBLIC_COLUMNS, 'channel_category_id'])
                ->map(fn (Channel $channel): array => [
                    ...$channel->toPublicArray(),
                    'category_id' => $channel->channel_category_id,
                ])
                ->all(),
            'categories' => ChannelCategory::query()
                ->where('is_active', true)
                ->whereHas('channels', fn ($query) => $query->where('is_active', true))
                ->ordered()
                ->get(['id', 'name'])
                ->map(fn (ChannelCategory $category): array => $category->only(['id', 'name']))
                ->all(),
        ]);
    }

    public static function forgetWhenChanged(): void
    {
        foreach ([Channel::class, ChannelCategory::class] as $model) {
            $model::saved(fn () => self::forget());
            $model::deleted(fn () => self::forget());
        }
    }

    /**
     * Waits for the end of a transaction, or another viewer could put the old list back in the cache.
     */
    public static function forget(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
    }
}
