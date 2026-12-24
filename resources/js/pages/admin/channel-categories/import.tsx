import { CsvImport } from '@/components/panel/csv-import';

export default function ImportChannelCategories() {
    return (
        <CsvImport
            url="/admin/channel-categories"
            title="Import categories"
            description="Add or update many categories at once from a CSV file."
            notes={[
                'Only name is required. Other cells may be empty.',
                'A category keeps the id in the file, so channels stay connected to it. Leave id empty for a new category.',
                'A category that is already in the list is updated, not added twice.',
                'featured and active are yes or no.',
                'Images are not part of the file. Categories keep the image they have.',
            ]}
        />
    );
}
