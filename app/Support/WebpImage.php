<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Redraws an uploaded image as WebP, which drops metadata and anything hidden in the original file.
 */
class WebpImage
{
    private function __construct(private readonly GdImage $image) {}

    /**
     * @param  string  $field  The form field that shows the error when the file cannot be read.
     */
    public static function fromUpload(UploadedFile $file, string $field): self
    {
        $source = @imagecreatefromstring($file->getContent());

        if ($source === false) {
            throw ValidationException::withMessages([$field => 'This image could not be read. Please try another one.']);
        }

        return new self(self::rotate($source, $file));
    }

    /**
     * Shrink the image to fit inside a box. The shape stays the same and small images are not enlarged.
     */
    public function fit(int $maxWidth, int $maxHeight): self
    {
        $width = imagesx($this->image);
        $height = imagesy($this->image);
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);

        return $this->redraw(0, 0, $width, $height, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
    }

    /**
     * Cut a square from the middle.
     */
    public function square(int $size): self
    {
        $width = imagesx($this->image);
        $height = imagesy($this->image);
        $side = min($width, $height);

        return $this->redraw(intdiv($width - $side, 2), intdiv($height - $side, 2), $side, $side, $size, $size);
    }

    /**
     * Save under a random name on a disk and return the path.
     */
    public function store(string $directory, string $disk = 'public'): string
    {
        ob_start();
        imagewebp($this->image, null, 85);

        $path = $directory.'/'.Str::random(40).'.webp';
        Storage::disk($disk)->put($path, (string) ob_get_clean());

        return $path;
    }

    private function redraw(int $x, int $y, int $width, int $height, int $newWidth, int $newHeight): self
    {
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $this->image, 0, 0, $x, $y, $newWidth, $newHeight, $width, $height);

        return new self($canvas);
    }

    /**
     * Phones store sideways photos with an orientation flag that is lost when redrawing.
     */
    private static function rotate(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle === 0 ? $image : imagerotate($image, $angle, 0);
    }
}
