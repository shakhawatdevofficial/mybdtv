import { Head, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { type ReactNode, useEffect, useState } from 'react';
import { Sidebar } from '@/components/panel/sidebar';
import { Topbar } from '@/components/panel/topbar';
import { FlashMessage } from '@/components/ui/flash-message';

interface PanelLayoutProps {
    title: string;
    heading?: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
}

export function PanelLayout({ title, heading = title, description, action, children }: PanelLayoutProps) {
    const { user } = usePage().props.auth;
    const [isSidebarOpen, setIsSidebarOpen] = useState(false);

    useEffect(() => {
        if (!isSidebarOpen) {
            return;
        }

        const closeOnEscape = (event: KeyboardEvent) => event.key === 'Escape' && setIsSidebarOpen(false);
        document.addEventListener('keydown', closeOnEscape);

        return () => document.removeEventListener('keydown', closeOnEscape);
    }, [isSidebarOpen]);

    if (!user) {
        return null;
    }

    return (
        <div className="min-h-screen bg-slate-50 text-slate-900">
            <Head title={title} />

            <aside className="fixed inset-y-0 left-0 z-40 hidden w-64 lg:block">
                <Sidebar user={user} />
            </aside>

            {isSidebarOpen && (
                <div role="dialog" aria-modal="true" aria-label="Menu" className="fixed inset-0 z-50 lg:hidden">
                    <div className="absolute inset-0 bg-slate-950/60" onClick={() => setIsSidebarOpen(false)} />
                    <div className="relative h-full w-72 max-w-[85vw]">
                        <Sidebar user={user} />
                        <button
                            type="button"
                            autoFocus
                            aria-label="Close menu"
                            onClick={() => setIsSidebarOpen(false)}
                            className="absolute top-3 right-3 flex size-10 items-center justify-center rounded-xl text-white hover:bg-white/10"
                        >
                            <X className="size-5" />
                        </button>
                    </div>
                </div>
            )}

            <div className="lg:pl-64">
                <Topbar user={user} onOpenSidebar={() => setIsSidebarOpen(true)} />
                <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6">
                    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                        <div>
                            <h1 className="text-2xl font-bold tracking-tight">{heading}</h1>
                            {description && <p className="mt-1 text-sm text-slate-500">{description}</p>}
                        </div>
                        {action}
                    </div>
                    <FlashMessage />
                    {children}
                </main>
            </div>
        </div>
    );
}
