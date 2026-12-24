<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportChannelCategories;
use App\Http\Controllers\Controller;
use App\Models\ChannelCategory;
use App\Support\CsvFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChannelCategoryExportController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $categories = ChannelCategory::query()->ordered()->lazy(500);

        return response()->streamDownload(
            fn () => CsvFile::output(ImportChannelCategories::COLUMNS, $categories->map($this->row(...))),
            'channel-categories-'.now()->format('Y-m-d').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * @return list<string|int>
     */
    private function row(ChannelCategory $category): array
    {
        return [
            $category->id,
            $category->name,
            $category->is_featured ? 'yes' : 'no',
            $category->is_active ? 'yes' : 'no',
            $category->sort_order,
            $category->slug,
        ];
    }
}
