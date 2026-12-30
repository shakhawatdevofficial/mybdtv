import { Head, usePage } from '@inertiajs/react';
import type { ComponentType, ReactNode } from 'react';
import { FlashMessage } from '@/components/ui/flash-message';
import { AdminPanel } from '@/layouts/panels/admin-panel';
import { IspPanel } from '@/layouts/panels/isp-panel';
import { ResellerPanel } from '@/layouts/panels/reseller-panel';
import { UserPanel } from '@/layouts/panels/user-panel';
import { useTheme } from '@/lib/use-theme';
import type { AuthUser, Role } from '@/types';

interface PanelLayoutProps {
    title: string;
    heading?: string;
    description?: string;
    action?: ReactNode;
    /** Uses the whole screen and keeps the heading for screen readers. Only the viewers' panel has it. */
    isWide?: boolean;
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
    const { isDark } = useTheme();

    if (!user) {
        return null;
    }

    const Panel = panels[user.role];

    return (
        <div data-panel={user.role} data-theme={isDark && user.role === 'user' ? 'dark' : undefined} className="text-slate-900">
            <Head title={props.title} />
            <Panel {...props} user={user} heading={heading ?? props.title}>
                <FlashMessage />
                {children}
            </Panel>
        </div>
    );
}
