import { Link, router } from '@inertiajs/react';
import { Pencil, Plus, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Avatar } from '@/components/ui/avatar';
import { buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Pagination } from '@/components/ui/pagination';
import { RoleBadge } from '@/components/ui/role-badge';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Paginated, RoleOption, UserData } from '@/types';

interface UsersIndexProps {
    users: Paginated<UserData>;
    filters: { search: string; role: string };
    roles: RoleOption[];
}

const SEARCH_DELAY_MS = 350;
const filterClass = 'h-11 rounded-xl border border-slate-300 bg-white text-sm text-slate-900 placeholder:text-slate-400';

export default function UsersIndex({ users, filters, roles }: UsersIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState(filters.role);
    const isFirstRender = useRef(true);

    useEffect(() => {
        if (isFirstRender.current) {
            isFirstRender.current = false;

            return;
        }

        const timer = setTimeout(() => {
            router.get(
                '/admin/users',
                { ...(search && { search }), ...(role && { role }) },
                { only: ['users', 'filters'], preserveState: true, preserveScroll: true, replace: true },
            );
        }, SEARCH_DELAY_MS);

        return () => clearTimeout(timer);
    }, [search, role]);

    return (
        <PanelLayout
            title="Users"
            description="Create reseller and ISP accounts, and manage everyone who can sign in."
            action={
                <Link href="/admin/users/create" className={buttonClass()}>
                    <Plus className="size-4" />
                    Add user
                </Link>
            }
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:flex-row sm:px-6">
                    <label className="relative flex-1">
                        <span className="sr-only">Search users</span>
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="search"
                            value={search}
                            maxLength={100}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Name, email or phone starts with…"
                            className={`${filterClass} w-full pr-3 pl-10`}
                        />
                    </label>
                    <select
                        aria-label="Filter by role"
                        value={role}
                        onChange={(event) => setRole(event.target.value)}
                        className={`${filterClass} px-3`}
                    >
                        <option value="">All roles</option>
                        {roles.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                {users.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">No users match this search. Try a different name or role.</p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-slate-500">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:px-6">User</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Phone</th>
                                    <th className="px-4 py-3 font-medium">Role</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Joined</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.data.map((user) => (
                                    <tr key={user.id}>
                                        <td className="px-4 py-3 sm:px-6">
                                            <div className="flex items-center gap-3">
                                                <Avatar name={user.name} photoUrl={user.photo_url} className="size-9 text-sm max-sm:hidden" />
                                                <div className="max-w-32 min-w-0 sm:max-w-64">
                                                    <p className="truncate font-semibold">{user.name}</p>
                                                    <p className="truncate text-slate-500">{user.email}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums md:table-cell">{user.phone}</td>
                                        <td className="px-4 py-3">
                                            <RoleBadge role={user.role} label={user.role_label} />
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap text-slate-600 lg:table-cell">{user.joined_at}</td>
                                        <td className="py-3 pr-2 text-right sm:px-6">
                                            <Link
                                                href={`/admin/users/${user.id}/edit`}
                                                aria-label={`Edit ${user.name}`}
                                                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                            >
                                                <Pencil className="size-4" />
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {users.meta.total > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-4 text-sm text-slate-500 sm:px-6">
                        <p>
                            Showing {users.meta.from}–{users.meta.to} of {users.meta.total.toLocaleString('en-US')}
                        </p>
                        <Pagination meta={users.meta} />
                    </div>
                )}
            </Card>
        </PanelLayout>
    );
}
