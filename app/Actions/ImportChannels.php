<?php

namespace App\Actions;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Models\ChannelCategory;
use App\Support\CsvFile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Adds and updates channels from a CSV file. One wrong row stops the whole import, so a file is never half imported.
 */
class ImportChannels
{
    public const array COLUMNS = ['name', 'category_id', 'category', 'streaming_url', 'pricing', 'featured', 'active', 'order', 'slug'];

    /**
     * @return array{added: int, updated: int}
     */
    public function handle(string $path): array
    {
        set_time_limit(180);

        $rows = array_map($this->normalize(...), CsvFile::read($path, self::COLUMNS, ['name', 'streaming_url']));
        $categories = ChannelCategory::query()->get(['id', 'name']);
        $errors = $this->errors($rows, $categories);
        $rows = $this->connectCategories($rows, $categories);
        $matches = $this->match($rows);

        CsvFile::refuseRows($errors + $this->repeatedRows($rows, $matches));

        return DB::transaction(fn (): array => $this->save($rows, $matches));
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        return [
            ...$row,
            'featured' => CsvFile::flag($row['featured']),
            'active' => CsvFile::flag($row['active']),
            'pricing' => Str::lower($row['pricing']),
            'slug' => Str::lower($row['slug']),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  Collection<int, ChannelCategory>  $categories
     * @return array<int, string>
     */
    private function errors(array $rows, Collection $categories): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'category' => ['required_without:category_id', 'nullable', 'string', 'max:100'],
            'streaming_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'pricing' => ['nullable', Rule::enum(ChannelPricing::class)],
            'featured' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/'],
        ];
        $messages = [
            'streaming_url.url' => 'The streaming URL must start with http:// or https://.',
            'pricing' => 'Pricing must be free or paid.',
            'featured.boolean' => 'Featured must be yes or no.',
            'active.boolean' => 'Active must be yes or no.',
        ];
        $byId = $categories->keyBy('id');

        return array_filter(array_map(function (array $row) use ($rules, $messages, $byId): string {
            $error = Validator::make($row, $rules, $messages)->errors()->first();

            if ($error !== '' || $row['category_id'] === '') {
                return $error;
            }

            $category = $byId->get((int) $row['category_id']);

            return match (true) {
                $category === null => "There is no category with ID {$row['category_id']}. Import the categories first.",
                $row['category'] !== '' && Str::lower($row['category']) !== Str::lower($category->name) => "Category ID {$category->id} is \"{$category->name}\" here, not \"{$row['category']}\". Import the categories first, or leave one of the two cells empty.",
                default => '',
            };
        }, $rows));
    }

    /**
     * Fill in the category's name or ID, whichever is missing. A new category still has no ID after this.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @param  Collection<int, ChannelCategory>  $categories
     * @return array<int, array<string, mixed>>
     */
    private function connectCategories(array $rows, Collection $categories): array
    {
        $byId = $categories->keyBy('id');
        $byName = $categories->keyBy(fn (ChannelCategory $category): string => Str::lower($category->name));

        return array_map(function (array $row) use ($byId, $byName): array {
            $category = $row['category_id'] === '' ? $byName->get(Str::lower($row['category'])) : $byId->get((int) $row['category_id']);

            return $category === null ? $row : [...$row, 'category_id' => $category->id, 'category' => $category->name];
        }, $rows);
    }

    /**
     * A row belongs to the channel with the same slug, or else to the one with the same name and category.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, Channel|null>
     */
    private function match(array $rows): array
    {
        $channels = Channel::query()->get();
        $bySlug = $channels->keyBy('slug');
        $byName = $channels->keyBy(fn (Channel $channel): string => Str::lower("{$channel->channel_category_id}\n{$channel->name}"));

        return array_map(
            fn (array $row): ?Channel => $bySlug->get($row['slug']) ?? $byName->get(Str::lower("{$row['category_id']}\n{$row['name']}")),
            $rows,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, Channel|null>  $matches
     * @return array<int, string>
     */
    private function repeatedRows(array $rows, array $matches): array
    {
        $errors = [];
        $seen = [];

        foreach ($rows as $number => $row) {
            $key = match (true) {
                $matches[$number] !== null => 'id '.$matches[$number]->id,
                $row['slug'] !== '' => 'slug '.$row['slug'],
                default => 'name '.Str::lower("{$row['category']}\n{$row['name']}"),
            };

            if (isset($seen[$key])) {
                $errors[$number] = "This is the same channel as row {$seen[$key]}.";
            }

            $seen[$key] ??= $number;
        }

        return $errors;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, Channel|null>  $matches
     * @return array{added: int, updated: int}
     */
    private function save(array $rows, array $matches): array
    {
        $newCategoryIds = [];
        $nextOrder = max(Channel::nextSortOrder(), 1 + max(array_map(fn (array $row): int => (int) $row['order'], $rows)));
        $result = ['added' => 0, 'updated' => 0];

        foreach ($rows as $number => $row) {
            $channel = $matches[$number] ?? new Channel;

            $channel->fill([
                'name' => $row['name'],
                'channel_category_id' => $row['category_id']
                    ?: $newCategoryIds[Str::lower($row['category'])] ??= ChannelCategory::query()->firstOrCreate(['name' => $row['category']])->id,
                'stream_url' => $row['streaming_url'],
                ...CsvFile::filled(['pricing' => $row['pricing'], 'is_featured' => $row['featured'], 'is_active' => $row['active'], 'sort_order' => $row['order']]),
            ]);

            if (! $channel->exists) {
                $channel->sort_order ??= $nextOrder++;

                if ($row['slug'] !== '' && Channel::query()->where('slug', $row['slug'])->doesntExist()) {
                    $channel->slug = $row['slug'];
                }
            }

            $result[$channel->exists ? 'updated' : 'added']++;
            $channel->save();
        }

        return $result;
    }
}
