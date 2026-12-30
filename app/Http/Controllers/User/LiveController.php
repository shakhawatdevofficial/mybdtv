<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\Package;
use App\Models\User;
use App\Support\ChannelAccess;
use App\Support\LiveChannels;
use App\Support\StreamToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LiveController extends Controller
{
    private const string LAST_CHANNEL = 'last_channel_id';

    /**
     * Changing the channel only asks for the "channel" prop, so the rest is worked out when it is needed.
     */
    public function __invoke(Request $request, ?int $channelId = null): Response
    {
        $access = ChannelAccess::of($request->user());
        $channel = $channelId === null
            ? $this->lastChannel($request) ?? $access->firstChannel()
            : Channel::query()->visible()->findOrFail($channelId);

        if ($channel !== null) {
            $request->session()->put(self::LAST_CHANNEL, $channel->id);
        }

        return Inertia::render('user/live', [
            'channel' => fn (): ?array => $channel === null ? null : $this->details($channel, $access, $request->user()),
            'channels' => fn (): array => LiveChannels::get()['channels'],
            'categories' => fn (): array => LiveChannels::get()['categories'],
            'packageChannelIds' => fn (): array => $access->packageChannelIds(),
            'favoriteIds' => fn (): array => $request->user()->favoriteChannels()->pluck('channels.id')->all(),
        ]);
    }

    private function lastChannel(Request $request): ?Channel
    {
        $id = $request->session()->get(self::LAST_CHANNEL);

        return $id === null ? null : Channel::query()->visible()->find($id);
    }

    /**
     * A viewer who may watch the channel gets an address of our own, never the real one.
     *
     * @return array<string, mixed>
     */
    private function details(Channel $channel, ChannelAccess $access, User $viewer): array
    {
        $isAllowed = $access->allows($channel);

        return [
            ...$channel->toPublicArray(),
            'category_id' => $channel->channel_category_id,
            'category_name' => $channel->category()->value('name'),
            'stream_url' => $isAllowed ? StreamToken::forChannel($channel, $viewer)->toUrl() : null,
            'packages' => $isAllowed ? [] : $channel->packages()->where('packages.is_active', true)->ordered()->get()
                ->map(fn (Package $package): array => $package->only(['name', 'slug', 'price', 'months']))
                ->all(),
        ];
    }
}
