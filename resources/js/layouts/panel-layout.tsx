import { Head, usePage } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { FlashMessage } from '@/components/ui/flash-message';
import { AdminPanel } from '@/layouts/panels/admin-panel';
import { IspPanel } from '@/layouts/panels/isp-panel';
import { ResellerPanel } from '@/layouts/panels/reseller-panel';
import { UserPanel } from '@/layouts/panels/user-panel';
import type { AuthUser, Role } from '@/types';

interface PanelLayoutProps {
    title: string;
    heading?: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
}

export interface PanelProps extends PanelLayoutProps {
    user: AuthUser;
    heading: string;
}

const panels: Record<Role, ComponentType<PanelProps>> = {
    admin: AdminPanel,
    reseller: ResellerPanel,
    isp: IspPanel,
    user: UserPanel,
};

/** Wraps a page in the panel of the signed-in user's role, so shared pages match whoever opens them. */
export function PanelLayout({ heading, children, ...props }: PanelLayoutProps) {
    const { user } = usePage().props.auth;

    if (!user) {
        return null;
    }

    const Panel = panels[user.role];

    return (
        <div data-panel={user.role} className="text-slate-900">
            <Head title={props.title} />
            <Panel {...props} user={user} heading={heading ?? props.title}>
                <FlashMessage />
                {children}
            </Panel>
        </div>
    );
}
