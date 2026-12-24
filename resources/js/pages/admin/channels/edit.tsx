import { ChannelForm, type EditableChannel } from '@/components/panel/channel-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { SelectOption } from '@/types';

interface EditChannelProps {
    channel: EditableChannel;
    categories: SelectOption[];
    pricings: SelectOption[];
}

export default function EditChannel({ channel, categories, pricings }: EditChannelProps) {
    return (
        <PanelLayout title="Edit channel" description={channel.name}>
            <ChannelForm channel={channel} categories={categories} pricings={pricings} />
        </PanelLayout>
    );
}
