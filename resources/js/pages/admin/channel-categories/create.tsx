import { ChannelCategoryForm } from '@/components/panel/channel-category-form';
import { PanelLayout } from '@/layouts/panel-layout';

export default function CreateChannelCategory({ nextOrder }: { nextOrder: number }) {
    return (
        <PanelLayout title="Add category" description="Channels are listed under their category.">
            <ChannelCategoryForm nextOrder={nextOrder} />
        </PanelLayout>
    );
}
