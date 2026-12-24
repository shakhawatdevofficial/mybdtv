import { ChannelForm } from '@/components/panel/channel-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { SelectOption } from '@/types';

interface CreateChannelProps {
    categories: SelectOption[];
    pricings: SelectOption[];
    nextOrder: number;
}

export default function CreateChannel({ categories, pricings, nextOrder }: CreateChannelProps) {
    return (
        <PanelLayout title="Add channel" description="An active channel is ready for viewers as soon as you save it.">
            <ChannelForm categories={categories} pricings={pricings} nextOrder={nextOrder} />
        </PanelLayout>
    );
}
