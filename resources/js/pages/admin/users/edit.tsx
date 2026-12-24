import { UserForm } from '@/components/panel/user-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { RoleOption, UserData } from '@/types';

export default function EditUser({ user, roles }: { user: UserData; roles: RoleOption[] }) {
    return (
        <PanelLayout title="Edit user" description={user.email}>
            <UserForm user={user} roles={roles} />
        </PanelLayout>
    );
}
