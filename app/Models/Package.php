<?php

namespace App\Models;

use App\Models\Concerns\HasSlugAndOrder;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A subscription package. The price is in whole taka for the whole period.
 */
#[Fillable(['name', 'description', 'price', 'months', 'channel_count', 'device_count', 'features', 'is_active', 'is_featured', 'sort_order'])]
class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory, HasSlugAndOrder;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'features' => '[]',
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
            'price' => 'integer',
            'months' => 'integer',
            'channel_count' => 'integer',
            'device_count' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Channel, $this>
     */
    public function channels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class);
    }
}
