<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ChannelPricing;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveChannelRequest;
use App\Http\Resources\ChannelResource;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Support\WebpImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChannelController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $categoryId = $request->integer('category');
        $pricing = $request->enum('pricing', ChannelPricing::class);
        $isActive = $request->filled('active') ? $request->boolean('active') : null;

        $channels = Channel::query()
            ->select(ChannelResource::COLUMNS)
            ->with('category:id,name')
            ->when($search !== '', fn ($query) => $query->nameContains($search))
            ->when($categoryId > 0, fn ($query) => $query->where('channel_category_id', $categoryId))
            ->when($pricing, fn ($query) => $query->where('pricing', $pricing))
            ->when($isActive !== null, fn ($query) => $query->where('is_active', $isActive))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        if ($channels->isEmpty() && $channels->currentPage() > 1) {
            return redirect($channels->url($channels->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('admin/channels/index', [
            'channels' => ChannelResource::collection($channels),
            'filters' => [
                'search' => $search,
                'category' => $categoryId > 0 ? (string) $categoryId : '',
                'pricing' => $pricing->value ?? '',
                'active' => $isActive === null ? '' : (string) (int) $isActive,
            ],
            'categories' => fn (): array => ChannelCategory::options(),
            'pricings' => ChannelPricing::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/channels/create', [
            'categories' => ChannelCategory::options(),
            'pricings' => ChannelPricing::options(),
            'nextOrder' => Channel::nextSortOrder(),
        ]);
    }

    public function store(SaveChannelRequest $request): RedirectResponse
    {
        $channel = $this->save($request, new Channel);

        return to_route('admin.channels.index')->with('success', "{$channel->name} has been added.");
    }

    public function edit(Request $request, Channel $channel): Response
    {
        return Inertia::render('admin/channels/edit', [
            'channel' => [...ChannelResource::make($channel)->resolve($request), 'stream_url' => $channel->stream_url],
            'categories' => ChannelCategory::options(),
            'pricings' => ChannelPricing::options(),
        ]);
    }

    public function update(SaveChannelRequest $request, Channel $channel): RedirectResponse
    {
        $this->save($request, $channel);

        return to_route('admin.channels.index')->with('success', "{$channel->name} has been updated.");
    }

    public function destroy(Channel $channel): RedirectResponse
    {
        $channel->delete();

        return back()->with('success', "{$channel->name} has been deleted.");
    }

    private function save(SaveChannelRequest $request, Channel $channel): Channel
    {
        $channel->fill($request->safe()->except(['logo', 'remove_logo']));

        if ($request->hasFile('logo')) {
            $channel->logo = WebpImage::fromUpload($request->file('logo'), 'logo')->fit(400, 400)->store('channel-logos');
        } elseif ($request->boolean('remove_logo')) {
            $channel->logo = null;
        }

        $channel->save();

        return $channel;
    }
}
