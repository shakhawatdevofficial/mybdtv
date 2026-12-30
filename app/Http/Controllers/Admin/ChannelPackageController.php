<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SetChannelPackages;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetChannelPackagesRequest;
use App\Models\Channel;
use App\Support\ChannelFilters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ChannelPackageController extends Controller
{
    /**
     * Set the packages of many channels at once. The filters of the list come with the address.
     */
    public function __invoke(SetChannelPackagesRequest $request, SetChannelPackages $setChannelPackages): RedirectResponse
    {
        $details = $request->validated();
        $channels = $request->boolean('is_all')
            ? ChannelFilters::fromRequest($request)->query()
            : Channel::query()->whereKey($details['channels']);

        $count = $setChannelPackages->handle($channels, $details['mode'], array_values(array_unique(array_map(intval(...), $details['packages'] ?? []))), $request->boolean('make_paid'));

        return back()->with('success', number_format($count).' '.Str::plural('channel', $count).' updated.');
    }
}
