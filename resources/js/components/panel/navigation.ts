import { usePage } from '@inertiajs/react';
import { CalendarCheck, CreditCard, FolderOpen, Heart, KeyRound, LayoutDashboard, LifeBuoy, type LucideIcon, Mail, MailCheck, Megaphone, MessageSquareText, Package, ShoppingBag, TicketPercent, Tv, User, Users } from 'lucide-react';
import type { AuthUser, Role } from '@/types';

export interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
}

interface NavSection {
    title: string;
    items: NavItem[];
}

const supportSection: NavSection = {
    title: 'Help',
    items: [{ label: 'Support', href: '/support', icon: LifeBuoy }],
};

const watchSection: NavSection = {
    title: 'Watch',
    items: [
        { label: 'Live TV', href: '/user/live', icon: Tv },
        { label: 'Favorites', href: '/user/favorites', icon: Heart },
    ],
};

/** Links only one role can open. The server enforces access; this only decides what is shown. */
const roleSections: Partial<Record<Role, NavSection[]>> = {
    admin: [
        {
            title: 'Channels',
            items: [
                { label: 'Categories', href: '/admin/channel-categories', icon: FolderOpen },
                { label: 'Channels', href: '/admin/channels', icon: Tv },
                { label: 'Packages', href: '/admin/packages', icon: Package },
            ],
        },
        {
            title: 'Sales',
            items: [
                { label: 'Orders', href: '/admin/orders', icon: ShoppingBag },
                { label: 'Subscriptions', href: '/admin/subscriptions', icon: CalendarCheck },
                { label: 'Coupons', href: '/admin/coupons', icon: TicketPercent },
            ],
        },
        {
            title: 'Management',
            items: [
                { label: 'Users', href: '/admin/users', icon: Users },
                { label: 'Announcements', href: '/admin/announcements', icon: Megaphone },
                { label: 'Support Tickets', href: '/admin/support-tickets', icon: LifeBuoy },
            ],
        },
        {
            title: 'Email marketing',
            items: [
                { label: 'Subscribers', href: '/admin/subscribers', icon: MailCheck },
            ],
        },
        {
            title: 'Settings',
            items: [
                { label: 'Payment Gateway', href: '/admin/payment-gateway', icon: CreditCard },
                { label: 'Mail Settings', href: '/admin/mail-settings', icon: Mail },
                { label: 'SMS Settings', href: '/admin/sms-settings', icon: MessageSquareText },
            ],
        },
    ],
    reseller: [supportSection],
    isp: [supportSection],
    user: [
        {
            title: 'Packages',
            items: [
                { label: 'My Package', href: '/user/dashboard', icon: Package },
                { label: 'My Orders', href: '/user/orders', icon: ShoppingBag },
            ],
        },
        supportSection,
    ],
};

const accountSection: NavSection = {
    title: 'Account',
    items: [
        { label: 'My Profile', href: '/account/profile', icon: User },
        { label: 'Change Password', href: '/account/password', icon: KeyRound },
    ],
};

/** The menu of the user's panel. Each panel draws it in its own way. */
export function useNavigation(user: AuthUser) {
    const path = usePage().url.split('?')[0];
    const sections: NavSection[] = [
        user.role === 'user' ? watchSection : { title: 'Overview', items: [{ label: 'Dashboard', href: user.dashboard_url, icon: LayoutDashboard }] },
        ...(roleSections[user.role] ?? []),
        accountSection,
    ];

    return sections.map((section) => ({
        ...section,
        items: section.items.map((item) => ({ ...item, isCurrent: path === item.href || path.startsWith(`${item.href}/`) })),
    }));
}
