import { PackageForm } from '@/components/panel/package-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { PackageData } from '@/types';

export default function EditPackage({ package: item }: { package: PackageData }) {
    return (
        <PanelLayout title="Edit package" description={item.name}>
            <PackageForm item={item} />
        </PanelLayout>
    );
}
