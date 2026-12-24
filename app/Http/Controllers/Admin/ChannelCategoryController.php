<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveChannelCategoryRequest;
use App\Http\Resources\ChannelCategoryResource;
use App\Models\ChannelCategory;
use App\Support\WebpImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChannelCategoryController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $isActive = $request->filled('active') ? $request->boolean('active') : null;

        $categories = ChannelCategory::query()
            ->withCount('channels')
            ->when($search !== '', fn ($query) => $query->nameContains($search))
            ->when($isActive !== null, fn ($query) => $query->where('is_active', $isActive))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        if ($categories->isEmpty() && $categories->currentPage() > 1) {
            return redirect($categories->url($categories->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('admin/channel-categories/index', [
            'categories' => ChannelCategoryResource::collection($categories),
            'filters' => ['search' => $search, 'active' => $isActive === null ? '' : (string) (int) $isActive],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/channel-categories/create', ['nextOrder' => ChannelCategory::nextSortOrder()]);
    }

    public function store(SaveChannelCategoryRequest $request): RedirectResponse
    {
        $category = $this->save($request, new ChannelCategory);

        return to_route('admin.channel-categories.index')->with('success', "{$category->name} has been added.");
    }

    public function edit(Request $request, ChannelCategory $channelCategory): Response
    {
        return Inertia::render('admin/channel-categories/edit', [
            'category' => ChannelCategoryResource::make($channelCategory)->resolve($request),
        ]);
    }

    public function update(SaveChannelCategoryRequest $request, ChannelCategory $channelCategory): RedirectResponse
    {
        $this->save($request, $channelCategory);

        return to_route('admin.channel-categories.index')->with('success', "{$channelCategory->name} has been updated.");
    }

    /**
     * Channels always belong to a category, so one that is still in use stays.
     */
    public function destroy(ChannelCategory $channelCategory): RedirectResponse
    {
        if ($channelCategory->channels()->exists()) {
            return back()->with('error', "{$channelCategory->name} still has channels. Move or delete them first.");
        }

        $channelCategory->delete();

        return back()->with('success', "{$channelCategory->name} has been deleted.");
    }

    private function save(SaveChannelCategoryRequest $request, ChannelCategory $category): ChannelCategory
    {
        $category->fill($request->safe()->only(['name', 'is_active', 'is_featured', 'sort_order']));

        if ($request->hasFile('image')) {
            $category->image = WebpImage::fromUpload($request->file('image'), 'image')->fit(800, 800)->store('channel-categories');
        } elseif ($request->boolean('remove_image')) {
            $category->image = null;
        }

        $category->save();

        return $category;
    }
}
