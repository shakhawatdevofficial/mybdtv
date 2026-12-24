<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportChannelCategories;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportCsvRequest;
use App\Support\CsvFile;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChannelCategoryImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('admin/channel-categories/import');
    }

    public function store(ImportCsvRequest $request, ImportChannelCategories $importChannelCategories): RedirectResponse
    {
        $result = $importChannelCategories->handle($request->file('file')->getRealPath());

        return to_route('admin.channel-categories.index')->with('success', "Import finished: {$result['added']} added, {$result['updated']} updated.");
    }

    public function sample(): StreamedResponse
    {
        return response()->streamDownload(
            fn () => CsvFile::output(ImportChannelCategories::COLUMNS, [
                ['', 'News', 'yes', 'yes', '', ''],
                ['', 'Sports', 'no', 'yes', '', ''],
            ]),
            'channel-categories-sample.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}
