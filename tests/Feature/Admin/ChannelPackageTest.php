<?php

namespace Tests\Feature\Admin;

use App\Enums\ChannelPricing;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ChannelPackageTest extends TestCase
{
    use RefreshDatabase;

    private Package $basic;

    private Package $premium;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basic = Package::factory()->create(['name' => 'Basic']);
        $this->premium = Package::factory()->create(['name' => 'Premium']);
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function set(array $details, string $query = ''): TestResponse
    {
        return $this->postJson("/admin/channels/packages{$query}", ['is_all' => false, 'channels' => [], 'mode' => 'add', 'packages' => [], 'make_paid' => false, ...$details]);
    }

    /**
     * @return list<string>
     */
    private function packagesOf(Channel $channel): array
    {
        return $channel->packages()->orderBy('packages.id')->pluck('name')->all();
    }

    public function test_channel_form_saves_its_packages(): void
    {
        $details = [
            'name' => 'Somoy TV', 'channel_category_id' => ChannelCategory::factory()->create()->id, 'stream_url' => 'https://stream.example.com/a.m3u8',
            'pricing' => 'paid', 'is_active' => '1', 'is_featured' => '0', 'sort_order' => '', 'has_packages' => '1',
        ];

        $this->post('/admin/channels', [...$details, 'packages' => [$this->basic->id, $this->premium->id]])->assertSessionHasNoErrors();
        $channel = Channel::sole();
        $this->assertSame(['Basic', 'Premium'], $this->packagesOf($channel));
        $this->get("/admin/channels/{$channel->id}/edit")->assertInertia(fn (AssertableInertia $page) => $page->has('channel.packages', 2)->has('packages', 2));

        $this->put("/admin/channels/{$channel->id}", [...$details, 'packages' => [999]])->assertSessionHasErrors('packages.0');
        $this->put("/admin/channels/{$channel->id}", $details)->assertSessionHasNoErrors();
        $this->assertSame([], $this->packagesOf($channel));
    }

    public function test_many_channels_get_and_lose_packages_together(): void
    {
        [$first, $second, $other] = Channel::factory(3)->create(['pricing' => ChannelPricing::Free]);
        $first->packages()->attach($this->basic);
        $chosen = ['channels' => [$first->id, $second->id]];

        $this->set([...$chosen, 'packages' => [$this->basic->id, $this->premium->id], 'make_paid' => true])->assertSessionHas('success', '2 channels updated.');
        $this->assertSame([['Basic', 'Premium'], ['Basic', 'Premium'], []], array_map($this->packagesOf(...), [$first, $second, $other]));
        $this->assertSame([ChannelPricing::Paid, ChannelPricing::Free], [$second->fresh()->pricing, $other->fresh()->pricing]);

        $this->set([...$chosen, 'mode' => 'remove', 'packages' => [$this->basic->id]]);
        $this->assertSame([['Premium'], ['Premium']], array_map($this->packagesOf(...), [$first, $second]));

        $this->set(['channels' => [$first->id], 'mode' => 'replace', 'packages' => [$this->basic->id]]);
        $this->set(['channels' => [$second->id], 'mode' => 'replace']);
        $this->assertSame([['Basic'], []], array_map($this->packagesOf(...), [$first, $second]));
    }

    public function test_all_matching_channels_can_be_changed_at_once(): void
    {
        $news = ChannelCategory::factory()->create();
        Channel::factory(25)->for($news, 'category')->create();
        $sports = Channel::factory()->create();

        $this->set(['is_all' => true, 'packages' => [$this->basic->id]], "?category={$news->id}")->assertSessionHas('success', '25 channels updated.');

        $this->assertSame([25, []], [$this->basic->channels()->count(), $this->packagesOf($sports)]);
        $this->get("/admin/channels?package={$this->basic->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('channels.meta.total', 25)->where('channels.data.0.packages.0.name', 'Basic'));
        $this->get('/admin/channels?package=none')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('channels.meta.total', 1)->where('filters.package', 'none'));
    }

    public function test_incomplete_changes_are_refused(): void
    {
        $channel = Channel::factory()->create();

        $this->set(['packages' => [$this->basic->id]])->assertJsonValidationErrors('channels');
        $this->set(['channels' => [$channel->id]])->assertJsonValidationErrors('packages');
        $this->set(['channels' => [$channel->id], 'packages' => [999]])->assertJsonValidationErrors('packages.0');
        $this->set(['channels' => [$channel->id], 'packages' => [$this->basic->id], 'mode' => 'delete'])->assertJsonValidationErrors('mode');

        $this->actingAs(User::factory()->role(UserRole::Reseller)->create());
        $this->set(['channels' => [$channel->id], 'packages' => [$this->basic->id]])->assertForbidden();
    }
}
