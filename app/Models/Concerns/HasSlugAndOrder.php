<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Fills an empty slug from the name, and puts a record without an order after all others.
 */
trait HasSlugAndOrder
{
    protected static function bootHasSlugAndOrder(): void
    {
        static::saving(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = $model->uniqueSlug();
            }

            if ($model->sort_order === null) {
                $model->sort_order = static::nextSortOrder($model->getKey());
            }
        });
    }

    /**
     * Get the order that puts a record after all others. The first one is 1.
     */
    public static function nextSortOrder(?int $exceptId = null): int
    {
        return (int) static::query()->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))->max('sort_order') + 1;
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function nameContains(Builder $query, string $term): void
    {
        $query->whereRaw("name like ? escape '!'", ['%'.preg_replace('/[!%_]/', '!$0', $term).'%']);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Names that cannot be written in Latin letters fall back to the kind of record, such as "channel-2".
     */
    private function uniqueSlug(): string
    {
        $base = rtrim(Str::limit(Str::slug($this->name), 100, ''), '-') ?: Str::kebab(class_basename($this));

        $taken = static::query()
            ->whereKeyNot($this->getKey())
            ->where(fn ($query) => $query->where('slug', $base)->orWhereLike('slug', "{$base}-%"))
            ->pluck('slug')
            ->flip();

        for ($slug = $base, $number = 2; $taken->has($slug); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
