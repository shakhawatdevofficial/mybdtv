<?php

namespace Tests\Feature;

use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Package;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_shows_active_records_only_and_never_a_stream_url(): void
    {
        $news = ChannelCategory::factory()->create(['name' => 'News']);
        $hidden = ChannelCategory::factory()->create(['is_active' => false]);
        Channel::factory()->for($news, 'category')->create(['name' => 'NTV', 'stream_url' => 'https://secret.test/live.m3u8']);
        Channel::factory()->for($news, 'category')->create(['name' => 'Off', 'is_active' => false]);
        Channel::factory()->for($hidden, 'category')->create(['name' => 'Hidden']);
        Channel::factory()->for($news, 'category')->create(['name' => 'Star', 'is_featured' => true]);
        Package::factory()->create(['name' => 'Basic']);
        Package::factory()->create(['is_active' => false]);

        $this->get('/')->assertOk()->assertDontSee('secret.test')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('home')
            ->where('channels', fn ($channels) => $channels->pluck('name')->all() === ['Star', 'NTV'])
            ->where('categories', fn ($categories) => $categories->pluck('name')->all() === ['News'])
            ->where('packages', fn ($packages) => $packages->pluck('name')->all() === ['Basic'])
        );
    }

    public function test_home_page_follows_a_change_at_once(): void
    {
        $package = Package::factory()->create(['price' => 200]);
        $channel = Channel::factory()->create();
        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('packages.0.price', 200)->has('channels', 1));

        $package->update(['price' => 300]);
        $channel->category->update(['is_active' => false]);

        $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->where('packages.0.price', 300)->has('channels', 0));
    }

    public function test_channel_page_loads_fifty_at_a_time(): void
    {
        $category = ChannelCategory::factory()->create();
        Channel::factory()->count(55)->for($category, 'category')->create();

        $this->get('/channels')->assertInertia(fn (AssertableInertia $page) => $page->component('channels')->has('channels.data', 50));
        $this->get('/channels?page=2')->assertInertia(fn (AssertableInertia $page) => $page->has('channels.data', 5)
            ->has('channels.data.0', fn (AssertableInertia $channel) => $channel->hasAll(['id', 'name', 'logo_url'])));
    }

    public function test_channel_page_can_show_one_active_category(): void
    {
        $news = ChannelCategory::factory()->create(['name' => 'News']);
        Channel::factory()->for($news, 'category')->create(['name' => 'NTV']);
        Channel::factory()->create();
        ChannelCategory::factory()->create(['name' => 'Secret', 'is_active' => false]);

        $this->get('/channels?category=news')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('channels.data', 1)->where('channels.data.0.name', 'NTV')->where('currentCategory', 'news'));
        $this->get('/channels?category=secret')->assertNotFound();
        $this->get('/channels?category=unknown')->assertNotFound();
    }
}
