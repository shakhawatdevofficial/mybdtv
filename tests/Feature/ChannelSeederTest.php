<?php

namespace Tests\Feature;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Models\ChannelCategory;
use Database\Seeders\ChannelSeeder;
use Database\Seeders\PlaylistChannelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChannelSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_every_category_and_channel_is_complete(): void
    {
        $this->seed(PlaylistChannelSeeder::class);

        $categories = ChannelCategory::query()->withCount('channels')->get();
        $channels = Channel::query()->get();

        $this->assertCount(14, $categories);
        $this->assertGreaterThan(1000, $channels->count());
        $this->assertSame($channels->count(), $channels->pluck('slug')->unique()->count());
        $this->assertSame($channels->count(), $channels->pluck('stream_url')->unique()->count());
        $this->assertSame(range(1, $channels->count()), $channels->pluck('sort_order')->sort()->values()->all());
        $this->assertTrue($channels->contains('is_featured', true));

        foreach ($categories as $category) {
            $this->assertGreaterThan(0, $category->channels_count, $category->name);
            Storage::disk('public')->assertExists($category->image);
        }

        foreach ($channels as $channel) {
            $this->assertMatchesRegularExpression('#^https?://\S+\.m3u8(\?\S*)?$#i', $channel->stream_url, $channel->name);
            $this->assertSame(ChannelPricing::Free, $channel->pricing);
        }

        Storage::disk('public')->assertExists($channels->pluck('logo')->filter()->all());
    }

    public function test_running_twice_adds_nothing_and_keeps_changes_made_by_an_admin(): void
    {
        $category = ChannelCategory::factory()->create(['name' => 'News', 'is_featured' => false]);
        $channel = Channel::factory()->for($category, 'category')->create(['name' => 'TRT World', 'stream_url' => 'https://example.com/own.m3u8']);
        $ownChannel = Channel::factory()->for($category, 'category')->create(['name' => 'Our Own Channel']);

        $this->seed(PlaylistChannelSeeder::class);
        $totalChannels = Channel::query()->count();
        $totalFiles = count(Storage::disk('public')->allFiles());

        $this->seed(PlaylistChannelSeeder::class);

        $this->assertDatabaseCount('channels', $totalChannels);
        $this->assertDatabaseCount('channel_categories', 14);
        $this->assertCount($totalFiles, Storage::disk('public')->allFiles());
        $this->assertFalse($category->refresh()->is_featured);
        $this->assertSame('https://example.com/own.m3u8', $channel->refresh()->stream_url);
        $this->assertModelExists($ownChannel);
    }

    public function test_both_channel_seeders_work_together(): void
    {
        $this->seed(ChannelSeeder::class);
        $this->assertDatabaseCount('channels', 603);
        Storage::disk('public')->assertExists(Channel::query()->whereNotNull('logo')->pluck('logo')->all());

        $this->seed(PlaylistChannelSeeder::class);
        $total = Channel::query()->count();
        $this->assertGreaterThan(1300, $total);

        $this->seed([ChannelSeeder::class, PlaylistChannelSeeder::class]);
        $this->assertDatabaseCount('channels', $total);
        $this->assertDatabaseCount('channel_categories', 14);
    }
}
