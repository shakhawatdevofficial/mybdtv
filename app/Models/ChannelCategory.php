<?php

namespace App\Models;

use App\Models\Concerns\HasImageFile;
use App\Models\Concerns\HasSlugAndOrder;
use Database\Factories\ChannelCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'is_active', 'is_featured', 'sort_order'])]
class ChannelCategory extends Model
{
    /** @use HasFactory<ChannelCategoryFactory> */
    use HasFactory, HasImageFile, HasSlugAndOrder;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'image' => null,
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
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function imageColumn(): string
    {
        return 'image';
    }

    /**
     * @return HasMany<Channel, $this>
     */
    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    /**
     * Get every category for a select box.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return self::query()
            ->ordered()
            ->get(['id', 'name'])
            ->map(fn (self $category): array => ['value' => (string) $category->id, 'label' => $category->name])
            ->all();
    }
}
