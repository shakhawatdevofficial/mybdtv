<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_photo_is_redrawn_as_a_small_webp_and_replaces_the_old_one(): void
    {
        $user = User::factory()->create();
        $jpeg = UploadedFile::fake()->image('me.jpg', 800, 600)->getContent().'<?php echo "hidden";';
        $this->actingAs($user);

        $this->post('/account/photo', ['photo' => UploadedFile::fake()->createWithContent('me.jpg', $jpeg)])->assertSessionHasNoErrors();
        $firstPath = $user->fresh()->photo;
        $stored = Storage::disk('public')->get($firstPath);
        [$width, $height, $type] = getimagesizefromstring($stored);

        $this->assertSame([320, 320, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->assertStringNotContainsString('hidden', $stored);

        $this->post('/account/photo', ['photo' => UploadedFile::fake()->image('new.png', 200, 200)])->assertSessionHasNoErrors();

        $this->assertNotSame($firstPath, $user->fresh()->photo);
        $this->assertSame([$user->fresh()->photo], Storage::disk('public')->allFiles());
    }

    /**
     * @return array<string, array{callable(): UploadedFile}>
     */
    public static function refusedFiles(): array
    {
        return [
            'script named as a photo' => [fn () => UploadedFile::fake()->createWithContent('me.jpg', '<?php echo 1;')],
            'svg' => [fn () => UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200"/>')],
            'gif' => [fn () => UploadedFile::fake()->image('me.gif', 200, 200)],
            'larger than 2 MB' => [fn () => UploadedFile::fake()->image('me.jpg', 200, 200)->size(2049)],
            'too small' => [fn () => UploadedFile::fake()->image('me.jpg', 50, 50)],
        ];
    }

    #[DataProvider('refusedFiles')]
    public function test_unsuitable_file_is_refused(callable $file): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/photo', ['photo' => $file()])->assertSessionHasErrors('photo');

        $this->assertNull($user->fresh()->photo);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_photo_can_be_removed(): void
    {
        Storage::disk('public')->put('profile-photos/me.webp', 'photo');
        $user = User::factory()->create(['photo' => 'profile-photos/me.webp']);

        $this->actingAs($user)->delete('/account/photo');

        $this->assertNull($user->fresh()->photo);
        Storage::disk('public')->assertMissing('profile-photos/me.webp');
    }
}
