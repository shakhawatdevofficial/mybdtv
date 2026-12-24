import { UserForm } from '@/components/panel/user-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { RoleOption } from '@/types';

export default function CreateUser({ roles }: { roles: RoleOption[] }) {
    return (
        <PanelLayout title="Add user" description="An active user can sign in straight away with this password.">
            <UserForm roles={roles} />
        </PanelLayout>
    );
}
