import { CsvImport } from '@/components/panel/csv-import';

export default function ImportChannels() {
    return (
        <CsvImport
            url="/admin/channels"
            title="Import channels"
            description="Add or update many channels at once from a CSV file."
            notes={[
                'Moving everything to another site? Import the categories first, so that each category_id finds its category.',
                'name, streaming_url, and category_id or category are required. Other cells may be empty.',
                'A category name that does not exist yet is created.',
                'pricing is free or paid. featured and active are yes or no.',
                'A channel that is already in the list is updated, not added twice.',
                'Logos are not part of the file. Channels keep the logo they have.',
            ]}
        />
    );
}
