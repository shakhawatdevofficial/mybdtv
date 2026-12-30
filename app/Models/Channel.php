<?php

namespace App\Models;

use App\Enums\ChannelPricing;
use App\Models\Concerns\HasImageFile;
use App\Models\Concerns\HasSlugAndOrder;
use Database\Factories\ChannelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * The streaming URL is hidden so that it never reaches a browser by accident.
 */
#[Fillable(['channel_category_id', 'name', 'stream_url', 'pricing', 'is_active', 'is_featured', 'sort_order'])]
#[Hidden(['stream_url'])]
class Channel extends Model
{
    /** @use HasFactory<ChannelFactory> */
    use HasFactory, HasImageFile, HasSlugAndOrder;

    /** Columns that toPublicArray() needs. */
    public const array PUBLIC_COLUMNS = ['id', 'name', 'logo', 'pricing'];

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
     * What everyone may know about a channel.
     *
     * @return array{id: int, name: string, logo_url: string|null, is_paid: bool}
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'logo_url' => $this->imageUrl(),
            'is_paid' => $this->pricing === ChannelPricing::Paid,
        ];
    }

    /**
     * Channels that viewers can see. Turning a category off hides its channels too.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_active', true)->whereRelation('category', 'is_active', true);
    }

    /**
     * @return BelongsTo<ChannelCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ChannelCategory::class, 'channel_category_id');
    }

    /**
     * @return BelongsToMany<Package, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class);
    }
}
