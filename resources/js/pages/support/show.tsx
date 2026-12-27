import { Link, usePoll } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Conversation } from '@/components/support/conversation';
import { ReplyForm } from '@/components/support/reply-form';
import { TicketStatusBadge } from '@/components/support/ticket-status-badge';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { SupportMessageData, SupportTicketData } from '@/types';

const REFRESH_MS = 20_000;

export default function ShowSupportTicket({ ticket, messages }: { ticket: SupportTicketData; messages: SupportMessageData[] }) {
    usePoll(REFRESH_MS, { only: ['ticket', 'messages'] });

    return (
        <PanelLayout
            title={`Ticket #${ticket.id}`}
            description={`Opened ${ticket.opened_at}`}
            action={
                <Link href="/support" className={buttonClass('secondary')}>
                    <ArrowLeft className="size-4" />
                    All tickets
                </Link>
            }
        >
            <Card>
                <header className="flex items-start justify-between gap-4 border-b border-slate-100 px-4 py-4 sm:px-6">
                    <h2 className="min-w-0 font-semibold break-words">{ticket.subject}</h2>
                    <TicketStatusBadge status={ticket.status} label={ticket.status_label} />
                </header>
                <Conversation messages={messages} />
                {ticket.status === 'closed' ? (
                    <p className="border-t border-slate-100 px-6 py-5 text-center text-sm text-slate-500">
                        This ticket is closed.{' '}
                        <Link href="/support/create" className="font-semibold text-accent-700 hover:underline">
                            Open a new one
                        </Link>{' '}
                        if you still need help.
                    </p>
                ) : (
                    <ReplyForm url={`/support/${ticket.id}/replies`} />
                )}
            </Card>
        </PanelLayout>
    );
}
