import { Link, router } from '@inertiajs/react';
import { Search, Send, Trash2 } from 'lucide-react';
import { type SyntheticEvent, useState } from 'react';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Pagination } from '@/components/ui/pagination';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Paginated } from '@/types';

type Status = 'pending' | 'active' | 'unsubscribed';

interface SubscriberData {
    id: number;
    email: string;
    status: Status;
    status_label: string;
    joined_at: string;
}

interface SubscribersProps {
    subscribers: Paginated<SubscriberData>;
    filters: { search: string; status: string };
    statuses: { value: Status; label: string }[];
}

const statusColors: Record<Status, string> = {
    pending: 'bg-amber-50 text-amber-800',
    active: 'bg-emerald-50 text-emerald-700',
    unsubscribed: 'bg-slate-100 text-slate-600',
};

export default function Subscribers({ subscribers, filters, statuses }: SubscribersProps) {
    const [search, setSearch] = useState(filters.search);
    const [toDelete, setToDelete] = useState<SubscriberData | null>(null);
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const show = (status: string) =>
        router.get('/admin/subscribers', { ...(search && { search }), ...(status && { status }) }, { preserveState: true, preserveScroll: true });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        show(filters.status);
    };

    const deleteSubscriber = () => {
        router.delete(`/admin/subscribers/${toDelete?.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setIsConfirmOpen(false);
            },
        });
    };

    return (
        <PanelLayout
            title="Subscribers"
            description="People who asked for news and offers by email. Only confirmed subscribers receive campaigns."
            action={
                <Link href="/admin/campaigns" className={buttonClass()}>
                    <Send className="size-4" />
                    Write a campaign
                </Link>
            }
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row">
                    <form role="search" onSubmit={submit} className="relative flex-1">
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="search"
                            aria-label="Search subscribers"
                            value={search}
                            maxLength={100}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Email starts with…"
                            className="h-11 w-full rounded-xl border border-slate-300 bg-white pr-3 pl-10 text-sm transition-colors placeholder:text-slate-400 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none"
                        />
                    </form>
                    <div role="group" aria-label="Filter by status" className="no-scrollbar flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1">
                        {[{ value: '', label: 'All' }, ...statuses].map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                aria-pressed={filters.status === option.value}
                                onClick={() => show(option.value)}
                                className={`h-9 flex-1 rounded-lg px-3 text-sm font-medium whitespace-nowrap transition-colors duration-200 ${
                                    filters.status === option.value ? 'bg-white text-slate-900' : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>
                </div>

                {subscribers.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">
                        {filters.search || filters.status ? 'No subscribers match this search.' : 'Nobody has subscribed on the home page yet.'}
                    </p>
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {subscribers.data.map((subscriber) => (
                            <li key={subscriber.id} className="flex items-center gap-3 px-4 py-2.5 transition-colors hover:bg-slate-50 sm:px-6">
                                <span className="min-w-0 flex-1 truncate text-sm font-medium">{subscriber.email}</span>
                                <span className={`rounded-md px-2 py-0.5 text-xs font-medium whitespace-nowrap ${statusColors[subscriber.status]}`}>
                                    {subscriber.status_label}
                                </span>
                                <span className="hidden w-24 text-right text-sm text-slate-500 sm:block">{subscriber.joined_at}</span>
                                <button
                                    type="button"
                                    aria-label={`Delete ${subscriber.email}`}
                                    onClick={() => {
                                        setToDelete(subscriber);
                                        setIsConfirmOpen(true);
                                    }}
                                    className="flex size-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                >
                                    <Trash2 className="size-4" />
                                </button>
                            </li>
                        ))}
                    </ul>
                )}

                {subscribers.meta.total > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-4 text-sm text-slate-500 sm:px-6">
                        <p>
                            Showing {subscribers.meta.from}–{subscribers.meta.to} of {subscribers.meta.total.toLocaleString('en-US')}
                        </p>
                        <Pagination meta={subscribers.meta} />
                    </div>
                )}
            </Card>

            <ConfirmDialog
                isOpen={isConfirmOpen}
                title="Delete this subscriber?"
                description={`${toDelete?.email} will be removed from the list. They can subscribe again on the website.`}
                confirmLabel="Delete subscriber"
                isProcessing={isDeleting}
                onConfirm={deleteSubscriber}
                onClose={() => setIsConfirmOpen(false)}
            />
        </PanelLayout>
    );
}
