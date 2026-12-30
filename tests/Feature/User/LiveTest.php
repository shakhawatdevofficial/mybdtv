<?php

namespace Tests\Feature\User;

use App\Enums\ChannelPricing;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LiveTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewer = User::factory()->create();
        $this->actingAs($this->viewer);
    }

    private function paidChannel(Package ...$packages): Channel
    {
        $channel = Channel::factory()->create(['pricing' => ChannelPricing::Paid]);
        $channel->packages()->attach(array_column($packages, 'id'));

        return $channel;
    }

    private function assertCanWatch(Channel $channel, bool $isAllowed): void
    {
        $this->get("/user/live/{$channel->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('user/live')
            ->where('channel.id', $channel->id)
            ->where('channel.stream_url', fn (?string $url): bool => $isAllowed ? str_starts_with($url, '/user/stream?t=') : $url === null));
    }

    public function test_free_channel_is_open_to_every_viewer(): void
    {
        $this->assertCanWatch(Channel::factory()->create(['pricing' => ChannelPricing::Free]), true);
    }

    public function test_paid_channel_needs_a_running_package_that_has_it(): void
    {
        [$basic, $premium] = [Package::factory()->create(), Package::factory()->create(['name' => 'Premium'])];
        $inBasic = $this->paidChannel($basic, $premium);
        $inPremium = $this->paidChannel($premium);
        $this->assertCanWatch($inBasic, false);

        $subscription = Subscription::factory()->for($this->viewer)->create(['package_id' => $basic->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay()]);
        $this->assertCanWatch($inBasic, true);
        $this->assertCanWatch($inPremium, false);
        $this->get("/user/live/{$inPremium->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('packageChannelIds', [$inBasic->id])->has('channel.packages', 1)->where('channel.packages.0.name', 'Premium'));

        $subscription->update(['replaced_at' => now()]);
        $this->assertCanWatch($inBasic, false);
        $subscription->update(['replaced_at' => null]);
        $this->travel(2)->days();
        $this->assertCanWatch($inBasic, false);
    }

    public function test_the_channel_list_never_has_a_streaming_url(): void
    {
        $channel = Channel::factory()->create();

        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('channels', 1)
            ->where('channels.0', ['id' => $channel->id, 'name' => $channel->name, 'logo_url' => null, 'category_id' => $channel->channel_category_id, 'is_paid' => false]));
    }

    public function test_player_starts_with_an_open_channel_and_then_the_last_one(): void
    {
        $this->paidChannel();
        $open = Channel::factory()->create();
        $other = Channel::factory()->create();
        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page->where('channel.id', $open->id));

        $this->get("/user/live/{$other->id}")->assertOk();
        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page->where('channel.id', $other->id));

        $other->update(['is_active' => false]);
        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page->where('channel.id', $open->id)->has('channels', 2));
        $this->get("/user/live/{$other->id}")->assertNotFound();
    }

    public function test_player_opens_without_any_channel(): void
    {
        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page->where('channel', null)->has('channels', 0));
    }

    public function test_favorites_belong_to_one_viewer(): void
    {
        [$first, $second, $hidden] = [Channel::factory()->create(), Channel::factory()->create(), Channel::factory()->create(['is_active' => false])];

        $this->put("/user/favorites/{$first->id}")->assertRedirect();
        $this->put("/user/favorites/{$first->id}")->assertRedirect();
        $this->travel(1)->minutes();
        $this->put("/user/favorites/{$second->id}")->assertRedirect();
        $this->put("/user/favorites/{$hidden->id}")->assertNotFound();
        $this->get('/user/favorites')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('user/favorites')->has('channels', 2)->where('channels.0.id', $second->id));

        $this->delete("/user/favorites/{$first->id}")->assertRedirect();
        $this->get('/user/live')->assertInertia(fn (AssertableInertia $page) => $page->where('favoriteIds', [$second->id]));

        $this->actingAs(User::factory()->create())->get('/user/favorites')->assertInertia(fn (AssertableInertia $page) => $page->has('channels', 0));
    }

    public function test_guest_returns_to_the_channel_after_signing_in(): void
    {
        $channel = Channel::factory()->create();
        $this->post('/logout');

        $this->get("/user/live/{$channel->id}")->assertRedirect('/login');
        $this->post('/login', ['login' => $this->viewer->email, 'password' => 'password'])->assertRedirect("/user/live/{$channel->id}");
    }

    public function test_only_viewers_open_the_player(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());

        $this->get('/user/live')->assertForbidden();
        $this->get('/user/favorites')->assertForbidden();
    }
}
