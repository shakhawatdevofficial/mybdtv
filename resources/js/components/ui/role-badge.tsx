import type { Role } from '@/types';

const colors: Record<Role, string> = {
    admin: 'bg-red-50 text-red-700',
    reseller: 'bg-amber-50 text-amber-800',
    isp: 'bg-sky-50 text-sky-700',
    user: 'bg-emerald-50 text-emerald-700',
};

export function RoleBadge({ role, label }: { role: Role; label: string }) {
    return <span className={`inline-flex rounded-md px-2 py-0.5 text-xs font-medium ${colors[role]}`}>{label}</span>;
}
