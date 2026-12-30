<?php

namespace App\Actions;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Support\LiveChannels;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SetChannelPackages
{
    private const int CHUNK = 500;

    /**
     * Put many channels in packages, or take them out.
     *
     * @param  Builder<Channel>  $channels
     * @param  'add'|'remove'|'replace'  $mode
     * @param  list<int>  $packageIds
     * @return int the number of channels
     */
    public function handle(Builder $channels, string $mode, array $packageIds, bool $makePaid): int
    {
        return DB::transaction(function () use ($channels, $mode, $packageIds, $makePaid): int {
            $ids = $channels->pluck('id');

            foreach ($ids->chunk(self::CHUNK) as $chunk) {
                $links = DB::table('channel_package')->whereIn('channel_id', $chunk);

                if ($mode === 'remove') {
                    $links->whereIn('package_id', $packageIds)->delete();

                    continue;
                }

                if ($mode === 'replace') {
                    $links->delete();
                }

                DB::table('channel_package')->insertOrIgnore(
                    $chunk->crossJoin($packageIds)->map(fn (array $pair): array => ['channel_id' => $pair[0], 'package_id' => $pair[1]])->all(),
                );

                if ($makePaid && $packageIds !== []) {
                    Channel::query()->whereKey($chunk)->update(['pricing' => ChannelPricing::Paid]);
                }
            }

            // An update of many rows at once does not tell the models about it.
            LiveChannels::forget();

            return $ids->count();
        });
    }
}
