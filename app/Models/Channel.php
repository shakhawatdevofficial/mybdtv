<?php

namespace App\Models;

use App\Enums\ChannelPricing;
use App\Models\Concerns\HasImageFile;
use App\Models\Concerns\HasSlugAndOrder;
use Database\Factories\ChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The streaming URL is hidden so that it never reaches a browser by accident.
 */
#[Fillable(['channel_category_id', 'name', 'stream_url', 'pricing', 'is_active', 'is_featured', 'sort_order'])]
#[Hidden(['stream_url'])]
class Channel extends Model
{
    /** @use HasFactory<ChannelFactory> */
    use HasFactory, HasImageFile, HasSlugAndOrder;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'logo' => null,
        'pricing' => ChannelPricing::Free->value,
        'is_active' => true,
        'is_featured' => false,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pricing' => ChannelPricing::class,
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function imageColumn(): string
    {
        return 'logo';
    }

    /**
     * @return BelongsTo<ChannelCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ChannelCategory::class, 'channel_category_id');
    }
}
