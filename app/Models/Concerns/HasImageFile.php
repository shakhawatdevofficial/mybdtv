<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Removes the image file from storage once the record no longer uses it.
 */
trait HasImageFile
{
    abstract public static function imageColumn(): string;

    protected static function bootHasImageFile(): void
    {
        static::updated(function (self $model): void {
            if ($model->wasChanged(static::imageColumn())) {
                $model->deleteImageFile($model->getOriginal(static::imageColumn()));
            }
        });

        static::deleted(fn (self $model) => $model->deleteImageFile($model->getAttribute(static::imageColumn())));
    }

    public function imageUrl(): ?string
    {
        $path = $this->getAttribute(static::imageColumn());

        return $path === null ? null : Storage::disk('public')->url($path);
    }

    private function deleteImageFile(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }
}
