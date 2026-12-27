<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Support\HomeContent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChannelController extends Controller
{
    private const int PER_LOAD = 50;

    /**
     * The page asks for the next channels when the visitor comes near the end of the list.
     */
    public function __invoke(Request $request): Response
    {
        $slug = $request->string('category')->limit(120, '')->toString();
        $category = $slug === '' ? null : ChannelCategory::query()->where('is_active', true)->where('slug', $slug)->firstOrFail();

        return Inertia::render('channels', [
            'channels' => Inertia::scroll(
                fn () => Channel::query()
                    ->visible()
                    ->when($category, fn ($query) => $query->whereBelongsTo($category, 'category'))
                    ->ordered()
                    ->simplePaginate(self::PER_LOAD, Channel::PUBLIC_COLUMNS)
                    ->through(fn (Channel $channel): array => $channel->toPublicArray()),
            ),
            'categories' => fn (): array => HomeContent::get()['categories'],
            'currentCategory' => $category?->slug,
        ]);
    }
}
