<?php

namespace App\Actions;

use App\Models\ChannelCategory;
use App\Support\CsvFile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Adds and updates categories from a CSV file. Categories keep the ID in the file, because channels point to it.
 */
class ImportChannelCategories
{
    public const array COLUMNS = ['id', 'name', 'featured', 'active', 'order', 'slug'];

    /**
     * @return array{added: int, updated: int}
     */
    public function handle(string $path): array
    {
        set_time_limit(180);

        $rows = array_map(fn (array $row): array => [
            ...$row,
            'featured' => CsvFile::flag($row['featured']),
            'active' => CsvFile::flag($row['active']),
            'slug' => Str::lower($row['slug']),
        ], CsvFile::read($path, self::COLUMNS, ['name']));

        $matches = $this->match($rows);

        try {
            return DB::transaction(fn (): array => $this->save($rows, $matches));
        } catch (UniqueConstraintViolationException) {
            CsvFile::refuse('Nothing was imported. Two categories would get the same name or slug.');
        }
    }

    /**
     * Find the category each row updates. An ID may only point to the same category it had when it was exported.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, ChannelCategory|null>
     */
    private function match(array $rows): array
    {
        $categories = ChannelCategory::query()->get();
        $byId = $categories->keyBy('id');
        $bySlug = $categories->keyBy('slug');
        $byName = $categories->keyBy(fn (ChannelCategory $category): string => Str::lower($category->name));
        $matches = [];
        $errors = [];
        $seen = [];

        foreach ($rows as $number => $row) {
            $id = (int) $row['id'];
            $sameId = $byId->get($id);
            $sameSlug = $bySlug->get($row['slug']);
            $sameName = $byName->get(Str::lower($row['name']));
            $other = collect([$sameName, $sameSlug])->first(fn (?ChannelCategory $category): bool => $category !== null && $category->id !== $id);
            $match = $id === 0 ? $sameSlug ?? $sameName : $sameId;

            $keys = array_filter([
                $id === 0 && $match === null ? '' : 'id '.($match->id ?? $id),
                'name '.Str::lower($row['name']),
                $row['slug'] === '' ? '' : 'slug '.$row['slug'],
            ]);
            $repeated = array_values(array_intersect_key($seen, array_flip($keys)))[0] ?? null;

            $error = match (true) {
                ($invalid = $this->invalid($row)) !== '' => $invalid,
                $repeated !== null => "This is the same category as row {$repeated}.",
                $sameId !== null && $sameSlug !== $sameId && $sameName !== $sameId => "ID {$id} is already used by \"{$sameId->name}\".",
                $id !== 0 && $other !== null => "\"{$other->name}\" already exists with ID {$other->id}.",
                default => '',
            };

            if ($error !== '') {
                $errors[$number] = $error;
            }

            $seen += array_fill_keys($keys, $number);
            $matches[$number] = $match;
        }

        CsvFile::refuseRows($errors);

        return $matches;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function invalid(array $row): string
    {
        return Validator::make($row, [
            'id' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'name' => ['required', 'string', 'max:100'],
            'featured' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'order' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/\A[a-z0-9]+(-[a-z0-9]+)*\z/'],
        ], [
            'featured.boolean' => 'Featured must be yes or no.',
            'active.boolean' => 'Active must be yes or no.',
        ])->errors()->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @param  array<int, ChannelCategory|null>  $matches
     * @return array{added: int, updated: int}
     */
    private function save(array $rows, array $matches): array
    {
        $nextOrder = max(ChannelCategory::nextSortOrder(), 1 + max(array_map(fn (array $row): int => (int) $row['order'], $rows)));
        $result = ['added' => 0, 'updated' => 0];

        foreach ($rows as $number => $row) {
            $category = $matches[$number] ?? new ChannelCategory;

            $category->fill([
                'name' => $row['name'],
                ...CsvFile::filled(['is_featured' => $row['featured'], 'is_active' => $row['active'], 'sort_order' => $row['order']]),
            ]);

            if (! $category->exists) {
                $category->sort_order ??= $nextOrder++;
                $category->forceFill(CsvFile::filled(['id' => $row['id'], 'slug' => $row['slug']]));
            }

            $result[$category->exists ? 'updated' : 'added']++;
            $category->save();
        }

        return $result;
    }
}
