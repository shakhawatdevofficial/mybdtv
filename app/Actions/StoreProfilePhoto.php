<?php

namespace App\Actions;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreProfilePhoto
{
    private const int SIZE = 320;

    /**
     * Redraw the upload as a square WebP, which drops metadata and anything hidden in the original file.
     */
    public function handle(User $user, UploadedFile $photo): void
    {
        $source = @imagecreatefromstring($photo->getContent());

        if ($source === false) {
            throw ValidationException::withMessages(['photo' => 'This photo could not be read. Please try another one.']);
        }

        $path = 'profile-photos/'.Str::random(40).'.webp';
        $previousPath = $user->photo;

        Storage::disk('public')->put($path, $this->encode($this->crop($this->rotate($source, $photo))));

        $user->forceFill(['photo' => $path])->save();

        if ($previousPath !== null) {
            Storage::disk('public')->delete($previousPath);
        }
    }

    /**
     * Phones store sideways photos with an orientation flag that is lost when redrawing.
     */
    private function rotate(GdImage $image, UploadedFile $photo): GdImage
    {
        if ($photo->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((@exif_read_data($photo->getRealPath()) ?: [])['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }

    private function crop(GdImage $image): GdImage
    {
        $side = min(imagesx($image), imagesy($image));
        $square = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($square, false);
        imagesavealpha($square, true);

        imagecopyresampled(
            $square, $image, 0, 0,
            intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2),
            self::SIZE, self::SIZE, $side, $side,
        );

        return $square;
    }

    private function encode(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 85);

        return (string) ob_get_clean();
    }
}
