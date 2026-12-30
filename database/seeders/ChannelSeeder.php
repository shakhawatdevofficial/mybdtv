<?php

namespace Database\Seeders;

use App\Models\Channel;
use App\Models\ChannelCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Adds real live channels from data/channels.json. Records are matched by name and existing ones are never changed,
 * so it is safe to run again and on a database that already has channels.
 *
 * The streams come from the public list at https://github.com/iptv-org/iptv
 */
class ChannelSeeder extends Seeder
{
    private const DATA_PATH = 'seeders/data';

    protected const string CHANNELS_FILE = 'channels.json';

    public function run(): void
    {
        $categories = File::json(database_path(self::DATA_PATH.'/'.static::CHANNELS_FILE), JSON_THROW_ON_ERROR);

        $added = DB::transaction(function () use ($categories): int {
            $knownNames = Channel::query()->pluck('name')->mapWithKeys(fn (string $name): array => [Str::lower($name) => true])->all();
            $sortOrder = Channel::nextSortOrder();
            $added = 0;

            foreach ($categories as $categoryData) {
                $category = $this->category($categoryData);

                foreach ($categoryData['channels'] as $channelData) {
                    if (isset($knownNames[Str::lower($channelData['name'])])) {
                        continue;
                    }

                    $this->createChannel($category, $channelData, $sortOrder++);
                    $added++;
                }
            }

            return $added;
        });

        $this->command?->info("{$added} channels added.");
    }

    /**
     * @param  array{name: string, image: string, is_featured: bool}  $data
     */
    private function category(array $data): ChannelCategory
    {
        $category = ChannelCategory::query()->firstWhere('name', $data['name']);

        if ($category !== null) {
            return $category;
        }

        $category = new ChannelCategory(['name' => $data['name'], 'is_featured' => $data['is_featured']]);
        $category->image = $this->copyImage('channel-categories', $data['image']);
        $category->save();

        return $category;
    }

    /**
     * @param  array{name: string, logo: string|null, stream_url: string, is_featured: bool}  $data
     */
    private function createChannel(ChannelCategory $category, array $data, int $sortOrder): void
    {
        $channel = new Channel([
            'channel_category_id' => $category->id,
            'name' => $data['name'],
            'stream_url' => $data['stream_url'],
            'is_featured' => $data['is_featured'],
            'sort_order' => $sortOrder,
        ]);
        $channel->logo = $data['logo'] === null ? null : $this->copyImage('channel-logos', $data['logo']);
        $channel->save();
    }

    /**
     * Copy an image to the public disk under a random name, like an uploaded one, and return its path.
     */
    private function copyImage(string $directory, string $file): string
    {
        $path = $directory.'/'.Str::random(40).'.webp';
        Storage::disk('public')->put($path, File::get(database_path(self::DATA_PATH."/{$directory}/{$file}")));

        return $path;
    }
}
