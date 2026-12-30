<?php

namespace App\Http\Resources;

use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Leaves out the streaming URL. Only the admin's edit form receives it.
 *
 * @mixin Channel
 */
class ChannelResource extends JsonResource
{
    /** Columns this resource needs. */
    public const array COLUMNS = ['id', 'channel_category_id', 'name', 'slug', 'logo', 'pricing', 'is_active', 'is_featured', 'sort_order'];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'logo_url' => $this->imageUrl(),
            'category_id' => $this->channel_category_id,
            'category_name' => $this->whenLoaded('category', fn (): string => $this->category->name),
            'pricing' => $this->pricing->value,
            'pricing_label' => $this->pricing->label(),
            'packages' => $this->whenLoaded('packages', fn (): array => $this->packages->map->only(['id', 'name'])->all()),
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
        ];
    }
}
