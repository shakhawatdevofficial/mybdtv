import { Link } from '@inertiajs/react';
import { Eye, Trash2 } from 'lucide-react';
import { FilterSelect, SearchBox } from '@/components/panel/list-filters';
import { ListFooter } from '@/components/panel/list-footer';
import { TicketStatusBadge } from '@/components/support/ticket-status-badge';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { RoleBadge } from '@/components/ui/role-badge';
import { PanelLayout } from '@/layouts/panel-layout';
import { useListFilters } from '@/lib/use-list-filters';
import { useRowActions } from '@/lib/use-row-actions';
import type { AdminTicketData, Paginated, RoleOption, SelectOption } from '@/types';

const URL = '/admin/support-tickets';

interface SupportTicketsProps {
    tickets: Paginated<AdminTicketData>;
    filters: { search: string; status: string; role: string };
    statuses: SelectOption[];
    roles: RoleOption[];
}

export default function AdminSupportTickets({ tickets, filters, statuses, roles }: SupportTicketsProps) {
    const { values, setFilter, isLoading } = useListFilters(URL, filters, ['tickets']);
    const { askToDelete, itemToDelete, confirmProps } = useRowActions<AdminTicketData>(URL);
    const isFiltered = Object.values(filters).some((value) => value !== '');

    return (
        <PanelLayout title="Support Tickets" description="Problems reported by resellers, ISPs and users. Unanswered ones come first.">
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row">
                    <SearchBox label="Search number, subject or person" value={values.search} onChange={(value) => setFilter('search', value)} />
                    <div className="grid grid-cols-2 gap-3 lg:flex">
                        <FilterSelect
                            label="Filter by status"
                            allLabel="Any status"
                            value={values.status}
                            options={statuses}
                            onChange={(value) => setFilter('status', value)}
                        />
                        <FilterSelect
                            label="Filter by role"
                            allLabel="All roles"
                            value={values.role}
                            options={roles}
                            onChange={(value) => setFilter('role', value)}
                        />
                    </div>
                </div>

                {tickets.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">{isFiltered ? 'No tickets match these filters.' : 'No tickets yet.'}</p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:pl-6">Ticket</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">From</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Updated</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {tickets.data.map((ticket) => (
                                    <tr key={ticket.id} className="transition-colors hover:bg-slate-50">
                                        <td className="px-4 py-3 sm:pl-6">
                                            <Link href={`${URL}/${ticket.id}`} className="block max-w-36 truncate font-semibold hover:text-accent-700 sm:max-w-80">
                                                {ticket.subject}
                                            </Link>
                                            <p className="text-slate-500">
                                                #{ticket.id}
                                                <span className="md:hidden">, {ticket.user.role_label}</span>
                                            </p>
                                        </td>
                                        <td className="hidden px-4 py-3 md:table-cell">
                                            <p className="flex items-center gap-2">
                                                <span className="max-w-48 truncate font-medium">{ticket.user.name}</span>
                                                <RoleBadge role={ticket.user.role} label={ticket.user.role_label} />
                                            </p>
                                            <p className="max-w-64 truncate text-slate-500">{ticket.user.email}</p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <TicketStatusBadge status={ticket.status} label={ticket.status_label} />
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap text-slate-600 lg:table-cell">{ticket.updated_ago}</td>
                                        <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                            <Link
                                                href={`${URL}/${ticket.id}`}
                                                aria-label={`Open ticket ${ticket.id}`}
                                                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
                                            >
                                                <Eye className="size-4" />
                                            </Link>
                                            <button
                                                type="button"
                                                aria-label={`Delete ticket ${ticket.id}`}
                                                onClick={() => askToDelete(ticket)}
                                                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                            >
                                                <Trash2 className="size-4" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                <ListFooter meta={tickets.meta} />
            </Card>

            <ConfirmDialog
                {...confirmProps}
                title={`Delete ticket #${itemToDelete?.id}?`}
                description="The whole conversation and its screenshots will be deleted for good. To only end it, set its status to Closed."
                confirmLabel="Delete ticket"
            />
        </PanelLayout>
    );
}
