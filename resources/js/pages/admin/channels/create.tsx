import { ChannelForm } from '@/components/panel/channel-form';
import type { PackageOption } from '@/components/panel/package-checkboxes';
import { PanelLayout } from '@/layouts/panel-layout';
import type { SelectOption } from '@/types';

interface CreateChannelProps {
    categories: SelectOption[];
    pricings: SelectOption[];
    packages: PackageOption[];
    nextOrder: number;
}

export default function CreateChannel({ categories, pricings, packages, nextOrder }: CreateChannelProps) {
    return (
        <PanelLayout title="Add channel" description="An active channel is ready for viewers as soon as you save it.">
            <ChannelForm categories={categories} pricings={pricings} packages={packages} nextOrder={nextOrder} />
        </PanelLayout>
    );
}
