import { Link, router, usePage } from '@inertiajs/react';
import { Download, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { UserExportDialog } from '@/components/panel/user-export-dialog';
import { Avatar } from '@/components/ui/avatar';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { Pagination } from '@/components/ui/pagination';
import { RoleBadge } from '@/components/ui/role-badge';
import { Switch } from '@/components/ui/switch';
import { PanelLayout } from '@/layouts/panel-layout';
import type { Paginated, RoleOption, UserData } from '@/types';

interface UsersIndexProps {
    users: Paginated<UserData>;
    filters: { search: string; role: string; active: string };
    roles: RoleOption[];
}

const SEARCH_DELAY_MS = 350;

export default function UsersIndex({ users, filters, roles }: UsersIndexProps) {
    const [search, setSearch] = useState(filters.search);
    const [role, setRole] = useState(filters.role);
    const [active, setActive] = useState(filters.active);
    const [isLoading, setIsLoading] = useState(false);
    const { user: currentUser } = usePage().props.auth;
    const [userToDelete, setUserToDelete] = useState<UserData | null>(null);
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const askToDelete = (user: UserData) => {
        setUserToDelete(user);
        setIsConfirmOpen(true);
    };

    const [isExportOpen, setIsExportOpen] = useState(false);
    const [toDeactivate, setToDeactivate] = useState<UserData | null>(null);
    const [isDeactivateOpen, setIsDeactivateOpen] = useState(false);
    const [isSavingStatus, setIsSavingStatus] = useState(false);

    const saveStatus = (user: UserData, isActive: boolean) => {
        router.patch(
            `/admin/users/${user.id}/status`,
            { is_active: isActive },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsSavingStatus(true),
                onFinish: () => {
                    setIsSavingStatus(false);
                    setIsDeactivateOpen(false);
                },
            },
        );
    };

    /** Taking access away is confirmed first, giving it is not. */
    const changeStatus = (user: UserData, isActive: boolean) => {
        if (isActive) {
            saveStatus(user, true);

            return;
        }

        setToDeactivate(user);
        setIsDeactivateOpen(true);
    };

    const deleteUser = () => {
        router.delete(`/admin/users/${userToDelete?.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsDeleting(true),
            onFinish: () => {
                setIsDeleting(false);
                setIsConfirmOpen(false);
            },
        });
    };

    useEffect(() => {
        if (search === filters.search && role === filters.role && active === filters.active) {
            return;
        }

        const timer = setTimeout(() => {
            router.get(
                '/admin/users',
                { ...(search && { search }), ...(role && { role }), ...(active && { active }) },
                { only: ['users', 'filters'], preserveState: true, preserveScroll: true, replace: true, onStart: () => setIsLoading(true), onFinish: () => setIsLoading(false) },
            );
        }, SEARCH_DELAY_MS);

        return () => clearTimeout(timer);
    }, [search, role, active]);

    return (
        <PanelLayout
            title="Users"
            description="Create reseller and ISP accounts, and manage everyone who can sign in."
            action={
                <div className="flex flex-wrap gap-2">
                    <Button type="button" variant="secondary" onClick={() => setIsExportOpen(true)}>
                        <Download className="size-4" />
                        Export
                    </Button>
                    <Link href="/admin/users/create" className={buttonClass()}>
                        <Plus className="size-4" />
                        Add user
                    </Link>
                </div>
            }
        >
            <Card>
                <div className="flex flex-col gap-3 border-b border-slate-100 p-4 sm:px-6 lg:flex-row">
                    <label className="relative flex-1">
                        <span className="sr-only">Search users</span>
                        <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="search"
                            value={search}
                            maxLength={100}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder="Name, email or phone starts with…"
                            className="h-11 w-full rounded-xl border border-slate-300 bg-white pr-3 pl-10 text-sm text-slate-900 transition-[border-color,box-shadow] duration-200 placeholder:text-slate-400 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none"
                        />
                    </label>
                    <select
                        aria-label="Filter by status"
                        value={active}
                        onChange={(event) => setActive(event.target.value)}
                        className="h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 transition-colors hover:border-slate-400"
                    >
                        <option value="">Any status</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                    <div role="group" aria-label="Filter by role" className="no-scrollbar flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1">
                        {[{ value: '', label: 'All' }, ...roles].map((option) => (
                            <button
                                key={option.value}
                                type="button"
                                aria-pressed={role === option.value}
                                onClick={() => setRole(option.value)}
                                className={`h-9 flex-1 rounded-lg px-3.5 text-sm font-medium whitespace-nowrap transition duration-200 ${
                                    role === option.value ? 'bg-white text-slate-900' : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>
                </div>

                {users.data.length === 0 ? (
                    <p className="px-6 py-14 text-center text-sm text-slate-500">No users match this search. Try a different name or role.</p>
                ) : (
                    <div aria-busy={isLoading} className={`overflow-x-auto transition-opacity duration-200 ${isLoading ? 'opacity-50' : ''}`}>
                        <table className="w-full text-left text-sm">
                            <thead className="bg-slate-50 text-slate-600">
                                <tr className="border-b border-slate-100">
                                    <th className="px-4 py-3 font-medium sm:px-6">User</th>
                                    <th className="hidden px-4 py-3 font-medium md:table-cell">Phone</th>
                                    <th className="px-4 py-3 font-medium max-sm:hidden">Role</th>
                                    <th className="px-4 py-3 font-medium">Status</th>
                                    <th className="hidden px-4 py-3 font-medium lg:table-cell">Joined</th>
                                    <th className="py-3 pr-2 sm:px-6">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {users.data.map((user) => (
                                    <tr key={user.id} className="transition-colors hover:bg-slate-50">
                                        <td className="px-4 py-3 sm:px-6">
                                            <div className="flex items-center gap-3">
                                                <Avatar name={user.name} photoUrl={user.photo_url} className="size-9 text-sm max-sm:hidden" />
                                                <div className="max-w-32 min-w-0 sm:max-w-64">
                                                    <p className="truncate font-semibold">{user.name}</p>
                                                    <p className="truncate text-slate-500">{user.email}</p>
                                                    <p className="text-xs text-slate-500 sm:hidden">{user.role_label}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="hidden px-4 py-3 text-slate-600 tabular-nums md:table-cell">{user.phone}</td>
                                        <td className="px-4 py-3 max-sm:hidden">
                                            <RoleBadge role={user.role} label={user.role_label} />
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className="flex items-center gap-2">
                                                <Switch
                                                    isOn={user.is_active}
                                                    label={`${user.name} is active`}
                                                    disabled={isSavingStatus || user.email === currentUser?.email}
                                                    onChange={(isActive) => changeStatus(user, isActive)}
                                                />
                                                <span className="text-slate-600 max-sm:sr-only">{user.is_active ? 'Active' : 'Inactive'}</span>
                                            </span>
                                        </td>
                                        <td className="hidden px-4 py-3 whitespace-nowrap text-slate-600 lg:table-cell">{user.joined_at}</td>
                                        <td className="py-3 pr-2 text-right whitespace-nowrap sm:px-6">
                                            <Link
                                                href={`/admin/users/${user.id}/edit`}
                                                aria-label={`Edit ${user.name}`}
                                                className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                                            >
                                                <Pencil className="size-4" />
                                            </Link>
                                            {user.email === currentUser?.email ? (
                                                <span className="inline-block w-9" />
                                            ) : (
                                                <button
                                                    type="button"
                                                    aria-label={`Delete ${user.name}`}
                                                    onClick={() => askToDelete(user)}
                                                    className="inline-flex size-9 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-red-50 hover:text-red-600"
                                                >
                                                    <Trash2 className="size-4" />
                                                </button>
                                            )}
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

            <UserExportDialog isOpen={isExportOpen} roles={roles} role={role} active={active} onClose={() => setIsExportOpen(false)} />

            <ConfirmDialog
                isOpen={isDeactivateOpen}
                title={`Deactivate ${toDeactivate?.name}?`}
                description={`${toDeactivate?.email} will be signed out now and cannot sign in until you activate the account again.`}
                confirmLabel="Deactivate user"
                isProcessing={isSavingStatus}
                onConfirm={() => toDeactivate && saveStatus(toDeactivate, false)}
                onClose={() => setIsDeactivateOpen(false)}
            />

            <ConfirmDialog
                isOpen={isConfirmOpen}
                title={`Delete ${userToDelete?.name}?`}
                description={`The account ${userToDelete?.email} will be signed out and deleted for good. This cannot be undone.`}
                confirmLabel="Delete user"
                isProcessing={isDeleting}
                onConfirm={deleteUser}
                onClose={() => setIsConfirmOpen(false)}
            />
        </PanelLayout>
    );
}
