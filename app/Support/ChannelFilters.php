<?php

namespace App\Support;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * The filters of the channel list. A bulk change uses the same ones, so that it reaches exactly the channels in the list.
 */
class ChannelFilters
{
    /** The package filter for channels that are in no package. */
    public const string NO_PACKAGE = 'none';

    private function __construct(
        private readonly string $search,
        private readonly int $categoryId,
        private readonly ?ChannelPricing $pricing,
        private readonly string $package,
        private readonly ?bool $isActive,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $package = $request->string('package')->toString();

        return new self(
            search: $request->string('search')->trim()->limit(100, '')->toString(),
            categoryId: max(0, $request->integer('category')),
            pricing: $request->enum('pricing', ChannelPricing::class),
            package: $package === self::NO_PACKAGE || ctype_digit($package) ? $package : '',
            isActive: $request->filled('active') ? $request->boolean('active') : null,
        );
    }

    /**
     * @return Builder<Channel>
     */
    public function query(): Builder
    {
        return Channel::query()
            ->when($this->search !== '', fn (Builder $query) => $query->nameContains($this->search))
            ->when($this->categoryId > 0, fn (Builder $query) => $query->where('channel_category_id', $this->categoryId))
            ->when($this->pricing, fn (Builder $query) => $query->where('pricing', $this->pricing))
            ->when($this->package === self::NO_PACKAGE, fn (Builder $query) => $query->whereDoesntHave('packages'))
            ->when(ctype_digit($this->package), fn (Builder $query) => $query->whereRelation('packages', 'packages.id', (int) $this->package))
            ->when($this->isActive !== null, fn (Builder $query) => $query->where('is_active', $this->isActive));
    }

    /**
     * @return array{search: string, category: string, pricing: string, package: string, active: string}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search,
            'category' => $this->categoryId > 0 ? (string) $this->categoryId : '',
            'pricing' => $this->pricing->value ?? '',
            'package' => $this->package,
            'active' => $this->isActive === null ? '' : (string) (int) $this->isActive,
        ];
    }
}
