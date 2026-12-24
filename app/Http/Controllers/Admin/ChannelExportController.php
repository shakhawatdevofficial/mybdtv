<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportChannels;
use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Support\CsvFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChannelExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $channels = Channel::query()->with('category:id,name')->ordered()->lazy(500);

        return response()->streamDownload(
            fn () => CsvFile::output(ImportChannels::COLUMNS, $channels->map($this->row(...))),
            'channels-'.now()->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @return list<string|int>
     */
    private function row(Channel $channel): array
    {
        return [
            $channel->name,
            $channel->channel_category_id,
            $channel->category->name,
            $channel->stream_url,
            $channel->pricing->value,
            $channel->is_featured ? 'yes' : 'no',
            $channel->is_active ? 'yes' : 'no',
            $channel->sort_order,
            $channel->slug,
        ];
    }
}
