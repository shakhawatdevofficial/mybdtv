import { Link } from '@inertiajs/react';
import { ChevronRight, LifeBuoy, Plus } from 'lucide-react';
import { ListFooter } from '@/components/panel/list-footer';
import { TicketStatusBadge } from '@/components/support/ticket-status-badge';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Paginated, SupportTicketData } from '@/types';

export default function SupportTickets({ tickets }: { tickets: Paginated<SupportTicketData> }) {
    return (
        <PanelLayout
            title="Support Tickets"
            description="Tell us about a problem and follow our answers here."
            action={
                <Link href="/support/create" className={buttonClass()}>
                    <Plus className="size-4" />
                    New ticket
                </Link>
            }
        >
            <Card>
                {tickets.data.length === 0 ? (
                    <div className="px-6 py-14 text-center">
                        <LifeBuoy className="mx-auto size-10 text-accent-600" />
                        <p className="mt-3 font-semibold">No tickets yet</p>
                        <p className="mt-1 text-sm text-slate-500">When something does not work, open a ticket and add a screenshot.</p>
                    </div>
                ) : (
                    <ul className="divide-y divide-slate-100">
                        {tickets.data.map((ticket) => (
                            <li key={ticket.id}>
                                <Link href={`/support/${ticket.id}`} className="flex items-center gap-4 px-4 py-4 transition-colors hover:bg-slate-50 sm:px-6">
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-semibold">{ticket.subject}</p>
                                        <p className="mt-0.5 text-sm text-slate-500">
                                            #{ticket.id}, updated {ticket.updated_ago}
                                        </p>
                                    </div>
                                    <TicketStatusBadge status={ticket.status} label={ticket.status_label} />
                                    <ChevronRight className="size-4 shrink-0 text-slate-400" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <ListFooter meta={tickets.meta} />
            </Card>
        </PanelLayout>
    );
}
