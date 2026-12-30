import { ChannelForm, type EditableChannel } from '@/components/panel/channel-form';
import type { PackageOption } from '@/components/panel/package-checkboxes';
import { PanelLayout } from '@/layouts/panel-layout';
import type { SelectOption } from '@/types';

interface EditChannelProps {
    channel: EditableChannel;
    categories: SelectOption[];
    pricings: SelectOption[];
    packages: PackageOption[];
}

export default function EditChannel({ channel, categories, pricings, packages }: EditChannelProps) {
    return (
        <PanelLayout title="Edit channel" description={channel.name}>
            <ChannelForm channel={channel} categories={categories} pricings={pricings} packages={packages} />
        </PanelLayout>
    );
}
