import { Link, router, usePoll } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import { Conversation } from '@/components/support/conversation';
import { ReplyForm } from '@/components/support/reply-form';
import { TicketStatusBadge } from '@/components/support/ticket-status-badge';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Select } from '@/components/ui/input';
import { RoleBadge } from '@/components/ui/role-badge';
import { PanelLayout } from '@/layouts/panel-layout';
import type { AdminTicketData, SelectOption, SupportMessageData } from '@/types';

const URL = '/admin/support-tickets';
const REFRESH_MS = 20_000;

interface ShowTicketProps {
    ticket: AdminTicketData;
    messages: SupportMessageData[];
    statuses: SelectOption[];
}

export default function AdminShowSupportTicket({ ticket, messages, statuses }: ShowTicketProps) {
    const [isSaving, setIsSaving] = useState(false);
    usePoll(REFRESH_MS, { only: ['ticket', 'messages'] });

    const saveStatus = (status: string) =>
        router.patch(
            `${URL}/${ticket.id}/status`,
            { status },
            { preserveScroll: true, preserveState: true, onStart: () => setIsSaving(true), onFinish: () => setIsSaving(false) },
        );

    return (
        <PanelLayout
            title={`Ticket #${ticket.id}`}
            description={`Opened ${ticket.opened_at}`}
            action={
                <Link href={URL} className={buttonClass('secondary')}>
                    <ArrowLeft className="size-4" />
                    All tickets
                </Link>
            }
        >
            <div className="grid items-start gap-6 lg:grid-cols-3">
                <Card className="min-w-0 max-lg:order-last lg:col-span-2">
                    <header className="flex items-start justify-between gap-4 border-b border-slate-100 px-4 py-4 sm:px-6">
                        <h2 className="min-w-0 font-semibold break-words">{ticket.subject}</h2>
                        <TicketStatusBadge status={ticket.status} label={ticket.status_label} />
                    </header>
                    <Conversation messages={messages} isSupport />
                    {ticket.status === 'closed' ? (
                        <p className="border-t border-slate-100 px-6 py-5 text-center text-sm text-slate-500">
                            This ticket is closed. Change its status to reply again.
                        </p>
                    ) : (
                        <ReplyForm url={`${URL}/${ticket.id}/replies`} />
                    )}
                </Card>

                <Card title="Details">
                    <div className="space-y-5 p-5 sm:p-6">
                        <Select
                            label="Status"
                            options={statuses}
                            value={ticket.status}
                            disabled={isSaving}
                            onChange={(event) => saveStatus(event.target.value)}
                        />
                        <div className="flex items-center gap-3">
                            <Avatar name={ticket.user.name} photoUrl={ticket.user.photo_url} className="size-11" />
                            <div className="min-w-0">
                                <p className="truncate font-semibold">{ticket.user.name}</p>
                                <RoleBadge role={ticket.user.role} label={ticket.user.role_label} />
                            </div>
                        </div>
                        <dl className="space-y-3 text-sm">
                            <div>
                                <dt className="text-slate-500">Email</dt>
                                <dd className="font-medium break-words">
                                    <a href={`mailto:${ticket.user.email}`} className="hover:text-accent-700">
                                        {ticket.user.email}
                                    </a>
                                </dd>
                            </div>
                            <div>
                                <dt className="text-slate-500">Phone</dt>
                                <dd className="font-medium tabular-nums">
                                    <a href={`tel:${ticket.user.phone}`} className="hover:text-accent-700">
                                        {ticket.user.phone}
                                    </a>
                                </dd>
                            </div>
                        </dl>
                    </div>
                </Card>
            </div>
        </PanelLayout>
    );
}
