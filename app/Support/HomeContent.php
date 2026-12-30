<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Package;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * What visitors see on the home page. It is kept in the cache, and forgotten as soon as an admin changes something.
 */
class HomeContent
{
    /** The number goes up whenever the content gets other fields, so that a new version never reads old content. */
    private const string CACHE_KEY = 'home-content-3';

    private const int CACHE_SECONDS = 600;

    /** The full list has its own page. */
    private const int CHANNELS = 24;

    /**
     * @return array{channels: list<array<string, mixed>>, categories: list<array<string, mixed>>, packages: list<array<string, mixed>>}
     */
    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn (): array => [
            'channels' => self::channels(),
            'categories' => self::categories(),
            'packages' => self::packages(),
        ]);
    }

    public static function forgetWhenChanged(): void
    {
        foreach ([Channel::class, ChannelCategory::class, Package::class] as $model) {
            $model::saved(fn () => self::forget());
            $model::deleted(fn () => self::forget());
        }
    }

    /**
     * Featured channels come first.
     *
     * @return list<array<string, mixed>>
     */
    private static function channels(): array
    {
        return Channel::query()
            ->visible()
            ->orderByDesc('is_featured')
            ->ordered()
            ->limit(self::CHANNELS)
            ->get(Channel::PUBLIC_COLUMNS)
            ->map(fn (Channel $channel): array => $channel->toPublicArray())
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function categories(): array
    {
        return ChannelCategory::query()
            ->where('is_active', true)
            ->ordered()
            ->get(['id', 'name', 'slug', 'image'])
            ->map(fn (ChannelCategory $category): array => [
                'name' => $category->name,
                'slug' => $category->slug,
                'image_url' => $category->imageUrl(),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function packages(): array
    {
        return Package::query()
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(fn (Package $package): array => $package->only([
                'id', 'name', 'slug', 'description', 'price', 'months', 'channel_count', 'device_count', 'features', 'is_featured',
            ]))
            ->all();
    }

    /**
     * Waits for the end of a transaction, or another visitor could put the old content back in the cache.
     */
    private static function forget(): void
    {
        DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
    }
}
