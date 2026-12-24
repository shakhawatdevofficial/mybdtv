import { Menu } from 'lucide-react';
import { UserMenu } from '@/components/panel/user-menu';
import type { AuthUser } from '@/types';

interface TopbarProps {
    user: AuthUser;
    onOpenSidebar: () => void;
}

export function Topbar({ user, onOpenSidebar }: TopbarProps) {
    return (
        <header className="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
            <div className="flex items-center gap-3">
                <button
                    type="button"
                    aria-label="Open menu"
                    onClick={onOpenSidebar}
                    className="flex size-10 items-center justify-center rounded-xl text-slate-700 hover:bg-slate-100 lg:hidden"
                >
                    <Menu className="size-5" />
                </button>
                <p className="text-sm font-semibold text-slate-900">{user.role_label} Panel</p>
            </div>
            <UserMenu user={user} />
        </header>
    );
}
