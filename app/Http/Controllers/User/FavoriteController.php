<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Support\ChannelAccess;
use App\Support\LiveChannels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FavoriteController extends Controller
{
    /**
     * The newest favorite comes first. Channels that are turned off stay out until they are back.
     */
    public function index(Request $request): Response
    {
        $live = LiveChannels::get();
        $channels = array_column($live['channels'], null, 'id');
        $favoriteIds = $request->user()->favoriteChannels()->latest('favorite_channels.created_at')->pluck('channels.id');

        return Inertia::render('user/favorites', [
            'channels' => $favoriteIds->map(fn (int $id): ?array => $channels[$id] ?? null)->filter()->values()->all(),
            'categories' => $live['categories'],
            'packageChannelIds' => ChannelAccess::of($request->user())->packageChannelIds(),
        ]);
    }

    public function store(Request $request, int $channelId): RedirectResponse
    {
        $channel = Channel::query()->visible()->findOrFail($channelId);
        $request->user()->favoriteChannels()->syncWithoutDetaching([$channel->id => ['created_at' => now()]]);

        return back();
    }

    public function destroy(Request $request, int $channelId): RedirectResponse
    {
        $request->user()->favoriteChannels()->detach($channelId);

        return back();
    }
}
