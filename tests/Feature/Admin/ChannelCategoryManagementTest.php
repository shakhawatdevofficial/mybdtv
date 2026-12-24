<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ChannelCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    public function test_admin_can_add_a_category_and_its_slug_is_automatic(): void
    {
        $this->post('/admin/channel-categories', [
            'name' => 'Bangla News',
            'slug' => 'my-own-slug',
            'is_active' => '1',
            'is_featured' => '0',
            'sort_order' => '3',
            'image' => UploadedFile::fake()->image('news.jpg', 1600, 800),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/channel-categories');

        $category = ChannelCategory::sole();
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($category->image));

        $this->assertSame(['bangla-news', 3, false], [$category->slug, $category->sort_order, $category->is_featured]);
        $this->assertSame([800, 400], [$width, $height]);
    }

    public function test_order_of_a_new_category_starts_at_1(): void
    {
        $this->get('/admin/channel-categories/create')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('nextOrder', 1));
    }

    public function test_two_categories_cannot_share_a_name(): void
    {
        ChannelCategory::factory()->create(['name' => 'News']);

        $this->post('/admin/channel-categories', ['name' => 'News', 'is_active' => '1', 'is_featured' => '0'])
            ->assertSessionHasErrors('name');
    }

    public function test_renaming_a_category_keeps_its_slug(): void
    {
        $category = ChannelCategory::factory()->create(['name' => 'News']);

        $this->put("/admin/channel-categories/{$category->id}", [
            'name' => 'World News', 'is_active' => '0', 'is_featured' => '1', 'sort_order' => '5',
        ])->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame(['World News', 'news', false, true, 5], [
            $category->name, $category->slug, $category->is_active, $category->is_featured, $category->sort_order,
        ]);
    }

    public function test_switch_turns_a_category_off(): void
    {
        $category = ChannelCategory::factory()->create();

        $this->patch("/admin/channel-categories/{$category->id}/flags", ['is_active' => false])->assertSessionHasNoErrors();

        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_category_can_only_be_deleted_when_it_has_no_channels(): void
    {
        $category = ChannelCategory::factory()->create();
        $channel = Channel::factory()->for($category, 'category')->create();

        $this->delete("/admin/channel-categories/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);

        $channel->delete();

        $this->delete("/admin/channel-categories/{$category->id}")->assertSessionHas('success');
        $this->assertModelMissing($category);
    }

    public function test_list_shows_categories_in_order_with_their_channel_count(): void
    {
        ChannelCategory::factory()->create(['name' => 'Kids', 'sort_order' => 2]);
        $news = ChannelCategory::factory()->has(Channel::factory()->count(2))->create(['name' => 'News', 'sort_order' => 1]);

        $this->get('/admin/channel-categories')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('admin/channel-categories/index')
            ->where('categories.data.0.name', 'News')
            ->where('categories.data.0.channels_count', 2)
            ->where('categories.data.1.name', 'Kids'));

        $this->get('/admin/channel-categories?search=kid&active=1')
            ->assertInertia(fn (AssertableInertia $page) => $page->has('categories.data', 1));
        $this->get("/admin/channel-categories/{$news->id}/edit")->assertOk();
    }
}
