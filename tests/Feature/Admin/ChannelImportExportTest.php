<?php

namespace Tests\Feature\Admin;

use App\Enums\ChannelPricing;
use App\Enums\UserRole;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChannelImportExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    }

    private function import(string $csv): TestResponse
    {
        return $this->post('/admin/channels/import', ['file' => UploadedFile::fake()->createWithContent('channels.csv', $csv)]);
    }

    private function importCategories(string $csv): TestResponse
    {
        return $this->post('/admin/channel-categories/import', ['file' => UploadedFile::fake()->createWithContent('categories.csv', $csv)]);
    }

    public function test_exported_file_can_be_imported_into_an_empty_site_unchanged(): void
    {
        $category = ChannelCategory::factory()->create(['name' => 'বাংলা, "News"']);
        Channel::factory()->for($category, 'category')->create(['name' => 'সময় টিভি', 'pricing' => ChannelPricing::Paid, 'is_active' => false]);
        Channel::factory()->for($category, 'category')->create(['name' => '=HYPERLINK("x")', 'is_featured' => true]);
        $columns = ['name', 'slug', 'stream_url', 'pricing', 'is_active', 'is_featured', 'sort_order'];
        $before = Channel::orderBy('sort_order')->get($columns)->makeVisible('stream_url')->toArray();

        $csv = $this->get('/admin/channels/export')->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $categoriesCsv = $this->get('/admin/channel-categories/export')->assertDownload()->streamedContent();

        Channel::query()->delete();
        ChannelCategory::query()->delete();
        ChannelCategory::factory()->create(['id' => $category->id + 5, 'name' => 'Already here']);
        $this->import($csv)->assertSessionHasErrors('file');
        $this->importCategories($categoriesCsv)->assertSessionHasNoErrors()->assertRedirect('/admin/channel-categories')
            ->assertSessionHas('success', 'Import finished: 1 added, 0 updated.');
        $this->import($csv)->assertSessionHasNoErrors()->assertRedirect('/admin/channels')
            ->assertSessionHas('success', 'Import finished: 2 added, 0 updated.');

        $this->assertSame($before, Channel::orderBy('sort_order')->get($columns)->makeVisible('stream_url')->toArray());
        $this->assertSame('বাংলা, "News"', ChannelCategory::findOrFail($category->id)->name);
        $this->assertSame(2, $category->channels()->count());
    }

    public function test_known_channel_is_updated_and_empty_cells_keep_its_values(): void
    {
        $category = ChannelCategory::factory()->create(['name' => 'News']);
        $channel = Channel::factory()->for($category, 'category')->create([
            'name' => 'Somoy TV', 'pricing' => ChannelPricing::Paid, 'is_featured' => true, 'sort_order' => 4, 'logo' => 'channel-logos/a.webp',
        ]);

        $this->import("Name;Category;Streaming URL;Active\nsomoy tv;news;https://new.example.com/a.m3u8;No\nNew TV;Kids;https://new.example.com/b.m3u8;\n;;;\n")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Import finished: 1 added, 1 updated.');

        $channel->refresh();
        $this->assertSame(
            ['https://new.example.com/a.m3u8', false, true, ChannelPricing::Paid, 4, 'somoy-tv', 'channel-logos/a.webp'],
            [$channel->stream_url, $channel->is_active, $channel->is_featured, $channel->pricing, $channel->sort_order, $channel->slug, $channel->logo],
        );
        $new = Channel::with('category')->where('name', 'New TV')->sole();
        $this->assertSame(['Kids', 5, true, 'new-tv'], [$new->category->name, $new->sort_order, $new->is_active, $new->slug]);
        $this->assertDatabaseCount('channel_categories', 2);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusedFiles(): array
    {
        $header = "name,category,streaming_url,pricing,featured\n";
        $good = "Good TV,News,https://example.com/a.m3u8,free,no\n";

        return [
            'missing column' => ["name,category\nA,News\n", 'Missing: streaming_url'],
            'no rows' => [$header, 'no rows'],
            'not text' => ["PK\x03\x04\0\0", 'CSV UTF-8'],
            'script URL' => [$header.$good."Bad TV,News,javascript:alert(1),free,no\n", 'Row 3: The streaming URL'],
            'unknown pricing' => [$header.$good."Bad TV,News,https://example.com/b.m3u8,gold,no\n", 'Row 3: Pricing'],
            'unknown flag' => [$header.$good."Bad TV,News,https://example.com/b.m3u8,free,maybe\n", 'Row 3: Featured'],
            'unknown category ID' => ["name,category_id,streaming_url\nA,99,https://example.com/a.m3u8\n", 'Row 2: There is no category with ID 99'],
            'no category' => ["name,streaming_url\nA,https://example.com/a.m3u8\n", 'Row 2: The category field is required'],
            'same channel twice' => [$header.$good.$good, 'Row 3: This is the same channel as row 2.'],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function test_file_with_a_mistake_imports_nothing(string $csv, string $message): void
    {
        $this->import($csv)->assertSessionHasErrors('file');

        $this->assertStringContainsString($message, session('errors')->first('file'));
        $this->assertDatabaseCount('channels', 0);
        $this->assertDatabaseCount('channel_categories', 0);
    }

    public function test_channel_goes_to_the_category_with_the_given_id(): void
    {
        $news = ChannelCategory::factory()->create(['name' => 'News']);

        $this->import("name,category_id,category,streaming_url\nA,{$news->id},,https://example.com/a.m3u8\nB,{$news->id},news,https://example.com/b.m3u8\n")
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $news->channels()->count());

        $this->import("name,category_id,category,streaming_url\nC,{$news->id},Kids,https://example.com/c.m3u8\n")->assertSessionHasErrors('file');
        $this->assertStringContainsString("Category ID {$news->id} is \"News\" here", session('errors')->first('file'));
    }

    public function test_category_import_updates_by_id_or_name_and_keeps_its_channels(): void
    {
        $news = ChannelCategory::factory()->has(Channel::factory())->create(['name' => 'News', 'is_featured' => true]);
        $kids = ChannelCategory::factory()->create(['name' => 'Kids']);

        $this->importCategories("id,name,featured,active,order,slug\n{$news->id},World News,,no,9,news\n,kids,yes,,,\n40,Sports,,,,\n,Music,,,,\n")
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Import finished: 2 added, 2 updated.');

        $news->refresh();
        $this->assertSame(['World News', 'news', false, true, 9, 1], [
            $news->name, $news->slug, $news->is_active, $news->is_featured, $news->sort_order, $news->channels()->count(),
        ]);
        $this->assertTrue($kids->fresh()->is_featured);
        $this->assertSame(['Sports', 10], [ChannelCategory::findOrFail(40)->name, ChannelCategory::findOrFail(40)->sort_order]);
        $this->assertSame(11, ChannelCategory::where('name', 'Music')->sole()->sort_order);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function refusedCategoryFiles(): array
    {
        return [
            'ID of another category' => ["id,name,slug\n7,Kids,kids\n", 'Row 2: ID 7 is already used by "News"'],
            'name of another category' => ["id,name\n8,News\n", 'Row 2: "News" already exists with ID 7'],
            'ID twice' => ["id,name\n8,A\n8,B\n", 'Row 3: This is the same category as row 2.'],
            'name twice' => ["id,name\n8,A\n9,a\n", 'Row 3: This is the same category as row 2.'],
            'ID that is not a number' => ["id,name\nabc,A\n", 'Row 2: The id'],
        ];
    }

    #[DataProvider('refusedCategoryFiles')]
    public function test_category_file_with_a_conflict_changes_nothing(string $csv, string $message): void
    {
        ChannelCategory::factory()->create(['id' => 7, 'name' => 'News']);

        $this->importCategories($csv)->assertSessionHasErrors('file');

        $this->assertStringContainsString($message, session('errors')->first('file'));
        $this->assertSame(['News'], ChannelCategory::pluck('name')->all());
    }

    public function test_sample_file_can_be_imported(): void
    {
        $this->get('/admin/channels/import')->assertOk();

        $this->import($this->get('/admin/channels/import/sample')->streamedContent())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('channels', 2);

        $this->get('/admin/channel-categories/import')->assertOk();
        $this->importCategories($this->get('/admin/channel-categories/import/sample')->streamedContent())->assertSessionHasNoErrors();
    }

    public function test_only_csv_files_are_accepted(): void
    {
        $this->post('/admin/channels/import', ['file' => UploadedFile::fake()->createWithContent('channels.php', "name,category,streaming_url\n")])
            ->assertSessionHasErrors('file');
    }

    public function test_other_roles_cannot_export_or_import(): void
    {
        foreach ([UserRole::Reseller, UserRole::Isp, UserRole::User] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get('/admin/channels/export')->assertForbidden();
            $this->get('/admin/channel-categories/export')->assertForbidden();
            $this->importCategories("name\nNews\n")->assertForbidden();
            $this->get('/admin/channels/import')->assertForbidden();
            $this->import("name,category,streaming_url\nA,News,https://example.com/a.m3u8\n")->assertForbidden();
        }

        $this->assertDatabaseCount('channels', 0);
    }
}
