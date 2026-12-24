<?php

namespace App\Http\Controllers\Account;

use App\Actions\StoreProfilePhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePhotoRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfilePhotoController extends Controller
{
    public function store(UpdatePhotoRequest $request, StoreProfilePhoto $storeProfilePhoto): RedirectResponse
    {
        $storeProfilePhoto->handle($request->user(), $request->file('photo'));

        return back()->with('success', 'Your photo has been updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->photo !== null) {
            Storage::disk('public')->delete($user->photo);
            $user->forceFill(['photo' => null])->save();
        }

        return back()->with('success', 'Your photo has been removed.');
    }
}
