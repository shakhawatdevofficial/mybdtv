import { LifeBuoy, Megaphone, ShieldAlert, ShoppingBag, UserCheck, UserPlus } from 'lucide-react';
import type { NotificationData } from '@/types';

const icons = {
    announcement: Megaphone,
    account: UserCheck,
    'new-user': UserPlus,
    security: ShieldAlert,
    support: LifeBuoy,
    order: ShoppingBag,
};

export function NotificationIcon({ kind }: { kind: NotificationData['kind'] }) {
    const Icon = icons[kind];
    const color = kind === 'security' ? 'bg-amber-50 text-amber-700' : 'bg-accent-50 text-accent-700';

    return (
        <span className={`flex size-10 shrink-0 items-center justify-center rounded-full ${color}`}>
            <Icon className="size-5" />
        </span>
    );
}
