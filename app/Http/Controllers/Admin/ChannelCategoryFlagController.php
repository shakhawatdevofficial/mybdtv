<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateChannelFlagsRequest;
use App\Models\ChannelCategory;
use Illuminate\Http\RedirectResponse;

class ChannelCategoryFlagController extends Controller
{
    public function __invoke(UpdateChannelFlagsRequest $request, ChannelCategory $channelCategory): RedirectResponse
    {
        $channelCategory->update($request->validated());

        return back()->with('success', "{$channelCategory->name} has been updated.");
    }
}
