<?php

namespace Tests\Feature\Admin;

use App\Enums\ChannelPricing;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChannelManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function details(array $overrides = []): array
    {
        return [
            'name' => 'Somoy TV',
            'channel_category_id' => $overrides['channel_category_id'] ?? ChannelCategory::factory()->create()->id,
            'stream_url' => 'https://stream.example.com/somoy.m3u8?token=abc',
            'pricing' => 'paid',
            'is_active' => '1',
            'is_featured' => '1',
            'sort_order' => '',
            ...$overrides,
        ];
    }

    public function test_admin_can_add_a_channel_with_a_logo(): void
    {
        $category = ChannelCategory::factory()->create();

        $this->post('/admin/channels', $this->details([
            'channel_category_id' => $category->id,
            'logo' => UploadedFile::fake()->image('logo.png', 1000, 500),
        ]))->assertSessionHasNoErrors()->assertRedirect('/admin/channels');

        $channel = Channel::sole();
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($channel->logo));

        $this->assertSame([400, 200, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->assertSame('somoy-tv', $channel->slug);
        $this->assertSame(ChannelPricing::Paid, $channel->pricing);
        $this->assertTrue($channel->category->is($category));
        $this->assertTrue($channel->is_active);
        $this->assertTrue($channel->is_featured);
        $this->assertSame(1, $channel->sort_order);
    }

    public function test_empty_slug_and_order_are_filled_without_clashing(): void
    {
        $category = ChannelCategory::factory()->create();
        Channel::factory()->for($category, 'category')->create(['name' => 'Somoy TV', 'sort_order' => 7]);

        $this->post('/admin/channels', $this->details(['channel_category_id' => $category->id]))->assertSessionHasNoErrors();
        $this->post('/admin/channels', $this->details(['channel_category_id' => $category->id]))->assertSessionHasNoErrors();

        $this->assertSame(['somoy-tv', 'somoy-tv-2', 'somoy-tv-3'], Channel::orderBy('id')->pluck('slug')->all());
        $this->assertSame([7, 8, 9], Channel::orderBy('id')->pluck('sort_order')->all());
    }

    public function test_bangla_and_symbol_names_still_get_a_usable_slug(): void
    {
        $this->post('/admin/channels', $this->details(['name' => 'সময় টিভি']))->assertSessionHasNoErrors();
        $this->post('/admin/channels', $this->details(['name' => '★★★']))->assertSessionHasNoErrors();

        [$bangla, $symbols] = Channel::orderBy('id')->pluck('slug')->all();

        $this->assertMatchesRegularExpression('/\A[a-z0-9]+(-[a-z0-9]+)*\z/', $bangla);
        $this->assertStringStartsWith('channel', $symbols);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedDetails(): array
    {
        return [
            'unknown category' => [['channel_category_id' => 999], 'channel_category_id'],
            'script as streaming URL' => [['stream_url' => 'javascript:alert(1)'], 'stream_url'],
            'local file as streaming URL' => [['stream_url' => 'file:///etc/passwd'], 'stream_url'],
            'unknown pricing' => [['pricing' => 'gold'], 'pricing'],
            'order below 1' => [['sort_order' => 0], 'sort_order'],
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    #[DataProvider('refusedDetails')]
    public function test_unsuitable_details_are_refused(array $details, string $field): void
    {
        Channel::factory()->create();

        $this->post('/admin/channels', $this->details($details))->assertSessionHasErrors($field);

        $this->assertDatabaseCount('channels', 1);
    }

    public function test_script_or_svg_is_refused_as_a_logo(): void
    {
        foreach (['logo.png' => '<?php echo 1;', 'logo.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"/>'] as $name => $content) {
            $this->post('/admin/channels', $this->details(['logo' => UploadedFile::fake()->createWithContent($name, $content)]))
                ->assertSessionHasErrors('logo');
        }

        $this->assertDatabaseCount('channels', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_admin_can_change_a_channel_and_replace_then_remove_its_logo(): void
    {
        Storage::disk('public')->put('channel-logos/old.webp', 'old');
        $channel = Channel::factory()->create(['name' => 'Old', 'slug' => 'old', 'logo' => 'channel-logos/old.webp']);
        $details = $this->details(['slug' => 'ignored', 'channel_category_id' => $channel->channel_category_id, 'is_active' => '0']);

        $this->put("/admin/channels/{$channel->id}", [...$details, 'logo' => UploadedFile::fake()->image('new.jpg', 100, 100)])
            ->assertSessionHasNoErrors();
        $channel->refresh();

        $this->assertSame(['Somoy TV', 'old', false], [$channel->name, $channel->slug, $channel->is_active]);
        $this->assertSame([$channel->logo], Storage::disk('public')->allFiles());

        $this->put("/admin/channels/{$channel->id}", [...$details, 'remove_logo' => '1'])->assertSessionHasNoErrors();

        $this->assertNull($channel->fresh()->logo);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_switch_changes_only_its_own_flag(): void
    {
        $channel = Channel::factory()->create();

        $this->from('/admin/channels')->patch("/admin/channels/{$channel->id}/flags", ['is_featured' => true, 'name' => 'Hacked'])
            ->assertRedirect('/admin/channels');

        $updated = $channel->fresh();
        $this->assertTrue($updated->is_featured);
        $this->assertTrue($updated->is_active);
        $this->assertSame($channel->name, $updated->name);

        $this->patch("/admin/channels/{$channel->id}/flags", ['pricing' => 'paid'])->assertSessionHasNoErrors();
        $this->assertSame(ChannelPricing::Paid, $channel->fresh()->pricing);

        $this->patch("/admin/channels/{$channel->id}/flags", ['pricing' => 'gold'])->assertSessionHasErrors('pricing');
        $this->patch("/admin/channels/{$channel->id}/flags", [])->assertSessionHasErrors('is_active');
    }

    public function test_deleting_a_channel_also_deletes_its_logo(): void
    {
        Storage::disk('public')->put('channel-logos/a.webp', 'a');
        $channel = Channel::factory()->create(['logo' => 'channel-logos/a.webp']);

        $this->delete("/admin/channels/{$channel->id}")->assertSessionHas('success');

        $this->assertModelMissing($channel);
        Storage::disk('public')->assertMissing('channel-logos/a.webp');
    }

    public function test_list_is_ordered_and_filtered_and_never_shows_the_streaming_url(): void
    {
        $news = ChannelCategory::factory()->create();
        Channel::factory()->for($news, 'category')->create(['name' => 'Second News', 'sort_order' => 2]);
        Channel::factory()->for($news, 'category')->create(['name' => 'First News', 'sort_order' => 1]);
        Channel::factory()->for($news, 'category')->create(['name' => 'Paid News', 'pricing' => ChannelPricing::Paid]);
        Channel::factory()->for($news, 'category')->create(['name' => 'Off News', 'is_active' => false]);
        Channel::factory()->create(['name' => 'Other News']);
        Channel::factory()->for($news, 'category')->create(['name' => 'Sports']);

        $this->get("/admin/channels?search=news&category={$news->id}&pricing=free&active=1")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/channels/index')
                ->has('channels.data', 2)
                ->where('channels.data.0.name', 'First News')
                ->where('channels.data.1.name', 'Second News')
                ->where('channels.data.0.category_name', $news->name)
                ->missing('channels.data.0.stream_url'));

        $this->get('/admin/channels?search=%25')->assertInertia(fn (AssertableInertia $page) => $page->has('channels.data', 0));
    }

    public function test_edit_form_receives_the_streaming_url(): void
    {
        $channel = Channel::factory()->create();

        $this->get("/admin/channels/{$channel->id}/edit")
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/channels/edit')
                ->where('channel.stream_url', $channel->stream_url)
                ->has('categories', 1));
        $this->get('/admin/channels/create')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('nextOrder', $channel->sort_order + 1));
    }

    public function test_other_roles_cannot_open_or_change_channels(): void
    {
        $channel = Channel::factory()->create();

        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get('/admin/channels')->assertForbidden();
            $this->get("/admin/channels/{$channel->id}/edit")->assertForbidden();
            $this->post('/admin/channels', $this->details())->assertForbidden();
            $this->patch("/admin/channels/{$channel->id}/flags", ['is_active' => false])->assertForbidden();
            $this->delete("/admin/channels/{$channel->id}")->assertForbidden();
            $this->get('/admin/channel-categories')->assertForbidden();
            $this->delete("/admin/channel-categories/{$channel->channel_category_id}")->assertForbidden();
        }

        $this->assertModelExists($channel);
    }
}
