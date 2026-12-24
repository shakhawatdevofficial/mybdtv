import { useCallback, useState } from 'react';
import { Drawer } from '@/components/panel/drawer';
import { PageHeading } from '@/components/panel/page-heading';
import { Sidebar } from '@/components/panel/sidebar';
import { Topbar } from '@/components/panel/topbar';
import type { PanelProps } from '@/layouts/panel-layout';
import { useSidebarCollapsed } from '@/lib/sidebar-state';

/** Dark collapsible sidebar with a wide work area. */
export function AdminPanel({ user, title, heading, description, action, children }: PanelProps) {
    const { isCollapsed, toggle } = useSidebarCollapsed();
    const [isDrawerOpen, setIsDrawerOpen] = useState(false);
    const closeDrawer = useCallback(() => setIsDrawerOpen(false), []);

    return (
        <div className="min-h-screen bg-slate-50">
            <aside
                className={`fixed inset-y-0 left-0 z-40 hidden transition-[width] duration-300 ease-out lg:block ${isCollapsed ? 'w-18' : 'w-64'}`}
            >
                <Sidebar user={user} isCollapsed={isCollapsed} />
            </aside>
            <Drawer isOpen={isDrawerOpen} onClose={closeDrawer} closeClass="text-white hover:bg-white/10">
                <Sidebar user={user} />
            </Drawer>

            <div className={`transition-[padding] duration-300 ease-out ${isCollapsed ? 'lg:pl-18' : 'lg:pl-64'}`}>
                <Topbar
                    user={user}
                    title={title}
                    isSidebarCollapsed={isCollapsed}
                    onToggleSidebar={toggle}
                    onOpenDrawer={() => setIsDrawerOpen(true)}
                />
                <main className="mx-auto max-w-7xl animate-fade-up px-4 py-6 sm:px-6 sm:py-8">
                    <PageHeading heading={heading} description={description} action={action} />
                    {children}
                </main>
            </div>
        </div>
    );
}
