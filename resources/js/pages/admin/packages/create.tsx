import { PackageForm } from '@/components/panel/package-form';
import { PanelLayout } from '@/layouts/panel-layout';

export default function CreatePackage({ nextOrder }: { nextOrder: number }) {
    return (
        <PanelLayout title="Add package" description="Active packages are shown on the home page.">
            <PackageForm nextOrder={nextOrder} />
        </PanelLayout>
    );
}
