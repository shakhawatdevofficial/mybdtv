<?php

namespace App\Http\Controllers\Site;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Support\ChannelAccess;
use App\Support\HomeContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    /**
     * Visitors come here from a paid channel too. They see the packages that have it, or go on to the player when they
     * already have one.
     */
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $packages = HomeContent::get()['packages'];

        if (! $request->filled('channel')) {
            return Inertia::render('packages', ['channel' => null, 'packages' => $packages]);
        }

        $channel = Channel::query()->visible()->findOrFail($request->integer('channel'));
        $viewer = $request->user();

        if ($viewer?->role === UserRole::User && ChannelAccess::of($viewer)->allows($channel)) {
            return to_route('user.live', $channel->id);
        }

        $packageIds = $channel->packages()->pluck('packages.id')->all();
        $packagesWithChannel = array_values(array_filter($packages, fn (array $package): bool => in_array($package['id'], $packageIds, true)));

        return Inertia::render('packages', [
            'channel' => ['name' => $channel->name, 'is_in_package' => $packagesWithChannel !== []],
            'packages' => $packagesWithChannel === [] ? $packages : $packagesWithChannel,
        ]);
    }
}
