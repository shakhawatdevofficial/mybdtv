<?php

namespace App\Actions;

use App\Models\User;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class StoreProfilePhoto
{
    private const int SIZE = 320;

    public function handle(User $user, UploadedFile $photo): void
    {
        $previousPath = $user->photo;
        $path = WebpImage::fromUpload($photo, 'photo')->square(self::SIZE)->store('profile-photos');

        $user->forceFill(['photo' => $path])->save();

        if ($previousPath !== null) {
            Storage::disk('public')->delete($previousPath);
        }
    }
}
