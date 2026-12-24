<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportChannels;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCsvRequest;
use App\Support\CsvFile;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChannelImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('admin/channels/import');
    }

    public function store(ImportCsvRequest $request, ImportChannels $importChannels): RedirectResponse
    {
        $result = $importChannels->handle($request->file('file')->getRealPath());

        return to_route('admin.channels.index')->with('success', "Import finished: {$result['added']} added, {$result['updated']} updated.");
    }

    public function sample(): StreamedResponse
    {
        return response()->streamDownload(
            fn () => CsvFile::output(ImportChannels::COLUMNS, [
                ['Example TV', '', 'News', 'https://example.com/live/example.m3u8', 'free', 'no', 'yes', '', ''],
                ['Example Sports', '', 'Sports', 'https://example.com/live/sports.m3u8', 'paid', 'yes', 'yes', '', ''],
            ]),
            'channels-sample.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
