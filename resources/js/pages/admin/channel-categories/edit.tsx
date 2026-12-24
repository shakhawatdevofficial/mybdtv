import { ChannelCategoryForm } from '@/components/panel/channel-category-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { ChannelCategoryData } from '@/types';

export default function EditChannelCategory({ category }: { category: ChannelCategoryData }) {
    return (
        <PanelLayout title="Edit category" description={category.name}>
            <ChannelCategoryForm category={category} />
        </PanelLayout>
    );
}
