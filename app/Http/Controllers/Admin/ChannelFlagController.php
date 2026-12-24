<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateChannelFlagsRequest;
use App\Models\Channel;
use Illuminate\Http\RedirectResponse;

class ChannelFlagController extends Controller
{
    public function __invoke(UpdateChannelFlagsRequest $request, Channel $channel): RedirectResponse
    {
        $channel->update($request->validated());

        return back()->with('success', "{$channel->name} has been updated.");
    }
}
